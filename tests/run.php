<?php
/**
 * Teste unitare fără dependențe externe: motorul Radarului, calculele financiare,
 * sanitizarea HTML/SVG, TOTP (vectori RFC 6238), politica de parole, utilitare.
 *
 * Rulare: php tests/run.php
 * Codul de ieșire este 0 dacă toate testele trec.
 */
declare(strict_types=1);

require __DIR__ . '/../site/app/bootstrap.php';

use Radiant\Diagnostic\Engine;
use Radiant\Diagnostic\Finance;
use Radiant\Security\Auth;
use Radiant\Security\Sanitizer;
use Radiant\Security\SvgSanitizer;
use Radiant\Security\Totp;

$pass = 0;
$fail = 0;
$current = '';
function group(string $name): void { global $current; $current = $name; echo "\n# $name\n"; }
function ok(bool $cond, string $msg): void
{
    global $pass, $fail;
    if ($cond) { $pass++; echo "  ✓ $msg\n"; } else { $fail++; echo "  ✗ $msg\n"; }
}
function eq(mixed $a, mixed $b, string $msg): void
{
    ok($a === $b, $msg . ($a === $b ? '' : ' — obținut: ' . var_export($a, true) . ', așteptat: ' . var_export($b, true)));
}

$def = require __DIR__ . '/../site/app/seed/diagnostic.php';

/* ---------------------------------------------------------------- */
group('Finance::parseAmount — formate românești');
eq(Finance::parseAmount('1.250.000'), 1250000.0, '„1.250.000” → 1250000');
eq(Finance::parseAmount('1 250 000'), 1250000.0, '„1 250 000” → 1250000');
eq(Finance::parseAmount("1\u{00A0}250\u{00A0}000 lei"), 1250000.0, 'spațiu neîntrerupt și „lei”');
eq(Finance::parseAmount('1250000,50'), 1250000.5, 'virgulă zecimală');
eq(Finance::parseAmount('1.250.000,5'), 1250000.5, 'puncte pentru mii + virgulă zecimală');
eq(Finance::parseAmount('1,250,000'), 1250000.0, 'virgule pentru mii (format englezesc)');
eq(Finance::parseAmount('-50000'), -50000.0, 'valoare negativă');
eq(Finance::parseAmount('−50.000'), -50000.0, 'semnul minus tipografic');
eq(Finance::parseAmount(''), null, 'gol → null');
eq(Finance::parseAmount('abc'), null, 'text → null');
eq(Finance::parseAmount('12e5'), null, 'notație științifică respinsă');
eq(Finance::parseAmount('99999999999999'), null, 'valori absurd de mari respinse');

group('Finance::value — moduri exact / interval / omis');
$v = Finance::value('exact', '-10', '', Finance::revenueBands('RON'), false, false);
eq($v['mode'], 'omit', 'cifra de afaceri negativă nu e acceptată');
ok(!empty($v['error']), 'cu mesaj de eroare');
$v = Finance::value('exact', '12,4', '', Finance::employeeBands(), false, true);
eq($v['min'], 12.0, 'angajații se rotunjesc la întreg');
$v = Finance::value('omit', '', '', Finance::revenueBands('RON'), false, false);
eq($v['mode'], 'omit', 'omis rămâne omis');
$bands = Finance::revenueBands('RON');
$firstBand = array_key_first($bands);
$v = Finance::value('range', '', (string) $firstBand, $bands, false, false);
eq($v['mode'], 'range', 'intervalul ales este păstrat');
$v = Finance::value('range', '', 'inexistent', $bands, false, false);
eq($v['mode'], 'omit', 'interval necunoscut → omis');

group('Finance::margin — fără precizie inventată');
$ex = static fn(float $x): array => ['mode' => 'exact', 'min' => $x, 'max' => $x, 'label' => (string) $x];
$om = ['mode' => 'omit', 'min' => null, 'max' => null, 'label' => 'Omis'];
$m = Finance::margin($ex(1000000), $ex(100000));
eq($m['status'], 'exact', 'valori exacte → marjă exactă');
eq($m['min'], 10.0, '100.000 / 1.000.000 = 10%');
$m = Finance::margin($ex(1000000), $ex(-50000));
eq($m['min'], -5.0, 'pierdere → marjă negativă');
ok(str_contains($m['text'], 'pierdere'), 'textul menționează pierderea');
$m = Finance::margin($ex(100000), $ex(200000));
eq($m['status'], 'none', 'profit mai mare decât cifra de afaceri → nu se calculează');
eq(Finance::margin($om, $ex(1))['status'], 'none', 'cifra de afaceri omisă → nu se calculează');
eq(Finance::margin($ex(0), $ex(0))['status'], 'none', 'cifra de afaceri zero → nu se calculează');
$m = Finance::margin(['mode' => 'range', 'min' => 1000000.0, 'max' => 50000000.0, 'label' => ''], ['mode' => 'range', 'min' => 10000.0, 'max' => 5000000.0, 'label' => '']);
eq($m['status'], 'sign', 'intervale foarte largi → doar semnul, fără procent');
$m = Finance::margin(['mode' => 'range', 'min' => 1000000.0, 'max' => 1100000.0, 'label' => ''], ['mode' => 'range', 'min' => 100000.0, 'max' => 110000.0, 'label' => '']);
eq($m['status'], 'range', 'intervale strânse → interval de marjă');
ok($m['min'] <= 10.0 && $m['max'] >= 10.0, 'intervalul conține valoarea reală');

