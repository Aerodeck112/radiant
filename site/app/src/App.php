<?php
declare(strict_types=1);

namespace Radiant;

use Radiant\Http\Request;
use Radiant\Http\Response;
use RuntimeException;

/**
 * Containerul aplicației: configurație, bază de date, setări, căi.
 */
final class App
{
    private static ?App $instance = null;

    private ?Db $db = null;
    private ?Settings $settings = null;
    public ?Request $request = null;

    private function __construct(public readonly array $config, public readonly string $storage)
    {
    }

    public static function hasInstance(): bool
    {
        return self::$instance !== null;
    }

    public static function instance(): self
    {
        if (!self::$instance) {
            throw new RuntimeException('Aplicația nu este inițializată.');
        }
        return self::$instance;
    }

    /** Calea directorului privat (config, loguri, backupuri) sau null dacă nu e instalat. */
    public static function storagePath(): ?string
    {
        $pointer = RADIANT_APP . '/storage-path.php';
        if (!is_file($pointer)) {
            return null;
        }
        $path = (static fn() => require $pointer)();
        return is_string($path) && is_dir($path) ? rtrim($path, '/') : null;
    }

    public static function isInstalled(): bool
    {
        $s = self::storagePath();
        return $s !== null && is_file($s . '/config.php') && is_file($s . '/installed.lock');
    }

    public static function boot(): self
    {
        if (self::$instance) {
            return self::$instance;
        }
        $storage = self::storagePath();
        if ($storage === null || !is_file($storage . '/config.php')) {
            throw new NotInstalledException('Aplicația nu este instalată.');
        }
        $config = load_php_array($storage . '/config.php');
        self::$instance = new self($config, $storage);
        return self::$instance;
    }

    /** Folosit de instalator și teste. */
    public static function bootWith(array $config, string $storage): self
    {
        self::$instance = new self($config, $storage);
        return self::$instance;
    }

    public static function reset(): void
    {
        self::$instance = null;
    }

    public function db(): Db
    {
        if (!$this->db) {
            $this->db = Db::connect($this->config['db']);
        }
        return $this->db;
    }

    public function settings(): Settings
    {
        if (!$this->settings) {
            $this->settings = new Settings($this->db());
        }
        return $this->settings;
    }

    public function version(): string
    {
        return (string) (static fn() => require RADIANT_APP . '/version.php')();
    }

    public function key(): string
    {
        $k = base64_decode((string) ($this->config['app_key'] ?? ''), true);
        if ($k === false || strlen($k) !== 32) {
            throw new RuntimeException('Cheia aplicației lipsește sau este invalidă.');
        }
        return $k;
    }

    /** URL-ul de bază configurat la instalare, fără slash final (ex. https://domeniu.ro). */
    public function baseUrl(): string
    {
        return rtrim((string) ($this->config['base_url'] ?? ''), '/');
    }

    /** Calea de bază (dacă site-ul rulează într-un subdirector). */
    public function basePath(): string
    {
        $p = parse_url($this->baseUrl(), PHP_URL_PATH);
        return rtrim(is_string($p) ? $p : '', '/');
    }

    public function timezone(): string
    {
        return 'Europe/Bucharest';
    }

    public function path(string $sub = ''): string
    {
        return $this->storage . ($sub !== '' ? '/' . ltrim($sub, '/') : '');
    }

    public function ensureDir(string $sub): string
    {
        $dir = $this->path($sub);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        return $dir;
    }

    public function isMaintenance(): bool
    {
        return is_file($this->path('maintenance.flag'));
    }

    public function log(string $channel, string $message, array $context = []): void
    {
        Logger::write($this->ensureDir('logs'), $channel, $message, $context);
    }

    public function run(Request $request): Response
    {
        $this->request = $request;
        return (new Kernel($this))->handle($request);
    }
}
