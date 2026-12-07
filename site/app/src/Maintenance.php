<?php
declare(strict_types=1);

namespace Radiant;

use Radiant\Http\Request;
use Radiant\Http\Response;
use Radiant\Security\Auth;
use Radiant\Security\Session;

/**
 * Modul de mentenanță pornit manual din administrare (Setări → Mentenanță).
 * Este separat de mentenanța automată din timpul unei actualizări (fișierul maintenance.flag).
 *
 * Cât timp este pornit: vizitatorii primesc pagina de mentenanță cu cod 503 și Retry-After,
 * motoarele de căutare înțeleg că oprirea e temporară, iar utilizatorii autentificați în administrare
 * văd site-ul normal, cu o bandă de avertizare.
 */
final class Maintenance
{
    public const DEFAULTS = [
        'enabled' => false,
        'title' => 'Lucrăm la site.',
        'message' => 'Revenim în scurt timp. Pentru o discuție urgentă, scrie-ne pe e-mail.',
        'title_en' => 'We are working on the site.',
        'message_en' => 'We will be back shortly. For anything urgent, please email us.',
        'retry_minutes' => 60,
        'show_contact' => true,
        'since' => null,
        'by' => null,
    ];

    /** Adrese care funcționează și în mentenanță: verificări tehnice, cron, livrări, dezabonare. */
    private const ALWAYS = ['/__radiant', '/cron/', '/webhook/', '/dezabonare/', '/robots.txt'];

    public static function settings(): array
    {
        $s = App::instance()->settings()->get('maintenance', []);
        return (is_array($s) ? $s : []) + self::DEFAULTS;
    }

    public static function enabled(): bool
    {
        try {
            return (bool) self::settings()['enabled'];
        } catch (\Throwable) {
            return false;
        }
    }

    /** Este cererea oprită de modul de mentenanță? */
    public static function blocks(Request $req): bool
    {
        if (!self::enabled()) {
            return false;
        }
        foreach (self::ALWAYS as $p) {
            if (str_starts_with($req->path, $p)) {
                return false;
            }
        }
        return !self::viewerIsStaff();
    }

    /** Un utilizator autentificat în administrare (orice rol) vede site-ul. Sesiunea se pornește doar dacă există cookie-ul ei. */
    public static function viewerIsStaff(): bool
    {
        if (empty($_COOKIE['__Host-rac']) && empty($_COOKIE['rac_admin'])) {
            return false;
        }
        try {
            Session::start();
            return Auth::user() !== null;
        } catch (\Throwable) {
            return false;
        }
    }

    public static function response(): Response
    {
        $s = self::settings();
        $minutes = max(5, min(1440, (int) $s['retry_minutes']));
        $body = View::render('public/maintenance', ['manual' => true, 's' => $s]);
        return Response::html($body, 503)->header('Retry-After', (string) ($minutes * 60))->header('Cache-Control', 'no-store');
    }
}
