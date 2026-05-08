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

    // Future Orders microservice. When base_url is empty the QuotationService
    // mints a deterministic local order id (Phase 0 standalone behaviour).
    'orders' => [
        'base_url' => env('ORDERS_BASE_URL', ''),
        'token' => env('ORDERS_API_TOKEN', ''),
    ],

    // Outbound webhook fan-out. When url is empty FanOutWebhookEvent only
    // records to the webhook_events table (Phase 0 default).
    'fanout' => [
        'url' => env('FANOUT_WEBHOOK_URL', ''),
        'secret' => env('FANOUT_WEBHOOK_SECRET', ''),
    ],

    // Read-side clients into the legacy storefront (Phase 1).
    'legacy_storefront' => [
        'base_url' => env('LEGACY_STOREFRONT_BASE_URL', ''),
        'token' => env('LEGACY_STOREFRONT_TOKEN', ''),
    ],

];
