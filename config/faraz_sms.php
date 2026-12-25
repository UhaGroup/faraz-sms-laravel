<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Base URL & Authentication
    |--------------------------------------------------------------------------
    */
    'base_url' => env('FARAZ_SMS_BASE_URL', 'https://api.iranpayamak.com'),
    'api_key' => env('FARAZ_SMS_API_KEY', ''),
    'bearer_token' => env('FARAZ_SMS_BEARER_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Default Sending Options
    |--------------------------------------------------------------------------
    */
    'line_number' => env('FARAZ_SMS_LINE_NUMBER', ''),
    'number_format' => env('FARAZ_SMS_NUMBER_FORMAT', 'english'), // english | persian
    'timeout' => (int) env('FARAZ_SMS_TIMEOUT', 15),
    'retry_times' => (int) env('FARAZ_SMS_RETRY_TIMES', 2),
    'retry_sleep_ms' => (int) env('FARAZ_SMS_RETRY_SLEEP_MS', 300),

    /*
    |--------------------------------------------------------------------------
    | Patterns Registry (Accessible by pattern_id)
    |--------------------------------------------------------------------------
    |
    | Each key acts as the pattern_id used in SMS::otp() and SMS::pattern().
    | - code: Pattern UID from FarazSMS panel
    | - otp_variable: Variable name used by SMS::otp() (default: "code")
    | - line_number: Optional override line number for this pattern
    | - number_format: Optional override (english | persian)
    |
    */
    'default_pattern' => env('FARAZ_SMS_DEFAULT_PATTERN', 'default'),

    'patterns' => [
        'default' => [
            'code' => env('FARAZ_SMS_PATTERN_DEFAULT', ''),
            'otp_variable' => 'code',
            'line_number' => null,
            'number_format' => null,
        ],
        'login_otp' => [
            'code' => env('FARAZ_SMS_PATTERN_LOGIN_OTP', ''),
            'otp_variable' => 'verification-code',
            'line_number' => null,
            'number_format' => 'english',
        ],
        'order_confirm' => [
            'code' => env('FARAZ_SMS_PATTERN_ORDER_CONFIRM', ''),
            'otp_variable' => 'code',
            'line_number' => null,
            'number_format' => 'persian',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue Configuration
    |--------------------------------------------------------------------------
    */
    'queue' => [
        'enabled' => (bool) env('FARAZ_SMS_QUEUE_ENABLED', false),
        'connection' => env('FARAZ_SMS_QUEUE_CONNECTION'),
        'name' => env('FARAZ_SMS_QUEUE_NAME', 'default'),
        'tries' => (int) env('FARAZ_SMS_QUEUE_TRIES', 3),
        'backoff' => [10, 30, 60],
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Logging
    |--------------------------------------------------------------------------
    */
    'database' => [
        'enabled' => (bool) env('FARAZ_SMS_DB_ENABLED', true),
        'table' => env('FARAZ_SMS_DB_TABLE', 'sms'),
        'connection' => env('FARAZ_SMS_DB_CONNECTION'),
    ],
];
