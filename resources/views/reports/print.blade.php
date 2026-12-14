<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap Absensi {{ $start_date }} - {{ $end_date }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 24px; color: #172033; font: 12px/1.4 Arial, sans-serif; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; }
        .toolbar button { border: 0; border-radius: 5px; padding: 10px 14px; background: #1f4e78; color: #fff; cursor: pointer; font-size: 14px; }
        .heading { border-bottom: 2px solid #1f4e78; padding-bottom: 12px; margin-bottom: 16px; }
        h1 { font-size: 22px; margin: 0 0 5px; }
        .muted { color: #5b6472; }
        .summary { display: flex; gap: 20px; margin: 16px 0; }
        .summary div { border: 1px solid #cbd5e1; padding: 8px 12px; min-width: 150px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #9aa4b2; padding: 6px 7px; text-align: left; }
        th { color: #fff; background: #1f4e78; font-weight: 700; }
        tr { break-inside: avoid; }
        thead { display: table-header-group; }
        .empty { text-align: center; padding: 24px; }
        @page { size: A4 landscape; margin: 12mm; }
        @media print {
            body { margin: 0; font-size: 10px; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .toolbar { display: none; }
            .heading { margin-bottom: 10px; }
            h1 { font-size: 18px; }
            th, td { padding: 4px 5px; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <span class="muted">Pada dialog cetak, pilih “Save as PDF” / “Simpan sebagai PDF” untuk menyimpan berkas PDF.</span>
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <header class="heading">
        <h1>Rekap Laporan Absensi</h1>
        <div>{{ \App\Http\Controllers\SettingController::getSettings()['school_name'] ?? 'SIFARA' }}</div>
        <div class="muted">Periode {{ $start_date }} s/d {{ $end_date }}
            @if($kelas) · Kelas {{ $kelas }} @endif
            @if($user_id) · Pengguna {{ $attendances->first()->user->name ?? 'Terpilih' }} @endif
        </div>
    </header>

    <section class="summary">
        <div><strong>Total hadir tepat waktu:</strong> {{ $totalHadir }}</div>
        <div><strong>Total terlambat:</strong> {{ $totalTerlambat }}</div>
        <div><strong>Total catatan:</strong> {{ $attendances->count() }}</div>
    </section>

    <table>
        <thead>
            <tr>
                <th>No</th><th>Tanggal</th><th>Waktu</th><th>Sesi</th><th>Nama</th><th>NIS/NIM</th><th>Kelas</th><th>Status</th><th>Perangkat</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attendances as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->date }}</td>
                    <td>{{ $item->time }}</td>
                    <td>{{ match($item->type) { 'masuk' => 'Masuk Pagi', 'istirahat' => 'Istirahat', 'pulang' => 'Pulang', default => ucfirst($item->type ?? 'masuk') } }}</td>
                    <td>{{ $item->user->name ?? '-' }}</td>
                    <td>{{ $item->user->nis_nim ?? '-' }}</td>
                    <td>{{ $item->user->kelas ?? '-' }}</td>
                    <td>{{ $item->status === 'terlambat' ? 'Terlambat' : 'Hadir' }}</td>
                    <td>{{ $item->device_name }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="empty">Tidak ada data absensi untuk filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
