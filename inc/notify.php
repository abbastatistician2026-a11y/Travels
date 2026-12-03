<?php
/*
 * Notifications.
 *  - Email: sent automatically through your Hostinger mailbox (SMTP, free).
 *  - WhatsApp: sent automatically through the WhatsApp Cloud API when it is
 *    enabled in config; otherwise queued in the "Messages" admin page, where the
 *    owner sends each one with a single tap (free).
 * Every message is stored in the `outbox` table so nothing is lost.
 */

function wa_link(?string $phone, string $text = ''): string {
    $phone = (string) $phone;
    return 'https://wa.me/' . preg_replace('/\D/', '', $phone) . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

/** Queue + (try to) send a WhatsApp message. */
function notify_whatsapp(?int $bookingId, ?string $phone, string $label, string $text, string $ref = ''): void {
    if ((string) $phone === '') return;
    $id = insert('outbox', [
        'booking_id' => $bookingId, 'channel' => 'whatsapp', 'recipient' => $phone,
        'recipient_label' => $label, 'body' => $text, 'status' => 'pending', 'created_at' => now(),
    ]);
    if (cfg('whatsapp.enabled')) {
        [$ok, $err] = wa_api_template($phone, (string) cfg('whatsapp.template'), [$ref ?: 'UniGo', wa_param($text)]);
        update('outbox', $id, $ok ? ['status' => 'sent', 'sent_at' => now()] : ['status' => 'failed', 'error' => mb_substr($err, 0, 250)]);
    } elseif (is_local()) {
        @file_put_contents(ROOT . '/storage/whatsapp.log', "[" . now() . "] to $phone ($label)\n$text\n\n", FILE_APPEND);
    }
}

/** Template parameters may not contain newlines/tabs or 4+ spaces. */
function wa_param(string $s): string {
    $s = preg_replace('/\s*\n+\s*/', ' • ', trim($s));
    return mb_substr(preg_replace('/\s{4,}/', '   ', $s), 0, 1000);
}

/** Send a WhatsApp template message via Meta's Cloud API. Returns [ok, error]. */
function wa_api_template(string $phone, string $template, array $params, ?array $buttonParam = null): array {
    $payload = [
        'messaging_product' => 'whatsapp',
        'to' => $phone,
        'type' => 'template',
        'template' => [
            'name' => $template,
            'language' => ['code' => cfg('whatsapp.template_lang', 'en')],
            'components' => [[
                'type' => 'body',
                'parameters' => array_map(fn($p) => ['type' => 'text', 'text' => (string) $p], $params),
            ]],
        ],
    ];
    if ($buttonParam) $payload['template']['components'][] = $buttonParam;
    $endpoint = sprintf('https://graph.facebook.com/%s/%s/messages', cfg('whatsapp.api_version', 'v21.0'), cfg('whatsapp.phone_number_id'));
    [$code, $body] = http_json('POST', $endpoint, $payload, ['Authorization: Bearer ' . cfg('whatsapp.access_token')]);
    return $code >= 200 && $code < 300 ? [true, ''] : [false, "HTTP $code " . $body];
}

/** Minimal JSON HTTP client (cURL). Returns [status, body]. */
function http_json(string $method, string $url, ?array $data = null, array $headers = [], ?string $basicAuth = null): array {
    $ch = curl_init($url);
    $h = array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => $h,
    ]);
    if ($data !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    if ($basicAuth) curl_setopt($ch, CURLOPT_USERPWD, $basicAuth);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($body === false) $body = curl_error($ch);
    curl_close($ch);
    return [$code, (string) $body];
}

/* ---------------- Email ---------------- */

function notify_email(?int $bookingId, string $to, string $label, string $subject, string $html, array $attach = []): void {
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) return;
    $id = insert('outbox', [
        'booking_id' => $bookingId, 'channel' => 'email', 'recipient' => $to, 'recipient_label' => $label,
        'subject' => $subject, 'body' => $html, 'status' => 'pending', 'created_at' => now(),
    ]);
    [$ok, $err] = send_email($to, $subject, $html, $attach);
    update('outbox', $id, $ok ? ['status' => 'sent', 'sent_at' => now()] : ['status' => 'failed', 'error' => mb_substr($err, 0, 250)]);
}

function email_layout(string $title, string $inner): string {
    return '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;border:1px solid #eee;border-radius:12px;overflow:hidden">'
        . '<div style="background:#14213D;color:#F6D47A;padding:16px 20px;font-size:20px;font-weight:bold">Uni<span style="color:#fff">Go</span></div>'
        . '<div style="padding:20px;color:#111"><h2 style="margin:0 0 12px;color:#14213D;font-size:18px">' . e($title) . '</h2>' . $inner . '</div>'
        . '<div style="background:#FBF8F1;padding:12px 20px;font-size:12px;color:#6B7280">UniGo by Unicorn Travel &amp; Tourism</div></div>';
}
function email_table(array $rows): string {
    $h = '<table style="width:100%;border-collapse:collapse;font-size:14px">';
    foreach ($rows as $k => $v) {
        $h .= '<tr><td style="padding:6px 8px;border-bottom:1px solid #eee;color:#6B7280;width:40%">' . e($k) . '</td>'
            . '<td style="padding:6px 8px;border-bottom:1px solid #eee"><b>' . nl2br(e($v)) . '</b></td></tr>';
    }
    return $h . '</table>';
}

