<?php
declare(strict_types=1);

namespace Radiant\Lab;

/**
 * Maturity Assessment: 6 dimensiuni ale sistemului de management × 3 practici, pe o scară cu 4 niveluri.
 * Nivelul unei dimensiuni = media răspunsurilor cunoscute (1–4); indicele = (media dimensiunilor − 1) / 3 × 100.
 * „Nu știu” nu intră în calcul. Răspunsurile nu se salvează. Textele sunt în română; engleza vine din lang/en.php.
 */
final class Maturity
{
    public const UNKNOWN = 'nk';

    /** Scara (valoare → etichetă și descriere). */
    public const SCALE = [
        1 => ['Informal', 'Se face ocazional, fiecare în felul lui.'],
        2 => ['Depinde de anumite persoane', 'Funcționează când sunt de față anumite persoane.'],
        3 => ['Organizat parțial', 'Există reguli scrise, dar nu se verifică regulat.'],
        4 => ['Organizat și verificat regulat', 'Regulile sunt scrise, se aplică și se verifică la termen.'],
    ];

    /** Dimensiunile, practicile evaluate și primul pas recomandat. */
    public const DIMENSIONS = [
        'strategie' => [
            'label' => 'Strategie și direcție',
            'short' => 'Strategie',
            'items' => [
                's1' => 'Obiectivele firmei pentru următoarele 12 luni sunt scrise, cu cifre, termene și responsabili.',
                's2' => 'Prioritățile echipelor decurg din aceste obiective.',
                's3' => 'Direcția se revizuiește periodic: ce continuăm, ce schimbăm, ce oprim.',
            ],
            'step' => 'Scrie trei obiective pentru următoarele 12 luni, fiecare cu o cifră, un termen și un responsabil, și discută-le cu echipa de conducere într-o întâlnire de o oră.',
        ],
        'procese' => [
            'label' => 'Procese și organizare',
            'short' => 'Procese',
            'items' => [
                'p1' => 'Procesele principale, de la comandă la încasare, sunt descrise: pași, roluri, ce se predă între pași.',
                'p2' => 'Predarea lucrului între persoane sau departamente se face după reguli clare.',
                'p3' => 'Problemele care se repetă duc la schimbarea procesului, nu doar la rezolvarea cazului.',
            ],
            'step' => 'Alege procesul care produce cele mai multe reveniri și desenează-l pe o pagină: pașii, cine face fiecare pas și ce se predă între pași. Verifică desenul cu oamenii care lucrează în proces.',
        ],
        'indicatori' => [
            'label' => 'Indicatori de performanță',
            'short' => 'Indicatori',
            'items' => [
                'k1' => 'Firma urmărește puțini indicatori, fiecare cu o definiție și un mod de calcul clar.',
                'k2' => 'Indicatorii se analizează la un ritm fix, de exemplu lunar.',
                'k3' => 'Analiza indicatorilor duce la decizii, iar deciziile se urmăresc până la capăt.',
            ],
            'step' => 'Alege cinci indicatori, scrie pentru fiecare cum se calculează și cine îl raportează, apoi analizează-i lunar, în aceeași zi, cu o listă de decizii și termene.',
        ],
        'calitate' => [
            'label' => 'Calitate',
            'short' => 'Calitate',
            'items' => [
                'q1' => 'Cerințele clientului se clarifică și se confirmă înainte de livrare.',
                'q2' => 'Lucrul se verifică înainte să ajungă la client.',
                'q3' => 'Reclamațiile și refacerile se înregistrează, iar cauza lor se tratează.',
            ],
            'step' => 'Pentru ultimele zece reclamații sau refaceri, notează cauza și pasul din proces unde a apărut. Tratează mai întâi cauza care se repetă cel mai des.',
        ],
        'oameni' => [
            'label' => 'Oameni și responsabilități',
            'short' => 'Oameni',
            'items' => [
                'o1' => 'Responsabilitățile fiecărui rol sunt scrise și cunoscute de cei care îl ocupă.',
                'o2' => 'Oamenii noi sunt integrați după un plan: instruire, documente, o persoană de contact.',
                'o3' => 'Când lipsește o persoană-cheie, altcineva îi poate prelua lucrul.',
            ],
            'step' => 'Pentru fiecare rol-cheie, scrie pe o pagină responsabilitățile, deciziile pe care le poate lua și cine îl înlocuiește când lipsește.',
        ],
        'digital' => [
            'label' => 'Digital și date',
            'short' => 'Digital',
            'items' => [
                'd1' => 'Datele despre clienți, comenzi și facturi sunt într-un singur sistem, nu în fișiere separate.',
                'd2' => 'Rapoartele de care conducerea are nevoie se obțin fără prelucrare manuală îndelungată.',
                'd3' => 'Accesul la date este controlat și există copii de siguranță verificate.',
            ],
            'step' => 'Fă lista locurilor unde se țin datele despre clienți, comenzi și facturi (fișiere, aplicații, e-mail) și stabilește, pentru fiecare tip de date, o singură sursă de adevăr.',
        ],
    ];

