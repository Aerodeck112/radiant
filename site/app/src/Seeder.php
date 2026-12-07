<?php
declare(strict_types=1);

namespace Radiant;

use Radiant\Content\Pages;
use Radiant\Marketing\Consent;

/**
 * Încarcă conținutul de lansare la prima instalare. Fiecare pas verifică dacă datele există deja,
 * deci rularea repetată nu dublează și nu suprascrie conținutul editat.
 */
final class Seeder
{
    public function __construct(private readonly Db $db)
    {
    }

    public function run(array $overrides = []): array
    {
        $seed = require RADIANT_APP . '/seed/content.php';
        $done = [];
        $now = now_utc();

        // Setări: se scriu doar cele care lipsesc.
        $existing = array_column($this->db->all('SELECT name FROM {p}settings'), 'name');
        foreach ($seed['settings'] as $name => $value) {
            if (isset($overrides[$name]) && is_array($value)) {
                $value = array_replace($value, $overrides[$name]);
            }
            if (!in_array($name, $existing, true)) {
                $this->db->run('INSERT INTO {p}settings (name, value, updated_at) VALUES (:n, :v, :u)', ['n' => $name, 'v' => json_enc($value), 'u' => $now]);
            }
        }
        $done[] = 'setări';

        if (!(int) $this->db->value('SELECT COUNT(*) FROM {p}pipeline_stages')) {
            foreach ($seed['stages'] as $i => [$name, $kind]) {
                $this->db->insert('pipeline_stages', ['name' => $name, 'sort' => ($i + 1) * 10, 'kind' => $kind, 'active' => 1]);
            }
            $done[] = 'etape CRM';
        }

        foreach ($seed['system_pages'] as $key => $p) {
            $this->page($p['type'], $p['slug'], $p['c'], $key, 0, 1);
        }
        foreach ($seed['services'] as $i => $c) {
            $this->page('service', $c['slug'], $c, null, ($i + 1) * 10, 1);
        }
        foreach ($seed['courses'] as $i => $c) {
            $this->page('course', $c['slug'], $c, null, ($i + 1) * 10, 1);
        }
        foreach ($seed['articles'] as $i => $c) {
            $this->page('article', $c['slug'], $c, null, ($i + 1) * 10, 1);
        }
        foreach ($seed['article_drafts'] ?? [] as $i => $c) {
            // Titlurile propuse de client: ciorne nepublicate, de scris în administrare.
            $this->page('article', $c['slug'], $c, null, ($i + 51) * 10, 1, 'draft');
        }
        foreach ($seed['legal'] as $i => $l) {
            // Textele juridice sunt publicate ca să existe, dar rămân marcate „nevalidate”.
            $this->page('legal', $l['slug'], $l['c'], null, ($i + 1) * 10, 0);
        }
        $done[] = 'pagini';

        if (!(int) $this->db->value('SELECT COUNT(*) FROM {p}diagnostic_versions')) {
            $def = require RADIANT_APP . '/seed/diagnostic.php';
            $def['en'] = require RADIANT_APP . '/seed/diagnostic_en.php'; // textele în engleză, pe aceleași id-uri
            $this->db->insert('diagnostic_versions', [
                'version' => 1, 'status' => 'published', 'definition' => json_enc($def),
                'notes' => 'Versiunea de lansare', 'created_at' => $now, 'published_at' => $now,
            ]);
            $done[] = 'diagnostic v1';
        }

        Consent::currentText();

        if (!(int) $this->db->value('SELECT COUNT(*) FROM {p}segments')) {
            $segments = [
                'Interes: cursuri de vânzări' => ['interests' => ['curs_vanzari']],
                'Interes: management strategic' => ['interests' => ['coaching']],
                'Au cerut o ofertă' => ['request_types' => ['offer', 'course_offer']],
                'Firme cu 10–49 de angajați' => ['company_sizes' => ['10-49']],
                'Firme cu peste 50 de angajați' => ['company_sizes' => ['50-249', '250+']],
            ];
            foreach ($segments as $name => $rules) {
                $this->db->insert('segments', ['name' => $name, 'rules' => json_enc($rules), 'created_at' => $now]);
            }
            $done[] = 'segmente';
        }

        if (!(int) $this->db->value('SELECT COUNT(*) FROM {p}lists')) {
            $this->db->insert('lists', ['name' => 'Abonați materiale', 'description' => 'Persoanele care au confirmat abonarea de pe site.', 'created_at' => $now]);
        }

        if (!(int) $this->db->value('SELECT COUNT(*) FROM {p}email_templates')) {
            $this->db->insert('email_templates', [
                'name' => 'Articol nou', 'subject' => 'Un instrument de aplicat săptămâna aceasta',
                'body_html' => '<p>Bună, {{prenume}},</p><p>Am publicat un material nou despre [subiect]. Pe scurt: [ideea principală, în două fraze].</p><p><a href="[link articol]">Citește articolul</a></p><p>Dacă vrei să discutăm cum se aplică la {{companie}}, răspunde la acest mesaj.</p>',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $done[] = 'șablon e-mail';
        }
        return $done;
    }

    private function page(string $type, string $slug, array $c, ?string $systemKey, int $sort, int $validated, string $status = 'published'): void
    {
        $exists = $this->db->value('SELECT id FROM {p}pages WHERE type = :t AND slug = :s', ['t' => $type, 's' => $slug]);
        if ($exists || ($systemKey && $this->db->value('SELECT id FROM {p}pages WHERE system_key = :k', ['k' => $systemKey]))) {
            return;
        }
        unset($c['slug']);
        $c = Pages::sanitizeContent($c);
        $json = json_enc($c);
        $now = now_utc();
        $live = $status === 'published';
        $slugEn = $systemKey ? null : (($c['en']['slug'] ?? '') ?: null);
        if ($slugEn !== null && $this->db->value('SELECT id FROM {p}pages WHERE type = :t AND slug_en = :s', ['t' => $type, 's' => $slugEn])) {
            $slugEn = null;
        }
        $this->db->insert('pages', [
            'type' => $type, 'system_key' => $systemKey, 'slug' => $slug, 'slug_en' => $slugEn, 'status' => $status,
            'draft_json' => $json, 'published_json' => $live ? $json : null, 'sort' => $sort, 'noindex' => 0,
            'validated' => $validated, 'created_at' => $now, 'updated_at' => $now, 'published_at' => $live ? $now : null,
        ]);
    }
}
