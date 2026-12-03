<?php
/**
 * A payment that was started at an external gateway. The gateway's reference (Stripe session id /
 * PayHere order id) is stored so the later return / webhook / notify call can be matched and verified
 * against OUR record of the amount - query-string values are never trusted.
 */
class PaymentIntent
{
    public static function create(int $loanId, int $userId, string $provider, string $ref, float $amount): int
    {
        return Database::insert('INSERT INTO payment_intents (loan_id, user_id, provider, provider_ref, amount, created_at) VALUES (?,?,?,?,?,?)',
            [$loanId, $userId, $provider, $ref, $amount, date('Y-m-d H:i:s')]);
    }

    public static function findByRef(string $ref): ?array
    {
        return Database::one('SELECT * FROM payment_intents WHERE provider_ref = ?', [$ref]);
    }

    /**
     * Mark an intent paid exactly once and book the payment. Safe to call from both the browser return
     * and the webhook: the second call is a no-op that returns the first payment id.
     * @return array [ok, message, paymentId|null]
     */
    public static function complete(string $ref, float $paidAmount): array
    {
        $intent = self::findByRef($ref);
        if (!$intent) {
            return [false, 'Unknown payment reference.', null];
        }
        if (abs((float) $intent['amount'] - $paidAmount) > 0.009) {
            Audit::log('payment.amount_mismatch', 'loan', (int) $intent['loan_id'], "$ref expected {$intent['amount']} got $paidAmount");
            return [false, 'The paid amount does not match the amount requested.', null];
        }
        $claimed = Database::run("UPDATE payment_intents SET status = 'paid', completed_at = ? WHERE id = ? AND status = 'pending'",
            [date('Y-m-d H:i:s'), $intent['id']])->rowCount();
        if ($claimed === 0) {
            return [true, 'Payment was already recorded.', $intent['payment_id'] !== null ? (int) $intent['payment_id'] : null];
        }
        [$ok, $msg, $paymentId] = Payment::record((int) $intent['loan_id'], $intent['provider'], (int) $intent['user_id'], (float) $intent['amount']);
        if ($ok) {
            Database::run('UPDATE payment_intents SET payment_id = ? WHERE id = ?', [$paymentId, $intent['id']]);
        } else {
            Database::run("UPDATE payment_intents SET status = 'failed' WHERE id = ?", [$intent['id']]);
        }
        return [$ok, $msg, $paymentId];
    }

    public static function markFailed(string $ref): void
    {
        Database::run("UPDATE payment_intents SET status = 'cancelled' WHERE provider_ref = ? AND status = 'pending'", [$ref]);
    }
}
