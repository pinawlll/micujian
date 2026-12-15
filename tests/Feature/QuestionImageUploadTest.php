<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuestionImageUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_upload_image_for_mcq_and_essay_questions(): void
    {
        Storage::fake('public');

        $guru = User::factory()->create(['role' => 'guru']);
        $exam = Exam::create([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian IPA Bergambar',
            'subject'          => 'IPA',
            'jenjang'          => 'MTs',
            'target_classes'   => ['Kelas 7'],
            'duration_minutes' => 60,
            'is_active'        => true,
        ]);

        // 1. Tambah soal Pilihan Ganda dengan gambar PNG
        $mcqImage = UploadedFile::fake()->image('diagram-sel.png', 600, 400);
        $respMcq = $this->actingAs($guru)->post(route('questions.store', $exam), [
            'type'           => 'mcq',
            'question_text'  => 'Perhatikan diagram sel di samping. Organel X adalah?',
            'image'          => $mcqImage,
            'option_a'       => 'Mitokondria',
            'option_b'       => 'Inti Sel',
            'option_c'       => 'Lisosom',
            'option_d'       => 'Ribosom',
            'correct_answer' => 'A',
        ]);
        $respMcq->assertRedirect();

        $qMcq = Question::where('exam_id', $exam->id)->where('type', 'multiple_choice')->first();
        $this->assertNotNull($qMcq);
        $this->assertNotNull($qMcq->image);
        $this->assertStringStartsWith('question-images/', $qMcq->image);
        Storage::disk('public')->assertExists($qMcq->image);

        // 2. Tambah soal Essay dengan gambar JPG
        $essayImage = UploadedFile::fake()->image('peta-indonesia.jpg', 800, 500);
        $respEssay = $this->actingAs($guru)->post(route('questions.store', $exam), [
            'type'           => 'essay',
            'question_text'  => 'Jelaskan jalur perdagangan maritim berdasarkan peta di atas!',
            'image'          => $essayImage,
            'correct_answer' => 'Jalur perdagangan melewati selat malaka dan laut jawa.',
            'essay_rubric'   => 'selat malaka, laut jawa, perdagangan',
        ]);
        $respEssay->assertRedirect();

        $qEssay = Question::where('exam_id', $exam->id)->where('type', 'essay')->first();
        $this->assertNotNull($qEssay);
        $this->assertNotNull($qEssay->image);
        $this->assertStringStartsWith('question-images/', $qEssay->image);
        Storage::disk('public')->assertExists($qEssay->image);
    }

    public function test_image_upload_validates_type_and_max_3mb_size(): void
    {
        Storage::fake('public');

        $guru = User::factory()->create(['role' => 'guru']);
        $exam = Exam::create([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian Validasi Gambar',
            'subject'          => 'Fiqih',
            'duration_minutes' => 60,
            'is_active'        => true,
        ]);

        // Tolak file bukan gambar (PDF)
        $pdfFile = UploadedFile::fake()->create('dokumen.pdf', 500, 'application/pdf');
        $this->actingAs($guru)->post(route('questions.store', $exam), [
            'type'           => 'essay',
            'question_text'  => 'Pertanyaan uji pdf',
            'image'          => $pdfFile,
            'correct_answer' => 'Jawaban uji',
        ])->assertSessionHasErrors(['image']);

        // Tolak file gambar > 3MB (4096 KB)
        $oversizeImage = UploadedFile::fake()->image('terlalu-besar.png')->size(4096);
        $this->actingAs($guru)->post(route('questions.store', $exam), [
            'type'           => 'essay',
            'question_text'  => 'Pertanyaan uji oversize',
            'image'          => $oversizeImage,
            'correct_answer' => 'Jawaban uji',
        ])->assertSessionHasErrors(['image']);

        $this->assertSame(0, Question::where('exam_id', $exam->id)->count());
    }

    public function test_updating_replacing_removing_and_deleting_question_cleans_up_old_image(): void
    {
        Storage::fake('public');

        $guru = User::factory()->create(['role' => 'guru']);
        $exam = Exam::create([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian Cleanup Gambar',
            'subject'          => 'Biologi',
            'duration_minutes' => 60,
            'is_active'        => true,
        ]);

        $initialFile = UploadedFile::fake()->image('awal.png', 400, 300);
        $this->actingAs($guru)->post(route('questions.store', $exam), [
            'type'           => 'essay',
            'question_text'  => 'Soal awal bergambar',
            'image'          => $initialFile,
            'correct_answer' => 'Jawaban awal',
        ]);

        $question = Question::where('exam_id', $exam->id)->firstOrFail();
        $firstImagePath = $question->image;
        Storage::disk('public')->assertExists($firstImagePath);

        // 1. Ganti gambar lama dengan gambar baru -> gambar lama terhapus
        $replacementFile = UploadedFile::fake()->image('pengganti.jpg', 500, 350);
        $this->actingAs($guru)->put(route('questions.update', $question), [
            'type'           => 'essay',
            'question_text'  => 'Soal diperbarui dengan gambar pengganti',
            'image'          => $replacementFile,
            'correct_answer' => 'Jawaban baru',
        ])->assertRedirect();

        $question->refresh();
        $secondImagePath = $question->image;
        $this->assertNotSame($firstImagePath, $secondImagePath);
        Storage::disk('public')->assertMissing($firstImagePath);
        Storage::disk('public')->assertExists($secondImagePath);

        // 2. Hapus gambar via checkbox remove_image -> gambar di storage terhapus & kolom null
        $this->actingAs($guru)->put(route('questions.update', $question), [
            'type'           => 'essay',
            'question_text'  => 'Soal tanpa gambar lagi',
            'remove_image'   => '1',
            'correct_answer' => 'Jawaban baru',
        ])->assertRedirect();

        $question->refresh();
        $this->assertNull($question->image);
        Storage::disk('public')->assertMissing($secondImagePath);

        // 3. Tambah gambar lagi lalu hapus soal -> gambar ikut terhapus dari storage
        $thirdFile = UploadedFile::fake()->image('akan-dihapus.webp', 300, 300);
        $this->actingAs($guru)->put(route('questions.update', $question), [
            'type'           => 'essay',
            'question_text'  => 'Soal dengan gambar sebelum dihapus',
            'image'          => $thirdFile,
            'correct_answer' => 'Jawaban akhir',
        ])->assertRedirect();

        $question->refresh();
        $thirdImagePath = $question->image;
        Storage::disk('public')->assertExists($thirdImagePath);

        $this->actingAs($guru)->delete(route('questions.destroy', $question))->assertRedirect();
        $this->assertDatabaseMissing('questions', ['id' => $question->id]);
        Storage::disk('public')->assertMissing($thirdImagePath);
    }

    public function test_question_image_renders_in_teacher_bank_student_take_and_teacher_show_result(): void
    {
        Storage::fake('public');

        $guru = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create([
            'role'    => 'siswa',
            'jenjang' => 'MTs',
            'kelas'   => 'Kelas 8',
        ]);

        $exam = Exam::create([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian Tata Cara Shalat',
            'subject'          => 'Fiqih',
            'jenjang'          => 'MTs',
            'target_classes'   => ['Kelas 8'],
            'duration_minutes' => 60,
            'is_active'        => true,
        ]);

        $img = UploadedFile::fake()->image('gerakan-ruku.png', 500, 400);
        $this->actingAs($guru)->post(route('questions.store', $exam), [
            'type'           => 'essay',
            'question_text'  => 'Jelaskan rukun dan bacaan gerakan ibadah pada gambar berikut!',
            'image'          => $img,
            'correct_answer' => 'Gerakan ruku dengan membaca subhana rabbiyal adzimi wabihamdih.',
            'essay_rubric'   => 'ruku, tasbih',
        ]);

        $question = Question::where('exam_id', $exam->id)->firstOrFail();

        // 1. Halaman daftar & kelola soal guru
        $editResp = $this->actingAs($guru)->get(route('exams.edit', $exam));
        $editResp->assertStatus(200);
        $editResp->assertSee('enctype="multipart/form-data"', false);
        $editResp->assertSee('Gambar Pendukung Soal (Opsional)');
        $editResp->assertSee('Hapus Gambar');
        $editResp->assertSee($question->image, false);

        // 2. Halaman pengerjaan siswa (take.blade.php) menampilkan gambar + fitur zoom
        $takeResp = $this->actingAs($siswa)->get(route('student.exams.take', $exam));
        $takeResp->assertStatus(200);
        $takeResp->assertSee($question->image, false);
        $takeResp->assertSee('max-h-72 rounded-xl', false);
        $takeResp->assertSee('id="image-zoom-modal"', false);
        $takeResp->assertSee('Klik gambar untuk memperbesar');

        // 3. Halaman koreksi hasil guru (show-result.blade.php) menampilkan thumbnail gambar soal
        $attempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $siswa->id)
            ->firstOrFail();
        $attempt->update([
            'status'       => 'submitted',
            'score'        => 100,
            'submitted_at' => now(),
        ]);

        $resultResp = $this->actingAs($guru)->get(route('teacher.exams.result', $attempt));
        $resultResp->assertStatus(200);
        $resultResp->assertSee($question->image, false);
        $resultResp->assertSee('Gambar Pendukung Soal');

        // 4. Fallback route /storage/{path} menyajikan file gambar yang tersimpan
        $storageResp = $this->get('/storage/' . $question->image);
        $storageResp->assertStatus(200);
    }
}
