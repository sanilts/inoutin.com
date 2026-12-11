<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;

final class PlanController
{
    /** GET /plan : the conversational trip planner (preview, kept out of search engines until launch) */
    public function index(): void
    {
        header('X-Robots-Tag: noindex');
        $prefill = null;
        if (isset($_GET['to']) && ctype_digit((string) $_GET['to'])) {
            $d = \App\Repos\Places::byId((int) $_GET['to']);
            if ($d) {
                $prefill = ['id' => (int) $d['id'], 'label' => $d['name'], 'detail' => $d['country_name'],
                    'lat' => $d['lat'] !== null ? (float) $d['lat'] : null, 'lon' => $d['lon'] !== null ? (float) $d['lon'] : null, 'source' => 'destination'];
            }
        }
        View::render('plan', [
            'prefill'     => $prefill,
            'stay'        => array_map(static fn($p) => ['slug' => $p['slug'], 'name' => $p['name']], \App\Repos\Partners::live('hotels')),
            'title'       => 'Plan a trip | inoutin',
            'description' => 'Tell inoutin where you are, how much time you have and what you enjoy, and get a plan that fits.',
            'robots'      => 'noindex',
        ]);
    }

    /** POST /api/plan : the planner's answers in, a plan out (JSON) */
    public function api(): void
    {
        if (!$this->sameSite()) {
            View::json(['error' => 'forbidden'], 403);
            return;
        }
        if (\App\Services\Throttle::tooMany('plan', \App\Services\Throttle::ip(), 40, 60)) {
            View::json(['error' => 'Too many plans from your connection. Please try again in a little while.'], 429);
            return;
        }
        $in = json_decode((string) file_get_contents('php://input'), true);
        $q = is_array($in) ? \App\Services\Planner::input($in) : null;
        if ($q === null) {
            View::json(['error' => 'We need a starting point to plan from.'], 422);
            return;
        }
        \App\Services\Throttle::hit('plan', \App\Services\Throttle::ip());
        $plan = \App\Services\Planner::plan($q);
        // keep the facts briefly so the AI summary can only describe this plan
        $id = bin2hex(random_bytes(12));
        $dir = STORAGE_PATH . '/plans';
        if (!is_dir($dir)) {
            @mkdir($dir, 0770, true);
        }
        @file_put_contents("{$dir}/{$id}.txt", \App\Services\Planner::facts($q, $plan));
        $plan['id'] = $id;
        $plan['ai'] = \App\Services\Settings::isSet('ai_api_key') && $plan['results'] !== [];
        View::json($plan);
    }

    /** POST /api/plan/summary {id} : a short friendly write-up of a plan, by the AI set in admin */
    public function summary(): void
    {
        if (!$this->sameSite()) {
            View::json(['error' => 'forbidden'], 403);
            return;
        }
        $in = json_decode((string) file_get_contents('php://input'), true);
        $id = is_array($in) ? (string) ($in['id'] ?? '') : '';
        $file = STORAGE_PATH . '/plans/' . $id . '.txt';
        if (!preg_match('/^[a-f0-9]{24}$/', $id) || !is_file($file) || filemtime($file) < time() - 86400) {
            View::json(['error' => 'not found'], 404);
            return;
        }
        if (\App\Services\Throttle::tooMany('plan-ai', \App\Services\Throttle::ip(), 30, 60)) {
            View::json(['error' => 'busy'], 429);
            return;
        }
        \App\Services\Throttle::hit('plan-ai', \App\Services\Throttle::ip());
        $system = 'You are the friendly trip planner on inoutin.com. Write a short, warm plan in 3 to 5 sentences for the traveller, in plain English. '
            . 'Use only the facts given: never add places, prices, opening hours, distances or travel times that are not in the facts. '
            . 'Suggest which one or two picks to start with and why, using the interests and travel times. If leaving at a different time saves time, say so. '
            . 'No lists, no headings, no emojis, and never use the em dash character; use commas or full stops instead.';
        $r = \App\Services\AI::complete($system, (string) file_get_contents($file), 350);
        if (!$r['ok']) {
            View::json(['error' => 'unavailable'], 503);
            return;
        }
        View::json(['text' => trim(str_replace(['—', '–'], [',', '-'], (string) $r['text']))]);
    }

    /** Only our own pages may call the plan API (keeps the Google and AI allowance for real visitors) */
    private function sameSite(): bool
    {
        $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        return $origin !== '' && $host !== '' && parse_url($origin, PHP_URL_HOST) === explode(':', $host)[0]
            && ($_SERVER['CONTENT_TYPE'] ?? '') !== '' && str_starts_with((string) $_SERVER['CONTENT_TYPE'], 'application/json');
    }
}
