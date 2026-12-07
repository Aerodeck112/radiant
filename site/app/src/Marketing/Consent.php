<?php
declare(strict_types=1);

namespace Radiant\Marketing;

use Radiant\App;
use Radiant\Audit;
use Radiant\Lang;
use Radiant\Mail\Mailer;
use Radiant\Security\Crypto;
use Radiant\View;

/**
 * Consimțământ pentru comunicări de marketing prin e-mail:
 *  - opțiune separată, nebifată implicit;
 *  - dublă confirmare prin e-mail (double opt-in), cu dovada opțiunii și versiunea textului acceptat;
 *  - dezabonare funcțională în fiecare mesaj; lista de suprimare împiedică reactivarea automată
 *    (reimport CSV, campanii deja programate, formulare care nu cer explicit abonarea).
 */
final class Consent
{
    public const PURPOSE = 'marketing_email';
    /** Textul în engleză are propriile versiuni (pagina /en/subscribe și formularele în engleză). */
    public const PURPOSE_EN = 'marketing_email_en';
    public const TOKEN_DAYS = 7;

    public const DEFAULT_TEXT = [
        'ro' => 'Vreau să primesc prin e-mail materiale, invitații și oferte de la Radiant Advanced Consulting. Pot renunța oricând, din linkul aflat în fiecare mesaj.',
        'en' => 'I want to receive materials, invitations and offers from Radiant Advanced Consulting by email. I can unsubscribe at any time using the link in every message.',
    ];

    public static function purpose(?string $lang = null): string
    {
        return ($lang ?? Lang::current()) === 'en' ? self::PURPOSE_EN : self::PURPOSE;
    }

    /** Versiunea activă a textului de consimțământ, în limba dată (implicit limba paginii). */
    public static function currentText(?string $lang = null): array
    {
        $lang = ($lang ?? Lang::current()) === 'en' ? 'en' : 'ro';
        $db = App::instance()->db();
        $purpose = self::purpose($lang);
        $t = $db->one('SELECT * FROM {p}consent_texts WHERE purpose = :p ORDER BY version DESC LIMIT 1', ['p' => $purpose]);
        if (!$t) {
            $id = $db->insert('consent_texts', ['purpose' => $purpose, 'version' => 1, 'body' => self::DEFAULT_TEXT[$lang], 'created_at' => now_utc()]);
            $t = $db->one('SELECT * FROM {p}consent_texts WHERE id = :id', ['id' => $id]);
        }
        return $t;
    }

    public static function isSuppressed(string $email): bool
    {
        return (bool) App::instance()->db()->value('SELECT 1 FROM {p}suppressions WHERE email_hash = :h', ['h' => Crypto::emailHash($email)]);
    }

    public static function eligible(array $contact): bool
    {
        return $contact['marketing_status'] === 'subscribed'
            && !empty($contact['email'])
            && filter_var($contact['email'], FILTER_VALIDATE_EMAIL)
            && !self::isSuppressed((string) $contact['email']);
    }

