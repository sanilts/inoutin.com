<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\DB;
use App\Services\Mailer;
use App\Services\ReviewChecks;

final class Reviews
{
    public const TRIP_TYPES = ['couples' => 'Couples', 'family' => 'Family', 'friends' => 'Friends', 'solo' => 'Solo', 'business' => 'Business'];
    public const REPORT_REASONS = [
        'fake'      => 'Not a real experience, or written for payment',
        'conflict'  => 'Written by the owner, staff or a competitor',
        'offensive' => 'Hateful, threatening or abusive',
        'private'   => 'Shares someone\'s private information',
        'offtopic'  => 'Not about this place',
        'other'     => 'Something else',
    ];
    public const REJECT_REASONS = [
        'guidelines'  => 'It breaks our review guidelines',
        'not_genuine' => 'It does not appear to describe a genuine first-hand visit',
        'conflict'    => 'It appears to be written by someone connected to the place',
        'offensive'   => 'It contains hateful, threatening or abusive language',
        'private'     => 'It contains personal or contact information',
        'promotion'   => 'It contains advertising or links',
        'offtopic'    => 'It is not about this place',
    ];
    public const SORTS = ['newest' => 'Newest', 'highest' => 'Highest rated', 'lowest' => 'Lowest rated', 'helpful' => 'Most helpful'];
    public const PER_PAGE = 10;

    /** Published reviews of a subject: [rows, total] */
    public static function forSubject(string $type, int $id, string $sort, int $page, ?int $viewerId): array
    {
        $order = match ($sort) {
            'highest' => 'r.rating DESC, r.published_at DESC',
            'lowest'  => 'r.rating ASC, r.published_at DESC',
            'helpful' => 'r.helpful_count DESC, r.published_at DESC',
            default   => 'r.published_at DESC',
        };
        $total = (int) DB::run("SELECT COUNT(*) FROM reviews WHERE subject_type = ? AND subject_id = ? AND status = 'published'", [$type, $id])->fetchColumn();
        $rows = DB::run(
            "SELECT r.*, u.display_name, (SELECT COUNT(*) FROM reviews x WHERE x.user_id = r.user_id AND x.status = 'published') AS author_reviews,
                    EXISTS(SELECT 1 FROM review_votes v WHERE v.review_id = r.id AND v.user_id = ?) AS voted
             FROM reviews r JOIN users u ON u.id = r.user_id
             WHERE r.subject_type = ? AND r.subject_id = ? AND r.status = 'published'
             ORDER BY {$order} LIMIT " . self::PER_PAGE . ' OFFSET ' . max(0, ($page - 1) * self::PER_PAGE),
            [(int) $viewerId, $type, $id]
        )->fetchAll();
        return [$rows, $total];
    }

    /** @return array<int,int> stars => count of published reviews */
    public static function distribution(string $type, int $id): array
    {
        $out = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach (DB::run("SELECT rating, COUNT(*) n FROM reviews WHERE subject_type = ? AND subject_id = ? AND status = 'published' GROUP BY rating", [$type, $id])->fetchAll() as $r) {
            $out[(int) $r['rating']] = (int) $r['n'];
        }
        return $out;
    }

    public static function mine(int $userId, string $type, int $id): ?array
    {
        return DB::run('SELECT * FROM reviews WHERE user_id = ? AND subject_type = ? AND subject_id = ?', [$userId, $type, $id])->fetch() ?: null;
    }

    public static function find(int $id): ?array
    {
        return DB::run('SELECT * FROM reviews WHERE id = ?', [$id])->fetch() ?: null;
    }

