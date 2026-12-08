<?php
declare(strict_types=1);

namespace Radiant;

use Radiant\Controllers\Admin;
use Radiant\Controllers\PublicController;
use Radiant\Controllers\FormsController;
use Radiant\Controllers\DiagnosticController;
use Radiant\Controllers\LabController;
use Radiant\Controllers\SeoController;
use Radiant\Http\Request;
use Radiant\Http\Response;
use Radiant\Http\Router;

final class Kernel
{
    public function __construct(private readonly App $app)
    {
    }

    public function routes(): Router
    {
        $r = new Router();
        // Site public
        $r->get('/', [PublicController::class, 'home']);
        $r->get('/filosofie', [PublicController::class, 'philosophy']);
        $r->get('/consultanta', [PublicController::class, 'services']);
        $r->get('/consultanta/{slug:[a-z0-9-]+}', [PublicController::class, 'service']);
        $r->get('/programe', [PublicController::class, 'courses']);
        $r->get('/programe/{slug:[a-z0-9-]+}', [PublicController::class, 'course']);
        $r->get('/perspective', [PublicController::class, 'resources']);
        $r->get('/perspective/{slug:[a-z0-9-]+}', [PublicController::class, 'article']);
        $r->get('/metodologie', [PublicController::class, 'how']);
        $r->get('/business-lab', [PublicController::class, 'lab']);
        $r->any('/business-lab/maturitate', [LabController::class, 'maturity']);
        $r->any('/business-lab/simulatoare', [LabController::class, 'simulators']);
        $r->any('/business-lab/benchmark', [LabController::class, 'benchmark']);
        $r->get('/despre', [PublicController::class, 'about']);
        $r->get('/instrumente/fisa-urmarire-oferte', [PublicController::class, 'tool']);
        $r->get('/contact', [FormsController::class, 'contactForm']);
        $r->post('/contact', [FormsController::class, 'contactSubmit']);
        $r->get('/solicita-oferta', [FormsController::class, 'offerForm']);
        $r->post('/solicita-oferta', [FormsController::class, 'offerSubmit']);
        $r->get('/abonare', [FormsController::class, 'newsletterForm']);
        $r->post('/abonare', [FormsController::class, 'newsletterSubmit']);
        $r->get('/abonare/confirmare/{token:[A-Za-z0-9_-]{20,80}}', [FormsController::class, 'newsletterConfirm']);
        $r->post('/abonare/confirmare/{token:[A-Za-z0-9_-]{20,80}}', [FormsController::class, 'newsletterConfirmPost']);
        $r->get('/dezabonare/{cid:\d+}/{sig:[a-f0-9]{32}}', [FormsController::class, 'unsubscribeForm']);
        $r->post('/dezabonare/{cid:\d+}/{sig:[a-f0-9]{32}}', [FormsController::class, 'unsubscribe']);
        $r->get('/radar', [DiagnosticController::class, 'show']);
        $r->post('/radar/rezultat', [DiagnosticController::class, 'result']);
        $r->post('/radar/eveniment', [DiagnosticController::class, 'event']);
        $r->post('/radar/raport', [DiagnosticController::class, 'report']);
        $r->post('/radar/discutie', [DiagnosticController::class, 'discuss']);
        $r->get('/sitemap.xml', [SeoController::class, 'sitemap']);
        $r->get('/robots.txt', [SeoController::class, 'robots']);
        $r->post('/webhook/livrare/{token:[A-Za-z0-9_-]{20,80}}', [FormsController::class, 'deliveryWebhook']);
        $r->get('/cron/{token:[A-Za-z0-9_-]{20,80}}', [SeoController::class, 'cronUrl']);
        $r->get('/__radiant/rewrite-check', [SeoController::class, 'rewriteCheck']);

        // Administrare
        $r->any('/admin/autentificare', [Admin\AuthController::class, 'login']);
        $r->any('/admin/autentificare/2fa', [Admin\AuthController::class, 'twoFactor']);
        $r->any('/admin/autentificare/configurare-2fa', [Admin\AuthController::class, 'setupTwoFactor']);
        $r->any('/admin/parola-uitata', [Admin\AuthController::class, 'forgot']);
        $r->any('/admin/resetare-parola/{token:[A-Za-z0-9_-]{20,80}}', [Admin\AuthController::class, 'reset']);
        $r->post('/admin/iesire', [Admin\AuthController::class, 'logout']);
        $r->any('/admin/profil', [Admin\AuthController::class, 'profile']);
        $r->get('/admin/profil/coduri', [Admin\AuthController::class, 'profile']);
        $r->get('/admin', [Admin\DashboardController::class, 'index']);

        $r->get('/admin/contacte', [Admin\CrmController::class, 'index']);
        $r->any('/admin/contacte/nou', [Admin\CrmController::class, 'create']);
        $r->get('/admin/contacte/{id:\d+}', [Admin\CrmController::class, 'show']);
        $r->post('/admin/contacte/{id:\d+}', [Admin\CrmController::class, 'update']);
        $r->get('/admin/contacte/{id:\d+}/export', [Admin\CrmController::class, 'exportPerson']);
        $r->post('/admin/contacte/{id:\d+}/sterge', [Admin\CrmController::class, 'erase']);
        $r->get('/admin/solicitari', [Admin\CrmController::class, 'requests']);
        $r->post('/admin/solicitari/{id:\d+}/stare', [Admin\CrmController::class, 'requestStatus']);
        $r->get('/admin/diagnostice/{id:\d+}', [Admin\CrmController::class, 'diagnostic']);
        $r->get('/admin/export', [Admin\CrmController::class, 'exportForm']);
        $r->post('/admin/export', [Admin\CrmController::class, 'exportCsv']);
        $r->any('/admin/etape', [Admin\CrmController::class, 'stages']);

        $r->get('/admin/continut', [Admin\ContentController::class, 'index']);
        $r->any('/admin/continut/nou/{type:[a-z]+}', [Admin\ContentController::class, 'create']);
        $r->any('/admin/continut/{id:\d+}', [Admin\ContentController::class, 'edit']);
        $r->get('/admin/continut/{id:\d+}/previzualizare', [Admin\ContentController::class, 'preview']);
        $r->any('/admin/acasa', [Admin\ContentController::class, 'home']);
        $r->get('/admin/acasa/previzualizare', [Admin\ContentController::class, 'homePreview']);
        $r->any('/admin/meniuri', [Admin\ContentController::class, 'menus']);
        $r->any('/admin/media', [Admin\ContentController::class, 'media']);
        $r->any('/admin/redirectionari', [Admin\ContentController::class, 'redirects']);

        $r->get('/admin/diagnostic', [Admin\DiagnosticAdminController::class, 'index']);
        $r->any('/admin/diagnostic/{id:\d+}', [Admin\DiagnosticAdminController::class, 'edit']);
        $r->get('/admin/diagnostic/{id:\d+}/previzualizare', [Admin\DiagnosticAdminController::class, 'preview']);

        $r->get('/admin/marketing', [Admin\MarketingController::class, 'index']);
        $r->any('/admin/marketing/liste', [Admin\MarketingController::class, 'lists']);
        $r->any('/admin/marketing/segmente', [Admin\MarketingController::class, 'segments']);
        $r->any('/admin/marketing/sabloane', [Admin\MarketingController::class, 'templates']);
        $r->any('/admin/marketing/campanii/nou', [Admin\MarketingController::class, 'campaignCreate']);
        $r->any('/admin/marketing/campanii/{id:\d+}', [Admin\MarketingController::class, 'campaign']);
        $r->get('/admin/marketing/campanii/{id:\d+}/previzualizare', [Admin\MarketingController::class, 'campaignPreview']);
        $r->any('/admin/marketing/import', [Admin\MarketingController::class, 'import']);
        $r->get('/admin/email-uri', [Admin\MarketingController::class, 'emailLog']);
        $r->post('/admin/email-uri', [Admin\MarketingController::class, 'emailLog']);

        $r->any('/admin/utilizatori', [Admin\UsersController::class, 'index']);
        $r->any('/admin/utilizatori/{id:\d+}', [Admin\UsersController::class, 'edit']);
        $r->any('/admin/setari', [Admin\SettingsController::class, 'index']);
        $r->any('/admin/setari/email', [Admin\SettingsController::class, 'email']);
        $r->any('/admin/setari/confidentialitate', [Admin\SettingsController::class, 'privacy']);
        $r->any('/admin/mentenanta', [Admin\SettingsController::class, 'maintenance']);
        $r->get('/admin/stare-sistem', [Admin\SettingsController::class, 'status']);
        $r->post('/admin/stare-sistem', [Admin\SettingsController::class, 'status']);
        $r->get('/admin/audit', [Admin\SettingsController::class, 'auditLog']);
        $r->any('/admin/actualizari', [Admin\UpdatesController::class, 'index']);
        $r->post('/admin/actualizari/aplica', [Admin\UpdatesController::class, 'apply']);
        $r->post('/admin/actualizari/renunta', [Admin\UpdatesController::class, 'discard']);
        $r->post('/admin/actualizari/restaurare', [Admin\UpdatesController::class, 'restore']);

        // Pagini generice (confidențialitate, cookie-uri, date societate, alte pagini)
        $r->get('/{slug:[a-z0-9-]+}', [PublicController::class, 'customPage']);
        return $r;
    }

