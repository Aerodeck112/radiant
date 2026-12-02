<?php
/**
 * Construiește un pachet de actualizare semnat, ca diferență între două versiuni ale site-ului.
 *
 *   php tools/build-update.php --from=<director sau referință git> [--to=site] [--overlay=dir]
 *       [--version=1.0.1] [--min-version=1.0.0] [--changelog=fisier.txt] [--out=cale.zip] [--key=keys/update-signing.key]
 *
 *   --from      versiunea instalată la client: un director (ex. o arhivă de instalare dezarhivată)
 *               sau o referință git (tag/commit) din care se ia directorul site/
 *   --to        directorul cu noua versiune (implicit: site)
 *   --overlay   director suprapus peste --to (fișierele lui au prioritate); un changelog.txt din rădăcina lui
 *               devine lista de noutăți, dacă nu se dă --changelog
 *   --version   versiunea așteptată; trebuie să coincidă cu app/version.php din noua versiune
 *
 * Rezultat implicit: releases/radiant-consulting-update-v<versiune>.zip
 */
declare(strict_types=1);

require __DIR__ . '/sign-update.php';

$root = dirname(__DIR__);
$opt = ['to' => $root . '/site', 'key' => $root . '/keys/update-signing.key'];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('~^--([a-z-]+)=(.*)$~', $a, $m)) {
        $opt[$m[1]] = $m[2];
    }
}
function fail(string $msg): never
{
    fwrite(STDERR, "EROARE: $msg\n");
    exit(1);
}
if (empty($opt['from'])) {
    fail('lipsește --from (director sau referință git a versiunii instalate).');
}

// Aceleași excluderi ca la arhiva de instalare + căile pe care o actualizare nu le poate atinge.
const EXCLUDE = [
    '~^app/storage-path\.php$~', '~^app/storage(/|$)~', '~^app/install-code\.php$~', '~^app/install-attempts\.php$~',
    '~^app/config\.php$~', '~^uploads(/|$)~', '~(^|/)\.DS_Store$~', '~(^|/)Thumbs\.db$~', '~\.(log|sql|bak|swp)$~', '~(^|/)\.rad-tmp-~',
];
const ALLOWED = '~^(index\.php|\.htaccess|robots\.txt|favicon\.ico|app/.+|assets/.+|install/.+|recover/.+)$~';

function scan(string $dir): array
{
    $out = [];
    if (!is_dir($dir)) {
        return $out;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen(rtrim($dir, '/')) + 1));
        if ($f->isLink()) {
            fwrite(STDERR, "Legătură simbolică ignorată: $rel\n");
            continue;
        }
        if (!$f->isFile()) {
            continue;
        }
        foreach (EXCLUDE as $re) {
            if (preg_match($re, $rel)) {
                continue 2;
            }
        }
        $out[$rel] = $f->getPathname();
    }
    return $out;
}

function allowed(string $rel): bool
{
    return preg_match(ALLOWED, $rel) === 1 && !preg_match('~(^|/)\.\.?(/|$)~', $rel) && preg_match('~^[A-Za-z0-9._/-]+$~', $rel) === 1
        && !preg_match('~(^|/)\.(?!htaccess$)~', $rel);
}

function version_of(array $tree): string
{
    if (!isset($tree['app/version.php']) || !preg_match("~return\s+'(\d+\.\d+\.\d+)'~", (string) file_get_contents($tree['app/version.php']), $m)) {
        fail('nu găsesc app/version.php cu o versiune validă.');
    }
    return $m[1];
}

