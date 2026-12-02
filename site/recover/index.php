<?php
/**
 * Radiant — recuperare de urgență după o actualizare nereușită.
 *
 * Funcționează independent de aplicație: citește doar configurația privată și folosește clasa Restorer
 * salvată în backup (versiunea de dinaintea actualizării). Accesul cere codul din fișierul
 * recovery-code.php aflat în directorul privat (citibil doar cu acces la hosting).
 */
declare(strict_types=1);

const RADIANT = true;
const MAX_FAILS = 5;
const WINDOW = 900;

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

$root = dirname(__DIR__);
$app = $root . '/app';

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function page(string $title, string $body): never
{
    echo '<!DOCTYPE html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow"><title>' . h($title) . ' · Recuperare Radiant</title>'
        . '<link rel="stylesheet" href="recover.css"></head><body><main class="card"><p class="brand">Radiant · recuperare</p>'
        . '<h1>' . h($title) . '</h1>' . $body . '</main></body></html>';
    exit;
}

// Directorul privat
$pointer = $app . '/storage-path.php';
$storage = is_file($pointer) ? (static fn() => require $pointer)() : null;
if (!is_string($storage) || !is_dir($storage) || !is_file($storage . '/config.php')) {
    page('Site-ul nu este instalat', '<p>Nu există o instalare de recuperat. Pentru instalare, deschide <a href="../install/">/install/</a>.</p>');
}
$storage = rtrim($storage, '/');
$config = (static fn() => require $storage . '/config.php')();
$config = is_array($config) ? $config : [];
$logDir = $storage . '/logs';

function rlog(string $dir, string $msg): void
{
    @is_dir($dir) || @mkdir($dir, 0750, true);
    @file_put_contents($dir . '/recover.log', gmdate('c') . ' ' . ($_SERVER['REMOTE_ADDR'] ?? '-') . ' ' . $msg . "\n", FILE_APPEND | LOCK_EX);
}

// Codul de recuperare (același format ca la Updater::recoveryCode)
$codeFile = $storage . '/recovery-code.php';
if (!is_file($codeFile)) {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $parts = [];
    for ($p = 0; $p < 3; $p++) {
        $s = '';
        for ($i = 0; $i < 4; $i++) {
            $s .= $alphabet[random_int(0, 31)];
        }
        $parts[] = $s;
    }
    @file_put_contents($codeFile, "<?php exit; ?>\nCod pentru pagina de recuperare Radiant (/recover/). Nu îl publica.\nCOD: " . implode('-', $parts) . "\n", LOCK_EX);
    @chmod($codeFile, 0640);
}
$expected = preg_match('~COD:\s*([A-Z0-9-]{14})~', (string) @file_get_contents($codeFile), $mm) ? $mm[1] : null;
if (!$expected) {
    page('Recuperare indisponibilă', '<p>Nu pot citi sau crea fișierul cu codul de recuperare în directorul privat. Verifică permisiunile directorului <code>' . h(basename($storage)) . '</code>.</p>');
}

// Limitarea încercărilor (fișier, fără bază de date)
$attemptsFile = $storage . '/locks/recover-attempts.json';
@is_dir(dirname($attemptsFile)) || @mkdir(dirname($attemptsFile), 0750, true);
$fails = array_values(array_filter((array) json_decode((string) @file_get_contents($attemptsFile), true), static fn($t) => is_int($t) && $t > time() - WINDOW));
$blocked = count($fails) >= MAX_FAILS;

$codeHelp = '<p class="small">Codul se află în fișierul <code>recovery-code.php</code> din directorul privat <code>' . h(basename($storage))
    . '</code>, aflat lângă <code>public_html</code>. În cPanel → File Manager, selectează fișierul și apasă „View”; copiază codul de pe rândul care începe cu <code>COD:</code>.</p>';
$loginForm = static fn(string $err = '') => ($err ? '<p class="err" role="alert">' . h($err) . '</p>' : '')
    . '<p>Pagina aceasta readuce site-ul la starea de dinaintea ultimei actualizări, dacă panoul de administrare nu se mai deschide.</p>'
    . $codeHelp . '<form method="post"><label for="code">Cod de recuperare</label>'
    . '<input id="code" name="code" autocomplete="off" required maxlength="20" placeholder="XXXX-XXXX-XXXX"><button type="submit">Continuă</button></form>';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    page('Recuperare de urgență', $loginForm());
}
if ($blocked) {
    page('Prea multe încercări', '<p class="err">Au fost prea multe coduri greșite. Așteaptă 15 minute și încearcă din nou.</p>');
}
$given = strtoupper(trim((string) ($_POST['code'] ?? '')));
if (!hash_equals($expected, $given)) {
    $fails[] = time();
    @file_put_contents($attemptsFile, json_encode($fails), LOCK_EX);
    rlog($logDir, 'cod greșit');
    http_response_code(403);
    page('Recuperare de urgență', $loginForm('Codul nu este corect.'));
}
@file_put_contents($attemptsFile, '[]', LOCK_EX);

// Clasa Restorer: preferăm copia din cel mai recent backup (codul de dinaintea actualizării).
$restorerFile = null;
$dirs = glob($storage . '/backups/*/restorer.php') ?: [];
rsort($dirs, SORT_STRING);
foreach ([...$dirs, $app . '/src/Update/Restorer.php'] as $f) {
    if (is_file($f)) {
        $restorerFile = $f;
        break;
    }
}
if (!$restorerFile) {
    page('Recuperare indisponibilă', '<p>Nu găsesc componenta de restaurare. Contactează dezvoltatorul.</p>');
}
require_once $restorerFile;
use Radiant\Update\Restorer;

