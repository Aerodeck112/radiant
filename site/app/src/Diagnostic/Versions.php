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
}
