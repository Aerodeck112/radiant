<?php
declare(strict_types=1);

namespace Radiant\Controllers;

use Radiant\Audit;
use Radiant\Content\Pages;
use Radiant\Content\Site;
use Radiant\Crm\Contacts;
use Radiant\Diagnostic\Engine;
use Radiant\Diagnostic\Versions;
use Radiant\Http\Response;
use Radiant\Mail\Mailer;
use Radiant\Marketing\Consent;
use Radiant\Security\Auth;
use Radiant\Security\FormGuard;
use Radiant\Security\RateLimiter;
use Radiant\View;

/**
 * Radarul Radiant. Răspunsurile nu se salvează pe server până când persoana alege
 * „Trimite-mi raportul” sau „Vreau să discut rezultatul”. Rezultatul se calculează fără stocare.
 * Valorile financiare nu ajung în URL-uri, jurnale sau instrumente de analiză.
 */
final class DiagnosticController extends Controller
{
    private function version(): ?array
    {
        $preview = (int) ($this->req->query['versiune'] ?? $this->req->post['versiune'] ?? 0);
        $v = $preview > 0 && Auth::can('diagnostic.edit') ? Versions::find($preview) : Versions::published();
        if ($v) {
            $v['def'] = Engine::localize($v['def']); // textele în limba paginii (engleză sub /en/radar)
        }
        return $v;
    }

    public function show(): Response
    {
        $v = $this->version();
        if (!$v) {
            return Response::html(View::render('public/error', ['code' => 503, 'message' => t('Diagnosticul nu este disponibil momentan.')]), 503);
        }
        $p = Pages::system('radar');
        $choice = $this->req->str('alegere', 20);
        return $this->page('public/radar', [
            'p' => $p, 'v' => $v, 'def' => $v['def'], 'first' => in_array($choice, Engine::FIRST_CHOICES, true) ? $choice : '',
            'values' => [], 'errors' => [], 'nav' => '/radar', 'preview' => $v['status'] !== 'published',
        ], [
            'title' => (($p['c']['seo_title'] ?? '') ?: t('Radarul Radiant: diagnostic de business în două minute')) . Site::titleSuffix(),
            'description' => $p['c']['seo_description'] ?? '', 'canonical' => '/radar',
            'robots' => $v['status'] !== 'published' ? 'noindex, nofollow' : 'index, follow',
        ]);
    }

    /** Contor anonim: diagnostic început (fără răspunsuri, fără date personale). */
    public function event(): Response
    {
        $ip = client_ip();
        if (RateLimiter::tooMany('dx_event', $ip, 40, 3600) || FormGuard::check('radar', $this->req->post, false) !== null) {
            return Response::json(['ok' => false], 429);
        }
        RateLimiter::hit('dx_event', $ip);
        $v = $this->version();
        if ($v && $v['status'] === 'published' && $this->req->str('event', 20) === 'started') {
            $first = $this->req->str('first_choice', 20);
            $this->app->db()->insert('diagnostic_events', ['version_id' => $v['id'], 'event' => 'started',
                'first_choice' => in_array($first, Engine::FIRST_CHOICES, true) ? $first : null, 'created_at' => now_utc()]);
        }
        return Response::json(['ok' => true]);
    }

    /** Calculează rezultatul. Nu salvează răspunsurile. */
    public function result(): Response
    {
        $v = $this->version();
        if (!$v) {
            return $this->show();
        }
        $ip = client_ip();
        if (RateLimiter::tooMany('dx_result', $ip, 30, 3600)) {
            return $this->fail(t('Ai calculat rezultatul de multe ori într-un timp scurt. Încearcă din nou mai târziu.'), 429);
        }
        RateLimiter::hit('dx_result', $ip);
        $raw = $this->rawAnswers();
        $norm = Engine::normalize($v['def'], $raw);
        if ($norm['errors']) {
            if ($this->req->wantsJson()) {
                return Response::json(['ok' => false, 'errors' => $norm['errors']], 422);
            }
            return $this->page('public/radar', ['p' => Pages::system('radar'), 'v' => $v, 'def' => $v['def'], 'first' => $raw['first_choice'] ?? '',
                'values' => $raw, 'errors' => $norm['errors'], 'nav' => '/radar', 'preview' => $v['status'] !== 'published'],
                ['title' => t('Radarul Radiant') . Site::titleSuffix(), 'robots' => 'noindex, nofollow', 'canonical' => '/radar']);
        }
        $result = Engine::evaluate($v['def'], $norm['answers']);
        if ($v['status'] === 'published') {
            $this->app->db()->insert('diagnostic_events', ['version_id' => $v['id'], 'event' => 'completed',
                'first_choice' => $norm['answers']['context']['first_choice'] ?: null, 'created_at' => now_utc()]);
        }
        $html = View::partial('public/radar_result', ['result' => $result, 'raw' => $raw, 'v' => $v, 'notice' => '', 'errors' => []]);
        if ($this->req->wantsJson()) {
            return Response::json(['ok' => true, 'html' => $html]);
        }
        return $this->page('public/radar_result_page', ['html' => $html, 'nav' => '/radar'],
            ['title' => t('Rezultatul tău · Radarul Radiant') . Site::titleSuffix(), 'robots' => 'noindex, nofollow', 'canonical' => '/radar']);
    }

