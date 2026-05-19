<?php

use Dedoc\Scramble\Http\Middleware\RestrictedDocsAccess;

return [
    'api_path' => 'api',

    'api_domain' => null,

    'export_path' => 'docs/openapi.json',

    'info' => [
        'version' => env('API_VERSION', '1.0.0'),
        'description' => 'Notification Service — массовая асинхронная отправка SMS/Email с приоритетами, idempotency и отслеживанием статусов доставки.',
    ],

    'ui' => [
        'title' => 'Notification Service API',
        'theme' => 'light',
        'hide_try_it' => false,
        'logo' => '',
        'try_it_credentials_policy' => 'include',
        'layout' => 'responsive',
    ],

    'servers' => null,

    'middleware' => [
        'web',
        RestrictedDocsAccess::class,
    ],

    'extensions' => [],
];
