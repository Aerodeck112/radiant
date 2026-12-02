<?php
declare(strict_types=1);

namespace Radiant\Controllers;

use Radiant\Audit;
use Radiant\Content\Pages;
use Radiant\Content\Site;
use Radiant\Crm\Contacts;
use Radiant\Http\Response;
use Radiant\Marketing\Consent;
use Radiant\Security\Crypto;
use Radiant\Security\FormGuard;
use Radiant\Security\RateLimiter;

final class FormsController extends Controller
{
    private const LIMIT = 6;
    private const WINDOW = 600;

    // ---------- Contact ----------
    public function contactForm(array $values = [], array $errors = [], string $global = ''): Response
    {
        $p = Pages::system('contact');
        return $this->page('public/contact', [
            'p' => $p, 'values' => $values, 'errors' => $errors, 'global' => $global,
            'sent' => isset($this->req->query['trimis']), 'nav' => '/contact',
        ], $this->meta($p, '/contact'));
    }

    public function contactSubmit(): Response
    {
        $v = $this->collect(['name', 'email', 'phone', 'company', 'job_title', 'message', 'preferred']);
        $guard = $this->guard('contact');
        if ($guard !== null) {
            return $guard === 'spam' ? $this->redirect('/contact?trimis=1') : $this->contactForm($v, [], $guard);
        }
        $errors = $this->validatePerson($v, true);
        if (mb_strlen($v['message']) < 10) {
            $errors['message'] = 'Scrie câteva rânduri despre situația ta (minimum 10 caractere).';
        }
        if ($errors) {
            return $this->contactForm($v, $errors);
        }
        $this->store('contact', $v, [
            'subject' => 'Mesaj de pe pagina de contact',
            'message' => $v['message'],
            'data' => ['preferred' => $v['preferred']],
            'interests' => [],
        ]);
        return $this->redirect('/contact?trimis=1#confirmare');
    }

    // ---------- Ofertă ----------
    public function offerForm(array $values = [], array $errors = [], string $global = ''): Response
    {
        $p = Pages::system('offer');
        $values += ['service' => $this->req->str('serviciu', 80)];
        return $this->page('public/offer', [
            'p' => $p, 'values' => $values, 'errors' => $errors, 'global' => $global,
            'sent' => isset($this->req->query['trimis']), 'nav' => '',
        ], $this->meta($p, '/solicita-oferta'));
    }

    public function offerSubmit(): Response
    {
        $v = $this->collect(['name', 'email', 'phone', 'company', 'job_title', 'company_size', 'service', 'course', 'participants',
            'format', 'timeline', 'message', 'preferred']);
        $isCourse = $v['course'] !== '';
        $course = $isCourse ? Pages::find('course', $v['course']) : null;
        $back = $isCourse && $course ? Pages::path($course) . '#cerere-echipa' : '/solicita-oferta';
        $guard = $this->guard('offer');
        if ($guard !== null) {
            return $guard === 'spam' ? $this->redirect('/solicita-oferta?trimis=1') : $this->offerForm($v, [], $guard);
        }
        $errors = $this->validatePerson($v, true);
        if ($v['company'] === '') {
            $errors['company'] = 'Scrie numele firmei.';
        }
        if (mb_strlen($v['message']) < 10) {
            $errors['message'] = 'Descrie pe scurt situația (minimum 10 caractere).';
        }
        if ($v['company_size'] !== '' && !array_key_exists($v['company_size'], Contacts::SIZES)) {
            $v['company_size'] = '';
        }
        if ($v['participants'] !== '' && (!ctype_digit($v['participants']) || (int) $v['participants'] < 1 || (int) $v['participants'] > 5000)) {
            $errors['participants'] = 'Scrie un număr de participanți între 1 și 5.000.';
        }
        if ($isCourse && !$course) {
            $errors['course'] = 'Programul ales nu mai este disponibil.';
        }
        if ($errors) {
            if ($isCourse && $course) {
                // Pe pagina cursului: afișăm formularul cu erori în același context.
                return $this->page('public/course', ['p' => $course, 'nav' => '/programe', 'form_values' => $v, 'form_errors' => $errors],
                    ['title' => $course['c']['title'] . Site::titleSuffix(), 'robots' => 'noindex', 'canonical' => Pages::path($course)]);
            }
            return $this->offerForm($v, $errors);
        }
        $service = $v['service'] !== '' ? Pages::find('service', $v['service']) : null;
        $interests = [];
        if ($isCourse) {
            $interests[] = 'curs_vanzari';
        }
        $map = ['business-coaching' => 'coaching', 'sisteme-si-procese' => 'sisteme', 'managementul-echipei' => 'echipa',
            'organizarea-vanzarilor' => 'vanzari_org', 'training-comercial' => 'curs_vanzari'];
        if ($service && isset($map[$service['slug']])) {
            $interests[] = $map[$service['slug']];
        }
        $this->store($isCourse ? 'course_offer' : 'offer', $v, [
            'subject' => $isCourse ? 'Program: ' . $course['c']['title'] : ($service ? 'Serviciu: ' . $service['c']['title'] : 'Cerere de ofertă'),
            'message' => $v['message'],
            'data' => array_filter(['preferred' => $v['preferred'], 'company_size' => $v['company_size'], 'participants' => $v['participants'],
                'format' => $v['format'], 'timeline' => $v['timeline'], 'service' => $service['slug'] ?? '', 'course' => $course['slug'] ?? '']),
            'interests' => $interests,
        ]);
        return $this->redirect($isCourse ? Pages::path($course) . '?trimis=1#cerere-echipa' : '/solicita-oferta?trimis=1#confirmare');
    }

