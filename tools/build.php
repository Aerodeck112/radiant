<?php
/**
 * Construiește arhiva de instalare pentru cPanel.
 *
 *   php tools/build.php [--suffix=preview]
 *
 * Rezultat: releases/radiant-consulting-install-v{versiune}[-sufix].zip
 * Conținutul arhivei se extrage direct în directorul public al domeniului (public_html sau directorul unui addon domain).
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$site = $root . '/site';
$version = (string) (static function () use ($site) {
    define('RADIANT', true);
    return require $site . '/app/version.php';
})();
$suffix = '';
foreach ($argv as $a) {
    if (preg_match('~^--suffix=([a-z0-9-]+)$~', $a, $m)) {
        $suffix = '-' . $m[1];
    }
}

// Fișiere care nu intră niciodată într-o arhivă (date locale, secrete, fișiere de test).
$exclude = [
    '~^app/storage-path\.php$~',
    '~^app/storage(/|$)~',
    '~^app/install-code\.php$~',
    '~^app/install-attempts\.php$~',
    '~^uploads/(?!\.htaccess$|index\.html$).+~',
    '~(^|/)\.DS_Store$~',
    '~(^|/)Thumbs\.db$~',
    '~\.(log|sql|bak|swp)$~',
];

// Fără cheia publică, site-ul instalat nu ar putea verifica actualizările semnate.
if (!is_file($site . '/app/config/update-public-key.php')) {
    fwrite(STDERR, "Lipsește site/app/config/update-public-key.php. Rulează întâi: php tools/keygen.php\n");
    exit(1);
}

@mkdir($root . '/releases', 0755, true);
$out = $root . '/releases/radiant-consulting-install-v' . $version . $suffix . '.zip';
@unlink($out);
$zip = new ZipArchive();
if ($zip->open($out, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Nu pot crea $out\n");
    exit(1);
}
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($site, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
$count = 0;
foreach ($it as $file) {
    $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($site) + 1));
    foreach ($exclude as $re) {
        if (preg_match($re, $rel)) {
            continue 2;
        }
    }
    if ($file->isLink()) {
        fwrite(STDERR, "Legătură simbolică ignorată: $rel\n");
        continue;
    }
    if ($file->isDir()) {
        $zip->addEmptyDir($rel);
        continue;
    }
    $zip->addFile($file->getPathname(), $rel);
    $zip->setExternalAttributesName($rel, ZipArchive::OPSYS_UNIX, 0644 << 16);
    $count++;
}
// Directorul uploads trebuie să existe după extragere.
$zip->addEmptyDir('uploads');
$zip->close();
printf("%s\n%d fișiere, %.1f KB, sha256 %s\n", $out, $count, filesize($out) / 1024, hash_file('sha256', $out));
