<?php
/* Live pop-ups for the website: what changed on my bookings / new ride requests since the last check (logged-in passenger or Pilot). */
require dirname(__DIR__) . '/inc/bootstrap.php';
header('Cache-Control: no-store');
$u = user();
if (!$u || !in_array($u['role'], ['customer', 'pilot'], true)) json_out(['ok' => false], 401);
if (rate_limited('ev:' . session_id(), 120, 600)) json_out(['ok' => false], 429);
$since = (int) get('since');
json_out(['ok' => true, 'events' => $since > 0 ? live_events($u['role'], (int) $u['id'], $since) : [],
    'last' => (int) val('SELECT COALESCE(MAX(id), 0) FROM booking_events')]);
