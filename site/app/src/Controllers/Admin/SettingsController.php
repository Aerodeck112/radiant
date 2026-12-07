<?php
declare(strict_types=1);

namespace Radiant\Controllers\Admin;

use Radiant\Cron;
use Radiant\Http\Response;
use Radiant\Mail\Mailer;
use Radiant\Marketing\Consent;
use Radiant\Retention;
use Radiant\Security\Auth;
use Radiant\Security\Crypto;
use Radiant\SystemCheck;

/**
 * Setări: date firmă și contact, SEO, notificări, e-mail (SMTP), confidențialitate și retenție,
 * stare sistem cu lista de verificare pentru lansare, jurnal de audit.
 * Parola SMTP se păstrează criptată și nu se mai afișează după salvare.
 */
final class SettingsController extends AdminController
{
    public const RETENTION_LABELS = [
        'diagnostic_results_months' => ['Rezultatele diagnosticului (luni)', 'Răspunsurile și rezultatele Radarului legate de o persoană.'],
        'anonymous_events_months' => ['Statistici anonime ale Radarului (luni)', 'Câte diagnostice au fost începute și finalizate.'],
        'unconfirmed_optin_days' => ['Cereri de abonare neconfirmate (zile)', 'După acest termen, cererea expiră și contactul revine la „fără abonare”.'],
        'email_log_months' => ['Jurnalul e-mailurilor (luni)', 'Mesajele trimise, eșuate sau omise.'],
        'audit_months' => ['Jurnalul de audit (luni)', 'Acțiunile din administrare.'],
        'inactive_contacts_months' => ['Contacte inactive fără abonare (luni)', 'Contactele fără activitate și fără abonare se șterg complet. 0 = nu se șterg automat.'],
        'cron_runs_days' => ['Istoricul sarcinilor programate (zile)', 'Rulările cron afișate în Stare sistem.'],
        'backups_keep' => ['Copii de siguranță păstrate', 'Numărul de copii făcute la actualizări.'],
    ];

    private function settings(): \Radiant\Settings
    {
        return $this->app->settings();
    }

    // ---------------------------------------------------------------- Generale

