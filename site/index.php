<?php
/**
 * Radiant Advanced Consulting — controller frontal.
 */
declare(strict_types=1);

define('RADIANT', true);
require __DIR__ . '/app/bootstrap.php';

use Radiant\App;
use Radiant\Http\Request;

if (!App::isInstalled()) {
    // Instalatorul verifică dacă rescrierea URL funcționează înainte de instalare.
    if (str_ends_with((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/__radiant/rewrite-check')) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        exit('{"rewrite":true,"app":"radiant"}');
    }
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    header('Location: ' . $base . '/install/', true, 302);
    exit;
}

try {
    $app = App::boot();
} catch (Throwable $e) {
    http_response_code(500);
    exit('Configurația aplicației nu poate fi încărcată.');
}

// Verificare de sănătate (folosită după actualizări). Funcționează și în modul de mentenanță.
// Fără tokenul corect răspunde doar {"ok":true}, ca versiunea să nu fie publică.
if (str_ends_with((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/__radiant/health')) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    $full = hash_equals(Radiant\Update\Updater::healthToken($app), (string) ($_GET['t'] ?? ''));
    $db = false;
    try {
        $db = (int) $app->db()->value('SELECT 1') === 1;
    } catch (Throwable) {
    }
    http_response_code($db ? 200 : 503);
    exit(json_encode($full ? ['ok' => $db, 'version' => $app->version(), 'db' => $db, 'maintenance' => $app->isMaintenance()] : ['ok' => $db]));
}

$app->run(Request::fromGlobals($app->basePath()))->send();
