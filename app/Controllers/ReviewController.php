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
    /** GET /things-to-do/{country}/{slug}/review : write or edit your review of a thing to do */
    public function form(string $country, string $slug): void
    {
        $this->showForm($this->attraction($country, $slug));
    }

    public function save(string $country, string $slug): void
    {
        $this->store($this->attraction($country, $slug));
    }

    /** GET /destinations/{country}/{place}/review : write or edit your review of a destination */
    public function destinationForm(string $country, string $place): void
    {
        $this->showForm($this->destination($country, $place));
    }

    public function destinationSave(string $country, string $place): void
    {
        $this->store($this->destination($country, $place));
    }

    /** GET /restaurants/{country}/{slug}/review : write or edit your review of a restaurant */
    public function restaurantForm(string $country, string $slug): void
    {
        $this->showForm($this->restaurant($country, $slug));
    }

    public function restaurantSave(string $country, string $slug): void
    {
        $this->store($this->restaurant($country, $slug));
    }

    private function showForm(array $s): void
    {
        $u = Auth::requireUser();
        $mine = Reviews::mine((int) $u['id'], $s['type'], $s['id']);
        $old = $mine ? [
            'rating' => (int) $mine['rating'], 'title' => $mine['title'], 'body' => $mine['body'],
            'visit' => substr((string) $mine['visit_month'], 0, 7), 'trip_type' => $mine['trip_type'], 'certify' => false,
        ] : [];
        $this->render($s, $u, $mine, $old, []);
    }

    private function store(array $s): void
    {
        $u = Auth::requireUser();
        if (!Session::checkCsrf()) {
            Session::flash('That form had expired. Please try again.', 'error');
            redirect($s['url'] . '/review');
        }
        if (!$u['email_verified_at']) {
            Session::flash('Please confirm your email first. We can send a new link from your account page.', 'error');
            redirect('/account');
        }
        $mine = Reviews::mine((int) $u['id'], $s['type'], $s['id']);
        [$v, $errors] = Reviews::validate($_POST);
        if ($errors) {
            $this->render($s, $u, $mine, $v, $errors);
            return;
        }
        $status = Reviews::save((int) $u['id'], $s['type'], $s['id'], $v, $mine);
        \App\Services\Stats::event('review', $s['type'] . ': ' . $s['name'], $s['url']);
        Session::flash($status === 'published'
            ? 'Thanks, your review is live.'
            : 'Thanks. Your review is waiting for a person to read it, which usually takes a day or two. We will email you if it cannot be published.');
        redirect($s['url'] . '#reviews');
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

    /** The thing to do being reviewed, as a review subject */
    private function attraction(string $country, string $slug): array
    {
        $c = Places::country($country);
        $a = $c ? Things::find((int) $c['id'], $slug) : null;
        if (!$a) {
            $this->notFound();
        }
        return ['type' => 'attraction', 'id' => (int) $a['id'], 'name' => $a['name'], 'url' => "/things-to-do/{$c['slug']}/{$a['slug']}",
                'where' => ($a['dest_name'] ? $a['dest_name'] . ', ' : '') . $c['name'], 'what' => 'place'];
    }

    /** The destination being reviewed, as a review subject */
    private function destination(string $country, string $place): array
    {
        $c = Places::country($country);
        $d = $c ? Places::destination((int) $c['id'], $place) : null;
        if (!$d) {
            $this->notFound();
        }
        return ['type' => 'destination', 'id' => (int) $d['id'], 'name' => $d['name'], 'url' => "/destinations/{$c['slug']}/{$d['slug']}",
                'where' => $c['name'], 'what' => 'destination'];
    }

    /** The restaurant being reviewed, as a review subject */
    private function restaurant(string $country, string $slug): array
    {
        $c = Places::country($country);
        $r = $c ? \App\Repos\Restaurants::find((int) $c['id'], $slug) : null;
        if (!$r) {
            $this->notFound();
        }
        return ['type' => 'restaurant', 'id' => (int) $r['id'], 'name' => $r['name'], 'url' => "/restaurants/{$c['slug']}/{$r['slug']}",
                'where' => ($r['dest_name'] ? $r['dest_name'] . ', ' : '') . $c['name'], 'what' => $r['kind'] === 'cafe' ? 'cafe' : 'restaurant'];
    }

    private function notFound(): never
    {
        http_response_code(404);
        View::render('errors/404', ['title' => 'Page not found']);
        exit;
    }

    private function render(array $s, array $u, ?array $mine, array $old, array $errors): void
    {
        View::render('reviews/form', [
            'title'   => ($mine ? 'Edit your review of ' : 'Review ') . $s['name'] . ' | inoutin',
            'robots'  => 'noindex',
            'flash'   => Session::takeFlash(),
            'subject' => $s, 'user' => $u, 'mine' => $mine, 'old' => $old, 'errors' => $errors,
        ]);
    }
}
