<?php

return [
    'api_keys' => [
        'secret_key' => env('STRIPE_SECRET', null),
        'stripe_key' => env('STRIPE_KEY', null),
        'web_hook_key' => env('STRIPE_WEBHOOK_KEY', null),
        'currency' => env('STRIPE_CURRENCY', null)

        
    ]
];