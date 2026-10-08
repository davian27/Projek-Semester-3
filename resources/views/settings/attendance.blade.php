@extends('layouts.admin')

@section('title', 'Edit Halaman Attendance - SIFARA')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Edit Halaman Attendance</h4>
        <p class="text-secondary small mb-0">Atur identitas sekolah dan informasi yang terlihat pada layar kiosk.</p>
    </div>
    <a href="{{ route('settings.index') }}" class="btn btn-outline-primary">
        <i class="bi bi-clock-history me-1"></i> Atur Jam Absensi
    </a>
</div>

<section class="card">
    <div class="card-header bg-white py-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-display me-2 text-primary"></i>Konten Kiosk Attendance</h5>
    </div>
    <div class="card-body">
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Perubahan belum tersimpan.</strong>
                <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form action="{{ route('settings.attendance.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <h6 class="fw-bold mb-3"><i class="bi bi-mortarboard me-2 text-primary"></i>Identitas Sekolah</h6>
            <div class="row g-3 mb-4">
                <div class="col-12 col-lg-6">
                    <label for="school_name" class="form-label fw-semibold">Nama Sekolah</label>
                    <input id="school_name" name="school_name" class="form-control @error('school_name') is-invalid @enderror" value="{{ old('school_name', $settings['school_name'] ?? '') }}" maxlength="120" required>
                    @error('school_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-lg-6">
                    <label for="school_tagline" class="form-label fw-semibold">Tagline Sekolah</label>
                    <input id="school_tagline" name="school_tagline" class="form-control" value="{{ old('school_tagline', $settings['school_tagline'] ?? '') }}" maxlength="180" placeholder="Berprestasi • Berkarakter • Berdaya Saing">
                </div>
                <div class="col-12">
                    <label for="school_slogan" class="form-label fw-semibold">Slogan</label>
                    <input id="school_slogan" name="school_slogan" class="form-control" value="{{ old('school_slogan', $settings['school_slogan'] ?? '') }}" maxlength="180" placeholder="Disiplin Hari Ini, Sukses di Masa Depan">
                </div>
                <div class="col-12 col-md-6">
                    <label for="school_logo" class="form-label fw-semibold">Logo Sekolah</label>
                    <input id="school_logo" name="school_logo" type="file" class="form-control @error('school_logo') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
                    @if(!empty($settings['school_logo']))
                        <div class="mt-2 d-flex align-items-center gap-3">
                            <img src="{{ '/storage/' . ltrim($settings['school_logo'], '/') }}" alt="Logo sekolah" class="rounded border bg-primary p-1" style="width:64px;height:64px;object-fit:contain">
                            <label class="form-check-label small"><input class="form-check-input me-1" type="checkbox" name="remove_school_logo" value="1"> Hapus logo</label>
                        </div>
                    @endif
                    @error('school_logo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-6">
                    <label for="kiosk_background" class="form-label fw-semibold">Background Attendance</label>
                    <input id="kiosk_background" name="kiosk_background" type="file" class="form-control @error('kiosk_background') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
                    @if(!empty($settings['kiosk_background']))
                        <div class="mt-2 d-flex align-items-center gap-3">
                            <img src="{{ '/storage/' . ltrim($settings['kiosk_background'], '/') }}" alt="Background attendance" class="rounded border" style="width:112px;height:64px;object-fit:cover">
                            <label class="form-check-label small"><input class="form-check-input me-1" type="checkbox" name="remove_kiosk_background" value="1"> Hapus background</label>
                        </div>
                    @endif
                    @error('kiosk_background')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    <div class="form-text">Format JPG, PNG, atau WebP. Maksimal 5 MB.</div>
                </div>
            </div>

            <hr class="my-4">
            <h6 class="fw-bold mb-1"><i class="bi bi-megaphone me-2 text-primary"></i>Informasi Terbaru</h6>
            <p class="text-secondary small mb-3">Isi maksimal tiga informasi. Baris tanpa judul tidak ditampilkan.</p>
            <div class="row g-3">
                @foreach($settings['announcements'] as $index => $announcement)
                    @php
                        $publishedValue = !empty($announcement['published_at'])
                            ? \Carbon\Carbon::parse($announcement['published_at'])->format('Y-m-d\\TH:i')
                            : '';
                    @endphp
                    <div class="col-12 col-xl-4">
                        <div class="h-100 border rounded-3 p-3 bg-light">
                            <div class="small fw-bold text-primary mb-3">Informasi {{ $index + 1 }}</div>
                            <div class="mb-3">
                                <label class="form-label small">Kategori</label>
                                <select name="announcements[{{ $index }}][category]" class="form-select">
                                    @foreach(['Pengumuman', 'Kegiatan Sekolah', 'Informasi'] as $category)
                                        <option value="{{ $category }}" {{ old("announcements.$index.category", $announcement['category'] ?? 'Informasi') === $category ? 'selected' : '' }}>{{ $category }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small">Judul</label>
                                <input name="announcements[{{ $index }}][title]" class="form-control @error("announcements.$index.title") is-invalid @enderror" value="{{ old("announcements.$index.title", $announcement['title'] ?? '') }}" maxlength="120">
                                @error("announcements.$index.title")<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label small">Isi informasi</label>
                                <textarea name="announcements[{{ $index }}][body]" class="form-control" rows="3" maxlength="240">{{ old("announcements.$index.body", $announcement['body'] ?? '') }}</textarea>
                            </div>
                            <div>
                                <label class="form-label small">Tanggal dan waktu</label>
                                <input type="datetime-local" name="announcements[{{ $index }}][published_at]" class="form-control" value="{{ old("announcements.$index.published_at", $publishedValue) }}">
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4">
                <p class="text-secondary small mb-0">Perubahan terlihat pada halaman attendance setelah disimpan.</p>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Simpan Tampilan Attendance</button>
            </div>
        </form>
    </div>
</section>
@endsection