group('Finance::revenuePerEmployee');
eq(Finance::revenuePerEmployee($ex(1000000), $om, 'RON')['status'], 'none', 'angajați omiși → nu se calculează');
$r = Finance::revenuePerEmployee($ex(1000000), $ex(10), 'RON');
ok(in_array($r['status'], ['exact', 'range'], true), 'valori exacte → calcul');
ok(str_contains($r['text'], '100'), 'textul conține 100.000 pe angajat: ' . $r['text']);

/* ---------------------------------------------------------------- */
group('Engine — validare și rezultat determinist');
$allBest = [];
foreach ($def['questions'] as $q) {
    $best = null;
    foreach ($q['options'] as $o) { if ($best === null || $o['level'] > $best['level']) { $best = $o; } }
    $allBest[$q['id']] = $best['id'];
}
$base = ['fin_year' => (string) ((int) gmdate('Y') - 1), 'fin_currency' => 'RON', 'scope' => 'company', 'first_choice' => 'livrare',
    'rev_mode' => 'exact', 'rev_exact' => '2.000.000', 'prof_mode' => 'exact', 'prof_exact' => '200.000', 'emp_mode' => 'exact', 'emp_exact' => '12'];
$n = Engine::normalize($def, $base + ['q' => $allBest]);
eq($n['errors'], [], 'răspunsuri complete → fără erori');
$r1 = Engine::evaluate($def, $n['answers']);
$r2 = Engine::evaluate($def, $n['answers']);
eq(json_encode($r1), json_encode($r2), 'același input → același rezultat (determinist)');
eq($r1['primary']['area'], null, 'toate practicile organizate → observația generală');
eq($r1['finance']['margin']['min'], 10.0, 'marja calculată în rezultat: 10%');

$missing = $allBest;
array_shift($missing);
$n = Engine::normalize($def, $base + ['q' => $missing]);
eq(count($n['errors']), 1, 'o întrebare fără răspuns → o eroare');

// O singură practică slabă: observația principală trebuie să fie în zona ei
$qs = $def['questions'];
$weak = $allBest;
$target = $qs[count($qs) - 1];
$lowest = null;
foreach ($target['options'] as $o) { if ($lowest === null || $o['level'] < $lowest['level']) { $lowest = $o; } }
$weak[$target['id']] = $lowest['id'];
$r = Engine::evaluate($def, Engine::normalize($def, $base + ['q' => $weak])['answers']);
eq($r['primary']['question_id'], $target['id'], 'practica cea mai slabă devine observația principală');

// Egalitate între două zone: decide alegerea din primul ecran
$byArea = [];
foreach ($qs as $q) { $byArea[$q['area']][] = $q; }
$areasKeys = array_keys($byArea);
[$a1, $a2] = [$areasKeys[0], $areasKeys[1]];
$tie = $allBest;
foreach ([$byArea[$a1][0], $byArea[$a2][0]] as $q) {
    $lo = null; foreach ($q['options'] as $o) { if ($lo === null || $o['level'] < $lo['level']) { $lo = $o; } }
    $tie[$q['id']] = $lo['id'];
}
$firstFor = array_flip($def['first_choice_area']);
$r = Engine::evaluate($def, Engine::normalize($def, ['first_choice' => $firstFor[$a2] ?? ''] + $base + ['q' => $tie])['answers']);
eq($r['primary']['area'], $a2, "egalitate {$a1}/{$a2} → câștigă zona aleasă în primul ecran ({$a2})");
$r = Engine::evaluate($def, Engine::normalize($def, ['first_choice' => $firstFor[$a1] ?? ''] + $base + ['q' => $tie])['answers']);
eq($r['primary']['area'], $a1, "și invers ({$a1})");

// Multe răspunsuri „nu știu”
$unk = array_map(static fn() => Engine::UNKNOWN, $allBest);
$r = Engine::evaluate($def, Engine::normalize($def, $base + ['q' => $unk])['answers']);
eq($r['unknown_count'], count($allBest), 'toate „nu știu” sunt numărate');
ok($r['unknown_note'] !== '', 'apare nota despre răspunsurile „nu știu”');
foreach ($r['areas'] as $a) { ok($a['level'] === null, 'zona ' . $a['key'] . ' fără nivel (nu se inventează)'); }

// Public: firmă fără angajați
$n = Engine::normalize($def, ['emp_exact' => '0'] + $base + ['q' => $allBest]);
eq(Engine::audience($n['answers']), 'solo', '0 angajați → textele pentru antreprenor solo');
$n = Engine::normalize($def, ['scope' => 'department'] + $base + ['q' => $allBest]);
eq(Engine::audience($n['answers']), 'department', 'răspuns pentru departament → textele pentru departament');

// Intrări malițioase
$n = Engine::normalize($def, ['first_choice' => '<script>', 'fin_currency' => 'BTC', 'fin_year' => '1800', 'industry' => 'x'] + $base + ['q' => $allBest]);
eq($n['answers']['context']['first_choice'], '', 'alegere necunoscută ignorată');
eq($n['answers']['finance']['currency'], 'RON', 'monedă necunoscută → RON');
eq($n['answers']['finance']['year'], (int) gmdate('Y') - 1, 'an imposibil → anul trecut');
$noCur = $base + ['q' => $allBest]; unset($noCur['fin_currency']);
eq(Engine::normalize($def, $noCur)['answers']['finance']['currency'], 'RON', 'moneda lipsă → RON (fără eroare)');
$pub = Engine::publicDefinition($def);
ok(!str_contains(json_encode($pub), '"level"'), 'definiția publică nu expune nivelurile opțiunilor');

