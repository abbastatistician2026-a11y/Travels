<?php
/*
 * Unicorn Travel & Tourism website — configuration.
 *
 * Copy this file to the folder ABOVE the UTT site's public_html and name it  utt-config.php
 *   e.g. /home/u123456789/domains/unicorntravelandtourism.com/utt-config.php
 * (or to inc/config.php, which the web can't open). NEVER put the real file on GitHub.
 */
return [
    'app_url'    => 'https://unicorntravelandtourism.com',   // no slash at the end
    'env'        => 'production',                            // 'local' only for laptop tests
    'app_secret' => 'CHANGE-ME-to-a-long-random-string-0123456789abcdef',

    // Can be the SAME database as UniGo — all UTT tables start with utt_
    'db' => [
        'driver' => 'mysql',
        'host'   => 'localhost',
        'name'   => 'u123456789_unigo',
        'user'   => 'u123456789_unigo',
        'pass'   => 'DATABASE-PASSWORD',
        'sqlite_path' => __DIR__ . '/../storage/utt.sqlite',
    ],

    // Fallback contact (used until you add contact cards in the admin)
    'owner' => [
        'name'  => 'Unicorn Travel & Tourism',
        'email' => 'Holidays@unicorntravelandtourism.com',
        'phone' => '919677740015',
    ],

    // Sending email (Hostinger mailbox). Enquiries are emailed to the addresses set in
    // Admin → Website (Holidays inbox / Visa inbox).
    'mail' => [
        'from_email' => 'Holidays@unicorntravelandtourism.com',
        'from_name'  => 'Unicorn Travel & Tourism',
        'smtp_host'  => 'smtp.hostinger.com',
        'smtp_port'  => 465,
        'smtp_user'  => 'Holidays@unicorntravelandtourism.com',
        'smtp_pass'  => 'MAILBOX-PASSWORD',
    ],

    // Biggest upload allowed in the admin (MB). Large videos: upload with File Manager instead.
    'max_upload_mb' => 8,
];
