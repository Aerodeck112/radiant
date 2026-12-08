<?php
declare(strict_types=1);

namespace Radiant;

use Radiant\Content\Pages;

/**
 * Aducerea conținutului unui site deja instalat la versiunea 1.1.0 (apelată din migrația 0003).
 *
 * Reguli:
 *  - nimic din ce a fost editat în administrare nu se suprascrie: o pagină editată (updated_by completat)
 *    primește doar versiunea în engleză, dacă nu o are deja;
 *  - paginile neatinse din conținutul inițial (updated_by gol) sunt aduse la textele noi, în română și engleză;
 *  - site-urile instalate înainte de structura Filosofie / Consultanță / Metodologie / Perspective primesc
 *    paginile noi, prima pagină nouă (cea veche rămâne în istoricul primei pagini) și meniurile noi
 *    (cele vechi rămân în setările menu_main_v1 / menu_footer_v1); vechile pagini de servicii trec în ciornă,
 *    iar adresele lor trimit (301) spre domeniile noi.
 *  - poate rula de mai multe ori fără efect secundar.
 */
final class Upgrade
{
    /** @var string[] */
    public array $notes = [];

    public function __construct(private readonly Db $db)
    {
    }

    public function toV110(): array
    {
        if (!(int) $this->db->value('SELECT COUNT(*) FROM {p}pages')) {
            return $this->notes; // instalare nouă: conținutul se încarcă imediat după, de Seeder
        }
        $seed = require RADIANT_APP . '/seed/content.php';
        $preV2 = !$this->db->value("SELECT id FROM {p}pages WHERE system_key = 'philosophy'");

        // 1. Ce lipsește din conținutul inițial (pagini noi, setări noi precum home_en).
        (new Seeder($this->db))->run();

        // 2. Paginile din conținutul inițial: texte noi pentru cele neatinse, engleza pentru toate.
        $items = [];
        foreach ($seed['system_pages'] as $key => $p) {
            $items[] = [$p['type'], $p['slug'], $p['c'], $key];
        }
        foreach (['services' => 'service', 'courses' => 'course', 'articles' => 'article', 'article_drafts' => 'article'] as $list => $type) {
            foreach ($seed[$list] as $c) {
                $items[] = [$type, $c['slug'], $c, null];
            }
        }
        foreach ($seed['legal'] as $l) {
            $items[] = ['legal', $l['slug'], $l['c'], null];
        }
        $refreshed = $translated = 0;
        foreach ($items as [$type, $slug, $c, $key]) {
            $row = $key !== null
                ? $this->db->one('SELECT * FROM {p}pages WHERE system_key = :k', ['k' => $key])
                : $this->db->one('SELECT * FROM {p}pages WHERE type = :t AND slug = :s', ['t' => $type, 's' => $slug]);
            if (!$row) {
                continue;
            }
            unset($c['slug']);
            $clean = Pages::sanitizeContent($c);
            $set = [];
            if ($row['updated_by'] === null) {
                $json = json_enc($clean);
                if ($row['draft_json'] !== $json) {
                    $set['draft_json'] = $json;
                    if ($row['published_json'] !== null) {
                        $set['published_json'] = $json;
                    }
                    $refreshed++;
                }
                if ($key !== null && $row['slug'] !== $slug && !$this->db->value('SELECT id FROM {p}pages WHERE type = :t AND slug = :s', ['t' => $type, 's' => $slug])) {
                    $set['slug'] = $slug;
                }
            } elseif (isset($clean['en'])) {
                foreach (['draft_json', 'published_json'] as $col) {
                    if ($row[$col] === null) {
                        continue;
                    }
                    $cur = json_dec($row[$col], []);
                    if (is_array($cur) && !Pages::hasEn($cur)) {
                        $cur['en'] = $clean['en'];
                        $set[$col] = json_enc($cur);
                    }
                }
                if ($set) {
                    $translated++;
                }
            }
            $slugEn = $key === null ? ($clean['en']['slug'] ?? '') : '';
            if ($slugEn !== '' && empty($row['slug_en'])
                && !$this->db->value('SELECT id FROM {p}pages WHERE type = :t AND slug_en = :s', ['t' => $type, 's' => $slugEn])) {
                $set['slug_en'] = $slugEn;
            }
            if ($set) {
                $this->db->update('pages', $set, 'id = :id', ['id' => $row['id']]);
            }
        }
        $this->notes[] = "Pagini aduse la textele noi: $refreshed; pagini editate care au primit traducerea în engleză: $translated.";

        // 3. Serviciile din prima versiune: în ciornă (conținutul rămâne în administrare).
        $legacy = array_keys(Pages::LEGACY_SERVICES);
        $in = implode(',', array_map(fn($s) => $this->db->pdo->quote($s), $legacy));
        $n = $this->db->run("UPDATE {p}pages SET status = 'draft' WHERE type = 'service' AND status = 'published' AND slug IN ($in)")->rowCount();
        if ($n) {
            $this->notes[] = "Servicii din prima versiune trecute în ciornă: $n (adresele lor trimit spre domeniile noi).";
        }

        // 4. Prima pagină din prima versiune → structura nouă (cea veche rămâne în istoric).
        $st = new Settings($this->db);
        $home = $st->get('home', []);
        if (!is_array($home) || !isset($home['reflection'])) {
            $hist = (array) $st->get('home_history', []);
            array_unshift($hist, ['at' => now_utc(), 'by' => 'Actualizarea 1.1.0', 'data' => $home]);
            $st->set('home_history', array_slice($hist, 0, 10));
            $st->set('home', $seed['settings']['home']);
            $st->set('home_draft', null);
            $this->notes[] = 'Prima pagină a primit structura nouă; versiunea veche este în istoricul primei pagini.';
        }
        if (!$st->get('home_en')) {
            $st->set('home_en', $seed['settings']['home_en']);
        }

        // 5. Meniurile: cele cu adrese din prima versiune sunt înlocuite (copie în menu_*_v1); celelalte primesc etichetele în engleză.
        foreach (['menu_main', 'menu_footer'] as $m) {
            $menu = $st->get($m, []);
            $menu = is_array($menu) ? $menu : [];
            $old = array_filter($menu, static fn($it) => Pages::legacyPath((string) ($it['url'] ?? '')) !== null);
            if ($old) {
                $st->set($m . '_v1', $menu);
                $st->set($m, $seed['settings'][$m]);
                $this->notes[] = "Meniul $m a fost înlocuit cu cel nou (copie: {$m}_v1).";
                continue;
            }
            $changed = false;
            foreach ($menu as &$it) {
                $label = $seed['menu_labels_en'][(string) ($it['url'] ?? '')] ?? null;
                if ($label !== null && trim((string) ($it['label_en'] ?? '')) === '') {
                    $it['label_en'] = $label;
                    $changed = true;
                }
            }
            unset($it);
            if ($changed) {
                $st->set($m, $menu);
            }
        }

        // 6. Grupurile de setări: cheile noi (ex. contact.linkedin, seo.home_title_en) se adaugă, valorile existente rămân.
        foreach ($seed['settings'] as $name => $value) {
            if (str_starts_with($name, 'home') || str_starts_with($name, 'menu_') || !is_array($value) || array_is_list($value)) {
                continue;
            }
            $cur = $st->get($name);
            if (is_array($cur) && !array_is_list($cur)) {
                $merged = $cur + $value;
                if ($merged !== $cur) {
                    $st->set($name, $merged);
                }
            }
        }

        // 7. Radarul: textele în engleză.
        $this->notes = array_merge($this->notes, \Radiant\Diagnostic\Versions::addEnglish($this->db));

        // 8. Regula clientului: numele unei persoane nu apare pe site.
        $n = $this->removePersonName();
        if ($n) {
            $this->notes[] = "Numele reprezentantului a fost scos de pe site ($n înregistrări): butoanele spun acum „Discută cu un reprezentant Radiant Consulting”.";
        }

        if ($preV2) {
            $this->notes[] = 'Site instalat înainte de structura nouă: au fost adăugate paginile Filosofie, Business Lab și cele 8 domenii de consultanță.';
        }
        Lang::flush();
        return $this->notes;
    }

