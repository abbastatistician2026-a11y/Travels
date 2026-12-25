<?php
/*
 * Website content: default texts (editable in Admin → Website), packages / visa / Umrah items,
 * enquiries and uploads.
 */

/** Every editable text with its default. Admin shows the default as a placeholder. */
const UTT_DEFAULTS = [
    // Bus tickets page
    'train_show' => '1', 'flight_show' => '1',
    'train_note' => 'Any station to any station in India. Tell us your journey — we check the trains and seats and send you the fare on WhatsApp.',
    'flight_note' => 'Any airport in the world. Tell us your journey — we compare the airlines and send you the best fare on WhatsApp.',
    'bus_show' => '1', 'upi_id' => '', 'upi_name' => 'Unicorn Travel & Tourism',
    'bus_note' => 'Tell us your journey — we check every bus operator and send you the best fare on WhatsApp, usually within 30 minutes (9 am – 9 pm).',
    // Top & SEO
    'announcement'     => '',
    'seo_title'        => 'Unicorn Travel & Tourism | Global Holidays, Flights & Bespoke Journeys',
    'seo_description'  => 'Unicorn Travel & Tourism, Lalpet - flight, train, bus & hotel bookings, cabs (UniGo), Schengen/New Zealand/Gulf visas, passport services, Hajj & Umrah. Call +91 4144 454653.',
    'topbar_label'     => '',
    'show_currency'    => '1',
    // Hero
    'hero_badge'       => '',
    'hero_title'       => 'Your Journey Begins with',
    'hero_highlight'   => 'Unicorn Travel & Tourism',
    'hero_text'        => 'Personalized guidance and complete coordination for international holidays, bespoke family vacations, competitive flight bookings, express visa approvals, and revered Umrah journeys.',
    // Photo slides at the top of the home page (texts and photos per slide: see SLIDES)
    'slides_show'      => '1',
    'routes_show'      => '1', 'steps_show' => '1',
    // UniGo ad
    'unigo_show'       => '1',
    'unigo_url'        => 'https://unigo.unicorntravelandtourism.com/',
    'unigo_title'      => 'Airport taxi? Ride with UniGo',
    'unigo_text'       => 'Shared & private taxis from Lalpet, Chidambaram, Kattumannarkoil and nearby towns to Chennai, Trichy and other airports — verified Pilots, fixed fares, doorstep pickup. Booked your flight with us? Ask for your UniGo coupon!',
    'unigo_button'     => 'Book a UniGo taxi',
    // Reel
    'reel_show'        => '1',
    'reel_title'       => 'Watch Our Travel Experience Reel',
    'video_url'        => 'video.mp4',
    'video_poster'     => 'https://images.unsplash.com/photo-1488646953014-85cb44e25828?auto=format&fit=crop&w=800&q=80',
    // Sections
    'packages_eyebrow' => 'Handcrafted Journeys',
    'packages_title'   => 'Curated Tour Destinations',
    'packages_text'    => 'Personalized holiday plans, verified hotel stays, airport transfers, and private sightseeing arranged around your schedule and budget.',
    'visa_eyebrow'     => 'Hassle-Free Approvals',
    'visa_title'       => 'Visa Application & Documentation Desk',
    'visa_text'        => 'From e-visas to complex embassy appointments, our specialists vet every file to ensure smooth approvals.',
    'umrah_show'       => '1',
    'umrah_badge'      => 'Revered Pilgrimage Care',
    'umrah_title'      => 'Sacred Hajj & Umrah Journeys Planned With Reverence & Care',
    'umrah_text'       => "Every pilgrim's journey deserves thoughtful organization. We coordinate authorized Umrah visas, near-Haram hotels in Makkah and Madinah, direct flights, guided Ziyarah, and wholesome catering for families and senior citizens.",
    'umrah_points'     => "Hajj & Umrah packages with authorized visa processing\nAuthorized Umrah E-Visa and Health Insurance Coverage\nHotels within short walking distance of Masjid al-Haram & Nabawi\nDepartures from Chennai, Trichy, Bengaluru or Hyderabad\nZamzam water supply & guided historical Ziyarah",
    'about_eyebrow'    => 'Our Heritage & Vision',
    'about_title'      => 'Your Journey Begins with Unicorn Travel & Tourism',
    'about_text'       => "Unicorn Travel & Tourism helps you plan holidays with personal attention and clear guidance. From international getaways and family vacations to flight bookings and visa assistance, we bring your travel plans together around your interests, schedule, and budget.\nWe offer customised holiday packages, hotel reservations, airport transfers, sightseeing arrangements, and visa application assistance for destinations including the Schengen countries, Singapore, Malaysia, UAE, and Oman.",
    'about_quote'      => 'We believe memorable holidays begin with thoughtful planning, transparent communication, and genuine care for every traveller. Explore the world with us—make your next journey unforgettable.',
    'about_image'      => 'https://images.unsplash.com/photo-1488646953014-85cb44e25828?auto=format&fit=crop&w=800&q=80',
    'contact_title'    => 'Request A Callback Or Speak With Us',
    'contact_text'     => 'Submit your contact details below. Our team receives your inquiry instantly by email and connects with you right away.',
    'office_address'   => "Unicorn Travel & Tourism\nOffice No. 3, Chidambaram Main Road, Lalpet – 608303,\nCuddalore District, Tamil Nadu, India.",
    'footer_text'      => 'Delivering thoughtful planning, transparent communication, and personalized care for every traveller. We plan remarkable holidays across the globe.',
    // "One call books everything" strip
    'help_show'        => '1',
    'help_title'       => 'One call — we book it all for you',
    'help_text'        => 'Need help? Just call us on +91 4144 454653 (9 AM – 7 PM). After working hours, please email us — we reply the next morning.',
    'help_phone'       => '+914144454653',
    'help_services'    => "Flight tickets\nHotel booking\nTrain tickets\nBus tickets\nVisa — Europe (Schengen), New Zealand, Gulf (UAE, Oman, Saudi, Qatar, Kuwait, Bahrain)\nPassport services (new, renewal, Tatkal)\nHajj & Umrah",
    'ticker_show'      => '1',
    'ticker'           => "✈ Flight tickets at the best fares — call +91 4144 454653\n🛂 Visa help: Europe (Schengen), New Zealand & Gulf countries\n🕋 Hajj & Umrah packages from Chennai & Trichy\n🏨 Hotels, 🚆 train & 🚌 bus tickets booked for you\n📘 Passport: new, renewal & Tatkal assistance",
    // Inboxes
    'holidays_email'   => 'Holidays@unicorntravelandtourism.com',
    'visa_email'       => 'Visas@unicorntravelandtourism.com',
    'logo'             => 'assets/img/utt-emblem.webp',
];

