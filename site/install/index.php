<?php
/**
 * Instalatorul Radiant Advanced Consulting.
 * Rulează o singură dată. După instalare se blochează (installed.lock în directorul privat).
 */
declare(strict_types=1);

define('RADIANT', true);
require dirname(__DIR__) . '/app/bootstrap.php';

use Radiant\App;
use Radiant\Db;
use Radiant\Migrator;
use Radiant\Seeder;
use Radiant\SystemCheck;
use Radiant\Security\Auth;

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'; object-src 'none'");

const CODE_FILE = RADIANT_APP . '/install-code.php';
const ATTEMPTS_FILE = RADIANT_APP . '/install-attempts.php';
const MAX_ATTEMPTS = 8;

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render(string $title, string $body): never
{
    $css = 'install.css?v=' . substr(md5((string) @filemtime(__DIR__ . '/install.css')), 0, 8);
    $js = 'install.js?v=' . substr(md5((string) @filemtime(__DIR__ . '/install.js')), 0, 8);
    echo '<!DOCTYPE html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow"><title>' . h($title) . ' · Instalare Radiant</title>'
        . '<link rel="stylesheet" href="' . $css . '"><script src="' . $js . '" defer></script></head><body>'
        . '<header class="top"><span class="mark" aria-hidden="true"></span><span>Radiant Advanced Consulting · instalare</span></header>'
        . '<main class="wrap">' . $body . '</main></body></html>';
    exit;
}

