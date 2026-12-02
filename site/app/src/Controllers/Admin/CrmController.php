<?php
declare(strict_types=1);

namespace Radiant\Controllers\Admin;

use Radiant\Crm\Contacts;
use Radiant\Crm\CsvExport;
use Radiant\Db;
use Radiant\Http\Response;
use Radiant\Marketing\Consent;
use Radiant\Privacy;

/**
 * CRM: contacte, fișa contactului, solicitări, etape, rezultate de diagnostic, export CSV, export/ștergere date personale.
 * Vizualizare: crm.view. Modificări: crm.edit. Cifre financiare: crm.financial. Export: export. Etape: doar administrator.
 */
final class CrmController extends AdminController
{
    public const MARKETING = ['none' => 'Fără acord', 'pending' => 'Așteaptă confirmarea', 'subscribed' => 'Abonat (confirmat)', 'unsubscribed' => 'Dezabonat'];
    public const KINDS = ['open' => 'În lucru', 'won' => 'Câștigat', 'closed' => 'Închis / pierdut'];
    public const CONSENT_ACTIONS = ['requested' => 'cerere de abonare (e-mail de confirmare trimis)', 'confirmed' => 'abonare confirmată', 'withdrawn' => 'retras / dezabonat'];
    public const NOTE_KINDS = ['note' => 'Notă', 'system' => 'Sistem', 'stage' => 'Etapă', 'call' => 'Apel', 'meeting' => 'Întâlnire', 'email' => 'E-mail'];
    private const SORTS = [
        'activitate' => 'c.last_activity_at DESC, c.id DESC',
        'noi' => 'c.created_at DESC, c.id DESC',
        'nume' => 'c.name = \'\', c.name ASC, c.id ASC',
        'termen' => 'c.next_action_due IS NULL, c.next_action_due ASC, c.id ASC',
    ];

    // ---------------------------------------------------------------- liste

    public function index(): Response
    {
        $this->guard('crm.view');
        $f = $this->listFilters();
        [$where, $params] = $this->contactWhere($f);
        $sort = self::SORTS[$f['ordine']] ?? self::SORTS['activitate'];
        [$rows, $pg] = $this->paginate(
            'SELECT COUNT(*) FROM {p}contacts c WHERE ' . $where,
            'SELECT c.id, c.name, c.company, c.email, c.phone, c.source, c.marketing_status, c.next_action, c.next_action_due,
                c.last_activity_at, c.created_at, s.name stage_name, s.kind stage_kind, u.name owner_name
             FROM {p}contacts c LEFT JOIN {p}pipeline_stages s ON s.id = c.stage_id LEFT JOIN {p}users u ON u.id = c.owner_id
             WHERE ' . $where . ' ORDER BY ' . $sort,
            $params
        );
        return $this->view('admin/crm/index', [
            'rows' => $rows, 'pg' => $pg, 'f' => $f, 'stages' => $this->stageOptions(), 'owners' => $this->owners(),
            'sources' => $this->app->db()->all("SELECT DISTINCT source FROM {p}contacts WHERE source <> '' ORDER BY source"),
            'today' => $this->today(),
        ], 'Contacte', 'contacts');
    }

    public function requests(): Response
    {
        $this->guard('crm.view');
        $q = $this->req->query;
        $f = [
            'tip' => array_key_exists((string) ($q['tip'] ?? ''), Contacts::REQUEST_TYPES) ? (string) $q['tip'] : '',
            'stare' => array_key_exists((string) ($q['stare'] ?? ''), Contacts::REQUEST_STATUSES) ? (string) $q['stare'] : '',
            'q' => mb_substr(trim((string) ($q['q'] ?? '')), 0, 100),
        ];
        $where = ['1=1'];
        $params = [];
        if ($f['tip'] !== '') {
            $where[] = 'r.type = :t';
            $params['t'] = $f['tip'];
        }
        if ($f['stare'] !== '') {
            $where[] = 'r.status = :s';
            $params['s'] = $f['stare'];
        } else {
            $where[] = "r.status <> 'spam'";
        }
        if ($f['q'] !== '') {
            $where[] = '(c.name LIKE :q1 OR c.email_norm LIKE :q2 OR c.company LIKE :q3 OR r.subject LIKE :q4)';
            $like = '%' . $this->likeEscape(mb_strtolower($f['q'])) . '%';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
        }
        $w = implode(' AND ', $where);
        [$rows, $pg] = $this->paginate(
            'SELECT COUNT(*) FROM {p}requests r JOIN {p}contacts c ON c.id = r.contact_id WHERE ' . $w,
            'SELECT r.*, c.name, c.company, c.email FROM {p}requests r JOIN {p}contacts c ON c.id = r.contact_id WHERE ' . $w . ' ORDER BY r.created_at DESC, r.id DESC',
            $params
        );
        $counts = [];
        foreach ($this->app->db()->all('SELECT status, COUNT(*) n FROM {p}requests GROUP BY status') as $r) {
            $counts[$r['status']] = (int) $r['n'];
        }
        $keep = array_filter($f + ['pagina' => (string) $pg['page']], static fn($v) => $v !== '' && $v !== '1');
        $back = '/admin/solicitari' . ($keep ? '?' . http_build_query($keep) : '');
        return $this->view('admin/crm/requests', ['rows' => $rows, 'pg' => $pg, 'f' => $f, 'counts' => $counts, 'back' => $back], 'Solicitări', 'requests');
    }

