<?php
declare(strict_types=1);

namespace Radiant\Diagnostic;

/**
 * Reguli financiare deterministe ale Radarului (documentate în docs/REGULI-DIAGNOSTIC.md).
 *
 * Fiecare valoare este „exactă”, „interval” sau „omisă”. Intervalele sunt [min, max], cu max=null pentru
 * intervalele deschise („peste …”). Calculăm doar când datele sunt compatibile și numitorul este pozitiv.
 * Nu folosim benchmarkuri sectoriale și nu estimăm profit pierdut.
 */
final class Finance
{
    /** Pragul peste care un interval de marjă este prea larg pentru a fi afișat ca procent (puncte procentuale). */
    public const MAX_MARGIN_SPAN = 10.0;
    /** Raportul maxim max/min pentru afișarea cifrei de afaceri pe angajat ca interval. */
    public const MAX_RPE_RATIO = 2.0;

    public const CURRENCIES = ['RON', 'EUR'];

    public static function revenueBands(string $cur): array
    {
        $m = $cur === 'EUR' ? 0.2 : 1.0;
        return [
            'r1' => ['label' => 'Sub ' . self::short(500000 * $m), 'min' => 1, 'max' => 500000 * $m],
            'r2' => ['label' => self::short(500000 * $m) . ' – ' . self::short(2000000 * $m), 'min' => 500000 * $m, 'max' => 2000000 * $m],
            'r3' => ['label' => self::short(2000000 * $m) . ' – ' . self::short(10000000 * $m), 'min' => 2000000 * $m, 'max' => 10000000 * $m],
            'r4' => ['label' => self::short(10000000 * $m) . ' – ' . self::short(50000000 * $m), 'min' => 10000000 * $m, 'max' => 50000000 * $m],
            'r5' => ['label' => self::short(50000000 * $m) . ' – ' . self::short(250000000 * $m), 'min' => 50000000 * $m, 'max' => 250000000 * $m],
            'r6' => ['label' => 'Peste ' . self::short(250000000 * $m), 'min' => 250000000 * $m, 'max' => null],
        ];
    }

    public static function profitBands(string $cur): array
    {
        $m = $cur === 'EUR' ? 0.2 : 1.0;
        return [
            'p1' => ['label' => 'Pierdere mai mare de ' . self::short(1000000 * $m), 'min' => null, 'max' => -1000000 * $m],
            'p2' => ['label' => 'Pierdere între ' . self::short(100000 * $m) . ' și ' . self::short(1000000 * $m), 'min' => -1000000 * $m, 'max' => -100000 * $m],
            'p3' => ['label' => 'Pierdere de până la ' . self::short(100000 * $m), 'min' => -100000 * $m, 'max' => -1],
            'p0' => ['label' => 'Zero (nici profit, nici pierdere)', 'min' => 0, 'max' => 0],
            'p4' => ['label' => 'Profit de până la ' . self::short(100000 * $m), 'min' => 1, 'max' => 100000 * $m],
            'p5' => ['label' => 'Profit între ' . self::short(100000 * $m) . ' și ' . self::short(500000 * $m), 'min' => 100000 * $m, 'max' => 500000 * $m],
            'p6' => ['label' => 'Profit între ' . self::short(500000 * $m) . ' și ' . self::short(2000000 * $m), 'min' => 500000 * $m, 'max' => 2000000 * $m],
            'p7' => ['label' => 'Profit între ' . self::short(2000000 * $m) . ' și ' . self::short(10000000 * $m), 'min' => 2000000 * $m, 'max' => 10000000 * $m],
            'p8' => ['label' => 'Profit peste ' . self::short(10000000 * $m), 'min' => 10000000 * $m, 'max' => null],
        ];
    }

    public static function employeeBands(): array
    {
        return [
            'e0' => ['label' => 'Niciun angajat', 'min' => 0, 'max' => 0],
            'e1' => ['label' => '1 – 9', 'min' => 1, 'max' => 9],
            'e2' => ['label' => '10 – 49', 'min' => 10, 'max' => 49],
            'e3' => ['label' => '50 – 249', 'min' => 50, 'max' => 249],
            'e4' => ['label' => '250 – 999', 'min' => 250, 'max' => 999],
            'e5' => ['label' => '1.000 sau mai mulți', 'min' => 1000, 'max' => null],
        ];
    }

    /** 500000 → „500.000”, 2000000 → „2 mil.” */
    public static function short(float $v): string
    {
        if ($v >= 1000000) {
            $x = $v / 1000000;
            return fmt_num($x, floor($x) == $x ? 0 : 1) . ' mil.';
        }
        return fmt_num($v, 0);
    }

