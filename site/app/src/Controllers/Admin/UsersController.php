<?php
declare(strict_types=1);

namespace Radiant\Controllers\Admin;

use Radiant\Http\Response;
use Radiant\Mail\Mailer;
use Radiant\Security\Auth;
use Radiant\Security\Crypto;
use Radiant\Security\Session;

/**
 * Utilizatori (doar administratori). Conturile noi primesc fie o parolă temporară afișată o singură dată,
 * fie o invitație pe e-mail cu link de setare a parolei (același mecanism ca resetarea, valabil 72 de ore).
 * Ultimul administrator activ nu poate fi retrogradat sau dezactivat; nimeni nu își poate modifica propriul rol.
 */
final class UsersController extends AdminController
{
    private const INVITE_HOURS = 72;

    private function activeAdmins(): int
    {
        return (int) $this->app->db()->value("SELECT COUNT(*) FROM {p}users WHERE role = 'admin' AND active = 1");
    }

    public function index(): Response
    {
        $me = $this->guard('users');
        $db = $this->app->db();
        $errors = [];
        $values = ['name' => '', 'email' => '', 'role' => 'sales', 'method' => 'invite'];
        if ($this->req->isPost()) {
            $values = ['name' => $this->in('name', 120), 'email' => mb_strtolower($this->in('email', 190)),
                'role' => $this->in('role', 20), 'method' => $this->in('method', 10)];
            if (mb_strlen($values['name']) < 2) {
                $errors['name'] = 'Scrie numele persoanei.';
            }
            if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Scrie o adresă de e-mail validă.';
            } elseif ($db->value('SELECT 1 FROM {p}users WHERE email = :e', ['e' => $values['email']])) {
                $errors['email'] = 'Există deja un cont cu această adresă.';
            }
            if (!isset(Auth::ROLES[$values['role']])) {
                $errors['role'] = 'Alege un rol.';
            }
            if (!in_array($values['method'], ['invite', 'temp'], true)) {
                $values['method'] = 'invite';
            }
            if (!$errors) {
                $temp = $values['method'] === 'temp' ? $this->tempPassword() : null;
                $id = $db->insert('users', [
                    'email' => $values['email'], 'name' => $values['name'], 'role' => $values['role'],
                    'password_hash' => password_hash($temp ?? Crypto::token(32), PASSWORD_DEFAULT),
                    'must_change_password' => $temp ? 1 : 0, 'active' => 1, 'created_at' => now_utc(), 'updated_at' => now_utc(),
                ]);
                $this->audit('user.created', 'user', (string) $id, ['role' => $values['role'], 'method' => $values['method']]);
                if ($temp) {
                    Session::set('show_temp_pw', ['id' => $id, 'pw' => $temp]);
                    return $this->back('/admin/utilizatori/' . $id);
                }
                $ok = $this->sendInvite($id, $values['email'], $values['name'], true);
                return $this->back('/admin/utilizatori/' . $id, $ok
                    ? 'Contul a fost creat și invitația a fost trimisă. Linkul este valabil ' . self::INVITE_HOURS . ' de ore.'
                    : 'Contul a fost creat, dar invitația nu a putut fi trimisă acum (verifică Setări → E-mail). Poți retrimite invitația din această pagină sau genera o parolă temporară.',
                    $ok ? 'ok' : 'warn');
            }
        }
        $users = $db->all('SELECT id, name, email, role, active, totp_enabled, must_change_password, locked_until, last_login_at, created_at FROM {p}users ORDER BY active DESC, name');
        return $this->view('admin/users/index', ['users' => $users, 'values' => $values, 'errors' => $errors, 'me' => $me],
            'Utilizatori', 'users')->withStatus($errors ? 422 : 200);
    }

    public function edit(): Response
    {
        $me = $this->guard('users');
        $db = $this->app->db();
        $id = (int) $this->req->param('id');
        $u = $db->one('SELECT * FROM {p}users WHERE id = :id', ['id' => $id]);
        if (!$u) {
            $this->notFound();
        }
        $self = (int) $me['id'] === $id;
        $isLastAdmin = $u['role'] === 'admin' && (int) $u['active'] && $this->activeAdmins() <= 1;
        $errors = [];
        $path = '/admin/utilizatori/' . $id;
        if ($this->req->isPost()) {
            $action = $this->in('action', 20);
            switch ($action) {
                case 'save':
                    $name = $this->in('name', 120);
                    $role = $this->in('role', 20);
                    if (mb_strlen($name) < 2) {
                        $errors['name'] = 'Scrie numele persoanei.';
                    }
                    if (!isset(Auth::ROLES[$role])) {
                        $errors['role'] = 'Alege un rol.';
                    } elseif ($role !== $u['role'] && $self) {
                        $errors['role'] = 'Nu îți poți schimba propriul rol. Cere altui administrator.';
                    } elseif ($role !== 'admin' && $isLastAdmin) {
                        $errors['role'] = 'Este singurul administrator activ. Numește alt administrator înainte.';
                    }
                    if (!$errors) {
                        $db->update('users', ['name' => $name, 'role' => $role, 'updated_at' => now_utc()], 'id = :id', ['id' => $id]);
                        $this->audit('user.updated', 'user', (string) $id, $role !== $u['role'] ? ['role' => $u['role'] . ' → ' . $role] : []);
                        return $this->back($path, 'Modificările au fost salvate.' . ($role === 'admin' && !(int) $u['totp_enabled'] ? ' La următoarea autentificare va trebui să activeze verificarea în doi pași.' : ''));
                    }
                    break;
                case 'deactivate':
                    if ($self) {
                        return $this->back($path, 'Nu îți poți dezactiva propriul cont.', 'err');
                    }
                    if ($isLastAdmin) {
                        return $this->back($path, 'Este singurul administrator activ și nu poate fi dezactivat.', 'err');
                    }
                    $db->update('users', ['active' => 0, 'updated_at' => now_utc()], 'id = :id', ['id' => $id]);
                    $db->update('password_resets', ['used_at' => now_utc()], 'user_id = :u AND used_at IS NULL', ['u' => $id]);
                    $this->audit('user.deactivated', 'user', (string) $id);
                    return $this->back($path, 'Contul a fost dezactivat. Sesiunile deschise ale persoanei s-au închis.', 'warn');
                case 'activate':
                    $db->update('users', ['active' => 1, 'failed_count' => 0, 'locked_until' => null, 'updated_at' => now_utc()], 'id = :id', ['id' => $id]);
                    $this->audit('user.activated', 'user', (string) $id);
                    return $this->back($path, 'Contul a fost reactivat.');
                case 'reset_2fa':
                    if ($self) {
                        return $this->back($path, 'Pentru propriul cont folosește pagina Profil.', 'err');
                    }
                    $db->update('users', ['totp_enabled' => 0, 'totp_secret_enc' => null, 'recovery_codes' => null, 'totp_last_step' => 0, 'updated_at' => now_utc()], 'id = :id', ['id' => $id]);
                    $this->audit('user.2fa_reset', 'user', (string) $id);
                    return $this->back($path, $u['role'] === 'admin'
                        ? 'Verificarea în doi pași a fost resetată. La următoarea autentificare persoana va configura din nou aplicația.'
                        : 'Verificarea în doi pași a fost dezactivată. Persoana o poate activa din nou din profilul ei.', 'warn');
                case 'unlock':
                    $db->update('users', ['failed_count' => 0, 'locked_until' => null], 'id = :id', ['id' => $id]);
                    $this->audit('user.unlocked', 'user', (string) $id);
                    return $this->back($path, 'Contul a fost deblocat.');
                case 'invite':
                    $ok = $this->sendInvite($id, (string) $u['email'], (string) $u['name'], false);
                    return $this->back($path, $ok ? 'Am trimis linkul de setare a parolei (valabil ' . self::INVITE_HOURS . ' de ore).' : 'E-mailul nu a putut fi trimis acum. Verifică Setări → E-mail sau generează o parolă temporară.', $ok ? 'ok' : 'err');
                case 'temp_password':
                    if ($self) {
                        return $this->back($path, 'Pentru propriul cont folosește pagina Profil.', 'err');
                    }
                    $temp = $this->tempPassword();
                    $db->update('users', ['password_hash' => password_hash($temp, PASSWORD_DEFAULT), 'must_change_password' => 1,
                        'failed_count' => 0, 'locked_until' => null, 'updated_at' => now_utc()], 'id = :id', ['id' => $id]);
                    $this->audit('user.temp_password', 'user', (string) $id);
                    Session::set('show_temp_pw', ['id' => $id, 'pw' => $temp]);
                    return $this->back($path);
            }
        }
        $temp = Session::get('show_temp_pw');
        Session::forget('show_temp_pw');
        $temp = is_array($temp) && (int) $temp['id'] === $id ? (string) $temp['pw'] : null;
        $activity = $db->all('SELECT action, entity, entity_id, created_at FROM {p}audit_log WHERE user_id = :u ORDER BY id DESC LIMIT 12', ['u' => $id]);
        $invitePending = (bool) $db->value('SELECT 1 FROM {p}password_resets WHERE user_id = :u AND used_at IS NULL AND expires_at > :n', ['u' => $id, 'n' => now_utc()]);
        return $this->view('admin/users/edit', ['u' => $u, 'errors' => $errors, 'self' => $self, 'isLastAdmin' => $isLastAdmin,
            'temp' => $temp, 'activity' => $activity, 'invitePending' => $invitePending,
            'values' => ['name' => $this->req->isPost() ? $this->in('name', 120) : $u['name'], 'role' => $this->req->isPost() ? $this->in('role', 20) : $u['role']]],
            'Utilizator: ' . $u['name'], 'users')->withStatus($errors ? 422 : 200);
    }

    /** Parolă temporară lizibilă: 4 grupuri de câte 4 caractere, fără caractere ambigue. */
    private function tempPassword(): string
    {
        $alpha = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $out = [];
        for ($g = 0; $g < 4; $g++) {
            $s = '';
            for ($i = 0; $i < 4; $i++) {
                $s .= $alpha[random_int(0, strlen($alpha) - 1)];
            }
            $out[] = $s;
        }
        return implode('-', $out);
    }

    private function sendInvite(int $id, string $email, string $name, bool $new): bool
    {
        $db = $this->app->db();
        $token = Crypto::token(32);
        $db->update('password_resets', ['used_at' => now_utc()], 'user_id = :u AND used_at IS NULL', ['u' => $id]);
        $db->insert('password_resets', ['user_id' => $id, 'token_hash' => hash('sha256', $token),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + self::INVITE_HOURS * 3600), 'created_at' => now_utc()]);
        $link = url('/admin/resetare-parola/' . $token, true);
        $qid = Mailer::simple($email, $new ? 'Contul tău de administrare' : 'Setează parola contului', $new ? 'Ai primit acces la administrarea site-ului' : 'Setează parola',
            '<p>Bună, ' . e($name) . '.</p><p>' . ($new ? 'Ți-a fost creat un cont în administrarea site-ului.' : 'Un administrator ți-a trimis un link pentru a seta parola contului.')
            . ' Alege o parolă din linkul de mai jos (valabil ' . self::INVITE_HOURS . ' de ore, de unică folosință).</p>'
            . '<p><a href="' . e($link) . '">Setează parola</a></p><p>Adresa de autentificare: ' . e(url('/admin/autentificare', true)) . '</p>', 'invite');
        $this->audit('user.invite_sent', 'user', (string) $id);
        return $db->value('SELECT status FROM {p}email_queue WHERE id = :id', ['id' => $qid]) === 'sent';
    }
}
