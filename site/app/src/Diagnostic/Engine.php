<?php
declare(strict_types=1);

namespace Radiant\Diagnostic;

/**
 * Motorul Radarului Radiant. Determinist: aceleași răspunsuri + aceeași versiune = același rezultat.
 *
 * Reguli (vezi docs/REGULI-DIAGNOSTIC.md):
 *  1. Publicul formulării: „department” dacă persoana răspunde pentru o divizie; „solo” dacă firma nu are
 *     angajați; altfel „default”.
 *  2. Nivelul unei zone = media nivelurilor opțiunilor alese (0–3); răspunsurile „Nu știu” nu intră în medie.
 *  3. Observația principală = opțiunea cu nivelul cel mai mic. La egalitate: zona aleasă în primul ecran,
 *     apoi ordinea întrebărilor din definiție.
 *  4. Dacă toate răspunsurile au nivel 3 → textul de consolidare („fallback”).
 *  5. Cifrele financiare nu influențează observația, prioritatea sau nivelurile.
 */
final class Engine
{
    public const UNKNOWN = 'nk';

    public const INDUSTRIES = ['Producție', 'Comerț B2B / distribuție', 'Comerț cu amănuntul / online', 'Construcții și instalații',
        'Servicii profesionale', 'IT și software', 'Transport și logistică', 'HoReCa și turism', 'Sănătate', 'Agricultură și industrie alimentară', 'Alt domeniu'];
    public const ROLES = ['owner' => 'Proprietar sau asociat', 'ceo' => 'Director general', 'sales_dir' => 'Director comercial sau de vânzări',
        'division_dir' => 'Director de divizie sau departament', 'team_lead' => 'Manager de echipă', 'other' => 'Alt rol'];
    public const SCOPES = ['company' => 'Întreaga firmă', 'department' => 'Departamentul sau divizia mea'];
    public const FIRST_CHOICES = ['vanzari', 'decizii', 'livrare', 'nimic'];

    /**
     * Definiția în limba cerută. Textele în engleză stau în $def['en'], pe aceleași id-uri de întrebări
     * și opțiuni; zonele, nivelurile și regulile rămân cele din definiția de bază. Un text netradus
     * rămâne în română (nu se inventează).
     */
    public static function localize(array $def, ?string $lang = null): array
    {
        $lang ??= \Radiant\Lang::current();
        $en = is_array($def['en'] ?? null) ? $def['en'] : [];
        unset($def['en']);
        if ($lang !== 'en' || !$en) {
            return $def;
        }
        $pick = static fn(mixed $ro, mixed $tr): mixed => (is_string($tr) && trim($tr) !== '') || (is_array($tr) && trim((string) ($tr['default'] ?? '')) !== '') ? $tr : $ro;
        $def['title'] = $pick($def['title'] ?? '', $en['title'] ?? null);
        foreach (['title', 'text', 'privacy'] as $k) {
            if (isset($def['intro'][$k])) {
                $def['intro'][$k] = $pick($def['intro'][$k], $en['intro'][$k] ?? null);
            }
        }
        $def['finance_intro'] = $pick($def['finance_intro'] ?? '', $en['finance_intro'] ?? null);
        foreach (($def['level_labels'] ?? []) as $i => $l) {
            $def['level_labels'][$i] = $pick($l, $en['level_labels'][$i] ?? null);
        }
        foreach (($def['areas'] ?? []) as $k => $a) {
            $def['areas'][$k]['label'] = $pick($a['label'], $en['areas'][$k]['label'] ?? null);
        }
        foreach (['observation', 'check', 'action'] as $k) {
            if (isset($def['fallback'][$k])) {
                $def['fallback'][$k] = $pick($def['fallback'][$k], $en['fallback'][$k] ?? null);
            }
        }
        $def['unknown_note'] = $pick($def['unknown_note'] ?? '', $en['unknown_note'] ?? null);
        foreach ($def['questions'] as $qi => $q) {
            $qe = $en['questions'][$q['id']] ?? [];
            $def['questions'][$qi]['text'] = $pick($q['text'], $qe['text'] ?? null);
            foreach ($q['options'] as $oi => $o) {
                $oe = $qe['options'][$o['id']] ?? [];
                foreach (['label', 'observation', 'check', 'action'] as $k) {
                    if (array_key_exists($k, $o)) {
                        $def['questions'][$qi]['options'][$oi][$k] = $pick($o[$k], $oe[$k] ?? null);
                    }
                }
            }
        }
        $def['lang'] = 'en';
        return $def;
    }

    /** Rezolvă un text care poate avea variante. */
    public static function t(mixed $text, string $audience): string
    {
        if (is_array($text)) {
            $v = $text[$audience] ?? '';
            return (string) ($v !== '' && $v !== null ? $v : ($text['default'] ?? ''));
        }
        return (string) $text;
    }

