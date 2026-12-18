<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar Akun Baru — MICXAM MIC Examination System</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400&family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --pesantren-primary: #174D3A;
            --pesantren-gold: #C6A45B;
            --pesantren-ivory: #F7F5ED;
            --pesantren-sage: #DCE8DF;
            --pesantren-charcoal: #27352F;
        }

        body.register-page {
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
            padding: 24px 16px;
        }

        body.register-page::before {
            content: "";
            position: fixed;
            inset: 0;
            background-color: rgba(247, 245, 237, 0.55);
            backdrop-filter: blur(2.5px);
            -webkit-backdrop-filter: blur(2.5px);
            z-index: 1;
            pointer-events: none;
        }

        .register-card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 680px;
            background: #ffffff;
            border-radius: 24px;
            padding: 32px 28px;
            box-shadow: 0 14px 40px rgba(39, 53, 47, 0.14);
            border: 1px solid var(--pesantren-sage);
        }

        .brand-logo-badge {
            position: relative;
            width: 100%;
            max-width: 330px;
            margin: 0 auto 14px auto;
            padding: 12px 18px;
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
            max-width: 300px;
            height: auto;
            max-height: 165px;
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

        .register-card h3 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            color: var(--pesantren-primary);
            font-size: 22px;
            text-align: center;
            margin-bottom: 4px;
        }

        .register-card p.subtitle {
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

        .form-control,
        .form-select {
            border-radius: 12px;
            padding: 10px 14px;
            border: 1px solid #d1d5db;
            font-size: 14px;
            background-color: #fafafa;
        }

        .form-control:focus,
        .form-select:focus {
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

        .login-link {
            color: var(--pesantren-primary);
            font-weight: 700;
            text-decoration: none;
        }

        .login-link:hover {
            color: var(--pesantren-gold);
            text-decoration: underline;
        }

        .class-check-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 8px;
        }

        .class-check-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border: 1px solid var(--pesantren-sage);
            border-radius: 10px;
            background: #fafafa;
            font-size: 13px;
            font-weight: 600;
            color: var(--pesantren-charcoal);
        }
    </style>
    @include('partials.auth-responsive')
</head>