    /**
     * Interpretează o sumă scrisă în stil românesc: „1.250.000”, „1 250 000”, „-50000”, „1250000,50”.
     */
    public static function parseAmount(mixed $raw): ?float
    {
        if (is_int($raw) || is_float($raw)) {
            return (float) $raw;
        }
        $s = trim((string) $raw);
        if ($s === '') {
            return null;
        }
        $s = str_replace(["\u{00A0}", ' ', '−', 'RON', 'EUR', 'lei', 'ron', 'eur'], ['', '', '-', '', '', '', '', ''], $s);
        $neg = str_starts_with($s, '-');
        $s = ltrim($s, '-+');
        if (!preg_match('~^[0-9.,]+$~', $s)) {
            return null;
        }
        $lastComma = strrpos($s, ',');
        $lastDot = strrpos($s, '.');
        if ($lastComma !== false && ($lastDot === false || $lastComma > $lastDot) && strlen($s) - $lastComma - 1 <= 2) {
            // virgula e separator zecimal
            $s = str_replace('.', '', substr($s, 0, $lastComma)) . '.' . substr($s, $lastComma + 1);
            $s = str_replace(',', '', $s);
        } elseif ($lastDot !== false && substr_count($s, '.') === 1 && strlen($s) - $lastDot - 1 <= 2 && $lastComma === false) {
            // „1250.5” – punct zecimal
        } else {
            $s = str_replace(['.', ','], '', $s);
        }
        if ($s === '' || !is_numeric($s)) {
            return null;
        }
        $v = (float) $s;
        if ($v > 1e13) {
            return null;
        }
        return $neg ? -$v : $v;
    }

    /**
     * Normalizează o valoare din formular.
     * @return array{mode: string, min: ?float, max: ?float, label: string, error?: string}
     */
    public static function value(string $mode, mixed $exact, string $band, array $bands, bool $allowNegative, bool $integer): array
    {
        if ($mode === 'exact') {
            $v = self::parseAmount($exact);
            if ($v === null) {
                return ['mode' => 'omit', 'min' => null, 'max' => null, 'label' => 'Omis', 'error' => 'Valoarea nu a putut fi citită.'];
            }
            if (!$allowNegative && $v < 0) {
                return ['mode' => 'omit', 'min' => null, 'max' => null, 'label' => 'Omis', 'error' => 'Valoarea nu poate fi negativă.'];
            }
            if ($integer) {
                $v = round($v);
            }
            return ['mode' => 'exact', 'min' => $v, 'max' => $v, 'label' => fmt_num($v, $integer ? 0 : 0)];
        }
        if ($mode === 'range' && isset($bands[$band])) {
            $b = $bands[$band];
            return ['mode' => 'range', 'min' => $b['min'] === null ? null : (float) $b['min'],
                'max' => $b['max'] === null ? null : (float) $b['max'], 'label' => $b['label'], 'band' => $band];
        }
        return ['mode' => 'omit', 'min' => null, 'max' => null, 'label' => 'Prefer să omit'];
    }

    public static function known(array $v): bool
    {
        return $v['mode'] !== 'omit';
    }

    /**
     * Marja netă = profit net / cifra de afaceri × 100.
     * @return array{status: string, text: string, min?: float, max?: float}
     *  status: exact | range | sign | none
     */
    public static function margin(array $rev, array $prof): array
    {
        if (!self::known($rev) || !self::known($prof)) {
            return ['status' => 'none', 'text' => 'Marja netă nu se calculează: lipsește cifra de afaceri sau profitul.'];
        }
        if ($rev['mode'] === 'exact' && $rev['min'] <= 0) {
            return ['status' => 'none', 'text' => 'Marja netă nu se calculează: cifra de afaceri indicată este zero.'];
        }
        if ($rev['min'] === null || $rev['min'] <= 0) {
            return ['status' => 'none', 'text' => 'Marja netă nu se calculează: cifra de afaceri nu are o valoare minimă pozitivă.'];
        }
        if ($rev['mode'] === 'exact' && $prof['mode'] === 'exact') {
            if ($prof['min'] > $rev['min']) {
                return ['status' => 'none', 'text' => 'Marja netă nu se calculează: profitul indicat depășește cifra de afaceri. Verifică dacă cele două valori se referă la același an.'];
            }
            $m = $prof['min'] / $rev['min'] * 100;
            $m = round($m, 1);
            $text = 'Marja netă: ' . fmt_num($m, 1) . '%.';
            if ($m < 0) {
                $text .= ' Firma a înregistrat pierdere în perioada indicată.';
            } elseif ($m == 0.0) {
                $text = 'Marja netă: 0%. Firma nu a înregistrat nici profit, nici pierdere în perioada indicată.';
            }
            return ['status' => 'exact', 'text' => $text, 'min' => $m, 'max' => $m];
        }
        // Cel puțin un interval.
        $pmin = $prof['min'];
        $pmax = $prof['max'];
        $rmin = $rev['min'];
        $rmax = $rev['max'];
        $sign = self::sign($pmin, $pmax);
        $bounded = $pmin !== null && $pmax !== null && $rmax !== null;
        if ($bounded) {
            $lo = $pmin >= 0 ? $pmin / $rmax : $pmin / $rmin;
            $hi = $pmax >= 0 ? $pmax / $rmin : $pmax / $rmax;
            $lo *= 100;
            $hi *= 100;
            if ($hi > 100) {
                $hi = 100;
            }
            if ($hi - $lo <= self::MAX_MARGIN_SPAN) {
                $a = (int) floor($lo);
                $b = (int) ceil($hi);
                $text = $a === $b ? 'Marja netă: aproximativ ' . $a . '%.' : 'Marja netă: între ' . $a . '% și ' . $b . '%, după intervalele alese.';
                if ($sign === 'loss') {
                    $text .= ' Firma a înregistrat pierdere în perioada indicată.';
                }
                return ['status' => 'range', 'text' => $text, 'min' => (float) $a, 'max' => (float) $b];
            }
        }
        return match ($sign) {
            'profit' => ['status' => 'sign', 'text' => 'Firma a fost pe profit. Intervalele alese sunt prea largi pentru un procent de marjă fără precizie inventată.'],
            'loss' => ['status' => 'sign', 'text' => 'Firma a înregistrat pierdere. Intervalele alese sunt prea largi pentru un procent de marjă fără precizie inventată.'],
            'zero' => ['status' => 'exact', 'text' => 'Marja netă: 0%. Firma nu a înregistrat nici profit, nici pierdere în perioada indicată.', 'min' => 0.0, 'max' => 0.0],
            default => ['status' => 'none', 'text' => 'Marja netă nu se calculează din intervalele alese.'],
        };
    }