// Versiunea veche
$tmp = null;
$fromDir = $opt['from'];
if (!is_dir($fromDir)) {
    $tmp = sys_get_temp_dir() . '/radiant-from-' . bin2hex(random_bytes(4));
    mkdir($tmp, 0700, true);
    $cmd = 'git -C ' . escapeshellarg($root) . ' archive ' . escapeshellarg($fromDir) . ' site | tar -x -C ' . escapeshellarg($tmp);
    exec($cmd . ' 2>&1', $o, $rc);
    if ($rc !== 0 || !is_dir($tmp . '/site')) {
        fail("nu pot extrage referința git „{$opt['from']}”: " . implode(' ', $o));
    }
    $fromDir = $tmp . '/site';
}
$from = scan($fromDir);
$to = scan($opt['to']);
$overlayDir = $opt['overlay'] ?? null;
if ($overlayDir) {
    if (!is_dir($overlayDir)) {
        fail("directorul overlay nu există: $overlayDir");
    }
    foreach (scan($overlayDir) as $rel => $abs) {
        if (allowed($rel)) {
            $to[$rel] = $abs;
        }
    }
}
$fromVersion = version_of($from);
$toVersion = version_of($to);
if (!empty($opt['version']) && $opt['version'] !== $toVersion) {
    fail("--version={$opt['version']}, dar app/version.php din noua versiune conține $toVersion.");
}
if (version_compare($toVersion, $fromVersion, '<=')) {
    fail("versiunea nouă ($toVersion) trebuie să fie mai mare decât cea veche ($fromVersion).");
}

// Cheia privată nu are voie să apară în niciun fișier livrat.
$secret = radiant_load_secret_key($opt['key']);
$secretB64 = base64_encode($secret);

$files = [];
foreach ($to as $rel => $abs) {
    if (!allowed($rel)) {
        fwrite(STDERR, "Ignorat (cale nepermisă într-o actualizare): $rel\n");
        continue;
    }
    $data = (string) file_get_contents($abs);
    if (str_contains($data, $secretB64) || str_contains($data, substr($secretB64, 0, 40))) {
        fail("fișierul $rel conține cheia privată!");
    }
    $sha = hash('sha256', $data);
    if (!isset($from[$rel]) || hash_file('sha256', $from[$rel]) !== $sha) {
        $files[$rel] = ['path' => $rel, 'sha256' => $sha, 'size' => strlen($data)];
    }
}
ksort($files);
$delete = [];
foreach (array_keys($from) as $rel) {
    if (!isset($to[$rel]) && allowed($rel)) {
        $delete[] = $rel;
    }
}
sort($delete);
$migrations = [];
foreach (array_keys($files) as $rel) {
    if (preg_match('~^app/migrations/(\d{4}_[a-z0-9_]+)\.php$~', $rel, $m) && !isset($from[$rel])) {
        $migrations[] = $m[1];
    }
}
sort($migrations);

// Noutăți
$changelog = [];
$clFile = $opt['changelog'] ?? ($overlayDir && is_file($overlayDir . '/changelog.txt') ? $overlayDir . '/changelog.txt' : null);
if ($clFile) {
    foreach (file($clFile, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        $line = trim(preg_replace('~^[-*•]\s*~u', '', trim($line)) ?? '');
        if ($line !== '' && !str_starts_with($line, '#')) {
            $changelog[] = $line;
        }
    }
}

$manifest = [
    'format' => 1,
    'app' => 'radiant-consulting',
    'version' => $toVersion,
    'min_version' => $opt['min-version'] ?? $fromVersion,
    'created_at' => gmdate('c'),
    'changelog' => $changelog,
    'files' => array_values($files),
    'delete' => $delete,
    'migrations' => $migrations,
];
$manifestBytes = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
try {
    $sig = radiant_sign_manifest($manifestBytes, $secret, $root);
} catch (Throwable $e) {
    fail($e->getMessage());
}

$out = $opt['out'] ?? ($root . '/releases/radiant-consulting-update-v' . $toVersion . '.zip');
@mkdir(dirname($out), 0755, true);
@unlink($out);
$zip = new ZipArchive();
if ($zip->open($out, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fail("nu pot crea $out");
}
$zip->addFromString('manifest.json', $manifestBytes);
$zip->addFromString('manifest.sig', $sig . "\n");
foreach ($files as $rel => $f) {
    $zip->addFile($to[$rel], 'files/' . $rel);
    $zip->setExternalAttributesName('files/' . $rel, ZipArchive::OPSYS_UNIX, 0644 << 16);
}
$zip->close();
if ($tmp) {
    exec('rm -rf ' . escapeshellarg($tmp));
}
printf("%s\nVersiune %s → %s (minim %s) · %d fișiere · %d ștergeri · migrații: %s\nsha256 %s\n", $out, $fromVersion, $toVersion,
    $manifest['min_version'], count($files), count($delete), $migrations ? implode(', ', $migrations) : 'niciuna', hash_file('sha256', $out));
