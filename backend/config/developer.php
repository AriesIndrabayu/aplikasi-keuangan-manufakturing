<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Developer Bootstrap Security
    |--------------------------------------------------------------------------
    |
    | Configuration used for secure backend-to-backend communication
    | between the Developer Backend and Tenant Backend.
    |
    */

    'key' => env('DEVELOPER_KEY'),

    'bootstrap_secret' => env('BOOTSTRAP_SECRET'),

    'signature_ttl' => (int) env(
        'DEVELOPER_SIGNATURE_TTL',
        300
    ),

    'clock_skew' => (int) env(
        'DEVELOPER_CLOCK_SKEW',
        30
    ),

];
