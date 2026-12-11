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

/** /admin : review moderation, integrations (SMTP, AI, maps) and company details. Admins only. */
final class AdminController
{
    private function admin(): array
    {
        $u = Auth::requireUser();
        if (!Auth::isAdmin()) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Page not found']);
            exit;
        }
        return $u;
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
        $this->admin();
        $stats = DB::run("SELECT (SELECT COUNT(*) FROM users) AS members, (SELECT COUNT(*) FROM users WHERE created_at > UTC_TIMESTAMP() - INTERVAL 7 DAY) AS new_members,
                                 (SELECT COUNT(*) FROM reviews WHERE status = 'published') AS reviews, (SELECT COUNT(*) FROM attractions) AS things,
                                 (SELECT COUNT(*) FROM destinations) AS destinations")->fetch();
        $setup = [];
        $setup['Email'] = Mailer::configured();
        $setup['Hotel partners (' . count(Partners::live('hotels')) . ' live)'] = count(Partners::live('hotels')) > 0;
        foreach (['ai_api_key' => 'AI', 'google_routes_key' => 'Maps and traffic', 'legal_operator' => 'Company and legal'] as $k => $label) {
            $setup[$label] = Settings::isSet($k);
        }
        $this->page('admin/dashboard', ['title' => 'Admin | inoutin', 'stats' => $stats, 'setup' => $setup]);
    }

    /* ---------------------------------------------------------------- reviews */
    public function reviews(): void
    {
        $this->admin();
        $tab = in_array($_GET['tab'] ?? '', ['pending', 'reported', 'recent'], true) ? $_GET['tab'] : 'pending';
        $this->page('admin/reviews', ['title' => 'Reviews | Admin', 'tab' => $tab, 'rows' => Reviews::queue($tab)]);
    }

