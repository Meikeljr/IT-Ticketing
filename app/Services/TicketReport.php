<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class TicketReport
{
    public function __construct(private readonly TicketSla $ticketSla) {}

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
     * @return array<string, mixed>
     */
    public function forMonth(int $year, int $month): array
    {
        $start = Carbon::parse(sprintf('%04d-%02d-01', $year, $month), config('app.timezone'))->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $label = (self::MONTHS[$month] ?? $month).' '.$year;

        return $this->forPeriod($start, $end, $label, $year, $month);
    }

    /**
     * Build ticket statistics for an arbitrary date range.
     *
     * @return array{
     *     period: array{month: int, year: int, label: string, start: string, end: string, date_from: string|null, date_to: string|null},
     *     totals: array{created: int, resolved: int, active: int, response_measured: int, resolution_measured: int},
     *     sla: array{met: int, not_met: int, compliance_percent: float|null},
     *     statusCounts: array<int, array{value: string, label: string, count: int}>,
     *     categories: array<int, array{name: string, count: int, completed_count: int, average_duration_minutes: int|null}>,
     *     departments: array<int, array{name: string, count: int}>,
     *     response: array{average_hours: float|null, average_minutes: int|null},
     *     resolution: array{average_hours: float|null, average_minutes: int|null}
     * }
     */
    public function forPeriod(
        Carbon $start,
        Carbon $end,
        string $label,
        int $year,
        int $month,
        ?string $dateFrom = null,
        ?string $dateTo = null,
    ): array {
        $period = Ticket::query()->whereBetween('created_at', [$start, $end]);

        $statusCounts = (clone $period)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $tickets = (clone $period)
            ->with([
                'category:id,sla_response_hours,sla_resolution_hours',
                'statusHistories' => fn ($query) => $query
                    ->whereNotNull('old_status')
                    ->orderBy('created_at')
                    ->limit(1),
            ])
            ->get(['id', 'category_id', 'priority', 'status', 'created_at', 'started_at', 'resolved_at', 'closed_at']);

        $responseMinutes = $tickets
            ->map(fn (Ticket $ticket): ?int => $this->minutesBetween(
                $ticket->created_at,
                $ticket->statusHistories->first()?->created_at,
            ))
            ->filter(fn (?int $minutes): bool => $minutes !== null)
            ->values();

        $resolutionMinutes = [];
        $slaMet = 0;
        $slaNotMet = 0;

        foreach ($tickets as $ticket) {
            $completedAt = $ticket->resolved_at ?? $ticket->closed_at;
            if ($completedAt === null) {
                continue;
            }

            $summary = $this->ticketSla->summary($ticket);
            if ($summary['duration_minutes'] !== null) {
                $resolutionMinutes[] = $summary['duration_minutes'];
            }

            if ($summary['status'] === 'met') {
                $slaMet++;
            } elseif ($summary['status'] === 'not_met') {
                $slaNotMet++;
            }
        }

        $slaTotal = $slaMet + $slaNotMet;
        $slaCompliance = $slaTotal > 0 ? round(($slaMet / $slaTotal) * 100, 1) : null;

        $resolutionHours = array_map(
            fn (int $minutes): float => round($minutes / 60, 1),
            $resolutionMinutes,
        );

        $responseHours = array_map(
            fn (int $minutes): float => round($minutes / 60, 1),
            $responseMinutes->all(),
        );

        $averageResolutionMinutes = $resolutionMinutes === []
            ? null
            : (int) round(array_sum($resolutionMinutes) / count($resolutionMinutes));

        return [
            'period' => [
                'month' => $month,
                'year' => $year,
                'label' => $label,
                'start' => $start->toIso8601String(),
                'end' => $end->toIso8601String(),
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'totals' => [
                'created' => $tickets->count(),
                'resolved' => $tickets->filter(fn (Ticket $ticket): bool => $ticket->resolved_at !== null
                    || $ticket->closed_at !== null
                    || in_array($ticket->status, [TicketStatus::Resolved, TicketStatus::Closed], true))->count(),
                'active' => $tickets->filter(fn (Ticket $ticket): bool => in_array($ticket->status, TicketStatus::activeStatuses(), true))->count(),
                'response_measured' => $responseMinutes->count(),
                'resolution_measured' => count($resolutionMinutes),
            ],
            'sla' => [
                'met' => $slaMet,
                'not_met' => $slaNotMet,
                'compliance_percent' => $slaCompliance,
            ],
            'statusCounts' => array_map(fn (TicketStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
                'count' => (int) ($statusCounts[$status->value] ?? 0),
            ], TicketStatus::cases()),
            'categories' => $this->categoryStats($tickets),
            'departments' => $this->departmentCounts($start, $end),
            'response' => [
                'average_hours' => $this->average($responseHours),
                'average_minutes' => $this->averageMinutes($responseMinutes->all()),
            ],
            'resolution' => [
                'average_hours' => $this->average($resolutionHours),
                'average_minutes' => $averageResolutionMinutes,
            ],
        ];
    }

    /**
     * @param  Collection<int, Ticket>  $tickets
     * @return array<int, array{name: string, count: int, completed_count: int, average_duration_minutes: int|null}>
     */
    private function categoryStats($tickets): array
    {
        $grouped = $tickets->groupBy('category_id');

        return Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(function (Category $category) use ($grouped): array {
                $categoryTickets = $grouped->get($category->id, collect());
                $durations = [];

                foreach ($categoryTickets as $ticket) {
                    $completedAt = $ticket->resolved_at ?? $ticket->closed_at;
                    if ($completedAt === null) {
                        continue;
                    }

                    $startRef = $ticket->started_at ?? $ticket->created_at;
                    if ($startRef !== null) {
                        $durations[] = max(0, intdiv($completedAt->getTimestamp() - $startRef->getTimestamp(), 60));
                    }
                }

                return [
                    'name' => $category->name,
                    'count' => $categoryTickets->count(),
                    'completed_count' => count($durations),
                    'average_duration_minutes' => $durations === []
                        ? null
                        : (int) round(array_sum($durations) / count($durations)),
                ];
            })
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

    private function minutesBetween(?CarbonInterface $start, ?CarbonInterface $end): ?int
    {
        if ($start === null || $end === null) {
            return null;
        }

        return (int) round($start->diffInMinutes($end, true));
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

    /**
     * @param  array<int, int>  $values
     */
    private function averageMinutes(array $values): ?int
    {
        if ($values === []) {
            return null;
        }

        return (int) round(array_sum($values) / count($values));
    }
}
