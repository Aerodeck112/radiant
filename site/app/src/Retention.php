<?php
declare(strict_types=1);

namespace Radiant;

/**
 * Politici de retenție configurabile (Setări → Confidențialitate). 0 = dezactivat.
 */
final class Retention
{
    public const DEFAULTS = [
        'diagnostic_results_months' => 24,
        'anonymous_events_months' => 24,
        'unconfirmed_optin_days' => 30,
        'email_log_months' => 12,
        'audit_months' => 24,
        'inactive_contacts_months' => 0,
        'cron_runs_days' => 30,
        'backups_keep' => 5,
    ];

    public static function settings(): array
    {
        $s = App::instance()->settings()->get('retention', []);
        return array_merge(self::DEFAULTS, is_array($s) ? array_map('intval', $s) : []);
    }

    public static function run(): string
    {
        $app = App::instance();
        $db = $app->db();
        $r = self::settings();
        $ago = static fn(int $months) => gmdate('Y-m-d H:i:s', strtotime('-' . $months . ' months'));
        $n = [];
        $db->run('DELETE FROM {p}rate_limits WHERE created_at < :t', ['t' => gmdate('Y-m-d H:i:s', time() - 86400)]);
        $db->run('DELETE FROM {p}password_resets WHERE expires_at < :t', ['t' => gmdate('Y-m-d H:i:s', time() - 86400)]);
        if ($r['diagnostic_results_months'] > 0) {
            $t = $ago($r['diagnostic_results_months']);
            $db->run('UPDATE {p}requests SET diagnostic_result_id = NULL WHERE diagnostic_result_id IN (SELECT id FROM {p}diagnostic_results WHERE created_at < :t)', ['t' => $t]);
            $n[] = 'rezultate diagnostic: ' . $db->run('DELETE FROM {p}diagnostic_results WHERE created_at < :t', ['t' => $t])->rowCount();
        }
        if ($r['anonymous_events_months'] > 0) {
            $db->run('DELETE FROM {p}diagnostic_events WHERE created_at < :t', ['t' => $ago($r['anonymous_events_months'])]);
        }
        if ($r['unconfirmed_optin_days'] > 0) {
            $t = gmdate('Y-m-d H:i:s', time() - $r['unconfirmed_optin_days'] * 86400);
            $db->run("UPDATE {p}contacts c SET marketing_status = 'none' WHERE marketing_status = 'pending'
                AND NOT EXISTS (SELECT 1 FROM {p}optin_tokens o WHERE o.contact_id = c.id AND o.created_at >= :t)", ['t' => $t]);
            $db->run('DELETE FROM {p}optin_tokens WHERE confirmed_at IS NULL AND created_at < :t', ['t' => $t]);
        }
        if ($r['email_log_months'] > 0) {
            $n[] = 'jurnal e-mail: ' . $db->run("DELETE FROM {p}email_queue WHERE status IN ('sent','failed','skipped','cancelled') AND created_at < :t",
                ['t' => $ago($r['email_log_months'])])->rowCount();
        }
        if ($r['audit_months'] > 0) {
            $db->run('DELETE FROM {p}audit_log WHERE created_at < :t', ['t' => $ago($r['audit_months'])]);
        }
        if ($r['cron_runs_days'] > 0) {
            $db->run('DELETE FROM {p}cron_runs WHERE started_at < :t', ['t' => gmdate('Y-m-d H:i:s', time() - $r['cron_runs_days'] * 86400)]);
        }
        if ($r['inactive_contacts_months'] > 0) {
            // Doar contactele fără consimțământ activ și fără activitate în perioada stabilită.
            $ids = array_column($db->all("SELECT id FROM {p}contacts WHERE last_activity_at < :t AND marketing_status <> 'subscribed'",
                ['t' => $ago($r['inactive_contacts_months'])]), 'id');
            foreach ($ids as $id) {
                Privacy::erase((int) $id, 'retenție automată');
            }
            $n[] = 'contacte inactive șterse: ' . count($ids);
        }
        // Loguri pe fișiere mai vechi de 6 luni
        foreach (glob($app->path('logs') . '/*.log') ?: [] as $f) {
            if (filemtime($f) < time() - 183 * 86400) {
                @unlink($f);
            }
        }
        // Sesiuni expirate
        foreach (glob($app->path('sessions') . '/sess_*') ?: [] as $f) {
            if (filemtime($f) < time() - 86400) {
                @unlink($f);
            }
        }
        return 'retenție: ' . ($n ? implode(', ', $n) : 'fără modificări');
    }
}
