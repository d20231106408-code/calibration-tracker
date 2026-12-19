<?php
/**
 * Application configuration.
 *
 * Default values match a fresh XAMPP / Laragon install
 * (MySQL user "root" with an empty password on 127.0.0.1:3306).
 */
return [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'calibration_tracker',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],

    'app' => [
        'name'     => 'CalTrack',
        'subtitle' => 'Laboratory Equipment Calibration Tracking System',
        'timezone' => 'Asia/Kuala_Lumpur',

        // true  -> clean URLs like /my-records (needs Apache mod_rewrite + .htaccess;
        //          enabled by default in XAMPP and Laragon)
        // false -> URLs like /index.php/my-records (works without mod_rewrite)
        'pretty_urls' => true,

        // Show detailed error messages. Keep false outside of development.
        'debug' => false,
    ],
];
