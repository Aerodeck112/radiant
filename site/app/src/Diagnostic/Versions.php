<?php
declare(strict_types=1);

namespace Radiant\Diagnostic;

use Radiant\App;

/**
 * Versiunile definiției diagnosticului. O versiune publicată nu se mai modifică;
 * editarea creează o ciornă nouă. Rezultatele salvate păstrează version_id și instantaneul rezultatului.
 */
final class Versions
{
    public static function published(): ?array
    {
        $r = App::instance()->db()->one("SELECT * FROM {p}diagnostic_versions WHERE status = 'published' ORDER BY version DESC LIMIT 1");
        return $r ? $r + ['def' => json_dec($r['definition'], [])] : null;
    }

    public static function find(int $id): ?array
    {
        $r = App::instance()->db()->one('SELECT * FROM {p}diagnostic_versions WHERE id = :id', ['id' => $id]);
        return $r ? $r + ['def' => json_dec($r['definition'], [])] : null;
    }

    /** Validează structura unei definiții. @return string[] erori */
    public static function validate(array $def): array
    {
        $errors = [];
        $areas = array_keys($def['areas'] ?? []);
        if (count($areas) < 1) {
            $errors[] = 'Definiția trebuie să aibă cel puțin o zonă.';
        }
        $ids = [];
        foreach ($def['questions'] ?? [] as $i => $q) {
            $n = $i + 1;
            if (!preg_match('~^[a-z0-9_]{2,40}$~', (string) ($q['id'] ?? ''))) {
                $errors[] = "Întrebarea $n are un identificator invalid.";
            }
            if (isset($ids[$q['id'] ?? ''])) {
                $errors[] = "Întrebarea $n are un identificator duplicat.";
            }
            $ids[$q['id'] ?? ''] = true;
            if (!in_array($q['area'] ?? '', $areas, true)) {
                $errors[] = "Întrebarea $n are o zonă necunoscută.";
            }
            if (Engine::t($q['text'] ?? '', 'default') === '') {
                $errors[] = "Întrebarea $n nu are text.";
            }
            if (count($q['options'] ?? []) < 2) {
                $errors[] = "Întrebarea $n trebuie să aibă cel puțin două opțiuni.";
            }
            foreach ($q['options'] ?? [] as $j => $o) {
                $m = $j + 1;
                if (Engine::t($o['label'] ?? '', 'default') === '') {
                    $errors[] = "Întrebarea $n, opțiunea $m nu are text.";
                }
                if (!in_array((int) ($o['level'] ?? -1), [0, 1, 2, 3], true)) {
                    $errors[] = "Întrebarea $n, opțiunea $m are un nivel invalid (0–3).";
                }
                if ((int) ($o['level'] ?? 3) < 3 && (Engine::t($o['observation'] ?? '', 'default') === '' || Engine::t($o['action'] ?? '', 'default') === '')) {
                    $errors[] = "Întrebarea $n, opțiunea $m are nevoie de observație și acțiune (nivel sub 3).";
                }
            }
        }
        if (!($def['questions'] ?? [])) {
            $errors[] = 'Definiția nu are întrebări.';
        }
        return $errors;
    }
    /**
     * Verificare completă înaintea publicării: structura (validate), identificatori, texte generale
     * și o rulare de probă a motorului pe combinații extreme de răspunsuri.
     * @return string[] erori
     */
    public static function check(array $def): array
    {
        $errors = self::validate($def);
        foreach ($def['areas'] ?? [] as $k => $a) {
            if (!preg_match('~^[a-z0-9_]{2,30}$~', (string) $k)) {
                $errors[] = 'Zona „' . $k . '” are un identificator invalid.';
            }
            if (trim((string) ($a['label'] ?? '')) === '') {
                $errors[] = 'Zona „' . $k . '” nu are nume.';
            }
        }
        foreach ($def['questions'] ?? [] as $i => $q) {
            $seen = [];
            foreach ($q['options'] ?? [] as $j => $o) {
                $oid = (string) ($o['id'] ?? '');
                if (!preg_match('~^[a-z0-9_]{1,20}$~', $oid) || $oid === Engine::UNKNOWN) {
                    $errors[] = 'Întrebarea ' . ($i + 1) . ', opțiunea ' . ($j + 1) . ' are un identificator invalid.';
                }
                if (isset($seen[$oid])) {
                    $errors[] = 'Întrebarea ' . ($i + 1) . ' are două opțiuni cu același identificator („' . $oid . '”).';
                }
                $seen[$oid] = true;
            }
        }
        if (count($def['level_labels'] ?? []) !== 4) {
            $errors[] = 'Sunt necesare exact patru denumiri de nivel (0–3).';
        }
        foreach (['observation', 'check', 'action'] as $k) {
            if (Engine::t($def['fallback'][$k] ?? '', 'default') === '') {
                $errors[] = 'Textul de consolidare (când toate răspunsurile sunt la nivelul 3) nu are câmpul „' . $k . '”.';
            }
        }
        if (Engine::t($def['unknown_note'] ?? '', 'default') === '') {
            $errors[] = 'Lipsește nota pentru răspunsurile „Nu știu”.';
        }
        foreach ($def['first_choice_area'] ?? [] as $choice => $area) {
            if (!isset($def['areas'][$area])) {
                $errors[] = 'Alegerea „' . $choice . '” din primul ecran trimite către o zonă inexistentă („' . $area . '”).';
            }
        }
        if ($errors) {
            return array_values(array_unique($errors));
        }
        // Rulare de probă: prima opțiune peste tot, ultima peste tot, „Nu știu” peste tot, pe toate publicurile.
        try {
            foreach (['first', 'last', 'nk'] as $mode) {
                foreach (['company' => 'omit', 'department' => 'omit', 'solo' => 'exact'] as $scope => $emp) {
                    $in = ['fin_currency' => 'RON', 'fin_year' => (int) gmdate('Y') - 1, 'scope' => $scope === 'solo' ? 'company' : $scope, 'first_choice' => 'vanzari', 'emp_mode' => $emp, 'emp_exact' => '0', 'q' => []];
                    foreach ($def['questions'] as $q) {
                        $opts = array_column($q['options'], 'id');
                        $in['q'][$q['id']] = $mode === 'nk' ? Engine::UNKNOWN : ($mode === 'first' ? $opts[0] : end($opts));
                    }
                    $norm = Engine::normalize($def, $in);
                    if ($norm['errors']) {
                        return ['Rularea de probă a eșuat: ' . implode(' ', $norm['errors'])];
                    }
                    $r = Engine::evaluate($def, $norm['answers']);
                    if (trim((string) $r['primary']['observation']) === '' || trim((string) $r['primary']['action']) === '') {
                        $errors[] = 'Rularea de probă (' . $mode . ', ' . $scope . ') produce un rezultat fără observație sau acțiune.';
                    }
                }
            }
        } catch (\Throwable $e) {
            $errors[] = 'Rularea de probă a motorului a eșuat: ' . $e->getMessage();
        }
        return array_values(array_unique($errors));
    }

