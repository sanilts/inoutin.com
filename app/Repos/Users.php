<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\DB;
use App\Services\Mailer;

final class Users
{
    /** Bump when the Terms or Privacy notice change materially; members accept the version shown at sign-up */
    public const TERMS_VERSION = '2026-12-11';

    public static function byEmail(string $email): ?array
    {
        return DB::run('SELECT * FROM users WHERE email = ?', [self::normal($email)])->fetch() ?: null;
    }

    public static function byId(int $id): ?array
    {
        return DB::run('SELECT * FROM users WHERE id = ?', [$id])->fetch() ?: null;
    }

    public static function create(string $email, string $name, string $password): int
    {
        DB::run('INSERT INTO users (email, display_name, password_hash, terms_version) VALUES (?, ?, ?, ?)',
            [self::normal($email), $name, password_hash($password, PASSWORD_DEFAULT), self::TERMS_VERSION]);
        return (int) DB::pdo()->lastInsertId();
    }

    /** Deletes a member and everything linked to them, and fixes the ratings and vote counts they touched */
    public static function deleteAccount(int $id): void
    {
        $subjects = DB::run('SELECT DISTINCT subject_type, subject_id FROM reviews WHERE user_id = ?', [$id])->fetchAll();
        $voted = DB::run('SELECT review_id FROM review_votes WHERE user_id = ?', [$id])->fetchAll(\PDO::FETCH_COLUMN);
        DB::run('DELETE FROM trips WHERE user_id = ?', [$id]);
        DB::run('DELETE FROM users WHERE id = ?', [$id]); // reviews, votes, comments, app tokens and links go with it; reports they made stay without a name
        foreach ($voted as $rid) {
            DB::run('UPDATE reviews SET helpful_count = (SELECT COUNT(*) FROM review_votes WHERE review_id = ?) WHERE id = ?', [$rid, $rid]);
        }
        foreach ($subjects as $s) {
            Reviews::refreshRating($s['subject_type'], (int) $s['subject_id']);
        }
    }

    public static function normal(string $email): string
    {
        return strtolower(trim($email));
    }

    /** New one-time link token; only its hash is stored */
    public static function token(int $userId, string $purpose, int $ttlMinutes): string
    {
        DB::run('UPDATE user_tokens SET used_at = UTC_TIMESTAMP() WHERE user_id = ? AND purpose = ? AND used_at IS NULL', [$userId, $purpose]);
        $token = bin2hex(random_bytes(32));
        DB::run('INSERT INTO user_tokens (user_id, purpose, token_hash, expires_at) VALUES (?, ?, ?, UTC_TIMESTAMP() + INTERVAL ? MINUTE)',
            [$userId, $purpose, hash('sha256', $token), $ttlMinutes]);
        return $token;
    }

    /** Use a token once. Returns the user id or null if unknown, used or expired. */
    public static function useToken(string $token, string $purpose): ?int
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $row = DB::run('SELECT id, user_id FROM user_tokens WHERE token_hash = ? AND purpose = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP()',
            [hash('sha256', $token), $purpose])->fetch();
        if (!$row) {
            return null;
        }
        DB::run('UPDATE user_tokens SET used_at = UTC_TIMESTAMP() WHERE id = ?', [$row['id']]);
        return (int) $row['user_id'];
    }

    public static function sendVerification(array $u): bool
    {
        $link = rtrim((string) env('APP_URL', 'https://inoutin.com'), '/') . '/verify?token=' . self::token((int) $u['id'], 'verify', 60 * 48);
        return Mailer::send($u['email'], 'Confirm your email for inoutin',
            "Hi {$u['display_name']},\n\nPlease confirm this is your email address so you can write reviews on inoutin:\n\n{$link}\n\n"
            . "The link works for 48 hours. If you did not create an inoutin account, ignore this email and nothing will happen.\n\ninoutin");
    }
}