    /** POST /admin/solicitari/{id}/stare */
    public function requestStatus(): Response
    {
        $u = $this->guard('crm.edit');
        $db = $this->app->db();
        $id = (int) $this->req->param('id');
        $r = $db->one('SELECT * FROM {p}requests WHERE id = :id', ['id' => $id]);
        if (!$r) {
            $this->notFound();
        }
        $status = $this->in('status', 20);
        $back = $this->safeBack('/admin/solicitari');
        if (!array_key_exists($status, Contacts::REQUEST_STATUSES)) {
            return $this->back($back, 'Starea aleasă nu există.', 'err');
        }
        if ($status !== $r['status']) {
            $db->update('requests', ['status' => $status], 'id = :id', ['id' => $id]);
            Contacts::note((int) $r['contact_id'], 'system', 'Solicitarea „' . (Contacts::REQUEST_TYPES[$r['type']] ?? $r['type']) . '” a trecut în starea: '
                . Contacts::REQUEST_STATUSES[$status] . '.', (int) $u['id']);
            $this->audit('request.status', 'request', (string) $id, ['from' => $r['status'], 'to' => $status]);
        }
        return $this->back($back, 'Starea solicitării a fost actualizată.');
    }

    // ---------------------------------------------------------------- creare

    public function create(): Response
    {
        $u = $this->guard('crm.edit');
        $values = ['name' => '', 'email' => '', 'phone' => '', 'company' => '', 'job_title' => '', 'industry' => '', 'company_size' => '', 'note' => ''];
        $errors = [];
        $existing = null;
        if ($this->req->isPost()) {
            foreach (['name' => 160, 'email' => 190, 'phone' => 40, 'company' => 160, 'job_title' => 120, 'industry' => 120, 'company_size' => 20] as $k => $max) {
                $values[$k] = $this->in($k, $max);
            }
            $values['note'] = $this->in('note', 5000);
            $errors = $this->validateDetails($values, null);
            if ($values['email'] !== '' && !isset($errors['email'])) {
                $existing = $this->app->db()->one('SELECT id, name FROM {p}contacts WHERE email_norm = :e', ['e' => Contacts::normEmail($values['email'])]);
                if ($existing) {
                    $errors['email'] = 'Există deja un contact cu această adresă.';
                }
            }
            if (!$errors) {
                $c = Contacts::upsert($values + ['source' => 'manual']);
                Contacts::addRequest((int) $c['id'], 'manual', ['subject' => 'Contact adăugat manual']);
                $this->app->db()->update('requests', ['status' => 'handled'], "contact_id = :c AND type = 'manual'", ['c' => $c['id']]);
                if ($values['note'] !== '') {
                    Contacts::note((int) $c['id'], 'note', $values['note'], (int) $u['id']);
                }
                $this->app->db()->update('contacts', ['owner_id' => $u['id']], 'id = :id AND owner_id IS NULL', ['id' => $c['id']]);
                $this->audit('contact.created', 'contact', (string) $c['id']);
                return $this->back('/admin/contacte/' . $c['id'], 'Contactul a fost adăugat.');
            }
        }
        return $this->view('admin/crm/create', ['values' => $values, 'errors' => $errors, 'existing' => $existing], 'Contact nou', 'contacts')
            ->withStatus($errors ? 422 : 200);
    }

    // ---------------------------------------------------------------- fișa contactului

