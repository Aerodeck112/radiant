<?php
declare(strict_types=1);

namespace Radiant\Controllers\Admin;

use Radiant\Crm\Contacts;
use Radiant\Db;
use Radiant\Http\Response;
use Radiant\Mail\Mailer;
use Radiant\Marketing\Campaigns;
use Radiant\Marketing\Consent;
use Radiant\Security\Crypto;
use Radiant\Security\Sanitizer;
use Radiant\Security\Session;

/**
 * E-mail marketing: liste, segmente, șabloane, campanii, import CSV și jurnalul e-mailurilor.
 * Destinatarii campaniilor sunt doar contactele cu abonare confirmată (double opt-in) și fără suprimare;
 * eligibilitatea se verifică din nou la trimiterea fiecărui mesaj.
 */
final class MarketingController extends AdminController
{
    private const IMPORT_MAX_BYTES = 2 * 1024 * 1024;
    private const IMPORT_MAX_ROWS = 5000;
    private const IMPORT_FIELDS = ['email' => 'E-mail', 'name' => 'Nume', 'company' => 'Companie', 'phone' => 'Telefon',
        'job_title' => 'Funcție', 'industry' => 'Domeniu', 'company_size' => 'Mărimea firmei'];
    public const QUEUE_STATUSES = ['queued' => 'În coadă', 'sending' => 'Se trimite', 'sent' => 'Acceptat de server',
        'failed' => 'Eșuat', 'skipped' => 'Omis', 'cancelled' => 'Anulat'];
    public const CATEGORIES = ['notification' => 'Notificare echipă', 'optin' => 'Confirmare abonare', 'report' => 'Raport diagnostic',
        'campaign' => 'Campanie', 'campaign_test' => 'Test campanie', 'password_reset' => 'Resetare parolă', 'invite' => 'Invitație cont', 'test' => 'Test SMTP'];

    // ---------------------------------------------------------------- Prezentare

    public function index(): Response
    {
        $this->guard('marketing');
        $db = $this->app->db();
        $counts = ['subscribed' => 0, 'pending' => 0, 'unsubscribed' => 0, 'none' => 0];
        foreach ($db->all('SELECT marketing_status s, COUNT(*) n FROM {p}contacts GROUP BY marketing_status') as $r) {
            $counts[$r['s']] = (int) $r['n'];
        }
        $where = '1 = 1';
        $params = [];
        $st = (string) ($this->req->query['status'] ?? '');
        if (isset(Campaigns::STATUSES[$st])) {
            $where = 'status = :s';
            $params['s'] = $st;
        }
        [$rows, $pg] = $this->paginate("SELECT COUNT(*) FROM {p}campaigns WHERE $where",
            "SELECT * FROM {p}campaigns WHERE $where ORDER BY COALESCE(scheduled_at, created_at) DESC, id DESC", $params, 20);
        foreach ($rows as &$r) {
            $r['stats'] = Campaigns::stats((int) $r['id']);
        }
        unset($r);
        return $this->view('admin/marketing/index', [
            'counts' => $counts, 'campaigns' => $rows, 'pg' => $pg, 'status' => $st,
            'suppressed' => (int) $db->value('SELECT COUNT(*) FROM {p}suppressions'),
            'confirmedMonth' => (int) $db->value("SELECT COUNT(*) FROM {p}consents WHERE action = 'confirmed' AND created_at >= :t", ['t' => gmdate('Y-m-d H:i:s', time() - 30 * 86400)]),
        ], 'E-mail marketing', 'marketing');
    }

    // ---------------------------------------------------------------- Liste

