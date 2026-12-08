<?php
declare(strict_types=1);

namespace Radiant\Controllers;

use Radiant\Content\Pages;
use Radiant\Cron;
use Radiant\Http\Response;
use Radiant\Security\RateLimiter;

final class SeoController extends Controller
{
    /** Harta site-ului, cu variantele în engleză (/en/…) legate prin hreflang. */
    public function sitemap(): Response
    {
        $base = $this->app->baseUrl();
        // [cale românească, cale englezească sau null, data modificării, prioritate]
        $urls = [['/', '/en/', null, '1.0']];
        $rows = $this->app->db()->all("SELECT * FROM {p}pages WHERE status = 'published' AND published_json IS NOT NULL AND noindex = 0 ORDER BY type, sort, id");
        foreach ($rows as $r) {
            if (($r['system_key'] ?? '') === 'home' || ($r['system_key'] ?? '') === 'newsletter') {
                continue;
            }
            $path = Pages::path($r);
            $en = Pages::hasEn(json_dec($r['published_json'], [])) ? \Radiant\Lang::toEn($path) : null;
            $urls[] = [$path, $en, $r['updated_at'], $r['type'] === 'service' ? '0.9' : '0.7'];
        }
        // Instrumentele Business Lab (pagini fixe, în ambele limbi).
        foreach (['/business-lab/maturitate', '/business-lab/simulatoare', '/business-lab/benchmark'] as $tool) {
            $urls[] = [$tool, \Radiant\Lang::toEn($tool), null, '0.7'];
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        $seen = [];
        foreach ($urls as [$path, $en, $mod, $prio]) {
            if (isset($seen[$path])) {
                continue;
            }
            $seen[$path] = true;
            $alt = $en === null ? '' : '<xhtml:link rel="alternate" hreflang="ro" href="' . htmlspecialchars($base . $path, ENT_XML1) . '"/>'
                . '<xhtml:link rel="alternate" hreflang="en" href="' . htmlspecialchars($base . $en, ENT_XML1) . '"/>';
            $last = $mod ? '<lastmod>' . gmdate('Y-m-d', (int) strtotime($mod . ' UTC')) . '</lastmod>' : '';
            foreach (array_filter([$path, $en]) as $loc) {
                $xml .= '  <url><loc>' . htmlspecialchars($base . $loc, ENT_XML1) . '</loc>' . $last . '<priority>' . $prio . '</priority>' . $alt . '</url>' . "\n";
            }
        }
        $xml .= '</urlset>' . "\n";
        return (new Response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']))->header('Cache-Control', 'public, max-age=3600');
    }

    public function robots(): Response
    {
        $base = $this->app->baseUrl();
        $txt = "User-agent: *\nDisallow: /admin\nDisallow: /install\nDisallow: /recover\nDisallow: /radar/\nDisallow: /abonare/confirmare/\nDisallow: /dezabonare/\nDisallow: /en/radar/\nDisallow: /en/subscribe/confirm/\nDisallow: /en/unsubscribe/\nAllow: /\n\nSitemap: $base/sitemap.xml\n";
        return Response::text($txt)->header('Cache-Control', 'public, max-age=3600');
    }

    /** Alternativă pentru găzduirile fără PHP CLI în cron: URL secret, limitat. */
    public function cronUrl(): Response
    {
        $token = (string) ($this->app->config['cron_token'] ?? '');
        if ($token === '' || !hash_equals($token, $this->req->param('token'))) {
            return Response::text('Interzis', 403);
        }
        if (RateLimiter::tooMany('cron_url', 'global', 1, 50)) {
            return Response::text('Prea devreme', 429);
        }
        RateLimiter::hit('cron_url', 'global');
        $summary = Cron::run('url');
        return Response::text($summary);
    }

    public function rewriteCheck(): Response
    {
        return Response::json(['rewrite' => true, 'app' => 'radiant']);
    }
}
