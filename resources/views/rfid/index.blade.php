@extends('layouts.admin')

@section('title', 'Registrasi RFID - SIFARA')

@section('content')
<div class="mb-4">
    <h4 class="fw-bold mb-1">Registrasi Kartu RFID</h4>
    <p class="text-secondary small mb-0">Hubungkan kartu RFID RC522 dengan data pengguna / siswa.</p>
</div>

<div class="row g-4">
    <!-- Form Registrasi RFID -->
    <div class="col-12 col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-credit-card-2-front me-2 text-primary"></i>Hubungkan Kartu Baru</h6>
                <span class="badge bg-success-subtle text-success border border-success"><i class="bi bi-broadcast me-1"></i> Auto-Scan Aktif</span>
            </div>
            <div class="card-body">
                <div id="auto-scan-alert" class="alert alert-info small py-2 mb-3">
                    <i class="bi bi-info-circle-fill me-1"></i> <strong>Fitur Auto-Scan:</strong> Tempelkan kartu RFID pada ESP32, nomor UID akan otomatis terisi di bawah!
                </div>

                <form action="{{ route('rfid.assign') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-secondary">Pilih Pengguna <span class="text-danger">*</span></label>
                        <select name="user_id" id="user_id_select" class="form-select select2" data-placeholder="-- Cari & Pilih Siswa / Pengguna --" required>
                            <option value=""></option>
                            @foreach($usersWithoutRfid as $u)
                                <option value="{{ $u->id }}">
                                    {{ $u->name }} ({{ $u->nis_nim ?? $u->username }}) - {{ $u->kelas ?? 'Umum' }} {{ $u->rfid_uid ? '[RFID: ' . $u->rfid_uid . ']' : '[Belum ada RFID]' }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted fs-7">Pilih pengguna untuk mendaftarkan atau memperbarui kartu RFID.</small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold text-secondary">RFID UID Card <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-broadcast text-primary"></i></span>
                            <input type="text" id="rfid_uid_input" name="rfid_uid" class="form-control font-monospace fs-5 fw-bold" placeholder="Tempelkan kartu ke ESP32..." required>
                        </div>
                        <small class="text-muted fs-7">Otomatis terisi saat kartu ditempelkan di ESP32.</small>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-link-45deg me-1"></i> Hubungkan Kartu RFID
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Tabel Pengguna dengan RFID -->
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-card-checklist me-2 text-primary"></i>Daftar Pengguna & RFID Terdaftar</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Nama</th>
                                <th>NIS/NIM</th>
                                <th>Kelas</th>
                                <th>RFID UID</th>
                                <th class="pe-4 text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($registeredUsers as $user)
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold text-dark">{{ $user->name }}</div>
                                    </td>
                                    <td><span class="badge bg-light text-dark border">{{ $user->nis_nim ?? '-' }}</span></td>
                                    <td>{{ $user->kelas ?? '-' }}</td>
                                    <td><span class="badge bg-success-subtle text-success border border-success font-monospace px-3 py-2 fs-6">{{ $user->rfid_uid }}</span></td>
                                    <td class="pe-4 text-end">
                                        <form action="{{ route('rfid.unassign', $user->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin melepas kartu RFID ini?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash me-1"></i> Lepas RFID
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">Belum ada pengguna dengan RFID terdaftar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white d-flex justify-content-end">
                {{ $registeredUsers->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    // Realtime Auto-Scan Listener for RFID Assignment
    let lastScanId = null;
    const pageOpenedTime = Math.floor(Date.now() / 1000);

    setInterval(async () => {
        try {
            const res = await fetch("{{ route('rfid.latest-scan') }}", { cache: 'no-store' });
            const data = await res.json();
            if (data.found && data.rfid_uid && data.scan_id !== lastScanId && data.created_at_timestamp >= (pageOpenedTime - 2)) {
                lastScanId = data.scan_id;
                const input = document.getElementById('rfid_uid_input');
                input.value = data.rfid_uid;
                input.classList.add('is-valid');
                
                const alertBox = document.getElementById('auto-scan-alert');
                alertBox.className = 'alert alert-success small py-2 mb-3 fw-semibold';
                alertBox.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i> Kartu RFID (${data.rfid_uid}) baru saja terdeteksi dari ESP32! Pilih siswa lalu klik "Hubungkan Kartu RFID".`;
            }
        } catch (e) {
            console.log('Auto-scan listener error', e);
        }
    }, 1000);
</script>
@endsection
