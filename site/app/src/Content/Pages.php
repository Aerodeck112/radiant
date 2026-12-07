<?php
declare(strict_types=1);

namespace Radiant\Content;

use Radiant\App;
use Radiant\Security\Sanitizer;

/**
 * Pagini: ciornă (draft_json) și versiune publicată (published_json).
 */
final class Pages
{
    public const TYPES = [
        'page' => 'Pagini',
        'service' => 'Domenii de consultanță',
        'course' => 'Programe și cursuri',
        'article' => 'Perspective (articole)',
        'legal' => 'Pagini juridice',
    ];

    public static function prefix(string $type): string
    {
        return match ($type) {
            'service' => '/consultanta/',
            'course' => '/programe/',
            'article' => '/perspective/',
            default => '/',
        };
    }

    public static function path(array $page): string
    {
        $map = ['home' => '/', 'how' => '/metodologie', 'about' => '/despre', 'contact' => '/contact', 'offer' => '/solicita-oferta',
            'services' => '/consultanta', 'courses' => '/programe', 'resources' => '/perspective', 'radar' => '/radar',
            'philosophy' => '/filosofie', 'lab' => '/business-lab',
            'tool' => '/instrumente/fisa-urmarire-oferte', 'newsletter' => '/abonare'];
        if (!empty($page['system_key']) && isset($map[$page['system_key']])) {
            return $map[$page['system_key']];
        }
        return self::prefix($page['type']) . $page['slug'];
    }

    /** Serviciile din prima versiune a site-ului și domeniul de consultanță în care au intrat. */
    public const LEGACY_SERVICES = [
        'business-coaching' => 'management-strategic',
        'managementul-echipei' => 'design-organizational',
        'sisteme-si-procese' => 'managementul-proceselor',
        'organizarea-vanzarilor' => 'vanzari-si-marketing',
        'training-comercial' => 'vanzari-si-marketing',
    ];

    /**
     * Adresele din prima versiune a site-ului (înainte de structura Filosofie / Consultanță / Metodologie / Perspective).
     * Întoarce noua adresă sau null. Funcționează și fără înregistrări în tabela de redirecționări.
     */
    public static function legacyPath(string $path): ?string
    {
        $fixed = ['/servicii' => '/consultanta', '/cum-lucram' => '/metodologie', '/resurse' => '/perspective'];
        if (isset($fixed[$path])) {
            return $fixed[$path];
        }
        if (preg_match('~^/servicii/([a-z0-9-]+)$~', $path, $m)) {
            return '/consultanta/' . (self::LEGACY_SERVICES[$m[1]] ?? $m[1]);
        }
        if (preg_match('~^/resurse/([a-z0-9-]+)$~', $path, $m)) {
            return '/perspective/' . $m[1];
        }
        return null;
    }

    public static function decode(array $row, bool $draft = false): array
    {
        $json = $draft || $row['published_json'] === null ? $row['draft_json'] : $row['published_json'];
        $c = json_dec($json, []);
        $row['c'] = is_array($c) ? $c + ['title' => '', 'lead' => '', 'blocks' => [], 'excerpt' => '', 'seo_title' => '', 'seo_description' => ''] : [];
        return $row;
    }

    /** Pagina publicată (sau ciorna, în modul previzualizare pentru utilizatori autorizați). */
    public static function find(string $type, string $slug, bool $preview = false): ?array
    {
        $row = App::instance()->db()->one('SELECT * FROM {p}pages WHERE type = :t AND slug = :s', ['t' => $type, 's' => $slug]);
        return self::visible($row, $preview);
    }

    public static function system(string $key, bool $preview = false): ?array
    {
        $row = App::instance()->db()->one('SELECT * FROM {p}pages WHERE system_key = :k', ['k' => $key]);
        return self::visible($row, $preview);
    }

    private static function visible(?array $row, bool $preview): ?array
    {
        if (!$row) {
            return null;
        }
        if ($preview) {
            return self::decode($row, true);
        }
        if ($row['status'] !== 'published' || $row['published_json'] === null) {
            return null;
        }
        return self::decode($row);
    }

    public static function listPublished(string $type, int $limit = 100): array
    {
        $order = $type === 'article' ? 'published_at DESC, id DESC' : 'sort ASC, id ASC';
        $rows = App::instance()->db()->all("SELECT * FROM {p}pages WHERE type = :t AND status = 'published' AND published_json IS NOT NULL ORDER BY $order LIMIT " . (int) $limit,
            ['t' => $type]);
        return array_map(static fn($r) => self::decode($r), $rows);
    }

