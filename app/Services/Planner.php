<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Turns the planner's answers into a plan:
 *  - day out: places and attractions within the travel time chosen, with live traffic for that day and hour,
 *    plus what leaving an hour earlier or later would do for the best picks;
 *  - trip to a known place: the best things to do there for the chosen interests, and the drive there;
 *  - "surprise me": places at a sensible distance that fit the interests.
 * Only facts from our own data and Google Routes go into the plan.
 */
final class Planner
{
    /** Interest => attraction categories that always fit, categories that fit with one of the words, words, destination categories */
    private const VIBES = [
        'nature'    => [['nature'], [], [], ['nature', 'mountains']],
        'beach'     => [['beaches'], [], [], ['beaches', 'islands']],
        'waterfall' => [[], ['nature'], ['waterfall', 'lake', 'hot spring'], ['nature']],
        'food'      => [['markets'], [], [], ['cities']],
        'culture'   => [['historic', 'museums', 'landmarks'], [], [], ['cities', 'sights']],
        'spiritual' => [['religious'], [], [], ['sights']],
        'adventure' => [[], ['nature'], ['national park', 'canyon', 'cave', 'glacier', 'nature reserve'], ['mountains', 'nature']],
        'relax'     => [['beaches'], ['nature'], ['garden', 'park', 'hot spring', 'lake', 'botanical'], ['beaches', 'islands', 'nature']],
        'wildlife'  => [[], ['nature', 'family'], ['national park', 'nature reserve', 'zoo', 'wildlife', 'sanctuary', 'aquarium'], ['nature']],
        'kids'      => [['family'], ['museums', 'nature'], ['science', 'natural history', 'park', 'garden'], []],
        'shopping'  => [['markets'], [], [], ['cities']],
        'night'     => [['venues'], [], [], ['cities']],
    ];
    public const VIBE_LABELS = ['nature' => 'nature', 'beach' => 'beaches', 'waterfall' => 'lakes and waterfalls', 'food' => 'food', 'culture' => 'history and culture',
        'spiritual' => 'temples', 'adventure' => 'adventure', 'relax' => 'relaxing', 'wildlife' => 'wildlife', 'kids' => 'kids', 'shopping' => 'shopping', 'night' => 'nightlife'];
    private const SLOT_HOUR = ['morning' => 8, 'afternoon' => 13, 'evening' => 17, 'full' => 8];
    private const CAT_LABELS = ['cities' => 'Town or city', 'regions' => 'Region', 'nature' => 'Nature', 'beaches' => 'Beach', 'islands' => 'Island', 'mountains' => 'Hills and mountains', 'sights' => 'Sight'];

