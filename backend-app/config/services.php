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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'feishu_bot' => [
        'app_id' => env('FEISHU_BOT_APP_ID'),
        'app_secret' => env('FEISHU_BOT_APP_SECRET'),
        'base_url' => env('FEISHU_BOT_BASE_URL', 'https://open.feishu.cn'),
        'owner_email' => env('FEISHU_BOT_OWNER_EMAIL'),
        'owner_mobile' => env('FEISHU_BOT_OWNER_MOBILE'),
        'skip_ssl_verify' => env('FEISHU_BOT_SKIP_SSL_VERIFY', false),
    ],

];