    /** Sanitizează conținutul unei pagini venit din editor. */
    public static function sanitizeContent(array $c): array
    {
        $out = [
            'title' => mb_substr(ro_norm(trim((string) ($c['title'] ?? ''))), 0, 200),
            'title_lines' => mb_substr(ro_norm(trim((string) ($c['title_lines'] ?? ''))), 0, 240),
            'lead' => mb_substr(ro_norm(trim((string) ($c['lead'] ?? ''))), 0, 800),
            'excerpt' => mb_substr(ro_norm(trim((string) ($c['excerpt'] ?? ''))), 0, 400),
            'seo_title' => mb_substr(ro_norm(trim((string) ($c['seo_title'] ?? ''))), 0, 120),
            'seo_description' => mb_substr(ro_norm(trim((string) ($c['seo_description'] ?? ''))), 0, 300),
            'og_media_id' => (int) ($c['og_media_id'] ?? 0) ?: null,
            'meta' => [],
            'blocks' => [],
        ];
        foreach ((array) ($c['meta'] ?? []) as $k => $v) {
            if (is_string($k) && preg_match('~^[a-z_]{1,40}$~', $k)) {
                $out['meta'][$k] = is_array($v) ? array_values(array_filter(array_map(static fn($x) => mb_substr(ro_norm(trim((string) $x)), 0, 300), $v), 'strlen'))
                    : mb_substr(ro_norm(trim((string) $v)), 0, 1000);
            }
        }
        foreach ((array) ($c['blocks'] ?? []) as $b) {
            if (!is_array($b)) {
                continue;
            }
            $type = (string) ($b['type'] ?? 'section');
            switch ($type) {
                case 'section':
                    $out['blocks'][] = ['type' => 'section',
                        'kicker' => mb_substr(ro_norm(trim((string) ($b['kicker'] ?? ''))), 0, 120),
                        'heading' => mb_substr(ro_norm(trim((string) ($b['heading'] ?? ''))), 0, 200),
                        'html' => Sanitizer::html((string) ($b['html'] ?? ''))];
                    break;
                case 'steps':
                    $items = [];
                    foreach ((array) ($b['items'] ?? []) as $it) {
                        $t = mb_substr(ro_norm(trim((string) ($it['title'] ?? ''))), 0, 160);
                        if ($t === '') {
                            continue;
                        }
                        $items[] = ['title' => $t, 'text' => mb_substr(ro_norm(trim((string) ($it['text'] ?? ''))), 0, 800),
                            'deliverable' => mb_substr(ro_norm(trim((string) ($it['deliverable'] ?? ''))), 0, 300),
                            'en' => mb_substr(trim((string) ($it['en'] ?? '')), 0, 60)];
                    }
                    $out['blocks'][] = ['type' => 'steps', 'heading' => mb_substr(ro_norm(trim((string) ($b['heading'] ?? ''))), 0, 200), 'items' => $items];
                    break;
                case 'cta':
                    $url = Sanitizer::safeUrl((string) ($b['url'] ?? ''), true) ?? '/contact';
                    $out['blocks'][] = ['type' => 'cta',
                        'heading' => mb_substr(ro_norm(trim((string) ($b['heading'] ?? ''))), 0, 200),
                        'text' => mb_substr(ro_norm(trim((string) ($b['text'] ?? ''))), 0, 600),
                        'label' => mb_substr(ro_norm(trim((string) ($b['label'] ?? ''))), 0, 80) ?: 'Discută cu noi',
                        'url' => $url];
                    break;
                case 'tool_sheet':
                case 'radar_cta':
                    $out['blocks'][] = ['type' => $type, 'heading' => mb_substr(ro_norm(trim((string) ($b['heading'] ?? ''))), 0, 200)];
                    break;
            }
        }
        return $out;
    }

    public static function readingMinutes(array $c): int
    {
        $text = '';
        foreach ($c['blocks'] ?? [] as $b) {
            $text .= ' ' . Sanitizer::toText((string) ($b['html'] ?? '')) . ' ' . ($b['heading'] ?? '');
        }
        return max(1, (int) round(str_word_count(strtr($text, ['ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ț' => 't'])) / 200));
    }
}
