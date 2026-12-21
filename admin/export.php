<?php
/* One-click Excel download of the database (admin only). ?what=all|bookings|customers|pilots|feedback|messages */
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/xlsx.php';
require_role('admin');
@set_time_limit(120);
$what = get('what', 'all');
$q = [
    'Bookings'  => "SELECT b.id, b.ref, b.status, b.trip_type, b.from_place, b.to_place, b.airport_code, b.airport_dir, b.travel_date, b.travel_time, b.seats,
                    c.name AS customer_name, c.phone AS customer_phone, c.email AS customer_email,
                    b.pickup_address, b.drop_address, b.flight_no, b.flight_date, b.flight_time, b.fare_mode, b.fare_per_seat, b.list_fare, b.extra_per_seat, b.discount, b.offer_discount, b.coupon_code,
                    b.total_amount, b.pilot_fare, p.name AS pilot_name, p.vehicle_no, b.payment_method, b.payment_ref, b.paid_at,
                    b.refund_percent, b.refund_amount, b.refund_status, b.cancel_reason, CASE b.cancelled_by WHEN 'owner' THEN 'admin' ELSE b.cancelled_by END AS cancelled_by, b.created_at
                    FROM bookings b JOIN customers c ON c.id = b.customer_id LEFT JOIN pilots p ON p.id = b.pilot_id ORDER BY b.id DESC",
    'Customers' => 'SELECT * FROM customers ORDER BY id DESC',
    'Pilots'    => 'SELECT * FROM pilots ORDER BY id DESC',
    'Feedback'  => "SELECT f.*, b.ref FROM feedback f LEFT JOIN bookings b ON b.id = f.booking_id ORDER BY f.id DESC",
    'Pilot rides' => 'SELECT * FROM rides ORDER BY id DESC',
    'Routes'    => 'SELECT * FROM routes ORDER BY id',
    'Coupons'   => 'SELECT * FROM coupons ORDER BY id DESC',
];
$pick = $what === 'all' ? array_keys($q) : array_values(array_filter(array_keys($q), fn($k) => strtolower(str_replace(' ', '', $k)) === strtolower($what)));
if (!$pick) { http_response_code(404); exit('Unknown export'); }
$sheets = [];
foreach ($pick as $k) {
    try { $sheets[$k] = xlsx_rows(rows($q[$k])); }
    catch (Throwable $e) { $sheets[$k] = [['Could not read this table']]; }
}
admin_log_export(implode(', ', $pick));
xlsx_download('UniGo-' . ($what === 'all' ? 'data' : strtolower($what)) . '-' . date('Y-m-d-His') . '.xlsx', $sheets);

function admin_log_export(string $what): void {
    $u = user('admin');
    @error_log('[UniGo] Excel export by admin #' . ($u['id'] ?? '?') . ": $what");
}
