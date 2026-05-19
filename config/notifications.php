<?php

return [
    'idempotency_ttl_seconds' => (int) env('NOTIFICATION_IDEMPOTENCY_TTL', 86400),

    'dead_letter_queue' => env('NOTIFICATION_DLQ', 'notifications-dead-letter'),

    'retry' => [
        'tries' => (int) env('NOTIFICATION_RETRY_TRIES', 5),
        'backoff' => [10, 30, 60, 120, 300],
    ],

    'providers' => [
        'sms' => [
            'driver' => env('SMS_PROVIDER', 'mock'),
            'failure_rate' => (float) env('SMS_FAILURE_RATE', 0.15),
            'permanent_failure_rate' => (float) env('SMS_PERMANENT_FAILURE_RATE', 0.05),
            'latency_ms' => (int) env('SMS_LATENCY_MS', 50),
        ],
        'email' => [
            'driver' => env('EMAIL_PROVIDER', 'mock'),
            'failure_rate' => (float) env('EMAIL_FAILURE_RATE', 0.12),
            'permanent_failure_rate' => (float) env('EMAIL_PERMANENT_FAILURE_RATE', 0.03),
            'latency_ms' => (int) env('EMAIL_LATENCY_MS', 30),
        ],
    ],
];
