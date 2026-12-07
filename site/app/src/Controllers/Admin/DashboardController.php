<?php
declare(strict_types=1);

namespace Radiant\Controllers\Admin;

use Radiant\Content\Site;
use Radiant\Crm\Contacts;
use Radiant\Http\Response;

/**
 * Panoul principal: activitate pe perioadă, sarcini, avertismente de configurare.
 * Conversiile au întotdeauna numitorul afișat explicit; fără date nu se afișează procente.
 */
final class DashboardController extends AdminController
{
    private const PERIODS = ['7' => 'Ultimele 7 zile', '30' => 'Ultimele 30 de zile', '90' => 'Ultimele 90 de zile', '365' => 'Ultimul an'];

    public function index(): Response
    {
        $u = $this->guard('dashboard');
        $db = $this->app->db();
        $days = (string) ($this->req->query['perioada'] ?? '30');
        if (!isset(self::PERIODS[$days])) {
            $days = '30';
        }
        $since = gmdate('Y-m-d H:i:s', time() - (int) $days * 86400);
        $p = ['s' => $since];

        $byType = [];
        foreach ($db->all('SELECT type, COUNT(*) n FROM {p}requests WHERE created_at >= :s GROUP BY type ORDER BY n DESC', $p) as $r) {
            $byType[$r['type']] = (int) $r['n'];
        }
        $events = [];
        foreach ($db->all('SELECT event, COUNT(*) n FROM {p}diagnostic_events WHERE created_at >= :s GROUP BY event', $p) as $r) {
            $events[$r['event']] = (int) $r['n'];
        }
        $started = $events['started'] ?? 0;
        $completed = $events['completed'] ?? 0;
        $reports = $byType['diagnostic_report'] ?? 0;
        $discussions = $byType['diagnostic_discussion'] ?? 0;
        $requestsTotal = array_sum(array_diff_key($byType, ['newsletter' => 1, 'import' => 1, 'manual' => 1]));

        // Cereri pe zile (fus orar România), pentru grafic
        $tz = new \DateTimeZone('Europe/Bucharest');
        $span = min((int) $days, 90);
        $daily = [];
        for ($i = $span - 1; $i >= 0; $i--) {
            $daily[(new \DateTimeImmutable('now', $tz))->modify("-$i day")->format('Y-m-d')] = 0;
        }
        foreach ($db->all("SELECT created_at FROM {p}requests WHERE created_at >= :s AND type NOT IN ('import','manual')",
            ['s' => gmdate('Y-m-d H:i:s', time() - $span * 86400)]) as $r) {
            $d = (new \DateTimeImmutable($r['created_at'], new \DateTimeZone('UTC')))->setTimezone($tz)->format('Y-m-d');
            if (isset($daily[$d])) {
                $daily[$d]++;
            }
        }

        $data = [
            'days' => $days, 'periods' => self::PERIODS, 'byType' => $byType, 'types' => Contacts::REQUEST_TYPES,
            'started' => $started, 'completed' => $completed, 'reports' => $reports, 'discussions' => $discussions,
            'requestsTotal' => $requestsTotal, 'daily' => $daily,
            'newContacts' => (int) $db->value('SELECT COUNT(*) FROM {p}contacts WHERE created_at >= :s', $p),
            'subscribers' => (int) $db->value("SELECT COUNT(*) FROM {p}contacts WHERE marketing_status = 'subscribed'"),
            'tasks' => [], 'recent' => [], 'notices' => [], 'mail' => null,
        ];

        if ($this->can('crm.view')) {
            $today = (new \DateTimeImmutable('now', $tz))->format('Y-m-d');
            $data['tasks'] = $db->all('SELECT id, name, company, email, next_action, next_action_due FROM {p}contacts
                WHERE next_action <> \'\' AND next_action_due IS NOT NULL AND next_action_due <= :d AND (owner_id = :u OR owner_id IS NULL)
                ORDER BY owner_id IS NULL, next_action_due ASC LIMIT 8', ['d' => (new \DateTimeImmutable('+7 days', $tz))->format('Y-m-d'), 'u' => $u['id']]);
            $data['today'] = $today;
            $data['recent'] = $db->all('SELECT r.id, r.type, r.status, r.created_at, c.id cid, c.name, c.company, c.email
                FROM {p}requests r JOIN {p}contacts c ON c.id = r.contact_id ORDER BY r.created_at DESC LIMIT 6');
            $data['unhandled'] = (int) $db->value("SELECT COUNT(*) FROM {p}requests WHERE status = 'new' AND type NOT IN ('newsletter','import','manual')");
        }
        if ($this->can('email.log')) {
            $data['mail'] = [
                'failed' => (int) $db->value("SELECT COUNT(*) FROM {p}email_queue WHERE status = 'failed' AND created_at >= :s", $p),
                'queued' => (int) $db->value("SELECT COUNT(*) FROM {p}email_queue WHERE status IN ('queued','sending')"),
                'sent' => (int) $db->value("SELECT COUNT(*) FROM {p}email_queue WHERE status = 'sent' AND created_at >= :s", $p),
            ];
        }
        if ($this->can('settings')) {
            $data['notices'] = $this->notices();
        }
        return $this->view('admin/dashboard', $data, 'Panou', 'dashboard');
    }

    /** Ce mai trebuie făcut înainte de lansare / ce nu funcționează acum. */
    private function notices(): array
    {
        $db = $this->app->db();
        $s = $this->app->settings();
        $n = [];
        $lastCron = $db->value("SELECT MAX(finished_at) FROM {p}cron_runs WHERE status = 'ok'");
        if (!$lastCron) {
            $n[] = ['err', 'Sarcinile programate (cron) nu au rulat niciodată. E-mailurile rămân în coadă.', '/admin/stare-sistem', 'Vezi comanda cron'];
        } elseif (strtotime($lastCron . ' UTC') < time() - 1800) {
            $n[] = ['warn', 'Cron nu a mai rulat din ' . fmt_dt($lastCron) . '. Verifică setarea din cPanel.', '/admin/stare-sistem', 'Stare sistem'];
        }
        if ((string) $s->group('smtp', 'host', '') === '' && (string) $s->group('smtp', 'transport', 'smtp') === 'smtp') {
            $n[] = ['err', 'Serverul de e-mail (SMTP) nu este configurat. Notificările și rapoartele nu pot fi trimise.', '/admin/setari/email', 'Configurează e-mailul'];
        } elseif ((string) $s->group('mail', 'from_email', '') === '') {
            $n[] = ['warn', 'Lipsește adresa expeditorului pentru e-mailuri.', '/admin/setari/email', 'Completează'];
        }
        if (Site::contactEmail() === '' && Site::contactPhone() === '') {
            $n[] = ['warn', 'Datele de contact (e-mail, telefon) nu sunt completate. Pagina Contact afișează doar formularul.', '/admin/setari', 'Completează'];
        }
        $unvalidated = (int) $db->value("SELECT COUNT(*) FROM {p}pages WHERE type = 'legal' AND validated = 0");
        if ($unvalidated > 0) {
            $n[] = ['warn', $unvalidated . ' pagini legale nu au fost validate de un specialist. Sunt marcate ca „în curs de validare”.', '/admin/continut?tip=legal', 'Vezi paginile'];
        }
        $todo = (int) $db->value('SELECT COUNT(*) FROM {p}pages WHERE ' . ContentController::TODO_SQL);
        if ($todo > 0) {
            $n[] = ['info', $todo . ' texte au o notă „de completat” (domenii de consultanță sau articole cu titlul propus, încă nescrise).', '/admin/continut?stare=todo', 'Vezi lista'];
        }
        $enReview = (int) $db->value("SELECT COUNT(*) FROM {p}pages WHERE status = 'published' AND " . ContentController::EN_REVIEW_SQL);
        $homeEn = $this->app->settings()->get('home_en', []);
        if ($enReview > 0 || !empty($homeEn['review'])) {
            $n[] = ['info', 'Traducerile în engleză au fost făcute la lansarea variantei bilingve și trebuie verificate: ' . $enReview . ' pagini publicate'
                . (!empty($homeEn['review']) ? ' și prima pagină' : '') . '. După verificare, bifează „Traducerea a fost verificată” în fila English a fiecărei pagini.',
                $enReview > 0 ? '/admin/continut?stare=en_review' : '/admin/acasa?limba=en', 'Vezi lista'];
        }
        if (empty($s->group('notify', 'emails', []))) {
            $n[] = ['info', 'Nu ai ales cine primește notificările pentru solicitări noi.', '/admin/setari', 'Setări notificări'];
        }
        return $n;
    }
}
