<?php
declare(strict_types=1);

namespace Radiant\Controllers\Admin;

use Radiant\App;
use Radiant\Audit;
use Radiant\Http\Request;
use Radiant\Http\Response;
use Radiant\HttpException;
use Radiant\Security\Auth;
use Radiant\Security\Csrf;
use Radiant\Security\Session;
use Radiant\View;

/**
 * Baza tuturor ecranelor de administrare.
 * Fiecare acțiune apelează guard('permisiune'): autentificare + 2FA + permisiune, verificate pe server.
 * Orice POST trece prin verificarea CSRF din guard().
 */
abstract class AdminController
{
    protected ?array $user = null;

    public function __construct(protected readonly App $app, protected readonly Request $req)
    {
        Session::start();
    }

    /** Navigația laterală: [url, etichetă, permisiune, cheie activă, grup] */
    public const NAV = [
        ['/admin', 'Panou', 'dashboard', 'dashboard', 'Activitate'],
        ['/admin/solicitari', 'Solicitări', 'crm.view', 'requests', 'Activitate'],
        ['/admin/contacte', 'Contacte (CRM)', 'crm.view', 'contacts', 'Activitate'],
        ['/admin/marketing', 'E-mail marketing', 'marketing', 'marketing', 'Activitate'],
        ['/admin/email-uri', 'Jurnal e-mailuri', 'email.log', 'emaillog', 'Activitate'],
        ['/admin/acasa', 'Prima pagină', 'content', 'home', 'Conținut'],
        ['/admin/continut', 'Pagini și articole', 'content', 'content', 'Conținut'],
        ['/admin/diagnostic', 'Radarul (întrebări)', 'diagnostic.edit', 'diagnostic', 'Conținut'],
        ['/admin/meniuri', 'Meniuri', 'content', 'menus', 'Conținut'],
        ['/admin/media', 'Imagini și logo', 'media', 'media', 'Conținut'],
        ['/admin/redirectionari', 'Redirecționări', 'content', 'redirects', 'Conținut'],
        ['/admin/setari', 'Setări', 'settings', 'settings', 'Sistem'],
        ['/admin/utilizatori', 'Utilizatori', 'users', 'users', 'Sistem'],
        ['/admin/stare-sistem', 'Stare sistem', 'settings', 'status', 'Sistem'],
        ['/admin/mentenanta', 'Mod de mentenanță', 'settings', 'maintenance', 'Sistem'],
        ['/admin/actualizari', 'Actualizări', 'updates', 'updates', 'Sistem'],
        ['/admin/audit', 'Jurnal de audit', 'audit', 'audit', 'Sistem'],
    ];

    /**
     * Cere utilizator autentificat (cu 2FA dacă e configurat sau obligatoriu) și permisiunea dată.
     * Pentru POST verifică și tokenul CSRF.
     */
    protected function guard(string $perm = 'dashboard'): array
    {
        $u = Auth::user();
        if (!$u) {
            $next = $this->req->method === 'GET' ? $this->req->path : '/admin';
            if (!empty($_SESSION['_expired'])) {
                unset($_SESSION['_expired']);
                Session::flash('info', 'Sesiunea a expirat. Autentifică-te din nou.');
            }
            throw new HttpException(303, '', Response::redirect(url('/admin/autentificare?next=' . rawurlencode($next))));
        }
        // Administratorii trebuie să aibă verificarea în doi pași activă.
        if ($u['role'] === 'admin' && !(int) $u['totp_enabled']) {
            throw new HttpException(303, '', Response::redirect(url('/admin/autentificare/configurare-2fa')));
        }
        if ((int) $u['must_change_password'] && !str_starts_with($this->req->path, '/admin/profil')) {
            Session::flash('info', 'Alege o parolă nouă înainte de a continua.');
            throw new HttpException(303, '', Response::redirect(url('/admin/profil')));
        }
        if (!Auth::can($perm, $u)) {
            Audit::log('access.denied', 'route', $this->req->path, ['perm' => $perm]);
            throw new HttpException(403, '', $this->forbidden($u));
        }
        if ($this->req->isPost() && !Csrf::check((string) ($this->req->post['_csrf'] ?? ''))) {
            throw new HttpException(400, '', $this->view('admin/message', ['title' => 'Formularul a expirat',
                'text' => 'Pagina a stat deschisă prea mult sau a fost trimisă din altă parte. Reîncarcă pagina și încearcă din nou.'], 'Formular expirat')->withStatus(400));
        }
        return $this->user = $u;
    }

