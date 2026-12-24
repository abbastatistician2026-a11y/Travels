<?php
/*
 * Owner-editable site content: settings (texts, toggles, ad) and contact cards.
 * Everything has a safe default, so the site works before anything is edited.
 */

function settings_all(bool $reload = false): array {
    static $cache = null;
    if ($cache !== null && !$reload) return $cache;
    try { $cache = array_column(rows('SELECT skey, svalue FROM settings'), 'svalue', 'skey'); }
    catch (Throwable $e) { $cache = []; }
    return $cache;
}
function setting(string $key, string $default = ''): string {
    $all = settings_all();
    return array_key_exists($key, $all) && $all[$key] !== '' ? $all[$key] : $default;
}
function setting_set(string $key, string $value): void {
    q('DELETE FROM settings WHERE skey = ?', [$key]);
    if ($value !== '') insert('settings', ['skey' => $key, 'svalue' => $value]);
}

/**
 * Editable bilingual text. Returns the attributes for the element:
 *  - not edited: data-i18n (built-in English + Tamil from i18n.js)
 *  - edited:     data-ta with the owner's Tamil (if any)
 * Use with etext() for the content.
 */
function eattr(string $key, string $i18nKey): string {
    if (setting($key . '_en') === '') return 'data-i18n="' . e($i18nKey) . '"';
    $ta = setting($key . '_ta');
    return $ta !== '' ? 'data-ta="' . e(text_html($ta, $key)) . '"' : '';
}
function etext(string $key, string $defaultHtml): string {
    $en = setting($key . '_en');
    return $en === '' ? $defaultHtml : text_html($en, $key);
}
/** Escape owner text; new lines become <br>. For titles, the 2nd line is shown in gold. */
function text_html(string $s, string $key = ''): string {
    $lines = array_map('e', preg_split('/\R/', trim($s)));
    if (str_contains($key, 'title') && count($lines) > 1) {
        return $lines[0] . '<br><span class="gold">' . implode(' ', array_slice($lines, 1)) . '</span>';
    }
    return implode('<br>', $lines);
}

/* ---------------- Contact cards ---------------- */

const CONTACT_KINDS = [
    'whatsapp' => 'WhatsApp', 'phone' => 'Phone', 'email' => 'Email', 'instagram' => 'Instagram',
    'facebook' => 'Facebook', 'youtube' => 'YouTube', 'x' => 'X (Twitter)', 'linkedin' => 'LinkedIn',
    'location' => 'Address / Map', 'website' => 'Website',
];

/** Tamil for the packages the site starts with. Once the owner rewords one, their words show as written. */
const PACKAGE_TA = [
    'Chidambaram Temple Circuit' => 'சிதம்பரம் கோயில் சுற்றுலா',
    'Nataraja Temple, Thillai Kali and Vaitheeswaran Koil.' => 'நடராஜர் கோயில், தில்லை காளி, வைத்தீஸ்வரன் கோயில்.',
    'Pichavaram Mangroves' => 'பிச்சாவரம் சதுப்புநிலக் காடு',
    'Boat ride through the mangrove forest and a beach evening.' => 'சதுப்புநிலக் காட்டில் படகு சவாரி, மாலை கடற்கரை.',
    'Pondicherry Getaway' => 'பாண்டிச்சேரி சுற்றுலா',
    'French Town, beaches and Auroville.' => 'ஃபிரெஞ்ச் டவுன், கடற்கரை, ஆரோவில்.',
    'Navagraha Temples' => 'நவக்கிரக கோயில்கள்',
    'All nine Navagraha shrines around Kumbakonam.' => 'கும்பகோணத்தைச் சுற்றியுள்ள ஒன்பது நவக்கிரக கோயில்களும்.',
    'Velankanni & Nagore' => 'வேளாங்கண்ணி & நாகூர்',
    'Velankanni Basilica and Nagore Dargah.' => 'வேளாங்கண்ணி பேராலயம், நாகூர் தர்கா.',
    'Kodaikanal / Ooty Hills' => 'கொடைக்கானல் / ஊட்டி மலை',
    'Cool hills, lakes and viewpoints.' => 'குளுகுளு மலை, ஏரிகள், வியூ பாயிண்ட்ஸ்.',
    'Half day' => 'அரை நாள்', '1 day' => '1 நாள்', '1–2 days' => '1–2 நாள்', '2 days' => '2 நாள்', '3 days' => '3 நாள்',
];
function ta_attr(?string $en): string { return isset(PACKAGE_TA[$en]) ? ' data-ta="' . e(PACKAGE_TA[$en]) . '"' : ''; }

