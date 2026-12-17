<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Imports\UsersImport;
use App\Services\StudentImportService;
use Throwable;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Side;

class AdminUserImportController extends Controller
{
    public function show()
    {
        return view('admin.users.import');
    }

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $headers = ['nama', 'nis', 'nip', 'email', 'role', 'kelas', 'jenjang', 'password', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin'];
        $column = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($column . '1', $header);
            $sheet->getColumnDimension($column)->setWidth(20);
            $column++;
        }
        $sheet->getStyle('A1:K1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E40AF');
        $sheet->getStyle('A1:K1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:K1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Contoh data
        $contoh = [
            ['Ahmad Siswa', '1001', '', 'ahmad@mic.local', 'siswa', '7', 'MTs', '123456', 'Jakarta', '2010-05-15', 'L'],
            ['Budi Siswa', '1002', '', 'budi@mic.local', 'siswa', '8', 'MTs', '123456', 'Samarinda', '2009-03-20', 'L'],
            ['Ustadz Ahmad', '', '2001', 'ustadz@mic.local', 'guru', '', '', '123456', 'Samarinda', '1990-01-01', 'L'],
        ];
        $row = 2;
        foreach ($contoh as $data) {
            $col = 'A';
            foreach ($data as $val) {
                $sheet->setCellValueExplicit($col . $row, $val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $col++;
            }
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'template_impor_pengguna.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        $writer->save('php://output');
        exit;
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], [
            'file.required' => 'File Excel wajib dipilih.',
            'file.mimes' => 'File harus berformat .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran file maksimal 5MB.',
        ]);

        $file = $request->file('file');
        $path = $file->getRealPath();

        $import = new UsersImport();
        $created = $import->import($path);
        $errors = $import->getErrors();

        return redirect()->route('admin.users.import')
            ->with('import_success', count($created) . ' akun berhasil dibuat.')
            ->with('import_errors', $errors)
            ->with('import_count', count($created));
    }

    /**
     * Tahap 1 impor siswa massal: baca file XLSX/DOCX/PDF dan simpan hasil
     * preview + validasi ke session (belum menyimpan data apa pun).
     */
    public function previewStudents(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|file|max:5120',
        ], [
            'file.required' => 'File impor wajib dipilih.',
            'file.file'     => 'File impor tidak valid.',
            'file.max'      => 'Ukuran file maksimal 5 MB.',
        ]);

        $file = $validated['file'];
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (!StudentImportService::validateFileExtension($extension)) {
            return redirect()->route('admin.users.create')
                ->withInput()
                ->with('import_error', 'Format file tidak didukung. Gunakan file .xlsx, .docx, atau .pdf sesuai template.');
        }

        try {
            $preview = StudentImportService::buildPreview(
                $file->getRealPath(),
                $extension,
                $file->getClientOriginalName()
            );
        } catch (Throwable $e) {
            return redirect()->route('admin.users.create')
                ->withInput()
                ->with('import_error', $e->getMessage());
        }

        session(['student_import_preview' => $preview]);

        return redirect()->route('admin.users.create')
            ->with('import_preview_ready', true);
    }

    /**
     * Tahap 2: konfirmasi preview. Baris valid disimpan dengan NIS sebagai
     * identitas utama; baris tidak valid dilewati dan dilaporkan.
     */
    public function confirmStudents(Request $request)
    {
        $preview = session('student_import_preview');

        if (!is_array($preview) || empty($preview['token']) || empty($preview['rows'])) {
            return redirect()->route('admin.users.create')
                ->with('import_error', 'Sesi preview impor tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang file.');
        }

        $token = (string) $request->input('token', '');
        if ($token === '' || !hash_equals((string) $preview['token'], $token)) {
            return redirect()->route('admin.users.create')
                ->with('import_error', 'Token preview impor tidak cocok. Silakan ulangi proses unggah file.');
        }

        $result = StudentImportService::importPreview($preview['rows']);
        $imported = $result['imported'];
        $skipped = $result['skipped'];
        $importedCount = count($imported);

        if ($importedCount === 0) {
            return redirect()->route('admin.users.create')
                ->with('import_error', 'Tidak ada data siswa valid yang dapat disimpan. Periksa kembali daftar validasi lalu perbaiki file Anda.');
        }

        session()->forget('student_import_preview');

        $message = "{$importedCount} data siswa berhasil diimpor.";
        if (count($skipped) > 0) {
            $message .= ' ' . count($skipped) . ' baris tidak valid dilewati.';
        }

        return redirect()->route('admin.users.create')
            ->with('success', $message)
            ->with('import_completed', [
                'imported' => $importedCount,
                'skipped'  => $skipped,
            ]);
    }

    public function cancelPreview()
    {
        session()->forget('student_import_preview');

        return redirect()->route('admin.users.create')
            ->with('import_info', 'Preview impor dibatalkan. Tidak ada data yang disimpan.');
    }

    public function downloadStudentTemplate(string $format)
    {
        $format = strtolower($format);
        if (!StudentImportService::validateFileExtension($format)) {
            abort(404, 'Format template tidak didukung.');
        }

        try {
            $data = StudentImportService::templateResponseData($format);
        } catch (Throwable $e) {
            abort(500, $e->getMessage());
        }

        return response($data['binary'], 200, [
            'Content-Type'        => $data['mime'],
            'Content-Disposition' => 'attachment; filename="' . $data['filename'] . '"',
            'Content-Length'      => (string) strlen($data['binary']),
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
