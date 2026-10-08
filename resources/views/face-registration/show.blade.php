@extends('layouts.admin')

@section('title', 'Registrasi Wajah - ' . $user->name)

@section('content')
<div class="mb-4">
    <a href="{{ route('face-registration.index') }}" class="btn btn-sm btn-light border me-2">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
    <h4 class="fw-bold d-inline align-middle">Registrasi Wajah: {{ $user->name }}</h4>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body py-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
            <span><i class="bi bi-person-fill text-primary me-1"></i>Admin pilih user</span><i class="bi bi-arrow-right text-muted"></i>
            <span><i class="bi bi-camera-fill text-primary me-1"></i>Kamera HP - 1-3 foto</span><i class="bi bi-arrow-right text-muted"></i>
            <span><i class="bi bi-braces text-primary me-1"></i>Laravel API</span><i class="bi bi-arrow-right text-muted"></i>
            <span><i class="bi bi-cpu-fill text-primary me-1"></i>Python Face Recognition</span><i class="bi bi-arrow-right text-muted"></i>
            <span><i class="bi bi-file-earmark-binary text-primary me-1"></i>user_{{ $user->id }}.npy</span><i class="bi bi-arrow-right text-muted"></i>
            <span><i class="bi bi-database-check text-primary me-1"></i>face_registrations</span><i class="bi bi-arrow-right text-muted"></i>
            @if($user->face_registered)
                <span id="registration-flow-status" class="badge bg-success-subtle text-success"><i class="bi bi-check-circle-fill me-1"></i>Terdaftar</span>
            @else
                <span id="registration-flow-status" class="badge bg-warning-subtle text-warning-emphasis"><i class="bi bi-hourglass-split me-1"></i>Belum terdaftar</span>
            @endif
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <div>
            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-images me-2 text-primary"></i>Foto Wajah Terdaftar</h6>
            <small class="text-muted">Gunakan foto ini untuk meninjau data referensi sebelum menambah foto baru.</small>
        </div>
        <span class="badge bg-light text-secondary border">{{ $facePhotos->count() }} foto</span>
    </div>
    <div class="card-body">
        @if($facePhotos->isNotEmpty())
            <div class="d-flex flex-wrap gap-3">
                @foreach($facePhotos as $index => $photo)
                    <a href="{{ $photo['url'] }}" target="_blank" rel="noopener" class="text-decoration-none text-secondary text-center">
                        <img src="{{ $photo['url'] }}" alt="Foto wajah {{ $user->name }} nomor {{ $index + 1 }}" class="rounded border shadow-sm" style="width: 120px; height: 120px; object-fit: cover;">
                        <small class="d-block mt-1">Foto {{ $index + 1 }}</small>
                    </a>
                @endforeach
            </div>
        @else
            <div class="text-center text-muted py-3">
                <i class="bi bi-person-bounding-box fs-2 d-block mb-2"></i>
                Belum ada foto wajah tersimpan untuk ditampilkan. Ambil foto melalui kamera atau pilih file di bawah.
            </div>
        @endif
    </div>
</div>