    private static function record(int $contactId, string $action, ?int $textId, string $source, bool $withClient = true): void
    {
        App::instance()->db()->insert('consents', [
            'contact_id' => $contactId, 'purpose' => self::PURPOSE, 'action' => $action, 'text_id' => $textId,
            'source' => mb_substr($source, 0, 120),
            'ip' => $withClient ? client_ip() : null,
            'user_agent' => $withClient ? mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255) : null,
            'created_at' => now_utc(),
        ]);
    }

    /** Persoana a bifat explicit opțiunea de marketing: trimitem e-mailul de confirmare. */
    public static function request(array $contact, string $source): void
    {
        self::sendRequest($contact, $source, true, true);
    }

    /**
     * Confirmare cerută de administrator la import (persoanele au cerut materialele în afara site-ului).
     * Mesajul se pune doar în coadă (trimis de cron); adresele suprimate sunt ignorate.
     */
    public static function requestFromImport(array $contact, string $source): bool
    {
        if (empty($contact['email']) || in_array($contact['marketing_status'], ['subscribed', 'pending'], true) || self::isSuppressed((string) $contact['email'])) {
            return false;
        }
        self::sendRequest($contact, $source, false, false);
        return true;
    }

    private static function sendRequest(array $contact, string $source, bool $withClient, bool $tryNow): void
    {
        if (empty($contact['email']) || $contact['marketing_status'] === 'subscribed') {
            return;
        }
        // Limba: a paginii pe care s-a cerut abonarea; la import, limba contactului.
        $lang = $withClient ? Lang::current() : (($contact['lang'] ?? 'ro') === 'en' ? 'en' : 'ro');
        $db = App::instance()->db();
        $text = self::currentText($lang);
        $token = Crypto::token(24);
        $db->insert('optin_tokens', [
            'contact_id' => $contact['id'], 'token_hash' => hash('sha256', $token), 'text_id' => $text['id'],
            'created_at' => now_utc(), 'expires_at' => gmdate('Y-m-d H:i:s', time() + self::TOKEN_DAYS * 86400),
        ]);
        $db->update('contacts', ['marketing_status' => 'pending', 'updated_at' => now_utc()], 'id = :id AND marketing_status <> :s',
            ['id' => $contact['id'], 's' => 'subscribed']);
        self::record((int) $contact['id'], 'requested', (int) $text['id'], $source, $withClient);
        $msg = Lang::with($lang, static function () use ($token, $text, $contact): array {
            $link = url('/abonare/confirmare/' . $token, true);
            $html = View::render('email/layout', [
                'title' => t('Confirmă abonarea'),
                'preheader' => t('Un singur clic pentru a confirma că vrei să primești materialele noastre.'),
                'content' => View::partial('email/optin', ['link' => $link, 'text' => $text['body'], 'days' => self::TOKEN_DAYS]),
                'footer' => Mailer::footerText(false),
            ]);
            return ['kind' => 'transactional', 'category' => 'optin', 'contact_id' => $contact['id'],
                'to_email' => $contact['email'], 'to_name' => $contact['name'], 'subject' => t('Confirmă abonarea la materialele Radiant'),
                'template' => 'raw', 'body_html' => $html];
        });
        $tryNow ? Mailer::queueAndTry($msg) : Mailer::queue($msg);
    }

    /** @return array|null contactul confirmat */
    public static function confirm(string $token): ?array
    {
        $db = App::instance()->db();
        $t = $db->one('SELECT * FROM {p}optin_tokens WHERE token_hash = :h', ['h' => hash('sha256', $token)]);
        if (!$t || $t['confirmed_at'] || strtotime($t['expires_at'] . ' UTC') < time()) {
            return null;
        }
        $c = $db->one('SELECT * FROM {p}contacts WHERE id = :id', ['id' => $t['contact_id']]);
        if (!$c || empty($c['email'])) {
            return null;
        }
        $db->tx(function ($db) use ($t, $c) {
            $db->update('optin_tokens', ['confirmed_at' => now_utc()], 'id = :id', ['id' => $t['id']]);
            $db->update('contacts', ['marketing_status' => 'subscribed', 'updated_at' => now_utc(), 'last_activity_at' => now_utc()], 'id = :id', ['id' => $c['id']]);
            // Confirmarea explicită înlocuiește o dezabonare anterioară.
            $db->delete('suppressions', 'email_hash = :h', ['h' => Crypto::emailHash((string) $c['email'])]);
            self::record((int) $c['id'], 'confirmed', (int) $t['text_id'], 'link confirmare e-mail');
        });
        Audit::log('consent.confirmed', 'contact', (string) $c['id'], [], null);
        return $db->one('SELECT * FROM {p}contacts WHERE id = :id', ['id' => $c['id']]);
    }

    public static function withdraw(int $contactId, string $source, bool $fromClient = true): void
    {
        $db = App::instance()->db();
        $c = $db->one('SELECT * FROM {p}contacts WHERE id = :id', ['id' => $contactId]);
        if (!$c) {
            return;
        }
        $db->tx(function ($db) use ($c, $source, $fromClient) {
            $db->update('contacts', ['marketing_status' => 'unsubscribed', 'updated_at' => now_utc()], 'id = :id', ['id' => $c['id']]);
            if (!empty($c['email'])) {
                $db->run('INSERT IGNORE INTO {p}suppressions (email_hash, reason, created_at) VALUES (:h, :r, :t)',
                    ['h' => Crypto::emailHash((string) $c['email']), 'r' => 'dezabonare', 't' => now_utc()]);
            }
            // Mesajele promoționale deja în coadă sunt oprite imediat.
            $db->run("UPDATE {p}email_queue SET status = 'skipped', last_error = 'Dezabonat înainte de trimitere', body_html = NULL
                WHERE contact_id = :c AND kind = 'marketing' AND status = 'queued'", ['c' => $c['id']]);
            $db->run('UPDATE {p}optin_tokens SET expires_at = :n WHERE contact_id = :c AND confirmed_at IS NULL', ['n' => now_utc(), 'c' => $c['id']]);
            self::record((int) $c['id'], 'withdrawn', null, $source, $fromClient);
        });
        Audit::log('consent.withdrawn', 'contact', (string) $contactId, ['source' => $source], $fromClient ? null : -1);
    }

    public static function unsubscribeSig(int $contactId, string $email): string
    {
        return substr(Crypto::hmac($contactId . '|' . mb_strtolower($email), 'unsub'), 0, 32);
    }

    public static function unsubscribeUrl(int $contactId, string $email): string
    {
        return url('/dezabonare/' . $contactId . '/' . self::unsubscribeSig($contactId, $email), true);
    }
}