    public function index(): Response
    {
        $this->guard('settings');
        $s = $this->settings();
        $errors = [];
        $groups = [
            'company' => ['name' => 160, 'representative' => 120, 'cta_name' => 60, 'cui' => 20, 'reg_com' => 40, 'address' => 255, 'capital' => 60],
            'contact' => ['email' => 190, 'phone' => 40, 'hours' => 120, 'linkedin' => 255],
            'site' => ['brand_name' => 120, 'working_name' => 120],
            'seo' => ['title_suffix' => 80, 'home_title' => 120, 'home_description' => 320, 'home_title_en' => 120, 'home_description_en' => 320],
            'about' => ['bio_title' => 120, 'bio' => 3000, 'bio_title_en' => 120, 'bio_en' => 3000],
        ];
        $values = [];
        foreach ($groups as $g => $fields) {
            $cur = $s->get($g, []);
            foreach ($fields as $f => $max) {
                $values[$g . '__' . $f] = (string) ($cur[$f] ?? '');
            }
        }
        $values['about__bio_enabled'] = !empty($s->get('about', [])['bio_enabled']);
        $values['about__photo_enabled'] = !empty($s->get('about', [])['photo_enabled']);
        $values['about__photo_media_id'] = (string) ($s->get('about', [])['photo_media_id'] ?? '0');
        $values['notify__emails'] = implode("\n", (array) ($s->get('notify', [])['emails'] ?? []));
        $values['security__hsts'] = !empty($s->get('security', [])['hsts']);

        if ($this->req->isPost()) {
            $new = [];
            foreach ($groups as $g => $fields) {
                foreach ($fields as $f => $max) {
                    $key = $g . '__' . $f;
                    $v = ($f === 'bio' || $f === 'bio_en') ? trim(str_replace("\r", '', (string) ($this->req->post[$key] ?? ''))) : $this->in($key, $max);
                    $values[$key] = mb_substr(ro_norm($v), 0, $max);
                    $new[$g][$f] = $values[$key];
                }
            }
            if ($values['company__name'] === '') {
                $errors['company__name'] = 'Denumirea firmei este obligatorie (apare în subsolul e-mailurilor și pe pagina Date societate).';
            }
            if ($values['contact__email'] !== '' && !filter_var($values['contact__email'], FILTER_VALIDATE_EMAIL)) {
                $errors['contact__email'] = 'Adresa de e-mail nu este validă.';
            }
            if ($values['contact__phone'] !== '' && !preg_match('~^[0-9 +().\-/]{6,40}$~', $values['contact__phone'])) {
                $errors['contact__phone'] = 'Telefonul poate conține doar cifre, spații și + ( ) - /.';
            }
            if ($values['contact__linkedin'] !== '' && !preg_match('~^https://([a-z0-9-]+\.)*linkedin\.com/\S+$~i', $values['contact__linkedin'])) {
                $errors['contact__linkedin'] = 'Adresa trebuie să fie o pagină LinkedIn, de forma https://www.linkedin.com/company/…';
            }
            if ($values['company__cui'] !== '' && !preg_match('~^(RO)?\s?\d{2,10}$~i', $values['company__cui'])) {
                $errors['company__cui'] = 'CUI-ul are forma 12345678 sau RO12345678.';
            }
            $emails = array_values(array_unique(array_filter(array_map('trim', preg_split('~[\s,;]+~', mb_strtolower($this->in('notify__emails', 2000))) ?: []))));
            $values['notify__emails'] = implode("\n", $emails);
            foreach ($emails as $em) {
                if (!filter_var($em, FILTER_VALIDATE_EMAIL)) {
                    $errors['notify__emails'] = 'Adresa „' . $em . '” nu este validă.';
                    break;
                }
            }
            if (count($emails) > 10) {
                $errors['notify__emails'] = 'Maximum 10 adrese.';
            }
            $values['about__bio_enabled'] = $this->req->bool('about__bio_enabled');
            $values['about__photo_enabled'] = $this->req->bool('about__photo_enabled');
            $photo = $this->req->int('about__photo_media_id');
            if ($photo && !$this->app->db()->value("SELECT 1 FROM {p}media WHERE id = :id AND mime LIKE 'image/%'", ['id' => $photo])) {
                $photo = 0;
            }
            $values['about__photo_media_id'] = (string) $photo;
            if ($values['about__bio_enabled'] && trim($values['about__bio']) === '') {
                $errors['about__bio'] = 'Scrie textul de prezentare sau debifează afișarea lui.';
            }
            if ($values['about__photo_enabled'] && !$photo) {
                $errors['about__photo_media_id'] = 'Alege fotografia sau debifează afișarea ei.';
            }
            $values['security__hsts'] = $this->req->bool('security__hsts') && is_https();
            if (!$errors) {
                foreach ($new as $g => $vals) {
                    if ($g === 'about') {
                        $vals += ['bio_enabled' => $values['about__bio_enabled'], 'photo_enabled' => $values['about__photo_enabled'], 'photo_media_id' => $photo];
                    }
                    $s->merge($g, $vals);
                }
                $s->merge('notify', ['emails' => $emails]);
                $s->merge('security', ['hsts' => $values['security__hsts']]);
                $this->audit('settings.updated', 'settings', 'general');
                return $this->back('/admin/setari', 'Setările au fost salvate.');
            }
        }
        $media = $this->app->db()->all("SELECT id, original_name, alt FROM {p}media WHERE mime LIKE 'image/%' ORDER BY id DESC LIMIT 100");
        return $this->view('admin/settings/index', ['values' => $values, 'errors' => $errors, 'media' => $media, 'https' => is_https()],
            'Setări', 'settings')->withStatus($errors ? 422 : 200);
    }

    // ---------------------------------------------------------------- E-mail

