<?php
declare(strict_types=1);

namespace Radiant\Marketing;

use Radiant\App;
use Radiant\Db;

/**
 * Campanii: audiență din liste și segmente, filtrată la eligibilitate (consimțământ confirmat,
 * fără suprimare). Eligibilitatea se verifică din nou la trimiterea fiecărui mesaj din coadă.
 */
final class Campaigns
{
    public const STATUSES = ['draft' => 'Ciornă', 'scheduled' => 'Programată', 'sending' => 'În trimitere', 'sent' => 'Trimisă', 'cancelled' => 'Oprită', 'paused' => 'În pauză'];

    /** Reguli de segment acceptate (cheie => etichetă). */
    public const RULES = ['interests' => 'Interese', 'company_sizes' => 'Mărimea firmei', 'industries' => 'Domeniu',
        'sources' => 'Sursa contactului', 'stages' => 'Etapa în CRM', 'request_types' => 'Tip solicitare', 'lists' => 'Listă'];

    /** Contactele care corespund regulilor unui segment (fără filtrul de consimțământ). */
    public static function segmentContactIds(array $rules): array
    {
        $db = App::instance()->db();
        $where = ['1 = 1'];
        $params = [];
        if (!empty($rules['interests'])) {
            $or = [];
            foreach (array_values((array) $rules['interests']) as $i => $int) {
                $or[] = 'c.interests LIKE :int' . $i;
                $params['int' . $i] = '%"' . preg_replace('~[^a-z_]~', '', (string) $int) . '"%';
            }
            $where[] = '(' . implode(' OR ', $or) . ')';
        }
        if (!empty($rules['company_sizes'])) {
            $where[] = 'c.company_size IN (' . Db::inList((array) $rules['company_sizes'], 'sz', $params) . ')';
        }
        if (!empty($rules['stages'])) {
            $where[] = 'c.stage_id IN (' . Db::inList(array_map('intval', (array) $rules['stages']), 'st', $params) . ')';
        }
        if (!empty($rules['industries'])) {
            $or = [];
            foreach (array_values(array_filter(array_map('strval', (array) $rules['industries']))) as $i => $ind) {
                $or[] = 'c.industry LIKE :ind' . $i;
                $params['ind' . $i] = '%' . addcslashes($ind, '%_\\') . '%';
            }
            if ($or) {
                $where[] = '(' . implode(' OR ', $or) . ')';
            }
        }
        if (!empty($rules['sources'])) {
            $where[] = 'c.source IN (' . Db::inList((array) $rules['sources'], 'src', $params) . ')';
        }
        if (!empty($rules['lists'])) {
            $where[] = 'EXISTS (SELECT 1 FROM {p}list_members lm WHERE lm.contact_id = c.id AND lm.list_id IN (' . Db::inList(array_map('intval', (array) $rules['lists']), 'ls', $params) . '))';
        }
        if (!empty($rules['request_types'])) {
            $where[] = 'EXISTS (SELECT 1 FROM {p}requests r WHERE r.contact_id = c.id AND r.type IN (' . Db::inList((array) $rules['request_types'], 'rt', $params) . '))';
        }
        return array_map('intval', array_column($db->all('SELECT c.id FROM {p}contacts c WHERE ' . implode(' AND ', $where), $params), 'id'));
    }

    /** Destinatarii eligibili ai unei audiențe. */
    public static function audience(array $aud): array
    {
        $db = App::instance()->db();
        $ids = [];
        $lists = array_map('intval', (array) ($aud['lists'] ?? []));
        if ($lists) {
            $params = [];
            foreach ($db->all('SELECT DISTINCT contact_id FROM {p}list_members WHERE list_id IN (' . Db::inList($lists, 'l', $params) . ')', $params) as $r) {
                $ids[(int) $r['contact_id']] = true;
            }
        }
        foreach (array_map('intval', (array) ($aud['segments'] ?? [])) as $sid) {
            $seg = $db->one('SELECT * FROM {p}segments WHERE id = :id', ['id' => $sid]);
            if ($seg) {
                foreach (self::segmentContactIds(json_dec($seg['rules'], [])) as $cid) {
                    $ids[$cid] = true;
                }
            }
        }
        if (!empty($aud['all_subscribers'])) {
            foreach ($db->all("SELECT id FROM {p}contacts WHERE marketing_status = 'subscribed'") as $r) {
                $ids[(int) $r['id']] = true;
            }
        }
        if (!$ids) {
            return [];
        }
        $params = [];
        $rows = $db->all("SELECT * FROM {p}contacts WHERE marketing_status = 'subscribed' AND email IS NOT NULL AND id IN (" . Db::inList(array_keys($ids), 'c', $params) . ')', $params);
        return array_values(array_filter($rows, static fn($c) => Consent::eligible($c)));
    }

