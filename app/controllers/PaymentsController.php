<?php
/**
 * Fine payments. Members pay online through the configured gateway (demo | stripe | payhere);
 * staff record cash payments; administrators can waive fines.
 * Gateway callbacks (return, webhook, notify) never trust query-string amounts: they are matched to a
 * stored PaymentIntent and verified with the provider (Stripe API / webhook signature, PayHere md5sig).
 */
class PaymentsController extends Controller
{
    private function gateway(): string
    {
        $g = (string) config('payment_gateway');
        if ($g === 'stripe' && StripeGateway::configured()) {
            return 'stripe';
        }
        if ($g === 'payhere' && PayHereGateway::configured()) {
            return 'payhere';
        }
        return 'demo';
    }

    private function ownLoanOr404(): array
    {
        $loan = Loan::find($this->intParam('id') ?? 0);
        if (!$loan || (!is_staff() && (int) $loan['user_id'] !== (int) current_user()['id'])) {
            abort(404);
        }
        return $loan;
    }

    private function amountFrom(array $loan): ?float
    {
        $raw = trim((string) ($_POST['amount'] ?? $_GET['amount'] ?? ''));
        if ($raw === '') {
            return null;                                // whole balance
        }
        return is_numeric($raw) ? round((float) $raw, 2) : -1.0;
    }

    public function index(): void
    {
        $this->requireLogin();
        $staff = is_staff();
        $uid = (int) current_user()['id'];
        $this->render('payments/index', [
            'admin'   => $staff,
            'unpaid'  => $staff ? Loan::unpaidFineLoans() : Loan::unpaidFineLoansForUser($uid),
            'history' => Payment::recent($staff ? null : $uid),
            'gateway' => $this->gateway(),
        ]);
    }

    /** Checkout page (shows the order, lets the member choose a partial amount). */
    public function checkout(): void
    {
        $this->requireLogin();
        $loan = $this->ownLoanOr404();
        if (!$loan['returned_at'] || Loan::balance($loan) <= 0) {
            flash('info', 'There is nothing to pay for this loan.');
            redirect(url('payments/index'));
        }
        $this->render('payments/checkout', ['loan' => Loan::decorate($loan), 'gateway' => $this->gateway()]);
    }

    public function pay(): void
    {
        $this->requireLogin();
        $this->requirePost();
        $loan = $this->ownLoanOr404();
        $balance = Loan::balance($loan);
        $amount = $this->amountFrom($loan) ?? $balance;
        if ($balance <= 0 || $amount <= 0 || $amount > $balance + 0.004) {
            flash('danger', $balance <= 0 ? 'Nothing to pay for this loan.' : 'Enter an amount between 0.01 and ' . money($balance) . '.');
            redirect(url('payments/checkout', ['id' => $loan['id']]));
        }
        $gateway = $this->gateway();
        $return = Mailer::absoluteUrl(url('payments/gatewayReturn', ['gateway' => $gateway]));
        $cancel = Mailer::absoluteUrl(url('payments/cancel'));

        if ($gateway === 'stripe') {
            [$ok, $urlOrError, $session] = StripeGateway::createCheckout($loan, $amount, $return, $cancel);
            if (!$ok) {
                flash('danger', 'Stripe error: ' . $urlOrError);
                redirect(url('payments/checkout', ['id' => $loan['id']]));
            }
            PaymentIntent::create((int) $loan['id'], (int) current_user()['id'], 'stripe', $session, $amount);
            redirect($urlOrError);
        }
        if ($gateway === 'payhere') {
            $orderId = 'LOAN' . $loan['id'] . '-' . strtoupper(bin2hex(random_bytes(4)));
            PaymentIntent::create((int) $loan['id'], (int) current_user()['id'], 'payhere', $orderId, $amount);
            $fields = PayHereGateway::checkoutFields($loan, $orderId, $amount, $return, $cancel, Mailer::absoluteUrl(url('payments/payhereNotify')));
            $this->render('payments/redirect', ['action' => PayHereGateway::checkoutUrl(), 'fields' => $fields], 'layout_public');
            return;
        }
        [$ok, $msg, $paymentId] = Payment::record((int) $loan['id'], 'online-demo', (int) current_user()['id'], $amount);
        flash($ok ? 'success' : 'danger', $msg);
        redirect($ok ? url('payments/receipt', ['id' => $paymentId]) : url('payments/index'));
    }

