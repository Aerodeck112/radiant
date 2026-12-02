<?php
declare(strict_types=1);

namespace Radiant\Controllers\Admin;

use Radiant\Audit;
use Radiant\Content\Site;
use Radiant\Http\Response;
use Radiant\HttpException;
use Radiant\Mail\Mailer;
use Radiant\Security\Auth;
use Radiant\Security\Crypto;
use Radiant\Security\Csrf;
use Radiant\Security\RateLimiter;
use Radiant\Security\Session;
use Radiant\Security\Totp;

/**
 * Autentificare: parolă → al doilea factor (TOTP sau cod de recuperare).
 * Administratorii sunt obligați să configureze 2FA; ceilalți îl pot activa din profil.
 * Resetarea parolei: link prin e-mail, valabil 60 de minute, de unică folosință.
 */
final class AuthController extends AdminController
{
    private const STEP_TTL = 600; // pașii intermediari (2FA, configurare) expiră în 10 minute

    private function checkCsrf(): void
    {
        if ($this->req->isPost() && !Csrf::check((string) ($this->req->post['_csrf'] ?? ''))) {
            throw new HttpException(400, '', $this->view('admin/message', ['title' => 'Formularul a expirat',
                'text' => 'Reîncarcă pagina și încearcă din nou.', 'link' => ['/admin/autentificare', 'Înapoi la autentificare']], 'Formular expirat')->withStatus(400));
        }
    }

    private function safeNext(string $next): string
    {
        // Doar căi interne din administrare; fără „//”, fără schemă.
        return preg_match('~^/admin(/[A-Za-z0-9/_\-?=&%.]*)?$~', $next) && !str_contains($next, '//') ? $next : '/admin';
    }

    /** Utilizatorul din pasul intermediar (după parolă), dacă nu a expirat. */
    private function stepUser(string $key): ?array
    {
        $v = Session::get($key);
        if (!is_array($v) || ($v['t'] ?? 0) < time() - self::STEP_TTL) {
            Session::forget($key);
            return null;
        }
        return $this->app->db()->one('SELECT * FROM {p}users WHERE id = :id AND active = 1', ['id' => (int) $v['id']]);
    }

    public function login(): Response
    {
        if (Auth::user()) {
            return Response::redirect(url('/admin'));
        }
        $this->checkCsrf();
        $next = $this->safeNext((string) ($this->req->query['next'] ?? $this->req->post['next'] ?? '/admin'));
        $values = ['email' => ''];
        $error = null;
        if (isset($this->req->query['iesit'])) {
            Session::flash('ok', 'Ai ieșit din cont.');
        }
        if ($this->req->isPost()) {
            $values['email'] = $this->in('email', 190);
            $res = Auth::attemptPassword($values['email'], (string) ($this->req->post['password'] ?? ''));
            switch ($res['status']) {
                case 'ok':
                    $u = $res['user'];
                    Session::regenerate();
                    Session::set('login_next', $next);
                    if ((int) $u['totp_enabled']) {
                        Session::set('pending_uid', ['id' => (int) $u['id'], 't' => time()]);
                        return Response::redirect(url('/admin/autentificare/2fa'));
                    }
                    if ($u['role'] === 'admin') {
                        Session::set('setup_uid', ['id' => (int) $u['id'], 't' => time()]);
                        return Response::redirect(url('/admin/autentificare/configurare-2fa'));
                    }
                    Auth::complete($u);
                    return Response::redirect(url($next));
                case 'locked':
                    $error = 'Contul este blocat temporar după prea multe încercări greșite. Încearcă din nou peste ' . Auth::LOCK_MINUTES . ' minute sau resetează parola.';
                    break;
                case 'throttled':
                    $error = 'Prea multe încercări de pe această conexiune. Așteaptă 15 minute.';
                    break;
                default:
                    $error = 'E-mailul sau parola nu sunt corecte.';
            }
        }
        return $this->view('admin/login', ['values' => $values, 'error' => $error, 'next' => $next], 'Autentificare')
            ->withStatus($error ? 422 : 200);
    }

