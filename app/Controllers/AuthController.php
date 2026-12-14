<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Session;
use App\Core\View;
use App\Repos\Reviews;
use App\Repos\Users;
use App\Services\Mailer;
use App\Services\Throttle;

/** Sign up, sign in, email confirmation, password reset and the member's own account page */
final class AuthController
{
    private function page(string $view, array $data): void
    {
        View::render($view, $data + ['robots' => 'noindex', 'flash' => Session::takeFlash(), 'authPhoto' => self::photo()]);
    }

    /** A credited photo of a well-known destination for the side of the sign-in pages (a different one on each visit) */
    private static function photo(): ?array
    {
        try {
            $rows = DB::run("SELECT d.id, d.name, d.slug, c.slug AS country_slug, c.name AS country, d.image_author, d.image_license, d.image_license_url
                               FROM destinations d JOIN countries c ON c.id = d.country_id
                              WHERE d.image_file IS NOT NULL AND d.image_file <> '' AND d.image_license IS NOT NULL AND d.image_license <> ''
                              ORDER BY d.sitelinks DESC LIMIT 40")->fetchAll();
        } catch (\Throwable $e) {
            return null;
        }
        return $rows ? $rows[array_rand($rows)] : null;
    }

    private function badForm(): bool
    {
        if (Session::checkCsrf()) {
            return false;
        }
        http_response_code(400);
        Session::flash('That form had expired. Please try again.', 'error');
        return true;
    }

    /* ---------------------------------------------------------------- sign up */
    public function signupForm(): void
    {
        if (Auth::user()) {
            redirect('/account');
        }
        $this->page('auth/signup', ['title' => 'Join inoutin', 'old' => [], 'errors' => [], 'next' => safe_next($_GET['next'] ?? null, '/account')]);
    }

    public function signup(): void
    {
        $next = safe_next($_POST['next'] ?? null, '/account');
        if ($this->badForm()) {
            redirect('/signup');
        }
        $old = ['name' => trim((string) ($_POST['name'] ?? '')), 'email' => trim((string) ($_POST['email'] ?? ''))];
        $pass = (string) ($_POST['password'] ?? '');
        $errors = [];
        if (mb_strlen($old['name']) < 2 || mb_strlen($old['name']) > 40 || preg_match('/[<>@\/\\\\]|https?:/i', $old['name'])) {
            $errors['name'] = 'Use 2 to 40 characters, no links or email addresses. This name is shown on your reviews.';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 190) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (strlen($pass) < 10 || strlen($pass) > 200) {
            $errors['password'] = 'Use at least 10 characters.';
        }
        if (empty($_POST['adult']) || empty($_POST['terms'])) {
            $errors['terms'] = 'Please confirm both statements to create an account.';
        }
        if (Throttle::tooMany('signup', Throttle::ip(), 10, 60)) {
            $errors['email'] = 'Too many sign-ups from your connection. Please try again in an hour.';
        }
        $bot = \App\Services\BotGuard::check('signup', $old);
        if (\App\Services\BotGuard::isBot($bot)) {
            \App\Services\BotGuard::log('signup', $bot, $old['email']);
            if ($bot['name'] && $bot['score'] === 3) { // only the name is odd: a person may have typed it, so ask
                $errors['name'] = 'Please enter the name you want shown on your reviews, for example Priya S or Sam Taylor.';
            } else {
                // looks like the account was made, but nothing is stored and no email goes to that address
                Throttle::hit('signup', Throttle::ip());
                Session::flash('Welcome to inoutin. We have sent a link to ' . Users::normal($old['email']) . ' to confirm your email.');
                redirect('/');
            }
        }
        if (!$errors && Users::byEmail($old['email'])) {
            $errors['email'] = 'There is already an account with this email. Sign in, or reset your password.';
        }
        if (!$errors) { // last, so a credit is only spent on a sign-up that is otherwise ready
            $bb = \App\Services\BounceBell::signupCheck($old['email']);
            if (!$bb['allow']) {
                $errors['email'] = $bb['message'] . ($bb['suggestion'] ? ' Did you mean ' . $bb['suggestion'] . '?' : '');
                \App\Services\BotGuard::log('signup-email', ['score' => 0, 'reasons' => ['BounceBell: ' . $bb['status']]], $old['email']);
            }
        }
        if ($errors) {
            $this->page('auth/signup', ['title' => 'Join inoutin', 'old' => $old, 'errors' => $errors, 'next' => $next]);
            return;
        }
        Throttle::hit('signup', Throttle::ip());
        $id = Users::create($old['email'], $old['name'], $pass);
        Users::sendVerification(Users::byId($id));
        \App\Services\Stats::event('signup');
        Auth::login($id);
        Session::flash('Welcome to inoutin. We have sent a link to ' . Users::normal($old['email']) . ' to confirm your email.');
        redirect($next);
    }

    public function verify(): void
    {
        $uid = Users::useToken((string) ($_GET['token'] ?? ''), 'verify');
        if ($uid === null) {
            Session::flash('That confirmation link has expired or was already used. Sign in and ask for a new one from your account page.', 'error');
            redirect(Auth::user() ? '/account' : '/signin');
        }
        DB::run('UPDATE users SET email_verified_at = COALESCE(email_verified_at, UTC_TIMESTAMP()) WHERE id = ?', [$uid]);
        Session::flash('Thanks, your email is confirmed. You can now write reviews.');
        redirect(Auth::id() === $uid ? '/account' : '/signin');
    }

    public function resend(): void
    {
        $u = Auth::requireUser();
        if ($this->badForm()) {
            redirect('/account');
        }
        if (Throttle::tooMany('verify', (string) $u['id'], 3, 60)) {
            Session::flash('We have sent several links already. Please check your spam folder, or try again in an hour.', 'error');
        } else {
            Throttle::hit('verify', (string) $u['id']);
            Users::sendVerification(Users::byId((int) $u['id']));
            Session::flash('A new confirmation link is on its way to ' . $u['email'] . '.');
        }
        redirect('/account');
    }

    /* ---------------------------------------------------------------- sign in */
    public function signinForm(): void
    {
        if (Auth::user()) {
            redirect('/account');
        }
        $this->page('auth/signin', ['title' => 'Sign in | inoutin', 'email' => '', 'error' => null, 'next' => safe_next($_GET['next'] ?? null, '/account')]);
    }

    public function signin(): void
    {
        $next = safe_next($_POST['next'] ?? null, '/account');
        if ($this->badForm()) {
            redirect('/signin');
        }
        $email = Users::normal((string) ($_POST['email'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');
        $error = null;
        if (Throttle::tooMany('signin', $email, 6, 15) || Throttle::tooMany('signin-ip', Throttle::ip(), 30, 15)) {
            $error = 'Too many attempts. Please wait 15 minutes, or reset your password.';
        } else {
            $u = Users::byEmail($email);
            if ($u && password_verify($pass, $u['password_hash'])) {
                Throttle::clear('signin', $email);
                if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                    DB::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
                }
                Auth::login((int) $u['id']);
                redirect($next);
            }
            Throttle::hit('signin', $email);
            Throttle::hit('signin-ip', Throttle::ip());
            $error = 'That email and password do not match.';
        }
        $this->page('auth/signin', ['title' => 'Sign in | inoutin', 'email' => $email, 'error' => $error, 'next' => $next]);
    }

    public function signout(): void
    {
        if (Session::checkCsrf()) {
            Auth::logout();
        }
        redirect('/');
    }

    /* ---------------------------------------------------------------- password reset */
    public function forgotForm(): void
    {
        $this->page('auth/forgot', ['title' => 'Reset your password | inoutin', 'sent' => false]);
    }

    public function forgot(): void
    {
        if ($this->badForm()) {
            redirect('/forgot');
        }
        $email = Users::normal((string) ($_POST['email'] ?? ''));
        $bot = \App\Services\BotGuard::check('forgot', ['email' => $email]);
        if (\App\Services\BotGuard::isBot($bot)) {
            \App\Services\BotGuard::log('forgot', $bot, $email);
            $this->page('auth/forgot', ['title' => 'Reset your password | inoutin', 'sent' => true]);
            return;
        }
        if (!Throttle::tooMany('forgot', $email, 3, 60) && !Throttle::tooMany('forgot-ip', Throttle::ip(), 10, 60)) {
            Throttle::hit('forgot', $email);
            Throttle::hit('forgot-ip', Throttle::ip());
            $u = Users::byEmail($email);
            if ($u) {
                $link = rtrim((string) env('APP_URL', 'https://inoutin.com'), '/') . '/reset?token=' . Users::token((int) $u['id'], 'reset', 60);
                Mailer::send($u['email'], 'Reset your inoutin password',
                    "Hi {$u['display_name']},\n\nSomeone asked to reset the password for your inoutin account. To choose a new password, open this link within one hour:\n\n{$link}\n\n"
                    . "If it was not you, ignore this email: your password stays the same.\n\ninoutin");
            }
        }
        // same answer whether or not the email has an account, so nobody can test addresses
        $this->page('auth/forgot', ['title' => 'Reset your password | inoutin', 'sent' => true]);
    }

    public function resetForm(): void
    {
        $this->page('auth/reset', ['title' => 'Choose a new password | inoutin', 'token' => (string) ($_GET['token'] ?? ''), 'error' => null]);
    }

    public function reset(): void
    {
        $token = (string) ($_POST['token'] ?? '');
        if ($this->badForm()) {
            redirect('/reset?token=' . rawurlencode($token));
        }
        $pass = (string) ($_POST['password'] ?? '');
        if (strlen($pass) < 10 || strlen($pass) > 200) {
            $this->page('auth/reset', ['title' => 'Choose a new password | inoutin', 'token' => $token, 'error' => 'Use at least 10 characters.']);
            return;
        }
        $uid = Users::useToken($token, 'reset');
        if ($uid === null) {
            Session::flash('That reset link has expired or was already used. Please ask for a new one.', 'error');
            redirect('/forgot');
        }
        // the link came by email, so the address is confirmed too
        DB::run('UPDATE users SET password_hash = ?, email_verified_at = COALESCE(email_verified_at, UTC_TIMESTAMP()) WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $uid]);
        Auth::login($uid);
        Session::flash('Your password has been changed.');
        redirect('/account');
    }

    /* ---------------------------------------------------------------- account */
    public function account(): void
    {
        $u = Auth::requireUser();
        $this->page('auth/account', ['title' => 'Your account | inoutin', 'user' => $u, 'reviews' => Reviews::byUser((int) $u['id']), 'errors' => [],
            'trips' => DB::run("SELECT t.token, t.title, t.saved_at, t.updated_at, t.params, d.id AS dest_id, d.name AS dest_name, c.name AS country,
                                       (d.image_file IS NOT NULL AND d.image_file <> '' AND d.image_license IS NOT NULL AND d.image_license <> '') AS has_photo
                                  FROM trips t LEFT JOIN destinations d ON d.id = t.destination_id LEFT JOIN countries c ON c.id = d.country_id
                                 WHERE t.user_id = ? AND t.saved_at IS NOT NULL ORDER BY t.updated_at DESC LIMIT 100", [$u['id']])->fetchAll()]);
    }

    public function updateName(): void
    {
        $u = Auth::requireUser();
        if ($this->badForm()) {
            redirect('/account');
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 40 || preg_match('/[<>@\/\\\\]|https?:/i', $name)) {
            Session::flash('Use 2 to 40 characters for your name, no links or email addresses.', 'error');
        } else {
            DB::run('UPDATE users SET display_name = ? WHERE id = ?', [$name, $u['id']]);
            Session::flash('Your name has been updated.');
        }
        redirect('/account#settings');
    }

    public function updatePassword(): void
    {
        $u = Auth::requireUser();
        if ($this->badForm()) {
            redirect('/account');
        }
        $row = Users::byId((int) $u['id']);
        $new = (string) ($_POST['new_password'] ?? '');
        if (!password_verify((string) ($_POST['password'] ?? ''), $row['password_hash'])) {
            Session::flash('Your current password was not right.', 'error');
        } elseif (strlen($new) < 10 || strlen($new) > 200) {
            Session::flash('Use at least 10 characters for the new password.', 'error');
        } else {
            DB::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            Auth::login((int) $u['id']);
            Session::flash('Your password has been changed.');
        }
        redirect('/account#settings');
    }

    /** Everything we hold about the member, as a JSON download (right of access and portability) */
    public function export(): void
    {
        $u = Auth::requireUser();
        $row = Users::byId((int) $u['id']);
        unset($row['password_hash']);
        $data = [
            'exported_at' => gmdate('c'),
            'account'     => $row,
            'reviews'     => DB::run('SELECT r.id, r.subject_type, r.subject_id, COALESCE(a.name, dd.name) AS place, r.rating, r.title, r.body, r.visit_month, r.trip_type, r.status,
                                       r.status_reason, r.created_at, r.published_at, r.edited_at
                                       FROM reviews r LEFT JOIN attractions a ON r.subject_type = \'attraction\' AND a.id = r.subject_id
                                       LEFT JOIN destinations dd ON r.subject_type = \'destination\' AND dd.id = r.subject_id WHERE r.user_id = ?', [$u['id']])->fetchAll(),
            'helpful_votes' => DB::run('SELECT review_id, created_at FROM review_votes WHERE user_id = ?', [$u['id']])->fetchAll(),
            'reports_made'  => DB::run('SELECT review_id, reason, note, created_at FROM review_reports WHERE user_id = ?', [$u['id']])->fetchAll(),
            'blog_comments' => DB::run('SELECT c.body, c.status, c.created_at, p.title AS post FROM post_comments c JOIN posts p ON p.id = c.post_id WHERE c.user_id = ?', [$u['id']])->fetchAll(),
            'trips'         => array_map(static fn($t) => ['link' => '/trip/' . $t['token'], 'title' => $t['title'], 'kept_at' => $t['saved_at'], 'plan' => json_decode((string) $t['plan'], true)],
                                   DB::run('SELECT token, title, saved_at, plan FROM trips WHERE user_id = ?', [$u['id']])->fetchAll()),
        ];
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="inoutin-my-data.json"');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Delete the account and everything linked to it */
    public function delete(): void
    {
        $u = Auth::requireUser();
        if ($this->badForm()) {
            redirect('/account');
        }
        $row = Users::byId((int) $u['id']);
        if (!password_verify((string) ($_POST['password'] ?? ''), $row['password_hash'])) {
            Session::flash('Your password was not right, so your account was not deleted.', 'error');
            redirect('/account#data');
        }
        $subjects = DB::run('SELECT DISTINCT subject_type, subject_id FROM reviews WHERE user_id = ?', [$u['id']])->fetchAll();
        $voted = DB::run('SELECT review_id FROM review_votes WHERE user_id = ?', [$u['id']])->fetchAll(\PDO::FETCH_COLUMN);
        DB::run('DELETE FROM trips WHERE user_id = ?', [$u['id']]);
        DB::run('DELETE FROM users WHERE id = ?', [$u['id']]); // reviews, votes and tokens go with it; reports they made stay without a name
        foreach ($voted as $rid) {
            DB::run('UPDATE reviews SET helpful_count = (SELECT COUNT(*) FROM review_votes WHERE review_id = ?) WHERE id = ?', [$rid, $rid]);
        }
        foreach ($subjects as $s) {
            Reviews::refreshRating($s['subject_type'], (int) $s['subject_id']);
        }
        Auth::logout();
        Session::flash('Your account, reviews and trips have been deleted.');
        redirect('/');
    }
}
