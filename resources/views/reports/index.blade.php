@extends('layouts.admin')

@section('title', 'Rekap Absensi - SIFARA')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Rekap Laporan Absensi</h4>
        <p class="text-secondary small mb-0">Filter rentang tanggal dan cetak rekapitulasi kehadiran siswa/pengguna.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('reports.export.excel', request()->query()) }}" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
        </a>
        <a href="{{ route('reports.print', request()->query()) }}" class="btn btn-outline-secondary" target="_blank" rel="noopener">
            <i class="bi bi-file-earmark-pdf me-1"></i> Cetak / Simpan PDF
        </a>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4 d-print-none">
    <div class="card-body">
        <form action="{{ route('reports.index') }}" method="GET" class="row g-3">
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-secondary">Tanggal Mulai</label>
                <input type="date" name="start_date" class="form-control" value="{{ $startDate }}">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-secondary">Tanggal Akhir</label>
                <input type="date" name="end_date" class="form-control" value="{{ $endDate }}">
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold text-secondary">Kelas</label>
                <select name="kelas" class="form-select select2" data-placeholder="-- Semua Kelas --">
                    <option value=""></option>
                    @foreach($kelases as $k)
                        <option value="{{ $k }}" {{ $kelas == $k ? 'selected' : '' }}>{{ $k }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold text-secondary">Pengguna</label>
                <select name="user_id" class="form-select select2" data-placeholder="-- Cari Pengguna --">
                    <option value=""></option>
                    @foreach($usersList as $u)
                        <option value="{{ $u->id }}" {{ $userId == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-6">
        <div class="p-3 bg-success-subtle rounded border border-success text-center">
            <div class="text-success small fw-bold">TOTAL HADIR TEPAT WAKTU</div>
            <div class="fs-2 fw-bold text-success">{{ $totalHadir }}</div>
        </div>
    </div>
    <div class="col-6 col-md-6">
        <div class="p-3 bg-warning-subtle rounded border border-warning text-center">
            <div class="text-warning-emphasis small fw-bold">TOTAL TERLAMBAT</div>
            <div class="fs-2 fw-bold text-warning-emphasis">{{ $totalTerlambat }}</div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="fw-bold mb-0">Rincian Laporan Absensi Periode ({{ $startDate }} s/d {{ $endDate }})</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Waktu</th>
                        <th>Sesi Absensi</th>
                        <th>Nama Pengguna</th>
                        <th>NIS/NIM</th>
                        <th>Kelas</th>
                        <th>Status</th>
                        <th>Perangkat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $item->date }}</td>
                            <td>{{ $item->time }}</td>
                            <td>{{ match($item->type) { 'masuk' => 'Masuk Pagi', 'istirahat' => 'Istirahat', 'pulang' => 'Pulang', default => ucfirst($item->type ?? 'masuk') } }}</td>
                            <td class="fw-semibold">{{ $item->user->name ?? '-' }}</td>
                            <td>{{ $item->user->nis_nim ?? '-' }}</td>
                            <td>{{ $item->user->kelas ?? '-' }}</td>
                            <td>
                                @if($item->status === 'hadir')
                                    <span class="badge bg-success">Hadir</span>
                                @elseif($item->status === 'terlambat')
                                    <span class="badge bg-warning text-dark">Terlambat</span>
                                @else
                                    <span class="badge bg-danger">Ditolak</span>
                                @endif
                            </td>
                            <td class="small text-secondary">{{ $item->device_name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">Tidak ada data absensi untuk filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