/* ---------------------------------------------------------------- */
group('Sanitizer — HTML din administrare');
$cases = [
    '<p>Ok</p><script>alert(1)</script>' => ['<p>Ok</p>', 'script'],
    '<img src="x" onerror="alert(1)">' => [null, 'onerror'],
    '<a href="javascript:alert(1)">x</a>' => [null, 'javascript:'],
    '<a href="JaVaScRiPt:alert(1)">x</a>' => [null, 'avaScRiPt'],
    '<a href="data:text/html;base64,PHNjcmlwdD4=">x</a>' => [null, 'data:'],
    '<p style="color:red" class="x">t</p>' => ['<p>t</p>', 'style'],
    '<iframe src="https://evil"></iframe><p>a</p>' => ['<p>a</p>', 'iframe'],
    '<svg><script>alert(1)</script></svg>' => [null, 'script'],
    '<p onclick="x()">a</p>' => ['<p>a</p>', 'onclick'],
];
foreach ($cases as $in => [$expect, $forbidden]) {
    $out = Sanitizer::html($in);
    ok(!str_contains(strtolower($out), strtolower($forbidden)), 'elimină „' . $forbidden . '” din ' . $in);
    if ($expect !== null) { eq($out, $expect, '  rezultat exact'); }
}
$out = Sanitizer::html('<b>gras</b> <a href="https://exemplu.ro/x?a=1&b=2">link</a>');
ok(str_contains($out, '<strong>gras</strong>'), '<b> devine <strong>');
ok(str_contains($out, 'href="https://exemplu.ro/x?a=1&amp;b=2"'), 'linkurile https sunt păstrate');
eq(Sanitizer::safeUrl('mailto:a@b.ro', true), 'mailto:a@b.ro', 'mailto permis pe linkuri');
eq(Sanitizer::safeUrl('vbscript:x', true), null, 'vbscript respins');
eq(Sanitizer::toText('<p>Ana &amp; Ion</p><p>doi</p>') !== '', true, 'toText produce text');

group('SvgSanitizer — logo încărcat');
if (class_exists(SvgSanitizer::class)) {
    $m = array_values(array_filter(get_class_methods(SvgSanitizer::class), static fn($x) => in_array($x, ['clean', 'sanitize'], true)))[0] ?? null;
    if ($m) {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(2)</script><a href="javascript:x"><circle r="5"/></a><foreignObject><p>x</p></foreignObject><circle r="4" fill="red"/></svg>';
        $out = (string) SvgSanitizer::$m($svg);
        ok(!str_contains($out, 'onload'), 'fără onload');
        ok(!str_contains($out, '<script'), 'fără script');
        ok(!str_contains($out, 'javascript:'), 'fără javascript:');
        ok(!str_contains($out, 'foreignObject'), 'fără foreignObject');
        ok(str_contains($out, 'circle'), 'formele rămân');
    } else { ok(false, 'SvgSanitizer nu are metoda clean/sanitize'); }
}

/* ---------------------------------------------------------------- */
group('TOTP — vectori RFC 6238 (SHA-1)');
$secret = Totp::base32Encode('12345678901234567890');
eq($secret, 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 'codificare base32');
eq(Totp::base32Decode($secret), '12345678901234567890', 'decodificare base32');
foreach ([59 => '287082', 1111111109 => '081804', 1234567890 => '005924', 2000000000 => '279037'] as $t => $code) {
    eq(Totp::code($secret, $t), $code, "t=$t → $code");
}
ok(Totp::verify($secret, '287082', 0, 59) !== null, 'codul curent este acceptat');
ok(Totp::verify($secret, '287082', 0, 59 + 30) !== null, 'toleranță de un interval');
eq(Totp::verify($secret, '287082', 0, 59 + 120), null, 'cod vechi respins');
$step = Totp::verify($secret, '287082', 0, 59);
eq(Totp::verify($secret, '287082', (int) $step, 59), null, 'același cod nu poate fi folosit de două ori');
$codes = Totp::recoveryCodes();
eq(count(array_unique($codes)), 10, '10 coduri de recuperare distincte');
ok((bool) preg_match('~^[0-9A-F]{5}-[0-9A-F]{5}$~', $codes[0]), 'format XXXXX-XXXXX');

group('Politica de parole');
ok(Auth::passwordProblem('scurta') !== null, 'sub 12 caractere → respinsă');
ok(Auth::passwordProblem('aaaaaaaaaaaaaaa') !== null, 'prea puține caractere distincte → respinsă');
ok(Auth::passwordProblem('ana@firma.ro', 'ana@firma.ro') !== null, 'identică cu e-mailul → respinsă');
eq(Auth::passwordProblem('Cafea cu lapte la 7 dimineața'), null, 'frază lungă → acceptată');

group('Rute');
$rt = new Radiant\Http\Router();
$rt->get('/abonare/confirmare/{token:[A-Za-z0-9_-]{20,80}}', ['C', 'confirm']);
$rt->get('/dezabonare/{cid:\d+}/{sig:[a-f0-9]{32}}', ['C', 'unsub']);
$rt->get('/blog/{slug}', ['C', 'post']);
$hit = $rt->match('GET', '/abonare/confirmare/' . str_repeat('a', 32));
eq($hit[1]['token'] ?? null, str_repeat('a', 32), 'cuantificator {20,80} în tiparul unui parametru');
eq($rt->match('GET', '/abonare/confirmare/scurt'), null, 'token prea scurt → nu se potrivește');
eq($rt->match('GET', '/dezabonare/12/' . str_repeat('f', 32))[1] ?? null, ['cid' => '12', 'sig' => str_repeat('f', 32)], 'doi parametri cu tipare');
eq($rt->match('GET', '/blog/un-articol')[1]['slug'] ?? null, 'un-articol', 'parametru fără tipar');
eq($rt->match('POST', '/blog/un-articol'), false, 'metodă greșită → 405, nu 404');

