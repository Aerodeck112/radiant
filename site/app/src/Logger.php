<?php
declare(strict_types=1);

namespace Radiant;

/**
 * Jurnal simplu pe fișiere, cu rotire lunară.
 * Cheile sensibile (parole, tokenuri, valori financiare) sunt eliminate automat din context.
 */
final class Logger
{
    private const SENSITIVE = ['password', 'pass', 'parola', 'token', 'secret', 'smtp_pass', 'revenue', 'profit',
        'answers', 'financial', 'cifra', 'body', 'code', 'totp', 'key'];

    public static function write(string $dir, string $channel, string $message, array $context = []): void
    {
        $channel = preg_replace('~[^a-z0-9_-]~', '', strtolower($channel)) ?: 'app';
        $file = $dir . '/' . $channel . '-' . gmdate('Y-m') . '.log';
        $line = gmdate('c') . ' ' . self::clean($message);
        if ($context) {
            $line .= ' ' . json_encode(self::scrub($context), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        @file_put_contents($file, $line . "\n", FILE_APPEND | LOCK_EX);
    }

    public static function scrub(array $context): array
    {
        $out = [];
        foreach ($context as $k => $v) {
            $lk = strtolower((string) $k);
            foreach (self::SENSITIVE as $s) {
                if (str_contains($lk, $s)) {
                    $out[$k] = '[ascuns]';
                    continue 2;
                }
            }
            $out[$k] = is_array($v) ? self::scrub($v) : (is_string($v) ? self::clean(mb_substr($v, 0, 300)) : $v);
        }
        return $out;
    }

    private static function clean(string $s): string
    {
        return str_replace(["\r", "\n"], ' ', $s);
    }
}
