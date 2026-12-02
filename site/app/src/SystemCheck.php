<?php
declare(strict_types=1);

namespace Radiant;

/**
 * Verificări de mediu, folosite de instalator și de pagina „Stare sistem”.
 */
final class SystemCheck
{
    /** Extensii necesare: nume => [obligatorie, explicație] */
    public const EXTENSIONS = [
        'pdo_mysql' => [true, 'conexiunea la MySQL/MariaDB'],
        'mbstring' => [true, 'textul cu diacritice'],
        'json' => [true, 'setări și conținut'],
        'openssl' => [true, 'conexiuni securizate SMTP'],
        'sodium' => [true, 'criptare și semnătura actualizărilor'],
        'fileinfo' => [true, 'verificarea tipului real al fișierelor încărcate'],
        'gd' => [true, 'redimensionarea imaginilor'],
        'dom' => [true, 'curățarea conținutului editat'],
        'zip' => [true, 'actualizări și copii de siguranță'],
        'ctype' => [true, 'validări'],
        'curl' => [false, 'verificări HTTP din panou (opțional)'],
        'intl' => [false, 'sortare alfabetică în română (opțional)'],
    ];

    /** @return array<int, array{label:string, ok:bool|null, detail:string, required:bool}> */
    public static function requirements(): array
    {
        $rows = [];
        $rows[] = ['label' => 'PHP ' . RADIANT_MIN_PHP . ' sau mai nou', 'ok' => version_compare(PHP_VERSION, RADIANT_MIN_PHP, '>='),
            'detail' => 'Versiune detectată: ' . PHP_VERSION, 'required' => true];
        foreach (self::EXTENSIONS as $ext => [$req, $why]) {
            $rows[] = ['label' => 'Extensia ' . $ext, 'ok' => extension_loaded($ext), 'detail' => 'Pentru ' . $why, 'required' => $req];
        }
        $gd = function_exists('gd_info') ? gd_info() : [];
        $rows[] = ['label' => 'GD cu suport WebP', 'ok' => !empty($gd['WebP Support']), 'detail' => 'Pentru imagini optimizate; fără WebP se păstrează JPEG/PNG', 'required' => false];
        $rows[] = ['label' => 'Directorul site-ului permite scrierea', 'ok' => is_writable(RADIANT_APP), 'detail' => 'Necesar pentru app/storage-path.php', 'required' => true];
        $rows[] = ['label' => 'Directorul uploads permite scrierea', 'ok' => is_dir(RADIANT_ROOT . '/uploads') && is_writable(RADIANT_ROOT . '/uploads'), 'detail' => 'Pentru logo și imagini', 'required' => true];
        $rows[] = ['label' => 'Conexiune HTTPS', 'ok' => is_https(), 'detail' => is_https() ? 'Pagina este servită prin HTTPS' : 'Activează certificatul SSL (AutoSSL în cPanel) înainte de lansare', 'required' => false];
        $limit = self::bytes((string) ini_get('upload_max_filesize'));
        $rows[] = ['label' => 'Încărcare fișiere de cel puțin 8 MB', 'ok' => $limit >= 8 * 1024 * 1024, 'detail' => 'upload_max_filesize = ' . ini_get('upload_max_filesize'), 'required' => false];
        return $rows;
    }

    public static function requirementsOk(): bool
    {
        foreach (self::requirements() as $r) {
            if ($r['required'] && !$r['ok']) {
                return false;
            }
        }
        return true;
    }

    public static function bytes(string $v): int
    {
        $v = trim($v);
        $n = (int) $v;
        return match (strtolower(substr($v, -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }

    /**
     * Cere un URL și întoarce codul HTTP (null dacă cererea nu a putut fi făcută).
     * Verificarea TLS rămâne activă; un certificat invalid înseamnă „nu s-a putut verifica”.
     */
    public static function httpStatus(string $url, ?string &$body = null): ?int
    {
        $body = null;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'Radiant-SystemCheck', CURLOPT_RANGE => '0-2048']);
            $res = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);
            if ($res === false || $code === 0) {
                return null;
            }
            $body = (string) $res;
            return $code;
        }
        $ctx = stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true, 'follow_location' => 0, 'user_agent' => 'Radiant-SystemCheck']]);
        $res = @file_get_contents($url, false, $ctx, 0, 2048);
        $headers = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : ($http_response_header ?? []);
        if (!$headers || !preg_match('~^HTTP/\S+\s+(\d{3})~', (string) $headers[0], $m)) {
            return null;
        }
        $body = $res === false ? '' : $res;
        return (int) $m[1];
    }

    /**
     * Verifică faptul că fișierele private nu pot fi descărcate. Creează un fișier-test în locația privată
     * dacă aceasta se află în directorul public.
     * @return array<int, array{label:string, url:string, status:?int, ok:?bool}>
     */
    public static function protectedPaths(string $baseUrl, ?string $storage): array
    {
        $paths = [
            'Codul aplicației (app/version.php)' => '/app/version.php',
            'Configurația serverului (.htaccess)' => '/.htaccess',
            'Fișier de jurnal din app/' => '/app/seed/content.php',
            'Instalatorul după blocare' => '/install/',
        ];
        $root = rtrim(str_replace('\\', '/', (string) realpath(RADIANT_ROOT)), '/');
        if ($storage !== null) {
            $real = rtrim(str_replace('\\', '/', (string) realpath($storage)), '/');
            if ($real !== '' && str_starts_with($real . '/', $root . '/')) {
                $probe = $storage . '/logs/probe.txt';
                @mkdir(dirname($probe), 0750, true);
                @file_put_contents($probe, 'probe');
                $paths['Directorul privat (jurnale)'] = substr($real, strlen($root)) . '/logs/probe.txt';
            }
        }
        $out = [];
        foreach ($paths as $label => $p) {
            $url = rtrim($baseUrl, '/') . $p;
            $body = null;
            $code = self::httpStatus($url, $body);
            $ok = $code === null ? null : ($p === '/install/' ? $code >= 400 || ($code === 200 && str_contains((string) $body, 'deja instalat'))
                : ($code >= 400 || ($code === 200 && trim((string) $body) === '')));
            $out[] = ['label' => $label, 'url' => $p, 'status' => $code, 'ok' => $ok];
        }
        return $out;
    }

    /** Comanda de cron recomandată pentru calea detectată. */
    public static function cronCommand(): string
    {
        $php = '/usr/local/bin/php';
        foreach ([PHP_BINDIR . '/php', '/usr/local/bin/php', '/usr/bin/php'] as $cand) {
            if (@is_file($cand) && @is_executable($cand)) {
                $php = $cand;
                break;
            }
        }
        return '*/5 * * * * ' . $php . ' ' . RADIANT_APP . '/cli/cron.php >/dev/null 2>&1';
    }
}
