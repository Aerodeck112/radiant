<?php
declare(strict_types=1);

namespace Radiant;

use Radiant\Security\Crypto;

/**
 * Exportul și ștergerea datelor unei persoane.
 * La ștergere, dacă persoana se dezabonase, păstrăm doar hash-ul adresei în lista de suprimare,
 * ca să nu fie reabonată accidental (de exemplu printr-un import).
 */
final class Privacy
{
    public static function export(int $contactId): array
    {
        $db = App::instance()->db();
        $c = $db->one('SELECT * FROM {p}contacts WHERE id = :id', ['id' => $contactId]);
        if (!$c) {
            return [];
        }
        unset($c['email_norm']);
        $results = $db->all('SELECT id, version_id, answers, result, created_at FROM {p}diagnostic_results WHERE contact_id = :id', ['id' => $contactId]);
        foreach ($results as &$r) {
            $r['answers'] = json_dec($r['answers'], []);
            $r['result'] = json_dec($r['result'], []);
        }
        unset($r);
        $requests = $db->all('SELECT id, type, subject, message, data, created_at FROM {p}requests WHERE contact_id = :id', ['id' => $contactId]);
        foreach ($requests as &$q) {
            $q['data'] = json_dec($q['data'], []);
        }
        unset($q);
        return [
            'generat_la' => gmdate('c'),
            'operator' => App::instance()->settings()->group('company', 'name', 'Radiant Advanced Consulting SRL'),
            'contact' => $c,
            'solicitari' => $requests,
            'rezultate_diagnostic' => $results,
            'consimtaminte' => $db->all('SELECT c.purpose, c.action, c.source, c.ip, c.user_agent, c.created_at, t.version AS text_version, t.body AS text_body
                FROM {p}consents c LEFT JOIN {p}consent_texts t ON t.id = c.text_id WHERE c.contact_id = :id ORDER BY c.id', ['id' => $contactId]),
            'liste' => $db->all('SELECT l.name, m.added_at FROM {p}list_members m JOIN {p}lists l ON l.id = m.list_id WHERE m.contact_id = :id', ['id' => $contactId]),
            'emailuri' => $db->all('SELECT category, subject, status, created_at, sent_at FROM {p}email_queue WHERE contact_id = :id ORDER BY id', ['id' => $contactId]),
            'notite' => $db->all('SELECT kind, body, created_at FROM {p}contact_notes WHERE contact_id = :id ORDER BY id', ['id' => $contactId]),
        ];
    }

    public static function erase(int $contactId, string $reason): bool
    {
        $db = App::instance()->db();
        $c = $db->one('SELECT * FROM {p}contacts WHERE id = :id', ['id' => $contactId]);
        if (!$c) {
            return false;
        }
        $db->tx(function (Db $db) use ($c, $contactId) {
            if (!empty($c['email']) && in_array($c['marketing_status'], ['unsubscribed'], true)) {
                $db->run('INSERT IGNORE INTO {p}suppressions (email_hash, reason, created_at) VALUES (:h, :r, :t)',
                    ['h' => Crypto::emailHash((string) $c['email']), 'r' => 'dezabonare', 't' => now_utc()]);
            }
            foreach (['diagnostic_results', 'requests', 'contact_notes', 'consents', 'optin_tokens', 'list_members'] as $t) {
                $db->delete($t, 'contact_id = :id', ['id' => $contactId]);
            }
            $db->run("UPDATE {p}email_queue SET status = IF(status = 'queued', 'cancelled', status), to_email = 'sters@invalid', to_name = '', body_html = NULL, contact_id = NULL WHERE contact_id = :id", ['id' => $contactId]);
            $db->delete('contacts', 'id = :id', ['id' => $contactId]);
        });
        Audit::log('privacy.erase', 'contact', (string) $contactId, ['reason' => $reason]);
        return true;
    }
}
