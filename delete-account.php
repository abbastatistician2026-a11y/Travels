<?php
require __DIR__ . '/inc/bootstrap.php';
page_head('Delete your UniGo account');
$mail = (string) cfg('mail.from_email');
?>
<section class="page-top"><div class="container"><h1>Delete your UniGo account</h1></div></section>
<div class="container narrow" style="padding-bottom:60px"><div class="panel">
  <p>This page is for the <b>UniGo</b> and <b>UniGo Pilot</b> apps by Unicorn Travel and Tourism, and for this website.</p>
  <h3>In the app (fastest)</h3>
  <ol class="policy-list">
    <li>Open the UniGo or UniGo Pilot app and log in.</li>
    <li>Tap <b>Account</b> → <b>Delete my account</b>.</li>
    <li>Type <b>DELETE</b> and confirm. Your account is deleted straight away.</li>
  </ol>
  <h3>Without the app</h3>
  <p>Email <a href="mailto:<?= e($mail) ?>?subject=Delete%20my%20UniGo%20account"><?= e($mail) ?></a> from the email address you log in with, with the subject “Delete my UniGo account”. We delete it within 7 days and reply to confirm.</p>
  <h3>What is deleted</h3>
  <ul class="policy-list">
    <li>Your name, mobile number, email, Google sign-in link, saved addresses and app logins are removed.</li>
    <li>Open bookings are cancelled (refunds follow the <a href="<?= e(url('policy.php')) ?>">cancellation policy</a>).</li>
    <li>Records of past trips and payments are kept <b>without your personal details</b> for accounts and tax, as the law requires.</li>
    <li>A Pilot account cannot be deleted while a trip is still active — finish or return the trip first.</li>
  </ul>
  <p class="small">தமிழ்: ஆப்பில் Account → “என் கணக்கை நீக்கு” அழுத்துங்க, அல்லது மேலே உள்ள மின்னஞ்சலுக்கு எழுதுங்க.</p>
</div></div>
<?php page_foot();
