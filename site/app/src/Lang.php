<?php
declare(strict_types=1);

namespace Radiant;

/**
 * Limba paginii curente (română implicit, engleză sub /en/).
 *
 * Intern, toate adresele sunt cele românești. url() le traduce la afișare când pagina e în engleză,
 * iar Kernel traduce înapoi adresa cerută (/en/consulting → /consultanta) înainte de rutare.
 * Paginile de conținut au un slug englezesc (coloana slug_en), folosit doar sub /en/.
 */
final class Lang
{
    public const DEFAULT = 'ro';
    public const LANGS = ['ro', 'en'];
    public const NAMES = ['ro' => 'Română', 'en' => 'English'];

    /** Primul segment al adreselor publice: română → engleză. */
    public const SEGMENTS = [
        'filosofie' => 'philosophy',
        'consultanta' => 'consulting',
        'programe' => 'programs',
        'perspective' => 'insights',
        'metodologie' => 'methodology',
        'business-lab' => 'business-lab',
        'despre' => 'about',
        'contact' => 'contact',
        'solicita-oferta' => 'request-a-proposal',
        'abonare' => 'subscribe',
        'dezabonare' => 'unsubscribe',
        'radar' => 'radar',
        'instrumente' => 'tools',
    ];

    /** Al doilea segment, pentru adresele fixe. */
    public const SUB = [
        'instrumente' => ['fisa-urmarire-oferte' => 'offer-tracking-sheet'],
        'business-lab' => ['maturitate' => 'maturity', 'simulatoare' => 'simulators', 'benchmark' => 'benchmark'],
        'abonare' => ['confirmare' => 'confirm'],
        'radar' => ['rezultat' => 'result', 'eveniment' => 'event', 'raport' => 'report', 'discutie' => 'discuss'],
    ];

    private static string $current = self::DEFAULT;
    private static ?array $dict = null;
    /** @var array{0: array<string,string>, 1: array<string,string>}|null */
    private static ?array $slugs = null;

    public static function set(string $lang): void
    {
        self::$current = in_array($lang, self::LANGS, true) ? $lang : self::DEFAULT;
    }

    public static function current(): string
    {
        return self::$current;
    }

    public static function isEn(): bool
    {
        return self::$current === 'en';
    }

    /** Codul pentru atributul lang / inLanguage. */
    public static function tag(?string $lang = null): string
    {
        return ($lang ?? self::$current) === 'en' ? 'en' : 'ro';
    }

    public static function locale(?string $lang = null): string
    {
        return ($lang ?? self::$current) === 'en' ? 'en_US' : 'ro_RO';
    }

    /** Rulează $fn cu altă limbă activă (ex. un e-mail trimis în limba contactului). */
    public static function with(string $lang, callable $fn): mixed
    {
        $prev = self::$current;
        self::set($lang);
        try {
            return $fn();
        } finally {
            self::$current = $prev;
        }
    }

    /** Traducerea unui text de interfață. Cheia este textul românesc; lipsa traducerii întoarce textul original. */
    public static function t(string $ro, array $vars = []): string
    {
        $s = $ro;
        if (self::$current === 'en') {
            if (self::$dict === null) {
                $file = RADIANT_APP . '/lang/en.php';
                $d = is_file($file) ? (static fn() => require $file)() : [];
                self::$dict = is_array($d) ? $d : [];
            }
            $s = self::$dict[$ro] ?? $ro;
        }
        return $vars ? strtr($s, $vars) : $s;
    }

    /** Alege dintre două texte (ro, en) după limba curentă. */
    public static function pick(string $ro, string $en): string
    {
        return self::$current === 'en' && $en !== '' ? $en : $ro;
    }

    /** Uită hărțile de sluguri (după salvarea unei pagini). */
    public static function flush(): void
    {
        self::$slugs = null;
    }

    /** @return array{0: array<string,string>, 1: array<string,string>} [ro → ro-cu-slug-en, ro-cu-slug-en → ro] */
    private static function slugMaps(): array
    {
        if (self::$slugs !== null) {
            return self::$slugs;
        }
        $toEn = $toRo = [];
        try {
            if (App::hasInstance()) {
                $rows = App::instance()->db()->all("SELECT type, slug, slug_en FROM {p}pages WHERE slug_en IS NOT NULL AND slug_en <> '' AND system_key IS NULL");
                foreach ($rows as $r) {
                    $prefix = Content\Pages::prefix((string) $r['type']);
                    $toEn[$prefix . $r['slug']] = $prefix . $r['slug_en'];
                    $toRo[$prefix . $r['slug_en']] = $prefix . $r['slug'];
                }
            }
        } catch (\Throwable) {
            // înainte de migrarea care adaugă slug_en sau fără bază de date: doar adresele fixe
        }
        return self::$slugs = [$toEn, $toRo];
    }

    /** @return array{0:string,1:string} [cale, sufix ?query/#fragment] */
    private static function split(string $path): array
    {
        $pos = strcspn($path, '?#');
        return [substr($path, 0, $pos), substr($path, $pos)];
    }

    /**
     * Adresa englezească a unei adrese publice românești, sau null dacă adresa nu are variantă în engleză
     * (administrare, fișiere, pagini netraduse).
     */
    public static function toEn(string $roPath): ?string
    {
        [$path, $suffix] = self::split($roPath);
        $path = '/' . trim($path, '/');
        if ($path === '/') {
            return '/en/' . $suffix;
        }
        [$toEn] = self::slugMaps();
        $mapped = $toEn[$path] ?? null;
        $segs = explode('/', trim($mapped ?? $path, '/'));
        $first = $segs[0];
        if (isset(self::SEGMENTS[$first])) {
            $segs[0] = self::SEGMENTS[$first];
            if (isset($segs[1]) && $mapped === null) {
                $segs[1] = self::SUB[$first][$segs[1]] ?? $segs[1];
            }
        } elseif ($mapped === null) {
            return null;
        }
        return '/en/' . implode('/', $segs) . $suffix;
    }

    /** Este o adresă sub /en? */
    public static function isEnPath(string $path): bool
    {
        return $path === '/en' || str_starts_with($path, '/en/');
    }

    /** Adresa românească (internă) pentru o adresă cerută sub /en/. */
    public static function fromEn(string $enPath): string
    {
        $rest = trim(substr($enPath, 3), '/');
        if ($rest === '') {
            return '/';
        }
        $segs = explode('/', $rest);
        $rev = array_flip(self::SEGMENTS);
        $first = $rev[$segs[0]] ?? null;
        if ($first !== null) {
            $segs[0] = $first;
            if (isset($segs[1]) && isset(self::SUB[$first])) {
                $segs[1] = array_flip(self::SUB[$first])[$segs[1]] ?? $segs[1];
            }
        }
        $path = '/' . implode('/', $segs);
        [, $toRo] = self::slugMaps();
        return $toRo[$path] ?? $path;
    }

    /** Adresa aceleiași pagini în cealaltă limbă (pentru comutator și hreflang); null dacă nu există. */
    public static function alternate(string $roPath, string $lang): ?string
    {
        return $lang === 'en' ? self::toEn($roPath) : '/' . ltrim(self::split($roPath)[0], '/');
    }
}
