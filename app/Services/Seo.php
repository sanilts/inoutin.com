<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Search engine settings and structured data.
 * Content pages stay "noindex" until an admin switches on indexing (Admin, Integrations, Search engines),
 * so nothing is listed by Google before the site and its legal pages are ready.
 */
final class Seo
{
    public static function indexing(): bool
    {
        return Settings::get('seo_index', 'off') === 'on';
    }

    /** robots value for a public content page */
    public static function robots(): ?string
    {
        return self::indexing() ? null : 'noindex';
    }

    public static function base(): string
    {
        return 'https://' . preg_replace('/[^a-z0-9.:-]/i', '', (string) ($_SERVER['HTTP_HOST'] ?? 'inoutin.com'));
    }

    /** schema.org data for a destination page */
    public static function destination(array $c, array $d, int $reviewCount = 0, ?float $avg = null): array
    {
        $url = self::base() . "/destinations/{$c['slug']}/{$d['slug']}";
        $place = [
            '@type' => 'TouristDestination',
            'name' => $d['name'],
            'url' => $url,
            'containedInPlace' => ['@type' => 'Country', 'name' => $c['name']],
        ];
        if ($d['description']) {
            $place['description'] = ucfirst((string) $d['description']);
        }
        if ($d['lat'] !== null) {
            $place['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $d['lat'], 'longitude' => (float) $d['lon']];
        }
        if (!empty($d['image_file']) && !empty($d['image_license'])) {
            $place['image'] = self::base() . '/media/d/' . (int) $d['id'];
        }
        if ($reviewCount > 0 && $avg !== null) {
            $place['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => round($avg, 1), 'reviewCount' => $reviewCount, 'bestRating' => 5, 'worstRating' => 1];
        }
        return [$place, self::crumbs([['Destinations', '/destinations'], [$c['name'], "/destinations/{$c['slug']}"], [$d['name'], null]])];
    }

    /** schema.org data for a thing-to-do page; the rating is only ever from inoutin members' own reviews */
    public static function attraction(array $c, array $a, int $reviewCount, ?float $avg): array
    {
        $url = self::base() . "/things-to-do/{$c['slug']}/{$a['slug']}";
        $t = [
            '@type' => 'TouristAttraction',
            'name' => $a['name'],
            'url' => $url,
            'address' => ['@type' => 'PostalAddress', 'addressCountry' => $c['iso2'] ?? $c['name']] + (!empty($a['dest_name']) ? ['addressLocality' => $a['dest_name']] : []),
        ];
        if ($a['description']) {
            $t['description'] = ucfirst((string) $a['description']);
        }
        if ($a['lat'] !== null) {
            $t['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $a['lat'], 'longitude' => (float) $a['lon']];
        }
        if (!empty($a['image_file']) && !empty($a['image_license'])) {
            $t['image'] = self::base() . '/media/a/' . (int) $a['id'];
        }
        if (!empty($a['website'])) {
            $t['sameAs'] = $a['website'];
        }
        if ($reviewCount > 0 && $avg !== null) {
            $t['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => round($avg, 1), 'reviewCount' => $reviewCount, 'bestRating' => 5, 'worstRating' => 1];
        }
        $trail = [['Destinations', '/destinations'], [$c['name'], "/destinations/{$c['slug']}"]];
        if (!empty($a['dest_slug']) && !empty($a['dest_name'])) {
            $trail[] = [$a['dest_name'], "/destinations/{$c['slug']}/{$a['dest_slug']}"];
        }
        $trail[] = [$a['name'], null];
        return [$t, self::crumbs($trail)];
    }

    private static function crumbs(array $trail): array
    {
        $items = [];
        foreach ($trail as $i => [$name, $path]) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name] + ($path ? ['item' => self::base() . $path] : []);
        }
        return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    /** The JSON-LD script tag (safe inside HTML) */
    public static function script(array $graph): string
    {
        $json = json_encode(['@context' => 'https://schema.org', '@graph' => array_values($graph)], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
        return '<script type="application/ld+json">' . $json . '</script>';
    }
}
