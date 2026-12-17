@extends('layouts.app')

@section('title', 'Kenaikan Kelas Massal - Admin')

@section('content')
<div class="max-w-5xl mx-auto space-y-6 py-2">
    @include('admin._hero', [
        'badgeText' => 'Administrasi Akademik',
        'icon' => 'fa-solid fa-level-up-alt',
        'title' => 'Kenaikan Kelas Massal',
        'subtitle' => 'Pilih jenjang, kelas asal, dan kelas tujuan, lalu tentukan siswa yang naik kelas atau tetap di kelas asal.',
    ])

    @if(session('success'))
    <div class="p-4 bg-pesantren-sage border-l-4 border-pesantren-primary rounded-r-xl shadow-sm">
        <p class="text-pesantren-charcoal font-semibold">{{ session('success') }}</p>
    </div>
    @endif

    @if($selectionError)
    <div class="p-4 bg-rose-50 border-l-4 border-rose-600 rounded-r-xl shadow-sm">
        <p class="text-rose-900 text-sm font-semibold">{{ $selectionError }}</p>
    </div>
    @endif

    @if($errors->any())
    <div class="p-4 bg-rose-50 border-l-4 border-rose-600 rounded-r-xl shadow-sm text-sm text-rose-900">
        <ul class="list-disc list-inside space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Langkah 1: Pilih Jenjang, Kelas Asal, dan Kelas Tujuan -->
    <form action="{{ route('admin.users.promote') }}" method="GET" class="bg-pesantren-ivory shadow-sm rounded-2xl p-6 border border-pesantren-sage space-y-5">
        <div class="pb-3 border-b border-pesantren-sage">
            <h2 class="text-base font-bold text-pesantren-charcoal">Langkah 1: Pilih Kelas Asal &amp; Kelas Tujuan</h2>
            <p class="text-xs text-pesantren-charcoal/80 mt-0.5">Perpindahan hanya berlaku di dalam jenjang yang sama (MTs ke MTs/Lulus, MA ke MA/Lulus).</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div>
                <label class="block text-sm font-semibold text-pesantren-charcoal mb-1.5">Jenjang Asal</label>
                <select name="from_jenjang" id="from-jenjang" required class="w-full px-3 py-2 border border-pesantren-primary/30 rounded-lg bg-white text-pesantren-charcoal focus:ring-2 focus:ring-pesantren-primary focus:border-pesantren-primary outline-none">
                    <option value="">Pilih Jenjang...</option>
                    <option value="MTs" {{ $fromJenjang === 'MTs' ? 'selected' : '' }}>MTs (Kelas 7–9)</option>
                    <option value="MA" {{ $fromJenjang === 'MA' ? 'selected' : '' }}>MA (Kelas 10–12)</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-pesantren-charcoal mb-1.5">Kelas Asal</label>
                <select name="from_kelas" id="from-kelas" required class="w-full px-3 py-2 border border-pesantren-primary/30 rounded-lg bg-white text-pesantren-charcoal focus:ring-2 focus:ring-pesantren-primary focus:border-pesantren-primary outline-none">
                    <option value="">Pilih Jenjang dahulu...</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-pesantren-charcoal mb-1.5">Kelas Tujuan</label>
                <select name="to_kelas" id="to-kelas" required class="w-full px-3 py-2 border border-pesantren-primary/30 rounded-lg bg-white text-pesantren-charcoal focus:ring-2 focus:ring-pesantren-primary focus:border-pesantren-primary outline-none">
                    <option value="">Pilih Jenjang dahulu...</option>
                </select>
            </div>
        </div>

        <div class="pt-2 flex flex-wrap gap-3">
            <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-pesantren-primary text-white text-sm font-semibold rounded-lg hover:bg-pesantren-primary/90 transition">
                <i class="fas fa-users text-xs"></i>
                <span>Tampilkan Daftar Siswa</span>
            </button>
            <a href="{{ route('admin.users.index') }}" class="w-full sm:w-auto inline-flex items-center justify-center px-5 py-2.5 bg-pesantren-sage text-pesantren-charcoal text-sm font-semibold rounded-lg hover:bg-pesantren-sage/80 transition">
                Kembali
            </a>
        </div>
    </form>

    <!-- Langkah 2: Daftar Siswa & Keputusan Kenaikan Kelas -->
    @if(!is_null($students))
    <form action="{{ route('admin.users.promote.execute') }}" method="POST" id="promote-execute-form" class="bg-pesantren-ivory shadow-sm rounded-2xl border border-pesantren-sage overflow-hidden">
        @csrf
        <input type="hidden" name="from_jenjang" value="{{ $fromJenjang }}">
        <input type="hidden" name="from_kelas" value="{{ $fromKelas }}">
        <input type="hidden" name="to_kelas" value="{{ $toKelas }}">

        <div class="bg-pesantren-sage px-6 py-4 border-b border-pesantren-primary/30 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-pesantren-charcoal">
                    Langkah 2: Daftar Siswa {{ $fromJenjang }} — {{ $fromKelas }} &rarr; {{ $toKelas }}
                </h2>
                <p class="text-xs text-pesantren-charcoal/80 mt-0.5">Total {{ $students->count() }} siswa ditemukan di kelas asal.</p>
            </div>

            @if($students->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="btn-select-all-promote"
                        class="inline-flex items-center gap-1.5 bg-pesantren-primary text-white text-xs font-semibold rounded-lg px-3.5 py-2 hover:bg-pesantren-primary/90 transition">
                    <i class="fas fa-check-double"></i>
                    <span>Pilih Semua Naik Kelas</span>
                </button>
                <button type="button" id="btn-select-all-retain"
                        class="inline-flex items-center gap-1.5 bg-pesantren-ivory border border-pesantren-primary/30 text-pesantren-charcoal text-xs font-semibold rounded-lg px-3.5 py-2 hover:bg-pesantren-sage transition">
                    <i class="fas fa-undo"></i>
                    <span>Pilih Semua Tidak Naik</span>
                </button>
            </div>
            @endif
        </div>

        @if($students->isEmpty())
            <div class="p-8 text-center text-sm text-pesantren-charcoal/80 italic">
                Belum ada siswa di {{ $fromJenjang }} — {{ $fromKelas }}.
            </div>
        @else
            <!-- Ringkasan Langsung -->
            <div class="px-6 py-3.5 bg-pesantren-sage/40 border-b border-pesantren-sage flex flex-wrap items-center justify-between gap-3 text-xs sm:text-sm">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-pesantren-primary text-white font-semibold">
                        <span>Naik ke {{ $toKelas }}:</span>
                        <span id="count-promote">{{ $students->count() }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-pesantren-gold text-pesantren-charcoal font-semibold">
                        <span>Tetap di {{ $fromKelas }}:</span>
                        <span id="count-retain">0</span>
                    </span>
                </div>
                <span class="text-xs text-pesantren-charcoal/80">Tidak ada data siswa yang dihapus.</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-pesantren-sage">
                    <thead class="bg-pesantren-sage/60">
                        <tr class="text-left text-xs font-semibold text-pesantren-charcoal uppercase tracking-wider">
                            <th class="py-3 px-6">#</th>
                            <th class="py-3 px-6">NIS</th>
                            <th class="py-3 px-6">Nama Lengkap</th>
                            <th class="py-3 px-6">Kelas Saat Ini</th>
                            <th class="py-3 px-6 text-center">Keputusan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-pesantren-sage bg-pesantren-ivory">
                        @foreach($students as $student)
                        <tr class="hover:bg-pesantren-sage/30 transition">
                            <td class="py-3 px-6 text-sm text-pesantren-charcoal/80">{{ $loop->iteration }}</td>
                            <td class="py-3 px-6 text-sm font-medium text-pesantren-charcoal">{{ $student->nis ?? '-' }}</td>
                            <td class="py-3 px-6 text-sm font-semibold text-pesantren-charcoal">{{ $student->name }}</td>
                            <td class="py-3 px-6 text-sm text-pesantren-charcoal">
                                <span class="bg-pesantren-sage text-pesantren-charcoal px-2.5 py-0.5 rounded-full text-xs font-medium">
                                    {{ $student->jenjang }} &bull; {{ $student->kelas }}
                                </span>
                            </td>
                            <td class="py-3 px-6 text-sm">
                                <div class="flex flex-wrap items-center justify-center gap-3">
                                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-pesantren-primary/30 bg-white cursor-pointer">
                                        <input type="radio"
                                               name="decisions[{{ $student->id }}]"
                                               value="promote"
                                               class="decision-radio text-pesantren-primary focus:ring-pesantren-primary"
                                               checked>
                                        <span class="text-xs font-semibold text-pesantren-primary">Naik Kelas</span>
                                    </label>
                                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-pesantren-gold bg-white cursor-pointer">
                                        <input type="radio"
                                               name="decisions[{{ $student->id }}]"
                                               value="retain"
                                               class="decision-radio text-pesantren-gold focus:ring-pesantren-gold">
                                        <span class="text-xs font-semibold text-pesantren-charcoal">Tidak Naik Kelas</span>
                                    </label>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-6 bg-pesantren-sage/30 border-t border-pesantren-sage flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <p class="text-xs text-pesantren-charcoal/80">
                    Pastikan keputusan untuk setiap siswa sudah sesuai sebelum menyimpan.
                </p>
                <button type="submit"
                        id="btn-submit-promote"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-pesantren-primary text-white text-sm font-semibold rounded-lg hover:bg-pesantren-primary/90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-pesantren-primary transition">
                    <i class="fas fa-level-up-alt text-xs"></i>
                    <span>Simpan Keputusan Kenaikan Kelas</span>
                </button>
            </div>
        @endif
    </form>
    @endif
</div>

@push('scripts')
<script>
(function () {
    const jenjangClasses = @json($jenjangClasses);
    const initialFromKelas = @json($fromKelas ?? '');
    const initialToKelas = @json($toKelas ?? '');

    const fromJenjangEl = document.getElementById('from-jenjang');
    const fromKelasEl = document.getElementById('from-kelas');
    const toKelasEl = document.getElementById('to-kelas');

    function populateClassSelects(jenjang, selectedFrom, selectedTo) {
        const list = jenjangClasses[jenjang] || [];

        fromKelasEl.innerHTML = '';
        toKelasEl.innerHTML = '';

        const defFrom = document.createElement('option');
        defFrom.value = '';
        defFrom.textContent = list.length ? 'Pilih Kelas Asal...' : 'Pilih Jenjang dahulu...';
        fromKelasEl.appendChild(defFrom);

        const defTo = document.createElement('option');
        defTo.value = '';
        defTo.textContent = list.length ? 'Pilih Kelas Tujuan...' : 'Pilih Jenjang dahulu...';
        toKelasEl.appendChild(defTo);

        list.forEach(function (kelas) {
            const optFrom = document.createElement('option');
            optFrom.value = kelas;
            optFrom.textContent = kelas;
            if (selectedFrom === kelas) optFrom.selected = true;
            fromKelasEl.appendChild(optFrom);

            const optTo = document.createElement('option');
            optTo.value = kelas;
            optTo.textContent = kelas;
            if (selectedTo === kelas) optTo.selected = true;
            toKelasEl.appendChild(optTo);
        });

        if (list.length) {
            const optLulus = document.createElement('option');
            optLulus.value = 'Lulus';
            optLulus.textContent = 'Lulus';
            if (selectedTo === 'Lulus') optLulus.selected = true;
            toKelasEl.appendChild(optLulus);
        }
    }

    if (fromJenjangEl) {
        populateClassSelects(fromJenjangEl.value, initialFromKelas, initialToKelas);
        fromJenjangEl.addEventListener('change', function () {
            populateClassSelects(this.value, '', '');
        });
    }

    const radios = document.querySelectorAll('.decision-radio');
    const countPromoteEl = document.getElementById('count-promote');
    const countRetainEl = document.getElementById('count-retain');
    const btnAllPromote = document.getElementById('btn-select-all-promote');
    const btnAllRetain = document.getElementById('btn-select-all-retain');
    const executeForm = document.getElementById('promote-execute-form');

    function updateSummaryCounts() {
        if (!countPromoteEl || !countRetainEl) return;
        let promote = 0;
        let retain = 0;
        radios.forEach(function (r) {
            if (r.checked) {
                if (r.value === 'promote') promote++;
                else if (r.value === 'retain') retain++;
            }
        });
        countPromoteEl.textContent = String(promote);
        countRetainEl.textContent = String(retain);
    }

    radios.forEach(function (r) {
        r.addEventListener('change', updateSummaryCounts);
    });

    if (btnAllPromote) {
        btnAllPromote.addEventListener('click', function () {
            radios.forEach(function (r) {
                if (r.value === 'promote') r.checked = true;
            });
            updateSummaryCounts();
        });
    }

    if (btnAllRetain) {
        btnAllRetain.addEventListener('click', function () {
            radios.forEach(function (r) {
                if (r.value === 'retain') r.checked = true;
            });
            updateSummaryCounts();
        });
    }

    if (executeForm) {
        updateSummaryCounts();
        executeForm.addEventListener('submit', function (e) {
            if (executeForm.dataset.micConfirmed === '1') {
                delete executeForm.dataset.micConfirmed;
                return;
            }
            e.preventDefault();
            const promoteCount = countPromoteEl ? countPromoteEl.textContent : '0';
            const retainCount = countRetainEl ? countRetainEl.textContent : '0';
            const msg = 'Ringkasan Kenaikan Kelas:\n'
                + '• Naik ke {{ $toKelas }}: ' + promoteCount + ' siswa\n'
                + '• Tidak naik (tetap di {{ $fromKelas }}): ' + retainCount + ' siswa\n\n'
                + 'Lanjutkan menyimpan keputusan ini?';
            window.micDialog.confirm({
                type: 'confirm',
                title: 'Konfirmasi Kenaikan Kelas',
                message: msg,
                confirmText: 'Ya, Simpan Keputusan',
                cancelText: 'Periksa Kembali'
            }).then(function (ok) {
                if (ok) {
                    executeForm.dataset.micConfirmed = '1';
                    HTMLFormElement.prototype.submit.call(executeForm);
                }
            });
        });
    }
})();
</script>
@endpush
@endsection
