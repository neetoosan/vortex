<?php
/* Copy to app/config.php on the server and fill in. Never commit config.php. */
return [
    'timezone' => 'Africa/Lagos',
    'debug'    => false,
    'db' => [
        'driver' => 'mysql',          // 'mysql' on Hostinger, 'sqlite' for testing on a laptop
        'host'   => '127.0.0.1',
        'port'   => 3306,
        'name'   => 'u000000000_vortexcrm',
        'user'   => 'u000000000_vortexcrm',
        'pass'   => 'CHANGE-ME',
        'path'   => __DIR__ . '/../storage/crm.sqlite',   // sqlite only
    ],
    // one-time code to create the owner login at /setup.php (only works while there are no logins)
    'setup_code' => 'CHANGE-ME',
    // websites allowed to send quote-form orders to /api/order.php
    'site_origins' => ['https://vortexwrap.org', 'https://www.vortexwrap.org'],
    // true only for local testing over plain http
    'insecure_cookies' => false,
];
