@php
    $inputId = $inputId ?? 'show_result';
    $isChecked = (bool) old('show_result', $exam->show_result ?? true);
@endphp

<!-- Pengaturan Hasil Ujian (Card Menonjol) -->
<div class="rounded-2xl border-2 border-pesantren-gold bg-pesantren-ivory p-5 shadow-sm space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-pesantren-primary text-white flex items-center justify-center shrink-0 mt-0.5">
                <i class="fa-solid fa-square-poll-vertical text-base"></i>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-sm font-extrabold text-pesantren-charcoal">Pengaturan Hasil Ujian</h3>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-pesantren-gold text-pesantren-charcoal text-[11px] font-bold">
                        <i class="fa-solid fa-star text-[10px]"></i>
                        <span>Pengaturan Penting</span>
                    </span>
                </div>
                <p class="text-xs font-semibold text-pesantren-primary mt-1">
                    Tampilkan Nilai Akhir ke Siswa Setelah Ujian Selesai
                </p>
            </div>
        </div>

        <!-- Toggle Switch ON / OFF -->
        <label for="{{ $inputId }}" class="inline-flex items-center gap-3 cursor-pointer select-none self-start sm:self-center shrink-0 bg-pesantren-sage/60 px-3.5 py-2 rounded-xl border border-pesantren-primary/25">
            <input type="checkbox"
                   name="show_result"
                   id="{{ $inputId }}"
                   value="1"
                   {{ $isChecked ? 'checked' : '' }}
                   class="sr-only peer"
                   onchange="
                       var badge = this.parentElement.querySelector('[data-toggle-label]');
                       if (badge) {
                           badge.textContent = this.checked ? 'ON' : 'OFF';
                           badge.className = this.checked
                               ? 'text-xs font-extrabold text-pesantren-primary min-w-[26px]'
                               : 'text-xs font-extrabold text-pesantren-charcoal/70 min-w-[26px]';
                       }
                   ">
            <div class="relative w-12 h-6 bg-pesantren-charcoal/30 rounded-full peer peer-focus:ring-2 peer-focus:ring-pesantren-primary peer-checked:bg-pesantren-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-6 shadow-inner"></div>
            <span data-toggle-label class="text-xs font-extrabold {{ $isChecked ? 'text-pesantren-primary' : 'text-pesantren-charcoal/70' }} min-w-[26px]">
                {{ $isChecked ? 'ON' : 'OFF' }}
            </span>
        </label>
    </div>

    <div class="rounded-xl bg-pesantren-sage/55 border border-pesantren-primary/15 px-4 py-3 text-xs text-pesantren-charcoal leading-relaxed space-y-1">
        <p><strong>Jika ON:</strong> Siswa langsung melihat nilai akhir segera setelah mengumpulkan ujian.</p>
        <p><strong>Jika OFF:</strong> Siswa hanya melihat konfirmasi pengumpulan ujian tanpa melihat skor angka sampai guru mengaktifkannya.</p>
    </div>
</div>