    /** Numărul total de practici. */
    public static function count(): int
    {
        return array_sum(array_map(static fn($d) => count($d['items']), self::DIMENSIONS));
    }

    /**
     * Citește răspunsurile din formular.
     * @return array{answers: array<string,string>, errors: array<string,string>}
     */
    public static function read(array $post): array
    {
        $raw = is_array($post['a'] ?? null) ? $post['a'] : [];
        $answers = [];
        $errors = [];
        foreach (self::DIMENSIONS as $d) {
            foreach (array_keys($d['items']) as $id) {
                $v = (string) ($raw[$id] ?? '');
                if ($v === self::UNKNOWN || (ctype_digit($v) && isset(self::SCALE[(int) $v]))) {
                    $answers[$id] = $v;
                } else {
                    $errors[$id] = 'Alege un răspuns sau „Nu știu”.';
                }
            }
        }
        return ['answers' => $answers, 'errors' => $errors];
    }

    /** Eticheta de nivel pentru o valoare medie între 1 și 4. */
    public static function levelLabel(?float $avg): string
    {
        if ($avg === null) {
            return 'Fără răspuns';
        }
        return self::SCALE[max(1, min(4, (int) round($avg)))][0];
    }

    /**
     * Rezultatul.
     * @param array<string,string> $answers
     */
    public static function score(array $answers): array
    {
        $dims = [];
        $known = [];
        $unknown = 0;
        foreach (self::DIMENSIONS as $key => $d) {
            $vals = [];
            foreach (array_keys($d['items']) as $id) {
                $a = $answers[$id] ?? self::UNKNOWN;
                if ($a === self::UNKNOWN) {
                    $unknown++;
                } else {
                    $vals[] = (int) $a;
                }
            }
            $avg = $vals ? array_sum($vals) / count($vals) : null;
            $dims[$key] = [
                'key' => $key, 'label' => $d['label'], 'short' => $d['short'], 'level' => $avg,
                'level_label' => self::levelLabel($avg), 'answered' => count($vals), 'step' => $d['step'],
                'index' => $avg === null ? null : (int) round(($avg - 1) / 3 * 100),
            ];
            if ($avg !== null) {
                $known[$key] = $avg;
            }
        }
        $avgAll = $known ? array_sum($known) / count($known) : null;
        $weakest = null;
        if ($known) {
            $min = min($known);
            $weakest = (string) array_search($min, $known, true); // la egalitate, prima în ordinea dimensiunilor
        }
        $strongest = null;
        if (count($known) > 1 && max($known) > min($known)) {
            $strongest = (string) array_search(max($known), $known, true);
        }
        return [
            'index' => $avgAll === null ? null : (int) round(($avgAll - 1) / 3 * 100),
            'level' => $avgAll,
            'level_label' => self::levelLabel($avgAll),
            'dimensions' => $dims,
            'weakest' => $weakest,
            'strongest' => $strongest,
            'unknown' => $unknown,
            'missing_dims' => array_values(array_diff(array_keys(self::DIMENSIONS), array_keys($known))),
            'even' => count($known) > 1 && max($known) === min($known),
        ];
    }
}
