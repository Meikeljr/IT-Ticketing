<?php

namespace App\Console\Commands;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketStatusUpdater;
use Illuminate\Console\Command;

class CloseResolvedTickets extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tickets:close-resolved {--days= : Override the configured grace period in days}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Close resolved tickets after the configured grace period';

    /**
     * Execute the console command.
     */
    public function handle(TicketStatusUpdater $statusUpdater): int
    {
        $days = (int) ($this->option('days') ?? config('ticketing.auto_close.resolved_after_days'));

        if ($days <= 0) {
            $this->info('Automatic ticket closure is disabled.');

            return self::SUCCESS;
        }

        $admin = User::query()
            ->where('role', UserRole::Admin)
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if ($admin === null) {
            $this->warn('No active admin account found; skipping automatic closure.');

            return self::SUCCESS;
        }

        $tickets = Ticket::query()
            ->where('status', TicketStatus::Resolved)
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '<=', now()->subDays($days))
            ->orderBy('resolved_at')
            ->get();

        foreach ($tickets as $ticket) {
            $statusUpdater->update(
                $ticket,
                TicketStatus::Closed,
                $admin,
                "Ditutup otomatis setelah {$days} hari berstatus Resolved.",
            );
        }

        $this->info("Closed {$tickets->count()} resolved ticket(s).");

        return self::SUCCESS;
    }
}
