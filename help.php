<?php
require __DIR__ . '/inc/bootstrap.php';
page_head('Help — register & log in', ['desc' => 'How passengers, Pilots and the owner register and log in to UniGo.']);
?>
<section class="page-top"><div class="container"><h1>Help: register &amp; log in</h1><p class="lead">One login page for everyone — use your mobile number, email or username.</p></div></section>
<div class="container narrow help" style="padding-bottom:60px">

  <div class="panel">
    <h2>🧳 Passengers</h2>
    <p><strong>You don't need an account to book.</strong> Just fill the booking form — we send your booking link on WhatsApp / email.</p>
    <h3>Create an account (optional, recommended)</h3>
    <ol>
      <li>Open <a href="<?= e(url('register.php')) ?>">Create account</a>.</li>
      <li>Enter your name, mobile number, email, an optional username and a password (8+ characters).</li>
      <li>Tick “Send me offers” if you want discount codes.</li>
    </ol>
    <h3>Log in</h3>
    <ol>
      <li>Open <a href="<?= e(url('login.php')) ?>">Log in</a> and type your <strong>mobile number, email or username</strong> with your password.</li>
      <li>Forgot the password, or booked before without an account? Choose <em>“log in with a one-time code”</em> — we send a 6-digit code to the email on your account.</li>
    </ol>
    <p>After login, <a href="<?= e(url('my-bookings.php')) ?>">My bookings</a> shows all your trips, e-tickets and live tracking.</p>
  </div>

  <div class="panel">
    <h2>🚖 Pilots (drivers)</h2>
    <ol>
      <li><strong>Register yourself:</strong> open <a href="<?= e(url('pilot-register.php')) ?>">Become a Pilot</a>, enter your details, car and documents, and choose a password. The owner checks and approves you.</li>
      <li><strong>Or the owner adds you</strong> in Admin → Pilots → “+ Add Pilot” and gives you a username and password.</li>
      <li>Log in at <a href="<?= e(url('login.php?role=pilot')) ?>">Pilot login</a> with your mobile, email or username and password.</li>
      <li>In the Pilot app: see your trips, request passengers for a day, and press <strong>“Share live location”</strong> when you start a trip — passengers get the tracking link automatically.</li>
    </ol>
  </div>

  <div class="panel">
    <h2>🔑 Owner / admin</h2>
    <ol>
      <li>The first owner account is created once on the install page during setup.</li>
      <li>Log in at <code><?= e(url('admin/')) ?></code> with your email and password. For safety you are logged out after 45 minutes without activity.</li>
      <li>Download all data (bookings, customers, Pilots, feedback…) as an Excel file with the <strong>⬇ Excel</strong> button.</li>
    </ol>
  </div>

  <div class="panel">
    <h2>📞 Still need help?</h2>
    <?= contact_cards('cards') ?>
    <?= hours_note() ?>
  </div>
</div>
<?php page_foot();
