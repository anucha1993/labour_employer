<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    */

    // Admin system (admin.importer168.com) employer API. The key must equal PORTAL_API_KEY on the admin server.
    'admin' => [
        'url' => env('ADMIN_API_URL', 'https://admin.importer168.com'),
        'key' => env('ADMIN_API_KEY'),
        'timeout' => (int) env('ADMIN_API_TIMEOUT', 20),
    ],

];
