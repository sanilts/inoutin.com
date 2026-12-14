<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Gate;
use App\Core\Session;
use App\Core\View;
use App\Repos\Posts;
use App\Services\Commons;
use App\Services\Seo;
use App\Services\Settings;
use App\Services\Throttle;

/** The public blog: /blog, categories, tags, posts, comments, RSS feed and post photos */
final class BlogController
{
    public function index(): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        [$rows, $total] = Posts::live(null, null, $page);
        $this->listPage($rows, $total, $page, null, null);
    }

    public function category(string $slug): void
    {
        $t = Posts::term('category', $slug);
        if (!$t) {
            $this->notFound();
            return;
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));
        [$rows, $total] = Posts::live($slug, null, $page);
        $this->listPage($rows, $total, $page, $t, 'category');
    }

    public function tag(string $slug): void
    {
        $t = Posts::term('tag', $slug);
        if (!$t) {
            $this->notFound();
            return;
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));
        [$rows, $total] = Posts::live(null, $slug, $page);
        $this->listPage($rows, $total, $page, $t, 'tag');
    }

    private function listPage(array $rows, int $total, int $page, ?array $term, ?string $type): void
    {
        $base = $term ? "/blog/{$type}/{$term['slug']}" : '/blog';
        $name = $term ? $term['name'] : 'The inoutin blog';
        $trail = [['Blog', $term ? '/blog' : null]];
        if ($term) {
            $trail[] = [$term['name'], null];
        }
        View::render('blog/index', [
            'title' => ($term ? "{$term['name']} | inoutin blog" : 'Travel blog: guides, itineraries and tips | inoutin') . ($page > 1 ? " (page {$page})" : ''),
            'description' => $term && $term['description'] ? $term['description']
                : ($term ? "Travel stories and tips about {$term['name']} from inoutin." : 'Destination guides, itineraries, food and practical travel tips from the inoutin team.'),
            'robots' => ($type === 'tag' && $total < 2) ? 'noindex, follow' : Seo::robots(), // thin tag pages stay out of search
            'jsonld' => Seo::listing($term ? [['Blog', '/blog'], [$term['name'], null]] : [['Blog', null]], array_map(static fn($p) => [$p['title'], '/blog/' . $p['slug']], $rows)),
            'ogImage' => ($first = array_values(array_filter($rows, static fn($p) => $p['cover_file']))[0] ?? null) ? '/media/b/' . $first['cover_file'] . '.jpg' : null,
            'feed' => true,
            'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => (int) max(1, ceil($total / Posts::PER_PAGE)),
            'term' => $term, 'type' => $type, 'base' => $base, 'name' => $name,
            'categories' => array_values(array_filter(Posts::terms('category'), static fn($c) => (int) $c['live_posts'] > 0)),
        ]);
    }

    public function show(string $slug): void
    {
        $p = Posts::liveBySlug($slug);
        $preview = false;
        if (!$p && Auth::user() && Gate::can('blog.write')) { // writers and editors can see a draft before it goes live
            $p = DB::run('SELECT p.*, u.display_name AS author, c.name AS category, c.slug AS category_slug FROM posts p
                          LEFT JOIN users u ON u.id = p.author_id LEFT JOIN blog_terms c ON c.id = p.category_id WHERE p.slug = ?', [$slug])->fetch() ?: null;
            $preview = (bool) $p;
        }
        if (!$p) {
            $this->notFound();
            return;
        }
        if (!$preview && !self::isBot()) {
            DB::run('UPDATE posts SET views = views + 1 WHERE id = ?', [$p['id']]);
        }
        $me = Auth::user();
        View::render('blog/show', [
            'title' => ($p['seo_title'] ?: $p['title']) . ' | inoutin',
            'description' => $p['seo_desc'] ?: ($p['excerpt'] ?: null),
            'robots' => $preview ? 'noindex, nofollow' : Seo::robots(),
            'jsonld' => $preview ? null : self::schema($p),
            'ogImage' => $p['cover_file'] ? '/media/b/' . $p['cover_file'] . '.jpg' : null,
            'ogType' => 'article',
            'feed' => true,
            'post' => $p,
            'preview' => $preview,
            'tags' => Posts::tags((int) $p['id']),
            'places' => Posts::places((int) $p['id']),
            'related' => Posts::related($p),
            'comments' => Posts::comments((int) $p['id']),
            'commentsOn' => (string) (Settings::get('blog_comments') ?: 'on') === 'on' && (int) $p['comments_open'] === 1,
            'me' => $me,
            'myPending' => $me ? (int) DB::run("SELECT COUNT(*) FROM post_comments WHERE post_id = ? AND user_id = ? AND status = 'pending'", [$p['id'], $me['id']])->fetchColumn() : 0,
        ]);
    }

    /** POST /blog/{slug}/comment : a member's comment. Clean ones go live; the rest wait for an editor. */
    public function comment(string $slug): void
    {
        $back = '/blog/' . $slug . '#comments';
        $u = Auth::requireUser();
        $p = Posts::liveBySlug($slug);
        if (!$p || (int) $p['comments_open'] !== 1 || (string) (Settings::get('blog_comments') ?: 'on') !== 'on') {
            redirect('/blog/' . $slug);
        }
        if (!Session::checkCsrf()) {
            Session::flash('That form had expired. Please try again.', 'error');
            redirect($back);
        }
        if (!$u['email_verified_at']) {
            Session::flash('Please confirm your email address first (see your account page), then you can comment.', 'error');
            redirect($back);
        }
        $body = trim((string) preg_replace("/\n{3,}/", "\n\n", str_replace("\r", '', (string) ($_POST['body'] ?? ''))));
        if (mb_strlen($body) < 10 || mb_strlen($body) > 2000) {
            Session::flash('Comments are between 10 and 2,000 characters.', 'error');
            redirect($back);
        }
        if (Throttle::tooMany('comment', (string) $u['id'], 8, 60)) {
            Session::flash('That is a lot of comments in an hour. Please try again later.', 'error');
            redirect($back);
        }
        Throttle::hit('comment', (string) $u['id']);
        $flags = self::flags((int) $u['id'], $body);
        DB::run('INSERT INTO post_comments (post_id, user_id, body, status, auto_flags) VALUES (?, ?, ?, ?, ?)',
            [$p['id'], $u['id'], $body, $flags ? 'pending' : 'published', $flags ? implode(', ', $flags) : null]);
        \App\Services\Stats::event('comment', $p['slug']);
        Session::flash($flags ? 'Thanks. Your comment will appear once an editor has read it.' : 'Thanks, your comment is live.');
        redirect($back);
    }

    /** @return string[] reasons to hold a comment for a person to read */
    private static function flags(int $userId, string $body): array
    {
        $f = [];
        if (preg_match('~(https?://|www\.|\b[a-z0-9-]+\.(com|net|org|in|co|io|info|biz)\b)~i', $body)) {
            $f[] = 'link';
        }
        if (preg_match('/[\w.+-]+@[\w-]+\.[\w.]+/', $body) || preg_match('/(\+?\d[\d\s().-]{8,}\d)/', $body)) {
            $f[] = 'contact details';
        }
        if (preg_match('/\b(fuck|shit|cunt|bitch|bastard|asshole|nigger|faggot|retard|whore|slut)/i', $body)) {
            $f[] = 'language';
        }
        $letters = preg_replace('/[^\p{L}]/u', '', $body);
        if (mb_strlen($letters) > 40 && mb_strlen(preg_replace('/[^\p{Lu}]/u', '', $body)) / mb_strlen($letters) > 0.6) {
            $f[] = 'all capitals';
        }
        if (DB::run('SELECT 1 FROM post_comments WHERE user_id = ? AND body = ? LIMIT 1', [$userId, $body])->fetchColumn()) {
            $f[] = 'same text again';
        }
        if ((int) DB::run('SELECT COUNT(*) FROM post_comments WHERE user_id = ?', [$userId])->fetchColumn() === 0
            && (int) DB::run('SELECT COUNT(*) FROM reviews WHERE user_id = ? AND status = \'published\'', [$userId])->fetchColumn() === 0) {
            $f[] = 'first comment'; // a person reads a newcomer's first word
        }
        return $f;
    }

    /** GET /blog/feed.xml : RSS of the latest 20 posts */
    public function feed(): void
    {
        [$rows] = Posts::live(null, null, 1, 20);
        $base = Seo::base();
        header('Content-Type: application/rss+xml; charset=utf-8');
        header('Cache-Control: public, max-age=900');
        $x = static fn($s) => htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>'
            . '<title>inoutin blog</title><link>' . $base . '/blog</link><description>Destination guides, itineraries and travel tips from inoutin.</description><language>en</language>'
            . '<atom:link href="' . $base . '/blog/feed.xml" rel="self" type="application/rss+xml"/>';
        foreach ($rows as $p) {
            echo '<item><title>' . $x($p['title']) . '</title><link>' . $base . '/blog/' . $x($p['slug']) . '</link><guid isPermaLink="true">' . $base . '/blog/' . $x($p['slug']) . '</guid>'
                . '<pubDate>' . gmdate('D, d M Y H:i:s', strtotime($p['publish_at'] . ' UTC')) . ' GMT</pubDate>'
                . ($p['category'] ? '<category>' . $x($p['category']) . '</category>' : '')
                . '<description>' . $x((string) $p['excerpt']) . '</description></item>';
        }
        echo '</channel></rss>';
    }

    /** GET /media/b/{file} : a blog photo, as WebP when the browser takes it; ?s=m is a 900 px copy for lists */
    public function media(string $file): void
    {
        if (!preg_match('/^([a-z0-9]{8,40})\.jpg$/', $file, $m)) {
            http_response_code(404);
            return;
        }
        $path = STORAGE_PATH . '/media/b/' . $m[1] . '.jpg';
        if (!is_file($path)) {
            http_response_code(404);
            header('Cache-Control: public, max-age=600');
            return;
        }
        if (($_GET['s'] ?? '') === 'm') {
            $path = Commons::derived($path, STORAGE_PATH . '/media/b/' . $m[1] . '-m.jpg', 900) ?? $path;
        }
        Commons::serveFile($path);
    }

    private static function schema(array $p): array
    {
        $base = Seo::base();
        $a = [
            '@type' => 'BlogPosting',
            'headline' => mb_substr($p['title'], 0, 110),
            'url' => $base . '/blog/' . $p['slug'],
            'mainEntityOfPage' => $base . '/blog/' . $p['slug'],
            'datePublished' => gmdate('c', strtotime(($p['first_published_at'] ?: $p['publish_at']) . ' UTC')),
            'dateModified' => gmdate('c', strtotime($p['updated_at'] . ' UTC')),
            'author' => ['@type' => 'Organization', 'name' => 'inoutin', 'url' => $base . '/'],
            'publisher' => ['@type' => 'Organization', 'name' => 'inoutin', 'logo' => ['@type' => 'ImageObject', 'url' => $base . '/assets/img/logo.svg']],
            'description' => $p['seo_desc'] ?: $p['excerpt'],
        ];
        if ($p['cover_file']) {
            $a['image'] = $base . '/media/b/' . $p['cover_file'] . '.jpg';
        }
        if ($p['category']) {
            $a['articleSection'] = $p['category'];
        }
        $trail = [['Blog', '/blog']];
        if ($p['category']) {
            $trail[] = [$p['category'], '/blog/category/' . $p['category_slug']];
        }
        $trail[] = [$p['title'], null];
        return [$a, Seo::listing($trail, [])[0]];
    }

    private static function isBot(): bool
    {
        return (bool) preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|curl|wget|python|headless/i', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    }

    private function notFound(): void
    {
        if (\App\Repos\Redirects::follow((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH))) {
            return; // this post or category moved to a new address
        }
        http_response_code(404);
        View::render('errors/404', ['title' => 'Page not found']);
    }
}
