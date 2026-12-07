<?php
declare(strict_types=1);

namespace Radiant\Crm;

use Radiant\App;
use Radiant\Mail\Mailer;

/**
 * Contacte și solicitări. Un contact poate avea mai multe solicitări; istoricul se păstrează.
 */
final class Contacts
{
    public const REQUEST_TYPES = [
        'contact' => 'Mesaj de contact',
        'offer' => 'Cerere de ofertă',
        'course_offer' => 'Cerere ofertă curs pentru echipă',
        'diagnostic_report' => 'Raport diagnostic pe e-mail',
        'diagnostic_discussion' => 'Discuție despre rezultatul diagnosticului',
        'newsletter' => 'Abonare materiale',
        'manual' => 'Adăugat manual',
        'import' => 'Import CSV',
    ];

    /** Stările unei solicitări; „handled” = rezolvată. */
    public const REQUEST_STATUSES = ['new' => 'Nouă', 'in_progress' => 'În lucru', 'handled' => 'Rezolvată', 'spam' => 'Spam'];

    public const SIZES = ['0' => 'Fără angajați', '1-9' => '1–9', '10-49' => '10–49', '50-249' => '50–249', '250+' => '250+'];

    // Cheile rămân stabile (sunt salvate la contacte și în segmente); etichetele urmează domeniile de consultanță.
    public const INTERESTS = ['coaching' => 'Management strategic', 'echipa' => 'Design organizațional', 'sisteme' => 'Managementul proceselor',
        'performanta' => 'Managementul performanței', 'calitate' => 'Managementul calității', 'vanzari_org' => 'Vânzări și marketing',
        'digital' => 'Transformare digitală și IT', 'hr' => 'Resurse umane', 'curs_vanzari' => 'Curs de vânzări', 'diagnostic' => 'Business Diagnostic (Radar)'];

    /** Domeniul de consultanță (slug) → interesul din CRM. Include și adresele din prima versiune a site-ului. */
    public const SERVICE_INTERESTS = ['management-strategic' => 'coaching', 'design-organizational' => 'echipa', 'managementul-proceselor' => 'sisteme',
        'managementul-performantei' => 'performanta', 'managementul-calitatii' => 'calitate', 'vanzari-si-marketing' => 'vanzari_org',
        'transformare-digitala' => 'digital', 'resurse-umane' => 'hr',
        'business-coaching' => 'coaching', 'sisteme-si-procese' => 'sisteme', 'managementul-echipei' => 'echipa', 'organizarea-vanzarilor' => 'vanzari_org', 'training-comercial' => 'curs_vanzari'];

    public static function normEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public static function normPhone(string $phone): string
    {
        $p = preg_replace('~[^0-9+]~', '', $phone) ?? '';
        return mb_substr($p, 0, 40);
    }

    /**
     * Creează sau actualizează un contact. Valorile goale nu suprascriu date existente.
     * Statutul de marketing NU se modifică aici (doar prin Consent).
     */
    public static function upsert(array $d): array
    {
        $db = App::instance()->db();
        $email = isset($d['email']) && $d['email'] !== '' ? self::normEmail((string) $d['email']) : null;
        $phone = isset($d['phone']) && $d['phone'] !== '' ? self::normPhone((string) $d['phone']) : null;
        $existing = null;
        if ($email) {
            $existing = $db->one('SELECT * FROM {p}contacts WHERE email_norm = :e', ['e' => $email]);
        } elseif ($phone) {
            $existing = $db->one('SELECT * FROM {p}contacts WHERE email IS NULL AND phone = :p ORDER BY id DESC LIMIT 1', ['p' => $phone]);
        }
        $fields = ['name' => 160, 'company' => 160, 'job_title' => 120, 'industry' => 120, 'company_size' => 20];
        $now = now_utc();
        $interests = array_values(array_intersect((array) ($d['interests'] ?? []), array_keys(self::INTERESTS)));
        if ($existing) {
            $upd = ['updated_at' => $now, 'last_activity_at' => $now];
            foreach ($fields as $f => $max) {
                if (!empty($d[$f])) {
                    $upd[$f] = mb_substr((string) $d[$f], 0, $max);
                }
            }
            if ($phone) {
                $upd['phone'] = $phone;
            }
            if ($interests) {
                $upd['interests'] = json_enc(array_values(array_unique(array_merge(json_dec($existing['interests'], []), $interests))));
            }
            if (in_array($d['lang'] ?? null, ['ro', 'en'], true)) {
                $upd['lang'] = $d['lang']; // limba ultimei interacțiuni de pe site
            }
            $db->update('contacts', $upd, 'id = :id', ['id' => $existing['id']]);
            return $db->one('SELECT * FROM {p}contacts WHERE id = :id', ['id' => $existing['id']]);
        }
        $stage = (int) $db->value("SELECT id FROM {p}pipeline_stages WHERE active = 1 ORDER BY sort ASC, id ASC LIMIT 1");
        $row = ['email' => $email, 'email_norm' => $email, 'phone' => $phone, 'source' => mb_substr((string) ($d['source'] ?? ''), 0, 60),
            'stage_id' => $stage ?: null, 'marketing_status' => 'none', 'interests' => $interests ? json_enc($interests) : null,
            'created_at' => $now, 'updated_at' => $now, 'last_activity_at' => $now];
        foreach ($fields as $f => $max) {
            $row[$f] = mb_substr((string) ($d[$f] ?? ''), 0, $max);
        }
        if (in_array($d['lang'] ?? null, ['ro', 'en'], true)) {
            $row['lang'] = $d['lang'];
        }
        $id = $db->insert('contacts', $row);
        return $db->one('SELECT * FROM {p}contacts WHERE id = :id', ['id' => $id]);
    }

