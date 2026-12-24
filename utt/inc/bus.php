<?php
/*
 * Ticket requests for bus, train and flight. The customer fills one form (any point to point), the team
 * books it on its agent portal, then sends the fare and the e-ticket here. Each request is a normal
 * enquiry (service bus / train / flight) plus one utt_bus row (all three kinds, see column "mode")
 * holding the journey, passengers and ticket. The customer's page opens only with the secret token in its link.
 */

const BUS_TYPES = ['any' => 'Any bus', 'ac_sleeper' => 'AC Sleeper', 'nonac_sleeper' => 'Non-AC Sleeper',
                   'ac_seater' => 'AC Seater', 'nonac_seater' => 'Non-AC Seater', 'volvo' => 'Volvo / Multi-axle', 'govt' => 'Government bus (SETC/KSRTC)'];
const BUS_SLOTS = ['any' => 'Any time', 'morning' => 'Morning (6 am – 12 pm)', 'afternoon' => 'Afternoon (12 – 6 pm)',
                   'evening' => 'Evening (6 – 10 pm)', 'night' => 'Night (after 10 pm)'];
const BUS_SEATS = ['any' => 'No preference', 'window' => 'Window seat', 'lower' => 'Lower berth', 'upper' => 'Upper berth',
                   'together' => 'Seats together', 'ladies' => 'Ladies seat'];
const BUS_GENDERS = ['M' => 'Male', 'F' => 'Female', 'O' => 'Other'];

/** Everything that differs between the three kinds of ticket. */
const TRIP_MODES = [
    'bus' => ['page' => 'bus.php', 'show' => 'bus_show', 'word' => 'bus', 'Word' => 'Bus', 'ta' => 'பஸ்', 'emoji' => '🚌', 'icon' => 'fa-bus', 'find' => 'bus', 'max' => 6, 'days' => 120, 'min_age' => 1,
        'types' => BUS_TYPES, 'type_label' => 'Bus type', 'slots' => BUS_SLOTS, 'seats' => BUS_SEATS, 'extra' => [], 'extra_label' => '',
        'portal' => ['AbhiBus agent portal', 'https://busbiz.abhibus.com/login'], 'point' => 'Boarding point', 'seat_word' => 'seat', 'early' => ['Reach the boarding point 15 minutes early and carry a photo ID.', '15 நிமிடம் முன்பே வாருங்கள், அடையாள அட்டை கொண்டு வாருங்கள்.']],
    'train' => ['page' => 'train.php', 'show' => 'train_show', 'word' => 'train', 'Word' => 'Train', 'ta' => 'ரயில்', 'emoji' => '🚆', 'icon' => 'fa-train-subway', 'find' => 'rail', 'max' => 6, 'days' => 120, 'min_age' => 1,
        'types' => ['any' => 'Any class', 'SL' => 'Sleeper (SL)', '3A' => 'AC 3-Tier (3A)', '3E' => 'AC 3 Economy (3E)', '2A' => 'AC 2-Tier (2A)', '1A' => 'First AC (1A)', 'CC' => 'AC Chair Car (CC)', 'EC' => 'Executive Chair (EC)', '2S' => 'Second Sitting (2S)'],
        'type_label' => 'Class', 'slots' => BUS_SLOTS,
        'seats' => ['any' => 'No preference', 'lower' => 'Lower berth', 'middle' => 'Middle berth', 'upper' => 'Upper berth', 'side_lower' => 'Side lower', 'side_upper' => 'Side upper', 'window' => 'Window seat', 'together' => 'Berths together'],
        'extra' => ['any' => 'General', 'tatkal' => 'Tatkal', 'ptatkal' => 'Premium Tatkal', 'ladies' => 'Ladies', 'senior' => 'Senior citizen / lower berth'], 'extra_label' => 'Quota',
        'portal' => ['rail booking portal', ''], 'point' => 'Boarding station', 'seat_word' => 'berth', 'early' => ['Reach the station 30 minutes early and carry the original photo ID of a passenger.', '30 நிமிடம் முன்பே ஸ்டேஷன் வாருங்கள், ஒரிஜினல் அடையாள அட்டை கொண்டு வாருங்கள்.']],
    'flight' => ['page' => 'flight.php', 'show' => 'flight_show', 'word' => 'flight', 'Word' => 'Flight', 'ta' => 'விமான', 'emoji' => '✈️', 'icon' => 'fa-plane', 'find' => 'air', 'max' => 9, 'days' => 330, 'min_age' => 0,
        'types' => ['any' => 'Economy', 'premium' => 'Premium Economy', 'business' => 'Business', 'first' => 'First class'], 'type_label' => 'Class', 'slots' => BUS_SLOTS,
        'seats' => ['any' => 'No preference', 'window' => 'Window seat', 'aisle' => 'Aisle seat', 'together' => 'Seats together', 'wheelchair' => 'Wheelchair help'],
        'extra' => ['any' => 'Cheapest (any stops)', 'direct' => 'Direct flights only', 'baggage' => 'Extra baggage needed'], 'extra_label' => 'Flight choice',
        'portal' => ['flight booking portal', ''], 'point' => 'Airport / terminal', 'seat_word' => 'seat', 'early' => ['Reach the airport 2 hours early (3 hours for international flights) and carry your ID or passport.', '2 மணி நேரம் முன்பே (வெளிநாட்டு விமானம் என்றால் 3 மணி நேரம்) ஏர்போர்ட் வாருங்கள். ID அல்லது பாஸ்போர்ட் கொண்டு வாருங்கள்.']],
];
function trip_mode(?array $row): array { return TRIP_MODES[$row['mode'] ?? 'bus'] ?? TRIP_MODES['bus']; }
/** One line with the customer's choices: class, quota, time, seat. */
function trip_choices(array $b): string {
    $m = trip_mode($b);
    return implode(' · ', array_filter([$m['types'][$b['bus_type']] ?? '', $m['extra'][$b['quota']] ?? '', $m['slots'][$b['time_slot']] ?? '', $m['seats'][$b['seat_pref']] ?? '']));
}
/** Indian mobile (10 digits) or a foreign number with country code. Returns digits only, or null. */
function trip_phone(string $p): ?string {
    if ($in = norm_phone($p)) return $in;
    $d = ltrim(preg_replace('/\D/', '', $p), '0');
    return preg_match('/^\s*(\+|00)/', $p) && strlen($d) >= 9 && strlen($d) <= 15 && !str_starts_with($d, '91') ? $d : null;
}
/** Google Maps link for a pickup / drop point with its PIN code. */
function place_map_link(string $p): string { return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($p . ', India'); }

