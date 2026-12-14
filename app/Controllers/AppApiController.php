<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\View;
use App\Repos\Places;
use App\Repos\Posts;
use App\Repos\Restaurants;
use App\Repos\Reviews;
use App\Repos\Things;
use App\Repos\Users;
use App\Services\Itinerary;
use App\Services\Planner;
use App\Services\Throttle;

/**
 * JSON API for the inoutin Android app: /api/app/v1/...
 * The app signs in with a bearer token (see Auth::fromBearer). Same rules as the website: the same
 * review checks, sign-up checks, rate limits and data. Photos always come with their author and licence.
 */
final class AppApiController
{
    public const VERSION = 1;
    private const MIN_APP_BUILD = 1;

    public function __construct()
    {
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        Auth::fromBearer();
    }

    /* ------------------------------------------------------------------ basics */

    /** GET config : choices the app shows in its forms, and legal links */
    public function config(): void
    {
        $this->ok([
            'api' => self::VERSION, 'min_build' => self::MIN_APP_BUILD, 'base' => $this->base(),
            'links' => ['privacy' => $this->abs('/privacy'), 'terms' => $this->abs('/terms'), 'guidelines' => $this->abs('/review-guidelines'),
                        'credits' => $this->abs('/credits'), 'money' => $this->abs('/privacy#who-we-share-it-with'), 'delete_account' => $this->abs('/account#data')],
            'who' => Itinerary::WHO,
            'pace' => ['relaxed' => 'Relaxed (2 a day)', 'balanced' => 'Balanced (3 a day)', 'packed' => 'Packed (4 a day)'],
            'vibes' => Planner::VIBE_LABELS,
            'transport' => ['car' => 'Car', 'two-wheeler' => 'Two-wheeler', 'transit' => 'Bus or train', 'cab' => 'Taxi'],
            'slots' => ['morning' => 'Morning', 'afternoon' => 'Afternoon', 'evening' => 'Evening', 'full' => 'Full day'],
            'trip_types' => Reviews::TRIP_TYPES,
        ]);
    }

