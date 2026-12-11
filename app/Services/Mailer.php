<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Plain-text email through the service chosen at /admin/settings: an SMTP server, or the API of
 * Postmark, SendGrid, Mailgun, Amazon SES, Brevo, Resend, Mailjet or SparkPost.
 * With nothing set up, the message is written to storage/logs/mail.log instead.
 */
final class Mailer
{
    /** Why the last send failed (shown on the admin test button) */
    public static ?string $lastError = null;

    public const API_DRIVERS = ['postmark', 'sendgrid', 'mailgun', 'ses', 'brevo', 'resend', 'mailjet', 'sparkpost'];

    public static function driver(): string
    {
        $d = (string) Settings::get('mail_driver', 'smtp');
        return in_array($d, self::API_DRIVERS, true) ? $d : 'smtp';
    }

    /** Is a real sending service set up? */
    public static function configured(): bool
    {
        $d = self::driver();
        if ($d === 'smtp') {
            return Settings::isSet('mail_host');
        }
        if (!Settings::isSet('mail_api_key')) {
            return false;
        }
        return match ($d) {
            'ses'     => Settings::isSet('mail_api_secret') && Settings::isSet('mail_region'),
            'mailjet' => Settings::isSet('mail_api_secret'),
            'mailgun' => Settings::isSet('mail_domain'),
            default   => true,
        };
    }

