<?php

return [

    'paths' => ['api/*', 'storage/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        env('FRONTEND_URL', '*'),
        env('WEBSITE_URL', '*'),
        'https://kepompong.itoktoni.com',
        'http://localhost:5173',
        'https://backend.test',
        'capacitor://localhost', // WebView Capacitor (Android/iOS lama)
        'https://localhost', // WebView Capacitor (Android baru) + Flutter web
        'http://localhost',
    ],

    'allowed_origins_patterns' => [
        '#^http://localhost(:\d+)?$#', // Matches http://localhost, http://localhost:3000, http://localhost:5173, etc.
        '#^https://localhost(:\d+)?$#', // WebView Capacitor + flutter run web
        '#^http://127\.0\.0\.1(:\d+)?$#', // Matches http://127.0.0.1 and all its ports
        '#^https://127\.0\.0\.1(:\d+)?$#',
        '#^capacitor://.*$#', // Skema custom Capacitor
    ],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];
