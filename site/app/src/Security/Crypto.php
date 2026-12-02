<?php
declare(strict_types=1);

namespace Radiant\Security;

use Radiant\App;

/**
 * Criptare simetrică autentificată (libsodium secretbox) și HMAC cu cheia aplicației.
 */
final class Crypto
{
    public static function encrypt(string $plain, ?string $key = null): string
    {
        $key ??= App::instance()->key();
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return 'v1:' . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, $key));
    }

    public static function decrypt(?string $enc, ?string $key = null): ?string
    {
        if (!$enc || !str_starts_with($enc, 'v1:')) {
            return null;
        }
        $key ??= App::instance()->key();
        $raw = base64_decode(substr($enc, 3), true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return null;
        }
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $key);
        return $plain === false ? null : $plain;
    }

    public static function hmac(string $data, string $purpose = 'general'): string
    {
        return hash_hmac('sha256', $purpose . '|' . $data, App::instance()->key());
    }

    public static function token(int $bytes = 32): string
    {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }

    /** Hash pentru adrese e-mail în lista de suprimare (supraviețuiește ștergerii contactului). */
    public static function emailHash(string $email): string
    {
        return self::hmac(mb_strtolower(trim($email)), 'email');
    }
}