group('Structura site-ului: adrese noi și redirecționări');
use Radiant\Content\Pages;
eq(Pages::legacyPath('/servicii'), '/consultanta', '/servicii → /consultanta');
eq(Pages::legacyPath('/servicii/business-coaching'), '/consultanta/management-strategic', 'serviciul vechi → domeniul în care a intrat');
eq(Pages::legacyPath('/servicii/training-comercial'), '/consultanta/vanzari-si-marketing', 'training comercial → vânzări și marketing');
eq(Pages::legacyPath('/servicii/alt-slug'), '/consultanta/alt-slug', 'slug necunoscut → aceeași adresă sub /consultanta');
eq(Pages::legacyPath('/cum-lucram'), '/metodologie', '/cum-lucram → /metodologie');
eq(Pages::legacyPath('/resurse/un-articol'), '/perspective/un-articol', 'articol → /perspective/…');
eq(Pages::legacyPath('/consultanta'), null, 'adresele noi nu sunt redirecționate');
eq(Pages::path(['system_key' => 'philosophy', 'type' => 'page', 'slug' => 'filosofie']), '/filosofie', 'pagina de sistem Filosofie');
eq(Pages::path(['system_key' => null, 'type' => 'service', 'slug' => 'resurse-umane']), '/consultanta/resurse-umane', 'domeniu de consultanță');
eq(Pages::path(['system_key' => null, 'type' => 'article', 'slug' => 'x']), '/perspective/x', 'articol');
$st = Pages::sanitizeContent(['blocks' => [['type' => 'steps', 'heading' => 'H', 'items' => [['title' => 'Înțelegem', 'en' => 'Understand', 'text' => 't']]]]]);
eq($st['blocks'][0]['items'][0]['en'] ?? null, 'Understand', 'pașii păstrează denumirea în engleză');

$seed = require __DIR__ . '/../site/app/seed/content.php';
eq(count($seed['services']), 8, 'opt domenii de consultanță');
ok(!array_diff(array_column($seed['services'], 'slug'), array_keys(Radiant\Crm\Contacts::SERVICE_INTERESTS)), 'fiecare domeniu are un interes în CRM');
ok(!array_diff(array_keys(Pages::LEGACY_SERVICES), array_keys(Radiant\Crm\Contacts::SERVICE_INTERESTS)), 'și serviciile vechi au un interes în CRM');
ok(!array_diff(Pages::LEGACY_SERVICES, array_column($seed['services'], 'slug')), 'serviciile vechi duc la domenii existente');
ok(count(array_filter($seed['services'], static fn($s) => ($s['excerpt'] ?? '') !== '' && ($s['meta']['en'] ?? '') !== '')) === 8, 'fiecare domeniu are descriere scurtă și denumire în engleză');
$todo = array_column(array_filter($seed['services'], static fn($s) => !empty($s['meta']['todo'])), 'slug');
ok(count($todo) >= 4, 'domeniile fără text detaliat sunt marcate „de completat” (' . implode(', ', $todo) . ')');
eq(count($seed['article_drafts']), 3, 'trei articole propuse, ca ciorne');
eq(array_column($seed['settings']['menu_main'], 'label'), ['Filosofie', 'Consultanță', 'Metodologie', 'Business Lab', 'Perspective', 'Despre noi', 'Contact'], 'meniul principal în română');
eq(array_values(array_diff(array_keys(Radiant\Controllers\Admin\ContentController::HOME), array_keys($seed['settings']['home']))), [], 'editorul primei pagini acoperă toate secțiunile');
eq(array_column($seed['settings']['home']['reflection']['choices'], 'key'), ['vanzari', 'decizii', 'livrare', 'nimic'], 'cele patru alegeri legate de Radar');
eq(count(explode('|', $seed['settings']['home']['effect']['cycle'])), 4, 'ciclul efectului are patru etape');
$steps = array_values(array_filter($seed['system_pages']['how']['c']['blocks'], static fn($b) => $b['type'] === 'steps'))[0]['items'];
eq(array_column($steps, 'en'), ['Understand', 'Diagnose', 'Design', 'Implement', 'Measure', 'Transform'], 'metodologia în șase etape');

group('Export CSV');
use Radiant\Crm\CsvExport;
foreach (['=HYPERLINK("http://x")', '+40722', '-1', '@SUM(A1)'] as $f) {
    ok(str_starts_with(CsvExport::cell($f), "'") || str_starts_with(CsvExport::cell($f), "\"'"), 'formula neutralizată: ' . $f);
}
eq(CsvExport::cell('Firma "Test"; SRL'), '"Firma ""Test""; SRL"', 'ghilimele și ; încadrate');
eq(CsvExport::cell('Text obișnuit'), 'Text obișnuit', 'text obișnuit neschimbat');
eq(CsvExport::cell(null), '', 'valoare lipsă → gol');

group('Utilitare');
eq(e('<a href="x">"\'</a>'), '&lt;a href=&quot;x&quot;&gt;&quot;&apos;&lt;/a&gt;', 'e() scapă HTML și ghilimele');
eq(ro_norm('ş ţ Ş Ţ'), 'ș ț Ș Ț', 'ro_norm transformă sedila în virgulă');
eq(title_lines('Primul rând|al doilea'), '<span class="line">Primul rând</span> <span class="line">al doilea</span>', 'title_lines împarte pe rânduri');

