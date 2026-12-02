<?php
declare(strict_types=1);

namespace Radiant\Security;

use Radiant\App;

/**
 * Limitare a frecvenței pe fereastră glisantă, stocată în DB (fără Redis).
 * Cheile sunt HMAC, deci IP-urile și adresele nu apar în clar.
 */
final class RateLimiter
{
    public static function key(string $bucket, string $subject): string
    {
        return substr(Crypto::hmac($bucket . '|' . mb_strtolower($subject), 'rl'), 0, 64);
    }

    public static function tooMany(string $bucket, string $subject, int $max, int $windowSeconds): bool
    {
        $db = App::instance()->db();
        $count = (int) $db->value('SELECT COUNT(*) FROM {p}rate_limits WHERE rl_key = :k AND created_at > :since', [
            'k' => self::key($bucket, $subject),
            'since' => gmdate('Y-m-d H:i:s', time() - $windowSeconds),
        ]);
        return $count >= $max;
    }

    public static function hit(string $bucket, string $subject): void
    {
        App::instance()->db()->insert('rate_limits', ['rl_key' => self::key($bucket, $subject), 'created_at' => now_utc()]);
    }

    public static function clear(string $bucket, string $subject): void
    {
        App::instance()->db()->delete('rate_limits', 'rl_key = :k', ['k' => self::key($bucket, $subject)]);
    }
}