/** Tamil for the usual contact labels; a label the owner words differently stays as written. */
const CONTACT_LABELS_TA = [
    'Call us' => 'எங்களை அழைக்க', 'Phone' => 'போன்', 'Email' => 'இமெயில்',
    'Landline (9 AM – 7 PM)' => 'லேண்ட்லைன் (காலை 9 – இரவு 7)', 'Address / Map' => 'முகவரி / மேப்',
];

function contacts(): array {
    try { $list = rows('SELECT * FROM contacts WHERE active = 1 ORDER BY sort, id'); }
    catch (Throwable $e) { $list = null; }
    if ($list === null || (!$list && setting('contacts_managed') === '')) {
        // Before the owner adds any: fall back to the config contact details.
        $list = [
            ['kind' => 'whatsapp', 'label' => 'WhatsApp', 'value' => (string) cfg('owner.phone')],
            ['kind' => 'phone', 'label' => 'Call us', 'value' => (string) cfg('owner.phone')],
            ['kind' => 'email', 'label' => 'Email', 'value' => (string) cfg('mail.from_email')],
        ];
    }
    return $list;
}
function whatsapp_number(): string {
    foreach (contacts() as $c) if ($c['kind'] === 'whatsapp') return preg_replace('/\D/', '', $c['value']);
    return (string) cfg('owner.phone');
}
function digits_intl(string $v): string {
    $d = preg_replace('/\D/', '', $v);
    if (strlen($d) === 11 && $d[0] === '0') $d = substr($d, 1);   // landline with leading 0
    return strlen($d) === 10 ? '91' . $d : $d;
}
function contact_href(array $c): string {
    $v = trim($c['value']);
    $social = ['instagram' => 'https://instagram.com/', 'facebook' => 'https://facebook.com/', 'youtube' => 'https://youtube.com/@',
               'x' => 'https://x.com/', 'linkedin' => 'https://linkedin.com/in/'];
    return match ($c['kind']) {
        'whatsapp' => 'https://wa.me/' . digits_intl($v),
        'phone' => 'tel:+' . digits_intl($v),
        'email' => 'mailto:' . $v,
        'location' => preg_match('#^https?://#', $v) ? $v : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($v),
        'website' => preg_match('#^https?://#', $v) ? $v : 'https://' . $v,
        default => preg_match('#^https?://#', $v) ? $v : ($social[$c['kind']] ?? 'https://') . ltrim($v, '@'),
    };
}
function contact_display(array $c): string {
    $v = trim($c['value']);
    if (in_array($c['kind'], ['whatsapp', 'phone'], true)) return show_phone(digits_intl($v));
    if (preg_match('#^https?://#', $v) && $c['kind'] !== 'location') {
        $path = trim((string) parse_url($v, PHP_URL_PATH), '/');
        return $path !== '' ? '@' . preg_replace('#^@#', '', explode('/', $path)[0]) : (string) parse_url($v, PHP_URL_HOST);
    }
    if ($c['kind'] === 'location' && preg_match('#^https?://#', $v)) return 'Open in Maps';
    return in_array($c['kind'], ['instagram', 'x', 'youtube'], true) ? '@' . ltrim($v, '@') : $v;
}
function contact_icon(string $kind): string {
    $p = [
        'whatsapp' => '<path d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3zm5.9 15.7c-.3-.2-1.9-1-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.8 8.8 0 0 1-4.4-3.8c-.3-.6.3-.5 1-1.7.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.7 3.7 0 0 0-1.1 2.7 6.4 6.4 0 0 0 1.3 3.4 14.6 14.6 0 0 0 5.6 5c2.1.9 2.9 1 4 .8a3.4 3.4 0 0 0 2.2-1.6 2.8 2.8 0 0 0 .2-1.6c0-.1-.3-.2-.6-.4z" fill="currentColor"/>',
        'phone' => '<path d="M10 4h4l2 6-3 2a15 15 0 0 0 7 7l2-3 6 2v4a3 3 0 0 1-3 3A21 21 0 0 1 7 7a3 3 0 0 1 3-3z" fill="currentColor"/>',
        'email' => '<rect x="4" y="7" width="24" height="18" rx="3" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M5 9l11 8 11-8" fill="none" stroke="currentColor" stroke-width="2.4"/>',
        'instagram' => '<rect x="5" y="5" width="22" height="22" rx="6.5" fill="none" stroke="currentColor" stroke-width="2.6"/><circle cx="16" cy="16" r="5.2" fill="none" stroke="currentColor" stroke-width="2.6"/><circle cx="22.6" cy="9.6" r="1.6" fill="currentColor"/>',
        'facebook' => '<path d="M18.5 28V17.5h3.5l.5-4h-4V11c0-1.2.4-2 2.1-2h2.1V5.4A28 28 0 0 0 19.6 5c-3 0-5.1 1.9-5.1 5.3v3.2H11v4h3.5V28z" fill="currentColor"/>',
        'youtube' => '<rect x="3" y="7" width="26" height="18" rx="5" fill="currentColor"/><path d="M13.5 11.5v9l7.5-4.5z" fill="#fff"/>',
        'x' => '<path d="M6 6h5.5l5 7 6-7H25l-7.2 8.5L26 26h-5.5l-5.4-7.5L8.6 26H6.2l7.7-9z" fill="currentColor"/>',
        'linkedin' => '<rect x="5" y="12" width="5" height="14" fill="currentColor"/><circle cx="7.5" cy="7.5" r="2.8" fill="currentColor"/><path d="M13 12h4.8v2c.8-1.4 2.4-2.4 4.6-2.4 3.6 0 4.6 2.3 4.6 5.6V26h-5v-7.7c0-1.8-.5-2.9-2-2.9-1.7 0-2 1.3-2 2.9V26h-5z" fill="currentColor"/>',
        'location' => '<path d="M16 3a9 9 0 0 0-9 9c0 7 9 17 9 17s9-10 9-17a9 9 0 0 0-9-9zm0 12.5a3.5 3.5 0 1 1 0-7 3.5 3.5 0 0 1 0 7z" fill="currentColor"/>',
        'website' => '<circle cx="16" cy="16" r="11.5" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M4.5 16h23M16 4.5c3.5 3.5 3.5 19.5 0 23M16 4.5c-3.5 3.5-3.5 19.5 0 23" fill="none" stroke="currentColor" stroke-width="2.2"/>',
    ][$kind] ?? '';
    return '<svg viewBox="0 0 32 32" aria-hidden="true">' . $p . '</svg>';
}
/** Contact cards grid ('cards') or compact list for the footer ('list'). */
function contact_cards(string $variant = 'cards'): string {
    $h = '<div class="contact-' . $variant . '">';
    foreach (contacts() as $c) {
        $ext = in_array($c['kind'], ['phone', 'email'], true) ? '' : ' target="_blank" rel="noopener"';
        $h .= '<a class="cc cc-' . e($c['kind']) . '" href="' . e(contact_href($c)) . '"' . $ext . '>'
            . '<span class="cc-ico">' . contact_icon($c['kind']) . '</span>'
            . '<span class="cc-txt"><strong' . (isset(CONTACT_LABELS_TA[$c['label']]) ? ' data-ta="' . e(CONTACT_LABELS_TA[$c['label']]) . '"' : '') . '>' . e($c['label'] ?: CONTACT_KINDS[$c['kind']] ?? '') . '</strong><small>' . e(contact_display($c)) . '</small></span></a>';
    }
    return $h . '</div>';
}