    public function twoFactor(): Response
    {
        $this->checkCsrf();
        $u = $this->stepUser('pending_uid');
        if (!$u) {
            return $this->back('/admin/autentificare', 'Pasul de verificare a expirat. Autentifică-te din nou.', 'info');
        }
        $error = null;
        if ($this->req->isPost()) {
            $key = 'u' . $u['id'];
            if (RateLimiter::tooMany('2fa', $key, 6, 600)) {
                $error = 'Prea multe coduri greșite. Așteaptă 10 minute.';
            } elseif (Auth::verifySecondFactor($u, $this->in('code', 32))) {
                RateLimiter::clear('2fa', $key);
                $next = $this->safeNext((string) Session::get('login_next', '/admin'));
                Session::forget('login_next');
                Auth::complete($u);
                return Response::redirect(url($next));
            } else {
                RateLimiter::hit('2fa', $key);
                Audit::log('2fa.failed', 'user', (string) $u['id'], [], (int) $u['id']);
                $error = 'Codul nu este corect sau a expirat. Folosește codul afișat acum în aplicație.';
            }
        }
        return $this->view('admin/2fa', ['error' => $error], 'Verificare în doi pași')->withStatus($error ? 422 : 200);
    }

    /**
     * Configurarea 2FA. Se ajunge aici fie după parolă (setup_uid), fie din profil (utilizator autentificat
     * care și-a confirmat parola). Secretul nou se ține în sesiune până la confirmarea cu un cod valid.
     */
    public function setupTwoFactor(): Response
    {
        $this->checkCsrf();
        $u = $this->stepUser('setup_uid');
        $loggedIn = Auth::user();
        if (!$u && $loggedIn && !(int) $loggedIn['totp_enabled'] && $loggedIn['role'] === 'admin') {
            $u = $loggedIn; // administrator deja autentificat, trimis aici de guard()
        }
        if (!$u) {
            return $this->back($loggedIn ? '/admin/profil' : '/admin/autentificare', 'Pasul de configurare a expirat. Reia operațiunea.', 'info');
        }
        $secret = Session::get('totp_new');
        if (!is_string($secret) || ($this->req->method === 'GET' && isset($this->req->query['nou']))) {
            $secret = Totp::generateSecret();
            Session::set('totp_new', $secret);
        }
        $error = null;
        if ($this->req->isPost()) {
            $code = preg_replace('~\s~', '', $this->in('code', 16)) ?? '';
            $step = preg_match('~^\d{6}$~', $code) ? Totp::verify($secret, $code) : null;
            if ($step === null) {
                $error = 'Codul nu se potrivește. Verifică ora telefonului și introdu codul afișat acum.';
            } else {
                $codes = Totp::recoveryCodes();
                $hashes = array_map(static fn($c) => password_hash(str_replace('-', '', $c), PASSWORD_DEFAULT), $codes);
                $this->app->db()->update('users', [
                    'totp_secret_enc' => Crypto::encrypt($secret), 'totp_enabled' => 1, 'totp_last_step' => $step,
                    'recovery_codes' => json_enc($hashes), 'updated_at' => now_utc(),
                ], 'id = :id', ['id' => $u['id']]);
                Session::forget('totp_new');
                Session::forget('setup_uid');
                Audit::log('2fa.enabled', 'user', (string) $u['id'], [], (int) $u['id']);
                $fresh = $this->app->db()->one('SELECT * FROM {p}users WHERE id = :id', ['id' => $u['id']]);
                if (!$loggedIn || (int) $loggedIn['id'] !== (int) $u['id']) {
                    Auth::complete($fresh);
                }
                Auth::forgetCache();
                Session::set('show_codes', $codes);
                return Response::redirect(url('/admin/profil/coduri'));
            }
        }
        $issuer = Site::brand() ?: 'Radiant';
        return $this->view('admin/2fa_setup', [
            'secret' => trim(chunk_split($secret, 4, ' ')),
            'uri' => Totp::uri($secret, (string) $u['email'], $issuer),
            'error' => $error,
        ], 'Configurează verificarea în doi pași', '', ['scripts' => ['vendor-qrcode.js']])->withStatus($error ? 422 : 200);
    }