    // ---------- Abonare ----------
    public function newsletterForm(array $values = [], array $errors = [], string $global = '', bool $done = false): Response
    {
        $p = Pages::system('newsletter');
        return $this->page('public/newsletter', ['p' => $p, 'values' => $values, 'errors' => $errors, 'global' => $global,
            'done' => $done, 'consentText' => Consent::currentText()['body'], 'nav' => ''], $this->meta($p, '/abonare'));
    }

    public function newsletterSubmit(): Response
    {
        $v = $this->collect(['name', 'email']);
        $v['interests'] = array_values(array_intersect($this->req->arr('interests'), array_keys(Contacts::INTERESTS)));
        $guard = $this->guard('newsletter');
        if ($guard !== null) {
            return $guard === 'spam' ? $this->newsletterForm([], [], '', true) : $this->newsletterForm($v, [], $guard);
        }
        $errors = [];
        if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Scrie o adresă de e-mail validă.';
        }
        if (!$this->req->bool('consent')) {
            $errors['consent'] = 'Bifează acordul pentru a primi materialele. Fără el nu te putem abona.';
        }
        if ($errors) {
            return $this->newsletterForm($v, $errors);
        }
        $c = Contacts::upsert(['email' => $v['email'], 'name' => $v['name'], 'source' => 'abonare', 'interests' => $v['interests']]);
        Contacts::note((int) $c['id'], 'system', 'A cerut abonarea la materiale (în așteptarea confirmării prin e-mail).');
        Consent::request($c, 'formular abonare');
        // Răspuns identic indiferent dacă adresa exista deja (nu dezvăluim cine e în bază).
        return $this->newsletterForm([], [], '', true);
    }

    public function newsletterConfirm(): Response
    {
        return $this->page('public/message', ['title' => 'Confirmă abonarea', 'text' => 'Apasă butonul de mai jos pentru a confirma că vrei să primești materialele Radiant prin e-mail.',
            'form' => ['action' => url('/abonare/confirmare/' . $this->req->param('token')), 'label' => 'Confirm abonarea'], 'nav' => ''],
            ['title' => 'Confirmă abonarea' . Site::titleSuffix(), 'robots' => 'noindex, nofollow']);
    }

    public function newsletterConfirmPost(): Response
    {
        $c = Consent::confirm($this->req->param('token'));
        if (!$c) {
            return $this->page('public/message', ['title' => 'Linkul nu mai este valid', 'text' => 'Linkul de confirmare a expirat sau a fost deja folosit. Poți cere unul nou din pagina de abonare.',
                'link' => ['/abonare', 'Pagina de abonare'], 'nav' => ''], ['title' => 'Link expirat' . Site::titleSuffix(), 'robots' => 'noindex, nofollow']);
        }
        Contacts::note((int) $c['id'], 'system', 'Abonarea la materiale a fost confirmată prin e-mail.');
        return $this->page('public/message', ['title' => 'Abonarea este confirmată', 'text' => 'Mulțumim. Vei primi materialele noastre la această adresă. Fiecare mesaj conține un link de dezabonare.',
            'link' => ['/resurse', 'Vezi resursele publicate'], 'nav' => ''], ['title' => 'Abonare confirmată' . Site::titleSuffix(), 'robots' => 'noindex, nofollow']);
    }

    // ---------- Dezabonare ----------
    private function unsubContact(): ?array
    {
        $cid = (int) $this->req->param('cid');
        $c = $this->app->db()->one('SELECT * FROM {p}contacts WHERE id = :id', ['id' => $cid]);
        if (!$c || empty($c['email']) || !hash_equals(Consent::unsubscribeSig($cid, (string) $c['email']), $this->req->param('sig'))) {
            return null;
        }
        return $c;
    }

    public function unsubscribeForm(): Response
    {
        $c = $this->unsubContact();
        $meta = ['title' => 'Dezabonare' . Site::titleSuffix(), 'robots' => 'noindex, nofollow'];
        if (!$c) {
            return $this->page('public/message', ['title' => 'Link invalid', 'text' => 'Linkul de dezabonare nu este valid. Dacă vrei să nu mai primești mesaje, scrie-ne din pagina de contact.', 'link' => ['/contact', 'Contact'], 'nav' => ''], $meta);
        }
        if ($c['marketing_status'] === 'unsubscribed') {
            return $this->page('public/message', ['title' => 'Ești deja dezabonat', 'text' => 'Nu mai primești comunicări de marketing de la noi.', 'nav' => ''], $meta);
        }
        return $this->page('public/message', ['title' => 'Dezabonare', 'text' => 'Confirmă că nu mai vrei să primești materiale și oferte prin e-mail. Mesajele legate de o solicitare făcută de tine (de exemplu un raport cerut) nu sunt afectate.',
            'form' => ['action' => url('/dezabonare/' . $c['id'] . '/' . $this->req->param('sig')), 'label' => 'Mă dezabonez'], 'nav' => ''], $meta);
    }

    public function unsubscribe(): Response
    {
        $c = $this->unsubContact();
        if (!$c) {
            return Response::text('Link invalid', 400);
        }
        if ($c['marketing_status'] !== 'unsubscribed') {
            $oneClick = ($this->req->post['List-Unsubscribe'] ?? '') === 'One-Click';
            Consent::withdraw((int) $c['id'], $oneClick ? 'dezabonare într-un clic (client e-mail)' : 'link dezabonare');
            Contacts::note((int) $c['id'], 'system', 'S-a dezabonat de la comunicările de marketing.');
        }
        if (($this->req->post['List-Unsubscribe'] ?? '') === 'One-Click') {
            return Response::text('OK');
        }
        return $this->page('public/message', ['title' => 'Te-ai dezabonat', 'text' => 'Nu vei mai primi comunicări de marketing. Dacă te răzgândești, te poți abona din nou oricând.', 'nav' => ''],
            ['title' => 'Dezabonare confirmată' . Site::titleSuffix(), 'robots' => 'noindex, nofollow']);
    }

    // ---------- Confirmări de livrare de la furnizorul de e-mail ----------
    public function deliveryWebhook(): Response
    {
        $expected = (string) $this->app->settings()->group('mail', 'webhook_token', '');
        if ($expected === '' || !hash_equals($expected, $this->req->param('token'))) {
            return Response::json(['ok' => false], 403);
        }
        $raw = file_get_contents('php://input') ?: '';
        $payload = json_dec(mb_substr($raw, 0, 200000), []);
        $events = isset($payload[0]) ? $payload : [$payload];
        $n = 0;
        foreach (array_slice($events, 0, 500) as $ev) {
            $mid = trim((string) ($ev['message_id'] ?? ''), '<> ');
            $type = strtolower((string) ($ev['event'] ?? ''));
            if ($mid === '' || !in_array($type, ['delivered', 'bounced', 'complained', 'deferred'], true)) {
                continue;
            }
            $row = $this->app->db()->one('SELECT * FROM {p}email_queue WHERE message_id = :m', ['m' => $mid]);
            if (!$row) {
                continue;
            }
            $this->app->db()->update('email_queue', ['delivery_status' => $type, 'delivered_at' => $type === 'delivered' ? now_utc() : null], 'id = :id', ['id' => $row['id']]);
            if ($type === 'complained' && $row['contact_id']) {
                Consent::withdraw((int) $row['contact_id'], 'plângere spam raportată de furnizor', false);
            }
            if ($type === 'bounced' && $row['to_email']) {
                $this->app->db()->run('INSERT IGNORE INTO {p}suppressions (email_hash, reason, created_at) VALUES (:h, :r, :t)',
                    ['h' => Crypto::emailHash($row['to_email']), 'r' => 'respins', 't' => now_utc()]);
            }
            $n++;
        }
        return Response::json(['ok' => true, 'processed' => $n]);
    }

    // ---------- Utilitare ----------
    private function collect(array $keys): array
    {
        $out = [];
        foreach ($keys as $k) {
            $out[$k] = $this->req->str($k, $k === 'message' ? 5000 : 190);
        }
        if (isset($out['preferred']) && !in_array($out['preferred'], ['email', 'telefon'], true)) {
            $out['preferred'] = 'email';
        }
        $out['marketing'] = $this->req->bool('marketing');
        return $out;
    }

    /** @return string|null null = valid; 'spam' = respins silențios; alt text = mesaj pentru utilizator */
    private function guard(string $form): ?string
    {
        $ip = client_ip();
        if (RateLimiter::tooMany('form_' . $form, $ip, self::LIMIT, self::WINDOW)) {
            return 'Ai trimis mai multe formulare într-un timp scurt. Încearcă din nou peste câteva minute.';
        }
        RateLimiter::hit('form_' . $form, $ip);
        $err = FormGuard::check($form, $this->req->post);
        if ($err === 'spam') {
            $this->app->log('spam', 'Formular respins de filtrul anti-spam', ['form' => $form]);
        }
        return $err;
    }

    private function validatePerson(array $v, bool $emailRequired): array
    {
        $e = [];
        if (mb_strlen($v['name']) < 2) {
            $e['name'] = 'Scrie numele tău.';
        }
        if ($v['email'] === '' && $emailRequired) {
            $e['email'] = 'Scrie adresa de e-mail, ca să-ți putem răspunde.';
        } elseif ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
            $e['email'] = 'Adresa de e-mail nu pare corectă. Verifică, de exemplu, să conțină „@”.';
        }
        if (($v['preferred'] ?? '') === 'telefon' && mb_strlen(Contacts::normPhone($v['phone'])) < 8) {
            $e['phone'] = 'Ai ales să fii sunat. Scrie un număr de telefon complet.';
        } elseif ($v['phone'] !== '' && mb_strlen(Contacts::normPhone($v['phone'])) < 8) {
            $e['phone'] = 'Numărul de telefon pare incomplet.';
        }
        return $e;
    }

    private function store(string $type, array $v, array $req): void
    {
        $c = Contacts::upsert([
            'email' => $v['email'], 'phone' => $v['phone'], 'name' => $v['name'], 'company' => $v['company'] ?? '',
            'job_title' => $v['job_title'] ?? '', 'company_size' => $v['company_size'] ?? '', 'source' => $type,
            'interests' => $req['interests'] ?? [],
        ]);
        $rid = Contacts::addRequest((int) $c['id'], $type, $req + ['source_page' => $this->req->str('source_page', 190)]);
        Contacts::notifyNewRequest($c, $type, $rid);
        if ($v['marketing'] && $v['email'] !== '') {
            Consent::request($c, 'formular ' . $type);
        }
        Audit::log('request.created', 'request', (string) $rid, ['type' => $type], null);
    }

    private function meta(?array $p, string $path): array
    {
        $c = $p['c'] ?? ['title' => '', 'lead' => '', 'seo_title' => '', 'seo_description' => ''];
        return [
            'title' => ($c['seo_title'] ?: $c['title']) . Site::titleSuffix(),
            'description' => $c['seo_description'] ?: str_limit((string) $c['lead'], 158),
            'canonical' => $path,
            'robots' => isset($this->req->query['trimis']) || $this->req->isPost() ? 'noindex, follow' : 'index, follow',
        ];
    }
}
