@extends('layouts.admin')

@section('title', 'Data Riwayat Absensi - SIFARA')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Riwayat & Data Absensi</h4>
        <p class="text-secondary small mb-0">Daftar lengkap catatan absensi verifikasi RFID dan Pengenalan Wajah.</p>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <form action="{{ route('attendance.history') }}" method="GET" class="row g-3">
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-secondary">Pencarian</label>
                <input type="text" name="search" class="form-control" placeholder="Nama, NIS, atau RFID..." value="{{ request('search') }}">
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold text-secondary">Tanggal</label>
                <input type="date" name="date" class="form-control" value="{{ request('date') }}">
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold text-secondary">Kelas</label>
                <select name="kelas" class="form-select">
                    <option value="">-- Semua --</option>
                    @foreach($kelases as $k)
                        <option value="{{ $k }}" {{ request('kelas') == $k ? 'selected' : '' }}>{{ $k }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold text-secondary">Status</label>
                <select name="status" class="form-select">
                    <option value="">-- Semua --</option>
                    <option value="hadir" {{ request('status') == 'hadir' ? 'selected' : '' }}>Hadir</option>
                    <option value="terlambat" {{ request('status') == 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                    <option value="ditolak" {{ request('status') == 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter me-1"></i> Filter</button>
                <a href="{{ route('attendance.history') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">No</th>
                        <th>Nama Pengguna</th>
                        <th>NIS/NIM</th>
                        <th>RFID Card</th>
                        <th>Verifikasi Wajah</th>
                        <th>Waktu Presensi</th>
                        <th>Sesi Absensi</th>
                        <th class="pe-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $index => $item)
                        <tr>
                            <td class="ps-4 text-secondary">{{ $attendances->firstItem() + $index }}</td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $item->user->name ?? 'Pengguna Dihapus' }}</div>
                                <small class="text-muted">{{ $item->user->kelas ?? '-' }}</small>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $item->user->nis_nim ?? '-' }}</span></td>
                            <td>
                                @if($item->rfid_verified)
                                    <span class="badge bg-success-subtle text-success font-monospace"><i class="bi bi-check-circle me-1"></i> {{ $item->rfid_uid }}</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger"><i class="bi bi-x-circle me-1"></i> Gagal</span>
                                @endif
                            </td>
                            <td>
                                @if($item->face_verified)
                                    <span class="badge bg-success-subtle text-success"><i class="bi bi-shield-check me-1"></i> {{ number_format(($item->face_confidence ?? 0) * 100, 1) }}%</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger" title="{{ $item->notes }}"><i class="bi bi-shield-x me-1"></i> Ditolak</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $item->time }}</div>
                                <small class="text-muted">{{ \Carbon\Carbon::parse($item->date)->isoFormat('D MMM Y') }}</small>
                            </td>
                            <td><span class="badge bg-primary-subtle text-primary">{{ match($item->type) { 'masuk' => 'Masuk Pagi', 'istirahat' => 'Istirahat', 'pulang' => 'Pulang', default => ucfirst($item->type ?? 'masuk') } }}</span></td>
                            <td class="pe-4 text-center">
                                @if($item->status === 'hadir')
                                    <span class="badge bg-success px-3 py-2">Hadir</span>
                                @elseif($item->status === 'terlambat')
                                    <span class="badge bg-warning text-dark px-3 py-2">Terlambat</span>
                                @else
                                    <span class="badge bg-danger px-3 py-2">Ditolak</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">Data riwayat absensi tidak ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end">
        {{ $attendances->links() }}
    </div>
</div>
@endsection
