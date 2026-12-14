<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Keeps bots out of public forms (sign-up, password reset) without a third-party captcha.
 * Each form carries a hidden trap field, a signed time stamp and a small check filled in by the page's own script.
 * A submission scores points for each warning sign; at 3 or more it is treated as a bot.
 * Bots get the normal success screen but nothing is created and no email is sent, so they learn nothing.
 */
final class BotGuard
{
    public const BLOCK_AT = 3;
    private const MIN_SECONDS = 3;

    /** Hidden fields to print inside a form */
    public static function fields(string $form): string
    {
        $t = (string) time();
        $sig = self::sign($form, $t);
        return '<div class="hp" aria-hidden="true"><label>Leave this empty <input type="text" name="website" value="" tabindex="-1" autocomplete="off"></label></div>'
            . '<input type="hidden" name="_ft" value="' . $t . '.' . $sig . '">'
            . '<input type="hidden" name="_fj" value="" data-fj="' . substr($sig, 0, 12) . '">'
            . '<style>.hp{position:absolute!important;left:-9999px!important;width:1px;height:1px;overflow:hidden}</style>'
            . '<script>document.querySelectorAll("[data-fj]").forEach(function(i){i.value=i.getAttribute("data-fj").split("").reverse().join("")});</script>';
    }

    /**
     * Scores a submission. Returns ['score' => int, 'reasons' => string[], 'name' => bool (the name alone looks machine-made)].
     * @param array{name?:string, email?:string} $data
     */
    public static function check(string $form, array $data): array
    {
        $score = 0;
        $why = [];
        if (trim((string) ($_POST['website'] ?? '')) !== '') {
            $score += 10;
            $why[] = 'trap field filled';
        }
        [$t, $sig] = array_pad(explode('.', (string) ($_POST['_ft'] ?? ''), 2), 2, '');
        if (!ctype_digit($t) || !hash_equals(self::sign($form, $t), $sig)) {
            $score += 3;
            $why[] = 'no form stamp';
        } else {
            $age = time() - (int) $t;
            if ($age < self::MIN_SECONDS) { // 2, not 3: a person using a password manager can be quick
                $score += 2;
                $why[] = "sent in {$age}s";
            }
            if ((string) ($_POST['_fj'] ?? '') !== strrev(substr($sig, 0, 12))) {
                $score += 2;
                $why[] = 'page script did not run';
            }
        }
        $nameBad = false;
        if (isset($data['name']) && self::randomName((string) $data['name'])) {
            $score += 3;
            $why[] = 'random-looking name';
            $nameBad = true;
        }
        if (isset($data['email']) && self::dottedGmail((string) $data['email'])) {
            $score += 2;
            $why[] = 'Gmail address with many dots';
        }
        if ($score < self::BLOCK_AT && $score > 0) { // only spend an IP lookup on submissions that already look doubtful
            $risk = IPzentra::risk(Throttle::ip());
            if ($risk) {
                $score += 2;
                $why[] = $risk;
            }
        }
        return ['score' => $score, 'reasons' => $why, 'name' => $nameBad];
    }

    public static function isBot(array $result): bool
    {
        return $result['score'] >= self::BLOCK_AT;
    }

    /** One line per blocked submission in storage/logs/bots.log (kept 30 days by housekeeping) */
    public static function log(string $form, array $result, string $email = ''): void
    {
        $line = gmdate('Y-m-d H:i:s') . "\t{$form}\t" . Throttle::ip() . "\t" . preg_replace('/\s+/', ' ', mb_substr($email, 0, 120)) . "\t" . $result['score'] . "\t" . implode(', ', $result['reasons']) . "\n";
        @file_put_contents(STORAGE_PATH . '/logs/bots.log', $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * Names like "tGgNxiUzXvlgQVTkDcl" or "osqjugkkoXrEqsqW": one long word with capitals in odd places
     * and runs of consonants no language uses. Two of the three signs are needed.
     */
    public static function randomName(string $name): bool
    {
        $n = trim($name);
        if (!preg_match('/^[A-Za-z]+$/', $n)) {
            return false; // spaces, accents, other scripts, hyphens or apostrophes: a person typed it
        }
        $signs = 0;
        if (strlen($n) >= 12) {
            $signs++;
        }
        $inner = preg_replace('/(Mc|Mac|De|Di|La|Le|Van|Von|O)(?=[A-Z])/', '', substr($n, 1)); // McDonald, MacKenzie, DeLuca, VanDyke
        if (preg_match_all('/[A-Z]/', (string) $inner) >= 2) {
            $signs++;
        }
        if (preg_match('/[bcdfghjklmnpqrstvwxz]{4,}/i', $n)) {
            $signs++;
        }
        return $signs >= 2;
    }

    /** "d.a.l.b.r.i.g.h.t@gmail.com": the same Gmail inbox written many ways, a common trick in sign-up abuse */
    public static function dottedGmail(string $email): bool
    {
        $email = strtolower(trim($email));
        if (!preg_match('/^([^@]+)@(gmail|googlemail)\.com$/', $email, $m)) {
            return false;
        }
        return substr_count($m[1], '.') >= 3;
    }

    private static function sign(string $form, string $t): string
    {
        return substr(hash_hmac('sha256', 'form|' . $form . '|' . $t, Settings::pepper()), 0, 32);
    }
}