    public function forgot(): Response
    {
        $this->checkCsrf();
        $sent = false;
        $values = ['email' => ''];
        if ($this->req->isPost()) {
            $email = mb_strtolower($this->in('email', 190));
            $values['email'] = $email;
            $ip = client_ip();
            $sent = true; // același mesaj indiferent dacă adresa există
            if (!RateLimiter::tooMany('pwreset_ip', $ip, 10, 3600) && !RateLimiter::tooMany('pwreset_mail', $email, 3, 3600)) {
                RateLimiter::hit('pwreset_ip', $ip);
                RateLimiter::hit('pwreset_mail', $email);
                $u = $this->app->db()->one('SELECT * FROM {p}users WHERE email = :e AND active = 1', ['e' => $email]);
                if ($u) {
                    $token = Crypto::token(32);
                    $db = $this->app->db();
                    $db->update('password_resets', ['used_at' => now_utc()], 'user_id = :u AND used_at IS NULL', ['u' => $u['id']]);
                    $db->insert('password_resets', ['user_id' => $u['id'], 'token_hash' => hash('sha256', $token),
                        'expires_at' => gmdate('Y-m-d H:i:s', time() + 3600), 'created_at' => now_utc()]);
                    $link = url('/admin/resetare-parola/' . $token, true);
                    Mailer::simple($u['email'], 'Resetarea parolei', 'Resetarea parolei',
                        '<p>Bună, ' . e($u['name']) . '.</p><p>Am primit o cerere de resetare a parolei pentru contul tău de administrare. '
                        . 'Linkul este valabil 60 de minute și poate fi folosit o singură dată.</p>'
                        . '<p><a href="' . e($link) . '">Alege o parolă nouă</a></p>'
                        . '<p>Dacă nu tu ai cerut resetarea, ignoră acest mesaj. Parola actuală rămâne neschimbată.</p>', 'password_reset');
                    Audit::log('password.reset_requested', 'user', (string) $u['id'], [], (int) $u['id']);
                }
            }
        }
        return $this->view('admin/forgot', ['sent' => $sent, 'values' => $values], 'Parolă uitată');
    }

    public function reset(): Response
    {
        $token = $this->req->param('token');
        $this->checkCsrf();
        $db = $this->app->db();
        $row = $db->one('SELECT r.*, u.email, u.active FROM {p}password_resets r JOIN {p}users u ON u.id = r.user_id
            WHERE r.token_hash = :h', ['h' => hash('sha256', $token)]);
        $valid = $row && !$row['used_at'] && (int) $row['active'] && strtotime($row['expires_at'] . ' UTC') > time();
        if (!$valid) {
            return $this->view('admin/message', ['title' => 'Linkul nu mai este valabil',
                'text' => 'Linkul de resetare a expirat sau a fost deja folosit. Cere unul nou.', 'link' => ['/admin/parola-uitata', 'Cere un link nou']],
                'Link expirat')->withStatus(410);
        }
        $errors = [];
        if ($this->req->isPost()) {
            $pw = (string) ($this->req->post['password'] ?? '');
            $pw2 = (string) ($this->req->post['password2'] ?? '');
            if ($p = Auth::passwordProblem($pw, (string) $row['email'])) {
                $errors['password'] = $p;
            } elseif (!hash_equals($pw, $pw2)) {
                $errors['password2'] = 'Cele două parole nu coincid.';
            }
            if (!$errors) {
                $db->tx(function ($db) use ($row, $pw) {
                    $db->update('users', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'must_change_password' => 0,
                        'failed_count' => 0, 'locked_until' => null, 'updated_at' => now_utc()], 'id = :id', ['id' => $row['user_id']]);
                    $db->update('password_resets', ['used_at' => now_utc()], 'user_id = :u AND used_at IS NULL', ['u' => $row['user_id']]);
                });
                Audit::log('password.reset', 'user', (string) $row['user_id'], [], (int) $row['user_id']);
                return $this->back('/admin/autentificare', 'Parola a fost schimbată. Autentifică-te cu parola nouă.');
            }
        }
        return $this->view('admin/reset', ['errors' => $errors, 'token' => $token], 'Parolă nouă')->withStatus($errors ? 422 : 200);
    }

    public function logout(): Response
    {
        $this->checkCsrf();
        Auth::logout();
        return Response::redirect(url('/admin/autentificare?iesit=1'));
    }

