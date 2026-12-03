<?php
/** "Continue with Google": OAuth 2.0 authorization-code flow. Only active when GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET are set. */
class GoogleAuth
{
    public static function enabled(): bool
    {
        return (string) config('google_client_id') !== '' && (string) config('google_client_secret') !== '';
    }

    public static function redirectUri(): string
    {
        return rtrim((string) config('base_url'), '/') . '/index.php?route=auth/googleCallback';
    }

    public static function authorizeUrl(string $state): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => config('google_client_id'), 'redirect_uri' => self::redirectUri(), 'response_type' => 'code',
            'scope' => 'openid email profile', 'state' => $state, 'prompt' => 'select_account',
        ]);
    }

    /** Exchange the code for the signed-in Google profile. @return array|null ['email' => ..., 'name' => ...] or null on any failure */
    public static function profileFromCode(string $code): ?array
    {
        [$status, $body] = Http::request('POST', 'https://oauth2.googleapis.com/token', ['Content-Type: application/x-www-form-urlencoded'], [
            'code' => $code, 'client_id' => config('google_client_id'), 'client_secret' => config('google_client_secret'),
            'redirect_uri' => self::redirectUri(), 'grant_type' => 'authorization_code',
        ]);
        $token = json_decode($body, true);
        if ($status !== 200 || empty($token['access_token'])) {
            return null;
        }
        [$status, $body] = Http::request('GET', 'https://openidconnect.googleapis.com/v1/userinfo', ['Authorization: Bearer ' . $token['access_token']]);
        $info = json_decode($body, true);
        if ($status !== 200 || empty($info['email']) || empty($info['email_verified'])) {
            return null;   // never trust an unverified address: it would let someone take over an existing account
        }
        return ['email' => strtolower((string) $info['email']), 'name' => trim((string) ($info['name'] ?? '')) ?: (string) $info['email']];
    }
}
