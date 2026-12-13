<?php
/* GET from, to, fare (+ guide=1) for the website Pilot panel: the normal price (in hand / passenger pays),
   what passengers pay for the Pilot's price, and "Guide me" tips when the admin has turned them on. */
require dirname(__DIR__) . '/inc/bootstrap.php';
$u = user('pilot');
if (!$u) json_out(['ok' => false], 401);
if (rate_limited('pprice:' . $u['id'], 120, 600)) json_out(['ok' => false, 'msg' => 'Too many requests'], 429);
$from = mb_substr(get('from'), 0, 120); $to = mb_substr(get('to'), 0, 120); $fare = (int) get('fare');
$r = mb_strlen($from) >= 2 && mb_strlen($to) >= 2 ? ref_prices('shared', $from, $to) : ['pilot' => null, 'pay' => null, 'km' => null];
$out = ['ok' => true, 'in_hand' => $r['pilot'], 'passenger_pays' => $r['pay'], 'km' => $r['km'], 'pays_for' => $fare > 0 ? customer_price_for($fare) : null];
if (get('guide') === '1' && pilot_guide_on() && mb_strlen($from) >= 2 && mb_strlen($to) >= 2) $out['guide'] = pilot_guide((int) $u['id'], $from, $to, max(1, (int) get('seats') ?: 4));
json_out($out);
