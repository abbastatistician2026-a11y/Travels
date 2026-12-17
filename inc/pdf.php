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
    public function line(float $x1, float $y1, float $x2, float $y2, string $color = '#CBD5E1', float $w = 1, bool $dash = false): void {
        $this->ops[] = sprintf('%s RG %.2F w %s %.2F %.2F m %.2F %.2F l S [] 0 d', self::rgb($color), $w, $dash ? '[4 3] 0 d' : '', $x1, self::H - $y1, $x2, self::H - $y2);
    }
    /** Filled circle (4 Bézier curves). */
    public function circle(float $cx, float $cy, float $r, string $fill): void {
        $k = 0.5523 * $r; $y = self::H - $cy;
        $this->ops[] = sprintf('%s rg %.2F %.2F m %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F %.2F %.2F %.2F %.2F c f',
            self::rgb($fill), $cx + $r, $y, $cx + $r, $y + $k, $cx + $k, $y + $r, $cx, $y + $r, $cx - $k, $y + $r, $cx - $r, $y + $k, $cx - $r, $y,
            $cx - $r, $y - $k, $cx - $k, $y - $r, $cx, $y - $r, $cx + $k, $y - $r, $cx + $r, $y - $k, $cx + $r, $y);
    }
    /** Approximate width of a Helvetica string (for centring / right-aligning). */
    public static function width(string $s, float $size, bool $bold = false): float { return mb_strlen($s) * $size * ($bold ? 0.56 : 0.5); }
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
    return 'Cancellation: free until a Pilot accepts or within ' . FREE_CANCEL_MINUTES . ' min of booking; 24+ hrs before pickup 100% refund, 6-24 hrs 75%, 2-6 hrs 50%, under 2 hrs / no-show none. If the Pilot or UniGo cancels: 100%.';
}

