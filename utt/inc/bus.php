<?php
/*
 * Bus tickets: the customer asks for a bus (any point to point), the team books it on the
 * AbhiBus agent portal, then sends the fare and the e-ticket here. Each request is a normal
 * enquiry (service 'bus') plus one utt_bus row holding the journey, passengers and ticket.
 * The customer's page is opened only with the secret token in its link.
 */

const BUS_TYPES = ['any' => 'Any bus', 'ac_sleeper' => 'AC Sleeper', 'nonac_sleeper' => 'Non-AC Sleeper',
                   'ac_seater' => 'AC Seater', 'nonac_seater' => 'Non-AC Seater', 'volvo' => 'Volvo / Multi-axle', 'govt' => 'Government bus (SETC/KSRTC)'];
const BUS_SLOTS = ['any' => 'Any time', 'morning' => 'Morning (6 am – 12 pm)', 'afternoon' => 'Afternoon (12 – 6 pm)',
                   'evening' => 'Evening (6 – 10 pm)', 'night' => 'Night (after 10 pm)'];
const BUS_SEATS = ['any' => 'No preference', 'window' => 'Window seat', 'lower' => 'Lower berth', 'upper' => 'Upper berth',
                   'together' => 'Seats together', 'ladies' => 'Ladies seat'];
const BUS_GENDERS = ['M' => 'Male', 'F' => 'Female', 'O' => 'Other'];