    public function email(): Response
    {
        $this->guard('settings');
        $s = $this->settings();
        $smtp = $s->get('smtp', []);
        $mail = $s->get('mail', []);
        $errors = [];
        $test = null;
        $values = [
            'transport' => (string) ($smtp['transport'] ?? 'smtp'), 'host' => (string) ($smtp['host'] ?? ''), 'port' => (string) ($smtp['port'] ?? 587),
            'encryption' => (string) ($smtp['encryption'] ?? 'tls'), 'user' => (string) ($smtp['user'] ?? ''), 'verify_peer' => (bool) ($smtp['verify_peer'] ?? true),
            'from_email' => (string) ($mail['from_email'] ?? ''), 'from_name' => (string) ($mail['from_name'] ?? ''), 'reply_to' => (string) ($mail['reply_to'] ?? ''),
            'batch_limit' => (string) ($mail['batch_limit'] ?? 40), 'test_to' => '',
        ];
        $hasPass = !empty($smtp['pass_enc']);
        if ($this->req->isPost()) {
            $action = $this->in('action', 20);
            if ($action === 'webhook_new' || $action === 'webhook_off') {
                $s->merge('mail', ['webhook_token' => $action === 'webhook_new' ? Crypto::token(24) : '']);
                $this->audit('settings.webhook_' . ($action === 'webhook_new' ? 'generated' : 'removed'), 'settings', 'mail');
                return $this->back('/admin/setari/email', $action === 'webhook_new' ? 'Adresa webhook a fost generată. Copiaz-o în panoul furnizorului de e-mail.' : 'Webhook-ul a fost dezactivat.');
            }
            if ($action === 'test') {
                $values['test_to'] = mb_strtolower($this->in('test_to', 190));
                if (!filter_var($values['test_to'], FILTER_VALIDATE_EMAIL)) {
                    $errors['test_to'] = 'Scrie adresa la care trimitem testul.';
                } else {
                    $test = Mailer::testSend($values['test_to']);
                    $s->set('mail_test', ['at' => now_utc(), 'ok' => $test['ok']]);
                    $this->audit('settings.mail_test', 'settings', 'mail', ['ok' => $test['ok']]);
                }
            } else {
                foreach (['host' => 190, 'user' => 190, 'from_email' => 190, 'from_name' => 120, 'reply_to' => 190] as $k => $max) {
                    $values[$k] = $this->in($k, $max);
                }
                $values['transport'] = in_array($this->in('transport', 10), ['smtp', 'mail'], true) ? $this->in('transport', 10) : 'smtp';
                $values['encryption'] = in_array($this->in('encryption', 10), ['tls', 'ssl', 'none'], true) ? $this->in('encryption', 10) : 'tls';
                $values['port'] = (string) $this->req->int('port', 587);
                $values['batch_limit'] = (string) $this->req->int('batch_limit', 40);
                $values['verify_peer'] = $this->req->bool('verify_peer');
                $values['from_email'] = mb_strtolower($values['from_email']);
                if ($values['transport'] === 'smtp') {
                    if ($values['host'] === '' || !preg_match('~^[A-Za-z0-9.-]+$~', $values['host'])) {
                        $errors['host'] = 'Scrie numele serverului SMTP (de exemplu mail.domeniul-tau.ro).';
                    }
                    if ((int) $values['port'] < 1 || (int) $values['port'] > 65535) {
                        $errors['port'] = 'Portul trebuie să fie între 1 și 65535 (de obicei 465 sau 587).';
                    }
                }
                if (!filter_var($values['from_email'], FILTER_VALIDATE_EMAIL)) {
                    $errors['from_email'] = 'Scrie adresa expeditorului (de preferat pe domeniul site-ului).';
                }
                if ($values['reply_to'] !== '' && !filter_var($values['reply_to'], FILTER_VALIDATE_EMAIL)) {
                    $errors['reply_to'] = 'Adresa de răspuns nu este validă.';
                }
                if ((int) $values['batch_limit'] < 1 || (int) $values['batch_limit'] > 1000) {
                    $errors['batch_limit'] = 'Alege între 1 și 1000 de mesaje la o rulare.';
                }
                if (!$errors) {
                    $pass = (string) ($this->req->post['pass'] ?? '');
                    $newSmtp = ['transport' => $values['transport'], 'host' => $values['host'], 'port' => (int) $values['port'],
                        'encryption' => $values['encryption'], 'user' => $values['user'], 'verify_peer' => $values['verify_peer']];
                    if ($this->req->bool('pass_clear')) {
                        $newSmtp['pass_enc'] = '';
                    } elseif ($pass !== '') {
                        $newSmtp['pass_enc'] = Crypto::encrypt(mb_substr($pass, 0, 500));
                    }
                    $s->merge('smtp', $newSmtp);
                    $s->merge('mail', ['from_email' => $values['from_email'], 'from_name' => $values['from_name'], 'reply_to' => $values['reply_to'],
                        'batch_limit' => (int) $values['batch_limit']]);
                    $this->audit('settings.mail_updated', 'settings', 'mail', ['password_changed' => $pass !== '' || $this->req->bool('pass_clear')]);
                    return $this->back('/admin/setari/email', 'Setările de e-mail au fost salvate. Trimite un e-mail de test ca să verifici conexiunea.');
                }
            }
        }
        $token = (string) $s->group('mail', 'webhook_token', '');
        $lastTest = $s->get('mail_test', null);
        return $this->view('admin/settings/email', ['values' => $values, 'errors' => $errors, 'hasPass' => $hasPass, 'test' => $test,
            'lastTest' => is_array($lastTest) ? $lastTest : null,
            'webhookUrl' => $token !== '' ? url('/webhook/livrare/' . $token, true) : null],
            'Setări e-mail', 'settings', ['scripts' => ['admin-settings.js']])->withStatus($errors ? 422 : 200);
    }

