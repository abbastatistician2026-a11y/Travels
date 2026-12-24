<?php
/*
 * Payments.
 *  - Razorpay (cards, UPI, netbanking, wallets): order is created on the server,
 *    the signature is verified on the server, the amount always comes from the DB.
 *  - Direct UPI (no fees): upi:// link to your UPI ID; customer submits the UTR
 *    and the owner marks it paid after checking the bank app.
 */

function rzp_enabled(): bool { return (bool) cfg('razorpay.enabled') && cfg('razorpay.key_id') && cfg('razorpay.key_secret'); }
function rzp_auth(): string { return cfg('razorpay.key_id') . ':' . cfg('razorpay.key_secret'); }

/** Create (or reuse) a Razorpay order for the booking total. */
function rzp_create_order(array $b): ?string {
    if ($b['rzp_order_id']) return $b['rzp_order_id'];
    [$code, $body] = http_json('POST', 'https://api.razorpay.com/v1/orders', [
        'amount' => (int) $b['total_amount'] * 100, 'currency' => 'INR', 'receipt' => $b['ref'],
        'notes' => ['booking' => $b['ref']],
    ], [], rzp_auth());
    $j = json_decode($body, true);
    if ($code !== 200 || empty($j['id'])) { error_log('Razorpay order failed: ' . $body); return null; }
    update('bookings', (int) $b['id'], ['rzp_order_id' => $j['id']]);
    return $j['id'];
}

function rzp_verify_signature(string $orderId, string $paymentId, string $signature): bool {
    $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, (string) cfg('razorpay.key_secret'));
    return hash_equals($expected, $signature);
}

/** Mark a booking paid exactly once (safe if called by both callback and webhook). */
function mark_paid(array $b, string $method, string $ref, string $actor): array {
    if (in_array($b['status'], ['paid', 'completed'], true)) return $b;
    $money = ['payment_method' => $method, 'payment_ref' => $ref, 'paid_at' => now()];
    if ($b['status'] === 'cancelled') {   // the money arrived after the booking was cancelled: all of it goes back
        if (!empty($b['paid_at'])) return $b;
        update('bookings', (int) $b['id'], $money + ['refund_percent' => 100, 'refund_amount' => (int) $b['total_amount'], 'refund_status' => 'pending']);
        booking_log((int) $b['id'], 'cancelled', "Payment came after cancelling ($method $ref) — refund " . money($b['total_amount']), 'system');
        $b = booking_get((int) $b['id']);
        owner_email($b, 'Payment received for a cancelled booking — refund it', 'This money arrived after the booking was cancelled. Please refund it in full.');
        return $b;
    }
    if (empty($b['pilot_id'])) {   // the Pilot was released while the passenger was paying: keep the trip open for another Pilot
        if (!empty($b['paid_at'])) return $b;
        update('bookings', (int) $b['id'], $money);
        booking_log((int) $b['id'], $b['status'], "Paid via $method ($ref) — waiting for a Pilot", $actor);
        return booking_get((int) $b['id']);
    }
    $b = booking_set_status($b, 'paid', ['payment_method' => $method, 'payment_ref' => $ref, 'paid_at' => now()],
        "Paid via $method ($ref)", $actor);
    notify_paid($b);
    return $b;
}

function payment_refund(array $b): void {
    if ($b['payment_method'] !== 'razorpay' || !rzp_enabled() || (int) $b['refund_amount'] <= 0) return;
    [$code, $body] = http_json('POST', 'https://api.razorpay.com/v1/payments/' . rawurlencode($b['payment_ref']) . '/refund',
        ['amount' => (int) $b['refund_amount'] * 100, 'notes' => ['booking' => $b['ref']]], [], rzp_auth());
    if ($code === 200) {
        update('bookings', (int) $b['id'], ['refund_status' => 'refunded']);
        booking_log((int) $b['id'], 'cancelled', 'Razorpay refund created', 'system');
    } else {
        error_log('Razorpay refund failed: ' . $body);
        booking_log((int) $b['id'], 'cancelled', 'Automatic refund failed — refund manually in Razorpay', 'system');
    }
}

function upi_link(array $b): string {
    return 'upi://pay?' . http_build_query([
        'pa' => cfg('upi.vpa'), 'pn' => cfg('upi.payee', 'UniGo'), 'am' => (int) $b['total_amount'],
        'cu' => 'INR', 'tn' => 'UniGo ' . $b['ref'],
    ], '', '&', PHP_QUERY_RFC3986);
}
