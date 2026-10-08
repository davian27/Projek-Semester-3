@extends('layouts.admin')

@section('title', 'Dashboard Utama - SIFARA')

@section('styles')
<style>
    .dashboard-page { --dash-ink: #26364a; --dash-muted: #8190a3; --dash-blue: #547fb5; }
    .dashboard-page .dash-heading { color: var(--dash-ink); letter-spacing: -.04em; }
    .dashboard-page .dash-panel,
    .dashboard-page .dash-stat { border: 1px solid rgba(226, 234, 245, .9); border-radius: 20px; background: #fff; box-shadow: 0 12px 30px rgba(74, 98, 132, .07); }
    .dashboard-page .welcome-panel { min-height: 245px; overflow: hidden; position: relative; background: linear-gradient(120deg, #fff 0%, #fff 58%, #edf4ff 100%); }
    .dashboard-page .welcome-panel:after { content: ''; width: 230px; height: 230px; border-radius: 50%; background: rgba(96, 142, 206, .10); position: absolute; right: 3%; top: -58px; }
    .dashboard-page .welcome-illustration { position: absolute; right: 7%; bottom: 0; z-index: 1; width: 190px; height: 190px; display: grid; place-items: center; color: #6689b5; }
    .dashboard-page .welcome-illustration i { font-size: 8rem; filter: drop-shadow(0 12px 12px rgba(50, 80, 120, .13)); }
    .dashboard-page .welcome-copy { position: relative; z-index: 2; max-width: 68%; }
    .dashboard-page .dash-stat { min-height: 156px; transition: transform .2s ease, box-shadow .2s ease; }
    .dashboard-page .dash-stat:hover { transform: translateY(-3px); box-shadow: 0 16px 32px rgba(74, 98, 132, .12); }
    .dashboard-page .stat-icon { width: 48px; height: 48px; display: grid; place-items: center; border-radius: 15px; font-size: 1.35rem; }
    .dashboard-page .stat-number { color: var(--dash-ink); letter-spacing: -.04em; }
    .dashboard-page .notification-item { border: 1px solid #edf1f6; border-radius: 15px; padding: .85rem; background: #fff; }
    .dashboard-page .notification-icon { width: 38px; height: 38px; flex: 0 0 38px; display: grid; place-items: center; border-radius: 12px; }
    .dashboard-page .table thead th { color: #8996a8; font-size: .72rem; letter-spacing: .06em; text-transform: uppercase; font-weight: 700; white-space: nowrap; }
    .dashboard-page .table tbody td { padding-top: .95rem; padding-bottom: .95rem; }
    .dashboard-page .device-item { border: 1px solid #edf1f6; border-radius: 15px; padding: 1rem; }
    html[data-bs-theme="dark"] .dashboard-page { --dash-ink: #edf3fb; --dash-muted: #a9bad0; --dash-blue: #8bb8f0; }
    html[data-bs-theme="dark"] .dashboard-page .dash-panel,
    html[data-bs-theme="dark"] .dashboard-page .dash-stat {
        background: #172338;
        border-color: #334155;
        box-shadow: 0 12px 30px rgba(0, 0, 0, .18);
    }
    html[data-bs-theme="dark"] .dashboard-page .welcome-panel {
        background: linear-gradient(120deg, #172338 0%, #172338 58%, #20334c 100%);
    }
    html[data-bs-theme="dark"] .dashboard-page .dash-heading,
    html[data-bs-theme="dark"] .dashboard-page .stat-number { color: var(--dash-ink); }
    html[data-bs-theme="dark"] .dashboard-page .notification-item,
    html[data-bs-theme="dark"] .dashboard-page .device-item {
        background: #111c2f;
        border-color: #334155;
        color: #dbe5f1;
    }
    html[data-bs-theme="dark"] .dashboard-page .table thead th { color: #a9bad0; }
    html[data-bs-theme="dark"] .dashboard-page .table tbody td { color: #dbe5f1; }
    html[data-bs-theme="dark"] .dashboard-page .welcome-illustration { color: #8bb8f0; }
    @media (max-width: 767.98px) {
        .dashboard-page .welcome-copy { max-width: 100%; }
        .dashboard-page .welcome-illustration { opacity: .12; right: -10px; }
        .dashboard-page .welcome-panel { min-height: 220px; }
    }
</style>
@endsection

@section('content')
<div class="dashboard-page">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <div class="text-primary fw-semibold small mb-1"><i class="bi bi-grid-1x2-fill me-1"></i> RINGKASAN SISTEM</div>
            <h2 class="dash-heading fw-bold mb-1">Dashboard</h2>
            <p class="text-secondary mb-0">Pantau kehadiran dan perangkat SIFARA hari ini.</p>
        </div>
        <div class="text-secondary small bg-white border rounded-pill px-3 py-2 shadow-sm">
            <i class="bi bi-calendar3 me-2 text-primary"></i>{{ now()->translatedFormat('l, d F Y') }}
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-12 col-xl-8">
            <section class="dash-panel welcome-panel h-100 p-4 p-lg-5 d-flex align-items-center">
                <div class="welcome-copy">
                    <span class="badge rounded-pill text-bg-primary-subtle text-primary px-3 py-2 mb-3"><i class="bi bi-sun me-1"></i> Sistem absensi aktif</span>
                    <h2 class="dash-heading fw-bold mb-2">Halo, {{ Auth::user()->name ?? 'Admin' }}!</h2>
                    <p class="text-secondary mb-4">Bagaimana aktivitas absensi hari ini? Berikut ringkasan terbaru untuk {{ now()->translatedFormat('d F Y') }}.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('attendance.history') }}" class="btn btn-primary rounded-pill px-4"><i class="bi bi-calendar-check me-2"></i>Lihat absensi</a>
                        <a href="{{ route('rfid.index') }}" class="btn btn-light border rounded-pill px-4"><i class="bi bi-credit-card me-2 text-primary"></i>Registrasi RFID</a>
                    </div>
                </div>
                <div class="welcome-illustration d-none d-md-grid" aria-hidden="true"><i class="bi bi-person-vcard"></i></div>
            </section>
        </div>

        <div class="col-12 col-xl-4">
            <section class="dash-panel h-100 p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="dash-heading fw-bold mb-0">Notifikasi</h5>
                    <span class="small text-muted">Hari ini</span>
                </div>
                <div class="d-flex flex-column gap-2">
                    @if($terlambatHariIni > 0)
                        <div class="notification-item d-flex align-items-center gap-3">
                            <div class="notification-icon bg-warning-subtle text-warning"><i class="bi bi-clock-history"></i></div>
                            <div class="flex-grow-1"><div class="fw-semibold small">Siswa terlambat</div><div class="text-muted small">{{ $terlambatHariIni }} absensi tercatat terlambat</div></div>
                            <i class="bi bi-chevron-right text-muted small"></i>
                        </div>
                    @endif
                    @php
                        $offlineDevices = $activeDevices->filter(function ($device) {
                            return !$device->is_online;
                        })->count();
                    @endphp
                    @if($offlineDevices > 0)
                        <div class="notification-item d-flex align-items-center gap-3">
                            <div class="notification-icon bg-secondary-subtle text-secondary"><i class="bi bi-wifi-off"></i></div>
                            <div class="flex-grow-1"><div class="fw-semibold small">Perangkat offline</div><div class="text-muted small">{{ $offlineDevices }} perangkat tidak memperbarui status live</div></div>
                            <i class="bi bi-chevron-right text-muted small"></i>
                        </div>
                    @endif
                    @if($terlambatHariIni === 0 && $offlineDevices === 0)
                        <div class="notification-item d-flex align-items-center gap-3">
                            <div class="notification-icon bg-success-subtle text-success"><i class="bi bi-check2-circle"></i></div>
                            <div class="flex-grow-1"><div class="fw-semibold small">Semua berjalan baik</div><div class="text-muted small">Belum ada masalah absensi atau perangkat.</div></div>
                        </div>
                    @endif
                    <a href="{{ route('reports.index') }}" class="small text-primary text-decoration-none mt-1">Buka rekap absensi <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
            </section>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="dash-stat p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3"><span class="small fw-semibold text-secondary">TOTAL SISWA</span><span class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-people-fill"></i></span></div>
                <div class="stat-number display-6 fw-bold">{{ $totalUsers }}</div><div class="small text-muted mt-1">Terdaftar di sistem</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="dash-stat p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3"><span class="small fw-semibold text-secondary">ABSENSI BERHASIL</span><span class="stat-icon bg-success-subtle text-success"><i class="bi bi-shield-check"></i></span></div>
                <div class="stat-number display-6 fw-bold">{{ $absensiBerhasil }}</div><div class="small text-muted mt-1">{{ $hadirHariIni }} tepat waktu · {{ $terlambatHariIni }} terlambat</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="dash-stat p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3"><span class="small fw-semibold text-secondary">BELUM HADIR</span><span class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-person-clock"></i></span></div>
                <div class="stat-number display-6 fw-bold">{{ $belumHadir }}</div><div class="small text-muted mt-1">Dari {{ $totalUsers }} siswa</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="dash-stat p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3"><span class="small fw-semibold text-secondary">HADIR TEPAT WAKTU</span><span class="stat-icon bg-info-subtle text-info"><i class="bi bi-calendar-check-fill"></i></span></div>
                <div class="stat-number display-6 fw-bold">{{ $hadirHariIni }}</div><div class="small text-muted mt-1">Absensi berhasil tepat waktu</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-8">
            <section class="dash-panel h-100 overflow-hidden">
                <div class="d-flex justify-content-between align-items-center p-4 border-bottom">
                    <div><h5 class="dash-heading fw-bold mb-1">Absensi Terbaru</h5><p class="small text-muted mb-0">Aktivitas kehadiran terakhir</p></div>
                    <a href="{{ route('attendance.history') }}" class="btn btn-sm btn-light border rounded-pill px-3">Lihat semua <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light"><tr><th class="ps-4">Siswa</th><th>RFID</th><th>Wajah</th><th>Jam</th><th class="pe-4 text-center">Status</th></tr></thead>
                        <tbody>
                            @forelse($recentAttendances as $attendance)
                                <tr>
                                    <td class="ps-4"><div class="d-flex align-items-center gap-3"><div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 40px;height:40px">{{ strtoupper(substr($attendance->user->name ?? 'U', 0, 1)) }}</div><div><div class="fw-semibold text-dark">{{ $attendance->user->name ?? 'Pengguna Tidak Diketahui' }}</div><small class="text-muted">{{ $attendance->user->kelas ?? '-' }}</small></div></div></td>
                                    <td>@if($attendance->rfid_verified)<span class="small text-success"><i class="bi bi-check-circle-fill me-1"></i>{{ $attendance->rfid_uid }}</span>@else<span class="small text-danger">Gagal</span>@endif</td>
                                    <td>@if($attendance->face_verified)<span class="small text-success"><i class="bi bi-check-circle-fill me-1"></i>{{ number_format(($attendance->face_confidence ?? 0) * 100, 0) }}%</span>@else<span class="small text-danger"><i class="bi bi-x-circle-fill me-1"></i>Gagal</span>@endif</td>
                                    <td class="fw-semibold text-secondary">{{ $attendance->time }}</td>
                                    <td class="pe-4 text-center">@if($attendance->status === 'hadir')<span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">Hadir</span>@elseif($attendance->status === 'terlambat')<span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-2">Terlambat</span>@else<span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2">Ditolak</span>@endif</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-5"><i class="bi bi-calendar2-x fs-3 d-block mb-2"></i>Belum ada data absensi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-4">
            <section class="dash-panel h-100 p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3"><div><h5 class="dash-heading fw-bold mb-1">Perangkat Scanner</h5><p class="small text-muted mb-0">Status Live ESP32</p></div><span class="stat-icon bg-info-subtle text-info"><i class="bi bi-cpu-fill"></i></span></div>
                <div class="d-flex flex-column gap-2">
                    @forelse($activeDevices as $device)
                        <div class="device-item d-flex align-items-center justify-content-between gap-3">
                            <div class="min-w-0"><div class="fw-bold text-dark">{{ $device->device_code }}</div><div class="small text-muted text-truncate">{{ $device->device_name }}</div><div class="small text-muted mt-1"><i class="bi bi-clock me-1"></i>{{ $device->last_seen ? $device->last_seen->diffForHumans() : 'Belum pernah aktif' }}</div></div>
                            @if($device->is_online)<span class="badge bg-success-subtle text-success rounded-pill"><i class="bi bi-circle-fill me-1" style="font-size:.45rem"></i>Online</span>@else<span class="badge bg-danger-subtle text-danger rounded-pill"><i class="bi bi-circle-fill me-1" style="font-size:.45rem"></i>Offline</span>@endif
                        </div>
                    @empty
                        <div class="text-center text-muted py-4"><i class="bi bi-cpu fs-2 d-block mb-2"></i>Belum ada perangkat terdaftar.</div>
                    @endforelse
                </div>
                <a href="{{ route('devices.index') }}" class="btn btn-outline-primary rounded-pill w-100 mt-3"><i class="bi bi-gear me-2"></i>Kelola perangkat</a>
            </section>
        </div>
    </div>
</div>
@endsection
