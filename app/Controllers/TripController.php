<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Session;
use App\Core\View;
use App\Services\Itinerary;
use App\Services\Throttle;

/**
 * The trip builder (/plan) and trip plans (/trip/{token}).
 * A plan can be opened by anyone with its link for 30 days; whoever made it (same browser session) or the
 * member who kept it can change it. Members keep plans in My trips.
 */
final class TripController
{
    /** GET /plan */
    public function builder(): void
    {
        header('X-Robots-Tag: noindex');
        $prefill = null;
        if (isset($_GET['to']) && ctype_digit((string) $_GET['to'])) {
            $d = \App\Repos\Places::byId((int) $_GET['to']);
            if ($d) {
                $prefill = ['id' => (int) $d['id'], 'label' => $d['name'], 'detail' => $d['country_name'], 'photo' => $d['image_file'] ? '/media/d/' . (int) $d['id'] : null,
                            'days' => ctype_digit((string) ($_GET['days'] ?? '')) ? max(1, min(14, (int) $_GET['days'])) : null];
            }
        }
        View::render('trip/builder', [
            'prefill' => $prefill,
            'popular' => self::popular(),
            'title' => 'Build your trip | inoutin',
            'description' => 'Pick a place, your dates and what you love. inoutin builds a day-by-day plan with travel times, tours and places to stay.',
            'robots' => 'noindex',
        ]);
    }

