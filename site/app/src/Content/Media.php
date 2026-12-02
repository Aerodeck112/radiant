<?php
declare(strict_types=1);

namespace Radiant\Content;

use Radiant\App;
use Radiant\Audit;
use Radiant\Security\Auth;
use Radiant\Security\SvgSanitizer;
use RuntimeException;

/**
 * Încărcare imagini: verifică tipul real (finfo + getimagesize), dimensiunea, re-encodează rasterul cu GD
 * (elimină metadate și conținut ascuns), generează variante redimensionate și nume aleatoare.
 * Directorul uploads are .htaccess care interzice executarea scripturilor.
 */
final class Media
{
    public const MAX_BYTES = 8 * 1024 * 1024;
    public const MAX_PIXELS = 40000000;
    public const WIDTHS = [480, 960, 1600];
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/svg+xml' => 'svg'];

    private static array $cache = [];

    public static function find(int $id): ?array
    {
        if (!array_key_exists($id, self::$cache)) {
            self::$cache[$id] = App::instance()->db()->one('SELECT * FROM {p}media WHERE id = :id', ['id' => $id]);
        }
        return self::$cache[$id];
    }

    public static function url(array $m, int $width = 0, bool $absolute = false): string
    {
        $file = $m['file'];
        if ($width > 0) {
            $variants = json_dec($m['variants'], []);
            $best = null;
            foreach ($variants as $w => $f) {
                if ((int) $w >= $width && ($best === null || (int) $w < $best[0])) {
                    $best = [(int) $w, $f];
                }
            }
            if ($best) {
                $file = $best[1];
            } elseif ($variants) {
                $file = end($variants);
            }
        }
        return url('/uploads/' . $file, $absolute);
    }

    public static function srcset(array $m): string
    {
        $parts = [];
        foreach (json_dec($m['variants'], []) as $w => $f) {
            $parts[] = url('/uploads/' . $f) . ' ' . (int) $w . 'w';
        }
        return implode(', ', $parts);
    }

    /** @param array $file intrare din $_FILES */
    public static function upload(array $file, string $alt = '', bool $allowSvg = false): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
            throw new RuntimeException('Fișierul nu a fost primit. Încearcă din nou.');
        }
        $size = (int) filesize($file['tmp_name']);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new RuntimeException('Fișierul depășește limita de 8 MB.');
        }
        return self::store($file['tmp_name'], (string) ($file['name'] ?? 'imagine'), $alt, $allowSvg);
    }

    public static function store(string $tmp, string $originalName, string $alt = '', bool $allowSvg = false): array
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
        if ($mime === 'text/xml' || $mime === 'text/plain' || $mime === 'application/xml') {
            $head = (string) file_get_contents($tmp, false, null, 0, 2048);
            if (stripos($head, '<svg') !== false) {
                $mime = 'image/svg+xml';
            }
        }
        if (!isset(self::TYPES[$mime]) || ($mime === 'image/svg+xml' && !$allowSvg)) {
            throw new RuntimeException('Tip de fișier neacceptat. Folosește JPG, PNG sau WebP' . ($allowSvg ? ' (SVG doar pentru logo)' : '') . '.');
        }
        $dirRel = gmdate('Y/m');
        $dir = RADIANT_ROOT . '/uploads/' . $dirRel;
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            throw new RuntimeException('Directorul de încărcare nu poate fi creat.');
        }
        $name = bin2hex(random_bytes(10));
        $variants = [];
        if ($mime === 'image/svg+xml') {
            $clean = SvgSanitizer::clean((string) file_get_contents($tmp));
            if ($clean === null) {
                throw new RuntimeException('Fișierul SVG nu este valid sau conține elemente nepermise.');
            }
            $rel = $dirRel . '/' . $name . '.svg';
            file_put_contents(RADIANT_ROOT . '/uploads/' . $rel, $clean);
            $w = $h = null;
        } else {
            $info = @getimagesize($tmp);
            if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > self::MAX_PIXELS) {
                throw new RuntimeException('Imaginea nu poate fi citită sau are dimensiuni prea mari.');
            }
            if (image_type_to_mime_type($info[2]) !== $mime) {
                throw new RuntimeException('Conținutul fișierului nu corespunde tipului declarat.');
            }
            [$w, $h] = $info;
            $src = match ($mime) {
                'image/jpeg' => @imagecreatefromjpeg($tmp),
                'image/png' => @imagecreatefrompng($tmp),
                'image/webp' => @imagecreatefromwebp($tmp),
            };
            if (!$src) {
                throw new RuntimeException('Imaginea nu poate fi procesată.');
            }
            $ext = self::TYPES[$mime];
            $rel = $dirRel . '/' . $name . '.' . $ext;
            self::save($src, RADIANT_ROOT . '/uploads/' . $rel, $mime);
            $webp = function_exists('imagewebp');
            foreach (self::WIDTHS as $vw) {
                if ($vw >= $w) {
                    continue;
                }
                $vh = (int) round($h * $vw / $w);
                $dst = imagecreatetruecolor($vw, $vh);
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $vw, $vh, $w, $h);
                $vrel = $dirRel . '/' . $name . '-' . $vw . '.' . ($webp ? 'webp' : $ext);
                self::save($dst, RADIANT_ROOT . '/uploads/' . $vrel, $webp ? 'image/webp' : $mime);
                imagedestroy($dst);
                $variants[$vw] = $vrel;
            }
            $variants[$w] = $rel;
            imagedestroy($src);
        }
        $id = App::instance()->db()->insert('media', [
            'file' => $rel, 'original_name' => mb_substr(basename($originalName), 0, 190), 'mime' => $mime,
            'size' => (int) filesize(RADIANT_ROOT . '/uploads/' . $rel), 'width' => $w, 'height' => $h,
            'variants' => $variants ? json_enc($variants) : null, 'alt' => mb_substr(ro_norm(trim($alt)), 0, 255),
            'created_by' => Auth::id(), 'created_at' => now_utc(),
        ]);
        Audit::log('media.upload', 'media', (string) $id, ['mime' => $mime]);
        return self::find($id) ?? [];
    }

    private static function save(\GdImage $img, string $path, string $mime): void
    {
        $ok = match ($mime) {
            'image/jpeg' => imagejpeg($img, $path, 84),
            'image/png' => (static function () use ($img, $path) {
                imagesavealpha($img, true);
                return imagepng($img, $path, 7);
            })(),
            'image/webp' => imagewebp($img, $path, 82),
        };
        if (!$ok) {
            throw new RuntimeException('Imaginea nu a putut fi salvată.');
        }
        @chmod($path, 0644);
    }

    public static function delete(int $id): void
    {
        $m = self::find($id);
        if (!$m) {
            return;
        }
        $files = array_unique(array_merge([$m['file']], array_values(json_dec($m['variants'], []))));
        foreach ($files as $f) {
            $p = realpath(RADIANT_ROOT . '/uploads/' . $f);
            if ($p && str_starts_with($p, realpath(RADIANT_ROOT . '/uploads') . DIRECTORY_SEPARATOR)) {
                @unlink($p);
            }
        }
        App::instance()->db()->delete('media', 'id = :id', ['id' => $id]);
        unset(self::$cache[$id]);
        Audit::log('media.delete', 'media', (string) $id);
    }
}