$restorer = new Restorer($root, $storage);
$version = preg_match("~return\s+'([0-9.]+)'~", (string) @file_get_contents($app . '/version.php'), $vm) ? $vm[1] : 'necunoscută';
$maintenance = is_file($storage . '/maintenance.flag');
$messages = [];
$action = (string) ($_POST['action'] ?? '');
$hidden = '<input type="hidden" name="code" value="' . h($given) . '">';

if ($action === 'maintenance_off') {
    $restorer->setMaintenance(false);
    $maintenance = false;
    $messages[] = ['ok', 'Modul de mentenanță a fost oprit.'];
    rlog($logDir, 'mentenanță oprită');
} elseif ($action === 'restore') {
    $name = (string) ($_POST['backup'] ?? '');
    $dir = Restorer::backupDir($storage, $name);
    $lock = @fopen($storage . '/locks/update.lock', 'c');
    if (!$dir) {
        $messages[] = ['err', 'Backupul ales nu există.'];
    } elseif (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
        $messages[] = ['err', 'O actualizare rulează chiar acum. Așteaptă câteva minute și reîncarcă pagina.'];
    } else {
        $withDb = !empty($_POST['with_db']);
        try {
            $pdo = null;
            $prefix = (string) ($config['db']['prefix'] ?? 'rac_');
            if ($withDb) {
                $pdo = Restorer::connect((array) ($config['db'] ?? []));
            }
            $restorer->setMaintenance(true);
            $log = $restorer->restore($dir, $pdo, $prefix, $withDb);
            $restorer->setMaintenance(false);
            $maintenance = false;
            $version = preg_match("~return\s+'([0-9.]+)'~", (string) @file_get_contents($app . '/version.php'), $vm) ? $vm[1] : $version;
            $messages[] = ['ok', 'Restaurare încheiată. ' . implode(' ', $log) . ' Versiunea curentă: ' . $version . '.'];
            rlog($logDir, "restaurat din $name" . ($withDb ? ' cu baza de date' : ''));
            try {
                $pdo ??= Restorer::connect((array) ($config['db'] ?? []));
                if (preg_match('~^[a-z0-9_]{0,20}$~', $prefix)) {
                    $meta = json_decode((string) file_get_contents($dir . '/' . Restorer::BACKUP_META), true);
                    $pdo->prepare('INSERT INTO `' . $prefix . 'update_history` (from_version, to_version, status, message, backup_dir, user_id, created_at, finished_at)
                        VALUES (?, ?, ?, ?, ?, NULL, ?, ?)')->execute([(string) ($meta['to_version'] ?? '?'), $version, 'restored',
                        'Restaurare din pagina de recuperare: ' . $name . ($withDb ? ' (fișiere și bază de date).' : ' (doar fișiere).'), $name, gmdate('Y-m-d H:i:s'), gmdate('Y-m-d H:i:s')]);
                }
            } catch (Throwable) {
                // Istoricul este opțional; restaurarea a reușit.
            }
        } catch (Throwable $e) {
            $messages[] = ['err', 'Restaurarea a eșuat: ' . $e->getMessage()];
            rlog($logDir, 'restaurare eșuată: ' . $e->getMessage());
        }
        flock($lock, LOCK_UN);
    }
} else {
    rlog($logDir, 'acces cu cod corect');
}

$backups = Restorer::listBackups($storage);
$body = '';
foreach ($messages as [$t, $m]) {
    $body .= '<p class="' . ($t === 'ok' ? 'ok' : 'err') . '" role="status">' . h($m) . '</p>';
}
$body .= '<dl><dt>Versiunea instalată</dt><dd>' . h($version) . '</dd><dt>Mod de mentenanță</dt><dd>' . ($maintenance ? 'activ' : 'oprit') . '</dd></dl>';
if ($maintenance) {
    $body .= '<form method="post">' . $hidden . '<input type="hidden" name="action" value="maintenance_off"><button type="submit">Oprește modul de mentenanță</button></form>';
}
if (!$backups) {
    $body .= '<p>Nu există backupuri. Ele se creează automat înainte de fiecare actualizare.</p>';
} else {
    $body .= '<h2>Backupuri</h2><p class="small">Restaurarea readuce fișierele modificate de actualizare la starea de dinainte. Dacă restaurezi și baza de date, mesajele și contactele primite după momentul backupului se pierd.</p><ul class="backups">';
    foreach ($backups as $i => $b) {
        $m = $b['meta'];
        $body .= '<li><strong>' . h(gmdate('d.m.Y H:i', strtotime((string) ($m['created_at'] ?? 'now')))) . ' UTC</strong> · '
            . h(($m['reason'] ?? '') . ': ' . ($m['from_version'] ?? '?') . ' → ' . ($m['to_version'] ?? '?'))
            . ($i === 0 ? ' <span class="tag">cel mai recent</span>' : '')
            . '<form method="post">' . $hidden . '<input type="hidden" name="action" value="restore"><input type="hidden" name="backup" value="' . h($b['name']) . '">'
            . '<label class="check"><input type="checkbox" name="with_db" value="1" checked> restaurează și baza de date</label>'
            . '<button type="submit">Readu site-ul la versiunea ' . h((string) ($m['from_version'] ?? '?')) . '</button></form></li>';
    }
    $body .= '</ul>';
}
$body .= '<p class="small"><a href="../">Deschide site-ul</a> · <a href="../admin/">Administrare</a></p>';
page('Recuperare de urgență', $body);
