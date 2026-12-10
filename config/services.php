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

    'ldap' => [
        'url' => env('LDAP_API_URL', 'https://ldap-api.funchal.pt/api'),
        'disable_ssl' => (bool) env('LDAP_API_DISABLE_SSL', false),
    ],

    'local_test_admin' => [
        'enabled' => (bool) env('LOCAL_TEST_ADMIN_ENABLED', false),
    ],

    'sms' => [
        'url' => env('SMS_API_URL', ''),
        'app_id' => (int) env('SMS_APP_ID', 7),
        'app_key' => env('SMS_APP_KEY', ''),
        'context_id' => (int) env('SMS_CONTEXT_ID', 1),
        'mock_only' => (bool) env('SMS_API_MOCK_ONLY', true),
        'webhook_token' => env('SMS_WEBHOOK_TOKEN', ''),
        'webhook_url' => env('SMS_WEBHOOK_URL', ''),
    ],

    'entities' => [
        'url' => env('ENTITIES_API_URL', 'https://cmfentidades-api.funchal.pt/api/v1/entity/search?include=contacts,emails,addresses.conc,addresses.freg,addresses.postalCode'),
        'token' => env('ENTITIES_API_TOKEN', ''),
        'token_url' => env('ENTITIES_TOKEN_URL', 'https://cmfentidades-api.funchal.pt/oauth/token'),
        'client_id' => env('ENTITIES_CLIENT_ID', ''),
        'client_secret' => env('ENTITIES_CLIENT_SECRET', ''),
        'scope' => env('ENTITIES_SCOPE', ''),
    ],

    /* Gestão de Audiências: remetente das notificações enviadas pelo servidor */
    'audiencias' => [
        'from' => env('AUDIENCIAS_MAIL_FROM', 'datendimento@funchal.pt'),
        'from_name' => env('AUDIENCIAS_MAIL_FROM_NAME', 'Câmara Municipal do Funchal'),
    ],

];
