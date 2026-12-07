<?php
declare(strict_types=1);

namespace Radiant\Controllers\Admin;

use Radiant\Content\Media;
use Radiant\Content\Pages;
use Radiant\Controllers\PublicController;
use Radiant\Http\Response;
use Radiant\Security\Sanitizer;
use Radiant\Security\Session;
use RuntimeException;

/**
 * Conținut: pagini și articole (ciornă → publicare, revizii), prima pagină, meniuri, imagini, redirecționări.
 * Toate formularele funcționează fără JavaScript; scriptul admin-content.js adaugă doar comodități.
 */
final class ContentController extends AdminController
{
    /** Blocuri pe care editorul le poate adăuga. */
    public const BLOCKS = [
        'section' => 'Secțiune de text',
        'steps' => 'Pași (etape numerotate)',
        'cta' => 'Îndemn la acțiune',
        'tool_sheet' => 'Fișa de urmărire a ofertelor',
        'radar_cta' => 'Trimitere către Radar',
    ];

    /** Câmpuri suplimentare pe tip de pagină: cheie => [etichetă, tip, indiciu] */
    public const META = [
        'course' => [
            'audience_short' => ['Public (scurt, în listă)', 'text', 'Ex.: Agenți de vânzări B2B'],
            'audience' => ['Pentru cine', 'textarea', ''],
            'format' => ['Format', 'textarea', ''],
            'group' => ['Grup', 'textarea', ''],
            'situations' => ['Situații exersate', 'list', 'Câte o situație pe rând.'],
        ],
        'article' => [
            'category' => ['Categorie', 'text', 'Ex.: Vânzări, Organizare, Măsurare'],
            'todo' => ['Notă internă „de completat”', 'textarea', 'Nu apare pe site. Ștergeți nota după ce textul este complet.'],
        ],
        'service' => [
            'en' => ['Denumirea în engleză', 'text', 'Apare deasupra titlului, ex.: Strategic Management'],
            'todo' => ['Notă internă „de completat”', 'textarea', 'Nu apare pe site. Cât timp există, domeniul este marcat „de completat” în administrare.'],
        ],
    ];

    /** Primele segmente de adresă ocupate de site; paginile simple nu le pot folosi. */
    private const RESERVED = ['admin', 'abonare', 'business-lab', 'consultanta', 'contact', 'cron', 'cum-lucram', 'despre', 'filosofie', 'metodologie', 'perspective', 'dezabonare', 'instrumente', 'programe',
        'radar', 'resurse', 'servicii', 'solicita-oferta', 'webhook', 'app', 'assets', 'install', 'recover', 'uploads', 'acasa',
        'robots-txt', 'sitemap-xml', 'radiant', 'confirmare', 'api', 'en'];

    private const STATUS = ['published' => 'Publicate', 'draft' => 'Ciorne', 'changed' => 'Cu modificări nepublicate', 'todo' => 'De completat',
        'en_review' => 'Engleza de verificat', 'en_missing' => 'Fără versiune în engleză'];

    /** Traducerea în engleză este propusă și încă neconfirmată (en.review = true). */
    public const EN_REVIEW_SQL = "draft_json LIKE '%\"review\":true%'";

    /** Condiția SQL pentru conținutul cu notă internă „de completat” (meta.todo nevid). */
    public const TODO_SQL = "draft_json LIKE '%\"todo\":\"_%'";

    // ------------------------------------------------------------------ listă

