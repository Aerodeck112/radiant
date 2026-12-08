<?php
declare(strict_types=1);

namespace Radiant\Lab;

use Radiant\Diagnostic\Finance;

/**
 * Business Simulators: trei calcule simple, făcute pe server, fără stocare.
 *  - price:     efectul unei schimbări de preț și de volum asupra profitului;
 *  - breakeven: pragul de rentabilitate și efectul unui cost fix nou;
 *  - cash:      banii blocați în creanțe (zile de încasare) și cât se eliberează la o țintă.
 * Modelul: marja de contribuție = (venituri − costuri variabile) / venituri; costul variabil pe unitate
 * nu se schimbă odată cu prețul. Valorile introduse nu se salvează și nu ajung în adrese sau jurnale.
 */
final class Simulators
{
    public const KINDS = ['price', 'breakeven', 'cash'];
    public const CURRENCIES = ['RON', 'EUR'];

    /** Procent din text („12,5”, „-5”, „8 %”) → număr (12.5) sau null. */
    public static function parsePercent(mixed $raw): ?float
    {
        $s = trim(str_replace('%', '', (string) $raw));
        if ($s === '') {
            return null;
        }
        $s = str_replace(['−', '+'], ['-', ''], $s);
        if (preg_match('~^-?\d+([.,]\d+)?$~', $s) !== 1) {
            return null;
        }
        return (float) str_replace(',', '.', $s);
    }

    /**
     * Citește și validează formularul unui simulator.
     * @return array{kind: string, values: array<string,string>, in: array<string,float|null>, errors: array<string,string>}
     */
    public static function read(array $post): array
    {
        $kind = in_array($post['sim'] ?? '', self::KINDS, true) ? (string) $post['sim'] : 'price';
        $fields = [
            'price' => ['revenue' => 'amount+', 'margin' => 'pct', 'fixed' => 'amount0', 'dp' => 'pctchange', 'dq' => 'pctchange'],
            'breakeven' => ['revenue' => 'amount+', 'margin' => 'pct', 'fixed' => 'amount0', 'extra' => 'amount0?'],
            'cash' => ['revenue' => 'amount+', 'receivables' => 'amount0', 'target' => 'days', 'rate' => 'pct?'],
        ][$kind];
        $values = ['currency' => in_array($post['currency'] ?? '', self::CURRENCIES, true) ? (string) $post['currency'] : 'RON'];
        $in = [];
        $errors = [];
        foreach ($fields as $k => $type) {
            $raw = trim((string) ($post[$k] ?? ''));
            $values[$k] = mb_substr($raw, 0, 30);
            $optional = str_ends_with($type, '?');
            $type = rtrim($type, '?');
            if ($raw === '') {
                $in[$k] = null;
                if (!$optional) {
                    $errors[$k] = 'Completează valoarea.';
                }
                continue;
            }
            $v = str_starts_with($type, 'amount') ? Finance::parseAmount($raw) : (($type === 'days') ? Finance::parseAmount($raw) : self::parsePercent($raw));
            $in[$k] = $v;
            if ($v === null) {
                $errors[$k] = $type === 'days' ? 'Scrie un număr de zile, de exemplu 45.'
                    : (str_starts_with($type, 'amount') ? 'Scrie o sumă, de exemplu 1.250.000.' : 'Scrie un procent, de exemplu 12,5.');
            } elseif ($type === 'amount+' && $v <= 0) {
                $errors[$k] = 'Valoarea trebuie să fie mai mare decât zero.';
            } elseif (($type === 'amount0' || $type === 'days') && $v < 0) {
                $errors[$k] = 'Valoarea nu poate fi negativă.';
            } elseif ($type === 'days' && $v > 365) {
                $errors[$k] = 'Scrie un număr de zile între 0 și 365.';
            } elseif ($type === 'pct' && ($v <= 0 || $v > 100) && $k === 'margin') {
                $errors[$k] = 'Marja de contribuție trebuie să fie între 0 și 100%.';
            } elseif ($type === 'pct' && ($v < 0 || $v > 100)) {
                $errors[$k] = 'Scrie un procent între 0 și 100.';
            } elseif ($type === 'pctchange' && ($v <= -100 || $v > 500)) {
                $errors[$k] = 'Scrie o modificare între -99% și +500%.';
            }
        }
        if ($kind === 'price' && !isset($errors['margin']) && !isset($errors['dp']) && $in['margin'] !== null && $in['dp'] !== null
            && $in['margin'] + $in['dp'] <= 0) {
            $errors['dp'] = 'Cu această reducere de preț, prețul ar coborî sub costul variabil. Alege o reducere mai mică decât marja de contribuție.';
        }
        return ['kind' => $kind, 'values' => $values, 'in' => $in, 'errors' => $errors];
    }

