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

    /*
    |--------------------------------------------------------------------------
    | Firebase Cloud Messaging (FCM HTTP v1)
    |--------------------------------------------------------------------------
    |
    | Path file service account Firebase. Bila kosong, aplikasi memakai
    | storage/app/firebase/service-account.json. Tanpa file tersebut notifikasi
    | push otomatis nonaktif (aplikasi tetap berjalan normal).
    |
    */

    'fcm' => [
        'credentials' => env('FIREBASE_CREDENTIALS'),
    ],

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Gateway (Baileys)
    |--------------------------------------------------------------------------
    |
    | Gateway dipakai untuk mengirim tautan reset password ke nomor WhatsApp
    | pegawai dan menampilkan QR pairing pada menu WhatsApp admin.
    |
    | `base_url` boleh diisi URL skrip gateway (mis. .../server.js); service
    | otomatis memakai root host karena endpoint gateway berada di akar
    | (mis. https://gateway.billnesia.com/qr/{deviceId}).
    |
    */

    'whatsapp' => [
        'base_url' => env('WHATSAPP_GATEWAY_URL', 'https://gateway.billnesia.com'),
        'device_id' => env('WHATSAPP_DEVICE_ID', 'absenpegawai'),
    ],

];
