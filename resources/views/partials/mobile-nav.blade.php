@auth
@php
    $mobileUser = Auth::user();
    $mobileAvatar = $mobileUser->avatar ?: $mobileUser->profile_photo;
    $mobileTaught = $mobileUser->taught_classes ?? [];
    if (is_string($mobileTaught)) {
        $mobileTaught = json_decode($mobileTaught, true) ?? [];
    }
    $mobileTaughtCount = is_array($mobileTaught) ? count(array_filter($mobileTaught)) : 0;
@endphp
<div id="mic-mobile-nav" class="hidden lg:hidden border-t border-white/10 bg-pesantren-primary/95">
    <div class="max-w-7xl mx-auto px-4 py-4 space-y-4 max-h-[calc(100dvh-5rem)] overflow-y-auto">
        <div class="flex items-center gap-3 bg-white/10 border border-white/10 rounded-2xl p-3">
            @if($mobileAvatar)
                <img src="{{ asset('storage/' . $mobileAvatar) }}" alt="Foto Profil" class="w-10 h-10 rounded-xl object-cover border border-pesantren-gold shrink-0">
            @else
                <div class="w-10 h-10 rounded-xl bg-pesantren-gold text-pesantren-primary font-black flex items-center justify-center text-sm shrink-0">
                    {{ strtoupper(substr($mobileUser->name, 0, 1)) }}
                </div>
            @endif
            <div class="min-w-0">
                <p class="text-sm font-bold text-white leading-tight truncate">{{ $mobileUser->name }}</p>
                <p class="text-[11px] text-pesantren-sage capitalize truncate">
                    {{ $mobileUser->role }}
                    @if($mobileUser->role === 'siswa' && $mobileUser->kelas)
                        &bull; {{ $mobileUser->jenjang ? $mobileUser->jenjang . ' - ' : '' }}{{ $mobileUser->kelas }}
                    @endif
                </p>
            </div>
        </div>

        <div class="space-y-2">
            @if($mobileUser->role === 'guru')
                <a href="{{ route('exams.index') }}" class="mic-mobile-nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold transition {{ request()->routeIs('exams.index') && !request()->route('jenjang') ? 'bg-white text-pesantren-primary' : 'bg-white/10 text-white hover:bg-white/20' }}">
                    <i class="fa-solid fa-layer-group w-4 text-center"></i>
                    <span>Semua Ujian</span>
                </a>
                <a href="{{ route('exams.ma') }}" class="mic-mobile-nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold transition {{ (request()->routeIs('exams.ma') || request()->route('jenjang') === 'MA') ? 'bg-amber-400 text-amber-950' : 'bg-white/10 text-white hover:bg-white/20' }}">
                    <i class="fa-solid fa-school-flag w-4 text-center"></i>
                    <span>Ujian MA</span>
                </a>
                <a href="{{ route('exams.mts') }}" class="mic-mobile-nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold transition {{ (request()->routeIs('exams.mts') || request()->route('jenjang') === 'MTs') ? 'bg-emerald-400 text-emerald-950' : 'bg-white/10 text-white hover:bg-white/20' }}">
                    <i class="fa-solid fa-school w-4 text-center"></i>
                    <span>Ujian MTs</span>
                </a>
                @if($mobileTaughtCount > 0)
                    <a href="{{ route('teacher.students.index') }}" class="mic-mobile-nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold transition {{ request()->routeIs('teacher.students*') ? 'bg-pesantren-gold text-pesantren-primary' : 'bg-white/10 text-white hover:bg-white/20' }}">
                        <i class="fa-solid fa-graduation-cap w-4 text-center"></i>
                        <span>Kelas Ajar ({{ $mobileTaughtCount }} Kelas)</span>
                    </a>
                @else
                    <a href="{{ route('profile.show') }}" class="mic-mobile-nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold bg-amber-500/20 text-amber-200 border border-amber-400/40">
                        <i class="fa-solid fa-circle-exclamation w-4 text-center"></i>
                        <span>Atur Kelas Ajar</span>
                    </a>
                @endif
            @elseif($mobileUser->role === 'admin')
                <a href="{{ route('admin.users.index') }}" class="mic-mobile-nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.users.index') ? 'bg-white text-pesantren-primary' : 'bg-white/10 text-white hover:bg-white/20' }}">
                    <i class="fa-solid fa-gauge w-4 text-center"></i>
                    <span>Dashboard Admin</span>
                </a>
                <a href="{{ route('admin.users.gurus') }}" class="mic-mobile-nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.users.gurus') ? 'bg-white text-pesantren-primary' : 'bg-white/10 text-white hover:bg-white/20' }}">
                    <i class="fa-solid fa-chalkboard-user w-4 text-center"></i>
                    <span>Akun Guru</span>
                </a>
                <a href="{{ route('admin.users.siswas') }}" class="mic-mobile-nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.users.siswas') ? 'bg-white text-pesantren-primary' : 'bg-white/10 text-white hover:bg-white/20' }}">
                    <i class="fa-solid fa-user-graduate w-4 text-center"></i>
                    <span>Akun Siswa</span>
                </a>
            @elseif($mobileUser->role === 'siswa')
                <a href="{{ route('student.card') }}" class="mic-mobile-nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold transition {{ request()->routeIs('student.card*') ? 'bg-pesantren-gold text-pesantren-primary' : 'bg-white/10 text-white hover:bg-white/20' }}">
                    <i class="fa-solid fa-id-card w-4 text-center"></i>
                    <span>Kartu Peserta</span>
                </a>
                <a href="{{ route('student.classmates') }}" class="mic-mobile-nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold transition {{ request()->routeIs('student.classmates*') ? 'bg-pesantren-gold text-pesantren-primary' : 'bg-white/10 text-white hover:bg-white/20' }}">
                    <i class="fa-solid fa-users w-4 text-center"></i>
                    <span>Teman Sekelas ({{ $mobileUser->jenjang ? 'Unit ' . $mobileUser->jenjang : 'Siswa' }} &bull; {{ $mobileUser->kelas ?? '-' }})</span>
                </a>
            @endif

            <a href="{{ route('profile.show') }}" class="mic-mobile-nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold bg-white/10 text-white hover:bg-white/20 transition">
                <i class="fa-solid fa-user w-4 text-center"></i>
                <span>Profil Saya</span>
            </a>
        </div>

        <form method="POST" action="{{ route('logout') }}"
              data-mic-confirm="Apakah Anda yakin ingin keluar dari MICXAM MIC Examination System?"
              data-mic-confirm-title="Konfirmasi Keluar"
              data-mic-confirm-type="warning"
              data-mic-confirm-ok="Ya, Keluar">
            @csrf
            <button type="submit" class="w-full flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-rose-700 hover:bg-rose-800 text-white text-xs font-bold transition">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</div>

<script>
(function () {
    const toggle = document.getElementById('mic-mobile-nav-toggle');
    const panel = document.getElementById('mic-mobile-nav');
    const icon = document.getElementById('mic-mobile-nav-icon');
    if (!toggle || !panel) return;

    function setOpen(open) {
        panel.classList.toggle('hidden', !open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
        if (icon) {
            icon.className = open ? 'fa-solid fa-xmark text-base' : 'fa-solid fa-bars text-base';
        }
    }

    toggle.addEventListener('click', function () {
        setOpen(panel.classList.contains('hidden'));
    });

    panel.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () { setOpen(false); });
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth >= 1024) setOpen(false);
    });
})();
</script>
@endauth
