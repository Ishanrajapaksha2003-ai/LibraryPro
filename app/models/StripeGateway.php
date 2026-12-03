<?php
/** Stripe Checkout (test mode friendly) over plain HTTPS - no SDK. https://docs.stripe.com/api/checkout/sessions */
class StripeGateway
{
    private const ZERO_DECIMAL = ['bif', 'clp', 'djf', 'gnf', 'jpy', 'kmf', 'krw', 'mga', 'pyg', 'rwf', 'ugx', 'vnd', 'vuv', 'xaf', 'xof', 'xpf'];

    public static function configured(): bool
    {
        return strpos((string) config('stripe_secret_key'), 'sk_') === 0;
    }

    public static function minorUnits(float $amount, string $currency): int
    {
        return (int) round(in_array(strtolower($currency), self::ZERO_DECIMAL, true) ? $amount : $amount * 100);
    }

    private static function auth(): array
    {
        return ['Authorization: Bearer ' . config('stripe_secret_key'), 'Content-Type: application/x-www-form-urlencoded'];
    }

    /** @return array [ok, checkoutUrl|error, sessionId|null] */
    public static function createCheckout(array $loan, float $amount, string $successUrl, string $cancelUrl): array
    {
        $currency = strtolower((string) config('stripe_currency'));
        $body = http_build_query([
            'mode' => 'payment',
            'success_url' => $successUrl . (strpos($successUrl, '?') === false ? '?' : '&') . 'session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $cancelUrl,
            'client_reference_id' => 'loan-' . $loan['id'],
            'customer_email' => $loan['email'],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => $currency,
                    'unit_amount' => self::minorUnits($amount, $currency),
                    'product_data' => ['name' => 'Library fine - ' . mb_substr((string) $loan['title'], 0, 80)],
                ],
            ]],
        ]);
        // Stripe wants the literal {CHECKOUT_SESSION_ID} placeholder, http_build_query percent-encodes it twice-safe on the wire
        [$status, $resp] = Http::request('POST', 'https://api.stripe.com/v1/checkout/sessions', self::auth(), $body);
        $json = json_decode($resp, true);
        if ($status !== 200 || empty($json['url']) || empty($json['id'])) {
            return [false, $json['error']['message'] ?? 'Could not reach Stripe (HTTP ' . $status . ').', null];
        }
        return [true, $json['url'], $json['id']];
    }

    /** Ask Stripe (server to server) whether the session was really paid. @return array|null session */
    public static function retrieveSession(string $sessionId): ?array
    {
        [$status, $resp] = Http::request('GET', 'https://api.stripe.com/v1/checkout/sessions/' . rawurlencode($sessionId), self::auth());
        $json = json_decode($resp, true);
        return $status === 200 && is_array($json) ? $json : null;
    }

    /** Verify a Stripe-Signature header (HMAC-SHA256 of "timestamp.payload"). */
    public static function verifySignature(string $payload, string $header, string $secret, int $tolerance = 300, ?int $now = null): bool
    {
        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't') {
                $timestamp = (int) $v;
            } elseif ($k === 'v1') {
                $signatures[] = $v;
            }
        }
        if (!$timestamp || !$signatures || $secret === '' || abs(($now ?? time()) - $timestamp) > $tolerance) {
            return false;
        }
        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }
        return false;
    }
}
