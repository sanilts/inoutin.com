<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\DB;

/** Blog posts, their categories, tags, linked places and comments */
final class Posts
{
    public const PER_PAGE = 12;
    public const STATUSES = ['draft' => 'Draft', 'review' => 'Waiting for review', 'scheduled' => 'Scheduled', 'published' => 'Published'];
    /** A post readers can see: published, or scheduled for a time that has come */
    public const LIVE = "p.status IN ('published', 'scheduled') AND p.publish_at <= UTC_TIMESTAMP()";

    private const LIST_COLS = 'p.id, p.slug, p.title, p.excerpt, p.cover_file, p.cover_alt, p.publish_at, p.reading_min, p.featured, p.status,
                               p.views, p.updated_at, p.author_id, u.display_name AS author, c.name AS category, c.slug AS category_slug';

    /** @return array{0: array, 1: int} live posts, newest first */
    public static function live(?string $category = null, ?string $tag = null, int $page = 1, int $per = self::PER_PAGE): array
    {
        $where = self::LIVE;
        $args = [];
        $join = '';
        if ($category !== null) {
            $where .= ' AND c.slug = ?';
            $args[] = $category;
        }
        if ($tag !== null) {
            $join = ' JOIN post_tags pt ON pt.post_id = p.id JOIN blog_terms t ON t.id = pt.term_id AND t.type = \'tag\' AND t.slug = ?';
            array_unshift($args, $tag);
        }
        $from = "FROM posts p LEFT JOIN users u ON u.id = p.author_id LEFT JOIN blog_terms c ON c.id = p.category_id{$join} WHERE {$where}";
        $total = (int) DB::run("SELECT COUNT(*) {$from}", $args)->fetchColumn();
        $rows = DB::run('SELECT ' . self::LIST_COLS . " {$from} ORDER BY p.publish_at DESC, p.id DESC LIMIT " . (int) $per . ' OFFSET ' . max(0, ($page - 1) * $per), $args)->fetchAll();
        return [$rows, $total];
    }