    private static function sign(?float $min, ?float $max): string
    {
        if ($min !== null && $max !== null && $min == 0.0 && $max == 0.0) {
            return 'zero';
        }
        if ($min !== null && $min > 0) {
            return 'profit';
        }
        if ($max !== null && $max < 0) {
            return 'loss';
        }
        return 'mixed';
    }

    /**
     * Cifra de afaceri pe angajat (medie anuală).
     * @return array{status: string, text: string, min?: float, max?: float}
     */
    public static function revenuePerEmployee(array $rev, array $emp, string $cur): array
    {
        if (!self::known($emp)) {
            return ['status' => 'none', 'text' => 'Cifra de afaceri pe angajat nu se calculează: numărul de angajați a fost omis.'];
        }
        if ($emp['max'] !== null && $emp['max'] <= 0) {
            return ['status' => 'none', 'text' => 'Cifra de afaceri pe angajat nu se aplică: firma nu a avut angajați în perioada indicată.'];
        }
        if (!self::known($rev)) {
            return ['status' => 'none', 'text' => 'Cifra de afaceri pe angajat nu se calculează: cifra de afaceri a fost omisă.'];
        }
        if ($rev['min'] === null || $rev['min'] <= 0) {
            return ['status' => 'none', 'text' => 'Cifra de afaceri pe angajat nu se calculează: cifra de afaceri indicată este zero.'];
        }
        if ($emp['min'] === null || $emp['min'] <= 0) {
            return ['status' => 'none', 'text' => 'Cifra de afaceri pe angajat nu se calculează din intervalul ales pentru angajați.'];
        }
        if ($rev['mode'] === 'exact' && $emp['mode'] === 'exact') {
            $v = self::roundNice($rev['min'] / $emp['min']);
            return ['status' => 'exact', 'text' => 'Cifra de afaceri pe angajat: aproximativ ' . fmt_num($v) . ' ' . $cur . ' pe an.', 'min' => $v, 'max' => $v];
        }
        if ($rev['max'] === null || $emp['max'] === null) {
            return ['status' => 'none', 'text' => 'Cifra de afaceri pe angajat nu se calculează: intervalele deschise nu permit o valoare fără precizie inventată.'];
        }
        $lo = $rev['min'] / $emp['max'];
        $hi = $rev['max'] / $emp['min'];
        if ($lo <= 0 || $hi / $lo > self::MAX_RPE_RATIO) {
            return ['status' => 'none', 'text' => 'Cifra de afaceri pe angajat nu se calculează: intervalele alese sunt prea largi pentru o valoare utilă.'];
        }
        $a = self::roundNice($lo);
        $b = self::roundNice($hi);
        return ['status' => 'range', 'text' => 'Cifra de afaceri pe angajat: între ' . fmt_num($a) . ' și ' . fmt_num($b) . ' ' . $cur . ' pe an.', 'min' => $a, 'max' => $b];
    }

    /** Rotunjire care nu sugerează precizie inexistentă: la mie peste 10.000, la sută sub. */
    public static function roundNice(float $v): float
    {
        return $v >= 10000 ? round($v / 1000) * 1000 : round($v / 100) * 100;
    }
}
