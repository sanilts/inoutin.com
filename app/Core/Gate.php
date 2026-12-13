<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Console roles and what each may do.
 *   writer  writes blog posts and sends them for review (own posts only)
 *   editor  publishes and edits any post, categories and tags, moderates comments and reviews, sees reports
 *   admin   everything, including integrations, partners, members and roles
 */
final class Gate
{
    public const ROLES = ['member' => 'Member', 'writer' => 'Writer', 'editor' => 'Editor', 'admin' => 'Admin'];

    private const PERMS = [
        'writer' => ['console', 'blog.write'],
        'editor' => ['console', 'blog.write', 'blog.publish', 'blog.all', 'blog.terms', 'comments', 'reviews', 'reports'],
        'admin'  => ['*'],
    ];

    public static function role(): string
    {
        return (string) (Auth::user()['role'] ?? 'guest');
    }

    public static function can(string $perm): bool
    {
        $p = self::PERMS[self::role()] ?? [];
        return in_array('*', $p, true) || in_array($perm, $p, true);
    }

    /** Stop unless the signed-in person may do this (sign in first on the console) */
    public static function require(string $perm): array
    {
        $u = Auth::user();
        if (!$u) {
            redirect(cu('/signin') . '?next=' . rawurlencode((string) ($_SERVER['REQUEST_URI'] ?? cu('/'))));
        }
        if (!self::can($perm)) {
            http_response_code(403);
            View::render('console/denied', ['title' => 'Not allowed | Console', 'robots' => 'noindex, nofollow']);
            exit;
        }
        return $u;
    }
}
