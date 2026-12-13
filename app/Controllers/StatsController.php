<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\Stats;

/** POST /s : the page-view beacon (no cookies; see App\Services\Stats) */
final class StatsController
{
    public function hit(): void
    {
        header('Cache-Control: no-store');
        header('Content-Type: application/json');
        // same site only
        $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== explode(':', $host)[0]) {
            http_response_code(403);
            echo '{}';
            return;
        }
        $raw = (string) file_get_contents('php://input', false, null, 0, 4096);
        $in = json_decode($raw, true);
        if (!is_array($in)) {
            http_response_code(400);
            echo '{}';
            return;
        }
        try {
            switch ((string) ($in['e'] ?? 'v')) {
                case 'end':
                    Stats::leave((int) ($in['v'] ?? 0), (int) ($in['s'] ?? 0));
                    echo '{}';
                    return;
                case 'v':
                    $id = Stats::view(mb_substr((string) ($in['p'] ?? '/'), 0, 1000), mb_substr((string) ($in['r'] ?? ''), 0, 1000), (int) ($in['w'] ?? 0), (string) ($in['l'] ?? ''), (int) ($in['x'] ?? 200));
                    echo json_encode(['v' => $id]);
                    return;
                default:
                    http_response_code(400);
                    echo '{}';
            }
        } catch (\Throwable $e) {
            error_log('stats: ' . $e->getMessage());
            http_response_code(204);
        }
    }
}
