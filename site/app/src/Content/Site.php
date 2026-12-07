<?php
declare(strict_types=1);

namespace Radiant\Content;

use Radiant\App;
use Radiant\Lang;

/**
 * Date de site folosite de șabloane: societate, contact, meniuri, logo, SEO implicit.
 * Nicio valoare de contact nu este scrisă în cod: totul vine din setări.
 */
final class Site
{
    public static function s(string $group, string $key, mixed $default = ''): mixed
    {
        return App::instance()->settings()->group($group, $key, $default);
    }

    public static function brand(): string
    {
        return (string) self::s('site', 'brand_name', 'Radiant Advanced Consulting');
    }

    public static function companyName(): string
    {
        return (string) self::s('company', 'name', 'Radiant Advanced Consulting SRL');
    }

    /**
     * Reprezentantul legal, păstrat doar intern (administrare). Regula clientului: numele unei persoane
     * nu apare nicăieri pe site; butoanele spun „Discută cu un reprezentant Radiant Consulting”.
     */
    public static function representative(): string
    {
        return (string) self::s('company', 'representative', '');
    }

    public static function contactEmail(): string
    {
        return (string) self::s('contact', 'email', '');
    }

    public static function contactPhone(): string
    {
        return (string) self::s('contact', 'phone', '');
    }

    /** Pagina de LinkedIn a firmei (doar https://…linkedin.com/…), sau șir gol dacă nu a fost completată. */
    public static function linkedin(): string
    {
        $u = trim((string) self::s('contact', 'linkedin', ''));
        return preg_match('~^https://([a-z0-9-]+\.)*linkedin\.com/~i', $u) ? $u : '';
    }

    /** Meniul, cu etichetele în limba paginii (label_en / note_en; fără traducere rămâne eticheta românească). */
    public static function menu(string $name): array
    {
        $m = App::instance()->settings()->get('menu_' . $name, []);
        $m = is_array($m) ? $m : [];
        if (Lang::isEn()) {
            foreach ($m as &$it) {
                $it['label'] = trim((string) ($it['label_en'] ?? '')) ?: ($it['label'] ?? '');
                $it['note'] = trim((string) ($it['note_en'] ?? '')) ?: ($it['note'] ?? '');
            }
            unset($it);
        }
        return $m;
    }

    /** Cheia setărilor primei pagini pentru limba dată (home / home_en). */
    public static function homeKey(?string $lang = null): string
    {
        return ($lang ?? Lang::current()) === 'en' ? 'home_en' : 'home';
    }

    /** Conținutul publicat al primei pagini în limba paginii (fără varianta engleză: cea românească). */
    public static function home(): array
    {
        $st = App::instance()->settings();
        $h = $st->get(self::homeKey(), []);
        if (Lang::isEn() && !$h) {
            $h = $st->get('home', []);
        }
        return is_array($h) ? $h : [];
    }

    /** O setare text cu variantă englezească în aceeași grupă (cheie_en). */
    public static function sl(string $group, string $key, string $default = ''): string
    {
        if (Lang::isEn()) {
            $en = trim((string) self::s($group, $key . '_en', ''));
            if ($en !== '') {
                return $en;
            }
        }
        return (string) self::s($group, $key, $default);
    }

    /** Logo personalizat încărcat din administrare (sau null → logoul oficial inclus în site). */
    public static function logo(string $variant = 'dark'): ?array
    {
        $id = (int) self::s('site', $variant === 'dark' ? 'logo_dark' : 'logo_light', 0);
        if ($id <= 0) {
            return null;
        }
        return Media::find($id);
    }

    public static function ogImageUrl(?int $mediaId = null): string
    {
        $id = $mediaId ?: (int) self::s('site', 'og_image', 0);
        if ($id > 0 && ($m = Media::find($id))) {
            return Media::url($m, 1200, true);
        }
        return App::instance()->baseUrl() . '/assets/img/og-default.jpg';
    }

    public static function titleSuffix(): string
    {
        // Formularul de setări elimină spațiile de la capete: spațiul dinaintea sufixului se pune aici.
        $sfx = trim((string) self::s('seo', 'title_suffix', ' | Radiant Advanced Consulting'));
        return $sfx === '' ? '' : ' ' . $sfx;
    }

    public static function companyLines(): array
    {
        $c = App::instance()->settings()->get('company', []);
        $lines = [];
        $lines[] = $c['name'] ?? 'Radiant Advanced Consulting SRL';
        if (!empty($c['cui'])) {
            $lines[] = Lang::t('CUI') . ' ' . $c['cui'];
        }
        if (!empty($c['reg_com'])) {
            $lines[] = Lang::t('Nr. Reg. Com.') . ' ' . $c['reg_com'];
        }
        if (!empty($c['address'])) {
            $lines[] = $c['address'];
        }
        return $lines;
    }

    /** Date structurate Organization doar cu informații publicate. */
    public static function organizationJsonLd(): array
    {
        $app = App::instance();
        $d = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => self::companyName(),
            'url' => $app->baseUrl() . '/',
            'logo' => $app->baseUrl() . '/assets/img/logo-512.png',
        ];
        if (self::contactEmail() !== '') {
            $d['email'] = self::contactEmail();
        }
        if (self::contactPhone() !== '') {
            $d['telephone'] = self::contactPhone();
        }
        $addr = (string) self::s('company', 'address', '');
        if ($addr !== '') {
            $d['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $addr, 'addressCountry' => 'RO'];
        }
        if (self::linkedin() !== '') {
            $d['sameAs'] = [self::linkedin()];
        }
        if (self::s('company', 'cui', '') !== '') {
            $d['taxID'] = (string) self::s('company', 'cui', '');
        }
        return $d;
    }
}