/* ---------------------------------------------------------------- */
group('Limbă: adrese /en/ și traduceri de interfață');
use Radiant\Lang;
eq(Lang::toEn('/'), '/en/', 'prima pagină → /en/');
eq(Lang::toEn('/consultanta'), '/en/consulting', '/consultanta → /en/consulting');
eq(Lang::toEn('/radar/rezultat'), '/en/radar/result', 'al doilea segment fix tradus');
eq(Lang::toEn('/contact?x=1#f'), '/en/contact?x=1#f', 'parametrii și fragmentul se păstrează');
eq(Lang::toEn('/admin/conturi'), null, 'administrarea nu are variantă în engleză');
eq(Lang::fromEn('/en/'), '/', '/en/ → /');
eq(Lang::fromEn('/en/request-a-proposal'), '/solicita-oferta', '/en/request-a-proposal → /solicita-oferta');
eq(Lang::fromEn('/en/radar/report'), '/radar/raport', '/en/radar/report → /radar/raport');
$roundTrip = true;
foreach (array_keys(Lang::SEGMENTS) as $seg) { $roundTrip = $roundTrip && Lang::fromEn((string) Lang::toEn('/' . $seg)) === '/' . $seg; }
ok($roundTrip, 'toate secțiunile publice fac drumul RO → EN → RO fără pierderi');
ok(Lang::isEnPath('/en') && Lang::isEnPath('/en/contact') && !Lang::isEnPath('/energie'), 'isEnPath recunoaște doar /en și /en/…');
eq(Lang::current(), 'ro', 'limba implicită este româna');
eq(Lang::with('en', static fn() => Lang::t('Fără răspuns')), 'No answer', 't() traduce în engleză');
eq(Lang::current(), 'ro', 'with() revine la limba anterioară');
eq(Lang::t('Fără răspuns'), 'Fără răspuns', 'în română textul rămâne neschimbat');
eq(Lang::with('en', static fn() => Lang::t('Text fără traducere {x}', ['{x}' => '7'])), 'Text fără traducere 7', 'text netradus → textul românesc, cu variabilele înlocuite');
eq(Lang::with('en', static fn() => url('/despre', false)), '/en/about', 'url() pe o pagină în engleză dă adresa /en/');
eq(url('/despre', false, 'en'), '/en/about', 'url() cu limba cerută explicit');
eq(Lang::with('en', static fn() => fmt_num(1250000.5, 1)), '1,250,000.5', 'fmt_num în engleză: 1,250,000.5');
eq(fmt_num(1250000.5, 1), '1.250.000,5', 'fmt_num în română: 1.250.000,5');
$dict = require __DIR__ . '/../site/app/lang/en.php';
ok(count(array_filter($dict, static fn($v) => !is_string($v) || trim($v) === '')) === 0, 'dicționarul în engleză nu are traduceri goale (' . count($dict) . ' texte)');
$badVars = [];
foreach ($dict as $ro => $en) {
    preg_match_all('~\{[a-z_]+\}~', (string) $ro, $a); preg_match_all('~\{[a-z_]+\}~', (string) $en, $b);
    sort($a[0]); sort($b[0]);
    if ($a[0] !== $b[0]) { $badVars[] = $ro; }
}
eq($badVars, [], 'variabilele {…} sunt aceleași în original și în traducere');

group('Finance::parseAmount — formate englezești');
eq(Finance::parseAmount('1,250,000.50'), 1250000.5, '„1,250,000.50” → 1250000.5');
eq(Finance::parseAmount('3,000,000'), 3000000.0, '„3,000,000” → 3000000');
eq(Finance::parseAmount('240,000'), 240000.0, '„240,000” → 240000 (virgulă pentru mii)');

group('Regula clientului: fără numele unei persoane pe site');
$withName = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../site', FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen(__DIR__ . '/../site/')));
    if (!preg_match('~\.(php|js|css|html|txt|json|svg|webmanifest)$~', $rel) || $rel === 'app/src/Upgrade.php' || str_starts_with($rel, 'uploads/')) { continue; }
    if (preg_match('~\bangelo\b|mitache~i', (string) file_get_contents($f->getPathname()))) { $withName[] = $rel; }
}
eq($withName, [], 'niciun fișier al site-ului (texte, șabloane, traduceri, conținut inițial) nu conține numele (Upgrade.php îl conține doar ca să-l înlocuiască)');
$upg = Radiant\Upgrade::NAME_REPLACEMENTS;
ok(!array_filter($upg, static fn($v) => (bool) preg_match('~angelo|mitache~i', $v)), 'înlocuirile pentru site-urile instalate nu reintroduc numele');
eq(strtr('<p>Radiant Advanced Consulting SRL este condusă de Angelo Daniel Mitache. Lucrăm cu echipe.</p>', $upg), '<p>Radiant Advanced Consulting SRL este un cabinet de consultanță. Lucrăm cu echipe.</p>', 'textul vechi din Despre devine o frază despre firmă');