    /** Instrumentele Business Lab disponibile din v1.2.0: denumire → adresă. */
    public const LAB_TOOLS = [
        'Maturity Assessment' => '/business-lab/maturitate',
        'Business Simulators' => '/business-lab/simulatoare',
        'Business Benchmark' => '/business-lab/benchmark',
    ];

    /** Textele „în dezvoltare” din conținutul inițial anterior → textele noi (se înlocuiesc doar dacă au rămas neschimbate). */
    public const LAB_TEXTS = [
        'Business Diagnostic este disponibil acum. Celelalte instrumente sunt în dezvoltare.' => 'Toate cele patru instrumente sunt disponibile. Rezultatul apare pe ecran, fără cont și fără adresă de e-mail.',
        'The Business Diagnostic is available now. The other tools are in development.' => 'All four tools are available. The result appears on screen, with no account and no email address.',
        'Radiant Business Lab: Business Diagnostic (Radarul Radiant) și instrumente de lucru pentru companii. Alte instrumente sunt în dezvoltare.' => 'Radiant Business Lab: Business Diagnostic (Radarul Radiant), Maturity Assessment, Business Simulators și Business Benchmark. Instrumente interactive pentru companii, fără cont.',
        'Radiant Business Lab: the Business Diagnostic (the Radiant Radar) and working tools for companies. Other tools are in development.' => 'Radiant Business Lab: the Business Diagnostic (the Radiant Radar), Maturity Assessment, Business Simulators and Business Benchmark. Interactive tools for companies, no account needed.',
    ];