    public static function liveBySlug(string $slug): ?array
    {
        $p = DB::run('SELECT p.*, u.display_name AS author, c.name AS category, c.slug AS category_slug FROM posts p
                      LEFT JOIN users u ON u.id = p.author_id LEFT JOIN blog_terms c ON c.id = p.category_id
                      WHERE p.slug = ? AND ' . self::LIVE, [$slug])->fetch();
        return $p ?: null;
    }

    public static function find(int $id): ?array
    {
        $p = DB::run('SELECT p.*, u.display_name AS author FROM posts p LEFT JOIN users u ON u.id = p.author_id WHERE p.id = ?', [$id])->fetch();
        return $p ?: null;
    }

    /** Days a post stays in the trash before it is deleted for good */
    public const TRASH_DAYS = 30;
    public const SORTS = ['updated' => 'Last updated', 'published' => 'Publish date', 'views' => 'Most viewed', 'comments' => 'Most comments', 'title' => 'Title A to Z'];

    /**
     * For the console: every post, or only $authorId's. $status null = everything except the trash; 'trash' = the trash.
     * $f: q, category (id), author (id), sort (SORTS key), per (rows per page)
     * @return array{0: array, 1: int}
     */
    public static function console(?string $status, ?int $authorId, array $f = [], int $page = 1): array
    {
        $where = $status === 'trash' ? "p.status = 'trash'" : "p.status <> 'trash'";
        $args = [];
        if ($status !== null && isset(self::STATUSES[$status])) {
            $where .= ' AND p.status = ?';
            $args[] = $status;
        }
        if ($authorId !== null) {
            $where .= ' AND p.author_id = ?';
            $args[] = $authorId;
        }
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $where .= ' AND (p.title LIKE ? OR p.slug LIKE ?)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            array_push($args, $like, $like);
        }
        if (!empty($f['category'])) {
            $where .= ' AND p.category_id = ?';
            $args[] = (int) $f['category'];
        }
        if (!empty($f['author'])) {
            $where .= ' AND p.author_id = ?';
            $args[] = (int) $f['author'];
        }
        $order = match ($f['sort'] ?? 'updated') {
            'published' => 'p.publish_at IS NULL, p.publish_at DESC',
            'views' => 'p.views DESC',
            'comments' => 'comments DESC',
            'title' => 'p.title ASC',
            default => $status === 'trash' ? 'p.trashed_at DESC' : 'p.updated_at DESC',
        };
        $per = in_array((int) ($f['per'] ?? 25), [10, 25, 50, 100], true) ? (int) $f['per'] : 25;
        $from = "FROM posts p LEFT JOIN users u ON u.id = p.author_id LEFT JOIN blog_terms c ON c.id = p.category_id LEFT JOIN users tb ON tb.id = p.trashed_by WHERE {$where}";
        $total = (int) DB::run("SELECT COUNT(*) {$from}", $args)->fetchColumn();
        $rows = DB::run('SELECT ' . self::LIST_COLS . ", p.trashed_at, p.trashed_from, p.first_published_at, tb.display_name AS trashed_by_name,
                         (SELECT COUNT(*) FROM post_comments pc WHERE pc.post_id = p.id AND pc.status = 'published') AS comments
                         {$from} ORDER BY {$order}, p.id DESC LIMIT {$per} OFFSET " . max(0, ($page - 1) * $per), $args)->fetchAll();
        return [$rows, $total];
    }

    public static function statusCounts(?int $authorId = null): array
    {
        $out = array_fill_keys(array_keys(self::STATUSES), 0);
        foreach (DB::run("SELECT status, COUNT(*) n FROM posts WHERE status <> 'trash'" . ($authorId ? ' AND author_id = ' . (int) $authorId : '') . ' GROUP BY status')->fetchAll() as $r) {
            $out[$r['status']] = (int) $r['n'];
        }
        return $out;
    }

    public static function trashCount(?int $authorId = null): int
    {
        return (int) DB::run("SELECT COUNT(*) FROM posts WHERE status = 'trash'" . ($authorId ? ' AND author_id = ' . (int) $authorId : ''))->fetchColumn();
    }

    /** People who have written posts, for the author filter */
    public static function authors(): array
    {
        return DB::run("SELECT u.id, u.display_name FROM users u WHERE EXISTS (SELECT 1 FROM posts p WHERE p.author_id = u.id) ORDER BY u.display_name")->fetchAll();
    }

    /** Deletes posts that have been in the trash longer than TRASH_DAYS. Returns how many. */
    public static function purgeTrash(): int
    {
        return DB::run("DELETE FROM posts WHERE status = 'trash' AND trashed_at < UTC_TIMESTAMP() - INTERVAL " . self::TRASH_DAYS . ' DAY')->rowCount();
    }

    public static function uniqueSlug(string $slug, int $exceptId = 0): string
    {
        $base = substr($slug !== '' ? $slug : 'post', 0, 140);
        $try = $base;
        for ($i = 2; DB::run('SELECT 1 FROM posts WHERE slug = ? AND id <> ?', [$try, $exceptId])->fetchColumn(); $i++) {
            $try = $base . '-' . $i;
        }
        return $try;
    }

    /* ------------------------------------------------------------ terms */
    public static function terms(string $type): array
    {
        return DB::run("SELECT t.*, (SELECT COUNT(*) FROM posts p WHERE " . ($type === 'category' ? 'p.category_id = t.id' : 'p.id IN (SELECT post_id FROM post_tags WHERE term_id = t.id)') . " AND " . self::LIVE . ") AS live_posts
                        FROM blog_terms t WHERE t.type = ? ORDER BY " . ($type === 'category' ? 't.sort, t.name' : 't.name'), [$type])->fetchAll();
    }

    public static function term(string $type, string $slug): ?array
    {
        $t = DB::run('SELECT * FROM blog_terms WHERE type = ? AND slug = ?', [$type, $slug])->fetch();
        return $t ?: null;
    }

    public static function tags(int $postId): array
    {
        return DB::run("SELECT t.* FROM post_tags pt JOIN blog_terms t ON t.id = pt.term_id WHERE pt.post_id = ? ORDER BY t.name", [$postId])->fetchAll();
    }

    /** Tags from a comma-separated list, created when new */
    public static function setTags(int $postId, string $list): void
    {
        DB::run('DELETE FROM post_tags WHERE post_id = ?', [$postId]);
        $names = array_slice(array_unique(array_filter(array_map(static fn($t) => mb_substr(trim($t), 0, 60), explode(',', $list)))), 0, 12);
        foreach ($names as $name) {
            $slug = slugify($name);
            DB::run("INSERT IGNORE INTO blog_terms (type, name, slug) VALUES ('tag', ?, ?)", [$name, $slug]);
            $tid = (int) DB::run("SELECT id FROM blog_terms WHERE type = 'tag' AND slug = ?", [$slug])->fetchColumn();
            DB::run('INSERT IGNORE INTO post_tags (post_id, term_id) VALUES (?, ?)', [$postId, $tid]);
        }
    }

    /* ------------------------------------------------------------ places */
    public static function places(int $postId): array
    {
        return DB::run('SELECT d.id, d.name, d.slug, d.summary, d.image_file, d.image_license, c.slug AS country_slug, c.name AS country
                        FROM post_places pp JOIN destinations d ON d.id = pp.destination_id JOIN countries c ON c.id = d.country_id
                        WHERE pp.post_id = ? ORDER BY d.sitelinks DESC', [$postId])->fetchAll();
    }

    public static function setPlaces(int $postId, array $ids): void
    {
        DB::run('DELETE FROM post_places WHERE post_id = ?', [$postId]);
        foreach (array_slice(array_unique(array_filter(array_map('intval', $ids))), 0, 12) as $id) {
            DB::run('INSERT IGNORE INTO post_places (post_id, destination_id) SELECT ?, id FROM destinations WHERE id = ?', [$postId, $id]);
        }
    }

    /** Live posts about a destination, for its page */
    public static function forDestination(int $destId, int $limit = 3): array
    {
        return DB::run('SELECT ' . self::LIST_COLS . ' FROM post_places pp JOIN posts p ON p.id = pp.post_id
                        LEFT JOIN users u ON u.id = p.author_id LEFT JOIN blog_terms c ON c.id = p.category_id
                        WHERE pp.destination_id = ? AND ' . self::LIVE . ' ORDER BY p.publish_at DESC LIMIT ' . (int) $limit, [$destId])->fetchAll();
    }

    /** Other live posts sharing a tag, place or the category */
    public static function related(array $post, int $limit = 3): array
    {
        return DB::run('SELECT ' . self::LIST_COLS . ',
                          (SELECT COUNT(*) FROM post_tags a JOIN post_tags b ON b.term_id = a.term_id WHERE a.post_id = p.id AND b.post_id = ?) * 2
                          + (SELECT COUNT(*) FROM post_places a JOIN post_places b ON b.destination_id = a.destination_id WHERE a.post_id = p.id AND b.post_id = ?) * 3
                          + (p.category_id <=> ?) AS score
                        FROM posts p LEFT JOIN users u ON u.id = p.author_id LEFT JOIN blog_terms c ON c.id = p.category_id
                        WHERE p.id <> ? AND ' . self::LIVE . ' ORDER BY score DESC, p.publish_at DESC LIMIT ' . (int) $limit,
            [$post['id'], $post['id'], $post['category_id'], $post['id']])->fetchAll();
    }

    /* ------------------------------------------------------------ comments */
    public static function comments(int $postId): array
    {
        return DB::run("SELECT pc.id, pc.body, pc.created_at, u.display_name FROM post_comments pc JOIN users u ON u.id = pc.user_id
                        WHERE pc.post_id = ? AND pc.status = 'published' ORDER BY pc.created_at", [$postId])->fetchAll();
    }

    public static function commentQueue(string $tab): array
    {
        $where = $tab === 'recent' ? "pc.status <> 'pending'" : "pc.status = 'pending'";
        return DB::run("SELECT pc.*, u.display_name, u.email, p.title, p.slug FROM post_comments pc JOIN users u ON u.id = pc.user_id JOIN posts p ON p.id = pc.post_id
                        WHERE {$where} ORDER BY pc.created_at DESC LIMIT 200")->fetchAll();
    }

    public static function pendingComments(): int
    {
        return (int) DB::run("SELECT COUNT(*) FROM post_comments WHERE status = 'pending'")->fetchColumn();
    }

    /** Words to minutes at 220 words a minute */
    public static function readingMinutes(string $text): int
    {
        return max(1, (int) round(str_word_count($text) / 220));
    }
}
