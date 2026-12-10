<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\View;

final class HomeController
{
    public function index(): void
    {
        View::render('home', [
            'title'       => 'inoutin: plan trips that fit your time, budget and mood',
            'description' => 'inoutin is an AI trip planner for day outings and longer holidays. Coming soon.',
        ]);
    }

    /** Uptime / deploy check: GET /health */
    public function health(): void
    {
        $db = 'down';
        try {
            DB::pdo()->query('SELECT 1');
            $db = 'up';
        } catch (\Throwable $e) {
            error_log('health: ' . $e->getMessage());
        }
        $rev = trim((string) @file_get_contents(BASE_PATH . '/REVISION')) ?: 'dev';
        View::json(['app' => 'inoutin', 'status' => $db === 'up' ? 'ok' : 'degraded', 'db' => $db, 'revision' => $rev], $db === 'up' ? 200 : 503);
    }
}
