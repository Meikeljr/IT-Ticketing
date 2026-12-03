<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Support\Carbon;

class TicketNumberGenerator
{
    /**
     * Build the next ticket number for the given date.
     *
     * The caller must wrap this call in a database transaction together with
     * the ticket insert so the unique index protects against duplicates.
     */
    public function next(?Carbon $date = null): string
    {
        $date ??= now();
        $prefix = config('ticketing.ticket_number.prefix');
        $year = $date->year;
        $length = (int) config('ticketing.ticket_number.sequence_length');
        $pattern = "{$prefix}-{$year}-";

        $latest = Ticket::query()
            ->where('ticket_number', 'like', "{$pattern}%")
            ->orderByDesc('ticket_number')
            ->lockForUpdate()
            ->value('ticket_number');

        $sequence = $latest === null
            ? 1
            : ((int) substr($latest, strlen($pattern))) + 1;

        return $pattern.str_pad((string) $sequence, $length, '0', STR_PAD_LEFT);
    }
}