    /**
     * v1.2.0: Maturity Assessment, Business Simulators și Business Benchmark devin disponibile.
     * Cardurile fără adresă primesc adresa instrumentului (în prima pagină, română și engleză, inclusiv ciornele);
     * nota „în dezvoltare” și descrierea paginii Business Lab se schimbă doar dacă au rămas textele inițiale.
     * O adresă completată deja în administrare nu se schimbă. Idempotentă.
     */
    public function toV120(): array
    {
        if (!(int) $this->db->value('SELECT COUNT(*) FROM {p}pages')) {
            return $this->notes; // instalare nouă: conținutul inițial are deja adresele
        }
        $st = new Settings($this->db);
        $cards = 0;
        foreach (['home', 'home_en', 'home_draft', 'home_en_draft'] as $key) {
            $h = $st->get($key);
            if (!is_array($h) || !isset($h['lab']) || !is_array($h['lab'])) {
                continue;
            }
            $new = $h;
            foreach ((array) ($new['lab']['tools'] ?? []) as $i => $tool) {
                $url = self::LAB_TOOLS[trim((string) ($tool['name'] ?? ''))] ?? null;
                if ($url !== null && trim((string) ($tool['url'] ?? '')) === '') {
                    $new['lab']['tools'][$i]['url'] = $url;
                    $cards++;
                }
            }
            if (isset($new['lab']['note']) && is_string($new['lab']['note'])) {
                $new['lab']['note'] = strtr($new['lab']['note'], self::LAB_TEXTS);
            }
            if ($new !== $h) {
                $st->set($key, $new);
            }
        }
        $walk = static function (mixed $v) use (&$walk): mixed {
            if (is_string($v)) {
                return strtr($v, self::LAB_TEXTS);
            }
            if (is_array($v)) {
                foreach ($v as $k => $item) {
                    $v[$k] = $walk($item);
                }
            }
            return $v;
        };
        foreach ($this->db->all("SELECT id, draft_json, published_json FROM {p}pages WHERE system_key = 'lab'") as $r) {
            $upd = [];
            foreach (['draft_json', 'published_json'] as $col) {
                $data = $r[$col] === null || $r[$col] === '' ? null : json_decode((string) $r[$col], true);
                if (is_array($data)) {
                    $new = $walk($data);
                    if ($new !== $data) {
                        $upd[$col] = json_enc($new);
                    }
                }
            }
            if ($upd) {
                $this->db->update('pages', $upd, 'id = :id', ['id' => $r['id']]);
            }
        }
        if ($cards) {
            $this->notes[] = "Business Lab: Maturity Assessment, Business Simulators și Business Benchmark sunt disponibile ($cards carduri au primit adresa instrumentului).";
        }
        return $this->notes;
    }

