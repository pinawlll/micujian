<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class QuestionController extends Controller
{
    public function store(Request $request, Exam $exam)
    {
        if (!$exam->teacher_id || (int) $exam->teacher_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambahkan soal ke ujian ini.');
        }

        $isMcq = in_array($request->input('type'), ['mcq', 'multiple_choice'], true);
        $optionCount = $isMcq ? $this->resolveOptionCount($request) : 4;

        $rules = [
            'type'          => 'required|string',
            'question_text' => 'required|string',
            'image'         => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ];

        if ($isMcq) {
            $rules['option_count']   = 'nullable|in:4,5';
            $rules['option_a']       = 'required|string';
            $rules['option_b']       = 'required|string';
            $rules['option_c']       = 'required|string';
            $rules['option_d']       = 'required|string';
            $rules['option_e']       = $optionCount === 5 ? 'required|string' : 'nullable|string';
            $rules['correct_answer'] = $optionCount === 5
                ? 'required|string|in:A,B,C,D,E'
                : 'required|string|in:A,B,C,D';
        } else {
            $rules['correct_answer'] = 'required|string';
            $rules['essay_rubric']   = 'nullable|string';
        }

        $messages = [
            'image.image' => 'File gambar pendukung soal harus berupa gambar yang valid.',
            'image.mimes' => 'Format gambar pendukung soal harus JPEG, PNG, JPG, atau WEBP.',
            'image.max'   => 'Ukuran gambar pendukung soal maksimal adalah 3MB.',
            'option_count.in' => 'Jumlah pilihan jawaban harus 4 (A–D) atau 5 (A–E).',
            'option_e.required' => 'Pilihan E wajib diisi saat memilih 5 pilihan jawaban (A–E).',
            'correct_answer.in' => $optionCount === 5
                ? 'Kunci jawaban harus A, B, C, D, atau E.'
                : 'Kunci jawaban harus A, B, C, atau D.',
        ];

        $validated = $request->validate($rules, $messages);

        $data = [
            'type'           => $validated['type'] === 'mcq' ? 'multiple_choice' : $validated['type'],
            'correct_answer' => $validated['correct_answer'],
        ];

        // Teks Pertanyaan (bersihkan angka nomor urut nyasar di akhir teks)
        $qText = trim($validated['question_text']);
        while (preg_match('/\s+[0-9]+\.?$/u', $qText)) {
            $qText = trim(preg_replace('/\s+[0-9]+\.?$/u', '', $qText));
        }

        if (Schema::hasColumn('questions', 'question')) {
            $data['question'] = $qText;
        }
        if (Schema::hasColumn('questions', 'question_text')) {
            $data['question_text'] = $qText;
        }

        if ($request->hasFile('image') && Schema::hasColumn('questions', 'image')) {
            $storedPath = $request->file('image')->store('question-images', 'public');
            $data['image'] = Question::cleanImagePath($storedPath);
        }

        // Pilihan Ganda
        if ($isMcq) {
            $mcqOptions = [
                'A' => $validated['option_a'],
                'B' => $validated['option_b'],
                'C' => $validated['option_c'],
                'D' => $validated['option_d'],
            ];
            $optionE = $optionCount === 5 ? trim((string) ($validated['option_e'] ?? '')) : null;
            if ($optionE !== null && $optionE !== '') {
                $mcqOptions['E'] = $optionE;
            }

            if (Schema::hasColumn('questions', 'options')) {
                $data['options'] = $mcqOptions;
            }
            if (Schema::hasColumn('questions', 'option_a')) {
                $data['option_a'] = $validated['option_a'];
                $data['option_b'] = $validated['option_b'];
                $data['option_c'] = $validated['option_c'];
                $data['option_d'] = $validated['option_d'];
            }
            if (Schema::hasColumn('questions', 'option_e')) {
                $data['option_e'] = $optionE !== '' ? $optionE : null;
            }
        } else {
            if (Schema::hasColumn('questions', 'essay_rubric')) {
                $data['essay_rubric'] = $request->input('essay_rubric') ?? null;
            }
        }

        try {
            $exam->questions()->create($data);
        } catch (\Exception $e) {
            $data['type'] = $validated['type'];
            $exam->questions()->create($data);
        }

        return redirect()->back()->with('success', 'Soal berhasil ditambahkan!');
    }

    public function update(Request $request, Question $question)
    {
        $question->loadMissing('exam');
        if (!$question->exam || !$question->exam->teacher_id || (int) $question->exam->teacher_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah soal ujian ini.');
        }

        $isMcq = in_array($request->input('type'), ['mcq', 'multiple_choice'], true);
        $optionCount = $isMcq ? $this->resolveOptionCount($request) : 4;

        $rules = [
            'type'          => 'required|string',
            'question_text' => 'required|string',
            'image'         => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'remove_image'  => 'nullable|boolean',
        ];

        if ($isMcq) {
            $rules['option_count']   = 'nullable|in:4,5';
            $rules['option_a']       = 'required|string';
            $rules['option_b']       = 'required|string';
            $rules['option_c']       = 'required|string';
            $rules['option_d']       = 'required|string';
            $rules['option_e']       = $optionCount === 5 ? 'required|string' : 'nullable|string';
            $rules['correct_answer'] = $optionCount === 5
                ? 'required|string|in:A,B,C,D,E'
                : 'required|string|in:A,B,C,D';
        } else {
            $rules['correct_answer'] = 'required|string';
            $rules['essay_rubric']   = 'nullable|string';
        }

        $messages = [
            'image.image' => 'File gambar pendukung soal harus berupa gambar yang valid.',
            'image.mimes' => 'Format gambar pendukung soal harus JPEG, PNG, JPG, atau WEBP.',
            'image.max'   => 'Ukuran gambar pendukung soal maksimal adalah 3MB.',
            'option_count.in' => 'Jumlah pilihan jawaban harus 4 (A–D) atau 5 (A–E).',
            'option_e.required' => 'Pilihan E wajib diisi saat memilih 5 pilihan jawaban (A–E).',
            'correct_answer.in' => $optionCount === 5
                ? 'Kunci jawaban harus A, B, C, D, atau E.'
                : 'Kunci jawaban harus A, B, C, atau D.',
        ];

        $validated = $request->validate($rules, $messages);

        $data = [
            'type'           => ($validated['type'] === 'mcq' || $validated['type'] === 'multiple_choice') ? 'multiple_choice' : 'essay',
            'correct_answer' => $validated['correct_answer'],
        ];

        // Teks Pertanyaan (bersihkan angka nomor urut nyasar di akhir teks)
        $qText = trim($validated['question_text']);
        while (preg_match('/\s+[0-9]+\.?$/u', $qText)) {
            $qText = trim(preg_replace('/\s+[0-9]+\.?$/u', '', $qText));
        }

        if (Schema::hasColumn('questions', 'question')) {
            $data['question'] = $qText;
        }
        if (Schema::hasColumn('questions', 'question_text')) {
            $data['question_text'] = $qText;
        }

        if (Schema::hasColumn('questions', 'image')) {
            if ($request->hasFile('image')) {
                $question->deleteImageFile();
                $storedPath = $request->file('image')->store('question-images', 'public');
                $data['image'] = Question::cleanImagePath($storedPath);
            } elseif ($request->boolean('remove_image')) {
                $question->deleteImageFile();
                $data['image'] = null;
            }
        }

        if ($data['type'] === 'multiple_choice') {
            $mcqOptions = [
                'A' => $validated['option_a'],
                'B' => $validated['option_b'],
                'C' => $validated['option_c'],
                'D' => $validated['option_d'],
            ];
            $optionE = $optionCount === 5 ? trim((string) ($validated['option_e'] ?? '')) : null;
            if ($optionE !== null && $optionE !== '') {
                $mcqOptions['E'] = $optionE;
            }

            if (Schema::hasColumn('questions', 'options')) {
                $data['options'] = $mcqOptions;
            }
            if (Schema::hasColumn('questions', 'option_a')) {
                $data['option_a'] = $validated['option_a'];
                $data['option_b'] = $validated['option_b'];
                $data['option_c'] = $validated['option_c'];
                $data['option_d'] = $validated['option_d'];
            }
            if (Schema::hasColumn('questions', 'option_e')) {
                $data['option_e'] = $optionE !== '' ? $optionE : null;
            }
        } else {
            if (Schema::hasColumn('questions', 'essay_rubric')) {
                $data['essay_rubric'] = $request->input('essay_rubric') ?? null;
            }
            if (Schema::hasColumn('questions', 'keywords')) {
                $data['keywords'] = $request->input('essay_rubric') ?? null;
            }
        }

        $question->update($data);

        return redirect()->back()->with('success', 'Butir soal berhasil diperbarui!');
    }

    /**
     * Menentukan jumlah pilihan jawaban (4 atau 5) dari request.
     * Tetap kompatibel dengan request lama yang belum mengirim option_count.
     */
    private function resolveOptionCount(Request $request): int
    {
        $requested = $request->input('option_count');
        if ($requested !== null && $requested !== '') {
            return ((string) $requested === '5') ? 5 : 4;
        }

        $optionE = $request->input('option_e');

        return (is_string($optionE) && trim($optionE) !== '') ? 5 : 4;
    }

    public function destroy(Question $question)
    {
        $question->loadMissing('exam');
        if (!$question->exam || !$question->exam->teacher_id || (int) $question->exam->teacher_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus soal ujian ini.');
        }

        $question->deleteImageFile();
        $question->delete();

        return redirect()->back()->with('success', 'Soal berhasil dihapus!');
    }
}
