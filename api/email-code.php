<?php
/* POST action=send|verify, email, code -> email check before booking (rate-limited, CSRF). */
require dirname(__DIR__) . '/inc/bootstrap.php';
if (!is_post()) json_out(['ok' => false], 405);
csrf_check();
$email = trim((string) post('email'));
if (post('action') === 'verify') {
    if (rate_limited('ecode-try:' . client_ip(), 20, 900)) json_out(['ok' => false, 'msg' => 'Too many tries. Please wait a few minutes.']);
    json_out(email_code_verify($email, trim((string) post('code')))
        ? ['ok' => true, 'msg' => 'Email verified ✓']
        : ['ok' => false, 'msg' => 'Wrong or expired code. Check the latest email, or send a new code.']);
}
if (email_verified($email)) json_out(['ok' => true, 'verified' => true, 'msg' => 'Email verified ✓']);
[$ok, $msg, $dev] = email_code_send($email);
json_out(['ok' => $ok, 'msg' => $msg] + ($dev ? ['dev' => $dev] : []));