<div class="row g-4">
    <!-- Panel Informasi User -->
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-person-badge me-2 text-primary"></i>Informasi Pengguna</h6>
            </div>
            <div class="card-body">
                <div class="mb-3 text-center">
                    <div class="bg-primary text-white rounded-circle mx-auto d-flex align-items-center justify-content-center fw-bold fs-2 mb-2" style="width: 80px; height: 80px;">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                    <h5 class="fw-bold mb-0 text-dark">{{ $user->name }}</h5>
                    <span class="badge bg-light text-dark border mt-1">{{ $user->kelas ?? 'Siswa' }}</span>
                </div>

                <ul class="list-group list-group-flush border-top border-bottom my-3">
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-secondary">NIS / NIM:</span>
                        <span class="fw-semibold text-dark">{{ $user->nis_nim ?? '-' }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-secondary">RFID UID:</span>
                        <span class="fw-semibold font-monospace text-primary">{{ $user->rfid_uid ?? 'Belum Ada' }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-secondary">Status Wajah:</span>
                        <span id="face-status-badge">
                            @if($user->face_registered)
                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i> Terdaftar</span>
                            @else
                                <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle me-1"></i> Belum Terdaftar</span>
                            @endif
                        </span>
                    </li>
                </ul>

                <div class="alert alert-info small mb-0">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    Pastikan posisi wajah berada di tengah frame dan memiliki pencahayaan yang terang. Foto dari pendaftaran baru akan ditambahkan ke data wajah yang sudah tersimpan.
                </div>
                @if($user->face_registered || $facePhotos->isNotEmpty())
                    <form action="{{ route('face-registration.reset', $user) }}" method="POST" class="mt-3"
                          onsubmit="return confirm('Reset registrasi wajah pengguna ini? Semua foto referensi dan embedding wajah akan dihapus. Data absensi tetap tersimpan.');">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger w-100">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Registrasi Wajah
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <!-- Panel Kamera & Capture Multi-Angle -->
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-camera me-2 text-primary"></i>Kamera Registrasi Wajah</h6>
                    <span id="capture-step-indicator" class="badge bg-primary px-3 py-2 fs-6">Langkah 1/3: Wajah Lurus</span>
            </div>
            <div class="card-body text-center p-4">
                <div class="position-relative mx-auto bg-dark rounded-3 overflow-hidden shadow-sm" style="max-width: 500px; height: 375px;">
                    <video id="webcam-video" autoplay playsinline class="w-100 h-100" style="object-fit: cover; transform: scaleX(-1);"></video>
                    
                    <!-- Oval Face Frame Overlay -->
                    <div class="position-absolute top-50 start-50 translate-middle border border-3 border-light rounded-circle" style="width: 200px; height: 260px; pointer-events: none; box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.45);">
                        <div class="position-absolute top-0 start-50 translate-middle-x mt-2 text-white small fw-bold" id="overlay-guide-text">
                            Posisikan Wajah Lurus
                        </div>
                    </div>
                </div>

                <canvas id="capture-canvas" width="640" height="480" class="d-none"></canvas>

                <!-- Grid Preview Hasil Ambil Foto -->
                <div class="row g-2 justify-content-center mt-3" id="preview-grid">
                    <div class="col-4 col-md-2">
                        <div class="border rounded p-1 text-center bg-light">
                            <small class="d-block text-muted mb-1 fs-7">Foto 1: Lurus</small>
                            <div id="img-holder-0" class="bg-secondary-subtle rounded d-flex align-items-center justify-content-center text-muted" style="height: 90px;">
                                <i class="bi bi-person fs-3"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-4 col-md-2">
                        <div class="border rounded p-1 text-center bg-light">
                            <small class="d-block text-muted mb-1 fs-7">Foto 2: Ke Kiri</small>
                            <div id="img-holder-1" class="bg-secondary-subtle rounded d-flex align-items-center justify-content-center text-muted" style="height: 90px;">
                                <i class="bi bi-person fs-3"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-4 col-md-2">
                        <div class="border rounded p-1 text-center bg-light">
                            <small class="d-block text-muted mb-1 fs-7">Foto 3: Ke Kanan</small>
                            <div id="img-holder-2" class="bg-secondary-subtle rounded d-flex align-items-center justify-content-center text-muted" style="height: 90px;">
                                <i class="bi bi-person fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-center gap-2">
                    <button id="btn-start-camera" class="btn btn-outline-primary px-4 py-2" onclick="startCamera()">
                        <i class="bi bi-camera-video me-1"></i> Buka Kamera
                    </button>
                    <button id="btn-capture" class="btn btn-primary px-4 py-2" onclick="captureStep()" disabled>
                        <i class="bi bi-camera me-1"></i> {{ $user->face_registered ? 'TAMBAH FOTO DIRI' : '[ AMBIL FOTO WAJAH ]' }}
                    </button>
                    <button id="btn-reset" class="btn btn-light border px-3" onclick="resetCapture()" disabled>
                        Reset
                    </button>
                </div>
                <button id="btn-submit-capture" type="button" class="btn btn-success mt-3 px-4" onclick="submitFaceRegistration()" disabled>
                    <i class="bi bi-cloud-arrow-up me-1"></i> Simpan 1-3 Foto
                </button>

                <div class="border rounded p-3 mt-4 text-start">
                    <label for="face-file-input" class="form-label fw-semibold">Atau pilih foto wajah dari perangkat</label>
                    <input id="face-file-input" type="file" class="form-control" accept="image/jpeg,image/png,image/webp" multiple>
                    <div class="form-text">Pilih 1-3 foto JPG, PNG, atau WebP. Foto akan ditambahkan ke embedding wajah yang sudah tersimpan.</div>
                    <button id="btn-upload-files" type="button" class="btn btn-outline-primary mt-2" onclick="uploadSelectedImages()" disabled>
                        <i class="bi bi-upload me-1"></i> Gunakan Foto Terpilih
                    </button>
                    <div id="file-preview" class="d-flex flex-wrap gap-2 mt-3"></div>
                </div>

                <div id="submit-status-msg" class="mt-3"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let videoStream = null;
    let capturedImages = [];
    const steps = [
        "Langkah 1/3: Wajah Lurus",
        "Langkah 2/3: Sedikit Ke Kiri",
        "Langkah 3/3: Sedikit Ke Kanan"
    ];
    const guides = [
        "Posisikan Wajah Lurus",
        "Tengok Sedikit Ke Kiri",
        "Tengok Sedikit Ke Kanan"
    ];

    const userId = {{ $user->id }};
    const faceFileInput = document.getElementById('face-file-input');
    faceFileInput.addEventListener('change', previewSelectedFiles);

    function previewSelectedFiles() {
        const files = Array.from(faceFileInput.files || []);
        const preview = document.getElementById('file-preview');
        preview.innerHTML = '';
        document.getElementById('btn-upload-files').disabled = files.length < 1 || files.length > 3;

        if (files.length < 1 || files.length > 3) {
            preview.innerHTML = '<div class="text-danger small">Pilih minimal 1 dan maksimal 3 foto.</div>';
            return;
        }

        files.forEach(file => {
            if (!file.type.startsWith('image/')) return;
            const image = document.createElement('img');
            image.src = URL.createObjectURL(file);
            image.alt = file.name;
            image.title = file.name;
            image.className = 'rounded border';
            image.style.width = '90px';
            image.style.height = '90px';
            image.style.objectFit = 'cover';
            preview.appendChild(image);
        });
    }

    function readFileAsDataUrl(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => resolve(reader.result);
            reader.onerror = () => reject(new Error(`Gagal membaca file ${file.name || 'foto'}.`));
            reader.readAsDataURL(file);
        });
    }

    async function compressImageForUpload(file) {
        const bitmap = await createImageBitmap(file);
        const maxBytes = 1_500_000;
        let scale = Math.min(1, 1280 / Math.max(bitmap.width, bitmap.height));

        try {
            for (let resizeAttempt = 0; resizeAttempt < 5; resizeAttempt++) {
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(bitmap.width * scale));
                canvas.height = Math.max(1, Math.round(bitmap.height * scale));
                const context = canvas.getContext('2d');
                context.fillStyle = '#fff';
                context.fillRect(0, 0, canvas.width, canvas.height);
                context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

                for (let quality = 0.88; quality >= 0.5; quality -= 0.1) {
                    const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', quality));
                    if (blob && blob.size <= maxBytes) {
                        return await readFileAsDataUrl(blob);
                    }
                }

                scale *= 0.75;
            }
        } finally {
            bitmap.close();
        }

        throw new Error(`Foto ${file.name} terlalu besar untuk diproses. Pilih foto lain.`);
    }

    async function uploadSelectedImages() {
        const files = Array.from(faceFileInput.files || []);
        if (files.length < 1 || files.length > 3) return;
        if (files.some(file => !['image/jpeg', 'image/png', 'image/webp'].includes(file.type))) {
            document.getElementById('submit-status-msg').innerHTML = '<div class="alert alert-danger">Gunakan file JPG, PNG, atau WebP.</div>';
            return;
        }
        if (files.some(file => file.size > 5 * 1024 * 1024)) {
            document.getElementById('submit-status-msg').innerHTML = '<div class="alert alert-danger">Ukuran setiap foto maksimal 5 MB.</div>';
            return;
        }

        try {
            const images = await Promise.all(files.map(compressImageForUpload));
            document.getElementById('btn-upload-files').disabled = true;
            await submitFaceRegistration(images);
        } catch (err) {
            document.getElementById('submit-status-msg').innerHTML = `<div class="alert alert-danger">${err.message}</div>`;
            document.getElementById('btn-upload-files').disabled = false;
        }
    }

    async function startCamera() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: "user" }
            });
            videoStream = stream;
            const videoElem = document.getElementById('webcam-video');
            videoElem.srcObject = stream;
            
            document.getElementById('btn-start-camera').disabled = true;
            document.getElementById('btn-capture').disabled = false;
            document.getElementById('btn-reset').disabled = false;
        } catch (err) {
            alert('Tidak dapat mengakses kamera: ' + err.message);
        }
    }

    function captureStep() {
        const stepIndex = capturedImages.length;
        if (stepIndex >= 3) return;

        const video = document.getElementById('webcam-video');
        const canvas = document.getElementById('capture-canvas');
        const ctx = canvas.getContext('2d');

        // Mirror canvas to match video
        ctx.save();
        ctx.scale(-1, 1);
        ctx.drawImage(video, -canvas.width, 0, canvas.width, canvas.height);
        ctx.restore();

        const base64Img = canvas.toDataURL('image/jpeg', 0.9);
        capturedImages.push(base64Img);

        // Update preview image box
        const holder = document.getElementById(`img-holder-${stepIndex}`);
        holder.innerHTML = `<img src="${base64Img}" class="w-100 h-100 rounded" style="object-fit: cover;">`;

        const saveButton = document.getElementById('btn-submit-capture');
        saveButton.disabled = capturedImages.length < 1;
        saveButton.innerHTML = `<i class="bi bi-cloud-arrow-up me-1"></i> Simpan ${capturedImages.length} Foto`;

        if (capturedImages.length < 3) {
            document.getElementById('capture-step-indicator').textContent = steps[capturedImages.length];
            document.getElementById('overlay-guide-text').textContent = guides[capturedImages.length];
        } else {
            document.getElementById('capture-step-indicator').textContent = "Maksimal 3 foto tercapai";
            document.getElementById('overlay-guide-text').textContent = "Klik Simpan Foto untuk melanjutkan";
            document.getElementById('btn-capture').disabled = true;
        }
    }

    function resetCapture() {
        capturedImages = [];
        for (let i = 0; i < 3; i++) {
            document.getElementById(`img-holder-${i}`).innerHTML = `<i class="bi bi-person fs-3"></i>`;
        }
        document.getElementById('capture-step-indicator').textContent = steps[0];
        document.getElementById('overlay-guide-text').textContent = guides[0];
        document.getElementById('btn-capture').disabled = false;
        document.getElementById('btn-submit-capture').disabled = true;
        document.getElementById('btn-submit-capture').innerHTML = '<i class="bi bi-cloud-arrow-up me-1"></i> Simpan 1-3 Foto';
        document.getElementById('submit-status-msg').innerHTML = '';
    }

    async function submitFaceRegistration(images = capturedImages) {
        if (images.length < 1 || images.length > 3) {
            document.getElementById('submit-status-msg').innerHTML = '<div class="alert alert-warning">Pendaftaran membutuhkan minimal 1 dan maksimal 3 foto.</div>';
            return;
        }
        const msgDiv = document.getElementById('submit-status-msg');
        const captureSubmitButton = document.getElementById('btn-submit-capture');
        const uploadButton = document.getElementById('btn-upload-files');
        captureSubmitButton.disabled = true;
        uploadButton.disabled = true;
        msgDiv.innerHTML = `<div class="spinner-border spinner-border-sm text-primary me-2"></div> Memproses registrasi embedding wajah...`;

        try {
            const response = await fetch("{{ route('face-registration.store') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                },
                body: JSON.stringify({
                    user_id: userId,
                    images: images
                })
            });

            const responseText = await response.text();
            let result;
            try {
                result = JSON.parse(responseText);
            } catch (parseError) {
                throw new Error(`Server mengirim respons yang bukan JSON (HTTP ${response.status}). Periksa log Laravel/Python.`);
            }

            if (result.success) {
                msgDiv.innerHTML = `<div class="alert alert-success mt-3"><i class="bi bi-check-circle-fill me-1"></i> ${result.message} Foto baru ditambahkan ke data wajah.</div>`;
                document.getElementById('face-status-badge').innerHTML = `<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i> Terdaftar</span>`;
                document.getElementById('registration-flow-status').className = 'badge bg-success-subtle text-success';
                document.getElementById('registration-flow-status').innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Terdaftar';
                faceFileInput.value = '';
                document.getElementById('file-preview').innerHTML = '';
                captureSubmitButton.innerHTML = '<i class="bi bi-check-circle me-1"></i> Foto berhasil didaftarkan';
            } else {
                msgDiv.innerHTML = `<div class="alert alert-danger mt-3"><i class="bi bi-exclamation-triangle-fill me-1"></i> ${result.message}</div>`;
                document.getElementById('btn-capture').disabled = false;
                captureSubmitButton.disabled = capturedImages.length < 1;
                uploadButton.disabled = faceFileInput.files.length < 1 || faceFileInput.files.length > 3;
            }
        } catch (err) {
            msgDiv.innerHTML = `<div class="alert alert-danger mt-3">Gagal mengirim data: ${err.message}</div>`;
            document.getElementById('btn-capture').disabled = false;
            captureSubmitButton.disabled = capturedImages.length < 1;
            uploadButton.disabled = faceFileInput.files.length < 1 || faceFileInput.files.length > 3;
        }
    }
</script>
@endsection
