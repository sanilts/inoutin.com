<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Repos\Places;
use App\Repos\Reviews;
use App\Repos\Things;

final class ReviewController
{
    /** GET and POST /things-to-do/{country}/{slug}/review : write or edit your review */
    public function form(string $country, string $slug): void
    {
        [$c, $a] = $this->subject($country, $slug);
        $u = Auth::requireUser();
        $mine = Reviews::mine((int) $u['id'], 'attraction', (int) $a['id']);
        $old = $mine ? [
            'rating' => (int) $mine['rating'], 'title' => $mine['title'], 'body' => $mine['body'],
            'visit' => substr((string) $mine['visit_month'], 0, 7), 'trip_type' => $mine['trip_type'], 'certify' => false,
        ] : [];
        $this->render($c, $a, $u, $mine, $old, []);
    }

    public function save(string $country, string $slug): void
    {
        [$c, $a] = $this->subject($country, $slug);
        $u = Auth::requireUser();
        $back = "/things-to-do/{$c['slug']}/{$a['slug']}";
        if (!Session::checkCsrf()) {
            Session::flash('That form had expired. Please try again.', 'error');
            redirect($back . '/review');
        }
        if (!$u['email_verified_at']) {
            Session::flash('Please confirm your email first. We can send a new link from your account page.', 'error');
            redirect('/account');
        }
        $mine = Reviews::mine((int) $u['id'], 'attraction', (int) $a['id']);
        [$v, $errors] = Reviews::validate($_POST);
        if ($errors) {
            $this->render($c, $a, $u, $mine, $v, $errors);
            return;
        }
        $status = Reviews::save((int) $u['id'], 'attraction', (int) $a['id'], $v, $mine);
        Session::flash($status === 'published'
            ? 'Thanks, your review is live.'
            : 'Thanks. Your review is waiting for a person to read it, which usually takes a day or two. We will email you if it cannot be published.');
        redirect($back . '#reviews');
    }

    /** POST /reviews/{id}/delete : authors delete their own review */
    public function delete(string $id): void
    {
        $u = Auth::requireUser();
        $r = ctype_digit($id) ? Reviews::find((int) $id) : null;
        if ($r && Session::checkCsrf() && (int) $r['user_id'] === (int) $u['id']) {
            Reviews::delete($r);
            Session::flash('Your review has been deleted.');
        }
        redirect(safe_next($_POST['back'] ?? null, '/account'));
    }

    /** POST /reviews/{id}/helpful */
    public function helpful(string $id): void
    {
        $u = Auth::requireUser();
        $r = ctype_digit($id) ? Reviews::find((int) $id) : null;
        if ($r && Session::checkCsrf() && $r['status'] === 'published' && (int) $r['user_id'] !== (int) $u['id']) {
            Reviews::toggleVote((int) $r['id'], (int) $u['id']);
        }
        redirect(safe_next($_POST['back'] ?? null, '/') . '#review-' . (int) $id);
    }

    /** POST /reviews/{id}/report : signed-in members report a review */
    public function report(string $id): void
    {
        $u = Auth::requireUser();
        $r = ctype_digit($id) ? Reviews::find((int) $id) : null;
        $reason = (string) ($_POST['reason'] ?? '');
        if ($r && Session::checkCsrf() && isset(Reviews::REPORT_REASONS[$reason]) && (int) $r['user_id'] !== (int) $u['id']) {
            $note = trim((string) ($_POST['note'] ?? ''));
            Reviews::report($r, (int) $u['id'], $reason, $note === '' ? null : $note);
            Session::flash('Thanks for letting us know. A person will look at this review.');
        }
        redirect(safe_next($_POST['back'] ?? null, '/') . '#reviews');
    }

    private function subject(string $country, string $slug): array
    {
        $c = Places::country($country);
        $a = $c ? Things::find((int) $c['id'], $slug) : null;
        if (!$a) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Page not found']);
            exit;
        }
        return [$c, $a];
    }

    private function render(array $c, array $a, array $u, ?array $mine, array $old, array $errors): void
    {
        View::render('reviews/form', [
            'title'   => ($mine ? 'Edit your review of ' : 'Review ') . $a['name'] . ' | inoutin',
            'robots'  => 'noindex',
            'flash'   => Session::takeFlash(),
            'country' => $c, 'thing' => $a, 'user' => $u, 'mine' => $mine, 'old' => $old, 'errors' => $errors,
        ]);
    }
}
