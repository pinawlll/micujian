<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Header Anti-Cache untuk Mencegah Back-History Setelah Logout -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, max-age=0, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="Sat, 01 Jan 1990 00:00:00 GMT">

    @php
        $pageTitle = trim($__env->yieldContent('title'));
        $appName = config('app.name', 'MICXAM MIC Examination System');
    @endphp
    <title>{{ $pageTitle !== '' ? $pageTitle . ' — ' . $appName : $appName }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- SweetAlert2 (Modal Dialog Modern) -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Custom Tailwind Configuration untuk Palet Warna Pesantren -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        pesantren: {
                            primary: '#174D3A',   // Hijau Pesantren
                            gold: '#C6A45B',      // Emas
                            ivory: '#F7F5ED',     // Putih Gading
                            sage: '#DCE8DF',      // Hijau Sage
                            charcoal: '#27352F',  // Hijau Arang
                        }
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        serif: ['Playfair Display', 'serif'],
                        arabic: ['Amiri', 'serif'],
                    }
                }
            }
        }
    </script>

    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Google Fonts: Plus Jakarta Sans, Playfair Display, & Amiri -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400&family=Playfair+Display:ital,wght@0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- SweetAlert2 Custom Styling Tematik Pesantren -->
    <style>
        .swal2-popup.pesantren-swal {
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            background-color: #F7F5ED !important;
            color: #27352F !important;
            border-radius: 1.5rem !important;
            border: 1.5px solid rgba(198, 164, 91, 0.65) !important;
            padding: 1.75rem !important;
            box-shadow: 0 25px 50px -12px rgba(23, 77, 58, 0.35) !important;
        }
        .swal2-popup.pesantren-swal .swal2-title {
            font-family: 'Playfair Display', serif !important;
            color: #174D3A !important;
            font-weight: 800 !important;
            font-size: 1.35rem !important;
        }
        .swal2-popup.pesantren-swal .swal2-html-container {
            color: #27352F !important;
        }
        .swal2-popup.pesantren-swal .swal2-actions {
            gap: 0.75rem !important;
            margin-top: 1.5rem !important;
        }
    </style>

    <style>
        :root {
            --mic-primary: #174D3A;
            --mic-gold: #C6A45B;
            --mic-ivory: #F7F5ED;
            --mic-sage: #DCE8DF;
            --mic-charcoal: #27352F;
            --mic-touch-target: 44px;
            --mic-mobile-gap: 0.75rem;
            --mic-input-font: 16px;
        }

        /* Background Halaman */
        body {
            background-color: var(--mic-ivory);
            color: var(--mic-charcoal);
        }

        .mic-bg-photo {
            background-image: url("{{ asset('images/bg-pesantren.webp') }}");
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            filter: blur(2.5px);
            transform: scale(1.02);
        }

        /* Keterbacaan input, select, dan option pada seluruh halaman */
        select,
        select option {
            background-color: var(--mic-ivory);
            color: var(--mic-charcoal);
        }

        input::placeholder,
        textarea::placeholder {
            color: rgba(39, 53, 47, 0.58);
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .animated-banner {
            background: linear-gradient(-45deg, #174D3A, #27352F, #3b6b57, #6e9885, #174D3A);
            background-size: 300% 300%;
            animation: gradientShift 10s ease infinite;
        }

        @keyframes pulseGlow {
            0%, 100% { transform: scale(1) rotate(0deg); opacity: 0.35; }
            50% { transform: scale(1.2) rotate(15deg); opacity: 0.6; }
        }

        .glow-orb {
            animation: pulseGlow 8s ease-in-out infinite;
        }

        /* Kartu logo MIC di header: kontras di atas hijau + shimmer emas */
        .mic-logo-badge {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 7px 15px;
            border-radius: 22px;
            background: #FBF6EA;
            border: 1.5px solid #C9A961;
            box-shadow: 0 5px 16px rgba(0, 0, 0, 0.28);
            overflow: hidden;
            isolation: isolate;
            transition: transform 0.2s ease;
        }
        .group:hover .mic-logo-badge {
            transform: scale(1.04);
        }
        .mic-logo-badge::before {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            box-shadow: 0 0 16px 2px rgba(201, 169, 97, 0.55);
            opacity: 0.4;
            pointer-events: none;
            animation: micLogoLumen 4.5s ease-in-out infinite;
            z-index: 1;
        }
        .mic-logo-badge::after {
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
            animation: micLogoShimmer 6.5s ease-in-out infinite;
            z-index: 3;
        }
        .mic-logo-img {
            position: relative;
            z-index: 2;
            display: block;
            height: 42px;
            width: auto;
            max-width: 145px;
            object-fit: contain;
            animation: micLogoIn 0.55s ease-out both;
        }
        @keyframes micLogoIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes micLogoShimmer {
            0%, 55% { transform: translateX(-160%) skewX(-18deg); opacity: 0; }
            58% { opacity: 0.9; }
            88% { transform: translateX(360%) skewX(-18deg); opacity: 0.9; }
            91%, 100% { transform: translateX(360%) skewX(-18deg); opacity: 0; }
        }
        @keyframes micLogoLumen {
            0%, 100% { opacity: 0.35; }
            50% { opacity: 0.85; }
        }
        @media (max-width: 640px) {
            .mic-logo-badge {
                padding: 5px 10px;
                border-radius: 18px;
            }
            .mic-logo-img {
                height: 34px;
                max-width: 118px;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .mic-logo-badge,
            .group:hover .mic-logo-badge {
                transition: none;
            }
            .mic-logo-badge::before,
            .mic-logo-badge::after,
            .mic-logo-img {
                animation: none;
            }
            .mic-logo-badge::after {
                display: none;
            }
        }

        /* Responsif mobile bersama untuk seluruh halaman */
        @media (max-width: 767px) {
            html, body {
                max-width: 100%;
                overflow-x: hidden;
                overflow-x: clip;
            }
            main {
                overflow-x: hidden;
                overflow-x: clip;
            }
            img, svg, video, canvas {
                max-width: 100%;
                height: auto;
            }
            input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]),
            select,
            textarea {
                font-size: var(--mic-input-font) !important;
            }
            main button,
            main a.btn,
            main a.inline-flex,
            main input[type="submit"],
            main input[type="button"],
            main .btn,
            nav button,
            nav a {
                min-height: var(--mic-touch-target);
            }
            .btn-sm {
                min-height: var(--mic-touch-target);
            }
            main .overflow-x-auto,
            .overflow-x-auto {
                max-width: 100%;
                -webkit-overflow-scrolling: touch;
            }
            .fixed.inset-0 {
                overflow-y: auto;
                -webkit-overflow-scrolling: touch;
            }
            .fixed.inset-0 > div {
                max-height: calc(100dvh - (var(--mic-mobile-gap) * 2));
                overflow-y: auto;
            }
            .mic-mobile-nav-link {
                min-height: var(--mic-touch-target);
            }
        }
    </style>

    @stack('styles')
</head>
<body class="text-pesantren-charcoal font-sans min-h-screen flex flex-col antialiased relative">

    <!-- Layer Foto Background Terpisah (hanya foto yang diblur 2.5px) -->
    <div class="fixed inset-0 mic-bg-photo -z-20 pointer-events-none" aria-hidden="true"></div>

    <!-- Overlay Putih Gading ringan agar foto gedung tetap terlihat jelas -->
    <div class="fixed inset-0 -z-10 pointer-events-none" style="background-color: rgba(247, 245, 237, 0.50);" aria-hidden="true"></div>

    <!-- Top Navigation Bar -->
    <nav class="bg-pesantren-primary/95 text-white shadow-lg border-b-2 border-pesantren-gold sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-20 items-center">
                
                <!-- Brand / Logo MICXAM -->
                <div class="flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center group">
                        <div class="mic-logo-badge">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo MICXAM" class="mic-logo-img">
                        </div>
                    </a>
                </div>

                @auth
                <div class="flex items-center gap-2 lg:gap-4">
                    <div class="hidden lg:flex items-center space-x-2 lg:space-x-4">
                    @if(Auth::user()->role === 'guru')
                    <!-- Unit Switcher Navigasi Guru (Semua, MA, MTs) -->
                    <div class="hidden sm:flex items-center gap-1 bg-black/20 backdrop-blur-md p-1 rounded-2xl border border-white/10 text-xs font-bold">
                        <a href="{{ route('exams.index') }}" 
                           class="px-3 py-1.5 rounded-xl transition {{ request()->routeIs('exams.index') && !request()->route('jenjang') ? 'bg-white text-pesantren-primary shadow-xs' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                            <i class="fa-solid fa-layer-group mr-1"></i> Semua
                        </a>
                        <a href="{{ route('exams.ma') }}" 
                           class="px-3 py-1.5 rounded-xl transition {{ (request()->routeIs('exams.ma') || request()->route('jenjang') === 'MA') ? 'bg-amber-400 text-amber-950 shadow-xs' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                            <i class="fa-solid fa-school-flag mr-1"></i> Ujian MA
                        </a>
                        <a href="{{ route('exams.mts') }}" 
                           class="px-3 py-1.5 rounded-xl transition {{ (request()->routeIs('exams.mts') || request()->route('jenjang') === 'MTs') ? 'bg-emerald-400 text-emerald-950 shadow-xs' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                            <i class="fa-solid fa-school mr-1"></i> Ujian MTs
                        </a>
                    </div>

                    <!-- Badge / Tombol "Kelas Ajar" Guru -->
                    @php
                        $navTaught = Auth::user()->taught_classes ?? [];
                        if (is_string($navTaught)) {
                            $navTaught = json_decode($navTaught, true) ?? [];
                        }
                        $navTaughtCount = is_array($navTaught) ? count(array_filter($navTaught)) : 0;
                    @endphp

                    @if($navTaughtCount > 0)
                        <a href="{{ route('teacher.students.index') }}" 
                           class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold transition shadow-xs {{ request()->routeIs('teacher.students*') ? 'bg-pesantren-gold text-pesantren-primary border-pesantren-gold' : 'bg-white/10 hover:bg-white/20 text-pesantren-gold border-pesantren-gold/40 hover:border-pesantren-gold' }}"
                           title="Daftar Siswa Kelas Ajar: {{ implode(', ', $navTaught) }}">
                            <i class="fa-solid fa-graduation-cap"></i>
                            <span>Kelas Ajar ({{ $navTaughtCount }} Kelas)</span>
                        </a>
                    @else
                        <a href="{{ route('profile.show') }}" 
                           class="hidden sm:inline-flex items-center gap-1.5 bg-amber-500/20 hover:bg-amber-500/30 text-amber-200 border border-amber-400/40 px-3 py-1.5 rounded-xl text-xs font-bold transition shadow-xs"
                           title="Klik untuk memilih kelas-kelas yang Anda ampu di profil akun">
                            <i class="fa-solid fa-circle-exclamation text-amber-300"></i>
                            <span>Atur Kelas Ajar</span>
                        </a>
                    @endif
                    @endif

                    @if(Auth::user()->role === 'admin')
                    <div class="hidden sm:flex items-center gap-1.5 bg-black/20 backdrop-blur-md p-1.5 rounded-2xl border border-white/10 text-xs font-bold">
                        <a href="{{ route('admin.users.index') }}"
                           class="px-3 py-1.5 rounded-xl transition {{ request()->routeIs('admin.users.index') ? 'bg-white text-pesantren-primary shadow-xs' : 'text-white/85 hover:text-white hover:bg-white/10' }}">
                            <i class="fa-solid fa-gauge mr-1"></i> Dashboard
                        </a>
                        <a href="{{ route('admin.users.gurus') }}"
                           class="px-3 py-1.5 rounded-xl transition {{ request()->routeIs('admin.users.gurus') ? 'bg-white text-pesantren-primary shadow-xs' : 'text-white/85 hover:text-white hover:bg-white/10' }}">
                            <i class="fa-solid fa-chalkboard-user mr-1"></i> Akun Guru
                        </a>
                        <a href="{{ route('admin.users.siswas') }}"
                           class="px-3 py-1.5 rounded-xl transition {{ request()->routeIs('admin.users.siswas') ? 'bg-white text-pesantren-primary shadow-xs' : 'text-white/85 hover:text-white hover:bg-white/10' }}">
                            <i class="fa-solid fa-user-graduate mr-1"></i> Akun Siswa
                        </a>
                    </div>
                    @endif

                    @if(Auth::user()->role === 'siswa')
                    <a href="{{ route('student.card') }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold transition shadow-xs cursor-pointer {{ request()->routeIs('student.card*') ? 'bg-pesantren-gold text-pesantren-primary border-pesantren-gold' : 'bg-white/10 hover:bg-white/20 text-white border-white/20 hover:border-pesantren-gold' }}"
                       title="Lihat & Unduh Kartu Peserta Ujian Anda">
                        <i class="fa-solid fa-id-card"></i>
                        <span>Kartu Peserta</span>
                    </a>
                    <a href="{{ route('student.classmates') }}" 
                       class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold transition shadow-xs cursor-pointer {{ request()->routeIs('student.classmates*') ? 'bg-pesantren-gold text-pesantren-primary border-pesantren-gold' : 'bg-white/10 hover:bg-white/20 text-pesantren-gold border-pesantren-gold/40 hover:border-pesantren-gold' }}"
                       title="Lihat Daftar Teman Sekelas ({{ Auth::user()->jenjang ? 'Unit ' . Auth::user()->jenjang : 'Siswa' }} &bull; {{ Auth::user()->kelas ?? '-' }})">
                        <i class="fa-solid fa-users"></i>
                        <span>{{ Auth::user()->jenjang ? 'Unit ' . Auth::user()->jenjang : 'Siswa' }} &bull; {{ Auth::user()->kelas ?? '-' }}</span>
                    </a>
                    @endif

                    <!-- Menu Profil Pengguna -->
                    <a href="{{ route('profile.show') }}" class="flex items-center space-x-3 bg-white/10 hover:bg-white/20 p-2 rounded-2xl border border-white/10 transition group">
                        @php
                            $userAvatar = Auth::user()->avatar ?: Auth::user()->profile_photo;
                        @endphp
                        @if($userAvatar)
                            <img src="{{ asset('storage/' . $userAvatar) }}" 
                                 alt="Foto Profil" 
                                 class="w-9 h-9 rounded-xl object-cover shadow-sm border border-pesantren-gold"
                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                            <div class="hidden w-9 h-9 rounded-xl bg-pesantren-gold text-pesantren-primary font-black flex items-center justify-center text-sm shadow-sm group-hover:scale-105 transition">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </div>
                        @else
                            <div class="w-9 h-9 rounded-xl bg-pesantren-gold text-pesantren-primary font-black flex items-center justify-center text-sm shadow-sm group-hover:scale-105 transition">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </div>
                        @endif
                        <div class="hidden md:flex flex-col text-left">
                            <span class="text-xs font-bold leading-tight text-white">{{ Auth::user()->name }}</span>
                            <span class="text-[10px] text-pesantren-sage capitalize font-medium flex items-center mt-0.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-pesantren-gold mr-1.5"></span>
                                {{ Auth::user()->role }}
                                @if(Auth::user()->role === 'siswa' && Auth::user()->kelas)
                                    <span class="text-white/70 ml-1">({{ Auth::user()->jenjang ? Auth::user()->jenjang . ' - ' : '' }}{{ Auth::user()->kelas }})</span>
                                @endif
                            </span>
                        </div>
                    </a>

                    <!-- Tombol Keluar / Logout -->
                    <form method="POST" action="{{ route('logout') }}"
                          data-mic-confirm="Apakah Anda yakin ingin keluar dari MICXAM MIC Examination System?"
                          data-mic-confirm-title="Konfirmasi Keluar"
                          data-mic-confirm-type="warning"
                          data-mic-confirm-ok="Ya, Keluar">
                        @csrf
                        <button type="submit" class="bg-rose-700/80 hover:bg-rose-800 text-white px-3.5 py-2 rounded-xl text-xs font-bold transition duration-150 flex items-center justify-center gap-2 min-w-[44px] shadow-sm">
                            <i class="fa-solid fa-right-from-bracket"></i>
                            <span class="hidden md:inline">Keluar</span>
                        </button>
                    </form>
                    </div>

                    <button type="button" id="mic-mobile-nav-toggle"
                            class="lg:hidden inline-flex items-center justify-center w-11 h-11 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white transition"
                            aria-controls="mic-mobile-nav" aria-expanded="false" aria-label="Buka menu navigasi">
                        <i class="fa-solid fa-bars text-base" id="mic-mobile-nav-icon"></i>
                    </button>
                </div>
                @endauth
            </div>
        </div>

        @include('partials.mobile-nav')
    </nav>

    <!-- Main Content Container -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 z-10">
        
        <!-- Flash Notification Success -->
        @if(session('success'))
            <div class="mb-6 p-4 bg-pesantren-ivory border-l-4 border-pesantren-primary rounded-r-2xl shadow-md flex items-center justify-between gap-3 text-pesantren-charcoal">
                <div class="flex items-center space-x-3">
                    <i class="fa-solid fa-circle-check text-pesantren-primary text-xl shrink-0"></i>
                    <div class="text-sm font-semibold">{{ session('success') }}</div>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-pesantren-charcoal/60 hover:text-pesantren-charcoal p-1" aria-label="Tutup">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
        @endif

        <!-- Flash Notification Error -->
        @if(session('error'))
            <div class="mb-6 p-4 bg-pesantren-ivory border-l-4 border-rose-700 rounded-r-2xl shadow-md flex items-center justify-between gap-3 text-rose-900">
                <div class="flex items-center space-x-3">
                    <i class="fa-solid fa-circle-xmark text-rose-700 text-xl shrink-0"></i>
                    <div class="text-sm font-semibold">{{ session('error') }}</div>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-rose-800/60 hover:text-rose-900 p-1" aria-label="Tutup">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
        @endif

        <!-- Flash Notification Warning -->
        @if(session('warning'))
            <div class="mb-6 p-4 bg-pesantren-ivory border-l-4 border-pesantren-gold rounded-r-2xl shadow-md flex items-center justify-between gap-3 text-pesantren-charcoal">
                <div class="flex items-center space-x-3">
                    <i class="fa-solid fa-triangle-exclamation text-pesantren-gold text-xl shrink-0"></i>
                    <div class="text-sm font-semibold">{{ session('warning') }}</div>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-pesantren-charcoal/60 hover:text-pesantren-charcoal p-1" aria-label="Tutup">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
        @endif

        <!-- Flash Notification Info -->
        @if(session('info'))
            <div class="mb-6 p-4 bg-pesantren-sage border-l-4 border-pesantren-primary rounded-r-2xl shadow-md flex items-center justify-between gap-3 text-pesantren-charcoal">
                <div class="flex items-center space-x-3">
                    <i class="fa-solid fa-circle-info text-pesantren-primary text-xl shrink-0"></i>
                    <div class="text-sm font-semibold">{{ session('info') }}</div>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-pesantren-charcoal/60 hover:text-pesantren-charcoal p-1" aria-label="Tutup">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer Nuansa Islami -->
    <footer class="bg-pesantren-charcoal/95 text-white border-t-4 border-pesantren-gold py-6 text-center text-xs mt-auto z-10">
        <div class="max-w-7xl mx-auto px-4 space-y-2">
            <p class="font-arabic text-base text-pesantren-gold mb-1">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</p>
            <p class="font-medium text-pesantren-sage">&copy; {{ date('Y') }} MICXAM MIC Examination System — Pendidikan Islam yang Unggul & Berkarakter.</p>
        </div>
    </footer>

    <!-- Modal Input Token Ujian Siswa -->
    <div id="exam-token-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 text-center space-y-5 border border-slate-200 shadow-2xl relative">
            <button type="button" onclick="closeExamTokenModal()" class="absolute top-5 right-5 text-slate-400 hover:text-slate-600 w-8 h-8 rounded-full flex items-center justify-center transition">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>

            <div class="w-14 h-14 bg-pesantren-sage/50 text-pesantren-primary rounded-2xl flex items-center justify-center mx-auto text-2xl shadow-sm border border-pesantren-primary/20">
                <i class="fa-solid fa-key text-pesantren-gold"></i>
            </div>

            <div>
                <h3 class="text-lg font-black text-pesantren-charcoal font-serif">Kunci Token Ujian</h3>
                <p class="text-xs text-slate-500 mt-1" id="token-modal-exam-title">Masukkan 5 digit token ujian yang diberikan oleh pengawas.</p>
            </div>

            <form id="token-verify-form" method="GET" action="" class="space-y-4">
                <div>
                    <input type="text" 
                           id="modal-token-input" 
                           name="token" 
                           required 
                           maxlength="10" 
                           autocomplete="off" 
                           placeholder="CONTOH: 5A9KB"
                           class="w-full text-center text-xl font-mono font-black tracking-widest uppercase p-3.5 rounded-2xl border-2 border-slate-200 focus:border-pesantren-primary focus:ring-2 focus:ring-pesantren-primary/20 outline-none bg-slate-50 text-pesantren-primary placeholder:text-slate-300">
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <button type="button" onclick="closeExamTokenModal()" class="w-1/2 py-3 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold transition">
                        Batal
                    </button>
                    <button type="submit" class="w-1/2 py-3 rounded-xl bg-pesantren-primary hover:bg-emerald-900 text-white text-xs font-black shadow-md transition flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Mulai Ujian</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function promptExamToken(examId, examTitle, takeUrl) {
            const modal = document.getElementById('exam-token-modal');
            const titleEl = document.getElementById('token-modal-exam-title');
            const form = document.getElementById('token-verify-form');
            const input = document.getElementById('modal-token-input');

            if (modal && form && input) {
                if (titleEl) {
                    titleEl.innerText = 'Ujian: ' + examTitle + '. Masukkan 5 digit token resmi pengawas.';
                }
                form.action = takeUrl;
                input.value = '';
                modal.classList.remove('hidden');
                setTimeout(() => input.focus(), 100);
            }
        }

        function closeExamTokenModal() {
            const modal = document.getElementById('exam-token-modal');
            if (modal) {
                modal.classList.add('hidden');
            }
        }

        // Mencegah Back-Forward Cache (bfcache) menampilkan halaman lama setelah logout
        window.addEventListener('pageshow', function (event) {
            if (event.persisted || (window.performance && window.performance.navigation && window.performance.navigation.type === 2) || (window.performance && window.performance.getEntriesByType && window.performance.getEntriesByType('navigation')[0]?.type === 'back_forward')) {
                window.location.reload();
            }
        });
    </script>

    @include('partials.mic-dialog')
    @stack('scripts')
</body>
</html>