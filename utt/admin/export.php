<?php
/* One-click Excel download of all enquiries (admin only). */
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/xlsx.php';
admin_require();
@set_time_limit(120);
$enq = rows('SELECT * FROM utt_enquiries ORDER BY id DESC');
foreach ($enq as &$r) { $r['service'] = ENQ_SERVICES[$r['service']] ?? $r['service']; $r['status'] = ENQ_STATUSES[$r['status']] ?? $r['status']; }
unset($r);
xlsx_download('UTT-enquiries-' . date('Y-m-d-His') . '.xlsx', [
    'Enquiries' => xlsx_rows($enq),
    'Packages & visas' => xlsx_rows(rows('SELECT * FROM utt_items ORDER BY section, sort')),
    'Contacts' => xlsx_rows(rows('SELECT * FROM utt_contacts ORDER BY sort')),
]);