/** Home page slides: key => [admin name, title, Tamil title, text, button, Tamil button]. Photos: assets/img/slides/<key>.webp */
const SLIDES = [
    'flight'        => ['Flight tickets', 'Flight Tickets', 'விமான டிக்கெட்', 'Any airport in the world. We compare the airlines and send you the best fare.', 'Get flight fare', 'விலை கேளுங்க'],
    'bus'           => ['Bus tickets', 'Bus Tickets', 'பஸ் டிக்கெட்', 'Any town in India. Give your pickup and drop PIN code and we find the right bus.', 'Book bus ticket', 'பஸ் புக் பண்ணுங்க'],
    'train'         => ['Train tickets', 'Train Tickets', 'ரயில் டிக்கெட்', 'Any station in India, Tatkal too. We check trains and seats and send you the fare.', 'Book train ticket', 'ரயில் புக் பண்ணுங்க'],
    'unigo'         => ['UniGo cab', 'UniGo Cab Booking', 'யூனிகோ கேப் புக்கிங்', 'Our own taxi service: share a cab or take the full car, with doorstep pickup and airport drop.', 'Book a UniGo cab', 'கேப் புக் பண்ணுங்க'],
    'visa'          => ['Visa', 'Visa Assistance', 'விசா உதவி', 'Schengen, New Zealand, Singapore, Malaysia and Gulf visas, with help for every document.', 'See visa services', 'விசா விவரம்'],
    'holiday'       => ['Holiday packages', 'Holiday Packages', 'ஹாலிடே பேக்கேஜ்', 'Hotels, transfers and sightseeing planned around your dates and budget.', 'Plan my holiday', 'பயணத்தை திட்டமிடுங்க'],
    'domestic'      => ['Domestic tours', 'Domestic Tour Packages', 'உள்நாட்டு சுற்றுலா', 'Kashmir, Kerala and more: see the best of India with your family.', 'See India tours', 'இந்தியா டூர் பாருங்க'],
    'international' => ['International tours', 'International Tour Packages', 'வெளிநாட்டு சுற்றுலா', 'Dubai, Oman, Singapore, Malaysia and Europe, with visa and tickets arranged.', 'See world tours', 'வெளிநாட்டு டூர் பாருங்க'],
];