/** Send one email. SMTP if configured, PHP mail() otherwise, file log when local. */
/** $attach = ['file-name.pdf' => bytes, ...] */
function send_email(string $to, string $subject, string $html, array $attach = []): array {
    if (is_local()) {
        foreach ($attach as $fn => $bytes) @file_put_contents(ROOT . '/storage/' . basename($fn), $bytes);
        @file_put_contents(ROOT . '/storage/mail.log', "[" . now() . "] To: $to\nSubject: $subject\n" . ($attach ? 'Attached: ' . implode(', ', array_keys($attach)) . "\n" : '') . strip_tags(str_replace(['</tr>', '<br>', '<br />'], "\n", $html)) . "\n\n", FILE_APPEND);
        return [true, ''];
    }
    $from = (string) cfg('mail.from_email');
    $name = (string) cfg('mail.from_name', 'UniGo');
    $encSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers = [
        'MIME-Version: 1.0',
        'From: =?UTF-8?B?' . base64_encode($name) . "?= <$from>",
        'Reply-To: ' . cfg('owner.email', $from),
        'Date: ' . date('r'),
        'Message-ID: <' . rand_token(8) . '@' . (substr(strrchr($from, '@'), 1) ?: 'unigo') . '>',
    ];
    if ($attach) {
        $bnd = 'ug_' . rand_token(12);
        $headers[] = "Content-Type: multipart/mixed; boundary=\"$bnd\"";
        $body = "--$bnd\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html));
        foreach ($attach as $fn => $bytes) {
            $fn = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $fn);
            $type = str_ends_with($fn, '.pdf') ? 'application/pdf' : 'application/octet-stream';
            $body .= "--$bnd\r\nContent-Type: $type; name=\"$fn\"\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"$fn\"\r\n\r\n" . chunk_split(base64_encode($bytes));
        }
        $body .= "--$bnd--\r\n";
    } else {
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        $headers[] = 'Content-Transfer-Encoding: base64';
        $body = chunk_split(base64_encode($html));
    }
    if (!cfg('mail.smtp_host')) {
        $ok = mail($to, $encSubject, $body, implode("\r\n", $headers));
        return [$ok, $ok ? '' : 'mail() failed'];
    }
    return smtp_send($to, "Subject: $encSubject\r\nTo: <$to>\r\n" . implode("\r\n", $headers) . "\r\n\r\n" . $body);
}

/** Small SMTP client (implicit TLS on 465 or STARTTLS on 587) with AUTH LOGIN. */
function smtp_send(string $to, string $data): array {
    $host = (string) cfg('mail.smtp_host');
    $port = (int) cfg('mail.smtp_port', 465);
    $remote = ($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) return [false, "connect: $errstr"];
    stream_set_timeout($fp, 15);
    $read = function () use ($fp) {
        $out = '';
        while (($line = fgets($fp, 515)) !== false) { $out .= $line; if (isset($line[3]) && $line[3] === ' ') break; }
        return $out;
    };
    $cmd = function (string $c, array $expect) use ($fp, $read) {
        if ($c !== '') fwrite($fp, $c . "\r\n");
        $r = $read();
        if (!in_array((int) substr($r, 0, 3), $expect, true)) throw new RuntimeException(trim($r));
        return $r;
    };
    try {
        $cmd('', [220]);
        $ehlo = 'EHLO ' . (parse_url((string) cfg('app_url'), PHP_URL_HOST) ?: 'localhost');
        $cmd($ehlo, [250]);
        if ($port === 587) {
            $cmd('STARTTLS', [220]);
            stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $cmd($ehlo, [250]);
        }
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode((string) cfg('mail.smtp_user')), [334]);
        $cmd(base64_encode((string) cfg('mail.smtp_pass')), [235]);
        $cmd('MAIL FROM:<' . cfg('mail.from_email') . '>', [250]);
        $cmd("RCPT TO:<$to>", [250, 251]);
        $cmd('DATA', [354]);
        $cmd(preg_replace('/^\./m', '..', $data) . "\r\n.", [250]);
        $cmd('QUIT', [221]);
        fclose($fp);
        return [true, ''];
    } catch (Throwable $ex) {
        fclose($fp);
        return [false, 'smtp: ' . $ex->getMessage()];
    }
}
