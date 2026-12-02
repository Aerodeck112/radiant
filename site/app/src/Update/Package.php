<?php
declare(strict_types=1);

namespace Radiant\Update;

use RuntimeException;
use ZipArchive;

/**
 * Pachet de actualizare semnat.
 *
 * Arhiva conține:
 *   manifest.json  — descrierea pachetului (versiune, fișiere cu sha256, ștergeri, migrații, noutăți)
 *   manifest.sig   — semnătura Ed25519 (base64) a octeților exacți din manifest.json
 *   files/<cale>   — fișierele noi sau modificate, cu căi relative la rădăcina site-ului
 *
 * Ordinea verificării: semnătura întâi, abia apoi se citește conținutul manifestului;
 * apoi versiunea, căile și sumele de control ale fiecărui fișier.
 */
final class Package
{
    public const MAX_ZIP_BYTES = 50 * 1024 * 1024;
    public const MAX_TOTAL_BYTES = 150 * 1024 * 1024;
    public const MAX_ENTRIES = 5000;

    /** Rădăcini în care o actualizare poate scrie. */
    private const ALLOWED = '~^(index\.php|\.htaccess|robots\.txt|favicon\.ico|app/.+|assets/.+|install/.+|recover/.+)$~';
    /** Căi pe care o actualizare nu le poate atinge niciodată (date locale, secrete, instalare). */
    private const FORBIDDEN = '~^(app/storage-path\.php|app/storage(/.*)?|app/install-code\.php|app/install-attempts\.php|app/config\.php|uploads(/.*)?)$~';

    public array $manifest = [];

    private function __construct(public readonly string $zipPath, private readonly ZipArchive $zip)
    {
    }

