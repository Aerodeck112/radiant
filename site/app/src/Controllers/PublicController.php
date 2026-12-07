<?php
declare(strict_types=1);

namespace Radiant\Controllers;

use Radiant\Content\Pages;
use Radiant\Content\Site;
use Radiant\Http\Response;
use Radiant\Lang;

final class PublicController extends Controller
{
    public function home(?array $homeOverride = null): Response
    {
        $home = $homeOverride ?? Site::home();
        $zona = $this->req->str('zona', 20);
        $how = Pages::system('how');
        $steps = [];
        foreach ($how['c']['blocks'] ?? [] as $b) {
            if ($b['type'] === 'steps') {
                $steps = $b['items'];
                break;
            }
        }
        $meta = [
            'title' => Site::sl('seo', 'home_title', 'Consultanță strategică și transformare organizațională') . Site::titleSuffix(),
            'description' => Site::sl('seo', 'home_description', ''),
            'canonical' => '/',
            'jsonld' => [Site::organizationJsonLd(), [
                '@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => Site::brand(), 'url' => url('/', true),
                'inLanguage' => Lang::isEn() ? 'en' : 'ro-RO',
            ]],
        ];
        return $this->page('public/home', [
            'home' => $home,
            'zona' => $zona,
            'services' => Pages::listPublished('service'),
            'articles' => Pages::listPublished('article', 3),
            'steps' => $steps,
            'nav' => '/',
        ], $meta);
    }

    public function philosophy(): Response
    {
        $p = Pages::system('philosophy', $this->isPreview()) ?? $this->notFound();
        return $this->page('public/philosophy', [
            'p' => $p, 'home' => Site::home(), 'nav' => '/filosofie',
        ], $this->metaFor($p, '/filosofie'));
    }

    public function lab(): Response
    {
        $p = Pages::system('lab', $this->isPreview()) ?? $this->notFound();
        return $this->page('public/lab', [
            'p' => $p, 'home' => Site::home(), 'nav' => '/business-lab',
        ], $this->metaFor($p, '/business-lab'));
    }

    public function services(): Response
    {
        $p = Pages::system('services', $this->isPreview());
        return $this->page('public/listing', [
            'p' => $p, 'items' => Pages::listPublished('service'), 'kind' => 'service', 'nav' => '/consultanta',
        ], $this->metaFor($p, '/consultanta'));
    }

    public function service(): Response
    {
        $p = Pages::find('service', $this->req->param('slug'), $this->isPreview()) ?? $this->notFound();
        $meta = $this->metaFor($p, Pages::path($p));
        $meta['jsonld'][] = [
            '@context' => 'https://schema.org', '@type' => 'Service', 'name' => $p['c']['title'],
            'description' => $p['c']['seo_description'] ?: $p['c']['lead'],
            'provider' => ['@type' => 'Organization', 'name' => Site::companyName(), 'url' => url('/', true)],
            'areaServed' => 'RO', 'url' => url(Pages::path($p), true),
        ];
        return $this->page('public/service', ['p' => $p, 'others' => Pages::listPublished('service'), 'nav' => '/consultanta'], $meta);
    }

    public function courses(): Response
    {
        $p = Pages::system('courses', $this->isPreview());
        return $this->page('public/listing', [
            'p' => $p, 'items' => Pages::listPublished('course'), 'kind' => 'course', 'nav' => '/programe',
        ], $this->metaFor($p, '/programe'));
    }

    public function course(): Response
    {
        $p = Pages::find('course', $this->req->param('slug'), $this->isPreview()) ?? $this->notFound();
        $meta = $this->metaFor($p, Pages::path($p));
        $meta['jsonld'][] = [
            '@context' => 'https://schema.org', '@type' => 'Course', 'name' => $p['c']['title'],
            'description' => $p['c']['seo_description'] ?: $p['c']['lead'], 'inLanguage' => Lang::isEn() ? 'en' : 'ro',
            'provider' => ['@type' => 'Organization', 'name' => Site::companyName(), 'sameAs' => url('/', true)],
        ];
        return $this->page('public/course', ['p' => $p, 'nav' => '/programe'], $meta);
    }

    public function resources(): Response
    {
        $p = Pages::system('resources', $this->isPreview());
        return $this->page('public/listing', [
            'p' => $p, 'items' => Pages::listPublished('article'), 'kind' => 'article', 'nav' => '/perspective',
        ], $this->metaFor($p, '/perspective'));
    }

