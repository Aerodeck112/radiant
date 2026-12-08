<?php
/**
 * Descarcă datele oficiale pentru Business Benchmark și generează site/app/data/benchmark-ro.php.
 *
 *   php tools/benchmark-data.php [--year=2024]
 *
 * Surse (Eurostat, licență CC BY 4.0, https://ec.europa.eu/eurostat/about-us/policies/copyright):
 *  - sbs_sc_ovw    Enterprise statistics by size class and NACE Rev. 2 activity (from 2021 onwards), România;
 *  - ert_bil_eur_a Cursul mediu anual EUR/RON, pentru conversia cifrelor introduse în lei.
 *
 * Se păstrează secțiunile (B, C, …) și diviziunile CAEN/NACE (C10, C25, …), pe clase de mărime.
 * Valorile confidențiale (marcate „c” de Eurostat) sau lipsă rămân null: instrumentul trece atunci la nivelul
 * mai larg (toate mărimile, apoi secțiunea), fără să estimeze nimic.
 * Rulează când Eurostat publică un an nou, apoi construiește o actualizare.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$opt = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('~^--([a-z-]+)=(.*)$~', $a, $m)) {
        $opt[$m[1]] = $m[2];
    }
}
$api = 'https://ec.europa.eu/eurostat/api/dissemination/statistics/1.0/data/';

function fetch_json(string $url): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 120, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT => 'radiant-benchmark-data/1.0']);
    if (getenv('CURL_CA_BUNDLE')) {
        curl_setopt($ch, CURLOPT_CAINFO, getenv('CURL_CA_BUNDLE'));
    }
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($body === false || $code !== 200) {
        fwrite(STDERR, "EROARE: $url → HTTP $code " . curl_error($ch) . "\n");
        exit(1);
    }
    $d = json_decode((string) $body, true);
    if (!is_array($d) || !isset($d['value'], $d['dimension'], $d['id'], $d['size'])) {
        fwrite(STDERR, "EROARE: răspuns neașteptat de la $url\n");
        exit(1);
    }
    return $d;
}

/** Valoarea pentru o combinație de categorii (format JSON-stat 2.0). */
function cell(array $d, array $pick): mixed
{
    $idx = 0;
    $mult = 1;
    for ($i = count($d['id']) - 1; $i >= 0; $i--) {
        $dim = $d['id'][$i];
        $pos = $d['dimension'][$dim]['category']['index'][$pick[$dim]] ?? null;
        if ($pos === null) {
            return null;
        }
        $idx += $pos * $mult;
        $mult *= $d['size'][$i];
    }
    return $d['value'][(string) $idx] ?? null;
}

$time = isset($opt['year']) ? 'time=' . (int) $opt['year'] : 'lastTimePeriod=1';
$sbs = fetch_json($api . 'sbs_sc_ovw?geo=RO&format=JSON&lang=EN&' . $time);
$year = (int) array_key_first($sbs['dimension']['time']['category']['index']);
$fx = fetch_json($api . 'ert_bil_eur_a?currency=RON&statinfo=AVG&format=JSON&lang=EN&time=' . $year);
$rate = (float) (array_values($fx['value'])[0] ?? 0);
if ($rate <= 0) {
    fwrite(STDERR, "EROARE: lipsește cursul mediu EUR/RON pentru $year\n");
    exit(1);
}

$indicators = ['ent' => 'ENT_NR', 'emp' => 'EMP_NR', 'turn_emp' => 'NETTUR_EMP_TEUR', 'gor' => 'GOR_PC',
    'lc_emp' => 'LC_EMP_TEUR', 'labpry' => 'LABPRY_TEUR'];
$sizes = ['TOTAL', '0-9', '10-19', '20-49', '50-249', 'GE250'];
$labels = $sbs['dimension']['nace_r2']['category']['label'];
$sectors = [];
$values = [];
foreach (array_keys($sbs['dimension']['nace_r2']['category']['index']) as $code) {
    if (!preg_match('~^[B-S](\d\d)?$~', $code)) {
        continue; // doar secțiuni și diviziuni
    }
    $sectors[$code] = $labels[$code];
    foreach ($sizes as $size) {
        $row = [];
        foreach ($indicators as $k => $ind) {
            $v = cell($sbs, ['freq' => 'A', 'indic_sbs' => $ind, 'nace_r2' => $code, 'size_emp' => $size, 'geo' => 'RO', 'time' => (string) $year]);
            $row[$k] = $v === null ? null : (float) $v;
        }
        if (array_filter($row, static fn($v) => $v !== null)) {
            $values[$code][$size] = $row;
        }
    }
}

$data = [
    'geo' => 'RO',
    'year' => $year,
    'eur_ron' => $rate,
    'source' => [
        'name' => 'Eurostat, Structural business statistics (sbs_sc_ovw); curs mediu anual EUR/RON (ert_bil_eur_a)',
        'url' => 'https://ec.europa.eu/eurostat/databrowser/view/sbs_sc_ovw/default/table',
        'updated' => substr((string) ($sbs['updated'] ?? ''), 0, 10),
        'retrieved' => gmdate('Y-m-d'),
        'license' => 'CC BY 4.0',
    ],
    'sectors' => $sectors,
    'values' => $values,
];
$out = $root . '/site/app/data/benchmark-ro.php';
@mkdir(dirname($out), 0755, true);
$php = "<?php\n/**\n * Date oficiale pentru Business Benchmark — generat de tools/benchmark-data.php, nu se editează manual.\n"
    . " * Sursa: {$data['source']['name']}, actualizat de Eurostat la {$data['source']['updated']}, descărcat la {$data['source']['retrieved']}.\n"
    . " * Valori: ent = întreprinderi, emp = persoane ocupate, turn_emp = cifra de afaceri netă pe persoană (mii EUR),\n"
    . " * gor = rata brută a excedentului din exploatare (%), lc_emp = costul muncii pe persoană (mii EUR), labpry = valoarea adăugată pe persoană (mii EUR).\n"
    . " */\ndefined('RADIANT') || exit;\n\nreturn " . var_export($data, true) . ";\n";
file_put_contents($out, $php);
printf("%s\nAnul %d · %d sectoare · curs EUR/RON %.4f · Eurostat actualizat %s\n", $out, $year, count($sectors), $rate, $data['source']['updated']);
