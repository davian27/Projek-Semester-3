@extends('layouts.admin')

@section('title', 'Registrasi Wajah - SIFARA')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Registrasi Wajah (Face Recognition)</h4>
        <p class="text-secondary small mb-0">Kelola pendaftaran dataset wajah untuk verifikasi presensi 1:1.</p>
    </div>
    <div>
        @if(($serviceHealth['status'] ?? 'offline') === 'online')
            <span class="badge bg-success-subtle text-success border border-success px-3 py-2">
                <i class="bi bi-cpu-fill me-1"></i> Python Face Service ONLINE
            </span>
        @else
            <span class="badge bg-danger-subtle text-danger border border-danger px-3 py-2" title="Pastikan service Python di port 5000 sudah berjalan">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> Python Face Service OFFLINE
            </span>
        @endif
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <form action="{{ route('face-registration.index') }}" method="GET" class="row g-3">
            <div class="col-12 col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-secondary"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Cari Nama, NIS, atau RFID..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-12 col-md-3">
                <select name="status" class="form-select">
                    <option value="">-- Semua Status Wajah --</option>
                    <option value="registered" {{ request('status') == 'registered' ? 'selected' : '' }}>Wajah Terdaftar</option>
                    <option value="unregistered" {{ request('status') == 'unregistered' ? 'selected' : '' }}>Belum Terdaftar</option>
                </select>
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-secondary w-100">Filter</button>
                <a href="{{ route('face-registration.index') }}" class="btn btn-outline-secondary">Reset</a>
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
                        <th>RFID UID</th>
                        <th>Status Wajah</th>
                        <th class="pe-4 text-end">Aksi Registrasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $index => $user)
                        <tr>
                            <td class="ps-4 text-secondary">{{ $users->firstItem() + $index }}</td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $user->name }}</div>
                                <small class="text-muted">{{ $user->kelas ?? '-' }}</small>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $user->nis_nim ?? '-' }}</span></td>
                            <td>
                                @if($user->rfid_uid)
                                    <span class="badge bg-success-subtle text-success font-monospace">{{ $user->rfid_uid }}</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">Belum Ada</span>
                                @endif
                            </td>
                            <td>
                                @if($user->face_registered)
                                    <span class="badge bg-success px-3 py-2"><i class="bi bi-check-circle me-1"></i> Terdaftar</span>
                                @else
                                    <span class="badge bg-warning text-dark px-3 py-2"><i class="bi bi-exclamation-triangle me-1"></i> Belum Terdaftar</span>
                                @endif
                            </td>
                            <td class="pe-4 text-end">
                                <a href="{{ route('face-registration.show', $user->id) }}" class="btn btn-sm {{ $user->face_registered ? 'btn-outline-secondary' : 'btn-primary' }}">
                                    <i class="bi bi-camera-fill me-1"></i> {{ $user->face_registered ? 'Tambah / Edit Foto Wajah' : 'MULAI REGISTRASI WAJAH' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Tidak ada pengguna ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end">
        {{ $users->links() }}
    </div>
</div>
@endsection