/** Slides switched on in Admin → Website, with their texts, photo and link. */
function slides(): array {
    $out = [];
    foreach (SLIDES as $k => [, $title, $ta, $text, $btn, $btnTa]) {
        if (setting("slide_{$k}_show", '1') !== '1' || ($k === 'unigo' && !on('unigo_show'))) continue;
        $img = setting("slide_{$k}_img", '') ?: "assets/img/slides/$k.webp";
        if (!preg_match('#^https?://#', $img) && !is_file(ROOT . '/' . $img)) continue;   // never show a broken photo
        $out[$k] = [
            'title' => setting("slide_{$k}_title", $title), 'ta' => setting("slide_{$k}_ta", $ta), 'text' => setting("slide_{$k}_text", $text),
            'btn' => $btn, 'btn_ta' => $btnTa, 'img' => media($img) . (is_file(ROOT . '/' . $img) ? '?v=' . filemtime(ROOT . '/' . $img) : ''),
            'href' => match ($k) {
                'flight' => on('flight_show') ? url('flight.php') : '#booking-engine',
                'bus' => on('bus_show') ? url('bus.php') : '#booking-engine',
                'train' => on('train_show') ? url('train.php') : '#booking-engine',
                'unigo' => st('unigo_url'),
                'visa' => '#visa-desk', 'holiday' => '#booking-engine', default => '#destinations',
            },
        ];
    }
    return $out;
}

function st(string $key): string { return setting($key, UTT_DEFAULTS[$key] ?? ''); }
function on(string $key): bool { return st($key) === '1'; }
/** Escaped text with line breaks. */
function stx(string $key): string { return nl2br(e(st($key)), false); }
function lines(string $key): array { return array_values(array_filter(array_map('trim', preg_split('/\R/', st($key))))); }
/** Uploaded/relative paths become site URLs; full URLs stay as they are. */
function media(string $src): string { return preg_match('#^https?://#', $src) ? $src : url($src); }

/* ---------------- Packages / visa / Umrah ---------------- */

const ITEM_SECTIONS = ['package' => 'Holiday packages', 'visa' => 'Visa cards', 'umrah' => 'Umrah packages'];

function items(string $section): array {
    return rows('SELECT * FROM utt_items WHERE section = ? AND active = 1 ORDER BY sort, id', [$section]);
}
function slug(string $s): string { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-') ?: 'other'; }
function inr(?int $n): string {
    if ($n === null) return '';
    // Indian grouping: 1,48,000
    $s = (string) $n; $last3 = substr($s, -3); $rest = substr($s, 0, -3);
    if ($rest !== '') $last3 = ',' . $last3;
    return '₹' . preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) . $last3;
}

/* ---------------- Enquiries ---------------- */