    /** Everything a member has written, with where it is */
    /** Newest published reviews across the site, with the place, its photo and the author's first name */
    public static function latest(int $limit = 3): array
    {
        return DB::run(
            "SELECT r.id, r.rating, r.title, r.body, r.trip_type, r.visit_month, r.published_at, u.display_name,
                    COALESCE(a.name, dd.name, rs.name) AS subject_name, c.name AS country,
                    CASE WHEN a.id IS NOT NULL THEN CONCAT('/things-to-do/', c.slug, '/', a.slug)
                         WHEN dd.id IS NOT NULL THEN CONCAT('/destinations/', c.slug, '/', dd.slug)
                         WHEN rs.id IS NOT NULL THEN CONCAT('/restaurants/', c.slug, '/', rs.slug) END AS subject_url,
                    CASE WHEN a.id IS NOT NULL AND a.image_file IS NOT NULL AND a.image_license IS NOT NULL THEN CONCAT('/media/a/', a.id)
                         WHEN dd.id IS NOT NULL AND dd.image_file IS NOT NULL AND dd.image_license IS NOT NULL THEN CONCAT('/media/d/', dd.id)
                         WHEN rs.id IS NOT NULL AND rs.image_file IS NOT NULL AND rs.image_license IS NOT NULL THEN CONCAT('/media/r/', rs.id) END AS subject_img
             FROM reviews r JOIN users u ON u.id = r.user_id
             LEFT JOIN attractions a ON r.subject_type = 'attraction' AND a.id = r.subject_id
             LEFT JOIN destinations dd ON r.subject_type = 'destination' AND dd.id = r.subject_id
             LEFT JOIN restaurants rs ON r.subject_type = 'restaurant' AND rs.id = r.subject_id
             LEFT JOIN countries c ON c.id = COALESCE(a.country_id, dd.country_id, rs.country_id)
             WHERE r.status = 'published' AND c.id IS NOT NULL
             ORDER BY r.published_at DESC LIMIT " . max(1, min(12, $limit))
        )->fetchAll();
    }

    public static function byUser(int $userId): array
    {
        return DB::run(
            "SELECT r.*, COALESCE(a.name, dd.name, rs.name) AS subject_name,
                    CASE WHEN a.id IS NOT NULL THEN CONCAT('/things-to-do/', c.slug, '/', a.slug)
                         WHEN dd.id IS NOT NULL THEN CONCAT('/destinations/', c.slug, '/', dd.slug)
                         WHEN rs.id IS NOT NULL THEN CONCAT('/restaurants/', c.slug, '/', rs.slug) END AS subject_url
             FROM reviews r LEFT JOIN attractions a ON r.subject_type = 'attraction' AND a.id = r.subject_id
             LEFT JOIN destinations dd ON r.subject_type = 'destination' AND dd.id = r.subject_id
             LEFT JOIN restaurants rs ON r.subject_type = 'restaurant' AND rs.id = r.subject_id
             LEFT JOIN countries c ON c.id = COALESCE(a.country_id, dd.country_id, rs.country_id)
             WHERE r.user_id = ? ORDER BY r.created_at DESC",
            [$userId]
        )->fetchAll();
    }

    /** Validate the form. Returns [clean values, errors] */
    public static function validate(array $in): array
    {
        $v = [
            'rating'    => (int) ($in['rating'] ?? 0),
            'title'     => trim(preg_replace('/\s+/u', ' ', (string) ($in['title'] ?? ''))),
            'body'      => trim(str_replace("\r\n", "\n", (string) ($in['body'] ?? ''))),
            'visit'     => (string) ($in['visit'] ?? ''),
            'trip_type' => isset(self::TRIP_TYPES[$in['trip_type'] ?? '']) ? $in['trip_type'] : null,
            'certify'   => !empty($in['certify']),
        ];
        $v['body'] = preg_replace("/\n{3,}/", "\n\n", $v['body']);
        $err = [];
        if ($v['rating'] < 1 || $v['rating'] > 5) {
            $err['rating'] = 'Choose a rating from 1 to 5 stars.';
        }
        if (mb_strlen($v['title']) < 3 || mb_strlen($v['title']) > 120) {
            $err['title'] = 'Give your review a title (3 to 120 characters).';
        }
        $len = mb_strlen($v['body']);
        if ($len < 100) {
            $err['body'] = 'Please write at least 100 characters so other travellers learn something (' . $len . ' so far).';
        } elseif ($len > 5000) {
            $err['body'] = 'Please keep it under 5,000 characters.';
        }
        if (!preg_match('/^(\d{4})-(\d{2})$/', $v['visit'], $m) || (int) $m[2] < 1 || (int) $m[2] > 12) {
            $err['visit'] = 'Tell us when you went.';
        } else {
            $ts = gmmktime(0, 0, 0, (int) $m[2], 1, (int) $m[1]);
            if ($ts > time() || $ts < strtotime('-10 years')) {
                $err['visit'] = 'Choose a month in the last 10 years, not in the future.';
            }
        }
        if (!$v['certify']) {
            $err['certify'] = 'Please confirm the statement above to post your review.';
        }
        return [$v, $err];
    }

