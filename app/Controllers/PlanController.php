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
        View::render('plan', [
            'title'       => 'Plan a trip | inoutin',
            'description' => 'Tell inoutin where you are, how much time you have and what you enjoy, and get a plan that fits.',
            'robots'      => 'noindex',
        ]);
    }
}
