<div class="space-y-4">
    <!-- Judul Ujian -->
    <div>
        <label for="title" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
            Judul Ujian <span class="text-rose-600">*</span>
        </label>
        <input type="text" 
               name="title" 
               id="title" 
               value="{{ old('title', $exam->title ?? '') }}" 
               placeholder="Contoh: Ujian Tengah Semester Bahasa Arab" 
               required 
               class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary focus:ring-1 focus:ring-pesantren-primary outline-none bg-slate-50">
        @error('title')
            <p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>
        @enderror
    </div>

    <!-- Baris: Mata Pelajaran & Jenjang Unit -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="subject" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                Mata Pelajaran <span class="text-rose-600">*</span>
            </label>
            <input type="text" 
                   name="subject" 
                   id="subject" 
                   value="{{ old('subject', $exam->subject ?? '') }}" 
                   placeholder="Contoh: Bahasa Arab" 
                   required 
                   class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary focus:ring-1 focus:ring-pesantren-primary outline-none bg-slate-50">
            @error('subject')
                <p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="jenjang" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                Jenjang Unit Pendidikan <span class="text-rose-600">*</span>
            </label>
            <select name="jenjang" id="jenjang" required onchange="filterExamTargetClasses(this.value)"
                    class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary focus:ring-1 focus:ring-pesantren-primary outline-none bg-slate-50">
                <option value="" disabled {{ old('jenjang', $exam->jenjang ?? '') ? '' : 'selected' }}>-- Pilih Jenjang --</option>
                <option value="MTs" {{ old('jenjang', $exam->jenjang ?? '') == 'MTs' ? 'selected' : '' }}>Madrasah Tsanawiyah (MTs)</option>
                <option value="MA" {{ old('jenjang', $exam->jenjang ?? '') == 'MA' ? 'selected' : '' }}>Madrasah Aliyah (MA)</option>
            </select>
            @error('jenjang')
                <p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <!-- Target Kelas Ujian (Multi-Select Checkboxes) -->
    <div>
        <div class="flex items-center justify-between mb-1.5">
            <label class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider">
                Target Kelas Ujian <span class="text-rose-600">*</span>
            </label>
            <span class="text-[11px] text-slate-500 font-medium">Hanya kelas yang dipilih yang dapat mengakses ujian ini</span>
        </div>

        @php
            $teacher = Auth::user();
            $normalizedTaught = \App\Models\Exam::normalizeClassList(
                is_array($teacher->taught_classes) ? $teacher->taught_classes : []
            );
            $hasTaught = !empty($normalizedTaught);
            $allowedClasses = $hasTaught ? $normalizedTaught : \App\Models\Exam::getAllClasses();
            $currentTargets = \App\Models\Exam::normalizeClassList(
                (array) old('target_classes', $exam->target_classes ?? [])
            );
        @endphp

        <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3" id="target-classes-container">
            <!-- Unit MTs Checkboxes -->
            <div id="target-group-mts" class="target-jenjang-group">
                <span class="text-[11px] font-extrabold text-pesantren-charcoal uppercase tracking-wider block mb-1.5 flex items-center gap-1.5">
                    <i class="fa-solid fa-school text-emerald-700"></i> Kelas Unit MTs
                </span>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    @foreach(\App\Models\Exam::CLASSES_MTS as $c)
                        @if(!$hasTaught || in_array($c, $allowedClasses))
                            <label class="flex items-center space-x-2 bg-white px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 hover:border-[#174D3A] cursor-pointer shadow-xs">
                                <input type="checkbox" name="target_classes[]" value="{{ $c }}" 
                                       {{ in_array($c, $currentTargets) ? 'checked' : '' }}
                                       class="rounded text-[#174D3A] focus:ring-[#174D3A] w-4 h-4 target-class-cb" data-jenjang="MTs">
                                <span class="font-bold text-xs">{{ $c }}</span>
                            </label>
                        @endif
                    @endforeach
                </div>
            </div>

            <!-- Unit MA Checkboxes -->
            <div id="target-group-ma" class="target-jenjang-group pt-2 border-t border-slate-200/60">
                <span class="text-[11px] font-extrabold text-pesantren-charcoal uppercase tracking-wider block mb-1.5 flex items-center gap-1.5">
                    <i class="fa-solid fa-graduation-cap text-[#C6A45B]"></i> Kelas Unit MA
                </span>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    @foreach(\App\Models\Exam::CLASSES_MA as $c)
                        @if(!$hasTaught || in_array($c, $allowedClasses))
                            <label class="flex items-center space-x-2 bg-white px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 hover:border-[#174D3A] cursor-pointer shadow-xs">
                                <input type="checkbox" name="target_classes[]" value="{{ $c }}" 
                                       {{ in_array($c, $currentTargets) ? 'checked' : '' }}
                                       class="rounded text-[#174D3A] focus:ring-[#174D3A] w-4 h-4 target-class-cb" data-jenjang="MA">
                                <span class="font-bold text-xs">{{ $c }}</span>
                            </label>
                        @endif
                    @endforeach
                </div>
            </div>

            @if($hasTaught)
                <p class="text-[10px] text-slate-400 italic pt-1">
                    * Menampilkan kelas-kelas yang Anda ampu sesuai pengaturan profil Anda.
                </p>
            @endif
        </div>
        @error('target_classes')
            <p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>
        @enderror
    </div>

    <!-- Pengaturan Waktu Ujian (Durasi, Waktu Mulai, Waktu Selesai) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label for="duration_minutes" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                Durasi Pengerjaan (Menit) <span class="text-rose-600">*</span>
            </label>
            <input type="number" 
                   name="duration_minutes" 
                   id="duration_minutes" 
                   value="{{ old('duration_minutes', $exam->duration_minutes ?? 60) }}" 
                   placeholder="Contoh: 60" 
                   min="1" 
                   required 
                   class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary focus:ring-1 focus:ring-pesantren-primary outline-none bg-slate-50">
            @error('duration_minutes')
                <p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="starts_at" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                Waktu Mulai
            </label>
            <input type="datetime-local" 
                   name="starts_at" 
                   id="starts_at" 
                   value="{{ old('starts_at', isset($exam->starts_at) && $exam->starts_at ? $exam->starts_at->format('Y-m-d\TH:i') : '') }}" 
                   class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary focus:ring-1 focus:ring-pesantren-primary outline-none bg-slate-50">
            @error('starts_at')
                <p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="ends_at" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1 flex items-center justify-between">
                <span>Waktu Selesai</span>
                <span class="text-[10px] text-pesantren-primary font-bold lowercase bg-pesantren-sage/50 px-2 py-0.5 rounded-md">Otomatis Terisi</span>
            </label>
            <input type="datetime-local" 
                   name="ends_at" 
                   id="ends_at" 
                   value="{{ old('ends_at', isset($exam->ends_at) && $exam->ends_at ? $exam->ends_at->format('Y-m-d\TH:i') : '') }}" 
                   class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary focus:ring-1 focus:ring-pesantren-primary outline-none bg-slate-50">
            @error('ends_at')
                <p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <!-- Deskripsi / Petunjuk Ujian -->
    <div>
        <label for="description" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
            Deskripsi / Petunjuk Ujian
        </label>
        <textarea name="description" 
                  id="description" 
                  rows="3" 
                  placeholder="Masukkan instruksi pengerjaan ujian..." 
                  class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary focus:ring-1 focus:ring-pesantren-primary outline-none bg-slate-50">{{ old('description', $exam->description ?? '') }}</textarea>
        @error('description')
            <p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>
        @enderror
    </div>

    <!-- Pengaturan Keamanan & Pengacakan (Token Ujian & Acak Soal/Opsi) -->
    <div class="p-5 bg-pesantren-sage/20 border border-pesantren-primary/20 rounded-2xl space-y-4">
        <h4 class="text-xs font-black text-pesantren-primary uppercase tracking-wider flex items-center gap-2">
            <i class="fa-solid fa-shield-halved text-pesantren-gold"></i>
            <span>Keamanan & Pengacakan Ujian</span>
        </h4>

        <!-- Kunci Token Ujian -->
        <div>
            <label for="token" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1 flex items-center justify-between">
                <span>Token Kunci Ujian (5 Karakter)</span>
                <span class="text-[10px] text-slate-500 font-semibold lowercase">Siswa wajib memasukkan token ini sebelum mengerjakan</span>
            </label>
            <div class="flex items-center gap-2">
                <div class="relative flex-1">
                    <i class="fa-solid fa-key absolute left-3.5 top-3.5 text-slate-400 text-xs"></i>
                    <input type="text" 
                           name="token" 
                           id="token" 
                           maxlength="10"
                           value="{{ old('token', $exam->token ?? \App\Models\Exam::generateToken()) }}" 
                           placeholder="Contoh: A7B9K" 
                           class="w-full text-xs pl-9 pr-3 py-3 rounded-xl border border-slate-200 focus:border-pesantren-primary focus:ring-1 focus:ring-pesantren-primary outline-none bg-white font-mono font-bold tracking-widest uppercase">
                </div>
                <button type="button" onclick="generateNewExamToken()" 
                        class="px-4 py-3 bg-white hover:bg-slate-50 text-pesantren-primary border border-slate-200 rounded-xl text-xs font-extrabold transition shadow-xs flex items-center gap-1.5"
                        title="Acak Token Baru">
                    <i class="fa-solid fa-arrows-rotate text-pesantren-gold"></i>
                    <span>Acak Token</span>
                </button>
            </div>
            @error('token')
                <p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Checkbox Pengacakan Soal & Opsi -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
            <label class="flex items-start space-x-3 bg-white p-3.5 rounded-xl border border-slate-200 hover:border-pesantren-primary cursor-pointer shadow-xs transition">
                <input type="checkbox" 
                       name="randomize_questions" 
                       id="randomize_questions" 
                       value="1" 
                       {{ old('randomize_questions', $exam->randomize_questions ?? false) ? 'checked' : '' }} 
                       class="w-4 h-4 mt-0.5 text-pesantren-primary border-slate-300 rounded focus:ring-pesantren-primary">
                <div>
                    <span class="text-xs font-black text-pesantren-charcoal block flex items-center gap-1.5">
                        <i class="fa-solid fa-shuffle text-pesantren-primary text-[11px]"></i>
                        Acak Urutan Soal
                    </span>
                    <span class="text-[11px] text-slate-500 font-medium leading-relaxed block mt-0.5">
                        Urutan butir soal diacak otomatis untuk setiap peserta ujian.
                    </span>
                </div>
            </label>

            <label class="flex items-start space-x-3 bg-white p-3.5 rounded-xl border border-slate-200 hover:border-pesantren-primary cursor-pointer shadow-xs transition">
                <input type="checkbox" 
                       name="randomize_options" 
                       id="randomize_options" 
                       value="1" 
                       {{ old('randomize_options', $exam->randomize_options ?? false) ? 'checked' : '' }} 
                       class="w-4 h-4 mt-0.5 text-pesantren-primary border-slate-300 rounded focus:ring-pesantren-primary">
                <div>
                    <span class="text-xs font-black text-pesantren-charcoal block flex items-center gap-1.5">
                        <i class="fa-solid fa-random text-emerald-700 text-[11px]"></i>
                        Acak Opsi Jawaban
                    </span>
                    <span class="text-[11px] text-slate-500 font-medium leading-relaxed block mt-0.5">
                        Urutan pilihan A-D diacak otomatis secara unik per pengerjaan siswa.
                    </span>
                </div>
            </label>
        </div>
    </div>

    <!-- Status Ujian (Aktif/Nonaktif) & Visibilitas Nilai Siswa -->
    <div class="space-y-3 pt-2 border-t border-slate-200/60">
        <!-- Pengaturan Visibilitas Nilai Akhir Siswa -->
        <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl flex items-start space-x-3 hover:border-pesantren-primary transition cursor-pointer">
            <input type="checkbox" 
                   name="show_result" 
                   id="show_result" 
                   value="1" 
                   {{ old('show_result', $exam->show_result ?? true) ? 'checked' : '' }} 
                   class="w-4 h-4 mt-0.5 text-pesantren-primary border-slate-300 rounded focus:ring-pesantren-primary cursor-pointer">
            <label for="show_result" class="cursor-pointer space-y-0.5 flex-1">
                <span class="text-xs font-extrabold text-pesantren-charcoal block flex items-center gap-1.5">
                    <i class="fa-solid fa-square-poll-vertical text-pesantren-primary text-sm"></i>
                    Tampilkan Nilai Akhir ke Siswa Setelah Ujian Selesai
                </span>
                <span class="text-[11px] text-slate-500 font-medium leading-relaxed block">
                    Jika dinonaktifkan, siswa hanya melihat konfirmasi pengumpulan ujian tanpa melihat skor angka sampai guru mengaktifkannya.
                </span>
            </label>
        </div>

        <!-- Status Ujian (Aktif/Nonaktif) -->
        <div class="flex items-center space-x-2 pt-1">
            <input type="checkbox" 
                   name="is_active" 
                   id="is_active" 
                   value="1" 
                   {{ old('is_active', $exam->is_active ?? true) ? 'checked' : '' }} 
                   class="w-4 h-4 text-pesantren-primary border-slate-300 rounded focus:ring-pesantren-primary cursor-pointer">
            <label for="is_active" class="text-xs font-extrabold text-pesantren-charcoal cursor-pointer">
                Aktifkan Ujian Ini (Siswa dapat melihat dan mengerjakan)
            </label>
        </div>
    </div>
