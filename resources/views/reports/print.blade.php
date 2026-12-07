<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Tiket {{ $report['period']['label'] }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: ui-sans-serif, system-ui, sans-serif; color: #111827; margin: 0; padding: 32px; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        h2 { font-size: 15px; margin: 24px 0 8px; }
        p { margin: 0 0 8px; }
        .muted { color: #6b7280; font-size: 13px; }
        .actions { display: flex; gap: 12px; margin-bottom: 24px; }
        .actions button, .actions a { border: 1px solid #d1d5db; border-radius: 6px; background: #fff; padding: 8px 14px; font-size: 14px; cursor: pointer; text-decoration: none; color: #111827; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 7px 8px; text-align: left; }
        th { background: #f9fafb; }
        td.number, th.number { text-align: right; }
        .summary { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 24px; font-size: 14px; }
        @media print {
            body { padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="actions no-print">
        <button type="button" onclick="window.print()">Cetak</button>
        <a href="{{ route('admin.reports.index', ['year' => $report['period']['year'], 'month' => $report['period']['month']]) }}">Kembali ke laporan</a>
    </div>

    <h1>Laporan Tiket IT</h1>
    <p class="muted">Periode {{ $report['period']['label'] }}</p>

    <h2>Ringkasan</h2>
    <div class="summary">
        <div>Tiket dibuat: {{ $report['totals']['created'] }}</div>
        <div>Tiket selesai: {{ $report['totals']['resolved'] }}</div>
        <div>Tiket aktif: {{ $report['totals']['active'] }}</div>
        <div>
            Rata-rata waktu respons:
            {{ $report['response']['average_hours'] === null ? '-' : $report['response']['average_hours'].' jam' }}
        </div>
        <div>
            Rata-rata waktu penyelesaian:
            {{ $report['resolution']['average_hours'] === null ? '-' : $report['resolution']['average_hours'].' jam' }}
        </div>
    </div>

    <h2>Jumlah Tiket per Status</h2>
    <table>
        <thead><tr><th>Status</th><th class="number">Jumlah</th></tr></thead>
        <tbody>
            @foreach ($report['statusCounts'] as $status)
                <tr><td>{{ $status['label'] }}</td><td class="number">{{ $status['count'] }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2>Jumlah Tiket per Kategori</h2>
    <table>
        <thead><tr><th>Kategori</th><th class="number">Jumlah</th></tr></thead>
        <tbody>
            @foreach ($report['categories'] as $category)
                <tr><td>{{ $category['name'] }}</td><td class="number">{{ $category['count'] }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2>Jumlah Tiket per Departemen</h2>
    <table>
        <thead><tr><th>Departemen</th><th class="number">Jumlah</th></tr></thead>
        <tbody>
            @foreach ($report['departments'] as $department)
                <tr><td>{{ $department['name'] }}</td><td class="number">{{ $department['count'] }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <p class="muted" style="margin-top: 24px;">Dicetak {{ now()->locale('id')->translatedFormat('d F Y H:i') }}</p>
</body>
</html>