    public function show(array $errors = [], array $values = []): Response
    {
        $this->guard('crm.view');
        $db = $this->app->db();
        $id = (int) $this->req->param('id');
        $c = $db->one('SELECT c.*, s.name stage_name, s.kind stage_kind, u.name owner_name FROM {p}contacts c
            LEFT JOIN {p}pipeline_stages s ON s.id = c.stage_id LEFT JOIN {p}users u ON u.id = c.owner_id WHERE c.id = :id', ['id' => $id]);
        if (!$c) {
            $this->notFound();
        }
        $requests = $db->all('SELECT * FROM {p}requests WHERE contact_id = :id ORDER BY created_at DESC, id DESC', ['id' => $id]);
        $consents = $db->all('SELECT c.*, t.version text_version FROM {p}consents c LEFT JOIN {p}consent_texts t ON t.id = c.text_id
            WHERE c.contact_id = :id ORDER BY c.created_at DESC, c.id DESC', ['id' => $id]);
        $emails = $this->can('email.log') || $this->can('crm.view')
            ? $db->all('SELECT id, category, kind, subject, status, delivery_status, created_at, sent_at, last_error FROM {p}email_queue
                WHERE contact_id = :id ORDER BY created_at DESC, id DESC LIMIT 100', ['id' => $id]) : [];
        $notes = $db->all('SELECT n.*, u.name user_name FROM {p}contact_notes n LEFT JOIN {p}users u ON u.id = n.user_id
            WHERE n.contact_id = :id ORDER BY n.created_at DESC, n.id DESC', ['id' => $id]);
        $results = $db->all('SELECT id, version_id, created_at FROM {p}diagnostic_results WHERE contact_id = :id ORDER BY created_at DESC', ['id' => $id]);
        $lists = $db->all('SELECT l.name, m.added_at FROM {p}list_members m JOIN {p}lists l ON l.id = m.list_id WHERE m.contact_id = :id ORDER BY l.name', ['id' => $id]);

        $timeline = [];
        foreach ($notes as $n) {
            $timeline[] = ['t' => $n['created_at'], 'k' => $n['kind'], 'title' => (self::NOTE_KINDS[$n['kind']] ?? 'Notă') . ($n['user_name'] ? ' · ' . $n['user_name'] : ''),
                'body' => $n['body'], 'sys' => in_array($n['kind'], ['system', 'stage'], true)];
        }
        foreach ($consents as $k) {
            $timeline[] = ['t' => $k['created_at'], 'k' => 'consent', 'sys' => true,
                'title' => 'Consimțământ: ' . (self::CONSENT_ACTIONS[$k['action']] ?? $k['action']), 'body' => $k['source'] . ($k['text_version'] ? ' (text v' . $k['text_version'] . ')' : '')];
        }
        foreach ($emails as $m) {
            $timeline[] = ['t' => $m['created_at'], 'k' => 'email', 'sys' => true, 'title' => 'E-mail: ' . $m['subject'],
                'body' => self::emailStatus($m)];
        }
        usort($timeline, static fn($a, $b) => strcmp($b['t'], $a['t']));

        return $this->view('admin/crm/show', [
            'c' => $c, 'requests' => $requests, 'consents' => $consents, 'emails' => $emails, 'results' => $results, 'lists' => $lists,
            'timeline' => $timeline, 'stages' => $this->stageOptions(true), 'owners' => $this->owners(), 'errors' => $errors,
            'values' => $values + $c, 'today' => $this->today(), 'suppressed' => !empty($c['email']) && Consent::isSuppressed((string) $c['email']),
            'interests' => array_map(static fn($i) => Contacts::INTERESTS[$i] ?? $i, json_dec($c['interests'], [])),
        ], trim($c['name']) !== '' ? $c['name'] : ($c['email'] ?: 'Contact #' . $c['id']), 'contacts')->withStatus($errors ? 422 : 200);
    }

    public function update(): Response
    {
        $u = $this->guard('crm.edit');
        $db = $this->app->db();
        $id = (int) $this->req->param('id');
        $c = $db->one('SELECT * FROM {p}contacts WHERE id = :id', ['id' => $id]);
        if (!$c) {
            $this->notFound();
        }
        $path = '/admin/contacte/' . $id;
        $action = $this->in('action', 20);
        $now = now_utc();

        if ($action === 'details') {
            $v = [];
            foreach (['name' => 160, 'email' => 190, 'phone' => 40, 'company' => 160, 'job_title' => 120, 'industry' => 120, 'company_size' => 20] as $k => $max) {
                $v[$k] = $this->in($k, $max);
            }
            $errors = $this->validateDetails($v, $id);
            if ($errors) {
                return $this->show($errors, $v);
            }
            $email = $v['email'] !== '' ? Contacts::normEmail($v['email']) : null;
            $data = $v;
            $data['email'] = $email;
            $data['email_norm'] = $email;
            $data['phone'] = $v['phone'] !== '' ? Contacts::normPhone($v['phone']) : null;
            $data['updated_at'] = $now;
            $changed = array_keys(array_filter($data, static fn($val, $k) => !in_array($k, ['updated_at', 'email_norm'], true) && (string) ($c[$k] ?? '') !== (string) $val, ARRAY_FILTER_USE_BOTH));
            if ($email !== $c['email_norm'] && $c['marketing_status'] !== 'none') {
                // Acordul de marketing a fost dat pentru adresa veche: nu se transferă.
                if ($c['marketing_status'] === 'subscribed' || $c['marketing_status'] === 'pending') {
                    $data['marketing_status'] = 'none';
                    Contacts::note($id, 'system', 'Adresa de e-mail a fost schimbată; acordul de marketing pentru adresa veche nu se transferă.', (int) $u['id']);
                }
            }
            $db->update('contacts', $data, 'id = :id', ['id' => $id]);
            $this->audit('contact.updated', 'contact', (string) $id, ['fields' => $changed]);
            return $this->back($path, $changed ? 'Datele contactului au fost salvate.' : 'Nicio modificare de salvat.', $changed ? 'ok' : 'info');
        }

        if ($action === 'pipeline') {
            $stage = $this->req->int('stage_id');
            $owner = $this->req->int('owner_id');
            $next = $this->in('next_action', 255);
            $due = $this->in('next_action_due', 10);
            $errors = [];
            $stageRow = $db->one('SELECT * FROM {p}pipeline_stages WHERE id = :id', ['id' => $stage]);
            if (!$stageRow) {
                $errors['stage_id'] = 'Alege o etapă.';
            }
            if ($owner && !isset($this->owners()[$owner])) {
                $errors['owner_id'] = 'Responsabilul ales nu are acces la CRM.';
            }
            if ($due !== '' && (!preg_match('~^\d{4}-\d{2}-\d{2}$~', $due) || !checkdate((int) substr($due, 5, 2), (int) substr($due, 8, 2), (int) substr($due, 0, 4)))) {
                $errors['next_action_due'] = 'Data nu este validă.';
            }
            if ($due !== '' && $next === '') {
                $errors['next_action'] = 'Scrie ce urmează să faci până la data aleasă.';
            }
            if ($errors) {
                return $this->show($errors, ['stage_id' => $stage, 'owner_id' => $owner, 'next_action' => $next, 'next_action_due' => $due]);
            }
            $data = ['stage_id' => $stage, 'owner_id' => $owner ?: null, 'next_action' => $next, 'next_action_due' => $due !== '' ? $due : null,
                'updated_at' => $now, 'last_activity_at' => $now];
            $db->update('contacts', $data, 'id = :id', ['id' => $id]);
            if ((int) $c['stage_id'] !== $stage) {
                $old = $c['stage_id'] ? (string) $db->value('SELECT name FROM {p}pipeline_stages WHERE id = :id', ['id' => $c['stage_id']]) : '—';
                Contacts::note($id, 'stage', 'Etapa: ' . $old . ' → ' . $stageRow['name'], (int) $u['id']);
            }
            if ((int) $c['owner_id'] !== $owner) {
                Contacts::note($id, 'system', 'Responsabil: ' . ($owner ? $this->owners()[$owner] : 'nealocat'), (int) $u['id']);
            }
            $this->audit('contact.pipeline', 'contact', (string) $id, ['stage' => $stage, 'owner' => $owner ?: null, 'due' => $due ?: null]);
            return $this->back($path, 'Etapa și următorul pas au fost salvate.');
        }

        if ($action === 'note') {
            $body = $this->in('body', 5000);
            $kind = $this->in('kind', 20);
            if (!in_array($kind, ['note', 'call', 'meeting', 'email'], true)) {
                $kind = 'note';
            }
            if (mb_strlen($body) < 2) {
                return $this->show(['body' => 'Scrie textul notei.'], ['body' => $body]);
            }
            Contacts::note($id, $kind, $body, (int) $u['id']);
            $db->update('contacts', ['last_activity_at' => $now, 'updated_at' => $now], 'id = :id', ['id' => $id]);
            $this->audit('contact.note', 'contact', (string) $id, ['kind' => $kind]);
            return $this->back($path . '#istoric', 'Nota a fost adăugată.');
        }

        if ($action === 'withdraw') {
            if ($c['marketing_status'] === 'unsubscribed') {
                return $this->back($path, 'Contactul este deja dezabonat.', 'info');
            }
            $reason = $this->in('reason', 120);
            Consent::withdraw($id, 'administrare: ' . ($reason !== '' ? $reason : 'cerere transmisă echipei'), false);
            $this->audit('contact.marketing_withdrawn', 'contact', (string) $id);
            return $this->back($path, 'Dezabonarea a fost înregistrată. Adresa nu va mai primi materiale.');
        }

        if ($action === 'optin') {
            // Nu abonează: trimite doar e-mailul de confirmare (dublă confirmare). Persoana decide.
            if (empty($c['email'])) {
                return $this->back($path, 'Contactul nu are adresă de e-mail.', 'err');
            }
            if ($c['marketing_status'] === 'subscribed') {
                return $this->back($path, 'Contactul este deja abonat.', 'info');
            }
            if (Consent::isSuppressed((string) $c['email'])) {
                return $this->back($path, 'Adresa s-a dezabonat anterior. Nu trimitem o nouă invitație din administrare; persoana se poate reabona singură de pe site.', 'err');
            }
            if ($this->req->str('confirm_asked', 1) !== '1') {
                return $this->back($path, 'Bifează că persoana a cerut explicit să primească materialele.', 'err');
            }
            Consent::request($c, 'administrare: la cererea persoanei');
            $this->audit('contact.optin_sent', 'contact', (string) $id);
            return $this->back($path, 'Am trimis e-mailul de confirmare. Contactul devine abonat doar după ce confirmă din e-mail.');
        }

        return $this->back($path, 'Operațiune necunoscută.', 'err');
    }

    // ---------------------------------------------------------------- diagnostic

    public function diagnostic(): Response
    {
        $this->guard('crm.view');
        $db = $this->app->db();
        $id = (int) $this->req->param('id');
        $r = $db->one('SELECT d.*, v.version FROM {p}diagnostic_results d LEFT JOIN {p}diagnostic_versions v ON v.id = d.version_id WHERE d.id = :id', ['id' => $id]);
        if (!$r) {
            $this->notFound();
        }
        $c = $r['contact_id'] ? $db->one('SELECT id, name, email, company FROM {p}contacts WHERE id = :id', ['id' => $r['contact_id']]) : null;
        $answers = json_dec($r['answers'], []);
        $result = json_dec($r['result'], []);
        $fin = $this->can('crm.financial');
        if (!$fin) {
            unset($answers['finance'], $result['finance']);
        } else {
            $this->audit('diagnostic.financial_viewed', 'diagnostic_result', (string) $id);
        }
        return $this->view('admin/crm/diagnostic', ['r' => $r, 'c' => $c, 'answers' => $answers, 'result' => $result, 'fin' => $fin,
            'financeIncluded' => !empty($answers['finance_included'])], 'Rezultat diagnostic #' . $id, 'contacts');
    }

    // ---------------------------------------------------------------- etape

    public function stages(): Response
    {
        $this->guard('crm.stages');
        $db = $this->app->db();
        $errors = [];
        if ($this->req->isPost()) {
            $action = $this->in('action', 20);
            if ($action === 'add') {
                $name = $this->in('name', 60);
                $kind = array_key_exists($this->in('kind', 10), self::KINDS) ? $this->in('kind', 10) : 'open';
                if (mb_strlen($name) < 2) {
                    $errors['name'] = 'Scrie numele etapei.';
                } else {
                    $sort = (int) $db->value('SELECT COALESCE(MAX(sort), 0) + 10 FROM {p}pipeline_stages');
                    $nid = $db->insert('pipeline_stages', ['name' => $name, 'kind' => $kind, 'sort' => $sort, 'active' => 1]);
                    $this->audit('stage.created', 'stage', (string) $nid, ['name' => $name]);
                    return $this->back('/admin/etape', 'Etapa „' . $name . '” a fost adăugată.');
                }
            } elseif ($action === 'save') {
                $names = $this->req->arr('name');
                $kinds = $this->req->arr('kind');
                $sorts = $this->req->arr('sort');
                $active = $this->req->arr('active');
                $existing = $db->all('SELECT * FROM {p}pipeline_stages');
                $activeOpen = 0;
                foreach ($existing as $s) {
                    $k = (string) ($kinds[$s['id']] ?? $s['kind']);
                    if (!empty($active[$s['id']]) && $k === 'open') {
                        $activeOpen++;
                    }
                    $n = trim((string) ($names[$s['id']] ?? ''));
                    if (mb_strlen($n) < 2) {
                        $errors['name_' . $s['id']] = 'Numele etapei nu poate fi gol.';
                    }
                }
                if ($activeOpen === 0) {
                    $errors['general'] = 'Trebuie să rămână cel puțin o etapă activă de tip „În lucru”: acolo intră solicitările noi.';
                }
                if (!$errors) {
                    $db->tx(function (Db $db) use ($existing, $names, $kinds, $sorts, $active) {
                        foreach ($existing as $s) {
                            $k = (string) ($kinds[$s['id']] ?? $s['kind']);
                            $db->update('pipeline_stages', [
                                'name' => mb_substr(ro_norm(trim((string) $names[$s['id']])), 0, 60),
                                'kind' => array_key_exists($k, self::KINDS) ? $k : 'open',
                                'sort' => max(0, min(9999, (int) ($sorts[$s['id']] ?? $s['sort']))),
                                'active' => empty($active[$s['id']]) ? 0 : 1,
                            ], 'id = :id', ['id' => $s['id']]);
                        }
                    });
                    $this->audit('stages.updated', 'stage', null);
                    return $this->back('/admin/etape', 'Etapele au fost salvate.');
                }
            } elseif ($action === 'move') {
                $sid = $this->req->int('id');
                $dir = $this->in('dir', 4) === 'up' ? -1 : 1;
                $list = $db->all('SELECT id FROM {p}pipeline_stages ORDER BY sort ASC, id ASC');
                $ids = array_map('intval', array_column($list, 'id'));
                $pos = array_search($sid, $ids, true);
                if ($pos !== false && isset($ids[$pos + $dir])) {
                    [$ids[$pos], $ids[$pos + $dir]] = [$ids[$pos + $dir], $ids[$pos]];
                    $db->tx(function (Db $db) use ($ids) {
                        foreach ($ids as $i => $x) {
                            $db->update('pipeline_stages', ['sort' => ($i + 1) * 10], 'id = :id', ['id' => $x]);
                        }
                    });
                    $this->audit('stages.reordered', 'stage', (string) $sid);
                }
                return $this->back('/admin/etape');
            } elseif ($action === 'delete') {
                $sid = $this->req->int('id');
                $used = (int) $db->value('SELECT COUNT(*) FROM {p}contacts WHERE stage_id = :id', ['id' => $sid]);
                if ($used > 0) {
                    return $this->back('/admin/etape', 'Etapa are ' . $used . ' contacte și nu poate fi ștearsă. Mută contactele sau dezactiveaz-o.', 'err');
                }
                $s = $db->one('SELECT * FROM {p}pipeline_stages WHERE id = :id', ['id' => $sid]);
                if ($s) {
                    $otherOpen = (int) $db->value("SELECT COUNT(*) FROM {p}pipeline_stages WHERE active = 1 AND kind = 'open' AND id <> :id", ['id' => $sid]);
                    if ($otherOpen === 0) {
                        return $this->back('/admin/etape', 'Nu poți șterge ultima etapă activă de tip „În lucru”.', 'err');
                    }
                    $db->delete('pipeline_stages', 'id = :id', ['id' => $sid]);
                    $this->audit('stage.deleted', 'stage', (string) $sid, ['name' => $s['name']]);
                }
                return $this->back('/admin/etape', 'Etapa a fost ștearsă.');
            }
        }
        $rows = $db->all('SELECT s.*, (SELECT COUNT(*) FROM {p}contacts c WHERE c.stage_id = s.id) used FROM {p}pipeline_stages s ORDER BY s.sort ASC, s.id ASC');
        return $this->view('admin/crm/stages', ['rows' => $rows, 'errors' => $errors, 'values' => $this->req->post], 'Etape CRM', 'contacts')
            ->withStatus($errors ? 422 : 200);
    }

    // ---------------------------------------------------------------- export

    public function exportForm(): Response
    {
        $this->guard('export');
        return $this->view('admin/crm/export', [
            'columns' => CsvExport::columns($this->can('crm.financial')), 'stages' => $this->stageOptions(), 'owners' => $this->owners(),
            'fin' => $this->can('crm.financial'), 'f' => $this->listFilters(), 'total' => (int) $this->app->db()->value('SELECT COUNT(*) FROM {p}contacts'),
        ], 'Export contacte', 'contacts');
    }

    public function exportCsv(): Response
    {
        $this->guard('export');
        $fin = $this->can('crm.financial');
        $all = CsvExport::columns($fin);
        $cols = array_values(array_intersect(array_map('strval', $this->req->arr('cols')), array_keys($all)));
        if (!$cols) {
            return $this->back('/admin/export', 'Alege cel puțin o coloană.', 'err');
        }
        $f = $this->listFilters($this->req->post);
        [$where, $params] = $this->contactWhere($f);
        $rows = $this->app->db()->all('SELECT c.*, s.name stage_name, u.name owner_name FROM {p}contacts c
            LEFT JOIN {p}pipeline_stages s ON s.id = c.stage_id LEFT JOIN {p}users u ON u.id = c.owner_id
            WHERE ' . $where . ' ORDER BY c.id ASC LIMIT 50000', $params);
        $csv = CsvExport::build($rows, $cols, $all);
        $this->audit('export.csv', 'contact', null, ['rows' => count($rows), 'columns' => $cols,
            'filters' => array_filter($f, static fn($v) => $v !== '' && $v !== 'activitate')]);
        return $this->download($csv, 'contacte-' . (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Bucharest')))->format('Y-m-d-Hi') . '.csv', 'text/csv; charset=utf-8');
    }

    // ---------------------------------------------------------------- date personale

    public function exportPerson(): Response
    {
        $this->guard('crm.edit');
        $id = (int) $this->req->param('id');
        $data = Privacy::export($id);
        if (!$data) {
            $this->notFound();
        }
        if (!$this->can('crm.financial')) {
            foreach ($data['rezultate_diagnostic'] as &$r) {
                unset($r['answers']['finance'], $r['result']['finance']);
                $r['nota'] = 'Cifrele financiare au fost omise: exportul a fost generat de un utilizator fără permisiunea financiară.';
            }
            unset($r);
        }
        $this->audit('privacy.export', 'contact', (string) $id);
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
        return $this->download($json, 'date-personale-contact-' . $id . '.json', 'application/json; charset=utf-8');
    }

    public function erase(): Response
    {
        $this->guard('crm.edit');
        $id = (int) $this->req->param('id');
        $c = $this->app->db()->one('SELECT id, name, email FROM {p}contacts WHERE id = :id', ['id' => $id]);
        if (!$c) {
            $this->notFound();
        }
        $word = mb_strtoupper(trim($this->in('confirm_word', 20)));
        if ($word !== 'ȘTERGE' && $word !== 'STERGE') {
            return $this->show(['confirm_word' => 'Scrie cuvântul ȘTERGE pentru a confirma.'], []);
        }
        $reason = $this->in('reason', 120);
        Privacy::erase($id, $reason !== '' ? $reason : 'cerere de ștergere');
        return $this->back('/admin/contacte', 'Datele contactului au fost șterse definitiv. Dacă persoana se dezabonase, am păstrat doar o amprentă a adresei, ca să nu mai primească materiale.');
    }

    // ---------------------------------------------------------------- ajutoare

    /** @return array<string,string> */
    private function listFilters(?array $src = null): array
    {
        $q = $src ?? $this->req->query;
        $s = static fn(string $k, int $max = 60): string => mb_substr(trim((string) (is_string($q[$k] ?? null) ? $q[$k] : '')), 0, $max);
        $f = [
            'q' => $s('q', 100), 'etapa' => $s('etapa', 10), 'responsabil' => $s('responsabil', 10), 'sursa' => $s('sursa', 60),
            'tip' => $s('tip', 30), 'marketing' => $s('marketing', 20), 'termen' => $s('termen', 12), 'ordine' => $s('ordine', 12),
            'de_la' => $s('de_la', 10), 'pana_la' => $s('pana_la', 10),
        ];
        if (!array_key_exists($f['tip'], Contacts::REQUEST_TYPES)) {
            $f['tip'] = '';
        }
        if (!array_key_exists($f['marketing'], self::MARKETING)) {
            $f['marketing'] = '';
        }
        if (!in_array($f['termen'], ['intarziat', 'saptamana', 'fara'], true)) {
            $f['termen'] = '';
        }
        if (!isset(self::SORTS[$f['ordine']])) {
            $f['ordine'] = 'activitate';
        }
        foreach (['de_la', 'pana_la'] as $k) {
            if ($f[$k] !== '' && !preg_match('~^\d{4}-\d{2}-\d{2}$~', $f[$k])) {
                $f[$k] = '';
            }
        }
        return $f;
    }

    /** @return array{0: string, 1: array} */
    private function contactWhere(array $f): array
    {
        $w = ['1=1'];
        $p = [];
        if ($f['q'] !== '') {
            $like = '%' . $this->likeEscape(mb_strtolower($f['q'])) . '%';
            $phone = Contacts::normPhone($f['q']);
            $w[] = '(c.name LIKE :q1 OR c.email_norm LIKE :q2 OR c.company LIKE :q3' . (strlen($phone) >= 4 ? ' OR c.phone LIKE :q4' : '') . ')';
            $p += ['q1' => $like, 'q2' => $like, 'q3' => $like];
            if (strlen($phone) >= 4) {
                $p['q4'] = '%' . $this->likeEscape($phone) . '%';
            }
        }
        if (ctype_digit($f['etapa'])) {
            $w[] = 'c.stage_id = :st';
            $p['st'] = (int) $f['etapa'];
        }
        if ($f['responsabil'] === 'niciunul') {
            $w[] = 'c.owner_id IS NULL';
        } elseif (ctype_digit($f['responsabil'])) {
            $w[] = 'c.owner_id = :ow';
            $p['ow'] = (int) $f['responsabil'];
        }
        if ($f['sursa'] !== '') {
            $w[] = 'c.source = :src';
            $p['src'] = $f['sursa'];
        }
        if ($f['tip'] !== '') {
            $w[] = 'EXISTS (SELECT 1 FROM {p}requests r WHERE r.contact_id = c.id AND r.type = :rt)';
            $p['rt'] = $f['tip'];
        }
        if ($f['marketing'] !== '') {
            $w[] = 'c.marketing_status = :ms';
            $p['ms'] = $f['marketing'];
        }
        $today = $this->today();
        if ($f['termen'] === 'intarziat') {
            $w[] = 'c.next_action_due < :td';
            $p['td'] = $today;
        } elseif ($f['termen'] === 'saptamana') {
            $w[] = 'c.next_action_due BETWEEN :td AND :tw';
            $p['td'] = $today;
            $p['tw'] = (new \DateTimeImmutable($today))->modify('+7 days')->format('Y-m-d');
        } elseif ($f['termen'] === 'fara') {
            $w[] = "(c.next_action = '' OR c.next_action_due IS NULL)";
        }
        if ($f['de_la'] !== '') {
            $w[] = 'c.created_at >= :df';
            $p['df'] = local_to_utc($f['de_la'] . ' 00:00') ?? $f['de_la'] . ' 00:00:00';
        }
        if ($f['pana_la'] !== '') {
            $w[] = 'c.created_at <= :dt';
            $p['dt'] = local_to_utc($f['pana_la'] . ' 23:59') ?? $f['pana_la'] . ' 23:59:59';
        }
        return [implode(' AND ', $w), $p];
    }

    private function validateDetails(array $v, ?int $id): array
    {
        $errors = [];
        if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Adresa de e-mail nu pare corectă.';
        }
        if ($v['phone'] !== '' && strlen(Contacts::normPhone($v['phone'])) < 6) {
            $errors['phone'] = 'Numărul de telefon este prea scurt.';
        }
        if ($v['name'] === '' && $v['email'] === '' && $v['phone'] === '') {
            $errors['name'] = 'Completează cel puțin numele, e-mailul sau telefonul.';
        }
        if ($v['company_size'] !== '' && !array_key_exists($v['company_size'], Contacts::SIZES)) {
            $errors['company_size'] = 'Alege o variantă din listă.';
        }
        if ($id !== null && $v['email'] !== '' && !isset($errors['email'])) {
            $dup = $this->app->db()->value('SELECT id FROM {p}contacts WHERE email_norm = :e AND id <> :id', ['e' => Contacts::normEmail($v['email']), 'id' => $id]);
            if ($dup) {
                $errors['email'] = 'Adresa aparține altui contact (#' . (int) $dup . ').';
            }
        }
        return $errors;
    }

    /** @return array<int,string> etape (active implicit) */
    private function stageOptions(bool $includeInactive = false): array
    {
        $out = [];
        foreach ($this->app->db()->all('SELECT id, name, active FROM {p}pipeline_stages' . ($includeInactive ? '' : ' WHERE active = 1') . ' ORDER BY sort, id') as $s) {
            $out[(int) $s['id']] = $s['name'] . ((int) $s['active'] ? '' : ' (inactivă)');
        }
        return $out;
    }

    /** @return array<int,string> utilizatori activi care pot lucra în CRM */
    private function owners(): array
    {
        $out = [];
        foreach ($this->app->db()->all("SELECT id, name FROM {p}users WHERE active = 1 AND role IN ('admin','sales') ORDER BY name") as $u) {
            $out[(int) $u['id']] = $u['name'];
        }
        return $out;
    }

    private function today(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Bucharest')))->format('Y-m-d');
    }

    private function likeEscape(string $s): string
    {
        return addcslashes($s, '\\%_');
    }

    private function safeBack(string $default): string
    {
        $b = (string) ($this->req->post['back'] ?? '');
        return preg_match('~^/admin/[A-Za-z0-9/_\-?=&%.+#]*$~', $b) && !str_contains($b, '//') ? $b : $default;
    }

    public static function emailStatus(array $m): string
    {
        $s = ['queued' => 'în coadă', 'sending' => 'se trimite', 'sent' => 'acceptat de serverul de e-mail', 'failed' => 'eșuat',
            'skipped' => 'netrimis', 'cancelled' => 'anulat'][$m['status']] ?? $m['status'];
        if (!empty($m['delivery_status'])) {
            $s .= ' · livrare: ' . (['delivered' => 'livrat', 'bounced' => 'respins', 'complained' => 'marcat ca spam', 'deferred' => 'amânat'][$m['delivery_status']] ?? $m['delivery_status']);
        }
        if (in_array($m['status'], ['failed', 'skipped'], true) && !empty($m['last_error'])) {
            $s .= ' (' . $m['last_error'] . ')';
        }
        return $s;
    }
}
