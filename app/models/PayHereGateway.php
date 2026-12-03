<?php
/** PayHere (Sri Lanka) checkout + server notification, sandbox supported. https://support.payhere.lk/api-&-mobile-sdk/payhere-checkout */
class PayHereGateway
{
    public static function configured(): bool
    {
        return config('payhere_merchant_id') !== '' && config('payhere_merchant_secret') !== '';
    }

    public static function checkoutUrl(): string
    {
        return config('payhere_sandbox') ? 'https://sandbox.payhere.lk/pay/checkout' : 'https://www.payhere.lk/pay/checkout';
    }

    private static function secretHash(): string
    {
        return strtoupper(md5((string) config('payhere_merchant_secret')));
    }

    public static function formatAmount(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }

    public static function checkoutHash(string $orderId, float $amount, string $currency = 'LKR'): string
    {
        return strtoupper(md5(config('payhere_merchant_id') . $orderId . self::formatAmount($amount) . $currency . self::secretHash()));
    }

    /** Hidden form fields that are POSTed to PayHere. */
    public static function checkoutFields(array $loan, string $orderId, float $amount, string $returnUrl, string $cancelUrl, string $notifyUrl): array
    {
        $parts = preg_split('/\s+/', trim((string) $loan['full_name']), 2) + [1 => '-'];
        return [
            'merchant_id' => (string) config('payhere_merchant_id'),
            'return_url' => $returnUrl, 'cancel_url' => $cancelUrl, 'notify_url' => $notifyUrl,
            'order_id' => $orderId, 'items' => 'Library fine - ' . mb_substr((string) $loan['title'], 0, 60),
            'currency' => 'LKR', 'amount' => self::formatAmount($amount),
            'first_name' => $parts[0], 'last_name' => $parts[1], 'email' => (string) $loan['email'],
            'phone' => '0000000000', 'address' => 'Library member', 'city' => 'Colombo', 'country' => 'Sri Lanka',
            'hash' => self::checkoutHash($orderId, $amount),
        ];
    }

    /** Validate the md5sig of a notify_url POST and return [ok, orderId, amount] */
    public static function verifyNotify(array $post): array
    {
        $needed = ['merchant_id', 'order_id', 'payhere_amount', 'payhere_currency', 'status_code', 'md5sig'];
        foreach ($needed as $k) {
            if (!isset($post[$k]) || !is_string($post[$k])) {
                return [false, '', 0.0];
            }
        }
        if ($post['merchant_id'] !== (string) config('payhere_merchant_id')) {
            return [false, '', 0.0];
        }
        $local = strtoupper(md5($post['merchant_id'] . $post['order_id'] . $post['payhere_amount'] . $post['payhere_currency']
            . $post['status_code'] . self::secretHash()));
        if (!hash_equals($local, strtoupper($post['md5sig'])) || $post['status_code'] !== '2') {
            return [false, $post['order_id'], 0.0];
        }
        return [true, $post['order_id'], (float) $post['payhere_amount']];
    }
}