group('Radarul în engleză');
$defBi = $def;
$defBi['en'] = require __DIR__ . '/../site/app/seed/diagnostic_en.php';
eq(Radiant\Controllers\Admin\DiagnosticAdminController::missingEn($defBi), 0, 'traducerea livrată acoperă toate textele Radarului');
ok(Radiant\Controllers\Admin\DiagnosticAdminController::missingEn($def) > 20, 'fără traducere, toate textele apar ca netraduse');
$orphans = [];
$roIds = [];
foreach ($def['questions'] as $q) { $roIds[$q['id']] = array_column($q['options'], 'id'); }
foreach ($defBi['en']['questions'] as $qid => $qe) {
    if (!isset($roIds[$qid])) { $orphans[] = $qid; continue; }
    foreach (array_keys($qe['options'] ?? []) as $oid) { if (!in_array($oid, $roIds[$qid], true)) { $orphans[] = "$qid/$oid"; } }
}
eq($orphans, [], 'textele în engleză folosesc doar id-uri existente în definiția românească');
$enDef = Engine::localize($defBi, 'en');
ok(!isset($enDef['en']) && ($enDef['lang'] ?? '') === 'en', 'localize() scoate textele brute și marchează limba');
eq($enDef['title'], 'The Radiant Radar', 'titlul în engleză');
eq(array_column($enDef['questions'], 'id'), array_column($def['questions'], 'id'), 'aceleași întrebări, în aceeași ordine');
$sameLevels = true;
foreach ($enDef['questions'] as $i => $q) { $sameLevels = $sameLevels && array_column($q['options'], 'level') === array_column($def['questions'][$i]['options'], 'level'); }
ok($sameLevels, 'nivelurile opțiunilor (regulile de calcul) rămân neschimbate');
ok(!preg_match('~[ăâîșț]~iu', json_encode(array_column($enDef['questions'], 'text'), JSON_UNESCAPED_UNICODE)), 'textele întrebărilor nu mai conțin română');
$roDef = Engine::localize($defBi, 'ro');
eq($roDef['questions'][0]['text'], $def['questions'][0]['text'], 'în română definiția rămâne cea originală');
$partial = $defBi;
$partial['en']['questions'][$def['questions'][0]['id']]['text'] = '';
eq(Radiant\Controllers\Admin\DiagnosticAdminController::missingEn($partial), 1, 'un text șters din traducere apare ca netradus');
eq(Engine::localize($partial, 'en')['questions'][0]['text'], $def['questions'][0]['text'], 'un text netradus rămâne în română, nu dispare');
$rRo = Engine::evaluate($def, Engine::normalize($def, $base + ['q' => $weak])['answers']);
$rEn = Lang::with('en', static fn() => Engine::evaluate($enDef, Engine::normalize($enDef, $base + ['q' => $weak])['answers']));
eq($rEn['primary']['question_id'], $rRo['primary']['question_id'], 'aceleași răspunsuri → aceeași prioritate în ambele limbi');
eq($rEn['lang'] ?? null, 'en', 'rezultatul reține limba engleză');
ok($rEn['primary']['observation'] !== $rRo['primary']['observation'], 'observația principală este cea tradusă');

group('Business Simulators');
use Radiant\Lab\Simulators;
use Radiant\Lab\Maturity;
use Radiant\Lab\Benchmark;
$near = static fn(float $a, float $b, float $eps = 0.01): bool => abs($a - $b) <= $eps;
$sp = Simulators::price(2500000, 35, 600000, 5, -3);
ok($near($sp['now']['profit'], 275000) && $near($sp['new']['profit'], 370000), 'preț +5%, volum −3%: profitul 275.000 → 370.000');
ok($near($sp['new']['revenue'], 2500000 * 1.05 * 0.97), 'veniturile noi = R × (1 + p) × (1 + q)');
ok($near($sp['new']['margin'], 40 / 1.05 * 1, 0.001), 'marja nouă = (m + p) / (1 + p)');
ok($near($sp['same_profit_volume'], -12.5), 'la +5% preț, volumul poate scădea cu 12,5% la același profit (m / (m + p) − 1)');
$sp2 = Simulators::price(1000000, 30, 200000, -10, 0);
ok($near($sp2['new']['profit'], 0) && $near($sp2['same_profit_volume'], 50), 'reducere 10% la marjă 30%: profitul dispare; volumul trebuie să crească cu 50%');
$chk = Simulators::price(1000000, 30, 100000, 0, 10);
ok($near($chk['profit_change'], 30000), 'doar volum +10%: profitul crește cu 10% din marja de contribuție');
$be = Simulators::breakeven(2500000, 35, 600000, 120000);
ok($near($be['breakeven'], 600000 / 0.35) && $near($be['safety'], 2500000 - 600000 / 0.35), 'pragul de rentabilitate = F / m; marja de siguranță = R − prag');
ok($near($be['extra_revenue'], 120000 / 0.35) && $near($be['breakeven_new'], 720000 / 0.35), 'un cost fix nou ΔF cere ΔF / m venituri în plus');
$be2 = Simulators::breakeven(500000, 20, 200000);
ok($be2['safety'] < 0 && $near($be2['profit'], -100000), 'sub prag: marja de siguranță negativă, pierdere');
$cs = Simulators::cash(2500000, 450000, 45, 8);
ok($near($cs['days'], 65.7, 0.05) && $near($cs['at_target'], 2500000 * 45 / 365) && $near($cs['freed'], 450000 - 2500000 * 45 / 365), 'încasări: 66 de zile acum; la 45 de zile se eliberează diferența');
ok($near($cs['interest'], $cs['freed'] * 0.08), 'dobânda evitată = numerarul eliberat × dobânda');
ok(Simulators::cash(1000000, 50000, 30)['freed'] < 0, 'o țintă mai lungă decât termenul actual blochează numerar în plus');
eq(Simulators::parsePercent('12,5'), 12.5, 'procent „12,5” → 12.5');
eq(Simulators::parsePercent('-5 %'), -5.0, 'procent „-5 %” → -5');
eq(Simulators::parsePercent('abc'), null, 'procent invalid → null');
$f = Simulators::read(['sim' => 'price', 'currency' => 'EUR', 'revenue' => '2.500.000', 'margin' => '35', 'fixed' => '600.000', 'dp' => '5', 'dq' => '-3']);
ok($f['errors'] === [] && $f['in']['revenue'] === 2500000.0 && $f['values']['currency'] === 'EUR', 'formularul preț și volum acceptă sume în format românesc');
$f = Simulators::read(['sim' => 'price', 'revenue' => '', 'margin' => '150', 'fixed' => '-1', 'dp' => '-40', 'dq' => 'x']);
ok(isset($f['errors']['revenue'], $f['errors']['margin'], $f['errors']['fixed'], $f['errors']['dq']), 'valori lipsă, marjă peste 100%, cost negativ și text sunt respinse');
$f = Simulators::read(['sim' => 'price', 'revenue' => '100', 'margin' => '30', 'fixed' => '0', 'dp' => '-40', 'dq' => '0']);
ok(isset($f['errors']['dp']), 'o reducere de preț mai mare decât marja de contribuție este respinsă');
$f = Simulators::read(['sim' => 'cash', 'revenue' => '1000', 'receivables' => '100', 'target' => '400']);
ok(isset($f['errors']['target']) && !isset($f['errors']['rate']), 'ținta peste 365 de zile este respinsă; dobânda este opțională');
eq(Simulators::read(['sim' => 'altceva'])['kind'], 'price', 'un simulator necunoscut → preț și volum');

