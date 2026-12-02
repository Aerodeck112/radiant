<?php
declare(strict_types=1);

namespace Radiant\Update;

use Radiant\App;
use Radiant\Migrator;
use Radiant\SystemCheck;
use RuntimeException;
use Throwable;

/**
 * Aplică un pachet semnat:
 *   blocare → verificare → pregătire → backup (fișiere + bază de date) → mentenanță → copiere atomică
 *   → migrații → golire opcache → verificare de sănătate → ieșire din mentenanță.
 * La orice eroare după începerea copierii: restaurare automată din backup.
 */
final class Updater
{
    private string $root;
    private string $storage;
    /** @var resource|null */
    private $lock = null;
    private array $log = [];

    public function __construct(private readonly App $app)
    {
        $this->root = RADIANT_ROOT;
        $this->storage = $app->storage;
    }

    public function currentVersion(): string
    {
        $v = (static fn(string $f) => require $f)(RADIANT_APP . '/version.php');
        return (string) $v;
    }

    private function restorer(): Restorer
    {
        return new Restorer($this->root, $this->storage);
    }

    private function note(string $msg): void
    {
        $this->log[] = gmdate('H:i:s') . ' ' . $msg;
    }

    // ---------------------------------------------------------------- încărcare și verificare

    /** Mută arhiva încărcată în zona privată și o verifică. @return array{token:string, summary:array} */
    public function receive(string $uploadedTmp): array
    {
        $dir = $this->app->ensureDir('updates/incoming');
        $this->cleanIncoming();
        $token = bin2hex(random_bytes(12));
        $dest = $dir . '/' . $token . '.zip';
        if (!@move_uploaded_file($uploadedTmp, $dest) && !@rename($uploadedTmp, $dest)) {
            throw new RuntimeException('Nu pot salva arhiva încărcată în directorul privat.');
        }
        try {
            $pkg = Package::open($dest, $this->currentVersion());
            $summary = $pkg->summary();
            $pkg->close();
        } catch (Throwable $e) {
            @unlink($dest);
            throw $e;
        }
        return ['token' => $token, 'summary' => $summary];
    }

    public function incomingPath(string $token): ?string
    {
        if (!preg_match('~^[a-f0-9]{24}$~', $token)) {
            return null;
        }
        $f = $this->storage . '/updates/incoming/' . $token . '.zip';
        return is_file($f) ? $f : null;
    }

    public function discard(string $token): void
    {
        if ($f = $this->incomingPath($token)) {
            @unlink($f);
        }
    }

    private function cleanIncoming(): void
    {
        foreach (glob($this->storage . '/updates/incoming/*.zip') ?: [] as $f) {
            if (filemtime($f) < time() - 86400) {
                @unlink($f);
            }
        }
    }

    // ---------------------------------------------------------------- aplicare

