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

];