    /** Creează o ciornă nouă pornind de la o versiune existentă. */
    public static function cloneAsDraft(int $id, ?int $userId): int
    {
        $db = App::instance()->db();
        $src = self::find($id);
        if (!$src) {
            throw new \RuntimeException('Versiunea nu există.');
        }
        $next = (int) $db->value('SELECT COALESCE(MAX(version), 0) + 1 FROM {p}diagnostic_versions');
        return $db->insert('diagnostic_versions', [
            'version' => $next, 'status' => 'draft', 'definition' => $src['definition'],
            'notes' => mb_substr('Pornită din versiunea ' . $src['version'], 0, 255), 'created_by' => $userId, 'created_at' => now_utc(),
        ]);
    }

    /** Publică o ciornă; versiunea publicată anterior devine arhivată. Rezultatele vechi își păstrează version_id. */
    public static function publish(int $id): void
    {
        $db = App::instance()->db();
        $db->tx(function ($db) use ($id) {
            $db->run("UPDATE {p}diagnostic_versions SET status = 'archived' WHERE status = 'published' AND id <> :id", ['id' => $id]);
            $db->update('diagnostic_versions', ['status' => 'published', 'published_at' => now_utc()], 'id = :id', ['id' => $id]);
        });
    }

    /** Numărul de rezultate salvate și de diagnostice începute/finalizate, pe versiune. */
    public static function stats(): array
    {
        $db = App::instance()->db();
        $out = [];
        foreach ($db->all('SELECT version_id, COUNT(*) n FROM {p}diagnostic_results GROUP BY version_id') as $r) {
            $out[(int) $r['version_id']]['results'] = (int) $r['n'];
        }
        foreach ($db->all('SELECT version_id, event, COUNT(*) n FROM {p}diagnostic_events GROUP BY version_id, event') as $r) {
            $out[(int) $r['version_id']][$r['event']] = (int) $r['n'];
        }
        return $out;
    }

    /**
     * Adaugă textele în engleză ale Radarului (seed/diagnostic_en.php) la definiția publicată (folosită la actualizarea 1.1.0).
     * Dacă versiunea publicată este cea din conținutul inițial, traducerea se adaugă direct (textele românești nu se schimbă);
     * dacă a fost modificată în administrare, se creează o ciornă nouă cu traducerea, de verificat și publicat.
     * @return string[] note pentru jurnalul actualizării
     */
    public static function addEnglish(\Radiant\Db $db): array
    {
        $file = RADIANT_APP . '/seed/diagnostic_en.php';
        if (!is_file($file)) {
            return [];
        }
        $en = require $file;
        $pub = $db->one("SELECT * FROM {p}diagnostic_versions WHERE status = 'published' ORDER BY version DESC LIMIT 1");
        if (!$pub) {
            return [];
        }
        $def = json_dec($pub['definition'], []);
        if (!is_array($def) || isset($def['en'])) {
            return [];
        }
        $seed = require RADIANT_APP . '/seed/diagnostic.php';
        unset($seed['en']);
        $def['en'] = $en;
        if (json_enc($seed) === json_enc(array_diff_key($def, ['en' => 1]))) {
            $db->update('diagnostic_versions', ['definition' => json_enc($def)], 'id = :id', ['id' => $pub['id']]);
            return ['Radarul: textele în engleză au fost adăugate versiunii publicate (întrebările în română sunt neschimbate).'];
        }
        if ($db->value("SELECT id FROM {p}diagnostic_versions WHERE status = 'draft'")) {
            return ['Radarul: versiunea publicată a fost modificată și există deja o ciornă; traducerea în engleză se adaugă din administrare.'];
        }
        $db->insert('diagnostic_versions', [
            'version' => (int) $db->value('SELECT MAX(version) FROM {p}diagnostic_versions') + 1, 'status' => 'draft',
            'definition' => json_enc($def), 'notes' => 'Traducerea în engleză (actualizarea 1.1.0), de verificat înainte de publicare',
            'created_at' => now_utc(), 'published_at' => null,
        ]);
        return ['Radarul: versiunea publicată a fost modificată în administrare, așa că traducerea în engleză a fost pusă într-o ciornă nouă, de verificat și publicat.'];
    }
}
