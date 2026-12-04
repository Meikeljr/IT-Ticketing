<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Pending = 'pending';
    case Resolved = 'resolved';
    case Closed = 'closed';
    case Reopened = 'reopened';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In Progress',
            self::Pending => 'Pending',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
            self::Reopened => 'Reopened',
        };
    }

    /**
     * Statuses that represent unfinished work.
     *
     * @return array<int, self>
     */
    public static function activeStatuses(): array
    {
        return [self::Open, self::InProgress, self::Pending, self::Reopened];
    }

    /**
     * Statuses this status may move to.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Open => [self::InProgress, self::Pending, self::Resolved, self::Closed],
            self::InProgress => [self::Pending, self::Resolved, self::Closed],
            self::Pending => [self::InProgress, self::Resolved, self::Closed],
            self::Resolved => [self::Closed, self::Reopened],
            self::Closed => [self::Reopened],
            self::Reopened => [self::InProgress, self::Pending, self::Resolved, self::Closed],
        };
    }

    /**
     * Determine whether the ticket may move to the given status.
     */
    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }
}
