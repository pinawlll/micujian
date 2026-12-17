<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Masuk — Ujian Berbasis Komputer Pondok Pesantren MIC</title>

    <!-- Google Fonts: Plus Jakarta Sans, Playfair Display, & Amiri (Font Arab) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400&family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --pesantren-primary: #174D3A;  /* Hijau Pesantren */
            --pesantren-gold: #C6A45B;     /* Emas */
            --pesantren-ivory: #F7F5ED;    /* Putih Gading */
            --pesantren-sage: #DCE8DF;     /* Hijau Sage */
            --pesantren-charcoal: #27352F; /* Hijau Arang */
        }

        body.login-page {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--pesantren-ivory);
            background-image: url("{{ asset('images/bg-pesantren.webp') }}");
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            margin: 0;
            padding: 20px;
            overflow-x: hidden;
        }

        /* Overlay transparan + soft blur hanya pada foto background */
        body.login-page::before {
            content: "";
            position: fixed;
            inset: 0;
            background-color: rgba(247, 245, 237, 0.50);
            backdrop-filter: blur(2.5px);
            -webkit-backdrop-filter: blur(2.5px);
            z-index: 1;
            pointer-events: none;
        }

        /* Container Running Text (Jalan dari Kanan ke Kiri) */
        .marquee-container {
            position: absolute;
            left: 0;
            width: 100%;
            overflow: hidden;
            white-space: nowrap;
            z-index: 2;
            pointer-events: none;
            user-select: none;
        }

        .marquee-top {
            top: 25px;
        }

        .marquee-bottom {
            bottom: 25px;
        }

        .marquee-content {
            display: inline-block;
            font-family: 'Amiri', serif;
            font-size: clamp(2rem, 3.5vw, 3rem);
            font-weight: 700;
            color: var(--pesantren-primary);
            opacity: 0.85;
            text-shadow: 0 2px 10px rgba(198, 164, 91, 0.4);
            animation: moveRightToLeft 18s linear infinite;
        }

        @keyframes moveRightToLeft {
            0% {
                transform: translateX(100vw);
            }
            100% {
                transform: translateX(-100%);
            }
        }

        /* Card Form Utama Login */
        .login-card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border-radius: 24px;
            padding: 34px 28px;
            box-shadow: 0 14px 40px rgba(39, 53, 47, 0.14);
            border: 1px solid var(--pesantren-sage);
        }

        .brand-logo {
            height: 80px;
            width: auto;
            max-width: 100%;
            display: block;
            margin: 0 auto 14px auto;
        }

        .login-card h3 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            color: var(--pesantren-primary);
            font-size: 22px;
            text-align: center;
            margin-bottom: 4px;
        }

        .login-card p.subtitle {
            text-align: center;
            color: #6b7280;
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 22px;
        }

        .role-options {
            display: flex;
            gap: 6px;
            margin-bottom: 20px;
            background: var(--pesantren-ivory);
            padding: 5px;
            border-radius: 14px;
            border: 1px solid var(--pesantren-sage);
        }

        .role-option {
            flex: 1;
            padding: 9px 4px;
            border: none;
            border-radius: 10px;
            background: transparent;
            color: var(--pesantren-charcoal);
            cursor: pointer;
            font-weight: 700;
            font-size: 13px;
            transition: all 0.2s ease;
        }

        .role-option.active {
            background: var(--pesantren-primary);
            color: #ffffff;
            box-shadow: 0 3px 8px rgba(23, 77, 58, 0.25);
        }

        .form-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--pesantren-charcoal);
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin-bottom: 6px;
        }

        .form-control {
            border-radius: 12px;
            padding: 11px 16px;
            border: 1px solid #d1d5db;
            font-size: 14px;
            background-color: #fafafa;
        }

        .form-control:focus {
            border-color: var(--pesantren-primary);
            box-shadow: 0 0 0 3px rgba(23, 77, 58, 0.15);
            background-color: #ffffff;
        }

        .btn-mic {
            background-color: var(--pesantren-primary);
            color: #ffffff;
            border-radius: 12px;
            padding: 12px;
            font-weight: 700;
            font-size: 14px;
            border: none;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(23, 77, 58, 0.25);
        }

        .btn-mic:hover {
            background-color: #123c2d;
            color: #ffffff;
            transform: translateY(-1px);
        }

        .register-link {
            color: var(--pesantren-primary);
            font-weight: 700;
            text-decoration: none;
        }

        .register-link:hover {
            color: var(--pesantren-gold);
            text-decoration: underline;
        }

        .password-toggle-btn {
            border-top-right-radius: 12px !important;
            border-bottom-right-radius: 12px !important;
            background: #fafafa;
            border-color: #d1d5db;
            color: #6b7280;
        }

        .password-toggle-btn:hover {
            background: #f3f4f6;
            color: var(--pesantren-primary);
        }
    </style>
</head>

