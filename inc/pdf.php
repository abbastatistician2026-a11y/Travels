<?php
/*
 * Tiny PDF writer (no libraries needed on Hostinger) + the UniGo e-ticket.
 * Uses the built-in Helvetica fonts, so text is converted to Windows-1252 (₹ is written as "Rs.").
 */

final class TinyPdf {
    private array $ops = [];
    public const W = 595.28, H = 841.89;   // A4 in points

    private static function enc(string $s): string {
        $s = strtr($s, ['₹' => 'Rs.', '→' => '->', '⇄' => '<->', '✓' => 'v', '•' => '-', '…' => '...']);
        $s = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s) ?: preg_replace('/[^\x20-\x7E]/', '?', $s);
        return strtr($s, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
    }
    private static function rgb(string $hex): string {
        $h = ltrim($hex, '#');
        return sprintf('%.3F %.3F %.3F', hexdec(substr($h, 0, 2)) / 255, hexdec(substr($h, 2, 2)) / 255, hexdec(substr($h, 4, 2)) / 255);
    }
    /** Text at (x, y from TOP). */
    public function text(float $x, float $y, string $s, float $size = 10, bool $bold = false, string $color = '#111827'): void {
        $this->ops[] = sprintf('BT %s rg /%s %.1F Tf %.2F %.2F Td (%s) Tj ET', self::rgb($color), $bold ? 'F2' : 'F1', $size, $x, self::H - $y, self::enc($s));
    }
    public function rect(float $x, float $y, float $w, float $h, string $fill, ?string $stroke = null): void {
        $this->ops[] = sprintf('%s rg %s %.2F %.2F %.2F %.2F re %s', self::rgb($fill), $stroke ? self::rgb($stroke) . ' RG 0.8 w' : '', $x, self::H - $y - $h, $w, $h, $stroke ? 'B' : 'f');
    }
    /** Wrap text to a width (approximate Helvetica widths). Returns the new y. */
    public function para(float $x, float $y, string $s, float $width, float $size = 10, bool $bold = false, string $color = '#111827', float $lead = 1.35): float {
        $max = max(10, (int) floor($width / ($size * 0.5)));
        foreach (explode("\n", wordwrap($s, $max, "\n", true)) as $line) { $this->text($x, $y, $line, $size, $bold, $color); $y += $size * $lead; }
        return $y;
    }
    public function output(): string {
        $content = implode("\n", $this->ops);
        $objs = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> /Contents 4 0 R >>', self::W, self::H),
            "<< /Length " . strlen($content) . " >>\nstream\n$content\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n"; $offsets = [];
        foreach ($objs as $i => $o) { $offsets[] = strlen($pdf); $pdf .= ($i + 1) . " 0 obj\n$o\nendobj\n"; }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $o) $pdf .= sprintf("%010d 00000 n \n", $o);
        return $pdf . "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    }
}

/** Short, clear passenger rules (printed on every ticket). */
const PASSENGER_RULES = [
    'No alcohol, drugs or smoking. Passengers who are drunk or carry/use drugs will not be allowed to travel.',
    'Violent, abusive or unsafe behaviour towards the Pilot or other passengers is not allowed.',
    'In such cases the Pilot has full rights to stop the trip and de-board the passenger. No refund will be given.',
    'Share taxi: pickup & drop times may vary (mostly EARLIER) - be ready early. The Pilot waits at most 10 minutes at the pickup point.',
];
/** Cancellation line built from the configured policy (config: 'cancellation'). */
function cancel_rule_text(): string {
    $parts = [];
    foreach (cfg('cancellation', [[48, 100], [0, 0]]) as [$h, $p]) $parts[] = ($h ? "$h+ hrs before pickup" : 'later / no-show') . ": $p% refund";
    return 'Cancellation: ' . implode(', ', $parts) . '.';
}

