<?php
/**
 * Punct de intrare pentru cron cPanel (la 5 minute):
 *   /usr/local/bin/php -q /home/UTILIZATOR/public_html/app/cli/cron.php >/dev/null 2>&1
 * Comanda exactă pentru găzduirea ta apare la finalul instalării și în Setări → Stare sistem.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('RADIANT', true);
require dirname(__DIR__) . '/bootstrap.php';

try {
    Radiant\App::boot();
} catch (Throwable $e) {
    fwrite(STDERR, "Aplicația nu este instalată.\n");
    exit(1);
}
echo Radiant\Cron::run('cli') . "\n";
