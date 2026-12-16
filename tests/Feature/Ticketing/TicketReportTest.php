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
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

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
        ->and($report['response']['average_minutes'])->toBe(120)
        ->and($report['resolution']['average_hours'])->toBe(5.0);

    $statusCounts = collect($report['statusCounts'])->keyBy('value');

    expect($statusCounts['in_progress']['count'])->toBe(1)
        ->and($statusCounts['resolved']['count'])->toBe(1)
        ->and($statusCounts['open']['count'])->toBe(1);

    expect($report['categories'])->toContain([
        'name' => 'Jaringan',
        'count' => 2,
        'completed_count' => 1,
        'average_duration_minutes' => 300,
    ])->and($report['departments'])->toContain([
        'name' => 'Keuangan',
        'count' => 2,
    ])->and($report['departments'])->toContain([
        'name' => 'Belum ditentukan',
        'count' => 1,
    ])
        ->and($report['sla']['met'])->toBe(1)
        ->and($report['sla']['not_met'])->toBe(0)
        ->and($report['sla']['compliance_percent'])->toBe(100.0);
});

test('closed tickets count as completed in the report totals', function () {
    Ticket::factory()->status(TicketStatus::Closed)->create([
        'resolved_at' => null,
        'closed_at' => Carbon::parse('2026-06-10 12:00:00'),
        'created_at' => Carbon::parse('2026-06-10 08:00:00'),
    ]);

    $report = app(TicketReport::class)->forMonth(2026, 6);

    expect($report['totals']['resolved'])->toBe(1)
        ->and($report['totals']['active'])->toBe(0)
        ->and($report['resolution']['average_minutes'])->toBe(240);
});

test('the report lists active categories without tickets with a null average duration', function () {
    Category::factory()->create(['name' => 'Email']);

    $report = app(TicketReport::class)->forMonth(2026, 6);

    expect($report['categories'])->toContain([
        'name' => 'Email',
        'count' => 0,
        'completed_count' => 0,
        'average_duration_minutes' => null,
    ]);
});

test('the report page applies a date range filter', function () {
    $admin = User::factory()->admin()->create();

    Ticket::factory()->create([
        'created_at' => Carbon::parse('2026-06-10 09:00:00'),
    ]);
    Ticket::factory()->create([
        'created_at' => Carbon::parse('2026-06-20 09:00:00'),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.reports.index', [
            'year' => 2026,
            'month' => 6,
            'date_from' => '2026-06-10',
            'date_to' => '2026-06-12',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/reports/index')
            ->where('report.period.date_from', '2026-06-10')
            ->where('report.period.date_to', '2026-06-12')
            ->where('report.totals.created', 1),
        );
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

test('the report can be exported as excel', function () {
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
        ->assertDownload('laporan-tiket-2026-06.xlsx');

    expect($response->headers->get('content-type'))
        ->toBe('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $parts = ticketingXlsxParts($response);

    expect($parts['xl/workbook.xml'])
        ->toContain('<sheet name="Laporan"')
        ->and($parts['xl/worksheets/sheet1.xml'])
        ->toContain('Laporan Tiket IT')
        ->toContain('Juni 2026')
        ->toContain('Operasional')
        ->toContain('Jaringan');
});

test('the excel export applies the date range and includes sla and category recap columns', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Jaringan']);
    $department = Department::factory()->create(['name' => 'Operasional']);

    $completedAt = Carbon::parse('2026-06-10 12:00:00');

    Ticket::factory()->status(TicketStatus::Resolved)->create([
        'category_id' => $category->id,
        'department_id' => $department->id,
        'priority' => TicketPriority::Critical,
        'created_at' => Carbon::parse('2026-06-10 08:00:00'),
        'started_at' => Carbon::parse('2026-06-10 08:00:00'),
        'resolved_at' => $completedAt,
        'closed_at' => $completedAt,
    ]);

    Ticket::factory()->create([
        'category_id' => $category->id,
        'department_id' => $department->id,
        'created_at' => Carbon::parse('2026-06-20 08:00:00'),
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.reports.export', [
            'year' => 2026,
            'month' => 6,
            'date_from' => '2026-06-10',
            'date_to' => '2026-06-12',
        ]));

    $response->assertOk()
        ->assertDownload('laporan-tiket-2026-06.xlsx');

    $sheet = ticketingXlsxParts($response)['xl/worksheets/sheet1.xml'];

    expect($sheet)
        ->toContain('<is><t xml:space="preserve">Tiket dibuat</t></is></c><c r="B5"><v>1</v></c>')
        ->toContain('SLA terpenuhi')
        ->toContain('SLA tidak terpenuhi')
        ->toContain('SLA compliance (%)')
        ->toContain('<is><t xml:space="preserve">SLA compliance (%)</t></is></c><c r="B10"><v>100</v></c>')
        ->toContain('Rata-rata waktu respons')
        ->toContain('Rata-rata waktu penyelesaian')
        ->toContain('4 jam')
        ->toContain('Jumlah Pengerjaan')
        ->toContain('Rata-rata Waktu Penyelesaian');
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

test('the print page applies the date range and includes sla and category recap', function () {
    $admin = User::factory()->admin()->create();

    Ticket::factory()->create([
        'created_at' => Carbon::parse('2026-06-10 08:00:00'),
    ]);
    Ticket::factory()->create([
        'created_at' => Carbon::parse('2026-06-20 08:00:00'),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.reports.print', [
            'year' => 2026,
            'month' => 6,
            'date_from' => '2026-06-10',
            'date_to' => '2026-06-12',
        ]))
        ->assertOk()
        ->assertSee('Tiket dibuat: 1')
        ->assertSee('SLA terpenuhi:')
        ->assertSee('SLA compliance:')
        ->assertSee('Rata-rata waktu penyelesaian:')
        ->assertSee('Jumlah Pengerjaan')
        ->assertSee('Rata-rata Waktu Penyelesaian');
});

test('the admin report page receives the current monthly report', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.reports.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/reports/index')
            ->where('report.period.year', now()->year)
            ->where('report.period.month', now()->month),
        );
});

/**
 * Read the Open XML parts of a downloaded Excel workbook.
 *
 * @return array<string, string>
 */
function ticketingXlsxParts(TestResponse $response): array
{
    $baseResponse = $response->baseResponse;

    if (! $baseResponse instanceof BinaryFileResponse) {
        throw new RuntimeException('Respons bukan berkas Excel.');
    }

    $path = $baseResponse->getFile()->getPathname();

    expect($path)->toBeFile();

    $zip = new ZipArchive;

    expect($zip->open($path))->toBeTrue();

    $parts = [];

    foreach (['xl/workbook.xml', 'xl/worksheets/sheet1.xml'] as $part) {
        $contents = $zip->getFromName($part);

        if ($contents === false) {
            $zip->close();

            throw new RuntimeException('Bagian Excel tidak ditemukan: '.$part);
        }

        $parts[$part] = $contents;
    }

    $zip->close();

    return $parts;
}