    /** Create or update a member's review. Returns the new status. */
    public static function save(int $userId, string $type, int $subjectId, array $v, ?array $existing): string
    {
        $flags = ReviewChecks::flags($userId, $v['title'], $v['body'], $existing ? (int) $existing['id'] : null);
        if ($existing && in_array($existing['status'], ['rejected', 'removed'], true)) {
            $flags[] = 'edited after a moderator decision'; // a person looks again before it can return
        }
        $status = $flags ? 'pending' : 'published';
        $args = [$v['rating'], $v['title'], $v['body'], ReviewChecks::hash($v['body']), $v['visit'] . '-01', $v['trip_type'], $status, $flags ? implode(', ', $flags) : null];
        if ($existing) {
            DB::run("UPDATE reviews SET rating = ?, title = ?, body = ?, body_hash = ?, visit_month = ?, trip_type = ?, status = ?, auto_flags = ?,
                       status_reason = NULL, certified_at = UTC_TIMESTAMP(), edited_at = IF(published_at IS NULL, NULL, UTC_TIMESTAMP()),
                       published_at = IF(? = 'published', COALESCE(published_at, UTC_TIMESTAMP()), published_at)
                     WHERE id = ?", array_merge($args, [$status, $existing['id']]));
        } else {
            DB::run("INSERT INTO reviews (rating, title, body, body_hash, visit_month, trip_type, status, auto_flags, user_id, subject_type, subject_id, published_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, IF(? = 'published', UTC_TIMESTAMP(), NULL))",
                array_merge($args, [$userId, $type, $subjectId, $status]));
        }
        self::refreshRating($type, $subjectId);
        return $status;
    }

    public static function delete(array $r): void
    {
        DB::run('DELETE FROM reviews WHERE id = ?', [$r['id']]);
        self::refreshRating($r['subject_type'], (int) $r['subject_id']);
    }

    /** Admin decision: publish, reject (never published) or remove (was published). Emails the author with the reason. */
    public static function decide(array $r, string $action, ?string $reasonKey, ?string $note, int $adminId): void
    {
        $reason = null;
        if ($action !== 'publish') {
            $reason = self::REJECT_REASONS[$reasonKey] ?? self::REJECT_REASONS['guidelines'];
            if ($note) {
                $reason .= '. ' . mb_substr(trim($note), 0, 180);
            }
        }
        $status = match ($action) {
            'publish' => 'published',
            'remove'  => 'removed',
            default   => 'rejected',
        };
        DB::run("UPDATE reviews SET status = ?, status_reason = ?, moderated_by = ?, moderated_at = UTC_TIMESTAMP(),
                   published_at = IF(? = 'published', COALESCE(published_at, UTC_TIMESTAMP()), published_at) WHERE id = ?",
            [$status, $reason, $adminId, $status, $r['id']]);
        DB::run('UPDATE review_reports SET resolved_at = UTC_TIMESTAMP() WHERE review_id = ? AND resolved_at IS NULL', [$r['id']]);
        self::refreshRating($r['subject_type'], (int) $r['subject_id']);

        $u = Users::byId((int) $r['user_id']);
        if ($u && $status !== 'published') {
            $what = $status === 'removed' ? 'has been removed from inoutin' : 'was not published on inoutin';
            Mailer::send($u['email'], 'About your review "' . $r['title'] . '"',
                "Hi {$u['display_name']},\n\nYour review \"{$r['title']}\" {$what}.\n\nReason: {$reason}\n\n"
                . "You can edit it from your account and it will be checked again:\n" . rtrim((string) env('APP_URL', 'https://inoutin.com'), '/') . "/account\n\n"
                . "If you think we got this wrong, reply to this email and a person will look at it again. Our review guidelines are at "
                . rtrim((string) env('APP_URL', 'https://inoutin.com'), '/') . "/review-guidelines\n\ninoutin");
        }
    }

    /** Keep the place's average and count in step with its published reviews */
    public static function refreshRating(string $type, int $id): void
    {
        $table = ['attraction' => 'attractions', 'destination' => 'destinations', 'restaurant' => 'restaurants'][$type] ?? null;
        if ($table === null) {
            return;
        }
        DB::run("UPDATE {$table} SET
                   rating_count = (SELECT COUNT(*) FROM reviews WHERE subject_type = ? AND subject_id = ? AND status = 'published'),
                   rating_avg = (SELECT ROUND(AVG(rating), 2) FROM reviews WHERE subject_type = ? AND subject_id = ? AND status = 'published')
                 WHERE id = ?", [$type, $id, $type, $id, $id]);
        if ($type === 'restaurant') {
            // travellers' reviews move a restaurant up its destination's list straight away
            DB::run('UPDATE restaurants r JOIN (
                       SELECT x.id, ROW_NUMBER() OVER (ORDER BY x.score + LEAST(x.rating_count, 20) * COALESCE(x.rating_avg, 0) DESC, x.id) AS rd
                       FROM restaurants x WHERE x.destination_id = (SELECT destination_id FROM restaurants WHERE id = ?)
                     ) t ON t.id = r.id SET r.rank_in_dest = t.rd', [$id]);
        }
    }

    public static function toggleVote(int $reviewId, int $userId): void
    {
        $had = DB::run('DELETE FROM review_votes WHERE review_id = ? AND user_id = ?', [$reviewId, $userId])->rowCount();
        if (!$had) {
            DB::run('INSERT IGNORE INTO review_votes (review_id, user_id) VALUES (?, ?)', [$reviewId, $userId]);
        }
        DB::run('UPDATE reviews SET helpful_count = (SELECT COUNT(*) FROM review_votes WHERE review_id = ?) WHERE id = ?', [$reviewId, $reviewId]);
    }

    /** A report puts the review in the admin queue; three open reports hide it until a person decides */
    public static function report(array $r, ?int $userId, string $reason, ?string $note): void
    {
        DB::run('INSERT IGNORE INTO review_reports (review_id, user_id, reason, note) VALUES (?, ?, ?, ?)',
            [$r['id'], $userId, $reason, $note !== null ? mb_substr($note, 0, 500) : null]);
        $open = (int) DB::run('SELECT COUNT(*) FROM review_reports WHERE review_id = ? AND resolved_at IS NULL', [$r['id']])->fetchColumn();
        DB::run('UPDATE reviews SET report_count = ? WHERE id = ?', [$open, $r['id']]);
        if ($open >= 3 && $r['status'] === 'published') {
            DB::run("UPDATE reviews SET status = 'pending', auto_flags = CONCAT_WS(', ', auto_flags, 'reported 3 times') WHERE id = ?", [$r['id']]);
            self::refreshRating($r['subject_type'], (int) $r['subject_id']);
        }
    }

    /** Admin queue: held reviews and published reviews with open reports */
    public static function queue(string $tab): array
    {
        $where = match ($tab) {
            'reported' => "r.status = 'published' AND r.report_count > 0",
            'recent'   => "r.created_at > UTC_TIMESTAMP() - INTERVAL 14 DAY",
            default    => "r.status = 'pending'",
        };
        return DB::run(
            "SELECT r.*, u.display_name, u.email, u.created_at AS member_since, COALESCE(a.name, dd.name, rs.name) AS subject_name,
                    CASE WHEN a.id IS NOT NULL THEN CONCAT('/things-to-do/', c.slug, '/', a.slug)
                         WHEN dd.id IS NOT NULL THEN CONCAT('/destinations/', c.slug, '/', dd.slug)
                         WHEN rs.id IS NOT NULL THEN CONCAT('/restaurants/', c.slug, '/', rs.slug) END AS subject_url,
                    (SELECT GROUP_CONCAT(CONCAT(rr.reason, IF(rr.note IS NULL, '', CONCAT(': ', rr.note))) SEPARATOR ' | ')
                       FROM review_reports rr WHERE rr.review_id = r.id AND rr.resolved_at IS NULL) AS reports
             FROM reviews r JOIN users u ON u.id = r.user_id
             LEFT JOIN attractions a ON r.subject_type = 'attraction' AND a.id = r.subject_id
             LEFT JOIN destinations dd ON r.subject_type = 'destination' AND dd.id = r.subject_id
             LEFT JOIN restaurants rs ON r.subject_type = 'restaurant' AND rs.id = r.subject_id
             LEFT JOIN countries c ON c.id = COALESCE(a.country_id, dd.country_id, rs.country_id)
             WHERE {$where} ORDER BY r.created_at ASC LIMIT 100"
        )->fetchAll();
    }

    public static function counts(): array
    {
        return DB::run("SELECT SUM(status = 'pending') AS pending, SUM(status = 'published' AND report_count > 0) AS reported FROM reviews")->fetch() ?: [];
    }
}
