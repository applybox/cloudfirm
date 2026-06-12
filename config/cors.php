<?php
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => [
        'https://app.cloudfirm.co.uk',
        'https://cyclinglogistics.cloudfirm.co.uk',
        'http://localhost:3000',
    ],
    'allowed_origins_patterns' => ['#^https://.*\.cloudfirm\.co\.uk0'],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,
];
