<?php
/* Email (Hostinger SMTP) and WhatsApp link helpers — same code as UniGo. */

function wa_link(string $phone, string $text = ''): string {
    return 'https://wa.me/' . preg_replace('/\D/', '', $phone) . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function email_layout(string $title, string $inner): string {
    return '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;border:1px solid #eee;border-radius:12px;overflow:hidden">'
        . '<div style="background:#0A1128;color:#F6D47A;padding:16px 20px;font-size:18px;font-weight:bold;letter-spacing:.5px">UNICORN <span style="color:#fcbf49">TRAVEL &amp; TOURISM</span></div>'
        . '<div style="padding:20px;color:#111"><h2 style="margin:0 0 12px;color:#14213D;font-size:18px">' . e($title) . '</h2>' . $inner . '</div>'
        . '<div style="background:#FBF8F1;padding:12px 20px;font-size:12px;color:#6B7280">Unicorn Travel &amp; Tourism · Lalpet, Tamil Nadu</div></div>';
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
function send_email(string $to, string $subject, string $html): array {
    if (is_local()) {
        @file_put_contents(ROOT . '/storage/mail.log', "[" . now() . "] To: $to\nSubject: $subject\n" . strip_tags(str_replace(['</tr>', '<br>', '<br />'], "\n", $html)) . "\n\n", FILE_APPEND);
        return [true, ''];
    }
    $from = (string) cfg('mail.from_email');
    $name = (string) cfg('mail.from_name', 'Unicorn Travel & Tourism');
    $encSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        'From: =?UTF-8?B?' . base64_encode($name) . "?= <$from>",
        'Reply-To: ' . cfg('owner.email', $from),
        'Date: ' . date('r'),
        'Message-ID: <' . rand_token(8) . '@' . (substr(strrchr($from, '@'), 1) ?: 'unigo') . '>',
    ];
    $body = chunk_split(base64_encode($html));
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

