<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Imports\UsersImport;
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
}