const ENQ_SERVICES = [
    'flight' => 'Flight tickets', 'packages' => 'Holiday / tour', 'visa' => 'Visa assistance', 'train' => 'Train tickets',
    'bus' => 'Bus tickets', 'umrah' => 'Umrah / Hajj', 'hotel' => 'Hotel booking', 'cab' => 'Cab / share cab',
    'passport' => 'Passport services', 'callback' => 'Callback / general',
];
const ENQ_STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'quoted' => 'Quote sent', 'booked' => 'Booked', 'closed' => 'Closed'];

function enquiry_inbox(string $service): string {
    return in_array($service, ['visa', 'passport'], true) ? st('visa_email') : st('holidays_email');
}

/** Save an enquiry, email the team and (if given) the customer. Returns the saved row. */
function enquiry_create(array $d): array {
    do { $ref = 'UT-' . rand_code(6); } while (val('SELECT 1 FROM utt_enquiries WHERE ref = ?', [$ref]));
    $id = insert('utt_enquiries', [
        'ref' => $ref, 'service' => $d['service'], 'title' => mb_substr($d['title'], 0, 200),
        'details' => json_encode($d['details'], JSON_UNESCAPED_UNICODE), 'travel_date' => $d['travel_date'] ?: null,
        'name' => $d['name'], 'phone' => $d['phone'], 'email' => $d['email'], 'message' => $d['message'],
        'status' => 'new', 'notes' => '', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $enq = row('SELECT * FROM utt_enquiries WHERE id = ?', [$id]);

    $rows = ['Reference' => $ref, 'Service' => ENQ_SERVICES[$d['service']] ?? $d['service'], 'Request' => $d['title']]
        + $d['details']
        + ['Name' => $d['name'], 'Phone / WhatsApp' => show_phone($d['phone']), 'Email' => $d['email'] ?: '—', 'Message' => $d['message'] ?: '—'];
    $admin = url('admin/enquiry.php?id=' . $id);
    $html = email_layout('New enquiry ' . $ref, email_table($rows)
        . '<p style="margin-top:16px"><a href="' . e(wa_link($d['phone'], "Hello {$d['name']}, this is Unicorn Travel & Tourism about your enquiry $ref.\nவணக்கம் {$d['name']}, உங்கள் விசாரணை $ref பற்றி Unicorn Travel & Tourism-லிருந்து பேசுகிறோம்.")) . '" style="background:#25D366;color:#fff;padding:10px 16px;border-radius:999px;text-decoration:none;font-weight:bold">WhatsApp customer</a> '
        . '<a href="' . e($admin) . '" style="background:#D4A23A;color:#0A1128;padding:10px 16px;border-radius:999px;text-decoration:none;font-weight:bold;margin-left:6px">Open in admin</a></p>');
    [$ok] = send_email(enquiry_inbox($d['service']), "[Website] {$d['title']} — {$d['name']} ($ref)", $html);
    update('utt_enquiries', $id, ['email_status' => $ok ? 'sent' : 'failed']);

    if ($d['email'] !== '') {
        send_email($d['email'], "We received your enquiry / உங்கள் விசாரணை கிடைத்தது ($ref) — Unicorn Travel & Tourism", email_layout('Thank you, ' . $d['name'] . '! / நன்றி!',
            '<p>We have received your enquiry <b>' . e($ref) . '</b> for <b>' . e($d['title']) . '</b>. Our travel team will call or WhatsApp you soon with options and prices.</p>'
            . '<p>உங்கள் விசாரணை <b>' . e($ref) . '</b> (' . e($d['title']) . ') கிடைத்தது. எங்கள் குழு சீக்கிரம் போன் அல்லது WhatsApp-ல் விலை மற்றும் விவரங்களுடன் தொடர்பு கொள்ளும்.</p>'
            . email_table($rows) . '<p>Questions? Reply to this email or WhatsApp us on ' . e(show_phone(whatsapp_number())) . '.<br>சந்தேகமா? இந்த இமெயிலுக்கு பதில் அனுப்புங்கள் அல்லது WhatsApp செய்யுங்கள்.</p>'));
    }
    return $enq;
}

/** Link to book a UniGo airport taxi for this enquiry (flight date + reference pre-filled). */
function unigo_link(?array $enq = null): string {
    $base = rtrim(st('unigo_url'), '/') . '/';
    if (!$enq) return $base;
    $q = ['type' => 'airport', 'utt_ref' => $enq['ref']];
    if ($enq['travel_date']) { $q['date'] = $enq['travel_date']; $q['flight_date'] = $enq['travel_date']; }
    return $base . 'book.php?' . http_build_query($q);
}

/* ---------------- Uploads (admin only) ---------------- */

/** Validate and store an uploaded image or video. Returns the relative path, or throws a message. */
function save_upload(string $field, string $kind): ?string {
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) throw new UnexpectedValueException('Upload failed (file too big for the server?). For large videos use Hostinger File Manager.');
    $max = (int) cfg('max_upload_mb', 8) * 1024 * 1024;
    if ($f['size'] > $max) throw new UnexpectedValueException('File is larger than ' . cfg('max_upload_mb', 8) . ' MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $allowed = $kind === 'video'
        ? ['video/mp4' => 'mp4', 'video/webm' => 'webm']
        : ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) throw new UnexpectedValueException('Please upload ' . ($kind === 'video' ? 'an MP4 video' : 'a JPG, PNG or WEBP image') . '.');
    $name = 'uploads/' . date('Ymd') . '-' . rand_token(6) . '.' . $allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], ROOT . '/' . $name)) throw new UnexpectedValueException('Could not save the file.');
    return $name;
}

