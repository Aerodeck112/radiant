<?php
declare(strict_types=1);

namespace Radiant\Lab;

use Radiant\Diagnostic\Finance;
use Radiant\Lang;

/**
 * Business Benchmark: compară câțiva indicatori ai firmei cu media sectorului din România,
 * din datele oficiale Eurostat (statistica structurală a întreprinderilor), pe clase de mărime.
 * Media sectorului este un raport între totaluri (de exemplu cifra de afaceri totală / persoanele ocupate totale),
 * nu o mediană. Unde Eurostat nu publică valoarea (confidențială), se folosește nivelul mai larg, afișat ca atare.
 * Valorile introduse nu se salvează.
 */
final class Benchmark
{
    /** Clasele de mărime Eurostat, după persoanele ocupate. */
    public const SIZES = ['0-9' => [1, 9], '10-19' => [10, 19], '20-49' => [20, 49], '50-249' => [50, 249], 'GE250' => [250, PHP_INT_MAX]];

    /** Indicatorii comparați, în ordinea afișării. */
    public const INDICATORS = [
        'turn_emp' => ['label' => 'Cifra de afaceri pe persoană ocupată', 'unit' => 'eur', 'needs' => []],
        'labpry' => ['label' => 'Valoarea adăugată pe persoană ocupată', 'unit' => 'eur', 'needs' => ['personnel', 'ebitda']],
        'lc_emp' => ['label' => 'Costul cu personalul pe persoană ocupată', 'unit' => 'eur', 'needs' => ['personnel']],
        'gor' => ['label' => 'Rata excedentului brut din exploatare', 'unit' => 'pct', 'needs' => ['ebitda']],
    ];

    /** Pragul de la care o diferență contează: ±15% pentru valori pe persoană, ±3 puncte procentuale pentru rată. */
    public const NEAR_RATIO = 0.15;
    public const NEAR_PP = 3.0;

    private static ?array $data = null;

    public static function data(): array
    {
        if (self::$data === null) {
            $file = RADIANT_APP . '/data/benchmark-ro.php';
            $d = is_file($file) ? (static fn() => require $file)() : [];
            self::$data = is_array($d) && isset($d['values']) ? $d : ['year' => 0, 'eur_ron' => 0, 'sectors' => [], 'values' => [], 'source' => []];
        }
        return self::$data;
    }

    public static function available(): bool
    {
        return self::data()['values'] !== [] && (float) self::data()['eur_ron'] > 0;
    }

    /** Denumirea unui sector în limba paginii. */
    public static function label(string $code): string
    {
        static $ro = null;
        if ($ro === null) {
            $f = RADIANT_APP . '/data/caen-ro.php';
            $ro = is_file($f) ? (static fn() => require $f)() : [];
        }
        $en = (string) (self::data()['sectors'][$code] ?? $code);
        return Lang::isEn() ? $en : (string) ($ro[$code] ?? $en);
    }

    /** Codul afișat: „62” pentru diviziuni, „J” pentru secțiuni. */
    public static function shortCode(string $code): string
    {
        return strlen($code) > 1 ? substr($code, 1) : $code;
    }

    /** Lista pentru câmpul de alegere: secțiune → [cod diviziune → denumire]. */
    public static function sectorOptions(): array
    {
        $out = [];
        foreach (array_keys(self::data()['sectors']) as $code) {
            if (strlen($code) === 1) {
                $out[$code] = ['label' => self::label($code), 'divisions' => []];
            } elseif (isset($out[$code[0]]) && isset(self::data()['values'][$code])) {
                $out[$code[0]]['divisions'][$code] = self::label($code);
            }
        }
        return array_filter($out, static fn($s) => $s['divisions'] !== []);
    }

    public static function sizeClass(int $persons): string
    {
        foreach (self::SIZES as $k => [$lo, $hi]) {
            if ($persons >= $lo && $persons <= $hi) {
                return $k;
            }
        }
        return '0-9';
    }

    /** Eticheta unei clase de mărime. */
    public static function sizeLabel(string $size): string
    {
        return match ($size) {
            '0-9' => t('1–9 persoane'),
            '10-19' => t('10–19 persoane'),
            '20-49' => t('20–49 persoane'),
            '50-249' => t('50–249 persoane'),
            'GE250' => t('250 de persoane sau mai multe'),
            default => t('toate mărimile'),
        };
    }