    public function index(): Response
    {
        $this->guard('content');
        $type = (string) ($this->req->query['tip'] ?? '');
        $status = (string) ($this->req->query['stare'] ?? '');
        $q = trim($this->req->str('q', 80));
        $where = ['1=1'];
        $p = [];
        if (isset(Pages::TYPES[$type])) {
            $where[] = 'type = :t';
            $p['t'] = $type;
        } else {
            $type = '';
        }
        if ($status === 'published') {
            $where[] = "status = 'published'";
        } elseif ($status === 'draft') {
            $where[] = "status <> 'published'";
        } elseif ($status === 'changed') {
            $where[] = "status = 'published' AND (published_json IS NULL OR draft_json <> published_json)";
        } elseif ($status === 'todo') {
            $where[] = self::TODO_SQL;
        } elseif ($status === 'en_review') {
            $where[] = self::EN_REVIEW_SQL;
        } elseif ($status === 'en_missing') {
            $where[] = "draft_json NOT LIKE '%\"en\":{%'";
        } else {
            $status = '';
        }
        if ($q !== '') {
            $where[] = '(slug LIKE :q1 OR draft_json LIKE :q2)';
            $p['q1'] = $p['q2'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        $w = implode(' AND ', $where);
        [$rows, $pg] = $this->paginate("SELECT COUNT(*) FROM {p}pages WHERE $w",
            "SELECT * FROM {p}pages WHERE $w ORDER BY FIELD(type,'page','service','course','article','legal'), system_key IS NULL, sort, updated_at DESC", $p, 30);
        $rows = array_map(static fn($r) => Pages::decode($r, true), $rows);
        $counts = [];
        foreach ($this->app->db()->all('SELECT type, COUNT(*) n FROM {p}pages GROUP BY type') as $r) {
            $counts[$r['type']] = (int) $r['n'];
        }
        return $this->view('admin/content/index', ['rows' => $rows, 'pg' => $pg, 'type' => $type, 'status' => $status, 'q' => $q,
            'counts' => $counts, 'statuses' => self::STATUS], 'Pagini și articole', 'content', ['scripts' => ['admin-content.js']]);
    }

    // ------------------------------------------------------------------ creare

    public function create(): Response
    {
        $this->guard('content');
        $type = $this->req->param('type');
        if (!isset(Pages::TYPES[$type])) {
            $this->notFound();
        }
        $values = ['title' => '', 'slug' => ''];
        $errors = [];
        if ($this->req->isPost()) {
            $values['title'] = $this->in('title', 200);
            $values['slug'] = $this->in('slug', 160);
            if (mb_strlen($values['title']) < 3) {
                $errors['title'] = 'Scrie un titlu de cel puțin 3 caractere.';
            }
            if ($values['slug'] === '') {
                $values['slug'] = slugify($values['title']);
            }
            if ($e = $this->slugProblem($type, $values['slug'], 0)) {
                $errors['slug'] = $e;
            }
            if (!$errors) {
                $c = ['title' => $values['title'], 'blocks' => [['type' => 'section', 'kicker' => '', 'heading' => '', 'html' => '']]];
                if ($type === 'service' || $type === 'course') {
                    $c['blocks'][] = ['type' => 'cta', 'heading' => '', 'text' => '', 'label' => '', 'url' => '/contact'];
                }
                $content = Pages::sanitizeContent($c);
                $db = $this->app->db();
                $id = $db->insert('pages', [
                    'type' => $type, 'slug' => $values['slug'], 'status' => 'draft', 'draft_json' => json_enc($content),
                    'published_json' => null, 'sort' => (int) $db->value('SELECT COALESCE(MAX(sort),0)+10 FROM {p}pages WHERE type = :t', ['t' => $type]),
                    'noindex' => 0, 'validated' => 0, 'created_at' => now_utc(), 'updated_at' => now_utc(), 'updated_by' => $this->user['id'],
                ]);
                $this->revision($id, 'create', $content);
                $this->audit('page.create', 'page', (string) $id, ['type' => $type, 'slug' => $values['slug']]);
                return $this->back('/admin/continut/' . $id, 'Ciorna a fost creată. Completează conținutul și publică pagina când este gata.');
            }
        }
        return $this->view('admin/content/create', ['type' => $type, 'values' => $values, 'errors' => $errors],
            'Adaugă: ' . mb_strtolower(Pages::TYPES[$type]), 'content', ['scripts' => ['admin-content.js']])->withStatus($errors ? 422 : 200);
    }

    // ------------------------------------------------------------------ editare

    public function edit(): Response
    {
        $u = $this->guard('content');
        $db = $this->app->db();
        $id = (int) $this->req->param('id');
        $row = $db->one('SELECT * FROM {p}pages WHERE id = :id', ['id' => $id]) ?? $this->notFound();
        $page = Pages::decode($row, true);
        $c = $page['c'];
        $errors = [];
        $isAdmin = $u['role'] === 'admin';
        $system = !empty($row['system_key']);
        // Fila „English”: aceeași pagină, conținutul de sub cheia „en”. Fără traducere, câmpurile pornesc de la textul românesc.
        $en = ($this->req->query['limba'] ?? '') === 'en';
        $full = json_dec($row['draft_json'], []);
        $full = is_array($full) ? $full : [];
        $hasEn = Pages::hasEn($full);
        if ($en) {
            $c = ($hasEn ? $full['en'] : $c) + ['title' => '', 'title_lines' => '', 'lead' => '', 'excerpt' => '', 'seo_title' => '', 'seo_description' => '', 'meta' => [], 'blocks' => []];
        }
        $self = '/admin/continut/' . $id . ($en ? '?limba=en' : '');

        if ($this->req->isPost()) {
            $do = $this->in('do', 40);
            // Acțiuni care nu trimit conținutul
            if ($do === 'restore') {
                $rev = $db->one('SELECT * FROM {p}page_revisions WHERE id = :r AND page_id = :p', ['r' => $this->req->int('rev'), 'p' => $id]) ?? $this->notFound();
                $data = Pages::sanitizeContent(json_dec($rev['data'], []));
                $last = $db->value('SELECT data FROM {p}page_revisions WHERE page_id = :p ORDER BY id DESC LIMIT 1', ['p' => $id]);
                if ($last !== $row['draft_json']) {
                    $this->revision($id, 'save', json_dec($row['draft_json'], [])); // ciorna curentă rămâne în istoric
                }
                $db->update('pages', ['draft_json' => json_enc($data), 'updated_at' => now_utc(), 'updated_by' => $u['id']], 'id = :id', ['id' => $id]);
                $this->revision($id, 'restore', $data);
                $this->audit('page.restore', 'page', (string) $id, ['revision' => (int) $rev['id']]);
                return $this->back('/admin/continut/' . $id, 'Versiunea din ' . fmt_dt($rev['created_at']) . ' a fost încărcată în ciornă. Verific-o și publică dacă e corectă.');
            }
            if ($do === 'unpublish') {
                if ($system) {
                    return $this->back('/admin/continut/' . $id, 'Paginile de sistem nu pot fi retrase de pe site; le poți doar modifica.', 'err');
                }
                $db->update('pages', ['status' => 'draft', 'updated_at' => now_utc(), 'updated_by' => $u['id']], 'id = :id', ['id' => $id]);
                $this->audit('page.unpublish', 'page', (string) $id);
                return $this->back('/admin/continut/' . $id, 'Pagina a fost retrasă de pe site. Rămâne salvată ca ciornă.', 'warn');
            }
            if ($do === 'delete_en') {
                unset($full['en']);
                $db->update('pages', ['draft_json' => json_enc($full), 'slug_en' => null, 'updated_at' => now_utc(), 'updated_by' => $u['id']], 'id = :id', ['id' => $id]);
                $this->revision($id, 'save', $full);
                $this->audit('page.delete_en', 'page', (string) $id);
                \Radiant\Lang::flush();
                return $this->back('/admin/continut/' . $id, 'Versiunea în engleză a fost scoasă din ciornă. Apasă „Publică” ca să dispară și de pe site.', 'warn');
            }
            if ($do === 'discard') {
                if ($row['published_json'] === null) {
                    return $this->back('/admin/continut/' . $id);
                }
                $db->update('pages', ['draft_json' => $row['published_json'], 'updated_at' => now_utc()], 'id = :id', ['id' => $id]);
                $this->audit('page.discard_draft', 'page', (string) $id);
                return $this->back('/admin/continut/' . $id, 'Modificările nepublicate au fost anulate.');
            }
            if ($do === 'delete') {
                if ($system) {
                    return $this->back('/admin/continut/' . $id, 'Paginile de sistem nu pot fi șterse.', 'err');
                }
                $path = Pages::path($row);
                $db->tx(function ($db) use ($id, $path) {
                    $db->delete('page_revisions', 'page_id = :id', ['id' => $id]);
                    $db->delete('pages', 'id = :id', ['id' => $id]);
                    $db->delete('redirects', 'target = :t', ['t' => $path]); // ar duce acum la o pagină inexistentă
                });
                $this->audit('page.delete', 'page', (string) $id, ['type' => $row['type'], 'slug' => $row['slug']]);
                return $this->back('/admin/continut?tip=' . $row['type'], 'Pagina „' . $c['title'] . '” a fost ștearsă.', 'warn');
            }

            // Restul acțiunilor pornesc de la conținutul trimis (nimic din ce s-a scris nu se pierde).
            $posted = $this->postedContent($row['type'], $c);
            $op = $this->in('op', 40);
            $anchor = '';
            if ($op !== '') {
                [$posted, $anchor] = $this->blockOp($posted, $op);
            }
            $slugEn = null;
            if ($en) {
                // Se salvează doar partea în engleză; textul românesc rămâne cum era.
                $ro = $full;
                unset($ro['en']);
                $slugEn = $system ? '' : strtolower(trim($this->in('slug_en', 160)));
                if (!$system && $slugEn === '') {
                    $slugEn = slugify((string) ($posted['title'] ?? ''));
                }
                if (!$system && ($e = $this->slugEnProblem($row['type'], $slugEn, $id))) {
                    $errors['slug_en'] = $e;
                    $slugEn = (string) ($row['slug_en'] ?? '');
                }
                $posted['slug'] = $slugEn;
                $posted['review'] = !$this->req->bool('reviewed');
                $content = Pages::sanitizeContent($ro + ['en' => $posted]);
                $part = $content['en'] ?? Pages::sanitizeContent($posted);
            } else {
                $content = Pages::sanitizeContent($posted + (isset($full['en']) ? ['en' => $full['en']] : []));
                $part = $content;
            }
            $fields = ['draft_json' => json_enc($content), 'updated_at' => now_utc(), 'updated_by' => $u['id'],
                'noindex' => $this->req->bool('noindex') ? 1 : 0];
            if ($en && !$system) {
                $fields['slug_en'] = $slugEn !== '' ? $slugEn : null;
            }
            if ($isAdmin && $row['type'] === 'legal') {
                $fields['validated'] = $this->req->bool('validated') ? 1 : 0;
            }
            $newSlug = $row['slug'];
            if (!$system && !$en) {
                $newSlug = $this->in('slug', 160);
                if ($e = $this->slugProblem($row['type'], $newSlug, $id)) {
                    $errors['slug'] = $e;
                    $newSlug = $row['slug'];
                }
                $fields['slug'] = $newSlug;
            }
            if (mb_strlen($part['title']) < 3) {
                $errors['title'] = $en ? 'Titlul în engleză trebuie să aibă cel puțin 3 caractere.' : 'Titlul trebuie să aibă cel puțin 3 caractere.';
            }
            if ($part['seo_description'] !== '' && mb_strlen($part['seo_description']) > 170) {
                $errors['seo_description'] = 'Descrierea are peste 170 de caractere; motoarele de căutare o vor tăia.';
            }
            if ($errors && $do === 'publish') {
                $do = 'save'; // salvăm ciorna, dar nu publicăm cu erori
            }
            if (!isset($errors['title'])) {
                $db->update('pages', $fields, 'id = :id', ['id' => $id]);
                if ($op === '' && $do !== 'autosave') {
                    $this->revision($id, $do === 'publish' ? 'publish' : 'save', $content);
                }
                \Radiant\Lang::flush();
            }
            if ($do === 'publish' && !$errors) {
                $oldPath = $row['status'] === 'published' ? Pages::path($row) : null;
                $db->update('pages', ['status' => 'published', 'published_json' => json_enc($content),
                    'published_at' => $row['published_at'] ?: now_utc()], 'id = :id', ['id' => $id]);
                $newPath = Pages::path(['slug' => $newSlug] + $row);
                $note = '';
                if ($oldPath && $oldPath !== $newPath && !$system) {
                    $this->autoRedirect($oldPath, $newPath);
                    $note = ' Adresa veche redirecționează automat către cea nouă.';
                }
                $this->audit('page.publish', 'page', (string) $id, ['path' => $newPath]);
                return $this->back($self, 'Pagina a fost publicată' . (isset($content['en']) ? ', în română și în engleză.' : '.') . $note);
            }
            if (!$errors) {
                if ($op !== '') {
                    $this->audit('page.edit_blocks', 'page', (string) $id, ['op' => $op]);
                    return Response::redirect(url($self) . ($anchor ? '#' . $anchor : ''));
                }
                $this->audit('page.save_draft', 'page', (string) $id, $en ? ['lang' => 'en'] : []);
                return $this->back($self, $row['status'] === 'published'
                    ? 'Ciorna a fost salvată. Pe site rămâne versiunea publicată până apeși „Publică”.' : 'Ciorna a fost salvată.');
            }
            // Erori: reafișăm formularul cu ce s-a trimis
            $c = $en ? Pages::sanitizeContent($posted) : $content;
            if ($en) {
                $row['slug_en'] = $this->in('slug_en', 160);
            } else {
                $row['slug'] = $this->in('slug', 160) ?: $row['slug'];
            }
        }

        $revisions = $db->all('SELECT r.id, r.action, r.created_at, u.name FROM {p}page_revisions r LEFT JOIN {p}users u ON u.id = r.user_id
            WHERE r.page_id = :id ORDER BY r.id DESC LIMIT 15', ['id' => $id]);
        $media = $db->all("SELECT id, original_name, alt, width FROM {p}media WHERE mime <> 'image/svg+xml' ORDER BY id DESC LIMIT 300");
        $changed = $row['status'] === 'published' && $row['published_json'] !== null && $row['published_json'] !== $row['draft_json'];
        return $this->view('admin/content/edit', [
            'row' => $row, 'c' => $c, 'errors' => $errors, 'revisions' => $revisions, 'media' => $media, 'changed' => $changed,
            'isAdmin' => $isAdmin, 'system' => $system, 'blockTypes' => self::BLOCKS, 'meta' => self::META[$row['type']] ?? [],
            'path' => Pages::path($row), 'lang' => $en ? 'en' : 'ro', 'hasEn' => $hasEn,
            'enReview' => $hasEn && !empty($full['en']['review']), 'roTitle' => (string) ($full['title'] ?? ''),
        ], 'Editează: ' . ($c['title'] ?: 'pagină'), 'content', ['scripts' => ['admin-content.js'], 'wide' => true])->withStatus($errors ? 422 : 200);
    }

    public function preview(): Response
    {
        $this->guard('content');
        $row = $this->app->db()->one('SELECT * FROM {p}pages WHERE id = :id', ['id' => (int) $this->req->param('id')]) ?? $this->notFound();
        if ($row['system_key'] === 'home') {
            return Response::redirect(url('/admin/acasa/previzualizare'));
        }
        $lang = ($this->req->query['limba'] ?? '') === 'en' ? 'en' : 'ro';
        return Response::redirect(url(Pages::path($row), false, $lang) . '?previzualizare=1');
    }

    /** Construiește conținutul din formularul trimis (structura brută, sanitizată ulterior). */
    private function postedContent(string $type, array $current): array
    {
        $in = $this->req->arr('c');
        $c = [
            'title' => (string) ($in['title'] ?? ''),
            'title_lines' => (string) ($in['title_lines'] ?? ''),
            'lead' => (string) ($in['lead'] ?? ''),
            'excerpt' => (string) ($in['excerpt'] ?? ''),
            'seo_title' => (string) ($in['seo_title'] ?? ''),
            'seo_description' => (string) ($in['seo_description'] ?? ''),
            'og_media_id' => (int) ($in['og_media_id'] ?? 0),
            'meta' => $current['meta'] ?? [],
            'blocks' => [],
        ];
        foreach (self::META[$type] ?? [] as $k => [, $kind]) {
            $v = (string) (($in['meta'] ?? [])[$k] ?? '');
            $c['meta'][$k] = $kind === 'list' ? preg_split('~\R~u', $v) : $v;
        }
        $blocks = is_array($in['blocks'] ?? null) ? $in['blocks'] : [];
        ksort($blocks, SORT_NUMERIC);
        foreach ($blocks as $b) {
            if (!is_array($b)) {
                continue;
            }
            if (($b['type'] ?? '') === 'steps') {
                $items = is_array($b['items'] ?? null) ? $b['items'] : [];
                ksort($items, SORT_NUMERIC);
                $b['items'] = array_values($items);
            }
            // Ordinea poate fi schimbată fără JavaScript prin câmpul „poziție”.
            $b['_pos'] = (float) ($b['pos'] ?? count($c['blocks']) + 1);
            $c['blocks'][] = $b;
        }
        usort($c['blocks'], static fn($a, $b) => $a['_pos'] <=> $b['_pos']);
        return $c;
    }

    /**
     * Operații pe blocuri, aplicate după ce conținutul trimis a fost citit:
     * add:TIP, del:I, up:I, down:I, additem:I, delitem:I:J
     * @return array{0: array, 1: string} conținut, ancoră
     */
    private function blockOp(array $c, string $op): array
    {
        $parts = explode(':', $op);
        $blocks = array_values($c['blocks']);
        $i = (int) ($parts[1] ?? -1);
        $anchor = '';
        switch ($parts[0]) {
            case 'add':
                $t = $parts[1] ?? '';
                if (isset(self::BLOCKS[$t])) {
                    $blocks[] = match ($t) {
                        'section' => ['type' => 'section', 'kicker' => '', 'heading' => '', 'html' => ''],
                        'steps' => ['type' => 'steps', 'heading' => '', 'items' => [['title' => 'Pas nou', 'text' => '', 'deliverable' => '']]],
                        'cta' => ['type' => 'cta', 'heading' => '', 'text' => '', 'label' => '', 'url' => '/contact'],
                        default => ['type' => $t, 'heading' => ''],
                    };
                    $anchor = 'bloc-' . (count($blocks) - 1);
                }
                break;
            case 'del':
                if (isset($blocks[$i])) {
                    array_splice($blocks, $i, 1);
                    $anchor = 'blocuri';
                }
                break;
            case 'up':
            case 'down':
                $j = $parts[0] === 'up' ? $i - 1 : $i + 1;
                if (isset($blocks[$i], $blocks[$j])) {
                    [$blocks[$i], $blocks[$j]] = [$blocks[$j], $blocks[$i]];
                    $anchor = 'bloc-' . $j;
                }
                break;
            case 'additem':
                if (isset($blocks[$i]) && $blocks[$i]['type'] === 'steps') {
                    $blocks[$i]['items'][] = ['title' => 'Pas nou', 'text' => '', 'deliverable' => ''];
                    $anchor = 'bloc-' . $i;
                }
                break;
            case 'delitem':
                $j = (int) ($parts[2] ?? -1);
                if (isset($blocks[$i]['items'][$j])) {
                    array_splice($blocks[$i]['items'], $j, 1);
                    $anchor = 'bloc-' . $i;
                }
                break;
        }
        $c['blocks'] = $blocks;
        return [$c, $anchor];
    }

    private function slugProblem(string $type, string $slug, int $exceptId): ?string
    {
        if (!preg_match('~^[a-z0-9]+(?:-[a-z0-9]+)*$~', $slug) || strlen($slug) > 160) {
            return 'Adresa poate conține doar litere mici fără diacritice, cifre și cratime (ex.: discutia-de-descoperire).';
        }
        $types = in_array($type, ['page', 'legal'], true) ? ['page', 'legal'] : [$type];
        if (count($types) === 2 && in_array($slug, self::RESERVED, true)) {
            return 'Adresa „/' . $slug . '” este folosită deja de site. Alege alta.';
        }
        $params = ['s' => $slug, 'id' => $exceptId];
        $in = \Radiant\Db::inList($types, 't', $params);
        if ((int) $this->app->db()->value("SELECT COUNT(*) FROM {p}pages WHERE slug = :s AND id <> :id AND type IN ($in)", $params)) {
            return 'Există deja o pagină cu această adresă.';
        }
        return null;
    }

    /** Adresa în engleză: aceleași reguli, unică în tipul ei, fără să ocupe o adresă fixă a site-ului englezesc. */
    private function slugEnProblem(string $type, string $slug, int $exceptId): ?string
    {
        if (!preg_match('~^[a-z0-9]+(?:-[a-z0-9]+)*$~', $slug) || strlen($slug) > 160) {
            return 'Adresa în engleză poate conține doar litere mici, cifre și cratime (ex.: the-discovery-conversation).';
        }
        $types = in_array($type, ['page', 'legal'], true) ? ['page', 'legal'] : [$type];
        if (count($types) === 2 && (in_array($slug, array_values(\Radiant\Lang::SEGMENTS), true) || in_array($slug, self::RESERVED, true))) {
            return 'Adresa „/en/' . $slug . '” este folosită deja de site. Alege alta.';
        }
        $params = ['s' => $slug, 'id' => $exceptId];
        $in = \Radiant\Db::inList($types, 't', $params);
        if ((int) $this->app->db()->value("SELECT COUNT(*) FROM {p}pages WHERE slug_en = :s AND id <> :id AND type IN ($in)", $params)) {
            return 'Există deja o pagină cu această adresă în engleză.';
        }
        return null;
    }

    private function autoRedirect(string $from, string $to): void
    {
        $db = $this->app->db();
        $db->delete('redirects', 'source = :s', ['s' => $to]); // noua adresă nu mai trebuie redirecționată
        $db->run('UPDATE {p}redirects SET target = :to WHERE target = :from', ['to' => $to, 'from' => $from]);
        if (!$db->value('SELECT id FROM {p}redirects WHERE source = :s', ['s' => $from])) {
            $db->insert('redirects', ['source' => $from, 'target' => $to, 'code' => 301, 'hits' => 0, 'created_at' => now_utc()]);
        }
        $this->audit('redirect.auto', 'redirect', null, ['from' => $from, 'to' => $to]);
    }

    private function revision(int $pageId, string $action, array $content): void
    {
        $db = $this->app->db();
        $db->insert('page_revisions', ['page_id' => $pageId, 'action' => $action, 'data' => json_enc($content),
            'user_id' => $this->user['id'] ?? null, 'created_at' => now_utc()]);
        // Păstrăm ultimele 40 de revizii per pagină.
        $keep = $db->value('SELECT id FROM {p}page_revisions WHERE page_id = :p ORDER BY id DESC LIMIT 1 OFFSET 39', ['p' => $pageId]);
        if ($keep) {
            $db->delete('page_revisions', 'page_id = :p AND id < :k', ['p' => $pageId, 'k' => $keep]);
        }
    }

    // ------------------------------------------------------------------ prima pagină

    /** Structura editorului primei pagini: secțiune => [titlu, câmpuri, liste] */
    public const HOME = [
        'hero' => ['Primul ecran (manifestul)', ['eyebrow' => 'Supratitlu (în engleză)', 'manifesto' => 'Manifest (titlul paginii)|lines', 'vision' => 'Rândul final, auriu',
            'text' => 'Text|area', 'primary_label' => 'Buton principal (spre Business Lab)', 'secondary_label' => 'Buton secundar (spre Filosofie)',
            'visual_caption' => 'Text sub simbol|area'], []],
        'philosophy' => ['Filosofia Radiant', ['eyebrow' => 'Supratitlu', 'title' => 'Titlu|lines', 'people_title' => 'Prima forță', 'people_text' => 'Descrierea primei forțe|area',
            'principles_title' => 'A doua forță', 'principles_text' => 'Descrierea celei de-a doua forțe|area', 'text' => 'Text|area',
            'rings' => 'Inelele din diagramă (separate cu |)', 'closing' => 'Concluzie'],
            ['pillars' => ['Pilonii (banda de sub secțiune)', ['label' => 'Etichetă', 'text' => 'Text'], 6]]],
        'effect' => ['Efectul Radiant', ['eyebrow' => 'Supratitlu', 'title' => 'Titlu|lines', 'text' => 'Text|area',
            'cycle' => 'Etapele ciclului (patru, separate cu |)', 'after' => 'Text după ciclu|area', 'closing' => 'Concluzie'], []],
        'reflection' => ['Reflecție și întrebarea interactivă', ['eyebrow' => 'Supratitlu', 'title' => 'Titlu|lines', 'closing' => 'Concluzie',
            'ask_title' => 'Întrebarea interactivă', 'ask_text' => 'Text sub întrebare|area', 'answer_label' => 'Eticheta răspunsului',
            'continue_label' => 'Buton „continuă diagnosticul”', 'note' => 'Notă sub alegeri'],
            ['questions' => ['Întrebări', ['text' => 'Întrebare'], 8], 'choices' => ['Cele patru alegeri', ['label' => 'Alegere', 'answer' => 'Ce merită verificat|area'], 'fixed']]],
        'lab' => ['Radiant Business Lab', ['eyebrow' => 'Supratitlu', 'title' => 'Titlu|lines', 'text' => 'Text|area', 'cta' => 'Buton', 'note' => 'Notă'],
            ['tools' => ['Instrumente (fără adresă = „În dezvoltare”)', ['name' => 'Nume', 'text' => 'Descriere|area', 'url' => 'Adresă (ex.: /radar)'], 6]]],
        'consulting' => ['Consultanță (domeniile)', ['eyebrow' => 'Supratitlu', 'title' => 'Titlu|lines', 'text' => 'Text|area', 'cta' => 'Buton'], []],
        'method' => ['Metodologia', ['eyebrow' => 'Supratitlu', 'title' => 'Titlu|lines', 'text' => 'Text|area', 'motto' => 'Motto (engleză)', 'motto_ro' => 'Motto (română)'], []],
        'difference' => ['Diferența Radiant', ['eyebrow' => 'Supratitlu', 'title' => 'Titlu|lines', 'diagram_title' => 'Titlul diagramei', 'diagram_text' => 'Textul diagramei|area',
            'hub_label' => 'Eticheta „acum”', 'flow_label' => 'Eticheta „după”', 'hub_caption' => 'Explicație „acum”|area', 'flow_caption' => 'Explicație „după”|area'],
            ['items' => ['Diferențe', ['label' => 'Denumire', 'text' => 'Descriere|area'], 6]]],
        'proof' => ['Testimoniale', ['title' => 'Titlu'], ['items' => ['Testimoniale', ['quote' => 'Citat|area', 'author' => 'Nume, funcție, firmă'], 6]]],
        'insights' => ['Perspective (articole)', ['eyebrow' => 'Supratitlu', 'title' => 'Titlu|lines', 'text' => 'Text|area', 'cta' => 'Buton'], []],
        'final' => ['Îndemnul final', ['eyebrow' => 'Supratitlu', 'title' => 'Titlu|lines', 'text' => 'Text|area',
            'primary_label' => 'Buton principal (discuție)', 'secondary_label' => 'Buton secundar (diagnostic)'], []],
    ];

    public function home(): Response
    {
        $u = $this->guard('content');
        $s = $this->app->settings();
        // Fila „English” lucrează pe home_en (cu ciorna și istoricul ei); dacă nu există încă, pornește de la textul românesc.
        $en = ($this->req->query['limba'] ?? '') === 'en';
        $k = $en ? 'home_en' : 'home';
        $self = '/admin/acasa' . ($en ? '?limba=en' : '');
        $live = $s->get($k, []);
        $live = is_array($live) && $live ? $live : ($en ? (array) $s->get('home', []) : []);
        $hasEn = (bool) $s->get('home_en', []);
        $draft = $s->get($k . '_draft');
        $errors = [];
        if ($this->req->isPost()) {
            $do = $this->in('do', 20);
            if ($do === 'discard') {
                $s->set($k . '_draft', null);
                $this->audit('home.discard_draft', 'settings', $k);
                return $this->back($self, 'Ciorna primei pagini a fost anulată.');
            }
            if ($do === 'restore') {
                $hist = (array) $s->get($k . '_history', []);
                $i = $this->req->int('h', -1);
                if (!isset($hist[$i]['data'])) {
                    $this->notFound();
                }
                $s->set($k . '_draft', $hist[$i]['data']);
                $this->audit('home.restore', 'settings', $k, ['from' => $hist[$i]['at'] ?? '']);
                return $this->back($self, 'Versiunea din ' . fmt_dt($hist[$i]['at'] ?? null) . ' a fost încărcată în ciornă.');
            }
            [$data, $errors] = $this->postedHome($live, $draft ?? $live);
            if ($en) {
                $data['review'] = !$this->req->bool('reviewed');
            }
            $s->set($k . '_draft', $data);
            if ($do === 'publish' && !$errors) {
                $hist = (array) $s->get($k . '_history', []);
                if ($s->get($k, [])) {
                    array_unshift($hist, ['at' => now_utc(), 'by' => $u['name'], 'data' => $live]);
                }
                $s->set($k . '_history', array_slice($hist, 0, 10));
                $s->set($k, $data);
                $s->set($k . '_draft', null);
                $this->audit('home.publish', 'settings', $k);
                return $this->back($self, $en ? 'Prima pagină în engleză a fost publicată.' : 'Prima pagină a fost publicată.');
            }
            if (!$errors) {
                $this->audit('home.save_draft', 'settings', $k);
                return $this->back($self . ($this->in('open', 20) ? '#sec-' . $this->in('open', 20) : ''),
                    'Ciorna a fost salvată. Vizitatorii văd în continuare versiunea publicată.');
            }
            $draft = $data;
        }
        $history = array_map(static fn($h) => ['at' => $h['at'] ?? null, 'by' => $h['by'] ?? ''], (array) $s->get($k . '_history', []));
        $home = $draft ?? $live;
        return $this->view('admin/content/home', ['home' => $home, 'hasDraft' => $draft !== null, 'errors' => $errors,
            'schema' => self::HOME, 'history' => $history, 'lang' => $en ? 'en' : 'ro', 'hasEn' => $hasEn,
            'enReview' => !empty($home['review'])], 'Prima pagină', 'home', ['scripts' => ['admin-content.js'], 'wide' => true])
            ->withStatus($errors ? 422 : 200);
    }

    public function homePreview(): Response
    {
        $this->guard('content');
        $s = $this->app->settings();
        if (($this->req->query['limba'] ?? '') === 'en') {
            \Radiant\Lang::set('en');
            $home = $s->get('home_en_draft') ?? ($s->get('home_en', []) ?: $s->get('home', []));
        } else {
            $home = $s->get('home_draft') ?? $s->get('home', []);
        }
        return (new PublicController($this->app, $this->req))->home($home);
    }

    /** @return array{0: array, 1: array} */
    private function postedHome(array $live, array $base): array
    {
        $in = $this->req->arr('h');
        $out = $base;
        $errors = [];
        foreach (self::HOME as $key => [$label, $fields, $lists]) {
            $sec = is_array($in[$key] ?? null) ? $in[$key] : [];
            $cur = is_array($base[$key] ?? null) ? $base[$key] : [];
            if ($key !== 'hero' && $key !== 'final') {
                $cur['enabled'] = !empty($sec['enabled']);
            }
            foreach ($fields as $f => $def) {
                $max = str_contains($def, '|area') ? 1200 : 240;
                $cur[$f] = mb_substr(ro_norm(trim(preg_replace('~[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]~u', '', (string) ($sec[$f] ?? '')) ?? '')), 0, $max);
            }
            foreach ($lists as $lk => [$llabel, $lfields, $limit]) {
                $rows = is_array($sec[$lk] ?? null) ? $sec[$lk] : [];
                ksort($rows, SORT_NUMERIC);
                $new = [];
                if ($limit === 'fixed') {
                    // Cheile alegerilor sunt legate de razele simbolului și de Radar: nu se schimbă.
                    foreach (($cur[$lk] ?? []) as $i => $orig) {
                        $r = is_array($rows[$i] ?? null) ? $rows[$i] : [];
                        $item = ['key' => $orig['key']];
                        foreach ($lfields as $f => $def) {
                            $item[$f] = mb_substr(ro_norm(trim((string) ($r[$f] ?? ''))), 0, 600);
                        }
                        if ($item['label'] === '') {
                            $errors[$key . '-' . $lk . '-' . $i] = 'Alegerea ' . ($i + 1) . ' are nevoie de o etichetă.';
                        }
                        $new[] = $item;
                    }
                } else {
                    foreach ($rows as $r) {
                        if (!is_array($r) || !empty($r['_del'])) {
                            continue;
                        }
                        $item = [];
                        foreach ($lfields as $f => $def) {
                            $item[$f] = mb_substr(ro_norm(trim((string) ($r[$f] ?? ''))), 0, 600);
                        }
                        if (isset($item['url']) && $item['url'] !== '') {
                            $item['url'] = \Radiant\Security\Sanitizer::safeUrl($item['url'], true) ?? '';
                        }
                        if (implode('', $item) !== '' && count($new) < $limit) {
                            $new[] = $item;
                        }
                    }
                }
                $cur[$lk] = $new;
            }
            $out[$key] = $cur;
        }
        // Testimoniale: doar reale, complete și cu acordul persoanelor citate.
        if (!empty($out['proof']['enabled'])) {
            $complete = array_filter($out['proof']['items'] ?? [], static fn($i) => $i['quote'] !== '' && $i['author'] !== '');
            if (!$complete) {
                $errors['proof'] = 'Secțiunea de testimoniale poate fi activată doar cu cel puțin un citat complet (text și autor).';
            } elseif (!$this->req->bool('proof_consent')) {
                $errors['proof'] = 'Confirmă că testimonialele sunt reale și că ai acordul scris al persoanelor citate.';
            }
            if ($errors['proof'] ?? false) {
                $out['proof']['enabled'] = false;
            }
        }
        foreach (['hero' => 'manifesto', 'final' => 'title'] as $k => $f) {
            if (($out[$k][$f] ?? '') === '') {
                $errors[$k . '-' . $f] = 'Titlul secțiunii „' . self::HOME[$k][0] . '” este obligatoriu.';
            }
        }
        return [$out, $errors];
    }

    // ------------------------------------------------------------------ meniuri

    public function menus(): Response
    {
        $this->guard('content');
        $s = $this->app->settings();
        $errors = [];
        $menus = ['main' => (array) $s->get('menu_main', []), 'footer' => (array) $s->get('menu_footer', [])];
        if ($this->req->isPost()) {
            $in = $this->req->arr('m');
            $new = [];
            foreach (['main' => 9, 'footer' => 12] as $name => $limit) {
                $rows = is_array($in[$name] ?? null) ? $in[$name] : [];
                $list = [];
                foreach ($rows as $i => $r) {
                    if (!is_array($r) || !empty($r['del'])) {
                        continue;
                    }
                    $label = mb_substr(ro_norm(trim((string) ($r['label'] ?? ''))), 0, 40);
                    $urlRaw = trim((string) ($r['url'] ?? ''));
                    if ($label === '' && $urlRaw === '') {
                        continue;
                    }
                    $url = Sanitizer::safeUrl($urlRaw, true);
                    if ($label === '') {
                        $errors["m-$name-$i"] = 'Un element din meniu nu are etichetă.';
                        continue;
                    }
                    if ($url === null || str_starts_with($url, 'http:')) {
                        $errors["m-$name-$i"] = '„' . $label . '”: adresa trebuie să înceapă cu / (pagină din site) sau https://.';
                        continue;
                    }
                    $item = ['label' => $label, 'url' => $url, '_o' => (float) ($r['order'] ?? $i)];
                    $labelEn = mb_substr(trim((string) ($r['label_en'] ?? '')), 0, 40);
                    if ($labelEn !== '') {
                        $item['label_en'] = $labelEn;
                    }
                    $note = mb_substr(ro_norm(trim((string) ($r['note'] ?? ''))), 0, 12);
                    $noteEn = mb_substr(trim((string) ($r['note_en'] ?? '')), 0, 12);
                    if ($name === 'main' && $note !== '') {
                        $item['note'] = $note;
                    }
                    if ($name === 'main' && $noteEn !== '') {
                        $item['note_en'] = $noteEn;
                    }
                    $list[] = $item;
                }
                usort($list, static fn($a, $b) => $a['_o'] <=> $b['_o']);
                $list = array_map(static function ($x) {
                    unset($x['_o']);
                    return $x;
                }, $list);
                if (count($list) > $limit) {
                    $errors["m-$name"] = 'Meniul ' . ($name === 'main' ? 'principal' : 'din subsol') . ' poate avea cel mult ' . $limit . ' elemente.';
                }
                $new[$name] = $list;
            }
            if (!$new['main']) {
                $errors['m-main'] = 'Meniul principal trebuie să aibă cel puțin un element.';
            }
            if (!$errors) {
                $s->set('menu_main', $new['main']);
                $s->set('menu_footer', $new['footer']);
                $this->audit('menus.update', 'settings', 'menus', ['main' => count($new['main']), 'footer' => count($new['footer'])]);
                return $this->back('/admin/meniuri', 'Meniurile au fost salvate și apar imediat pe site.');
            }
            $menus = $new;
        }
        return $this->view('admin/content/menus', ['menus' => $menus, 'errors' => $errors], 'Meniuri', 'menus', ['scripts' => ['admin-content.js']])
            ->withStatus($errors ? 422 : 200);
    }

    // ------------------------------------------------------------------ imagini și logo

    public function media(): Response
    {
        $u = $this->guard('media');
        $db = $this->app->db();
        $s = $this->app->settings();
        $errors = [];
        $values = ['alt' => ''];
        if ($this->req->isPost()) {
            $do = $this->in('do', 20);
            if ($do === 'upload') {
                $values['alt'] = $this->in('alt', 255);
                $isLogo = $this->req->bool('logo');
                $file = $this->req->files['file'] ?? null;
                if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    $errors['file'] = 'Alege un fișier.';
                } elseif (in_array($file['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                    $errors['file'] = 'Fișierul depășește limita permisă de server.';
                }
                if (mb_strlen($values['alt']) < 3) {
                    $errors['alt'] = 'Descrie imaginea în câteva cuvinte (text alternativ pentru cititoarele de ecran și motoarele de căutare).';
                }
                if (!$errors) {
                    try {
                        $m = Media::upload($file, $values['alt'], $isLogo);
                        return $this->back('/admin/media', 'Imaginea „' . $m['original_name'] . '” a fost încărcată.');
                    } catch (RuntimeException $e) {
                        $errors['file'] = $e->getMessage();
                    }
                }
            } elseif ($do === 'alt') {
                $id = $this->req->int('id');
                $alt = $this->in('alt', 255);
                if (Media::find($id) && mb_strlen($alt) >= 3) {
                    $db->update('media', ['alt' => $alt], 'id = :id', ['id' => $id]);
                    $this->audit('media.alt', 'media', (string) $id);
                    return $this->back('/admin/media?pagina=' . max(1, $this->req->int('pagina', 1)) . '#m-' . $id, 'Textul alternativ a fost salvat.');
                }
                return $this->back('/admin/media', 'Textul alternativ trebuie să aibă cel puțin 3 caractere.', 'err');
            } elseif ($do === 'delete') {
                $id = $this->req->int('id');
                $m = Media::find($id) ?? $this->notFound();
                $uses = $this->mediaUses($m);
                if ($uses) {
                    return $this->back('/admin/media', 'Imaginea nu poate fi ștearsă: este folosită în ' . implode(', ', $uses) . '.', 'err');
                }
                Media::delete($id);
                return $this->back('/admin/media', 'Imaginea a fost ștearsă.', 'warn');
            } elseif ($do === 'brand' && $this->can('content')) {
                $site = (array) $s->get('site', []);
                foreach (['logo_dark', 'logo_light', 'og_image'] as $k) {
                    $id = $this->req->int($k);
                    $m = $id ? Media::find($id) : null;
                    if ($id && !$m) {
                        continue;
                    }
                    if ($k === 'og_image' && $m && $m['mime'] === 'image/svg+xml') {
                        $errors[$k] = 'Imaginea pentru distribuire trebuie să fie JPG, PNG sau WebP (rețelele sociale nu afișează SVG).';
                        continue;
                    }
                    $site[$k] = $m ? (int) $m['id'] : 0;
                }
                if (!$errors) {
                    $s->set('site', $site);
                    $this->audit('settings.brand_images', 'settings', 'site', ['logo_dark' => $site['logo_dark'] ?? 0, 'logo_light' => $site['logo_light'] ?? 0, 'og_image' => $site['og_image'] ?? 0]);
                    return $this->back('/admin/media', 'Logo-ul și imaginea pentru distribuire au fost salvate.');
                }
            }
        }
        [$rows, $pg] = $this->paginate('SELECT COUNT(*) FROM {p}media', 'SELECT m.*, u.name uploader FROM {p}media m LEFT JOIN {p}users u ON u.id = m.created_by ORDER BY m.id DESC', [], 24);
        $all = $db->all('SELECT id, original_name, mime, width FROM {p}media ORDER BY id DESC LIMIT 300');
        $site = (array) $s->get('site', []);
        return $this->view('admin/content/media', ['rows' => $rows, 'pg' => $pg, 'errors' => $errors, 'values' => $values, 'all' => $all,
            'site' => $site, 'canBrand' => $this->can('content'), 'maxUpload' => $this->maxUpload()], 'Imagini și logo', 'media',
            ['scripts' => ['admin-content.js']])->withStatus($errors ? 422 : 200);
    }

    /** Unde este folosită o imagine (pentru blocarea ștergerii). */
    private function mediaUses(array $m): array
    {
        $db = $this->app->db();
        $id = (int) $m['id'];
        $uses = [];
        $site = (array) $this->app->settings()->get('site', []);
        foreach (['logo_dark' => 'logo (fundal închis)', 'logo_light' => 'logo (fundal deschis)', 'og_image' => 'imaginea implicită pentru distribuire'] as $k => $l) {
            if ((int) ($site[$k] ?? 0) === $id) {
                $uses[] = $l;
            }
        }
        if ((int) $this->app->settings()->group('about', 'photo_media_id', 0) === $id) {
            $uses[] = 'fotografia din pagina Despre';
        }
        $files = array_unique(array_merge([$m['file']], array_values(json_dec($m['variants'], []))));
        $like = ['%"og_media_id":' . $id . ',%', '%"og_media_id":' . $id . '}%'];
        $where = '(draft_json LIKE :a1 OR draft_json LIKE :b1 OR published_json LIKE :a2 OR published_json LIKE :b2';
        $p = ['a1' => $like[0], 'b1' => $like[1], 'a2' => $like[0], 'b2' => $like[1]];
        foreach ($files as $i => $f) {
            $where .= " OR draft_json LIKE :f{$i}a OR published_json LIKE :f{$i}b";
            $p["f{$i}a"] = $p["f{$i}b"] = '%' . addcslashes($f, '%_\\') . '%';
        }
        foreach ($db->all("SELECT draft_json FROM {p}pages WHERE $where)", $p) as $r) {
            $uses[] = 'pagina „' . (json_dec($r['draft_json'], [])['title'] ?? '') . '”';
        }
        return $uses;
    }

    private function maxUpload(): string
    {
        $b = min(Media::MAX_BYTES, \Radiant\SystemCheck::bytes((string) ini_get('upload_max_filesize')) ?: Media::MAX_BYTES,
            \Radiant\SystemCheck::bytes((string) ini_get('post_max_size')) ?: Media::MAX_BYTES);
        return fmt_num($b / 1048576, 0) . ' MB';
    }

    // ------------------------------------------------------------------ redirecționări

    public function redirects(): Response
    {
        $this->guard('content');
        $db = $this->app->db();
        $errors = [];
        $values = ['source' => '', 'target' => '', 'code' => '301'];
        if ($this->req->isPost()) {
            $do = $this->in('do', 20);
            if ($do === 'delete') {
                $r = $db->one('SELECT * FROM {p}redirects WHERE id = :id', ['id' => $this->req->int('id')]) ?? $this->notFound();
                $db->delete('redirects', 'id = :id', ['id' => $r['id']]);
                $this->audit('redirect.delete', 'redirect', (string) $r['id'], ['source' => $r['source']]);
                return $this->back('/admin/redirectionari', 'Redirecționarea de la ' . $r['source'] . ' a fost ștearsă.', 'warn');
            }
            $id = $do === 'update' ? $this->req->int('id') : 0;
            if ($id && !$db->one('SELECT id FROM {p}redirects WHERE id = :id', ['id' => $id])) {
                $this->notFound();
            }
            $values = ['source' => $this->in('source', 255), 'target' => $this->in('target', 255), 'code' => $this->in('code', 3) === '302' ? '302' : '301'];
            $source = $this->normPath($values['source']);
            if ($source === null) {
                $errors['source'] = 'Adresa veche trebuie să fie o cale din site, de forma /pagina-veche (fără domeniu și fără parametri).';
            } elseif (preg_match('~^/(admin|assets|uploads|install|recover|app|cron|webhook|__radiant)(/|$)~', $source) || $source === '/') {
                $errors['source'] = 'Această adresă este rezervată și nu poate fi redirecționată.';
            } elseif ($db->value('SELECT id FROM {p}redirects WHERE source = :s AND id <> :id', ['s' => $source, 'id' => $id])) {
                $errors['source'] = 'Există deja o redirecționare de la această adresă.';
            }
            $target = $this->normTarget($values['target']);
            if ($target === null) {
                $errors['target'] = 'Adresa nouă trebuie să fie o cale din site (/pagina-noua) sau o adresă completă care începe cu https://.';
            } elseif ($source !== null && $target === $source) {
                $errors['target'] = 'Adresa nouă este identică cu cea veche.';
            } elseif ($source !== null && $this->createsLoop($source, $target, $id)) {
                $errors['target'] = 'Redirecționarea ar crea o buclă: adresa nouă duce înapoi la cea veche.';
            }
            if (!$errors) {
                $data = ['source' => $source, 'target' => $target, 'code' => (int) $values['code']];
                if ($id) {
                    $db->update('redirects', $data, 'id = :id', ['id' => $id]);
                    $this->audit('redirect.update', 'redirect', (string) $id, $data);
                } else {
                    $id = $db->insert('redirects', $data + ['hits' => 0, 'created_at' => now_utc()]);
                    $this->audit('redirect.create', 'redirect', (string) $id, $data);
                }
                return $this->back('/admin/redirectionari', 'Redirecționarea ' . $source . ' → ' . $target . ' a fost salvată.');
            }
            if ($do === 'update') {
                Session::flash('err', 'Redirecționarea nu a fost salvată: ' . implode(' ', $errors));
                return $this->back('/admin/redirectionari');
            }
        }
        [$rows, $pg] = $this->paginate('SELECT COUNT(*) FROM {p}redirects', 'SELECT * FROM {p}redirects ORDER BY source', [], 50);
        return $this->view('admin/content/redirects', ['rows' => $rows, 'pg' => $pg, 'errors' => $errors, 'values' => $values],
            'Redirecționări', 'redirects')->withStatus($errors ? 422 : 200);
    }

    private function normPath(string $p): ?string
    {
        $p = trim($p);
        if (preg_match('~^https?://[^/]+(/.*)?$~i', $p, $m)) {
            // Adresa completă a propriului site se acceptă ca sursă: păstrăm doar calea.
            $host = parse_url($this->app->baseUrl(), PHP_URL_HOST);
            if (strcasecmp((string) parse_url($p, PHP_URL_HOST), (string) $host) !== 0) {
                return null;
            }
            $p = $m[1] ?? '/';
        }
        if (!str_starts_with($p, '/') || str_starts_with($p, '//') || preg_match('~[?#\s\\\\]~', $p)) {
            return null;
        }
        $base = $this->app->basePath();
        if ($base !== '' && str_starts_with($p, $base . '/')) {
            $p = substr($p, strlen($base));
        }
        $p = rawurldecode($p);
        $p = rtrim($p, '/') ?: '/';
        return mb_strlen($p) <= 255 && !str_contains($p, '..') ? $p : null;
    }

    private function normTarget(string $t): ?string
    {
        $t = trim($t);
        if (preg_match('~^https://~i', $t)) {
            return filter_var($t, FILTER_VALIDATE_URL) && !preg_match('~[\s<>"]~', $t) ? $t : null;
        }
        if (!str_starts_with($t, '/') || str_starts_with($t, '//') || preg_match('~[\s\\\\<>"]~', $t)) {
            return null;
        }
        [$path, $rest] = array_pad(preg_split('~(?=[?#])~', $t, 2) ?: [$t], 2, '');
        $path = rtrim($path, '/') ?: '/';
        return mb_substr($path . $rest, 0, 255);
    }

    /** Urmează lanțul de redirecționări pornind de la țintă; buclă dacă revine la sursă. */
    private function createsLoop(string $source, string $target, int $exceptId): bool
    {
        $map = [];
        foreach ($this->app->db()->all('SELECT id, source, target FROM {p}redirects') as $r) {
            if ((int) $r['id'] !== $exceptId) {
                $map[$r['source']] = $r['target'];
            }
        }
        $map[$source] = $target;
        $cur = $target;
        for ($i = 0; $i < 20; $i++) {
            $path = preg_split('~[?#]~', $cur)[0];
            if ($path === $source) {
                return true;
            }
            if (!isset($map[$path])) {
                return false;
            }
            $cur = $map[$path];
        }
        return true;
    }
}
