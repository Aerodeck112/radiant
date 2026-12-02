<?php
declare(strict_types=1);

namespace Radiant;

/**
 * Migrații versionate: fișiere app/migrations/NNNN_nume.php, aplicate o singură dată, în ordine.
 */
final class Migrator
{
    public function __construct(private readonly Db $db)
    {
    }

    public function ensureTable(): void
    {
        $this->db->pdo->exec($this->db->sql('CREATE TABLE IF NOT EXISTS {p}migrations (
            id VARCHAR(100) NOT NULL PRIMARY KEY, applied_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'));
    }

    /** @return string[] */
    public function available(): array
    {
        $files = glob(RADIANT_APP . '/migrations/[0-9][0-9][0-9][0-9]_*.php') ?: [];
        sort($files, SORT_STRING);
        return array_map(static fn($f) => basename($f, '.php'), $files);
    }

    /** @return string[] */
    public function applied(): array
    {
        $this->ensureTable();
        return array_column($this->db->all('SELECT id FROM {p}migrations ORDER BY id'), 'id');
    }

    public function pending(): array
    {
        return array_values(array_diff($this->available(), $this->applied()));
    }

    /** @return string[] migrațiile aplicate acum */
    public function migrate(): array
    {
        $done = [];
        foreach ($this->pending() as $id) {
            $fn = require RADIANT_APP . '/migrations/' . $id . '.php';
            if (!is_callable($fn)) {
                throw new \RuntimeException('Migrație invalidă: ' . $id);
            }
            // DDL în MySQL face commit implicit; fiecare migrație trebuie să fie idempotentă.
            $fn($this->db);
            $this->db->insert('migrations', ['id' => $id, 'applied_at' => now_utc()]);
            $done[] = $id;
        }
        return $done;
    }
}
