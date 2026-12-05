<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Shared Admin Account
    |--------------------------------------------------------------------------
    |
    | The application uses a single shared admin account for the IT team.
    | Credentials come from the environment so they are never committed.
    |
    */

    'admin' => [
        'name' => env('TICKETING_ADMIN_NAME', 'IT Administrator'),
        'email' => env('TICKETING_ADMIN_EMAIL', 'admin@ticketing.test'),
        'password' => env('TICKETING_ADMIN_PASSWORD') ?: 'password',
    ],

    /*
    |--------------------------------------------------------------------------
    | Ticket Numbering
    |--------------------------------------------------------------------------
    |
    | Tickets are numbered as {prefix}-{year}-{sequence}, for example
    | IT-2026-000001.
    |
    */

    'ticket_number' => [
        'prefix' => env('TICKETING_NUMBER_PREFIX', 'IT'),
        'sequence_length' => 6,
    ],

    /*
    |--------------------------------------------------------------------------
    | Automatic Ticket Closure
    |--------------------------------------------------------------------------
    |
    | Resolved tickets are closed automatically after this many days. Set the
    | value to 0 (or a negative number) to require manual closure by an admin.
    |
    */

    'auto_close' => [
        'resolved_after_days' => (int) env('TICKETING_AUTO_CLOSE_DAYS', 7),
    ],

    /*
    |--------------------------------------------------------------------------
    | Service Level Targets
    |--------------------------------------------------------------------------
    |
    | Default response and resolution targets in hours per ticket priority.
    | Categories may override these values with their own columns. Tickets
    | without a priority use the "fallback" targets.
    |
    */

    'sla' => [
        'priorities' => [
            'critical' => [
                'response_hours' => 1,
                'resolution_hours' => 8,
            ],
            'high' => [
                'response_hours' => 4,
                'resolution_hours' => 24,
            ],
            'medium' => [
                'response_hours' => 8,
                'resolution_hours' => 48,
            ],
            'low' => [
                'response_hours' => 24,
                'resolution_hours' => 72,
            ],
        ],
        'fallback' => [
            'response_hours' => 8,
            'resolution_hours' => 48,
        ],
    ],

];
