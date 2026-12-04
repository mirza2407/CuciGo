<?php

return [
    'enabled' => env('WHATSAPP_ENABLED', false),
    'driver' => env('WHATSAPP_DRIVER', 'fonnte'),
    'fonnte' => [
        'url' => env('FONNTE_API_URL') ?: 'https://api.fonnte.com/send',
        'token' => env('FONNTE_TOKEN', ''),
        'attach_qr' => env('FONNTE_ATTACH_QR', true),
    ],
    'pickup_reminder' => [
        'enabled' => env('PICKUP_REMINDER_ENABLED', true),
        'after_hours' => max(1, (int) env('PICKUP_REMINDER_AFTER_HOURS', 48)),
    ],
];
