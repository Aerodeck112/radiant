<?php
declare(strict_types=1);

namespace Radiant\Update;

use PDO;
use RuntimeException;

/**
 * Copii de siguranță și restaurare: fișiere + baza de date.
 *
 * Clasa nu depinde de restul aplicației (doar PHP + PDO), ca pagina /recover/ să o poată folosi
 * chiar dacă o actualizare a stricat codul. La fiecare backup, o copie a acestui fișier se salvează
 * în directorul backupului (restorer.php); /recover/ o preferă pe aceea.
 *
 * Structura unui backup (storage/backups/<data>-<de-la>-la-<spre>/):
 *   backup.json      — {created_at, from_version, to_version, prefix, files:[…], created:[…], db:true}
 *   files/<rel>      — copia fișierelor care existau și urmau să fie suprascrise sau șterse
 *   database.jsonl   — o instrucțiune SQL pe rând, codificată JSON (fără ambiguități la separare)
 *   restorer.php     — copia acestei clase, din versiunea dinaintea actualizării
 */
final class Restorer
{
    public const BACKUP_META = 'backup.json';

    public function __construct(private readonly string $root, private readonly string $storage)
    {
    }

    public static function connect(array $c): PDO
    {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'] ?? 'localhost', (int) ($c['port'] ?? 3306), $c['name'] ?? '');
        $pdo = new PDO($dsn, (string) ($c['user'] ?? ''), (string) ($c['pass'] ?? ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 10,
        ]);
        $pdo->exec("SET time_zone = '+00:00', NAMES utf8mb4");
        return $pdo;
    }

