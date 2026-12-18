@php
    $badgeText = $badgeText ?? 'Panel Administrasi MICXAM';
    $backUrl = $backUrl ?? route('admin.users.index');
    $backLabel = $backLabel ?? 'Kembali ke Dashboard Admin';
@endphp

<div class="animated-banner relative overflow-hidden rounded-3xl p-6 md:p-8 text-white shadow-xl flex flex-col md:flex-row justify-between items-start md:items-center gap-5 border-b-4 border-pesantren-gold">
    <div class="glow-orb absolute -top-16 -right-16 w-64 h-64 bg-pesantren-sage/30 rounded-full blur-3xl pointer-events-none"></div>
    <div class="glow-orb absolute -bottom-16 -left-16 w-64 h-64 bg-pesantren-gold/20 rounded-full blur-3xl pointer-events-none"></div>

    <div class="relative z-10 space-y-2 max-w-2xl">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ $backUrl }}"
               class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 hover:bg-white/20 border border-white/20 text-xs font-semibold text-pesantren-sage transition">
                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                <span>{{ $backLabel }}</span>
            </a>
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-xs font-semibold text-pesantren-gold">
                <span class="w-1.5 h-1.5 rounded-full bg-pesantren-gold"></span>
                <span>{{ $badgeText }}</span>
            </span>
        </div>

        <h1 class="text-2xl md:text-3xl font-extrabold font-serif tracking-tight flex items-center gap-3">
            @if(!empty($icon))
                <i class="{{ $icon }} text-pesantren-gold text-xl md:text-2xl"></i>
            @endif
            <span>{{ $title }}</span>
        </h1>

        @if(!empty($subtitle))
            <p class="text-xs text-pesantren-sage/90 font-medium leading-relaxed">{{ $subtitle }}</p>
        @endif
    </div>

    @if(!empty($actions))
        <div class="relative z-10 flex flex-wrap items-center gap-2.5 shrink-0">
            {!! $actions !!}
        </div>
    @endif
</div>