    /**
     * Validează și normalizează răspunsurile brute.
     * @return array{answers: array, errors: array}
     */
    public static function normalize(array $def, array $in): array
    {
        $errors = [];
        $year = (int) ($in['fin_year'] ?? 0);
        $thisYear = (int) gmdate('Y');
        if ($year < 2000 || $year > $thisYear) {
            $year = $thisYear - 1;
        }
        $cur = in_array($in['fin_currency'] ?? 'RON', Finance::CURRENCIES, true) ? ($in['fin_currency'] ?? 'RON') : 'RON';
        $industry = in_array($in['industry'] ?? '', self::INDUSTRIES, true) ? $in['industry'] : '';
        $role = array_key_exists($in['role'] ?? '', self::ROLES) ? $in['role'] : '';
        $scope = array_key_exists($in['scope'] ?? '', self::SCOPES) ? $in['scope'] : 'company';
        $first = in_array($in['first_choice'] ?? '', self::FIRST_CHOICES, true) ? $in['first_choice'] : '';

        $rev = Finance::value((string) ($in['rev_mode'] ?? 'omit'), $in['rev_exact'] ?? '', (string) ($in['rev_range'] ?? ''),
            Finance::revenueBands($cur), false, false);
        $prof = Finance::value((string) ($in['prof_mode'] ?? 'omit'), $in['prof_exact'] ?? '', (string) ($in['prof_range'] ?? ''),
            Finance::profitBands($cur), true, false);
        $emp = Finance::value((string) ($in['emp_mode'] ?? 'omit'), $in['emp_exact'] ?? '', (string) ($in['emp_range'] ?? ''),
            Finance::employeeBands(), false, true);
        foreach (['rev' => [$rev, 'Cifra de afaceri'], 'prof' => [$prof, 'Profitul net'], 'emp' => [$emp, 'Numărul de angajați']] as $k => [$v, $label]) {
            if (!empty($v['error'])) {
                $errors[$k] = t($label) . ': ' . t($v['error']);
            }
        }

        $answers = [];
        foreach ($def['questions'] as $q) {
            $a = (string) ($in['q'][$q['id']] ?? $in['q_' . $q['id']] ?? '');
            $valid = array_column($q['options'], 'id');
            if ($a === self::UNKNOWN || in_array($a, $valid, true)) {
                $answers[$q['id']] = $a;
            } else {
                $errors['q_' . $q['id']] = t('Alege un răspuns.');
            }
        }

        return ['answers' => [
            'context' => ['industry' => $industry, 'role' => $role, 'scope' => $scope, 'first_choice' => $first],
            'finance' => ['year' => $year, 'currency' => $cur, 'revenue' => $rev, 'profit' => $prof, 'employees' => $emp],
            'q' => $answers,
        ], 'errors' => $errors];
    }

    public static function audience(array $answers): string
    {
        if (($answers['context']['scope'] ?? '') === 'department') {
            return 'department';
        }
        $emp = $answers['finance']['employees'] ?? null;
        if ($emp && $emp['mode'] !== 'omit' && $emp['max'] !== null && $emp['max'] <= 0) {
            return 'solo';
        }
        return 'default';
    }