    /**
     * @return array{ok:bool, from:string, to:string, message:string, log:string[], backup:?string, migrations:string[]}
     */
    public function apply(string $zipPath, ?int $userId = null): array
    {
        @set_time_limit(600);
        ignore_user_abort(true);
        $this->acquireLock();
        $from = $this->currentVersion();
        $to = '?';
        $backup = null;
        $migrations = [];
        $db = $this->app->db();
        $r = $this->restorer();
        $started = gmdate('Y-m-d H:i:s');
        try {
            // Clasele folosite după copiere se încarcă acum, din versiunea curentă.
            foreach ([Restorer::class, Migrator::class, SystemCheck::class, Package::class] as $c) {
                class_exists($c);
            }
            $pkg = Package::open($zipPath, $from);
            $m = $pkg->manifest;
            $to = $m['version'];
            $this->note("Pachet verificat: semnătură validă, versiunea $from → $to, " . count($m['files']) . ' fișiere.');
            $stage = $this->app->ensureDir('updates') . '/' . $to;
            $pkg->stage($stage);
            $pkg->close();
            $this->note('Fișierele au fost pregătite în zona privată.');

            $paths = array_merge(array_column($m['files'], 'path'), array_map('strval', (array) ($m['delete'] ?? [])));
            $backup = $this->createBackup($paths, $from, $to, 'actualizare');
            $this->note('Backup creat: ' . basename($backup));
        } catch (Throwable $e) {
            if ($backup) {
                Restorer::rrmdir($backup); // backup incomplet: nimic nu a fost modificat încă
            }
            $this->releaseLock();
            $this->history($from, $to, 'rejected', $e->getMessage(), null, $userId, $started);
            return ['ok' => false, 'from' => $from, 'to' => $to, 'message' => $e->getMessage(), 'log' => $this->log, 'backup' => null, 'migrations' => []];
        }

        $r->setMaintenance(true);
        $this->note('Site-ul a intrat în modul de mentenanță.');
        try {
            foreach ($m['files'] as $f) {
                Restorer::atomicCopy($stage . '/files/' . $f['path'], $this->root . '/' . $f['path']);
            }
            foreach ((array) ($m['delete'] ?? []) as $rel) {
                $p = $this->root . '/' . $rel;
                if (is_file($p) && !is_link($p)) {
                    @unlink($p);
                }
            }
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
            $this->note('Fișiere copiate: ' . count($m['files']) . '; șterse: ' . count((array) ($m['delete'] ?? [])) . '.');

            $migrations = (new Migrator($db))->migrate();
            $this->note($migrations ? 'Migrații aplicate: ' . implode(', ', $migrations) . '.' : 'Nu au fost necesare migrații.');

            $this->healthCheck($m, $to);
            $r->setMaintenance(false);
            $this->publicCheck();
            $this->note('Site-ul a ieșit din mentenanță. Actualizare reușită.');
            $this->history($from, $to, 'success', $this->changelogText($m), basename($backup), $userId, $started);
            $this->saveLog($backup, 'success');
            Restorer::rrmdir($stage);
            $this->prune();
            return ['ok' => true, 'from' => $from, 'to' => $to, 'message' => 'Actualizarea la versiunea ' . $to . ' a reușit.',
                'log' => $this->log, 'backup' => basename($backup), 'migrations' => $migrations];
        } catch (Throwable $e) {
            $this->note('EROARE: ' . $e->getMessage());
            $this->app->log('update', 'Actualizare eșuată, se restaurează: ' . $e->getMessage(), ['to' => $to]);
            $msg = 'Actualizarea a eșuat (' . $e->getMessage() . ').';
            try {
                $r->setMaintenance(true);
                $kept = $this->historySnapshot();
                foreach ($r->restore($backup, $db->pdo, $db->prefix, true) as $l) {
                    $this->note($l);
                }
                $this->historyRestore($kept);
                $r->setMaintenance(false);
                $this->publicCheck();
                $msg .= ' Site-ul a fost readus automat la versiunea ' . $this->currentVersion() . '.';
                $status = 'rolled_back';
            } catch (Throwable $e2) {
                $msg .= ' Restaurarea automată a eșuat: ' . $e2->getMessage() . ' Folosește pagina /recover/.';
                $status = 'failed';
                $this->note('EROARE la restaurare: ' . $e2->getMessage());
            }
            $this->note($msg);
            $this->history($from, $to, $status, $msg, basename($backup), $userId, $started);
            $this->saveLog($backup, $status);
            return ['ok' => false, 'from' => $from, 'to' => $to, 'message' => $msg, 'log' => $this->log, 'backup' => basename($backup), 'migrations' => []];
        } finally {
            $this->releaseLock();
        }
    }

    /** Restaurare manuală dintr-un backup. Înainte, salvează starea curentă într-un backup nou. */
    public function restoreBackup(string $name, bool $withDb, ?int $userId = null): array
    {
        $dir = Restorer::backupDir($this->storage, $name);
        if (!$dir) {
            throw new RuntimeException('Backupul nu există.');
        }
        $meta = json_decode((string) file_get_contents($dir . '/' . Restorer::BACKUP_META), true);
        $this->acquireLock();
        $from = $this->currentVersion();
        $started = gmdate('Y-m-d H:i:s');
        $db = $this->app->db();
        $r = $this->restorer();
        try {
            $paths = array_merge((array) ($meta['files'] ?? []), (array) ($meta['created'] ?? []));
            $safety = $this->createBackup($paths, $from, $from, 'înainte de restaurarea ' . $name);
            $this->note('Starea curentă a fost salvată în ' . basename($safety) . '.');
            $r->setMaintenance(true);
            $kept = $withDb ? $this->historySnapshot() : [];
            foreach ($r->restore($dir, $db->pdo, $db->prefix, $withDb) as $l) {
                $this->note($l);
            }
            $this->historyRestore($kept);
            $r->setMaintenance(false);
            $to = $this->currentVersion();
            $msg = 'Restaurat din ' . $name . ($withDb ? ' (fișiere și bază de date).' : ' (doar fișiere).');
            $this->history($from, $to, 'restored', $msg, $name, $userId, $started);
            return ['ok' => true, 'message' => $msg . ' Versiunea curentă: ' . $to . '.', 'log' => $this->log];
        } catch (Throwable $e) {
            $r->setMaintenance(false);
            throw $e;
        } finally {
            $this->releaseLock();
        }
    }

