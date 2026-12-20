<?php
declare(strict_types=1);

namespace App\Controllers\Console;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Gate;
use App\Core\Session;
use App\Core\View;
use App\Repos\Posts;
use App\Repos\Redirects;
use App\Services\Activity;
use App\Services\AI;
use App\Services\HtmlClean;
use App\Services\Settings;

/**
 * Blog in the console. Writers draft their own posts and send them for review; editors and admins publish,
 * schedule, edit any post and look after categories, tags and comments.
 */
final class BlogController
{
    private function page(string $view, array $data): void
    {
        View::render($view, $data + ['robots' => 'noindex, nofollow', 'flash' => Session::takeFlash()]);
    }

    private function csrf(string $back): void
    {
        if (!Session::checkCsrf()) {
            Session::flash('That form had expired. Please try again; nothing was lost if you copy your text first.', 'error');
            redirect($back);
        }
    }

    /** May the signed-in person change this post? Writers: only their own, and only before it is published. */
    private static function mayEdit(array $post): bool
    {
        if (Gate::can('blog.all')) {
            return true;
        }
        return (int) $post['author_id'] === (int) Auth::id() && in_array($post['status'], ['draft', 'review'], true);
    }

    /** Times in the console are in this zone (Integrations, Blog); stored in UTC */
    public static function zone(): \DateTimeZone
    {
        try {
            return new \DateTimeZone((string) (Settings::get('blog_timezone') ?: 'Asia/Kolkata'));
        } catch (\Throwable $e) {
            return new \DateTimeZone('Asia/Kolkata');
        }
    }