    /** Calculează rezultatul complet (instantaneu, salvat ca atare dacă persoana alege o acțiune). */
    public static function evaluate(array $def, array $answers): array
    {
        $aud = self::audience($answers);
        $fin = $answers['finance'];
        $first = $answers['context']['first_choice'] ?? '';
        $firstArea = $def['first_choice_area'][$first] ?? '';

        // Niveluri pe zone
        $sum = [];
        $cnt = [];
        $unknown = 0;
        $chosen = [];
        $summary = [];
        foreach ($def['questions'] as $qi => $q) {
            $aid = $answers['q'][$q['id']] ?? '';
            $opt = null;
            foreach ($q['options'] as $o) {
                if ($o['id'] === $aid) {
                    $opt = $o;
                }
            }
            $summary[] = [
                'question' => self::t($q['text'], $aud),
                'answer' => $aid === self::UNKNOWN ? t('Nu știu / nu se aplică') : ($opt ? self::t($opt['label'], $aud) : '—'),
                'area' => $q['area'],
            ];
            if ($aid === self::UNKNOWN || !$opt) {
                $unknown++;
                continue;
            }
            $sum[$q['area']] = ($sum[$q['area']] ?? 0) + (int) $opt['level'];
            $cnt[$q['area']] = ($cnt[$q['area']] ?? 0) + 1;
            $chosen[] = ['q' => $q, 'o' => $opt, 'order' => $qi];
        }
        $areas = [];
        foreach ($def['areas'] as $key => $a) {
            $level = isset($cnt[$key]) ? round($sum[$key] / $cnt[$key], 2) : null;
            $areas[] = [
                'key' => $key,
                'label' => $a['label'],
                'level' => $level,
                'level_label' => $level === null ? t('Fără răspuns') : ($def['level_labels'][(int) floor($level + 0.0001)] ?? ''),
            ];
        }

        // Observația principală: nivel minim; egalitate → zona din primul ecran, apoi ordinea întrebărilor.
        usort($chosen, static function ($x, $y) use ($firstArea) {
            $l = (int) $x['o']['level'] <=> (int) $y['o']['level'];
            if ($l !== 0) {
                return $l;
            }
            $fx = $x['q']['area'] === $firstArea ? 0 : 1;
            $fy = $y['q']['area'] === $firstArea ? 0 : 1;
            return $fx <=> $fy ?: $x['order'] <=> $y['order'];
        });
        $primary = null;
        if ($chosen && (int) $chosen[0]['o']['level'] < 3) {
            $c = $chosen[0];
            $primary = [
                'question_id' => $c['q']['id'],
                'option_id' => $c['o']['id'],
                'area' => $c['q']['area'],
                'area_label' => $def['areas'][$c['q']['area']]['label'] ?? '',
                'observation' => self::t($c['o']['observation'] ?? '', $aud),
                'check' => self::t($c['o']['check'] ?? '', $aud),
                'action' => self::t($c['o']['action'] ?? '', $aud),
            ];
        } else {
            $fb = $def['fallback'];
            $primary = [
                'question_id' => null, 'option_id' => null, 'area' => null, 'area_label' => '',
                'observation' => self::t($fb['observation'], $aud),
                'check' => self::t($fb['check'], $aud),
                'action' => self::t($fb['action'], $aud),
            ];
            if (!$chosen) {
                $primary['observation'] = self::t($def['unknown_note'], $aud);
            }
        }

        // A doua zonă de urmărit: următoarea zonă cu nivel minim, diferită de cea principală.
        $second = null;
        $sorted = array_values(array_filter($areas, static fn($a) => $a['level'] !== null && $a['key'] !== $primary['area'] && $a['level'] < 3));
        usort($sorted, static fn($a, $b) => $a['level'] <=> $b['level']);
        if ($sorted) {
            $second = $sorted[0]['label'];
        }

        $margin = Finance::margin($fin['revenue'], $fin['profit']);
        $rpe = Finance::revenuePerEmployee($fin['revenue'], $fin['employees'], $fin['currency']);
        $firstNotes = [
            'vanzari' => 'La început ai spus că vânzările s-ar bloca primele dacă ai lipsi o săptămână.',
            'decizii' => 'La început ai spus că deciziile s-ar bloca primele dacă ai lipsi o săptămână.',
            'livrare' => 'La început ai spus că livrarea s-ar bloca prima dacă ai lipsi o săptămână.',
            'nimic' => 'La început ai spus că nimic important nu s-ar bloca dacă ai lipsi o săptămână.',
        ];

        return [
            'lang' => \Radiant\Lang::current(),
            'audience' => $aud,
            'scope' => $answers['context']['scope'] ?? 'company',
            'scope_note' => ($answers['context']['scope'] ?? '') === 'department'
                ? t('Cifrele financiare sunt ale companiei. Practicile descrise sunt ale departamentului sau diviziei tale.')
                : '',
            'first_choice' => $first,
            'first_choice_note' => isset($firstNotes[$first]) ? t($firstNotes[$first]) : '',
            'areas' => $areas,
            'primary' => $primary,
            'second_area' => $second,
            'unknown_count' => $unknown,
            'unknown_note' => $unknown >= 3 ? self::t($def['unknown_note'], $aud) : '',
            'finance' => [
                'year' => $fin['year'],
                'currency' => $fin['currency'],
                'revenue_label' => $fin['revenue']['label'],
                'profit_label' => $fin['profit']['label'],
                'employees_label' => $fin['employees']['label'],
                'margin' => $margin,
                'revenue_per_employee' => $rpe,
            ],
            'summary' => $summary,
        ];
    }

    /** Date despre definiție pentru interfața publică (fără reguli interne inutile). */
    public static function publicDefinition(array $def): array
    {
        return [
            'areas' => $def['areas'],
            'questions' => array_map(static fn($q) => [
                'id' => $q['id'], 'area' => $q['area'], 'text' => $q['text'],
                'options' => array_map(static fn($o) => ['id' => $o['id'], 'label' => $o['label']], $q['options']),
            ], $def['questions']),
        ];
    }
}