    /** Profil: nume, parolă, verificare în doi pași, coduri de recuperare. */
    public function profile(): Response
    {
        $u = $this->guard('dashboard');
        $db = $this->app->db();
        $errors = [];
        $sub = $this->req->path === '/admin/profil/coduri' ? 'codes' : '';
        if ($sub === 'codes') {
            $codes = Session::get('show_codes');
            Session::forget('show_codes');
            if (!is_array($codes)) {
                return $this->back('/admin/profil');
            }
            return $this->view('admin/recovery_codes', ['codes' => $codes], 'Coduri de recuperare', 'profile');
        }
        if ($this->req->isPost()) {
            $action = $this->in('action', 20);
            $current = (string) ($this->req->post['current'] ?? '');
            $pwOk = password_verify($current, $u['password_hash']);
            if ($action === 'name') {
                $name = $this->in('name', 120);
                if (mb_strlen($name) < 2) {
                    $errors['name'] = 'Scrie numele (cel puțin 2 caractere).';
                } else {
                    $db->update('users', ['name' => $name, 'updated_at' => now_utc()], 'id = :id', ['id' => $u['id']]);
                    $this->audit('profile.updated', 'user', (string) $u['id']);
                    return $this->back('/admin/profil', 'Numele a fost salvat.');
                }
            } elseif ($action === 'password') {
                $pw = (string) ($this->req->post['password'] ?? '');
                if (!$pwOk) {
                    $errors['current'] = 'Parola actuală nu este corectă.';
                } elseif ($p = Auth::passwordProblem($pw, (string) $u['email'])) {
                    $errors['password'] = $p;
                } elseif (!hash_equals($pw, (string) ($this->req->post['password2'] ?? ''))) {
                    $errors['password2'] = 'Cele două parole nu coincid.';
                } elseif (password_verify($pw, $u['password_hash'])) {
                    $errors['password'] = 'Parola nouă trebuie să fie diferită de cea actuală.';
                } else {
                    $db->update('users', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'must_change_password' => 0,
                        'updated_at' => now_utc()], 'id = :id', ['id' => $u['id']]);
                    $fresh = $db->one('SELECT * FROM {p}users WHERE id = :id', ['id' => $u['id']]);
                    Session::regenerate();
                    Session::set('pw_fp', Auth::pwFingerprint($fresh));
                    Auth::forgetCache();
                    $this->audit('password.changed', 'user', (string) $u['id']);
                    return $this->back('/admin/profil', 'Parola a fost schimbată. Celelalte sesiuni deschise au fost închise.');
                }
            } elseif (in_array($action, ['2fa_setup', '2fa_codes', '2fa_off'], true)) {
                if (!$pwOk) {
                    $errors['current_' . $action] = 'Confirmă cu parola actuală.';
                } elseif ($action === '2fa_setup') {
                    Session::forget('totp_new');
                    Session::set('setup_uid', ['id' => (int) $u['id'], 't' => time()]);
                    return Response::redirect(url('/admin/autentificare/configurare-2fa'));
                } elseif ($action === '2fa_codes' && (int) $u['totp_enabled']) {
                    $codes = Totp::recoveryCodes();
                    $db->update('users', ['recovery_codes' => json_enc(array_map(static fn($c) => password_hash(str_replace('-', '', $c), PASSWORD_DEFAULT), $codes))],
                        'id = :id', ['id' => $u['id']]);
                    $this->audit('2fa.codes_regenerated', 'user', (string) $u['id']);
                    Session::set('show_codes', $codes);
                    return Response::redirect(url('/admin/profil/coduri'));
                } elseif ($action === '2fa_off' && $u['role'] !== 'admin') {
                    $db->update('users', ['totp_enabled' => 0, 'totp_secret_enc' => null, 'recovery_codes' => null], 'id = :id', ['id' => $u['id']]);
                    $this->audit('2fa.disabled', 'user', (string) $u['id']);
                    return $this->back('/admin/profil', 'Verificarea în doi pași a fost dezactivată.', 'warn');
                }
            }
        }
        $remaining = count(json_dec($u['recovery_codes'] ?? null, []));
        return $this->view('admin/profile', ['u' => $u, 'errors' => $errors, 'values' => ['name' => $u['name']], 'remaining' => $remaining],
            'Profilul meu', 'profile')->withStatus($errors ? 422 : 200);
    }
}
