<?php
/**
 * Generează pachetele de actualizare negative folosite de traseul 8, pornind de la pachetul valid.
 * Are nevoie de cheia privată (doar pe calculatorul dezvoltatorului): keys/update-signing.key.
 *
 *   php tests/e2e/make-bad-updates.php releases/radiant-consulting-update-v1.0.1.zip tests/e2e/.packages
 */
$root = dirname(__DIR__, 2);
require $root . '/tools/sign-update.php';
[$src, $out] = [$argv[1] ?? '', $argv[2] ?? ''];
if (!is_file($src) || $out === '') {
    fwrite(STDERR, "Utilizare: php make-bad-updates.php <update.zip> <director>\n");
    exit(1);
}
@mkdir($out, 0775, true);
$secret = radiant_load_secret_key($root . '/keys/update-signing.key');
$json = static fn(array $m): string => json_encode($m, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$write = static function (string $name, array $entries, array $links = []) use ($out): void {
    $f = $out . '/' . $name;
    is_file($f) && unlink($f);
    $z = new ZipArchive();
    $z->open($f, ZipArchive::CREATE);
    foreach ($entries as $n => $d) {
        $z->addFromString($n, $d);
        if (in_array($n, $links, true)) {
            $z->setExternalAttributesName($n, ZipArchive::OPSYS_UNIX, (0120777 << 16));
        }
    }
    $z->close();
};
$z = new ZipArchive();
$z->open($src);
$entries = [];
for ($i = 0; $i < $z->numFiles; $i++) {
    $entries[$z->getNameIndex($i)] = $z->getFromIndex($i);
}
$z->close();
$manifest = json_decode($entries['manifest.json'], true);
$signed = static function (array $m, array $extra = []) use ($entries, $json, $secret, $root): array {
    $mb = $json($m);
    return array_merge($entries, ['manifest.json' => $mb, 'manifest.sig' => radiant_sign_manifest($mb, $secret, $root)], $extra);
};
$firstFile = 'files/' . $manifest['files'][0]['path'];

// 1. Un octet schimbat într-un fișier (suma de control nu mai corespunde)
$t = $entries; $t[$firstFile][20] = $t[$firstFile][20] === 'x' ? 'y' : 'x';
$write('tampered-file.zip', $t);
// 2. Manifest modificat după semnare
$t = $entries; $t['manifest.json'] = str_replace('"version"', '"version" ', $t['manifest.json']);
$write('tampered-manifest.zip', $t);
// 3. Semnat cu altă cheie
$kp = sodium_crypto_sign_keypair(); $t = $entries;
$t['manifest.sig'] = base64_encode(sodium_crypto_sign_detached($t['manifest.json'], sodium_crypto_sign_secretkey($kp)));
$write('wrong-key.zip', $t);
// 4. Versiune mai veche, semnată corect (downgrade)
$m = $manifest; $m['version'] = '0.9.9'; $m['min_version'] = '0.0.0';
$write('older.zip', $signed($m));
// 5. Cale nepermisă (fișierul care indică directorul privat), semnată corect
$m = $manifest; $evil = "<?php return '/tmp';";
$m['files'][] = ['path' => 'app/storage-path.php', 'sha256' => hash('sha256', $evil), 'size' => strlen($evil)];
$write('forbidden-path.zip', $signed($m, ['files/app/storage-path.php' => $evil]));
// 6. Traversare de cale, semnată corect
$m = $manifest; $m['files'][] = ['path' => 'app/../../x.php', 'sha256' => hash('sha256', 'x'), 'size' => 1];
$write('traversal.zip', $signed($m, ['files/app/../../x.php' => 'x']));
// 7. Legătură simbolică în arhivă
$m = $manifest; $target = '/etc/passwd';
$m['files'][] = ['path' => 'app/link.php', 'sha256' => hash('sha256', $target), 'size' => strlen($target)];
$write('symlink.zip', $signed($m, ['files/app/link.php' => $target]), ['files/app/link.php']);
// 8. Încărcare întreruptă: arhivă trunchiată la jumătate
$raw = file_get_contents($src);
file_put_contents($out . '/truncated.zip', substr($raw, 0, intdiv(strlen($raw), 2)));
// 9. Nu este o arhivă
file_put_contents($out . '/not-a-zip.zip', "Acesta nu este un pachet.\n");
echo "9 pachete negative în $out\n";
