<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lupa & Reset Password — MICXAM MIC Examination System</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">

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

        body.forgot-page {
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
            padding: 30px 20px;
            overflow-x: hidden;
        }

        /* Overlay transparan + soft blur hanya pada foto background */
        body.forgot-page::before {
            content: "";
            position: fixed;
            inset: 0;
            background-color: rgba(247, 245, 237, 0.50);
            backdrop-filter: blur(2.5px);
            -webkit-backdrop-filter: blur(2.5px);
            z-index: 1;
            pointer-events: none;
        }

        /* Container Running Text Bismillah */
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

        /* Card Form Utama Reset Password */
        .reset-card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 480px;
            background: #ffffff;
            border-radius: 24px;
            padding: 34px 28px;
            box-shadow: 0 14px 40px rgba(39, 53, 47, 0.14);
            border: 1px solid var(--pesantren-sage);
        }

        .brand-logo-badge {
            position: relative;
            width: 100%;
            max-width: 290px;
            margin: 0 auto 14px auto;
            padding: 11px 16px;
            border-radius: 24px;
            background: #FBF6EA;
            border: 1.5px solid #C9A961;
            box-shadow: 0 8px 22px rgba(23, 77, 58, 0.14);
            overflow: hidden;
            isolation: isolate;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .brand-logo-badge::before {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            box-shadow: 0 0 16px 2px rgba(201, 169, 97, 0.5);
            opacity: 0.35;
            pointer-events: none;
            animation: logoLumen 4.5s ease-in-out infinite;
            z-index: 1;
        }
        .brand-logo-badge::after {
            content: "";
            position: absolute;
            top: -40%;
            left: 0;
            width: 45%;
            height: 180%;
            background: linear-gradient(105deg, rgba(255, 255, 255, 0) 0%, rgba(255, 246, 214, 0.8) 50%, rgba(255, 255, 255, 0) 100%);
            transform: translateX(-160%) skewX(-18deg);
            opacity: 0;
            pointer-events: none;
            animation: logoShimmer 6.5s ease-in-out infinite;
            z-index: 3;
        }
        .brand-logo {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 260px;
            height: auto;
            max-height: 145px;
            object-fit: contain;
            display: block;
            animation: logoIn 0.55s ease-out both;
        }
        @keyframes logoIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes logoShimmer {
            0%, 55% { transform: translateX(-160%) skewX(-18deg); opacity: 0; }
            58% { opacity: 0.9; }
            88% { transform: translateX(360%) skewX(-18deg); opacity: 0.9; }
            91%, 100% { transform: translateX(360%) skewX(-18deg); opacity: 0; }
        }
        @keyframes logoLumen {
            0%, 100% { opacity: 0.35; }
            50% { opacity: 0.8; }
        }
        @media (prefers-reduced-motion: reduce) {
            .brand-logo-badge::before,
            .brand-logo-badge::after,
            .brand-logo {
                animation: none;
            }
            .brand-logo-badge::after {
                display: none;
            }
        }

        .reset-card h3 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            color: var(--pesantren-primary);
            font-size: 22px;
            text-align: center;
            margin-bottom: 4px;
        }

        .reset-card p.subtitle {
            text-align: center;
            color: #6b7280;
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 20px;
        }

        .role-options {
            display: flex;
            gap: 6px;
            margin-bottom: 18px;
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

        .back-link {
            color: var(--pesantren-primary);
            font-weight: 700;
            text-decoration: none;
        }

        .back-link:hover {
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

        .info-box {
            background-color: rgba(220, 232, 223, 0.4);
            border-left: 4px solid var(--pesantren-primary);
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 11.5px;
            color: var(--pesantren-charcoal);
            margin-bottom: 18px;
        }
    </style>
    @include('partials.auth-responsive')
</head>

<body class="forgot-page">

    <!-- Running Text Bismillah Atas -->
    <div class="marquee-container marquee-top">
        <div class="marquee-content">
            بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ
        </div>
    </div>

    <!-- Halaman Utama Card Reset Password -->
    <div class="reset-card">

        <!-- Logo Resmi MICXAM MIC Examination System -->
        <div class="brand-logo-badge">
            <img src="{{ asset('images/logo.png') }}" alt="Logo MICXAM" class="brand-logo">
        </div>

        <h3>Atur Ulang Password</h3>
        <p class="subtitle">Verifikasi Mandiri Akun MICXAM MIC Examination System</p>

        <div class="info-box">
            <i class="fa-solid fa-circle-info text-success me-1"></i>
            Masukkan <strong>NIS/NIP</strong> dan <strong>Tanggal Lahir</strong> yang terdaftar pada akun Anda untuk verifikasi identitas secara mandiri.
        </div>

        <!-- Flash Alert Error -->
        @if ($errors->any())
            <div class="alert alert-danger py-2 px-3 mb-3" style="font-size: 12px; border-radius: 10px;">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-triangle-exclamation me-2 fs-6"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf

            <label class="form-label d-block">Pilih Peran Akun</label>

            <!-- Pilihan Role Siswa & Guru -->
            <div class="role-options">
                <button type="button" class="role-option active" data-role="siswa" onclick="pilihRole('siswa', this)">
                    <i class="fa-solid fa-user-graduate me-1"></i> Siswa
                </button>

                <button type="button" class="role-option" data-role="guru" onclick="pilihRole('guru', this)">
                    <i class="fa-solid fa-chalkboard-user me-1"></i> Guru
                </button>
            </div>

            <input type="hidden" id="role" name="role" value="{{ old('role', 'siswa') }}">

            <!-- Input NIS / NIP -->
            <div class="mb-3">
                <label for="login" id="login-label" class="form-label">
                    {{ old('role', 'siswa') === 'guru' ? 'NIP Guru *' : 'NIS Siswa *' }}
                </label>

                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0" style="border-radius: 12px 0 0 12px;">
                        <i class="fa-solid fa-id-card text-muted"></i>
                    </span>
                    <input type="text" id="login" name="login" class="form-control" style="border-radius: 0 12px 12px 0;"
                           value="{{ old('login') }}" 
                           placeholder="{{ old('role', 'siswa') === 'guru' ? 'Masukkan NIP terdaftar' : 'Masukkan NIS terdaftar' }}" 
                           required autofocus>
                </div>
            </div>

            <!-- Input Tanggal Lahir -->
            <div class="mb-3">
                <label for="tanggal_lahir" class="form-label">
                    Tanggal Lahir Terdaftar *
                </label>

                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0" style="border-radius: 12px 0 0 12px;">
                        <i class="fa-solid fa-calendar-day text-muted"></i>
                    </span>
                    <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-control" style="border-radius: 0 12px 12px 0;"
                           value="{{ old('tanggal_lahir') }}" required>
                </div>
                <div class="form-text" style="font-size: 11px;">
                    Format tanggal lahir yang digunakan saat pendaftaran akun.
                </div>
            </div>

            <!-- Input Password Baru -->
            <div class="mb-3">
                <label for="password" class="form-label">
                    Password Baru *
                </label>

                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0" style="border-radius: 12px 0 0 12px;">
                        <i class="fa-solid fa-lock text-muted"></i>
                    </span>
                    <input type="password" id="password" name="password" class="form-control" style="border-radius: 0;"
                           placeholder="Minimal 6 karakter" required>
                    <button type="button" class="btn btn-outline-secondary password-toggle-btn" onclick="togglePassword('password', 'togglePasswordIcon')" tabindex="-1">
                        <i class="fa-regular fa-eye" id="togglePasswordIcon"></i>
                    </button>
                </div>
            </div>

            <!-- Input Konfirmasi Password Baru -->
            <div class="mb-4">
                <label for="password_confirmation" class="form-label">
                    Konfirmasi Password Baru *
                </label>

                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0" style="border-radius: 12px 0 0 12px;">
                        <i class="fa-solid fa-lock-open text-muted"></i>
                    </span>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" style="border-radius: 0;"
                           placeholder="Ulangi password baru" required>
                    <button type="button" class="btn btn-outline-secondary password-toggle-btn" onclick="togglePassword('password_confirmation', 'toggleConfirmPasswordIcon')" tabindex="-1">
                        <i class="fa-regular fa-eye" id="toggleConfirmPasswordIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" id="btn-submit" class="btn btn-mic w-100">
                <i class="fa-solid fa-key me-1"></i>
                <span id="btn-submit-text">Simpan Password Baru</span>
            </button>
        </form>

        <!-- Link Kembali ke Login -->
        <div class="mt-4 text-center">
            <span class="text-muted small">Sudah ingat password Anda?</span>
            <a href="{{ route('login') }}" class="back-link small ms-1">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Halaman Login
            </a>
        </div>

    </div>

    <!-- Running Text Bismillah Bawah -->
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

            if (role === 'siswa') {
                label.innerHTML = 'NIS Siswa *';
                input.placeholder = 'Masukkan NIS terdaftar';
            } else {
                label.innerHTML = 'NIP Guru *';
                input.placeholder = 'Masukkan NIP terdaftar';
            }
        }

        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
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
    </script>

</body>
</html>

