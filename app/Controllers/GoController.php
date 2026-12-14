<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\View;
use App\Repos\Partners;

/**
 * GET /go/{partner} : count the click (anonymously) and send the traveller to the partner's site.
 * Only known partners and their own sites are possible, so this cannot be used as an open redirect.
 * Query: d (destination id) or a (attraction id) or place + lat + lng (planner); in, out (dates); ad (adults); r (rooms); src.
 */
final class GoController
{
    private const BOTS = '~bot|crawl|spider|slurp|preview|facebookexternalhit|embedly|monitor|uptime|curl|wget|python|java/|go-http|headless|lighthouse|pingdom|scrapy|httpclient|axios|node-fetch|phantom|selenium|puppeteer|playwright|okhttp|libwww|perl|ruby|php/|guzzle|apache-http~i';

    public function go(string $partner): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        if (!$this->person()) {
            $this->confirm($partner);
            return;
        }
        $this->send($partner);
    }

    /** POST /go/{partner}: the "Continue" button on the confirm page (browsers that do not say a person clicked) */
    public function confirmed(string $partner): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        $q = (string) ($_POST['q'] ?? '');
        $t = (int) ($_POST['t'] ?? 0);
        $ok = strlen($q) < 2000 && abs(time() - $t) < 3600 && preg_match(self::BOTS, (string) ($_SERVER['HTTP_USER_AGENT'] ?? '')) !== 1
            && hash_equals($this->sign($partner, $q, $t), (string) ($_POST['s'] ?? ''));
        if (!$ok) {
            $this->notFound();
            return;
        }
        parse_str($q, $get);
        $_GET = is_array($get) ? $get : [];
        $this->send($partner);
    }

    /**
     * A person in a browser clicked this: modern browsers send Sec-Fetch-User when a person clicks a link or a
     * button. Crawlers that ignore robots.txt (they followed every partner link thousands of times) do not.
     */
    private function person(): bool
    {
        if (preg_match(self::BOTS, (string) ($_SERVER['HTTP_USER_AGENT'] ?? '')) === 1 || empty($_SERVER['HTTP_USER_AGENT'])) {
            return false;
        }
        if (($_SERVER['HTTP_SEC_FETCH_USER'] ?? '') === '?1') {
            return true;
        }
        // opened from outside a page (the inoutin app's in-app browser, a typed or pasted address)
        return ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'none' && ($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '') === 'navigate';
    }

    /** Older browsers and robots: a page with a Continue button instead of a redirect, and nothing counted */
    private function confirm(string $partner): void
    {
        $p = Partners::bySlug($partner);
        if (!$p || !$p['enabled'] || preg_match(self::BOTS, (string) ($_SERVER['HTTP_USER_AGENT'] ?? '')) === 1) {
            $this->notFound();
            return;
        }
        $q = http_build_query(array_filter($_GET, static fn($v) => is_scalar($v)));
        $t = time();
        header('Cache-Control: no-store');
        View::render('pages/go-continue', [
            'title' => 'Continue to ' . $p['name'], 'name' => $p['name'], 'partner' => $p['slug'],
            'q' => $q, 't' => $t, 's' => $this->sign($p['slug'], $q, $t), 'robots' => 'noindex, nofollow',
        ]);
    }

    private function sign(string $partner, string $q, int $t): string
    {
        return hash_hmac('sha256', $partner . '|' . $q . '|' . $t, \App\Services\Settings::pepper());
    }

    private function send(string $partner): void
    {
        $p = Partners::bySlug($partner);
        if (!$p || (!$p['enabled'] && empty($_GET['test']))) {
            $this->notFound();
            return;
        }
        if ($p['kind'] === 'tours') {
            $this->tour($p);
            return;
        }
        if ($p['kind'] === 'dining') {
            $this->table($p);
            return;
        }
        if ($p['kind'] === 'flights') {
            $this->flight($p);
            return;
        }
        [$place, $country, $lat, $lng, $type, $sid, $city] = $this->where();
        if ($place === '') {
            $this->notFound();
            return;
        }
        [$in, $out] = $this->dates();
        $adults = max(1, min(30, (int) ($_GET['ad'] ?? 2)));
        $rooms = max(1, min(10, (int) ($_GET['r'] ?? 1)));
        $src = preg_replace('/[^a-z]/', '', (string) ($_GET['src'] ?? 'page')) ?: 'page';
        $url = Partners::url($p, [
            'place' => $place, 'city' => $city, 'country' => $country, 'lat' => $lat, 'lng' => $lng,
            'checkin' => $in, 'checkout' => $out, 'nights' => (int) round((strtotime($out) - strtotime($in)) / 86400),
            'adults' => $adults, 'rooms' => $rooms, 'label' => 'inoutin-' . $src . ($sid ? '-' . substr($type, 0, 1) . $sid : ''),
        ]);
        if ($url === null) {
            $this->notFound();
            return;
        }
        if (($p['via'] ?? null) === 'travelpayouts') {
            // tracked through Travelpayouts; if it cannot make the link, still send the traveller on
            $url = \App\Services\Travelpayouts::link($url, $src . ($sid ? '-' . substr((string) $type, 0, 1) . $sid : '')) ?? $url;
        }
        if (empty($_GET['test'])) {
            Partners::click((int) $p['id'], substr($src, 0, 20), $type, $sid);
            \App\Services\Stats::event('partner', $p['slug']);
        }
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        header('Location: ' . $url, true, 302);
    }

    /**
     * A flight search: c = the search code (BLR2012GOI1 style) or l = the Data API's own /search/ path for one fare.
     * Goes to our White Label when one is set up, else to Aviasales, tracked through Travelpayouts.
     */
    private function flight(array $p): void
    {
        $code = (string) ($_GET['c'] ?? '');
        $path = (string) ($_GET['l'] ?? '');
        $codeOk = static fn(string $c) => preg_match('/^[A-Z]{3}\d{4}[A-Z]{3}(\d{4})?[cwf]?\d{3}$/', $c) === 1 || preg_match('/^[A-Z]{3}\d{4}[A-Z]{3}(\d{4})?[cwf]?\d$/', $c) === 1;
        $wlUrl = \App\Services\Flights::whiteLabel();
        $wl = $wlUrl !== null && \App\Services\Flights::whiteLabelUp($wlUrl);
        $url = null;
        if ($codeOk($code)) {
            $url = \App\Services\Flights::liveUrl($code);
        } elseif (preg_match('~^/search/([A-Za-z0-9]+)(\?[A-Za-z0-9=&_.%-]*)?$~', $path, $m)) {
            $url = $wl ? \App\Services\Flights::liveUrl($m[1]) : 'https://www.aviasales.com' . $path;
        }
        if ($url === null) {
            $this->notFound();
            return;
        }
        $src = preg_replace('/[^a-z]/', '', (string) ($_GET['src'] ?? 'flights')) ?: 'flights';
        $did = ctype_digit((string) ($_GET['d'] ?? '')) ? (int) $_GET['d'] : null;
        if (parse_url($url, PHP_URL_HOST) === 'www.aviasales.com') {
            $tracked = \App\Services\Travelpayouts::link($url, $src);
            $marker = (int) \App\Services\Settings::get('tp_marker', '');
            $url = $tracked ?? ($marker > 0 ? $url . (str_contains($url, '?') ? '&' : '?') . 'marker=' . $marker : $url);
        }
        if (empty($_GET['test'])) {
            Partners::click((int) $p['id'], substr($src, 0, 20), $did ? 'destination' : null, $did);
            \App\Services\Stats::event('partner', $p['slug']);
        }
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        header('Location: ' . $url, true, 302);
    }

    /** A table booking: the partner's page for this restaurant, from the id the partner gave us for it */
    private function table(array $p): void
    {
        $rid = ctype_digit((string) ($_GET['r'] ?? '')) ? (int) $_GET['r'] : 0;
        $ref = $rid ? \App\Repos\Restaurants::ref($rid, (int) $p['id']) : null;
        $src = preg_replace('/[^a-z]/', '', (string) ($_GET['src'] ?? 'restaurant')) ?: 'restaurant';
        $url = $ref !== null ? Partners::url($p, ['ref' => $ref, 'label' => 'inoutin-' . $src . '-r' . $rid]) : null;
        if ($url === null) {
            $this->notFound();
            return;
        }
        if (empty($_GET['test'])) {
            Partners::click((int) $p['id'], substr($src, 0, 20), 'restaurant', $rid);
            \App\Services\Stats::event('partner', $p['slug']);
        }
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        header('Location: ' . $url, true, 302);
    }

    /** A Viator tour: the product link Viator gave us (with our partner IDs), never any other address */
    private function tour(array $p): void
    {
        $code = (string) ($_GET['t'] ?? '');
        $product = preg_match('/^[A-Za-z0-9_-]{2,40}$/', $code) ? \App\Services\Viator::product($code) : null;
        $src = preg_replace('/[^a-z]/', '', (string) ($_GET['src'] ?? 'page')) ?: 'page';
        $url = $product ? \App\Services\Viator::link($product, $src) : null;
        if ($url === null) {
            $this->notFound();
            return;
        }
        $type = null;
        $sid = null;
        if (ctype_digit((string) ($_GET['a'] ?? ''))) {
            [$type, $sid] = ['attraction', (int) $_GET['a']];
        } elseif (ctype_digit((string) ($_GET['d'] ?? ''))) {
            [$type, $sid] = ['destination', (int) $_GET['d']];
        }
        if (empty($_GET['test'])) {
            Partners::click((int) $p['id'], substr($src, 0, 20), $type, $sid);
            \App\Services\Stats::event('partner', $p['slug']);
        }
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        header('Location: ' . $url, true, 302);
    }

    /** [place name, country, lat, lng, subject type, subject id, town or city name] */
    private function where(): array
    {
        if (ctype_digit((string) ($_GET['a'] ?? ''))) {
            $a = DB::run('SELECT a.id, a.name, a.lat, a.lon, d.name AS dest, c.name AS country FROM attractions a JOIN countries c ON c.id = a.country_id
                          LEFT JOIN destinations d ON d.id = a.destination_id WHERE a.id = ?', [(int) $_GET['a']])->fetch();
            if ($a) {
                return [$a['name'] . ', ' . ($a['dest'] ?: $a['country']), $a['country'], $a['lat'], $a['lon'], 'attraction', (int) $a['id'], $a['dest'] ?: $a['name']];
            }
        }
        if (ctype_digit((string) ($_GET['d'] ?? ''))) {
            $d = DB::run('SELECT d.id, d.name, d.lat, d.lon, c.name AS country FROM destinations d JOIN countries c ON c.id = d.country_id WHERE d.id = ?', [(int) $_GET['d']])->fetch();
            if ($d) {
                return [$d['name'] . ', ' . $d['country'], $d['country'], $d['lat'], $d['lon'], 'destination', (int) $d['id'], $d['name']];
            }
        }
        $place = trim(mb_substr(preg_replace('/[\x00-\x1F]/', '', (string) ($_GET['place'] ?? '')), 0, 120));
        $lat = is_numeric($_GET['lat'] ?? null) ? max(-90, min(90, (float) $_GET['lat'])) : '';
        $lng = is_numeric($_GET['lng'] ?? null) ? max(-180, min(180, (float) $_GET['lng'])) : '';
        $country = trim(mb_substr(preg_replace('/[^\p{L} .\'-]/u', '', (string) ($_GET['country'] ?? '')), 0, 60));
        return [$place, $country, $lat, $lng, null, null, trim(explode(',', $place)[0])];
    }

    /** Check-in and check-out, defaulting to two nights starting in two weeks */
    private function dates(): array
    {
        $ok = static fn($s) => is_string($s) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && strtotime($s) !== false;
        $today = strtotime(gmdate('Y-m-d'));
        $in = $ok($_GET['in'] ?? null) ? strtotime($_GET['in']) : $today + 14 * 86400;
        if ($in < $today || $in > $today + 500 * 86400) {
            $in = $today + 14 * 86400;
        }
        $out = $ok($_GET['out'] ?? null) ? strtotime($_GET['out']) : $in + 2 * 86400;
        if ($out <= $in || $out > $in + 30 * 86400) {
            $out = $in + 2 * 86400;
        }
        return [gmdate('Y-m-d', $in), gmdate('Y-m-d', $out)];
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['title' => 'Page not found']);
    }
}