    public static function addRequest(int $contactId, string $type, array $d): int
    {
        $db = App::instance()->db();
        $id = $db->insert('requests', [
            'contact_id' => $contactId, 'type' => $type, 'status' => 'new',
            'subject' => mb_substr((string) ($d['subject'] ?? ''), 0, 190),
            'message' => isset($d['message']) ? mb_substr((string) $d['message'], 0, 5000) : null,
            'data' => !empty($d['data']) ? json_enc($d['data']) : null,
            'diagnostic_result_id' => $d['diagnostic_result_id'] ?? null,
            'source_page' => mb_substr((string) ($d['source_page'] ?? ''), 0, 190),
            'created_at' => now_utc(),
        ]);
        self::note($contactId, 'system', 'Solicitare nouă: ' . (self::REQUEST_TYPES[$type] ?? $type) . (!empty($d['subject']) ? ' — ' . $d['subject'] : ''));
        // Reactivare: un contact închis care revine apare din nou ca „Nou”.
        $c = $db->one('SELECT c.*, s.kind FROM {p}contacts c LEFT JOIN {p}pipeline_stages s ON s.id = c.stage_id WHERE c.id = :id', ['id' => $contactId]);
        if ($c && in_array($c['kind'], ['won', 'closed'], true) && !in_array($type, ['newsletter', 'diagnostic_report'], true)) {
            $first = (int) $db->value("SELECT id FROM {p}pipeline_stages WHERE active = 1 ORDER BY sort ASC, id ASC LIMIT 1");
            if ($first) {
                $db->update('contacts', ['stage_id' => $first], 'id = :id', ['id' => $contactId]);
                self::note($contactId, 'stage', 'Contactul a revenit cu o solicitare nouă și a fost mutat în etapa inițială.');
            }
        }
        return $id;
    }

    public static function note(int $contactId, string $kind, string $body, ?int $userId = null): void
    {
        App::instance()->db()->insert('contact_notes', ['contact_id' => $contactId, 'user_id' => $userId, 'kind' => $kind,
            'body' => mb_substr($body, 0, 5000), 'created_at' => now_utc()]);
    }

    /** Notificare către echipă — fără date financiare sau răspunsuri de diagnostic în e-mail. */
    public static function notifyNewRequest(array $contact, string $type, int $requestId): void
    {
        $link = url('/admin/contacte/' . $contact['id'], true);
        $who = trim($contact['name'] . ($contact['company'] ? ' (' . $contact['company'] . ')' : ''));
        $html = '<p>A sosit o solicitare nouă pe site.</p>'
            . '<p><strong>Tip:</strong> ' . e(self::REQUEST_TYPES[$type] ?? $type) . '<br><strong>De la:</strong> ' . e($who ?: 'fără nume') . '</p>'
            . '<p>Detaliile, inclusiv eventualul rezultat al diagnosticului, se văd doar în administrare, după autentificare.</p>'
            . '<p><a href="' . e($link) . '" style="color:#7a5a1c">Deschide fișa contactului</a></p>';
        Mailer::notifyTeam('Solicitare nouă: ' . (self::REQUEST_TYPES[$type] ?? $type), $html);
    }

    public static function sizeFromEmployees(array $emp): string
    {
        if (($emp['mode'] ?? 'omit') === 'omit') {
            return '';
        }
        $max = $emp['max'];
        $min = (int) $emp['min'];
        if ($max !== null && $max <= 0) {
            return '0';
        }
        return match (true) {
            $min >= 250 => '250+',
            $min >= 50 => '50-249',
            $min >= 10 => '10-49',
            default => '1-9',
        };
    }
}