/* ---------------- Font Awesome icons for contact cards ---------------- */
function fa_contact(string $kind): string {
    return [
        'whatsapp' => 'fa-brands fa-whatsapp', 'phone' => 'fa-solid fa-phone', 'email' => 'fa-solid fa-envelope',
        'instagram' => 'fa-brands fa-instagram', 'facebook' => 'fa-brands fa-facebook-f', 'youtube' => 'fa-brands fa-youtube',
        'x' => 'fa-brands fa-x-twitter', 'linkedin' => 'fa-brands fa-linkedin-in', 'location' => 'fa-solid fa-location-dot',
        'website' => 'fa-solid fa-globe',
    ][$kind] ?? 'fa-solid fa-link';
}
function fa_color(string $kind): string {
    return [
        'whatsapp' => 'bg-emerald-500/15 text-emerald-500', 'phone' => 'bg-brand-royal/15 text-brand-cyan',
        'email' => 'bg-amber-500/15 text-brand-sunset', 'instagram' => 'bg-pink-500/15 text-pink-500',
        'facebook' => 'bg-blue-600/15 text-blue-600', 'youtube' => 'bg-red-500/15 text-red-500', 'x' => 'bg-slate-500/15 text-slate-500',
        'linkedin' => 'bg-sky-600/15 text-sky-600', 'location' => 'bg-brand-royal/15 text-brand-cyan', 'website' => 'bg-slate-500/15 text-slate-500',
    ][$kind] ?? 'bg-slate-500/15 text-slate-500';
}
function contacts_of(string ...$kinds): array {
    return array_values(array_filter(contacts(), fn($c) => in_array($c['kind'], $kinds, true)));
}

