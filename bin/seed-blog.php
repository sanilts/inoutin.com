<?php
declare(strict_types=1);

/*
 * Loads ready-written blog posts from a JSON file into the blog, as published posts on the dates in the file.
 *
 *   php bin/seed-blog.php                                   database/seed/blog-2025.json, author = first admin
 *   php bin/seed-blog.php --file=database/seed/x.json --author=you@example.com
 *   php bin/seed-blog.php --dry                             show what would happen, change nothing
 *   php bin/seed-blog.php --reset-dates                     posts from the file show no "Updated" date again
 *
 * Safe to re-run: a post whose address (slug) already exists is skipped, never overwritten.
 * Place names in the text written as <a data-place="Goa|IN">Goa</a> become links to that destination page
 * when the destination exists on this site, and plain text when it does not.
 * Covers are not included: make them afterwards with php bin/blog-covers.php (Gemini) or in the editor.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;
use App\Repos\Posts;
use App\Services\HtmlClean;

$opt = getopt('', ['file:', 'author:', 'dry', 'reset-dates']);
$file = $opt['file'] ?? dirname(__DIR__) . '/database/seed/blog-2025.json';
if (!str_starts_with($file, '/')) {
    $file = dirname(__DIR__) . '/' . $file;
}
$dry = isset($opt['dry']);
$data = json_decode((string) @file_get_contents($file), true);
if (!is_array($data['posts'] ?? null)) {
    fwrite(STDERR, "Could not read posts from {$file}\n");
    exit(1);
}

if (isset($opt['reset-dates'])) {
    $n = 0;
    foreach ($data['posts'] as $p) {
        $n += DB::run('UPDATE posts SET updated_at = first_published_at WHERE slug = ? AND first_published_at IS NOT NULL AND updated_at <> first_published_at', [(string) $p['slug']])->rowCount();
    }
    echo "Reset the date on {$n} posts.\n";
    exit(0);
}

$author = isset($opt['author'])
    ? DB::run("SELECT id, email FROM users WHERE email = ? AND role IN ('writer','editor','admin')", [$opt['author']])->fetch()
    : DB::run("SELECT id, email FROM users WHERE role = 'admin' ORDER BY id LIMIT 1")->fetch();
if (!$author) {
    fwrite(STDERR, "No author found. Give --author=email of a writer, editor or admin (php bin/make-admin.php makes one).\n");
    exit(1);
}

/** The destination for "Name|CC": the best-known match in that country */
$findPlace = static function (string $spec): ?array {
    static $cache = [];
    if (array_key_exists($spec, $cache)) {
        return $cache[$spec];
    }
    [$name, $cc] = array_pad(explode('|', $spec, 2), 2, '');
    $row = DB::run(
        'SELECT d.id, d.slug, c.slug AS country_slug FROM destinations d JOIN countries c ON c.id = d.country_id
          WHERE c.iso2 = ? AND (d.name = ? OR d.slug = ?) ORDER BY d.sitelinks DESC LIMIT 1',
        [strtoupper(trim($cc)), trim($name), strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($name)))]
    )->fetch();
    return $cache[$spec] = $row ?: null;
};

$tz = new DateTimeZone((string) (\App\Services\Settings::get('blog_timezone') ?: 'Asia/Kolkata'));
$added = $skipped = 0;
foreach ($data['posts'] as $p) {
    $slug = (string) $p['slug'];
    if (DB::run('SELECT 1 FROM posts WHERE slug = ?', [$slug])->fetchColumn()) {
        echo "skip   {$slug} (already there)\n";
        $skipped++;
        continue;
    }
    $missing = [];
    $body = preg_replace_callback('~<a data-place="([^"]+)">(.*?)</a>~s', static function ($m) use ($findPlace, &$missing) {
        $d = $findPlace(html_entity_decode($m[1]));
        if (!$d) {
            $missing[] = explode('|', $m[1])[0];
            return $m[2];
        }
        return '<a href="/destinations/' . $d['country_slug'] . '/' . $d['slug'] . '">' . $m[2] . '</a>';
    }, (string) $p['body']);
    $body = HtmlClean::post((string) $body);
    $placeIds = [];
    foreach (($p['places'] ?? []) as [$n, $cc]) {
        $d = $findPlace($n . '|' . $cc);
        if ($d) {
            $placeIds[] = (int) $d['id'];
        } else {
            $missing[] = $n;
        }
    }
    $when = (new DateTimeImmutable((string) $p['date'], $tz))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $cat = DB::run("SELECT id FROM blog_terms WHERE type = 'category' AND slug = ?", [(string) ($p['category'] ?? '')])->fetchColumn();
    $missing = array_values(array_unique($missing));
    echo ($dry ? 'would  ' : 'add    ') . substr((string) $p['date'], 0, 10) . "  {$slug}" . ($missing ? '  (not on this site yet, left as plain text: ' . implode(', ', $missing) . ')' : '') . "\n";
    if ($dry) {
        continue;
    }
    DB::run(
        "INSERT INTO posts (slug, title, excerpt, body, cover_alt, status, publish_at, first_published_at, author_id, category_id,
                            seo_title, seo_desc, reading_min, featured, comments_open, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, 'published', ?, ?, ?, ?, ?, ?, ?, 0, 1, ?, ?)",
        [$slug, (string) $p['title'], (string) ($p['excerpt'] ?? ''), $body, (string) ($p['cover_alt'] ?? ''), $when, $when, (int) $author['id'],
         $cat ? (int) $cat : null, (string) ($p['seo_title'] ?? ''), (string) ($p['seo_desc'] ?? ''), Posts::readingMinutes(HtmlClean::text($body)), $when, $when]
    );
    $id = (int) DB::pdo()->lastInsertId();
    Posts::setTags($id, (string) ($p['tags'] ?? ''));
    Posts::setPlaces($id, $placeIds);
    $added++;
}
if (!$dry && $added) {
    \App\Services\Activity::log("Loaded {$added} blog posts from " . basename($file), 'blog');
}
echo $dry ? "Dry run: nothing changed.\n" : "Done: {$added} added, {$skipped} already there. Author: {$author['email']}.\n";
if (!$dry && $added) {
    echo "Covers next: php bin/blog-covers.php (needs a Gemini key in Integrations, Cover images).\n";
}
