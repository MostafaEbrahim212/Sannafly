<?php

return [
    'mode' => (bool) env('SAAS_MODE', false),

    'platform_domain' => strtolower((string) env('SAAS_PLATFORM_DOMAIN', 'localhost')),

    'default_domain' => strtolower((string) env('SAAS_DEFAULT_DOMAIN', '')),

    'allow_custom_domains' => (bool) env('SAAS_ALLOW_CUSTOM_DOMAINS', true),

    'trial_days' => (int) env('SAAS_TRIAL_DAYS', 14),

    'grace_days' => (int) env('SAAS_GRACE_DAYS', 7),

    'reserved_subdomains' => [
        'www',
        'app',
        'admin',
        'super-admin',
        'api',
        'mail',
        'cdn',
        'static',
    ],

    'webhooks' => [
        'paymob' => ['secret' => env('SAAS_WEBHOOK_SECRET_PAYMOB', '')],
        'stripe' => ['secret' => env('SAAS_WEBHOOK_SECRET_STRIPE', '')],
        'fawry' => ['secret' => env('SAAS_WEBHOOK_SECRET_FAWRY', '')],
    ],
];
