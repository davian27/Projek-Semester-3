@extends('layouts.admin')

@section('title', 'Tambah Pengguna - SIFARA')

@section('content')
<div class="mb-4">
    <a href="{{ route('users.index') }}" class="btn btn-sm btn-light border me-2">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
    <h4 class="fw-bold d-inline align-middle">Tambah Pengguna Baru</h4>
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

        <form action="{{ route('users.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">Username <span class="text-danger">*</span></label>
                    <input type="text" name="username" class="form-control" value="{{ old('username') }}" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">Password <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">Role / Peran <span class="text-danger">*</span></label>
                    <select name="role" class="form-select" required>
                        <option value="user" {{ old('role') == 'user' ? 'selected' : '' }}>Siswa / User</option>
                        <option value="admin" {{ old('role') == 'admin' ? 'selected' : '' }}>Administrator</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">NIS / NIM</label>
                    <input type="text" name="nis_nim" class="form-control" value="{{ old('nis_nim') }}" placeholder="Contoh: 230001">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">Kelas / Rombel</label>
                    <input type="text" name="kelas" class="form-control" value="{{ old('kelas') }}" placeholder="Contoh: XII RPL 1">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">Nomor HP / WA</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="081234567890">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">RFID Card UID (Opsional)</label>
                    <input type="text" name="rfid_uid" class="form-control" value="{{ old('rfid_uid') }}" placeholder="Contoh: 93A12B04">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-secondary">Foto Profil (Opsional)</label>
                    <input type="file" name="profile_photo" class="form-control" accept="image/*">
                </div>
            </div>

            <hr class="my-4">

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('users.index') }}" class="btn btn-light border">Batal</a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>
@endsection
