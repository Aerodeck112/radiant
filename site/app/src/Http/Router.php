<?php
declare(strict_types=1);

namespace Radiant\Http;

/**
 * Router minimal: METODĂ + tipar cu {parametri}.
 */
final class Router
{
    private array $routes = [];

    public function add(string $methods, string $pattern, callable|array $handler): void
    {
        $regex = '~^' . preg_replace_callback('~\{([a-z_]+)(?::((?:[^{}]|\{\d+(?:,\d*)?\})+))?\}~',
            static fn($m) => '(?P<' . $m[1] . '>' . ($m[2] ?? '[^/]+') . ')', $pattern) . '$~';
        foreach (explode('|', $methods) as $m) {
            $this->routes[] = [$m, $regex, $handler];
        }
    }

    public function get(string $p, callable|array $h): void
    {
        $this->add('GET|HEAD', $p, $h);
    }

    public function post(string $p, callable|array $h): void
    {
        $this->add('POST', $p, $h);
    }

    public function any(string $p, callable|array $h): void
    {
        $this->add('GET|HEAD|POST', $p, $h);
    }

    /** @return array{0: callable|array, 1: array}|null|false  false = metodă nepermisă */
    public function match(string $method, string $path): array|null|false
    {
        $allowedElsewhere = false;
        foreach ($this->routes as [$m, $regex, $handler]) {
            if (preg_match($regex, $path, $mm)) {
                if ($m !== $method) {
                    $allowedElsewhere = true;
                    continue;
                }
                $params = array_filter($mm, 'is_string', ARRAY_FILTER_USE_KEY);
                return [$handler, $params];
            }
        }
        return $allowedElsewhere ? false : null;
    }
}
