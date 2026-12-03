<?php

use App\Models\Ticket;
use App\Services\TicketNumberGenerator;
use Illuminate\Support\Carbon;

test('ticket numbers start at one for the current year', function () {
    $number = app(TicketNumberGenerator::class)->next(Carbon::parse('2026-01-05'));

    expect($number)->toBe('IT-2026-000001');
});

test('ticket numbers increment within the same year', function () {
    Ticket::factory()->create(['ticket_number' => 'IT-2025-000009']);

    $number = app(TicketNumberGenerator::class)->next(Carbon::parse('2025-07-01'));

    expect($number)->toBe('IT-2025-000010');
});

test('ticket numbering restarts for a new year', function () {
    Ticket::factory()->create(['ticket_number' => 'IT-2025-000009']);

    $number = app(TicketNumberGenerator::class)->next(Carbon::parse('2026-01-01'));

    expect($number)->toBe('IT-2026-000001');
});
