<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Automatic checks before a review goes live. A review that trips any check waits for a person
 * to read it; nothing is rejected automatically, and the star rating plays no part in any check.
 */
final class ReviewChecks
{
    private const WORDS = ['fuck', 'shit', 'cunt', 'bitch', 'bastard', 'asshole', 'motherfucker', 'nigger', 'faggot', 'retard', 'whore', 'slut'];

    /** @return string[] reasons to hold for a person to read */
    public static function flags(int $userId, string $title, string $body, ?int $exceptId = null): array
    {
        $text = $title . ' ' . $body;
        $flags = [];
        if (preg_match('~(https?://|www\.|\b[a-z0-9-]+\.(com|net|org|in|co|io|info|biz)\b)~i', $text)) {
            $flags[] = 'link';
        }
        if (preg_match('/[\w.+-]+@[\w-]+\.[\w.]+/', $text) || preg_match('/(\+?\d[\d\s().-]{8,}\d)/', $text)) {
            $flags[] = 'contact details';
        }
        $low = strtolower($text);
        foreach (self::WORDS as $w) {
            if (preg_match('/\b' . preg_quote($w, '/') . '/', $low)) {
                $flags[] = 'language';
                break;
            }
        }
        $letters = preg_replace('/[^\p{L}]/u', '', $text);
        $caps = preg_replace('/[^\p{Lu}]/u', '', $text);
        if (mb_strlen($letters) > 40 && mb_strlen($caps) / mb_strlen($letters) > 0.6) {
            $flags[] = 'all capitals';
        }
        if (preg_match('/(.)\1{7,}/u', $text)) {
            $flags[] = 'repeated characters';
        }
        $dup = (int) DB::run('SELECT COUNT(*) FROM reviews WHERE body_hash = ? AND id <> ?', [self::hash($body), (int) $exceptId])->fetchColumn();
        if ($dup > 0) {
            $flags[] = 'same text as another review';
        }
        $recent = (int) DB::run('SELECT COUNT(*) FROM reviews WHERE user_id = ? AND created_at > UTC_TIMESTAMP() - INTERVAL 1 DAY AND id <> ?', [$userId, (int) $exceptId])->fetchColumn();
        if ($recent >= 5) {
            $flags[] = 'many reviews in one day';
        }
        return $flags;
    }

    public static function hash(string $body): string
    {
        return hash('sha256', mb_strtolower(preg_replace('/\s+/u', ' ', trim($body))));
    }
}
