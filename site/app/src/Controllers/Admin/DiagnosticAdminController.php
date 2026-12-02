<?php
declare(strict_types=1);

namespace Radiant\Controllers\Admin;

use Radiant\Diagnostic\Engine;
use Radiant\Diagnostic\Versions;
use Radiant\Http\Response;

/**
 * Întrebările Radarului: versiuni (ciornă → publicată → arhivată).
 * O versiune publicată nu se modifică; se creează o ciornă nouă din ea. Rezultatele salvate păstrează version_id.
 */
final class DiagnosticAdminController extends AdminController
{
    public const STATUS = ['draft' => 'Ciornă', 'published' => 'Publicată', 'archived' => 'Arhivată'];
    private const VARIANTS = ['default' => 'Text de bază', 'solo' => 'Firmă fără angajați', 'department' => 'Răspunde pentru un departament'];

    public function index(): Response
    {
        $this->guard('diagnostic.edit');
        $rows = $this->app->db()->all('SELECT v.id, v.version, v.status, v.notes, v.created_at, v.published_at, u.name author
            FROM {p}diagnostic_versions v LEFT JOIN {p}users u ON u.id = v.created_by ORDER BY v.version DESC');
        return $this->view('admin/diagnostic/index', ['rows' => $rows, 'stats' => Versions::stats(), 'statuses' => self::STATUS],
            'Radarul: întrebări și versiuni', 'diagnostic');
    }

    public function edit(): Response
    {
        $u = $this->guard('diagnostic.edit');
        $db = $this->app->db();
        $id = (int) $this->req->param('id');
        $v = Versions::find($id) ?? $this->notFound();
        $def = is_array($v['def']) ? $v['def'] : [];
        $draft = $v['status'] === 'draft';
        $advanced = isset($this->req->query['avansat']);
        $errors = [];
        $json = null;

        if ($this->req->isPost()) {
            $do = $this->in('do', 20);
            if ($do === 'clone') {
                $new = Versions::cloneAsDraft($id, (int) $u['id']);
                $this->audit('diagnostic.clone', 'diagnostic_version', (string) $new, ['from' => (int) $v['version']]);
                return $this->back('/admin/diagnostic/' . $new, 'Ciorna nouă a fost creată din versiunea ' . (int) $v['version'] . '. Modifică și publică atunci când e gata.');
            }
            if (!$draft) {
                return $this->back('/admin/diagnostic/' . $id, 'Versiunile publicate sau arhivate nu se modifică. Creează o ciornă nouă din această versiune.', 'err');
            }
            if ($do === 'delete') {
                if ((int) $db->value('SELECT COUNT(*) FROM {p}diagnostic_results WHERE version_id = :id', ['id' => $id])) {
                    return $this->back('/admin/diagnostic/' . $id, 'Ciorna are rezultate salvate și nu poate fi ștearsă.', 'err');
                }
                $db->delete('diagnostic_versions', 'id = :id AND status = \'draft\'', ['id' => $id]);
                $this->audit('diagnostic.delete_draft', 'diagnostic_version', (string) $id, ['version' => (int) $v['version']]);
                return $this->back('/admin/diagnostic', 'Ciorna versiunii ' . (int) $v['version'] . ' a fost ștearsă.', 'warn');
            }
            $notes = $this->in('notes', 255);
            if ($do === 'json') {
                $json = (string) ($this->req->post['definition'] ?? '');
                $parsed = json_decode($json, true);
                if (!is_array($parsed)) {
                    $errors[] = 'Textul nu este JSON valid: ' . json_last_error_msg() . '.';
                } elseif (!is_array($parsed['questions'] ?? null) || !is_array($parsed['areas'] ?? null)) {
                    $errors[] = 'Definiția trebuie să conțină cel puțin „areas” și „questions”.';
                } else {
                    $def = $this->cleanDef($parsed);
                    $db->update('diagnostic_versions', ['definition' => json_enc($def), 'notes' => $notes], 'id = :id', ['id' => $id]);
                    $this->audit('diagnostic.save_json', 'diagnostic_version', (string) $id);
                    $warn = Versions::check($def);
                    return $this->back('/admin/diagnostic/' . $id . '?avansat=1', $warn
                        ? 'Ciorna a fost salvată, dar are ' . count($warn) . ' probleme de rezolvat înainte de publicare.' : 'Ciorna a fost salvată.', $warn ? 'warn' : 'ok');
                }
                $advanced = true;
            } else {
                $limit = (int) ini_get('max_input_vars') ?: 1000;
                $sent = count($_POST, COUNT_RECURSIVE);
                if ($sent >= $limit - 2) {
                    // Serverul ar fi tăiat formularul: nu salvăm o definiție incompletă.
                    return $this->back('/admin/diagnostic/' . $id . '?avansat=1', 'Formularul are prea multe câmpuri pentru limita serverului (max_input_vars = '
                        . $limit . '). Nimic nu a fost salvat. Folosește modul avansat (JSON) sau mărește limita din cPanel.', 'err');
                }
                $def = $this->postedDef($def);
                $op = $this->in('op', 40);
                $anchor = '';
                if ($op !== '') {
                    [$def, $anchor] = $this->op($def, $op);
                }
                $db->update('diagnostic_versions', ['definition' => json_enc($def), 'notes' => $notes], 'id = :id', ['id' => $id]);
                if ($do === 'publish') {
                    $errors = Versions::check($def);
                    if (!$errors) {
                        Versions::publish($id);
                        $this->audit('diagnostic.publish', 'diagnostic_version', (string) $id, ['version' => (int) $v['version']]);
                        return $this->back('/admin/diagnostic/' . $id, 'Versiunea ' . (int) $v['version'] . ' este acum publicată. Versiunea anterioară a fost arhivată; rezultatele ei rămân neschimbate.');
                    }
                    $this->audit('diagnostic.save_draft', 'diagnostic_version', (string) $id);
                } elseif ($op !== '') {
                    $this->audit('diagnostic.edit_structure', 'diagnostic_version', (string) $id, ['op' => $op]);
                    return Response::redirect(url('/admin/diagnostic/' . $id) . ($anchor ? '#' . $anchor : ''));
                } else {
                    $this->audit('diagnostic.save_draft', 'diagnostic_version', (string) $id);
                    $warn = Versions::check($def);
                    return $this->back('/admin/diagnostic/' . $id, $warn
                        ? 'Ciorna a fost salvată. Mai sunt ' . count($warn) . ' probleme de rezolvat înainte de publicare (vezi lista de sus).' : 'Ciorna a fost salvată și poate fi publicată.', $warn ? 'warn' : 'ok');
                }
            }
            $v = Versions::find($id) ?? $v;
        }

        $problems = $draft && !$errors && !$advanced ? Versions::check($def) : [];
        $stats = Versions::stats()[$id] ?? [];
        return $this->view('admin/diagnostic/edit', [
            'v' => $v, 'def' => $def, 'draft' => $draft, 'errors' => $errors, 'problems' => $problems, 'advanced' => $advanced,
            'json' => $json ?? json_encode($def, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'variants' => self::VARIANTS, 'statuses' => self::STATUS, 'stats' => $stats,
            'otherDraft' => (int) $db->value("SELECT COUNT(*) FROM {p}diagnostic_versions WHERE status = 'draft' AND id <> :id", ['id' => $id]),
        ], 'Radarul: versiunea ' . (int) $v['version'], 'diagnostic', ['scripts' => ['admin-diagnostic.js'], 'wide' => true])->withStatus($errors ? 422 : 200);
    }

    public function preview(): Response
    {
        $this->guard('diagnostic.edit');
        $v = Versions::find((int) $this->req->param('id')) ?? $this->notFound();
        // Ciorna rulează în interfața reală a Radarului; DiagnosticController nu înregistrează evenimente și nu salvează rezultate pentru ea.
        return Response::redirect(url('/radar') . ($v['status'] === 'published' ? '' : '?versiune=' . (int) $v['id']));
    }

    // ------------------------------------------------------------------ construirea definiției

    private function clean(mixed $s, int $max = 2000): string
    {
        return mb_substr(ro_norm(trim(preg_replace('~[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]~u', '', (string) $s) ?? '')), 0, $max);
    }

    /** Text cu variante: șir simplu dacă doar textul de bază e completat. */
    private function variant(mixed $in, int $max = 2000): string|array
    {
        if (!is_array($in)) {
            return $this->clean($in, $max);
        }
        $out = ['default' => $this->clean($in['default'] ?? '', $max)];
        foreach (['solo', 'department'] as $k) {
            $t = $this->clean($in[$k] ?? '', $max);
            if ($t !== '') {
                $out[$k] = $t;
            }
        }
        return count($out) === 1 ? $out['default'] : $out;
    }

    private function postedDef(array $def): array
    {
        $in = $this->req->arr('d');
        $def['title'] = $this->clean($in['title'] ?? ($def['title'] ?? ''), 120);
        foreach (['title', 'text', 'privacy'] as $k) {
            $def['intro'][$k] = $this->clean($in['intro'][$k] ?? '', 1200);
        }
        $def['finance_intro'] = $this->clean($in['finance_intro'] ?? '', 1500);
        for ($i = 0; $i < 4; $i++) {
            $def['level_labels'][$i] = $this->clean($in['level_labels'][$i] ?? '', 160);
        }
        foreach (array_keys($def['areas'] ?? []) as $k) {
            $def['areas'][$k]['label'] = $this->clean($in['areas'][$k]['label'] ?? '', 80);
        }
        foreach (['observation', 'check', 'action'] as $k) {
            $def['fallback'][$k] = $this->variant($in['fallback'][$k] ?? '');
        }
        $def['unknown_note'] = $this->variant($in['unknown_note'] ?? '');
        $questions = [];
        $rows = is_array($in['questions'] ?? null) ? $in['questions'] : [];
        ksort($rows, SORT_NUMERIC);
        foreach ($rows as $q) {
            if (!is_array($q)) {
                continue;
            }
            $opts = [];
            $orows = is_array($q['options'] ?? null) ? $q['options'] : [];
            ksort($orows, SORT_NUMERIC);
            foreach ($orows as $o) {
                if (!is_array($o)) {
                    continue;
                }
                $opt = ['id' => strtolower($this->clean($o['id'] ?? '', 20)), 'level' => max(0, min(3, (int) ($o['level'] ?? 0))),
                    'label' => $this->variant($o['label'] ?? '', 400)];
                foreach (['observation', 'check', 'action'] as $k) {
                    $t = $this->variant($o[$k] ?? '');
                    if ($t !== '' && $t !== []) {
                        $opt[$k] = $t;
                    }
                }
                $opts[] = $opt;
            }
            $questions[] = ['id' => strtolower($this->clean($q['id'] ?? '', 40)), 'area' => $this->clean($q['area'] ?? '', 30),
                'text' => $this->variant($q['text'] ?? '', 400), 'options' => $opts];
        }
        $def['questions'] = $questions;
        return $def;
    }

    /** Curăță o definiție venită ca JSON (modul avansat): doar tipuri simple, texte limitate. */
    private function cleanDef(array $d): array
    {
        $walk = function (mixed $v, int $depth) use (&$walk): mixed {
            if ($depth > 8) {
                return null;
            }
            if (is_array($v)) {
                $out = [];
                foreach ($v as $k => $x) {
                    if (is_string($k) && !preg_match('~^[a-z0-9_]{1,40}$~', $k)) {
                        continue;
                    }
                    $out[$k] = $walk($x, $depth + 1);
                }
                return $out;
            }
            if (is_int($v) || is_float($v) || is_bool($v) || $v === null) {
                return $v;
            }
            return $this->clean($v, 3000);
        };
        return $walk($d, 0);
    }

    /** add_q, del_q:I, up_q:I, down_q:I, add_o:I, del_o:I:J */
    private function op(array $def, string $op): array
    {
        $p = explode(':', $op);
        $qs = array_values($def['questions'] ?? []);
        $i = (int) ($p[1] ?? -1);
        $anchor = '';
        switch ($p[0]) {
            case 'add_q':
                $n = count($qs) + 1;
                $ids = array_column($qs, 'id');
                $qid = 'intrebare_' . $n;
                while (in_array($qid, $ids, true)) {
                    $qid .= '_' . $n;
                }
                $qs[] = ['id' => $qid, 'area' => (string) (array_key_first($def['areas'] ?? []) ?? ''), 'text' => '',
                    'options' => [['id' => 'a', 'level' => 0, 'label' => ''], ['id' => 'b', 'level' => 3, 'label' => '']]];
                $anchor = 'q-' . (count($qs) - 1);
                break;
            case 'del_q':
                if (isset($qs[$i])) {
                    array_splice($qs, $i, 1);
                    $anchor = 'intrebari';
                }
                break;
            case 'up_q':
            case 'down_q':
                $j = $p[0] === 'up_q' ? $i - 1 : $i + 1;
                if (isset($qs[$i], $qs[$j])) {
                    [$qs[$i], $qs[$j]] = [$qs[$j], $qs[$i]];
                    $anchor = 'q-' . $j;
                }
                break;
            case 'add_o':
                if (isset($qs[$i])) {
                    $ids = array_column($qs[$i]['options'], 'id');
                    $oid = 'a';
                    while (in_array($oid, $ids, true)) {
                        $oid = chr(ord($oid) + 1);
                    }
                    $qs[$i]['options'][] = ['id' => $oid, 'level' => 2, 'label' => ''];
                    $anchor = 'q-' . $i;
                }
                break;
            case 'del_o':
                $j = (int) ($p[2] ?? -1);
                if (isset($qs[$i]['options'][$j])) {
                    array_splice($qs[$i]['options'], $j, 1);
                    $anchor = 'q-' . $i;
                }
                break;
        }
        $def['questions'] = $qs;
        return [$def, $anchor];
    }

    /** Pentru șablon: textul unei variante, indiferent dacă e șir sau tablou. */
    public static function part(mixed $text, string $variant): string
    {
        if (is_array($text)) {
            return (string) ($text[$variant] ?? '');
        }
        return $variant === 'default' ? (string) $text : '';
    }

    public static function levelText(int $l): string
    {
        return ['0 · informal', '1 · depinde de persoane', '2 · parțial organizat', '3 · organizat și verificat'][$l] ?? (string) $l;
    }

    public static function plain(mixed $t): string
    {
        return Engine::t($t, 'default');
    }
}