    /**
     * Valoarea de referință pentru un indicator, cu trecere la nivelul mai larg când lipsește:
     * diviziune + mărime → diviziune, toate mărimile → secțiune + mărime → secțiune, toate mărimile.
     * @return array{value: float, code: string, size: string, ent: ?float, exact: bool}|null
     */
    public static function reference(string $code, string $size, string $ind): ?array
    {
        $v = self::data()['values'];
        $tries = [[$code, $size], [$code, 'TOTAL']];
        if (strlen($code) > 1) {
            $tries[] = [$code[0], $size];
            $tries[] = [$code[0], 'TOTAL'];
        }
        foreach ($tries as $i => [$c, $s]) {
            $x = $v[$c][$s][$ind] ?? null;
            if ($x !== null) {
                return ['value' => (float) $x, 'code' => $c, 'size' => $s, 'ent' => isset($v[$c][$s]['ent']) ? (float) $v[$c][$s]['ent'] : null, 'exact' => $i === 0];
            }
        }
        return null;
    }

    /**
     * Citește și validează formularul.
     * @return array{values: array<string,string>, in: array<string,mixed>, errors: array<string,string>}
     */
    public static function read(array $post): array
    {
        $values = [];
        foreach (['sector', 'persons', 'turnover', 'personnel', 'ebitda'] as $k) {
            $values[$k] = mb_substr(trim((string) ($post[$k] ?? '')), 0, 30);
        }
        $values['currency'] = in_array($post['currency'] ?? '', ['RON', 'EUR'], true) ? (string) $post['currency'] : 'RON';
        $errors = [];
        $in = ['currency' => $values['currency']];
        $sector = $values['sector'];
        if (!isset(self::data()['values'][$sector]) || strlen($sector) < 2) {
            $errors['sector'] = 'Alege domeniul de activitate.';
        }
        $in['sector'] = $sector;
        $p = Finance::parseAmount($values['persons']);
        if ($values['persons'] === '') {
            $errors['persons'] = 'Completează numărul de persoane.';
        } elseif ($p === null || $p < 1 || floor($p) != $p || $p > 1000000) {
            $errors['persons'] = 'Scrie un număr întreg de persoane, cel puțin 1.';
        }
        $in['persons'] = $p === null ? null : (int) $p;
        $t = Finance::parseAmount($values['turnover']);
        if ($values['turnover'] === '') {
            $errors['turnover'] = 'Completează cifra de afaceri.';
        } elseif ($t === null || $t <= 0) {
            $errors['turnover'] = 'Scrie o sumă mai mare decât zero, de exemplu 2.500.000.';
        }
        $in['turnover'] = $t;
        foreach (['personnel' => false, 'ebitda' => true] as $k => $canBeNegative) {
            $in[$k] = null;
            if ($values[$k] === '') {
                continue;
            }
            $x = Finance::parseAmount($values[$k]);
            if ($x === null || (!$canBeNegative && $x < 0)) {
                $errors[$k] = $canBeNegative ? 'Scrie o sumă, de exemplu 300.000 sau -50.000.' : 'Scrie o sumă pozitivă, de exemplu 600.000.';
            } elseif ($t !== null && $t > 0 && abs($x) > $t * 5) {
                $errors[$k] = 'Valoarea pare prea mare față de cifra de afaceri. Verifică cifrele.';
            } else {
                $in[$k] = $x;
            }
        }
        return ['values' => $values, 'in' => $in, 'errors' => $errors];
    }

    /** Cifrele firmei, în mii de euro pe persoană (și procent pentru rată). */
    public static function firmMetrics(array $in): array
    {
        $rate = $in['currency'] === 'EUR' ? 1.0 : (float) self::data()['eur_ron'];
        $eur = static fn(?float $x) => $x === null ? null : $x / $rate;
        $n = max(1, (int) $in['persons']);
        $turnover = $eur($in['turnover']);
        $personnel = $eur($in['personnel'] ?? null);
        $ebitda = $eur($in['ebitda'] ?? null);
        return [
            'turn_emp' => $turnover / $n / 1000,
            'lc_emp' => $personnel === null ? null : $personnel / $n / 1000,
            'gor' => $ebitda === null ? null : $ebitda / $turnover * 100,
            'labpry' => ($personnel === null || $ebitda === null) ? null : ($ebitda + $personnel) / $n / 1000,
        ];
    }

