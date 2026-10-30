<?php

return [

    /*
    |--------------------------------------------------------------------------
    | ECRT Anti-Tamper
    |--------------------------------------------------------------------------
    |
    | Secret used to generate and validate the ECRT integrity signature
    | for protected user attributes.
    |
    */

    'ecrt' => [
        'secret' => env('ECRT_SECRET'),
    ],

];
