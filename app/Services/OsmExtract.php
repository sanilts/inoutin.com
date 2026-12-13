<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Restaurants and cafes for a whole country from a Geofabrik OpenStreetMap extract (data ODbL, "© OpenStreetMap contributors").
 * The country file is downloaded once, filtered with osmium (apt install osmium-tool) down to restaurants and cafes,
 * then deleted; only the small filtered file is kept (storage/osm/) and reused for 25 days.
 * Much faster and kinder than one Overpass query per destination.
 */
final class OsmExtract
{
    public const INDEX_URL = 'https://download.geofabrik.de/index-v1-nogeom.json';
    /** Country files bigger than this are taken region by region when Geofabrik has regions (Germany by state, for example):
     *  smaller files download more reliably and osmium needs far less memory for them */
    private const MAX_BYTES = 1_000_000_000;
    private const KEEP_DAYS = 25;
    /** Only the tags Overpass::row() reads are kept in memory */
    private const TAGS = '/^(name|name:en|amenity|cuisine|addr:(housenumber|street|suburb|city|postcode)|phone|contact:phone|website|contact:website|opening_hours|reservation|outdoor_seating|wheelchair|wikidata|brand|brand:wikidata|wikimedia_commons|disused:amenity|diet:\w+)$/';
    private const CELL = 0.1; // degrees per grid cell for the nearby lookup

    public static function available(): bool
    {
        return trim((string) shell_exec('command -v osmium 2>/dev/null')) !== '';
    }