    // ---------------------------------------------------------------- backup

    private function createBackup(array $paths, string $from, string $to, string $reason): string
    {
        $name = gmdate('Ymd-His') . '-' . $from . '-la-' . $to;
        $dir = $this->app->ensureDir('backups') . '/' . $name;
        $i = 1;
        while (is_dir($dir)) {
            $dir = $this->storage . '/backups/' . $name . '-' . (++$i);
        }
        if (!@mkdir($dir . '/files', 0750, true)) {
            throw new RuntimeException('Nu pot crea directorul de backup. Verifică spațiul pe disc și permisiunile.');
        }
        $existed = [];
        $created = [];
        foreach (array_unique($paths) as $rel) {
            $src = $this->root . '/' . $rel;
            if (is_file($src) && !is_link($src)) {
                $dest = $dir . '/files/' . $rel;
                if (!is_dir(dirname($dest))) {
                    mkdir(dirname($dest), 0750, true);
                }
                if (!copy($src, $dest)) {
                    throw new RuntimeException('Nu pot copia în backup fișierul ' . $rel);
                }
                $existed[] = $rel;
            } else {
                $created[] = $rel;
            }
        }
        copy(__DIR__ . '/Restorer.php', $dir . '/restorer.php');
        $db = $this->app->db();
        $rows = Restorer::dumpDatabase($db->pdo, $db->prefix, $dir . '/database.jsonl');
        $meta = ['created_at' => gmdate('c'), 'from_version' => $from, 'to_version' => $to, 'reason' => $reason,
            'prefix' => $db->prefix, 'files' => $existed, 'created' => $created, 'db' => true, 'db_rows' => $rows];
        file_put_contents($dir . '/' . Restorer::BACKUP_META, json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $dir;
    }

    public function backups(): array
    {
        $list = Restorer::listBackups($this->storage);
        foreach ($list as &$b) {
            $b['size'] = $this->dirSize($b['dir']);
        }
        return $list;
    }

    private function dirSize(string $dir): int
    {
        $n = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $f) {
            $n += $f->getSize();
        }
        return $n;
    }

    public function keepBackups(): int
    {
        return max(1, min(20, (int) $this->app->settings()->group('updates', 'keep_backups', 3)));
    }

    /** Păstrează doar ultimele N backupuri. */
    public function prune(): void
    {
        foreach (array_slice(Restorer::listBackups($this->storage), $this->keepBackups()) as $b) {
            Restorer::rrmdir($b['dir']);
        }
    }

    // ---------------------------------------------------------------- verificări

    private function healthCheck(array $m, string $to): void
    {
        // Verificare internă: versiunea de pe disc, baza de date, sumele de control ale fișierelor copiate.
        if ($this->currentVersion() !== $to) {
            throw new RuntimeException('După copiere, app/version.php nu indică versiunea ' . $to . '.');
        }
        $this->app->db()->value('SELECT 1');
        foreach ($m['files'] as $f) {
            if (!hash_equals($f['sha256'], (string) @hash_file('sha256', $this->root . '/' . $f['path']))) {
                throw new RuntimeException('Fișierul ' . $f['path'] . ' nu a fost scris corect.');
            }
        }
        // Verificare prin HTTP: un proces PHP nou încarcă noul cod și raportează versiunea.
        $base = $this->app->baseUrl();
        if ($base === '') {
            $this->note('Verificarea HTTP a fost omisă (adresa site-ului nu este configurată).');
            return;
        }
        $code = SystemCheck::httpStatus($base . '/__radiant/health?t=' . self::healthToken($this->app), $body);
        if ($code === null) {
            $this->note('Serverul nu se poate apela singur prin HTTP; s-a folosit doar verificarea internă.');
            return;
        }
        $j = json_decode((string) $body, true);
        if (!in_array($code, [200, 206], true) || !is_array($j) || ($j['version'] ?? '') !== $to || empty($j['db'])) {
            throw new RuntimeException('Verificarea de sănătate a eșuat (HTTP ' . $code . ').');
        }
        $this->note('Verificarea de sănătate a trecut: versiunea ' . $to . ', baza de date răspunde.');
    }