    // ---------------------------------------------------------------- Confidențialitate

    public function privacy(): Response
    {
        $this->guard('settings');
        $s = $this->settings();
        $db = $this->app->db();
        $errors = [];
        $values = Retention::settings();
        $current = Consent::currentText('ro');
        $currentEn = Consent::currentText('en');
        $consentBody = (string) $current['body'];
        $consentBodyEn = (string) $currentEn['body'];
        if ($this->req->isPost()) {
            $action = $this->in('action', 20);
            if ($action === 'consent' || $action === 'consent_en') {
                $isEn = $action === 'consent_en';
                $field = $isEn ? 'consent_body_en' : 'consent_body';
                $body = trim(preg_replace('~\s+~u', ' ', $this->in($field, 1000)) ?? '');
                $cur = $isEn ? $currentEn : $current;
                $isEn ? $consentBodyEn = $body : $consentBody = $body;
                if (mb_strlen($body) < 30) {
                    $errors[$field] = $isEn ? 'Textul în engleză este prea scurt. Spune clar ce primește persoana și cum renunță.' : 'Textul este prea scurt. Spune clar ce primește persoana și cum renunță.';
                } elseif ($body === $cur['body'] && !empty($cur['id'])) {
                    $errors[$field] = 'Textul este identic cu versiunea curentă.';
                } else {
                    $purpose = Consent::purpose($isEn ? 'en' : 'ro');
                    $v = (int) $db->value('SELECT MAX(version) FROM {p}consent_texts WHERE purpose = :p', ['p' => $purpose]) + 1;
                    $db->insert('consent_texts', ['purpose' => $purpose, 'version' => $v, 'body' => $body, 'created_at' => now_utc()]);
                    $this->audit('consent_text.created', 'consent_text', (string) $v, ['lang' => $isEn ? 'en' : 'ro']);
                    return $this->back('/admin/setari/confidentialitate', 'Versiunea ' . $v . ' a textului de consimțământ' . ($isEn ? ' în engleză' : '') . ' este activă. Consimțămintele date anterior rămân legate de versiunea acceptată atunci.');
                }
            } else {
                foreach (array_keys(Retention::DEFAULTS) as $k) {
                    $n = $this->req->int($k, -1);
                    $max = str_ends_with($k, '_days') ? 3650 : (str_ends_with($k, '_keep') ? 50 : 120);
                    if ($n < 0 || $n > $max) {
                        $errors[$k] = 'Alege o valoare între 0 și ' . $max . '.';
                    }
                    $values[$k] = $n;
                }
                if ($values['backups_keep'] < 1) {
                    $errors['backups_keep'] = 'Păstrează cel puțin o copie de siguranță.';
                }
                if (!$errors) {
                    $s->set('retention', $values);
                    $this->audit('settings.retention_updated', 'settings', 'retention', $values);
                    return $this->back('/admin/setari/confidentialitate', 'Politica de retenție a fost salvată. Se aplică la următoarea rulare zilnică a sarcinilor programate.');
                }
            }
        }
        $history = $db->all('SELECT t.*, (SELECT COUNT(*) FROM {p}consents c WHERE c.text_id = t.id) uses FROM {p}consent_texts t WHERE purpose IN (:p, :pe) ORDER BY created_at DESC, id DESC LIMIT 30',
            ['p' => Consent::PURPOSE, 'pe' => Consent::PURPOSE_EN]);
        return $this->view('admin/settings/privacy', ['values' => $values, 'errors' => $errors, 'labels' => self::RETENTION_LABELS,
            'current' => $current, 'consentBody' => $consentBody, 'currentEn' => $currentEn, 'consentBodyEn' => $consentBodyEn, 'history' => $history,
            'lastRun' => (string) $s->get('retention_last_run', '')], 'Confidențialitate și retenție', 'settings')->withStatus($errors ? 422 : 200);
    }