    public static function publicKey(): string
    {
        $file = RADIANT_APP . '/config/update-public-key.php';
        $b64 = is_file($file) ? (string) (static fn() => require $file)() : '';
        $key = base64_decode($b64, true);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new RuntimeException('Cheia publică pentru verificarea actualizărilor lipsește din app/config.');
        }
        return $key;
    }

    public static function pathAllowed(string $rel): bool
    {
        return Restorer::safeRel($rel) && preg_match(self::ALLOWED, $rel) === 1 && preg_match(self::FORBIDDEN, $rel) !== 1
            && preg_match('~(^|/)\.(?!htaccess$)~', $rel) !== 1;
    }

    /**
     * Deschide și verifică integral pachetul. Aruncă RuntimeException cu un mesaj pentru om.
     */
    public static function open(string $zipPath, string $currentVersion, ?string $publicKey = null): self
    {
        if (!extension_loaded('sodium') || !extension_loaded('zip')) {
            throw new RuntimeException('Serverul nu are extensiile PHP sodium și zip, necesare pentru actualizări.');
        }
        $size = @filesize($zipPath);
        if ($size === false || $size === 0) {
            throw new RuntimeException('Fișierul încărcat este gol.');
        }
        if ($size > self::MAX_ZIP_BYTES) {
            throw new RuntimeException('Arhiva depășește limita de ' . (self::MAX_ZIP_BYTES >> 20) . ' MB.');
        }
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Fișierul nu este o arhivă ZIP validă.');
        }
        $p = new self($zipPath, $zip);
        $p->verify($currentVersion, $publicKey ?? self::publicKey());
        return $p;
    }

    private function verify(string $current, string $publicKey): void
    {
        $z = $this->zip;
        if ($z->numFiles > self::MAX_ENTRIES) {
            throw new RuntimeException('Arhiva are prea multe fișiere.');
        }
        // 1. Structura arhivei: doar manifest.json, manifest.sig și files/…; fără legături simbolice.
        $total = 0;
        for ($i = 0; $i < $z->numFiles; $i++) {
            $st = $z->statIndex($i);
            $name = (string) $st['name'];
            $total += (int) $st['size'];
            if ($z->getExternalAttributesIndex($i, $opsys, $attr) && $opsys === ZipArchive::OPSYS_UNIX && ((($attr >> 16) & 0170000) === 0120000)) {
                throw new RuntimeException('Arhiva conține o legătură simbolică (' . $name . '). Pachetul a fost respins.');
            }
            if (str_ends_with($name, '/')) {
                continue;
            }
            if ($name !== 'manifest.json' && $name !== 'manifest.sig' && !str_starts_with($name, 'files/')) {
                throw new RuntimeException('Arhiva conține un fișier neașteptat: ' . $name);
            }
            if (str_starts_with($name, 'files/') && !self::pathAllowed(substr($name, 6))) {
                throw new RuntimeException('Arhiva conține o cale nepermisă: ' . $name);
            }
        }
        if ($total > self::MAX_TOTAL_BYTES) {
            throw new RuntimeException('Conținutul dezarhivat ar depăși limita permisă.');
        }
        // 2. Semnătura, înainte de a interpreta manifestul.
        $raw = $z->getFromName('manifest.json');
        $sig = base64_decode(trim((string) $z->getFromName('manifest.sig')), true);
        if ($raw === false || $sig === false || strlen($sig) !== SODIUM_CRYPTO_SIGN_BYTES) {
            throw new RuntimeException('Pachetul nu este semnat (lipsește manifest.json sau manifest.sig).');
        }
        if (!sodium_crypto_sign_verify_detached($sig, $raw, $publicKey)) {
            throw new RuntimeException('Semnătura pachetului nu este validă. Pachetul nu provine de la dezvoltator sau a fost modificat.');
        }
        $m = json_decode($raw, true);
        if (!is_array($m) || ($m['format'] ?? null) !== 1 || !is_string($m['version'] ?? null) || !is_array($m['files'] ?? null)) {
            throw new RuntimeException('Manifestul pachetului are un format necunoscut.');
        }
        // 3. Versiuni
        if (!preg_match('~^\d+\.\d+\.\d+$~', $m['version'])) {
            throw new RuntimeException('Versiune invalidă în manifest.');
        }
        if (version_compare($m['version'], $current, '<=')) {
            throw new RuntimeException('Pachetul conține versiunea ' . $m['version'] . ', iar site-ul are deja versiunea ' . $current . '. Se acceptă doar versiuni mai noi.');
        }
        $min = (string) ($m['min_version'] ?? '0.0.0');
        if (version_compare($current, $min, '<')) {
            throw new RuntimeException('Pachetul necesită cel puțin versiunea ' . $min . ' (site-ul are ' . $current . '). Aplică întâi actualizările intermediare.');
        }
        // 4. Fișiere: cale permisă, prezente în arhivă, sumă de control corectă.
        $seen = [];
        foreach ($m['files'] as $f) {
            $rel = (string) ($f['path'] ?? '');
            if (!self::pathAllowed($rel) || isset($seen[$rel])) {
                throw new RuntimeException('Manifestul conține o cale nepermisă: ' . $rel);
            }
            $seen[$rel] = true;
            $data = $z->getFromName('files/' . $rel);
            if ($data === false) {
                throw new RuntimeException('Lipsește din arhivă fișierul ' . $rel);
            }
            if (!hash_equals((string) ($f['sha256'] ?? ''), hash('sha256', $data))) {
                throw new RuntimeException('Fișierul ' . $rel . ' nu corespunde sumei de control. Pachetul a fost modificat.');
            }
        }
        foreach ((array) ($m['delete'] ?? []) as $rel) {
            if (!self::pathAllowed((string) $rel) || isset($seen[$rel])) {
                throw new RuntimeException('Manifestul cere ștergerea unei căi nepermise: ' . $rel);
            }
        }
        foreach ((array) ($m['migrations'] ?? []) as $id) {
            if (!preg_match('~^\d{4}_[a-z0-9_]+$~', (string) $id) || !isset($seen['app/migrations/' . $id . '.php'])) {
                throw new RuntimeException('Migrație declarată greșit: ' . $id);
            }
        }
        // Fișiere din arhivă nedeclarate în manifest = pachet alterat.
        for ($i = 0; $i < $z->numFiles; $i++) {
            $name = (string) $z->getNameIndex($i);
            if (str_starts_with($name, 'files/') && !str_ends_with($name, '/') && !isset($seen[substr($name, 6)])) {
                throw new RuntimeException('Arhiva conține un fișier nedeclarat în manifest: ' . $name);
            }
        }
        $this->manifest = $m;
    }

    /** Extrage fișierele declarate în directorul de pregătire (verificând din nou suma fiecăruia). */
    public function stage(string $dir): void
    {
        Restorer::rrmdir($dir);
        if (!@mkdir($dir . '/files', 0750, true)) {
            throw new RuntimeException('Nu pot crea directorul de pregătire.');
        }
        foreach ($this->manifest['files'] as $f) {
            $data = $this->zip->getFromName('files/' . $f['path']);
            if ($data === false || !hash_equals($f['sha256'], hash('sha256', $data))) {
                throw new RuntimeException('Fișierul ' . $f['path'] . ' s-a modificat în timpul pregătirii.');
            }
            $dest = $dir . '/files/' . $f['path'];
            if (!is_dir(dirname($dest))) {
                mkdir(dirname($dest), 0750, true);
            }
            file_put_contents($dest, $data);
        }
        file_put_contents($dir . '/manifest.json', json_encode($this->manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public function summary(): array
    {
        $m = $this->manifest;
        return [
            'version' => $m['version'], 'min_version' => $m['min_version'] ?? '', 'created_at' => $m['created_at'] ?? '',
            'changelog' => (array) ($m['changelog'] ?? []), 'files' => count($m['files']), 'delete' => count((array) ($m['delete'] ?? [])),
            'migrations' => (array) ($m['migrations'] ?? []), 'sha256' => hash_file('sha256', $this->zipPath),
        ];
    }

    public function close(): void
    {
        $this->zip->close();
    }
}
