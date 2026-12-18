<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MultiOptionQuestionImportTest extends TestCase
{
    use RefreshDatabase;

    protected User $guru;
    protected Exam $exam;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = User::create([
            'name' => 'Ustadz Pembina',
            'role' => 'guru',
            'username' => 'guru_pembina',
            'email' => 'pembina@mic.sch.id',
            'password' => Hash::make('password'),
        ]);

        $this->exam = Exam::create([
            'teacher_id' => $this->guru->id,
            'title' => 'Ujian Bahasa & Fiqih',
            'subject' => 'Fiqih',
            'duration_minutes' => 60,
            'is_active' => true,
        ]);
    }

    /**
     * Test Import Metode 3: Copy-Paste Teks Direct (Textarea)
     */
    public function test_import_questions_via_direct_text(): void
    {
        $rawText = "1. Siapakah Nabi yang menerima kitab Taurat?
A. Nabi Isa AS
B. Nabi Musa AS
C. Nabi Daud AS
D. Nabi Ibrahim AS
KUNCI: B
TIPE: PG

2. Jelaskan pengertian zakat fitrah menurut syariat Islam!
KUNCI: Zakat fitrah adalah zakat jiwa yang wajib dikeluarkan oleh setiap Muslim pada bulan Ramadhan hingga sebelum shalat Idul Fitri.
KATA KUNCI: zakat jiwa, wajib, ramadhan, idul fitri
TIPE: ESSAY_MAKNA";

        $response = $this->actingAs($this->guru)->post(route('questions.import', $this->exam->id), [
            'import_method' => 'text',
            'text_content'  => $rawText,
        ]);

        $response->assertRedirect(route('exams.edit', $this->exam->id));
        $response->assertSessionHas('success');

        // Pastikan 2 soal tersimpan di database
        $this->assertDatabaseCount('questions', 2);

        $q1 = Question::where('exam_id', $this->exam->id)->where('order', 1)->first();
        $this->assertNotNull($q1);
        $this->assertEquals('multiple_choice', $q1->type);
        $this->assertEquals('B', $q1->correct_answer);
        $this->assertEquals('Nabi Musa AS', $q1->options['B'] ?? $q1->option_b);

        $q2 = Question::where('exam_id', $this->exam->id)->where('order', 2)->first();
        $this->assertNotNull($q2);
        $this->assertEquals('essay', $q2->type);
        $this->assertStringContainsString('zakat jiwa', $q2->correct_answer);
        $this->assertStringContainsString('ramadhan', $q2->essay_rubric ?? $q2->keywords);
    }

    /**
     * Test Import Format Standar Baru: PG 4 opsi (A-D), PG 5 opsi (A-E), dan [ESSAY] dalam 1 kali impor
     */
    public function test_import_standard_format_mixed_pg_and_essay(): void
    {
        $rawText = <<<TEXT
1. Rukun iman yang pertama adalah?
A. Iman kepada Allah
B. Iman kepada Malaikat
C. Iman kepada Kitab
D. Iman kepada Rasul
Jawaban: B

2. Ibu kota negara Indonesia yang ditetapkan oleh undang-undang saat ini dan opsi lima pilihan meliputi...
A. Surabaya
B. Bandung
C. Medan
D. Makassar
E. Nusantara
  jawaban :   e

3. [ESSAY] Jelaskan hikmah menjalankan ibadah puasa Ramadhan bagi seorang Muslim!
kunci: Menumbuhkan ketakwaan, melatih kesabaran, dan meningkatkan kepedulian sosial terhadap sesama.
kata kunci: takwa, sabar, peduli
TEXT;

        $response = $this->actingAs($this->guru)->post(route('questions.import', $this->exam->id), [
            'import_method' => 'text',
            'text_content'  => $rawText,
        ]);

        $response->assertRedirect(route('exams.edit', $this->exam->id));
        $response->assertSessionHas('success');

        $this->assertDatabaseCount('questions', 3);

        $q1 = Question::where('exam_id', $this->exam->id)->where('order', 1)->first();
        $this->assertNotNull($q1);
        $this->assertEquals('multiple_choice', $q1->type);
        $this->assertEquals('B', $q1->correct_answer);
        $this->assertCount(4, $q1->options);

        $q2 = Question::where('exam_id', $this->exam->id)->where('order', 2)->first();
        $this->assertNotNull($q2);
        $this->assertEquals('multiple_choice', $q2->type);
        $this->assertEquals('E', $q2->correct_answer);
        $this->assertEquals(5, count($q2->options));
        $this->assertEquals('Nusantara', $q2->options['E'] ?? null);
        $this->assertEquals('Nusantara', $q2->option_e);

        $q3 = Question::where('exam_id', $this->exam->id)->where('order', 3)->first();
        $this->assertNotNull($q3);
        $this->assertEquals('essay', $q3->type);
        $this->assertStringContainsString('ketakwaan', $q3->correct_answer);
        $this->assertStringContainsString('sabar', $q3->essay_rubric);
    }

    /**
     * Test Opsi & Route Impor Excel sudah dihapus dan ditolak oleh sistem
     */
    public function test_excel_import_and_template_route_are_removed(): void
    {
        $this->assertFalse(Route::has('questions.template.excel'));

        $response = $this->actingAs($this->guru)->post(route('questions.import', $this->exam->id), [
            'import_method' => 'excel',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('questions', 0);
    }

    /**
     * Test Unduh Template Soal Word (.docx) dan Impor Ulang File Tersebut
     */
    public function test_download_docx_template_and_reimport_from_document(): void
    {
        $responseDoc = $this->actingAs($this->guru)->get(route('questions.template.document'));
        $responseDoc->assertStatus(200);
        $responseDoc->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $responseDoc->assertHeader('Content-Disposition', 'attachment; filename="template-soal-ujian-micxam.docx"');

        $docxBytes = $responseDoc->getContent();
        $this->assertNotEmpty($docxBytes);
        $this->assertStringStartsWith('PK', $docxBytes);

        $uploadedDocx = UploadedFile::fake()->createWithContent('template-soal-ujian-micxam.docx', $docxBytes);

        $importResponse = $this->actingAs($this->guru)->post(route('questions.import', $this->exam->id), [
            'import_method' => 'document',
            'document_file' => $uploadedDocx,
        ]);

        $importResponse->assertRedirect(route('exams.edit', $this->exam->id));
        $importResponse->assertSessionHas('success');

        $this->assertDatabaseCount('questions', 3);

        $questions = Question::where('exam_id', $this->exam->id)->orderBy('order')->get();
        $this->assertEquals('multiple_choice', $questions[0]->type);
        $this->assertEquals('multiple_choice', $questions[1]->type);
        $this->assertArrayHasKey('E', $questions[1]->options);
        $this->assertEquals('essay', $questions[2]->type);
    }

    /**
     * Test Halaman Pengelolaan Soal Guru hanya menampilkan 2 tab impor & tombol template terbaru
     */
    public function test_teacher_edit_view_shows_word_pdf_and_text_tabs_without_excel(): void
    {
        $response = $this->actingAs($this->guru)->get(route('exams.edit', $this->exam->id));

        $response->assertStatus(200);
        $response->assertSee('Impor Dokumen Word (.docx) / PDF', false);
        $response->assertSee('Copy-Paste Teks Soal', false);
        $response->assertSee('Unduh Template Soal Word (.docx)', false);
        $response->assertSee('Gunakan Contoh Format', false);
        $response->assertDontSee('File Excel / CSV');
        $response->assertDontSee('Download Template Excel');
    }

    /**
     * Test Guru dapat mengedit soal secara manual satu per satu
     */
    public function test_teacher_can_edit_question_manually(): void
    {
        $question = Question::create([
            'exam_id'        => $this->exam->id,
            'type'           => 'multiple_choice',
            'question'       => 'Teks lama soal?',
            'options'        => ['A' => 'Salah 1', 'B' => 'Salah 2', 'C' => 'Benar', 'D' => 'Salah 3'],
            'correct_answer' => 'C',
            'order'          => 1,
        ]);

        $responseEdit = $this->actingAs($this->guru)->put(route('questions.update', $question->id), [
            'type'           => 'multiple_choice',
            'question_text'  => 'Teks pertanyaan telah diedit oleh guru?',
            'option_a'       => 'Pilihan A Baru',
            'option_b'       => 'Pilihan B Baru',
            'option_c'       => 'Pilihan C Baru',
            'option_d'       => 'Pilihan D Baru',
            'correct_answer' => 'A',
        ]);

        $responseEdit->assertRedirect();
        $responseEdit->assertSessionHas('success');

        $question->refresh();
        $this->assertEquals('Teks pertanyaan telah diedit oleh guru?', $question->question ?? $question->question_text);
        $this->assertEquals('A', $question->correct_answer);
        $this->assertEquals('Pilihan A Baru', $question->options['A'] ?? $question->option_a);
    }

    /**
     * Test Parser menjaga nomor soal multi-digit dan tag [ESSAY] yang menempel pada nomor soal
     */
    public function test_import_keeps_multi_digit_question_numbers_and_essay_tag_bound_to_its_question(): void
    {
        $rawText = <<<TEXT
9. Arti kata أنا adalah ....
A. Saya
B. Kamu laki-laki
C. Kamu perempuan
D. Dia laki-laki
E. Dia perempuan
Jawaban: A

10. Salah satu adab ketika membaca Al-Qur'an adalah ....
A. Membacanya sambil bercanda
B. Membaca dengan tergesa-gesa tanpa memperhatikan tajwid
C. Berwudu dan membaca dengan tartil
D. Meletakkan mushaf sembarangan
E. Mengganggu orang lain
Jawaban: C

[ESSAY] 21. Terjemahkan potongan ayat berikut ke dalam bahasa Indonesia!
Kunci: Sesungguhnya orang yang paling mulia di sisi Allah ialah orang yang paling bertakwa.
Kata Kunci: orang paling mulia, di sisi Allah, paling bertakwa
TEXT;

        $response = $this->actingAs($this->guru)->post(route('questions.import', $this->exam->id), [
            'import_method' => 'text',
            'text_content'  => $rawText,
        ]);

        $response->assertRedirect(route('exams.edit', $this->exam->id));
        $response->assertSessionHas('success');

        $this->assertDatabaseCount('questions', 3);

        $questions = Question::where('exam_id', $this->exam->id)->orderBy('order')->get();

        $this->assertEquals('multiple_choice', $questions[0]->type);
        $this->assertEquals('A', $questions[0]->correct_answer);
        $this->assertCount(5, $questions[0]->options);

        $this->assertEquals('multiple_choice', $questions[1]->type);
        $this->assertEquals('C', $questions[1]->correct_answer);
        $this->assertCount(5, $questions[1]->options);
        $this->assertEquals('Berwudu dan membaca dengan tartil', $questions[1]->options['C'] ?? null);
        $this->assertStringContainsString('adab ketika membaca', $questions[1]->question);

        $this->assertEquals('essay', $questions[2]->type);
        $this->assertStringContainsString('Terjemahkan potongan ayat', $questions[2]->question);
        $this->assertStringNotContainsString('[ESSAY]', $questions[2]->question);
        $this->assertStringNotContainsString('21.', $questions[2]->question);
        $this->assertStringContainsString('paling bertakwa', $questions[2]->correct_answer);
        $this->assertStringContainsString('paling bertakwa', $questions[2]->essay_rubric);
    }

    /**
     * Test Import Soal dari file Word/PDF dengan teks menumpuk tanpa baris baru (glued text)
     */
    public function test_import_questions_with_glued_single_line_text(): void
    {
        $gluedText = "1. Organel sel respirasi...A. MitokondriaB. RibosomC. LisosomD. KloroplasKUNCI: ATIPE: PG2. Jelaskan keistimewaan ulin!KUNCI: Pohon kayu besi Kalimantan sangat awet.KATA KUNCI: kayu besi, awetTIPE: ESSAY_MAKNA";

        $response = $this->actingAs($this->guru)->post(route('questions.import', $this->exam->id), [
            'import_method' => 'text',
            'text_content'  => $gluedText,
        ]);

        $response->assertRedirect(route('exams.edit', $this->exam->id));
        $response->assertSessionHas('success');

        $this->assertDatabaseCount('questions', 2);

        $q1 = Question::where('exam_id', $this->exam->id)->where('order', 1)->first();
        $this->assertNotNull($q1);
        $this->assertEquals('multiple_choice', $q1->type);
        $this->assertEquals('A', $q1->correct_answer);
        $this->assertEquals('Mitokondria', $q1->options['A'] ?? $q1->option_a);
        $this->assertEquals('Ribosom', $q1->options['B'] ?? $q1->option_b);

        $q2 = Question::where('exam_id', $this->exam->id)->where('order', 2)->first();
        $this->assertNotNull($q2);
        $this->assertEquals('essay', $q2->type);
        $this->assertStringContainsString('Pohon kayu besi', $q2->correct_answer);
        $this->assertStringContainsString('kayu besi', $q2->essay_rubric ?? $q2->keywords);
    }
}
