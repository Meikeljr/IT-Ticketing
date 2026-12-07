<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Services\TicketReport;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('the monthly report aggregates totals, breakdowns, and durations', function () {
    $category = Category::factory()->create(['name' => 'Jaringan']);
    $department = Department::factory()->create(['name' => 'Keuangan']);
    $admin = User::factory()->admin()->create();

    $created = Carbon::parse('2026-06-10 08:00:00');

    $active = Ticket::factory()->create([
        'category_id' => $category->id,
        'department_id' => $department->id,
        'status' => TicketStatus::InProgress,
        'priority' => TicketPriority::High,
        'created_at' => $created,
    ]);

    TicketStatusHistory::factory()->create([
        'ticket_id' => $active->id,
        'old_status' => TicketStatus::Open->value,
        'new_status' => TicketStatus::InProgress->value,
        'changed_by' => $admin->id,
        'created_at' => $created->copy()->addHours(2),
    ]);

    $resolved = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'category_id' => $category->id,
        'department_id' => $department->id,
        'created_at' => $created->copy()->addDay(),
        'resolved_at' => $created->copy()->addDay()->addHours(5),
    ]);

    Ticket::factory()->create([
        'department_id' => null,
        'created_at' => Carbon::parse('2026-06-15 09:00:00'),
    ]);

    $report = app(TicketReport::class)->forMonth(2026, 6);

    expect($report['period']['month'])->toBe(6)
        ->and($report['period']['year'])->toBe(2026)
        ->and($report['totals']['created'])->toBe(3)
        ->and($report['totals']['resolved'])->toBe(1)
        ->and($report['totals']['active'])->toBe(2)
        ->and($report['totals']['response_measured'])->toBe(1)
        ->and($report['totals']['resolution_measured'])->toBe(1)
        ->and($report['response']['average_hours'])->toBe(2.0)
        ->and($report['resolution']['average_hours'])->toBe(5.0);

    $statusCounts = collect($report['statusCounts'])->keyBy('value');

    expect($statusCounts['in_progress']['count'])->toBe(1)
        ->and($statusCounts['resolved']['count'])->toBe(1)
        ->and($statusCounts['open']['count'])->toBe(1);

    expect($report['categories'])->toContain([
        'name' => 'Jaringan',
        'count' => 2,
    ])->and($report['departments'])->toContain([
        'name' => 'Keuangan',
        'count' => 2,
    ])->and($report['departments'])->toContain([
        'name' => 'Belum ditentukan',
        'count' => 1,
    ]);
});

test('an admin can view the monthly report page', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.reports.index', ['year' => 2026, 'month' => 6]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/reports/index')
            ->where('report.period.year', 2026)
            ->where('report.period.month', 6)
            ->has('months', 12)
            ->has('years'),
        );
});

test('a regular user cannot view reports', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.reports.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('admin.reports.export'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('admin.reports.print'))
        ->assertForbidden();
});

test('the report can be exported as csv', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Jaringan']);
    $department = Department::factory()->create(['name' => 'Operasional']);
    Ticket::factory()->create([
        'category_id' => $category->id,
        'department_id' => $department->id,
        'created_at' => Carbon::parse('2026-06-10 08:00:00'),
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.reports.export', ['year' => 2026, 'month' => 6]));

    $response->assertOk()
        ->assertDownload('laporan-tiket-2026-06.csv');

    $content = $response->streamedContent();

    expect($content)->toContain('Laporan Tiket IT')
        ->and($content)->toContain('Juni 2026')
        ->and($content)->toContain('Operasional')
        ->and($content)->toContain('Jaringan');
});

test('the report can be rendered as a print page', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Jaringan']);
    Ticket::factory()->create([
        'category_id' => $category->id,
        'created_at' => Carbon::parse('2026-06-10 08:00:00'),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.reports.print', ['year' => 2026, 'month' => 6]))
        ->assertOk()
        ->assertSee('Laporan Tiket IT')
        ->assertSee('Juni 2026')
        ->assertSee('Jaringan');
});

test('the admin dashboard receives the current monthly report', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('monthlyReport.period.year', now()->year)
            ->where('monthlyReport.period.month', now()->month),
        );
});