    /** GET home : featured places, top things to do and the latest blog posts */
    public function home(): void
    {
        $featured = DB::run("SELECT d.id, d.name, c.name AS country, c.iso2, d.attr_count, d.rating_avg, d.rating_count,
                                    d.image_author, d.image_license, d.image_license_url, (d.image_license IS NOT NULL AND d.image_file IS NOT NULL) AS has_photo
                               FROM destinations d JOIN countries c ON c.id = d.country_id
                              WHERE d.category = 'cities' AND d.image_license IS NOT NULL AND d.image_file IS NOT NULL
                              ORDER BY d.sitelinks DESC LIMIT 12")->fetchAll();
        $things = DB::run("SELECT a.id, a.name, a.category, a.heritage, a.rating_avg, a.rating_count, d.name AS dest_name, c.name AS country,
                                  a.image_author, a.image_license, a.image_license_url, (a.image_license IS NOT NULL AND a.image_file IS NOT NULL) AS has_photo
                             FROM attractions a JOIN countries c ON c.id = a.country_id LEFT JOIN destinations d ON d.id = a.destination_id
                            WHERE a.image_license IS NOT NULL AND a.image_file IS NOT NULL
                            ORDER BY a.heritage DESC, a.sitelinks DESC LIMIT 10")->fetchAll();
        [$posts] = Posts::live(null, null, 1, 4);
        $this->ok([
            'featured' => array_map([$this, 'destCard'], $featured),
            'things' => array_map([$this, 'thingCard'], $things),
            'posts' => array_map([$this, 'postCard'], $posts),
        ]);
    }

    /** GET search?q= : destinations, things to do and restaurants by name */
    public function search(): void
    {
        $q = trim(preg_replace('/\s+/', ' ', (string) ($_GET['q'] ?? '')));
        if (mb_strlen($q) < 2 || mb_strlen($q) > 60) {
            $this->ok(['destinations' => [], 'things' => [], 'restaurants' => []]);
            return;
        }
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
        $dest = DB::run("SELECT d.id, d.name, c.name AS country, c.iso2, d.attr_count, d.rating_avg, d.rating_count,
                                d.image_author, d.image_license, d.image_license_url, (d.image_license IS NOT NULL AND d.image_file IS NOT NULL) AS has_photo
                           FROM destinations d JOIN countries c ON c.id = d.country_id
                          WHERE d.name LIKE ? OR d.name LIKE ?
                          ORDER BY (d.name = ?) DESC, (d.name LIKE ?) DESC, d.sitelinks DESC LIMIT 10", [$like . '%', '% ' . $like . '%', $q, $like . '%'])->fetchAll();
        $things = DB::run("SELECT a.id, a.name, a.category, a.heritage, a.rating_avg, a.rating_count, d.name AS dest_name, c.name AS country,
                                  a.image_author, a.image_license, a.image_license_url, (a.image_license IS NOT NULL AND a.image_file IS NOT NULL) AS has_photo
                             FROM attractions a JOIN countries c ON c.id = a.country_id LEFT JOIN destinations d ON d.id = a.destination_id
                            WHERE a.name LIKE ? OR a.name LIKE ? ORDER BY (a.name = ?) DESC, a.sitelinks DESC LIMIT 10", [$like . '%', '% ' . $like . '%', $q])->fetchAll();
        $rest = DB::run("SELECT r.id, r.name, r.cuisine, r.kind, r.rating_avg, r.rating_count, d.name AS dest_name, c.name AS country,
                                r.image_author, r.image_license, r.image_license_url, (r.image_license IS NOT NULL AND r.image_file IS NOT NULL) AS has_photo
                           FROM restaurants r JOIN countries c ON c.id = r.country_id LEFT JOIN destinations d ON d.id = r.destination_id
                          WHERE r.name LIKE ? ORDER BY (r.name = ?) DESC, r.score DESC LIMIT 8", [$like . '%', $q])->fetchAll();
        $this->ok(['destinations' => array_map([$this, 'destCard'], $dest), 'things' => array_map([$this, 'thingCard'], $things), 'restaurants' => array_map([$this, 'restCard'], $rest)]);
    }

    /** GET countries : every country with places, by continent */
    public function countries(): void
    {
        $out = [];
        foreach (Places::countriesByContinent() as $continent => $list) {
            $out[] = ['continent' => $continent, 'countries' => array_map(fn($c) => [
                'slug' => $c['slug'], 'name' => $c['name'], 'iso2' => $c['iso2'], 'places' => (int) $c['dest_count'],
                'photo' => !empty($c['cover_id']) ? $this->abs('/media/d/' . (int) $c['cover_id']) : null,
            ], $list)];
        }
        $this->ok(['continents' => $out]);
    }

    /** GET countries/{slug} : a country's destinations */
    public function country(string $slug): void
    {
        $c = Places::country($slug);
        if (!$c) {
            $this->fail(404, 'That country is not on inoutin.');
            return;
        }
        $rows = DB::run("SELECT d.id, d.name, ? AS country, ? AS iso2, d.attr_count, d.rating_avg, d.rating_count, d.category,
                                d.image_author, d.image_license, d.image_license_url, (d.image_license IS NOT NULL AND d.image_file IS NOT NULL) AS has_photo
                           FROM destinations d WHERE d.country_id = ? ORDER BY d.rank_in_country, d.sitelinks DESC LIMIT 200", [$c['name'], $c['iso2'], $c['id']])->fetchAll();
        $this->ok(['country' => ['slug' => $c['slug'], 'name' => $c['name'], 'iso2' => $c['iso2'], 'capital' => $c['capital']], 'destinations' => array_map([$this, 'destCard'], $rows)]);
    }

    /* ----------------------------------------------------------------- places */

    /** GET destinations/{id} */
    public function destination(string $id): void
    {
        $d = ctype_digit($id) ? Places::byId((int) $id) : null;
        if (!$d) {
            $this->fail(404, 'That place is not on inoutin.');
            return;
        }
        [$things] = Things::list('destination', (int) $d['id'], null, 1, 12);
        [$rest, $restTotal] = Restaurants::forDest($d, [], 1, 8);
        [$reviews, $total] = Reviews::forSubject('destination', (int) $d['id'], 'recent', 1, Auth::id());
        $posts = Posts::forDestination((int) $d['id'], 3);
        $this->ok([
            'id' => (int) $d['id'], 'name' => $d['name'], 'country' => $d['country_name'], 'country_slug' => $d['country_slug'],
            'type' => $d['type_label'] ?: null, 'description' => $d['description'] ? ucfirst((string) $d['description']) : null,
            'summary' => $d['summary'] ?: null, 'lat' => (float) $d['lat'], 'lon' => (float) $d['lon'],
            'photo' => $this->photo('d', $d), 'url' => $this->abs('/destinations/' . $d['country_slug'] . '/' . $d['slug']),
            'rating' => $this->rating($d), 'things_count' => (int) $d['attr_count'], 'restaurants_count' => (int) $restTotal,
            'things' => array_map(fn($a) => $this->thingCard($a + ['dest_name' => $d['name'], 'country' => $d['country_name']]), $this->withCredit('attractions', $things)),
            'restaurants' => array_map(fn($r) => $this->restCard($r + ['dest_name' => $r['town'] ?? $d['name'], 'country' => $d['country_name']]), $this->withCredit('restaurants', $rest)),
            'reviews' => ['total' => $total, 'items' => array_map([$this, 'review'], $reviews), 'mine' => $this->mine('destination', (int) $d['id'])],
            'posts' => array_map([$this, 'postCard'], $posts),
        ]);
    }

    /** GET destinations/{id}/things?page=&category= */
    public function destinationThings(string $id): void
    {
        $d = ctype_digit($id) ? Places::byId((int) $id) : null;
        if (!$d) {
            $this->fail(404, 'That place is not on inoutin.');
            return;
        }
        $cat = isset($_GET['category']) && preg_match('/^[a-z-]{2,30}$/', (string) $_GET['category']) ? (string) $_GET['category'] : null;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        [$rows, $total] = Things::list('destination', (int) $d['id'], $cat, $page, 24);
        $this->ok(['total' => $total, 'page' => $page, 'more' => $page * 24 < $total, 'categories' => Things::categoryCounts('destination', (int) $d['id']),
                   'items' => array_map(fn($a) => $this->thingCard($a + ['dest_name' => $d['name'], 'country' => $d['country_name']]), $this->withCredit('attractions', $rows))]);
    }

    /** GET destinations/{id}/restaurants?page= */
    public function destinationRestaurants(string $id): void
    {
        $d = ctype_digit($id) ? Places::byId((int) $id) : null;
        if (!$d) {
            $this->fail(404, 'That place is not on inoutin.');
            return;
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));
        [$rows, $total] = Restaurants::forDest($d, [], $page, 24);
        $this->ok(['total' => $total, 'page' => $page, 'more' => $page * 24 < $total,
                   'items' => array_map(fn($r) => $this->restCard($r + ['dest_name' => $r['town'] ?? $d['name'], 'country' => $d['country_name']]), $this->withCredit('restaurants', $rows))]);
    }

    /** GET things/{id} */
    public function thing(string $id): void
    {
        $a = ctype_digit($id) ? DB::run('SELECT a.*, c.name AS country, c.slug AS country_slug, d.id AS dest_id, d.name AS dest_name
                                            FROM attractions a JOIN countries c ON c.id = a.country_id LEFT JOIN destinations d ON d.id = a.destination_id
                                           WHERE a.id = ?', [(int) $id])->fetch() : null;
        if (!$a) {
            $this->fail(404, 'That place is not on inoutin.');
            return;
        }
        [$reviews, $total] = Reviews::forSubject('attraction', (int) $a['id'], 'recent', 1, Auth::id());
        $near = Things::nearby($a, 6);
        $this->ok([
            'id' => (int) $a['id'], 'name' => $a['name'], 'category' => $a['category'], 'type' => $a['type_label'] ?: null,
            'heritage' => (bool) $a['heritage'], 'description' => $a['description'] ? ucfirst((string) $a['description']) : null,
            'summary' => $a['summary'] ?: null, 'website' => $this->safeUrl($a['website']),
            'lat' => $a['lat'] !== null ? (float) $a['lat'] : null, 'lon' => $a['lon'] !== null ? (float) $a['lon'] : null,
            'destination' => $a['dest_id'] ? ['id' => (int) $a['dest_id'], 'name' => $a['dest_name']] : null, 'country' => $a['country'],
            'photo' => $this->photo('a', $a), 'url' => $this->abs('/things-to-do/' . $a['country_slug'] . '/' . $a['slug']), 'rating' => $this->rating($a),
            'reviews' => ['total' => $total, 'items' => array_map([$this, 'review'], $reviews), 'mine' => $this->mine('attraction', (int) $a['id'])],
            'nearby' => array_map(fn($n) => $this->thingCard($n + ['dest_name' => $n['dest_name'] ?? null, 'country' => $a['country']]), $this->withCredit('attractions', $near)),
        ]);
    }

    /** GET restaurants/{id} */
    public function restaurant(string $id): void
    {
        $r = ctype_digit($id) ? DB::run('SELECT r.*, c.name AS country, c.slug AS country_slug, d.id AS dest_id, d.name AS dest_name
                                            FROM restaurants r JOIN countries c ON c.id = r.country_id LEFT JOIN destinations d ON d.id = r.destination_id
                                           WHERE r.id = ?', [(int) $id])->fetch() : null;
        if (!$r) {
            $this->fail(404, 'That restaurant is not on inoutin.');
            return;
        }
        [$reviews, $total] = Reviews::forSubject('restaurant', (int) $r['id'], 'recent', 1, Auth::id());
        $book = array_map(fn($b) => ['name' => $b['name'], 'url' => $this->abs('/go/' . $b['slug'] . '?r=' . (int) $r['id'] . '&src=app')], Restaurants::bookers((int) $r['id']));
        $this->ok([
            'id' => (int) $r['id'], 'name' => $r['name'], 'kind' => $r['kind'], 'cuisine' => Restaurants::cuisineLabel($r['cuisine']) ?: null,
            'diets' => Restaurants::dietLabels($r['diet']), 'address' => $r['address'] ?: null, 'phone' => $r['phone'] ?: null,
            'website' => $this->safeUrl($r['website']), 'hours' => Restaurants::hoursLines($r['opening_hours']),
            'reservation' => $r['reservation'] ?: null, 'outdoor' => $r['outdoor_seating'] ?: null, 'wheelchair' => $r['wheelchair'] ?: null,
            'lat' => (float) $r['lat'], 'lon' => (float) $r['lon'], 'description' => $r['description'] ?: null,
            'destination' => $r['dest_id'] ? ['id' => (int) $r['dest_id'], 'name' => $r['dest_name']] : null, 'country' => $r['country'],
            'photo' => $this->photo('r', $r), 'url' => $this->abs('/restaurants/' . $r['country_slug'] . '/' . $r['slug']), 'rating' => $this->rating($r),
            'book' => $book, 'map_data' => 'OpenStreetMap contributors',
            'reviews' => ['total' => $total, 'items' => array_map([$this, 'review'], $reviews), 'mine' => $this->mine('restaurant', (int) $r['id'])],
        ]);
    }

    /* ---------------------------------------------------------------- reviews */

    /** GET reviews?type=&id=&page=&sort= */
    public function reviews(): void
    {
        [$type, $id] = $this->subject((string) ($_GET['type'] ?? ''), (string) ($_GET['id'] ?? ''));
        if ($type === null) {
            $this->fail(404, 'Not found.');
            return;
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $sort = in_array($_GET['sort'] ?? '', ['recent', 'highest', 'lowest', 'helpful'], true) ? (string) $_GET['sort'] : 'recent';
        [$rows, $total] = Reviews::forSubject($type, $id, $sort, $page, Auth::id());
        $this->ok(['total' => $total, 'page' => $page, 'more' => $page * Reviews::PER_PAGE < $total, 'distribution' => Reviews::distribution($type, $id),
                   'items' => array_map([$this, 'review'], $rows)]);
    }

    /** POST reviews {type, id, rating, visit, trip_type, title, body, certify} : write or change your review */
    public function saveReview(): void
    {
        $u = $this->member();
        if (!$u) {
            return;
        }
        if (!$u['email_verified_at']) {
            $this->fail(403, 'Please confirm your email first. We can send a new link from your account.', 'email_not_confirmed');
            return;
        }
        $in = $this->body();
        [$type, $id] = $this->subject((string) ($in['type'] ?? ''), (string) ($in['id'] ?? ''));
        if ($type === null) {
            $this->fail(404, 'That place is not on inoutin.');
            return;
        }
        if (Throttle::tooMany('app-review', 'u' . $u['id'], 20, 60)) {
            $this->fail(429, 'That is a lot of reviews in one hour. Please try again later.');
            return;
        }
        $form = ['rating' => (string) ($in['rating'] ?? ''), 'visit' => (string) ($in['visit'] ?? ''), 'trip_type' => (string) ($in['trip_type'] ?? ''),
                 'title' => (string) ($in['title'] ?? ''), 'body' => (string) ($in['body'] ?? ''), 'certify' => !empty($in['certify']) ? '1' : ''];
        [$v, $errors] = Reviews::validate($form);
        if ($errors) {
            View::json(['error' => 'Please check the highlighted fields.', 'fields' => $errors], 422);
            return;
        }
        Throttle::hit('app-review', 'u' . $u['id']);
        $mine = Reviews::mine((int) $u['id'], $type, $id);
        $status = Reviews::save((int) $u['id'], $type, $id, $v, $mine);
        \App\Services\Stats::event('review', $type . ': app');
        $this->ok(['status' => $status, 'message' => $status === 'published' ? 'Thanks, your review is live.'
            : 'Thanks. Your review is waiting for a person to read it, which usually takes a day or two.']);
    }

    /** POST reviews/{id}/delete */
    public function deleteReview(string $id): void
    {
        $u = $this->member();
        if (!$u) {
            return;
        }
        $r = ctype_digit($id) ? Reviews::find((int) $id) : null;
        if (!$r || (int) $r['user_id'] !== (int) $u['id']) {
            $this->fail(404, 'Not found.');
            return;
        }
        Reviews::delete($r);
        $this->ok(['deleted' => true]);
    }

    /** POST reviews/{id}/helpful */
    public function helpful(string $id): void
    {
        $u = $this->member();
        if (!$u) {
            return;
        }
        $r = ctype_digit($id) ? Reviews::find((int) $id) : null;
        if (!$r || $r['status'] !== 'published' || (int) $r['user_id'] === (int) $u['id']) {
            $this->fail(404, 'Not found.');
            return;
        }
        Reviews::toggleVote((int) $r['id'], (int) $u['id']);
        $this->ok(['helpful' => (int) DB::run('SELECT helpful_count FROM reviews WHERE id = ?', [$r['id']])->fetchColumn()]);
    }

    /** POST reviews/{id}/report {reason, note} */
    public function report(string $id): void
    {
        $u = $this->member();
        if (!$u) {
            return;
        }
        $r = ctype_digit($id) ? Reviews::find((int) $id) : null;
        $in = $this->body();
        $reason = (string) ($in['reason'] ?? '');
        if (!$r || !isset(Reviews::REPORT_REASONS[$reason]) || (int) $r['user_id'] === (int) $u['id']) {
            $this->fail(422, 'Choose a reason.');
            return;
        }
        $note = trim(mb_substr((string) ($in['note'] ?? ''), 0, 500));
        Reviews::report($r, (int) $u['id'], $reason, $note === '' ? null : $note);
        $this->ok(['message' => 'Thanks for letting us know. A person will look at this review.']);
    }

    /* ------------------------------------------------------------------ trips */

    /** POST trips {dest:{id}, days, start, who, vibe[], pace} : build a multi-day plan */
    public function buildTrip(): void
    {
        if (Throttle::tooMany('trip', Throttle::ip(), 30, 60)) {
            $this->fail(429, 'You have built a lot of trips in the last hour. Please try again a little later.');
            return;
        }
        $q = Itinerary::input($this->body());
        if ($q === null) {
            $this->fail(422, 'Choose where you are going first.');
            return;
        }
        $q['layout'] = null;
        Throttle::hit('trip', Throttle::ip());
        $plan = Itinerary::build($q);
        if (isset($plan['error'])) {
            $this->fail(422, (string) $plan['error']);
            return;
        }
        $token = bin2hex(random_bytes(12));
        $uid = Auth::id();
        DB::run('INSERT INTO trips (token, user_id, destination_id, title, params, plan) VALUES (?, ?, ?, ?, ?, ?)', [
            $token, $uid, $plan['place']['id'], mb_substr($plan['title'], 0, 190), json_encode($q), json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        \App\Services\Stats::event('trip', (string) ($plan['place']['name'] ?? '') . ' (app)');
        $this->ok($this->tripOut(['token' => $token, 'saved_at' => null, 'user_id' => $uid] , $plan));
    }

    /** GET trips/{token} */
    public function trip(string $token): void
    {
        $t = $this->findTrip($token);
        if (!$t) {
            $this->fail(404, 'This trip has expired or was removed.');
            return;
        }
        $this->ok($this->tripOut($t, json_decode((string) $t['plan'], true) ?: []));
    }

    /** POST trips/{token}/edit {layout:[["a12",...],...]} : the traveller's own order */
    public function editTrip(string $token): void
    {
        $t = $this->findTrip($token);
        $uid = Auth::id();
        if (!$t || $uid === null || (int) $t['user_id'] !== $uid) {
            $this->fail(403, 'You can only change trips you made or kept.');
            return;
        }
        $in = $this->body();
        $params = json_decode((string) $t['params'], true);
        if (!is_array($in['layout'] ?? null) || !is_array($params)) {
            $this->fail(422, 'Bad request.');
            return;
        }
        $params['layout'] = $in['layout'];
        $q = Itinerary::input(['dest' => ['id' => $params['dest_id'], 'lat' => $params['lat'], 'lon' => $params['lon'], 'label' => $params['label'], 'country' => $params['cc']]] + $params);
        if ($q === null) {
            $this->fail(422, 'Bad request.');
            return;
        }
        $q['days'] = max(1, min(14, count($q['layout'])));
        $plan = Itinerary::build($q);
        if (isset($plan['error'])) {
            $this->fail(422, (string) $plan['error']);
            return;
        }
        DB::run('UPDATE trips SET ai_text = NULL, title = ?, params = ?, plan = ? WHERE id = ?', [mb_substr($plan['title'], 0, 190), json_encode($q), json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $t['id']]);
        $t['saved_at'] = $t['saved_at'];
        $this->ok($this->tripOut($t, $plan));
    }

    /** POST trips/{token}/save : keep it in My trips */
    public function saveTrip(string $token): void
    {
        $u = $this->member();
        if (!$u) {
            return;
        }
        $t = $this->findTrip($token);
        if (!$t) {
            $this->fail(404, 'This trip has expired or was removed.');
            return;
        }
        if ($t['user_id'] !== null && (int) $t['user_id'] !== (int) $u['id']) {
            $copy = bin2hex(random_bytes(12));
            DB::run('INSERT INTO trips (token, user_id, destination_id, title, params, plan, saved_at) SELECT ?, ?, destination_id, title, params, plan, UTC_TIMESTAMP() FROM trips WHERE id = ?', [$copy, $u['id'], $t['id']]);
            $this->ok(['token' => $copy, 'saved' => true]);
            return;
        }
        DB::run('UPDATE trips SET user_id = ?, saved_at = COALESCE(saved_at, UTC_TIMESTAMP()) WHERE id = ?', [$u['id'], $t['id']]);
        $this->ok(['token' => $t['token'], 'saved' => true]);
    }

    /** POST trips/{token}/delete */
    public function deleteTrip(string $token): void
    {
        $u = $this->member();
        if (!$u) {
            return;
        }
        $t = $this->findTrip($token);
        if (!$t || (int) $t['user_id'] !== (int) $u['id']) {
            $this->fail(404, 'Not found.');
            return;
        }
        DB::run('DELETE FROM trips WHERE id = ?', [$t['id']]);
        $this->ok(['deleted' => true]);
    }

    /** GET me/trips */
    public function myTrips(): void
    {
        $u = $this->member();
        if (!$u) {
            return;
        }
        $rows = DB::run("SELECT t.token, t.title, t.params, t.saved_at, t.updated_at, d.id AS dest_id, d.name AS dest_name, c.name AS country,
                                (d.image_file IS NOT NULL AND d.image_license IS NOT NULL) AS has_photo
                           FROM trips t LEFT JOIN destinations d ON d.id = t.destination_id LEFT JOIN countries c ON c.id = d.country_id
                          WHERE t.user_id = ? AND t.saved_at IS NOT NULL ORDER BY t.updated_at DESC LIMIT 200", [$u['id']])->fetchAll();
        $this->ok(['items' => array_map(fn($t) => [
            'token' => $t['token'], 'title' => $t['title'], 'days' => (int) ((json_decode((string) $t['params'], true)['days'] ?? 0)),
            'place' => $t['dest_name'], 'country' => $t['country'], 'photo' => $t['dest_id'] && $t['has_photo'] ? $this->abs('/media/d/' . (int) $t['dest_id']) : null,
            'updated_at' => $this->iso($t['updated_at']),
        ], $rows)]);
    }

    /** POST dayout {origin:{lat,lon,label}, slot, reach, transport, who, vibe[], tz} : ideas for a day out near you */
    public function dayOut(): void
    {
        if (Throttle::tooMany('plan', Throttle::ip(), 40, 60)) {
            $this->fail(429, 'Too many plans from your connection. Please try again in a little while.');
            return;
        }
        $in = $this->body();
        $in['mode'] = 'day';
        $q = Planner::input($in);
        if ($q === null) {
            $this->fail(422, 'We need a starting point to plan from.');
            return;
        }
        Throttle::hit('plan', Throttle::ip());
        $plan = Planner::plan($q);
        $plan['results'] = array_map(fn($r) => $this->absPaths($this->ref($r)), $plan['results'] ?? []);
        $this->ok($plan);
    }

    /* ------------------------------------------------------------------- blog */

    /** GET blog?page=&category= */
    public function blog(): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $cat = isset($_GET['category']) && preg_match('/^[a-z0-9-]{2,60}$/', (string) $_GET['category']) ? (string) $_GET['category'] : null;
        [$rows, $total] = Posts::live($cat, null, $page, 12);
        $this->ok(['total' => $total, 'page' => $page, 'more' => $page * 12 < $total, 'items' => array_map([$this, 'postCard'], $rows),
                   'categories' => array_map(static fn($c) => ['slug' => $c['slug'], 'name' => $c['name']], Posts::terms('category'))]);
    }

    /** GET blog/{slug} */
    public function post(string $slug): void
    {
        $p = Posts::liveBySlug($slug);
        if (!$p) {
            $this->fail(404, 'That story is not on inoutin.');
            return;
        }
        $body = preg_replace('~(src|href)="/(?!/)~', '$1="' . $this->base() . '/', (string) $p['body']);
        $this->ok($this->postCard($p) + [
            'body_html' => $body, 'cover_credit' => $p['cover_credit'] ?: null, 'url' => $this->abs('/blog/' . $p['slug']),
            'places' => array_map(fn($pl) => ['id' => (int) $pl['id'], 'name' => $pl['name'], 'country' => $pl['country']], Posts::places((int) $p['id'])),
        ]);
    }

    /* ---------------------------------------------------------------- account */

    /** POST auth/signin {email, password, device} */
    public function signin(): void
    {
        $in = $this->body();
        $email = Users::normal((string) ($in['email'] ?? ''));
        if (Throttle::tooMany('signin', $email, 6, 15) || Throttle::tooMany('signin-ip', Throttle::ip(), 30, 15)) {
            $this->fail(429, 'Too many attempts. Please wait 15 minutes, or reset your password.');
            return;
        }
        $u = Users::byEmail($email);
        if (!$u || !password_verify((string) ($in['password'] ?? ''), $u['password_hash'])) {
            Throttle::hit('signin', $email);
            Throttle::hit('signin-ip', Throttle::ip());
            $this->fail(401, 'That email and password do not match.');
            return;
        }
        Throttle::clear('signin', $email);
        $this->ok(['token' => Auth::issueToken((int) $u['id'], (string) ($in['device'] ?? 'Android')), 'user' => $this->userOut($u)]);
    }

    /** POST auth/signup {name, email, password, adult, terms, device} */
    public function signup(): void
    {
        $in = $this->body();
        $name = trim((string) ($in['name'] ?? ''));
        $email = trim((string) ($in['email'] ?? ''));
        $pass = (string) ($in['password'] ?? '');
        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 40 || preg_match('/[<>@\/\\\\]|https?:/i', $name)) {
            $errors['name'] = 'Use 2 to 40 characters, no links or email addresses.';
        } elseif (\App\Services\BotGuard::randomName($name)) {
            $errors['name'] = 'Please enter the name you want shown on your reviews, for example Priya S or Sam Taylor.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (strlen($pass) < 10 || strlen($pass) > 200) {
            $errors['password'] = 'Use at least 10 characters.';
        }
        if (empty($in['adult']) || empty($in['terms'])) {
            $errors['terms'] = 'Please confirm both statements to create an account.';
        }
        if (Throttle::tooMany('signup', Throttle::ip(), 10, 60)) {
            $this->fail(429, 'Too many sign-ups from your connection. Please try again in an hour.');
            return;
        }
        if (!$errors && Users::byEmail($email)) {
            $errors['email'] = 'There is already an account with this email. Sign in, or reset your password.';
        }
        if (!$errors && \App\Services\BotGuard::dottedGmail($email) && \App\Services\IPzentra::risk(Throttle::ip())) {
            \App\Services\BotGuard::log('app-signup', ['score' => 4, 'reasons' => ['dotted Gmail from a risky network']], $email);
            $errors['email'] = 'Please use another email address.';
        }
        if (!$errors) {
            $bb = \App\Services\BounceBell::signupCheck($email);
            if (!$bb['allow']) {
                $errors['email'] = $bb['message'] . ($bb['suggestion'] ? ' Did you mean ' . $bb['suggestion'] . '?' : '');
            }
        }
        if ($errors) {
            View::json(['error' => 'Please check the highlighted fields.', 'fields' => $errors], 422);
            return;
        }
        Throttle::hit('signup', Throttle::ip());
        $id = Users::create($email, $name, $pass);
        Users::sendVerification(Users::byId($id));
        \App\Services\Stats::event('signup', 'app');
        $this->ok(['token' => Auth::issueToken($id, (string) ($in['device'] ?? 'Android')), 'user' => $this->userOut(Users::byId($id)),
                   'message' => 'Welcome to inoutin. We have sent a link to ' . Users::normal($email) . ' to confirm your email.']);
    }

    /** POST auth/forgot {email} */
    public function forgot(): void
    {
        $email = Users::normal((string) ($this->body()['email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && !Throttle::tooMany('forgot', $email, 3, 60) && !Throttle::tooMany('forgot-ip', Throttle::ip(), 10, 60)) {
            Throttle::hit('forgot', $email);
            Throttle::hit('forgot-ip', Throttle::ip());
            $u = Users::byEmail($email);
            if ($u) {
                $link = rtrim((string) env('APP_URL', 'https://inoutin.com'), '/') . '/reset?token=' . Users::token((int) $u['id'], 'reset', 60);
                \App\Services\Mailer::send($u['email'], 'Reset your inoutin password',
                    "Hi {$u['display_name']},\n\nSomeone asked to reset the password for your inoutin account. To choose a new password, open this link within one hour:\n\n{$link}\n\n"
                    . "If it was not you, ignore this email: your password stays the same.\n\ninoutin");
            }
        }
        $this->ok(['message' => 'If there is an inoutin account for that email, a reset link is on its way. It works for one hour.']);
    }

    /** POST auth/signout : this device's token stops working */
    public function signout(): void
    {
        $h = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        if (preg_match('/^Bearer\s+(\S+)$/', trim($h), $m)) {
            DB::run('DELETE FROM app_tokens WHERE token_hash = ?', [hash('sha256', $m[1], true)]);
        }
        $this->ok(['signed_out' => true]);
    }

    /** GET me */
    public function me(): void
    {
        $u = $this->member();
        if (!$u) {
            return;
        }
        $counts = DB::run("SELECT (SELECT COUNT(*) FROM trips WHERE user_id = ? AND saved_at IS NOT NULL) AS trips,
                                  (SELECT COUNT(*) FROM reviews WHERE user_id = ? AND status = 'published') AS live,
                                  (SELECT COUNT(*) FROM reviews WHERE user_id = ? AND status = 'pending') AS waiting", [$u['id'], $u['id'], $u['id']])->fetch();
        $this->ok(['user' => $this->userOut($u), 'counts' => array_map('intval', $counts)]);
    }

    /** GET me/reviews */
    public function myReviews(): void
    {
        $u = $this->member();
        if (!$u) {
            return;
        }
        $this->ok(['items' => array_map(fn($r) => [
            'id' => (int) $r['id'], 'type' => $r['subject_type'], 'subject_id' => (int) $r['subject_id'], 'place' => $r['subject_name'] ?: 'A place no longer listed',
            'rating' => (int) $r['rating'], 'title' => $r['title'], 'body' => $r['body'], 'visit' => substr((string) $r['visit_month'], 0, 7),
            'trip_type' => $r['trip_type'], 'status' => $r['status'], 'reason' => $r['status_reason'] ?: null, 'created_at' => $this->iso($r['created_at']),
        ], Reviews::byUser((int) $u['id']))]);
    }

    /** POST me/name {name} */
    public function setName(): void
    {
        $u = $this->member();
        if (!$u) {
            return;
        }
        $name = trim((string) ($this->body()['name'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 40 || preg_match('/[<>@\/\\\\]|https?:/i', $name)) {
            $this->fail(422, 'Use 2 to 40 characters for your name, no links or email addresses.');
            return;
        }
        DB::run('UPDATE users SET display_name = ? WHERE id = ?', [$name, $u['id']]);
        $this->ok(['user' => $this->userOut(Users::byId((int) $u['id']))]);
    }

    /** POST me/password {password, new_password} : other devices are signed out */
    public function setPassword(): void
    {
        $u = $this->member();
        if (!$u) {
            return;
        }
        $in = $this->body();
        $row = Users::byId((int) $u['id']);
        $new = (string) ($in['new_password'] ?? '');
        if (!password_verify((string) ($in['password'] ?? ''), $row['password_hash'])) {
            $this->fail(422, 'Your current password was not right.');
            return;
        }
        if (strlen($new) < 10 || strlen($new) > 200) {
            $this->fail(422, 'Use at least 10 characters for the new password.');
            return;
        }
        DB::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        DB::run('DELETE FROM app_tokens WHERE user_id = ? AND id <> ?', [$u['id'], (int) $u['token_id']]);
        $this->ok(['message' => 'Your password has been changed. Other devices have been signed out.']);
    }

    /** POST me/resend : a new email confirmation link */
    public function resend(): void
    {
        $u = $this->member();
        if (!$u) {
            return;
        }
        if ($u['email_verified_at']) {
            $this->ok(['message' => 'Your email is already confirmed.']);
            return;
        }
        if (Throttle::tooMany('verify', (string) $u['id'], 3, 60)) {
            $this->fail(429, 'We have sent several links already. Please check your spam folder, or try again in an hour.');
            return;
        }
        Throttle::hit('verify', (string) $u['id']);
        Users::sendVerification(Users::byId((int) $u['id']));
        $this->ok(['message' => 'A new link is on its way to ' . $u['email'] . '.']);
    }

    /** POST me/delete {password} : delete the account and everything linked to it (Google Play requires this in the app) */
    public function deleteAccount(): void
    {
        $u = $this->member();
        if (!$u) {
            return;
        }
        $row = Users::byId((int) $u['id']);
        if (!password_verify((string) ($this->body()['password'] ?? ''), $row['password_hash'])) {
            $this->fail(422, 'Your password was not right, so your account was not deleted.');
            return;
        }
        Users::deleteAccount((int) $u['id']);
        $this->ok(['deleted' => true, 'message' => 'Your account, reviews and trips have been deleted.']);
    }

    /* ---------------------------------------------------------------- helpers */

    private function member(): ?array
    {
        $u = Auth::user();
        if (!$u) {
            $this->fail(401, 'Please sign in.', 'signin');
            return null;
        }
        return $u;
    }

    private function body(): array
    {
        $in = json_decode((string) file_get_contents('php://input'), true);
        return is_array($in) ? $in : [];
    }

    private function ok(array $data): void
    {
        View::json($data);
    }

    private function fail(int $status, string $message, ?string $code = null): void
    {
        View::json(['error' => $message] + ($code ? ['code' => $code] : []), $status);
    }

    private function base(): string
    {
        return rtrim(\App\Services\Seo::base(), '/');
    }

    private function abs(string $path): string
    {
        return $this->base() . $path;
    }

    private function iso(?string $utc): ?string
    {
        return $utc ? gmdate('Y-m-d\TH:i:s\Z', strtotime($utc . ' UTC')) : null;
    }

    private function safeUrl(?string $u): ?string
    {
        return $u && preg_match('~^https?://~i', $u) ? $u : null;
    }

    /** [type, id] for a review subject the app names as destination, attraction or restaurant */
    private function subject(string $type, string $id): array
    {
        $tables = ['destination' => 'destinations', 'attraction' => 'attractions', 'restaurant' => 'restaurants'];
        if (!isset($tables[$type]) || !ctype_digit($id) || !DB::run("SELECT 1 FROM {$tables[$type]} WHERE id = ?", [(int) $id])->fetchColumn()) {
            return [null, 0];
        }
        return [$type, (int) $id];
    }

    private function mine(string $type, int $id): ?array
    {
        $uid = Auth::id();
        $m = $uid ? Reviews::mine($uid, $type, $id) : null;
        return $m ? ['id' => (int) $m['id'], 'rating' => (int) $m['rating'], 'title' => $m['title'], 'body' => $m['body'],
                     'visit' => substr((string) $m['visit_month'], 0, 7), 'trip_type' => $m['trip_type'], 'status' => $m['status'], 'reason' => $m['status_reason'] ?: null] : null;
    }

    private function rating(array $row): ?array
    {
        return (int) ($row['rating_count'] ?? 0) > 0 ? ['avg' => round((float) $row['rating_avg'], 1), 'count' => (int) $row['rating_count']] : null;
    }

    /** A photo with its credit, or null when there is no photo with a licence */
    private function photo(string $kind, array $row): ?array
    {
        $has = !empty($row['image_file']) && !empty($row['image_license']);
        if (!$has && empty($row['has_photo'])) {
            return null;
        }
        return ['url' => $this->abs("/media/{$kind}/" . (int) $row['id']), 'author' => trim(strip_tags((string) ($row['image_author'] ?? ''))) ?: null,
                'license' => $row['image_license'] ?? null, 'license_url' => $row['image_license_url'] ?? null];
    }

    /** List rows from the repositories lack credit columns: add them in one query */
    private function withCredit(string $table, array $rows): array
    {
        $ids = array_map(static fn($r) => (int) $r['id'], $rows);
        if (!$ids) {
            return $rows;
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $map = [];
        foreach (DB::run("SELECT id, image_author, image_license, image_license_url, (image_license IS NOT NULL AND image_file IS NOT NULL) AS has_photo FROM {$table} WHERE id IN ({$in})", $ids)->fetchAll() as $c) {
            $map[(int) $c['id']] = $c;
        }
        return array_map(static fn($r) => ($map[(int) $r['id']] ?? []) + $r, $rows);
    }

    private function destCard(array $d): array
    {
        return ['id' => (int) $d['id'], 'name' => $d['name'], 'country' => $d['country'] ?? null, 'things' => (int) ($d['attr_count'] ?? 0),
                'rating' => $this->rating($d), 'photo' => !empty($d['has_photo']) ? $this->photo('d', $d) : null];
    }

    private function thingCard(array $a): array
    {
        return ['id' => (int) $a['id'], 'name' => $a['name'], 'category' => $a['category'] ?? null, 'heritage' => !empty($a['heritage']),
                'where' => trim(implode(', ', array_filter([$a['dest_name'] ?? null, $a['country'] ?? null]))), 'rating' => $this->rating($a),
                'photo' => !empty($a['has_photo']) ? $this->photo('a', $a) : null];
    }

    private function restCard(array $r): array
    {
        return ['id' => (int) $r['id'], 'name' => $r['name'], 'cuisine' => Restaurants::cuisineLabel($r['cuisine'] ?? null) ?: null, 'kind' => $r['kind'] ?? null,
                'where' => trim(implode(', ', array_filter([$r['dest_name'] ?? null, $r['country'] ?? null]))), 'rating' => $this->rating($r),
                'photo' => !empty($r['has_photo']) ? $this->photo('r', $r) : null];
    }

    private function postCard(array $p): array
    {
        return ['slug' => $p['slug'], 'title' => $p['title'], 'excerpt' => $p['excerpt'] ?: null, 'category' => $p['category'] ?? null,
                'author' => $p['author'] ?? null, 'published_at' => $this->iso($p['publish_at'] ?? null), 'reading_min' => (int) ($p['reading_min'] ?? 1),
                'cover' => !empty($p['cover_file']) ? $this->abs('/media/b/' . $p['cover_file'] . '.jpg?s=m') : null, 'cover_alt' => $p['cover_alt'] ?? null];
    }

    private function review(array $r): array
    {
        return ['id' => (int) $r['id'], 'author' => $r['display_name'], 'author_reviews' => (int) ($r['author_reviews'] ?? 0), 'rating' => (int) $r['rating'],
                'title' => $r['title'], 'body' => $r['body'], 'visit' => substr((string) $r['visit_month'], 0, 7), 'trip_type' => $r['trip_type'] ?: null,
                'helpful' => (int) $r['helpful_count'], 'voted' => !empty($r['voted']), 'published_at' => $this->iso($r['published_at']),
                'edited' => !empty($r['edited_at']), 'mine' => Auth::id() !== null && (int) $r['user_id'] === Auth::id()];
    }

    private function userOut(array $u): array
    {
        return ['id' => (int) $u['id'], 'name' => $u['display_name'], 'email' => $u['email'], 'email_confirmed' => !empty($u['email_verified_at']),
                'member_since' => $this->iso($u['created_at'])];
    }

    private function findTrip(string $token): ?array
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

    private function tripOut(array $t, array $plan): array
    {
        $plan = $this->absPaths($plan);
        foreach (['days', 'spare'] as $k) {
            if (isset($plan[$k]) && is_array($plan[$k])) {
                $plan[$k] = array_map(fn($x) => $this->absPaths($x), $plan[$k]);
            }
        }
        foreach ($plan['days'] ?? [] as $i => $day) {
            $plan['days'][$i]['items'] = array_map(fn($x) => $this->absPaths($x), $day['items'] ?? []);
        }
        unset($plan['stay'], $plan['tours']); // hotel and tour partner offers stay on the website
        $uid = Auth::id();
        return ['token' => $t['token'], 'saved' => !empty($t['saved_at']) && $uid !== null && (int) ($t['user_id'] ?? 0) === $uid,
                'mine' => $uid !== null && (int) ($t['user_id'] ?? 0) === $uid, 'share_url' => $this->abs('/trip/' . $t['token']), 'plan' => $plan];
    }

    /** Which app screen a planner idea opens: ref_type (attraction or destination) and ref_id, from its page address */
    private function ref(array $r): array
    {
        $path = (string) ($r['url'] ?? '');
        if (preg_match('~^/things-to-do/([a-z0-9-]+)/([a-z0-9-]+)$~', $path, $m)) {
            $id = DB::run('SELECT a.id FROM attractions a JOIN countries c ON c.id = a.country_id WHERE c.slug = ? AND a.slug = ?', [$m[1], $m[2]])->fetchColumn();
            if ($id) {
                return $r + ['ref_type' => 'attraction', 'ref_id' => (int) $id];
            }
        } elseif (preg_match('~^/destinations/([a-z0-9-]+)/([a-z0-9-]+)$~', $path, $m)) {
            $id = DB::run('SELECT d.id FROM destinations d JOIN countries c ON c.id = d.country_id WHERE c.slug = ? AND d.slug = ?', [$m[1], $m[2]])->fetchColumn();
            if ($id) {
                return $r + ['ref_type' => 'destination', 'ref_id' => (int) $id];
            }
        }
        return $r;
    }

    /** Make /media and page paths in a plan item absolute so the app can load them */
    private function absPaths(array $x): array
    {
        foreach (['url', 'photo'] as $k) {
            if (isset($x[$k]) && is_string($x[$k]) && str_starts_with($x[$k], '/')) {
                $x[$k] = $this->abs($x[$k]);
            }
        }
        if (isset($x['place']) && is_array($x['place'])) {
            $x['place'] = $this->absPaths($x['place']);
        }
        return $x;
    }
}