    public function lists(): Response
    {
        $this->guard('marketing');
        $db = $this->app->db();
        $errors = [];
        $id = (int) ($this->req->query['id'] ?? 0);
        if ($this->req->isPost()) {
            $action = $this->in('action', 20);
            $lid = $this->req->int('list_id');
            if ($action === 'save') {
                $name = $this->in('name', 120);
                $desc = $this->in('description', 255);
                if (mb_strlen($name) < 2) {
                    $errors['name'] = 'Scrie un nume pentru listă.';
                } else {
                    if ($lid) {
                        $db->update('lists', ['name' => $name, 'description' => $desc], 'id = :id', ['id' => $lid]);
                        $this->audit('list.updated', 'list', (string) $lid);
                        return $this->back('/admin/marketing/liste?id=' . $lid, 'Lista a fost salvată.');
                    }
                    $lid = $db->insert('lists', ['name' => $name, 'description' => $desc, 'created_at' => now_utc()]);
                    $this->audit('list.created', 'list', (string) $lid);
                    return $this->back('/admin/marketing/liste?id=' . $lid, 'Lista a fost creată.');
                }
            } elseif ($action === 'delete' && $lid) {
                if ($this->listInUse($lid)) {
                    return $this->back('/admin/marketing/liste?id=' . $lid, 'Lista este folosită de o campanie programată sau în trimitere. Oprește campania înainte.', 'err');
                }
                $db->tx(function (Db $db) use ($lid) {
                    $db->delete('list_members', 'list_id = :id', ['id' => $lid]);
                    $db->delete('lists', 'id = :id', ['id' => $lid]);
                });
                $this->audit('list.deleted', 'list', (string) $lid);
                return $this->back('/admin/marketing/liste', 'Lista a fost ștearsă. Contactele au rămas în CRM.');
            } elseif ($action === 'remove_member' && $lid) {
                $cid = $this->req->int('contact_id');
                $db->delete('list_members', 'list_id = :l AND contact_id = :c', ['l' => $lid, 'c' => $cid]);
                $this->audit('list.member_removed', 'list', (string) $lid, ['contact' => $cid]);
                return $this->back('/admin/marketing/liste?id=' . $lid, 'Contactul a fost scos din listă.');
            }
            $id = $lid;
        }
        $list = $id ? $db->one('SELECT * FROM {p}lists WHERE id = :id', ['id' => $id]) : null;
        if ($id && !$list) {
            $this->notFound();
        }
        $data = ['errors' => $errors, 'list' => $list, 'values' => $list ?? ['name' => $this->in('name', 120), 'description' => $this->in('description', 255)]];
        if ($list) {
            [$members, $pg] = $this->paginate('SELECT COUNT(*) FROM {p}list_members WHERE list_id = :l',
                'SELECT c.id, c.name, c.email, c.company, c.marketing_status, m.added_at FROM {p}list_members m JOIN {p}contacts c ON c.id = m.contact_id
                 WHERE m.list_id = :l ORDER BY m.added_at DESC', ['l' => $id], 30);
            $data += ['members' => $members, 'pg' => $pg, 'eligible' => count(Campaigns::audience(['lists' => [$id]]))];
        } else {
            $data['lists'] = $db->all('SELECT l.*, (SELECT COUNT(*) FROM {p}list_members m WHERE m.list_id = l.id) members,
                (SELECT COUNT(*) FROM {p}list_members m JOIN {p}contacts c ON c.id = m.contact_id WHERE m.list_id = l.id AND c.marketing_status = \'subscribed\') subscribed
                FROM {p}lists l ORDER BY l.name');
        }
        return $this->view('admin/marketing/lists', $data, $list ? 'Lista ' . $list['name'] : 'Liste', 'marketing')->withStatus($errors ? 422 : 200);
    }

    private function listInUse(int $listId): bool
    {
        foreach ($this->app->db()->all("SELECT audience FROM {p}campaigns WHERE status IN ('scheduled','sending','paused')") as $c) {
            if (in_array($listId, array_map('intval', (array) (json_dec($c['audience'], [])['lists'] ?? [])), true)) {
                return true;
            }
        }
        foreach ($this->app->db()->all('SELECT rules FROM {p}segments') as $s) {
            if (in_array($listId, array_map('intval', (array) (json_dec($s['rules'], [])['lists'] ?? [])), true)) {
                return true;
            }
        }
        return false;
    }

    // ---------------------------------------------------------------- Segmente

    /** Opțiunile disponibile pentru fiecare regulă. */
    private function ruleOptions(): array
    {
        $db = $this->app->db();
        $stages = [];
        foreach ($db->all('SELECT id, name FROM {p}pipeline_stages ORDER BY sort, id') as $s) {
            $stages[(string) $s['id']] = $s['name'];
        }
        $lists = [];
        foreach ($db->all('SELECT id, name FROM {p}lists ORDER BY name') as $l) {
            $lists[(string) $l['id']] = $l['name'];
        }
        $sources = [];
        foreach ($db->all("SELECT DISTINCT source FROM {p}contacts WHERE source <> '' ORDER BY source") as $s) {
            $sources[$s['source']] = Contacts::REQUEST_TYPES[$s['source']] ?? $s['source'];
        }
        foreach (Contacts::REQUEST_TYPES as $k => $v) {
            $sources[$k] ??= $v;
        }
        return ['interests' => Contacts::INTERESTS, 'company_sizes' => Contacts::SIZES, 'stages' => $stages,
            'request_types' => Contacts::REQUEST_TYPES, 'lists' => $lists, 'sources' => $sources];
    }

    private function rulesFromInput(): array
    {
        $opts = $this->ruleOptions();
        $rules = [];
        foreach ($opts as $k => $allowed) {
            $vals = array_values(array_intersect(array_map('strval', $this->req->arr($k)), array_map('strval', array_keys($allowed))));
            if ($vals) {
                $rules[$k] = in_array($k, ['stages', 'lists'], true) ? array_map('intval', $vals) : $vals;
            }
        }
        $ind = array_values(array_filter(array_map(static fn($x) => mb_substr(trim($x), 0, 60), preg_split('~[,;\n]+~', $this->in('industries', 500)) ?: [])));
        if ($ind) {
            $rules['industries'] = $ind;
        }
        return $rules;
    }

    public function segments(): Response
    {
        $this->guard('marketing');
        $db = $this->app->db();
        if (isset($this->req->query['numara'])) {
            $rules = $this->rulesFromInput();
            return Response::json(['count' => $rules ? Campaigns::eligibleCountForRules($rules) : 0, 'empty' => !$rules]);
        }
        $errors = [];
        $id = (int) ($this->req->query['id'] ?? 0);
        $values = null;
        if ($this->req->isPost()) {
            $action = $this->in('action', 20);
            $sid = $this->req->int('segment_id');
            if ($action === 'delete' && $sid) {
                foreach ($db->all("SELECT name, audience FROM {p}campaigns WHERE status IN ('scheduled','sending','paused')") as $c) {
                    if (in_array($sid, array_map('intval', (array) (json_dec($c['audience'], [])['segments'] ?? [])), true)) {
                        return $this->back('/admin/marketing/segmente?id=' . $sid, 'Segmentul este folosit de campania „' . $c['name'] . '”, care nu s-a încheiat.', 'err');
                    }
                }
                $db->delete('segments', 'id = :id', ['id' => $sid]);
                $this->audit('segment.deleted', 'segment', (string) $sid);
                return $this->back('/admin/marketing/segmente', 'Segmentul a fost șters.');
            }
            $name = $this->in('name', 120);
            $rules = $this->rulesFromInput();
            if (mb_strlen($name) < 2) {
                $errors['name'] = 'Scrie un nume pentru segment.';
            }
            if (!$rules) {
                $errors['rules'] = 'Alege cel puțin o regulă. Fără reguli, segmentul ar include toate contactele.';
            }
            if (!$errors) {
                if ($sid) {
                    $db->update('segments', ['name' => $name, 'rules' => json_enc($rules)], 'id = :id', ['id' => $sid]);
                    $this->audit('segment.updated', 'segment', (string) $sid);
                } else {
                    $sid = $db->insert('segments', ['name' => $name, 'rules' => json_enc($rules), 'created_at' => now_utc()]);
                    $this->audit('segment.created', 'segment', (string) $sid);
                }
                return $this->back('/admin/marketing/segmente?id=' . $sid, 'Segmentul a fost salvat.');
            }
            $id = $sid;
            $values = ['id' => $sid, 'name' => $name, 'rules' => $rules];
        }
        $seg = $id ? $db->one('SELECT * FROM {p}segments WHERE id = :id', ['id' => $id]) : null;
        if ($id && !$seg) {
            $this->notFound();
        }
        $editing = $seg || isset($this->req->query['nou']) || $values;
        if ($editing) {
            $values ??= $seg ? ['id' => (int) $seg['id'], 'name' => $seg['name'], 'rules' => json_dec($seg['rules'], [])] : ['id' => 0, 'name' => '', 'rules' => []];
            return $this->view('admin/marketing/segment_form', ['values' => $values, 'errors' => $errors, 'opts' => $this->ruleOptions(),
                'count' => $values['rules'] ? Campaigns::eligibleCountForRules($values['rules']) : null, 'matching' => $values['rules'] ? count(Campaigns::segmentContactIds($values['rules'])) : null],
                $seg ? 'Segment: ' . $seg['name'] : 'Segment nou', 'marketing', ['scripts' => ['admin-marketing.js']])->withStatus($errors ? 422 : 200);
        }
        $rows = $db->all('SELECT * FROM {p}segments ORDER BY name');
        $opts = $this->ruleOptions();
        foreach ($rows as &$r) {
            $rules = json_dec($r['rules'], []);
            $r['summary'] = $this->rulesSummary($rules, $opts);
            $r['eligible'] = Campaigns::eligibleCountForRules($rules);
            $r['matching'] = count(Campaigns::segmentContactIds($rules));
        }
        unset($r);
        return $this->view('admin/marketing/segments', ['segments' => $rows], 'Segmente', 'marketing');
    }

    public function rulesSummary(array $rules, ?array $opts = null): array
    {
        $opts ??= $this->ruleOptions();
        $out = [];
        foreach ($rules as $k => $vals) {
            $labels = [];
            foreach ((array) $vals as $v) {
                $labels[] = $opts[$k][(string) $v] ?? (string) $v;
            }
            $out[] = (Campaigns::RULES[$k] ?? $k) . ': ' . implode(', ', $labels);
        }
        return $out;
    }

    // ---------------------------------------------------------------- Șabloane

    public function templates(): Response
    {
        $this->guard('marketing');
        $db = $this->app->db();
        if (isset($this->req->query['previzualizare'])) {
            $t = $db->one('SELECT * FROM {p}email_templates WHERE id = :id', ['id' => (int) $this->req->query['previzualizare']]);
            if (!$t) {
                $this->notFound();
            }
            return $this->previewResponse(['subject' => $t['subject'], 'preheader' => $t['preheader'] ?? '', 'body_html' => $t['body_html']]);
        }
        $errors = [];
        $id = (int) ($this->req->query['id'] ?? 0);
        $values = null;
        if ($this->req->isPost()) {
            $action = $this->in('action', 20);
            $tid = $this->req->int('template_id');
            if ($action === 'delete' && $tid) {
                $db->delete('email_templates', 'id = :id', ['id' => $tid]);
                $this->audit('template.deleted', 'email_template', (string) $tid);
                return $this->back('/admin/marketing/sabloane', 'Șablonul a fost șters. Campaniile create din el nu sunt afectate.');
            }
            $values = ['id' => $tid, 'name' => $this->in('name', 120), 'subject' => $this->in('subject', 190),
                'preheader' => $this->in('preheader', 190), 'body_html' => Sanitizer::html((string) ($this->req->post['body_html'] ?? ''))];
            if (mb_strlen($values['name']) < 2) {
                $errors['name'] = 'Scrie un nume pentru șablon.';
            }
            if ($values['subject'] === '') {
                $errors['subject'] = 'Scrie subiectul e-mailului.';
            }
            if (trim(strip_tags($values['body_html'])) === '') {
                $errors['body_html'] = 'Conținutul este gol.';
            }
            if (!$errors) {
                $row = ['name' => $values['name'], 'subject' => $values['subject'], 'preheader' => $values['preheader'], 'body_html' => $values['body_html'], 'updated_at' => now_utc()];
                if ($tid) {
                    $db->update('email_templates', $row, 'id = :id', ['id' => $tid]);
                    $this->audit('template.updated', 'email_template', (string) $tid);
                } else {
                    $tid = $db->insert('email_templates', $row + ['created_at' => now_utc()]);
                    $this->audit('template.created', 'email_template', (string) $tid);
                }
                return $this->back('/admin/marketing/sabloane?id=' . $tid, 'Șablonul a fost salvat.');
            }
            $id = $tid;
        }
        $tpl = $id ? $db->one('SELECT * FROM {p}email_templates WHERE id = :id', ['id' => $id]) : null;
        if ($id && !$tpl) {
            $this->notFound();
        }
        if ($tpl || isset($this->req->query['nou']) || $values) {
            return $this->view('admin/marketing/template_form', ['values' => $values ?? $tpl ?? ['id' => 0, 'name' => '', 'subject' => '', 'preheader' => '', 'body_html' => ''],
                'errors' => $errors], $tpl ? 'Șablon: ' . $tpl['name'] : 'Șablon nou', 'marketing')->withStatus($errors ? 422 : 200);
        }
        return $this->view('admin/marketing/templates', ['templates' => $db->all('SELECT * FROM {p}email_templates ORDER BY updated_at DESC')], 'Șabloane', 'marketing');
    }

    /**
     * Previzualizare a e-mailului cu layoutul și subsolul reale, pentru un destinatar de exemplu.
     * Pagina are propria politică CSP (stilurile e-mailului sunt inline) și poate fi încadrată doar de administrare.
     */
    private function previewResponse(array $camp): Response
    {
        $sample = ['id' => 0, 'email' => 'exemplu@example.com', 'name' => 'Maria Exemplu', 'company' => 'Firma Exemplu SRL'];
        [, $html] = Mailer::renderCampaign($camp + ['subject' => '', 'preheader' => ''], $sample);
        return Response::html($html)
            ->header('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data: https:; frame-ancestors 'self'; base-uri 'none'; form-action 'none'")
            ->header('X-Frame-Options', 'SAMEORIGIN');
    }

    // ---------------------------------------------------------------- Campanii

    private function audienceFromInput(): array
    {
        $db = $this->app->db();
        $lists = array_values(array_intersect(array_map('intval', $this->req->arr('lists')), array_map('intval', array_column($db->all('SELECT id FROM {p}lists'), 'id'))));
        $segs = array_values(array_intersect(array_map('intval', $this->req->arr('segments')), array_map('intval', array_column($db->all('SELECT id FROM {p}segments'), 'id'))));
        $aud = [];
        if ($lists) {
            $aud['lists'] = $lists;
        }
        if ($segs) {
            $aud['segments'] = $segs;
        }
        if ($this->req->bool('all_subscribers')) {
            $aud['all_subscribers'] = true;
        }
        return $aud;
    }

    private function campaignFormData(array $values, array $errors): array
    {
        $db = $this->app->db();
        return ['values' => $values, 'errors' => $errors,
            'lists' => $db->all('SELECT id, name FROM {p}lists ORDER BY name'),
            'segments' => $db->all('SELECT id, name FROM {p}segments ORDER BY name'),
            'templates' => $db->all('SELECT id, name FROM {p}email_templates ORDER BY name'),
            'count' => $values['audience'] ? count(Campaigns::audience($values['audience'])) : 0];
    }

    /** @return array{0: array, 1: array} valori, erori */
    private function campaignInput(): array
    {
        $v = ['name' => $this->in('name', 160), 'subject' => $this->in('subject', 190), 'preheader' => $this->in('preheader', 190),
            'body_html' => Sanitizer::html((string) ($this->req->post['body_html'] ?? '')), 'audience' => $this->audienceFromInput()];
        $e = [];
        if (mb_strlen($v['name']) < 2) {
            $e['name'] = 'Scrie un nume intern pentru campanie.';
        }
        if ($v['subject'] === '') {
            $e['subject'] = 'Scrie subiectul e-mailului.';
        }
        if (trim(strip_tags($v['body_html'])) === '') {
            $e['body_html'] = 'Conținutul este gol.';
        }
        return [$v, $e];
    }

    public function campaignCreate(): Response
    {
        $u = $this->guard('marketing');
        $db = $this->app->db();
        if (isset($this->req->query['numara'])) {
            $aud = $this->audienceFromInput();
            return Response::json(['count' => $aud ? count(Campaigns::audience($aud)) : 0]);
        }
        $errors = [];
        $values = ['name' => '', 'subject' => '', 'preheader' => '', 'body_html' => '', 'audience' => []];
        if ($this->req->isPost()) {
            [$values, $errors] = $this->campaignInput();
            if (!$errors) {
                $id = $db->insert('campaigns', ['name' => $values['name'], 'subject' => $values['subject'], 'preheader' => $values['preheader'],
                    'body_html' => $values['body_html'], 'audience' => json_enc($values['audience']), 'status' => 'draft',
                    'created_by' => $u['id'], 'created_at' => now_utc(), 'updated_at' => now_utc()]);
                $this->audit('campaign.created', 'campaign', (string) $id);
                return $this->back('/admin/marketing/campanii/' . $id, 'Campania a fost salvată ca ciornă. Verifică previzualizarea și trimite un test.');
            }
        } elseif ($tid = (int) ($this->req->query['sablon'] ?? 0)) {
            $t = $db->one('SELECT * FROM {p}email_templates WHERE id = :id', ['id' => $tid]);
            if ($t) {
                $values = ['name' => $t['name'] . ' — ' . fmt_date(gmdate('Y-m-d')), 'subject' => $t['subject'], 'preheader' => $t['preheader'] ?? '',
                    'body_html' => $t['body_html'], 'audience' => []];
            }
        }
        return $this->view('admin/marketing/campaign_form', $this->campaignFormData($values, $errors) + ['campaign' => null],
            'Campanie nouă', 'marketing', ['scripts' => ['admin-marketing.js']])->withStatus($errors ? 422 : 200);
    }

    public function campaign(): Response
    {
        $u = $this->guard('marketing');
        $db = $this->app->db();
        $id = (int) $this->req->param('id');
        $camp = $db->one('SELECT * FROM {p}campaigns WHERE id = :id', ['id' => $id]);
        if (!$camp) {
            $this->notFound();
        }
        $errors = [];
        $values = ['name' => $camp['name'], 'subject' => $camp['subject'], 'preheader' => $camp['preheader'], 'body_html' => $camp['body_html'],
            'audience' => json_dec($camp['audience'], [])];
        if ($this->req->isPost()) {
            $action = $this->in('action', 20);
            $status = $camp['status'];
            $path = '/admin/marketing/campanii/' . $id;
            switch ($action) {
                case 'save':
                    if ($status !== 'draft') {
                        return $this->back($path, 'Doar ciornele pot fi modificate.', 'err');
                    }
                    [$values, $errors] = $this->campaignInput();
                    if (!$errors) {
                        $db->update('campaigns', ['name' => $values['name'], 'subject' => $values['subject'], 'preheader' => $values['preheader'],
                            'body_html' => $values['body_html'], 'audience' => json_enc($values['audience']), 'updated_at' => now_utc()], 'id = :id', ['id' => $id]);
                        $this->audit('campaign.updated', 'campaign', (string) $id);
                        return $this->back($path, 'Modificările au fost salvate.');
                    }
                    break;
                case 'test':
                    $to = mb_strtolower($this->in('test_email', 190));
                    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                        $errors['test_email'] = 'Scrie o adresă de e-mail validă.';
                        break;
                    }
                    $sample = ['id' => 0, 'email' => $to, 'name' => (string) $u['name'], 'company' => ''];
                    [, $html] = Mailer::renderCampaign($camp, $sample);
                    $qid = Mailer::queueAndTry(['kind' => 'transactional', 'category' => 'campaign_test', 'to_email' => $to,
                        'subject' => '[TEST] ' . $camp['subject'], 'template' => 'raw', 'body_html' => $html]);
                    $row = $db->one('SELECT status, last_error FROM {p}email_queue WHERE id = :id', ['id' => $qid]);
                    $this->audit('campaign.test_sent', 'campaign', (string) $id, ['status' => $row['status'] ?? '']);
                    return ($row['status'] ?? '') === 'sent'
                        ? $this->back($path, 'Testul a fost acceptat de serverul de e-mail pentru ' . $to . '. Linkul de dezabonare din test nu este activ.')
                        : $this->back($path, 'Testul nu a putut fi trimis acum: ' . ($row['last_error'] ?? 'eroare necunoscută') . '. Mesajul rămâne în coadă pentru reîncercare.', 'err');
                case 'schedule':
                case 'send_now':
                    if ($status !== 'draft') {
                        return $this->back($path, 'Campania nu mai este ciornă.', 'err');
                    }
                    $aud = json_dec($camp['audience'], []);
                    $n = $aud ? count(Campaigns::audience($aud)) : 0;
                    if ($n === 0) {
                        return $this->back($path, 'Audiența nu are niciun destinatar eligibil (abonare confirmată, fără dezabonare). Alege alte liste sau segmente.', 'err');
                    }
                    if ($action === 'schedule') {
                        $when = local_to_utc($this->in('scheduled_at', 20));
                        if (!$when || strtotime($when . ' UTC') < time() + 60) {
                            $errors['scheduled_at'] = 'Alege o dată și o oră din viitor.';
                            break;
                        }
                        $db->update('campaigns', ['status' => 'scheduled', 'scheduled_at' => $when, 'updated_at' => now_utc()], 'id = :id', ['id' => $id]);
                        $this->audit('campaign.scheduled', 'campaign', (string) $id, ['at' => $when, 'recipients' => $n]);
                        return $this->back($path, 'Campania a fost programată pentru ' . fmt_dt($when) . ' (ora României), către ' . $n . ' destinatari eligibili.');
                    }
                    $db->update('campaigns', ['status' => 'scheduled', 'scheduled_at' => now_utc(), 'updated_at' => now_utc()], 'id = :id', ['id' => $id]);
                    $queued = Campaigns::enqueue($db->one('SELECT * FROM {p}campaigns WHERE id = :id', ['id' => $id]));
                    $this->audit('campaign.sent_now', 'campaign', (string) $id, ['queued' => $queued]);
                    return $this->back($path, $queued . ' mesaje au fost puse în coadă. Se trimit în loturi, la fiecare rulare a sarcinilor programate (cron).');
                case 'unschedule':
                    if ($status === 'scheduled') {
                        $db->update('campaigns', ['status' => 'draft', 'scheduled_at' => null, 'updated_at' => now_utc()], 'id = :id', ['id' => $id]);
                        $this->audit('campaign.unscheduled', 'campaign', (string) $id);
                    }
                    return $this->back($path, 'Programarea a fost anulată. Campania este din nou ciornă.');
                case 'pause':
                    Campaigns::pause($id);
                    $this->audit('campaign.paused', 'campaign', (string) $id);
                    return $this->back($path, 'Trimiterea a fost pusă pe pauză. Mesajele deja trimise nu pot fi retrase.', 'warn');
                case 'resume':
                    Campaigns::resume($id);
                    $this->audit('campaign.resumed', 'campaign', (string) $id);
                    return $this->back($path, 'Trimiterea a fost reluată.');
                case 'cancel':
                    if (in_array($status, ['scheduled', 'sending', 'paused'], true)) {
                        Campaigns::cancel($id);
                        $this->audit('campaign.cancelled', 'campaign', (string) $id);
                    }
                    return $this->back($path, 'Campania a fost oprită. Mesajele rămase în coadă au fost anulate.', 'warn');
                case 'duplicate':
                    $nid = $db->insert('campaigns', ['name' => mb_substr($camp['name'] . ' (copie)', 0, 160), 'subject' => $camp['subject'],
                        'preheader' => $camp['preheader'], 'body_html' => $camp['body_html'], 'audience' => $camp['audience'], 'status' => 'draft',
                        'created_by' => $u['id'], 'created_at' => now_utc(), 'updated_at' => now_utc()]);
                    $this->audit('campaign.duplicated', 'campaign', (string) $nid, ['from' => $id]);
                    return $this->back('/admin/marketing/campanii/' . $nid, 'Copia a fost creată ca ciornă.');
                case 'delete':
                    if ($status !== 'draft') {
                        return $this->back($path, 'Doar ciornele pot fi șterse.', 'err');
                    }
                    $db->delete('campaigns', 'id = :id', ['id' => $id]);
                    $this->audit('campaign.deleted', 'campaign', (string) $id);
                    return $this->back('/admin/marketing', 'Ciorna a fost ștearsă.');
            }
        }
        $webhook = (string) $this->app->settings()->group('mail', 'webhook_token', '') !== '';
        $data = $this->campaignFormData($values, $errors) + [
            'campaign' => $camp, 'stats' => Campaigns::stats($id), 'unsubs' => Campaigns::unsubscribes($id),
            'delivery' => Campaigns::delivery($id), 'webhook' => $webhook,
            'audienceSummary' => $this->audienceSummary(json_dec($camp['audience'], [])),
            'testEmail' => $this->in('test_email', 190) ?: (string) $u['email'],
            'scheduledAt' => $this->in('scheduled_at', 20),
        ];
        return $this->view('admin/marketing/campaign', $data, 'Campanie: ' . $camp['name'], 'marketing', ['scripts' => ['admin-marketing.js']])
            ->withStatus($errors ? 422 : 200);
    }

    private function audienceSummary(array $aud): array
    {
        $db = $this->app->db();
        $out = [];
        if (!empty($aud['all_subscribers'])) {
            $out[] = 'Toți abonații confirmați';
        }
        foreach ((array) ($aud['lists'] ?? []) as $l) {
            $out[] = 'Lista: ' . ($db->value('SELECT name FROM {p}lists WHERE id = :id', ['id' => (int) $l]) ?: '(ștearsă)');
        }
        foreach ((array) ($aud['segments'] ?? []) as $s) {
            $out[] = 'Segmentul: ' . ($db->value('SELECT name FROM {p}segments WHERE id = :id', ['id' => (int) $s]) ?: '(șters)');
        }
        return $out;
    }

    public function campaignPreview(): Response
    {
        $this->guard('marketing');
        $camp = $this->app->db()->one('SELECT * FROM {p}campaigns WHERE id = :id', ['id' => (int) $this->req->param('id')]);
        if (!$camp) {
            $this->notFound();
        }
        return $this->previewResponse($camp);
    }

    // ---------------------------------------------------------------- Import CSV

    private function importFile(): ?string
    {
        $name = Session::get('import_file');
        if (!is_string($name) || !preg_match('~^import-[A-Za-z0-9_-]{20,}\.json$~', $name)) {
            return null;
        }
        $path = $this->app->ensureDir('tmp') . '/' . $name;
        return is_file($path) ? $path : null;
    }

    private function forgetImport(): void
    {
        if ($p = $this->importFile()) {
            @unlink($p);
        }
        Session::forget('import_file');
    }

    /** Citește un CSV (UTF-8 cu sau fără BOM, sau Windows-1250), cu separator ; sau , detectat automat. */
    public static function parseCsv(string $raw, int $maxRows): array
    {
        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        }
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1250');
        }
        $raw = str_replace(["\r\n", "\r"], "\n", $raw);
        $first = strtok($raw, "\n") ?: '';
        $delim = substr_count($first, ';') >= substr_count($first, ',') && substr_count($first, ';') > 0 ? ';' : (substr_count($first, "\t") > substr_count($first, ',') ? "\t" : ',');
        $fh = fopen('php://memory', 'r+');
        fwrite($fh, $raw);
        rewind($fh);
        $rows = [];
        while (($r = fgetcsv($fh, 0, $delim, '"', '')) !== false) {
            if ($r === [null] || implode('', array_map('trim', array_map('strval', $r))) === '') {
                continue;
            }
            $rows[] = array_map(static fn($c) => ro_norm(trim((string) $c)), $r);
            if (count($rows) > $maxRows) {
                break;
            }
        }
        fclose($fh);
        return ['delimiter' => $delim, 'header' => array_shift($rows) ?? [], 'rows' => $rows];
    }

    private static function guessColumn(string $field, array $header): ?int
    {
        $syn = ['email' => ['email', 'e-mail', 'mail', 'adresa email', 'adresă e-mail'], 'name' => ['nume', 'name', 'nume complet', 'persoana', 'persoană', 'full name'],
            'company' => ['companie', 'firma', 'firmă', 'company', 'societate', 'organizatie', 'organizație'], 'phone' => ['telefon', 'phone', 'tel', 'mobil'],
            'job_title' => ['functie', 'funcție', 'job', 'job title', 'rol', 'pozitie', 'poziție'], 'industry' => ['domeniu', 'industrie', 'industry', 'sector'],
            'company_size' => ['marime', 'mărime', 'angajati', 'angajați', 'size', 'mărimea firmei']];
        foreach ($header as $i => $h) {
            if (in_array(mb_strtolower(trim($h)), $syn[$field] ?? [], true)) {
                return $i;
            }
        }
        return null;
    }

    public function import(): Response
    {
        $u = $this->guard('marketing');
        $db = $this->app->db();
        $errors = [];
        $step = 'upload';
        $action = $this->req->isPost() ? $this->in('action', 20) : '';
        if ($action === 'reset') {
            $this->forgetImport();
            return $this->back('/admin/marketing/import');
        }
        if ($action === 'upload') {
            $f = $this->req->files['csv'] ?? null;
            if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
                $errors['csv'] = 'Alege un fișier CSV.';
            } elseif ($f['size'] > self::IMPORT_MAX_BYTES) {
                $errors['csv'] = 'Fișierul depășește 2 MB. Împarte-l în mai multe fișiere.';
            } elseif (!preg_match('~\.(csv|txt)$~i', (string) $f['name'])) {
                $errors['csv'] = 'Fișierul trebuie să fie de tip CSV (salvează din Excel ca „CSV UTF-8”).';
            } else {
                $parsed = self::parseCsv((string) file_get_contents($f['tmp_name']), self::IMPORT_MAX_ROWS);
                if (!$parsed['header'] || !$parsed['rows']) {
                    $errors['csv'] = 'Fișierul nu conține un rând de antet și cel puțin un rând de date.';
                } elseif (count($parsed['rows']) > self::IMPORT_MAX_ROWS) {
                    $errors['csv'] = 'Fișierul are peste ' . self::IMPORT_MAX_ROWS . ' de rânduri. Împarte-l în mai multe fișiere.';
                } else {
                    $this->forgetImport();
                    $name = 'import-' . Crypto::token(18) . '.json';
                    file_put_contents($this->app->ensureDir('tmp') . '/' . $name, json_enc($parsed + ['filename' => mb_substr((string) $f['name'], 0, 120)]));
                    Session::set('import_file', $name);
                    return $this->back('/admin/marketing/import');
                }
            }
        }
        $file = $this->importFile();
        $data = null;
        if ($file) {
            $data = json_dec((string) file_get_contents($file), null);
            $step = is_array($data) ? 'map' : 'upload';
        }
        $map = [];
        if ($data) {
            foreach (array_keys(self::IMPORT_FIELDS) as $k) {
                $raw = $this->req->post['map'][$k] ?? null;
                $map[$k] = $raw === null ? self::guessColumn($k, $data['header']) : ($raw === '' ? null : (int) $raw);
                if ($map[$k] !== null && !isset($data['header'][$map[$k]])) {
                    $map[$k] = null;
                }
            }
        }
        $lists = $db->all('SELECT id, name FROM {p}lists ORDER BY name');
        if ($action === 'import' && $data) {
            $listId = $this->req->int('list_id');
            $optin = $this->req->bool('send_optin');
            if ($map['email'] === null) {
                $errors['map_email'] = 'Alege coloana care conține adresa de e-mail.';
            }
            if ($listId && !in_array($listId, array_map('intval', array_column($lists, 'id')), true)) {
                $listId = 0;
            }
            if ($optin && !$this->req->bool('optin_confirm')) {
                $errors['optin_confirm'] = 'Confirmă că persoanele din fișier au cerut explicit să primească materiale.';
            }
            if (!$errors) {
                $report = $this->runImport($data, $map, $listId, $optin, $u);
                $this->forgetImport();
                $this->audit('import.completed', 'contacts', null, $report + ['file' => $data['filename'] ?? '', 'list' => $listId, 'optin' => $optin]);
                return $this->view('admin/marketing/import', ['step' => 'done', 'report' => $report, 'errors' => []], 'Import contacte', 'marketing');
            }
        }
        $preview = [];
        if ($data) {
            foreach (array_slice($data['rows'], 0, 5) as $r) {
                $row = [];
                foreach ($map as $k => $col) {
                    $row[$k] = $col === null ? '' : (string) ($r[$col] ?? '');
                }
                $preview[] = $row;
            }
        }
        return $this->view('admin/marketing/import', ['step' => $step, 'data' => $data, 'map' => $map, 'fields' => self::IMPORT_FIELDS,
            'preview' => $preview, 'lists' => $lists, 'errors' => $errors, 'post' => $this->req->post], 'Import contacte', 'marketing')->withStatus($errors ? 422 : 200);
    }

