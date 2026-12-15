<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

test('an admin can export all tickets as excel', function () {
    $this->travelTo(Carbon::parse('2026-06-10 10:00:00'));

    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Jaringan']);
    $department = Department::factory()->create(['name' => 'Operasional']);
    $ticket = Ticket::factory()->create([
        'category_id' => $category->id,
        'department_id' => $department->id,
        'title' => 'WiFi lantai dua mati',
        'location_text' => 'Gedung A lantai 2',
        'priority' => TicketPriority::High,
        'status' => TicketStatus::InProgress,
        'created_at' => Carbon::parse('2026-06-10 08:00:00'),
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.tickets.export'));

    $response->assertOk()
        ->assertDownload('data-tiket-2026-06-10_100000.xlsx');

    expect($response->headers->get('content-type'))
        ->toBe('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $parts = ticketExportXlsxParts($response);

    expect($parts['xl/workbook.xml'])
        ->toContain('<sheet name="Tiket"')
        ->and($parts['xl/worksheets/sheet1.xml'])
        ->toContain('Nomor Tiket')
        ->toContain('Ringkasan Penyelesaian')
        ->toContain($ticket->ticket_number)
        ->toContain('WiFi lantai dua mati')
        ->toContain('Gedung A lantai 2')
        ->toContain('Operasional')
        ->toContain('Jaringan')
        ->toContain('High')
        ->toContain('In Progress');
});

test('the ticket export applies the active filters', function () {
    $admin = User::factory()->admin()->create();

    Ticket::factory()->status(TicketStatus::Resolved)->create([
        'ticket_number' => 'IT-2026-000001',
    ]);
    Ticket::factory()->status(TicketStatus::Open)->create([
        'ticket_number' => 'IT-2026-000002',
    ]);

    $sheet = ticketExportXlsxParts(
        $this->actingAs($admin)->get(route('admin.tickets.export', [
            'status' => TicketStatus::Resolved->value,
        ])),
    )['xl/worksheets/sheet1.xml'];

    expect($sheet)
        ->toContain('IT-2026-000001')
        ->not->toContain('IT-2026-000002');
});

test('a regular user cannot export tickets', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.tickets.export'))
        ->assertForbidden();
});

test('a guest is redirected when attempting to export tickets', function () {
    $this->get(route('admin.tickets.export'))
        ->assertRedirect(route('login'));
});

/**
 * Read the Open XML parts of a downloaded Excel workbook.
 *
 * @return array<string, string>
 */
function ticketExportXlsxParts(TestResponse $response): array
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
