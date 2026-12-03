<?php
/* GET type, from, to, pkg, airport, plat, plng, dlat, dlng -> price for the booking forms. */
require dirname(__DIR__) . '/inc/bootstrap.php';
$type = array_key_exists(get('type'), TRIP_TYPES) ? get('type') : 'shared';
$p = trip_price($type, get('from'), get('to'), get('pkg'), [get('plat'), get('plng'), get('dlat'), get('dlng')], get('airport') ?: null);
json_out([
    'fixed' => $p['mode'] === 'fixed', 'estimate' => $p['mode'] === 'estimate', 'enquire' => $p['mode'] === 'request',
    'unit' => $p['pay'] ?? null, 'list' => isset($p['saving']) && $p['saving'] >= 10 ? $p['list'] : null,
    'per' => $type === 'full' ? 'cab' : ($type === 'tour' ? 'person' : 'seat'),
    'duration' => $p['route']['duration'] ?? '', 'km' => $p['km'] ?? null,
    'can_estimate' => $type !== 'tour' && rate_settings($type)[0] !== null,
]);
