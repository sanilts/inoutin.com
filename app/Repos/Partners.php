<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\DB;

/** Affiliate partners and the links we send travellers to */
final class Partners
{
    public const PLACEHOLDERS = ['id', 'ref', 'place', 'city', 'country', 'country_slug', 'lat', 'lng', 'checkin', 'checkout', 'nights', 'adults', 'rooms', 'label'];
    /** What each kind of partner is called on pages, in the order they are shown */
    public const KINDS = ['hotels' => 'Places to stay', 'tickets' => 'Tickets and passes', 'transfers' => 'Airport transfer', 'cars' => 'Car rental', 'esim' => 'eSIM mobile data', 'tours' => 'Tours', 'dining' => 'Table booking', 'flights' => 'Flights'];

    /** Partners that are switched on and have what they need to build a link */
    public static function live(string $kind = 'hotels'): array
    {
        return array_values(array_filter(
            DB::run('SELECT * FROM partners WHERE kind = ? AND enabled = 1 ORDER BY sort, name', [$kind])->fetchAll(),
            [self::class, 'ready']
        ));
    }

    public static function all(): array
    {
        return DB::run('SELECT * FROM partners ORDER BY kind, sort, name')->fetchAll();
    }

    public static function bySlug(string $slug): ?array
    {
        return DB::run('SELECT * FROM partners WHERE slug = ?', [$slug])->fetch() ?: null;
    }

    public static function ready(array $p): bool
    {
        $t = (string) $p['link_template'];
        if (($p['via'] ?? null) === 'travelpayouts') {
            return str_starts_with($t, 'https://') && \App\Services\Travelpayouts::configured();
        }
        return str_starts_with($t, 'https://') && (!str_contains($t, '{id}') || trim((string) $p['affiliate_id']) !== '');
    }

    /** Live partners of every kind except tours (Viator has its own section), grouped by kind */
    public static function extras(): array
    {
        $out = [];
        foreach (DB::run("SELECT * FROM partners WHERE enabled = 1 AND kind NOT IN ('hotels', 'tours', 'dining', 'flights') ORDER BY sort, name")->fetchAll() as $p) {
            if (self::ready($p)) {
                $out[$p['kind']][] = $p;
            }
        }
        $ordered = [];
        foreach (array_keys(self::KINDS) as $k) {
            if (isset($out[$k])) {
                $ordered[$k] = $out[$k];
            }
        }
        return $ordered;
    }

    /** Fill in the template. Every value is URL-encoded; the result must stay on the template's own site. */
    public static function url(array $p, array $v): ?string
    {
        if (!self::ready($p)) {
            return null;
        }
        $v['id'] = trim((string) $p['affiliate_id']);
        $fill = static function (string $tpl, array $vals): string {
            return preg_replace_callback('/\{(\w+)\}/', static fn($m) => array_key_exists($m[1], $vals) ? rawurlencode((string) $vals[$m[1]]) : '', $tpl);
        };
        $v['country_slug'] = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower((string) ($v['country'] ?? ''))), '-');
        $target = $fill((string) $p['link_template'], $v);
        if (parse_url($target, PHP_URL_HOST) !== parse_url((string) $p['link_template'], PHP_URL_HOST)) {
            return null;
        }
        if (($p['via'] ?? null) === 'travelpayouts') {
            // tracking comes from Travelpayouts: drop parameters left empty (an unused aid= or label=)
            $target = preg_replace('/([?&])[A-Za-z_]+=(?=&|$)/', '$1', $target);
            $target = rtrim(str_replace('?&', '?', (string) preg_replace('/&{2,}/', '&', $target)), '?&');
            return $target; // the controller turns this into the tracked link
        }
        $wrap = trim((string) $p['wrap_template']);
        if ($wrap !== '' && str_starts_with($wrap, 'https://') && str_contains($wrap, '{url}')) {
            return str_replace('{url}', rawurlencode($target), $wrap);
        }
        return $target;
    }

    public static function click(int $partnerId, string $source, ?string $subjectType, ?int $subjectId): void
    {
        DB::run('INSERT INTO partner_clicks (partner_id, source, subject_type, subject_id) VALUES (?, ?, ?, ?)', [$partnerId, $source, $subjectType, $subjectId]);
    }

    /** Clicks per partner over the last N days */
    public static function stats(int $days = 30): array
    {
        $out = [];
        foreach (DB::run('SELECT partner_id, COUNT(*) n FROM partner_clicks WHERE created_at > UTC_TIMESTAMP() - INTERVAL ? DAY GROUP BY partner_id', [$days])->fetchAll() as $r) {
            $out[(int) $r['partner_id']] = (int) $r['n'];
        }
        return $out;
    }

    /** Places that send the most clicks */
    public static function topPlaces(int $days = 30, int $limit = 10): array
    {
        return DB::run(
            "SELECT pc.subject_type, pc.subject_id, COUNT(*) n, COALESCE(d.name, a.name, rs.name) AS name
             FROM partner_clicks pc
             LEFT JOIN destinations d ON pc.subject_type = 'destination' AND d.id = pc.subject_id
             LEFT JOIN attractions a ON pc.subject_type = 'attraction' AND a.id = pc.subject_id
             LEFT JOIN restaurants rs ON pc.subject_type = 'restaurant' AND rs.id = pc.subject_id
             WHERE pc.created_at > UTC_TIMESTAMP() - INTERVAL ? DAY AND pc.subject_id IS NOT NULL
             GROUP BY pc.subject_type, pc.subject_id ORDER BY n DESC LIMIT " . (int) $limit,
            [$days]
        )->fetchAll();
    }
}
