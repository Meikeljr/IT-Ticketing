<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class TicketReport
{
    /**
     * Indonesian month names used in report labels.
     *
     * @var array<int, string>
     */
    private const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Build monthly ticket statistics for the admin dashboard and reports.
     *
     * @return array{
     *     period: array{month: int, year: int, label: string, start: string, end: string},
     *     totals: array{created: int, resolved: int, active: int, response_measured: int, resolution_measured: int},
     *     statusCounts: array<int, array{value: string, label: string, count: int}>,
     *     categories: array<int, array{name: string, count: int}>,
     *     departments: array<int, array{name: string, count: int}>,
     *     response: array{average_hours: float|null},
     *     resolution: array{average_hours: float|null}
     * }
     */
    public function forMonth(int $year, int $month): array
    {
        $start = Carbon::parse(sprintf('%04d-%02d-01', $year, $month))->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $period = Ticket::query()->whereBetween('created_at', [$start, $end]);

        $statusCounts = (clone $period)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $tickets = (clone $period)
            ->with(['statusHistories' => fn ($query) => $query
                ->whereNotNull('old_status')
                ->orderBy('created_at')
                ->limit(1)])
            ->get(['id', 'created_at', 'resolved_at']);

        $responseHours = $tickets
            ->map(fn (Ticket $ticket): ?float => $this->hoursBetween(
                $ticket->created_at,
                $ticket->statusHistories->first()?->created_at,
            ))
            ->filter(fn (?float $hours): bool => $hours !== null)
            ->values();

        $resolutionHours = $tickets
            ->map(fn (Ticket $ticket): ?float => $this->hoursBetween(
                $ticket->created_at,
                $ticket->resolved_at,
            ))
            ->filter(fn (?float $hours): bool => $hours !== null)
            ->values();

        return [
            'period' => [
                'month' => $month,
                'year' => $year,
                'label' => (self::MONTHS[$month] ?? $month).' '.$year,
                'start' => $start->toIso8601String(),
                'end' => $end->toIso8601String(),
            ],
            'totals' => [
                'created' => (clone $period)->count(),
                'resolved' => (clone $period)->whereNotNull('resolved_at')->count(),
                'active' => (clone $period)
                    ->whereIn('status', TicketStatus::activeStatuses())
                    ->count(),
                'response_measured' => $responseHours->count(),
                'resolution_measured' => $resolutionHours->count(),
            ],
            'statusCounts' => array_map(fn (TicketStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
                'count' => (int) ($statusCounts[$status->value] ?? 0),
            ], TicketStatus::cases()),
            'categories' => $this->categoryCounts($start, $end),
            'departments' => $this->departmentCounts($start, $end),
            'response' => [
                'average_hours' => $this->average($responseHours->all()),
            ],
            'resolution' => [
                'average_hours' => $this->average($resolutionHours->all()),
            ],
        ];
    }

    /**
     * @return array<int, array{name: string, count: int}>
     */
    private function categoryCounts(Carbon $start, Carbon $end): array
    {
        return Category::query()
            ->withCount(['tickets' => fn (Builder $query) => $query
                ->whereBetween('created_at', [$start, $end])])
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Category $category): array => [
                'name' => $category->name,
                'count' => $category->tickets_count,
            ])
            ->all();
    }

    /**
     * @return array<int, array{name: string, count: int}>
     */
    private function departmentCounts(Carbon $start, Carbon $end): array
    {
        $departments = Department::query()
            ->withCount(['tickets' => fn (Builder $query) => $query
                ->whereBetween('created_at', [$start, $end])])
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Department $department): array => [
                'name' => $department->name,
                'count' => $department->tickets_count,
            ])
            ->all();

        $unassignedCount = Ticket::query()
            ->whereNull('department_id')
            ->whereBetween('created_at', [$start, $end])
            ->count();

        if ($unassignedCount > 0) {
            $departments[] = [
                'name' => __('Belum ditentukan'),
                'count' => $unassignedCount,
            ];
        }

        return $departments;
    }

    private function hoursBetween(?CarbonInterface $start, ?CarbonInterface $end): ?float
    {
        if ($start === null || $end === null) {
            return null;
        }

        return round($start->diffInMinutes($end, true) / 60, 1);
    }

    /**
     * @param  array<int, float>  $values
     */
    private function average(array $values): ?float
    {
        if ($values === []) {
            return null;
        }

        return round(array_sum($values) / count($values), 1);
    }
}
