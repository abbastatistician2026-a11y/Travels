<?php
/* GET from, to, type -> fixed fare info for the booking forms. */
require dirname(__DIR__) . '/inc/bootstrap.php';
$type = array_key_exists(get('type'), TRIP_TYPES) ? get('type') : 'shared';
$r = route_fare(get('from'), get('to'));
$unit = route_unit_fare($r, $type);
json_out(['fixed' => $unit !== null, 'unit' => $unit, 'per' => $type === 'full' ? 'cab' : 'seat', 'duration' => $r['duration'] ?? '']);