    public function report(): Response
    {
        return $this->act('report');
    }

    public function discuss(): Response
    {
        return $this->act('discuss');
    }

    /** Salvarea rezultatului apare DOAR aici, la cererea explicită a persoanei. */
    private function act(string $kind): Response
    {
        $v = $this->version();
        if (!$v || $v['status'] !== 'published') {
            return $this->fail(t('Previzualizarea nu salvează date. Publică versiunea pentru a testa trimiterea.'), 400);
        }
        $ip = client_ip();
        if (RateLimiter::tooMany('dx_act', $ip, 6, 600)) {
            return $this->fail(t('Ai trimis mai multe cereri într-un timp scurt. Încearcă din nou peste câteva minute.'), 429);
        }
        $g = FormGuard::check('radar', $this->req->post, false);
        if ($g !== null) {
            return $this->fail($g === 'spam' ? t('Cererea nu a putut fi procesată.') : t($g), 400);
        }
        RateLimiter::hit('dx_act', $ip);
        $raw = json_dec((string) ($this->req->post['raw'] ?? ''), []);
        if (!is_array($raw)) {
            $raw = [];
        }
        $includeFinance = $this->req->bool('include_finance');
        if (!$includeFinance) {
            foreach (['rev', 'prof', 'emp'] as $k) {
                $raw[$k . '_mode'] = 'omit';
                unset($raw[$k . '_exact'], $raw[$k . '_range']);
            }
        }
        $norm = Engine::normalize($v['def'], $raw);
        if ($norm['errors']) {
            return $this->fail(t('Răspunsurile diagnosticului lipsesc sau sunt incomplete. Reia diagnosticul.'), 422);
        }
        $result = Engine::evaluate($v['def'], $norm['answers']);
        $errors = [];
        $name = $this->req->str('name', 160);
        $email = $this->req->str('email', 190);
        $phone = $this->req->str('phone', 40);
        $method = $this->req->str('method', 10) === 'telefon' ? 'telefon' : 'email';
        $note = $this->req->str('note', 2000);
        $marketing = $this->req->bool('marketing');
        if ($kind === 'report') {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = t('Scrie o adresă de e-mail validă pentru a primi raportul.');
            }
        } else {
            if (mb_strlen($name) < 2) {
                $errors['name'] = t('Scrie numele tău.');
            }
            if ($method === 'telefon' && mb_strlen(Contacts::normPhone($phone)) < 8) {
                $errors['phone'] = t('Ai ales să fii sunat. Scrie un număr de telefon complet.');
            }
            if ($method === 'email' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = t('Scrie o adresă de e-mail validă.');
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = t('Adresa de e-mail nu pare corectă.');
            }
        }
        if ($errors) {
            $html = View::partial('public/radar_result', ['result' => $result, 'raw' => $raw, 'v' => $v, 'notice' => '', 'errors' => $errors, 'open' => $kind,
                'old' => compact('name', 'email', 'phone', 'method', 'note', 'marketing', 'includeFinance')]);
            return $this->respond($html, 422);
        }
        $ctx = $norm['answers']['context'];
        $contact = Contacts::upsert([
            'email' => $email, 'phone' => $phone, 'name' => $name, 'source' => 'diagnostic',
            'industry' => $ctx['industry'], 'job_title' => Engine::ROLES[$ctx['role']] ?? '',
            'company_size' => Contacts::sizeFromEmployees($norm['answers']['finance']['employees']), 'interests' => ['diagnostic'],
            'lang' => \Radiant\Lang::current(),
        ]);
        $resultId = $this->app->db()->insert('diagnostic_results', [
            'version_id' => $v['id'], 'contact_id' => $contact['id'],
            'answers' => json_enc($norm['answers'] + ['finance_included' => $includeFinance]),
            'result' => json_enc($result + ['version' => (int) $v['version']]), 'created_at' => now_utc(),
        ]);
        if ($kind === 'report') {
            $rid = Contacts::addRequest((int) $contact['id'], 'diagnostic_report', ['subject' => 'Raport Radarul Radiant',
                'diagnostic_result_id' => $resultId, 'source_page' => '/radar', 'data' => ['finance_included' => $includeFinance]]);
            $this->app->db()->update('requests', ['status' => 'handled'], 'id = :id', ['id' => $rid]);
            Mailer::queueAndTry(['kind' => 'transactional', 'category' => 'report', 'contact_id' => $contact['id'], 'to_email' => $email,
                'to_name' => $name, 'subject' => t('Raportul tău: Radarul Radiant'), 'template' => 'report', 'ref_id' => $resultId]);
            $notice = t('Raportul a fost trimis la {email}. Dacă nu îl găsești în câteva minute, verifică și dosarul de spam.', ['{email}' => $email]);
        } else {
            $rid = Contacts::addRequest((int) $contact['id'], 'diagnostic_discussion', ['subject' => 'Discuție despre rezultatul Radarului',
                'message' => $note, 'diagnostic_result_id' => $resultId, 'source_page' => '/radar',
                'data' => ['preferred' => $method, 'finance_included' => $includeFinance]]);
            Contacts::notifyNewRequest($contact, 'diagnostic_discussion', $rid);
            $notice = $method === 'telefon'
                ? t('Mulțumim, {nume}. Rezultatul tău a ajuns la {cine} și nu va trebui să repeți răspunsurile. Te sunăm în cel mult două zile lucrătoare.', ['{nume}' => $name, '{cine}' => Site::firstName()])
                : t('Mulțumim, {nume}. Rezultatul tău a ajuns la {cine} și nu va trebui să repeți răspunsurile. Îți scriem în cel mult două zile lucrătoare.', ['{nume}' => $name, '{cine}' => Site::firstName()]);
        }
        if ($marketing && $email !== '') {
            Consent::request($contact, 'diagnostic ' . $kind);
            $notice .= ' ' . t('Pentru abonarea la materiale, confirmă din e-mailul separat pe care ți l-am trimis.');
        }
        Audit::log('diagnostic.saved', 'diagnostic_result', (string) $resultId, ['kind' => $kind], null);
        $html = View::partial('public/radar_result', ['result' => $result, 'raw' => $raw, 'v' => $v, 'notice' => $notice, 'errors' => [], 'done' => $kind]);
        return $this->respond($html, 200);
    }

    private function respond(string $html, int $status): Response
    {
        if ($this->req->wantsJson()) {
            return Response::json(['ok' => $status < 400, 'html' => $html], $status);
        }
        $r = $this->page('public/radar_result_page', ['html' => $html, 'nav' => '/radar'],
            ['title' => t('Rezultatul tău · Radarul Radiant') . Site::titleSuffix(), 'robots' => 'noindex, nofollow', 'canonical' => '/radar']);
        $r->status = $status;
        return $r;
    }

    private function fail(string $msg, int $status): Response
    {
        if ($this->req->wantsJson()) {
            return Response::json(['ok' => false, 'message' => $msg], $status);
        }
        return Response::html(View::render('public/error', ['code' => $status, 'message' => $msg]), $status);
    }

    /** Răspunsurile brute din formular (doar cheile cunoscute). */
    private function rawAnswers(): array
    {
        $keys = ['industry', 'role', 'scope', 'first_choice', 'fin_year', 'fin_currency', 'rev_mode', 'rev_exact', 'rev_range',
            'prof_mode', 'prof_exact', 'prof_range', 'emp_mode', 'emp_exact', 'emp_range'];
        $raw = [];
        foreach ($keys as $k) {
            $raw[$k] = $this->req->str($k, 120);
        }
        $raw['q'] = [];
        foreach ($this->req->arr('q') as $qid => $a) {
            if (is_string($qid) && preg_match('~^[a-z0-9_]{2,40}$~', $qid) && is_string($a)) {
                $raw['q'][$qid] = mb_substr($a, 0, 10);
            }
        }
        return $raw;
    }
}
