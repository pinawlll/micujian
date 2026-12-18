<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Services\QuestionParserService;
use Illuminate\Http\Request;

class QuestionImportController extends Controller
{
    /**
     * Memproses impor massal soal ujian melalui 2 jalur:
     * 1) Dokumen Word (.docx) / PDF / TXT
     * 2) Copy-Paste Teks Soal
     */
    public function import(Request $request, Exam $exam)
    {
        if (!$exam->teacher_id || (int) $exam->teacher_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengimpor soal ke ujian ini.');
        }

        $method = $request->input('import_method');

        if (!in_array($method, ['document', 'text'], true)) {
            return redirect()->back()->with('error', 'Metode impor yang dipilih tidak valid. Gunakan jalur Dokumen Word/PDF atau Copy-Paste Teks.');
        }

        $parsedQuestions = [];

        try {
            if ($method === 'document') {
                $request->validate([
                    'document_file' => 'required|file|mimes:pdf,docx,txt|max:10240',
                ], [
                    'document_file.required' => 'Silakan pilih file dokumen Word (.docx), PDF, atau Teks yang akan diunggah.',
                    'document_file.mimes'    => 'Format dokumen harus berupa .docx, .pdf, atau .txt.',
                    'document_file.max'      => 'Ukuran file maksimal 10MB.',
                ]);

                $file = $request->file('document_file');
                $extension = strtolower($file->getClientOriginalExtension());
                $filePath = $file->getPathname();

                if ($extension === 'docx') {
                    $rawText = QuestionParserService::extractTextFromDocx($filePath);
                } elseif ($extension === 'pdf') {
                    $rawText = QuestionParserService::extractTextFromPdf($filePath);
                } else {
                    $rawText = (string) file_get_contents($filePath);
                }

                $parsedQuestions = QuestionParserService::parseText($rawText);
            } else {
                $request->validate([
                    'text_content' => 'required|string|min:10',
                ], [
                    'text_content.required' => 'Silakan tempelkan (paste) teks soal ke dalam textarea yang disediakan.',
                    'text_content.min'      => 'Teks soal terlalu pendek untuk diproses.',
                ]);

                $rawText = $request->input('text_content');
                $parsedQuestions = QuestionParserService::parseText($rawText);
            }

            if (empty($parsedQuestions)) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Tidak ada butir soal yang berhasil diekstrak. Pastikan format penomoran soal, opsi A-D/E, Jawaban:, dan [ESSAY]/Kunci:/Kata Kunci: sesuai panduan.');
            }

            $savedCount = QuestionParserService::saveQuestions($exam, $parsedQuestions);

            return redirect()->route('exams.edit', $exam->id)
                ->with('success', "Berhasil mengimpor {$savedCount} butir soal ke dalam ujian ini!");
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Terjadi kendala saat memproses impor soal: ' . $e->getMessage());
        }
    }

    /**
     * Unduh Template Soal Word (.docx) rapi berisi petunjuk singkat,
     * contoh 2 soal Pilihan Ganda, dan 1 soal Essay.
     */
    public function downloadDocTemplate()
    {
        $filename = 'template-soal-ujian-micxam.docx';
        $binary = QuestionParserService::generateDocxTemplate();

        return response($binary, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Content-Length'      => strlen($binary),
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