group('Maturity Assessment');
eq(Maturity::count(), 18, '18 practici');
eq(count(Maturity::DIMENSIONS), 6, '6 dimensiuni');
$all = static function (string $v): array { $a = []; foreach (Maturity::DIMENSIONS as $d) { foreach (array_keys($d['items']) as $id) { $a[$id] = $v; } } return $a; };
eq(Maturity::score($all('1'))['index'], 0, 'toate „Informal” → indice 0');
eq(Maturity::score($all('4'))['index'], 100, 'toate „Organizat și verificat regulat” → indice 100');
$mix = $all('3');
foreach (['k1', 'k2', 'k3'] as $id) { $mix[$id] = '1'; }
foreach (['s1', 's2', 's3'] as $id) { $mix[$id] = '4'; }
$mix['o1'] = $mix['o2'] = $mix['o3'] = '2';
$mr = Maturity::score($mix);
eq($mr['index'], 56, 'profil mixt (4, 3, 1, 3, 2, 3) → indice 56');
eq($mr['weakest'], 'indicatori', 'dimensiunea cea mai slabă: indicatorii');
eq($mr['strongest'], 'strategie', 'punctul de sprijin: strategia');
$nk = $mix;
$nk['d1'] = $nk['d2'] = $nk['d3'] = Maturity::UNKNOWN;
$nr = Maturity::score($nk);
ok($nr['unknown'] === 3 && $nr['missing_dims'] === ['digital'] && $nr['dimensions']['digital']['level'] === null, '„Nu știu” nu intră în calcul; dimensiunea fără răspuns este semnalată');
eq($nr['index'], 53, 'indicele se calculează doar din dimensiunile cu răspuns');
eq(Maturity::score($all(Maturity::UNKNOWN))['index'], null, 'numai „Nu știu” → indicele nu se calculează');
$even = Maturity::score($all('2'));
ok($even['even'] && $even['weakest'] === 'strategie' && $even['strongest'] === null, 'toate egale: prima dimensiune pentru primul pas, fără punct de sprijin');
$rd = Maturity::read(['a' => ['s2' => 'nk'] + $all('2')]);
ok(isset($rd['errors']) && $rd['errors'] === [] , 'formular complet → fără erori');
$rd = Maturity::read(['a' => ['s1' => '9', 's2' => '<x>']]);
ok(isset($rd['errors']['s1'], $rd['errors']['s2'], $rd['errors']['d3']), 'valori în afara scalei sau lipsă → erori pe practică');
$untranslated = [];
$dictEn = require __DIR__ . '/../site/app/lang/en.php';
foreach (Maturity::DIMENSIONS as $d) { foreach (array_merge([$d['label'], $d['short'], $d['step']], array_values($d['items'])) as $x) { if (!isset($dictEn[$x])) { $untranslated[] = $x; } } }
foreach (Maturity::SCALE as [$a, $b]) { foreach ([$a, $b] as $x) { if (!isset($dictEn[$x])) { $untranslated[] = $x; } } }
eq($untranslated, [], 'toate textele evaluării au traducere în engleză');

