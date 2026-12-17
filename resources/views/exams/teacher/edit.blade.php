@extends('layouts.app')

@section('title', 'Kelola Ujian & Soal — ' . ($exam->title ?? 'Ujian'))

@section('content')
<div class="max-w-5xl mx-auto space-y-8 py-2">

    <!-- Header & Link Kembali -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <a href="{{ route('exams.index') }}" class="text-xs font-bold text-pesantren-primary hover:underline flex items-center gap-1 mb-1">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali ke Daftar Ujian</span>
            </a>
            <h1 class="text-2xl font-extrabold font-serif text-pesantren-charcoal">Kelola Ujian & Soal</h1>
            <p class="text-xs text-slate-500">Ubah informasi ujian, tambahkan soal manual, atau gunakan fitur multi-import soal sekaligus.</p>
        </div>

        <div class="flex items-center gap-2">
            <!-- Tombol Utama Impor Soal (Word / PDF / Teks) -->
            <button type="button" onclick="openImportModal()" class="px-5 py-2.5 bg-pesantren-primary hover:bg-emerald-900 text-white font-extrabold rounded-2xl text-xs transition shadow-md flex items-center gap-2 hover:scale-102 border-2 border-pesantren-gold">
                <i class="fa-solid fa-file-import text-pesantren-gold text-sm"></i>
                <span>+ Import Soal (Word / PDF / Teks)</span>
            </button>
        </div>
    </div>

    @if ($errors->any())
        <div class="p-4 bg-rose-50 border-l-4 border-rose-600 rounded-r-2xl shadow-sm text-rose-900 text-xs space-y-1">
            <div class="font-bold flex items-center gap-1 text-sm">
                <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
                <span>Terdapat kesalahan input:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 1. Card Edit Informasi Ujian -->
    <div class="bg-white/95 rounded-3xl p-6 md:p-8 border border-slate-200/80 shadow-md space-y-6">
        <div class="flex items-center space-x-2 text-pesantren-primary font-bold border-b border-slate-100 pb-3">
            <i class="fa-regular fa-pen-to-square"></i>
            <h2 class="text-base font-serif">Edit Informasi Ujian</h2>
        </div>

        <form action="{{ route('exams.update', $exam->id) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div>
                <label for="title" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                    Nama Ujian <span class="text-rose-600">*</span>
                </label>
                <input type="text" name="title" id="title" value="{{ old('title', $exam->title) }}" required
                       class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="subject" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                        Mata Pelajaran <span class="text-rose-600">*</span>
                    </label>
                    <input type="text" name="subject" id="subject" value="{{ old('subject', $exam->subject) }}" required
                           class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
                </div>

                <div>
                    <label for="edit_jenjang" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                        Jenjang Unit Pendidikan <span class="text-rose-600">*</span>
                    </label>
                    <select name="jenjang" id="edit_jenjang" required onchange="filterEditExamTargetClasses(this.value)"
                            class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
                        <option value="" disabled {{ old('jenjang', $exam->jenjang) ? '' : 'selected' }}>-- Pilih Jenjang --</option>
                        <option value="MTs" {{ old('jenjang', $exam->jenjang) == 'MTs' ? 'selected' : '' }}>Madrasah Tsanawiyah (MTs)</option>
                        <option value="MA" {{ old('jenjang', $exam->jenjang) == 'MA' ? 'selected' : '' }}>Madrasah Aliyah (MA)</option>
                    </select>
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

                <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3">
                    <!-- Unit MTs Checkboxes -->
                    <div id="edit-target-group-mts" class="target-jenjang-group">
                        <span class="text-[11px] font-extrabold text-pesantren-charcoal uppercase tracking-wider block mb-1.5 flex items-center gap-1.5">
                            <i class="fa-solid fa-school text-emerald-700"></i> Kelas Unit MTs
                        </span>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            @foreach(\App\Models\Exam::CLASSES_MTS as $c)
                                @if(!$hasTaught || in_array($c, $allowedClasses))
                                    <label class="flex items-center space-x-2 bg-white px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 hover:border-[#174D3A] cursor-pointer shadow-xs">
                                        <input type="checkbox" name="target_classes[]" value="{{ $c }}" 
                                               {{ in_array($c, $currentTargets) ? 'checked' : '' }}
                                               class="rounded text-[#174D3A] focus:ring-[#174D3A] w-4 h-4" data-jenjang="MTs">
                                        <span class="font-bold text-xs">{{ $c }}</span>
                                    </label>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <!-- Unit MA Checkboxes -->
                    <div id="edit-target-group-ma" class="target-jenjang-group pt-2 border-t border-slate-200/60">
                        <span class="text-[11px] font-extrabold text-pesantren-charcoal uppercase tracking-wider block mb-1.5 flex items-center gap-1.5">
                            <i class="fa-solid fa-graduation-cap text-[#C6A45B]"></i> Kelas Unit MA
                        </span>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            @foreach(\App\Models\Exam::CLASSES_MA as $c)
                                @if(!$hasTaught || in_array($c, $allowedClasses))
                                    <label class="flex items-center space-x-2 bg-white px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 hover:border-[#174D3A] cursor-pointer shadow-xs">
                                        <input type="checkbox" name="target_classes[]" value="{{ $c }}" 
                                               {{ in_array($c, $currentTargets) ? 'checked' : '' }}
                                               class="rounded text-[#174D3A] focus:ring-[#174D3A] w-4 h-4" data-jenjang="MA">
                                        <span class="font-bold text-xs">{{ $c }}</span>
                                    </label>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <label for="description" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                    Deskripsi / Petunjuk Ujian
                </label>
                <textarea name="description" id="description" rows="2"
                          class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">{{ old('description', $exam->description) }}</textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="duration_minutes" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                        Durasi (Menit) <span class="text-rose-600">*</span>
                    </label>
                    <input type="number" name="duration_minutes" id="duration_minutes" value="{{ old('duration_minutes', $exam->duration_minutes) }}" required min="1"
                           class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
                </div>

                <div>
                    <label for="starts_at" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                        Waktu Mulai
                    </label>
                    <input type="datetime-local" name="starts_at" id="starts_at" 
                           value="{{ old('starts_at', $exam->starts_at ? \Carbon\Carbon::parse($exam->starts_at)->format('Y-m-d\TH:i') : '') }}"
                           class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
                </div>

                <div>
                    <label for="ends_at" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                        Waktu Selesai (Otomatis)
                    </label>
                    <input type="datetime-local" name="ends_at" id="ends_at" 
                           value="{{ old('ends_at', $exam->ends_at ? \Carbon\Carbon::parse($exam->ends_at)->format('Y-m-d\TH:i') : '') }}"
                           class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-100 cursor-not-allowed">
                </div>
            </div>

            <!-- Pengaturan Hasil Ujian -->
            @include('exams.teacher._show_result_card', ['inputId' => 'edit_show_result'])

            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $exam->is_active) ? 'checked' : '' }}
                       class="rounded text-pesantren-primary focus:ring-pesantren-primary w-4 h-4 cursor-pointer">
                <label for="is_active" class="text-xs font-bold text-pesantren-charcoal cursor-pointer">
                    Aktifkan Ujian Ini (Siswa dapat melihat dan mengakses ujian sesuai jadwal)
                </label>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="px-6 py-2.5 bg-pesantren-primary hover:bg-emerald-900 text-white font-extrabold rounded-2xl text-xs transition shadow-md flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk text-pesantren-gold"></i>
                    <span>Simpan Perubahan Informasi</span>
                </button>
            </div>
        </form>
    </div>

    <!-- 2. Card Tambah Soal Manual (Pilihan Ganda & Essay) -->
    <div class="bg-white/95 rounded-3xl p-6 md:p-8 border border-slate-200/80 shadow-md space-y-6">
        <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-3 border-b border-slate-100 pb-3">
            <div class="flex items-center space-x-2 text-pesantren-primary font-bold">
                <i class="fa-solid fa-circle-plus"></i>
                <h2 class="text-base font-serif">Tambah Soal Baru Secara Manual</h2>
            </div>
            <button type="button" onclick="openImportModal()" class="text-xs font-bold text-pesantren-primary hover:text-emerald-900 hover:underline flex items-center gap-1.5 self-start sm:self-auto">
                <i class="fa-solid fa-file-import text-pesantren-gold"></i>
                <span>Ingin memasukkan banyak soal sekaligus? <strong>Gunakan Fitur Impor</strong></span>
            </button>
        </div>

        <form action="{{ route('questions.store', $exam->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4" onsubmit="prepareAnswerSubmit()">
            @csrf

            <!-- Dropdown Pilihan Tipe Soal -->
            <div>
                <label for="type" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                    Tipe Soal <span class="text-rose-600">*</span>
                </label>
                <select name="type" id="type" onchange="toggleQuestionType(this.value)" class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50 font-bold text-pesantren-primary">
                    <option value="mcq">Pilihan Ganda</option>
                    <option value="essay">Soal Essay (Penilaian Otomatis Berbasis Makna)</option>
                </select>
            </div>

            <!-- Pertanyaan / Teks Soal -->
            <div>
                <label for="question_text" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                    Pertanyaan Soal <span class="text-rose-600">*</span>
                </label>
                <textarea name="question_text" id="question_text" rows="3" placeholder="Tuliskan pertanyaan soal di sini..." required
                          class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">{{ old('question_text') }}</textarea>
            </div>

            <!-- Gambar Pendukung Soal (Opsional) -->
            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200/80 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="add_question_image" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider">
                        <i class="fa-regular fa-image text-pesantren-primary mr-1"></i>
                        Gambar Pendukung Soal (Opsional)
                    </label>
                    <span class="text-[11px] text-slate-500">Format: JPG, JPEG, PNG, WEBP &bull; Maks 3MB</span>
                </div>
                <input type="file"
                       name="image"
                       id="add_question_image"
                       accept="image/jpeg,image/png,image/jpg,image/webp"
                       onchange="previewQuestionImage(this, 'add_image_preview_container', 'add_image_preview')"
                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-pesantren-primary file:text-white hover:file:bg-emerald-900 cursor-pointer">
                @error('image')
                    <p class="text-rose-600 text-xs font-bold">{{ $message }}</p>
                @enderror

                <div id="add_image_preview_container" class="hidden pt-2 space-y-2">
                    <div class="flex items-start gap-3">
                        <img id="add_image_preview" src="" alt="Pratinjau Gambar Soal" class="max-h-48 rounded-xl border border-slate-200 object-contain bg-white p-1 shadow-xs">
                        <button type="button"
                                onclick="clearQuestionImagePreview('add_question_image', 'add_image_preview_container', 'add_image_preview')"
                                class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-[11px] font-bold transition">
                            <i class="fa-solid fa-xmark mr-1"></i>Batal Pilih
                        </button>
                    </div>
                </div>
            </div>

            @php
                $createOptionCount = old(
                    'option_count',
                    (filled(old('option_e')) || strtoupper((string) old('correct_answer')) === 'E') ? '5' : '4'
                );
                $createOptionCount = (string) $createOptionCount === '5' ? '5' : '4';
            @endphp

            <!-- Opsi Pilihan Ganda (A–D / A–E) -->
            <div id="mcq_section" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label for="option_count" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                        Jumlah Pilihan Jawaban <span class="text-rose-600">*</span>
                    </label>
                    <select name="option_count" id="option_count" onchange="toggleOptionCount(this.value)"
                            class="w-full md:w-1/3 text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50 font-bold text-pesantren-primary">
                        <option value="4" {{ $createOptionCount === '4' ? 'selected' : '' }}>4 Pilihan (A–D)</option>
                        <option value="5" {{ $createOptionCount === '5' ? 'selected' : '' }}>5 Pilihan (A–E)</option>
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1">Pilih 5 pilihan jika soal membutuhkan opsi jawaban E.</p>
                    @error('option_count')
                        <p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Pilihan A</label>
                    <input type="text" name="option_a" id="option_a" value="{{ old('option_a') }}" placeholder="Jawaban A"
                           class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Pilihan B</label>
                    <input type="text" name="option_b" id="option_b" value="{{ old('option_b') }}" placeholder="Jawaban B"
                           class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Pilihan C</label>
                    <input type="text" name="option_c" id="option_c" value="{{ old('option_c') }}" placeholder="Jawaban C"
                           class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Pilihan D</label>
                    <input type="text" name="option_d" id="option_d" value="{{ old('option_d') }}" placeholder="Jawaban D"
                           class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
                </div>
                <div id="option_e_wrapper" class="md:col-span-2 {{ $createOptionCount === '5' ? '' : 'hidden' }}">
                    <label class="block text-xs font-bold text-slate-600 mb-1">Pilihan E <span class="text-rose-600">*</span></label>
                    <input type="text" name="option_e" id="option_e" value="{{ old('option_e') }}" placeholder="Jawaban E"
                           {{ $createOptionCount === '5' ? '' : 'disabled' }}
                           class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
                    @error('option_e')
                        <p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Kunci Jawaban Pilihan Ganda -->
            <div id="mcq_answer_section">
                <label for="mcq_correct_answer" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                    Kunci Jawaban Benar <span class="text-rose-600">*</span>
                </label>
                <select id="mcq_correct_answer" class="w-full md:w-1/3 text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50 font-bold">
                    <option value="">-- Pilih Jawaban Benar --</option>
                    <option value="A" {{ old('correct_answer') == 'A' ? 'selected' : '' }}>A</option>
                    <option value="B" {{ old('correct_answer') == 'B' ? 'selected' : '' }}>B</option>
                    <option value="C" {{ old('correct_answer') == 'C' ? 'selected' : '' }}>C</option>
                    <option value="D" {{ old('correct_answer') == 'D' ? 'selected' : '' }}>D</option>
                    <option value="E" id="mcq_correct_option_e" {{ old('correct_answer') == 'E' ? 'selected' : '' }} {{ $createOptionCount === '5' ? '' : 'disabled hidden' }}>E</option>
                </select>
                @error('correct_answer')
                    <p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Input Kunci Jawaban Essay & Kriteria Makna -->
            <div id="essay_section" class="hidden space-y-4">
                <div>
                    <label for="essay_correct_answer" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                        Kunci Jawaban Utuh / Acuan Ideal <span class="text-rose-600">*</span>
                    </label>
                    <textarea id="essay_correct_answer" rows="2" placeholder="Masukkan teks kalimat acuan jawaban ideal..."
                              class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50"></textarea>
                </div>

                <div>
                    <label for="essay_rubric" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                        Kriteria Penilaian / Kata Kunci Tambahan (Pisahkan dengan koma)
                    </label>
                    <input type="text" name="essay_rubric" id="essay_rubric" value="{{ old('essay_rubric') }}" placeholder="Contoh: ulin, kayu keras, bahan bangunan"
                           class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
                    <p class="text-[11px] text-slate-400 mt-1">Sistem akan menganalisis kecocokan makna dan kriteria kata kunci di atas secara otomatis.</p>
                </div>
            </div>

            <!-- Input Hidden yang Dikirimkan ke Controller -->
            <input type="hidden" name="correct_answer" id="correct_answer" value="{{ old('correct_answer') }}">

            <div class="flex justify-end pt-3">
                <button type="submit" class="px-6 py-3 bg-pesantren-gold hover:bg-yellow-600 text-pesantren-primary font-black rounded-2xl text-xs transition shadow-md flex items-center gap-2">
                    <i class="fa-solid fa-plus"></i>
                    <span>Tambahkan Soal Ini</span>
                </button>
            </div>
        </form>
    </div>

    <!-- 3. Card Daftar Soal Yang Sudah Dibuat -->
    <div class="bg-white/95 rounded-3xl p-6 md:p-8 border border-slate-200/80 shadow-md space-y-6">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center space-x-2 text-pesantren-primary font-bold">
                <i class="fa-solid fa-list-ol"></i>
                <h2 class="text-base font-serif">Daftar Soal Ujian (Total: {{ $exam->questions->count() }})</h2>
            </div>
            <button type="button" onclick="openImportModal()" class="px-4 py-2 bg-emerald-50 hover:bg-emerald-100 text-pesantren-primary border border-emerald-300 font-extrabold rounded-xl text-xs transition flex items-center gap-1.5">
                <i class="fa-solid fa-file-import text-pesantren-gold"></i>
                <span>Import Soal</span>
            </button>
        </div>

        <div class="space-y-4">
            @forelse($exam->questions as $index => $question)
                @php
                    $isEssay = ($question->type === 'essay' || str_contains(strtolower($question->type ?? ''), 'essay'));
                    $opts = [];
                    if (!empty($question->options)) {
                        $opts = is_array($question->options) ? $question->options : json_decode($question->options, true);
                    } else {
                        $opts = [
                            'A' => $question->option_a ?? '',
                            'B' => $question->option_b ?? '',
                            'C' => $question->option_c ?? '',
                            'D' => $question->option_d ?? '',
                        ];
                    }
                    if (!is_array($opts)) { $opts = []; }

                    $questionJsonData = json_encode([
                        'id'             => $question->id,
                        'type'           => $isEssay ? 'essay' : 'multiple_choice',
                        'question'       => preg_replace('/\s+[0-9]+\.?$/u', '', trim($question->question ?? ($question->question_text ?? ''))),
                        'image'          => $question->image ?? null,
                        'image_url'      => $question->image_url,
                        'option_a'       => $opts['A'] ?? ($question->option_a ?? ''),
                        'option_b'       => $opts['B'] ?? ($question->option_b ?? ''),
                        'option_c'       => $opts['C'] ?? ($question->option_c ?? ''),
                        'option_d'       => $opts['D'] ?? ($question->option_d ?? ''),
                        'option_e'       => $opts['E'] ?? ($question->option_e ?? ''),
                        'correct_answer' => $question->correct_answer ?? '',
                        'essay_rubric'   => $question->essay_rubric ?? ($question->keywords ?? ''),
                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                @endphp

                <div class="p-5 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-3">
                    <div class="flex justify-between items-start gap-4">
                        <div class="flex items-center gap-2">
                            <span class="bg-pesantren-sage text-pesantren-primary text-xs font-black px-3 py-1 rounded-xl">
                                Soal Nomor {{ $index + 1 }}
                            </span>
                            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg border {{ $isEssay ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-blue-50 text-blue-800 border-blue-200' }}">
                                {{ $isEssay ? 'ESSAY MAKNA' : 'PILIHAN GANDA' }}
                            </span>
                        </div>

                        <!-- Tombol Aksi: Edit & Hapus Soal -->
                        <div class="flex items-center gap-2">
                            <button type="button" 
                                    onclick='openEditQuestionModal({!! $questionJsonData !!})'
                                    class="text-blue-600 hover:text-blue-800 text-xs font-bold flex items-center gap-1 bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-lg border border-blue-200 transition">
                                <i class="fa-regular fa-pen-to-square"></i>
                                <span>Edit</span>
                            </button>

                            <form action="{{ route('questions.destroy', $question->id) }}" method="POST" onsubmit="return confirmDeleteQuestion(event, this)">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:text-rose-800 text-xs font-bold flex items-center gap-1 bg-rose-50 hover:bg-rose-100 px-3 py-1.5 rounded-lg border border-rose-200 transition">
                                    <i class="fa-regular fa-trash-can"></i>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </div>
                    </div>

                    @php
                        $rawQText = $question->question ?? ($question->question_text ?? '');
                        // Bersihkan angka nomor urut nyasar di akhir teks jika ada sisa impor sebelumnya
                        $cleanQText = preg_replace('/\s+[0-9]+\.?$/u', '', trim($rawQText));
                    @endphp

                    <!-- Teks Pertanyaan -->
                    <p class="font-bold text-pesantren-charcoal text-sm leading-relaxed">
                        {!! nl2br(e($cleanQText)) !!}
                    </p>

                    @if(!empty($question->image_url))
                        <div class="pt-1">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">
                                <i class="fa-regular fa-image text-pesantren-primary mr-1"></i>Gambar Pendukung Soal
                            </span>
                            <img src="{{ $question->image_url }}"
                                 alt="Gambar Soal Nomor {{ $index + 1 }}"
                                 class="max-h-48 rounded-xl border border-slate-200 object-contain bg-white p-1 shadow-xs">
                        </div>
                    @endif

                    @if($isEssay)
                        <div class="p-3.5 bg-white rounded-xl border border-slate-200 text-xs space-y-1.5">
                            <p class="text-slate-700"><strong>Kunci Jawaban Ideal:</strong> <span class="text-emerald-800 font-semibold">{{ $question->correct_answer ?: '-' }}</span></p>
                            @if($question->essay_rubric || $question->keywords)
                                <p class="text-pesantren-primary"><strong>Kriteria / Kata Kunci:</strong> <span class="bg-emerald-50 text-emerald-900 px-2 py-0.5 rounded border border-emerald-200 font-medium">{{ $question->essay_rubric ?? $question->keywords }}</span></p>
                            @endif
                        </div>
                    @else
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-xs pt-1">
                            <div class="p-2.5 rounded-xl border {{ strtoupper($question->correct_answer) === 'A' ? 'bg-emerald-50 border-emerald-300 font-bold text-emerald-800' : 'bg-white border-slate-200 text-slate-700' }}">
                                A. {{ $opts['A'] ?? ($question->option_a ?? '-') }}
                            </div>
                            <div class="p-2.5 rounded-xl border {{ strtoupper($question->correct_answer) === 'B' ? 'bg-emerald-50 border-emerald-300 font-bold text-emerald-800' : 'bg-white border-slate-200 text-slate-700' }}">
                                B. {{ $opts['B'] ?? ($question->option_b ?? '-') }}
                            </div>
                            <div class="p-2.5 rounded-xl border {{ strtoupper($question->correct_answer) === 'C' ? 'bg-emerald-50 border-emerald-300 font-bold text-emerald-800' : 'bg-white border-slate-200 text-slate-700' }}">
                                C. {{ $opts['C'] ?? ($question->option_c ?? '-') }}
                            </div>
                            <div class="p-2.5 rounded-xl border {{ strtoupper($question->correct_answer) === 'D' ? 'bg-emerald-50 border-emerald-300 font-bold text-emerald-800' : 'bg-white border-slate-200 text-slate-700' }}">
                                D. {{ $opts['D'] ?? ($question->option_d ?? '-') }}
                            </div>
                            @if(!empty($opts['E']) || !empty($question->option_e))
                                <div class="p-2.5 rounded-xl border md:col-span-2 {{ strtoupper($question->correct_answer) === 'E' ? 'bg-emerald-50 border-emerald-300 font-bold text-emerald-800' : 'bg-white border-slate-200 text-slate-700' }}">
                                    E. {{ $opts['E'] ?? ($question->option_e ?? '-') }}
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="py-12 text-center text-slate-400">
                    <i class="fa-regular fa-folder-open text-4xl mb-2 block"></i>
                    <p class="text-xs font-bold">Belum ada soal pada ujian ini. Silakan tambahkan soal manual atau gunakan tombol Impor Soal di atas.</p>
                </div>
            @endforelse
        </div>
    </div>

</div>

<!-- ========================================================================= -->
<!-- MODAL 1: IMPOR SOAL MASSAL (Dokumen Word/PDF & Copy-Paste Teks Soal)      -->
<!-- ========================================================================= -->
<div id="importModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs hidden">
    <div class="bg-white rounded-3xl w-full max-w-3xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all animate-in fade-in zoom-in-95 duration-200 flex flex-col max-h-[92vh]">
        
        <!-- Modal Header -->
        <div class="bg-pesantren-primary text-white p-5 flex justify-between items-center border-b-4 border-pesantren-gold">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-white/10 flex items-center justify-center border border-white/20">
                    <i class="fa-solid fa-file-import text-pesantren-gold text-lg"></i>
                </div>
                <div>
                    <h3 class="text-base font-black font-serif">Impor Massal Bank Soal Ujian</h3>
                    <p class="text-xs text-pesantren-sage">Pilih salah satu dari 2 metode praktis: Dokumen Word/PDF atau Copy-Paste Teks.</p>
                </div>
            </div>
            <button type="button" onclick="closeImportModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Tab Navigasi 2 Metode -->
        <div class="flex border-b border-slate-200 bg-slate-50 px-4 pt-3 gap-2 overflow-x-auto">
            <!-- Tab 1: Dokumen Word (.docx) / PDF -->
            <button type="button" onclick="switchImportTab('document')" id="tabBtn_document"
                    class="tab-btn px-4 py-2.5 rounded-t-2xl font-extrabold text-xs flex items-center gap-2 border-t border-l border-r border-slate-200 bg-white text-pesantren-primary shadow-xs">
                <i class="fa-solid fa-file-word text-blue-600 text-sm"></i>
                <span>Impor Dokumen Word (.docx) / PDF</span>
            </button>

            <!-- Tab 2: Copy-Paste Teks Soal -->
            <button type="button" onclick="switchImportTab('text')" id="tabBtn_text"
                    class="tab-btn px-4 py-2.5 rounded-t-2xl font-extrabold text-xs flex items-center gap-2 text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition">
                <i class="fa-solid fa-paste text-amber-600 text-sm"></i>
                <span>Copy-Paste Teks Soal</span>
            </button>
        </div>

        <!-- Form Import Container -->
        <form action="{{ route('questions.import', $exam->id) }}" method="POST" enctype="multipart/form-data" id="importForm" class="flex-1 overflow-y-auto p-6 space-y-5">
            @csrf
            <input type="hidden" name="import_method" id="selected_import_method" value="document">

            <!-- ===================== PANEL TAB 1: DOKUMEN WORD (.DOCX) / PDF ===================== -->
            <div id="tabPanel_document" class="space-y-4">
                <div class="bg-blue-50/70 p-4 rounded-2xl border border-blue-200/80 flex flex-col sm:flex-row justify-between sm:items-center gap-3">
                    <div class="space-y-1">
                        <h4 class="text-xs font-black text-blue-950 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-info text-blue-600"></i>
                            <span>Panduan Format Dokumen Word (.docx) &amp; PDF</span>
                        </h4>
                        <p class="text-[11px] text-blue-800 leading-relaxed">
                            Gunakan penomoran alami <strong>1., 2., 3.</strong> dengan opsi <strong>A–D</strong> (atau <strong>A–E</strong>) dan baris <strong>Jawaban: B</strong> untuk Pilihan Ganda, serta awalan <strong>[ESSAY]</strong> dengan baris <strong>Kunci:</strong> dan <strong>Kata Kunci:</strong> untuk Essay.
                        </p>
                    </div>
                    <a href="{{ route('questions.template.document') }}" class="px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white rounded-xl text-xs font-black flex items-center gap-1.5 shadow-sm whitespace-nowrap self-start sm:self-auto transition">
                        <i class="fa-solid fa-file-word text-pesantren-gold"></i>
                        <span>Unduh Template Soal Word (.docx)</span>
                    </a>
                </div>

                <div>
                    <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">
                        Pilih File Dokumen (.docx, .pdf, .txt) <span class="text-rose-600">*</span>
                    </label>
                    <div class="border-2 border-dashed border-blue-300 rounded-2xl p-6 text-center bg-slate-50 hover:bg-blue-50/40 transition">
                        <i class="fa-solid fa-file-lines text-3xl text-blue-600 mb-2 block"></i>
                        <input type="file" name="document_file" id="document_file" accept=".docx,.pdf,.txt" class="text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-blue-700 file:text-white hover:file:bg-blue-800 cursor-pointer">
                        <p class="text-[11px] text-slate-400 mt-2">Mendukung Pilihan Ganda (4/5 opsi) dan Essay dalam satu dokumen. Maksimal 10MB.</p>
                    </div>
                </div>
            </div>

            <!-- ===================== PANEL TAB 2: COPY-PASTE TEKS SOAL ===================== -->
            <div id="tabPanel_text" class="space-y-4 hidden">
                <div class="bg-amber-50/70 p-4 rounded-2xl border border-amber-200/80 space-y-3">
                    <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-3">
                        <div>
                            <h4 class="text-xs font-black text-amber-950 flex items-center gap-1.5">
                                <i class="fa-solid fa-book-open text-amber-600"></i>
                                <span>Panduan Format Penulisan Soal (Copy-Paste)</span>
                            </h4>
                            <p class="text-[11px] text-amber-900 mt-0.5 leading-relaxed">
                                Tulis soal seperti naskah ujian biasa. Dapat menggabungkan soal Pilihan Ganda (4 opsi A–D atau 5 opsi A–E) dan Essay sekaligus.
                            </p>
                        </div>
                        <button type="button" onclick="pasteSampleTemplate()" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-black flex items-center gap-1.5 shadow-sm whitespace-nowrap self-start sm:self-auto transition">
                            <i class="fa-solid fa-wand-magic-sparkles text-pesantren-gold"></i>
                            <span>Gunakan Contoh Format</span>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-[11px] font-mono">
                        <div class="bg-white p-3 rounded-xl border border-amber-200 text-slate-700 leading-relaxed">
                            <div class="font-sans font-extrabold text-[10px] uppercase tracking-wider text-blue-700 mb-1">Format Pilihan Ganda (A–D / A–E)</div>
                            <div>1. Teks pertanyaan pilihan ganda...</div>
                            <div>A. Pilihan jawaban A</div>
                            <div>B. Pilihan jawaban B</div>
                            <div>C. Pilihan jawaban C</div>
                            <div>D. Pilihan jawaban D</div>
                            <div class="font-bold text-emerald-700">Jawaban: B</div>
                        </div>
                        <div class="bg-white p-3 rounded-xl border border-amber-200 text-slate-700 leading-relaxed">
                            <div class="font-sans font-extrabold text-[10px] uppercase tracking-wider text-amber-700 mb-1">Format Essay / Uraian</div>
                            <div>2. <span class="font-bold text-amber-800">[ESSAY]</span> Teks pertanyaan uraian...</div>
                            <div class="text-emerald-700">Kunci: Jawaban ideal atau acuan</div>
                            <div class="font-bold text-emerald-700">Kata Kunci: kata1, kata2, kata3</div>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="text_content" class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">
                        Area Teks Soal (Textarea) <span class="text-rose-600">*</span>
                    </label>
                    <textarea name="text_content" id="text_content" rows="9" 
                              placeholder="1. Teks pertanyaan pilihan ganda ditulis di sini...&#10;A. Pilihan jawaban A&#10;B. Pilihan jawaban B&#10;C. Pilihan jawaban C&#10;D. Pilihan jawaban D&#10;Jawaban: B&#10;&#10;2. [ESSAY] Teks pertanyaan uraian/essay ditulis di sini...&#10;Kunci: Jawaban ideal singkat atau penjelasan acuan&#10;Kata Kunci: kata1, kata2, kata3"
                              class="w-full text-xs p-3.5 rounded-2xl border border-slate-300 font-mono focus:border-pesantren-primary outline-none bg-slate-50"></textarea>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="pt-4 border-t border-slate-200 flex justify-between items-center gap-3">
                <button type="button" onclick="closeImportModal()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-extrabold transition">
                    Batal
                </button>
                <button type="submit" id="btnSubmitImport" class="px-6 py-2.5 bg-pesantren-primary hover:bg-emerald-900 text-white rounded-xl text-xs font-black flex items-center gap-2 shadow-md transition hover:scale-102">
                    <i class="fa-solid fa-cloud-arrow-up text-pesantren-gold"></i>
                    <span>Mulai Proses Impor Soal</span>
                </button>
            </div>
        </form>

    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 2: EDIT BUTIR SOAL SECARA MANUAL -->
<!-- ========================================================================= -->
<div id="editQuestionModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs hidden">
    <div class="bg-white rounded-3xl w-full max-w-2xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all animate-in fade-in zoom-in-95 duration-200 flex flex-col max-h-[92vh]">
        
        <!-- Header Edit Modal -->
        <div class="bg-pesantren-primary text-white p-5 flex justify-between items-center border-b-4 border-pesantren-gold">
            <div class="flex items-center gap-2.5">
                <i class="fa-regular fa-pen-to-square text-pesantren-gold text-lg"></i>
                <h3 class="text-base font-black font-serif">Edit Butir Soal Ujian</h3>
            </div>
            <button type="button" onclick="closeEditQuestionModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Form Edit Soal -->
        <form id="editQuestionForm" method="POST" action="" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-6 space-y-4" onsubmit="prepareEditAnswerSubmit()">
            @csrf
            @method('PUT')

            <!-- Tipe Soal -->
            <div>
                <label for="edit_type" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                    Tipe Soal <span class="text-rose-600">*</span>
                </label>
                <select name="type" id="edit_type" onchange="toggleEditQuestionType(this.value)" class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50 font-bold text-pesantren-primary">
                    <option value="multiple_choice">Pilihan Ganda</option>
                    <option value="essay">Soal Essay (Penilaian Otomatis Berbasis Makna)</option>
                </select>
            </div>

            <!-- Teks Pertanyaan -->
            <div>
                <label for="edit_question_text" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                    Pertanyaan Soal <span class="text-rose-600">*</span>
                </label>
                <textarea name="question_text" id="edit_question_text" rows="3" required
                          class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50"></textarea>
            </div>

            <!-- Gambar Pendukung Soal Saat Ini & Unggah Pengganti -->
            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200/80 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="edit_question_image" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider">
                        <i class="fa-regular fa-image text-pesantren-primary mr-1"></i>
                        Gambar Pendukung Soal (Opsional)
                    </label>
                    <span class="text-[11px] text-slate-500">JPG, JPEG, PNG, WEBP &bull; Maks 3MB</span>
                </div>

                <!-- Gambar Saat Ini (Jika Ada) -->
                <div id="edit_current_image_box" class="hidden p-3 bg-white rounded-xl border border-slate-200 space-y-2">
                    <span class="text-[11px] font-bold text-slate-500 block">Gambar Saat Ini:</span>
                    <div class="flex flex-wrap items-center gap-3">
                        <img id="edit_current_image_preview" src="" alt="Gambar Soal Saat Ini" class="max-h-40 rounded-xl border border-slate-200 object-contain bg-slate-50 p-1 transition">
                        <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-xs font-bold cursor-pointer">
                            <input type="checkbox" name="remove_image" id="edit_remove_image" value="1" onchange="toggleRemoveEditImage(this)" class="rounded border-rose-300 text-rose-600 focus:ring-rose-500">
                            <span>Hapus Gambar</span>
                        </label>
                    </div>
                </div>

                <div>
                    <input type="file"
                           name="image"
                           id="edit_question_image"
                           accept="image/jpeg,image/png,image/jpg,image/webp"
                           onchange="onEditImageSelected(this)"
                           class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-pesantren-primary file:text-white hover:file:bg-emerald-900 cursor-pointer">
                </div>

                <div id="edit_new_image_preview_container" class="hidden space-y-2">
                    <span class="text-[11px] font-bold text-emerald-700 block">Pratinjau Gambar Pengganti:</span>
                    <div class="flex items-start gap-3">
                        <img id="edit_new_image_preview" src="" alt="Pratinjau Gambar Baru" class="max-h-40 rounded-xl border border-emerald-200 object-contain bg-white p-1 shadow-xs">
                        <button type="button"
                                onclick="clearQuestionImagePreview('edit_question_image', 'edit_new_image_preview_container', 'edit_new_image_preview')"
                                class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-[11px] font-bold transition">
                            <i class="fa-solid fa-xmark mr-1"></i>Batal Pilih
                        </button>
                    </div>
                </div>
            </div>

            <!-- Bagian Opsi PG -->
            <div id="edit_mcq_section" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="md:col-span-2">
                    <label for="edit_option_count" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                        Jumlah Pilihan Jawaban <span class="text-rose-600">*</span>
                    </label>
                    <select name="option_count" id="edit_option_count" onchange="toggleEditOptionCount(this.value)"
                            class="w-full md:w-1/2 text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50 font-bold text-pesantren-primary">
                        <option value="4">4 Pilihan (A–D)</option>
                        <option value="5">5 Pilihan (A–E)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Pilihan A</label>
                    <input type="text" name="option_a" id="edit_option_a" class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Pilihan B</label>
                    <input type="text" name="option_b" id="edit_option_b" class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Pilihan C</label>
                    <input type="text" name="option_c" id="edit_option_c" class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Pilihan D</label>
                    <input type="text" name="option_d" id="edit_option_d" class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
                </div>
                <div id="edit_option_e_wrapper" class="md:col-span-2 hidden">
                    <label class="block text-xs font-bold text-slate-600 mb-1">Pilihan E <span class="text-rose-600">*</span></label>
                    <input type="text" name="option_e" id="edit_option_e" disabled class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
                </div>
            </div>

            <!-- Kunci Jawaban PG -->
            <div id="edit_mcq_answer_section">
                <label for="edit_mcq_correct_answer" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                    Kunci Jawaban Benar <span class="text-rose-600">*</span>
                </label>
                <select id="edit_mcq_correct_answer" class="w-full md:w-1/2 text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50 font-bold">
                    <option value="">-- Pilih Jawaban Benar --</option>
                    <option value="A">A</option>
                    <option value="B">B</option>
                    <option value="C">C</option>
                    <option value="D">D</option>
                    <option value="E" id="edit_mcq_correct_option_e" disabled hidden>E</option>
                </select>
            </div>

            <!-- Bagian Essay -->
            <div id="edit_essay_section" class="hidden space-y-3">
                <div>
                    <label for="edit_essay_correct_answer" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                        Kunci Jawaban Utuh / Acuan Ideal <span class="text-rose-600">*</span>
                    </label>
                    <textarea id="edit_essay_correct_answer" rows="2" class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50"></textarea>
                </div>
                <div>
                    <label for="edit_essay_rubric" class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-1">
                        Kriteria / Kata Kunci Tambahan (Pisahkan dengan koma)
                    </label>
                    <input type="text" name="essay_rubric" id="edit_essay_rubric" class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:border-pesantren-primary outline-none bg-slate-50">
                </div>
            </div>

            <input type="hidden" name="correct_answer" id="edit_correct_answer" value="">

            <!-- Footer Edit Modal -->
            <div class="pt-4 border-t border-slate-200 flex justify-between items-center">
                <button type="button" onclick="closeEditQuestionModal()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-extrabold transition">
                    Batal
                </button>
                <button type="submit" class="px-6 py-2.5 bg-pesantren-primary hover:bg-emerald-900 text-white rounded-xl text-xs font-black shadow-md transition">
                    <i class="fa-solid fa-floppy-disk text-pesantren-gold mr-1"></i>
                    <span>Simpan Perubahan Soal</span>
                </button>
            </div>
        </form>

    </div>
</div>

<!-- ========================================================================= -->
<!-- JAVASCRIPT LOGIC & SWEETALERT2 -->
<!-- ========================================================================= -->
<script>
    // 1. Switcher Tipe Soal Tambah Manual
    function toggleQuestionType(type) {
        const mcqSec = document.getElementById('mcq_section');
        const mcqAnsSec = document.getElementById('mcq_answer_section');
        const essaySec = document.getElementById('essay_section');

        if (type === 'essay') {
            mcqSec.classList.add('hidden');
            mcqAnsSec.classList.add('hidden');
            essaySec.classList.remove('hidden');
        } else {
            mcqSec.classList.remove('hidden');
            mcqAnsSec.classList.remove('hidden');
            essaySec.classList.add('hidden');
        }
    }

    function toggleOptionCount(count) {
        const isFive = String(count) === '5';
        const wrapper = document.getElementById('option_e_wrapper');
        const input = document.getElementById('option_e');
        const optionE = document.getElementById('mcq_correct_option_e');
        const answerSelect = document.getElementById('mcq_correct_answer');

        if (wrapper) {
            wrapper.classList.toggle('hidden', !isFive);
        }
        if (input) {
            input.disabled = !isFive;
            input.required = isFive;
            if (!isFive) {
                input.value = '';
            }
        }
        if (optionE) {
            optionE.hidden = !isFive;
            optionE.disabled = !isFive;
        }
        if (!isFive && answerSelect && answerSelect.value === 'E') {
            answerSelect.value = '';
        }
    }

    function prepareAnswerSubmit() {
        const type = document.getElementById('type').value;
        const hiddenCorrect = document.getElementById('correct_answer');

        if (type === 'essay') {
            hiddenCorrect.value = document.getElementById('essay_correct_answer').value;
        } else {
            hiddenCorrect.value = document.getElementById('mcq_correct_answer').value;
        }
    }

    // 2. Multi-Option Import Modal Controller
    function openImportModal() {
        const modal = document.getElementById('importModal');
        if (modal) {
            modal.classList.remove('hidden');
        }
    }

    function closeImportModal() {
        const modal = document.getElementById('importModal');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    function switchImportTab(tabName) {
        document.getElementById('selected_import_method').value = tabName;

        const tabs = ['document', 'text'];
        tabs.forEach(t => {
            const btn = document.getElementById(`tabBtn_${t}`);
            const panel = document.getElementById(`tabPanel_${t}`);
            if (!btn || !panel) return;

            if (t === tabName) {
                panel.classList.remove('hidden');
                btn.className = "tab-btn px-4 py-2.5 rounded-t-2xl font-extrabold text-xs flex items-center gap-2 border-t border-l border-r border-slate-200 bg-white text-pesantren-primary shadow-xs";
            } else {
                panel.classList.add('hidden');
                btn.className = "tab-btn px-4 py-2.5 rounded-t-2xl font-extrabold text-xs flex items-center gap-2 text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition";
            }
        });
    }

    function pasteSampleTemplate() {
        const sample = `1. Teks pertanyaan pilihan ganda ditulis di sini...
A. Pilihan jawaban A
B. Pilihan jawaban B
C. Pilihan jawaban C
D. Pilihan jawaban D
Jawaban: B

2. [ESSAY] Teks pertanyaan uraian/essay ditulis di sini...
Kunci: Jawaban ideal singkat atau penjelasan acuan
Kata Kunci: kata1, kata2, kata3`;

        document.getElementById('text_content').value = sample;
    }

    // 3. Edit Manual Question Modal Controller & Image Preview Helpers
    function previewQuestionImage(input, containerId, previewImgId) {
        const container = document.getElementById(containerId);
        const previewImg = document.getElementById(previewImgId);
        if (!input || !container || !previewImg) return;

        if (!input.files || !input.files[0]) {
            container.classList.add('hidden');
            previewImg.src = '';
            return;
        }

        const file = input.files[0];
        const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        if (!allowedTypes.includes((file.type || '').toLowerCase())) {
            input.value = '';
            container.classList.add('hidden');
            previewImg.src = '';
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Format Gambar Tidak Didukung',
                    text: 'Harap pilih file gambar berformat JPG, JPEG, PNG, atau WEBP.',
                    confirmButtonColor: '#174D3A'
                });
            } else {
                window.micDialog.alert({
                    type: 'error',
                    title: 'Format Gambar Tidak Didukung',
                    message: 'Format gambar harus JPG, JPEG, PNG, atau WEBP.'
                });
            }
            return;
        }

        if (file.size > 3 * 1024 * 1024) {
            input.value = '';
            container.classList.add('hidden');
            previewImg.src = '';
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Ukuran Gambar Terlalu Besar',
                    text: 'Ukuran gambar pendukung soal maksimal 3MB.',
                    confirmButtonColor: '#174D3A'
                });
            } else {
                window.micDialog.alert({
                    type: 'warning',
                    title: 'Ukuran Gambar Terlalu Besar',
                    message: 'Ukuran gambar maksimal 3MB.'
                });
            }
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            container.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }

    function clearQuestionImagePreview(inputId, containerId, previewImgId) {
        const input = document.getElementById(inputId);
        const container = document.getElementById(containerId);
        const previewImg = document.getElementById(previewImgId);
        if (input) input.value = '';
        if (previewImg) previewImg.src = '';
        if (container) container.classList.add('hidden');
    }

    function toggleRemoveEditImage(checkbox) {
        const currentImg = document.getElementById('edit_current_image_preview');
        if (!currentImg) return;
        currentImg.classList.toggle('opacity-40', checkbox.checked);
    }

    function onEditImageSelected(input) {
        const removeCb = document.getElementById('edit_remove_image');
        if (removeCb && input.files && input.files.length > 0) {
            removeCb.checked = false;
            toggleRemoveEditImage(removeCb);
        }
        previewQuestionImage(input, 'edit_new_image_preview_container', 'edit_new_image_preview');
    }

    function openEditQuestionModal(qData) {
        const modal = document.getElementById('editQuestionModal');
        const form = document.getElementById('editQuestionForm');

        form.action = `/questions/${qData.id}`;

        const isEssay = (qData.type === 'essay');
        document.getElementById('edit_type').value = isEssay ? 'essay' : 'multiple_choice';
        document.getElementById('edit_question_text').value = qData.question || '';
        document.getElementById('edit_option_a').value = qData.option_a || '';
        document.getElementById('edit_option_b').value = qData.option_b || '';
        document.getElementById('edit_option_c').value = qData.option_c || '';
        document.getElementById('edit_option_d').value = qData.option_d || '';
        const editOptionCountSelect = document.getElementById('edit_option_count');
        const editOptionE = document.getElementById('edit_option_e');
        const rawOptionE = (qData.option_e || '').toString().trim();
        const isFiveOptions = rawOptionE !== '' || String(qData.correct_answer || '').toUpperCase() === 'E';

        if (editOptionE) editOptionE.value = qData.option_e || '';
        if (editOptionCountSelect) editOptionCountSelect.value = isFiveOptions ? '5' : '4';

        if (isEssay) {
            document.getElementById('edit_essay_correct_answer').value = qData.correct_answer || '';
            document.getElementById('edit_essay_rubric').value = qData.essay_rubric || '';
        } else {
            document.getElementById('edit_mcq_correct_answer').value = qData.correct_answer || '';
        }

        toggleEditOptionCount(isFiveOptions ? '5' : '4');

        // Reset dan tampilkan gambar saat ini jika ada
        clearQuestionImagePreview('edit_question_image', 'edit_new_image_preview_container', 'edit_new_image_preview');
        const currentBox = document.getElementById('edit_current_image_box');
        const currentPreview = document.getElementById('edit_current_image_preview');
        const removeCb = document.getElementById('edit_remove_image');
        if (removeCb) {
            removeCb.checked = false;
            toggleRemoveEditImage(removeCb);
        }
        if (qData.image_url && currentBox && currentPreview) {
            currentPreview.src = qData.image_url;
            currentBox.classList.remove('hidden');
        } else if (currentBox && currentPreview) {
            currentPreview.src = '';
            currentBox.classList.add('hidden');
        }

        toggleEditQuestionType(isEssay ? 'essay' : 'multiple_choice');

        modal.classList.remove('hidden');
    }

    function closeEditQuestionModal() {
        document.getElementById('editQuestionModal').classList.add('hidden');
    }

    function toggleEditQuestionType(type) {
        const mcqSec = document.getElementById('edit_mcq_section');
        const mcqAnsSec = document.getElementById('edit_mcq_answer_section');
        const essaySec = document.getElementById('edit_essay_section');

        if (type === 'essay') {
            mcqSec.classList.add('hidden');
            mcqAnsSec.classList.add('hidden');
            essaySec.classList.remove('hidden');
        } else {
            mcqSec.classList.remove('hidden');
            mcqAnsSec.classList.remove('hidden');
            essaySec.classList.add('hidden');
        }
    }

    function toggleEditOptionCount(count) {
        const isFive = String(count) === '5';
        const wrapper = document.getElementById('edit_option_e_wrapper');
        const input = document.getElementById('edit_option_e');
        const optionE = document.getElementById('edit_mcq_correct_option_e');
        const answerSelect = document.getElementById('edit_mcq_correct_answer');

        if (wrapper) {
            wrapper.classList.toggle('hidden', !isFive);
        }
        if (input) {
            input.disabled = !isFive;
            input.required = isFive;
            if (!isFive) {
                input.value = '';
            }
        }
        if (optionE) {
            optionE.hidden = !isFive;
            optionE.disabled = !isFive;
        }
        if (!isFive && answerSelect && answerSelect.value === 'E') {
            answerSelect.value = '';
        }
    }

    function prepareEditAnswerSubmit() {
        const type = document.getElementById('edit_type').value;
        const hiddenCorrect = document.getElementById('edit_correct_answer');

        if (type === 'essay') {
            hiddenCorrect.value = document.getElementById('edit_essay_correct_answer').value;
        } else {
            hiddenCorrect.value = document.getElementById('edit_mcq_correct_answer').value;
        }
    }

    // 4. Loading indicator saat submit import
    document.addEventListener('DOMContentLoaded', function() {
        const createOptionCount = document.getElementById('option_count');
        if (createOptionCount) {
            toggleOptionCount(createOptionCount.value);
        }

        const importForm = document.getElementById('importForm');
        if (importForm) {
            importForm.addEventListener('submit', function() {
                const btn = document.getElementById('btnSubmitImport');
                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Mengekstrak & Menyimpan Soal...</span>';
                }
            });
        }

        // Otomatisasi Perhitungan Waktu Selesai (Waktu Mulai + Durasi)
        const startsAtInput = document.getElementById('starts_at');
        const durationInput = document.getElementById('duration_minutes');
        const endsAtInput = document.getElementById('ends_at');

        function calculateEndTime() {
            if (!startsAtInput || !durationInput || !endsAtInput) return;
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

        if (startsAtInput && durationInput && endsAtInput) {
            startsAtInput.addEventListener('input', calculateEndTime);
            startsAtInput.addEventListener('change', calculateEndTime);
            durationInput.addEventListener('input', calculateEndTime);
            durationInput.addEventListener('change', calculateEndTime);

            if (startsAtInput.value && durationInput.value && !endsAtInput.value) {
                calculateEndTime();
            }
        }
    });

    // 5. SweetAlert2 Flash Notification
    @if(session('success'))
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: "{{ session('success') }}",
            confirmButtonColor: '#174D3A'
        });
    @endif
    @if(session('error'))
        Swal.fire({
            icon: 'error',
            title: 'Perhatian',
            text: "{{ session('error') }}",
            confirmButtonColor: '#174D3A'
        });
    @endif

    /**
     * SweetAlert2 Modal Konfirmasi Hapus Butir Soal
     */
    function confirmDeleteQuestion(event, form) {
        if (event) event.preventDefault();

        if (form.dataset.confirmed === 'true') {
            return true;
        }

        Swal.fire({
            title: 'Hapus Butir Soal?',
            text: 'Soal ini akan dihapus dari daftar ujian.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48', // Merah
            cancelButtonColor: '#64748b', // Slate
            confirmButtonText: '<i class="fa-solid fa-trash-can mr-1"></i> Ya, Hapus',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            customClass: {
                popup: 'pesantren-swal',
                confirmButton: 'px-5 py-2.5 rounded-xl font-extrabold text-xs shadow-md',
                cancelButton: 'px-5 py-2.5 rounded-xl font-bold text-xs'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                form.dataset.confirmed = 'true';
                form.submit();
            }
        });

        return false;
    }

    window.filterEditExamTargetClasses = function(jenjang) {
        const groupMts = document.getElementById('edit-target-group-mts');
        const groupMa = document.getElementById('edit-target-group-ma');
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

    document.addEventListener('DOMContentLoaded', function() {
        const editJenjangSelect = document.getElementById('edit_jenjang');
        if (editJenjangSelect && editJenjangSelect.value) {
            filterEditExamTargetClasses(editJenjangSelect.value);
        }
    });
</script>
@endsection