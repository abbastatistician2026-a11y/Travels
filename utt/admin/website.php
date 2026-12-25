<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
admin_require();

/* Groups of editable settings: key => [label, type]   type: text | area | toggle | email | url */
const GROUPS = [
    'Enquiry inboxes' => [
        'holidays_email' => ['Enquiries are emailed to (flights, hotels, cabs, trains, buses, holidays, Hajj/Umrah, callbacks)', 'email'],
        'visa_email'     => ['Visa & passport enquiries are emailed to', 'email'],
    ],
    'Bus tickets page (bus.php)' => [
        'bus_show' => ['Show the Bus tickets page and menu link', 'toggle'],
        'bus_note' => ['Text under the title', 'area'],
        'upi_id'   => ['UPI ID for customer payments (e.g. name@okaxis — empty = pay on WhatsApp/call)', 'text'],
        'upi_name' => ['Name shown in the UPI app', 'text'],
    ],
    'Train tickets page (train.php)' => [
        'train_show' => ['Show the Train tickets page and menu link', 'toggle'],
        'train_note' => ['Text under the title', 'area'],
    ],
    'Flight tickets page (flight.php)' => [
        'flight_show' => ['Show the Flight tickets page and menu link', 'toggle'],
        'flight_note' => ['Text under the title', 'area'],
    ],
    'Top of the page' => [
        'announcement'  => ['Announcement bar (empty = hidden)', 'text'],
        'topbar_label'  => ['Top bar label', 'text'],
        'partner_short' => ['Top bar partner text (empty = hidden)', 'text'],
        'show_currency' => ['Show currency switcher', 'toggle'],
        'seo_title'     => ['Browser tab / Google title', 'text'],
        'seo_description' => ['Google description', 'area'],
    ],
    'Hero (first screen)' => [
        'hero_badge'     => ['Small badge above the title', 'text'],
        'hero_title'     => ['Title (first line)', 'text'],
        'hero_highlight' => ['Title (coloured second line)', 'text'],
        'hero_text'      => ['Text under the title', 'area'],
    ],
    '"One call — we book it all" strip & running ads' => [
        'help_show'     => ['Show the "we book it all" strip', 'toggle'],
        'help_title'    => ['Title', 'text'],
        'help_text'     => ['Text (phone number & working hours)', 'area'],
        'help_phone'    => ['Call button number', 'text'],
        'help_services' => ['Services list (one per line)', 'area'],
        'ticker_show'   => ['Show the running ads strip at the top', 'toggle'],
        'ticker'        => ['Running ads (one per line)', 'area'],
    ],
    'Partner strip (Israh Holidays)' => [
        'partner_show'   => ['Show this strip', 'toggle'],
        'partner_label'  => ['Small label', 'text'],
        'partner_title'  => ['Title', 'text'],
        'partner_text'   => ['Text', 'area'],
        'partner_button' => ['Button text', 'text'],
    ],
    'UniGo taxi ad' => [
        'unigo_show'   => ['Show the UniGo ad and menu link', 'toggle'],
        'unigo_url'    => ['UniGo website address', 'url'],
        'unigo_title'  => ['Ad title', 'text'],
        'unigo_text'   => ['Ad text', 'area'],
        'unigo_button' => ['Ad button', 'text'],
    ],
    'Video reel' => [
        'reel_show'    => ['Show the video section', 'toggle'],
        'reel_title'   => ['Section title', 'text'],
        'video_url'    => ['Video file or address (default: video.mp4 in the website folder)', 'text'],
        'video_poster' => ['Cover image shown before the video plays (address)', 'text'],
    ],
    'Section titles' => [
        'packages_eyebrow' => ['Packages — small label', 'text'], 'packages_title' => ['Packages — title', 'text'], 'packages_text' => ['Packages — text', 'area'],
        'visa_eyebrow' => ['Visa — small label', 'text'], 'visa_title' => ['Visa — title', 'text'], 'visa_text' => ['Visa — text', 'area'],
    ],
    'Umrah section' => [
        'umrah_show' => ['Show the Umrah section', 'toggle'], 'umrah_badge' => ['Badge', 'text'], 'umrah_title' => ['Title', 'text'],
        'umrah_text' => ['Text', 'area'], 'umrah_points' => ['Tick points (one per line)', 'area'],
    ],
    'About us' => [
        'about_eyebrow' => ['Small label', 'text'], 'about_title' => ['Title', 'text'], 'about_text' => ['Paragraphs (one per line)', 'area'],
        'about_partner' => ['Partner box text (empty = hidden)', 'area'], 'about_quote' => ['Quote (empty = hidden)', 'area'],
        'about_image' => ['Photo (address)', 'text'],
    ],
    'Contact section & footer' => [
        'contact_title' => ['Contact title', 'text'], 'contact_text' => ['Contact text', 'area'],
        'office_address' => ['Registered office address', 'area'], 'partner_office' => ['Partner office (empty = hidden)', 'area'],
        'footer_text' => ['Footer text', 'area'],
    ],
];

