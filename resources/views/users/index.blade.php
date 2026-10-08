@extends('layouts.admin')

@section('title', 'Data Pengguna - SIFARA')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Data Pengguna & Siswa</h4>
        <p class="text-secondary small mb-0">Kelola informasi pengguna, role, RFID UID, dan status pendaftaran wajah.</p>
    </div>
    <a href="{{ route('users.create') }}" class="btn btn-primary shadow-sm">
        <i class="bi bi-person-plus-fill me-1"></i> Tambah Pengguna
    </a>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <form action="{{ route('users.index') }}" method="GET" class="row g-3">
            <div class="col-12 col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-secondary"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Cari Nama, NIS, Kelas, atau RFID..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-12 col-md-3">
                <select name="role" class="form-select">
                    <option value="">-- Semua Role --</option>
                    <option value="user" {{ request('role') == 'user' ? 'selected' : '' }}>Siswa / User</option>
                    <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Administrator</option>
                </select>
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-secondary w-100">Filter</button>
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Reset</a>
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
                        <th>Pengguna</th>
                        <th>NIS/NIM</th>
                        <th>Kelas</th>
                        <th>Role</th>
                        <th>RFID UID</th>
                        <th>Registrasi Wajah</th>
                        <th class="pe-4 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $index => $user)
                        <tr>
                            <td class="ps-4 text-secondary">{{ $users->firstItem() + $index }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary text-white rounded-circle me-3 d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-dark">{{ $user->name }}</div>
                                        <small class="text-muted">{{ $user->email }} | {{ $user->username }}</small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $user->nis_nim ?? '-' }}</span></td>
                            <td>{{ $user->kelas ?? '-' }}</td>
                            <td>
                                @if($user->isAdmin())
                                    <span class="badge bg-purple-subtle text-purple border border-purple">Admin</span>
                                @else
                                    <span class="badge bg-info-subtle text-info">Siswa</span>
                                @endif
                            </td>
                            <td>
                                @if($user->rfid_uid)
                                    <span class="badge bg-success-subtle text-success border border-success"><i class="bi bi-credit-card me-1"></i>{{ $user->rfid_uid }}</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">Belum Ada</span>
                                @endif
                            </td>
                            <td>
                                @if($user->face_registered)
                                    <span class="badge bg-success-subtle text-success"><i class="bi bi-check-circle me-1"></i> Terdaftar</span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning"><i class="bi bi-exclamation-circle me-1"></i> Belum</span>
                                @endif
                            </td>
                            <td class="pe-4 text-end">
                                <div class="btn-group">
                                    <a href="{{ route('face-registration.show', $user->id) }}" class="btn btn-sm btn-light border text-primary" title="Registrasi Wajah">
                                        <i class="bi bi-person-bounding-box"></i>
                                    </a>
                                    <a href="{{ route('users.edit', $user->id) }}" class="btn btn-sm btn-light border text-secondary" title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">Data pengguna tidak ditemukan.</td>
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
