<?php
declare(strict_types=1);

namespace Radiant\Security;

use Radiant\App;

/**
 * Sesiuni doar pentru administrare. Site-ul public nu setează cookie-uri.
 */
final class Session
{
    public const IDLE = 1800;      // 30 de minute de inactivitate
    public const ABSOLUTE = 43200; // 12 ore

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        if (PHP_SAPI === 'cli') {
            $_SESSION ??= [];
            return;
        }
        if (App::hasInstance()) {
            $dir = App::instance()->ensureDir('sessions');
            if (is_writable($dir)) {
                session_save_path($dir);
            }
            ini_set('session.gc_maxlifetime', (string) self::ABSOLUTE);
            ini_set('session.gc_probability', '1');
            ini_set('session.gc_divisor', '100');
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.sid_length', '48');
        ini_set('session.sid_bits_per_character', '6');
        $base = App::hasInstance() ? App::instance()->basePath() : '';
        session_name(is_https() ? '__Host-rac' : 'rac_admin');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => is_https() ? '/' : ($base . '/'),
            'secure' => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        $now = time();
        $started = (int) ($_SESSION['_started'] ?? 0);
        $last = (int) ($_SESSION['_last'] ?? 0);
        if ($started && (($now - $last) > self::IDLE || ($now - $started) > self::ABSOLUTE)) {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['_expired'] = true;
        }
        $_SESSION['_started'] = $started ?: $now;
        $_SESSION['_last'] = $now;
    }

    public static function regenerate(): void
    {
        self::start();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['_started'] = time();
        unset($_SESSION['_csrf']);
    }

    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'],
                'httponly' => true, 'samesite' => $p['samesite'] ?? 'Lax']);
            session_destroy();
        }
    }

    public static function flash(string $type, string $message): void
    {
        self::start();
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    public static function takeFlash(): array
    {
        self::start();
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $f;
    }

    public static function get(string $k, mixed $d = null): mixed
    {
        self::start();
        return $_SESSION[$k] ?? $d;
    }

    public static function set(string $k, mixed $v): void
    {
        self::start();
        $_SESSION[$k] = $v;
    }

    public static function forget(string $k): void
    {
        self::start();
        unset($_SESSION[$k]);
    }
}
