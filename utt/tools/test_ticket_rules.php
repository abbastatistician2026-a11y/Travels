<?php
/* Bus / train / flight request rules.  php utt/tools/test_ticket_rules.php */
require __DIR__ . '/../inc/bus.php';
$bad = 0;
$is = function (bool $ok, string $what) use (&$bad) { if (!$ok) { $bad++; echo "FAIL $what\n"; } };
$enq = fn($s) => ['status' => $s];
$bus = fn($more = []) => $more + ['travel_date' => date('Y-m-d', strtotime('+5 days')), 'fare' => 1900, 'paid_at' => null, 'confirmed_at' => null];
$paid = $bus(['paid_at' => '2026-12-25 10:00:00']);
$old = $bus(['travel_date' => date('Y-m-d', strtotime('-1 day'))]);

$is(bus_customer_can($enq('quoted'), $bus(), 'confirm'), 'confirm a sent fare');
$is(bus_customer_can($enq('quoted'), $bus(), 'utr'), 'pay a sent fare');
$is(bus_customer_can($enq('new'), $bus(), 'cancel'), 'cancel a new request');
$is(!bus_customer_can($enq('new'), $bus(), 'utr'), 'no payment before a fare');
$is(!bus_customer_can($enq('quoted'), $paid, 'utr'), 'no second payment');
$is(!bus_customer_can($enq('quoted'), $paid, 'cancel'), 'no online cancel after paying');
$is(!bus_customer_can($enq('booked'), $bus(), 'cancel'), 'no online cancel after booking');
$is(!bus_customer_can($enq('closed'), $bus(), 'confirm'), 'nothing on a closed request');
$is(!bus_customer_can($enq('quoted'), $old, 'utr'), 'no payment after the travel date');

$is(!bus_customer_can($enq('quoted'), $bus(['fare' => null]), 'utr'), 'no payment without an amount');

$is(bus_admin_block($enq('new'), $bus(), 'fare', 1900, '') === null, 'send a first fare');
$is(bus_admin_block($enq('quoted'), $bus(), 'fare', 2100, '') === null, 'revise an unpaid fare');
$is(bus_admin_block($enq('quoted'), $paid, 'booked', 1900, 'PNR1') === null, 'send the ticket after payment');
$is(bus_admin_block($enq('booked'), $paid, 'booked', 1900, 'PNR1') === null, 'correct a sent ticket');
$is(bus_admin_block($enq('quoted'), $paid, '', 2100, '') !== null, 'paid fare cannot change');
$is(bus_admin_block($enq('quoted'), $paid, 'fare', 1900, '') !== null, 'no fare after payment');
$is(bus_admin_block($enq('booked'), $bus(), 'fare', 1900, '') !== null, 'no fare after booking');
$is(bus_admin_block($enq('closed'), $bus(), 'fare', 1900, '') !== null, 'no fare on a closed request');
$is(bus_admin_block($enq('closed'), $bus(), 'booked', 1900, 'PNR1') !== null, 'no ticket on a closed request');
$is(bus_admin_block($enq('new'), $old, 'fare', 1900, '') !== null, 'no fare for a past date');
$is(bus_admin_block($enq('new'), $bus(), 'fare', null, '') !== null, 'fare needed');
$is(bus_admin_block($enq('quoted'), $bus(), 'booked', 1900, '') !== null, 'PNR needed');
echo $bad ? "$bad failed\n" : "ticket rules: all passed\n";
exit($bad ? 1 : 0);