    /** Poziția față de referință: below / near / above. */
    public static function position(string $ind, float $firm, float $ref): string
    {
        if (self::INDICATORS[$ind]['unit'] === 'pct') {
            $d = $firm - $ref;
            return abs($d) <= self::NEAR_PP ? 'near' : ($d < 0 ? 'below' : 'above');
        }
        if ($ref <= 0) {
            return $firm > 0 ? 'above' : 'near';
        }
        $r = $firm / $ref - 1;
        return abs($r) <= self::NEAR_RATIO ? 'near' : ($r < 0 ? 'below' : 'above');
    }

    /** Ce merită verificat, după indicator și poziție. Texte neutre: o diferență nu este în sine bună sau rea. */
    public static function reading(string $ind, string $pos): string
    {
        $t = [
            'turn_emp' => [
                'below' => 'Vânzările pe persoană sunt sub media sectorului. Merită verificat dacă diferența vine din prețuri, din mixul de produse și servicii sau din timpul consumat pe activități care nu se facturează.',
                'near' => 'Vânzările pe persoană sunt apropiate de media sectorului.',
                'above' => 'Vânzările pe persoană sunt peste media sectorului. Poate fi un semn de eficiență, dar și de activitate externalizată sau de produse cu cost mare de achiziție; marja spune mai mult.',
            ],
            'labpry' => [
                'below' => 'Valoarea adăugată pe persoană este sub media sectorului. Merită verificat ce parte din vânzări se duce pe materiale și servicii cumpărate și unde se pierde timp în procese.',
                'near' => 'Valoarea adăugată pe persoană este apropiată de media sectorului.',
                'above' => 'Valoarea adăugată pe persoană este peste media sectorului: fiecare persoană produce, în medie, mai multă valoare decât în sector.',
            ],
            'lc_emp' => [
                'below' => 'Costul cu personalul pe persoană este sub media sectorului. Merită corelat cu valoarea adăugată pe persoană și cu fluctuația de personal.',
                'near' => 'Costul cu personalul pe persoană este apropiat de media sectorului.',
                'above' => 'Costul cu personalul pe persoană este peste media sectorului. Merită corelat cu valoarea adăugată pe persoană: un cost mai mare se justifică dacă și valoarea produsă este mai mare.',
            ],
            'gor' => [
                'below' => 'Rata excedentului brut din exploatare este sub media sectorului. Merită verificate prețurile, costurile directe și costurile fixe, în această ordine.',
                'near' => 'Rata excedentului brut din exploatare este apropiată de media sectorului.',
                'above' => 'Rata excedentului brut din exploatare este peste media sectorului.',
            ],
        ];
        return $t[$ind][$pos] ?? '';
    }

    /** Comparația completă pentru un formular valid. */
    public static function compare(array $in): array
    {
        $size = self::sizeClass((int) $in['persons']);
        $firm = self::firmMetrics($in);
        $rows = [];
        foreach (self::INDICATORS as $ind => $meta) {
            $ref = self::reference($in['sector'], $size, $ind);
            $mine = $firm[$ind];
            $rows[$ind] = [
                'key' => $ind, 'label' => $meta['label'], 'unit' => $meta['unit'], 'firm' => $mine, 'ref' => $ref,
                'position' => ($mine !== null && $ref !== null) ? self::position($ind, $mine, $ref['value']) : null,
                'missing_input' => $mine === null,
            ];
            $rows[$ind]['reading'] = $rows[$ind]['position'] ? self::reading($ind, $rows[$ind]['position']) : '';
        }
        $group = self::data()['values'][$in['sector']][$size] ?? null;
        return [
            'sector' => $in['sector'], 'size' => $size, 'rows' => $rows,
            'group_ent' => $group['ent'] ?? null, 'group_emp' => $group['emp'] ?? null,
            'year' => (int) self::data()['year'], 'eur_ron' => (float) self::data()['eur_ron'], 'currency' => $in['currency'],
        ];
    }
}