    private function publicCheck(): void
    {
        $base = $this->app->baseUrl();
        if ($base === '') {
            return;
        }
        $code = SystemCheck::httpStatus($base . '/', $body);
        if ($code !== null && $code >= 500) {
            throw new RuntimeException('Prima pagină răspunde cu eroare (HTTP ' . $code . ').');
        }
        if ($code !== null) {
            $this->note('Prima pagină răspunde (HTTP ' . $code . ').');
        }
    }

    public static function healthToken(App $app): string
    {
        return substr(hash_hmac('sha256', 'health', $app->key()), 0, 20);
    }

    // ---------------------------------------------------------------- jurnal, blocare, cod de recuperare

    private function changelogText(array $m): string
    {
        $items = array_map('strval', (array) ($m['changelog'] ?? []));
        return 'Noutăți: ' . ($items ? implode(' · ', $items) : '—');
    }

    private function history(string $from, string $to, string $status, string $msg, ?string $backup, ?int $userId, string $started): void
    {
        try {
            $this->app->db()->insert('update_history', ['from_version' => $from, 'to_version' => $to, 'status' => $status,
                'message' => mb_substr($msg, 0, 5000), 'backup_dir' => $backup, 'user_id' => $userId,
                'created_at' => $started, 'finished_at' => gmdate('Y-m-d H:i:s')]);
        } catch (Throwable $e) {
            $this->app->log('update', 'Nu pot scrie istoricul: ' . $e->getMessage());
        }
    }

    /** Istoricul actualizărilor supraviețuiește restaurării bazei de date (altfel s-ar pierde rândurile de după backup). */
    private function historySnapshot(): array
    {
        try {
            return $this->app->db()->all('SELECT * FROM {p}update_history');
        } catch (Throwable) {
            return [];
        }
    }

    private function historyRestore(array $rows): void
    {
        if (!$rows) {
            return;
        }
        try {
            $db = $this->app->db();
            $have = array_flip(array_map('intval', array_column($db->all('SELECT id FROM {p}update_history'), 'id')));
            foreach ($rows as $row) {
                if (!isset($have[(int) $row['id']])) {
                    $db->insert('update_history', $row);
                }
            }
        } catch (Throwable $e) {
            $this->app->log('update', 'Istoricul nu a putut fi refăcut: ' . $e->getMessage());
        }
    }

    private function saveLog(?string $backupDir, string $status): void
    {
        if ($backupDir && is_dir($backupDir)) {
            @file_put_contents($backupDir . '/update-log.json', json_encode(['status' => $status, 'log' => $this->log], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }

    private function acquireLock(): void
    {
        $f = $this->app->ensureDir('locks') . '/update.lock';
        $h = fopen($f, 'c');
        if (!$h || !flock($h, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('O altă actualizare sau restaurare rulează chiar acum. Încearcă peste câteva minute.');
        }
        $this->lock = $h;
    }

    private function releaseLock(): void
    {
        if ($this->lock) {
            flock($this->lock, LOCK_UN);
            fclose($this->lock);
            $this->lock = null;
        }
    }

    /** Codul pentru /recover/, păstrat în directorul privat (citibil doar cu acces la hosting). */
    public static function recoveryCode(string $storage): string
    {
        $file = rtrim($storage, '/') . '/recovery-code.php';
        if (is_file($file) && preg_match('~COD:\s*([A-Z0-9-]{14})~', (string) file_get_contents($file), $mm)) {
            return $mm[1];
        }
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $parts = [];
        for ($p = 0; $p < 3; $p++) {
            $s = '';
            for ($i = 0; $i < 4; $i++) {
                $s .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $parts[] = $s;
        }
        $code = implode('-', $parts);
        @file_put_contents($file, "<?php exit; ?>\nCod pentru pagina de recuperare Radiant (/recover/). Nu îl publica.\nCOD: $code\n", LOCK_EX);
        @chmod($file, 0640);
        return $code;
    }

    public function log(): array
    {
        return $this->log;
    }
}
