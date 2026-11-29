<?php
/*
 * UniGo configuration.
 *
 * Copy this file to ONE of these places and fill it in:
 *   1. (recommended) the folder ABOVE public_html, named  unigo-config.php
 *      e.g. /home/u123456789/domains/unigo.in/unigo-config.php
 *      -> it can never be downloaded from the web.
 *   2. inc/config.php  (blocked from the web by inc/.htaccess)
 *
 * NEVER commit the real file to GitHub. It holds passwords and API keys.
 */
return [
    // Full public address of the site, no trailing slash.
    'app_url' => 'https://unigo.in',

    // 'production' on Hostinger. 'local' only for testing on your own computer:
    // it shows OTPs on screen and writes messages to storage/ instead of sending them.
    'env' => 'production',

    // Long random text (at least 40 characters). Used to sign secrets.
    'app_secret' => 'CHANGE-ME-to-a-long-random-string-0123456789abcdef',

    'db' => [
        'driver' => 'mysql',            // 'mysql' on Hostinger, 'sqlite' for local tests
        'host'   => 'localhost',
        'name'   => 'u123456789_unigo',
        'user'   => 'u123456789_unigo',
        'pass'   => 'DATABASE-PASSWORD',
        'sqlite_path' => __DIR__ . '/../storage/unigo.sqlite',
    ],

    // The owner / main head. Gets an email for every booking event.
    'owner' => [
        'name'  => 'UniGo Owner',
        'email' => 'owner@example.com',
        'phone' => '919999999999',      // country code + number, no +
    ],

    // Email (free with Hostinger email hosting).
    'mail' => [
        'from_email' => 'bookings@unigo.in',
        'from_name'  => 'UniGo',
        'smtp_host'  => 'smtp.hostinger.com',
        'smtp_port'  => 465,             // 465 = SSL
        'smtp_user'  => 'bookings@unigo.in',
        'smtp_pass'  => 'MAILBOX-PASSWORD',
    ],

    // WhatsApp Cloud API (Meta). Leave enabled=false to use free one-tap
    // WhatsApp buttons in the admin "Messages" page instead.
    'whatsapp' => [
        'enabled'         => false,
        'phone_number_id' => '',
        'access_token'    => '',
        'api_version'     => 'v21.0',
        'template'        => 'unigo_update',  // utility template: "UniGo booking {{1}}: {{2}}"
        'template_lang'   => 'en',
        'otp_template'    => 'unigo_otp',     // authentication template
    ],

    // How login OTPs are delivered:
    //  'email'    free — sent to the email saved on the account (good start for Pilots)
    //  'whatsapp' WhatsApp Cloud API authentication template (a few paise per OTP)
    //  'msg91'    SMS via MSG91 (needs DLT registration; paid per SMS)
    //  'dev'      shows the code on screen — ONLY for local testing, refused in production
    'otp' => ['provider' => 'email'],
    'msg91' => ['authkey' => '', 'template_id' => ''],

    // Online payment. Razorpay: card/UPI/netbanking with automatic confirmation.
    'razorpay' => [
        'enabled'        => false,
        'key_id'         => '',
        'key_secret'     => '',
        'webhook_secret' => '',
    ],
    // Direct UPI (zero fees). Customer pays to this UPI ID and enters the
    // transaction ID (UTR); the owner verifies it in the admin panel.
    'upi' => ['enabled' => true, 'vpa' => 'yourname@okaxis', 'payee' => 'UniGo'],

    // Cancellation refund tiers: [hours before pickup, refund %], checked top-down.
    'cancellation' => [
        [48, 100],   // 2 days or more before pickup -> full refund
        [24, 50],    // 24–48 hours before -> 50%
        [0, 0],      // last 24 hours / no-show -> no refund
    ],

    // Launch offer: random reward coupon after every completed ride until this date.
    'promo' => ['ride_reward_until' => '2027-01-31'],

    // Coupon given to customers who booked their flight with UTT.
    'utt_coupon' => ['kind' => 'percent', 'value' => 10, 'max_discount' => 200, 'valid_days' => 60],
    'utt_url' => 'https://unicorntravelandtourism.com/',

    // Airports customers can choose for drop / pickup.
    'airports' => [
        'MAA' => 'Chennai (MAA)',
        'TRZ' => 'Tiruchirappalli (TRZ)',
        'PNY' => 'Puducherry (PNY)',
        'IXM' => 'Madurai (IXM)',
        'CJB' => 'Coimbatore (CJB)',
        'BLR' => 'Bengaluru (BLR)',
    ],

    // Default UniGo commission % added on top of the Pilot fare for new routes
    // (change per route in Admin → Routes & fares, with the profit calculator).
    'default_commission' => 10,

    // Seats used to price a full cab when a route has no full-cab fare.
    'seats_per_cab' => 4,
];
