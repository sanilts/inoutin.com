<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Wikimedia Commons photos: licence and author lookup (for the credit line) and a local
 * thumbnail cache, so visitors' browsers load photos from inoutin.com, not from a third party.
 */
final class Commons
{
    private const API = 'https://commons.wikimedia.org/w/api.php';
    public const THUMB_WIDTH = 720;
    /** wide banners and the photo viewer use a bigger copy (file name ends -l.jpg) */
    public const LARGE_WIDTH = 1600;

    /**
     * @param string[] $files Commons file names (without "File:")
     * @return array<string, array{author:?string, license:?string, license_url:?string}>
     */
    public static function credits(array $files): array
    {
        $out = [];
        foreach (array_chunk(array_values(array_unique($files)), 50) as $chunk) {
            $titles = implode('|', array_map(static fn($f) => 'File:' . $f, $chunk));
            $fixture = getenv('IMPORT_FIXTURES') ? getenv('IMPORT_FIXTURES') . '/commons.json' : null;
            $data = $fixture ? json_decode((string) @file_get_contents($fixture), true) : Http::json(self::API . '?' . http_build_query([
                'action' => 'query', 'format' => 'json', 'formatversion' => 2,
                'prop' => 'imageinfo', 'iiprop' => 'extmetadata',
                'iiextmetadatafilter' => 'Artist|LicenseShortName|LicenseUrl',
                'titles' => $titles,
            ]));
            foreach ($data['query']['pages'] ?? [] as $page) {
                $name = preg_replace('/^File:/', '', (string) ($page['title'] ?? ''));
                $meta = $page['imageinfo'][0]['extmetadata'] ?? [];
                $out[$name] = [
                    'author'      => self::clean($meta['Artist']['value'] ?? null, 255),
                    'license'     => self::clean($meta['LicenseShortName']['value'] ?? null, 80),
                    'license_url' => self::clean($meta['LicenseUrl']['value'] ?? null, 255),
                ];
            }
            if (!$fixture) {
                usleep(300000);
            }
        }
        return $out;
    }

    /** Commons file page (for the credit link) */
    public static function pageUrl(string $file): string
    {
        return 'https://commons.wikimedia.org/wiki/File:' . rawurlencode(str_replace(' ', '_', $file));
    }

    /** Path of the cached JPEG for a photo ($kind 'd' destination, 'a' attraction), fetching and resizing it on first use */
    public static function cachedThumb(int $id, string $file, string $kind = 'd', bool $large = false): ?string
    {
        $dir = STORAGE_PATH . '/media/' . (in_array($kind, ['a', 'r'], true) ? $kind : 'd');
        $path = $large ? "{$dir}/{$id}-l.jpg" : "{$dir}/{$id}.jpg";
        if (is_file($path) && filesize($path) > 0) {
            return $path;
        }
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }
        $none = "{$dir}/{$id}-l.none";
        if ($large && is_file($none) && filemtime($none) > time() - 604800) {
            return null; // tried within the last week: no big copy
        }
        // Wikimedia's standard thumbnail widths: 960 for cards, 1920 for wide banners
        $url = 'https://commons.wikimedia.org/wiki/Special:FilePath/' . rawurlencode(str_replace(' ', '_', $file)) . '?width=' . ($large ? 1920 : 960);
        [$code, $bytes] = Http::get($url, ['Accept: image/*'], $large ? 40 : 25);
        if ($large && ($code !== 200 || strlen($bytes) > 15000000)) {
            @touch($none);
            return null; // no big copy (or only a huge original): the normal size will do
        }
        if ($code !== 200 || $bytes === '') {
            error_log("commons thumb {$kind}{$id} failed: HTTP {$code}");
            return null;
        }
        $img = @imagecreatefromstring($bytes);
        if ($img === false) {
            return null;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $nw = min($large ? self::LARGE_WIDTH : self::THUMB_WIDTH, $w);
        $nh = (int) round($h * $nw / max(1, $w));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imageinterlace($dst, true);
        $tmp = $path . '.tmp';
        imagejpeg($dst, $tmp, $large ? 74 : 78);
        imagedestroy($img);
        imagedestroy($dst);
        rename($tmp, $path);
        return $path;
    }

    /**
     * Send a cached photo: size 's' (360px, for small thumbnails), 'l' (1600px banners) or the normal 720px copy,
     * as WebP when the browser accepts it (about a third smaller), else JPEG. Copies are made once and kept.
     */
    public static function serve(int $id, string $file, string $kind): void
    {
        $size = (string) ($_GET['s'] ?? '');
        $path = ($size === 'l' ? self::cachedThumb($id, $file, $kind, true) : null) ?? self::cachedThumb($id, $file, $kind);
        if (!$path) {
            http_response_code(404);
            header('Cache-Control: public, max-age=3600');
            return;
        }
        if ($size === 's') {
            $path = self::derived($path, substr($path, 0, -4) . '-s.jpg', 360) ?? $path;
        }
        self::serveFile($path);
    }

    /** Send a JPEG from our storage, as WebP when the browser accepts it, with long caching */
    public static function serveFile(string $path): void
    {
        $type = 'image/jpeg';
        if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'image/webp') && function_exists('imagewebp')) {
            $webp = self::derived($path, substr($path, 0, -4) . '.webp', null);
            if ($webp) {
                $path = $webp;
                $type = 'image/webp';
            }
        }
        $etag = '"' . dechex((int) filemtime($path)) . '-' . dechex((int) filesize($path)) . '"';
        header('Content-Type: ' . $type);
        header('Cache-Control: public, max-age=2592000');
        header('Vary: Accept');
        header('ETag: ' . $etag);
        if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            http_response_code(304);
            return;
        }
        header('Content-Length: ' . filesize($path));
        readfile($path);
    }

    /** A smaller JPEG ($width) or a WebP copy ($width null, ending .webp) of a cached photo, made once */
    public static function derived(string $src, string $dest, ?int $width): ?string
    {
        if (is_file($dest) && filesize($dest) > 0 && filemtime($dest) >= filemtime($src)) {
            return $dest;
        }
        $img = @imagecreatefromjpeg($src);
        if ($img === false) {
            return null;
        }
        if ($width !== null && imagesx($img) > $width) {
            $h = (int) round(imagesy($img) * $width / imagesx($img));
            $small = imagecreatetruecolor($width, $h);
            imagecopyresampled($small, $img, 0, 0, 0, 0, $width, $h, imagesx($img), imagesy($img));
            imagedestroy($img);
            $img = $small;
        }
        $tmp = $dest . '.' . getmypid() . '.tmp';
        $ok = str_ends_with($dest, '.webp') ? @imagewebp($img, $tmp, 74) : (imageinterlace($img, true) !== null && @imagejpeg($img, $tmp, 78));
        imagedestroy($img);
        if (!$ok || !is_file($tmp) || filesize($tmp) === 0) {
            @unlink($tmp);
            return null;
        }
        rename($tmp, $dest);
        return $dest;
    }

    private static function clean(?string $html, int $max): ?string
    {
        if ($html === null) {
            return null;
        }
        $t = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        return $t === '' ? null : mb_substr($t, 0, $max);
    }
}