    /** Browser comes back from the gateway. For Stripe the session is verified server to server right here. */
    public function gatewayReturn(): void
    {
        $this->requireLogin();
        if ($this->input('gateway') === 'stripe') {
            $ref = $this->input('session_id');
            $intent = $ref !== '' ? PaymentIntent::findByRef($ref) : null;
            if (!$intent || (int) $intent['user_id'] !== (int) current_user()['id']) {
                abort(404);
            }
            if ($intent['status'] === 'pending') {
                $session = StripeGateway::retrieveSession($ref);
                if ($session && ($session['payment_status'] ?? '') === 'paid'
                    && (int) ($session['amount_total'] ?? 0) === StripeGateway::minorUnits((float) $intent['amount'], (string) config('stripe_currency'))) {
                    [, , $paymentId] = PaymentIntent::complete($ref, (float) $intent['amount']);
                    flash('success', 'Payment received. Thank you!');
                    redirect($paymentId ? url('payments/receipt', ['id' => $paymentId]) : url('payments/index'));
                }
                flash('warning', 'Stripe has not confirmed the payment yet. It will appear here as soon as it does.');
                redirect(url('payments/index'));
            }
            $intent = PaymentIntent::findByRef($ref);
            redirect($intent && $intent['payment_id'] ? url('payments/receipt', ['id' => $intent['payment_id']]) : url('payments/index'));
        }
        flash('info', 'Thank you. Your payment will show up in the history as soon as the gateway confirms it.');
        redirect(url('payments/index'));
    }

    public function cancel(): void
    {
        $this->requireLogin();
        flash('warning', 'Payment cancelled - nothing was charged.');
        redirect(url('payments/index'));
    }

    /** Stripe webhook: checkout.session.completed. Authenticated by the signature, not by a session. */
    public function stripeWebhook(): void
    {
        $payload = (string) file_get_contents('php://input');
        $sig = (string) ($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '');
        if (!StripeGateway::verifySignature($payload, $sig, (string) config('stripe_webhook_secret'))) {
            api_error(400, 'Invalid signature', 'invalid_signature');
        }
        $event = json_decode($payload, true);
        if (($event['type'] ?? '') === 'checkout.session.completed') {
            $obj = $event['data']['object'] ?? [];
            if (($obj['payment_status'] ?? '') === 'paid' && !empty($obj['id'])) {
                $intent = PaymentIntent::findByRef((string) $obj['id']);
                if ($intent && (int) ($obj['amount_total'] ?? 0) === StripeGateway::minorUnits((float) $intent['amount'], (string) config('stripe_currency'))) {
                    PaymentIntent::complete((string) $obj['id'], (float) $intent['amount']);
                }
            }
        }
        json_response(['received' => true]);
    }

    /** PayHere server-to-server notification (notify_url). */
    public function payhereNotify(): void
    {
        [$valid, $orderId, $amount] = PayHereGateway::verifyNotify($_POST);
        if (!$valid) {
            http_response_code(400);
            exit('Invalid notification');
        }
        PaymentIntent::complete($orderId, $amount);
        exit('OK');
    }

    public function receipt(): void
    {
        $this->requireLogin();
        $payment = Payment::find($this->intParam('id') ?? 0);
        if (!$payment || (!is_staff() && (int) $payment['user_id'] !== (int) current_user()['id'])) {
            abort(404);
        }
        $this->render('payments/receipt', compact('payment'));
    }

    /** Administrator waives (part of) a fine, with a reason that is kept in the audit trail. */
    public function waive(): void
    {
        $this->requireAdmin();
        $this->requirePost();
        $amount = $this->amountFrom([]);
        [$ok, $msg] = Payment::waive($this->intParam('id') ?? 0, $amount !== null && $amount < 0 ? 0.0 : $amount, $this->input('reason'), (int) current_user()['id']);
        flash($ok ? 'success' : 'danger', $msg);
        redirect(safe_back($_POST['back'] ?? null, url('payments/index')));
    }
}
