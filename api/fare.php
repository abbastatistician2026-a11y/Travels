<?php
/* GET from, to, type -> built-in fare for the booking forms (list = regular price, unit = price now). */
require dirname(__DIR__) . '/inc/bootstrap.php';
$type = array_key_exists(get('type'), TRIP_TYPES) ? get('type') : 'shared';
$r = route_fare(get('from'), get('to'));
$p = route_price($r, $type);
json_out(['fixed' => $p !== null, 'unit' => $p['pay'] ?? null, 'list' => $p && $p['saving'] >= 10 ? $p['list'] : null,
    'per' => $type === 'full' ? 'cab' : 'seat', 'duration' => $r['duration'] ?? '', 'km' => $r['distance_km'] ?? null]);
