<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>
        (() => {
            try {
                const savedTheme = localStorage.getItem('sifara-admin-theme');
                document.documentElement.dataset.bsTheme = savedTheme === 'dark' ? 'dark' : 'light';
            } catch (error) {
                document.documentElement.dataset.bsTheme = 'light';
            }

            try {
                if (window.matchMedia('(min-width: 768px)').matches
                    && ['collapsed', 'hidden'].includes(localStorage.getItem('sifara-admin-sidebar'))) {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (error) {
                // The sidebar remains open by default when browser storage is unavailable.
            }
        })();
    </script>
    <title>@yield('title', 'SIFARA - Absensi RFID & Face Recognition')</title>
    
    <!-- Google Fonts & Bootstrap 5 & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- jQuery & Select2 CSS / BS5 Theme -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <style>
        :root {
            --sidebar-bg: #0f172a;
            --sidebar-hover: #1e293b;
            --sidebar-active: #3b82f6;
            --topbar-height: 64px;
            --font-family: 'Plus Jakarta Sans', sans-serif;
        }

        body {
            font-family: var(--font-family);
            background-color: #f8fafc;
            color: #334155;
            min-height: 100vh;
        }

        /* Sidebar Styling */
        #sidebar {
            width: 260px;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            background: var(--sidebar-bg);
            color: #94a3b8;
            z-index: 1000;
            transition: width 0.3s ease, transform 0.3s ease;
            box-shadow: 4px 0 15px rgba(0,0,0,0.05);
        }

        html.sidebar-collapsed #sidebar { width: 76px; }
        html.sidebar-collapsed #sidebar .brand { justify-content: center; padding: 0; font-size: 0; }
        html.sidebar-collapsed #sidebar .brand i { margin: 0; }
        html.sidebar-collapsed .sidebar-menu { padding-right: 0.5rem; padding-left: 0.5rem; }
        html.sidebar-collapsed .sidebar-menu .menu-header { display: none; }
        html.sidebar-collapsed .sidebar-menu li a { justify-content: center; padding: 0.75rem 0; font-size: 0; }
        html.sidebar-collapsed .sidebar-menu li a i { margin: 0; font-size: 1.15rem; }
        html.sidebar-collapsed #main-wrapper { margin-left: 76px; }
        .sidebar-backdrop { display: none; }
        #sidebar-toggle { width: 38px; height: 38px; flex: 0 0 38px; display: grid; place-items: center; }

        #sidebar .brand {
            height: var(--topbar-height);
            display: flex;
            align-items: center;
            padding: 0 1.5rem;
            color: #ffffff;
            font-weight: 700;
            font-size: 1.25rem;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            letter-spacing: 0.5px;
        }

        #sidebar .brand i {
            color: #3b82f6;
            margin-right: 0.75rem;
            font-size: 1.5rem;
        }

        .sidebar-menu {
            padding: 1rem 0.75rem;
            list-style: none;
            margin: 0;
        }

        .sidebar-menu .menu-header {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
            padding: 0.75rem 1rem 0.25rem;
            font-weight: 600;
        }

        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: #94a3b8;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.925rem;
            transition: all 0.2s ease;
            margin-bottom: 2px;
        }

        .sidebar-menu li a i {
            font-size: 1.15rem;
            margin-right: 0.85rem;
            width: 24px;
            text-align: center;
        }

        .sidebar-menu li a:hover {
            color: #ffffff;
            background: var(--sidebar-hover);
        }

        .sidebar-menu li.active a {
            color: #ffffff;
            background: var(--sidebar-active);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.35);
        }

        /* Main Content Styling */
        #main-wrapper {
            margin-left: 260px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.3s ease;
        }

        .topbar {
            height: var(--topbar-height);
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 2rem;
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .content-area {
            padding: 2rem;
            flex: 1;
        }

        /* Card Customization */
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05), 0 1px 2px rgba(0,0,0,0.03);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .card-header {
            background-color: transparent;
            border-bottom: 1px solid #f1f5f9;
            padding: 1.25rem 1.5rem;
            font-weight: 600;
        }

        .card-body {
            padding: 1.5rem;
        }

        .stat-card {
            border-left: 4px solid #3b82f6;
        }

        .badge-status {
            padding: 0.4em 0.75em;
            font-weight: 600;
            border-radius: 6px;
        }

        html[data-bs-theme="dark"] {
            color-scheme: dark;
            --bs-body-color: #e2e8f0;
            --bs-body-color-rgb: 226, 232, 240;
            --bs-body-bg: #111827;
            --bs-body-bg-rgb: 17, 24, 39;
            --bs-emphasis-color: #f8fafc;
            --bs-emphasis-color-rgb: 248, 250, 252;
            --bs-secondary-color: #a6b5c8;
            --bs-secondary-color-rgb: 166, 181, 200;
            --bs-tertiary-color: #8293aa;
            --bs-tertiary-color-rgb: 130, 147, 170;
            --bs-secondary-bg: #1e293b;
            --bs-tertiary-bg: #172338;
            --bs-border-color: #334155;
            --bs-heading-color: #f1f5f9;
            --bs-link-color: #7db7ff;
            --bs-link-hover-color: #a5ceff;
            --bs-light-rgb: 30, 41, 59;
            --bs-dark-rgb: 226, 232, 240;
            --bs-white-rgb: 23, 35, 56;
        }

        html[data-bs-theme="dark"] body {
            background-color: var(--bs-body-bg);
            color: var(--bs-body-color);
        }

        html[data-bs-theme="dark"] .topbar,
        html[data-bs-theme="dark"] .card,
        html[data-bs-theme="dark"] .card-header,
        html[data-bs-theme="dark"] .card-footer,
        html[data-bs-theme="dark"] .dropdown-menu,
        html[data-bs-theme="dark"] .modal-content,
        html[data-bs-theme="dark"] .list-group-item {
            background-color: #172338;
            color: #e2e8f0;
            border-color: #334155;
        }

        html[data-bs-theme="dark"] .topbar { border-bottom-color: #334155; }
        html[data-bs-theme="dark"] .card-header { border-bottom-color: #334155; }
        html[data-bs-theme="dark"] .card-footer { border-top-color: #334155; }
        html[data-bs-theme="dark"] .content-area { background-color: #111827; }
        html[data-bs-theme="dark"] .text-dark { color: #e2e8f0 !important; }
        html[data-bs-theme="dark"] .text-secondary,
        html[data-bs-theme="dark"] .text-muted { color: #a6b5c8 !important; }
        html[data-bs-theme="dark"] .bg-white,
        html[data-bs-theme="dark"] .bg-light,
        html[data-bs-theme="dark"] .table-light {
            background-color: #1e293b !important;
            color: #e2e8f0 !important;
        }
        html[data-bs-theme="dark"] .table,
        html[data-bs-theme="dark"] .table > :not(caption) > * > * {
            --bs-table-color: #e2e8f0;
            --bs-table-bg: #172338;
            --bs-table-border-color: #334155;
            color: var(--bs-table-color);
            border-color: var(--bs-table-border-color);
        }
        html[data-bs-theme="dark"] .table-hover > tbody > tr:hover > * {
            --bs-table-color-state: #f8fafc;
            --bs-table-bg-state: #1b2b43;
        }
        html[data-bs-theme="dark"] .form-control,
        html[data-bs-theme="dark"] .form-select,
        html[data-bs-theme="dark"] .input-group-text,
        html[data-bs-theme="dark"] .select2-container--bootstrap-5 .select2-selection {
            background-color: #111827;
            color: #e2e8f0;
            border-color: #475569;
        }
        html[data-bs-theme="dark"] .form-control::placeholder { color: #8293aa; }
        html[data-bs-theme="dark"] .form-control:focus,
        html[data-bs-theme="dark"] .form-select:focus {
            background-color: #111827;
            color: #f8fafc;
        }
        html[data-bs-theme="dark"] .select2-container--bootstrap-5 .select2-dropdown,
        html[data-bs-theme="dark"] .select2-container--bootstrap-5 .select2-results__option {
            background-color: #172338;
            color: #e2e8f0;
        }
        html[data-bs-theme="dark"] .dropdown-item { color: #e2e8f0; }
        html[data-bs-theme="dark"] .dropdown-item:hover,
        html[data-bs-theme="dark"] .dropdown-item:focus { background-color: #1b2b43; color: #fff; }
        html[data-bs-theme="dark"] .btn-light {
            --bs-btn-color: #e2e8f0;
            --bs-btn-bg: #172338;
            --bs-btn-border-color: #3a4a61;
            --bs-btn-hover-color: #fff;
            --bs-btn-hover-bg: #243650;
            --bs-btn-hover-border-color: #526782;
            --bs-btn-active-color: #fff;
            --bs-btn-active-bg: #243650;
            --bs-btn-active-border-color: #526782;
        }
        html[data-bs-theme="dark"] #theme-toggle {
            color: #cbd5e1;
            border-color: #526782;
        }
        html[data-bs-theme="dark"] #theme-toggle:hover,
        html[data-bs-theme="dark"] #theme-toggle:focus-visible {
            color: #fff;
            background-color: #1b2b43;
            border-color: #7b91ac;
        }
        html[data-bs-theme="dark"] #sidebar-toggle { color: #cbd5e1; border-color: #526782; }
        html[data-bs-theme="dark"] hr { border-color: #475569; opacity: 1; }
        html[data-bs-theme="dark"] .pagination { --bs-pagination-bg: #111c2f; --bs-pagination-color: #cbd5e1; --bs-pagination-border-color: #2b3a50; --bs-pagination-hover-bg: #1b2b43; --bs-pagination-hover-color: #fff; --bs-pagination-hover-border-color: #3a4a61; --bs-pagination-disabled-bg: #0d1829; }
        #theme-toggle { white-space: nowrap; }

        @media (max-width: 767.98px) {
            #sidebar { transform: translateX(-100%); box-shadow: 12px 0 32px rgba(0,0,0,.25); }
            #main-wrapper, html.sidebar-collapsed #main-wrapper { margin-left: 0; }
            html.sidebar-collapsed #sidebar { width: 260px; }
            html.sidebar-collapsed #sidebar .brand { justify-content: flex-start; padding: 0 1.5rem; font-size: 1.25rem; }
            html.sidebar-collapsed #sidebar .brand i { margin-right: 0.75rem; }
            html.sidebar-collapsed .sidebar-menu { padding: 1rem 0.75rem; }
            html.sidebar-collapsed .sidebar-menu .menu-header { display: block; }
            html.sidebar-collapsed .sidebar-menu li a { justify-content: flex-start; padding: 0.75rem 1rem; font-size: 0.925rem; }
            html.sidebar-collapsed .sidebar-menu li a i { margin-right: 0.85rem; }
            html.mobile-sidebar-open #sidebar { transform: translateX(0); }
            html.mobile-sidebar-open .sidebar-backdrop {
                display: block;
                position: fixed;
                inset: 0;
                z-index: 998;
                border: 0;
                background: rgba(2, 6, 23, .58);
            }
            .topbar { padding: 0 1rem; gap: .65rem; }
            .topbar > div:first-child { min-width: 0; }
            .topbar h5 { font-size: .95rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            .topbar > .d-flex { gap: .5rem !important; }
            .content-area { padding: 1rem; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition-duration: .01ms !important; }
        }
    </style>
    @yield('styles')
</head>
<body>

    <!-- Sidebar Nav -->
    <nav id="sidebar">
        <div class="brand">
            <i class="bi bi-shield-lock-fill"></i> SIFARA
        </div>
        <ul class="sidebar-menu">
            <li class="menu-header">NAVIGASI UTAMA</li>
            <li class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <a href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
            </li>
            <li class="{{ request()->routeIs('users.*') ? 'active' : '' }}">
                <a href="{{ route('users.index') }}"><i class="bi bi-people-fill"></i> Data Pengguna</a>
            </li>
            <li class="{{ request()->routeIs('rfid.*') ? 'active' : '' }}">
                <a href="{{ route('rfid.index') }}"><i class="bi bi-credit-card-2-front-fill"></i> Registrasi Kartu RFID</a>
            </li>
            <li class="{{ request()->routeIs('face-registration.*') ? 'active' : '' }}">
                <a href="{{ route('face-registration.index') }}"><i class="bi bi-person-bounding-box"></i> Registrasi Wajah</a>
            </li>
            <li class="{{ request()->routeIs('attendance.history') ? 'active' : '' }}">
                <a href="{{ route('attendance.history') }}"><i class="bi bi-calendar-check-fill"></i> Data Absensi</a>
            </li>
            <li class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <a href="{{ route('reports.index') }}"><i class="bi bi-file-earmark-bar-graph-fill"></i> Rekap Absensi</a>
            </li>

            <li class="menu-header">SISTEM & PERANGKAT</li>
            <li class="{{ request()->routeIs('devices.*') ? 'active' : '' }}">
                <a href="{{ route('devices.index') }}"><i class="bi bi-cpu-fill"></i> Perangkat Scanner RFID</a>
            </li>
            <li class="{{ request()->routeIs('settings.index') ? 'active' : '' }}">
                <a href="{{ route('settings.index') }}"><i class="bi bi-clock-fill"></i> Jam Absensi</a>
            </li>
            <li class="{{ request()->routeIs('settings.attendance') ? 'active' : '' }}">
                <a href="{{ route('settings.attendance') }}"><i class="bi bi-display-fill"></i> Edit Halaman Attendance</a>
            </li>
            
            <li class="menu-header">KIOSK & KELUAR</li>
            <li>
                <a href="{{ route('attendance.kiosk') }}" target="_blank"><i class="bi bi-display-fill"></i> Halaman Attendance</a>
            </li>
            <li>
                <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="text-danger">
                    <i class="bi bi-box-arrow-right text-danger"></i> Logout
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </li>
        </ul>
    </nav>

    <button id="sidebar-backdrop" class="sidebar-backdrop" type="button" aria-label="Tutup menu navigasi"></button>

    <!-- Main Wrapper -->
    <div id="main-wrapper">
        <!-- Topbar -->
        <header class="topbar">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <button id="sidebar-toggle" type="button" class="btn btn-outline-secondary p-0" aria-controls="sidebar" aria-expanded="true" aria-label="Sembunyikan menu navigasi" title="Tampilkan atau sembunyikan menu">
                    <i id="sidebar-toggle-icon" class="bi bi-layout-sidebar-inset" aria-hidden="true"></i>
                </button>
                <h5 class="mb-0 fw-bold text-dark">@yield('title', 'SIFARA Dashboard')</h5>
            </div>
            <div class="d-flex align-items-center gap-3">
                <button id="theme-toggle" type="button" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-2" aria-label="Aktifkan mode gelap" aria-pressed="false" title="Ganti tema">
                    <i id="theme-toggle-icon" class="bi bi-moon-stars-fill" aria-hidden="true"></i>
                    <span id="theme-toggle-label" class="d-none d-md-inline">Mode Gelap</span>
                </button>
                <span class="badge bg-primary-subtle text-primary px-3 py-2 border border-primary-subtle rounded-pill">
                    <i class="bi bi-clock me-1"></i> <span id="clock-display">{{ now()->format('H:i:s') }}</span>
                </span>
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2 border" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle fs-5 text-secondary"></i>
                        <span class="fw-semibold small">{{ Auth::user()->name ?? 'Admin' }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><a class="dropdown-item" href="{{ route('settings.index') }}"><i class="bi bi-gear me-2"></i> Pengaturan</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                <i class="bi bi-box-arrow-right me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Content -->
        <main class="content-area">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const sidebarToggle = document.getElementById('sidebar-toggle');
        const sidebarToggleIcon = document.getElementById('sidebar-toggle-icon');
        const sidebarBackdrop = document.getElementById('sidebar-backdrop');
        const sidebarBreakpoint = window.matchMedia('(max-width: 767.98px)');
        document.querySelectorAll('#sidebar .sidebar-menu li a').forEach((link) => {
            link.title = link.textContent.trim();
        });

        function updateSidebarToggle() {
            const isExpanded = sidebarBreakpoint.matches
                ? document.documentElement.classList.contains('mobile-sidebar-open')
                : !document.documentElement.classList.contains('sidebar-collapsed');
            sidebarToggle.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
            sidebarToggle.setAttribute(
                'aria-label',
                sidebarBreakpoint.matches
                    ? (isExpanded ? 'Tutup menu navigasi' : 'Buka menu navigasi')
                    : (isExpanded ? 'Perkecil menu navigasi' : 'Perlebar menu navigasi')
            );
            sidebarToggleIcon.className = isExpanded ? 'bi bi-layout-sidebar-inset' : 'bi bi-list';
        }

        function closeMobileSidebar() {
            document.documentElement.classList.remove('mobile-sidebar-open');
            updateSidebarToggle();
        }

        updateSidebarToggle();
        sidebarToggle.addEventListener('click', () => {
            if (sidebarBreakpoint.matches) {
                document.documentElement.classList.toggle('mobile-sidebar-open');
            } else {
                const isCollapsed = document.documentElement.classList.toggle('sidebar-collapsed');
                try {
                    localStorage.setItem('sifara-admin-sidebar', isCollapsed ? 'collapsed' : 'expanded');
                } catch (error) {
                    // The sidebar still toggles for this page if browser storage is unavailable.
                }
            }
            updateSidebarToggle();
        });

        sidebarBackdrop.addEventListener('click', closeMobileSidebar);
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && sidebarBreakpoint.matches) closeMobileSidebar();
        });
        sidebarBreakpoint.addEventListener('change', () => {
            document.documentElement.classList.remove('mobile-sidebar-open');
            updateSidebarToggle();
        });

        const themeToggle = document.getElementById('theme-toggle');
        const themeToggleIcon = document.getElementById('theme-toggle-icon');
        const themeToggleLabel = document.getElementById('theme-toggle-label');

        function updateThemeToggle(theme) {
            const darkMode = theme === 'dark';
            themeToggle.setAttribute('aria-pressed', darkMode ? 'true' : 'false');
            themeToggle.setAttribute('aria-label', darkMode ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
            themeToggleIcon.className = darkMode ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
            themeToggleLabel.textContent = darkMode ? 'Mode Terang' : 'Mode Gelap';
        }

        updateThemeToggle(document.documentElement.dataset.bsTheme || 'light');
        themeToggle.addEventListener('click', () => {
            const nextTheme = document.documentElement.dataset.bsTheme === 'dark' ? 'light' : 'dark';
            document.documentElement.dataset.bsTheme = nextTheme;
            updateThemeToggle(nextTheme);
            try {
                localStorage.setItem('sifara-admin-theme', nextTheme);
            } catch (error) {
                // The theme still applies for this page if browser storage is unavailable.
            }
        });

        // Realtime Clock Header
        setInterval(() => {
            const now = new Date();
            const timeString = now.toLocaleTimeString('id-ID', { hour12: false });
            document.getElementById('clock-display').textContent = timeString;
        }, 1000);

        // Auto Initialize Select2 for any element with .select2 class
        $(document).ready(function() {
            if (typeof $.fn.select2 !== 'undefined') {
                $('.select2').select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    allowClear: true,
                    placeholder: function() {
                        return $(this).data('placeholder') || '-- Pilih --';
                    }
                });
            }
        });
    </script>
    @yield('scripts')
</body>
</html>
