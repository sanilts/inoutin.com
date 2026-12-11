<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Day-by-day trip plans for a place: the best things to do for the traveller's interests, grouped by area
 * into days, put in a sensible order with travel times (Google Routes, live traffic for that day and hour),
 * plus one Viator tour idea per day and where to stay.
 * Only facts from our own data, Google and Viator go in; nothing is made up.
 */
final class Itinerary
{
    public const PACE = ['relaxed' => 2, 'balanced' => 3, 'packed' => 4];
    public const WHO = ['solo' => 'Solo', 'couple' => 'Couple', 'family' => 'Family with kids', 'friends' => 'Friends'];
    /** Typical minutes spent at a place, by category */
    private const STAY = ['museums' => 120, 'historic' => 75, 'landmarks' => 60, 'religious' => 45, 'nature' => 120, 'beaches' => 150,
        'markets' => 90, 'family' => 150, 'venues' => 120];
    private const DAY_START = '09:00';

    /** Clean the builder's answers. Null if the place is missing. */
    public static function input(array $in): ?array
    {
        $dest = is_array($in['dest'] ?? null) ? $in['dest'] : [];
        $id = ctype_digit((string) ($dest['id'] ?? '')) ? (int) $dest['id'] : null;
        $lat = is_numeric($dest['lat'] ?? null) ? max(-90, min(90, (float) $dest['lat'])) : null;
        $lon = is_numeric($dest['lon'] ?? null) ? max(-180, min(180, (float) $dest['lon'])) : null;
        if ($id === null && ($lat === null || $lon === null)) {
            return null;
        }
        $start = is_string($in['start'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['start']) && strtotime($in['start']) !== false ? $in['start'] : null;
        if ($start !== null && (strtotime($start) < strtotime(gmdate('Y-m-d')) - 86400 || strtotime($start) > time() + 500 * 86400)) {
            $start = null;
        }
        $layout = null;
        if (is_array($in['layout'] ?? null)) {
            $layout = [];
            foreach (array_slice($in['layout'], 0, 14) as $day) {
                $ids = [];
                foreach (array_slice(is_array($day) ? $day : [], 0, 6) as $k) {
                    if (is_string($k) && preg_match('/^a(\d{1,9})$/', $k, $m)) {
                        $ids[] = (int) $m[1];
                    }
                }
                $layout[] = $ids;
            }
        }
        return [
            'dest_id' => $id, 'lat' => $lat, 'lon' => $lon,
            'label' => mb_substr(trim((string) ($dest['label'] ?? '')), 0, 80),
            'cc' => is_string($dest['country'] ?? null) && preg_match('/^[A-Za-z]{2}$/', $dest['country']) ? strtoupper($dest['country']) : null,
            'days' => max(1, min(14, (int) ($in['days'] ?? 3))),
            'start' => $start,
            'who' => isset(self::WHO[$in['who'] ?? '']) ? $in['who'] : 'couple',
            'vibe' => array_values(array_intersect(array_slice((array) ($in['vibe'] ?? []), 0, 4), array_keys(Planner::VIBE_LABELS))),
            'pace' => isset(self::PACE[$in['pace'] ?? '']) ? $in['pace'] : 'balanced',
            'layout' => $layout,
        ];
    }

    public static function build(array $q): array
    {
        $place = self::place($q);
        if ($place === null) {
            return ['error' => 'We could not find that place on the map.'];
        }
        $perDay = self::PACE[$q['pace']];
        $want = $q['days'] * $perDay;
        $radius = $q['days'] <= 2 ? 25 : ($q['days'] <= 5 ? 50 : 90);
        $pq = ['vibe' => $q['vibe'], 'who' => $q['who'] === 'family' ? 'family-kids' : $q['who']];
        $pool = array_values(array_filter(
            Planner::candidates($pq, $place['lat'], $place['lon'], $radius, 0, false, $place['id']),
            static fn($c) => $c['type'] === 'attraction'
        ));
        if ($q['vibe']) { // places that fit come first; the rest stay available as ideas
            $have = array_flip(array_column($pool, 'key'));
            foreach (Planner::candidates(['vibe' => [], 'who' => $pq['who']], $place['lat'], $place['lon'], $radius, 0, false, $place['id']) as $c) {
                if ($c['type'] === 'attraction' && !isset($have[$c['key']])) {
                    $pool[] = $c;
                }
            }
        }

        if ($q['layout'] !== null) {
            $days = self::fromLayout($q['layout'], $pool);
        } else {
            $days = self::group($pool, $q['days'], $perDay, $place);
        }
        $used = [];
        foreach ($days as $d) {
            foreach ($d as $c) {
                $used[$c['key']] = true;
            }
        }

        $tz = self::timezone($place);
        $start = $q['start'] ?? (new \DateTimeImmutable('now', $tz))->modify('+14 days')->format('Y-m-d');
        $tours = ($place['viator_id'] && Viator::visible()) ? Viator::rank(Viator::tours($place['viator_id'], 20), $place['name']) : [];
        $usedTours = [];
        $dayTours = [];
        foreach ($days as $i => $items) { // tours about a place in that day first
            $dayTours[$i] = self::tourFor($items, $tours, $usedTours, true);
        }
        foreach ($days as $i => $items) {
            $dayTours[$i] ??= self::tourFor($items, $tours, $usedTours, false);
        }
        $outDays = [];
        foreach ($days as $i => $items) {
            $date = (new \DateTimeImmutable($start . ' ' . self::DAY_START, $tz))->modify("+{$i} day");
            $day = self::timeline($items, $date, $place);
            $day['n'] = $i + 1;
            $day['date'] = $q['start'] ? $date->format('D j M') : null;
            $day['title'] = self::dayTitle($items, $place);
            $day['tour'] = $dayTours[$i];
            $outDays[] = $day;
        }

        $spare = [];
        foreach ($pool as $c) {
            if (!isset($used[$c['key']]) && count($spare) < 12) {
                $spare[] = self::item($c);
            }
        }
        $notes = [];
        $found = array_sum(array_map('count', $days));
        if ($found < $want && $q['layout'] === null) {
            $notes[] = $found === 0 ? 'We have not listed things to do around ' . $place['name'] . ' yet.'
                : 'We found ' . $found . ' things to do that fit, so some days are lighter. Add your own ideas, or pick fewer days.';
        }
        $sources = [];
        foreach ($outDays as $d) {
            foreach ($d['items'] as $it) {
                if (isset($it['leg']['source'])) {
                    $sources[$it['leg']['source']] = true;
                }
            }
        }
        if (isset($sources['estimate'])) {
            $notes[] = 'Some travel times are estimates from distance, not live traffic.';
        }
        $nights = max(1, $q['days'] - ($q['days'] > 1 ? 1 : 0));
        return [
            'title' => $q['days'] . ' day' . ($q['days'] === 1 ? '' : 's') . ' in ' . $place['name'],
            'place' => ['id' => $place['id'], 'name' => $place['name'], 'country' => $place['country'], 'url' => $place['url'], 'photo' => $place['photo'], 'lat' => $place['lat'], 'lon' => $place['lon']],
            'days_count' => $q['days'], 'start' => $q['start'], 'who' => self::WHO[$q['who']], 'pace' => $q['pace'],
            'vibe' => array_map(static fn($v) => Planner::VIBE_LABELS[$v], $q['vibe']),
            'days' => $outDays,
            'spare' => $spare,
            'tours' => array_values(array_filter($tours, static fn($t) => !isset($usedTours[$t['code']]))),
            'stay' => ['d' => $place['id'], 'place' => $place['name'] . ($place['country'] ? ', ' . $place['country'] : ''), 'lat' => $place['lat'], 'lng' => $place['lon'],
                       'in' => $start, 'out' => (new \DateTimeImmutable($start))->modify("+{$nights} day")->format('Y-m-d'), 'nights' => $nights,
                       'adults' => $q['who'] === 'solo' ? 1 : 2],
            'notes' => $notes,
        ];
    }

    /* ---------------------------------------------------------------- the place */

    private static function place(array $q): ?array
    {
        if ($q['dest_id']) {
            $d = DB::run('SELECT d.id, d.name, d.slug, d.lat, d.lon, d.viator_id, IF(d.image_license IS NULL, NULL, d.image_file) AS image_file,
                                 c.name AS country, c.slug AS country_slug, c.iso2 FROM destinations d JOIN countries c ON c.id = d.country_id WHERE d.id = ?', [$q['dest_id']])->fetch();
            if ($d && $d['lat'] !== null) {
                $p = ['id' => (int) $d['id'], 'name' => $d['name'], 'country' => $d['country'], 'iso2' => $d['iso2'], 'lat' => (float) $d['lat'], 'lon' => (float) $d['lon'],
                      'url' => "/destinations/{$d['country_slug']}/{$d['slug']}", 'photo' => $d['image_file'] ? '/media/d/' . (int) $d['id'] : null,
                      'viator_id' => $d['viator_id'] ? (int) $d['viator_id'] : null];
                $p['viator_id'] ??= Viator::destFor($p);
                return $p;
            }
        }
        if ($q['lat'] === null) {
            return null;
        }
        // a place from the map search: use our destination if one is very close
        $near = DB::run('SELECT id FROM destinations WHERE lat BETWEEN ? AND ? AND lon BETWEEN ? AND ? AND category <> \'regions\' ORDER BY sitelinks DESC LIMIT 1',
            [$q['lat'] - .06, $q['lat'] + .06, $q['lon'] - .08, $q['lon'] + .08])->fetchColumn();
        if ($near) {
            return self::place(['dest_id' => (int) $near] + $q);
        }
        $p = ['id' => null, 'name' => $q['label'] !== '' ? $q['label'] : 'your destination', 'country' => null, 'iso2' => $q['cc'], 'lat' => $q['lat'], 'lon' => $q['lon'],
              'url' => null, 'photo' => null, 'viator_id' => null];
        $p['viator_id'] = Viator::destFor($p);
        return $p;
    }

    /** The place's time zone: Viator's if known, else the zone of its country nearest to it */
    private static function timezone(array $p): \DateTimeZone
    {
        if ($p['viator_id']) {
            $tz = DB::run('SELECT time_zone FROM viator_destinations WHERE viator_id = ?', [$p['viator_id']])->fetchColumn();
            if (is_string($tz) && $tz !== '') {
                try {
                    return new \DateTimeZone($tz);
                } catch (\Throwable $e) {
                }
            }
        }
        $zones = $p['iso2'] ? \DateTimeZone::listIdentifiers(\DateTimeZone::PER_COUNTRY, $p['iso2']) : [];
        $best = null;
        $bestKm = PHP_FLOAT_MAX;
        foreach ($zones as $z) {
            $loc = (new \DateTimeZone($z))->getLocation();
            if ($loc && isset($loc['latitude'])) {
                $km = Planner::km($p['lat'], $p['lon'], (float) $loc['latitude'], (float) $loc['longitude']);
                if ($km < $bestKm) {
                    $bestKm = $km;
                    $best = $z;
                }
            }
        }
        if ($best) {
            return new \DateTimeZone($best);
        }
        $h = (int) round($p['lon'] / 15);
        return new \DateTimeZone(sprintf('%+03d:00', max(-12, min(14, $h))));
    }

    /* ---------------------------------------------------------------- grouping into days */

    /**
     * Split the picks into days by area: seeds far apart, then each place joins the nearest day with room,
     * closest pairs first. Days near the centre come first; places within a day go in a short loop.
     */
    private static function group(array $pool, int $days, int $perDay, array $place): array
    {
        $picks = array_slice($pool, 0, $days * $perDay);
        if (!$picks) {
            return array_fill(0, $days, []);
        }
        $xy = static fn($c) => [(float) $c['lat'], (float) $c['lon'] * cos(deg2rad((float) $c['lat']))];
        $d2 = static function ($a, $b) {
            return ($a[0] - $b[0]) ** 2 + ($a[1] - $b[1]) ** 2;
        };
        $pts = array_map($xy, $picks);
        $k = min($days, count($picks));
        // seeds: the best pick, then the pick farthest from the seeds so far
        $seeds = [0];
        while (count($seeds) < $k) {
            $far = -1;
            $farD = -1;
            foreach ($pts as $i => $p) {
                if (in_array($i, $seeds, true)) {
                    continue;
                }
                $m = min(array_map(static fn($s) => $d2($p, $pts[$s]), $seeds));
                if ($m > $farD) {
                    $farD = $m;
                    $far = $i;
                }
            }
            $seeds[] = $far;
        }
        $cent = array_map(static fn($s) => $pts[$s], $seeds);
        $assign = [];
        for ($iter = 0; $iter < 8; $iter++) {
            $pairs = [];
            foreach ($pts as $i => $p) {
                foreach ($cent as $c => $cp) {
                    $pairs[] = [$d2($p, $cp), $i, $c];
                }
            }
            usort($pairs, static fn($a, $b) => $a[0] <=> $b[0]);
            $assign = [];
            $fill = array_fill(0, $k, 0);
            foreach ($pairs as [, $i, $c]) {
                if (!isset($assign[$i]) && $fill[$c] < $perDay) {
                    $assign[$i] = $c;
                    $fill[$c]++;
                }
            }
            $new = [];
            foreach ($cent as $c => $cp) {
                $mem = array_keys(array_filter($assign, static fn($x) => $x === $c));
                $new[$c] = $mem ? [array_sum(array_map(static fn($i) => $pts[$i][0], $mem)) / count($mem), array_sum(array_map(static fn($i) => $pts[$i][1], $mem)) / count($mem)] : $cp;
            }
            if ($new === $cent) {
                break;
            }
            $cent = $new;
        }
        $groups = array_fill(0, $k, []);
        foreach ($assign as $i => $c) {
            $groups[$c][] = $picks[$i];
        }
        // a place far from the rest of its day (it only landed there because nearer days were full)
        // makes way for an unused place close to that day
        $used = array_flip(array_column($picks, 'key'));
        $toXY = static fn($c) => [(float) $c['lat'], (float) $c['lon'] * cos(deg2rad((float) $c['lat']))];
        foreach ($groups as $c => &$g) {
            if (count($g) < 2) {
                continue;
            }
            foreach ($g as $gi => $item) {
                $others = array_values(array_filter($g, static fn($o) => $o['key'] !== $item['key']));
                $oc = [array_sum(array_map(static fn($o) => $toXY($o)[0], $others)) / count($others), array_sum(array_map(static fn($o) => $toXY($o)[1], $others)) / count($others)];
                $kmAway = sqrt($d2($toXY($item), $oc)) * 111;
                if ($kmAway < 25) {
                    continue;
                }
                $best = null;
                $bestKm = 15.0;
                foreach ($pool as $cand) {
                    if (isset($used[$cand['key']])) {
                        continue;
                    }
                    $km = sqrt($d2($toXY($cand), $oc)) * 111;
                    if ($km < $bestKm) {
                        $bestKm = $km;
                        $best = $cand;
                    }
                }
                if ($best) {
                    unset($used[$item['key']]);
                    $used[$best['key']] = true;
                    $g[$gi] = $best;
                }
            }
            $g = array_values($g);
        }
        unset($g);
        $home = $xy(['lat' => $place['lat'], 'lon' => $place['lon']]);
        $order = array_keys($groups);
        usort($order, static fn($a, $b) => $d2($cent[$a], $home) <=> $d2($cent[$b], $home));
        $out = [];
        foreach ($order as $c) {
            $out[] = self::loop($groups[$c], $place);
        }
        while (count($out) < $days) {
            $out[] = [];
        }
        return $out;
    }

    /** Visit order inside a day: start nearest the centre, then always the closest next place */
    private static function loop(array $items, array $place): array
    {
        $out = [];
        $at = [$place['lat'], $place['lon']];
        while ($items) {
            $best = 0;
            $bestKm = PHP_FLOAT_MAX;
            foreach ($items as $i => $c) {
                $km = Planner::km($at[0], $at[1], (float) $c['lat'], (float) $c['lon']);
                if ($km < $bestKm) {
                    $bestKm = $km;
                    $best = $i;
                }
            }
            $out[] = $items[$best];
            $at = [(float) $items[$best]['lat'], (float) $items[$best]['lon']];
            unset($items[$best]);
        }
        return $out;
    }

    /** Days as the traveller arranged them (after moving, swapping or removing places) */
    private static function fromLayout(array $layout, array $pool): array
    {
        $byId = [];
        foreach ($pool as $c) {
            $byId[(int) $c['id']] = $c;
        }
        $missing = [];
        foreach ($layout as $ids) {
            foreach ($ids as $id) {
                if (!isset($byId[$id])) {
                    $missing[] = $id;
                }
            }
        }
        if ($missing) { // a place added from further away than the pool reaches
            $in = implode(',', array_fill(0, count($missing), '?'));
            $rows = DB::run("SELECT a.id, a.name, a.slug, a.category, a.type_label, a.description, a.heritage, a.sitelinks, a.lat, a.lon, a.rating_avg, a.rating_count,
                                    IF(a.image_license IS NULL, NULL, a.image_file) AS image_file, c.slug AS country_slug, d.name AS dest_name, a.destination_id
                             FROM attractions a JOIN countries c ON c.id = a.country_id LEFT JOIN destinations d ON d.id = a.destination_id
                             WHERE a.id IN ({$in}) AND a.lat IS NOT NULL", $missing)->fetchAll();
            foreach ($rows as $r) {
                $r += ['type' => 'attraction', 'why' => [], 'score' => 0, 'crow_km' => 0, 'key' => 'a' . $r['id']];
                $byId[(int) $r['id']] = $r;
            }
        }
        $days = [];
        $seen = [];
        foreach ($layout as $ids) {
            $day = [];
            foreach ($ids as $id) {
                if (isset($byId[$id]) && !isset($seen[$id])) {
                    $day[] = $byId[$id];
                    $seen[$id] = true;
                }
            }
            $days[] = $day;
        }
        return $days;
    }

    /* ---------------------------------------------------------------- times */

    /** Clock times for one day: travel from the previous stop (live traffic), time there, and a lunch break */
    private static function timeline(array $items, \DateTimeImmutable $start, array $place): array
    {
        $clock = $start;
        $prev = [$place['lat'], $place['lon']];
        $out = [];
        $lunch = false;
        $driveMin = 0;
        $pts = [];
        foreach ($items as $i => $c) {
            $lat = (float) $c['lat'];
            $lon = (float) $c['lon'];
            $crow = Planner::km($prev[0], $prev[1], $lat, $lon);
            if ($i === 0 && $crow < 0.3) {
                $leg = null;
            } elseif ($crow < 1.2) {
                $leg = ['min' => max(3, (int) round($crow * 1.3 * 13)), 'km' => round($crow * 1.3, 1), 'mode' => 'walk', 'source' => 'walk'];
            } else {
                $t = Routes::matrix($prev[0], $prev[1], ['x' => [$lat, $lon]], 'drive', $clock)['x'] ?? null;
                $leg = $t && $t['found'] && $t['min'] !== null ? ['min' => max(1, (int) $t['min']), 'km' => $t['km'], 'mode' => 'drive', 'source' => $t['source']] : null;
                $driveMin += $leg['min'] ?? 0;
            }
            if ($leg) {
                $clock = $clock->modify('+' . $leg['min'] . ' minutes');
            }
            $stay = self::STAY[$c['category']] ?? 75;
            if ((int) $c['heritage'] === 1) {
                $stay += 30;
            }
            $it = self::item($c);
            $it['at'] = $clock->format('H:i');
            $it['stay'] = $stay;
            $it['leg'] = $leg;
            $out[] = $it;
            $pts[] = [$lat, $lon];
            $clock = $clock->modify("+{$stay} minutes");
            $prev = [$lat, $lon];
            if (!$lunch && (int) $clock->format('Hi') >= 1200 && $i < count($items) - 1) {
                $out[] = ['kind' => 'break', 'name' => 'Lunch break', 'at' => $clock->format('H:i'), 'stay' => 60];
                $clock = $clock->modify('+60 minutes');
                $lunch = true;
            }
        }
        $maps = null;
        if ($pts) {
            $o = $place['lat'] . ',' . $place['lon'];
            $last = array_pop($pts);
            $maps = 'https://www.google.com/maps/dir/?api=1&origin=' . rawurlencode($o) . '&destination=' . rawurlencode($last[0] . ',' . $last[1])
                . ($pts ? '&waypoints=' . rawurlencode(implode('|', array_map(static fn($p) => $p[0] . ',' . $p[1], $pts))) : '') . '&travelmode=driving';
        }
        return ['items' => $out, 'start' => $start->format('H:i'), 'end' => $items ? $clock->format('H:i') : null, 'drive_min' => $driveMin, 'maps' => $maps];
    }

    private static function item(array $c): array
    {
        return [
            'kind' => 'place',
            'key' => 'a' . (int) $c['id'],
            'name' => $c['name'],
            'sub' => $c['type_label'] ? ucfirst((string) $c['type_label']) : 'Place to visit',
            'desc' => $c['description'] ? mb_substr(ucfirst((string) $c['description']), 0, 120) : null,
            'url' => "/things-to-do/{$c['country_slug']}/{$c['slug']}",
            'photo' => $c['image_file'] ? '/media/a/' . (int) $c['id'] : null,
            'rating' => (int) $c['rating_count'] > 0 ? ['avg' => round((float) $c['rating_avg'], 1), 'count' => (int) $c['rating_count']] : null,
            'heritage' => (int) $c['heritage'] === 1,
            'why' => $c['why'] ?? [],
            'area' => $c['dest_name'] ?? null,
            'lat' => round((float) $c['lat'], 5),
            'lon' => round((float) $c['lon'], 5),
        ];
    }

    private static function dayTitle(array $items, array $place): string
    {
        if (!$items) {
            return 'Free day';
        }
        $areas = array_count_values(array_filter(array_map(static fn($c) => $c['dest_name'] ?? null, $items)));
        arsort($areas);
        $area = $areas ? (string) array_key_first($areas) : null;
        $far = 0;
        foreach ($items as $c) {
            $far = max($far, Planner::km($place['lat'], $place['lon'], (float) $c['lat'], (float) $c['lon']));
        }
        if ($far > 25) {
            return 'Day trip' . ($area && $area !== $place['name'] ? ' to ' . $area : '');
        }
        return $area && $area !== $place['name'] ? $area . ' and around' : 'Around ' . $place['name'];
    }

    /** One tour idea per day: one about a place in that day if there is one, else the next good one */
    private static function tourFor(array $items, array $tours, array &$used, bool $matchOnly): ?array
    {
        if (!$tours || !$items) {
            return null;
        }
        $norm = static fn(string $s) => trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower($s)));
        if (!$matchOnly) {
            foreach ($tours as $t) {
                if (!isset($used[$t['code']]) && ($t['minutes'] === null || $t['minutes'] <= 300)) { // a short extra, not a second full day
                    $used[$t['code']] = true;
                    return $t;
                }
            }
            return null;
        }
        foreach ($tours as $t) {
            if (isset($used[$t['code']]) || ($t['minutes'] !== null && $t['minutes'] > 720)) {
                continue; // a tour idea for one day must fit in that day
            }
            $title = ' ' . $norm($t['title']) . ' ';
            foreach ($items as $c) {
                $n = $norm($c['name']);
                if (mb_strlen($n) >= 4 && str_contains($title, ' ' . $n . ' ')) {
                    $used[$t['code']] = true;
                    return $t + ['for' => $c['name']];
                }
            }
        }
        return null;
    }

    /** Short text for the AI write-up, from the plan's own facts only */
    public static function facts(array $plan): string
    {
        $l = ['Itinerary: ' . $plan['title'] . ($plan['place']['country'] ? ', ' . $plan['place']['country'] : ''),
              'Travellers: ' . $plan['who'], 'Pace: ' . $plan['pace'], 'Interests: ' . ($plan['vibe'] ? implode(', ', $plan['vibe']) : 'not said')];
        foreach ($plan['days'] as $d) {
            $names = array_map(static fn($i) => $i['name'], array_filter($d['items'], static fn($i) => $i['kind'] === 'place'));
            $l[] = 'Day ' . $d['n'] . ' (' . $d['title'] . '): ' . ($names ? implode(', ', $names) : 'free day') . ($d['tour'] ? '. Tour idea: ' . $d['tour']['title'] : '');
        }
        return implode("\n", $l);
    }
}