    public function decide(string $id): void
    {
        $u = $this->admin();
        $this->post('/admin/reviews');
        $r = ctype_digit($id) ? Reviews::find((int) $id) : null;
        $action = (string) ($_POST['action'] ?? '');
        if ($r && in_array($action, ['publish', 'reject', 'remove', 'keep'], true)) {
            if ($action === 'keep') { // reports looked at, review stays up
                DB::run('UPDATE review_reports SET resolved_at = UTC_TIMESTAMP() WHERE review_id = ? AND resolved_at IS NULL', [$r['id']]);
                DB::run('UPDATE reviews SET report_count = 0 WHERE id = ?', [$r['id']]);
                Session::flash('Reports cleared. The review stays published.');
            } else {
                if ($action === 'reject' && $r['status'] === 'published') {
                    $action = 'remove';
                }
                Reviews::decide($r, $action, (string) ($_POST['reason'] ?? ''), (string) ($_POST['note'] ?? ''), (int) $u['id']);
                Session::flash($action === 'publish' ? 'Published.' : 'Done. The author has been emailed the reason.');
            }
        }
        redirect('/admin/reviews?tab=' . rawurlencode((string) ($_POST['tab'] ?? 'pending')));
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
        $this->post('/admin/settings');
        if (!isset(Settings::GROUPS[$group])) {
            redirect('/admin/settings');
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
        redirect('/admin/settings#' . $group);
    }

    public function testMail(): void
    {
        $u = $this->admin();
        $this->post('/admin/settings#mail');
        $to = trim((string) ($_POST['to'] ?? '')) ?: $u['email'];
        if (!Mailer::configured()) {
            Session::flash('No sending service is fully set up yet, so the test was written to storage/logs/mail.log instead of being sent.', 'error');
            Mailer::send($to, 'inoutin test email', 'This is a test from the inoutin admin area.');
        } elseif (Mailer::send($to, 'inoutin test email', "This is a test from the inoutin admin area.\n\nIf you can read this, email sending works.")) {
            Session::flash('Test email sent to ' . $to . ' through ' . (Mailer::driver() === 'smtp' ? 'the SMTP server' : ucfirst(Mailer::driver())) . '. Check the inbox and the spam folder.');
        } else {
            Session::flash('Sending failed: ' . (Mailer::$lastError ?? 'unknown error'), 'error');
        }
        redirect('/admin/settings#mail');
    }

    public function testAi(): void
    {
        $this->admin();
        $this->post('/admin/settings#ai');
        $r = AI::complete('You are a test. Answer in five words or fewer.', 'Say hello to the inoutin team.', 40);
        Session::flash($r['ok'] ? 'AI is connected. It replied: ' . mb_substr(trim((string) $r['text']), 0, 120) : 'AI test failed: ' . $r['error'], $r['ok'] ? 'ok' : 'error');
        redirect('/admin/settings#ai');
    }

    public function testRoutes(): void
    {
        $this->admin();
        $this->post('/admin/settings#maps');
        // MG Road to Electronic City, Bengaluru, leaving now
        $r = Routes::drive(12.9756, 77.6066, 12.8452, 77.6602);
        Session::flash($r['ok']
            ? "Google Routes is connected. MG Road to Electronic City, Bengaluru, leaving now: {$r['minutes']} min with traffic"
              . ($r['minutes_no_traffic'] !== null ? " ({$r['minutes_no_traffic']} min with empty roads)" : '') . ", {$r['km']} km."
            : 'Google Routes test failed: ' . $r['error'], $r['ok'] ? 'ok' : 'error');
        redirect('/admin/settings#maps');
    }

    public function testViator(): void
    {
        $this->admin();
        $this->post('/admin/settings#viator');
        $r = \App\Services\Viator::test();
        Session::flash($r['message'], $r['ok'] ? 'ok' : 'error');
        redirect('/admin/settings#viator');
    }

    public function testIpzentra(): void
    {
        $this->admin();
        $this->post('/admin/settings#ipzentra');
        $r = \App\Services\IPzentra::test();
        Session::flash($r['message'], $r['ok'] ? 'ok' : 'error');
        redirect('/admin/settings#ipzentra');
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
        $this->post('/admin/partners');
        $p = Partners::bySlug($slug);
        if (!$p) {
            redirect('/admin/partners');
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
            redirect('/admin/partners#p-' . $slug);
        }
        DB::run('UPDATE partners SET name = ?, enabled = ?, via = ?, affiliate_id = ?, link_template = ?, wrap_template = ?, sort = ? WHERE id = ?', [
            mb_substr($name !== '' ? $name : $p['name'], 0, 80), empty($_POST['enabled']) ? 0 : 1,
            $p['kind'] === 'tours' ? $p['via'] : (($_POST['via'] ?? '') === 'travelpayouts' ? 'travelpayouts' : null),
            mb_substr(trim((string) ($_POST['affiliate_id'] ?? '')), 0, 190) ?: null,
            $tpl !== '' ? mb_substr($tpl, 0, 1000) : null, $wrap !== '' ? mb_substr($wrap, 0, 1000) : null,
            max(0, min(999, (int) ($_POST['sort'] ?? $p['sort']))), $p['id'],
        ]);
        $fresh = Partners::bySlug($slug);
        if ($fresh['kind'] === 'tours') {
            Session::flash($fresh['name'] . ($fresh['enabled'] ? ' tours are switched on.' : ' tours are hidden.'), 'ok');
            redirect('/admin/partners#p-' . $slug);
        }
        Session::flash($fresh['enabled'] && !Partners::ready($fresh)
            ? $fresh['name'] . (($fresh['via'] ?? null) === 'travelpayouts' ? ' saved, but it stays hidden until it has a link pattern and the Travelpayouts API token is saved.' : ' saved, but it stays hidden until it has a link and your affiliate ID.')
            : $fresh['name'] . ' saved.', $fresh['enabled'] && !Partners::ready($fresh) ? 'error' : 'ok');
        redirect('/admin/partners#p-' . $slug);
    }

    /** POST /admin/partners/{slug}/test : ask Travelpayouts to make a tracked link for a sample address */
    public function testPartner(string $slug): void
    {
        $this->admin();
        $this->post('/admin/partners');
        $p = Partners::bySlug($slug);
        if (!$p) {
            redirect('/admin/partners');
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
        redirect('/admin/partners#p-' . $slug);
    }

    public function addPartner(): void
    {
        $this->admin();
        $this->post('/admin/partners');
        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
        if ($slug === '' || Partners::bySlug($slug)) {
            Session::flash('Give the partner a new, unique name.', 'error');
            redirect('/admin/partners');
        }
        DB::run('INSERT INTO partners (slug, name, kind, sort) VALUES (?, ?, ?, 200)', [substr($slug, 0, 40), mb_substr($name, 0, 80), 'hotels']);
        Session::flash($name . ' added. Fill in its link below.');
        redirect('/admin/partners#p-' . substr($slug, 0, 40));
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
        $this->page('admin/members', ['title' => 'Members | Admin', 'rows' => $rows, 'q' => $q]);
    }
}
