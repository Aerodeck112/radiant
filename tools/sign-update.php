<?php
/**
 * Semnează un manifest de actualizare (semnătură Ed25519 detașată, base64).
 *
 *   php tools/sign-update.php cale/manifest.json [--key=keys/update-signing.key]
 *
 * Scrie manifest.sig lângă manifest și verifică semnătura cu cheia publică din site/app/config.
 * De obicei nu e nevoie să îl rulezi direct: tools/build-update.php semnează automat.
 */
declare(strict_types=1);

function radiant_load_secret_key(string $file): string
{
    if (!is_file($file)) {
        throw new RuntimeException("Cheia privată nu există: $file (rulează tools/keygen.php)");
    }
    $k = base64_decode(trim((string) file_get_contents($file)), true);
    if ($k === false || strlen($k) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
        throw new RuntimeException("Cheia privată din $file este invalidă.");
    }
    return $k;
}

function radiant_site_public_key(string $root): string
{
    $file = $root . '/site/app/config/update-public-key.php';
    $src = is_file($file) ? (string) file_get_contents($file) : '';
    if (!preg_match("~return '([A-Za-z0-9+/=]+)';~", $src, $m)) {
        throw new RuntimeException('Cheia publică lipsește din site/app/config/update-public-key.php');
    }
    return base64_decode($m[1], true) ?: '';
}

/** Semnează octeții exacți ai manifestului; verifică perechea cu cheia publică a site-ului. */
function radiant_sign_manifest(string $manifestBytes, string $secret, string $root): string
{
    $sig = sodium_crypto_sign_detached($manifestBytes, $secret);
    $pub = radiant_site_public_key($root);
    if (!sodium_crypto_sign_verify_detached($sig, $manifestBytes, $pub)) {
        throw new RuntimeException('Cheia privată nu corespunde cheii publice din site. Pachetul ar fi respins de site.');
    }
    return base64_encode($sig);
}

if (realpath($argv[0] ?? '') === __FILE__) {
    $root = dirname(__DIR__);
    $manifest = null;
    $keyFile = $root . '/keys/update-signing.key';
    foreach (array_slice($argv, 1) as $a) {
        if (str_starts_with($a, '--key=')) {
            $keyFile = substr($a, 6);
        } else {
            $manifest = $a;
        }
    }
    if (!$manifest || !is_file($manifest)) {
        fwrite(STDERR, "Utilizare: php tools/sign-update.php cale/manifest.json [--key=...]\n");
        exit(1);
    }
    try {
        $sig = radiant_sign_manifest((string) file_get_contents($manifest), radiant_load_secret_key($keyFile), $root);
    } catch (Throwable $e) {
        fwrite(STDERR, $e->getMessage() . "\n");
        exit(1);
    }
    file_put_contents(dirname($manifest) . '/manifest.sig', $sig . "\n");
    echo 'Semnat: ' . dirname($manifest) . "/manifest.sig\n";
}