    /* ---------------------------------------------------------------- list */
    public function posts(): void
    {
        $me = Gate::require('blog.write');
        $mine = Gate::can('blog.all') ? null : (int) $me['id'];
        Posts::purgeTrash();
        $st = (string) ($_GET['status'] ?? '');
        $status = $st === 'trash' || isset(Posts::STATUSES[$st]) ? $st : null;
        $f = [
            'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100),
            'category' => ctype_digit((string) ($_GET['category'] ?? '')) ? (int) $_GET['category'] : null,
            'author' => $mine === null && ctype_digit((string) ($_GET['author'] ?? '')) ? (int) $_GET['author'] : null,
            'sort' => isset(Posts::SORTS[$_GET['sort'] ?? '']) ? (string) $_GET['sort'] : 'updated',
            'per' => in_array($per = (int) ($_GET['per'] ?? 25), [10, 25, 50, 100], true) ? $per : 25,
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        [$rows, $total] = Posts::console($status, $mine, $f, $page);
        $this->page('console/blog/posts', ['title' => 'Posts | Console', 'rows' => $rows, 'total' => $total, 'status' => $status, 'f' => $f, 'page' => $page,
            'counts' => Posts::statusCounts($mine), 'trash' => Posts::trashCount($mine), 'mine' => $mine !== null,
            'categories' => Posts::terms('category'), 'authors' => $mine === null ? Posts::authors() : [],
            'canPublish' => Gate::can('blog.publish')]);
    }

    /** May the signed-in person move this post to the trash (and back)? Editors: any post. Writers: their own drafts. */
    private static function mayTrash(array $post): bool
    {
        return Gate::can('blog.publish') || ((int) $post['author_id'] === (int) Auth::id() && in_array($post['trashed_from'] ?? $post['status'], ['draft', 'review'], true));
    }

    /** Where to go back to after a list action: the list as it was (same tab, filters and page) */
    private static function back(): string
    {
        $r = (string) ($_POST['back'] ?? '');
        $base = cb() . '/blog';
        return $r !== '' && str_starts_with($r, '?') && !preg_match('/[\r\n]/', $r) ? $base . $r : $base;
    }

    private function toTrash(array $post): void
    {
        DB::run("UPDATE posts SET trashed_from = status, status = 'trash', trashed_at = UTC_TIMESTAMP(), trashed_by = ? WHERE id = ? AND status <> 'trash'", [Auth::id(), $post['id']]);
    }

    private function fromTrash(array $post): void
    {
        // a scheduled post whose time passed while it was in the trash comes back as a draft, so nothing goes live by surprise
        DB::run("UPDATE posts SET status = CASE WHEN trashed_from IN ('draft','review','published') THEN trashed_from
                    WHEN trashed_from = 'scheduled' AND publish_at > UTC_TIMESTAMP() THEN 'scheduled' ELSE 'draft' END,
                  trashed_at = NULL, trashed_from = NULL, trashed_by = NULL WHERE id = ? AND status = 'trash'", [$post['id']]);
    }

    /** POST /blog/{id}/delete : moves the post to the trash (it can be restored for 30 days) */
    public function delete(string $id): void
    {
        Gate::require('blog.write');
        $this->csrf(self::back());
        $post = ctype_digit($id) ? Posts::find((int) $id) : null;
        if (!$post || !self::mayTrash($post)) {
            Session::flash('You cannot move that post to the trash.', 'error');
            redirect(self::back());
        }
        $this->toTrash($post);
        Activity::log('post.trash', $post['title']);
        Session::flash('"' . $post['title'] . '" moved to the trash. It is off the site and can be restored for ' . Posts::TRASH_DAYS . ' days.', 'ok', ['undo' => (int) $post['id']]);
        redirect(self::back());
    }

    /** POST /blog/{id}/restore */
    public function restore(string $id): void
    {
        Gate::require('blog.write');
        $this->csrf(self::back());
        $post = ctype_digit($id) ? Posts::find((int) $id) : null;
        if (!$post || $post['status'] !== 'trash' || !self::mayTrash($post)) {
            Session::flash('You cannot restore that post.', 'error');
            redirect(self::back());
        }
        $this->fromTrash($post);
        Activity::log('post.restore', $post['title']);
        Session::flash('"' . $post['title'] . '" restored.');
        redirect(self::back());
    }

    /** POST /blog/{id}/destroy : deletes a trashed post for good (editors and admins) */
    public function destroy(string $id): void
    {
        Gate::require('blog.publish');
        $this->csrf(self::back());
        $post = ctype_digit($id) ? Posts::find((int) $id) : null;
        if (!$post || $post['status'] !== 'trash') {
            Session::flash('Only posts in the trash can be deleted for good.', 'error');
            redirect(self::back());
        }
        DB::run('DELETE FROM posts WHERE id = ?', [$post['id']]);
        Activity::log('post.delete', $post['title']);
        Session::flash('"' . $post['title'] . '" deleted for good.');
        redirect(self::back());
    }

    /** POST /blog/empty-trash */
    public function emptyTrash(): void
    {
        Gate::require('blog.publish');
        $this->csrf(cb() . '/blog?status=trash');
        $n = DB::run("DELETE FROM posts WHERE status = 'trash'")->rowCount();
        Activity::log('post.empty_trash', $n . ' posts');
        Session::flash($n === 1 ? '1 post deleted for good.' : $n . ' posts deleted for good.');
        redirect(cb() . '/blog?status=trash');
    }

    /** POST /blog/{id}/duplicate : a draft copy with the same text, cover, category, tags and places */
    public function duplicate(string $id): void
    {
        $me = Gate::require('blog.write');
        $this->csrf(self::back());
        $post = ctype_digit($id) ? Posts::find((int) $id) : null;
        if (!$post || $post['status'] === 'trash' || (!Gate::can('blog.all') && (int) $post['author_id'] !== (int) $me['id'])) {
            Session::flash('You cannot copy that post.', 'error');
            redirect(self::back());
        }
        $title = mb_substr('Copy of ' . $post['title'], 0, 200);
        DB::run("INSERT INTO posts (slug, title, excerpt, body, cover_file, cover_alt, cover_credit, status, author_id, category_id, seo_title, seo_desc, reading_min, comments_open)
                 SELECT ?, ?, excerpt, body, cover_file, cover_alt, cover_credit, 'draft', ?, category_id, seo_title, seo_desc, reading_min, comments_open FROM posts WHERE id = ?",
            [Posts::uniqueSlug(slugify($title)), $title, (int) $me['id'], $post['id']]);
        $new = (int) DB::pdo()->lastInsertId();
        DB::run('INSERT INTO post_tags (post_id, term_id) SELECT ?, term_id FROM post_tags WHERE post_id = ?', [$new, $post['id']]);
        DB::run('INSERT INTO post_places (post_id, destination_id) SELECT ?, destination_id FROM post_places WHERE post_id = ?', [$new, $post['id']]);
        Activity::log('post.duplicate', $title);
        Session::flash('Copied. This is the new draft; the original is unchanged.');
        redirect(cb() . '/blog/' . $new . '/edit');
    }

    /** POST /blog/bulk : one action for the ticked posts */
    public function bulk(): void
    {
        Gate::require('blog.write');
        $back = self::back();
        $this->csrf($back);
        $do = (string) ($_POST['do'] ?? '');
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])))));
        $editor = Gate::can('blog.publish');
        if (!$ids || !in_array($do, ['trash', 'restore', 'destroy', 'publish', 'draft', 'feature', 'unfeature'], true)) {
            Session::flash('Tick at least one post, then choose an action.', 'error');
            redirect($back);
        }
        if (in_array($do, ['destroy', 'publish', 'draft', 'feature', 'unfeature'], true) && !$editor) {
            Session::flash('Only editors can do that.', 'error');
            redirect($back);
        }
        $done = $skipped = 0;
        foreach ($ids as $pid) {
            $post = Posts::find($pid);
            if (!$post) {
                continue;
            }
            $ok = match ($do) {
                'trash' => $post['status'] !== 'trash' && self::mayTrash($post),
                'restore' => $post['status'] === 'trash' && self::mayTrash($post),
                'destroy' => $post['status'] === 'trash',
                'publish' => in_array($post['status'], ['draft', 'review', 'scheduled'], true),
                'draft' => in_array($post['status'], ['review', 'scheduled', 'published'], true),
                default => $post['status'] !== 'trash',
            };
            if (!$ok) {
                $skipped++;
                continue;
            }
            match ($do) {
                'trash' => $this->toTrash($post),
                'restore' => $this->fromTrash($post),
                'destroy' => DB::run('DELETE FROM posts WHERE id = ?', [$pid]),
                'publish' => DB::run("UPDATE posts SET status = 'published', publish_at = IF(publish_at IS NULL OR publish_at > UTC_TIMESTAMP(), UTC_TIMESTAMP(), publish_at),
                                      first_published_at = COALESCE(first_published_at, UTC_TIMESTAMP()) WHERE id = ?", [$pid]),
                'draft' => DB::run("UPDATE posts SET status = 'draft' WHERE id = ?", [$pid]),
                'feature' => DB::run('UPDATE posts SET featured = 1 WHERE id = ?', [$pid]),
                'unfeature' => DB::run('UPDATE posts SET featured = 0 WHERE id = ?', [$pid]),
            };
            $done++;
        }
        Activity::log('post.bulk_' . $do, $done . ' posts');
        $verb = ['trash' => 'moved to the trash', 'restore' => 'restored', 'destroy' => 'deleted for good', 'publish' => 'published',
            'draft' => 'moved back to draft', 'feature' => 'marked as featured', 'unfeature' => 'no longer featured'][$do];
        $msg = ($done === 1 ? '1 post ' : $done . ' posts ') . $verb . '.';
        if ($skipped) {
            $msg .= ' ' . ($skipped === 1 ? '1 was' : $skipped . ' were') . ' skipped because that action does not apply to ' . ($skipped === 1 ? 'it' : 'them') . ' or you cannot change ' . ($skipped === 1 ? 'it' : 'them') . '.';
        }
        Session::flash($msg, $done ? 'ok' : 'error', $do === 'trash' && $done ? ['undo_ids' => $ids] : []);
        redirect($back);
    }

    /* ---------------------------------------------------------------- editor */
    public function create(): void
    {
        $me = Gate::require('blog.write');
        $post = ['id' => 0, 'slug' => '', 'title' => '', 'excerpt' => '', 'body' => '', 'cover_file' => null, 'cover_alt' => '', 'cover_credit' => '',
                 'status' => 'draft', 'publish_at' => null, 'author_id' => $me['id'], 'author' => $me['display_name'], 'category_id' => null,
                 'seo_title' => '', 'seo_desc' => '', 'featured' => 0, 'comments_open' => 1, 'first_published_at' => null];
        $this->editor($post, [], []);
    }

    public function edit(string $id): void
    {
        Gate::require('blog.write');
        $post = ctype_digit($id) ? Posts::find((int) $id) : null;
        if (!$post || (!Gate::can('blog.all') && (int) $post['author_id'] !== (int) Auth::id())) {
            Session::flash('That post was not found.', 'error');
            redirect(cb() . '/blog');
        }
        if ($post['status'] === 'trash') {
            Session::flash('"' . $post['title'] . '" is in the trash. Restore it to edit it.', 'error');
            redirect(cb() . '/blog?status=trash');
        }
        $this->editor($post, Posts::tags((int) $post['id']), Posts::places((int) $post['id']));
    }

    private function editor(array $post, array $tags, array $places): void
    {
        $local = null;
        if ($post['publish_at']) {
            $local = (new \DateTime((string) $post['publish_at'], new \DateTimeZone('UTC')))->setTimezone(self::zone())->format('Y-m-d\TH:i');
        }
        $this->page('console/blog/edit', [
            'title' => ($post['id'] ? 'Edit: ' . $post['title'] : 'Write a post') . ' | Console',
            'post' => $post,
            'tags' => implode(', ', array_column($tags, 'name')),
            'places' => $places,
            'categories' => Posts::terms('category'),
            'allTags' => array_column(Posts::terms('tag'), 'name'),
            'localAt' => $local,
            'zone' => self::zone()->getName(),
            'canPublish' => Gate::can('blog.publish'),
            'mayEdit' => self::mayEdit($post),
            'aiReady' => Settings::isSet('ai_api_key'),
            'imgReady' => \App\Services\BlogImage::ready(),
        ]);
    }

    /** POST blog/save : every button of the editor ends here; $_POST['do'] says which */
    public function save(): void
    {
        $me = Gate::require('blog.write');
        $id = (int) ($_POST['id'] ?? 0);
        $back = $id ? cb() . '/blog/' . $id . '/edit' : cb() . '/blog/new';
        $this->csrf($back);
        $old = $id ? Posts::find($id) : null;
        if ($old && $old['status'] === 'trash') {
            Session::flash('This post is in the trash. Restore it first.', 'error');
            redirect(cb() . '/blog?status=trash');
        }
        if ($id && (!$old || !self::mayEdit($old))) {
            Session::flash('You cannot change this post. Published posts are edited by an editor.', 'error');
            redirect(cb() . '/blog');
        }
        $do = (string) ($_POST['do'] ?? 'draft');
        $publish = Gate::can('blog.publish');
        $title = mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 200);
        if ($title === '') {
            $title = 'Untitled post';
        }
        $body = HtmlClean::post((string) ($_POST['body'] ?? ''));
        $text = HtmlClean::text($body);
        $excerpt = mb_substr(trim((string) ($_POST['excerpt'] ?? '')), 0, 320);
        if ($excerpt === '' && $text !== '') {
            $excerpt = mb_strimwidth(preg_replace('/\s+/u', ' ', $text), 0, 220, '…');
        }
        $slugIn = slugify(str_replace(["'", '’'], '', (string) ($_POST['slug'] ?? '') ?: $title));
        $slug = Posts::uniqueSlug($slugIn, $id);
        $cat = ctype_digit((string) ($_POST['category_id'] ?? '')) ? (int) $_POST['category_id'] : null;
        if ($cat && !DB::run("SELECT 1 FROM blog_terms WHERE id = ? AND type = 'category'", [$cat])->fetchColumn()) {
            $cat = null;
        }
        $cover = preg_match('/^[a-z0-9]{8,40}$/', (string) ($_POST['cover_file'] ?? '')) ? (string) $_POST['cover_file'] : null;

        // when, in the console's time zone
        $at = null;
        $atIn = trim((string) ($_POST['publish_at'] ?? ''));
        if ($atIn !== '') {
            try {
                $at = (new \DateTime($atIn, self::zone()))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            } catch (\Throwable $e) {
                $at = null;
            }
        }
        $status = $old['status'] ?? 'draft';
        $note = 'Saved.';
        switch ($do) {
            case 'review':
                $status = 'review';
                $note = 'Sent for review. An editor will publish it.';
                break;
            case 'publish':
                if (!$publish) {
                    $status = 'review';
                    $note = 'Sent for review. An editor will publish it.';
                    break;
                }
                $nowUtc = gmdate('Y-m-d H:i:s');
                if ($at !== null && $at > $nowUtc) {
                    $status = 'scheduled';
                    $note = 'Scheduled. It goes live on ' . (new \DateTime($at, new \DateTimeZone('UTC')))->setTimezone(self::zone())->format('j M Y, H:i') . ' (' . self::zone()->getName() . ').';
                } else {
                    $status = 'published';
                    $at = $at ?? $nowUtc;
                    $note = 'Published.';
                }
                break;
            case 'unpublish':
                if ($publish) {
                    $status = 'draft';
                    $note = 'Taken off the site. It is a draft again.';
                }
                break;
            default: // save: keep the status; a writer's sent post stays sent
                if (!$publish && $status === 'published') {
                    $status = 'review';
                }
        }
        if (in_array($status, ['published', 'scheduled'], true) && $at === null) {
            $at = gmdate('Y-m-d H:i:s');
        }
        $vals = [
            'slug' => $slug, 'title' => $title, 'excerpt' => $excerpt, 'body' => $body, 'cover_file' => $cover,
            'cover_alt' => mb_substr(trim((string) ($_POST['cover_alt'] ?? '')), 0, 200) ?: null,
            'cover_credit' => mb_substr(trim((string) ($_POST['cover_credit'] ?? '')), 0, 200) ?: null,
            'status' => $status, 'publish_at' => $at, 'category_id' => $cat,
            'seo_title' => mb_substr(trim((string) ($_POST['seo_title'] ?? '')), 0, 70) ?: null,
            'seo_desc' => mb_substr(trim((string) ($_POST['seo_desc'] ?? '')), 0, 170) ?: null,
            'reading_min' => Posts::readingMinutes($text),
            'featured' => $publish ? (int) !empty($_POST['featured']) : (int) ($old['featured'] ?? 0),
            'comments_open' => (int) !empty($_POST['comments_open']),
        ];
        if ($status === 'published' && empty($old['first_published_at'])) {
            $vals['first_published_at'] = gmdate('Y-m-d H:i:s');
        }
        if ($id) {
            DB::run('UPDATE posts SET ' . implode(', ', array_map(static fn($k) => "{$k} = ?", array_keys($vals))) . ' WHERE id = ?', [...array_values($vals), $id]);
        } else {
            $vals['author_id'] = (int) $me['id'];
            DB::run('INSERT INTO posts (' . implode(', ', array_keys($vals)) . ') VALUES (' . implode(', ', array_fill(0, count($vals), '?')) . ')', array_values($vals));
            $id = (int) DB::pdo()->lastInsertId();
        }
        if ($publish && ctype_digit((string) ($_POST['author_id'] ?? '')) && (int) $_POST['author_id'] !== (int) ($old['author_id'] ?? 0)) {
            DB::run("UPDATE posts SET author_id = ? WHERE id = ? AND EXISTS (SELECT 1 FROM users WHERE id = ? AND role IN ('writer','editor','admin'))", [(int) $_POST['author_id'], $id, (int) $_POST['author_id']]);
        }
        Posts::setTags($id, (string) ($_POST['tags'] ?? ''));
        Posts::setPlaces($id, array_map('intval', (array) ($_POST['places'] ?? [])));
        // a published post that changed address keeps its old address working
        if ($old && $old['slug'] !== $slug && !empty($old['first_published_at'])) {
            Redirects::add('/blog/' . $old['slug'], '/blog/' . $slug, true, (int) $me['id']);
        }
        Activity::log('post.' . $do, $title, Posts::STATUSES[$status] ?? $status);
        Session::flash($note);
        redirect(cb() . '/blog/' . $id . '/edit');
    }


    /* ---------------------------------------------------------------- photos */
    /** POST blog/upload : a photo for a post (JSON). Re-encoded as JPEG, which also strips camera data such as GPS. */
    public function upload(): void
    {
        $me = Gate::require('blog.write');
        if (!Session::checkCsrf()) {
            View::json(['ok' => false, 'error' => 'The page had expired. Reload it and try again.'], 400);
            return;
        }
        $f = $_FILES['photo'] ?? null;
        if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            View::json(['ok' => false, 'error' => 'No photo arrived. Photos up to 15 MB work.'], 400);
            return;
        }
        if ($f['size'] > 15 * 1048576) {
            View::json(['ok' => false, 'error' => 'That photo is over 15 MB.'], 400);
            return;
        }
        $info = @getimagesize($f['tmp_name']);
        $types = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp', IMAGETYPE_GIF => 'imagecreatefromgif'];
        if (!$info || !isset($types[$info[2]]) || $info[0] < 200 || $info[1] < 150 || $info[0] * $info[1] > 50_000_000) {
            View::json(['ok' => false, 'error' => 'Please use a JPEG, PNG or WebP photo at least 200 pixels wide.'], 400);
            return;
        }
        $img = @$types[$info[2]]($f['tmp_name']);
        if (!$img) {
            View::json(['ok' => false, 'error' => 'That photo could not be read.'], 400);
            return;
        }
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) { // turn phone photos the right way up
            $o = (int) (@exif_read_data($f['tmp_name'])['Orientation'] ?? 1);
            $img = match ($o) { 3 => imagerotate($img, 180, 0), 6 => imagerotate($img, -90, 0), 8 => imagerotate($img, 90, 0), default => $img };
        }
        $saved = \App\Services\BlogImage::save($img, (int) $me['id']);
        if (!$saved) {
            View::json(['ok' => false, 'error' => 'The photo could not be saved on the server.'], 500);
            return;
        }
        View::json(['ok' => true, 'url' => "/media/b/{$saved['file']}.jpg"] + $saved);
    }

    /** POST blog/ai-image : a cover image made by Google Gemini from a description (JSON) */
    public function aiImage(): void
    {
        $me = Gate::require('blog.write');
        if (!Session::checkCsrf()) {
            View::json(['ok' => false, 'error' => 'The page had expired. Reload it and try again.'], 400);
            return;
        }
        if (\App\Services\Throttle::tooMany('blog-ai-image', (string) $me['id'], 30, 60)) {
            View::json(['ok' => false, 'error' => 'That is 30 images in the last hour. Try again later.'], 429);
            return;
        }
        \App\Services\Throttle::hit('blog-ai-image', (string) $me['id']);
        $desc = trim(mb_substr((string) ($_POST['describe'] ?? ''), 0, 600));
        if ($desc === '') {
            $desc = trim(mb_substr((string) ($_POST['title'] ?? '') . '. ' . (string) ($_POST['excerpt'] ?? ''), 0, 600), ' .');
        }
        if ($desc === '') {
            View::json(['ok' => false, 'error' => 'Write a title first, or describe the picture you want.'], 400);
            return;
        }
        $r = \App\Services\BlogImage::generate(\App\Services\BlogImage::prompt($desc), (int) $me['id']);
        if (!$r['ok']) {
            View::json($r, 502);
            return;
        }
        \App\Services\Activity::log('Made a cover image with Gemini', 'blog');
        View::json(['ok' => true, 'url' => "/media/b/{$r['file']}.jpg", 'file' => $r['file'], 'width' => $r['width'], 'height' => $r['height'], 'credit' => \App\Services\BlogImage::AI_CREDIT]);
    }

    /** GET blog/places?q= : destinations to link a post to (JSON) */
    public function places(): void
    {
        Gate::require('blog.write');
        $q = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) {
            View::json([]);
            return;
        }
        $rows = DB::run('SELECT d.id, d.name, c.name AS country FROM destinations d JOIN countries c ON c.id = d.country_id
                         WHERE d.name LIKE ? ORDER BY d.name = ? DESC, d.sitelinks DESC LIMIT 12', [addcslashes($q, '%_\\') . '%', $q])->fetchAll();
        View::json(array_map(static fn($r) => ['id' => (int) $r['id'], 'label' => $r['name'] . ', ' . $r['country']], $rows));
    }

    /* ---------------------------------------------------------------- AI help */
    /** POST blog/ai : draft, improve, headlines or search details, from the AI provider set up in Integrations (JSON) */
    public function ai(): void
    {
        Gate::require('blog.write');
        if (!Session::checkCsrf()) {
            View::json(['ok' => false, 'error' => 'The page had expired. Reload it and try again.'], 400);
            return;
        }
        $do = (string) ($_POST['do'] ?? '');
        $title = mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 200);
        $brief = mb_substr(trim((string) ($_POST['brief'] ?? '')), 0, 2000);
        $body = mb_substr(HtmlClean::post((string) ($_POST['body'] ?? '')), 0, 40000);
        $places = mb_substr(trim((string) ($_POST['places'] ?? '')), 0, 400);
        $system = 'You write for inoutin.com, a friendly travel site that helps people plan day outings and holidays. '
            . 'Write in clear, warm, plain English for travellers from many countries. Short paragraphs. Never use em dashes; use commas or full stops instead. '
            . 'Do not invent facts you cannot be sure of, such as prices, opening hours, phone numbers or exact distances: write them as [check: what to confirm] so an editor can verify them. '
            . 'Do not mention that you are an AI.';
        $html = 'Reply with HTML only, using just <p>, <h2>, <h3>, <ul>, <ol>, <li>, <strong>, <em> and <blockquote>. No <h1>, no title, no markdown, no code fences.';
        switch ($do) {
            case 'draft':
                if ($title === '' && $brief === '') {
                    View::json(['ok' => false, 'error' => 'Give the post a title or write a few words about it first.']);
                    return;
                }
                $prompt = "Write a blog post of about 900 words.\nTitle: {$title}\n" . ($places !== '' ? "Places it is about: {$places}\n" : '')
                    . ($brief !== '' ? "Notes from the editor:\n{$brief}\n" : '') . "Use 4 to 6 sections with <h2> headings, practical tips travellers can act on, and a short closing paragraph.\n{$html}";
                $max = 2600;
                break;
            case 'improve':
                if (HtmlClean::text($body) === '') {
                    View::json(['ok' => false, 'error' => 'There is no text to improve yet.']);
                    return;
                }
                $prompt = "Improve this blog post: clearer, friendlier, better flow, fix grammar and spelling. Keep its meaning, facts, headings, links and length about the same.\n{$html} Keep any <a> links and <figure> or <img> elements exactly as they are.\n\nPost:\n{$body}";
                $max = 3500;
                break;
            case 'headlines':
                $prompt = "Suggest 6 headlines for this travel blog post. Each under 65 characters, specific and inviting, no clickbait, no em dashes. Reply with one headline per line and nothing else.\n"
                    . "Current title: {$title}\n" . ($brief !== '' ? "Notes: {$brief}\n" : '') . 'Post: ' . mb_substr(HtmlClean::text($body), 0, 3000);
                $max = 400;
                break;
            case 'seo':
                $prompt = "For this travel blog post, reply with JSON only, no other text, with these keys:\n"
                    . '"seo_title" (under 60 characters, for search results), "seo_desc" (140 to 155 characters, inviting, for search results), '
                    . '"excerpt" (one or two sentences for the blog list, under 200 characters), "slug" (a short web address, lowercase words joined by hyphens), '
                    . '"tags" (an array of 3 to 6 short tags).' . "\nTitle: {$title}\nPost: " . mb_substr(HtmlClean::text($body), 0, 5000);
                $max = 600;
                break;
            default:
                View::json(['ok' => false, 'error' => 'Unknown request.'], 400);
                return;
        }
        $r = AI::complete($system, $prompt, $max);
        if (!$r['ok']) {
            View::json(['ok' => false, 'error' => $r['error'] ?? 'The AI provider did not answer.']);
            return;
        }
        $text = trim((string) preg_replace('/^```(?:html|json)?\s*|\s*```$/m', '', (string) $r['text']));
        Activity::log('post.ai', $title ?: 'untitled', $do);
        if ($do === 'seo') {
            $j = json_decode((string) (preg_match('/\{.*\}/s', $text, $m) ? $m[0] : $text), true);
            if (!is_array($j)) {
                View::json(['ok' => false, 'error' => 'The answer could not be read. Try again.']);
                return;
            }
            $dash = static fn($v) => trim((string) preg_replace('/\s*—\s*/u', ', ', (string) $v));
            View::json(['ok' => true, 'seo_title' => mb_substr($dash($j['seo_title'] ?? ''), 0, 70), 'seo_desc' => mb_substr($dash($j['seo_desc'] ?? ''), 0, 170),
                'excerpt' => mb_substr($dash($j['excerpt'] ?? ''), 0, 320), 'slug' => slugify((string) ($j['slug'] ?? '')),
                'tags' => implode(', ', array_slice(array_map(static fn($t) => mb_substr(trim((string) $t), 0, 40), (array) ($j['tags'] ?? [])), 0, 6))]);
            return;
        }
        if ($do === 'headlines') {
            $lines = array_values(array_filter(array_map(static fn($l) => trim((string) preg_replace(['/^\s*(\d+[.)]|[-*•])\s*/u', '/\s*—\s*/u'], ['', ', '], $l), " \"'"), explode("\n", $text))));
            View::json(['ok' => true, 'headlines' => array_slice($lines, 0, 8)]);
            return;
        }
        View::json(['ok' => true, 'html' => HtmlClean::post($text)]);
    }

    /* ---------------------------------------------------------------- categories and tags */
    public function terms(): void
    {
        Gate::require('blog.terms');
        $this->page('console/blog/terms', ['title' => 'Categories and tags | Console', 'categories' => Posts::terms('category'), 'tags' => Posts::terms('tag')]);
    }

    public function saveTerm(): void
    {
        Gate::require('blog.terms');
        $this->csrf(cb() . '/blog/terms');
        $id = (int) ($_POST['id'] ?? 0);
        $type = ($_POST['type'] ?? '') === 'tag' ? 'tag' : 'category';
        if (!empty($_POST['delete']) && $id) {
            $t = DB::run('SELECT name FROM blog_terms WHERE id = ?', [$id])->fetchColumn();
            DB::run('DELETE FROM blog_terms WHERE id = ?', [$id]);
            Activity::log('term.delete', (string) $t);
            Session::flash('"' . $t . '" deleted. Its posts keep their other categories and tags.');
            redirect(cb() . '/blog/terms');
        }
        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 80);
        if ($name === '') {
            Session::flash('Give it a name.', 'error');
            redirect(cb() . '/blog/terms');
        }
        $slug = slugify((string) ($_POST['slug'] ?? '') ?: $name);
        $desc = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 300) ?: null;
        $sort = (int) ($_POST['sort'] ?? 0);
        $clash = DB::run('SELECT id FROM blog_terms WHERE type = ? AND slug = ? AND id <> ?', [$type, $slug, $id])->fetchColumn();
        if ($clash) {
            Session::flash('There is already one with that address.', 'error');
            redirect(cb() . '/blog/terms');
        }
        if ($id) {
            $old = DB::run('SELECT slug FROM blog_terms WHERE id = ?', [$id])->fetchColumn();
            DB::run('UPDATE blog_terms SET name = ?, slug = ?, description = ?, sort = ? WHERE id = ?', [$name, $slug, $desc, $sort, $id]);
            if ($old && $old !== $slug) {
                Redirects::add("/blog/{$type}/{$old}", "/blog/{$type}/{$slug}", true, Auth::id());
            }
        } else {
            DB::run('INSERT INTO blog_terms (type, name, slug, description, sort) VALUES (?, ?, ?, ?, ?)', [$type, $name, $slug, $desc, $sort]);
        }
        Activity::log('term.save', $name, $type);
        Session::flash('"' . $name . '" saved.');
        redirect(cb() . '/blog/terms');
    }

    /* ---------------------------------------------------------------- comments */
    public function comments(): void
    {
        Gate::require('comments');
        $tab = ($_GET['tab'] ?? '') === 'recent' ? 'recent' : 'pending';
        $this->page('console/blog/comments', ['title' => 'Comments | Console', 'tab' => $tab, 'rows' => Posts::commentQueue($tab), 'pending' => Posts::pendingComments()]);
    }

    public function decideComment(string $id): void
    {
        Gate::require('comments');
        $this->csrf(cb() . '/blog/comments');
        $do = (string) ($_POST['do'] ?? '');
        if (ctype_digit($id) && in_array($do, ['publish', 'decline', 'delete'], true)) {
            if ($do === 'delete') {
                DB::run('DELETE FROM post_comments WHERE id = ?', [(int) $id]);
            } else {
                DB::run('UPDATE post_comments SET status = ?, decided_at = UTC_TIMESTAMP() WHERE id = ?', [$do === 'publish' ? 'published' : 'declined', (int) $id]);
            }
            Activity::log('comment.' . $do, 'comment #' . (int) $id);
            Session::flash(['publish' => 'Comment published.', 'decline' => 'Comment declined; it stays hidden.', 'delete' => 'Comment deleted.'][$do]);
        }
        redirect(cb() . '/blog/comments' . (($_POST['tab'] ?? '') === 'recent' ? '?tab=recent' : ''));
    }
}