if (is_post()) {
    csrf_check();
    try {
        foreach (GROUPS as $fields) {
            foreach ($fields as $k => [$label, $type]) {
                if ($type === 'toggle') { setting_set($k, post($k) ? '1' : '0'); continue; }
                $v = mb_substr(post($k), 0, 2000);
                if ($type === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) throw new UnexpectedValueException("“$label” is not a valid email.");
                if ($type === 'url' && $v !== '' && !filter_var($v, FILTER_VALIDATE_URL)) throw new UnexpectedValueException("“$label” must start with https://");
                if ($k === 'upi_id' && $v !== '' && !preg_match('/^[\w.\-]{2,256}@[A-Za-z]{2,64}$/', $v)) throw new UnexpectedValueException('UPI ID looks wrong — it should be like name@okaxis.');
                // Saving the default text again keeps it as "default" (so future updates still apply)
                setting_set($k, $v === (UTT_DEFAULTS[$k] ?? null) ? '' : $v);
            }
        }
        setting_set('slides_show', post('slides_show') ? '1' : '0');
        foreach (SLIDES as $k => [, $title, $ta, $text]) {
            setting_set("slide_{$k}_show", post("slide_{$k}_show") ? '1' : '0');
            foreach (['title' => $title, 'ta' => $ta, 'text' => $text] as $f => $def) {
                $v = mb_substr(post("slide_{$k}_$f"), 0, 300);
                setting_set("slide_{$k}_$f", $v === $def ? '' : $v);
            }
            if (post("slide_{$k}_reset")) setting_set("slide_{$k}_img", '');
            if ($path = save_upload("slide_{$k}_file", 'image')) setting_set("slide_{$k}_img", $path);
        }
        foreach (['logo' => 'image', 'video_file' => 'video', 'poster_file' => 'image', 'about_file' => 'image'] as $field => $kind) {
            if ($path = save_upload($field, $kind)) {
                setting_set(['logo' => 'logo', 'video_file' => 'video_url', 'poster_file' => 'video_poster', 'about_file' => 'about_image'][$field], $path);
            }
        }
        if (post('logo_reset')) setting_set('logo', '');   // back to the original Unicorn emblem
        flash('Website updated.');
    } catch (UnexpectedValueException $ex) {
        flash($ex->getMessage(), 'err');
    }
    redirect(url('admin/website.php'));
}
settings_all(true);
admin_head('Website texts');
?>
<h1>Website texts &amp; media</h1>
<p class="small">Empty boxes use the original text (shown in grey). Changes appear on the website immediately. <a href="<?= e(url('')) ?>" target="_blank">View site ↗</a></p>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="card"><h3>Logo, video &amp; photos</h3>
    <div class="grid2">
      <div><label>Logo (square works best — JPG/PNG/WEBP)<input type="file" name="logo" accept="image/*"></label>
        <img src="<?= e(media(st('logo'))) ?>" alt="" style="height:70px;border-radius:10px">
        <?php if (setting('logo') !== ''): ?><label style="display:flex;gap:8px;align-items:center;margin-top:6px"><input type="checkbox" name="logo_reset" value="1" style="width:auto">
          Go back to the original Unicorn logo <img src="<?= e(url('assets/img/utt-emblem.webp')) ?>" alt="" style="height:36px;border-radius:8px"></label><?php endif; ?></div>
      <div><label>Video (MP4, max <?= (int) cfg('max_upload_mb', 8) ?> MB here — bigger: upload <code>video.mp4</code> with Hostinger File Manager)<input type="file" name="video_file" accept="video/mp4"></label>
        <p class="small">Now: <code><?= e(st('video_url')) ?></code></p></div>
      <div><label>Video cover image<input type="file" name="poster_file" accept="image/*"></label></div>
      <div><label>About-us photo<input type="file" name="about_file" accept="image/*"></label></div>
    </div>
  </div>
  <details class="card"><summary>Photo slides (top of the home page)</summary><div style="margin-top:12px">
    <label><input type="checkbox" name="slides_show" value="1" <?= on('slides_show') ? 'checked' : '' ?>>Show the slides</label>
    <?php foreach (SLIDES as $k => [$name, $title, $ta, $text]): $img = setting("slide_{$k}_img", ''); ?>
    <h3 style="margin-top:18px"><?= e($name) ?></h3>
    <label><input type="checkbox" name="slide_<?= $k ?>_show" value="1" <?= setting("slide_{$k}_show", '1') === '1' ? 'checked' : '' ?>>Show this slide</label>
    <div class="grid2">
      <div>
        <label>Title (English)<input name="slide_<?= $k ?>_title" value="<?= e(setting("slide_{$k}_title", '')) ?>" placeholder="<?= e($title) ?>" maxlength="300"></label>
        <label>Title (Tamil)<input name="slide_<?= $k ?>_ta" value="<?= e(setting("slide_{$k}_ta", '')) ?>" placeholder="<?= e($ta) ?>" maxlength="300"></label>
        <label>Text<textarea name="slide_<?= $k ?>_text" rows="2" maxlength="300" placeholder="<?= e($text) ?>"><?= e(setting("slide_{$k}_text", '')) ?></textarea></label>
      </div>
      <div><label>Change photo (wide photo works best)<input type="file" name="slide_<?= $k ?>_file" accept="image/*"></label>
        <img src="<?= e(media($img !== '' ? $img : "assets/img/slides/$k.webp")) ?>" alt="" loading="lazy" style="width:100%;max-width:260px;border-radius:10px">
        <?php if ($img !== ''): ?><label style="margin-top:6px"><input type="checkbox" name="slide_<?= $k ?>_reset" value="1">Go back to the original photo</label><?php endif; ?></div>
    </div>
    <?php endforeach; ?>
  </div></details>
  <?php foreach (GROUPS as $group => $fields): ?>
  <details class="card" <?= $group === 'Enquiry inboxes' ? 'open' : '' ?>><summary><?= e($group) ?></summary><div style="margin-top:12px">
    <?php foreach ($fields as $k => [$label, $type]): $cur = setting($k); $def = UTT_DEFAULTS[$k] ?? ''; ?>
      <?php if ($type === 'toggle'): ?>
        <label><input type="checkbox" name="<?= $k ?>" value="1" <?= on($k) ? 'checked' : '' ?>><?= e($label) ?></label>
      <?php elseif ($type === 'area'): ?>
        <label><?= e($label) ?><textarea name="<?= $k ?>" rows="3" placeholder="<?= e($def) ?>"><?= e($cur) ?></textarea></label>
      <?php else: ?>
        <label><?= e($label) ?><input name="<?= $k ?>" value="<?= e($cur) ?>" placeholder="<?= e($def) ?>"></label>
      <?php endif; ?>
    <?php endforeach; ?>
  </div></details>
  <?php endforeach; ?>
  <button class="btn">Save all changes</button>
</form>
<?php admin_foot();