    /** Clean the answers sent by the browser. Returns null if the starting point is missing. */
    public static function input(array $in): ?array
    {
        $o = $in['origin'] ?? null;
        if (!is_array($o) || !is_numeric($o['lat'] ?? null) || !is_numeric($o['lon'] ?? null)) {
            return null;
        }
        $date = static fn($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
        $tz = 'UTC';
        if (is_string($in['tz'] ?? null) && in_array($in['tz'], \DateTimeZone::listIdentifiers(), true)) {
            $tz = $in['tz'];
        }
        $dest = $in['dest'] ?? null;
        return [
            'lat' => max(-90, min(90, (float) $o['lat'])), 'lon' => max(-180, min(180, (float) $o['lon'])),
            'origin_label' => mb_substr((string) ($o['label'] ?? ''), 0, 80),
            'mode' => in_array($in['mode'] ?? '', ['day', 'short', 'long'], true) ? $in['mode'] : 'day',
            'date' => $date($in['date'] ?? null), 'slot' => isset(self::SLOT_HOUR[$in['slot'] ?? '']) ? $in['slot'] : 'morning',
            'reach' => max(15, min(360, (int) ($in['reach'] ?? 90))),
            'transport' => in_array($in['transport'] ?? '', ['car', 'two-wheeler', 'transit', 'cab'], true) ? $in['transport'] : 'car',
            'known' => ($in['destMode'] ?? '') === 'known' && is_array($dest),
            'dest_id' => is_array($dest) && ($dest['source'] ?? '') === 'destination' && ctype_digit((string) ($dest['id'] ?? '')) ? (int) $dest['id'] : null,
            'dest_lat' => is_array($dest) && is_numeric($dest['lat'] ?? null) ? (float) $dest['lat'] : null,
            'dest_lon' => is_array($dest) && is_numeric($dest['lon'] ?? null) ? (float) $dest['lon'] : null,
            'dest_label' => is_array($dest) ? mb_substr((string) ($dest['label'] ?? ''), 0, 80) : '',
            'start' => $date($in['start'] ?? null), 'flexible' => !empty($in['flexible']),
            'month' => is_string($in['month'] ?? null) && preg_match('/^\d{4}-\d{2}$/', $in['month']) ? $in['month'] : null,
            'nights' => max(1, min(30, (int) ($in['nights'] ?? 2))),
            'who' => (string) ($in['who'] ?? ''),
            'vibe' => array_values(array_intersect(array_slice((array) ($in['vibe'] ?? []), 0, 3), array_keys(self::VIBES))),
            'tz' => $tz,
        ];
    }

    public static function plan(array $q): array
    {
        return $q['mode'] === 'day' ? self::dayOut($q) : self::trip($q);
    }

    /* ---------------------------------------------------------------- day out */

    private static function dayOut(array $q): array
    {
        $tz = new \DateTimeZone($q['tz']);
        $day = $q['date'] ?? (new \DateTimeImmutable('now', $tz))->format('Y-m-d');
        $hour = self::SLOT_HOUR[$q['slot']];
        $leave = new \DateTimeImmutable("{$day} {$hour}:00", $tz);
        $mode = $q['transport'] === 'transit' ? 'transit' : 'drive';
        $radius = $q['reach'] / 60 * ($mode === 'transit' ? 35 : 60);

        $cands = self::candidates($q, $q['lat'], $q['lon'], max(5, $radius), 0, true);
        // a town you are already in is not a day out
        $cands = array_slice(array_values(array_filter($cands, static fn($c) => !($c['type'] === 'destination' && $c['crow_km'] < 20))), 0, 25);
        $times = Routes::matrix($q['lat'], $q['lon'], array_map(static fn($c) => [$c['lat'], $c['lon']], $cands), $mode, $leave);

        $ok = [];
        foreach ($cands as $k => $c) {
            $t = $times[$k] ?? null;
            if (!$t || !$t['found'] || $t['min'] === null || $t['min'] > $q['reach'] * 1.15) {
                continue;
            }
            $c['travel'] = $t;
            $c['final'] = $c['score'] - 2.0 * ($t['min'] / $q['reach']);
            $ok[] = $c;
        }
        usort($ok, static fn($a, $b) => $b['final'] <=> $a['final']);
        $top = array_slice($ok, 0, 8);

        // what leaving an hour earlier or later would do, for the three best
        $compare = [];
        if ($mode === 'drive' && $top) {
            $three = array_slice($top, 0, 3);
            $pts = array_map(static fn($c) => [$c['lat'], $c['lon']], $three);
            $alts = [];
            foreach ([-1, 1] as $shift) {
                $at = $leave->modify(($shift > 0 ? '+' : '') . $shift . ' hour');
                $alts[$shift] = [$at, Routes::matrix($q['lat'], $q['lon'], $pts, 'drive', $at)];
            }
            foreach ($three as $i => $c) {
                if ($c['travel']['source'] !== 'live' || ($alts[-1][1][$i]['source'] ?? '') !== 'live' || ($alts[1][1][$i]['source'] ?? '') !== 'live') {
                    continue; // only real traffic says anything about the time you leave
                }
                $opts = [['at' => $alts[-1][0]->format('H:i'), 'min' => $alts[-1][1][$i]['min'] ?? null],
                         ['at' => $leave->format('H:i'), 'min' => $c['travel']['min'], 'chosen' => true],
                         ['at' => $alts[1][0]->format('H:i'), 'min' => $alts[1][1][$i]['min'] ?? null]];
                $compare[$c['key']] = $opts;
            }
        }

        $how = ['car' => 'by car', 'cab' => 'by cab', 'two-wheeler' => 'by two-wheeler', 'transit' => 'by public transport'][$q['transport']];
        $sources = array_unique(array_map(static fn($c) => $c['travel']['source'], $top));
        $notes = [];
        if (in_array('estimate', $sources, true)) {
            $notes[] = 'Some travel times are estimates from distance, not live traffic.';
        } elseif ($q['transport'] === 'two-wheeler') {
            $notes[] = 'Times use car traffic; a two-wheeler is often a little quicker in town.';
        }
        if (!$top) {
            $notes[] = "Nothing we list fits within {$q['reach']} minutes {$how} from there. Try allowing more travel time.";
        }
        return [
            'kind' => 'day',
            'headline' => $top ? sprintf('%d ideas within %s %s, leaving %s', count($top), self::dur($q['reach']), $how, $leave->format('D j M, H:i')) : 'No ideas within that travel time',
            'leave' => $leave->format('H:i'),
            'results' => array_map(static fn($c) => self::card($c, $compare[$c['key']] ?? null), $top),
            'notes' => $notes,
        ];
    }

    /* ---------------------------------------------------------------- short break or holiday */

    private static function trip(array $q): array
    {
        $tz = new \DateTimeZone($q['tz']);
        $start = $q['start'] ?? ($q['month'] ? self::firstSaturday($q['month']) : (new \DateTimeImmutable('+14 days', $tz))->format('Y-m-d'));
        $leave = new \DateTimeImmutable("{$start} 08:00", $tz);

        if ($q['known']) {
            $d = $q['dest_id'] ? DB::run('SELECT d.*, c.slug AS country_slug, c.name AS country_name FROM destinations d JOIN countries c ON c.id = d.country_id WHERE d.id = ?', [$q['dest_id']])->fetch() : null;
            $lat = $d ? (float) $d['lat'] : $q['dest_lat'];
            $lon = $d ? (float) $d['lon'] : $q['dest_lon'];
            $name = $d['name'] ?? $q['dest_label'];
            if ($lat === null || $lon === null) {
                return ['kind' => 'trip', 'headline' => 'We could not find that place on the map.', 'results' => [], 'notes' => []];
            }
            $things = self::candidates($q, $lat, $lon, 30, 0, false, $d ? (int) $d['id'] : null);
            $top = array_slice($things, 0, 8);
            $km = Routes::estimate($q['lat'], $q['lon'], $lat, $lon, 'drive')['km'];
            $travel = $km <= 900 ? (Routes::matrix($q['lat'], $q['lon'], ['x' => [$lat, $lon]], 'drive', $leave)['x'] ?? null) : null;
            $notes = [];
            if ($travel === null) {
                $notes[] = 'It is about ' . number_format(round($km / 1.35)) . ' km away as the crow flies, so flying or a train is likely quicker than driving.';
            } elseif ($travel['source'] === 'estimate') {
                $notes[] = 'The drive time is an estimate from distance, not live traffic.';
            }
            if (!$top) {
                $notes[] = 'We have not listed things to do around there yet.';
            }
            return [
                'kind' => 'trip',
                'headline' => 'Things to do in ' . $name . ($q['vibe'] ? ' for ' . implode(', ', array_map(static fn($v) => self::VIBE_LABELS[$v], $q['vibe'])) : ''),
                'place' => ['name' => $name, 'url' => $d ? "/destinations/{$d['country_slug']}/{$d['slug']}" : null,
                            'drive' => $travel && $travel['found'] ? ['min' => $travel['min'], 'km' => $travel['km'], 'source' => $travel['source'], 'leave' => $leave->format('D j M, H:i')] : null],
                'results' => array_map(static fn($c) => self::card($c, null), $top),
                'notes' => $notes,
            ];
        }

        // surprise me: places at a sensible distance for the length of the trip
        [$min, $max] = $q['mode'] === 'short' ? [50, 400] : [150, 2500];
        $cands = array_values(array_filter(self::candidates($q, $q['lat'], $q['lon'], $max, $min, true, null, true), static fn($c) => $c['type'] === 'destination'));
        $notes = [];
        if ($q['mode'] === 'short') {
            $cands = array_slice($cands, 0, 20);
            $times = Routes::matrix($q['lat'], $q['lon'], array_map(static fn($c) => [$c['lat'], $c['lon']], $cands), 'drive', $leave);
            $ok = [];
            foreach ($cands as $k => $c) {
                $t = $times[$k] ?? null;
                if ($t && $t['found'] && $t['min'] !== null && $t['min'] <= 7 * 60) {
                    $c['travel'] = $t;
                    $c['final'] = $c['score'] - 1.5 * ($t['min'] / 420);
                    $ok[] = $c;
                }
            }
            usort($ok, static fn($a, $b) => $b['final'] <=> $a['final']);
            $cands = $ok;
            if (in_array('estimate', array_map(static fn($c) => $c['travel']['source'], array_slice($ok, 0, 8)), true)) {
                $notes[] = 'Some drive times are estimates from distance, not live traffic.';
            }
        } else {
            $notes[] = 'For longer trips we show distance; for most of these, flying or a train will be quickest.';
        }
        $top = array_slice($cands, 0, 8);
        return [
            'kind' => 'trip',
            'headline' => $q['mode'] === 'short' ? 'Places for a short break, within a day\'s drive' : 'Places for a longer holiday',
            'results' => array_map(static fn($c) => self::card($c, null), $top),
            'notes' => $top ? $notes : ['We could not find places that fit. Try different interests.'],
        ];
    }

    /* ---------------------------------------------------------------- candidates and scoring */

    /**
     * Attractions and destinations around a point, scored for the chosen interests.
     * $minKm/$maxKm are straight-line distances. $inDest also takes attractions filed under that destination.
     */
    public static function candidates(array $q, float $lat, float $lon, float $maxKm, float $minKm, bool $withDestinations, ?int $inDest = null, bool $destOnly = false): array
    {
        $dLat = $maxKm / 111;
        $dLon = $maxKm / max(1, 111 * cos(deg2rad($lat)));
        $box = [$lat - $dLat, $lat + $dLat, $lon - $dLon, $lon + $dLon];
        $rows = [];
        if (!$destOnly) {
            $sql = 'SELECT a.id, a.name, a.slug, a.category, a.type_label, a.description, a.heritage, a.sitelinks, a.lat, a.lon, a.rating_avg, a.rating_count,
                           IF(a.image_license IS NULL, NULL, a.image_file) AS image_file, c.slug AS country_slug, d.name AS dest_name, a.destination_id
                    FROM attractions a JOIN countries c ON c.id = a.country_id LEFT JOIN destinations d ON d.id = a.destination_id
                    WHERE ((a.lat BETWEEN ? AND ? AND a.lon BETWEEN ? AND ?)' . ($inDest ? ' OR a.destination_id = ' . (int) $inDest : '') . ') ORDER BY a.sitelinks DESC LIMIT 3000';
            foreach (DB::run($sql, $box)->fetchAll() as $r) {
                $r['type'] = 'attraction';
                $rows[] = $r;
            }
        }
        if ($withDestinations) {
            $sql = "SELECT d.id, d.name, d.slug, d.category, d.type_label, d.description, 0 AS heritage, d.sitelinks, d.lat, d.lon, NULL AS rating_avg, 0 AS rating_count,
                           IF(d.image_license IS NULL, NULL, d.image_file) AS image_file, c.slug AS country_slug, NULL AS dest_name, d.attr_count
                    FROM destinations d JOIN countries c ON c.id = d.country_id
                    WHERE d.category <> 'regions' AND d.lat BETWEEN ? AND ? AND d.lon BETWEEN ? AND ? ORDER BY d.sitelinks DESC LIMIT 3000";
            foreach (DB::run($sql, $box)->fetchAll() as $r) {
                $r['type'] = 'destination';
                $rows[] = $r;
            }
        }
        $out = [];
        foreach ($rows as $r) {
            if ($r['lat'] === null) {
                continue;
            }
            $km = self::km($lat, $lon, (float) $r['lat'], (float) $r['lon']);
            $inside = $inDest && $r['type'] === 'attraction' && (int) ($r['destination_id'] ?? 0) === $inDest;
            if (!$inside && ($km > $maxKm || $km < $minKm)) {
                continue;
            }
            $why = self::matches($q['vibe'], $r);
            $score = log(1 + (int) $r['sitelinks']) * ($r['type'] === 'destination' ? 0.85 : 1.0) * (1 + 0.2 * (int) $r['heritage']);
            $score += 3.0 * count($why);
            if ((int) $r['rating_count'] > 0) {
                $score += ((float) $r['rating_avg'] - 3) * 0.8;
            }
            if ($q['who'] === 'family-kids' && $r['category'] === 'family') {
                $score += 1.5;
            }
            $r['why'] = $why;
            $r['score'] = $score;
            $r['crow_km'] = $km;
            $r['key'] = $r['type'][0] . $r['id'];
            $out[] = $r;
        }
        // places that fit the interests first; others only to fill a short list
        usort($out, static fn($a, $b) => [count($b['why']) > 0, $b['score']] <=> [count($a['why']) > 0, $a['score']]);
        $fit = array_values(array_filter($out, static fn($c) => $c['why']));
        if ($q['vibe'] && count($fit) >= 8) {
            return $fit;
        }
        return $out;
    }

    /** Which of the chosen interests a place fits */
    private static function matches(array $vibes, array $r): array
    {
        $text = mb_strtolower(($r['type_label'] ?? '') . ' ' . $r['name'] . ' ' . ($r['description'] ?? ''));
        $why = [];
        foreach ($vibes as $v) {
            [$any, $need, $words, $destCats] = self::VIBES[$v];
            if ($r['type'] === 'destination') {
                $hit = in_array($r['category'], $destCats, true);
            } else {
                $hit = in_array($r['category'], $any, true);
                if (!$hit && in_array($r['category'], $need, true)) {
                    foreach ($words as $w) {
                        if (str_contains($text, $w)) {
                            $hit = true;
                            break;
                        }
                    }
                }
            }
            if (!$hit && $v === 'culture' && $r['type'] === 'attraction' && (int) ($r['heritage'] ?? 0) === 1) {
                $hit = true; // World Heritage sites are history and culture, whatever their type
            }
            if ($hit) {
                $why[] = self::VIBE_LABELS[$v];
            }
        }
        return $why;
    }

    private static function card(array $c, ?array $compare): array
    {
        $isA = $c['type'] === 'attraction';
        return [
            'type' => $c['type'],
            'name' => $c['name'],
            'sub' => $isA ? ($c['dest_name'] ? 'In ' . $c['dest_name'] : ucfirst((string) ($c['type_label'] ?: 'Place to visit')))
                          : (self::CAT_LABELS[$c['category']] ?? 'Place') . ((int) ($c['attr_count'] ?? 0) > 0 ? ' · ' . (int) $c['attr_count'] . ' things to do' : ''),
            'desc' => $c['description'] ? mb_substr(ucfirst($c['description']), 0, 110) : null,
            'url' => $isA ? "/things-to-do/{$c['country_slug']}/{$c['slug']}" : "/destinations/{$c['country_slug']}/{$c['slug']}",
            'photo' => $c['image_file'] ? ($isA ? '/media/a/' : '/media/d/') . (int) $c['id'] : null,
            'heritage' => (int) $c['heritage'] === 1,
            'rating' => (int) $c['rating_count'] > 0 ? ['avg' => round((float) $c['rating_avg'], 1), 'count' => (int) $c['rating_count']] : null,
            'why' => $c['why'],
            'travel' => isset($c['travel']) ? ['min' => $c['travel']['min'], 'min_empty' => $c['travel']['min_empty'], 'km' => $c['travel']['km'], 'source' => $c['travel']['source']] : null,
            'km' => round($c['crow_km'] * 1.35),
            'compare' => $compare,
            'plan' => $c['type'] === 'destination' ? (int) $c['id'] : null,
        ];
    }

    /** Short text for the AI summary, from our own facts only */
    public static function facts(array $q, array $plan): string
    {
        $lines = ['Trip type: ' . ['day' => 'day out, back home the same day', 'short' => 'short break of ' . $q['nights'] . ' nights', 'long' => 'holiday of ' . $q['nights'] . ' nights'][$q['mode']],
                  'Starting from: ' . ($q['origin_label'] ?: 'the traveller\'s location'), 'Who: ' . ($q['who'] ?: 'not said'),
                  'Interests: ' . ($q['vibe'] ? implode(', ', array_map(static fn($v) => self::VIBE_LABELS[$v], $q['vibe'])) : 'not said'),
                  'Headline: ' . $plan['headline']];
        if (!empty($plan['place']['drive'])) {
            $lines[] = 'Drive there: ' . self::dur((int) $plan['place']['drive']['min']) . ', ' . $plan['place']['drive']['km'] . ' km';
        }
        foreach ($plan['results'] as $i => $r) {
            $t = $r['travel'] ? self::dur((int) $r['travel']['min']) . ' away' . ($r['travel']['source'] === 'estimate' ? ' (estimate)' : ' with traffic') : '';
            $cmp = '';
            if ($r['compare']) {
                $cmp = ' Leaving at ' . implode(', ', array_map(static fn($o) => $o['at'] . ' takes ' . ($o['min'] !== null ? self::dur((int) $o['min']) : 'unknown'), $r['compare'])) . '.';
            }
            $lines[] = ($i + 1) . '. ' . $r['name'] . ' (' . $r['sub'] . ')' . ($t ? ', ' . $t : '') . ($r['why'] ? ', fits: ' . implode(', ', $r['why']) : '')
                . ($r['rating'] ? ', rated ' . $r['rating']['avg'] . '/5 by ' . $r['rating']['count'] . ' members' : '') . '.' . $cmp;
        }
        return implode("\n", $lines);
    }

    public static function dur(int $min): string
    {
        return $min < 60 ? "{$min} min" : intdiv($min, 60) . ' h' . ($min % 60 ? ' ' . ($min % 60) . ' min' : '');
    }

    private static function firstSaturday(string $month): string
    {
        $d = new \DateTimeImmutable($month . '-01');
        return $d->modify('saturday this week')->format('Y-m') === $month ? $d->modify('saturday this week')->format('Y-m-d') : $d->modify('next saturday')->format('Y-m-d');
    }

    public static function km(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lon2 - $lon1) / 2) ** 2;
        return 6371 * 2 * asin(min(1, sqrt($a)));
    }
}
