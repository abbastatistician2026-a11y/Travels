<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require_role('admin');

const TEXT_SETTINGS = [
    'announcement' => ['Announcement bar (top of every page)', 'e.g. Diwali offer: ₹100 off airport drops with code DIWALI100. Leave empty to hide.', 1],
    'hero_title'   => ['Home page headline', "2 lines: the 2nd line is shown in gold.\ne.g. Share the ride.\nArrive in comfort.", 2],
    'hero_lead'    => ['Home page text under the headline', '', 3],
    'footer_tag'   => ['Footer text', '', 2],
    'hours'        => ['Working-hours note (contact section, footer, e-ticket)', 'Default: Call us 9 AM – 7 PM on our landline +91 4144 454653. Outside working hours, please email us — we reply the next morning.', 2],
    'ticker'       => ['Extra running ads (one per line)', "Shown in the moving ad strip on the home page, after the best airport prices.\ne.g. 🎉 Diwali special: ₹100 off with code DIWALI100", 3],
];
const AD_SETTINGS = [
    'utt_url'       => ['UTT website address (all flight-ticket links)', 'https://unicorntravelandtourism.com/'],
    'utt_ad_title'  => ['Ad title', 'Flying soon? Book your flight tickets with Unicorn Travel & Tourism'],
    'utt_ad_text'   => ['Ad text', 'Best fares on domestic & international flights — and get a UniGo coupon for your airport drop & pickup.'],
    'utt_ad_button' => ['Ad button', 'Book flight tickets →'],
];

