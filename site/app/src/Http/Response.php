<?php
declare(strict_types=1);

namespace Radiant\Http;

final class Response
{
    public array $headers = [];

    public function __construct(public string $body = '', public int $status = 200, array $headers = [])
    {
        $this->headers = $headers + ['Content-Type' => 'text/html; charset=UTF-8'];
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status);
    }

    public static function json(mixed $data, int $status = 200): self
    {
        return new self(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}', $status,
            ['Content-Type' => 'application/json; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    public static function text(string $body, int $status = 200, string $type = 'text/plain'): self
    {
        return new self($body, $status, ['Content-Type' => $type . '; charset=UTF-8']);
    }

    public static function redirect(string $to, int $status = 303): self
    {
        // Doar redirecționări interne sau către URL-ul de bază configurat.
        if (!str_starts_with($to, '/') || str_starts_with($to, '//')) {
            $base = \Radiant\App::hasInstance() ? \Radiant\App::instance()->baseUrl() : '';
            if ($base === '' || !str_starts_with($to, $base)) {
                $to = '/';
            }
        }
        return new self('', $status, ['Location' => $to]);
    }

    public function withStatus(int $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function header(string $k, string $v): self
    {
        $this->headers[$k] = $v;
        return $this;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $k => $v) {
                header($k . ': ' . str_replace(["\r", "\n"], '', $v));
            }
        }
        echo $this->body;
    }
}
