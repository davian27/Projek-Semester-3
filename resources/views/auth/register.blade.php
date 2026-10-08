<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - SIFARA</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; min-height: 100vh; margin: 0; padding: 1.25rem; display: grid; place-items: center; background: linear-gradient(135deg, #0f172a, #1e293b); }
        .register-card { width: min(100%, 500px); overflow: hidden; border: 0; border-radius: 16px; box-shadow: 0 20px 40px rgba(0,0,0,.3); }
        .register-header { padding: 1.75rem 2rem; color: #fff; text-align: center; background: #3b82f6; }
        .register-header i { display: inline-block; margin-bottom: .4rem; font-size: 2.5rem; }
        .register-body { padding: clamp(1.25rem, 5vw, 2rem); }
        .form-control { min-height: 46px; border-radius: 8px; }
    </style>
</head>
<body>
    <main class="card register-card">
        <header class="register-header">
            <i class="bi bi-person-plus-fill"></i>
            <h1 class="h4 fw-bold mb-1">Buat Akun SIFARA</h1>
            <p class="small text-white-50 mb-0">Pendaftaran akun pengguna</p>
        </header>
        <div class="register-body">
            @if($errors->any())
                <div class="alert alert-danger small" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('register') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label for="name" class="form-label small fw-semibold">Nama Lengkap</label>
                    <input id="name" name="name" type="text" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" autocomplete="name" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="username" class="form-label small fw-semibold">Username</label>
                    <input id="username" name="username" type="text" class="form-control @error('username') is-invalid @enderror" value="{{ old('username') }}" autocomplete="username" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold">Email</label>
                    <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" autocomplete="email" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label small fw-semibold">Password (minimal 8 karakter)</label>
                    <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required>
                </div>
                <div class="mb-4">
                    <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required>
                </div>
                <div class="alert alert-info small" role="note">
                    Akun yang didaftarkan mendapat peran pengguna. Akses administrator hanya dapat diberikan oleh admin.
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="bi bi-person-check me-1"></i> Daftar
                </button>
            </form>
            <div class="text-center mt-3">
                <a href="{{ route('login') }}" class="small text-decoration-none">Sudah punya akun? Masuk</a>
            </div>
        </div>
    </main>
</body>
</html>