group('Business Benchmark');
$bd = Benchmark::data();
ok(Benchmark::available() && $bd['year'] >= 2021 && $bd['eur_ron'] > 4 && $bd['eur_ron'] < 6, 'datele Eurostat sunt prezente (anul ' . $bd['year'] . ', curs ' . $bd['eur_ron'] . ')');
ok(count(array_filter(array_keys($bd['sectors']), static fn($c) => strlen($c) > 1)) >= 80, 'peste 80 de diviziuni CAEN');
ok(($bd['source']['license'] ?? '') === 'CC BY 4.0' && str_contains((string) ($bd['source']['url'] ?? ''), 'eurostat'), 'sursa și licența sunt înregistrate');
$caen = (static fn() => require __DIR__ . '/../site/app/data/caen-ro.php')();
eq(array_values(array_diff(array_keys($bd['sectors']), array_keys($caen))), [], 'fiecare sector are denumire românească (CAEN)');
eq([Benchmark::sizeClass(1), Benchmark::sizeClass(9), Benchmark::sizeClass(10), Benchmark::sizeClass(49), Benchmark::sizeClass(50), Benchmark::sizeClass(250)], ['0-9', '0-9', '10-19', '20-49', '50-249', 'GE250'], 'clasele de mărime după persoanele ocupate');
$ref = Benchmark::reference('C25', '20-49', 'turn_emp');
ok($ref !== null && $ref['exact'] && $ref['code'] === 'C25' && $ref['size'] === '20-49', 'valoarea exactă când Eurostat o publică');
$gap = null;
foreach ($bd['values'] as $code => $sz) { if (strlen($code) > 1 && isset($sz['10-19']) && $sz['10-19']['gor'] === null && isset($sz['TOTAL']['gor']) && $sz['TOTAL']['gor'] !== null) { $gap = $code; break; } }
$ref = $gap ? Benchmark::reference($gap, '10-19', 'gor') : null;
ok($gap !== null && $ref !== null && !$ref['exact'] && $ref['size'] === 'TOTAL' && $ref['code'] === $gap, 'valoare confidențială → aceeași activitate, toate mărimile (' . $gap . ')');
$rate = $bd['eur_ron'];
$m = Benchmark::firmMetrics(['currency' => 'RON', 'persons' => 10, 'turnover' => 1000000 * $rate, 'personnel' => 200000 * $rate, 'ebitda' => 100000 * $rate]);
ok($near($m['turn_emp'], 100) && $near($m['lc_emp'], 20) && $near($m['gor'], 10) && $near($m['labpry'], 30), 'indicatorii firmei în mii EUR pe persoană, din lei la cursul mediu');
$m = Benchmark::firmMetrics(['currency' => 'EUR', 'persons' => 4, 'turnover' => 800000, 'personnel' => null, 'ebitda' => null]);
ok($near($m['turn_emp'], 200) && $m['lc_emp'] === null && $m['gor'] === null && $m['labpry'] === null, 'fără costul cu personalul și EBITDA, doar cifra de afaceri pe persoană');
eq([Benchmark::position('turn_emp', 100, 100), Benchmark::position('turn_emp', 114, 100), Benchmark::position('turn_emp', 80, 100), Benchmark::position('turn_emp', 120, 100)], ['near', 'near', 'below', 'above'], 'poziția: ±15% este „apropiat”');
eq([Benchmark::position('gor', 10, 12), Benchmark::position('gor', 8, 12), Benchmark::position('gor', 16, 12)], ['near', 'below', 'above'], 'rata: ±3 puncte procentuale este „apropiat”');
$fr = Benchmark::read(['sector' => 'C25', 'persons' => '35', 'turnover' => '12.000.000', 'currency' => 'RON', 'personnel' => '2.600.000', 'ebitda' => '-150.000']);
ok($fr['errors'] === [] && $fr['in']['ebitda'] === -150000.0, 'formular valid, EBITDA poate fi negativ');
$cmp = Benchmark::compare($fr['in']);
ok($cmp['size'] === '20-49' && count($cmp['rows']) === 4 && $cmp['rows']['gor']['position'] === 'below', 'comparația: clasa 20–49, patru indicatori, rata negativă sub medie');
$fr = Benchmark::read(['sector' => 'C', 'persons' => '0', 'turnover' => '-5', 'personnel' => '-1']);
ok(isset($fr['errors']['sector'], $fr['errors']['persons'], $fr['errors']['turnover'], $fr['errors']['personnel']), 'secțiune în loc de diviziune, zero persoane, sume negative → erori');
$fr = Benchmark::read(['sector' => 'C25', 'persons' => '2,5', 'turnover' => '1000']);
ok(isset($fr['errors']['persons']), 'numărul de persoane trebuie să fie întreg');
ok(Lang::with('en', static fn() => Benchmark::label('J62')) !== Benchmark::label('J62') && Benchmark::label('J62') === 'Activități de servicii în tehnologia informației', 'denumirea sectorului în limba paginii');

group('Business Lab: adrese și actualizarea 1.2.0');
eq(url('/business-lab/maturitate', false, 'en'), '/en/business-lab/maturity', 'Maturity Assessment în engleză: /en/business-lab/maturity');
eq(url('/business-lab/simulatoare', false, 'en'), '/en/business-lab/simulators', 'Business Simulators în engleză: /en/business-lab/simulators');
eq(Lang::fromEn('/en/business-lab/benchmark'), '/business-lab/benchmark', 'Business Benchmark: /en/business-lab/benchmark → /business-lab/benchmark');
$seedRo = require __DIR__ . '/../site/app/seed/content.php';
$urls = array_column($seedRo['settings']['home']['lab']['tools'], 'url');
eq($urls, ['/radar', '/business-lab/maturitate', '/business-lab/simulatoare', '/business-lab/benchmark'], 'conținutul inițial: toate cele patru carduri au adresă');
eq(array_column($seedRo['settings']['home_en']['lab']['tools'], 'url'), $urls, 'și în engleză');
ok(!preg_match('~în dezvoltare|in development~i', json_encode([$seedRo['settings']['home']['lab'], $seedRo['settings']['home_en']['lab'], $seedRo['system_pages']['lab']], JSON_UNESCAPED_UNICODE)), 'conținutul inițial nu mai spune „în dezvoltare”');
eq(array_keys(Radiant\Upgrade::LAB_TOOLS), ['Maturity Assessment', 'Business Simulators', 'Business Benchmark'], 'actualizarea cunoaște cele trei instrumente');
ok(is_file(__DIR__ . '/../site/app/migrations/0004_business_lab.php'), 'migrația 0004_business_lab există');

echo "\n" . ($fail ? "EȘUAT" : "OK") . ": $pass trecute, $fail eșuate\n";
exit($fail ? 1 : 0);