/** Codul de acces scris într-un fișier pe server: doar cine are acces la găzduire îl poate citi. */
function install_code(bool $regenerate = false): string
{
    if (!$regenerate && is_file(CODE_FILE) && preg_match('~COD:\s*([A-Z0-9-]{14})~', (string) file_get_contents(CODE_FILE), $m)) {
        return $m[1];
    }
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $parts = [];
    for ($p = 0; $p < 3; $p++) {
        $s = '';
        for ($i = 0; $i < 4; $i++) {
            $s .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $parts[] = $s;
    }
    $code = implode('-', $parts);
    $ok = @file_put_contents(CODE_FILE, "<?php exit; ?>\nCod de instalare Radiant (se șterge automat după instalare)\nCOD: $code\n", LOCK_EX);
    if ($ok === false) {
        render('Permisiuni', '<h1>Instalatorul nu poate scrie în directorul <code>app/</code></h1><p>Din File Manager, setează permisiunile directorului <code>app</code> la 755 și reîncarcă pagina.</p>');
    }
    @chmod(CODE_FILE, 0640);
    file_put_contents(ATTEMPTS_FILE, "<?php exit; ?>\n0\n", LOCK_EX);
    return $code;
}

function attempts(): int
{
    return is_file(ATTEMPTS_FILE) ? (int) trim((string) preg_replace('~^<\?php exit; \?>~', '', (string) file_get_contents(ATTEMPTS_FILE))) : 0;
}

function detected_base_url(): string
{
    $scheme = is_https() ? 'https' : 'http';
    $host = preg_replace('~[^a-zA-Z0-9.\-:\[\]]~', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $dir = rtrim(str_replace('\\', '/', dirname(dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/install/index.php')))), '/');
    return $scheme . '://' . $host . $dir;
}

function field(string $name, string $default = ''): string
{
    $v = $_POST[$name] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

/** Creează directorul privat: în afara directorului public dacă găzduirea permite, altfel în app/storage (protejat). */
function create_storage(string $host): array
{
    $root = realpath(RADIANT_ROOT) ?: RADIANT_ROOT;
    $parent = dirname($root);
    $name = 'radiant_data_' . trim((string) preg_replace('~[^a-z0-9]+~', '_', strtolower($host)), '_');
    $candidates = [[$parent . '/' . $name, true], [RADIANT_APP . '/storage', false]];
    foreach ($candidates as [$dir, $outside]) {
        if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
            continue;
        }
        $test = $dir . '/.write-test';
        if (@file_put_contents($test, 'ok') === false) {
            continue;
        }
        @unlink($test);
        foreach (['logs', 'sessions', 'locks', 'backups', 'updates', 'tmp'] as $sub) {
            @mkdir($dir . '/' . $sub, 0750, true);
        }
        $deny = "Require all denied\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n";
        @file_put_contents($dir . '/.htaccess', $deny);
        @file_put_contents($dir . '/index.html', '');
        return [realpath($dir) ?: $dir, $outside];
    }
    throw new RuntimeException('Nu am putut crea directorul privat pentru configurație. Verifică permisiunile directorului app/.');
}

function write_php(string $file, mixed $value): void
{
    $php = "<?php\n// Generat de instalatorul Radiant. Nu publica acest fișier.\ndefined('RADIANT') || exit;\nreturn " . var_export($value, true) . ";\n";
    if (@file_put_contents($file, $php, LOCK_EX) === false) {
        throw new RuntimeException('Nu am putut scrie ' . basename($file) . '.');
    }
    @chmod($file, 0640);
}

// ---------------------------------------------------------------------------
// 1. Instalarea este blocată după finalizare.
if (App::isInstalled()) {
    http_response_code(403);
    render('Deja instalat', '<h1>Site-ul este deja instalat</h1><p>Instalatorul este blocat. Pentru administrare intră în <a href="../admin">panoul de administrare</a>.</p>'
        . '<p class="muted">Reinstalarea cere ștergerea manuală a fișierului <code>installed.lock</code> din directorul privat, prin File Manager. Datele existente nu sunt șterse fără confirmare.</p>');
}

$code = install_code();
$errors = [];
$warnTables = [];
$step = 'form';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    // 2. Proba de acces la găzduire.
    $given = strtoupper(preg_replace('~\s+~', '', field('install_code')) ?? '');
    if (!hash_equals($code, $given)) {
        $n = attempts() + 1;
        file_put_contents(ATTEMPTS_FILE, "<?php exit; ?>\n$n\n", LOCK_EX);
        if ($n >= MAX_ATTEMPTS) {
            $code = install_code(true);
            $errors['install_code'] = 'Prea multe încercări greșite. Am generat un cod nou în fișierul app/install-code.php.';
        } else {
            $errors['install_code'] = 'Codul nu corespunde cu cel din fișierul app/install-code.php.';
        }
    }

    $db = ['host' => field('db_host', 'localhost'), 'port' => (int) field('db_port', '3306') ?: 3306, 'name' => field('db_name'),
        'user' => field('db_user'), 'pass' => (string) ($_POST['db_pass'] ?? ''), 'prefix' => strtolower(field('db_prefix', 'rac_'))];
    $baseUrl = rtrim(field('base_url', detected_base_url()), '/');
    $company = field('company_name', 'Radiant Advanced Consulting SRL');
    $rep = field('representative', 'Angelo Daniel Mitache');
    $contactEmail = field('contact_email');
    $adminName = field('admin_name');
    $adminEmail = mb_strtolower(field('admin_email'));
    $pw = (string) ($_POST['admin_pass'] ?? '');
    $pw2 = (string) ($_POST['admin_pass2'] ?? '');

    if (!preg_match('~^[a-z0-9_]{1,20}$~', $db['prefix'])) {
        $errors['db_prefix'] = 'Prefixul poate conține doar litere mici, cifre și „_” (maximum 20).';
    }
    foreach (['db_name' => 'numele bazei de date', 'db_user' => 'utilizatorul bazei de date'] as $k => $label) {
        if (field($k) === '') {
            $errors[$k] = 'Completează ' . $label . '.';
        }
    }
    $u = parse_url($baseUrl);
    if (!$u || !in_array($u['scheme'] ?? '', ['http', 'https'], true) || empty($u['host']) || isset($u['query']) || isset($u['fragment'])) {
        $errors['base_url'] = 'Adresa site-ului trebuie să fie de forma https://domeniu.ro';
    }
    if ($company === '') {
        $errors['company_name'] = 'Completează denumirea firmei.';
    }
    if ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
        $errors['contact_email'] = 'Adresa de e-mail nu este validă.';
    }
    if ($adminName === '') {
        $errors['admin_name'] = 'Completează numele administratorului.';
    }
    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        $errors['admin_email'] = 'Adresa de e-mail a administratorului nu este validă.';
    }
    if ($p = Auth::passwordProblem($pw, $adminEmail)) {
        $errors['admin_pass'] = $p;
    } elseif (!hash_equals($pw, $pw2)) {
        $errors['admin_pass2'] = 'Parolele nu coincid.';
    }
    if (!SystemCheck::requirementsOk()) {
        $errors['_req'] = 'Serverul nu îndeplinește cerințele obligatorii de mai sus.';
    }

    $conn = null;
    if (!$errors) {
        try {
            $conn = Db::connect($db);
            $version = (string) $conn->pdo->query('SELECT VERSION()')->fetchColumn();
            $existing = $conn->all("SHOW TABLES LIKE " . $conn->pdo->quote(str_replace('_', '\\_', $db['prefix']) . '%'));
            $warnTables = array_map(static fn($r) => (string) reset($r), $existing);
        } catch (Throwable $e) {
            $errors['db_name'] = 'Conexiunea la baza de date a eșuat. Verifică numele bazei, utilizatorul, parola și dacă utilizatorul are drepturi pe bază (în cPanel: MySQL Databases → Add User To Database → ALL PRIVILEGES).';
        }
    }

    if (!$errors && $warnTables && field('confirm_overwrite') !== 'DA') {
        $step = 'confirm';
    } elseif (!$errors && $conn) {
        // 3. Instalarea propriu-zisă.
        try {
            if ($warnTables) {
                $conn->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
                foreach ($warnTables as $t) {
                    Db::assertIdent($t);
                    $conn->pdo->exec('DROP TABLE `' . $t . '`');
                }
                $conn->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            }
            [$storage, $outside] = create_storage((string) $u['host']);
            $config = [
                'db' => $db,
                'app_key' => base64_encode(random_bytes(32)),
                'base_url' => $baseUrl,
                'cron_token' => bin2hex(random_bytes(20)),
                'installed_at' => gmdate('c'),
                'installed_version' => (string) (require RADIANT_APP . '/version.php'),
            ];
            write_php($storage . '/config.php', $config);
            $app = App::bootWith($config, $storage);
            $dbx = $app->db();
            (new Migrator($dbx))->migrate();
            (new Seeder($dbx))->run([
                'company' => ['name' => $company, 'representative' => $rep],
                'contact' => ['email' => $contactEmail],
                'notify' => ['emails' => [$adminEmail]],
                'mail' => ['from_email' => $contactEmail, 'reply_to' => $contactEmail],
            ]);
            $now = now_utc();
            $uid = $dbx->insert('users', ['email' => $adminEmail, 'name' => $adminName, 'role' => 'admin',
                'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $dbx->insert('audit_log', ['user_id' => $uid, 'action' => 'install', 'entity' => 'system', 'entity_id' => null,
                'details' => json_enc(['version' => $config['installed_version'], 'storage_outside_docroot' => $outside]), 'ip' => ip_masked(client_ip()), 'created_at' => $now]);
            // Pointerul către directorul privat; se păstrează la actualizări.
            write_php(RADIANT_APP . '/storage-path.php', $storage);
            file_put_contents($storage . '/installed.lock', gmdate('c') . "\n", LOCK_EX);
            @unlink(CODE_FILE);
            @unlink(ATTEMPTS_FILE);
            $step = 'done';
        } catch (Throwable $e) {
            $errors['_install'] = 'Instalarea s-a oprit: ' . $e->getMessage();
            if (isset($storage) && is_dir($storage)) {
                @unlink($storage . '/installed.lock');
            }
            @unlink(RADIANT_APP . '/storage-path.php');
        }
    }
}

// ---------------------------------------------------------------------------
if ($step === 'done') {
    $cron = SystemCheck::cronCommand();
    $cmd = substr($cron, strlen('*/5 * * * * '));
    $cronUrl = $baseUrl . '/cron/' . $config['cron_token'];
    $where = $outside
        ? 'Configurația și jurnalele sunt într-un director privat, în afara directorului public: <code>' . h($storage) . '</code>.'
        : 'Găzduirea nu permite scrierea în afara directorului public, așa că directorul privat este <code>' . h($storage) . '</code>, protejat prin <code>.htaccess</code>. Verifică protecția în Administrare → Stare sistem.';
    render('Instalare finalizată', '<h1>Instalarea s-a încheiat</h1>'
        . '<p class="lead">Site-ul și panoul de administrare sunt pregătite. Instalatorul este acum blocat, iar fișierul cu codul de instalare a fost șters.</p>'
        . '<ol class="next">'
        . '<li><strong>Intră în administrare:</strong> <a href="' . h($baseUrl) . '/admin">' . h($baseUrl) . '/admin</a>. La prima autentificare vei configura verificarea în doi pași (aplicație de tip Google Authenticator, Microsoft Authenticator sau similar) și vei primi codurile de recuperare.</li>'
        . '<li><strong>Configurează sarcina programată (cron)</strong> în cPanel → Cron Jobs → „Common settings: Once Per Five Minutes”. La „Command” copiază:<pre class="copy" data-copy>' . h($cmd) . '</pre>'
        . 'Linia completă (format crontab):<pre class="copy" data-copy>' . h($cron) . '</pre>'
        . '<span class="muted">Dacă găzduirea nu oferă PHP în linia de comandă, poți folosi varianta prin URL (păstreaz-o secretă):</span><pre class="copy" data-copy>wget -q -O /dev/null "' . h($cronUrl) . '"</pre></li>'
        . '<li><strong>Configurează e-mailul</strong> în Administrare → Setări → E-mail (SMTP) și trimite un mesaj de test.</li>'
        . '<li><strong>Parcurge lista de lansare</strong> din Administrare → Stare sistem: logo oficial, date societate, texte juridice, fotografie și prezentare aprobate.</li>'
        . '</ol><p class="muted">' . $where . '</p>');
}

$req = SystemCheck::requirements();
$rows = '';
foreach ($req as $r) {
    $state = $r['ok'] ? 'ok' : ($r['required'] ? 'fail' : 'warn');
    $label = $r['ok'] ? 'în regulă' : ($r['required'] ? 'lipsește' : 'recomandat');
    $rows .= '<tr class="' . $state . '"><td>' . h($r['label']) . '</td><td><span class="badge">' . $label . '</span></td><td class="muted">' . h($r['detail']) . '</td></tr>';
}
$rows .= '<tr class="pending" id="rewrite-row" data-url="' . h(rtrim(dirname(dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/install/index.php'))), '/\\') . '/__radiant/rewrite-check') . '"><td>Rescrierea URL (.htaccess)</td><td><span class="badge" id="rewrite-state">se verifică…</span></td><td class="muted">Adrese curate de forma /servicii/business-coaching</td></tr>';

$err = static fn(string $k): string => isset($errors[$k]) ? '<p class="err" id="e-' . $k . '">' . h($errors[$k]) . '</p>' : '';
$inv = static fn(string $k): string => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="e-' . $k . '"' : '';
$in = static function (string $name, string $label, string $type = 'text', string $default = '', string $extra = '', string $hint = '') use ($err, $inv): string {
    $val = in_array($type, ['password'], true) ? '' : field($name, $default);
    return '<div class="f"><label for="' . $name . '">' . h($label) . '</label>' . ($hint ? '<span class="hint">' . $hint . '</span>' : '')
        . '<input id="' . $name . '" name="' . $name . '" type="' . $type . '" value="' . h($val) . '"' . $extra . $inv($name) . '>' . $err($name) . '</div>';
};

$summary = '';
if ($errors) {
    $summary = '<div class="alert" role="alert" tabindex="-1" id="summary"><strong>Verifică informațiile de mai jos.</strong><ul>';
    foreach ($errors as $k => $m) {
        $summary .= '<li>' . ($k[0] === '_' ? h($m) : '<a href="#' . h($k) . '">' . h($m) . '</a>') . '</li>';
    }
    $summary .= '</ul></div>';
}

$confirm = '';
if ($step === 'confirm') {
    $list = implode(', ', array_map('h', array_slice($warnTables, 0, 40))) . (count($warnTables) > 40 ? ' …' : '');
    $confirm = '<div class="alert warn" role="alert" id="summary" tabindex="-1"><strong>Baza de date conține deja ' . count($warnTables) . ' tabele cu prefixul „' . h($db['prefix']) . '”.</strong>'
        . '<p>Continuarea instalării le <strong>șterge definitiv</strong>: ' . $list . '.</p>'
        . '<p>Dacă nu ești sigur, alege alt prefix sau fă mai întâi o copie a bazei de date din phpMyAdmin (Export). Pentru a continua, scrie DA mai jos și introdu din nou parolele.</p>'
        . '<div class="f"><label for="confirm_overwrite">Scrie DA pentru a șterge tabelele existente</label><input id="confirm_overwrite" name="confirm_overwrite" autocomplete="off"></div></div>';
}

$relCode = 'app/install-code.php';
render('Instalare', '<h1>Instalarea site-ului</h1>'
    . '<p class="lead">Durează câteva minute. Ai nevoie de datele bazei de date create în cPanel și de acces la File Manager.</p>'
    . $summary . $confirm
    . '<section><h2>1. Verificarea serverului</h2><table class="req"><thead><tr><th scope="col">Cerință</th><th scope="col">Stare</th><th scope="col">Detalii</th></tr></thead><tbody>' . $rows . '</tbody></table></section>'
    . '<form method="post" action="" novalidate autocomplete="off">'
    . '<section><h2>2. Dovada accesului la găzduire</h2>'
    . '<p>Ca nimeni altcineva să nu poată prelua instalarea, am creat pe server fișierul <code>' . $relCode . '</code>. În cPanel → File Manager, deschide directorul site-ului, apoi <code>app</code>, selectează <code>install-code.php</code> și apasă „View”. Copiază codul de pe rândul care începe cu <code>COD:</code>.</p>'
    . $in('install_code', 'Codul de instalare', 'text', '', ' autocomplete="off" inputmode="latin" placeholder="XXXX-XXXX-XXXX" required') . '</section>'
    . '<section><h2>3. Baza de date</h2><p class="muted">Creează în cPanel → „MySQL Database Wizard” o bază de date și un utilizator cu toate drepturile pe ea. În cPanel, numele au de obicei forma <code>contcpanel_nume</code>.</p>'
    . '<div class="grid">' . $in('db_host', 'Server', 'text', 'localhost') . $in('db_port', 'Port', 'text', '3306', ' inputmode="numeric"')
    . $in('db_name', 'Numele bazei de date', 'text', '', ' required') . $in('db_user', 'Utilizator', 'text', '', ' required')
    . $in('db_pass', 'Parola utilizatorului', 'password', '', ' autocomplete="new-password"') . $in('db_prefix', 'Prefixul tabelelor', 'text', 'rac_', '', 'Schimbă-l doar dacă baza mai conține alte aplicații.') . '</div></section>'
    . '<section><h2>4. Site și firmă</h2><div class="grid">'
    . $in('base_url', 'Adresa site-ului', 'url', detected_base_url(), ' required', 'Detectată automat. Folosește https:// după ce certificatul SSL este activ.')
    . $in('company_name', 'Denumirea firmei', 'text', 'Radiant Advanced Consulting SRL', ' required')
    . $in('representative', 'Reprezentant', 'text', 'Angelo Daniel Mitache')
    . $in('contact_email', 'E-mail de contact afișat pe site (opțional)', 'email', '', '', 'Poți completa ulterior din Administrare → Setări.')
    . '</div></section>'
    . '<section><h2>5. Primul administrator</h2><div class="grid">'
    . $in('admin_name', 'Nume', 'text', '', ' required autocomplete="name"') . $in('admin_email', 'E-mail (folosit la autentificare)', 'email', '', ' required autocomplete="email"')
    . $in('admin_pass', 'Parolă', 'password', '', ' required autocomplete="new-password" minlength="12"', 'Minimum 12 caractere. Recomandăm o frază ușor de reținut.')
    . $in('admin_pass2', 'Repetă parola', 'password', '', ' required autocomplete="new-password"')
    . '</div></section>'
    . '<div class="actions"><button type="submit" class="btn">Instalează</button><span class="muted">Instalarea creează tabelele, conținutul de lansare și contul de administrator.</span></div>'
    . '</form>');