    /**
     * Preț și volum. R = venituri, m = marja de contribuție (%), F = costuri fixe, p = modificarea prețului (%), q = modificarea volumului (%).
     * Profit nou = R·(1+q)·(m+p) − F; marja nouă = (m+p)/(1+p); volumul care păstrează profitul la noul preț = m/(m+p) − 1.
     */
    public static function price(float $R, float $m, float $F, float $p, float $q): array
    {
        $m /= 100;
        $p /= 100;
        $q /= 100;
        $contribution = $R * $m;
        $profit = $contribution - $F;
        $newRevenue = $R * (1 + $p) * (1 + $q);
        $newContribution = $R * (1 + $q) * ($m + $p);
        $newProfit = $newContribution - $F;
        $newMargin = ($m + $p) / (1 + $p);
        $sameProfitVolume = $m + $p > 0 ? $m / ($m + $p) - 1 : null;
        return [
            'now' => ['revenue' => $R, 'variable' => $R - $contribution, 'contribution' => $contribution, 'fixed' => $F, 'profit' => $profit, 'margin' => $m * 100],
            'new' => ['revenue' => $newRevenue, 'variable' => $newRevenue - $newContribution, 'contribution' => $newContribution, 'fixed' => $F, 'profit' => $newProfit, 'margin' => $newMargin * 100],
            'profit_change' => $newProfit - $profit,
            'profit_change_pct' => abs($profit) > 0.005 ? ($newProfit - $profit) / abs($profit) * 100 : null,
            'same_profit_volume' => $sameProfitVolume === null ? null : $sameProfitVolume * 100,
        ];
    }

    /** Pragul de rentabilitate: BE = F/m; marja de siguranță = (R − BE)/R; un cost fix nou ΔF cere ΔF/m venituri în plus. */
    public static function breakeven(float $R, float $m, float $F, ?float $extra = null): array
    {
        $m /= 100;
        $be = $F / $m;
        $extra = $extra ?? 0.0;
        $be2 = ($F + $extra) / $m;
        return [
            'breakeven' => $be,
            'breakeven_month' => $be / 12,
            'safety' => $R - $be,
            'safety_pct' => ($R - $be) / $R * 100,
            'profit' => $R * $m - $F,
            'extra' => $extra,
            'extra_revenue' => $extra / $m,
            'breakeven_new' => $be2,
            'safety_new_pct' => ($R - $be2) / $R * 100,
            'profit_new' => $R * $m - $F - $extra,
        ];
    }

    /**
     * Încasări: zilele de încasare = creanțe / venituri × 365; la ținta T, creanțele ar fi R × T / 365.
     * Diferența este numerarul eliberat (sau blocat în plus); costul anual al finanțării = diferența × dobânda.
     */
    public static function cash(float $R, float $receivables, float $target, ?float $rate = null): array
    {
        $days = $receivables / $R * 365;
        $atTarget = $R * $target / 365;
        $freed = $receivables - $atTarget;
        return [
            'days' => $days,
            'target' => $target,
            'receivables' => $receivables,
            'at_target' => $atTarget,
            'freed' => $freed,
            'per_day' => $R / 365,
            'rate' => $rate,
            'interest' => $rate === null ? null : $freed * $rate / 100,
        ];
    }

    /** Calculul pentru un formular valid. */
    public static function run(array $form): ?array
    {
        if ($form['errors']) {
            return null;
        }
        $i = $form['in'];
        return match ($form['kind']) {
            'price' => self::price((float) $i['revenue'], (float) $i['margin'], (float) $i['fixed'], (float) $i['dp'], (float) $i['dq']),
            'breakeven' => self::breakeven((float) $i['revenue'], (float) $i['margin'], (float) $i['fixed'], $i['extra']),
            'cash' => self::cash((float) $i['revenue'], (float) $i['receivables'], (float) $i['target'], $i['rate']),
        };
    }
}
