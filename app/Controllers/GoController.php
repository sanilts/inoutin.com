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
    public function go(string $partner): void
    {
        header('X-Robots-Tag: noindex, nofollow');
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