/** Build the e-ticket PDF for a paid / completed booking. */
function ticket_pdf(array $b): string {
    $c = customer_of($b); $p = pilot_of($b);
    $pdf = new TinyPdf();
    $W = TinyPdf::W;
    $pdf->rect(0, 0, $W, 92, '#14213D');
    $pdf->text(40, 48, 'UniGo', 28, true, '#F6D47A');
    $pdf->text(40, 70, 'by Unicorn Travel & Tourism  -  Share the ride. Arrive in comfort.', 9, false, '#CBD5E1');
    $pdf->text($W - 220, 44, 'E-TICKET', 18, true, '#FFFFFF');
    $pdf->text($W - 220, 66, 'Booking ' . $b['ref'], 12, true, '#F6D47A');

    $status = $b['status'] === 'completed' ? 'COMPLETED' : 'CONFIRMED';
    $pdf->rect(40, 112, 120, 24, $b['status'] === 'completed' ? '#475569' : '#16A34A');
    $pdf->text(52, 128, 'TRAVEL ' . $status, 10, true, '#FFFFFF');
    $pdf->text(180, 128, 'Issued ' . date('d M Y, g:i A'), 9, false, '#6B7280');

    $y = 165;
    $row = function (string $k, string $v) use ($pdf, &$y) {
        $pdf->text(40, $y, $k, 9, false, '#6B7280');
        $y = $pdf->para(170, $y, $v !== '' ? $v : '-', 380, 10.5, true);
        $y += 4;
    };
    $pdf->text(40, $y, 'TRIP', 11, true, '#A27718'); $y += 18;
    $row('Trip', TRIP_TYPES[$b['trip_type']] . ': ' . $b['from_place'] . ' -> ' . $b['to_place']);
    $row('Pickup', date('D, d M Y', strtotime($b['travel_date'])) . ', approx. ' . date('g:i A', strtotime($b['travel_time'])) . ' (may vary - mostly earlier)');
    $row('Pickup point', $b['pickup_address']);
    if ($b['drop_address']) $row('Drop point', $b['drop_address']);
    if ($fl = flight_line($b)) $row('Flight', $fl);
    $row($b['trip_type'] === 'full' ? 'Passengers' : 'Seats', (string) $b['seats']);
    $y += 6;
    $pdf->text(40, $y, 'PASSENGER', 11, true, '#A27718'); $y += 18;
    $row('Name', $c['name']);
    $row('Mobile', show_phone($c['phone']));
    if ($p) {
        $y += 6;
        $pdf->text(40, $y, 'PILOT & CAR', 11, true, '#A27718'); $y += 18;
        $row('Pilot', trim($p['name'] . '   ' . (show_pilot_phone() ? show_phone($p['phone']) : 'Call UniGo ' . show_phone(support_phone()))));
        $row('Car', trim($p['vehicle_type'] . ' ' . $p['vehicle_model'] . ' ' . $p['vehicle_color'] . '  ' . $p['vehicle_no']));
    }
    $y += 6;
    $pdf->text(40, $y, 'PAYMENT', 11, true, '#A27718'); $y += 18;
    if (is_cash($b)) $row('Pay in cash to Pilot', money($b['total_amount']));
    else $row('Amount paid', money($b['total_amount']) . ($b['payment_method'] ? '  (' . strtoupper($b['payment_method']) . ($b['payment_ref'] ? ' ' . $b['payment_ref'] : '') . ')' : '')
        . ((int) $b['adv_discount'] ? '  - advance offer saved ' . money($b['adv_discount']) : ''));

    // Rules box
    $y += 10;
    $boxTop = $y;
    $rules = array_merge(PASSENGER_RULES, [cancel_rule_text()]);
    $lines = 0; foreach ($rules as $r) $lines += (int) ceil(strlen($r) / 90);
    $pdf->rect(40, $boxTop, $W - 80, 30 + $lines * 13.5, '#FFF7E6', '#D4A23A');
    $y += 20;
    $pdf->text(54, $y, 'PASSENGER RULES - please read', 11, true, '#7A5A12'); $y += 16;
    foreach ($rules as $i => $r) $y = $pdf->para(54, $y, ($i + 1) . '. ' . $r, $W - 110, 9.5, $i < 3, '#111827', 1.4);

    $y = max($y + 24, 700);
    $land = hours_note(false);
    $pdf->text(40, $y, 'Help: ' . $land, 9, false, '#374151');
    $pdf->text(40, $y + 14, 'Email: ' . cfg('mail.from_email') . '   WhatsApp: ' . show_phone(whatsapp_number()), 9, false, '#374151');
    $pdf->text(40, $y + 28, 'Live tracking & booking: ' . track_link($b), 8, false, '#1D4ED8');
    $pdf->text(40, 815, 'By travelling you agree to the UniGo Terms & Conditions and passenger rules (' . url('terms.php') . ').', 7.5, false, '#6B7280');
    return $pdf->output();
}
