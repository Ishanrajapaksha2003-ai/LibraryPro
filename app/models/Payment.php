<?php
/**
 * Fine payments and waivers.
 *  - 'cash'         recorded by staff at the desk (full or partial)
 *  - 'online-demo'  simulated gateway (no card data at all)
 *  - 'stripe' / 'payhere'  real gateways in test/sandbox mode (see PaymentGateway, StripeGateway, PayHereGateway)
 * A fine is settled when paid + waived >= fine amount. Partial payments are allowed.
 */
class Payment
{
    public const METHODS = ['cash', 'online-demo', 'stripe', 'payhere'];

    /** @return array [ok, message, paymentId|null] */
    public static function record(int $loanId, string $method, ?int $receivedBy = null, ?float $amount = null): array
    {
        if (!in_array($method, self::METHODS, true)) {
            return [false, 'Unknown payment method.', null];
        }
        $loan = Loan::find($loanId);
        $balance = $loan ? Loan::balance($loan) : 0.0;
        if (!$loan || !$loan['returned_at'] || $balance <= 0) {
            return [false, 'Nothing to pay for this loan.', null];
        }
        $amount = round($amount ?? $balance, 2);
        if ($amount <= 0) {
            return [false, 'Enter an amount greater than zero.', null];
        }
        if ($amount > $balance + 0.004) {
            return [false, 'The amount is more than the outstanding balance of ' . money($balance) . '.', null];
        }
        $reference = 'PAY-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        Database::begin();
        try {
            $id = Database::insert('INSERT INTO payments (loan_id, user_id, amount, method, reference, received_by, paid_at) VALUES (?,?,?,?,?,?,?)',
                [$loanId, $loan['user_id'], $amount, $method, $reference, $receivedBy, date('Y-m-d H:i:s')]);
            Database::run('UPDATE loans SET fine_paid_amount = fine_paid_amount + ? WHERE id = ?', [$amount, $loanId]);
            self::settle($loanId);
            Database::commit();
        } catch (Throwable $ex) {
            if (Database::get()->inTransaction()) {
                Database::get()->rollBack();
            }
            return [false, 'Payment could not be recorded.', null];
        }
        $left = max(0.0, round($balance - $amount, 2));
        Audit::log('payment.received', 'payment', $id, "$reference " . money($amount) . " ($method) for loan #$loanId");
        Mailer::notifyUser((int) $loan['user_id'], 'payment', 'Payment received',
            'We received ' . money($amount) . " for the fine on '{$loan['title']}'. Reference: $reference."
            . ($left > 0 ? ' Remaining balance: ' . money($left) . '.' : ' The fine is now fully settled.'), url('payments/receipt', ['id' => $id]));
        return [true, 'Payment of ' . money($amount) . " recorded (ref $reference)." . ($left > 0 ? ' Remaining: ' . money($left) . '.' : ''), $id];
    }

    /** Set loans.fine_paid when paid + waived covers the fine. */
    private static function settle(int $loanId): void
    {
        Database::run('UPDATE loans SET fine_paid = CASE WHEN fine_amount - fine_paid_amount - fine_waived <= 0.004 THEN 1 ELSE 0 END WHERE id = ?', [$loanId]);
    }

    /** Admin waives (forgives) part or all of a fine. @return array [ok, message] */
    public static function waive(int $loanId, ?float $amount, string $reason, ?int $by = null): array
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 3) {
            return [false, 'Give a reason for the waiver (it is kept in the audit trail).'];
        }
        $loan = Loan::find($loanId);
        $balance = $loan ? Loan::balance($loan) : 0.0;
        if (!$loan || !$loan['returned_at'] || $balance <= 0) {
            return [false, 'There is no outstanding fine on this loan.'];
        }
        $amount = round($amount ?? $balance, 2);
        if ($amount <= 0 || $amount > $balance + 0.004) {
            return [false, 'The waiver must be between 0.01 and ' . money($balance) . '.'];
        }
        Database::begin();
        try {
            Database::run('INSERT INTO fine_adjustments (loan_id, user_id, amount, reason, created_by, created_at) VALUES (?,?,?,?,?,?)',
                [$loanId, $loan['user_id'], $amount, mb_substr($reason, 0, 255), $by, date('Y-m-d H:i:s')]);
            Database::run('UPDATE loans SET fine_waived = fine_waived + ? WHERE id = ?', [$amount, $loanId]);
            self::settle($loanId);
            Database::commit();
        } catch (Throwable $ex) {
            if (Database::get()->inTransaction()) {
                Database::get()->rollBack();
            }
            return [false, 'The waiver could not be saved.'];
        }
        Audit::log('fine.waive', 'loan', $loanId, money($amount) . " waived: $reason");
        Mailer::notifyUser((int) $loan['user_id'], 'fine_waived', 'Fine waived', money($amount) . " of the fine for '{$loan['title']}' was waived. Reason: $reason.", url('payments/index'));
        return [true, money($amount) . ' waived.'];
    }

    public static function adjustments(int $loanId): array
    {
        return Database::all('SELECT * FROM fine_adjustments WHERE loan_id = ? ORDER BY id', [$loanId]);
    }

    public static function find(int $id): ?array
    {
        $row = Database::one('SELECT p.*, u.full_name, u.email, b.title FROM payments p JOIN users u ON u.id = p.user_id '
            . 'JOIN loans l ON l.id = p.loan_id JOIN books b ON b.id = l.book_id WHERE p.id = ?', [$id]);
        if ($row) {
            $row['amount'] = (float) $row['amount'];
        }
        return $row;
    }

    public static function recent(?int $userId = null, int $limit = 50): array
    {
        $sql = 'SELECT p.*, u.full_name, b.title FROM payments p JOIN users u ON u.id = p.user_id '
            . 'JOIN loans l ON l.id = p.loan_id JOIN books b ON b.id = l.book_id';
        $p = [];
        if ($userId) {
            $sql .= ' WHERE p.user_id = ?';
            $p[] = $userId;
        }
        return Database::all($sql . ' ORDER BY p.id DESC LIMIT ' . (int) $limit, $p);
    }

    public static function total(): float
    {
        return (float) Database::scalar('SELECT COALESCE(SUM(amount),0) FROM payments');
    }
}