    public function handle(Request $req): Response
    {
        try {
            $isAdmin = str_starts_with($req->path, '/admin');
            // Limba: adresele /en/… sunt servite de aceleași rute, cu adresa internă românească.
            Lang::set('ro');
            if (Lang::isEnPath($req->path)) {
                Lang::set('en');
                $ro = Lang::fromEn($req->path);
                // O singură adresă pentru fiecare pagină (ex. /en/consultanta → /en/consulting).
                $canon = Lang::toEn($ro);
                if ($req->method === 'GET' && $canon !== null && rtrim($canon, '/') !== rtrim($req->path, '/')) {
                    $qs = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY);
                    return $this->secure(Response::redirect($this->app->basePath() . $canon . ($qs !== '' ? '?' . $qs : ''), 301), false);
                }
                $req = new Request($req->method, $ro, $req->query, $req->post, $req->files, $req->server);
                $this->app->request = $req;
            }
            if ($this->app->isMaintenance() && !$isAdmin && !str_starts_with($req->path, '/__radiant')) {
                return $this->secure(Response::html(View::render('public/maintenance', []), 503)->header('Retry-After', '600'), $isAdmin);
            }
            // Modul de mentenanță pornit din administrare: vizitatorii văd pagina de mentenanță,
            // utilizatorii autentificați în administrare văd site-ul normal.
            if (!$isAdmin && Maintenance::blocks($req)) {
                return $this->secure(Maintenance::response(), false);
            }
            $match = $this->routes()->match($req->method, $req->path);
            if ($match === false) {
                return $this->secure(Response::text('Metodă nepermisă', 405), $isAdmin);
            }
            if ($match === null) {
                return $this->secure($this->notFound($req), $isAdmin);
            }
            [$handler, $params] = $match;
            $req->params = $params;
            [$class, $method] = $handler;
            if (!class_exists($class) || !method_exists($class, $method)) {
                return $this->secure($this->notFound($req), $isAdmin);
            }
            $controller = new $class($this->app, $req);
            $resp = $controller->$method();
            if ($resp === null) {
                $resp = $this->notFound($req);
            }
            return $this->secure($resp, $isAdmin);
        } catch (HttpException $e) {
            return $this->secure($e->response(), str_starts_with($req->path, '/admin'));
        } catch (\Throwable $e) {
            $this->app->log('error', get_class($e) . ': ' . $e->getMessage(), ['file' => basename($e->getFile()) . ':' . $e->getLine(), 'path' => $req->path]);
            $body = View::render('public/error', ['code' => 500]);
            return $this->secure(Response::html($body, 500), false);
        }
    }

    public function notFound(Request $req): Response
    {
        // Redirecționări configurate din administrare
        try {
            $red = $this->app->db()->one('SELECT * FROM {p}redirects WHERE source = :s', ['s' => $req->path]);
            if ($red) {
                $this->app->db()->run('UPDATE {p}redirects SET hits = hits + 1 WHERE id = :id', ['id' => $red['id']]);
                return Response::redirect(str_starts_with((string) $red['target'], 'https://') ? (string) $red['target'] : url($red['target']), (int) $red['code'] === 302 ? 302 : 301);
            }
            // Adresele din prima versiune a site-ului
            if (($new = \Radiant\Content\Pages::legacyPath($req->path)) !== null) {
                $qs = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY);
                return Response::redirect(url($new) . ($qs !== '' ? '?' . $qs : ''), 301);
            }
            // Variantă cu slash final
            if ($req->path !== '/' && str_ends_with((string) ($_SERVER['REQUEST_URI'] ?? ''), '/')) {
                return Response::redirect(url($req->path), 301);
            }
        } catch (\Throwable) {
        }
        return Response::html(View::render('layout/public', [
            'meta' => ['title' => t('Pagina nu a fost găsită'), 'description' => '', 'robots' => 'noindex'],
            'content' => View::partial('public/404', []),
        ]), 404);
    }

    private function secure(Response $r, bool $admin): Response
    {
        $csp = "default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; font-src 'self'; connect-src 'self'; "
            . "frame-ancestors 'none'; form-action 'self'; base-uri 'self'; object-src 'none'";
        // Un răspuns poate avea politica lui, mai strictă la scripturi (ex. previzualizarea e-mailurilor într-un iframe).
        if (!isset($r->headers['Content-Security-Policy'])) {
            $r->header('Content-Security-Policy', $csp);
        }
        if (!isset($r->headers['X-Frame-Options'])) {
            $r->header('X-Frame-Options', 'DENY');
        }
        $r->header('X-Content-Type-Options', 'nosniff')
            ->header('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->header('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), interest-cohort=()')
            ->header('Cross-Origin-Opener-Policy', 'same-origin');
        if (is_https() && (bool) $this->app->settings()->group('security', 'hsts', false)) {
            $r->header('Strict-Transport-Security', 'max-age=31536000');
        }
        if ($admin) {
            $r->header('Cache-Control', 'no-store, private');
            $r->header('X-Robots-Tag', 'noindex, nofollow');
        } elseif (!isset($r->headers['Cache-Control'])) {
            $r->header('Cache-Control', 'no-cache');
        }
        return $r;
    }
}
