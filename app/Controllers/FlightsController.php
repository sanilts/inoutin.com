<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Services\Flights;
use App\Services\Locale;

/**
 * GET /flights : flight search. With from, to and depart it shows the cheapest fares Aviasales users found recently
 * (Travelpayouts Aviasales Data API), a price strip for nearby dates, and a link to the live search.
 */
final class FlightsController
{
    public function index(): void
    {
        if (!Flights::enabled()) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Page not found']);
            return;
        }
        $q = $this->query();
        $cur = Flights::currency(Locale::currency());
        $data = ['title' => 'Cheap flights: compare fares and book | inoutin', 'q' => $q, 'currency' => $cur, 'robots' => null,
            'description' => 'Search flights to anywhere and compare the cheapest fares found by travellers in the last few days, then book on the airline or travel site.',
            'hub' => Flights::hub(Locale::country())];

        if ($q['from'] && $q['to'] && $q['depart']) {
            $from = Flights::place($q['from']);
            $to = Flights::place($q['to']);
            if ($from && $to && $from['code'] !== $to['code']) {
                $res = Flights::fares($from['code'], $to['code'], $q['depart'], $q['trip'] === 'return' ? $q['return'] : null, $cur, $q['direct'], 40);
                $rows = $res['rows'] ?? [];
                $month = null;
                $nearby = false;
                if (!$rows && ($res['ok'] ?? false)) {
                    // nothing saved for the exact dates: full fares for the closest dates instead
                    $near = Flights::nearby($from['code'], $to['code'], $q['depart'], $q['trip'] === 'return' ? $q['return'] : null, $cur, $q['direct']);
                    $rows = $near['rows'];
                    $nearby = $rows !== [];
                }
                if (!$rows && ($res['ok'] ?? false)) {
                    // nothing found for that exact day: the cheapest days in the same month
                    $month = Flights::fares($from['code'], $to['code'], substr($q['depart'], 0, 7), $q['trip'] === 'return' ? substr((string) $q['return'], 0, 7) : null, $cur, $q['direct'], 12)['rows'] ?? [];
                }
                $code = Flights::code($from['code'], $to['code'], $q['depart'], $q['trip'] === 'return' ? $q['return'] : null, $q['adults'], $q['children'], $q['infants'], $q['class']);
                $data = [
                    'title' => 'Flights from ' . $from['city'] . ' to ' . $to['city'] . ' | inoutin',
                    'description' => 'Cheapest flights from ' . $from['city'] . ' to ' . $to['city'] . ' found recently, with live prices from airlines and travel sites.',
                    'from' => $from, 'to' => $to, 'rows' => $rows, 'monthRows' => $month, 'nearby' => $nearby, 'error' => ($res['ok'] ?? false) ? null : ($res['error'] ?? 'no answer'),
                    'currency' => $res['currency'] ?? $cur, 'code' => $code, 'robots' => 'noindex, follow',
                ] + $data;
            } else {
                $data['formError'] = 'Choose where you are flying from and to from the list.';
            }
        }
        View::render('flights/index', $data);
    }

    /** GET /api/flights/places?q= : cities and airports for the search boxes */
    public function places(): void
    {
        header('Cache-Control: public, max-age=86400');
        View::json(['places' => Flights::enabled() ? Flights::suggest((string) ($_GET['q'] ?? '')) : []]);
    }

    /** GET /api/flights/calendar?from&to&month&days : cheapest price per day (days = trip length for returns) */
    public function calendar(): void
    {
        $from = strtoupper((string) ($_GET['from'] ?? ''));
        $to = strtoupper((string) ($_GET['to'] ?? ''));
        $month = (string) ($_GET['month'] ?? '');
        $days = isset($_GET['days']) && ctype_digit((string) $_GET['days']) ? max(1, min(30, (int) $_GET['days'])) : null;
        if (!Flights::enabled() || !preg_match('/^[A-Z]{3}$/', $from) || !preg_match('/^[A-Z]{3}$/', $to) || !preg_match('/^\d{4}-\d{2}$/', $month)) {
            View::json(['days' => []]);
            return;
        }
        $cur = Flights::currency(Locale::currency());
        $out = [];
        foreach (Flights::calendar($from, $to, $month, $days, $cur) as $day => $price) {
            $out[] = ['date' => $day, 'price' => $price, 'label' => Locale::money($price, $cur)];
        }
        header('Cache-Control: public, max-age=3600');
        View::json(['days' => $out, 'currency' => $cur]);
    }

    /** GET /api/flights/popular?from= : cheapest recent fares to popular destinations from a city */
    public function popular(): void
    {
        $from = strtoupper((string) ($_GET['from'] ?? ''));
        if (!Flights::enabled() || !preg_match('/^[A-Z]{3}$/', $from)) {
            View::json(['routes' => []]);
            return;
        }
        $cur = Flights::currency(Locale::currency());
        $out = [];
        foreach (Flights::popularFrom($from, $cur, 12) as $r) {
            $to = Flights::place($r['destination']);
            if (!$to) {
                continue;
            }
            $out[] = ['to' => $r['destination'], 'city' => $to['city'], 'country' => Locale::countryName($to['country']) ?? $to['country'],
                'price' => Locale::money($r['price'], $cur), 'date' => substr($r['depart'], 0, 10), 'stops' => $r['stops']];
        }
        header('Cache-Control: public, max-age=3600');
        View::json(['routes' => $out]);
    }

    /** The search, cleaned: codes, dates in range, passenger counts */
    private function query(): array
    {
        $code = static fn($v) => preg_match('/^[A-Za-z]{3}$/', (string) $v) ? strtoupper((string) $v) : '';
        $today = gmdate('Y-m-d');
        $date = static function ($v) use ($today) {
            $v = (string) $v;
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false && $v >= $today && $v <= gmdate('Y-m-d', time() + 360 * 86400) ? $v : '';
        };
        $trip = ($_GET['trip'] ?? 'return') === 'oneway' ? 'oneway' : 'return';
        $depart = $date($_GET['depart'] ?? '');
        $return = $date($_GET['return'] ?? '');
        if ($trip === 'return' && ($return === '' || ($depart !== '' && $return < $depart))) {
            $return = $depart !== '' ? gmdate('Y-m-d', strtotime($depart) + 7 * 86400) : '';
        }
        $adults = max(1, min(9, (int) ($_GET['adults'] ?? 1)));
        $children = max(0, min(8, (int) ($_GET['children'] ?? 0)));
        $infants = max(0, min($adults, (int) ($_GET['infants'] ?? 0)));
        $class = array_key_exists((string) ($_GET['class'] ?? ''), Flights::CLASSES) ? (string) $_GET['class'] : 'economy';
        return [
            'from' => $code($_GET['from'] ?? ''), 'to' => $code($_GET['to'] ?? ''),
            'fromName' => mb_substr(trim((string) ($_GET['fromName'] ?? '')), 0, 80), 'toName' => mb_substr(trim((string) ($_GET['toName'] ?? '')), 0, 80),
            'depart' => $depart, 'return' => $trip === 'return' ? $return : null, 'trip' => $trip,
            'adults' => $adults, 'children' => $children, 'infants' => $infants, 'class' => $class, 'direct' => !empty($_GET['direct']),
        ];
    }
}