<body class="login-page">

    <!-- Running Text Bismillah Atas (Bergerak Kanan ke Kiri) -->
    <div class="marquee-container marquee-top">
        <div class="marquee-content">
            بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ
        </div>
    </div>

    <!-- Halaman Utama Card Login -->
    <div class="login-card">

        <!-- Logo Resmi Pesantren MIC -->
        <img src="{{ asset('images/logo.png') }}" alt="Logo MIC" class="brand-logo">

        <h3>Ujian Berbasis Komputer</h3>
        <p class="subtitle">Pondok Pesantren MIC Samarinda</p>

        <!-- Flash Alert Sukses -->
        @if (session('success'))
            <div class="alert alert-success py-2 px-3 text-center mb-3" style="font-size: 12px; border-radius: 10px;">
                <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
            </div>
        @endif

        <!-- Flash Alert Error -->
        @if (session('error'))
            <div class="alert alert-danger py-2 px-3 text-center mb-3" style="font-size: 12px; border-radius: 10px;">
                <i class="fa-solid fa-circle-xmark me-1"></i> {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger py-2 px-3 text-center mb-3" style="font-size: 12px; border-radius: 10px;">
                <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.process') }}">
            @csrf

            <label class="form-label d-block">Login Sebagai</label>

            <!-- Pilihan Role Siswa, Guru, & Admin -->
            <div class="role-options">
                <button type="button" class="role-option active" data-role="siswa" onclick="pilihRole('siswa', this)">
                    Siswa
                </button>

                <button type="button" class="role-option" data-role="guru" onclick="pilihRole('guru', this)">
                    Guru
                </button>

                <button type="button" class="role-option" data-role="admin" onclick="pilihRole('admin', this)">
                    Admin
                </button>
            </div>

            <input type="hidden" id="role" name="role" value="{{ old('role', 'siswa') }}">

            <div class="mb-3">
                <label for="login" id="login-label" class="form-label">
                    {{ old('role') === 'admin' ? 'Username Admin' : (old('role') === 'guru' ? 'NIP Guru' : 'NIS Siswa') }}
                </label>

                <input type="text" id="login" name="login" class="form-control" value="{{ old('login') }}" 
                       placeholder="{{ old('role') === 'admin' ? 'Masukkan username admin' : (old('role') === 'guru' ? 'Masukkan NIP guru' : 'Masukkan NIS siswa') }}" required autofocus>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">
                    Password
                </label>

                <div class="input-group">
                    <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" required style="border-top-right-radius: 0; border-bottom-right-radius: 0;">
                    <button type="button" class="btn btn-outline-secondary password-toggle-btn" onclick="togglePassword()" tabindex="-1">
                        <i class="fa-regular fa-eye" id="togglePasswordIcon"></i>
                    </button>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label text-muted" for="remember" style="font-size: 12px;">
                        Ingat Saya
                    </label>
                </div>
                <a href="{{ route('password.request') }}" class="register-link small" style="font-size: 12px;">
                    Lupa Password?
                </a>
            </div>

            <button type="submit" id="btn-submit" class="btn btn-mic w-100">
                <span id="btn-submit-text">Masuk sebagai Siswa</span>
            </button>
        </form>

    </div>

    <!-- Running Text Bismillah Bawah (Bergerak Kanan ke Kiri) -->
    <div class="marquee-container marquee-bottom">
        <div class="marquee-content">
            بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ
        </div>
    </div>

    <script>
        function pilihRole(role, tombol) {
            document.getElementById('role').value = role;

            document.querySelectorAll('.role-option').forEach(function (item) {
                item.classList.remove('active');
            });

            tombol.classList.add('active');

            const label = document.getElementById('login-label');
            const input = document.getElementById('login');
            const submitText = document.getElementById('btn-submit-text');

            if (role === 'siswa') {
                label.textContent = 'NIS Siswa';
                input.placeholder = 'Masukkan NIS siswa';
                submitText.textContent = 'Masuk sebagai Siswa';
            } else if (role === 'guru') {
                label.textContent = 'NIP Guru';
                input.placeholder = 'Masukkan NIP guru';
                submitText.textContent = 'Masuk sebagai Guru';
            } else if (role === 'admin') {
                label.textContent = 'Username Admin';
                input.placeholder = 'Masukkan username admin';
                submitText.textContent = 'Masuk sebagai Admin';
            }
        }

        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const icon = document.getElementById('togglePasswordIcon');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const role = document.getElementById('role').value || 'siswa';
            const tombol = document.querySelector(
                '.role-option[data-role="' + role + '"]'
            );

            if (tombol) {
                pilihRole(role, tombol);
            }
        });

        @if (session('success'))
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: {!! json_encode(session('success')) !!},
                confirmButtonColor: '#174D3A',
                confirmButtonText: 'OK, Lanjut Masuk'
            });
        @endif
    </script>

</body>
</html>