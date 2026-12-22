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
    | Gateway mandiri dijalankan dari `server.js` di root proyek (Baileys).
    | Dipakai untuk mengirim tautan reset password ke nomor WhatsApp pegawai,
    | notifikasi pengajuan ke admin, dan menampilkan QR pairing di menu WhatsApp.
    |
    | `base_url` boleh diisi URL skrip gateway (mis. .../server.js); service
    | otomatis memakai root host karena endpoint gateway berada di akar
    | (mis. http://127.0.0.1:3000/qr/{deviceId}).
    |
    */

    'whatsapp' => [
        'base_url' => env('WHATSAPP_GATEWAY_URL', 'http://127.0.0.1:3000'),
        'device_id' => env('WHATSAPP_DEVICE_ID', 'absenpegawai'),
        'api_key' => env('WHATSAPP_GATEWAY_API_KEY'),
    ],

];
