<?php
/*
 * "Sign in with Google" for the mobile apps.
 * The app sends the Google ID token; we check Google's signature (RS256, Google's public certificates),
 * the issuer, the audience (our OAuth Web client ID, set in Admin → Site settings → App login) and the expiry.
 * Nothing is trusted from the app itself.
 */

/** OAuth client IDs whose tokens we accept (the Web client ID that the apps use as "server client ID"). */
function google_client_ids(): array {
    $ids = preg_split('/[\s,]+/', setting('google_client_ids', (string) cfg('google.client_ids', '')));
    return array_values(array_filter(array_map('trim', $ids), fn($x) => str_ends_with($x, '.apps.googleusercontent.com')));
}

/** Google's current signing certificates (kid => PEM), cached for as long as Google allows. */
function google_certs(bool $fresh = false): array {
    $f = ROOT . '/storage/google-certs.json';
    $c = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    if (!$fresh && is_array($c) && ($c['exp'] ?? 0) > time() && !empty($c['keys'])) return $c['keys'];
    [$code, $body, $headers] = google_http('https://www.googleapis.com/oauth2/v1/certs');
    $keys = $code === 200 ? json_decode($body, true) : null;
    if (!is_array($keys) || !$keys) return is_array($c) ? ($c['keys'] ?? []) : [];
    $age = preg_match('/max-age=(\d+)/i', $headers, $m) ? min((int) $m[1], 86400) : 3600;
    @file_put_contents($f, json_encode(['exp' => time() + $age, 'keys' => $keys]), LOCK_EX);
    return $keys;
}

function google_http(string $url): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_HEADER => true]);
    $raw = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hs = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [$code, substr($raw, $hs), substr($raw, 0, $hs)];
}

function b64url_decode(string $s): string { return (string) base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4)); }

/**
 * Verify a Google ID token.
 * @return array [claims|null, error]  claims has sub, email, name, picture (email is verified)
 */
function google_verify_id_token(string $jwt): array {
    $aud = google_client_ids();
    if (!$aud) return [null, 'Google login is not set up yet. Please use the email code.'];
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) return [null, 'Invalid Google token.'];
    [$h64, $p64, $s64] = $parts;
    $head = json_decode(b64url_decode($h64), true);
    $claims = json_decode(b64url_decode($p64), true);
    if (!is_array($head) || !is_array($claims) || ($head['alg'] ?? '') !== 'RS256') return [null, 'Invalid Google token.'];
    $kid = (string) ($head['kid'] ?? '');
    $certs = google_certs();
    if (!isset($certs[$kid])) $certs = google_certs(true);   // Google rotated its keys
    if (!isset($certs[$kid])) return [null, 'Could not check the Google login. Please try again.'];
    $ok = openssl_verify("$h64.$p64", b64url_decode($s64), $certs[$kid], OPENSSL_ALGO_SHA256);
    if ($ok !== 1) return [null, 'Invalid Google token.'];
    $now = time();
    if (!in_array($claims['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)) return [null, 'Invalid Google token.'];
    if (!in_array($claims['aud'] ?? '', $aud, true)) return [null, 'This Google login is for a different app.'];
    if (($claims['exp'] ?? 0) < $now - 60 || ($claims['iat'] ?? 0) > $now + 300) return [null, 'The Google login expired. Please try again.'];
    $email = strtolower((string) ($claims['email'] ?? ''));
    if ($email === '' || !($claims['email_verified'] ?? false) || ($claims['email_verified'] === 'false')) return [null, 'Your Google email is not verified.'];
    return [['sub' => (string) $claims['sub'], 'email' => $email, 'name' => (string) ($claims['name'] ?? ''), 'picture' => (string) ($claims['picture'] ?? '')], ''];
}
