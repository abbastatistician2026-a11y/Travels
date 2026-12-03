<?php
/* GET type, from, to, pkg, airport, vehicle, ret, plat, plng, dlat, dlng -> price for the booking forms. */
require dirname(__DIR__) . '/inc/bootstrap.php';
header('Cache-Control: no-store');
$type = array_key_exists(get('type'), TRIP_TYPES) ? get('type') : 'shared';
$veh = get('vehicle') === 'suv' ? 'suv' : 'sedan';
$ret = get('ret') === '1';
$p = trip_price($type, get('from'), get('to'), get('pkg'), [get('plat'), get('plng'), get('dlat'), get('dlng')], get('airport') ?: null, $veh, $ret);
$rates = derived_rates();
json_out([
    'fixed' => $p['mode'] === 'fixed', 'estimate' => $p['mode'] === 'estimate', 'enquire' => $p['mode'] === 'request',
    'unit' => $p['pay'] ?? null, 'list' => isset($p['saving']) && $p['saving'] >= 10 ? $p['list'] : null,
    'per' => $type === 'full' ? 'cab' : ($type === 'tour' ? 'person' : 'seat'),
    'duration' => $p['route']['duration'] ?? '', 'km' => $p['km'] ?? null,
    'wait' => isset($p['wait']) ? wait_text($p['wait']) : '',
    'can_estimate' => $type === 'tour' ? false : (bool) ($rates[$type === 'full' ? cab_key($veh, $ret) : 'share'] ?? null),
]);
