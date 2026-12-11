<?php
declare(strict_types=1);

namespace App\Services;

/** Small cURL wrapper for server-side calls to open-data APIs */
final class Http
{
    public const UA = 'inoutin.com trip planner (+https://inoutin.com; travel data import)';

    /** @return array{0:int,1:string} [status, body] */
    public static function get(string $url, array $headers = [], int $timeout = 20, bool $follow = true, ?array $post = null): array
    {
        $ch = curl_init($url);
        if ($post !== null) {
            // long SPARQL queries go as a form POST (URL length limits)
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => $follow,
            CURLOPT_MAXREDIRS      => 4,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_USERAGENT      => self::UA,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_ENCODING       => '',
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        if ($body === false) {
            return [0, $err];
        }
        return [$code, (string) $body];
    }

    /** POST a JSON body. @return array{0:int,1:string} [status, body] */
    public static function postJson(string $url, array $payload, array $headers = [], int $timeout = 30): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4, // API keys are locked to the server's IPv4 address
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_USERAGENT      => self::UA,
            CURLOPT_HTTPHEADER     => self::withDefaults(['Content-Type: application/json', 'Accept: application/json'], $headers),
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        return $body === false ? [0, $err] : [$code, (string) $body];
    }

    /** Default headers, each replaced by a caller's header of the same name */
    private static function withDefaults(array $defaults, array $headers): array
    {
        $names = array_map(static fn($h) => strtolower(trim(strtok((string) $h, ':'))), $headers);
        $keep = array_filter($defaults, static fn($h) => !in_array(strtolower(trim(strtok($h, ':'))), $names, true));
        return array_values(array_merge($keep, $headers));
    }

    public static function json(string $url, array $headers = [], int $timeout = 20): ?array
    {
        [$code, $body] = self::get($url, array_merge(['Accept: application/json'], $headers), $timeout);
        if ($code !== 200) {
            return null;
        }
        $data = json_decode($body, true);
        return is_array($data) ? $data : null;
    }
}