    // ---------------------------------------------------------------- Stare sistem

    /** Mod de mentenanță pornit manual: vizitatorii văd o pagină „Lucrăm la site”, echipa autentificată vede site-ul. */
    public function maintenance(): Response
    {
        $this->guard('settings');
        $s = $this->settings();
        $values = \Radiant\Maintenance::settings();
        $errors = [];
        if ($this->req->isPost()) {
            $action = $this->in('action', 10);
            $values['title'] = trim($this->in('title', 120));
            $values['message'] = trim(preg_replace('~[ \t]+~u', ' ', $this->in('message', 600)) ?? '');
            $values['title_en'] = trim($this->in('title_en', 120));
            $values['message_en'] = trim(preg_replace('~[ \t]+~u', ' ', $this->in('message_en', 600)) ?? '');
            $values['retry_minutes'] = $this->req->int('retry_minutes', 60);
            $values['show_contact'] = $this->req->bool('show_contact');
            if ($values['title'] === '') {
                $errors['title'] = 'Scrie un titlu scurt pentru pagina de mentenanță.';
            }
            if ($values['message'] === '') {
                $errors['message'] = 'Scrie mesajul pentru vizitatori.';
            }
            if ($values['retry_minutes'] < 5 || $values['retry_minutes'] > 1440) {
                $errors['retry_minutes'] = 'Alege între 5 și 1440 de minute.';
            }
            if (!$errors) {
                $was = (bool) $values['enabled'];
                if ($action === 'on') {
                    $values['enabled'] = true;
                    $values['since'] = now_utc();
                    $values['by'] = (int) $this->user['id'];
                } elseif ($action === 'off') {
                    $values['enabled'] = false;
                }
                $s->set('maintenance', $values);
                if ($action === 'on' && !$was) {
                    $this->audit('maintenance.on', 'settings', 'maintenance');
                    return $this->back('/admin/mentenanta', 'Modul de mentenanță este pornit. Vizitatorii văd pagina de mentenanță; tu vezi site-ul normal cât timp ești autentificat.');
                }
                if ($action === 'off' && $was) {
                    $this->audit('maintenance.off', 'settings', 'maintenance');
                    return $this->back('/admin/mentenanta', 'Modul de mentenanță este oprit. Site-ul este din nou public.');
                }
                $this->audit('maintenance.updated', 'settings', 'maintenance');
                return $this->back('/admin/mentenanta', 'Textele paginii de mentenanță au fost salvate.');
            }
        }
        $by = $values['by'] ? $this->app->db()->value('SELECT name FROM {p}users WHERE id = :id', ['id' => (int) $values['by']]) : null;
        return $this->view('admin/settings/maintenance', [
            'values' => $values, 'errors' => $errors, 'by' => $by, 'updating' => $this->app->isMaintenance(),
        ], 'Mod de mentenanță', 'maintenance');
    }

