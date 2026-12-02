<?php
/**
 * Generează perechea de chei Ed25519 pentru semnarea actualizărilor.
 *
 *   php tools/keygen.php [--force]
 *
 * Cheia privată:  keys/update-signing.key  (NU se pune în depozit, în site sau într-o arhivă; doar la dezvoltator)
 * Cheia publică:  site/app/config/update-public-key.php  (livrată cu site-ul; verifică pachetele)
 *
 * Dacă pierzi cheia privată, nu mai poți semna actualizări pentru site-urile deja instalate:
 * va fi nevoie de o reinstalare sau de o actualizare manuală a fișierului cu cheia publică.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$priv = $root . '/keys/update-signing.key';
$pub = $root . '/site/app/config/update-public-key.php';
if (!extension_loaded('sodium')) {
    fwrite(STDERR, "Extensia PHP sodium lipsește.\n");
    exit(1);
}
if (is_file($priv) && !in_array('--force', $argv, true)) {
    fwrite(STDERR, "Cheia privată există deja: $priv\nFolosește --force doar dacă vrei intenționat o cheie nouă (pachetele vechi nu vor mai fi acceptate).\n");
    exit(1);
}
$kp = sodium_crypto_sign_keypair();
$secret = sodium_crypto_sign_secretkey($kp);
$public = sodium_crypto_sign_publickey($kp);
@mkdir(dirname($priv), 0700, true);
$old = umask(0077);
file_put_contents($priv, base64_encode($secret) . "\n");
umask($old);
chmod($priv, 0600);
@mkdir(dirname($pub), 0755, true);
file_put_contents($pub, "<?php\n// Cheia publică Ed25519 pentru verificarea pachetelor de actualizare. Generată de tools/keygen.php.\n"
    . "// Amprentă: " . substr(hash('sha256', $public), 0, 16) . "\ndefined('RADIANT') || exit;\nreturn '" . base64_encode($public) . "';\n");
echo "Cheie privată: $priv (păstreaz-o în siguranță, cu copie offline)\n";
echo "Cheie publică: $pub\n";
echo 'Amprentă: ' . substr(hash('sha256', $public), 0, 16) . "\n";
