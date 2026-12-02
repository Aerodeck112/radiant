<?php
/**
 * Radiant Consulting — bootstrap comun pentru site, administrare, cron și instalator.
 */
declare(strict_types=1);

if (!defined('RADIANT')) {
    define('RADIANT', true);
}
if (!defined('RADIANT_APP')) {
    define('RADIANT_APP', __DIR__);
    define('RADIANT_ROOT', dirname(__DIR__));
    define('RADIANT_MIN_PHP', '8.2.0');
}

if (version_compare(PHP_VERSION, RADIANT_MIN_PHP, '<')) {
    http_response_code(500);
    exit('Radiant necesită PHP ' . RADIANT_MIN_PHP . ' sau mai nou.');
}

spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'Radiant\\', 8) !== 0) {
        return;
    }
    $file = RADIANT_APP . '/src/' . str_replace('\\', '/', substr($class, 8)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require_once RADIANT_APP . '/src/helpers.php';

date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');
ini_set('default_charset', 'UTF-8');