/** Creates the table the first time (works on MySQL and the local SQLite test copy). */
function bus_ensure_table(): void {
    static $done = false;
    if ($done || setting('bus_schema') === '2') { $done = true; return; }
    $sql = "CREATE TABLE IF NOT EXISTS utt_bus (
      id INT AUTO_INCREMENT PRIMARY KEY,
      enquiry_id INT NOT NULL UNIQUE,
      token VARCHAR(40) NOT NULL,
      mode VARCHAR(10) NOT NULL DEFAULT 'bus', quota VARCHAR(20) NOT NULL DEFAULT 'any',
      from_city VARCHAR(80) NOT NULL, to_city VARCHAR(80) NOT NULL,
      travel_date DATE NOT NULL, return_date DATE NULL,
      seats INT NOT NULL DEFAULT 1,
      bus_type VARCHAR(20) NOT NULL DEFAULT 'any', time_slot VARCHAR(20) NOT NULL DEFAULT 'any', seat_pref VARCHAR(20) NOT NULL DEFAULT 'any',
      boarding VARCHAR(120) NOT NULL DEFAULT '', dropping VARCHAR(120) NOT NULL DEFAULT '',
      passengers TEXT NOT NULL,
      offer_note TEXT NULL, fare INT NULL,
      operator VARCHAR(120) NOT NULL DEFAULT '', coach VARCHAR(80) NOT NULL DEFAULT '',
      departs VARCHAR(60) NOT NULL DEFAULT '', arrives VARCHAR(60) NOT NULL DEFAULT '',
      board_point VARCHAR(160) NOT NULL DEFAULT '', drop_point VARCHAR(160) NOT NULL DEFAULT '',
      seat_nos VARCHAR(80) NOT NULL DEFAULT '', pnr VARCHAR(60) NOT NULL DEFAULT '',
      ticket_file VARCHAR(120) NOT NULL DEFAULT '',
      confirmed_at DATETIME NULL, utr VARCHAR(20) NOT NULL DEFAULT '', paid_at DATETIME NULL,
      created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if (cfg('db.driver') === 'sqlite') $sql = str_replace(['INT AUTO_INCREMENT PRIMARY KEY', ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'], ['INTEGER PRIMARY KEY AUTOINCREMENT', ''], $sql);
    db()->exec($sql);
    try { q('SELECT mode, quota FROM utt_bus LIMIT 1'); }   // table from the bus-only version: add train/flight columns
    catch (PDOException $e) {
        db()->exec("ALTER TABLE utt_bus ADD COLUMN mode VARCHAR(10) NOT NULL DEFAULT 'bus'");
        db()->exec("ALTER TABLE utt_bus ADD COLUMN quota VARCHAR(20) NOT NULL DEFAULT 'any'");
    }
    setting_set('bus_schema', '2');
    $done = true;
}

function bus_for_enquiry(int $enquiryId): ?array {
    bus_ensure_table();
    return row('SELECT * FROM utt_bus WHERE enquiry_id = ?', [$enquiryId]);
}

/** Customer's private page (status, fare, payment, e-ticket). */
function bus_link(array $enq, array $bus): string {
    return url('bus-ticket.php?' . http_build_query(['ref' => $enq['ref'], 't' => $bus['token']]));
}

/** Where the request stands, in the customer's words. */
function bus_stage(array $enq): string {
    return match ($enq['status']) { 'booked' => 'booked', 'quoted' => 'fare', 'closed' => 'closed', default => 'requested' };
}

/* What may happen next. Once money is in, the fare stays; a booked, closed or past request cannot go back to "pay". */
function bus_past(array $bus): bool { return $bus['travel_date'] < date('Y-m-d'); }

/** May the customer still confirm, pay or cancel? */
function bus_customer_can(array $enq, array $bus, string $action): bool {
    $stage = bus_stage($enq);
    if ($bus['paid_at']) return false;                        // paid: cancelling goes through the team
    if ($action === 'cancel') return in_array($stage, ['requested', 'fare'], true);
    return $stage === 'fare' && $bus['fare'] && !bus_past($bus) && ($action === 'utr' || ($action === 'confirm' && !$bus['confirmed_at']));
}

/** Why the team cannot save or send this, or null when it can. $send is '', 'fare' or 'booked'. */
function bus_admin_block(array $enq, array $bus, string $send, ?int $fare, string $pnr): ?string {
    $stage = bus_stage($enq);
    if ($bus['paid_at'] && (int) $fare !== (int) $bus['fare']) return 'The customer has already paid ' . '₹' . number_format((int) $bus['fare']) . ', so the fare cannot change. Settle any difference on WhatsApp.';
    if ($send === '') return null;
    if ($stage === 'closed') return 'This request is closed. To reopen it, change the status under Follow-up first.';
    if ($send === 'fare') {
        if ($stage === 'booked') return 'The ticket is already booked, so a new fare cannot be sent.';
        if ($bus['paid_at']) return 'The customer has already paid. Book the ticket and send it.';
        if (bus_past($bus)) return 'The travel date has passed.';
        if (!$fare) return 'Enter the total fare before sending it.';
    }
    if ($send === 'booked' && $pnr === '') return 'Enter the PNR / ticket number before sending the ticket.';
    return null;
}

function bus_title(array $b): string {
    return trip_mode($b)['Word'] . ': ' . $b['from_city'] . ' → ' . $b['to_city'] . ', ' . date('d M', strtotime($b['travel_date']))
        . ' (' . (int) $b['seats'] . ' ' . trip_mode($b)['seat_word'] . ((int) $b['seats'] > 1 ? 's' : '') . ')';
}

/** UPI pay link for the quoted fare (only when the owner has set a UPI ID). */
function bus_upi_link(array $enq, array $bus): ?string {
    $vpa = st('upi_id');
    if ($vpa === '' || !$bus['fare']) return null;
    return 'upi://pay?' . http_build_query(['pa' => $vpa, 'pn' => st('upi_name') ?: 'Unicorn Travel & Tourism',
        'am' => (string) (int) $bus['fare'], 'cu' => 'INR', 'tn' => trip_mode($bus)['Word'] . ' ' . $enq['ref']], '', '&', PHP_QUERY_RFC3986);
}

/** Read and check the customer's form. Returns [row fields, details for the enquiry, error]. */
function bus_input(array $in, string $mode = 'bus'): array {
    $m = TRIP_MODES[$mode];
    $s = fn($k, $n = 80) => mb_substr(trim(is_string($in[$k] ?? null) ? $in[$k] : ''), 0, $n);
    $from = $s('from'); $to = $s('to'); $date = $s('date', 10); $ret = $s('return_date', 10);
    $seats = max(1, min($m['max'], (int) ($in['seats'] ?? 1)));
    if (mb_strlen($from) < 2 || mb_strlen($to) < 2) return [null, null, 'Please enter where you are travelling from and to.'];
    if (mb_strtolower($from) === mb_strtolower($to)) return [null, null, 'From and To cannot be the same place.'];
    $last = date('Y-m-d', strtotime("+{$m['days']} days"));
    if (!valid_date($date) || $date < date('Y-m-d') || $date > $last) return [null, null, 'Please choose a travel date from today up to ' . date('d M Y', strtotime($last)) . '.'];
    if ($ret !== '' && (!valid_date($ret) || $ret < $date || $ret > date('Y-m-d', strtotime($last . ' +60 days')))) return [null, null, 'The return date must be on or after the travel date.'];
    $pick = fn($k, $list) => is_string($in[$k] ?? null) && array_key_exists($in[$k], $list) ? $in[$k] : 'any';
    $quota = $pick('quota', $m['extra']);
    if ($mode === 'train' && $seats > 4 && in_array($quota, ['tatkal', 'ptatkal'], true)) return [null, null, 'Tatkal tickets allow only 4 passengers. Please reduce the passengers or choose General.'];

    $pax = [];
    for ($i = 0; $i < $seats; $i++) {
        $n = is_string($in['pax_name'][$i] ?? null) ? mb_substr(trim($in['pax_name'][$i]), 0, 60) : '';
        $rawAge = is_string($in['pax_age'][$i] ?? null) ? trim($in['pax_age'][$i]) : '';
        $age = ctype_digit($rawAge) ? (int) $rawAge : -1;
        $g = is_string($in['pax_gender'][$i] ?? null) && array_key_exists($in['pax_gender'][$i], BUS_GENDERS) ? $in['pax_gender'][$i] : '';
        if (mb_strlen($n) < 2 || $age < $m['min_age'] || $age > 110 || $g === '') {
            return [null, null, 'Please fill name, age and gender for passenger ' . ($i + 1) . ' (as on their ID card' . ($mode === 'flight' ? ' / passport' : '') . ').'];
        }
        $pax[] = ['name' => $n, 'age' => $age, 'gender' => $g];
    }
    $bus = [
        'mode' => $mode, 'from_city' => $from, 'to_city' => $to, 'travel_date' => $date, 'return_date' => $ret ?: null, 'seats' => $seats,
        'bus_type' => $pick('bus_type', $m['types']), 'quota' => $quota, 'time_slot' => $pick('time_slot', $m['slots']), 'seat_pref' => $pick('seat_pref', $m['seats']),
        'boarding' => $mode === 'bus' ? $s('boarding', 120) : '', 'dropping' => $mode === 'bus' ? $s('dropping', 120) : '',
        'passengers' => json_encode($pax, JSON_UNESCAPED_UNICODE),
    ];
    $details = ['From' => $from, 'To' => $to]
        + ($bus['boarding'] ? ['Pickup point' => $bus['boarding']] : []) + ($bus['dropping'] ? ['Dropping point' => $bus['dropping']] : [])
        + ['Date' => date('D, d M Y', strtotime($date))]
        + ($ret ? ['Return' => date('D, d M Y', strtotime($ret))] : [])
        + ['Passengers count' => (string) $seats, $m['type_label'] => $m['types'][$bus['bus_type']]]
        + ($m['extra'] ? [$m['extra_label'] => $m['extra'][$quota]] : [])
        + ['Time' => $m['slots'][$bus['time_slot']], 'Seat choice' => $m['seats'][$bus['seat_pref']]]
        + ['Passengers' => implode(', ', array_map(fn($p) => "{$p['name']} ({$p['age']}, {$p['gender']})", $pax))];
    return [$bus, $details, null];
}

/** Save a request: enquiry (emails the team + customer) and its bus row. */
function bus_create(array $bus, array $details, array $contact): array {
    bus_ensure_table();
    $title = bus_title($bus);
    $enq = enquiry_create(['service' => $bus['mode'], 'title' => $title, 'details' => $details, 'travel_date' => $bus['travel_date']] + $contact);
    $id = insert('utt_bus', $bus + ['enquiry_id' => (int) $enq['id'], 'token' => rand_token(16), 'created_at' => now(), 'updated_at' => now()]);
    return [$enq, row('SELECT * FROM utt_bus WHERE id = ?', [$id])];
}

/** Email the customer when the fare is ready or the ticket is booked. */
function bus_mail_customer(array $enq, array $bus, string $kind): void {
    if ($enq['email'] === '') return;
    $link = bus_link($enq, $bus);
    $m = trip_mode($bus);
    $btn = '<p style="margin:18px 0"><a href="' . e($link) . '" style="background:#D4A23A;color:#0A1128;padding:11px 18px;border-radius:999px;text-decoration:none;font-weight:bold">'
        . ($kind === 'booked' ? 'Open your e-ticket / இ-டிக்கெட்' : 'See fare &amp; confirm / கட்டணம் பார்க்க') . '</a></p>';
    if ($kind === 'booked') {
        $rows = array_filter(['Reference' => $enq['ref'], 'PNR / Ticket no.' => $bus['pnr'], $m['Word'] => trim($bus['operator'] . ' · ' . $bus['coach'], ' ·'),
            'Departure' => $bus['departs'], $m['point'] => $bus['board_point'], 'Seat(s)' => $bus['seat_nos'], 'Fare' => $bus['fare'] ? money($bus['fare']) : '']);
        $html = email_layout("Your {$m['word']} ticket is booked! / உங்கள் {$m['ta']} டிக்கெட் உறுதி!", '<p>Hello ' . e($enq['name']) . ', your ' . $m['word'] . ' ticket for <b>'
            . e($bus['from_city'] . ' → ' . $bus['to_city']) . '</b> is confirmed.</p>' . email_table($rows) . $btn
            . '<p style="font-size:13px;color:#555">' . e($m['early'][0]) . '<br>' . e($m['early'][1]) . '</p>');
        send_email($enq['email'], "{$m['Word']} ticket confirmed / டிக்கெட் உறுதி ({$enq['ref']}) — Unicorn Travel & Tourism", $html);
    } else {
        $html = email_layout("Your {$m['word']} fare is ready / {$m['ta']} கட்டணம் தயார்", '<p>Hello ' . e($enq['name']) . ', for <b>' . e($bus['from_city'] . ' → ' . $bus['to_city'])
            . '</b> on ' . e(date('d M Y', strtotime($bus['travel_date']))) . ':</p>'
            . email_table(array_filter(['Total fare' => $bus['fare'] ? money($bus['fare']) : '', 'Details' => (string) $bus['offer_note']]))
            . $btn . '<p style="font-size:13px;color:#555">Seats fill fast — please confirm soon.<br>இருக்கைகள் வேகமாக நிரம்பும் — சீக்கிரம் உறுதி செய்யுங்கள்.</p>');
        send_email($enq['email'], "{$m['Word']} fare for {$bus['from_city']} → {$bus['to_city']} ({$enq['ref']}) — Unicorn Travel & Tourism", $html);
    }
}

/** Tell the team (email) that the customer confirmed or paid. */
function bus_mail_team(array $enq, array $bus, string $what): void {
    $m = trip_mode($bus);
    $html = email_layout($what . ' — ' . $enq['ref'], email_table(array_filter([
        'Customer' => $enq['name'] . ' · ' . show_phone($enq['phone']), 'Journey' => bus_title($bus),
        'Fare' => $bus['fare'] ? money($bus['fare']) : '', 'UTR' => $bus['utr']]))
        . '<p><a href="' . e(url('admin/enquiry.php?id=' . $enq['id'])) . '">Open in admin</a> · book it on the ' . e($m['portal'][0]) . ', then add the PNR and ticket.</p>');
    send_email(enquiry_inbox($m['word']), "[{$m['Word']}] $what — {$enq['name']} ({$enq['ref']})", $html);
}

/** Store the ticket file (PDF / image) outside the public folders. Returns the file name or null. */
function bus_save_ticket(string $field): ?string {
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5 * 1024 * 1024) throw new UnexpectedValueException('Ticket file must be under 5 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) throw new UnexpectedValueException('Ticket must be a PDF, JPG, PNG or WEBP file.');
    $dir = ROOT . '/storage/tickets';
    if (!is_dir($dir)) mkdir($dir, 0750, true);
    $name = date('Ymd') . '-' . rand_token(10) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) throw new UnexpectedValueException('Could not save the ticket file.');
    return $name;
}
