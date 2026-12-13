<?php
declare(strict_types=1);

namespace App\Controllers\Console;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Gate;
use App\Core\Session;
use App\Core\View;
use App\Repos\Redirects;
use App\Repos\Users;
use App\Services\Activity;
use App\Services\Throttle;

/** Console sign-in, jobs and site health, redirects and the activity log */
final class ConsoleController
{
    private function page(string $view, array $data): void
    {
        View::render($view, $data + ['robots' => 'noindex, nofollow', 'flash' => Session::takeFlash()]);
    }

    /* ---------------------------------------------------------------- sign in on console.inoutin.com */
    public function signinForm(): void
    {
        if (Auth::user() && Gate::can('console')) {
            redirect('/');
        }
        $this->page('console/signin', ['title' => 'Sign in | inoutin console', 'email' => '', 'error' => null, 'next' => safe_next($_GET['next'] ?? null, '/')]);
    }

    public function signin(): void
    {
        $next = safe_next($_POST['next'] ?? null, '/');
        if (!Session::checkCsrf()) {
            Session::flash('That form had expired. Please try again.', 'error');
            redirect('/signin');
        }
        $email = Users::normal((string) ($_POST['email'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');
        $error = 'That email and password do not match.';
        if (Throttle::tooMany('signin', $email, 6, 15) || Throttle::tooMany('signin-ip', Throttle::ip(), 30, 15)) {
            $error = 'Too many attempts. Please wait 15 minutes.';
        } else {
            $u = Users::byEmail($email);
            if ($u && password_verify($pass, $u['password_hash'])) {
                Throttle::clear('signin', $email);
                if (!in_array($u['role'], ['writer', 'editor', 'admin'], true)) {
                    $error = 'This account does not have console access. An admin can give it a role.';
                } else {
                    Auth::login((int) $u['id']);
                    Activity::log('console.signin', $u['email']);
                    redirect($next);
                }
            } else {
                Throttle::hit('signin', $email);
                Throttle::hit('signin-ip', Throttle::ip());
            }
        }
        $this->page('console/signin', ['title' => 'Sign in | inoutin console', 'email' => $email, 'error' => $error, 'next' => $next]);
    }

    public function signout(): void
    {
        if (Session::checkCsrf()) {
            Auth::logout();
        }
        redirect('/signin');
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\nDisallow: /\n";
    }

    /* ---------------------------------------------------------------- jobs and site health */
    public function health(): void
    {
        Gate::require('admin');
        $logs = [];
        foreach ((array) glob(STORAGE_PATH . '/logs/*.log') as $f) {
            $name = basename((string) $f);
            if ($name === 'php-error.log') {
                continue;
            }
            $logs[] = ['name' => $name, 'when' => filemtime((string) $f), 'size' => filesize((string) $f), 'tail' => self::tail((string) $f, 12)];
        }
        usort($logs, static fn($a, $b) => $b['when'] <=> $a['when']);
        $meminfo = @file_get_contents('/proc/meminfo') ?: '';
        $mem = static fn(string $k) => preg_match('/^' . $k . ':\s+(\d+)/m', $meminfo, $m) ? (int) $m[1] * 1024 : null;
        $tables = [];
        foreach (['destinations', 'attractions', 'restaurants', 'reviews', 'users', 'posts', 'post_comments', 'stats_views', 'gsc_rows'] as $t) {
            try {
                $tables[$t] = (int) DB::run("SELECT COUNT(*) FROM {$t}")->fetchColumn();
            } catch (\Throwable $e) {
                $tables[$t] = null;
            }
        }
        $dbSize = (int) DB::run('SELECT COALESCE(SUM(data_length + index_length), 0) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchColumn();
        $imports = DB::run("SELECT
            (SELECT MAX(rest_at) FROM destinations) AS restaurants, (SELECT MAX(nearby_at) FROM destinations) AS nearby,
            (SELECT COUNT(*) FROM countries WHERE rest_at IS NOT NULL) AS rest_countries,
            (SELECT COUNT(*) FROM destinations WHERE rest_at IS NOT NULL) AS rest_dests,
            (SELECT MAX(day) FROM gsc_rows) AS gsc")->fetch();
        $this->page('console/health', [
            'title' => 'Jobs and health | Console',
            'logs' => $logs,
            'errors' => self::tail(STORAGE_PATH . '/logs/php-error.log', 25),
            'disk' => [@disk_total_space('/') ?: 0, @disk_free_space('/') ?: 0],
            'mem' => [$mem('MemTotal'), $mem('MemAvailable'), $mem('SwapTotal'), $mem('SwapFree')],
            'load' => function_exists('sys_getloadavg') ? sys_getloadavg() : null,
            'tables' => $tables,
            'dbSize' => $dbSize,
            'imports' => $imports,
            'revision' => trim((string) @file_get_contents(BASE_PATH . '/REVISION')),
            'php' => PHP_VERSION,
            'osmium' => trim((string) shell_exec('command -v osmium 2>/dev/null')) !== '',
        ]);
    }

    /** The last $n lines of a log file, read from the end so big logs stay cheap */
    private static function tail(string $file, int $n): array
    {
        if (!is_readable($file)) {
            return [];
        }
        $fh = fopen($file, 'r');
        $size = filesize($file);
        $read = min($size, 64 * 1024);
        fseek($fh, -$read, SEEK_END);
        $chunk = (string) fread($fh, $read);
        fclose($fh);
        $lines = array_values(array_filter(explode("\n", str_replace("\0", '', $chunk)), static fn($l) => trim($l) !== ''));
        return array_map(static fn($l) => mb_substr($l, 0, 400), array_slice($lines, -$n));
    }

    /* ---------------------------------------------------------------- redirects */
    public function redirects(): void
    {
        Gate::require('admin');
        $this->page('console/redirects', ['title' => 'Redirects | Console', 'rows' => Redirects::all()]);
    }

    public function saveRedirect(): void
    {
        $u = Gate::require('admin');
        if (!Session::checkCsrf()) {
            Session::flash('That form had expired. Please try again.', 'error');
            redirect(cb() . '/redirects');
        }
        if (ctype_digit((string) ($_POST['delete'] ?? ''))) {
            Redirects::delete((int) $_POST['delete']);
            Activity::log('redirect.delete', '#' . (int) $_POST['delete']);
            Session::flash('Redirect removed.');
        } else {
            $from = (string) ($_POST['from'] ?? '');
            $to = (string) ($_POST['to'] ?? '');
            if (preg_match('#^https?://[^/]+(/.*)?$#i', $from, $m)) {
                $from = $m[1] ?? '/'; // a full address of our own site pasted in
            }
            $err = Redirects::add($from, $to, false, (int) $u['id']);
            if ($err) {
                Session::flash($err, 'error');
            } else {
                Activity::log('redirect.add', $from, $to);
                Session::flash('Redirect saved. Anyone opening ' . $from . ' now goes to ' . $to . '.');
            }
        }
        redirect(cb() . '/redirects');
    }

    /* ---------------------------------------------------------------- activity */
    public function activity(): void
    {
        Gate::require('admin');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $this->page('console/activity', ['title' => 'Activity log | Console', 'rows' => Activity::recent(100, ($page - 1) * 100), 'page' => $page]);
    }
}