<body class="register-page">

    <div class="register-card">
        <div class="brand-logo-badge">
            <img src="{{ asset('images/logo.png') }}" alt="Logo MICXAM" class="brand-logo">
        </div>

        <h3>Daftar Akun Baru</h3>
        <p class="subtitle">MICXAM MIC Examination System</p>

        @if ($errors->any())
            <div class="alert alert-danger py-2 px-3 text-center mb-3" style="font-size: 12px; border-radius: 10px;">
                <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('register.process') }}">
            @csrf
            <input type="hidden" id="role" name="role" value="{{ old('role', 'siswa') }}">

            <label class="form-label d-block">Daftar Sebagai</label>
            <div class="role-options">
                <button type="button" class="role-option active" data-role="siswa" onclick="pilihRole('siswa', this)">
                    Siswa
                </button>
                <button type="button" class="role-option" data-role="guru" onclick="pilihRole('guru', this)">
                    Guru
                </button>
            </div>

            <div class="mb-3">
                <label for="name" class="form-label">Nama Lengkap *</label>
                <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}"
                       placeholder="Masukkan nama lengkap" required autocomplete="name">
            </div>

            <div class="mb-3">
                <label for="login" id="login-label" class="form-label">
                    {{ old('role') === 'guru' ? 'NIP *' : 'NIS *' }}
                </label>
                <input type="text" id="login" name="login" class="form-control" value="{{ old('login') }}"
                       placeholder="{{ old('role') === 'guru' ? 'Masukkan NIP guru' : 'Masukkan NIS siswa' }}" required>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="tempat_lahir" class="form-label">Tempat Lahir</label>
                    <input type="text" id="tempat_lahir" name="tempat_lahir" class="form-control"
                           value="{{ old('tempat_lahir') }}" placeholder="Contoh: Samarinda">
                </div>
                <div class="col-md-6">
                    <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                    <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-control"
                           value="{{ old('tanggal_lahir') }}">
                </div>
            </div>

            <div class="mb-3">
                <label for="jenis_kelamin" class="form-label">Jenis Kelamin</label>
                <select id="jenis_kelamin" name="jenis_kelamin" class="form-select">
                    <option value="">-- Pilih Jenis Kelamin --</option>
                    <option value="Laki-laki" {{ old('jenis_kelamin') === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                    <option value="Perempuan" {{ old('jenis_kelamin') === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                </select>
            </div>

            <div id="siswa-fields" class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="jenjang" class="form-label">Jenjang Pendidikan *</label>
                    <select id="jenjang" name="jenjang" class="form-select">
                        <option value="">-- Pilih Jenjang --</option>
                        <option value="MA" {{ old('jenjang') === 'MA' ? 'selected' : '' }}>MA</option>
                        <option value="MTs" {{ old('jenjang') === 'MTs' ? 'selected' : '' }}>MTs</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="kelas" class="form-label">Kelas *</label>
                    <select id="kelas" name="kelas" class="form-select">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($allClasses as $class)
                            <option value="{{ $class }}" {{ old('kelas') === $class ? 'selected' : '' }}>{{ $class }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div id="guru-fields" class="mb-3 d-none">
                <label class="form-label d-block">Kelas Ajar yang Diampu</label>
                <div class="class-check-list">
                    @foreach($allClasses as $class)
                        <label class="class-check-item">
                            <input type="checkbox" name="taught_classes[]" value="{{ $class }}"
                                {{ in_array($class, (array) old('taught_classes', []), true) ? 'checked' : '' }}>
                            <span>{{ $class }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label for="password" class="form-label">Password *</label>
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="Minimal 8 karakter" required minlength="8" autocomplete="new-password">
                </div>
                <div class="col-md-6">
                    <label for="password_confirmation" class="form-label">Konfirmasi Password *</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control"
                           placeholder="Ulangi password" required minlength="8" autocomplete="new-password">
                </div>
            </div>

            <button type="submit" class="btn btn-mic w-100">
                <i class="fa-solid fa-user-plus me-1"></i> Daftar Akun
            </button>
        </form>

        <div class="text-center mt-3" style="font-size: 12px;">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="login-link">Masuk di sini</a>
        </div>
    </div>

    <script>
        function pilihRole(role, tombol) {
            document.getElementById('role').value = role;

            document.querySelectorAll('.role-option').forEach(function (item) {
                item.classList.remove('active');
            });
            if (tombol) {
                tombol.classList.add('active');
            }

            const label = document.getElementById('login-label');
            const input = document.getElementById('login');
            const siswaFields = document.getElementById('siswa-fields');
            const guruFields = document.getElementById('guru-fields');

            if (role === 'guru') {
                label.textContent = 'NIP *';
                input.placeholder = 'Masukkan NIP guru';
                siswaFields.classList.add('d-none');
                guruFields.classList.remove('d-none');
            } else {
                label.textContent = 'NIS *';
                input.placeholder = 'Masukkan NIS siswa';
                siswaFields.classList.remove('d-none');
                guruFields.classList.add('d-none');
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const role = document.getElementById('role').value || 'siswa';
            const tombol = document.querySelector('.role-option[data-role="' + role + '"]');
            pilihRole(role, tombol);

            const jenjangSelect = document.getElementById('jenjang');
            const kelasSelect = document.getElementById('kelas');
            if (jenjangSelect && kelasSelect) {
                const updateKelas = function () {
                    const jenjang = jenjangSelect.value;
                    Array.from(kelasSelect.options).forEach(function (opt) {
                        if (!opt.value) return;
                        const num = parseInt((opt.value.match(/\d+/) || ['0'])[0], 10);
                        const allowed = !jenjang || (jenjang === 'MA' ? num >= 10 : num <= 9);
                        opt.hidden = !allowed;
                        opt.disabled = !allowed;
                        if (!allowed && opt.selected) {
                            kelasSelect.value = '';
                        }
                    });
                };
                jenjangSelect.addEventListener('change', updateKelas);
                updateKelas();
            }
        });
    </script>

</body>
</html>