    public function can(string $perm): bool
    {
        return Auth::can($perm, $this->user);
    }

    private function forbidden(array $u): Response
    {
        $this->user = $u;
        return $this->view('admin/message', ['title' => 'Nu ai acces la această secțiune',
            'text' => 'Rolul tău (' . (Auth::ROLES[$u['role']] ?? $u['role']) . ') nu include această operațiune. Dacă ai nevoie de acces, cere-l unui administrator.'], 'Acces restricționat')->withStatus(403);
    }

    /** Randează un ecran de administrare în layout. */
    protected function view(string $tpl, array $data, string $title, string $active = '', array $opts = []): Response
    {
        $nav = [];
        foreach (self::NAV as [$url, $label, $perm, $key, $group]) {
            if ($this->user && Auth::can($perm, $this->user)) {
                $nav[$group][] = ['url' => $url, 'label' => $label, 'key' => $key];
            }
        }
        $html = View::render('layout/admin', [
            'title' => $title, 'active' => $active, 'nav' => $nav, 'user' => $this->user,
            'flash' => Session::takeFlash(), 'content' => View::partial($tpl, $data + ['user' => $this->user, 'ctl' => $this]),
            'scripts' => $opts['scripts'] ?? [], 'wide' => $opts['wide'] ?? false,
            'maintenanceOn' => $this->user ? \Radiant\Maintenance::enabled() : false,
        ]);
        return Response::html($html);
    }

    protected function back(string $path, string $message = '', string $type = 'ok'): Response
    {
        if ($message !== '') {
            Session::flash($type, $message);
        }
        return Response::redirect(url($path));
    }

    protected function notFound(): never
    {
        throw new HttpException(404, '', $this->view('admin/message', ['title' => 'Nu am găsit ce cauți',
            'text' => 'Elementul nu există sau a fost șters.', 'link' => ['/admin', 'Înapoi la panou']], 'Negăsit')->withStatus(404));
    }

    protected function audit(string $action, string $entity = '', ?string $id = null, array $details = []): void
    {
        Audit::log($action, $entity, $id, $details);
    }

    /**
     * Paginare simplă. $sql fără LIMIT; întoarce [rânduri, info].
     * @return array{0: array, 1: array{page:int, pages:int, total:int, per:int}}
     */
    protected function paginate(string $countSql, string $sql, array $params, int $per = 25): array
    {
        $db = $this->app->db();
        $total = (int) $db->value($countSql, $params);
        $pages = max(1, (int) ceil($total / $per));
        $page = min($pages, max(1, (int) ($this->req->query['pagina'] ?? 1)));
        $rows = $db->all($sql . ' LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $params);
        return [$rows, ['page' => $page, 'pages' => $pages, 'total' => $total, 'per' => $per]];
    }

    /** Valoare text din POST, curățată și limitată. */
    protected function in(string $key, int $max = 255): string
    {
        return $this->req->str($key, $max);
    }

    /** URL-ul curent cu parametri de interogare înlocuiți (pentru filtre și paginare). */
    public function qs(array $replace): string
    {
        $q = array_filter(array_replace($this->req->query, $replace), static fn($v) => $v !== null && $v !== '');
        return url($this->req->path) . ($q ? '?' . http_build_query($q) : '');
    }

    /** Răspuns pentru descărcare de fișier (CSV, JSON). */
    protected function download(string $body, string $filename, string $type): Response
    {
        return Response::text($body, 200, $type)
            ->header('Content-Disposition', 'attachment; filename="' . preg_replace('~[^A-Za-z0-9._-]~', '_', $filename) . '"')
            ->header('Cache-Control', 'no-store');
    }
}
