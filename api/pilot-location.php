<?php
/* POST lat, lng (+csrf) from the Pilot app while "Share live location" is on. */
require dirname(__DIR__) . '/inc/bootstrap.php';
if (!is_post()) json_out(['ok' => false], 405);
csrf_check();
$u = user('pilot');
if (!$u) json_out(['ok' => false], 401);
$lat = (float) post('lat'); $lng = (float) post('lng');
if ($lat < 5 || $lat > 38 || $lng < 67 || $lng > 99) json_out(['ok' => false, 'msg' => 'Outside service area'], 422);
if (rate_limited('loc:' . $u['id'], 30, 300)) json_out(['ok' => false, 'msg' => 'Too frequent'], 429);
update('pilots', (int) $u['id'], ['last_lat' => round($lat, 7), 'last_lng' => round($lng, 7), 'last_loc_at' => now(), 'online' => 1]);
if (rate_limited('trk:' . $u['id'], 1, 600) === false) notify_tracking_started((int) $u['id']);
json_out(['ok' => true]);
