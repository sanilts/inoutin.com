<?php
declare(strict_types=1);

/*
 * Makes cover images with Google Gemini for published blog posts that have no cover yet.
 * Each image costs a few cents on your Gemini account; posts are credited "AI-generated image (Google Gemini)".
 *
 *   php bin/blog-covers.php                  every published post without a cover
 *   php bin/blog-covers.php --slug=goa-winter-beach-guide
 *   php bin/blog-covers.php --limit=3        stop after three (try a few first)
 *   php bin/blog-covers.php --redo --slug=x  replace an existing cover on one post
 *
 * The picture description comes from cover_prompt in database/seed/*.json when the post came from there,
 * otherwise from the post's title and summary. Safe to re-run: posts that already have a cover are skipped.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;
use App\Services\BlogImage;

$opt = getopt('', ['slug:', 'limit:', 'redo']);
if (!BlogImage::ready()) {
    fwrite(STDERR, "No Gemini key saved. Add one in the console: Integrations, Cover images.\n");
    exit(1);
}
$prompts = $alts = [];
foreach (glob(dirname(__DIR__) . '/database/seed/*.json') ?: [] as $f) {
    foreach ((json_decode((string) file_get_contents($f), true)['posts'] ?? []) as $p) {
        if (!empty($p['cover_prompt'])) {
            $prompts[$p['slug']] = (string) $p['cover_prompt'];
            $alts[$p['slug']] = (string) ($p['cover_alt'] ?? '');
        }
    }
}
$where = "status = 'published'";
$args = [];
if (isset($opt['slug'])) {
    $where .= ' AND slug = ?';
    $args[] = $opt['slug'];
}
if (!(isset($opt['redo']) && isset($opt['slug']))) {
    $where .= " AND (cover_file IS NULL OR cover_file = '')";
}
$posts = DB::run("SELECT id, slug, title, excerpt, cover_alt FROM posts WHERE {$where} ORDER BY first_published_at", $args)->fetchAll();
$limit = (int) ($opt['limit'] ?? 0);
if ($limit > 0) {
    $posts = array_slice($posts, 0, $limit);
}
if (!$posts) {
    echo "Nothing to do: every published post has a cover.\n";
    exit(0);
}
$admin = DB::run("SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1")->fetchColumn();
$ok = 0;
foreach ($posts as $i => $p) {
    echo '[' . ($i + 1) . '/' . count($posts) . "] {$p['slug']} ... ";
    $desc = $prompts[$p['slug']] ?? trim($p['title'] . '. ' . $p['excerpt'], ' .');
    $r = BlogImage::generate(BlogImage::prompt($desc), $admin ? (int) $admin : null);
    if (!$r['ok']) {
        echo "failed: {$r['error']}\n";
        if (str_contains($r['error'], 'model') || str_contains($r['error'], 'key')) {
            exit(1); // the same problem would hit every post
        }
        continue;
    }
    $alt = $p['cover_alt'] !== '' ? $p['cover_alt'] : ($alts[$p['slug']] ?? mb_substr($p['title'], 0, 190));
    DB::run('UPDATE posts SET cover_file = ?, cover_credit = ?, cover_alt = ?, updated_at = updated_at WHERE id = ?', [$r['file'], BlogImage::AI_CREDIT, $alt, $p['id']]); // a new cover is not a text update, so the post keeps its date
    echo "done ({$r['width']}x{$r['height']})\n";
    $ok++;
    sleep(2); // stay well inside Gemini's rate limits
}
echo "Made {$ok} of " . count($posts) . " covers.\n";
