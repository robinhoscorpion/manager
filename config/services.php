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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // LibreOffice: converte os contratos (Word) para PDF.
    // Em branco: usa "soffice" do PATH ou procura nas pastas padrão do Windows.
    'libreoffice' => [
        'binary' => env('LIBREOFFICE_BINARY'),
    ],

    // Portal do Sócio (site separado). Usado no botão "Acessar portal como sócio" do Boas-vindas.
    'socio_portal' => [
        'url' => env('SOCIO_PORTAL_URL', 'https://itacarevacationclub.com.br'),
    ],

];