</div>

<script>
    (function() {
        function setupAutoExamEndTime() {
            const startsAtInput = document.getElementById('starts_at');
            const durationInput = document.getElementById('duration_minutes');
            const endsAtInput = document.getElementById('ends_at');

            if (!startsAtInput || !durationInput || !endsAtInput) return;

            function calculateEndTime() {
                const startVal = startsAtInput.value;
                const durationVal = parseInt(durationInput.value, 10);

                if (startVal && !isNaN(durationVal) && durationVal > 0) {
                    const startDate = new Date(startVal);
                    if (!isNaN(startDate.getTime())) {
                        const endDate = new Date(startDate.getTime() + durationVal * 60000);
                        const year = endDate.getFullYear();
                        const month = String(endDate.getMonth() + 1).padStart(2, '0');
                        const day = String(endDate.getDate()).padStart(2, '0');
                        const hours = String(endDate.getHours()).padStart(2, '0');
                        const minutes = String(endDate.getMinutes()).padStart(2, '0');
                        endsAtInput.value = `${year}-${month}-${day}T${hours}:${minutes}`;
                    }
                }
            }

            startsAtInput.addEventListener('input', calculateEndTime);
            startsAtInput.addEventListener('change', calculateEndTime);
            durationInput.addEventListener('input', calculateEndTime);
            durationInput.addEventListener('change', calculateEndTime);

            // Filter target classes saat load jika jenjang sudah terpilih
            const jenjangSelect = document.getElementById('jenjang');
            if (jenjangSelect && jenjangSelect.value) {
                filterExamTargetClasses(jenjangSelect.value);
            }
        }

        window.filterExamTargetClasses = function(jenjang) {
            const groupMts = document.getElementById('target-group-mts');
            const groupMa = document.getElementById('target-group-ma');
            if (!groupMts || !groupMa) return;

            const setGroupEnabled = (group, enabled) => {
                group.querySelectorAll('input[type="checkbox"]').forEach(cb => {
                    cb.disabled = !enabled;
                    if (!enabled) {
                        cb.checked = false;
                    }
                });
            };

            if (jenjang === 'MTs') {
                groupMts.classList.remove('hidden');
                groupMa.classList.add('hidden');
                setGroupEnabled(groupMts, true);
                setGroupEnabled(groupMa, false);
            } else if (jenjang === 'MA') {
                groupMts.classList.add('hidden');
                groupMa.classList.remove('hidden');
                setGroupEnabled(groupMts, false);
                setGroupEnabled(groupMa, true);
            } else {
                groupMts.classList.remove('hidden');
                groupMa.classList.remove('hidden');
                setGroupEnabled(groupMts, true);
                setGroupEnabled(groupMa, true);
            }
        };

        window.generateNewExamToken = function() {
            const pool = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            let token = '';
            for (let i = 0; i < 5; i++) {
                token += pool.charAt(Math.floor(Math.random() * pool.length));
            }
            const tokenInput = document.getElementById('token');
            if (tokenInput) {
                tokenInput.value = token;
            }
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', setupAutoExamEndTime);
        } else {
            setupAutoExamEndTime();
        }
    })();
</script>