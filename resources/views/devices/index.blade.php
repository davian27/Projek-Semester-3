@extends('layouts.admin')

@section('title', 'Perangkat Scanner ESP32 - SIFARA')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Monitoring Perangkat RFID Scanner</h4>
        <p class="text-secondary small mb-0">Status Live perangkat dan registrasi scanner absensi.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDeviceModal">
        <i class="bi bi-plus-lg me-1"></i> Tambah Perangkat
    </button>
</div>

<div class="card mb-4 border-start border-4 {{ $faceTestMode ? 'border-warning' : 'border-secondary' }}">
    <div class="card-body d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="bi bi-camera-video me-2" aria-hidden="true"></i>Uji pengenalan wajah melalui Android</h5>
            <p class="text-secondary small mb-0">Saat aktif, tap RFID baru akan membuka sesi uji di aplikasi Android. Hasil verifikasi dapat diulang selama sesi aktif dan tidak dicatat sebagai presensi.</p>
        </div>
        <form action="{{ route('devices.face-test-mode') }}" method="POST" class="d-flex align-items-center gap-3">
            @csrf
            <input type="hidden" name="face_test_mode" value="{{ $faceTestMode ? '0' : '1' }}">
            <span class="badge {{ $faceTestMode ? 'text-bg-warning' : 'text-bg-secondary' }}">{{ $faceTestMode ? 'MODE UJI AKTIF' : 'MODE UJI NONAKTIF' }}</span>
            <button type="submit" class="btn {{ $faceTestMode ? 'btn-outline-danger' : 'btn-warning' }}">
                {{ $faceTestMode ? 'Matikan uji' : 'Aktifkan uji' }}
            </button>
        </form>
    </div>
</div>

<div class="row g-4">
    @forelse($devices as $device)
        <div class="col-12 col-md-6 col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <span class="badge bg-light text-dark border font-monospace mb-1">{{ $device->device_code }}</span>
                            <h5 class="fw-bold text-dark mb-0">{{ $device->device_name }}</h5>
                        </div>
                        <div>
                            @if($device->is_online)
                                <span class="badge bg-success-subtle text-success border border-success px-3 py-2 rounded-pill">
                                    ● ONLINE
                                </span>
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger px-3 py-2 rounded-pill">
                                    ● OFFLINE
                                </span>
                            @endif
                        </div>
                    </div>

                    <ul class="list-group list-group-flush border-top border-bottom my-3">
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-secondary">Tipe Perangkat:</span>
                            <span class="fw-semibold">{{ $device->device_type }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-secondary">IP Address:</span>
                            <span class="fw-semibold font-monospace">{{ $device->ip_address ?? '127.0.0.1' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-secondary">Pembaruan Status Terakhir:</span>
                            <span class="fw-semibold text-dark">{{ $device->last_seen ? $device->last_seen->format('H:i:s d/m/Y') : 'Belum Pernah' }}</span>
                        </li>
                    </ul>

                    <div class="d-flex justify-content-end">
                        <form action="{{ route('devices.destroy', $device->id) }}" method="POST" onsubmit="return confirm('Hapus perangkat ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-trash me-1"></i> Hapus
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card card-body text-center py-5">
                <i class="bi bi-cpu fs-1 text-secondary mb-2"></i>
                <p class="text-muted">Belum ada perangkat scanner terdaftar. Klik tombol diatas untuk menambahkan ESP32.</p>
            </div>
        </div>
    @endforelse
</div>

<!-- Modal Tambah Device -->
<div class="modal fade" id="addDeviceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('devices.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Perangkat ESP32</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kode Perangkat (Device Code) <span class="text-danger">*</span></label>
                        <input type="text" name="device_code" class="form-control" placeholder="Contoh: ABSEN-01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Perangkat <span class="text-danger">*</span></label>
                        <input type="text" name="device_name" class="form-control" placeholder="Contoh: Scanner Gate Utama" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tipe Perangkat</label>
                        <input type="text" name="device_type" class="form-control" value="ESP32-RC522" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perangkat</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
