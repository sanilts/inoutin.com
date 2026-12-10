<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\DB;

/** Read access to countries and destinations */
final class Places
{
    public const CATEGORIES = [
        'cities'    => 'Cities and towns',
        'regions'   => 'Regions',
        'nature'    => 'Nature and parks',
        'beaches'   => 'Beaches and coast',
        'islands'   => 'Islands',
        'mountains' => 'Mountains and hills',
        'sights'    => 'Sights and landmarks',
    ];

    public const CONTINENTS = ['Asia', 'Europe', 'Africa', 'North America', 'South America', 'Oceania', 'Antarctica', 'Other'];

    /** @return array<string, array<int, array>> continent => countries with at least one destination */
    public static function countriesByContinent(): array
    {
        $rows = DB::run(
            'SELECT c.id, c.name, c.slug, c.iso2, c.continent, c.dest_count,
               (SELECT d.id FROM destinations d WHERE d.country_id = c.id AND d.image_file IS NOT NULL AND d.image_license IS NOT NULL
                 ORDER BY d.rank_in_country LIMIT 1) AS cover_id
             FROM countries c WHERE c.dest_count > 0 ORDER BY c.name'
        )->fetchAll();
        $out = array_fill_keys(self::CONTINENTS, []);
        foreach ($rows as $r) {
            $out[in_array($r['continent'], self::CONTINENTS, true) ? $r['continent'] : 'Other'][] = $r;
        }
        return array_filter($out);
    }

    public static function totals(): array
    {
        return DB::run('SELECT (SELECT COUNT(*) FROM countries WHERE dest_count > 0) AS countries, (SELECT COUNT(*) FROM destinations) AS destinations')->fetch() ?: ['countries' => 0, 'destinations' => 0];
    }

    public static function country(string $slug): ?array
    {
        return DB::run('SELECT * FROM countries WHERE slug = ?', [$slug])->fetch() ?: null;
    }

    public static function destinations(int $countryId, ?string $category = null): array
    {
        $sql = 'SELECT id, name, slug, description, category, type_label, ' . self::PHOTO . ', rank_in_country FROM destinations WHERE country_id = ?';
        $args = [$countryId];
        if ($category !== null) {
            $sql .= ' AND category = ?';
            $args[] = $category;
        }
        return DB::run($sql . ' ORDER BY rank_in_country, sitelinks DESC', $args)->fetchAll();
    }

    /** @return array<string, int> */
    public static function categoryCounts(int $countryId): array
    {
        $out = [];
        foreach (DB::run('SELECT category, COUNT(*) n FROM destinations WHERE country_id = ? GROUP BY category', [$countryId])->fetchAll() as $r) {
            $out[$r['category']] = (int) $r['n'];
        }
        return $out;
    }

    public static function destination(int $countryId, string $slug): ?array
    {
        return self::credited(DB::run('SELECT * FROM destinations WHERE country_id = ? AND slug = ?', [$countryId, $slug])->fetch() ?: null);
    }

    public static function byId(int $id): ?array
    {
        return self::credited(DB::run('SELECT d.*, c.slug AS country_slug, c.name AS country_name FROM destinations d JOIN countries c ON c.id = d.country_id WHERE d.id = ?', [$id])->fetch() ?: null);
    }

    /** A photo is only shown once its author and licence are known (the credit line is a licence condition) */
    private const PHOTO = 'IF(image_license IS NULL, NULL, image_file) AS image_file';

    private static function credited(?array $d): ?array
    {
        if ($d && $d['image_license'] === null) {
            $d['image_file'] = null;
        }
        return $d;
    }

    /** Destinations in the same country within $km, closest first */
    public static function nearby(array $d, int $limit = 6, int $km = 250): array
    {
        if ($d['lat'] === null || $d['lon'] === null) {
            return [];
        }
        return DB::run(
            'SELECT id, name, slug, description, category, image_file, distance_km FROM (
               SELECT id, name, slug, description, category, ' . self::PHOTO . ',
                 6371 * 2 * ASIN(SQRT(POWER(SIN(RADIANS(lat - ?) / 2), 2) + COS(RADIANS(?)) * COS(RADIANS(lat)) * POWER(SIN(RADIANS(lon - ?) / 2), 2))) AS distance_km
               FROM destinations WHERE country_id = ? AND id <> ? AND lat IS NOT NULL
             ) t WHERE distance_km <= ? ORDER BY distance_km LIMIT ' . (int) $limit,
            [$d['lat'], $d['lat'], $d['lon'], $d['country_id'], $d['id'], $km]
        )->fetchAll();
    }
}