/** Creates the table the first time (works on MySQL and the local SQLite test copy). */
function bus_ensure_table(): void {
    static $done = false;
    if ($done || setting('bus_schema') === '1') { $done = true; return; }
    $sql = "CREATE TABLE IF NOT EXISTS utt_bus (
      id INT AUTO_INCREMENT PRIMARY KEY,
      enquiry_id INT NOT NULL UNIQUE,
      token VARCHAR(40) NOT NULL,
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
    setting_set('bus_schema', '1');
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

function bus_title(array $b): string {
    return 'Bus: ' . $b['from_city'] . ' → ' . $b['to_city'] . ', ' . date('d M', strtotime($b['travel_date']))
        . ' (' . (int) $b['seats'] . ' seat' . ((int) $b['seats'] > 1 ? 's' : '') . ')';
}

/** UPI pay link for the quoted fare (only when the owner has set a UPI ID). */
function bus_upi_link(array $enq, array $bus): ?string {
    $vpa = st('upi_id');
    if ($vpa === '' || !$bus['fare']) return null;
    return 'upi://pay?' . http_build_query(['pa' => $vpa, 'pn' => st('upi_name') ?: 'Unicorn Travel & Tourism',
        'am' => (string) (int) $bus['fare'], 'cu' => 'INR', 'tn' => 'Bus ' . $enq['ref']], '', '&', PHP_QUERY_RFC3986);
}

/** Read and check the customer's form. Returns [bus fields, details for the enquiry, error]. */
function bus_input(array $in): array {
    $s = fn($k, $n = 80) => mb_substr(trim((string) ($in[$k] ?? '')), 0, $n);
    $from = $s('from'); $to = $s('to'); $date = $s('date', 10); $ret = $s('return_date', 10);
    $seats = max(1, min(6, (int) ($in['seats'] ?? 1)));
    if (mb_strlen($from) < 2 || mb_strlen($to) < 2) return [null, null, 'Please enter where you are travelling from and to.'];
    if (mb_strtolower($from) === mb_strtolower($to)) return [null, null, 'From and To cannot be the same place.'];
    if (!valid_date($date) || $date < date('Y-m-d') || $date > date('Y-m-d', strtotime('+120 days'))) return [null, null, 'Please choose a travel date from today up to 4 months ahead.'];
    if ($ret !== '' && (!valid_date($ret) || $ret < $date)) return [null, null, 'The return date must be on or after the travel date.'];
    $pick = fn($k, $list) => array_key_exists($in[$k] ?? '', $list) ? $in[$k] : 'any';

    $pax = [];
    for ($i = 0; $i < $seats; $i++) {
        $n = mb_substr(trim((string) ($in['pax_name'][$i] ?? '')), 0, 60);
        $age = (int) ($in['pax_age'][$i] ?? 0);
        $g = array_key_exists($in['pax_gender'][$i] ?? '', BUS_GENDERS) ? $in['pax_gender'][$i] : '';
        if (mb_strlen($n) < 2 || $age < 1 || $age > 110 || $g === '') {
            return [null, null, 'Please fill name, age and gender for passenger ' . ($i + 1) . ' (as on their ID card).'];
        }
        $pax[] = ['name' => $n, 'age' => $age, 'gender' => $g];
    }
    $bus = [
        'from_city' => $from, 'to_city' => $to, 'travel_date' => $date, 'return_date' => $ret ?: null, 'seats' => $seats,
        'bus_type' => $pick('bus_type', BUS_TYPES), 'time_slot' => $pick('time_slot', BUS_SLOTS), 'seat_pref' => $pick('seat_pref', BUS_SEATS),
        'boarding' => $s('boarding', 120), 'dropping' => $s('dropping', 120),
        'passengers' => json_encode($pax, JSON_UNESCAPED_UNICODE),
    ];
    $details = ['From' => $from, 'To' => $to, 'Date' => date('D, d M Y', strtotime($date))]
        + ($ret ? ['Return' => date('D, d M Y', strtotime($ret))] : [])
        + ['Seats' => (string) $seats, 'Bus' => BUS_TYPES[$bus['bus_type']], 'Time' => BUS_SLOTS[$bus['time_slot']], 'Seat choice' => BUS_SEATS[$bus['seat_pref']]]
        + ($bus['boarding'] ? ['Boarding near' => $bus['boarding']] : []) + ($bus['dropping'] ? ['Drop near' => $bus['dropping']] : [])
        + ['Passengers' => implode(', ', array_map(fn($p) => "{$p['name']} ({$p['age']}, {$p['gender']})", $pax))];
    return [$bus, $details, null];
}

/** Save a request: enquiry (emails the team + customer) and its bus row. */
function bus_create(array $bus, array $details, array $contact): array {
    bus_ensure_table();
    $title = bus_title($bus);
    $enq = enquiry_create(['service' => 'bus', 'title' => $title, 'details' => $details, 'travel_date' => $bus['travel_date']] + $contact);
    $id = insert('utt_bus', $bus + ['enquiry_id' => (int) $enq['id'], 'token' => rand_token(16), 'created_at' => now(), 'updated_at' => now()]);
    return [$enq, row('SELECT * FROM utt_bus WHERE id = ?', [$id])];
}

/** Email the customer when the fare is ready or the ticket is booked. */
function bus_mail_customer(array $enq, array $bus, string $kind): void {
    if ($enq['email'] === '') return;
    $link = bus_link($enq, $bus);
    $btn = '<p style="margin:18px 0"><a href="' . e($link) . '" style="background:#D4A23A;color:#0A1128;padding:11px 18px;border-radius:999px;text-decoration:none;font-weight:bold">'
        . ($kind === 'booked' ? 'Open your e-ticket / இ-டிக்கெட்' : 'See fare &amp; confirm / கட்டணம் பார்க்க') . '</a></p>';
    if ($kind === 'booked') {
        $rows = array_filter(['Reference' => $enq['ref'], 'PNR / Ticket no.' => $bus['pnr'], 'Bus' => trim($bus['operator'] . ' · ' . $bus['coach'], ' ·'),
            'Departure' => $bus['departs'], 'Boarding point' => $bus['board_point'], 'Seat(s)' => $bus['seat_nos'], 'Fare' => $bus['fare'] ? money($bus['fare']) : '']);
        $html = email_layout('Your bus ticket is booked! / உங்கள் பஸ் டிக்கெட் உறுதி!', '<p>Hello ' . e($enq['name']) . ', your bus ticket for <b>'
            . e($bus['from_city'] . ' → ' . $bus['to_city']) . '</b> is confirmed.</p>' . email_table($rows) . $btn
            . '<p style="font-size:13px;color:#555">Please reach the boarding point 15 minutes early and carry an ID card.<br>போர்டிங் இடத்திற்கு 15 நிமிடம் முன்பே வாருங்கள், அடையாள அட்டை கொண்டு வாருங்கள்.</p>');
        send_email($enq['email'], "Bus ticket confirmed / டிக்கெட் உறுதி ({$enq['ref']}) — Unicorn Travel & Tourism", $html);
    } else {
        $html = email_layout('Your bus fare is ready / கட்டணம் தயார்', '<p>Hello ' . e($enq['name']) . ', for <b>' . e($bus['from_city'] . ' → ' . $bus['to_city'])
            . '</b> on ' . e(date('d M Y', strtotime($bus['travel_date']))) . ':</p>'
            . email_table(array_filter(['Total fare' => $bus['fare'] ? money($bus['fare']) : '', 'Details' => (string) $bus['offer_note']]))
            . $btn . '<p style="font-size:13px;color:#555">Seats fill fast — please confirm soon.<br>இருக்கைகள் வேகமாக நிரம்பும் — சீக்கிரம் உறுதி செய்யுங்கள்.</p>');
        send_email($enq['email'], "Bus fare for {$bus['from_city']} → {$bus['to_city']} ({$enq['ref']}) — Unicorn Travel & Tourism", $html);
    }
}

/** Tell the team (email) that the customer confirmed or paid. */
function bus_mail_team(array $enq, array $bus, string $what): void {
    $html = email_layout($what . ' — ' . $enq['ref'], email_table(array_filter([
        'Customer' => $enq['name'] . ' · ' . show_phone($enq['phone']), 'Journey' => bus_title($bus),
        'Fare' => $bus['fare'] ? money($bus['fare']) : '', 'UTR' => $bus['utr']]))
        . '<p><a href="' . e(url('admin/enquiry.php?id=' . $enq['id'])) . '">Open in admin</a> · book on the AbhiBus agent portal, then add the PNR and ticket.</p>');
    send_email(enquiry_inbox('bus'), "[Bus] $what — {$enq['name']} ({$enq['ref']})", $html);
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