/** Build the e-ticket PDF for a paid / completed booking (boarding-pass style, one page, built-in fonts — a few KB). */
function ticket_pdf(array $b): string {
    $c = customer_of($b); $p = pilot_of($b);
    $pdf = new TinyPdf();
    $W = TinyPdf::W; $L = 36; $R = $W - 36; $navy = '#14213D'; $gold = '#D4A23A'; $grey = '#64748B';
    // Header band
    $pdf->rect(0, 0, $W, 96, $navy);
    $pdf->rect(0, 96, $W, 4, $gold);
    $pdf->text($L, 50, 'UniGo', 30, true, '#F6D47A');
    $pdf->text($L, 72, 'by Unicorn Travel & Tourism  -  Share the ride. Arrive in comfort.', 9, false, '#CBD5E1');
    $pdf->text($R - TinyPdf::width('E-TICKET', 11, true), 40, 'E-TICKET', 11, true, '#CBD5E1');
    $pdf->text($R - TinyPdf::width($b['ref'], 22, true), 66, $b['ref'], 22, true, '#FFFFFF');

    // Status pill + issued
    $done = $b['status'] === 'completed';
    $pdf->rect($L, 116, 150, 24, $done ? '#475569' : '#16A34A');
    $pdf->text($L + 12, 132, $done ? 'TRIP COMPLETED' : 'TRAVEL CONFIRMED', 10.5, true, '#FFFFFF');
    $pdf->text($R - 170, 132, 'Issued ' . date('d M Y, g:i A'), 9, false, $grey);

    // Route card
    $top = 154;
    $pdf->rect($L, $top, $R - $L, 118, '#F8FAFC', '#E2E8F0');
    $pdf->text($L + 18, $top + 22, 'FROM', 8, true, $grey);
    $pdf->text($R - 18 - TinyPdf::width('TO', 8, true), $top + 22, 'TO', 8, true, $grey);
    $from = mb_strimwidth($b['from_place'], 0, 22, '..'); $to = mb_strimwidth($b['to_place'], 0, 22, '..');
    $pdf->text($L + 18, $top + 48, $from, 20, true, $navy);
    $pdf->text($R - 18 - TinyPdf::width($to, 20, true), $top + 48, $to, 20, true, $navy);
    $mid = ($L + $R) / 2;
    $pdf->line($mid - 60, $top + 42, $mid + 60, $top + 42, $gold, 1.4, true);
    $pdf->circle($mid - 62, $top + 42, 3.5, $gold); $pdf->circle($mid + 62, $top + 42, 3.5, $gold);
    $pdf->text($mid - TinyPdf::width(TRIP_TYPES[$b['trip_type']] ?? '', 8.5, true) / 2, $top + 34, strtoupper(TRIP_TYPES[$b['trip_type']] ?? ''), 8.5, true, '#A27718');
    // date · time · seats · amount
    $cells = [
        ['DATE', date('D, d M Y', strtotime($b['travel_date']))],
        ['PICKUP TIME', '~' . date('g:i A', strtotime($b['travel_time']))],
        [$b['trip_type'] === 'full' ? 'PASSENGERS' : 'SEATS', (string) $b['seats']],
        [is_cash($b) ? 'PAY PILOT (CASH)' : 'PAID', money($b['total_amount'])],
    ];
    $cw = ($R - $L - 36) / 4;
    foreach ($cells as $i => [$k, $v]) {
        $x = $L + 18 + $i * $cw;
        if ($i) $pdf->line($x - 8, $top + 70, $x - 8, $top + 104, '#E2E8F0');
        $pdf->text($x, $top + 80, $k, 7.5, true, $grey);
        $pdf->text($x, $top + 98, $v, 12, true, $i === 3 ? '#15803D' : '#0F172A');
    }
    $pdf->text($L + 18, $top + 112, 'Share taxi times may vary - mostly EARLIER. Please be ready 15 minutes early.', 7.5, false, $grey);

    // Tear line
    $y = $top + 136;
    $pdf->circle($L - 2, $y, 7, '#FFFFFF');
    $pdf->line($L + 10, $y, $R - 10, $y, '#CBD5E1', 1, true);

    // Two columns: where · who
    $y += 22;
    $colW = ($R - $L - 24) / 2; $xr = $L + $colW + 24;
    $kv = function (float $x, float &$yy, string $k, string $v, float $w) use ($pdf, $grey) {
        $pdf->text($x, $yy, strtoupper($k), 7.5, true, $grey); $yy += 13;
        $yy = $pdf->para($x, $yy, $v !== '' ? $v : '-', $w, 10, true, '#0F172A', 1.3) + 6;
    };
    $yl = $y; $yr = $y;
    $pdf->text($L, $yl, 'PICKUP & DROP', 10, true, '#A27718'); $yl += 18;
    $kv($L, $yl, 'Pickup point', (string) $b['pickup_address'], $colW);
    if ($b['drop_address']) $kv($L, $yl, 'Drop point', (string) $b['drop_address'], $colW);
    if ($fl = flight_line($b)) $kv($L, $yl, 'Flight', $fl, $colW);
    $pdf->text($xr, $yr, 'PASSENGER', 10, true, '#A27718'); $yr += 18;
    $kv($xr, $yr, 'Name', (string) $c['name'], $colW);
    $kv($xr, $yr, 'Mobile', show_phone($c['phone']), $colW);
    if ($p) {
        $yr += 4; $pdf->text($xr, $yr, 'PILOT & CAR', 10, true, '#A27718'); $yr += 18;
        $kv($xr, $yr, 'Pilot', trim($p['name'] . '  ' . (show_pilot_phone() ? show_phone($p['phone']) : '(call UniGo ' . show_phone(support_phone()) . ')')), $colW);
        $kv($xr, $yr, 'Car', trim($p['vehicle_type'] . ' ' . $p['vehicle_model'] . ' ' . $p['vehicle_color']), $colW);
        $pdf->rect($xr, $yr - 2, 130, 22, '#FEF3C7', $gold);
        $pdf->text($xr + 10, $yr + 13, (string) $p['vehicle_no'], 11, true, '#0F172A'); $yr += 30;
    }
    // Payment line (always plain words: "UPI", "Cash to Pilot"…)
    $yl += 4; $pdf->text($L, $yl, 'PAYMENT', 10, true, '#A27718'); $yl += 18;
    $kv($L, $yl, 'Method', pay_method_label($b) . ((int) $b['adv_discount'] ? '  (advance offer saved ' . money($b['adv_discount']) . ')' : ''), $colW);
    if (!is_cash($b) && $b['payment_method'] === 'upi' && $b['payment_ref'] && $b['payment_ref'] !== 'manual') $kv($L, $yl, 'UPI reference', (string) $b['payment_ref'], $colW);

    // Rules box
    $y = max($yl, $yr) + 10;
    $rules = array_merge(PASSENGER_RULES, [cancel_rule_text()]);
    $max = (int) floor(($R - $L - 24) / (8.6 * 0.5)); $lines = 0;
    foreach ($rules as $i => $r) $lines += substr_count(wordwrap(($i + 1) . '. ' . $r, $max, "\n", true), "\n") + 1;
    $pdf->rect($L, $y, $R - $L, 30 + $lines * 8.6 * 1.38, '#FFF7E6', $gold);
    $y += 18;
    $pdf->text($L + 12, $y, 'PASSENGER RULES - please read', 10, true, '#7A5A12'); $y += 15;
    foreach ($rules as $i => $r) $y = $pdf->para($L + 12, $y, ($i + 1) . '. ' . $r, $R - $L - 24, 8.6, $i < 3, '#111827', 1.38);

    // Footer
    $pdf->rect(0, 772, $W, 70, '#F1F5F9');
    $pdf->text($L, 790, 'Help: ' . hours_note(false), 8.5, false, '#334155');
    $pdf->text($L, 804, 'Call: ' . show_phone(support_phone()) . '   Email: ' . cfg('mail.from_email') . '   WhatsApp: ' . show_phone(whatsapp_number()), 8.5, false, '#334155');
    $pdf->text($L, 818, 'Live tracking: ' . track_link($b), 7.5, false, '#1D4ED8');
    $pdf->text($L, 832, 'By travelling you agree to the UniGo Terms & passenger rules (' . url('terms.php') . ').', 7, false, $grey);
    return $pdf->output();
}
