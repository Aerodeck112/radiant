<?php
declare(strict_types=1);

namespace Radiant\Mail;

use Radiant\App;
use Radiant\Marketing\Consent;
use Radiant\Security\Crypto;
use Radiant\Security\Sanitizer;
use Radiant\View;
use RuntimeException;

/**
 * Coada de e-mail. Mesajele tranzacționale (raport, confirmări, notificări) se încearcă imediat și,
 * la eșec, se reîncearcă prin cron. Campaniile se trimit doar prin cron, în loturi.
 * Rapoartele de diagnostic NU se stochează ca text în coadă: se generează la trimitere din rezultatul salvat.
 */
final class Mailer
{
    public const BACKOFF = [300, 1800, 7200, 21600];
    public const MAX_ATTEMPTS = 4;

    public static function queue(array $m): int
    {
        $db = App::instance()->db();
        return $db->insert('email_queue', [
            'kind' => $m['kind'] ?? 'transactional',
            'category' => $m['category'] ?? 'notification',
            'campaign_id' => $m['campaign_id'] ?? null,
            'contact_id' => $m['contact_id'] ?? null,
            'to_email' => mb_substr((string) $m['to_email'], 0, 190),
            'to_name' => mb_substr((string) ($m['to_name'] ?? ''), 0, 160),
            'subject' => mb_substr((string) ($m['subject'] ?? ''), 0, 190),
            'template' => $m['template'] ?? 'raw',
            'ref_id' => $m['ref_id'] ?? null,
            'body_html' => $m['body_html'] ?? null,
            'status' => 'queued',
            'attempts' => 0,
            'next_attempt_at' => $m['next_attempt_at'] ?? now_utc(),
            'created_at' => now_utc(),
        ]);
    }

    /** Pune în coadă și încearcă trimiterea imediată (fără a bloca utilizatorul dacă SMTP nu răspunde). */
    public static function queueAndTry(array $m): int
    {
        $id = self::queue($m);
        try {
            self::sendOne($id);
        } catch (\Throwable $e) {
            App::instance()->log('mail', 'Trimitere imediată eșuată, rămâne în coadă', ['id' => $id, 'err' => $e->getMessage()]);
        }
        return $id;
    }

    /** Mesaj simplu către echipă sau utilizator, cu layoutul standard. */
    public static function simple(string $to, string $subject, string $title, string $bodyHtml, string $category = 'notification', ?int $contactId = null, bool $tryNow = true): int
    {
        $html = View::render('email/layout', ['title' => $title, 'preheader' => '', 'content' => $bodyHtml, 'footer' => self::footerText(false)]);
        $m = ['kind' => 'transactional', 'category' => $category, 'to_email' => $to, 'subject' => $subject, 'template' => 'raw',
            'body_html' => $html, 'contact_id' => $contactId];
        return $tryNow ? self::queueAndTry($m) : self::queue($m);
    }

    public static function notifyTeam(string $subject, string $bodyHtml): void
    {
        $emails = App::instance()->settings()->group('notify', 'emails', []);
        if (is_string($emails)) {
            $emails = preg_split('~[\s,;]+~', $emails) ?: [];
        }
        foreach (array_unique(array_filter((array) $emails, static fn($x) => filter_var($x, FILTER_VALIDATE_EMAIL))) as $to) {
            self::simple($to, $subject, $subject, $bodyHtml, 'notification');
        }
    }

    public static function footerText(bool $marketing): string
    {
        $s = App::instance()->settings();
        $c = $s->get('company', []);
        $parts = array_filter([$c['name'] ?? '', $c['address'] ?? '', !empty($c['cui']) ? t('CUI') . ' ' . $c['cui'] : '']);
        return implode(' · ', $parts);
    }

