<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $settings['school_name'] ?? 'Absensi Digital' }} - Absensi Digital</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <style>
        * { box-sizing: border-box; }
        :root { --navy: #06285d; --blue: #1476d4; --ink: #102b54; --mint: #dcf5ef; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh; margin: 0; color: var(--ink); overflow-x: hidden;
            display: flex; flex-direction: column;
            background-image: linear-gradient(110deg, rgba(7, 49, 102, .28), rgba(8, 82, 148, .12)), var(--kiosk-background, linear-gradient(135deg, #67b7ef, #d7efff 52%, #68b5e8));
            background-size: cover; background-position: center; background-attachment: fixed;
        }
        .school-header, .school-footer { background: rgba(4, 36, 83, .97); color: white; }
        .school-header { min-height: 132px; padding: 1.25rem clamp(1rem, 4vw, 4rem); display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; box-shadow: 0 8px 28px rgba(0, 28, 72, .2); }
        .school-identity { display: flex; align-items: center; gap: 1.2rem; min-width: 0; }
        .school-logo { width: 82px; height: 82px; flex: 0 0 82px; object-fit: contain; }
        .school-logo-fallback { width: 82px; height: 82px; flex: 0 0 82px; border: 2px solid rgba(255,255,255,.85); border-radius: 50%; display: grid; place-items: center; font-size: 2.3rem; }
        .school-name { margin: 0; text-transform: uppercase; letter-spacing: .13em; line-height: 1.14; font-size: clamp(1.15rem, 2.2vw, 2rem); font-weight: 800; white-space: pre-line; }
        .school-tagline { margin: .55rem 0 0; color: #d7eaff; letter-spacing: .18em; font-size: .82rem; text-transform: uppercase; }
        .header-clock { text-align: right; border-left: 1px solid rgba(255,255,255,.55); padding-left: clamp(1rem, 4vw, 4rem); flex: 0 0 auto; }
        .header-date { font-size: clamp(.8rem, 1.25vw, 1.2rem); font-weight: 600; }
        .clock-box { font-size: clamp(2rem, 4.2vw, 3.5rem); font-weight: 800; line-height: 1.1; letter-spacing: .04em; }
        .kiosk-main { width: min(100% - 2rem, 1540px); flex: 1; margin: auto; padding: clamp(1.25rem, 3.5vw, 3.5rem) 0; display: grid; grid-template-columns: minmax(190px, .8fr) minmax(490px, 1.7fr) minmax(300px, 1.2fr); gap: 1rem; align-items: center; }
        .slogan-panel { color: #fff; padding: 1rem .5rem; text-shadow: 0 2px 15px rgba(4, 38, 82, .55); }
        .slogan-panel .slogan-text { font-family: Georgia, serif; font-style: italic; font-size: clamp(1.7rem, 2.8vw, 3rem); line-height: 1.15; }
        .slogan-line { width: 78%; height: 3px; border-radius: 50%; background: #fff; transform: rotate(-9deg); margin: 1rem 0 0 1rem; }
        .attendance-panel, .news-panel { border: 1px solid rgba(255,255,255,.75); border-radius: 18px; background: rgba(250, 253, 255, .95); box-shadow: 0 18px 50px rgba(13, 57, 104, .2); backdrop-filter: blur(14px); }
        .attendance-panel { min-height: 520px; overflow: hidden; }
        .panel-heading { display: flex; align-items: center; gap: .85rem; padding: 1.3rem 1.7rem; border-bottom: 1px solid #e4edf7; font-weight: 800; font-size: 1.1rem; }
        .state-content { padding: clamp(1.4rem, 2.5vw, 2.5rem); }
        .waiting-layout { min-height: 380px; display: grid; place-items: center; text-align: center; }
        .rfid-icon-pulse { width: 96px; height: 96px; display: grid; place-items: center; margin: 0 auto 1.2rem; border-radius: 28px; color: #0877d4; background: #e3f2ff; font-size: 3rem; animation: pulse 2s infinite; }
        @keyframes pulse { 0% { transform: scale(.96); box-shadow: 0 0 0 0 rgba(20,118,212,.3); } 70% { transform: scale(1); box-shadow: 0 0 0 18px rgba(20,118,212,0); } 100% { transform: scale(.96); box-shadow: 0 0 0 0 rgba(20,118,212,0); } }
        .waiting-title { font-size: clamp(1.35rem, 2vw, 1.8rem); font-weight: 800; color: var(--navy); }
        .waiting-copy { color: #55708e; }
        .camera-box { position: relative; width: min(100%, 280px); height: 245px; margin: 1rem auto; border-radius: 16px; overflow: hidden; border: 4px solid #26bd74; background: #13233a; box-shadow: 0 8px 25px rgba(14, 82, 63, .18); }
        .camera-box video { width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1); }
        .face-frame-overlay { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 58%; height: 78%; border: 2px dashed white; border-radius: 48% 48% 42% 42%; box-shadow: 0 0 0 999px rgba(4, 18, 35, .18); pointer-events: none; }
        .student-name { color: var(--navy); font-weight: 800; }
        .student-info { color: #476486; }
        .check-large { width: 76px; height: 76px; border-radius: 50%; display: grid; place-items: center; margin: 0 auto 1rem; color: #fff; background: #12b76a; font-size: 2.8rem; }
        .result-avatar { width: 142px; height: 178px; object-fit: cover; border: 5px solid #63e39d; border-radius: 18px; margin: 0 auto 1rem; box-shadow: 0 8px 22px rgba(15, 112, 70, .15); }
        .result-box-success, .result-box-danger { text-align: center; border-radius: 18px; padding: 1.5rem; }
        .result-box-success { color: #07864e; background: #e5f8ee; border: 1px solid #ace5c4; }
        .result-box-late { color: #805400; background: #fff7df; border: 1px solid #f0d27e; }
        .result-box-danger { color: #bd3434; background: #fff0f0; border: 1px solid #f3b6b6; }
        .today-card { padding: 1.25rem 1.5rem; border-radius: 16px; color: #fff; background: linear-gradient(120deg, #0872c9, #2498e9); box-shadow: 0 14px 30px rgba(10, 74, 146, .22); margin-bottom: 1rem; }
        .today-number { font-size: 2.4rem; font-weight: 800; line-height: 1; }
        .news-panel { overflow: hidden; }
        .news-heading { display: flex; align-items: center; justify-content: space-between; padding: 1.1rem 1.2rem; font-weight: 800; color: var(--navy); border-bottom: 1px solid #e5edf5; }
        .news-item { display: flex; gap: .8rem; padding: 1rem 1.1rem; border-bottom: 1px solid #e2eaf3; }
        .news-item:last-child { border-bottom: 0; }
        .news-icon { flex: 0 0 42px; width: 42px; height: 42px; border-radius: 13px; display: grid; place-items: center; color: #0875d1; background: #e2f1ff; font-size: 1.2rem; }
        .news-title { color: var(--navy); font-size: .9rem; font-weight: 700; }
        .news-body { color: #3e5775; font-size: .82rem; }
        .news-date { color: #7790aa; font-size: .7rem; margin-top: .25rem; }
        .school-footer { min-height: 78px; padding: 1.1rem 2rem; display: flex; align-items: center; justify-content: center; gap: 1.4rem; text-align: center; }
        .footer-quote { font-size: clamp(.9rem, 1.3vw, 1.15rem); font-weight: 700; font-style: italic; }
        .footer-rule { height: 1px; width: min(12vw, 180px); background: #b8d6f5; }
        .sim-tools { max-width: 390px; margin: 1rem auto 0; }
        /* Responsive layout for phones, tablets, laptops and LCD displays. */
        .school-header, .kiosk-main, .school-footer, .school-identity,
        .attendance-panel, .news-panel, .kiosk-side { min-width: 0; }
        .kiosk-main { width: min(calc(100% - 2rem), 1540px); }
        .attendance-panel { min-height: clamp(390px, 54vh, 620px); }
        .waiting-layout { min-height: clamp(280px, 40vh, 430px); }
        .news-item > div:last-child { min-width: 0; overflow-wrap: anywhere; }
        .panel-heading { flex-wrap: wrap; }
        .today-card .display-3 { flex: 0 0 auto; font-size: clamp(2rem, 4vw, 3rem); }

        @media (min-width: 1440px) {
            .kiosk-main { grid-template-columns: minmax(160px, .75fr) minmax(0, 1.7fr) minmax(270px, 1.15fr); }
        }
        @media (min-width: 901px) and (max-width: 1439px) {
            .kiosk-main { grid-template-columns: minmax(0, 1.5fr) minmax(260px, .9fr); gap: clamp(.75rem, 1.5vw, 1.25rem); }
            .slogan-panel { grid-column: 1 / -1; text-align: center; padding: 0; }
            .slogan-panel .slogan-text { font-size: clamp(1.4rem, 2vw, 2rem); }
            .slogan-line { width: min(40%, 320px); margin: .65rem auto 0; }
            .attendance-panel { min-height: clamp(390px, 58vh, 620px); }
        }
        @media (max-width: 900px) {
            body { background-attachment: scroll; }
            .school-header { min-height: auto; padding: clamp(.75rem, 2.5vw, 1.25rem); gap: .75rem; }
            .school-logo, .school-logo-fallback { width: clamp(48px, 8vw, 68px); height: clamp(48px, 8vw, 68px); flex-basis: clamp(48px, 8vw, 68px); }
            .school-logo-fallback { font-size: 1.6rem; }
            .school-identity { gap: clamp(.55rem, 2vw, 1rem); }
            .school-name { font-size: clamp(1rem, 3vw, 1.6rem); letter-spacing: .07em; overflow-wrap: anywhere; }
            .school-tagline { margin-top: .35rem; font-size: clamp(.55rem, 1.4vw, .75rem); letter-spacing: .08em; line-height: 1.5; }
            .header-clock { padding-left: clamp(.6rem, 2vw, 1.25rem); }
            .header-date { font-size: clamp(.65rem, 1.5vw, .9rem); }
            .clock-box { font-size: clamp(1.35rem, 4vw, 2.2rem); }
            .kiosk-main { width: min(calc(100% - 1.5rem), 720px); display: flex; flex-direction: column; align-items: stretch; gap: 1rem; padding: 1.25rem 0; }
            .slogan-panel { order: 0; text-align: center; padding: .25rem 0; }
            .slogan-panel .slogan-text { font-size: clamp(1.35rem, 4vw, 2rem); }
            .slogan-line { width: min(42%, 260px); margin: .55rem auto 0; }
            .attendance-panel { order: 1; min-height: 0; }
            .kiosk-side { order: 2; display: grid; grid-template-columns: minmax(0, .8fr) minmax(0, 1.2fr); gap: .85rem; align-items: stretch; }
            .today-card { margin-bottom: 0; }
            .school-footer { min-height: 64px; padding: .85rem 1rem; }
            .footer-rule { width: min(10vw, 80px); }
        }
        @media (max-width: 600px) {
            .school-header { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; }
            .school-logo, .school-logo-fallback { width: 46px; height: 46px; flex-basis: 46px; }
            .school-logo-fallback { font-size: 1.4rem; }
            .school-name { font-size: clamp(.88rem, 4vw, 1.15rem); letter-spacing: .045em; line-height: 1.2; }
            .school-tagline { font-size: .55rem; letter-spacing: .045em; }
            .header-clock { padding-left: .65rem; }
            .header-date { max-width: 112px; font-size: .62rem; line-height: 1.25; }
            .clock-box { font-size: clamp(1.1rem, 5vw, 1.5rem); letter-spacing: 0; }
            .kiosk-main { width: calc(100% - 1rem); padding: .75rem 0; gap: .75rem; }
            .slogan-panel .slogan-text { font-size: 1.35rem; }
            .attendance-panel { border-radius: 14px; }
            .panel-heading { gap: .55rem; padding: .9rem 1rem; font-size: .95rem; }
            .panel-heading .bi { font-size: 1.4rem !important; }
            .state-content { padding: clamp(.9rem, 4vw, 1.25rem); }
            .waiting-layout { min-height: 280px; }
            .rfid-icon-pulse { width: 76px; height: 76px; border-radius: 23px; font-size: 2.4rem; margin-bottom: .9rem; }
            .waiting-title { font-size: 1.35rem; }
            .waiting-copy { font-size: .9rem; }
            .sim-tools { max-width: 100%; }
            .sim-tools > div { flex-wrap: wrap; }
            .sim-tools input { flex: 1 1 100%; }
            .sim-tools button { flex: 1 1 auto; }
            .camera-box { width: min(100%, 300px); height: auto; aspect-ratio: 4 / 3; }
            .kiosk-side { display: flex; flex-direction: column; gap: .75rem; }
            .today-card { padding: 1rem; }
            .today-number { font-size: 2rem; }
            .news-heading { padding: .9rem 1rem; }
            .news-item { gap: .65rem; padding: .85rem 1rem; }
            .news-icon { flex-basis: 38px; width: 38px; height: 38px; }
            .school-footer { min-height: 52px; padding: .75rem; }
            .footer-rule { display: none; }
            .footer-quote { font-size: .82rem; }
        }
        @media (max-width: 360px) {
            .school-header { grid-template-columns: minmax(0, 1fr); }
            .school-identity { width: 100%; }
            .header-clock { border-left: 0; border-top: 1px solid rgba(255,255,255,.35); padding: .55rem 0 0; text-align: left; display: flex; align-items: baseline; justify-content: space-between; gap: .5rem; }
            .header-date { max-width: none; }
            .clock-box { font-size: 1.25rem; }
            .badge { white-space: normal; }
        }
        @media (min-width: 901px) and (max-height: 760px) {
            .school-header { min-height: 100px; padding-block: .75rem; }
            .school-logo, .school-logo-fallback { width: 64px; height: 64px; flex-basis: 64px; }
            .attendance-panel { min-height: 380px; }
            .state-content { padding-block: 1.25rem; }
            .waiting-layout { min-height: 280px; }
            .school-footer { min-height: 58px; padding-block: .7rem; }
        }
    </style>
</head>
<body @if($backgroundUrl) style="--kiosk-background: url('{{ $backgroundUrl }}')" @endif>
    <header class="school-header">
        <div class="school-identity">
            @if($schoolLogoUrl)
                <img class="school-logo" src="{{ $schoolLogoUrl }}" alt="Logo sekolah">
            @else
                <div class="school-logo-fallback"><i class="bi bi-book-half"></i></div>
            @endif
            <div class="overflow-hidden">
                <h1 class="school-name">{{ $settings['school_name'] ?? 'Nama Sekolah Anda' }}</h1>
                <p class="school-tagline">{{ $settings['school_tagline'] ?? '' }}</p>
            </div>
        </div>
        <div class="header-clock">
            <div class="header-date" id="kiosk-date"></div>
            <div class="clock-box" id="kiosk-clock">00:00:00</div>
        </div>
    </header>

    <main class="kiosk-main">
        <aside class="slogan-panel">
            <div class="slogan-text">{{ $settings['school_slogan'] ?? 'Disiplin Hari Ini, Sukses di Masa Depan' }}</div>
            <div class="slogan-line"></div>
        </aside>

        <section class="attendance-panel" id="kiosk-card">
            <div class="panel-heading"><i class="bi bi-person-fill fs-3 text-primary"></i> ABSENSI SISWA</div>
            <div class="state-content">
                <div id="state-waiting-rfid" class="waiting-layout">
                    <div>
                        <div class="rfid-icon-pulse"><i class="bi bi-credit-card-2-front-fill"></i></div>
                        <h2 class="waiting-title mb-2">Selamat Datang</h2>
                        <p class="waiting-copy mb-3">Silakan tempelkan kartu RFID untuk memulai absensi.</p>
                        <div class="badge rounded-pill text-primary bg-primary-subtle px-4 py-2 fs-6">
                            <span class="spinner-grow spinner-grow-sm me-2" role="status"></span> Menunggu RFID...
                        </div>
                        <div id="http-warning-box" class="d-none alert alert-danger small py-2 mt-3 text-start">
                            Kamera membutuhkan localhost atau koneksi HTTPS saat dibuka dari HP.
                        </div>
                        <div class="sim-tools pt-3 border-top mt-4">
                            <small class="text-secondary d-block mb-2">Simulasi pengujian tanpa ESP32</small>
                            <div class="d-flex gap-2">
                                <input type="text" id="sim-rfid-input" class="form-control form-control-sm" placeholder="UID RFID" value="93A12B04">
                                <button class="btn btn-sm btn-primary text-nowrap" onclick="simulateRfidScan()">Simulasi RFID</button>
                                <button class="btn btn-sm btn-outline-primary text-nowrap" onclick="testCameraPreview()" aria-label="Tes kamera"><i class="bi bi-camera"></i></button>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="state-face-verification" class="d-none text-center">
                    <div class="badge rounded-pill text-success bg-success-subtle px-3 py-2 mb-2"><i class="bi bi-check-circle-fill me-1"></i> RFID berhasil dibaca</div>
                    <h3 class="student-name mb-1" id="user-display-name">Pengguna</h3>
                    <p class="student-info mb-2" id="user-display-info">NIS/NIM | Kelas</p>
                    <p class="small text-secondary mb-2">Posisikan satu wajah di dalam kotak</p>
                    <div class="camera-box">
                        <video id="kiosk-video" autoplay playsinline muted></video>
                        <div class="face-frame-overlay"></div>
                    </div>
                    <canvas id="kiosk-canvas" width="640" height="480" class="d-none"></canvas>
                    <div id="verification-status-badge" class="mt-3">
                        <span class="badge bg-primary px-4 py-2 rounded-pill fs-6"><span class="spinner-border spinner-border-sm me-2"></span> Memverifikasi wajah...</span>
                    </div>
                </div>

                <div id="state-result" class="d-none"><div id="result-box-container"></div></div>
            </div>
        </section>

        <aside class="kiosk-side">
            <div class="today-card d-flex align-items-center justify-content-between gap-3">
                <div><div class="small fw-semibold opacity-75">PRESENSI HARI INI</div><div id="today-attendance-count" class="today-number" data-count="{{ $todayAttendanceCount }}">{{ number_format($todayAttendanceCount) }}</div><div class="small">catatan absensi tersimpan</div></div>
                <i class="bi bi-calendar2-check display-3 opacity-75"></i>
            </div>
            <section class="news-panel">
                <div class="news-heading"><span><i class="bi bi-card-list me-2"></i>Informasi Terbaru</span><i class="bi bi-arrow-right text-primary"></i></div>
                @forelse($announcements as $announcement)
                    @php
                        $newsIcon = match($announcement['category'] ?? 'Informasi') {
                            'Pengumuman' => 'bi-megaphone-fill',
                            'Kegiatan Sekolah' => 'bi-calendar-event-fill',
                            default => 'bi-info-circle-fill',
                        };
                    @endphp
                    <article class="news-item">
                        <div class="news-icon"><i class="bi {{ $newsIcon }}"></i></div>
                        <div class="min-w-0"><div class="news-title">{{ $announcement['category'] ?? 'Informasi' }}</div><div class="fw-semibold small">{{ $announcement['title'] }}</div>@if(!empty($announcement['body']))<div class="news-body">{{ $announcement['body'] }}</div>@endif<div class="news-date">{{ \Carbon\Carbon::parse($announcement['published_at'] ?? now())->translatedFormat('j M Y • H:i') }}</div></div>
                    </article>
                @empty
                    <div class="p-4 text-center text-secondary small"><i class="bi bi-info-circle fs-4 d-block mb-2"></i>Belum ada informasi terbaru.</div>
                @endforelse
            </section>
        </aside>
    </main>

    <footer class="school-footer">
        <span class="footer-rule"></span>
        <span class="footer-quote">“{{ $settings['school_slogan'] ?? 'Disiplin Hari Ini, Sukses di Masa Depan' }}”</span>
        <span class="footer-rule"></span>
    </footer>

    <!-- Scripts -->
    <script>
        let pollingInterval = null;
        let activeToken = null;
        let cameraStream = null;
        let captureTimer = null;
        const stationStorageKey = 'sifara_kiosk_station_id';
        let stationId = sessionStorage.getItem(stationStorageKey);
        if (!stationId) {
            stationId = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, character => {
                const random = Math.floor(Math.random() * 16);
                return (character === 'x' ? random : (random & 0x3) | 0x8).toString(16);
            });
            sessionStorage.setItem(stationStorageKey, stationId);
        }

        // Clock Update
        function updateKioskClock() {
            const current = new Date();
            document.getElementById('kiosk-clock').textContent = current.toLocaleTimeString('id-ID', { hour12: false });
            document.getElementById('kiosk-date').textContent = current.toLocaleDateString('id-ID', {
                weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
            });
        }
        updateKioskClock();
        setInterval(updateKioskClock, 1000);

        // Polyfill & Helper for MediaDevices across browsers & Secure Contexts
        async function getWebcamStream() {
            // Check Secure Context
            if (!navigator.mediaDevices && !navigator.getUserMedia && !navigator.webkitGetUserMedia && !navigator.mozGetUserMedia) {
                document.getElementById('http-warning-box').classList.remove('d-none');
                throw new Error("Browser memblokir kamera di HTTP IP address. Gunakan 'http://localhost:8000' atau URL 'HTTPS' (Ngrok)!");
            }

            // Standard modern API
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                const constraintOptions = [
                    { video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: "user" } },
                    { video: { facingMode: "user" } },
                    { video: true }
                ];

                for (const constraints of constraintOptions) {
                    try {
                        const stream = await navigator.mediaDevices.getUserMedia(constraints);
                        return stream;
                    } catch (err) {
                        console.warn("Constraint attempt failed:", constraints, err);
                    }
                }
            }

            // Legacy Polyfill for older browsers
            const legacyGetUserMedia = navigator.getUserMedia || navigator.webkitGetUserMedia || navigator.mozGetUserMedia;
            if (legacyGetUserMedia) {
                return new Promise((resolve, reject) => {
                    legacyGetUserMedia.call(navigator, { video: true }, resolve, reject);
                });
            }

            throw new Error("Izin Kamera ditolak atau tidak didukung oleh browser Anda.");
        }

        // Test Camera Preview
        async function testCameraPreview() {
            try {
                const stream = await getWebcamStream();
                cameraStream = stream;
                document.getElementById('state-waiting-rfid').classList.add('d-none');
                document.getElementById('state-face-verification').classList.remove('d-none');
                document.getElementById('user-display-name').textContent = "Pemeriksaan Kamera Web";
                document.getElementById('user-display-info').textContent = "Pratinjau Kinerja Kamera Depan";
                document.getElementById('kiosk-video').srcObject = stream;
                document.getElementById('verification-status-badge').innerHTML = `
                    <button class="btn btn-sm btn-outline-light rounded-pill px-4" onclick="resetToWaitingState()">
                        <i class="bi bi-x-circle me-1"></i> Tutup Pratinjau
                    </button>
                `;
            } catch (err) {
                alert(err.message);
            }
        }

        // Start polling for active RFID scan session from ESP32
        function startRfidPolling() {
            if (pollingInterval) clearInterval(pollingInterval);
            pollingInterval = setInterval(async () => {
                try {
                    const res = await fetch("{{ route('attendance.check-session') }}?station_id=" + encodeURIComponent(stationId));
                    const data = await res.json();
                    
                    // Only activate camera if a REGISTERED card was scanned
                    if (data.active && data.registered && data.token !== activeToken) {
                        activeToken = data.token;
                        clearInterval(pollingInterval);
                        onRfidDetected(data);
                    } else if (data.attendance_closed || data.already_recorded) {
                        clearInterval(pollingInterval);
                        showResultState(data);
                    } else if (data.unregistered_scan) {
                        clearInterval(pollingInterval);
                        showResultState({
                            success: false,
                            message: `✕ KARTU RFID TIDAK TERDAFTAR (${data.rfid_uid}). Daftarkan kartu terlebih dahulu di Admin Dashboard.`
                        });
                    } else if (data.face_unregistered) {
                        clearInterval(pollingInterval);
                        showResultState({ success: false, message: data.message });
                    }
                } catch (e) {
                    console.log('Polling session error', e);
                }
            }, 1000);
        }

        // Triggered when RFID card is detected by ESP32 or simulation
        async function onRfidDetected(userData) {
            document.getElementById('state-waiting-rfid').classList.add('d-none');
            document.getElementById('state-result').classList.add('d-none');
            document.getElementById('state-face-verification').classList.remove('d-none');

            document.getElementById('user-display-name').textContent = userData.name;
            document.getElementById('user-display-info').textContent = `NIS: ${userData.nis_nim || '-'} | Kelas: ${userData.kelas || '-'}`;
            document.getElementById('verification-status-badge').innerHTML = `
                <span class="badge bg-primary px-4 py-2 rounded-pill fs-6">
                    <div class="spinner-border spinner-border-sm me-2"></div> Tatap kamera dan kedipkan mata sekali...
                </span>
            `;

            // Open Front Camera with Fallback
            try {
                cameraStream = await getWebcamStream();
                document.getElementById('kiosk-video').srcObject = cameraStream;

                // Auto capture face after 1.8 seconds preview
                captureTimer = setTimeout(() => {
                    captureAndVerifyFace(userData.token);
                }, 1800);

            } catch (err) {
                alert('Gagal mengaktifkan kamera: ' + err.message);
                resetToWaitingState();
            }
        }

        // Capture a short sequence so the server can check for a real blink.
        async function captureAndVerifyFace(token) {
            const video = document.getElementById('kiosk-video');
            const canvas = document.getElementById('kiosk-canvas');
            const ctx = canvas.getContext('2d');
            const images = [];
            document.getElementById('verification-status-badge').innerHTML = `
                <span class="badge bg-primary px-4 py-2 rounded-pill fs-6">
                    Tatap kamera dan kedipkan mata sekali sekarang...
                </span>
            `;
            await new Promise(resolve => setTimeout(resolve, 500));
            canvas.width = 480;
            canvas.height = 360;

            for (let frame = 0; frame < 8; frame++) {
                if (video.readyState < HTMLMediaElement.HAVE_CURRENT_DATA) {
                    await new Promise(resolve => setTimeout(resolve, 120));
                }
                ctx.save();
                ctx.scale(-1, 1);
                ctx.drawImage(video, -canvas.width, 0, canvas.width, canvas.height);
                ctx.restore();
                images.push(canvas.toDataURL('image/jpeg', 0.55));
                if (frame < 7) await new Promise(resolve => setTimeout(resolve, 160));
            }

            // Send to backend
            try {
                const response = await fetch("{{ route('attendance.verify-face') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        token: token,
                        station_id: stationId,
                        images: images
                    })
                });

                const result = await response.json();
                if (result.retryable) {
                    showRetryableFaceAlert(result.attempts_remaining, result.message);
                    captureTimer = setTimeout(() => captureAndVerifyFace(token), 2500);
                    return;
                }

                stopCameraStream();
                showResultState(result);

            } catch (err) {
                showRetryableFaceAlert();
                captureTimer = setTimeout(() => captureAndVerifyFace(token), 3000);
            }
        }

        function showRetryableFaceAlert(attemptsRemaining = null, message = null) {
            const escapeHtml = (value) => {
                const element = document.createElement('span');
                element.textContent = value;
                return element.innerHTML;
            };
            const remainingText = attemptsRemaining !== null
                && attemptsRemaining !== undefined
                && Number.isInteger(Number(attemptsRemaining))
                ? ` Sisa percobaan: ${Number(attemptsRemaining)} kali.`
                : '';
            document.getElementById('verification-status-badge').innerHTML = `
                <div class="alert alert-warning border-warning-subtle mb-0 rounded-4 fw-semibold" role="alert">
                    <i class="bi bi-exclamation-circle-fill me-2"></i>
                    ${escapeHtml(message || 'Wajah tidak sesuai atau belum terbaca. Silakan coba lagi; kamera tetap aktif.')}${remainingText}
                </div>
            `;
        }

        function stopCameraStream() {
            if (cameraStream) {
                cameraStream.getTracks().forEach(track => track.stop());
                cameraStream = null;
            }
        }

        function escapeKioskText(value) {
            const element = document.createElement('span');
            element.textContent = value == null ? '' : String(value);
            return element.innerHTML;
        }

        // Display Success or Failure Result Card
        function showResultState(result) {
            document.getElementById('state-face-verification').classList.add('d-none');
            const resultState = document.getElementById('state-result');
            const container = document.getElementById('result-box-container');
            resultState.classList.remove('d-none');

            if (result.success && result.matched) {
                const isLate = result.status === 'terlambat';
                container.className = isLate ? 'result-box-late' : 'result-box-success';
                const statusLabel = isLate ? 'TERLAMBAT' : 'HADIR';
                const profilePhoto = result.user.profile_photo
                    ? `<img class="result-avatar" src="${escapeKioskText(result.user.profile_photo)}" alt="Foto ${escapeKioskText(result.user.name)}">`
                    : '';
                container.innerHTML = `
                    ${profilePhoto}
                    <div class="display-1 mb-2"><i class="bi ${isLate ? 'bi-clock-history' : 'bi-check-circle-fill'}"></i></div>
                    <h2 class="fw-bold mb-2">ABSENSI TERCATAT</h2>
                    <span class="badge ${isLate ? 'bg-warning text-dark' : 'bg-success'} rounded-pill px-3 py-2 mb-2">${statusLabel}</span>
                    <p class="fw-semibold mb-2">${escapeKioskText(result.session_label || 'PRESENSI')}</p>
                    <h3 class="student-name fw-bold my-3">${escapeKioskText(result.user.name)}</h3>
                    <p class="fs-5 text-secondary mb-1"><i class="bi bi-clock me-1"></i> Jam: <strong>${result.time}</strong></p>
                    <p class="fs-6 text-secondary mb-0"><i class="bi bi-calendar me-1"></i> ${result.date}</p>
                `;
                const countElement = document.getElementById('today-attendance-count');
                const nextCount = Number(countElement.dataset.count || 0) + 1;
                countElement.dataset.count = nextCount;
                countElement.textContent = nextCount.toLocaleString('id-ID');
            } else {
                container.className = 'result-box-danger';
                const failureTitle = result.attendance_closed
                    ? 'ABSENSI DITUTUP'
                    : (result.already_recorded
                        ? 'ABSENSI SUDAH TERCATAT'
                        : (result.attempts_exhausted ? 'BATAS 3 PERCOBAAN TERCAPAI' : 'VERIFIKASI WAJAH GAGAL'));
                container.innerHTML = `
                    <div class="display-1 mb-2"><i class="bi bi-x-circle-fill"></i></div>
                    <h2 class="fw-bold mb-2">${failureTitle}</h2>
                    ${result.session_label ? `<p class="fw-semibold mb-2">${escapeKioskText(result.session_label)}</p>` : ''}
                    <h4 class="fw-semibold my-2">${escapeKioskText(result.user ? result.user.name : (result.name || ''))}</h4>
                    <p class="mt-3 mb-0">${escapeKioskText(result.message || 'Pastikan wajah sesuai dengan pemilik kartu RFID.')}</p>
                `;
            }

            // Auto Reset after 4 seconds back to Waiting state
            setTimeout(() => {
                resetToWaitingState();
            }, 4000);
        }

        function resetToWaitingState() {
            activeToken = null;
            if (captureTimer) clearTimeout(captureTimer);
            stopCameraStream();
            document.getElementById('state-face-verification').classList.add('d-none');
            document.getElementById('state-result').classList.add('d-none');
            document.getElementById('state-waiting-rfid').classList.remove('d-none');
            startRfidPolling();
        }

        // Simulation for testing RFID trigger directly from browser
        async function simulateRfidScan() {
            const uid = document.getElementById('sim-rfid-input').value.trim();
            if (!uid) return alert('Ketik UID RFID!');

            try {
                const res = await fetch('/api/rfid/scan', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ uid: uid, device_code: 'ABSEN-01' })
                });
                const data = await res.json();
                if (data.success) {
                    // Let the station claim the new token through the same
                    // single-owner polling flow used for the ESP32 reader.
                    startRfidPolling();
                } else {
                    alert('Gagal: ' + data.message);
                }
            } catch (err) {
                alert('Error: ' + err.message);
            }
        }

        // Web NFC Reader for Android Phones with built-in NFC
        async function initWebNfcReader() {
            if ('NDEFReader' in window) {
                try {
                    const ndef = new NDEFReader();
                    await ndef.scan();
                    ndef.addEventListener("reading", ({ serialNumber }) => {
                        if (serialNumber) {
                            const cleanUid = serialNumber.replaceAll(':', '').toUpperCase();
                            document.getElementById('sim-rfid-input').value = cleanUid;
                            simulateRfidScan(cleanUid);
                        }
                    });
                } catch (error) {
                    console.log("Web NFC not active or permission denied:", error);
                }
            }
        }

        // USB OTG RFID Card Reader Keyboard Listener
        let usbRfidBuffer = "";
        let usbRfidTimeout = null;
        window.addEventListener("keydown", (e) => {
            if (document.getElementById('state-waiting-rfid').classList.contains('d-none')) return;

            if (e.key === "Enter") {
                if (usbRfidBuffer.length >= 4) {
                    const scannedUid = usbRfidBuffer.trim().toUpperCase();
                    document.getElementById('sim-rfid-input').value = scannedUid;
                    simulateRfidScan(scannedUid);
                }
                usbRfidBuffer = "";
            } else if (e.key.length === 1) {
                usbRfidBuffer += e.key;
                clearTimeout(usbRfidTimeout);
                usbRfidTimeout = setTimeout(() => { usbRfidBuffer = ""; }, 500);
            }
        });

        // Initialize polling & Web NFC on page load
        window.onload = function() {
            if (!navigator.mediaDevices && !navigator.getUserMedia) {
                document.getElementById('http-warning-box').classList.remove('d-none');
            }
            initWebNfcReader();
            startRfidPolling();
        };
    </script>
</body>
</html>
