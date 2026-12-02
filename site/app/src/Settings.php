<?php
declare(strict_types=1);

namespace Radiant;

/**
 * Setări cheie/valoare stocate JSON în baza de date, cu cache pe cerere.
 */
final class Settings
{
    private ?array $cache = null;

    public function __construct(private readonly Db $db)
    {
    }

    private function load(): void
    {
        if ($this->cache !== null) {
            return;
        }
        $this->cache = [];
        foreach ($this->db->all('SELECT name, value FROM {p}settings') as $r) {
            $this->cache[$r['name']] = json_dec($r['value'], null);
        }
    }

    public function get(string $name, mixed $default = null): mixed
    {
        $this->load();
        return array_key_exists($name, $this->cache) && $this->cache[$name] !== null ? $this->cache[$name] : $default;
    }

    /** Acces la o cheie dintr-o setare de tip tablou: group('company', 'name'). */
    public function group(string $name, string $key, mixed $default = ''): mixed
    {
        $g = $this->get($name, []);
        return is_array($g) && isset($g[$key]) && $g[$key] !== '' ? $g[$key] : $default;
    }

    public function set(string $name, mixed $value): void
    {
        $this->load();
        $this->db->run('INSERT INTO {p}settings (name, value, updated_at) VALUES (:n, :v, :u)
            ON DUPLICATE KEY UPDATE value = VALUES(value), updated_at = VALUES(updated_at)',
            ['n' => $name, 'v' => json_enc($value), 'u' => now_utc()]);
        $this->cache[$name] = $value;
    }

    public function merge(string $name, array $values): void
    {
        $cur = $this->get($name, []);
        $this->set($name, array_merge(is_array($cur) ? $cur : [], $values));
    }

    public function flush(): void
    {
        $this->cache = null;
    }
}