    public function status(): Response
    {
        $this->guard('settings');
        $db = $this->app->db();
        $s = $this->settings();
        if ($this->req->isPost()) {
            if ($this->in('action', 20) === 'cron') {
                $out = Cron::run('admin');
                $this->audit('cron.manual_run', 'system');
                return $this->back('/admin/stare-sistem', 'Sarcinile programate au rulat: ' . str_replace("\n", '; ', $out));
            }
        }
        $storage = $this->app->storage;
        $docroot = rtrim(str_replace('\\', '/', (string) realpath(RADIANT_ROOT)), '/');
        $realStorage = rtrim(str_replace('\\', '/', (string) realpath($storage)), '/');
        $storageInside = $realStorage !== '' && str_starts_with($realStorage . '/', $docroot . '/');
        $paths = SystemCheck::protectedPaths($this->app->baseUrl(), $storage);
        $cronRuns = $db->all('SELECT * FROM {p}cron_runs ORDER BY id DESC LIMIT 10');
        $lastOk = $db->value("SELECT MAX(finished_at) FROM {p}cron_runs WHERE status = 'ok'");
        $queue = [];
        foreach ($db->all("SELECT status, COUNT(*) n FROM {p}email_queue WHERE status IN ('queued','sending','failed') GROUP BY status") as $r) {
            $queue[$r['status']] = (int) $r['n'];
        }
        $oldest = $db->value("SELECT MIN(created_at) FROM {p}email_queue WHERE status = 'queued'");
        $dirs = [];
        foreach (['logs', 'sessions', 'locks', 'backups', 'updates', 'tmp'] as $d) {
            $p = $storage . '/' . $d;
            $dirs[$d] = is_dir($p) && is_writable($p);
        }
        $backups = $this->backupCount($storage . '/backups');
        $token = (string) ($this->app->config['cron_token'] ?? '');
        $smtp = $s->get('smtp', []);
        $mailOk = (($smtp['transport'] ?? 'smtp') === 'mail' || !empty($smtp['host'])) && filter_var((string) $s->group('mail', 'from_email', ''), FILTER_VALIDATE_EMAIL);
        $mailTest = $s->get('mail_test', null);
        $adminsNo2fa = (int) $db->value("SELECT COUNT(*) FROM {p}users WHERE role = 'admin' AND active = 1 AND totp_enabled = 0");
        $legalOpen = (int) $db->value("SELECT COUNT(*) FROM {p}pages WHERE type = 'legal' AND validated = 0");
        $pathsOk = $paths && !array_filter($paths, static fn($p) => $p['ok'] !== true);
        $checklist = [
            ['Serverul de e-mail este configurat', (bool) $mailOk, 'Completează SMTP și adresa expeditorului.', '/admin/setari/email'],
            ['Un e-mail de test a fost trimis cu succes', is_array($mailTest) && !empty($mailTest['ok']), 'Trimite un test din Setări → E-mail.', '/admin/setari/email'],
            ['Sarcinile programate (cron) au rulat în ultimele 30 de minute', $lastOk && strtotime($lastOk . ' UTC') > time() - 1800, 'Adaugă comanda cron de mai jos în cPanel → Cron Jobs.', null],
            ['Datele de contact sunt completate', (string) $s->group('contact', 'email', '') !== '' || (string) $s->group('contact', 'phone', '') !== '', 'Completează e-mailul sau telefonul public.', '/admin/setari'],
            ['Datele firmei (CUI, nr. Registrul Comerțului, sediu) sunt completate', (string) $s->group('company', 'cui', '') !== '' && (string) $s->group('company', 'address', '') !== '', 'Necesare pe pagina Date societate și în subsolul e-mailurilor.', '/admin/setari'],
            ['Paginile legale au fost validate de un specialist', $legalOpen === 0, $legalOpen . ' pagini legale sunt încă marcate „în curs de validare”.', '/admin/continut?tip=legal'],
            ['Destinatarii notificărilor sunt setați', !empty($s->group('notify', 'emails', [])), 'Alege cine primește solicitările noi.', '/admin/setari'],
            ['Toți administratorii au verificarea în doi pași', $adminsNo2fa === 0, $adminsNo2fa . ' administratori nu au încă 2FA.', '/admin/utilizatori'],
            ['Site-ul rulează pe HTTPS', is_https(), 'Activează certificatul SSL (AutoSSL) din cPanel și deschide administrarea pe https://.', null],
            ['Fișierele private nu pot fi descărcate', $pathsOk, 'Vezi tabelul „Fișiere protejate” de mai jos.', null],
            ['Există cel puțin o copie de siguranță', $backups > 0, 'Se creează automat la fiecare actualizare; poți crea una din Actualizări.', '/admin/actualizari'],
        ];
        return $this->view('admin/settings/status', [
            'requirements' => SystemCheck::requirements(), 'paths' => $paths, 'cronRuns' => $cronRuns, 'lastOk' => $lastOk, 'queue' => $queue, 'oldest' => $oldest,
            'storage' => $storage, 'storageInside' => $storageInside, 'dirs' => $dirs, 'backups' => $backups,
            'cronCommand' => SystemCheck::cronCommand(), 'cronUrl' => $token !== '' ? url('/cron/' . $token, true) : null,
            'php' => PHP_VERSION, 'db' => (string) $db->value('SELECT VERSION()'), 'version' => $this->app->version(),
            'installedAt' => (string) ($this->app->config['installed_at'] ?? ''), 'checklist' => $checklist,
            'maintenance' => $this->app->isMaintenance(),
        ], 'Stare sistem', 'status', ['scripts' => ['admin-settings.js']]);
    }

