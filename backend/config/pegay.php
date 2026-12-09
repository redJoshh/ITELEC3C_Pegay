<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Login one-time codes
    |--------------------------------------------------------------------------
    */

    'otp' => [
        'ttl_minutes' => 5,
        'resend_seconds' => 60,
        'max_attempts' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Listings (Dev B)
    |--------------------------------------------------------------------------
    | default_priority_minutes: length of the partners-only window when the
    | vendor does not choose one, capped at pickup_end.
    */

    'listings' => [
        'default_priority_minutes' => 30,
    ],

];
