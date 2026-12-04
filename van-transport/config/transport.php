<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Transport & Reservation Configuration
    |--------------------------------------------------------------------------
    */
    'max_days_ahead' => (int) env('MAX_RESERVATION_DAYS_AHEAD', 7),
    'cutoff_minutes' => (int) env('RESERVATION_CUTOFF_MINUTES', 15),

    /*
    |--------------------------------------------------------------------------
    | Van Seat Layout
    |--------------------------------------------------------------------------
    |
    | A typical Lopez passenger van has 1 or 2 seats beside the driver,
    | 3-seat middle rows, and a 3- or 4-seat back row. The layout is
    | generated from each trip's capacity using these preferences.
    |
    */
    'seat_layout' => [
        'front_options' => [2, 1],
        'middle_row_size' => 3,
        'back_options' => [4, 3],
    ],

    // Map Center (Lopez, Quezon)
    'map_center' => [
        'latitude' => 13.8850,
        'longitude' => 122.2615,
        'zoom' => 14,
    ],

    // Secret Activity Audit Log Path
    'audit_log_path' => env('AUDIT_LOG_PATH', storage_path('app/private/audit_logs.jsonl')),
];
