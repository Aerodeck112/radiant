<?php
declare(strict_types=1);

namespace Radiant;

use PDO;
use PDOStatement;

/**
 * Strat subțire peste PDO. Toate interogările sunt parametrizate.
 * `{p}` din SQL este înlocuit cu prefixul tabelelor configurat la instalare.
 */
final class Db
{
    private int $txDepth = 0;

    private function __construct(public readonly PDO $pdo, public readonly string $prefix)
    {
    }

    public static function connect(array $c): self
    {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $c['host'] ?? 'localhost', (int) ($c['port'] ?? 3306), $c['name'] ?? '');
        $pdo = new PDO($dsn, (string) ($c['user'] ?? ''), (string) ($c['pass'] ?? ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::ATTR_TIMEOUT => 10,
        ]);
        $pdo->exec("SET time_zone = '+00:00', sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
        $prefix = (string) ($c['prefix'] ?? 'rac_');
        if (!preg_match('~^[a-z0-9_]{0,20}$~', $prefix)) {
            throw new \InvalidArgumentException('Prefix de tabel invalid.');
        }
        return new self($pdo, $prefix);
    }

    public function sql(string $sql): string
    {
        return str_replace('{p}', $this->prefix, $sql);
    }

    public function table(string $name): string
    {
        return $this->prefix . $name;
    }

    public function run(string $sql, array $params = []): PDOStatement
    {
        $st = $this->pdo->prepare($this->sql($sql));
        foreach ($params as $k => $v) {
            $key = is_int($k) ? $k + 1 : (str_starts_with((string) $k, ':') ? $k : ':' . $k);
            $type = match (true) {
                is_int($v) => PDO::PARAM_INT,
                is_bool($v) => PDO::PARAM_INT,
                $v === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $st->bindValue($key, is_bool($v) ? (int) $v : $v, $type);
        }
        $st->execute();
        return $st;
    }

    public function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    public function one(string $sql, array $params = []): ?array
    {
        $r = $this->run($sql, $params)->fetch();
        return $r === false ? null : $r;
    }

    public function value(string $sql, array $params = []): mixed
    {
        $r = $this->run($sql, $params)->fetchColumn();
        return $r === false ? null : $r;
    }

    public function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        foreach ($cols as $c) {
            self::assertIdent($c);
        }
        $sql = 'INSERT INTO {p}' . $table . ' (`' . implode('`,`', $cols) . '`) VALUES (:' . implode(',:', $cols) . ')';
        $this->run($sql, $data);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(string $table, array $data, string $where, array $params = []): int
    {
        $sets = [];
        $bind = [];
        foreach ($data as $c => $v) {
            self::assertIdent($c);
            $sets[] = "`$c` = :set_$c";
            $bind["set_$c"] = $v;
        }
        $sql = 'UPDATE {p}' . $table . ' SET ' . implode(', ', $sets) . ' WHERE ' . $where;
        return $this->run($sql, array_merge($bind, $params))->rowCount();
    }

    public function delete(string $table, string $where, array $params = []): int
    {
        return $this->run('DELETE FROM {p}' . $table . ' WHERE ' . $where, $params)->rowCount();
    }

    public function tx(callable $fn): mixed
    {
        if ($this->txDepth === 0) {
            $this->pdo->beginTransaction();
        }
        $this->txDepth++;
        try {
            $r = $fn($this);
            $this->txDepth--;
            if ($this->txDepth === 0) {
                $this->pdo->commit();
            }
            return $r;
        } catch (\Throwable $e) {
            $this->txDepth = 0;
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Construiește un placeholder IN (...) sigur pentru o listă de valori. */
    public static function inList(array $values, string $name, array &$params): string
    {
        if (!$values) {
            return 'NULL';
        }
        $keys = [];
        foreach (array_values($values) as $i => $v) {
            $k = $name . '_' . $i;
            $keys[] = ':' . $k;
            $params[$k] = $v;
        }
        return implode(',', $keys);
    }

    public static function assertIdent(string $s): void
    {
        if (!preg_match('~^[a-z_][a-z0-9_]*$~', $s)) {
            throw new \InvalidArgumentException('Identificator SQL invalid.');
        }
    }

    public function tableExists(string $name): bool
    {
        return (bool) $this->value('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t',
            ['t' => $this->prefix . $name]);
    }
}