if (is_post()) {
    csrf_check();
    $a = post('action');
    if ($a === 'apps') {
        $ids = array_filter(preg_split('/[\s,]+/', post('google_client_ids')), fn($x) => preg_match('/^[\w.-]+\.apps\.googleusercontent\.com$/', $x));
        setting_set('google_client_ids', implode("\n", $ids));
        setting_set('app_min_build', (string) max(1, (int) post('app_min_build')));
        foreach (['review_email_passenger', 'review_email_pilot'] as $k) {
            $v = strtolower(trim(post($k)));
            setting_set($k, filter_var($v, FILTER_VALIDATE_EMAIL) ? $v : '');
        }
        if (post('review_on')) {
            if (!preg_match('/^\d{6}$/', (string) setting('review_code')) || post('review_new')) setting_set('review_code', (string) random_int(100000, 999999));
        } else {
            setting_set('review_code', '');
        }
        flash('App login settings saved.');
        redirect(url('admin/settings.php#apps'));
    }
    if ($a === 'push') {   // Firebase key file for app notifications (stored encrypted)
        if (post('push_remove')) { setting_set('fcm_sa', ''); setting_set('fcm_token', ''); setting_set('fcm_app', ''); flash('App notifications turned off.'); redirect(url('admin/settings.php#push')); }
        $f = $_FILES['fcm_key'] ?? null;
        $text = trim((string) ($_POST['fcm_text'] ?? ''));
        $code = $f['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($code === UPLOAD_ERR_OK && $f['size'] <= 100000) $text = (string) file_get_contents($f['tmp_name']);
        elseif ($code !== UPLOAD_ERR_NO_FILE) {
            flash([UPLOAD_ERR_INI_SIZE => 'The file is too big for the server.', UPLOAD_ERR_FORM_SIZE => 'The file is too big.', UPLOAD_ERR_PARTIAL => 'The upload was cut off — please try again.',
                UPLOAD_ERR_NO_TMP_DIR => 'The server has no temporary folder for uploads.', UPLOAD_ERR_CANT_WRITE => 'The server could not save the upload.'][$code] ?? ('Upload failed (code ' . $code . ').')
                . ' You can also open the .json file in Notepad, copy everything and paste it in the box instead.', 'err');
            redirect(url('admin/settings.php#push'));
        }
        if ($text === '') { flash('Choose the Firebase key file (.json), or paste its contents in the box.', 'err'); redirect(url('admin/settings.php#push')); }
        [$sa, $err] = fcm_parse_key($text);
        if ($err === 'google-services.json') {   // the apps' file: save it as the app setup (step 1)
            [$app, $missing, $err] = fcm_parse_app($text);
            if (!$app) { flash($err, 'err'); redirect(url('admin/settings.php#push')); }
            setting_set('fcm_app', json_encode($app));
            flash('✅ Step 1 done: google-services.json saved (' . implode(' + ', array_map(fn($r) => $r === 'pilot' ? 'UniGo Pilot' : 'UniGo', array_keys($app['app_ids']))) . ').'
                . ($missing ? ' Missing app: ' . implode(', ', array_map(fn($r) => FCM_PACKAGES[$r], $missing)) . ' — add it in Firebase and upload google-services.json again.' : '')
                . (fcm_account() ? '' : ' Now step 2: upload the private key file (Service accounts → Generate new private key).'));
            redirect(url('admin/settings.php#push'));
        }
        if (!$sa) { flash($err, 'err'); redirect(url('admin/settings.php#push')); }
        $app = fcm_app_config();
        if ($app && $app['project_id'] !== $sa['project_id']) { flash('This private key is for Firebase project “' . $sa['project_id'] . '”, but google-services.json is for “' . $app['project_id'] . '”. Use files from the same project.', 'err'); redirect(url('admin/settings.php#push')); }
        try { setting_set('fcm_sa', seal(json_encode($sa))); }
        catch (Throwable $ex) { error_log('fcm save: ' . $ex->getMessage()); flash('Could not save the key: ' . $ex->getMessage(), 'err'); redirect(url('admin/settings.php#push')); }
        if (!fcm_account()) { flash('The key was saved but could not be read back. Please check that app_secret is set in the settings file, then upload again.', 'err'); redirect(url('admin/settings.php#push')); }
        setting_set('fcm_token', ''); setting_set('fcm_fail_at', '');
        flash('App notifications are on for project ' . $sa['project_id'] . '.');
        redirect(url('admin/settings.php#push'));
    }
    if ($a === 'rides') {
        setting_set('commission_type', post('commission_type') === 'pct' ? 'pct' : 'amt');
        $cv = max(0, (int) post('commission_value'));
        setting_set('commission_value', (string) (setting('commission_type') === 'pct' ? min(50, $cv) : min(5000, $cv)));
        foreach (['promo_no_commission', 'auto_publish', 'auto_share', 'show_pilot_phone', 'show_passenger_details', 'seat_select', 'pilot_guide'] as $k) setting_set($k, post($k) ? '1' : '0');
        settings_all(true);
        flash('Ride, price & privacy settings saved. The website and both apps use them right away.');
        redirect(url('admin/settings.php#rides'));
    }
    if ($a === 'payments') {
        setting_set('pay_mode', post('pay_mode') === 'both' ? 'both' : 'online');
        setting_set('adv_offer_type', post('adv_offer_type') === 'amt' ? 'amt' : 'pct');
        setting_set('adv_offer_value', (string) max(0, min(5000, (int) post('adv_offer_value'))));
        setting_set('adv_offer_max', (string) max(0, min(10000, (int) post('adv_offer_max'))));
        $errs = [];
        foreach (['sedan', 'suv'] as $vt) {
            if (post("del_car_$vt")) { delete_photo(setting("car_photo_$vt")); setting_set("car_photo_$vt", ''); }
            [$path, $err] = save_photo("car_photo_$vt", 'cars');
            if ($err) $errs[] = ucfirst($vt) . ": $err";
            if ($path) { delete_photo(setting("car_photo_$vt")); setting_set("car_photo_$vt", $path); }
        }
        flash($errs ? implode(' ', $errs) : 'Payment settings saved.', $errs ? 'err' : 'ok');
        redirect(url('admin/settings.php#payments'));
    }
    if ($a === 'texts') {
        foreach (TEXT_SETTINGS as $k => $_) {
            setting_set($k . '_en', mb_substr(post($k . '_en'), 0, 500));
            setting_set($k . '_ta', mb_substr(post($k . '_ta'), 0, 500));
        }
        flash('Texts saved.');
    }
    if ($a === 'ad') {
        $u = post('utt_url');
        if ($u !== '' && !filter_var($u, FILTER_VALIDATE_URL)) { flash('The UTT address must start with https://', 'err'); redirect(url('admin/settings.php#ad')); }
        foreach (AD_SETTINGS as $k => $_) setting_set($k, mb_substr(post($k), 0, 300));
        setting_set('utt_ad_show', post('utt_ad_show') ? '1' : '0');
        setting_set('utt_nav', post('utt_nav') ? '1' : '0');
        setting_set('ticker_show', post('ticker_show') ? '1' : '0');
        flash('Flight-ticket ad saved.');
    }
    if (in_array($a, ['contact_save', 'contact_add', 'contact_delete'], true)) {
        $kind = array_key_exists(post('kind'), CONTACT_KINDS) ? post('kind') : 'phone';
        $data = ['kind' => $kind, 'label' => mb_substr(post('label'), 0, 80), 'value' => mb_substr(post('value'), 0, 255),
                 'sort' => (int) post('sort'), 'active' => post('active') ? 1 : 0];
        if ($a !== 'contact_delete' && $data['value'] === '') { flash('Enter the number / link / address.', 'err'); redirect(url('admin/settings.php#contacts')); }
        if ($a === 'contact_add') { insert('contacts', $data); flash('Contact added.'); }
        if ($a === 'contact_save') { update('contacts', (int) post('id'), $data); flash('Contact saved.'); }
        if ($a === 'contact_delete') { q('DELETE FROM contacts WHERE id = ?', [(int) post('id')]); flash('Contact removed.'); }
        setting_set('contacts_managed', '1');
    }
    if ($a === 'contacts_import') {
        // One click: copy the config contact details in as editable cards.
        $i = 0;
        foreach (contacts() as $c) insert('contacts', ['kind' => $c['kind'], 'label' => $c['label'], 'value' => $c['value'], 'sort' => ($i += 10), 'active' => 1]);
        setting_set('contacts_managed', '1');
        flash('Contacts copied in. Edit them below.');
    }
    settings_all(true);
    redirect(url('admin/settings.php#' . (str_starts_with($a, 'contact') ? 'contacts' : ($a === 'ad' ? 'ad' : 'texts'))));
}

$list = rows('SELECT * FROM contacts ORDER BY sort, id');
$managed = setting('contacts_managed') === '1';
admin_head('Website');
?>
<h1>Website settings</h1>
<p class="small" style="margin-bottom:16px">Change what customers see — no coding needed. Changes are live immediately. <a href="<?= e(url('')) ?>" target="_blank">Open the website ↗</a></p>

<!-- Rides, prices & privacy -->
<form method="post" class="panel" id="rides"><?= csrf_field() ?><input type="hidden" name="action" value="rides">
  <h3>🚕 Rides, prices &amp; privacy</h3>
  <p class="small">These switches work on the website <b>and</b> in both apps (UniGo and UniGo Pilot) at once.</p>
  <h4 style="margin-top:14px">UniGo commission (per passenger, per ride)</h4>
  <div class="row3">
    <div class="field"><label>Commission type</label>
      <select name="commission_type"><option value="amt" <?= commission_setting()['type'] === 'amt' ? 'selected' : '' ?>>₹ per seat</option><option value="pct" <?= commission_setting()['type'] === 'pct' ? 'selected' : '' ?>>% of Pilot fare</option></select></div>
    <div class="field"><label>Commission value (0 = none)</label><input name="commission_value" type="number" min="0" value="<?= (int) commission_setting()['value'] ?>"></div>
  </div>
  <p class="small">Added on top of what the Pilot gets on Pilot-offered rides and quotes. Passengers never see the word “commission” — they only see one price.</p>
  <label class="check"><input type="checkbox" name="promo_no_commission" value="1" <?= promo_on() ? 'checked' : '' ?>><span><b>Launch offer on</b> — commission is waived. If a commission is set, passengers see the regular price crossed out with the offer price
    (e.g. <s>₹1,100</s> <b>₹999</b>). Turn it off to show only the full price (no breakdown, no “offer”).</span></label>
  <h4 style="margin-top:16px">Automatic mode</h4>
  <label class="check"><input type="checkbox" name="auto_publish" value="1" <?= auto_mode_on() ? 'checked' : '' ?>><span><b>Publish and confirm automatically (recommended)</b> — Pilot rides go live at once; passenger requests go straight to every Pilot's “Requests” board (name, trip, date, time, pickup, drop — never the phone number); the first Pilot who accepts gets the trip. Cash trips are confirmed instantly, online trips confirm themselves when paid. Passengers can raise their price and Pilots can send a counter-price. You only step in when a Pilot asks to cancel. You get a WhatsApp + email for every confirmed booking. Off = you confirm and assign each booking yourself.</span></label>
  <h4 style="margin-top:16px">Sharing details</h4>
  <label class="check"><input type="checkbox" name="auto_share" value="1" <?= auto_share_on() ? 'checked' : '' ?>><span><b>Auto-confirm bookings on Pilot rides</b> — when a passenger books a ride offered by a Pilot, the booking is matched to that Pilot at once and passenger ↔ Pilot trip details are sent automatically. Off = you check and assign each booking yourself.</span></label>
  <label class="check"><input type="checkbox" name="show_pilot_phone" value="1" <?= show_pilot_phone() ? 'checked' : '' ?>><span><b>Show the Pilot's mobile number to passengers</b> — off = passengers see “Call UniGo” (<?= e(support_phone()) ?>) instead, everywhere (website, app, e-ticket, emails, WhatsApp texts).</span></label>
  <label class="check"><input type="checkbox" name="show_passenger_details" value="1" <?= show_passenger_details() ? 'checked' : '' ?>><span><b>Show the passenger's mobile number to their Pilot</b> — after a Pilot accepts. Off (recommended) = the Pilot calls UniGo to reach the passenger. Pilots always see the passenger's first name; the open board never shows numbers. Pilots never see passenger ratings.</span></label>
  <h4 style="margin-top:16px">Pilot tools</h4>
  <label class="check"><input type="checkbox" name="pilot_guide" value="1" <?= pilot_guide_on() ? 'checked' : '' ?>><span><b>“Guide me” price tips for Pilots</b> — shows Pilots a suggested price per seat from their own income &amp; expenses and similar trips. Turn on once enough trips and expenses are recorded.</span></label>
  <h4 style="margin-top:16px">Seats</h4>
  <label class="check"><input type="checkbox" name="seat_select" value="1" <?= seat_select_on() ? 'checked' : '' ?>><span><b>Seat selection</b> — Pilots can set a price for each seat (front, middle, back) and passengers pick their seats. Sedan = 4 seats, SUV = 7 seats.</span></label>
  <button class="btn btn-gold" style="margin-top:12px">Save ride settings</button>
</form>

<!-- Payments -->
<form method="post" enctype="multipart/form-data" class="panel" id="payments"><?= csrf_field() ?><input type="hidden" name="action" value="payments">
  <h3>💳 Payments &amp; car photos</h3>
  <div class="field"><label>How can customers pay?</label>
    <div class="seg" style="max-width:560px">
      <label><input type="radio" name="pay_mode" value="both" <?= pay_mode() === 'both' ? 'checked' : '' ?>><span>Cash to Pilot <b>or</b> online in advance</span></label>
      <label><input type="radio" name="pay_mode" value="online" <?= pay_mode() === 'online' ? 'checked' : '' ?>><span>Online payment only</span></label>
    </div></div>
  <p class="small">Cash trips are confirmed as soon as you assign a Pilot (and the fare is known); the Pilot collects the money. Online trips are confirmed after payment.</p>
  <div class="row3" style="margin-top:10px">
    <div class="field"><label>Advance-payment offer (vs cash)</label>
      <select name="adv_offer_type"><option value="pct" <?= setting('adv_offer_type', 'pct') === 'pct' ? 'selected' : '' ?>>% off</option><option value="amt" <?= setting('adv_offer_type') === 'amt' ? 'selected' : '' ?>>₹ off</option></select></div>
    <div class="field"><label>Offer value (0 = no offer)</label><input name="adv_offer_value" type="number" min="0" max="5000" value="<?= e(setting('adv_offer_value', '0')) ?>"></div>
    <div class="field"><label>Maximum ₹ off (for %; 0 = no limit)</label><input name="adv_offer_max" type="number" min="0" value="<?= e(setting('adv_offer_max', '0')) ?>"></div>
  </div>
  <p class="small">Only used when cash is allowed. Example: 5% off, max ₹150 — customers who pay online in advance save up to ₹150.</p>
  <div class="row" style="margin-top:12px">
    <?php foreach (['sedan' => 'Sedan photo (shown when customers choose Sedan)', 'suv' => 'SUV photo (shown when customers choose SUV)'] as $vt => $lbl): $cp = setting("car_photo_$vt"); ?>
      <div class="field"><label><?= e($lbl) ?> — optional</label>
        <?php if ($cp): ?><img src="<?= e(photo_url($cp)) ?>" alt="" class="thumb-prev"><label class="check"><input type="checkbox" name="del_car_<?= $vt ?>" value="1"><span>Remove photo</span></label><?php endif; ?>
        <input type="file" name="car_photo_<?= $vt ?>" accept="image/jpeg,image/png,image/webp"></div>
    <?php endforeach; ?>
  </div>
  <button class="btn btn-gold">Save payment settings</button>
</form>

<!-- Mobile apps -->
<form method="post" class="panel" id="apps"><?= csrf_field() ?><input type="hidden" name="action" value="apps">
  <h3>📱 Mobile apps (UniGo + UniGo Pilot)</h3>
  <p class="small">For <b>Sign in with Google</b> in the apps. Paste the <b>Web client ID</b> from Google Cloud → APIs &amp; Services → Credentials
    (it ends with <code>.apps.googleusercontent.com</code>). Empty = the apps offer email-code login only. Steps: <code>docs/APP-GUIDE.md</code>.</p>
  <div class="field"><label>Google Web client ID</label><input name="google_client_ids" value="<?= e(str_replace("\n", ' ', setting('google_client_ids'))) ?>" placeholder="1234567890-abc123.apps.googleusercontent.com" style="max-width:none;width:100%"></div>
  <div class="field"><label>Oldest app build allowed (raise it to force everyone to update)</label><input name="app_min_build" type="number" min="1" value="<?= e(setting('app_min_build', '1')) ?>" style="width:110px"></div>
  <h4 style="margin-top:18px">Google Play review login</h4>
  <p class="small">Google's reviewers cannot receive our login emails. Use two <b>test</b> emails that are not real customers or Pilots.
    Only these two emails accept the fixed code below; everyone else still gets a real emailed code. Give the emails and code to Google in
    Play Console → App content → <b>App access</b>. Turn it off after review if you like. The Pilot test email is approved automatically when it registers in the app.</p>
  <div class="field"><label>Passenger test email</label><input name="review_email_passenger" type="email" value="<?= e(setting('review_email_passenger')) ?>" placeholder="unigo.review@yourdomain.com"></div>
  <div class="field"><label>Pilot test email</label><input name="review_email_pilot" type="email" value="<?= e(setting('review_email_pilot')) ?>" placeholder="unigo.pilot.review@yourdomain.com"></div>
  <label class="check"><input type="checkbox" name="review_on" value="1" <?= preg_match('/^\d{6}$/', (string) setting('review_code')) ? 'checked' : '' ?>> Review login on</label>
  <?php if (preg_match('/^\d{6}$/', (string) setting('review_code'))): ?>
    <p>Test code: <b style="font-size:20px;letter-spacing:3px"><?= e(setting('review_code')) ?></b>
      <label class="check" style="display:inline-flex;margin-left:12px"><input type="checkbox" name="review_new" value="1"> make a new code</label></p>
  <?php endif; ?>
  <button class="btn btn-gold">Save app settings</button>
</form>

<!-- App notifications -->
<form method="post" enctype="multipart/form-data" class="panel" id="push"><?= csrf_field() ?><input type="hidden" name="action" value="push">
  <h3>🔔 App notifications (phone alerts)</h3>
  <?php $sa = fcm_account(); $app = fcm_app_config(); $nDev = (int) val('SELECT COUNT(*) FROM device_tokens'); ?>
  <p class="small">Two files from the same Firebase project — upload them one at a time here (either order). Both are needed.</p>
  <ol class="small" style="line-height:1.8">
    <li><?= $app ? '✅' : '⬜' ?> <b>google-services.json</b> — Firebase → ⚙️ Project settings → General → Your apps → download.
      <?= $app ? 'Project <code>' . e($app['project_id']) . '</code>: ' . (isset($app['app_ids']['passenger']) ? 'UniGo ✅' : 'UniGo ❌') . ' · ' . (isset($app['app_ids']['pilot']) ? 'UniGo Pilot ✅' : 'UniGo Pilot ❌') : '' ?></li>
    <li><?= $sa ? '✅' : '⬜' ?> <b>Private key</b> — ⚙️ Project settings → <b>Service accounts</b> → <b>Generate new private key</b> (stored encrypted).
      <?= $sa ? 'Project <code>' . e($sa['project_id']) . '</code>' : '' ?></li>
  </ol>
  <?php if ($sa && $app): ?>
    <p>✅ <b>On</b> · <?= $nDev ?> phone(s) registered. Pilots get an alert for every new ride request; passengers when a Pilot accepts, sends a price, confirms or cancels.
      Phones register when they open the updated app and log in.</p>
  <?php endif; ?>
  <?php if ($sa || $app): ?><label class="check"><input type="checkbox" name="push_remove" value="1"> Turn off and delete both files</label><?php endif; ?>
  <div class="field"><label>Upload a Firebase file (.json)</label><input type="file" name="fcm_key" accept=".json,application/json,text/plain"></div>
  <div class="field"><label>…or paste the whole .json file here (open it in Notepad → Select all → Copy)</label>
    <textarea name="fcm_text" rows="4" autocomplete="off" spellcheck="false" placeholder='{ "type": "service_account", ... }'></textarea></div>
  <button class="btn btn-gold">Save</button>
</form>

<!-- Contacts -->
<div class="panel" id="contacts">
  <h3>Contact cards &amp; social media</h3>
  <p class="small" style="margin-bottom:12px">Shown in the <b>Contact</b> section of the home page and in the footer. The first <b>WhatsApp</b> card is also used for the green WhatsApp button. Untick <b>Show</b> to hide a card without deleting it. Lower <b>Order</b> numbers come first.</p>
  <?php if (!$managed): ?>
    <form method="post" class="alert alert-info" style="display:flex;justify-content:space-between;gap:10px;align-items:center;flex-wrap:wrap">
      <?= csrf_field() ?><input type="hidden" name="action" value="contacts_import">
      <span>The site currently shows the phone and email from the config file.</span>
      <button class="btn btn-navy btn-sm">Copy them here to edit</button>
    </form>
  <?php endif; ?>
  <?php foreach ($list as $c): ?>
    <form method="post" id="c<?= (int) $c['id'] ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"></form>
  <?php endforeach; ?>
  <form method="post" id="cnew"><?= csrf_field() ?><input type="hidden" name="action" value="contact_add"></form>
  <div class="tbl-wrap"><table class="tbl">
    <tr><th>Type</th><th>Title on card</th><th>Number / link / address</th><th>Order</th><th>Show</th><th></th></tr>
    <?php foreach ($list as $c): $f = 'c' . (int) $c['id']; ?>
      <tr>
        <td><select form="<?= $f ?>" name="kind"><?php foreach (CONTACT_KINDS as $k => $l) echo '<option value="' . $k . '"' . ($k === $c['kind'] ? ' selected' : '') . '>' . e($l) . '</option>'; ?></select></td>
        <td><input form="<?= $f ?>" name="label" value="<?= e($c['label']) ?>" placeholder="e.g. Bookings"></td>
        <td><input form="<?= $f ?>" name="value" value="<?= e($c['value']) ?>" style="max-width:none;width:100%"></td>
        <td><input form="<?= $f ?>" name="sort" type="number" value="<?= (int) $c['sort'] ?>" style="width:70px"></td>
        <td><input form="<?= $f ?>" type="checkbox" name="active" value="1" <?= $c['active'] ? 'checked' : '' ?>></td>
        <td style="white-space:nowrap"><button form="<?= $f ?>" name="action" value="contact_save" class="btn btn-navy btn-sm">Save</button>
          <button form="<?= $f ?>" name="action" value="contact_delete" class="btn btn-ghost btn-sm" onclick="return confirm('Remove this contact card?')">✕</button></td>
      </tr>
    <?php endforeach; ?>
    <tr>
      <td><select form="cnew" name="kind"><?php foreach (CONTACT_KINDS as $k => $l) echo '<option value="' . $k . '">' . e($l) . '</option>'; ?></select></td>
      <td><input form="cnew" name="label" placeholder="e.g. Instagram"></td>
      <td><input form="cnew" name="value" placeholder="number, @handle, link or address" style="max-width:none;width:100%"></td>
      <td><input form="cnew" name="sort" type="number" value="<?= (count($list) + 1) * 10 ?>" style="width:70px"></td>
      <td><input form="cnew" type="checkbox" name="active" value="1" checked></td>
      <td><button form="cnew" class="btn btn-gold btn-sm">+ Add</button></td>
    </tr>
  </table></div>
  <p class="small" style="margin-top:8px">Examples — WhatsApp / Phone: <code>9876543210</code> · Email: <code>bookings@…</code> · Instagram: <code>@unigo</code> or full link · Facebook / YouTube: page link · Address: <code>Main Road, Lalpet</code> (opens Google Maps) or a Google Maps link.</p>
  <div style="margin-top:14px"><strong class="small">Preview</strong><?= contact_cards('cards') ?></div>
</div>

<!-- Texts -->
<form method="post" class="panel" id="texts">
  <?= csrf_field() ?><input type="hidden" name="action" value="texts">
  <h3>Texts</h3>
  <p class="small" style="margin-bottom:12px">Leave a box empty to use the built-in text (which already has a Tamil version). If you write your own English text, also write the Tamil version, otherwise the English is shown in both languages.</p>
  <?php foreach (TEXT_SETTINGS as $k => [$label, $hint, $rowsN]): ?>
    <div class="row">
      <div class="field"><label><?= e($label) ?> — English</label><textarea name="<?= $k ?>_en" rows="<?= $rowsN ?>" placeholder="<?= e($hint) ?>"><?= e(setting($k . '_en')) ?></textarea></div>
      <div class="field"><label>தமிழ்</label><textarea name="<?= $k ?>_ta" rows="<?= $rowsN ?>"><?= e(setting($k . '_ta')) ?></textarea></div>
    </div>
  <?php endforeach; ?>
  <button class="btn btn-gold">Save texts</button>
</form>

<!-- UTT ad -->
<form method="post" class="panel" id="ad">
  <?= csrf_field() ?><input type="hidden" name="action" value="ad">
  <h3>✈ Flight-ticket ad (Unicorn Travel &amp; Tourism)</h3>
  <p class="small" style="margin-bottom:12px">Shown below the home page banner and on booking pages; clicking it opens the UTT website.</p>
  <label class="check"><input type="checkbox" name="utt_ad_show" value="1" <?= setting('utt_ad_show', '1') === '1' ? 'checked' : '' ?>><span>Show the ad</span></label>
  <label class="check"><input type="checkbox" name="ticker_show" value="1" <?= setting('ticker_show', '1') === '1' ? 'checked' : '' ?>><span>Show the running ads strip (best airport prices + UTT) on the home page</span></label>
  <label class="check"><input type="checkbox" name="utt_nav" value="1" <?= setting('utt_nav', '1') === '1' ? 'checked' : '' ?>><span>Show “✈ Flight tickets” in the menu</span></label>
  <?php foreach (AD_SETTINGS as $k => [$label, $def]): ?>
    <div class="field"><label><?= e($label) ?></label><input name="<?= $k ?>" value="<?= e(setting($k)) ?>" placeholder="<?= e($def) ?>"></div>
  <?php endforeach; ?>
  <button class="btn btn-gold">Save ad</button>
  <div style="margin-top:16px"><strong class="small">Preview</strong><?= utt_ad('strip') ?: '<p class="small">(hidden)</p>' ?></div>
</form>
<?php admin_foot();
