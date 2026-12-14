<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\DB;

/** Restaurants and cafes (from OpenStreetMap) and the table-booking partners that can take a booking for them */
final class Restaurants
{
    public const PER_PAGE = 36;
    public const DIETS = ['vegetarian' => 'Vegetarian', 'vegan' => 'Vegan', 'halal' => 'Halal', 'kosher' => 'Kosher', 'gluten_free' => 'Gluten-free'];

    /** A photo is only shown once its author and licence are known */
    private const COLS = 'r.id, r.name, r.slug, r.kind, r.cuisine, r.diet, r.address, r.description, r.reservation, r.outdoor_seating, r.rank_in_dest,
                          r.rating_avg, r.rating_count, r.distance_km, r.sitelinks, IF(r.image_license IS NULL, NULL, r.image_file) AS image_file';

    /**
     * Restaurants filed under a destination, best first.
     * @param array{cuisine?:?string, diet?:?string, kind?:?string} $f
     * @return array{0: array, 1: int} [rows, total]
     */
    public static function list(int $destId, array $f = [], int $page = 1, ?int $limit = null): array
    {
        $where = 'r.destination_id = ?';
        $args = [$destId];
        if (!empty($f['cuisine'])) {
            $where .= " AND CONCAT(';', r.cuisine, ';') LIKE ?";
            $args[] = '%;' . addcslashes($f['cuisine'], '%_\\') . ';%';
        }
        if (!empty($f['diet']) && isset(self::DIETS[$f['diet']])) {
            $where .= ' AND FIND_IN_SET(?, r.diet)';
            $args[] = $f['diet'];
        }
        if (!empty($f['kind']) && in_array($f['kind'], ['restaurant', 'cafe'], true)) {
            $where .= ' AND r.kind = ?';
            $args[] = $f['kind'];
        }
        $total = (int) DB::run("SELECT COUNT(*) FROM restaurants r WHERE {$where}", $args)->fetchColumn();
        $limit ??= self::PER_PAGE;
        $rows = DB::run('SELECT ' . self::COLS . " FROM restaurants r WHERE {$where} ORDER BY r.rank_in_dest, r.id LIMIT " . (int) $limit
            . ' OFFSET ' . max(0, ($page - 1) * $limit), $args)->fetchAll();
        return [$rows, $total];
    }

    /**
     * Restaurants for a destination page: its own, or for a region, park or sight with none filed under it
     * (Goa the state, a national park), the best ones in the towns around it.
     * @return array{0: array, 1: int, 2: bool} [rows, total, borrowed from around]
     */
    public static function forDest(array $d, array $f = [], int $page = 1, ?int $limit = null): array
    {
        if ((int) ($d['rest_count'] ?? 0) > 0 || !is_numeric($d['lat'] ?? null) || !is_numeric($d['lon'] ?? null)) {
            [$rows, $total] = self::list((int) $d['id'], $f, $page, $limit);
            return [$rows, $total, false];
        }
        $km = ($d['category'] ?? '') === 'regions' ? 60 : 15;
        [$rows, $total] = self::near((float) $d['lat'], (float) $d['lon'], $km, $f, $page, $limit);
        return [$rows, $total, $total > 0];
    }