    /**
     * All named restaurants and cafes in a country, straight into a compact grid for near():
     * each place is kept as a short JSON string (a few hundred bytes), so even big countries fit in a small server's memory.
     * Regions already filtered in the last KEEP_DAYS are reused, so an interrupted country resumes where it stopped.
     * @param callable(string):void $log
     * @return ?array [grid, count], or null when part of the country could not be had (then nothing is changed)
     */
    public static function countryGrid(string $iso2, callable $log): ?array
    {
        $urls = self::sources(strtoupper($iso2), $log);
        if (!$urls) {
            $log("  no OpenStreetMap download found for {$iso2}");
            return null;
        }
        $files = [];
        foreach ($urls as $slug => $url) {
            $file = self::filtered($slug, $url, $log);
            if ($file === null) {
                $ok = false; // keep going: the regions that did work are saved for the next run
                continue;
            }
            $files[] = $file;
        }
        if (isset($ok)) {
            return null; // all or nothing for a country
        }
        $grid = [];
        $seen = [];
        foreach ($files as $file) {
            foreach (self::read($file) as $k => $el) {
                if (isset($seen[$k])) {
                    continue; // on the border of two regions
                }
                $seen[$k] = true;
                $t = $el['tags'];
                $flags = (isset($t['website'], $t['opening_hours']) ? 1 : 0) | (isset($t['wikidata']) ? 2 : 0);
                $grid[(int) floor($el['lat'] / self::CELL) . ':' . (int) floor($el['lon'] / self::CELL)][] =
                    [$el['lat'], $el['lon'], $flags, json_encode($el, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
            }
        }
        return [$grid, count($seen)];
    }

    /**
     * The same three rings as the Overpass query: every named place within $metres, well-documented ones
     * (website and opening hours) within 2.5 times that, and ones with a Wikidata entry within 4 times that.
     */
    public static function near(array $grid, float $lat, float $lon, int $metres): array
    {
        $deg = static fn(int $m): array => [$m / 111320, $m / (111320 * max(0.2, cos(deg2rad($lat))))];
        $rings = [[$deg($metres), null], [$deg((int) ($metres * 2.5)), 'doc'], [$deg($metres * 4), 'wiki']];
        [$maxLat, $maxLon] = $rings[2][0];
        $out = [];
        for ($a = (int) floor(($lat - $maxLat) / self::CELL); $a <= (int) floor(($lat + $maxLat) / self::CELL); $a++) {
            for ($b = (int) floor(($lon - $maxLon) / self::CELL); $b <= (int) floor(($lon + $maxLon) / self::CELL); $b++) {
                foreach ($grid["{$a}:{$b}"] ?? [] as [$eLat, $eLon, $flags, $json]) {
                    $dLat = abs($eLat - $lat);
                    $dLon = abs($eLon - $lon);
                    foreach ($rings as [[$rLat, $rLon], $need]) {
                        if ($dLat > $rLat || $dLon > $rLon) {
                            continue;
                        }
                        if ($need === null || ($need === 'doc' && ($flags & 1)) || ($need === 'wiki' && ($flags & 2))) {
                            $out[] = json_decode($json, true);
                            break;
                        }
                    }
                }
            }
        }
        return $out;
    }

    /** slug => download address of the country file, or of its regions when the country file is very big */
    private static function sources(string $iso2, callable $log): array
    {
        $feats = self::index();
        $cands = array_values(array_filter($feats, static fn($f) => in_array($iso2, (array) ($f['properties']['iso3166-1:alpha2'] ?? []), true)
            && !empty($f['properties']['urls']['pbf'])));
        if (!$cands) {
            return [];
        }
        $ids = array_column(array_column($cands, 'properties'), 'id');
        // the country itself rather than a group of countries or one of its own regions
        usort($cands, static fn($x, $y) => [count((array) $x['properties']['iso3166-1:alpha2']), in_array($x['properties']['parent'] ?? '', $ids, true)]
            <=> [count((array) $y['properties']['iso3166-1:alpha2']), in_array($y['properties']['parent'] ?? '', $ids, true)]);
        $top = $cands[0]['properties'];
        $size = self::size((string) $top['urls']['pbf']);
        if ($size > self::MAX_BYTES) {
            $kids = array_values(array_filter($feats, static fn($f) => ($f['properties']['parent'] ?? '') === $top['id'] && !empty($f['properties']['urls']['pbf'])));
            if ($kids) {
                $log(sprintf('  %s is %.1f GB, so it is taken in %d regions', $top['name'] ?? $iso2, $size / 1e9, count($kids)));
                $out = [];
                foreach ($kids as $k) {
                    $out[self::slug($k['properties']['id'])] = $k['properties']['urls']['pbf'];
                }
                return $out;
            }
        }
        return [self::slug($top['id']) => $top['urls']['pbf']];
    }

    /** Geofabrik's list of downloads, kept a week */
    private static function index(): array
    {
        if ($dir = getenv('IMPORT_FIXTURES')) {
            return json_decode((string) @file_get_contents("{$dir}/geofabrik-index.json"), true)['features'] ?? [];
        }
        $file = self::dir() . '/geofabrik-index.json';
        if (!is_file($file) || filemtime($file) < time() - 7 * 86400) {
            [$code, $body] = Http::get(self::INDEX_URL, ['Accept: application/json'], 60);
            if ($code === 200 && is_array(json_decode($body, true))) {
                file_put_contents($file, $body);
            }
        }
        return json_decode((string) @file_get_contents($file), true)['features'] ?? [];
    }

    /** The filtered restaurants-and-cafes file for one download, made when missing or older than KEEP_DAYS */
    private static function filtered(string $slug, string $url, callable $log): ?string
    {
        $dir = self::dir();
        $out = "{$dir}/{$slug}-eat.geojsonseq";
        if (is_file($out) && filemtime($out) > time() - self::KEEP_DAYS * 86400) {
            return $out;
        }
        $pbf = "{$dir}/{$slug}.osm.pbf";
        $eat = "{$dir}/{$slug}-eat.osm.pbf";
        $t = microtime(true);
        $log("  downloading {$slug} from Geofabrik...");
        if (!self::download($url, $pbf)) {
            $log("  {$slug}: download failed, will try again next run");
            return null;
        }
        $log(sprintf('  %s: %.0f MB in %.0f s, filtering...', $slug, filesize($pbf) / 1e6, microtime(true) - $t));
        $ok = self::run(['osmium', 'tags-filter', $pbf, 'nwr/amenity=restaurant,cafe', '-o', $eat, '--overwrite'])
           && self::run(['osmium', 'export', $eat, '-f', 'geojsonseq', '-a', 'type,id', '--geometry-types=point,polygon', '-o', "{$out}.tmp", '--overwrite']);
        @unlink($pbf);
        @unlink($eat);
        if (!$ok || !is_file("{$out}.tmp")) {
            @unlink("{$out}.tmp");
            $log("  {$slug}: osmium could not read the file, will try again next run");
            return null;
        }
        rename("{$out}.tmp", $out);
        return $out;
    }

    /** Elements from a filtered file, keyed by type and id (an area also comes as its outline: one entry each) */
    private static function read(string $file): \Generator
    {
        $fh = fopen($file, 'r');
        while ($fh && ($line = fgets($fh)) !== false) {
            $f = json_decode(ltrim($line, "\x1E \t"), true);
            $p = $f['properties'] ?? null;
            $c = self::centre($f['geometry'] ?? []);
            if (!$p || $c === null || !isset($p['@type'], $p['@id']) || (!isset($p['name']) && !isset($p['name:en']))) {
                continue;
            }
            $tags = [];
            foreach ($p as $k => $v) {
                if (is_string($v) && preg_match(self::TAGS, (string) $k)) {
                    $tags[$k] = $v;
                }
            }
            yield $p['@type'] . $p['@id'] => ['type' => $p['@type'], 'id' => (int) $p['@id'], 'lat' => $c[0], 'lon' => $c[1], 'tags' => $tags];
        }
        if ($fh) {
            fclose($fh);
        }
    }

    /** [lat, lon] of a point, or the middle of an area's outline */
    private static function centre(array $g): ?array
    {
        $type = $g['type'] ?? '';
        $c = $g['coordinates'] ?? null;
        if ($type === 'Point' && is_array($c) && count($c) >= 2) {
            return [round((float) $c[1], 6), round((float) $c[0], 6)];
        }
        $ring = match ($type) {
            'Polygon'      => $c[0] ?? null,
            'MultiPolygon' => $c[0][0] ?? null,
            default        => null,
        };
        if (!is_array($ring) || count($ring) < 3) {
            return null;
        }
        array_pop($ring); // the last point repeats the first
        $lat = $lon = 0.0;
        foreach ($ring as $pt) {
            $lon += (float) $pt[0];
            $lat += (float) $pt[1];
        }
        return [round($lat / count($ring), 6), round($lon / count($ring), 6)];
    }

    private static function download(string $url, string $to): bool
    {
        $tmp = "{$to}.part";
        $fh = fopen($tmp, 'wb');
        if (!$fh) {
            return false;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FILE           => $fh,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 4,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT        => 4 * 3600,
            CURLOPT_USERAGENT      => Http::UA,
            CURLOPT_FAILONERROR    => true,
        ] + (getenv('IMPORT_FIXTURES') ? [] : [CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS]));
        $ok = curl_exec($ch) !== false;
        curl_close($ch);
        fclose($fh);
        if (!$ok || filesize($tmp) < 100) {
            @unlink($tmp);
            return false;
        }
        return rename($tmp, $to);
    }

    private static function size(string $url): int
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_NOBODY => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_USERAGENT => Http::UA]);
        curl_exec($ch);
        $n = (int) curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
        curl_close($ch);
        return max(0, $n);
    }

    /** Run a command (arguments escaped) gently: one worker thread and low priority, so a small server keeps serving pages */
    private static function run(array $cmd): bool
    {
        exec('OSMIUM_POOL_THREADS=1 nice -n 10 ' . implode(' ', array_map('escapeshellarg', $cmd)) . ' 2>&1', $out, $code);
        if ($code !== 0) {
            fwrite(STDERR, '  ' . implode(' ', array_slice($out, -3)) . "\n");
        }
        return $code === 0;
    }

    private static function dir(): string
    {
        $d = STORAGE_PATH . '/osm';
        if (!is_dir($d)) {
            @mkdir($d, 0775, true);
        }
        return $d;
    }

    private static function slug(string $id): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($id)), '-') ?: 'extract';
    }
}
