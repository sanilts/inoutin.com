<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Session;
use App\Core\View;
use App\Repos\Partners;
use App\Repos\Reviews;
use App\Services\AI;
use App\Services\Mailer;
use App\Services\Routes;
use App\Services\Settings;

/** Console (console.inoutin.com, or /admin): overview, review moderation, integrations, partners, members and roles */
final class AdminController
{
    /** Integrations, partners and members: admins only */
    private function admin(): array
    {
        return \App\Core\Gate::require('admin');
    }

    private function page(string $view, array $data): void
    {
        View::render($view, $data + ['robots' => 'noindex, nofollow', 'flash' => Session::takeFlash(), 'counts' => Reviews::counts()]);
    }

    private function post(string $back): void
    {
        if (!Session::checkCsrf()) {
            Session::flash('That form had expired. Please try again.', 'error');
            redirect($back);
        }
    }

    public function dashboard(): void
    {
        $me = \App\Core\Gate::require('console');
        $G = \App\Core\Gate::class;
        $mine = $G::can('blog.all') ? null : (int) $me['id'];
        $posts = \App\Repos\Posts::statusCounts($mine);
        $recentPosts = \App\Repos\Posts::console(null, $mine)[0];
        $visits = null;
        if ($G::can('reports')) {
            $visits = DB::run("SELECT
                  (SELECT COUNT(DISTINCT visitor) FROM stats_visits WHERE day = UTC_DATE()) AS today,
                  (SELECT COUNT(*) FROM stats_views WHERE day = UTC_DATE()) AS views_today,
                  (SELECT COUNT(*) FROM stats_visits WHERE day > UTC_DATE() - INTERVAL 7 DAY) AS visits7,
                  (SELECT COUNT(DISTINCT visitor) FROM stats_visits WHERE last_at > UTC_TIMESTAMP() - INTERVAL 5 MINUTE) AS live,
                  (SELECT COUNT(*) FROM stats_events WHERE name = 'partner' AND day > UTC_DATE() - INTERVAL 7 DAY) AS partner7")->fetch();
        }
        if (!$G::can('admin')) {
            $this->page('admin/dashboard', ['title' => 'Console | inoutin', 'stats' => null, 'setup' => [], 'posts' => $posts, 'recentPosts' => $recentPosts, 'visits' => $visits, 'activity' => []]);
            return;
        }
        $stats = DB::run("SELECT (SELECT COUNT(*) FROM users) AS members, (SELECT COUNT(*) FROM users WHERE created_at > UTC_TIMESTAMP() - INTERVAL 7 DAY) AS new_members,
                                 (SELECT COUNT(*) FROM reviews WHERE status = 'published') AS reviews, (SELECT COUNT(*) FROM attractions) AS things,
                                 (SELECT COUNT(*) FROM destinations) AS destinations")->fetch();
        $setup = [];
        $setup['Email'] = Mailer::configured();
        $setup['Hotel partners (' . count(Partners::live('hotels')) . ' live)'] = count(Partners::live('hotels')) > 0;
        foreach (['ai_api_key' => 'AI', 'google_routes_key' => 'Maps and traffic', 'legal_operator' => 'Company and legal'] as $k => $label) {
            $setup[$label] = Settings::isSet($k);
        }
        $setup['Google Search Console'] = Settings::isSet('gsc_service_account');
        $setup['Console address (console.inoutin.com)'] = (string) env('CONSOLE_URL', '') !== '';
        $this->page('admin/dashboard', ['title' => 'Console | inoutin', 'stats' => $stats, 'setup' => $setup, 'posts' => $posts, 'recentPosts' => $recentPosts,
            'visits' => $visits, 'activity' => \App\Services\Activity::recent(8)]);
    }

    /* ---------------------------------------------------------------- reviews */
    public function reviews(): void
    {
        \App\Core\Gate::require('reviews');
        $tab = in_array($_GET['tab'] ?? '', ['pending', 'reported', 'recent'], true) ? $_GET['tab'] : 'pending';
        $this->page('admin/reviews', ['title' => 'Reviews | Admin', 'tab' => $tab, 'rows' => Reviews::queue($tab)]);
    }

    public function decide(string $id): void
    {
        $u = \App\Core\Gate::require('reviews');
        $this->post(cb() . '/reviews');
        $r = ctype_digit($id) ? Reviews::find((int) $id) : null;
        $action = (string) ($_POST['action'] ?? '');
        if ($r && in_array($action, ['publish', 'reject', 'remove', 'keep'], true)) {
            if ($action === 'keep') { // reports looked at, review stays up
                DB::run('UPDATE review_reports SET resolved_at = UTC_TIMESTAMP() WHERE review_id = ? AND resolved_at IS NULL', [$r['id']]);
                DB::run('UPDATE reviews SET report_count = 0 WHERE id = ?', [$r['id']]);
                Session::flash('Reports cleared. The review stays published.');
                \App\Services\Activity::log('review.keep', 'review #' . $r['id']);
            } else {
                if ($action === 'reject' && $r['status'] === 'published') {
                    $action = 'remove';
                }
                Reviews::decide($r, $action, (string) ($_POST['reason'] ?? ''), (string) ($_POST['note'] ?? ''), (int) $u['id']);
                Session::flash($action === 'publish' ? 'Published.' : 'Done. The author has been emailed the reason.');
                \App\Services\Activity::log('review.' . $action, 'review #' . $r['id'], (string) ($_POST['reason'] ?? ''));
            }
        }
        redirect(cb() . '/reviews?tab=' . rawurlencode((string) ($_POST['tab'] ?? 'pending')));
    }

    /* ---------------------------------------------------------------- integrations */
    public function settings(): void
    {
        $this->admin();
        $this->page('admin/settings', ['title' => 'Integrations | Admin']);
    }

    public function saveSettings(string $group): void
    {
        $this->admin();
        $this->post(cb() . '/settings');
        if (!isset(Settings::GROUPS[$group])) {
            redirect(cb() . '/settings');
        }
        foreach (Settings::GROUPS[$group][2] as $key => [$label, $type]) {
            $val = trim((string) ($_POST[$key] ?? ''));
            if ($type === 'secret') {
                $saved = (string) Settings::get($key, '');
                if (!empty($_POST[$key . '__clear'])) {
                    Settings::set($key, null);
                } elseif ($val !== '' && !($saved !== '' && $val === Settings::mask($saved))) { // the mask itself means keep
                    Settings::set($key, $val);
                }
                continue; // blank means keep the saved secret
            }
            if ($type === 'email' && $val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
                Session::flash("{$label}: that is not a valid email address, so it was not saved.", 'error');
                continue;
            }
            if ($type === 'number') {
                $val = $val === '' ? '' : (string) (int) $val;
            }
            if (str_starts_with($type, 'select:')) {
                $opts = [];
                foreach (explode('|', substr($type, 7)) as $o) {
                    $opts[] = explode('=', $o, 2)[0];
                }
                if (!in_array($val, $opts, true)) {
                    continue;
                }
            }
            Settings::set($key, mb_substr($val, 0, 1000));
        }
        Session::flash(Settings::GROUPS[$group][0] . ' saved.');
        \App\Services\Activity::log('settings.save', Settings::GROUPS[$group][0]);
        redirect(cb() . '/settings#' . $group);
    }

    public function testMail(): void
    {
        $u = $this->admin();
        $this->post(cb() . '/settings#mail');
        $to = trim((string) ($_POST['to'] ?? '')) ?: $u['email'];
        if (!Mailer::configured()) {
            Session::flash('No sending service is fully set up yet, so the test was written to storage/logs/mail.log instead of being sent.', 'error');
            Mailer::send($to, 'inoutin test email', 'This is a test from the inoutin admin area.');
        } elseif (Mailer::send($to, 'inoutin test email', "This is a test from the inoutin admin area.\n\nIf you can read this, email sending works.")) {
            Session::flash('Test email sent to ' . $to . ' through ' . (Mailer::driver() === 'smtp' ? 'the SMTP server' : ucfirst(Mailer::driver())) . '. Check the inbox and the spam folder.');
        } else {
            Session::flash('Sending failed: ' . (Mailer::$lastError ?? 'unknown error'), 'error');
        }
        redirect(cb() . '/settings#mail');
    }

    public function testAi(): void
    {
        $this->admin();
        $this->post(cb() . '/settings#ai');
        $r = AI::complete('You are a test. Answer in five words or fewer.', 'Say hello to the inoutin team.', 40);
        Session::flash($r['ok'] ? 'AI is connected. It replied: ' . mb_substr(trim((string) $r['text']), 0, 120) : 'AI test failed: ' . $r['error'], $r['ok'] ? 'ok' : 'error');
        redirect(cb() . '/settings#ai');
    }

    public function testRoutes(): void
    {
        $this->admin();
        $this->post(cb() . '/settings#maps');
        // MG Road to Electronic City, Bengaluru, leaving now
        $r = Routes::drive(12.9756, 77.6066, 12.8452, 77.6602);
        Session::flash($r['ok']
            ? "Google Routes is connected. MG Road to Electronic City, Bengaluru, leaving now: {$r['minutes']} min with traffic"
              . ($r['minutes_no_traffic'] !== null ? " ({$r['minutes_no_traffic']} min with empty roads)" : '') . ", {$r['km']} km."
            : 'Google Routes test failed: ' . $r['error'], $r['ok'] ? 'ok' : 'error');
        redirect(cb() . '/settings#maps');
    }

    public function testViator(): void
    {
        $this->admin();
        $this->post(cb() . '/settings#viator');
        $r = \App\Services\Viator::test();
        Session::flash($r['message'], $r['ok'] ? 'ok' : 'error');
        redirect(cb() . '/settings#viator');
    }

    public function testBounceBell(): void
    {
        $this->admin();
        $this->post(cb() . '/settings#bouncebell');
        $r = \App\Services\BounceBell::test(trim((string) ($_POST['email'] ?? '')));
        Session::flash($r['message'], $r['ok'] ? 'ok' : 'error');
        redirect(cb() . '/settings#bouncebell');
    }

    public function testIpzentra(): void
    {
        $this->admin();
        $this->post(cb() . '/settings#ipzentra');
        $r = \App\Services\IPzentra::test();
        Session::flash($r['message'], $r['ok'] ? 'ok' : 'error');
        redirect(cb() . '/settings#ipzentra');
    }

    public function testFlights(): void
    {
        $this->admin();
        $this->post(cb() . '/settings#flights');
        $r = \App\Services\Flights::test();
        Session::flash($r['message'], $r['ok'] ? 'ok' : 'error');
        redirect(cb() . '/settings#flights');
    }

    /**
     * POST /partners/check-travelpayouts : ask Travelpayouts which hotel brands (and Aviasales) this project has joined,
     * switch on the joined ones that are tracked through Travelpayouts, and say which still need joining.
     */
    public function checkTravelpayouts(): void
    {
        $this->admin();
        $this->post(cb() . '/partners');
        if (!\App\Services\Travelpayouts::configured()) {
            Session::flash('Save the Travelpayouts API token, partner ID and project ID first (Integrations, Travelpayouts).', 'error');
            redirect(cb() . '/partners');
        }
        $on = $off = [];
        foreach (Partners::all() as $p) {
            if (!in_array($p['kind'], ['hotels', 'flights'], true) || ($p['via'] ?? null) !== 'travelpayouts' || !str_starts_with((string) $p['link_template'], 'https://')) {
                continue;
            }
            $sample = $p['kind'] === 'flights' ? 'https://www.aviasales.com/search/DEL' . gmdate('dm', time() + 20 * 86400) . 'BOM1'
                : Partners::url(['affiliate_id' => '', 'wrap_template' => ''] + $p, ['place' => 'Goa, India', 'city' => 'Goa', 'country' => 'India', 'lat' => 15.3, 'lng' => 74.1,
                    'checkin' => gmdate('Y-m-d', time() + 14 * 86400), 'checkout' => gmdate('Y-m-d', time() + 16 * 86400), 'nights' => 2, 'adults' => 2, 'rooms' => 1, 'label' => 'admincheck']);
            $r = $sample ? \App\Services\Travelpayouts::test($sample) : ['ok' => false];
            if ($r['ok']) {
                DB::run('UPDATE partners SET enabled = 1 WHERE id = ?', [$p['id']]);
                $on[] = $p['name'];
            } else {
                DB::run('UPDATE partners SET enabled = 0 WHERE id = ?', [$p['id']]);
                $off[] = $p['name'];
            }
        }
        \App\Services\Activity::log('partner.check', 'Travelpayouts', 'on: ' . implode(', ', $on));
        $msg = ($on ? 'Switched on (joined in Travelpayouts): ' . implode(', ', $on) . '. ' : 'No hotel brand is joined in Travelpayouts yet. ')
            . ($off ? 'Not joined yet, so kept off: ' . implode(', ', $off) . '. Join them in Travelpayouts (Programs, Programs catalog) for this project, wait for approval, then check again.' : '');
        Session::flash(trim($msg), $on ? 'ok' : 'error');
        redirect(cb() . '/partners');
    }

    public function testSearchConsole(): void
    {
        $this->admin();
        $this->post(cb() . '/settings#searchconsole');
        $r = \App\Services\SearchConsole::test();
        Session::flash($r['message'], $r['ok'] ? 'ok' : 'error');
        redirect(cb() . '/settings#searchconsole');
    }

    /* ---------------------------------------------------------------- affiliate partners */
    public function partners(): void
    {
        $this->admin();
        $this->page('admin/partners', ['title' => 'Partners | Admin', 'rows' => Partners::all(), 'clicks' => Partners::stats(30), 'top' => Partners::topPlaces(30)]);
    }

    public function savePartner(string $slug): void
    {
        $this->admin();
        $this->post(cb() . '/partners');
        $p = Partners::bySlug($slug);
        if (!$p) {
            redirect(cb() . '/partners');
        }
        $tpl = trim((string) ($_POST['link_template'] ?? ''));
        $wrap = trim((string) ($_POST['wrap_template'] ?? ''));
        $name = trim((string) ($_POST['name'] ?? $p['name']));
        $errors = [];
        if ($tpl !== '' && (!str_starts_with($tpl, 'https://') || !parse_url($tpl, PHP_URL_HOST) || preg_match('/\{[^}]*\}/', (string) parse_url($tpl, PHP_URL_HOST)))) {
            $errors[] = 'the link must start with https:// and the website part cannot contain a {placeholder}';
        }
        if ($wrap !== '' && (!str_starts_with($wrap, 'https://') || !str_contains($wrap, '{url}'))) {
            $errors[] = '"Wrap with" must start with https:// and contain {url}';
        }
        if ($errors) {
            Session::flash($p['name'] . ' not saved: ' . implode('; ', $errors) . '.', 'error');
            redirect(cb() . '/partners#p-' . $slug);
        }
        DB::run('UPDATE partners SET name = ?, enabled = ?, via = ?, affiliate_id = ?, link_template = ?, wrap_template = ?, sort = ? WHERE id = ?', [
            mb_substr($name !== '' ? $name : $p['name'], 0, 80), empty($_POST['enabled']) ? 0 : 1,
            $p['kind'] === 'tours' ? $p['via'] : (($_POST['via'] ?? '') === 'travelpayouts' ? 'travelpayouts' : null),
            mb_substr(trim((string) ($_POST['affiliate_id'] ?? '')), 0, 190) ?: null,
            $tpl !== '' ? mb_substr($tpl, 0, 1000) : null, $wrap !== '' ? mb_substr($wrap, 0, 1000) : null,
            max(0, min(999, (int) ($_POST['sort'] ?? $p['sort']))), $p['id'],
        ]);
        $fresh = Partners::bySlug($slug);
        \App\Services\Activity::log('partner.save', $fresh['name'], $fresh['enabled'] ? 'on' : 'off');
        if ($fresh['kind'] === 'tours') {
            Session::flash($fresh['name'] . ($fresh['enabled'] ? ' tours are switched on.' : ' tours are hidden.'), 'ok');
            redirect(cb() . '/partners#p-' . $slug);
        }
        Session::flash($fresh['enabled'] && !Partners::ready($fresh)
            ? $fresh['name'] . (($fresh['via'] ?? null) === 'travelpayouts' ? ' saved, but it stays hidden until it has a link pattern and the Travelpayouts API token is saved.' : ' saved, but it stays hidden until it has a link and your affiliate ID.')
            : $fresh['name'] . ' saved.', $fresh['enabled'] && !Partners::ready($fresh) ? 'error' : 'ok');
        redirect(cb() . '/partners#p-' . $slug);
    }

    /** POST /admin/partners/{slug}/test : ask Travelpayouts to make a tracked link for a sample address */
    public function testPartner(string $slug): void
    {
        $this->admin();
        $this->post(cb() . '/partners');
        $p = Partners::bySlug($slug);
        if (!$p) {
            redirect(cb() . '/partners');
        }
        $tpl = trim((string) ($_POST['link_template'] ?? $p['link_template']));
        $sample = Partners::url(['link_template' => $tpl, 'via' => 'travelpayouts', 'affiliate_id' => '', 'wrap_template' => ''] + $p, [
            'place' => 'Munnar, India', 'city' => 'Munnar', 'country' => 'India', 'lat' => 10.0889, 'lng' => 77.0595,
            'checkin' => gmdate('Y-m-d', time() + 14 * 86400), 'checkout' => gmdate('Y-m-d', time() + 16 * 86400), 'nights' => 2, 'adults' => 2, 'rooms' => 1, 'label' => 'admintest',
        ]);
        if (!str_starts_with((string) $tpl, 'https://')) {
            Session::flash('Add a link pattern first.', 'error');
        } elseif (!\App\Services\Travelpayouts::configured()) {
            Session::flash('Save the Travelpayouts API token first (Admin, Integrations, Travelpayouts).', 'error');
        } else {
            $r = \App\Services\Travelpayouts::test((string) ($sample ?? $tpl));
            Session::flash($p['name'] . ': ' . $r['message'], $r['ok'] ? 'ok' : 'error');
        }
        redirect(cb() . '/partners#p-' . $slug);
    }

    public function addPartner(): void
    {
        $this->admin();
        $this->post(cb() . '/partners');
        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
        if ($slug === '' || Partners::bySlug($slug)) {
            Session::flash('Give the partner a new, unique name.', 'error');
            redirect(cb() . '/partners');
        }
        DB::run('INSERT INTO partners (slug, name, kind, sort) VALUES (?, ?, ?, 200)', [substr($slug, 0, 40), mb_substr($name, 0, 80), 'hotels']);
        Session::flash($name . ' added. Fill in its link below.');
        \App\Services\Activity::log('partner.add', $name);
        redirect(cb() . '/partners#p-' . substr($slug, 0, 40));
    }

    /* ---------------------------------------------------------------- members */
    public function members(): void
    {
        $this->admin();
        $q = trim((string) ($_GET['q'] ?? ''));
        $rows = DB::run("SELECT u.id, u.email, u.display_name, u.role, u.email_verified_at, u.created_at, u.last_login_at,
                                (SELECT COUNT(*) FROM reviews r WHERE r.user_id = u.id) AS reviews
                         FROM users u" . ($q !== '' ? ' WHERE u.email LIKE ? OR u.display_name LIKE ?' : '') . ' ORDER BY u.created_at DESC LIMIT 200',
            $q !== '' ? ["%{$q}%", "%{$q}%"] : [])->fetchAll();
        $spam = \App\Repos\SpamAccounts::suspects();
        if (($_GET['show'] ?? '') === 'spam') {
            $rows = array_map(static fn($u) => $u + ['role' => 'member', 'email_verified_at' => null, 'last_login_at' => null, 'reviews' => 0], array_slice($spam, 0, 200));
        }
        $this->page('admin/members', ['title' => 'Members | Console', 'rows' => $rows, 'q' => $q, 'spam' => $spam, 'showSpam' => ($_GET['show'] ?? '') === 'spam']);
    }

    /** POST members/spam : delete the sign-ups that look like bots (unconfirmed, nothing written, machine-made details) */
    public function deleteSpam(): void
    {
        $this->admin();
        $this->post(cb() . '/members');
        $ids = array_column(\App\Repos\SpamAccounts::suspects(), 'id');
        $n = \App\Repos\SpamAccounts::delete($ids);
        \App\Services\Activity::log("Deleted {$n} spam sign-ups", 'members');
        Session::flash($n === 1 ? 'Deleted 1 spam sign-up.' : "Deleted {$n} spam sign-ups.");
        redirect(cb() . '/members');
    }

    /** POST members/{id}/role : make someone a writer, editor or admin (or back to member) */
    public function setRole(string $id): void
    {
        $me = $this->admin();
        $this->post(cb() . '/members');
        $role = (string) ($_POST['role'] ?? '');
        $u = ctype_digit($id) ? DB::run('SELECT id, email, display_name, role FROM users WHERE id = ?', [(int) $id])->fetch() : null;
        if (!$u || !isset(\App\Core\Gate::ROLES[$role])) {
            Session::flash('That member or role was not found.', 'error');
        } elseif ((int) $u['id'] === (int) $me['id'] && $role !== 'admin') {
            Session::flash('You cannot take away your own admin role. Ask another admin.', 'error');
        } elseif ($u['role'] === 'admin' && $role !== 'admin' && (int) DB::run("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() <= 1) {
            Session::flash('There must always be at least one admin.', 'error');
        } else {
            DB::run('UPDATE users SET role = ? WHERE id = ?', [$role, $u['id']]);
            \App\Services\Activity::log('role.change', $u['email'], ($u['role'] ?? '') . ' to ' . $role);
            Session::flash("{$u['display_name']} is now " . strtolower(\App\Core\Gate::ROLES[$role]) . '.');
        }
        redirect(cb() . '/members' . (($q = (string) ($_POST['q'] ?? '')) !== '' ? '?q=' . rawurlencode($q) : ''));
    }
}