    /** Restaurants within $km of a point, the best of each town first */
    public static function near(float $lat, float $lon, int $km, array $f = [], int $page = 1, ?int $limit = null): array
    {
        $dLat = $km / 111;
        $dLon = $km / max(10, 111 * cos(deg2rad($lat)));
        $where = 'r.lat BETWEEN ? AND ? AND r.lon BETWEEN ? AND ? AND r.destination_id IS NOT NULL';
        $args = [$lat - $dLat, $lat + $dLat, $lon - $dLon, $lon + $dLon];
        if (!empty($f['kind']) && in_array($f['kind'], ['restaurant', 'cafe'], true)) {
            $where .= ' AND r.kind = ?';
            $args[] = $f['kind'];
        }
        $total = min(300, (int) DB::run("SELECT COUNT(*) FROM restaurants r WHERE {$where}", $args)->fetchColumn());
        $limit ??= self::PER_PAGE;
        $offset = max(0, ($page - 1) * $limit);
        if ($offset >= $total) {
            return [[], $total];
        }
        $rows = DB::run('SELECT ' . self::COLS . ", d.name AS town FROM restaurants r LEFT JOIN destinations d ON d.id = r.destination_id WHERE {$where}
                         ORDER BY r.rank_in_dest, r.sitelinks DESC, r.id LIMIT " . (int) $limit . ' OFFSET ' . $offset, $args)->fetchAll();
        return [$rows, $total];
    }

    /** The most common cuisines here, for the filter chips: cuisine => count */
    public static function cuisines(int $destId, int $max = 12): array
    {
        $n = [];
        foreach (DB::run('SELECT cuisine FROM restaurants WHERE destination_id = ? AND cuisine IS NOT NULL', [$destId])->fetchAll(\PDO::FETCH_COLUMN) as $c) {
            foreach (array_unique(array_filter(array_map('trim', explode(';', (string) $c)))) as $one) {
                $n[$one] = ($n[$one] ?? 0) + 1;
            }
        }
        arsort($n);
        return array_slice(array_filter($n, static fn($v) => $v >= 2), 0, $max, true);
    }

    /** Diet labels that at least one restaurant here has: key => count */
    public static function diets(int $destId): array
    {
        $out = [];
        foreach (self::DIETS as $k => $label) {
            $c = (int) DB::run('SELECT COUNT(*) FROM restaurants WHERE destination_id = ? AND FIND_IN_SET(?, diet)', [$destId, $k])->fetchColumn();
            if ($c > 0) {
                $out[$k] = $c;
            }
        }
        return $out;
    }

    public static function find(int $countryId, string $slug): ?array
    {
        $r = DB::run('SELECT r.*, d.name AS dest_name, d.slug AS dest_slug, d.id AS dest_id FROM restaurants r
                      LEFT JOIN destinations d ON d.id = r.destination_id WHERE r.country_id = ? AND r.slug = ?', [$countryId, $slug])->fetch();
        if ($r && $r['image_license'] === null) {
            $r['image_file'] = null;
        }
        return $r ?: null;
    }

    public static function byId(int $id): ?array
    {
        $r = DB::run('SELECT id, image_file, image_license FROM restaurants WHERE id = ?', [$id])->fetch();
        if ($r && $r['image_license'] === null) {
            $r['image_file'] = null;
        }
        return $r ?: null;
    }

    /** Other restaurants within $km, closest first */
    public static function nearby(array $r, int $limit = 6, float $km = 3): array
    {
        return DB::run(
            'SELECT * FROM (
               SELECT ' . self::COLS . ',
                 6371 * 2 * ASIN(SQRT(POWER(SIN(RADIANS(r.lat - ?) / 2), 2) + COS(RADIANS(?)) * COS(RADIANS(r.lat)) * POWER(SIN(RADIANS(r.lon - ?) / 2), 2))) AS away_km
               FROM restaurants r WHERE r.country_id = ? AND r.id <> ? AND r.lat BETWEEN ? AND ? AND r.lon BETWEEN ? AND ?
             ) t WHERE away_km <= ? ORDER BY rank_in_dest, away_km LIMIT ' . (int) $limit,
            [$r['lat'], $r['lat'], $r['lon'], $r['country_id'], $r['id'], $r['lat'] - 0.05, $r['lat'] + 0.05, $r['lon'] - 0.08, $r['lon'] + 0.08, $km]
        )->fetchAll();
    }

    /** Table-booking partners that are switched on and know this restaurant: [partner row + ref] */
    public static function bookers(int $restaurantId): array
    {
        $rows = DB::run("SELECT p.*, x.ref FROM restaurant_partner_refs x JOIN partners p ON p.id = x.partner_id
                         WHERE x.restaurant_id = ? AND p.kind = 'dining' AND p.enabled = 1 ORDER BY p.sort, p.name", [$restaurantId])->fetchAll();
        return array_values(array_filter($rows, [Partners::class, 'ready']));
    }

    public static function ref(int $restaurantId, int $partnerId): ?string
    {
        $v = DB::run('SELECT ref FROM restaurant_partner_refs WHERE restaurant_id = ? AND partner_id = ?', [$restaurantId, $partnerId])->fetchColumn();
        return $v === false ? null : (string) $v;
    }

    /** "indian;regional" as "Indian, Regional" */
    public static function cuisineLabel(?string $c, int $max = 3): string
    {
        if (!$c) {
            return '';
        }
        $parts = array_slice(array_unique(array_filter(array_map('trim', explode(';', $c)))), 0, $max);
        return implode(', ', array_map(static fn($p) => ucfirst(str_replace('_', ' ', $p)), $parts));
    }

    public static function dietLabels(?string $d): array
    {
        return array_values(array_filter(array_map(static fn($k) => self::DIETS[$k] ?? null, explode(',', (string) $d))));
    }

    /** OpenStreetMap opening hours ("Mo-Fr 11:00-23:00; Su off") as readable lines, or [] when it is in a form we do not follow */
    public static function hoursLines(?string $h): array
    {
        $h = trim((string) $h);
        if ($h === '') {
            return [];
        }
        if ($h === '24/7') {
            return ['Open 24 hours, every day'];
        }
        $days = ['Mo' => 'Mon', 'Tu' => 'Tue', 'We' => 'Wed', 'Th' => 'Thu', 'Fr' => 'Fri', 'Sa' => 'Sat', 'Su' => 'Sun', 'PH' => 'Public holidays'];
        $out = [];
        foreach (array_filter(array_map('trim', explode(';', $h))) as $part) {
            if (!preg_match('/^((?:(?:Mo|Tu|We|Th|Fr|Sa|Su|PH)(?:-(?:Mo|Tu|We|Th|Fr|Sa|Su))?,?\s*)+)?\s*(.+)$/', $part, $m)) {
                return [];
            }
            $when = trim((string) $m[1]);
            $times = trim($m[2]);
            if (!preg_match('/^(off|closed|(\d{1,2}:\d{2}-\d{1,2}:\d{2}\+?)(,\s*\d{1,2}:\d{2}-\d{1,2}:\d{2}\+?)*)$/i', $times)) {
                return [];
            }
            $label = $when === '' || preg_replace('/\s+/', '', $when) === 'Mo-Su' ? 'Every day' : strtr(str_replace(['-', ','], [' to ', ', '], preg_replace('/\s+/', '', $when)), $days);
            $out[] = $label . ': ' . (preg_match('/^(off|closed)$/i', $times) ? 'closed' : str_replace(['-', ','], [' to ', ', '], preg_replace('/\s+/', '', $times)));
        }
        return $out;
    }
}
