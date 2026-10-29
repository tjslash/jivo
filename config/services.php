<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    'jivo' => [
        'provider_id' => env('JIVO_PROVIDER_ID'),
        'bot_token' => env('JIVO_BOT_TOKEN'),
    ],

    'sms' => [
        'api_key' => env('SMS_API_KEY'),
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
    ],

    'max' => [
        'api_token' => env('MAX_API_TOKEN'),
    ],

    'crm' => [
        'authorization_url' => env('CRM_AUTHORIZATION_URL'),
        'token_validation_url' => env('CRM_TOKEN_VALIDATION_URL'),
        'client_id' => env('CRM_CLIENT_ID'),
        'client_secret' => env('CRM_CLIENT_SECRET'),
        'create_request_url' => env('CRM_CREATE_REQUEST_URL'),
        'url' => env('CRM_URL'),
        'api_key' => env('CRM_API_KEY'),
    ],
];
