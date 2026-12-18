<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\StudentImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class StudentMassImportTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name'     => 'Admin Impor',
            'username' => 'admin-impor',
            'email'    => 'admin-impor@test.local',
            'role'     => 'admin',
            'password' => 'secret123',
        ]);
    }

    private function createExistingStudent(string $name, string $nis): User
    {
        return User::create([
            'name'     => $name,
            'username' => Str::slug($name) . '-' . Str::lower(Str::random(5)),
            'nis'      => $nis,
            'email'    => Str::slug($name) . '@test.local',
            'role'     => 'siswa',
            'jenjang'  => 'MTs',
            'kelas'    => 'Kelas 7',
            'password' => 'secret123',
        ]);
    }

    private function makeXlsx(array $rows, ?array $headers = null): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($headers ?? array_values(StudentImportService::HEADERS), null, 'A1');

        $rowNumber = 2;
        foreach ($rows as $row) {
            $sheet->fromArray($row, null, 'A' . $rowNumber);
            $rowNumber++;
        }

        $path = tempnam(sys_get_temp_dir(), 'mic_import_xlsx_');
        (new Xlsx($spreadsheet))->save($path);
        $content = file_get_contents($path);
        @unlink($path);
        $spreadsheet->disconnectWorksheets();

        return (string) $content;
    }

    private function upload(string $name, string $contents): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $contents);
    }

    private function previewXlsx(array $rows, ?User $admin = null): array
    {
        $admin = $admin ?? $this->createAdmin();
        $this->actingAs($admin)
            ->post(route('admin.users.import.students.preview'), [
                'file' => $this->upload('data-siswa.xlsx', $this->makeXlsx($rows)),
            ])
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHas('student_import_preview');

        return session('student_import_preview');
    }

    public function test_create_page_shows_manual_and_mass_import_ui_with_template_links(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.users.create'));

        $response->assertOk()
            ->assertSee('Tambah Manual')
            ->assertSee('Impor Massal Siswa')
            ->assertSee('Unduh Template Format')
            ->assertSee('Unggah File Data Siswa')
            ->assertSee('Preview &amp; Validasi Data', false)
            ->assertSee(route('admin.users.import.students.template', ['format' => 'xlsx']), false)
            ->assertSee(route('admin.users.import.students.template', ['format' => 'docx']), false)
            ->assertSee(route('admin.users.import.students.template', ['format' => 'pdf']), false)
            ->assertSee(route('admin.users.store'), false);
    }

    public function test_all_template_formats_can_be_downloaded_and_parsed(): void
    {
        $admin = $this->createAdmin();

        $formats = [
            'xlsx' => [
                'mime'     => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'filename' => 'template_impor_siswa_micxam.xlsx',
                'prefix'   => 'PK',
            ],
            'docx' => [
                'mime'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'filename' => 'template_impor_siswa_micxam.docx',
                'prefix'   => 'PK',
            ],
            'pdf' => [
                'mime'     => 'application/pdf',
                'filename' => 'template_impor_siswa_micxam.pdf',
                'prefix'   => '%PDF',
            ],
        ];

        foreach ($formats as $format => $expectation) {
            $response = $this->actingAs($admin)
                ->get(route('admin.users.import.students.template', ['format' => $format]));

            $response->assertOk()->assertDownload($expectation['filename']);
            $this->assertStringContainsString($expectation['mime'], (string) $response->headers->get('content-type'));
            $this->assertStringStartsWith($expectation['prefix'], (string) $response->getContent());

            $path = tempnam(sys_get_temp_dir(), 'mic_template_' . $format . '_');
            file_put_contents($path, $response->getContent());

            try {
                $preview = StudentImportService::buildPreview($path, $format, $expectation['filename']);
                $this->assertSame(3, $preview['summary']['total'], "Template {$format} harus memuat 3 contoh baris.");
                $this->assertSame(3, $preview['summary']['valid'], "Semua contoh baris template {$format} harus valid.");
                $this->assertSame('Ahmad Fauzi', $preview['rows'][0]['name']);
            } finally {
                @unlink($path);
            }
        }
    }

    public function test_preview_accepts_valid_xlsx_without_creating_users(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->post(route('admin.users.import.students.preview'), [
            'file' => $this->upload('data-siswa.xlsx', $this->makeXlsx(StudentImportService::sampleRows())),
        ]);

        $response->assertRedirect(route('admin.users.create'))
            ->assertSessionHas('student_import_preview');

        $preview = session('student_import_preview');
        $this->assertSame(3, $preview['summary']['total']);
        $this->assertSame(3, $preview['summary']['valid']);
        $this->assertSame(0, $preview['summary']['invalid']);
        $this->assertNotEmpty($preview['token']);

        // Preview tidak boleh menyimpan data apa pun.
        $this->assertDatabaseCount('users', 1);

        $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Ahmad Fauzi')
            ->assertSee('Anisa Putri')
            ->assertSee('Budi Santoso')
            ->assertSee('Konfirmasi Impor 3 Siswa Valid')
            ->assertSee('Data Valid');
    }

    public function test_preview_accepts_docx_and_pdf_files(): void
    {
        $admin = $this->createAdmin();

        foreach (['docx', 'pdf'] as $format) {
            $binary = StudentImportService::templateResponseData($format)['binary'];

            $this->actingAs($admin)->post(route('admin.users.import.students.preview'), [
                'file' => $this->upload('data-siswa.' . $format, $binary),
            ])->assertRedirect(route('admin.users.create'))
                ->assertSessionHas('student_import_preview');

            $preview = session('student_import_preview');
            $this->assertSame($format, $preview['file_type']);
            $this->assertSame(3, $preview['summary']['valid'], "Preview {$format} harus menghasilkan 3 baris valid.");
            $this->assertSame('Ahmad Fauzi', $preview['rows'][0]['name']);
        }

        $this->assertDatabaseCount('users', 1);
    }

    public function test_preview_detects_empty_invalid_and_duplicate_rows(): void
    {
        $admin = $this->createAdmin();
        $this->createExistingStudent('Siswa Lama', 'EXIST-1');

        $rows = [
            ['Ahmad Fauzi', '9001', 'MA', 'Kelas 12', 'Samarinda', '2008-05-15', 'Laki-laki'],
            ['', '', '', '', '', '', ''],
            ['', '9001', 'MA', 'Kelas 11', 'Balikpapan', '2009-01-01', 'Laki-laki'],
            ['Siti Aminah', '9003', 'SMP', 'Kelas 13', 'Samarinda', '31-02-2020', 'Laki'],
            ['Siswa Lama Baru', 'EXIST-1', 'MTs', 'Kelas 7', 'Samarinda', '2012-01-01', 'Perempuan'],
        ];

        $this->actingAs($admin)->post(route('admin.users.import.students.preview'), [
            'file' => $this->upload('data-tidak-valid.xlsx', $this->makeXlsx($rows)),
        ])->assertRedirect(route('admin.users.create'));

        $preview = session('student_import_preview');
        $this->assertSame(5, $preview['summary']['total']);
        $this->assertSame(1, $preview['summary']['valid']);
        $this->assertSame(4, $preview['summary']['invalid']);
        $this->assertSame(2, $preview['summary']['duplicate']);

        $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Data kosong pada baris ini.')
            ->assertSee('Nama Lengkap wajib diisi.')
            ->assertSee('NIS duplikat dengan baris 2.')
            ->assertSee('NIS sudah terdaftar di sistem.')
            ->assertSee('Format Jenjang tidak valid')
            ->assertSee('Format Kelas tidak valid')
            ->assertSee('Format Tanggal Lahir tidak valid')
            ->assertSee('Format Jenis Kelamin tidak valid')
            ->assertSee('4 baris bermasalah')
            ->assertSee('1 data valid');

        // Tidak ada baris yang disimpan saat preview.
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseMissing('users', ['nis' => '9001']);
    }

    public function test_confirm_imports_only_valid_rows_using_nis_as_identity(): void
    {
        $admin = $this->createAdmin();

        $rows = [
            ['Ahmad Fauzi', '9001', 'MA', 'Kelas 12', 'Samarinda', '2008-05-15', 'Laki-laki'],
            ['', '', '', '', '', '', ''],
            ['Anisa Putri', '9002', 'MTs', 'Kelas 9', 'Balikpapan', '2011-03-20', 'Perempuan'],
            ['Duplikat NIS', '9002', 'MA', 'Kelas 10', 'Samarinda', '2009-01-01', 'Laki-laki'],
        ];

        $preview = $this->previewXlsx($rows, $admin);
        $this->assertSame(2, $preview['summary']['valid']);

        $response = $this->actingAs($admin)->post(route('admin.users.import.students.confirm'), [
            'token' => $preview['token'],
        ]);

        $response->assertRedirect(route('admin.users.create'))
            ->assertSessionHas('success')
            ->assertSessionHas('import_completed')
            ->assertSessionMissing('student_import_preview');

        $this->assertDatabaseCount('users', 3);

        $ahmad = User::where('nis', '9001')->firstOrFail();
        $anisa = User::where('nis', '9002')->firstOrFail();

        $this->assertSame('siswa', $ahmad->role);
        $this->assertSame('MA', $ahmad->jenjang);
        $this->assertSame('Kelas 12', $ahmad->kelas);
        $this->assertSame('9001', $ahmad->nis);
        $this->assertSame('9002', $anisa->nis);
        $this->assertSame('123456', $ahmad->plain_password);
        $this->assertTrue(Hash::check('123456', $ahmad->password));
        $this->assertNotNull($ahmad->username);
        $this->assertNotNull($ahmad->email);

        $this->assertDatabaseMissing('users', ['nis' => '9003']);
        $this->assertSame(2, User::where('role', 'siswa')->count());

        $completed = session('import_completed');
        $this->assertSame(2, $completed['imported']);
        $this->assertCount(2, $completed['skipped']);
    }

    public function test_confirm_requires_the_preview_token(): void
    {
        $admin = $this->createAdmin();
        $preview = $this->previewXlsx(StudentImportService::sampleRows(), $admin);

        $this->actingAs($admin)
            ->post(route('admin.users.import.students.confirm'), ['token' => 'token-palsu'])
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHas('import_error')
            ->assertSessionHas('student_import_preview');

        $this->assertDatabaseCount('users', 1);

        $this->actingAs($admin)
            ->post(route('admin.users.import.students.cancel'))
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHas('import_info')
            ->assertSessionMissing('student_import_preview');

        $this->assertNotEmpty($preview['token']);
    }

    public function test_unsupported_and_corrupt_files_are_rejected(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('admin.users.import.students.preview'), [
            'file' => $this->upload('data-siswa.txt', 'Nama Lengkap;NIS'),
        ])->assertRedirect(route('admin.users.create'))
            ->assertSessionHas('import_error')
            ->assertSessionMissing('student_import_preview');

        $this->actingAs($admin)->post(route('admin.users.import.students.preview'), [
            'file' => $this->upload('data-rusak.xlsx', 'ini bukan file excel'),
        ])->assertRedirect(route('admin.users.create'))
            ->assertSessionHas('import_error')
            ->assertSessionMissing('student_import_preview');

        // File valid tetapi hanya berisi header tanpa data siswa.
        $this->actingAs($admin)->post(route('admin.users.import.students.preview'), [
            'file' => $this->upload('tanpa-data.xlsx', $this->makeXlsx([])),
        ])->assertRedirect(route('admin.users.create'))
            ->assertSessionHas('import_error')
            ->assertSessionMissing('student_import_preview');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_manual_account_creation_still_works_after_import_ui_is_added(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name'                  => 'Siswa Manual',
            'role'                  => 'siswa',
            'nis'                   => 'MANUAL-1',
            'jenjang'               => 'MA',
            'kelas'                 => 'Kelas 10',
            'tempat_lahir'          => 'Samarinda',
            'tanggal_lahir'         => '2009-02-03',
            'jenis_kelamin'         => 'Laki-laki',
            'email'                 => 'manual@test.local',
            'password'              => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('admin.users.siswas'));

        $this->assertDatabaseHas('users', [
            'name'    => 'Siswa Manual',
            'role'    => 'siswa',
            'nis'     => 'MANUAL-1',
            'jenjang' => 'MA',
            'kelas'   => 'Kelas 10',
        ]);
    }
}
