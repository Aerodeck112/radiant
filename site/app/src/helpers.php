<?php
/**
 * Funcții ajutătoare globale (escapare, URL-uri, formatare).
 */
declare(strict_types=1);

use Radiant\App;

function app(): App
{
    return App::instance();
}

/** Escapare HTML pentru text și atribute. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** Normalizează diacriticele românești la forma corectă (virgulă dedesubt). */
function ro_norm(string $s): string
{
    return strtr($s, ['ş' => 'ș', 'Ş' => 'Ș', 'ţ' => 'ț', 'Ţ' => 'Ț']);
}

/** URL absolut sau relativ față de rădăcina site-ului. */
function url(string $path = '/', bool $absolute = false, ?string $lang = null): string
{
    $base = App::hasInstance() ? app()->basePath() : '';
    $path = '/' . ltrim($path, '/');
    // Pe paginile în engleză, adresele publice românești devin /en/… (adresele /en/… rămân neschimbate).
    if (($lang ?? Radiant\Lang::current()) === 'en' && !Radiant\Lang::isEnPath(strtok($path, '?#') ?: '/')) {
        $path = Radiant\Lang::toEn($path) ?? $path;
    }
    if ($absolute && App::hasInstance()) {
        return app()->baseUrl() . $path;
    }
    return $base . $path;
}

function asset(string $path): string
{
    $file = RADIANT_ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr(md5((string) filemtime($file) . RADIANT_VERSION_CACHE), 0, 8) : '0';
    return url('/assets/' . ltrim($path, '/'), false, 'ro') . '?v=' . $v;
}

/** Text de interfață în limba paginii (cheia este textul românesc). */
function t(string $ro, array $vars = []): string
{
    return Radiant\Lang::t($ro, $vars);
}

function now_utc(): string
{
    return gmdate('Y-m-d H:i:s');
}

/** Formatează o dată UTC din DB în fusul orar configurat. */
function fmt_dt(?string $utc, string $format = 'd.m.Y H:i'): string
{
    if (!$utc) {
        return '—';
    }
    try {
        $tz = new DateTimeZone(App::hasInstance() ? app()->timezone() : 'Europe/Bucharest');
        $d = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
        return $d->setTimezone($tz)->format($format);
    } catch (Throwable) {
        return '—';
    }
}

function fmt_date(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $t = strtotime($date);
    return $t ? date('d.m.Y', $t) : '—';
}

/** Convertește o dată/oră locală (Europe/Bucharest) introdusă în formular în UTC pentru DB. */
function local_to_utc(string $local): ?string
{
    $local = trim($local);
    if ($local === '') {
        return null;
    }
    try {
        $tz = new DateTimeZone(App::hasInstance() ? app()->timezone() : 'Europe/Bucharest');
        $d = new DateTimeImmutable(str_replace('T', ' ', $local), $tz);
        return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    } catch (Throwable) {
        return null;
    }
}

function utc_to_local_input(?string $utc): string
{
    if (!$utc) {
        return '';
    }
    return fmt_dt($utc, 'Y-m-d\TH:i');
}

/** Formatare numerică românească: 1.234.567,8 */
function fmt_num(float|int $n, int $decimals = 0): string
{
    // Pe paginile în engleză: 1,250,000.5; în rest (inclusiv administrarea): 1.250.000,5
    return \Radiant\Lang::isEn() ? number_format((float) $n, $decimals, '.', ',') : number_format((float) $n, $decimals, ',', '.');
}

function fmt_money(float|int $n, string $currency = 'RON'): string
{
    return fmt_num($n, 0) . ' ' . $currency;
}

function str_limit(string $s, int $len): string
{
    return mb_strlen($s) > $len ? rtrim(mb_substr($s, 0, $len - 1)) . '…' : $s;
}

function slugify(string $s): string
{
    $s = ro_norm(mb_strtolower(trim($s)));
    $s = strtr($s, ['ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ț' => 't', 'é' => 'e', 'è' => 'e', 'ö' => 'o', 'ü' => 'u']);
    $s = preg_replace('~[^a-z0-9]+~', '-', $s) ?? '';
    return trim($s, '-') ?: 'pagina';
}

function json_enc(mixed $v): string
{
    return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

function json_dec(?string $s, mixed $default = []): mixed
{
    if ($s === null || $s === '') {
        return $default;
    }
    try {
        return json_decode($s, true, 512, JSON_THROW_ON_ERROR);
    } catch (Throwable) {
        return $default;
    }
}

/** JSON sigur pentru inserare într-un element <script type="application/json">. */
function json_script(mixed $v): string
{
    return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '{}';
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(\Radiant\Security\Csrf::token()) . '">';
}

/** Mască IP pentru jurnale (ultimul octet / ultimele 80 biți eliminați). */
function ip_masked(?string $ip): string
{
    if (!$ip) {
        return '';
    }
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return preg_replace('~\.\d+$~', '.0', $ip) ?? '';
    }
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $bin = inet_pton($ip);
        return $bin ? (string) inet_ntop(substr($bin, 0, 6) . str_repeat("\0", 10)) : '';
    }
    return '';
}

function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    // cPanel/LiteSpeed în spatele unui proxy local
    return strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

/** Încarcă un fișier PHP care returnează un tablou, fără a polua scope-ul. */
/**
 * Titlu pe rânduri: „|” marchează ruperea de rând pe ecrane late. Cuvintele românești cu cratimă
 * (s-ar, într-o, de-a) nu se despart niciodată la capăt de rând.
 */
function title_lines(string $t): string
{
    $keep = static fn(string $x): string => preg_replace('~(\S+-\S+)~u', '<span class="nowrap">$1</span>', e(trim($x))) ?? e(trim($x));
    return implode(' ', array_map(static fn($x) => '<span class="line">' . $keep($x) . '</span>', explode('|', $t)));
}

function load_php_array(string $file): array
{
    $v = is_file($file) ? (static fn() => require $file)() : [];
    return is_array($v) ? $v : [];
}

if (!defined('RADIANT_VERSION_CACHE')) {
    define('RADIANT_VERSION_CACHE', (string) (static fn() => require RADIANT_APP . '/version.php')());
}
