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

$app->run(Request::fromGlobals($app->basePath()))->send();
