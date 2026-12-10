<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Plain-text email over SMTP (any provider: Postmark, Brevo, Amazon SES, Microsoft 365...).
 * Configured by admins at /admin/settings (or MAIL_HOST, MAIL_PORT... in .env).
 * With no SMTP server set, the message is written to storage/logs/mail.log.
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $text): bool
    {
        $host = (string) Settings::get('mail_host', '');
        $from = (string) Settings::get('mail_from', 'noreply@inoutin.com');
        $fromName = (string) Settings::get('mail_from_name', 'inoutin');
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $to . $subject)) {
            return false;
        }
        $message = self::compose($to, $subject, $text, $from, $fromName);
        if ($host === '') {
            @file_put_contents(STORAGE_PATH . '/logs/mail.log', "----- " . gmdate('c') . "\n" . $message . "\n", FILE_APPEND);
            return true;
        }
        try {
            self::smtp($host, (int) Settings::get('mail_port', '587'), (string) Settings::get('mail_user', ''), (string) Settings::get('mail_pass', ''), $from, $to, $message);
            self::$lastError = null;
            return true;
        } catch (\Throwable $e) {
            self::$lastError = $e->getMessage();
            error_log('mail to ' . $to . ' failed: ' . $e->getMessage());
            return false;
        }
    }

    /** Why the last send failed (shown on the admin test button) */
    public static ?string $lastError = null;

    private static function compose(string $to, string $subject, string $text, string $from, string $fromName): string
    {
        $domain = substr(strrchr($from, '@') ?: '@inoutin.com', 1);
        $headers = [
            'Date: ' . date('r'),
            'From: ' . self::encode($fromName) . " <{$from}>",
            "To: <{$to}>",
            'Subject: ' . self::encode($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . "@{$domain}>",
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        return implode("\r\n", $headers) . "\r\n\r\n" . rtrim(chunk_split(base64_encode(str_replace("\n", "\r\n", str_replace("\r\n", "\n", $text)))));
    }

    private static function encode(string $s): string
    {
        return preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
    }

    private static function smtp(string $host, int $port, string $user, string $pass, string $from, string $to, string $message): void
    {
        $remote = ($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $fp = @stream_socket_client($remote, $errno, $errstr, 15);
        if (!$fp) {
            throw new \RuntimeException("connect {$remote}: {$errstr}");
        }
        stream_set_timeout($fp, 20);
        $expect = static function (array $codes) use ($fp): string {
            $all = '';
            while (($line = fgets($fp, 1024)) !== false) {
                $all .= $line;
                if (strlen($line) < 4 || $line[3] !== '-') {
                    break;
                }
            }
            if (!in_array((int) substr($all, 0, 3), $codes, true)) {
                throw new \RuntimeException('SMTP: ' . trim($all));
            }
            return $all;
        };
        $cmd = static function (string $c, array $codes) use ($fp, $expect): string {
            fwrite($fp, $c . "\r\n");
            return $expect($codes);
        };
        $expect([220]);
        $ehlo = $cmd('EHLO inoutin.com', [250]);
        if ($port !== 465 && stripos($ehlo, 'STARTTLS') !== false) {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new \RuntimeException('STARTTLS failed');
            }
            $cmd('EHLO inoutin.com', [250]);
        }
        if ($user !== '') {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($user), [334]);
            $cmd(base64_encode($pass), [235]);
        }
        $cmd("MAIL FROM:<{$from}>", [250]);
        $cmd("RCPT TO:<{$to}>", [250, 251]);
        $cmd('DATA', [354]);
        $body = preg_replace('/^\./m', '..', $message);
        $cmd($body . "\r\n.", [250]);
        fwrite($fp, "QUIT\r\n");
        fclose($fp);
    }
}
