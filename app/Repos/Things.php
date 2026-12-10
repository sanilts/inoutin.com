<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\DB;

/** Things to do (attractions) */
final class Things
{
    /** Display order of the filter chips */
    public const CATEGORIES = [
        'landmarks' => 'Landmarks',
        'historic'  => 'Historic sites',
        'museums'   => 'Museums & galleries',
        'religious' => 'Temples & sacred sites',
        'nature'    => 'Nature & parks',
        'beaches'   => 'Beaches',
        'family'    => 'Zoos & theme parks',
        'markets'   => 'Markets',
        'venues'    => 'Shows & stadiums',
    ];

    public const PER_PAGE = 48;

    /** A photo is only shown once its author and licence are known */
    private const COLS = 'a.id, a.name, a.slug, a.description, a.category, a.type_label, a.heritage, a.rank_in_country, a.rank_in_dest, a.rating_avg, a.rating_count,
                          IF(a.image_license IS NULL, NULL, a.image_file) AS image_file';

    /**
     * @param string $scope 'country' or 'destination'
     * @return array{0: array, 1: int} [rows, total]
     */
    public static function list(string $scope, int $id, ?string $category, int $page = 1, ?int $limit = null): array
    {
        $col = $scope === 'destination' ? 'destination_id' : 'country_id';
        $rank = $scope === 'destination' ? 'rank_in_dest' : 'rank_in_country';
        $where = "a.{$col} = ?";
        $args = [$id];
        if ($category !== null) {
            $where .= ' AND a.category = ?';
            $args[] = $category;
        }
        $total = (int) DB::run("SELECT COUNT(*) FROM attractions a WHERE {$where}", $args)->fetchColumn();
        $limit ??= self::PER_PAGE;
        $offset = max(0, ($page - 1) * $limit);
        $rows = DB::run(
            'SELECT ' . self::COLS . ", d.name AS dest_name FROM attractions a LEFT JOIN destinations d ON d.id = a.destination_id
             WHERE {$where} ORDER BY a.{$rank}, a.sitelinks DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset,
            $args
        )->fetchAll();
        return [$rows, $total];
    }

    /** @return array<string, int> */
    public static function categoryCounts(string $scope, int $id): array
    {
        $col = $scope === 'destination' ? 'destination_id' : 'country_id';
        $out = [];
        foreach (DB::run("SELECT category, COUNT(*) n FROM attractions WHERE {$col} = ? GROUP BY category", [$id])->fetchAll() as $r) {
            $out[$r['category']] = (int) $r['n'];
        }
        return $out;
    }

    public static function find(int $countryId, string $slug): ?array
    {
        $a = DB::run(
            'SELECT a.*, d.name AS dest_name, d.slug AS dest_slug, d.id AS dest_id FROM attractions a
             LEFT JOIN destinations d ON d.id = a.destination_id WHERE a.country_id = ? AND a.slug = ?',
            [$countryId, $slug]
        )->fetch();
        if ($a && $a['image_license'] === null) {
            $a['image_file'] = null;
        }
        return $a ?: null;
    }

    public static function byId(int $id): ?array
    {
        $a = DB::run('SELECT id, image_file, image_license FROM attractions WHERE id = ?', [$id])->fetch();
        if ($a && $a['image_license'] === null) {
            $a['image_file'] = null;
        }
        return $a ?: null;
    }

    /** Other things to do within $km, closest first */
    public static function nearby(array $a, int $limit = 6, int $km = 20): array
    {
        if ($a['lat'] === null || $a['lon'] === null) {
            return [];
        }
        return DB::run(
            'SELECT * FROM (
               SELECT ' . self::COLS . ', NULL AS dest_name,
                 6371 * 2 * ASIN(SQRT(POWER(SIN(RADIANS(a.lat - ?) / 2), 2) + COS(RADIANS(?)) * COS(RADIANS(a.lat)) * POWER(SIN(RADIANS(a.lon - ?) / 2), 2))) AS distance_km
               FROM attractions a WHERE a.country_id = ? AND a.id <> ? AND a.lat BETWEEN ? AND ?
             ) t WHERE distance_km <= ? ORDER BY distance_km LIMIT ' . (int) $limit,
            [$a['lat'], $a['lat'], $a['lon'], $a['country_id'], $a['id'], $a['lat'] - 0.5, $a['lat'] + 0.5, $km]
        )->fetchAll();
    }
}
