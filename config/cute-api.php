<?php

return [
    'enabled' => env('CUTE_API_ENABLED', false),
    'prefix' => 'api',
    'tabs' => [
        'dashboard' => ['title' => 'Dashboard', 'match' => ['admin', 'dashboard']],
        'web' => ['title' => 'Web', 'match' => ['web', 'frontend']],
        'customer' => ['title' => 'Customer', 'match' => ['customer', 'customers']],
        'driver' => ['title' => 'Driver', 'match' => ['driver', 'drivers']],
        'general' => ['title' => 'General', 'match' => []],
    ],
    // Header descriptions only. Never put tokens here.
    'headers' => ['Accept' => 'application/json'],
    'contracts' => [
        // 'customer.auth.login' => [
        //     'title' => 'Customer login', 'group' => 'Authentication',
        //     'tabs' => ['customer', 'web'],
        //     'headers' => ['X-Locale' => 'optional|string'],
        //     'request.phone' => 'required|string',
        //     'response.token' => 'string',
        //     'note' => 'Pass the country code with the phone number.',
        // ],
    ],
];
