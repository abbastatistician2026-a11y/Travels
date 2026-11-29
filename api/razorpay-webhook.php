<?php
/*
 * Razorpay webhook (backup confirmation if the customer closes the browser).
 * In Razorpay Dashboard → Webhooks, add:  https://YOUR-DOMAIN/api/razorpay-webhook.php
 * Events: payment.captured, order.paid. Use the same secret as config razorpay.webhook_secret.
 */
require dirname(__DIR__) . '/inc/bootstrap.php';
$raw = file_get_contents('php://input') ?: '';
$sig = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';
$secret = (string) cfg('razorpay.webhook_secret');
if ($secret === '' || !hash_equals(hash_hmac('sha256', $raw, $secret), $sig)) json_out(['ok' => false], 401);

$ev = json_decode($raw, true);
$pay = $ev['payload']['payment']['entity'] ?? null;
if (!$pay || !in_array($ev['event'] ?? '', ['payment.captured', 'order.paid'], true)) json_out(['ok' => true]);

$b = row('SELECT * FROM bookings WHERE rzp_order_id = ?', [(string) ($pay['order_id'] ?? '')]);
if ($b && (int) $pay['amount'] === (int) $b['total_amount'] * 100) mark_paid($b, 'razorpay', (string) $pay['id'], 'webhook');
json_out(['ok' => true]);
