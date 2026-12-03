<?php
/* GET ref, t -> the e-ticket PDF (only once the trip is paid). */
require __DIR__ . '/inc/bootstrap.php';
$b = booking_by_ref(get('ref'), get('t'));
if (!$b && ($me = current_customer()) && get('ref')) {
    $b = row('SELECT * FROM bookings WHERE ref = ? AND customer_id = ?', [strtoupper(get('ref')), $me['id']]);
}
if (!$b && user('admin') && get('ref')) $b = row('SELECT * FROM bookings WHERE ref = ?', [strtoupper(get('ref'))]);
if (!$b || !in_array($b['status'], ['paid', 'completed'], true)) {
    http_response_code(404);
    page_head('E-ticket not available', ['noindex' => true]);
    echo '<section><div class="container center"><h1>E-ticket not available</h1><p>Your e-ticket is ready once the payment is confirmed.</p></div></section>';
    page_foot(); exit;
}
header('Content-Type: application/pdf');
header('Content-Disposition: ' . (get('view') ? 'inline' : 'attachment') . '; filename="UniGo-ticket-' . $b['ref'] . '.pdf"');
header('Cache-Control: private, no-store');
echo ticket_pdf($b);
