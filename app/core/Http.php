<?php
/** Tiny HTTP client (cURL) with a test hook: set Http::$fake to a callable(method, url, headers, body) returning [status, body]. */
class Http
{
    /** @var callable|null */
    public static $fake = null;

    /** @return array [status, body] status 0 = network failure */
    public static function request(string $method, string $url, array $headers = [], $body = null, int $timeout = 10): array
    {
        if (self::$fake) {
            return (self::$fake)($method, $url, $headers, $body);
        }
        if (!function_exists('curl_init')) {
            return [0, 'cURL extension is not available'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => $headers, CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'LibraryPro/1.0',
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($body) ? http_build_query($body) : $body);
        }
        $out = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        return $out === false ? [0, $err] : [$status, (string) $out];
    }

    public static function getJson(string $url, array $headers = []): ?array
    {
        [$status, $body] = self::request('GET', $url, $headers + ['Accept: application/json']);
        $json = $status >= 200 && $status < 300 ? json_decode($body, true) : null;
        return is_array($json) ? $json : null;
    }
}