    /** Transformă o campanie scadentă în mesaje în coadă (idempotent). */
    public static function enqueue(array $camp): int
    {
        $db = App::instance()->db();
        $n = 0;
        foreach (self::audience(json_dec($camp['audience'], [])) as $c) {
            $n += $db->run("INSERT IGNORE INTO {p}email_queue (kind, category, campaign_id, contact_id, to_email, to_name, subject, template, status, attempts, next_attempt_at, created_at)
                VALUES ('marketing', 'campaign', :camp, :cid, :email, :name, :subj, 'campaign', 'queued', 0, :now, :now2)", [
                'camp' => $camp['id'], 'cid' => $c['id'], 'email' => $c['email'], 'name' => $c['name'], 'subj' => $camp['subject'],
                'now' => now_utc(), 'now2' => now_utc(),
            ])->rowCount();
        }
        $db->update('campaigns', ['status' => 'sending', 'queued_at' => now_utc(), 'updated_at' => now_utc()], 'id = :id', ['id' => $camp['id']]);
        return $n;
    }

    public static function dueAndEnqueue(): int
    {
        $db = App::instance()->db();
        $total = 0;
        foreach ($db->all("SELECT * FROM {p}campaigns WHERE status = 'scheduled' AND scheduled_at <= :n", ['n' => now_utc()]) as $c) {
            $total += self::enqueue($c);
        }
        // Campaniile fără mesaje rămase în coadă se marchează ca trimise.
        foreach ($db->all("SELECT id FROM {p}campaigns WHERE status = 'sending'") as $c) {
            $left = (int) $db->value("SELECT COUNT(*) FROM {p}email_queue WHERE campaign_id = :c AND status IN ('queued','sending')", ['c' => $c['id']]);
            if ($left === 0) {
                $db->update('campaigns', ['status' => 'sent', 'completed_at' => now_utc(), 'updated_at' => now_utc()], 'id = :id', ['id' => $c['id']]);
            }
        }
        return $total;
    }

    public static function stats(int $campaignId): array
    {
        $rows = App::instance()->db()->all('SELECT status, COUNT(*) n, SUM(delivery_status = \'delivered\') d FROM {p}email_queue WHERE campaign_id = :c GROUP BY status', ['c' => $campaignId]);
        $s = ['queued' => 0, 'sending' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0, 'cancelled' => 0, 'delivered' => 0];
        foreach ($rows as $r) {
            $s[$r['status']] = (int) $r['n'];
            $s['delivered'] += (int) $r['d'];
        }
        return $s;
    }

    public static function cancel(int $id): void
    {
        $db = App::instance()->db();
        $db->update('campaigns', ['status' => 'cancelled', 'updated_at' => now_utc()], 'id = :id', ['id' => $id]);
        $db->run("UPDATE {p}email_queue SET status = 'cancelled', last_error = 'Campanie oprită' WHERE campaign_id = :c AND status = 'queued'", ['c' => $id]);
    }

    /** Câți destinatari eligibili (abonați confirmați, nesuprimați) au regulile date. */
    public static function eligibleCountForRules(array $rules): int
    {
        $ids = self::segmentContactIds($rules);
        if (!$ids) {
            return 0;
        }
        $db = App::instance()->db();
        $params = [];
        $rows = $db->all("SELECT * FROM {p}contacts WHERE marketing_status = 'subscribed' AND email IS NOT NULL AND id IN (" . Db::inList($ids, 'c', $params) . ')', $params);
        return count(array_filter($rows, static fn($c) => Consent::eligible($c)));
    }

    /** Pauză: mesajele rămase în coadă sunt amânate până la reluare. */
    public static function pause(int $id): void
    {
        $db = App::instance()->db();
        $db->update('campaigns', ['status' => 'paused', 'updated_at' => now_utc()], 'id = :id AND status = :s', ['id' => $id, 's' => 'sending']);
        $db->run("UPDATE {p}email_queue SET next_attempt_at = '2099-01-01 00:00:00' WHERE campaign_id = :c AND status = 'queued'", ['c' => $id]);
    }

    public static function resume(int $id): void
    {
        $db = App::instance()->db();
        $db->update('campaigns', ['status' => 'sending', 'updated_at' => now_utc()], 'id = :id AND status = :s', ['id' => $id, 's' => 'paused']);
        $db->run("UPDATE {p}email_queue SET next_attempt_at = :n WHERE campaign_id = :c AND status = 'queued'", ['c' => $id, 'n' => now_utc()]);
    }

    /** Dezabonări venite după trimiterea campaniei, de la destinatarii ei. */
    public static function unsubscribes(int $campaignId): int
    {
        return (int) App::instance()->db()->value("SELECT COUNT(DISTINCT q.contact_id) FROM {p}email_queue q
            JOIN {p}consents c ON c.contact_id = q.contact_id AND c.action = 'withdrawn' AND c.created_at >= q.sent_at
            WHERE q.campaign_id = :c AND q.status = 'sent'", ['c' => $campaignId]);
    }

    /** Starea livrării, raportată de furnizor prin webhook (dacă este configurat). */
    public static function delivery(int $campaignId): array
    {
        $out = ['delivered' => 0, 'bounced' => 0, 'complained' => 0, 'deferred' => 0];
        foreach (App::instance()->db()->all('SELECT delivery_status s, COUNT(*) n FROM {p}email_queue WHERE campaign_id = :c AND delivery_status IS NOT NULL GROUP BY delivery_status', ['c' => $campaignId]) as $r) {
            if (isset($out[$r['s']])) {
                $out[$r['s']] = (int) $r['n'];
            }
        }
        return $out;
    }
}