    /** Procesează un lot din coadă. @return array{sent:int, failed:int, skipped:int, retried:int} */
    public static function processBatch(int $limit): array
    {
        $db = App::instance()->db();
        // Recuperare după întreruperi: mesajele blocate în „sending” de peste 15 minute revin în coadă.
        $db->run("UPDATE {p}email_queue SET status = 'queued', locked_at = NULL WHERE status = 'sending' AND locked_at < :t",
            ['t' => gmdate('Y-m-d H:i:s', time() - 900)]);
        $ids = $db->all("SELECT id FROM {p}email_queue WHERE status = 'queued' AND next_attempt_at <= :now
            ORDER BY (kind = 'transactional') DESC, next_attempt_at ASC, id ASC LIMIT " . max(1, $limit), ['now' => now_utc()]);
        $stats = ['sent' => 0, 'failed' => 0, 'skipped' => 0, 'retried' => 0];
        foreach ($ids as $r) {
            $res = self::sendOne((int) $r['id']);
            $stats[$res] = ($stats[$res] ?? 0) + 1;
        }
        return $stats;
    }

    /** @return string sent|failed|skipped|retried|busy */
    public static function sendOne(int $id): string
    {
        $db = App::instance()->db();
        $locked = $db->run("UPDATE {p}email_queue SET status = 'sending', locked_at = :n WHERE id = :id AND status = 'queued'",
            ['n' => now_utc(), 'id' => $id])->rowCount();
        if ($locked !== 1) {
            return 'busy';
        }
        $row = $db->one('SELECT * FROM {p}email_queue WHERE id = :id', ['id' => $id]);
        try {
            // Verificarea eligibilității chiar înainte de trimitere (inclusiv pentru mesajele deja în coadă).
            if ($row['kind'] === 'marketing') {
                $reason = self::marketingBlockReason($row);
                if ($reason !== null) {
                    $db->update('email_queue', ['status' => 'skipped', 'last_error' => $reason, 'locked_at' => null, 'body_html' => null], 'id = :id', ['id' => $id]);
                    return 'skipped';
                }
            }
            [$subject, $html, $headers] = self::render($row);
            $text = Sanitizer::toText(preg_replace('~<(style|head)[^>]*>.*?</\1>~is', '', $html) ?? '');
            $res = self::transport($row['to_email'], $row['to_name'], $subject, $html, $text, $headers);
            $db->update('email_queue', [
                'status' => 'sent', 'sent_at' => now_utc(), 'locked_at' => null, 'attempts' => (int) $row['attempts'] + 1,
                'message_id' => $res['message_id'], 'smtp_response' => mb_substr($res['response'], 0, 250), 'last_error' => null,
                // Conținutul nu se păstrează după trimitere (poate conține linkuri unice).
                'body_html' => null,
            ], 'id = :id', ['id' => $id]);
            return 'sent';
        } catch (\Throwable $e) {
            $attempts = (int) $row['attempts'] + 1;
            $final = $attempts >= self::MAX_ATTEMPTS;
            $db->update('email_queue', [
                'status' => $final ? 'failed' : 'queued', 'attempts' => $attempts, 'locked_at' => null,
                'next_attempt_at' => gmdate('Y-m-d H:i:s', time() + (self::BACKOFF[$attempts - 1] ?? 21600)),
                'last_error' => mb_substr($e->getMessage(), 0, 250),
                'body_html' => $final ? null : $row['body_html'],
            ], 'id = :id', ['id' => $id]);
            App::instance()->log('mail', 'Eroare trimitere', ['id' => $id, 'category' => $row['category'], 'attempt' => $attempts, 'err' => $e->getMessage()]);
            return $final ? 'failed' : 'retried';
        }
    }

    public static function marketingBlockReason(array $row): ?string
    {
        $db = App::instance()->db();
        if (!$row['contact_id']) {
            return 'Fără contact asociat';
        }
        $c = $db->one('SELECT * FROM {p}contacts WHERE id = :id', ['id' => $row['contact_id']]);
        if (!$c) {
            return 'Contact șters';
        }
        if (!Consent::eligible($c)) {
            return 'Contactul nu mai are consimțământ valid pentru marketing';
        }
        if (mb_strtolower((string) $c['email']) !== mb_strtolower((string) $row['to_email'])) {
            return 'Adresa contactului s-a schimbat';
        }
        if ($row['campaign_id']) {
            $st = $db->value('SELECT status FROM {p}campaigns WHERE id = :id', ['id' => $row['campaign_id']]);
            if (!in_array($st, ['sending', 'scheduled'], true)) {
                return 'Campania a fost oprită';
            }
        }
        return null;
    }

    /** @return array{0: string, 1: string, 2: array} subiect, html, antete */
    public static function render(array $row): array
    {
        $headers = [];
        $s = App::instance()->settings();
        $reply = (string) $s->group('mail', 'reply_to', '');
        if ($reply !== '' && filter_var($reply, FILTER_VALIDATE_EMAIL)) {
            $headers['Reply-To'] = $reply;
        }
        switch ($row['template']) {
            case 'report':
                $r = App::instance()->db()->one('SELECT * FROM {p}diagnostic_results WHERE id = :id', ['id' => $row['ref_id']]);
                if (!$r) {
                    throw new RuntimeException('Rezultatul diagnosticului nu mai există.');
                }
                $res = json_dec($r['result'], []);
                // Raportul se scrie în limba în care a fost completat diagnosticul.
                $html = \Radiant\Lang::with(($res['lang'] ?? 'ro') === 'en' ? 'en' : 'ro', static fn() => View::render('email/layout', [
                    'title' => t('Raportul tău Radarul Radiant'), 'preheader' => t('Observația principală și pasul pentru următoarele 7 zile.'),
                    'content' => View::partial('email/report', ['result' => $res, 'created' => $r['created_at']]),
                    'footer' => self::footerText(false),
                ]));
                return [$row['subject'], $html, $headers];
            case 'campaign':
                $camp = App::instance()->db()->one('SELECT * FROM {p}campaigns WHERE id = :id', ['id' => $row['campaign_id']]);
                $c = App::instance()->db()->one('SELECT * FROM {p}contacts WHERE id = :id', ['id' => $row['contact_id']]);
                if (!$camp || !$c) {
                    throw new RuntimeException('Campania sau contactul nu mai există.');
                }
                return self::renderCampaign($camp, $c, $headers);
            default:
                if ($row['body_html'] === null || $row['body_html'] === '') {
                    throw new RuntimeException('Mesajul nu mai are conținut.');
                }
                return [$row['subject'], (string) $row['body_html'], $headers];
        }
    }

    public static function renderCampaign(array $camp, array $contact, array $headers = []): array
    {
        $unsub = Consent::unsubscribeUrl((int) $contact['id'], (string) $contact['email']);
        $first = trim(explode(' ', (string) $contact['name'])[0] ?? '');
        $body = strtr(Sanitizer::html((string) $camp['body_html']), [
            '{{prenume}}' => e($first !== '' ? $first : 'Bună ziua'),
            '{{companie}}' => e((string) $contact['company']),
        ]);
        $html = View::render('email/layout', [
            'title' => $camp['subject'], 'preheader' => $camp['preheader'], 'content' => $body,
            'footer' => self::footerText(true), 'unsubscribe' => $unsub,
        ]);
        $headers['List-Unsubscribe'] = '<' . $unsub . '>';
        $headers['List-Unsubscribe-Post'] = 'List-Unsubscribe=One-Click';
        $headers['Precedence'] = 'bulk';
        return [$camp['subject'], $html, $headers];
    }

    /** @return array{message_id: string, response: string} */
    public static function transport(string $to, string $toName, string $subject, string $html, string $text, array $headers): array
    {
        $s = App::instance()->settings();
        $smtp = $s->get('smtp', []);
        $from = (string) $s->group('mail', 'from_email', '');
        $fromName = (string) $s->group('mail', 'from_name', 'Radiant Advanced Consulting');
        if ($from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Adresa expeditorului nu este configurată (Setări → E-mail).');
        }
        $transport = (string) ($smtp['transport'] ?? 'smtp');
        if ($transport === 'mail') {
            $domain = substr(strrchr($from, '@') ?: '@localhost', 1);
            $mid = bin2hex(random_bytes(12)) . '@' . $domain;
            $raw = Smtp::buildMessage($from, $fromName, $to, $toName, $subject, $html, $text, $headers, $mid);
            [$head, $body] = explode("\r\n\r\n", $raw, 2);
            $head = preg_replace('~^(To|Subject):.*\r\n~mi', '', $head . "\r\n") ?? '';
            $ok = @mail(Smtp::address($to, $toName), Smtp::encodeHeader($subject), $body, rtrim($head), '-f' . $from);
            if (!$ok) {
                throw new RuntimeException('Funcția mail() a serverului a refuzat mesajul.');
            }
            return ['message_id' => $mid, 'response' => 'mail(): acceptat local'];
        }
        if (empty($smtp['host'])) {
            throw new RuntimeException('SMTP nu este configurat (Setări → E-mail).');
        }
        $client = new Smtp((string) $smtp['host'], (int) ($smtp['port'] ?? 587), (string) ($smtp['encryption'] ?? 'tls'),
            (string) ($smtp['user'] ?? ''), (string) (Crypto::decrypt($smtp['pass_enc'] ?? null) ?? ''), 15, (bool) ($smtp['verify_peer'] ?? true));
        return $client->send($from, $fromName, $to, $toName, $subject, $html, $text, $headers);
    }

    /**
     * Trimite direct (fără coadă) un e-mail de test cu setările curente și întoarce dialogul SMTP.
     * @return array{ok: bool, message: string, transcript: string[]}
     */
    public static function testSend(string $to): array
    {
        $s = App::instance()->settings();
        $smtp = $s->get('smtp', []);
        $from = (string) $s->group('mail', 'from_email', '');
        $fromName = (string) $s->group('mail', 'from_name', 'Radiant Advanced Consulting');
        $html = View::render('email/layout', ['title' => 'E-mail de test', 'preheader' => '',
            'content' => '<p>Acesta este un mesaj de test trimis din administrarea site-ului. Dacă îl citești, setările de e-mail funcționează.</p>',
            'footer' => self::footerText(false)]);
        $text = Sanitizer::toText($html);
        if ($from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Adresa expeditorului nu este configurată.', 'transcript' => []];
        }
        if (($smtp['transport'] ?? 'smtp') === 'mail') {
            try {
                $r = self::transport($to, '', 'E-mail de test', $html, $text, []);
                return ['ok' => true, 'message' => $r['response'], 'transcript' => []];
            } catch (\Throwable $e) {
                return ['ok' => false, 'message' => $e->getMessage(), 'transcript' => []];
            }
        }
        if (empty($smtp['host'])) {
            return ['ok' => false, 'message' => 'Serverul SMTP nu este completat.', 'transcript' => []];
        }
        $client = new Smtp((string) $smtp['host'], (int) ($smtp['port'] ?? 587), (string) ($smtp['encryption'] ?? 'tls'),
            (string) ($smtp['user'] ?? ''), (string) (Crypto::decrypt($smtp['pass_enc'] ?? null) ?? ''), 15, (bool) ($smtp['verify_peer'] ?? true));
        try {
            $r = $client->send($from, $fromName, $to, '', 'E-mail de test', $html, $text, []);
            return ['ok' => true, 'message' => $r['response'], 'transcript' => $client->transcript()];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage(), 'transcript' => $client->transcript()];
        }
    }
}
