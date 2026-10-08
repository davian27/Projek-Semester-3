@extends('layouts.admin')

@section('title', 'Edit Pengguna - SIFARA')

@section('content')
<div class="mb-4">
    <a href="{{ route('users.index') }}" class="btn btn-sm btn-light border me-2">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
    <h4 class="fw-bold d-inline align-middle">Edit Pengguna: {{ $user->name }}</h4>
</div>

<div class="card shadow-sm border-0 max-w-xl">
    <div class="card-body p-4">
        @if($errors->any())
            <div class="alert alert-danger mb-4">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('users.update', $user->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">Username <span class="text-danger">*</span></label>
                    <input type="text" name="username" class="form-control" value="{{ old('username', $user->username) }}" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">Password Baru (Kosongkan jika tidak diubah)</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">Role / Peran <span class="text-danger">*</span></label>
                    <select name="role" class="form-select" required>
                        <option value="user" {{ old('role', $user->role) == 'user' ? 'selected' : '' }}>Siswa / User</option>
                        <option value="admin" {{ old('role', $user->role) == 'admin' ? 'selected' : '' }}>Administrator</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">NIS / NIM</label>
                    <input type="text" name="nis_nim" class="form-control" value="{{ old('nis_nim', $user->nis_nim) }}">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">Kelas / Rombel</label>
                    <input type="text" name="kelas" class="form-control" value="{{ old('kelas', $user->kelas) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">Nomor HP / WA</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">RFID Card UID</label>
                    <input type="text" name="rfid_uid" class="form-control" value="{{ old('rfid_uid', $user->rfid_uid) }}" placeholder="Contoh: 93A12B04">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">Ganti Foto Profil</label>
                    <input type="file" name="profile_photo" class="form-control" accept="image/*">
                    @if($user->profile_photo)
                        <div class="mt-3 d-flex align-items-center gap-3">
                            @if(Storage::disk('public')->exists($user->profile_photo))
                                <img src="{{ Storage::disk('public')->url($user->profile_photo) }}" alt="Foto profil {{ $user->name }}" class="rounded border" style="width: 64px; height: 64px; object-fit: cover;">
                            @else
                                <span class="small text-warning">File foto profil tidak ditemukan.</span>
                            @endif
                            <button type="submit" form="delete-profile-photo-form" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-trash me-1"></i> Hapus Foto Profil
                            </button>
                        </div>
                    @else
                        <small class="form-text text-muted">Belum ada foto profil.</small>
                    @endif
                </div>
            </div>

            <hr class="my-4">

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('users.index') }}" class="btn btn-light border">Batal</a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Perbarui Data</button>
            </div>
        </form>
        @if($user->profile_photo)
            <form id="delete-profile-photo-form" action="{{ route('users.profile-photo.destroy', $user) }}" method="POST" onsubmit="return confirm('Hapus foto profil pengguna ini?')" class="d-none">
                @csrf
                @method('DELETE')
            </form>
        @endif
    </div>
</div>
@endsection
