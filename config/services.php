<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'politiqkenya' => [
        'public_approval_endpoint' => env('POLITIQKENYA_PUBLIC_APPROVAL_ENDPOINT', 'https://api.politiqkenya.com/public/monitored-profile-example'),
        'connect_timeout' => (int) env('POLITIQKENYA_CONNECT_TIMEOUT', 15),
        'timeout' => (int) env('POLITIQKENYA_TIMEOUT', 120),
    ],

    'parliament_members' => [
        'base_url' => env('PARLIAMENT_MEMBERS_API_BASE_URL'),
        'token' => env('PARLIAMENT_MEMBERS_API_TOKEN'),
        'connect_timeout' => (int) env('PARLIAMENT_MEMBERS_CONNECT_TIMEOUT', 10),
        'timeout' => (int) env('PARLIAMENT_MEMBERS_TIMEOUT', 45),
        'detail_spacing_seconds' => (int) env('PARLIAMENT_MEMBERS_DETAIL_SPACING_SECONDS', 2),
    ],
    'deepseek' => [
        'enabled' => (bool) env('DEEPSEEK_ENABLED', false),
        'api_key' => env('DEEPSEEK_API_KEY'),
        'base_url' => env('DEEPSEEK_BASE_URL', 'https://api.deepseek.com'),
        'model' => env('DEEPSEEK_MODEL', 'deepseek-v4-flash'),
        'prompt_version' => env('DEEPSEEK_PUBLIC_PULSE_PROMPT_VERSION', 'pulse-tone-v1'),
        'connect_timeout' => (int) env('DEEPSEEK_CONNECT_TIMEOUT', 10),
        'timeout' => (int) env('DEEPSEEK_TIMEOUT', 60),
        'batch_size' => (int) env('DEEPSEEK_PUBLIC_PULSE_BATCH_SIZE', 30),
        'cache_ttl_days' => (int) env('DEEPSEEK_PUBLIC_PULSE_CACHE_TTL_DAYS', 90),
        'min_chars' => (int) env('DEEPSEEK_PUBLIC_PULSE_MIN_CHARS', 18),
        'max_chars_per_mention' => (int) env('DEEPSEEK_PUBLIC_PULSE_MAX_CHARS_PER_MENTION', 800),
        'max_tokens' => (int) env('DEEPSEEK_PUBLIC_PULSE_MAX_TOKENS', 3500),
    ],

    'pulse_engine' => [
        'base_url' => env('PULSE_ENGINE_BASE_URL', 'http://127.0.0.1:8010'),
        'api_key' => env('PULSE_ENGINE_API_KEY'),
        'webhook_secret' => env('PULSE_ENGINE_WEBHOOK_SECRET'),
        'connect_timeout' => (int) env('PULSE_ENGINE_CONNECT_TIMEOUT', 10),
        'timeout' => (int) env('PULSE_ENGINE_TIMEOUT', 120),
    ],

    'public_pulse_x' => [
        'health_endpoint' => env('PUBLIC_PULSE_X_HEALTH_ENDPOINT'),
        'health_test_query' => env('PUBLIC_PULSE_X_HEALTH_TEST_QUERY', 'Kenya'),
        'health_check_interval_minutes' => (int) env('PUBLIC_PULSE_X_HEALTH_CHECK_INTERVAL_MINUTES', 30),
        'connect_timeout' => (int) env('PUBLIC_PULSE_X_CONNECT_TIMEOUT', 10),
        'timeout' => (int) env('PUBLIC_PULSE_X_TIMEOUT', 60),
    ],

    // OneKitty kitty that collects aspirant contributions.
    // auth_code: the delegate API key used for /kitty/api/contribute/.
    // callback_token: optional; when set, the callback URL registered with
    // OneKitty must carry ?token=<value>.
    // redirect_url: optional; sent as redirect_url on card/checkout payments
    // (OneKitty ignores it for M-Pesa STK). OneKitty sends the payer's browser
    // there after paying, with ?ref=<our reference>&token=<tracking token>
    // added. Left empty, the payer returns to their contribution's tracking page.
    'onekitty' => [
        'base_url' => env('ONEKITTY_BASE_URL', 'https://apisalticon.onekitty.co.ke'),
        'kitty_id' => env('ONEKITTY_KITTY_ID'),
        'auth_code' => env('ONEKITTY_AUTH_CODE'),
        'callback_token' => env('ONEKITTY_CALLBACK_TOKEN'),
        'redirect_url' => env('ONEKITTY_REDIRECT_URL'),
        'timeout' => (int) env('ONEKITTY_TIMEOUT', 30),
    ],

    'ipay' => [
        'vendor_id' => env('IPAY_VENDOR_ID'),
        'security_key' => env('IPAY_SECURITY_KEY'),
        'live' => (bool) env('IPAY_LIVE', false),
        'currency' => env('IPAY_CURRENCY', 'KES'),
        'checkout_url' => env('IPAY_CHECKOUT_URL', 'https://payments.ipayafrica.com/v3/ke'),
        'status_url' => env('IPAY_STATUS_URL', 'https://apis.ipayafrica.com/payments/v2/transaction/search'),
        'timeout' => (int) env('IPAY_TIMEOUT', 30),
    ],
];