    private function runImport(array $data, array $map, int $listId, bool $optin, array $u): array
    {
        $db = $this->app->db();
        $r = ['rows' => count($data['rows']), 'created' => 0, 'updated' => 0, 'invalid' => 0, 'duplicates' => 0, 'listed' => 0,
            'optin_sent' => 0, 'suppressed' => 0, 'already' => 0];
        $seen = [];
        foreach ($data['rows'] as $row) {
            $get = static fn(string $k) => $map[$k] === null ? '' : (string) ($row[$map[$k]] ?? '');
            $email = Contacts::normEmail($get('email'));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
                $r['invalid']++;
                continue;
            }
            if (isset($seen[$email])) {
                $r['duplicates']++;
                continue;
            }
            $seen[$email] = true;
            $exists = (bool) $db->value('SELECT 1 FROM {p}contacts WHERE email_norm = :e', ['e' => $email]);
            $size = $get('company_size');
            $c = Contacts::upsert(['email' => $email, 'name' => $get('name'), 'company' => $get('company'), 'phone' => $get('phone'),
                'job_title' => $get('job_title'), 'industry' => $get('industry'), 'company_size' => isset(Contacts::SIZES[$size]) ? $size : '', 'source' => 'import']);
            $r[$exists ? 'updated' : 'created']++;
            Contacts::note((int) $c['id'], 'system', ($exists ? 'Actualizat' : 'Adăugat') . ' prin import CSV de ' . $u['name'] . '.', (int) $u['id']);
            if ($listId) {
                $r['listed'] += $db->run('INSERT IGNORE INTO {p}list_members (list_id, contact_id, added_at) VALUES (:l, :c, :t)',
                    ['l' => $listId, 'c' => $c['id'], 't' => now_utc()])->rowCount();
            }
            if ($optin) {
                if (Consent::isSuppressed($email)) {
                    $r['suppressed']++;
                } elseif (in_array($c['marketing_status'], ['subscribed', 'pending'], true)) {
                    $r['already']++;
                } elseif (Consent::requestFromImport($c, 'import CSV, confirmat de ' . $u['name'])) {
                    $r['optin_sent']++;
                }
            } elseif (Consent::isSuppressed($email)) {
                $r['suppressed']++;
            }
        }
        return $r;
    }

    // ---------------------------------------------------------------- Jurnal e-mailuri

    public function emailLog(): Response
    {
        $this->guard('email.log');
        $db = $this->app->db();
        if ($this->req->isPost() && $this->in('action', 20) === 'retry') {
            $id = $this->req->int('id');
            $row = $db->one('SELECT * FROM {p}email_queue WHERE id = :id', ['id' => $id]);
            if (!$row || $row['status'] !== 'failed') {
                return $this->back('/admin/email-uri', 'Doar mesajele eșuate pot fi retrimise.', 'err');
            }
            if ($row['template'] === 'raw' && ($row['body_html'] === null || $row['body_html'] === '')) {
                return $this->back('/admin/email-uri', 'Conținutul acestui mesaj nu se mai păstrează după eșecul final, așa că nu poate fi retrimis. Repetă acțiunea care l-a generat.', 'err');
            }
            $db->update('email_queue', ['status' => 'queued', 'attempts' => 0, 'next_attempt_at' => now_utc(), 'last_error' => null, 'locked_at' => null], 'id = :id', ['id' => $id]);
            $res = Mailer::sendOne($id);
            $this->audit('email.retried', 'email_queue', (string) $id, ['result' => $res]);
            return $this->back('/admin/email-uri', $res === 'sent' ? 'Mesajul a fost acceptat de serverul de e-mail.' : 'Mesajul a fost repus în coadă; serverul nu l-a acceptat încă.', $res === 'sent' ? 'ok' : 'warn');
        }
        $q = $this->req->query;
        $where = ['1 = 1'];
        $params = [];
        if (isset(self::QUEUE_STATUSES[$q['status'] ?? ''])) {
            $where[] = 'status = :st';
            $params['st'] = $q['status'];
        }
        if (isset(self::CATEGORIES[$q['categorie'] ?? ''])) {
            $where[] = 'category = :cat';
            $params['cat'] = $q['categorie'];
        }
        if (in_array($q['tip'] ?? '', ['transactional', 'marketing'], true)) {
            $where[] = 'kind = :k';
            $params['k'] = $q['tip'];
        }
        $search = mb_substr(trim((string) ($q['q'] ?? '')), 0, 120);
        if ($search !== '') {
            $where[] = 'to_email LIKE :q';
            $params['q'] = '%' . addcslashes(mb_strtolower($search), '%_\\') . '%';
        }
        $w = implode(' AND ', $where);
        [$rows, $pg] = $this->paginate("SELECT COUNT(*) FROM {p}email_queue WHERE $w",
            "SELECT id, kind, category, campaign_id, contact_id, to_email, subject, template, status, attempts, next_attempt_at, last_error,
                    smtp_response, delivery_status, delivered_at, created_at, sent_at, body_html IS NOT NULL AS has_body
             FROM {p}email_queue WHERE $w ORDER BY id DESC", $params, 30);
        $summary = [];
        foreach ($db->all('SELECT status, COUNT(*) n FROM {p}email_queue GROUP BY status') as $s) {
            $summary[$s['status']] = (int) $s['n'];
        }
        return $this->view('admin/marketing/email_log', ['rows' => $rows, 'pg' => $pg, 'q' => $q, 'summary' => $summary,
            'webhook' => (string) $this->app->settings()->group('mail', 'webhook_token', '') !== ''], 'Jurnal e-mailuri', 'emaillog');
    }
}
