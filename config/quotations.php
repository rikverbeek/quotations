<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Quotations bounded-context configuration
    |--------------------------------------------------------------------------
    */

    // Days until a freshly created RFQ/draft quotation expires by default.
    'default_expiry_days' => (int) env('QUOTATIONS_DEFAULT_EXPIRY_DAYS', 30),

    // Default tax rate applied during recomputeTotals when no per-line tax
    // information is supplied. 0 keeps Phase 0 deterministic; downstream
    // pricing services will own this in Phase 1.
    'default_tax_rate' => (float) env('QUOTATIONS_DEFAULT_TAX_RATE', 0.0),

    // Signing key for public-share access tokens. Falls back to APP_KEY.
    'access_token_key' => env('QUOTATION_ACCESS_TOKEN_KEY'),

    // Per-provider shared secret for inbound payment-callback signature
    // verification. Adjust headers per provider in PaymentCallbackController.
    'payment_secrets' => [
        'briqpay' => env('PAYMENT_WEBHOOK_SECRET_BRIQPAY'),
        'klarna'  => env('PAYMENT_WEBHOOK_SECRET_KLARNA'),
        'svea'    => env('PAYMENT_WEBHOOK_SECRET_SVEA'),
        'dibs'    => env('PAYMENT_WEBHOOK_SECRET_DIBS'),
    ],
];