    public function article(): Response
    {
        $p = Pages::find('article', $this->req->param('slug'), $this->isPreview()) ?? $this->notFound();
        $meta = $this->metaFor($p, Pages::path($p));
        $meta['og_type'] = 'article';
        $meta['jsonld'][] = [
            '@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $p['c']['title'],
            'description' => $p['c']['seo_description'] ?: $p['c']['lead'], 'inLanguage' => Lang::isEn() ? 'en' : 'ro-RO',
            'datePublished' => $p['published_at'] ? gmdate('c', (int) strtotime($p['published_at'] . ' UTC')) : null,
            'dateModified' => gmdate('c', (int) strtotime($p['updated_at'] . ' UTC')),
            'author' => ['@type' => 'Organization', 'name' => Site::companyName()],
            'publisher' => ['@type' => 'Organization', 'name' => Site::companyName(), 'logo' => ['@type' => 'ImageObject', 'url' => $this->app->baseUrl() . '/assets/img/logo-512.png']],
            'mainEntityOfPage' => url(Pages::path($p), true),
            'image' => Site::ogImageUrl($p['c']['og_media_id'] ?? null),
        ];
        return $this->page('public/article', ['p' => $p, 'more' => Pages::listPublished('article', 4), 'nav' => '/perspective'], $meta);
    }

    public function how(): Response
    {
        $p = Pages::system('how', $this->isPreview()) ?? $this->notFound();
        return $this->page('public/page', ['p' => $p, 'nav' => '/metodologie', 'theme' => 'dark-steps'], $this->metaFor($p, '/metodologie'));
    }

    public function about(): Response
    {
        $p = Pages::system('about', $this->isPreview()) ?? $this->notFound();
        $about = $this->app->settings()->get('about', []);
        if (Lang::isEn()) {
            $about['bio'] = trim((string) ($about['bio_en'] ?? ''));
            $about['bio_title'] = trim((string) ($about['bio_title_en'] ?? '')) ?: ($about['bio_title'] ?? '');
        }
        return $this->page('public/about', ['p' => $p, 'about' => $about, 'nav' => '/despre'], $this->metaFor($p, '/despre'));
    }

    public function tool(): Response
    {
        $p = Pages::system('tool', $this->isPreview()) ?? $this->notFound();
        return $this->page('public/page', ['p' => $p, 'nav' => '/business-lab'], $this->metaFor($p, '/instrumente/fisa-urmarire-oferte'));
    }

    public function customPage(): ?Response
    {
        $slug = $this->req->param('slug');
        $p = Pages::find('legal', $slug, $this->isPreview()) ?? Pages::find('page', $slug, $this->isPreview());
        if (!$p || !empty($p['system_key'])) {
            return null; // paginile de sistem au adrese proprii; evităm conținutul duplicat
        }
        return $this->page('public/page', ['p' => $p, 'nav' => '', 'legal' => $p['type'] === 'legal'], $this->metaFor($p, '/' . $slug));
    }

    private function metaFor(?array $p, string $path): array
    {
        if (!$p) {
            $this->notFound();
        }
        $c = $p['c'];
        $crumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => t('Acasă'), 'item' => url('/', true)]];
        $parent = ['service' => [t('Consultanță'), '/consultanta'], 'course' => [t('Programe'), '/programe'], 'article' => [t('Perspective'), '/perspective']][$p['type']] ?? null;
        if ($p['system_key'] === 'tool') {
            $parent = ['Business Lab', '/business-lab'];
        }
        if ($parent && ($p['system_key'] === 'tool' || empty($p['system_key']))) {
            $crumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => $parent[0], 'item' => url($parent[1], true)];
        }
        $crumbs[] = ['@type' => 'ListItem', 'position' => count($crumbs) + 1, 'name' => $c['title'], 'item' => url($path, true)];
        return [
            'title' => ($c['seo_title'] ?: $c['title']) . Site::titleSuffix(),
            'description' => $c['seo_description'] ?: str_limit($c['lead'] ?: $c['excerpt'], 158),
            'canonical' => $path,
            'robots' => (int) $p['noindex'] === 1 || $this->isPreview() ? 'noindex, follow' : 'index, follow',
            'og_image' => !empty($c['og_media_id']) ? Site::ogImageUrl((int) $c['og_media_id']) : null,
            'jsonld' => count($crumbs) > 1 ? [['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $crumbs]] : [],
            'crumbs' => $crumbs,
            // Pagina există în cealaltă limbă? (comutatorul și hreflang)
            'alternates' => ['ro' => $path, 'en' => $p['has_en'] ? Lang::toEn($path) : null],
        ];
    }
}