    /** Tabelele aplicației (după prefix). */
    public static function tables(PDO $pdo, string $prefix): array
    {
        $like = str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], $prefix) . '%';
        // SHOW nu acceptă parametri în instrucțiunile pregătite native; valoarea este citată explicit.
        $st = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($like));
        return array_map(static fn($r) => (string) $r[0], $st->fetchAll(PDO::FETCH_NUM));
    }

    /** Exportă tabelele cu prefixul dat. Întoarce numărul de rânduri exportate. */
    public static function dumpDatabase(PDO $pdo, string $prefix, string $file): int
    {
        $fh = fopen($file, 'wb');
        if (!$fh) {
            throw new RuntimeException('Nu pot scrie copia bazei de date.');
        }
        $rows = 0;
        $write = static function (string $sql) use ($fh): void {
            fwrite($fh, json_encode($sql, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . "\n");
        };
        foreach (self::tables($pdo, $prefix) as $t) {
            if (!preg_match('~^[A-Za-z0-9_]+$~', $t)) {
                continue;
            }
            $create = $pdo->query('SHOW CREATE TABLE `' . $t . '`')->fetch(PDO::FETCH_NUM);
            $write('DROP TABLE IF EXISTS `' . $t . '`');
            $write((string) $create[1]);
            $st = $pdo->query('SELECT * FROM `' . $t . '`', PDO::FETCH_ASSOC);
            $batch = [];
            $cols = null;
            foreach ($st as $r) {
                $cols ??= '(`' . implode('`,`', array_keys($r)) . '`)';
                $vals = [];
                foreach ($r as $v) {
                    $vals[] = $v === null ? 'NULL' : $pdo->quote((string) $v);
                }
                $batch[] = '(' . implode(',', $vals) . ')';
                $rows++;
                if (count($batch) >= 200) {
                    $write('INSERT INTO `' . $t . '` ' . $cols . ' VALUES ' . implode(',', $batch));
                    $batch = [];
                }
            }
            if ($batch) {
                $write('INSERT INTO `' . $t . '` ' . $cols . ' VALUES ' . implode(',', $batch));
            }
        }
        fclose($fh);
        return $rows;
    }

    /** Înlocuiește toate tabelele aplicației cu cele din copie (inclusiv șterge tabelele apărute după backup). */
    public static function restoreDatabase(PDO $pdo, string $prefix, string $file): int
    {
        $fh = fopen($file, 'rb');
        if (!$fh) {
            throw new RuntimeException('Copia bazei de date lipsește.');
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (self::tables($pdo, $prefix) as $t) {
            if (preg_match('~^[A-Za-z0-9_]+$~', $t)) {
                $pdo->exec('DROP TABLE IF EXISTS `' . $t . '`');
            }
        }
        $n = 0;
        while (($line = fgets($fh)) !== false) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $sql = json_decode($line, true);
            if (!is_string($sql)) {
                throw new RuntimeException('Copia bazei de date este deteriorată (rândul ' . ($n + 1) . ').');
            }
            $pdo->exec($sql);
            $n++;
        }
        fclose($fh);
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        return $n;
    }

    /** @return array<int, array{name:string, dir:string, meta:array}> cele mai noi primele */
    public static function listBackups(string $storage): array
    {
        $out = [];
        foreach (glob(rtrim($storage, '/') . '/backups/*/' . self::BACKUP_META) ?: [] as $f) {
            $meta = json_decode((string) file_get_contents($f), true);
            if (is_array($meta)) {
                $out[] = ['name' => basename(dirname($f)), 'dir' => dirname($f), 'meta' => $meta];
            }
        }
        usort($out, static fn($a, $b) => strcmp($b['name'], $a['name']));
        return $out;
    }

    public static function backupDir(string $storage, string $name): ?string
    {
        if (!preg_match('~^[A-Za-z0-9._-]{1,120}$~', $name)) {
            return null;
        }
        $dir = rtrim($storage, '/') . '/backups/' . $name;
        return is_file($dir . '/' . self::BACKUP_META) ? $dir : null;
    }

    /**
     * Restaurează fișierele (și, opțional, baza de date) dintr-un backup.
     * Fișierele create de actualizare (care nu existau înainte) sunt șterse.
     * @return string[] jurnal
     */
    public function restore(string $dir, ?PDO $pdo, string $prefix, bool $withDb = true): array
    {
        $meta = json_decode((string) @file_get_contents($dir . '/' . self::BACKUP_META), true);
        if (!is_array($meta)) {
            throw new RuntimeException('Backupul nu are fișierul de descriere.');
        }
        $log = [];
        $restored = 0;
        foreach ((array) ($meta['files'] ?? []) as $rel) {
            $rel = (string) $rel;
            if (!self::safeRel($rel)) {
                continue;
            }
            $src = $dir . '/files/' . $rel;
            if (is_file($src)) {
                self::atomicCopy($src, $this->root . '/' . $rel);
                $restored++;
            }
        }
        $removed = 0;
        foreach ((array) ($meta['created'] ?? []) as $rel) {
            $rel = (string) $rel;
            $path = $this->root . '/' . $rel;
            if (self::safeRel($rel) && is_file($path) && !is_link($path)) {
                @unlink($path);
                $removed++;
            }
        }
        $log[] = "Fișiere restaurate: $restored; fișiere noi eliminate: $removed.";
        if ($withDb && !empty($meta['db']) && $pdo) {
            $n = self::restoreDatabase($pdo, $prefix, $dir . '/database.jsonl');
            $log[] = "Baza de date restaurată ($n instrucțiuni).";
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        return $log;
    }

    public static function safeRel(string $rel): bool
    {
        return $rel !== '' && !str_contains($rel, "\0") && !str_contains($rel, '\\') && $rel[0] !== '/'
            && !preg_match('~(^|/)\.\.?(/|$)~', $rel) && preg_match('~^[A-Za-z0-9._/-]+$~', $rel) === 1;
    }

    /** Scrie într-un fișier temporar alăturat, apoi îl redenumește peste țintă. */
    public static function atomicCopy(string $src, string $dest): void
    {
        $dir = dirname($dest);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Nu pot crea directorul ' . $dir);
        }
        $tmp = $dir . '/.rad-tmp-' . bin2hex(random_bytes(4));
        if (!@copy($src, $tmp)) {
            throw new RuntimeException('Nu pot scrie în ' . $dir . '. Verifică permisiunile.');
        }
        @chmod($tmp, 0644);
        if (!@rename($tmp, $dest)) {
            @unlink($tmp);
            throw new RuntimeException('Nu pot înlocui fișierul ' . $dest);
        }
        if (function_exists('opcache_invalidate') && str_ends_with($dest, '.php')) {
            @opcache_invalidate($dest, true);
        }
    }

    public static function rrmdir(string $dir): void
    {
        if (!is_dir($dir) || is_link($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            $f->isDir() && !$f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($dir);
    }

    public function setMaintenance(bool $on): void
    {
        $flag = $this->storage . '/maintenance.flag';
        if ($on) {
            @file_put_contents($flag, gmdate('c'));
        } elseif (is_file($flag)) {
            @unlink($flag);
        }
    }
}
