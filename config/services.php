<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Stripe, Mailgun, SparkPost and others. This file provides a sane
    | default location for this type of information, allowing packages
    | to have a conventional place to find your various credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
    ],

    'ses' => [
        'key' => env('SES_KEY'),
        'secret' => env('SES_SECRET'),
        'region' => 'us-east-1',
    ],

    'sparkpost' => [
        'secret' => env('SPARKPOST_SECRET'),
    ],

    'stripe' => [
        'model' => App\User::class,
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
    ],

    'quickblox' => [
        'application_id' => env('QUICKBLOX_APP_ID'),
        'auth_key' => env('QUICKBLOX_AUTH_KEY'),
        'auth_secret' => env('QUICKBLOX_AUTH_SECRET'),
    ],

    'ngenius' => [
        'outlet_ref' => env('NGENIUS_OUTLET_REF'),
        'api_key' => env('NGENIUS_API_KEY'),
    ]

];