    /** Formulările din versiunile anterioare care numeau o persoană → formulări despre firmă. */
    public const NAME_REPLACEMENTS = [
        'Discută cu Angelo' => 'Discută cu un reprezentant Radiant Consulting',
        'Talk to Angelo' => 'Talk to a Radiant Consulting representative',
        'este un cabinet de consultanță condus de Angelo Daniel Mitache.' => 'este un cabinet de consultanță.',
        'este condusă de Angelo Daniel Mitache.' => 'este un cabinet de consultanță.',
        ', condusă de Angelo Daniel Mitache:' => ':',
        'cu Angelo Daniel Mitache.' => 'cu un reprezentant Radiant Consulting.',
        'is a consulting firm led by Angelo Daniel Mitache.' => 'is a consulting firm.',
        ', led by Angelo Daniel Mitache:' => ':',
        'with Angelo Daniel Mitache.' => 'with a Radiant Consulting representative.',
    ];

    /**
     * Regula clientului: pe site nu apare numele unei persoane (nici în butoane, nici în texte).
     * Înlocuiește formulările cunoscute din conținutul salvat (pagini, revizii, setări), inclusiv în paginile
     * editate; scoate prenumele folosit în butoane și titlul biografiei cu numele. Idempotentă.
     * Întoarce numărul de înregistrări modificate.
     */
    public function removePersonName(): int
    {
        $walk = static function (mixed $v) use (&$walk): mixed {
            if (is_string($v)) {
                return strtr($v, self::NAME_REPLACEMENTS);
            }
            if (is_array($v)) {
                foreach ($v as $k => $item) {
                    $v[$k] = $walk($item);
                }
            }
            return $v;
        };
        $fix = static function (?string $json) use ($walk): ?string {
            if ($json === null || $json === '') {
                return $json;
            }
            $data = json_decode($json, true);
            return $data === null ? $json : json_enc($walk($data));
        };
        $changed = 0;
        foreach ($this->db->all("SELECT id, draft_json, published_json FROM {p}pages WHERE draft_json LIKE '%Angelo%' OR published_json LIKE '%Angelo%'") as $r) {
            $this->db->update('pages', ['draft_json' => $fix($r['draft_json']), 'published_json' => $fix($r['published_json'])], 'id = :id', ['id' => $r['id']]);
            $changed++;
        }
        foreach ($this->db->all("SELECT id, data FROM {p}page_revisions WHERE data LIKE '%Angelo%'") as $r) {
            $this->db->update('page_revisions', ['data' => $fix($r['data'])], 'id = :id', ['id' => $r['id']]);
            $changed++;
        }
        $st = new Settings($this->db);
        foreach ($this->db->all("SELECT name, value FROM {p}settings WHERE value LIKE '%Angelo%' OR name IN ('company', 'about')") as $r) {
            $data = json_decode((string) $r['value'], true);
            if (!is_array($data)) {
                continue;
            }
            $new = $walk($data);
            if ($r['name'] === 'company') {
                unset($new['cta_name']);
            }
            if ($r['name'] === 'about') {
                foreach (['bio_title', 'bio_title_en'] as $k) {
                    if (isset($new[$k]) && preg_match('~angelo|mitache~i', (string) $new[$k])) {
                        $new[$k] = '';
                    }
                }
            }
            if ($new !== $data) {
                $st->set((string) $r['name'], $new);
                $changed++;
            }
        }
        return $changed;
    }
}