    public static function send(string $to, string $subject, string $text): bool
    {
        self::$lastError = null;
        $from = (string) Settings::get('mail_from', 'noreply@inoutin.com');
        $fromName = (string) Settings::get('mail_from_name', 'inoutin');
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $to . $subject . $fromName)) {
            self::$lastError = 'Invalid recipient or subject.';
            return false;
        }
        if (!self::configured()) {
            @file_put_contents(STORAGE_PATH . '/logs/mail.log', "----- " . gmdate('c') . "\n" . self::compose($to, $subject, $text, $from, $fromName) . "\n", FILE_APPEND);
            return true;
        }
        try {
            $driver = self::driver();
            if ($driver === 'smtp') {
                self::smtp((string) Settings::get('mail_host'), (int) Settings::get('mail_port', '587'), (string) Settings::get('mail_user', ''),
                    (string) Settings::get('mail_pass', ''), $from, $to, self::compose($to, $subject, $text, $from, $fromName));
            } else {
                self::api($driver, $to, $subject, $text, $from, $fromName);
            }
            return true;
        } catch (\Throwable $e) {
            self::$lastError = $e->getMessage();
            error_log('mail to ' . $to . ' failed: ' . $e->getMessage());
            return false;
        }
    }

    /* ---------------------------------------------------------------- provider APIs */

    private static function api(string $driver, string $to, string $subject, string $text, string $from, string $fromName): void
    {
        $key = (string) Settings::get('mail_api_key');
        $secret = (string) Settings::get('mail_api_secret', '');
        $region = strtolower(trim((string) Settings::get('mail_region', '')));
        $named = self::encode($fromName) . " <{$from}>";

        switch ($driver) {
            case 'postmark':
                $r = self::http('https://api.postmarkapp.com/email', self::json(['From' => $named, 'To' => $to, 'Subject' => $subject, 'TextBody' => $text, 'MessageStream' => 'outbound']),
                    ['Content-Type: application/json', 'X-Postmark-Server-Token: ' . $key]);
                break;
            case 'sendgrid':
                $r = self::http('https://api.sendgrid.com/v3/mail/send', self::json([
                    'personalizations' => [['to' => [['email' => $to]]]], 'from' => ['email' => $from, 'name' => $fromName],
                    'subject' => $subject, 'content' => [['type' => 'text/plain', 'value' => $text]],
                ]), ['Content-Type: application/json', 'Authorization: Bearer ' . $key]);
                break;
            case 'mailgun':
                $host = $region === 'eu' ? 'api.eu.mailgun.net' : 'api.mailgun.net';
                $r = self::http("https://{$host}/v3/" . rawurlencode((string) Settings::get('mail_domain')) . '/messages',
                    http_build_query(['from' => $named, 'to' => $to, 'subject' => $subject, 'text' => $text]), [], 'api:' . $key);
                break;
            case 'ses':
                $r = self::ses($key, $secret, $region ?: 'us-east-1', self::json([
                    'FromEmailAddress' => $named, 'Destination' => ['ToAddresses' => [$to]],
                    'Content' => ['Simple' => ['Subject' => ['Data' => $subject, 'Charset' => 'UTF-8'], 'Body' => ['Text' => ['Data' => $text, 'Charset' => 'UTF-8']]]],
                ]));
                break;
            case 'brevo':
                $r = self::http('https://api.brevo.com/v3/smtp/email', self::json([
                    'sender' => ['name' => $fromName, 'email' => $from], 'to' => [['email' => $to]], 'subject' => $subject, 'textContent' => $text,
                ]), ['Content-Type: application/json', 'api-key: ' . $key]);
                break;
            case 'resend':
                $r = self::http('https://api.resend.com/emails', self::json(['from' => $named, 'to' => [$to], 'subject' => $subject, 'text' => $text]),
                    ['Content-Type: application/json', 'Authorization: Bearer ' . $key]);
                break;
            case 'mailjet':
                $r = self::http('https://api.mailjet.com/v3.1/send', self::json(['Messages' => [[
                    'From' => ['Email' => $from, 'Name' => $fromName], 'To' => [['Email' => $to]], 'Subject' => $subject, 'TextPart' => $text,
                ]]]), ['Content-Type: application/json'], $key . ':' . $secret);
                break;
            case 'sparkpost':
                $host = $region === 'eu' ? 'api.eu.sparkpost.com' : 'api.sparkpost.com';
                $r = self::http("https://{$host}/api/v1/transmissions", self::json([
                    'recipients' => [['address' => ['email' => $to]]],
                    'content' => ['from' => ['email' => $from, 'name' => $fromName], 'subject' => $subject, 'text' => $text],
                ]), ['Content-Type: application/json', 'Authorization: ' . $key]);
                break;
            default:
                throw new \RuntimeException('Unknown sending service');
        }
        [$code, $body] = $r;
        if ($code < 200 || $code >= 300) {
            $data = json_decode($body, true);
            $why = is_array($data) ? ($data['Message'] ?? $data['message'] ?? $data['errors'][0]['message'] ?? $data['ErrorMessage'] ?? null) : null;
            if (is_array($why)) {
                $why = json_encode($why);
            }
            throw new \RuntimeException(ucfirst($driver) . ($code ? " answered HTTP {$code}" : ' could not be reached') . ': ' . mb_substr((string) ($why ?: trim(strip_tags($body))), 0, 200));
        }
    }

    /** Amazon SES v2 SendEmail, signed with AWS Signature Version 4 */
    private static function ses(string $keyId, string $secret, string $region, string $body): array
    {
        if (!preg_match('/^[a-z]{2}(-[a-z]+)+-\d$/', $region)) {
            throw new \RuntimeException('Set the Region to an AWS region such as ap-south-1.');
        }
        $host = "email.{$region}.amazonaws.com";
        $path = '/v2/email/outbound-emails';
        $amzDate = gmdate('Ymd\THis\Z');
        $date = substr($amzDate, 0, 8);
        $signedHeaders = 'content-type;host;x-amz-date';
        $canonical = "POST\n{$path}\n\ncontent-type:application/json\nhost:{$host}\nx-amz-date:{$amzDate}\n\n{$signedHeaders}\n" . hash('sha256', $body);
        $scope = "{$date}/{$region}/ses/aws4_request";
        $toSign = "AWS4-HMAC-SHA256\n{$amzDate}\n{$scope}\n" . hash('sha256', $canonical);
        $k = hash_hmac('sha256', $date, 'AWS4' . $secret, true);
        $k = hash_hmac('sha256', $region, $k, true);
        $k = hash_hmac('sha256', 'ses', $k, true);
        $k = hash_hmac('sha256', 'aws4_request', $k, true);
        $auth = "AWS4-HMAC-SHA256 Credential={$keyId}/{$scope}, SignedHeaders={$signedHeaders}, Signature=" . hash_hmac('sha256', $toSign, $k);
        return self::http("https://{$host}{$path}", $body, ['Content-Type: application/json', 'X-Amz-Date: ' . $amzDate, 'Authorization: ' . $auth]);
    }

    /** POST a body. @return array{0:int,1:string} [status, response body] */
    private static function http(string $url, string $body, array $headers, ?string $basicAuth = null): array
    {
        if ($test = getenv('MAIL_API_TEST_URL')) { // local tests only: send to a fake server instead of the provider
            $url = rtrim($test, '/') . '/' . parse_url($url, PHP_URL_HOST) . parse_url($url, PHP_URL_PATH);
        }
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => array_merge(['Accept: application/json'], $headers),
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_USERAGENT      => 'inoutin.com mailer',
        ];
        if ($basicAuth !== null) {
            $opts[CURLOPT_USERPWD] = $basicAuth;
        }
        curl_setopt_array($ch, $opts);
        $res = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        return $res === false ? [0, $err] : [$code, (string) $res];
    }

    private static function json(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /* ---------------------------------------------------------------- SMTP */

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
            throw new \RuntimeException("Could not connect to {$host}:{$port} ({$errstr})");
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
                throw new \RuntimeException('SMTP server said: ' . trim($all));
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
        $cmd(preg_replace('/^\./m', '..', $message) . "\r\n.", [250]);
        fwrite($fp, "QUIT\r\n");
        fclose($fp);
    }
}