    /** GET /api/destinations/search?q= : our destinations by name, for the builder's "Where to?" box */
    public function search(): void
    {
        header('Cache-Control: public, max-age=3600');
        $q = trim(preg_replace('/\s+/', ' ', (string) ($_GET['q'] ?? '')));
        if (mb_strlen($q) < 2 || mb_strlen($q) > 60) {
            View::json(['results' => []]);
            return;
        }
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
        $rows = DB::run("SELECT d.id, d.name, c.name AS country, c.iso2, d.attr_count, IF(d.image_license IS NULL, NULL, d.image_file) AS image_file
                         FROM destinations d JOIN countries c ON c.id = d.country_id
                         WHERE d.category <> 'regions' AND (d.name LIKE ? OR d.name LIKE ?)
                         ORDER BY (d.name = ?) DESC, (d.name LIKE ?) DESC, d.sitelinks DESC LIMIT 8", [$like . '%', '% ' . $like . '%', $q, $like . '%'])->fetchAll();
        View::json(['results' => array_map(static fn($r) => [
            'id' => (int) $r['id'], 'label' => $r['name'], 'detail' => $r['country'], 'country' => $r['iso2'],
            'things' => (int) $r['attr_count'], 'photo' => $r['image_file'] ? '/media/d/' . (int) $r['id'] : null,
        ], $rows)]);
    }

    /** POST /api/trip : build a plan from the builder's answers */
    public function create(): void
    {
        if (!$this->sameSite()) {
            View::json(['error' => 'forbidden'], 403);
            return;
        }
        if (Throttle::tooMany('trip', Throttle::ip(), 30, 60)) {
            View::json(['error' => 'You have built a lot of trips in the last hour. Please try again a little later.'], 429);
            return;
        }
        $in = json_decode((string) file_get_contents('php://input'), true);
        $q = is_array($in) ? Itinerary::input($in) : null;
        if ($q === null) {
            View::json(['error' => 'Choose where you are going first.'], 422);
            return;
        }
        $q['layout'] = null;
        Throttle::hit('trip', Throttle::ip());
        $plan = Itinerary::build($q);
        if (isset($plan['error'])) {
            View::json(['error' => $plan['error']], 422);
            return;
        }
        $token = bin2hex(random_bytes(12));
        DB::run('INSERT INTO trips (token, user_id, destination_id, title, params, plan) VALUES (?, NULL, ?, ?, ?, ?)', [
            $token, $plan['place']['id'], mb_substr($plan['title'], 0, 190), json_encode($q), json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        $this->remember($token);
        $this->writeFacts($token, $plan);
        \App\Services\Stats::event('trip', (string) ($plan['place']['name'] ?? ''), '/plan');
        View::json(['token' => $token, 'url' => '/trip/' . $token]);
    }

    /** GET /trip/{token} */
    public function show(string $token): void
    {
        $t = $this->find($token);
        if (!$t) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Trip not found']);
            return;
        }
        header('X-Robots-Tag: noindex');
        $plan = json_decode((string) $t['plan'], true);
        $facts = STORAGE_PATH . '/plans/' . $t['token'] . '.txt';
        if (!is_file($facts)) {
            $this->writeFacts($t['token'], $plan);
        } else {
            @touch($facts); // the overview endpoint only reads recent facts
        }
        View::render('trip/show', [
            'trip' => $t,
            'plan' => $plan,
            'heroPhotos' => self::heroPhotos($plan),
            'canEdit' => $this->canEdit($t),
            'owner' => $t['user_id'] !== null && (int) $t['user_id'] === Auth::id(),
            'member' => Auth::id() !== null,
            'ai' => \App\Services\Settings::isSet('ai_api_key') && is_file(STORAGE_PATH . '/plans/' . $t['token'] . '.txt'),
            'stayPartners' => array_map(static fn($p) => ['slug' => $p['slug'], 'name' => $p['name']], \App\Repos\Partners::live('hotels')),
            'title' => $plan['title'] . ' | inoutin',
            'description' => 'A day-by-day plan for ' . $plan['place']['name'] . ' made with inoutin.',
            'robots' => 'noindex',
        ]);
    }

    /**
     * Photos for the trip's banner: the destination's own photo (looked up again, as it may have one by now),
     * then photos of the places in the plan, then the nearest destination with a photo. Up to four.
     */
    private static function heroPhotos(array $plan): array
    {
        $out = [];
        $add = static function (?string $src, string $name) use (&$out): void {
            if ($src && !isset($out[$src]) && count($out) < 4) {
                $out[$src] = ['src' => $src, 'name' => $name];
            }
        };
        $p = $plan['place'] ?? [];
        try {
            if (!empty($p['id'])) {
                $d = \App\Repos\Places::byId((int) $p['id']);
                if ($d && $d['image_file']) {
                    $add('/media/d/' . (int) $d['id'], (string) $p['name']);
                }
            }
            $add($p['photo'] ?? null, (string) ($p['name'] ?? ''));
            foreach ($plan['days'] ?? [] as $day) {
                foreach ($day['items'] ?? [] as $it) {
                    if (($it['kind'] ?? '') === 'place') {
                        $add($it['photo'] ?? null, (string) ($it['name'] ?? ''));
                    }
                }
            }
            foreach ($plan['ideas'] ?? [] as $it) {
                $add($it['photo'] ?? null, (string) ($it['name'] ?? ''));
            }
            if (!$out && isset($p['lat'], $p['lon']) && $p['lat'] !== null) {
                $lat = (float) $p['lat'];
                $lon = (float) $p['lon'];
                $n = DB::run('SELECT id, name FROM destinations WHERE image_file IS NOT NULL AND image_license IS NOT NULL AND lat BETWEEN ? AND ? AND lon BETWEEN ? AND ?
                              ORDER BY (lat - ?) * (lat - ?) + (lon - ?) * (lon - ?) LIMIT 1', [$lat - 1.5, $lat + 1.5, $lon - 1.5, $lon + 1.5, $lat, $lat, $lon, $lon])->fetch();
                if ($n) {
                    $add('/media/d/' . (int) $n['id'], (string) $n['name']);
                }
            }
        } catch (\Throwable $e) {
            error_log('trip hero: ' . $e->getMessage());
        }
        return array_values($out);
    }

    /** POST /api/trip/{token}/edit {layout: [[ "a12", ... ], ...]} : rebuild with the traveller's own order */
    public function edit(string $token): void
    {
        if (!$this->sameSite()) {
            View::json(['error' => 'forbidden'], 403);
            return;
        }
        $t = $this->find($token);
        if (!$t || !$this->canEdit($t)) {
            View::json(['error' => 'You can only change trips you made or kept.'], 403);
            return;
        }
        if (Throttle::tooMany('trip-edit', Throttle::ip(), 120, 60)) {
            View::json(['error' => 'Too many changes at once. Please wait a moment.'], 429);
            return;
        }
        $in = json_decode((string) file_get_contents('php://input'), true);
        $params = json_decode((string) $t['params'], true);
        if (!is_array($in) || !is_array($in['layout'] ?? null) || !is_array($params)) {
            View::json(['error' => 'bad request'], 422);
            return;
        }
        $params['layout'] = $in['layout'];
        $q = Itinerary::input(['dest' => ['id' => $params['dest_id'], 'lat' => $params['lat'], 'lon' => $params['lon'], 'label' => $params['label'], 'country' => $params['cc']]] + $params);
        if ($q === null) {
            View::json(['error' => 'bad request'], 422);
            return;
        }
        $q['days'] = max(1, min(14, count($q['layout'])));
        Throttle::hit('trip-edit', Throttle::ip());
        $plan = Itinerary::build($q);
        if (isset($plan['error'])) {
            View::json(['error' => $plan['error']], 422);
            return;
        }
        DB::run('UPDATE trips SET ai_text = NULL, title = ?, params = ?, plan = ? WHERE id = ?', [mb_substr($plan['title'], 0, 190), json_encode($q), json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $t['id']]);
        $this->writeFacts($t['token'], $plan);
        View::json(['ok' => true]);
    }

    /** POST /api/trip/{token}/save : keep it in My trips (members) */
    public function save(string $token): void
    {
        if (!$this->sameSite()) {
            View::json(['error' => 'forbidden'], 403);
            return;
        }
        $t = $this->find($token);
        if (!$t) {
            View::json(['error' => 'not found'], 404);
            return;
        }
        $uid = Auth::id();
        if ($uid === null) {
            View::json(['signin' => '/signin?next=' . rawurlencode('/trip/' . $t['token'])], 401);
            return;
        }
        if ($t['user_id'] !== null && (int) $t['user_id'] !== $uid) {
            // someone else's kept trip: keep a copy of your own
            $copy = bin2hex(random_bytes(12));
            DB::run('INSERT INTO trips (token, user_id, destination_id, title, params, plan, saved_at) SELECT ?, ?, destination_id, title, params, plan, UTC_TIMESTAMP() FROM trips WHERE id = ?', [$copy, $uid, $t['id']]);
            View::json(['ok' => true, 'url' => '/trip/' . $copy]);
            return;
        }
        if (Throttle::tooMany('trip-save', 'u' . $uid, 200, 1440)) {
            View::json(['error' => 'You have kept a lot of trips today.'], 429);
            return;
        }
        Throttle::hit('trip-save', 'u' . $uid);
        DB::run('UPDATE trips SET user_id = ?, saved_at = COALESCE(saved_at, UTC_TIMESTAMP()) WHERE id = ?', [$uid, $t['id']]);
        View::json(['ok' => true]);
    }

    /** POST /api/trip/{token}/delete : members remove a kept trip */
    public function delete(string $token): void
    {
        if (!$this->sameSite()) {
            View::json(['error' => 'forbidden'], 403);
            return;
        }
        $t = $this->find($token);
        $uid = Auth::id();
        if (!$t || $uid === null || (int) $t['user_id'] !== $uid) {
            View::json(['error' => 'not found'], 404);
            return;
        }
        DB::run('DELETE FROM trips WHERE id = ?', [$t['id']]);
        @unlink(STORAGE_PATH . '/plans/' . $t['token'] . '.txt');
        View::json(['ok' => true, 'url' => '/account#trips']);
    }

    /** GET /trip/{token}/calendar.ics : the plan's stops as calendar events (plans with dates only) */
    public function calendar(string $token): void
    {
        $t = $this->find($token);
        $plan = $t ? json_decode((string) $t['plan'], true) : null;
        if (!$plan || empty($plan['start'])) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Trip not found']);
            return;
        }
        $esc = static fn(string $v) => str_replace(["\\", ';', ',', "\r", "\n"], ['\\\\', '\\;', '\\,', '', '\\n'], $v);
        $fold = static function (string $line): string {
            $out = '';
            while (strlen($line) > 74) {
                $cut = 74;
                while ($cut > 1 && (ord($line[$cut]) & 0xC0) === 0x80) { // never split a UTF-8 character
                    $cut--;
                }
                $out .= substr($line, 0, $cut) . "\r\n ";
                $line = substr($line, $cut);
            }
            return $out . $line;
        };
        $base = \App\Services\Seo::base();
        $stamp = gmdate('Ymd\THis\Z');
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//inoutin//Trip plan//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
                  'X-WR-CALNAME:' . $esc($plan['title'])];
        $start = new \DateTimeImmutable($plan['start']);
        foreach ($plan['days'] as $i => $d) {
            $date = $start->modify("+{$i} day")->format('Y-m-d');
            foreach ($d['items'] as $it) {
                if ($it['kind'] !== 'place' || !preg_match('/^\d{2}:\d{2}$/', (string) $it['at'])) {
                    continue;
                }
                $from = new \DateTimeImmutable($date . ' ' . $it['at']);
                $to = $from->modify('+' . max(15, (int) $it['stay']) . ' minutes');
                $desc = ($it['leg'] ? ($it['leg']['mode'] === 'walk' ? $it['leg']['min'] . ' min walk' : $it['leg']['min'] . ' min by road') . ' from the previous stop. ' : '')
                    . 'Day ' . $d['n'] . ' of ' . $plan['title'] . '. ' . $base . $it['url'];
                array_push($lines, 'BEGIN:VEVENT',
                    'UID:' . $t['token'] . '-' . $d['n'] . '-' . preg_replace('/[^a-z0-9]/i', '', (string) $it['key']) . '@inoutin.com',
                    'DTSTAMP:' . $stamp,
                    'DTSTART:' . $from->format('Ymd\THis'),
                    'DTEND:' . $to->format('Ymd\THis'),
                    'SUMMARY:' . $esc($it['name']),
                    'LOCATION:' . $esc($it['name'] . ($it['area'] ? ', ' . $it['area'] : '')),
                    'GEO:' . $it['lat'] . ';' . $it['lon'],
                    'DESCRIPTION:' . $esc($desc),
                    'URL:' . $base . $it['url'],
                    'END:VEVENT');
            }
        }
        $lines[] = 'END:VCALENDAR';
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9-]+/', '-', strtolower($plan['title'])) . '.ics"');
        header('X-Robots-Tag: noindex');
        echo implode("\r\n", array_map($fold, $lines)) . "\r\n";
    }

