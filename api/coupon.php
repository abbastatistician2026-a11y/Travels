<?php
/* POST code, phone -> checks a coupon (rate-limited). */
require dirname(__DIR__) . '/inc/bootstrap.php';
if (!is_post()) json_out(['ok' => false], 405);
csrf_check();
if (rate_limited('coupon-ip:' . client_ip(), 20, 600)) json_out(['ok' => false, 'msg' => 'Too many tries. Please wait.']);
$phone = norm_phone(post('phone')) ?? '';
[$c, $err] = coupon_find(post('code'), $phone);
if (!$c && $err === 'This coupon belongs to a different mobile number' && $phone === '') $err = 'Enter your mobile number first';
json_out($c ? ['ok' => true, 'msg' => coupon_describe($c), 'kind' => $c['kind'], 'value' => (int) $c['value'],
    'max' => $c['max_discount'] ? (int) $c['max_discount'] : null, 'min' => (int) $c['min_amount']] : ['ok' => false, 'msg' => $err]);
