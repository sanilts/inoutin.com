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
}
