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
    | expiring_soon_minutes: Available Now flags listings whose pickup ends
    | within this many minutes (matches AvailableNow.jsx).
    */

    'listings' => [
        'default_priority_minutes' => 30,
        'expiring_soon_minutes' => 20,
    ],

    /*
    |--------------------------------------------------------------------------
    | Claims (Dev B)
    |--------------------------------------------------------------------------
    | max_holding: how many listings a user may hold at once, by role
    | (matches MAX_HOLDING in frontend/src/api/listings.jsx).
    | code_max_attempts: wrong pickup codes a claimer may enter before they
    | are blocked and the vendor has to confirm the pickup instead (B5).
    | no_show_grace_minutes: how long after its hold ends an accepted claim
    | waits before the scheduler marks it no_show, so the vendor can still
    | confirm a late handover (B10).
    | max_strikes / restriction_hours_per_strike: each no-show restricts the
    | claimer until pickup_end + strikes x 24h; at max_strikes the restriction
    | is permanent (B11, matches MAX_STRIKES in frontend/src/api/rules.jsx).
    */

    'claims' => [
        'max_holding' => [
            'charity' => 3,
            'recipient' => 1,
        ],
        'code_max_attempts' => 5,
        'no_show_grace_minutes' => 30,
        'max_strikes' => 3,
        'restriction_hours_per_strike' => 24,
    ],

    /*
    |--------------------------------------------------------------------------
    | Standing pickups (Dev B, B9)
    |--------------------------------------------------------------------------
    | timezone: the charity's standing pickup times ("19:00") are clock times
    | in this timezone. Listing times are stored in UTC.
    */

    'standing_pickups' => [
        'timezone' => env('PEGAY_STANDING_TZ', 'Asia/Manila'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications (Dev A, A13)
    |--------------------------------------------------------------------------
    | closing_soon_minutes: partner charities are warned when a partners-only
    | window ends within this many minutes and nobody has claimed yet.
    | window_ended_lookback_minutes: how far back the every-minute check looks
    | for windows that ended unclaimed, so a missed scheduler tick still notifies.
    | Times in emails are shown in pegay.standing_pickups.timezone.
    */

    'notifications' => [
        'closing_soon_minutes' => 10,
        'window_ended_lookback_minutes' => 60,
    ],

];
