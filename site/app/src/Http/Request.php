<?php
declare(strict_types=1);

namespace Radiant\Http;

final class Request
{
    public array $params = [];

    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly array $post,
        public readonly array $files,
        public readonly array $server,
    ) {
    }

    public static function fromGlobals(string $basePath = ''): self
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = rawurldecode((string) (parse_url($uri, PHP_URL_PATH) ?: '/'));
        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath)) ?: '/';
        }
        $path = '/' . trim(preg_replace('~/+~', '/', $path) ?? '/', '/');
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        return new self($method, $path, $_GET, $_POST, $_FILES, $_SERVER);
    }

    public function input(string $key, mixed $default = ''): mixed
    {
        $v = $this->post[$key] ?? $this->query[$key] ?? $default;
        return is_string($v) ? ro_norm(trim($v)) : $v;
    }

    /** Text simplu, fără caractere de control, limitat ca lungime. */
    public function str(string $key, int $max = 255): string
    {
        $v = $this->post[$key] ?? $this->query[$key] ?? '';
        if (!is_string($v)) {
            return '';
        }
        $v = ro_norm(trim(preg_replace('~[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]~u', '', $v) ?? ''));
        return mb_substr($v, 0, $max);
    }

    public function int(string $key, int $default = 0): int
    {
        $v = $this->post[$key] ?? $this->query[$key] ?? null;
        return is_numeric($v) ? (int) $v : $default;
    }

    public function arr(string $key): array
    {
        $v = $this->post[$key] ?? $this->query[$key] ?? [];
        return is_array($v) ? $v : [];
    }

    public function bool(string $key): bool
    {
        $v = $this->post[$key] ?? $this->query[$key] ?? null;
        return in_array($v, ['1', 'on', 'yes', 'da', 'true', 1, true], true);
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function wantsJson(): bool
    {
        return str_contains((string) ($this->server['HTTP_ACCEPT'] ?? ''), 'application/json');
    }

    public function header(string $name): string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return (string) ($this->server[$key] ?? '');
    }

    public function userAgent(): string
    {
        return mb_substr((string) ($this->server['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public function param(string $k, string $default = ''): string
    {
        return (string) ($this->params[$k] ?? $default);
    }
}
