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
];