    private function backupCount(string $dir): int
    {
        if (!is_dir($dir)) {
            return 0;
        }
        $n = 0;
        foreach (scandir($dir) ?: [] as $f) {
            if ($f !== '.' && $f !== '..' && $f[0] !== '.' && (is_dir($dir . '/' . $f) || preg_match('~\.(zip|sql|gz)$~', $f))) {
                $n++;
            }
        }
        return $n;
    }

    // ---------------------------------------------------------------- Audit

    /** Ruta /admin/audit (numele „audit” este deja folosit de AdminController pentru jurnalizare). */
    public function auditLog(): Response
    {
        $this->guard('audit');
        $db = $this->app->db();
        $q = $this->req->query;
        $where = ['1 = 1'];
        $params = [];
        $uid = (int) ($q['utilizator'] ?? 0);
        if ($uid) {
            $where[] = 'a.user_id = :u';
            $params['u'] = $uid;
        }
        $act = preg_replace('~[^a-z0-9_.]~', '', (string) ($q['actiune'] ?? '')) ?? '';
        if ($act !== '') {
            $where[] = 'a.action LIKE :a';
            $params['a'] = $act . '%';
        }
        foreach (['de_la' => '>=', 'pana_la' => '<'] as $k => $op) {
            $d = (string) ($q[$k] ?? '');
            if (preg_match('~^\d{4}-\d{2}-\d{2}$~', $d)) {
                $utc = local_to_utc($d . ' 00:00');
                if ($utc && $k === 'pana_la') {
                    $utc = gmdate('Y-m-d H:i:s', strtotime($utc . ' UTC') + 86400);
                }
                if ($utc) {
                    $where[] = "a.created_at $op :$k";
                    $params[$k] = $utc;
                }
            }
        }
        $w = implode(' AND ', $where);
        [$rows, $pg] = $this->paginate("SELECT COUNT(*) FROM {p}audit_log a WHERE $w",
            "SELECT a.*, u.name uname FROM {p}audit_log a LEFT JOIN {p}users u ON u.id = a.user_id WHERE $w ORDER BY a.id DESC", $params, 40);
        $prefixes = [];
        foreach ($db->all('SELECT DISTINCT action FROM {p}audit_log ORDER BY action') as $r) {
            $prefixes[strtok((string) $r['action'], '.')] = true;
        }
        return $this->view('admin/settings/audit', ['rows' => $rows, 'pg' => $pg, 'q' => $q,
            'users' => $db->all('SELECT id, name FROM {p}users ORDER BY name'), 'prefixes' => array_keys($prefixes)], 'Jurnal de audit', 'audit');
    }
}
