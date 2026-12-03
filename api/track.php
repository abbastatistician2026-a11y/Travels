<?php
/* GET ref, t -> the assigned Pilot's latest location (only for a paid booking, around the travel day). */
require dirname(__DIR__) . '/inc/bootstrap.php';
header('Cache-Control: no-store');
$b = get('k') !== '' ? booking_by_track(get('ref'), get('k')) : booking_by_ref(get('ref'), get('t'));
$ok = $b && $b['status'] === 'paid' && $b['pilot_id']
    && abs(strtotime($b['travel_date']) - strtotime(date('Y-m-d'))) <= 86400;
$p = $ok ? row('SELECT last_lat, last_lng, last_loc_at FROM pilots WHERE id = ?', [$b['pilot_id']]) : null;
if (!$p || !$p['last_loc_at'] || strtotime($p['last_loc_at']) < time() - 1800) json_out(['lat' => null]);
$ago = time() - strtotime($p['last_loc_at']);
json_out(['lat' => (float) $p['last_lat'], 'lng' => (float) $p['last_lng'], 'ago' => $ago < 90 ? $ago . ' s' : round($ago / 60) . ' min']);
