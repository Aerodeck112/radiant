<?php
declare(strict_types=1);

namespace Radiant\Crm;

use Radiant\App;

/**
 * Export CSV pentru Excel în limba română: UTF-8 cu BOM, separator „;”, CRLF.
 * Celulele care încep cu = + - @ TAB CR primesc un apostrof (protecție împotriva injecției de formule).
 */
final class CsvExport
{
    /** @return array<string,string> cheie => antet */
    public static function columns(bool $financial): array
    {
        $cols = [
            'id' => 'ID', 'name' => 'Nume', 'email' => 'E-mail', 'phone' => 'Telefon', 'company' => 'Firmă', 'job_title' => 'Funcție',
            'industry' => 'Domeniu', 'company_size' => 'Mărime firmă', 'source' => 'Sursă', 'stage' => 'Etapă', 'owner' => 'Responsabil',
            'marketing_status' => 'Status marketing', 'interests' => 'Interese', 'next_action' => 'Următorul pas', 'next_action_due' => 'Termen',
            'created_at' => 'Creat la', 'last_activity_at' => 'Ultima activitate', 'requests_count' => 'Nr. solicitări', 'last_request' => 'Ultima solicitare',
        ];
        if ($financial) {
            $cols += ['fin_year' => 'An financiar (diagnostic)', 'fin_currency' => 'Monedă', 'fin_revenue' => 'Cifră de afaceri (diagnostic)',
                'fin_profit' => 'Profit net (diagnostic)', 'fin_employees' => 'Angajați (diagnostic)', 'fin_margin' => 'Marjă netă (diagnostic)'];
        }
        return $cols;
    }

    public static function cell(mixed $v): string
    {
        $s = (string) ($v ?? '');
        if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            $s = "'" . $s;
        }
        if (strpbrk($s, ";\"\r\n") !== false) {
            $s = '"' . str_replace('"', '""', $s) . '"';
        }
        return $s;
    }

    /** @param array<int,array> $rows rânduri contacts + stage_name, owner_name */
    public static function build(array $rows, array $cols, array $labels): string
    {
        $db = App::instance()->db();
        $needReq = (bool) array_intersect($cols, ['requests_count', 'last_request']);
        $needFin = (bool) array_filter($cols, static fn($c) => str_starts_with($c, 'fin_'));
        $out = "\xEF\xBB\xBF" . implode(';', array_map(static fn($c) => self::cell($labels[$c]), $cols)) . "\r\n";
        $marketing = \Radiant\Controllers\Admin\CrmController::MARKETING;
        foreach ($rows as $r) {
            $extra = [];
            if ($needReq) {
                $extra['requests_count'] = (int) $db->value('SELECT COUNT(*) FROM {p}requests WHERE contact_id = :id', ['id' => $r['id']]);
                $t = $db->value('SELECT type FROM {p}requests WHERE contact_id = :id ORDER BY created_at DESC, id DESC LIMIT 1', ['id' => $r['id']]);
                $extra['last_request'] = $t ? (Contacts::REQUEST_TYPES[$t] ?? $t) : '';
            }
            if ($needFin) {
                $res = $db->one('SELECT answers, result FROM {p}diagnostic_results WHERE contact_id = :id ORDER BY created_at DESC, id DESC LIMIT 1', ['id' => $r['id']]);
                $a = $res ? json_dec($res['answers'], []) : [];
                $f = $res && !empty($a['finance_included']) ? (json_dec($res['result'], [])['finance'] ?? []) : [];
                $extra += ['fin_year' => $f['year'] ?? '', 'fin_currency' => $f['currency'] ?? '', 'fin_revenue' => $f['revenue_label'] ?? '',
                    'fin_profit' => $f['profit_label'] ?? '', 'fin_employees' => $f['employees_label'] ?? '',
                    'fin_margin' => ($f['margin']['status'] ?? 'none') !== 'none' ? ($f['margin']['text'] ?? '') : ''];
            }
            $line = [];
            foreach ($cols as $c) {
                $line[] = self::cell(match ($c) {
                    'stage' => $r['stage_name'] ?? '',
                    'owner' => $r['owner_name'] ?? '',
                    'marketing_status' => $marketing[$r['marketing_status']] ?? $r['marketing_status'],
                    'company_size' => Contacts::SIZES[$r['company_size']] ?? $r['company_size'],
                    'interests' => implode(', ', array_map(static fn($i) => Contacts::INTERESTS[$i] ?? $i, json_dec($r['interests'], []))),
                    'created_at', 'last_activity_at' => fmt_dt($r[$c]),
                    'next_action_due' => $r['next_action_due'] ? fmt_date($r['next_action_due']) : '',
                    default => $extra[$c] ?? ($r[$c] ?? ''),
                });
            }
            $out .= implode(';', $line) . "\r\n";
        }
        return $out;
    }
}
