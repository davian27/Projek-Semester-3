@extends('layouts.admin')

@section('title', 'Pengaturan Jam Absensi - SIFARA')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Jadwal Absensi</h4>
        <p class="text-secondary small mb-0">Atur waktu sesi masuk, istirahat, pulang, dan batas keterlambatan.</p>
    </div>
    <a href="{{ route('settings.attendance') }}" class="btn btn-outline-primary">
        <i class="bi bi-display me-1"></i> Edit Halaman Attendance
    </a>
</div>

<div class="row g-4">
    <div class="col-12 col-xl-7">
        <section class="card h-100">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Jam Presensi</h5>
            </div>
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <strong>Jadwal belum tersimpan.</strong>
                        <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <form action="{{ route('settings.update') }}" method="POST">
                    @csrf
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="jam_masuk" class="form-label fw-semibold">Jam Masuk</label>
                            <input type="time" id="jam_masuk" name="jam_masuk" class="form-control @error('jam_masuk') is-invalid @enderror" value="{{ old('jam_masuk', $settings['jam_masuk'] ?? '07:30') }}" required>
                            @error('jam_masuk')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="jam_istirahat" class="form-label fw-semibold">Jam Istirahat</label>
                            <input type="time" id="jam_istirahat" name="jam_istirahat" class="form-control @error('jam_istirahat') is-invalid @enderror" value="{{ old('jam_istirahat', $settings['jam_istirahat'] ?? '12:00') }}" required>
                            @error('jam_istirahat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="jam_pulang" class="form-label fw-semibold">Jam Pulang</label>
                            <input type="time" id="jam_pulang" name="jam_pulang" class="form-control @error('jam_pulang') is-invalid @enderror" value="{{ old('jam_pulang', $settings['jam_pulang'] ?? '16:00') }}" required>
                            @error('jam_pulang')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="toleransi_terlambat" class="form-label fw-semibold">Toleransi Keterlambatan</label>
                            <div class="input-group">
                                <input type="number" id="toleransi_terlambat" name="toleransi_terlambat" class="form-control @error('toleransi_terlambat') is-invalid @enderror" min="0" max="120" value="{{ old('toleransi_terlambat', $settings['toleransi_terlambat'] ?? 30) }}" required>
                                <span class="input-group-text">Menit</span>
                            </div>
                            @error('toleransi_terlambat')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            <div class="form-text">Default 30 menit. Setelah batas ini, sesi ditutup dan absensi tidak dapat dicatat.</div>
                        </div>
                    </div>

                    <div class="alert alert-primary border-0 bg-primary-subtle text-primary-emphasis small mt-4 mb-4">
                        <div class="fw-bold mb-1"><i class="bi bi-info-circle-fill me-1"></i> Cara penentuan sesi</div>
                        <ul class="mb-0 ps-3">
                            <li>Sesi Masuk Pagi, Istirahat, atau Pulang dipilih dari jadwal yang paling dekat dengan waktu tap RFID.</li>
                            <li>Setelah jam sesi, absensi masih diterima sampai batas toleransi dan berstatus <strong>terlambat</strong>.</li>
                            <li>Jika waktu tap melewati batas toleransi, sesi ditutup dan absensi tidak dicatat.</li>
                            <li>Satu pengguna hanya dapat mencatat satu absensi untuk setiap sesi pada hari yang sama.</li>
                        </ul>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Simpan Jadwal</button>
                    </div>
                </form>
            </div>
        </section>
    </div>

    <div class="col-12 col-xl-5">
        <div class="d-flex flex-column gap-4">
            <section class="card">
                <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0"><i class="bi bi-cpu me-2 text-primary"></i>Python Face Recognition Service</h6></div>
                <div class="card-body">
                    <label class="form-label text-secondary small mb-1">Service URL</label>
                    <input type="text" class="form-control form-control-sm font-monospace mb-3" value="{{ $pythonUrl }}" readonly>
                    <div class="d-flex justify-content-between align-items-center border rounded p-3 mb-3">
                        <span class="fw-semibold small">Status Service</span>
                        @if(($pythonStatus['status'] ?? 'offline') === 'online')
                            <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>ONLINE</span>
                        @else
                            <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>OFFLINE</span>
                        @endif
                    </div>
                    <div class="alert alert-info small mb-0"><i class="bi bi-info-circle me-1"></i>Jalankan dengan <code>python face-service/app.py</code>.</div>
                </div>
            </section>

            <section class="card">
                <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0"><i class="bi bi-broadcast me-2 text-primary"></i>REST API ESP32</h6></div>
                <div class="card-body">
                    <label class="form-label text-secondary small mb-1">POST RFID Scan</label>
                    <input type="text" class="form-control form-control-sm font-monospace mb-3" value="{{ url('/api/rfid/scan') }}" readonly>
                    <label class="form-label text-secondary small mb-1">POST Pembaruan Status Live Perangkat</label>
                    <input type="text" class="form-control form-control-sm font-monospace" value="{{ url('/api/device/heartbeat') }}" readonly>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
