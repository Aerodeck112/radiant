<?php
declare(strict_types=1);

namespace Radiant\Security;

use Radiant\App;
use Radiant\Audit;

/**
 * Autentificare, roluri și permisiuni. Permisiunile se verifică pe server la fiecare operațiune.
 */
final class Auth
{
    public const ROLES = [
        'admin' => 'Administrator',
        'sales' => 'Consultant comercial',
        'editor' => 'Editor',
    ];

    /** Matricea de permisiuni. Administratorul are toate permisiunile. */
    public const PERMISSIONS = [
        'sales' => ['dashboard', 'crm.view', 'crm.edit', 'crm.financial', 'export', 'marketing', 'email.log'],
        'editor' => ['dashboard', 'content', 'media', 'diagnostic.edit'],
    ];

    public const MAX_FAILS = 5;
    public const LOCK_MINUTES = 15;

    private static ?array $user = null;

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        $id = (int) Session::get('user_id', 0);
        if ($id <= 0) {
            return null;
        }
        $u = App::instance()->db()->one('SELECT * FROM {p}users WHERE id = :id AND active = 1', ['id' => $id]);
        if (!$u || (string) Session::get('pw_fp') !== self::pwFingerprint($u)) {
            // Parola a fost schimbată sau contul dezactivat: sesiunea nu mai e validă.
            Session::destroy();
            return null;
        }
        return self::$user = $u;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function can(string $perm, ?array $user = null): bool
    {
        $user ??= self::user();
        if (!$user) {
            return false;
        }
        if ($user['role'] === 'admin') {
            return true;
        }
        return in_array($perm, self::PERMISSIONS[$user['role']] ?? [], true);
    }

    public static function pwFingerprint(array $u): string
    {
        return substr(hash('sha256', (string) $u['password_hash'] . '|' . (string) $u['id']), 0, 32);
    }

    /**
     * Pasul 1 al autentificării (e-mail + parolă).
     * @return array{status: string, user?: array}
     */
    public static function attemptPassword(string $email, string $password): array
    {
        $db = App::instance()->db();
        $ip = client_ip();
        $email = mb_strtolower(trim($email));
        if (RateLimiter::tooMany('login_ip', $ip, 30, 900)) {
            return ['status' => 'throttled'];
        }
        RateLimiter::hit('login_ip', $ip);
        $u = $db->one('SELECT * FROM {p}users WHERE email = :e', ['e' => $email]);
        if (!$u || !(int) $u['active']) {
            // Timp constant aproximativ pentru a nu dezvălui existența contului.
            password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
            Audit::log('login.failed', 'user', null, ['email_hash' => substr(Crypto::emailHash($email), 0, 12)]);
            return ['status' => 'invalid'];
        }
        if ($u['locked_until'] && strtotime($u['locked_until'] . ' UTC') > time()) {
            return ['status' => 'locked'];
        }
        if (!password_verify($password, $u['password_hash'])) {
            $fails = (int) $u['failed_count'] + 1;
            $data = ['failed_count' => $fails];
            if ($fails >= self::MAX_FAILS) {
                $data['locked_until'] = gmdate('Y-m-d H:i:s', time() + self::LOCK_MINUTES * 60);
                $data['failed_count'] = 0;
                Audit::log('login.locked', 'user', (string) $u['id'], [], (int) $u['id']);
            }
            $db->update('users', $data, 'id = :id', ['id' => $u['id']]);
            Audit::log('login.failed', 'user', (string) $u['id'], [], null);
            return ['status' => 'invalid'];
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            $db->update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = :id', ['id' => $u['id']]);
            $u = $db->one('SELECT * FROM {p}users WHERE id = :id', ['id' => $u['id']]);
        }
        return ['status' => 'ok', 'user' => $u];
    }

    /** Finalizează autentificarea după parolă (+ 2FA dacă e cazul). */
    public static function complete(array $u): void
    {
        Session::regenerate();
        Session::forget('pending_uid');
        Session::forget('setup_uid');
        Session::set('user_id', (int) $u['id']);
        Session::set('pw_fp', self::pwFingerprint($u));
        App::instance()->db()->update('users', ['failed_count' => 0, 'locked_until' => null, 'last_login_at' => now_utc()],
            'id = :id', ['id' => $u['id']]);
        self::$user = null;
        Audit::log('login.success', 'user', (string) $u['id'], [], (int) $u['id']);
    }

    public static function logout(): void
    {
        $id = self::id();
        if ($id) {
            Audit::log('logout', 'user', (string) $id, [], $id);
        }
        Session::destroy();
        self::$user = null;
    }

    public static function forgetCache(): void
    {
        self::$user = null;
    }

    /** Politica de parolă: minim 12 caractere, fără să fie identică cu e-mailul. */
    public static function passwordProblem(string $pw, string $email = ''): ?string
    {
        if (mb_strlen($pw) < 12) {
            return 'Parola trebuie să aibă cel puțin 12 caractere.';
        }
        if (mb_strlen($pw) > 200) {
            return 'Parola este prea lungă.';
        }
        if ($email !== '' && mb_strtolower($pw) === mb_strtolower($email)) {
            return 'Parola nu poate fi identică cu adresa de e-mail.';
        }
        if (count(array_unique(mb_str_split($pw))) < 5) {
            return 'Parola este prea simplă. Folosește o frază sau o combinație mai variată.';
        }
        return null;
    }

    /** Verifică TOTP sau un cod de recuperare pentru utilizator. */
    public static function verifySecondFactor(array $u, string $code): bool
    {
        $db = App::instance()->db();
        $code = trim($code);
        $secret = Crypto::decrypt($u['totp_secret_enc'] ?? null);
        if ($secret && preg_match('~^\d{6}$~', preg_replace('~\s~', '', $code) ?? '')) {
            $step = Totp::verify($secret, $code, (int) $u['totp_last_step']);
            if ($step !== null) {
                $db->update('users', ['totp_last_step' => $step], 'id = :id', ['id' => $u['id']]);
                return true;
            }
            return false;
        }
        $norm = strtoupper(preg_replace('~[^A-Za-z0-9]~', '', $code) ?? '');
        if (strlen($norm) === 10) {
            $hashes = json_dec($u['recovery_codes'], []);
            foreach ($hashes as $i => $h) {
                if (password_verify($norm, $h)) {
                    unset($hashes[$i]);
                    $db->update('users', ['recovery_codes' => json_enc(array_values($hashes))], 'id = :id', ['id' => $u['id']]);
                    Audit::log('2fa.recovery_used', 'user', (string) $u['id'], ['remaining' => count($hashes)], (int) $u['id']);
                    return true;
                }
            }
        }
        return false;
    }
}