/** Content added in later versions (runs once per version, keeps everything you changed). */
const UTT_CONTENT_VERSION = '2';
function utt_upgrade_content(): void {
    // One-time: a tall poster was uploaded as the logo (shows like a phone screen in the header).
    // Put the original Unicorn emblem (same as the browser-tab icon) back. Square/normal uploads are kept.
    try {
        if (setting('logo_fix') !== '1') {
            $l = setting('logo');
            $sz = $l !== '' && str_starts_with($l, 'uploads/') && is_file(ROOT . '/' . $l) ? @getimagesize(ROOT . '/' . $l) : false;
            if ($sz && $sz[1] > $sz[0] * 1.6) setting_set('logo', '');
            setting_set('logo_fix', '1');
        }
    } catch (Throwable $e) {}
    // One-time: UTT is independent, so the old partner wording is taken out of saved texts and cards too.
    try {
        if (setting('independent_fix') !== '1') {
            foreach (['partner_show', 'partner_label', 'partner_title', 'partner_text', 'partner_button', 'partner_short', 'partner_office', 'about_partner'] as $k) setting_set($k, '');
            foreach (settings_all() as $k => $v) if (preg_match('/israh|holiday concierge/i', $v) && isset(UTT_DEFAULTS[$k])) setting_set($k, '');   // back to the new default
            q("UPDATE utt_items SET badge = 'Oman Holiday' WHERE badge LIKE '%Israh%'");
            q("UPDATE utt_items SET description = 'Direct tourist and visit e-visa processing, with help for every document.' WHERE section = 'visa' AND description LIKE '%Israh%'");
            setting_set('independent_fix', '1');
        }
    } catch (Throwable $e) {}
    // One-time: correct office address (PIN 608303, not 608301) and the exact map link.
    try {
        if (setting('address_fix') !== '1' && (int) val('SELECT COUNT(*) FROM utt_admins') > 0) {
            if (preg_match('/608301|Main Road/i', setting('office_address'))) setting_set('office_address', '');   // back to the corrected default
            foreach (settings_all(true) as $k => $v) if (isset(UTT_DEFAULTS[$k]) && preg_match('/Lalpet\s*[-–—,]?\s*608301/iu', $v)) setting_set($k, str_replace('608301', '608303', $v));
            q("UPDATE utt_contacts SET value = ? WHERE kind = 'location' AND (value LIKE '%608301%' OR value LIKE '%Main Road%')", ['https://maps.app.goo.gl/JLDq3cTwjpsMPdGt6']);
            setting_set('address_fix', '1');
            settings_all(true);
        }
    } catch (Throwable $e) {}
    try { if (setting('content_version') === UTT_CONTENT_VERSION || (int) val('SELECT COUNT(*) FROM utt_admins') === 0) return; }
    catch (Throwable $e) { return; }
    $titles = array_map('strtolower', array_column(rows("SELECT title FROM utt_items WHERE section = 'visa'"), 'title'));
    $sort = (int) val("SELECT COALESCE(MAX(sort), 0) FROM utt_items WHERE section = 'visa'");
    foreach ([
        ['New Zealand', 'Visitor visa filing, financial documents, cover letter, flight & hotel itinerary and NZeTA guidance.', 'fa-solid fa-earth-oceania'],
        ['Gulf Countries (GCC)', 'Saudi, Qatar, Kuwait, Bahrain, UAE and Oman visit & tourist visas — quick processing.', 'fa-solid fa-mosque'],
        ['Passport Services', 'New passport, renewal, Tatkal and minor passports — form filling, documents and appointment help.', 'fa-solid fa-id-card'],
        ['Hajj & Umrah Visa', 'Authorized Hajj & Umrah visa processing with insurance, tickets and stay.', 'fa-solid fa-kaaba'],
    ] as [$t, $d, $ic]) {
        if (in_array(strtolower($t), $titles, true)) continue;
        $sort += 10;
        insert('utt_items', ['section' => 'visa', 'category' => '', 'badge' => '', 'title' => $t, 'description' => $d, 'image' => '', 'icon' => $ic,
            'duration' => '', 'price' => null, 'price_note' => '', 'features' => '', 'sort' => $sort, 'active' => 1]);
    }
    if (!val("SELECT 1 FROM utt_contacts WHERE value LIKE '%4144454653%' OR value LIKE '%4144 454653%'")) {
        insert('utt_contacts', ['kind' => 'phone', 'label' => 'Landline (9 AM – 7 PM)', 'value' => '04144454653', 'sort' => 1, 'active' => 1]);
        setting_set('contacts_managed', '1');
    }
    setting_set('content_version', UTT_CONTENT_VERSION);
}
