<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Target Kinerja Teknisi
    |--------------------------------------------------------------------------
    |
    | Target default waktu penyelesaian tiket teknisi (dalam jam) yang
    | digunakan sebagai pembanding pada Dashboard Kinerja Teknisi.
    |
    */
    'technician' => [
        'target_completion_hours' => (float) env('DIGIFIX_TARGET_COMPLETION_HOURS', 4.5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Analisis Prioritas AI
    |--------------------------------------------------------------------------
    |
    | Pengaturan provider, model, API key, dan batas waktu permintaan AI.
    | Timeout default adalah 8 detik agar tidak memblokir pengiriman tiket.
    |
    */
    'ai' => [
        'provider' => env('AI_PROVIDER'),
        'model' => env('AI_MODEL'),
        'api_key' => env('AI_API_KEY'),
        'timeout_seconds' => max(1, (int) (env('AI_TIMEOUT') ?: 8)),
    ],
];