    /* ---------------------------------------------------------------- helpers */

    private function find(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{24}$/', $token)) {
            return null;
        }
        $t = DB::run('SELECT * FROM trips WHERE token = ?', [$token])->fetch();
        if (!$t || ($t['saved_at'] === null && strtotime((string) $t['created_at'] . ' UTC') < time() - 30 * 86400)) {
            return null;
        }
        return $t;
    }

    private function canEdit(array $t): bool
    {
        if ($t['user_id'] !== null) {
            return (int) $t['user_id'] === Auth::id();
        }
        return Session::resume() && in_array($t['token'], (array) ($_SESSION['trips'] ?? []), true);
    }

    private function remember(string $token): void
    {
        Session::start();
        $list = (array) ($_SESSION['trips'] ?? []);
        $list[] = $token;
        $_SESSION['trips'] = array_slice($list, -30);
    }

    /** Facts for the AI write-up (kept a day, like day plans) */
    private function writeFacts(string $token, array $plan): void
    {
        $dir = STORAGE_PATH . '/plans';
        if (!is_dir($dir)) {
            @mkdir($dir, 0770, true);
        }
        @file_put_contents("{$dir}/{$token}.txt", Itinerary::facts($plan));
    }

    /** A few well-known places with things to do, for one-tap ideas */
    private static function popular(): array
    {
        $rows = DB::run("SELECT d.id, d.name, c.name AS country, c.iso2, IF(d.image_license IS NULL, NULL, d.image_file) AS image_file
                         FROM destinations d JOIN countries c ON c.id = d.country_id
                         WHERE d.category = 'cities' AND d.attr_count >= 8 AND d.image_license IS NOT NULL ORDER BY d.sitelinks DESC LIMIT 8")->fetchAll();
        return array_map(static fn($r) => ['id' => (int) $r['id'], 'label' => $r['name'], 'detail' => $r['country'], 'country' => $r['iso2'], 'photo' => '/media/d/' . (int) $r['id']], $rows);
    }

    private function sameSite(): bool
    {
        $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        return $origin !== '' && $host !== '' && parse_url($origin, PHP_URL_HOST) === explode(':', $host)[0]
            && str_starts_with((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json');
    }
}
