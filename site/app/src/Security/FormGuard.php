<?php
declare(strict_types=1);

namespace Radiant\Security;

use Radiant\App;

/**
 * Protecție pentru formularele publice fără cookie-uri:
 * token semnat HMAC (formular + moment), câmp capcană și timp minim de completare.
 * Combinat cu limitarea pe IP (RateLimiter).
 */
final class FormGuard
{
    public const MIN_SECONDS = 3;
    public const MAX_SECONDS = 86400;

    public static function fields(string $form): string
    {
        $ts = (string) time();
        $nonce = bin2hex(random_bytes(8));
        $sig = Crypto::hmac($form . '|' . $ts . '|' . $nonce, 'form');
        $token = $ts . '.' . $nonce . '.' . $sig;
        // Câmpul „website” este ascuns vizual și pentru cititoarele de ecran; oamenii nu îl completează.
        return '<input type="hidden" name="_ft" value="' . e($token) . '">'
            . '<div class="hp" aria-hidden="true"><label>' . e(t('Lasă acest câmp gol')) . ' <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
    }

    /** @return string|null mesaj de eroare sau null dacă e valid */
    public static function check(string $form, array $post, bool $enforceMinTime = true): ?string
    {
        if (!empty($post['website'])) {
            return 'spam';
        }
        $parts = explode('.', (string) ($post['_ft'] ?? ''));
        if (count($parts) !== 3) {
            return 'Formularul a expirat. Reîncarcă pagina și încearcă din nou.';
        }
        [$ts, $nonce, $sig] = $parts;
        if (!ctype_digit($ts) || !hash_equals(Crypto::hmac($form . '|' . $ts . '|' . $nonce, 'form'), $sig)) {
            return 'Formularul a expirat. Reîncarcă pagina și încearcă din nou.';
        }
        $age = time() - (int) $ts;
        if ($age > self::MAX_SECONDS) {
            return 'Formularul a expirat. Reîncarcă pagina și încearcă din nou.';
        }
        if ($enforceMinTime && $age < self::MIN_SECONDS) {
            return 'spam';
        }
        return null;
    }
}
