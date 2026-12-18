<?php

namespace App\Services;

use App\Models\Exam;
use Illuminate\Support\Facades\Schema;
use Smalot\PdfParser\Parser as PdfParser;

class QuestionParserService
{
    /**
     * Normalisasi string & sanitasi teks dokumen sebelum di-parse.
     * Menambahkan pemisah baris baru (\n) otomatis pada teks yang menempel atau opsi sebaris.
     */
    public static function normalizeAndSanitizeText(string $rawText): string
    {
        $text = html_entity_decode($rawText, ENT_QUOTES, 'UTF-8');
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        // 1. Tambahkan newline sebelum tag Jawaban:, Kunci:, Kata Kunci:, Tipe: jika menempel ke teks sebelumnya
        $text = preg_replace(
            '/(?<=[^\s\n\r])(?=(?:KUNCI(?:\s*JAWABAN)?|JAWABAN(?:\s*BENAR)?|KATA\s*KUNCI|KRITERIA(?:\s*PENILAIAN)?|RUBRIK|KEYWORDS?|TIPE|TYPE)\s*:)/iu',
            "\n",
            $text
        );

        // 2. Pisahkan tag Kata Kunci: atau Tipe: jika tertulis di baris yang sama setelah Kunci:/Jawaban:
        $text = preg_replace(
            '/(?<=[^\n\r])\s+(?=(?:KATA\s*KUNCI|KRITERIA(?:\s*PENILAIAN)?|RUBRIK|KEYWORDS?|TIPE|TYPE)\s*:)/iu',
            "\n",
            $text
        );

        // 3. Tambahkan newline sebelum penanda nomor soal baru jika menempel ke teks sebelumnya
        // Contoh: "Jawaban: B2. [ESSAY]..." -> "Jawaban: B\n2. [ESSAY]..."
        $text = preg_replace('/(?<=[^\s\n\r0-9])(?=[0-9]+\.\s*)/u', "\n", $text);

        // 4. Tambahkan newline sebelum penanda Opsi (A. B. C. D. E.) jika menempel ke teks sebelumnya
        $text = preg_replace('/(?<=[^\s\n\r])(?=[A-E]\.\s*)/u', "\n", $text);

        // 5. Pisahkan opsi ganda yang diletakkan dalam satu baris dengan spasi lebar (>= 2 spasi) atau tab
        $text = preg_replace('/(?<=\S)(?:\t|\s{2,})(?=[B-E][\.\)]\s+\S)/u', "\n", $text);

        return trim($text);
    }

    /**
     * Mem-parsing string teks berformat standar (Word/PDF/Copy-Paste) menjadi array data butir soal.
     *
     * Format standar:
     * 1. Pertanyaan pilihan ganda...
     * A. Opsi A ... D/E. Opsi D/E
     * Jawaban: B
     *
     * 2. [ESSAY] Pertanyaan uraian...
     * Kunci: Jawaban acuan
     * Kata Kunci: kata1, kata2
     */
    public static function parseText(string $rawText): array
    {
        $text = self::normalizeAndSanitizeText($rawText);
        if ($text === '') {
            return [];
        }

        // Pisahkan teks menjadi blok per nomor soal
        $questionStartPattern = '(?:\[\s*(?:ESSAY(?:[\s_]*MAKNA)?|URAIAN|ESAI|PG|PILIHAN\s*GANDA|MCQ)\s*\]\s*)?(?:(?:Soal\s*)?\b[0-9]+[\.\)\:\-]|\bPertanyaan\s*[0-9]*[\.\:\-])';
        $blocks = preg_split('/(?:\n\s*|^)(?=' . $questionStartPattern . ')/i', $text);

        $hasNumberedBlocks = false;
        foreach ($blocks as $candidateBlock) {
            if (preg_match('/^\s*' . $questionStartPattern . '/i', $candidateBlock)) {
                $hasNumberedBlocks = true;
                break;
            }
        }

        if (!$hasNumberedBlocks) {
            $blocks = preg_split('/\n\s*\n+/', $text);
        }

        $questions = [];

        foreach ($blocks as $index => $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }

            $startsWithQuestionNumber = (bool) preg_match('/^\s*' . $questionStartPattern . '/i', $block);

            // Lewati teks pengantar/header dokumen (mis. judul & petunjuk pada template Word) sebelum soal nomor 1
            if ($hasNumberedBlocks && !$startsWithQuestionNumber) {
                continue;
            }

            // 1. Deteksi tipe soal eksplisit dari tag [ESSAY] / [PG] atau tag legacy TIPE:
            $type = null;
            if (preg_match('/\[\s*(?:ESSAY(?:[\s_]*MAKNA)?|URAIAN|ESAI)\s*\]/i', $block)) {
                $type = 'essay';
            } elseif (preg_match('/\[\s*(?:PG|PILIHAN\s*GANDA|MCQ)\s*\]/i', $block)) {
                $type = 'multiple_choice';
            } elseif (preg_match('/\b(?:TIPE|TYPE)\s*:\s*(?<tipe>PG|ESSAY_MAKNA|ESSAY|MCQ|URAIAN|ESAI|PILIHAN(?:\s*GANDA)?)/i', $block, $m)) {
                $rawType = strtoupper(trim($m['tipe']));
                if (str_contains($rawType, 'ESSAY') || str_contains($rawType, 'URAIAN') || str_contains($rawType, 'MAKNA') || str_contains($rawType, 'ESAI')) {
                    $type = 'essay';
                } elseif (str_contains($rawType, 'PG') || str_contains($rawType, 'PILIHAN') || str_contains($rawType, 'MCQ') || str_contains($rawType, 'GANDA')) {
                    $type = 'multiple_choice';
                }
            }

            // 2. Ekstrak Jawaban (PG) atau Kunci (Essay / Legacy)
            $correctAnswer = '';
            $answerStopLookahead = '(?=\n\s*(?:KATA\s*KUNCI|KRITERIA(?:\s*PENILAIAN)?|RUBRIK|KEYWORDS?|TIPE|TYPE|KUNCI(?:\s*JAWABAN)?|JAWABAN(?:\s*BENAR)?)\s*:|\s*$)';
            if (preg_match('/(?:^|\n)\s*(?:JAWABAN(?:\s*BENAR)?|KUNCI(?:\s*JAWABAN)?)\s*:\s*(?<kunci>.*?)' . $answerStopLookahead . '/is', $block, $m)) {
                $correctAnswer = trim(preg_replace('/\s*\n\s*/', ' ', $m['kunci']));
            } elseif (preg_match('/\b(?:JAWABAN(?:\s*BENAR)?|KUNCI(?:\s*JAWABAN)?)\s*:\s*(?<kunci>[^\n\r]+?)(?=\s*(?:\bKATA\s*KUNCI:|\bKRITERIA:|\bRUBRIK:|\bTIPE:|\bTYPE:|\b[0-9]+\.|$))/i', $block, $m)) {
                $correctAnswer = trim($m['kunci']);
            }

            // 3. Ekstrak Kata Kunci Kriteria (untuk Essay)
            $keywords = '';
            if (preg_match('/(?:^|\n)\s*(?:KATA\s*KUNCI|KRITERIA(?:\s*PENILAIAN)?|RUBRIK|KEYWORDS?)\s*:\s*(?<kata_kunci>.*?)' . $answerStopLookahead . '/is', $block, $m)) {
                $keywords = trim(preg_replace('/\s*\n\s*/', ' ', $m['kata_kunci']));
            } elseif (preg_match('/\b(?:KATA\s*KUNCI|KRITERIA(?:\s*PENILAIAN)?|RUBRIK|KEYWORDS?)\s*:\s*(?<kata_kunci>[^\n\r]+?)(?=\s*(?:\bTIPE:|\bTYPE:|\bKUNCI(?:\s*JAWABAN)?\s*:|\bJAWABAN(?:\s*BENAR)?\s*:|\b[0-9]+\.|$))/i', $block, $m)) {
                $keywords = trim($m['kata_kunci']);
            }

            // 4. Ekstrak Opsi Pilihan Ganda A-E
            $options = [];
            if (preg_match_all('/(?:^|\n)\s*(?<opsi>[A-Ea-e])[\.\)]\s*(?<isi_opsi>[^\n\r]+)/i', $block, $optMatches, PREG_SET_ORDER)) {
                foreach ($optMatches as $opt) {
                    $letter = strtoupper(trim($opt['opsi']));
                    $optText = trim($opt['isi_opsi']);
                    if ($optText !== '') {
                        $options[$letter] = $optText;
                    }
                }
            }

            if (empty($options)) {
                if (preg_match_all('/(?<opsi>[A-Ea-e])[\.\)]\s*(?<isi_opsi>.*?)(?=(?:[A-Ea-e][\.\)]|\b(?:JAWABAN(?:\s*BENAR)?|KUNCI(?:\s*JAWABAN)?|TIPE|TYPE|KATA\s*KUNCI)\s*:|$))/is', $block, $optMatches, PREG_SET_ORDER)) {
                    foreach ($optMatches as $opt) {
                        $letter = strtoupper(trim($opt['opsi']));
                        $optText = trim($opt['isi_opsi']);
                        if ($optText !== '') {
                            $options[$letter] = $optText;
                        }
                    }
                }
            }

            // Jika tipe belum ditentukan eksplisit, tentukan otomatis berdasarkan ada/tidaknya opsi A-E
            if ($type === null) {
                $type = (count($options) >= 2) ? 'multiple_choice' : 'essay';
            }

            if ($type === 'multiple_choice' && in_array(strtoupper($correctAnswer), ['A', 'B', 'C', 'D', 'E'], true)) {
                $correctAnswer = strtoupper($correctAnswer);
            }

            // Jika blok tidak bernomor dan tidak memiliki penanda soal sama sekali, abaikan
            if (!$startsWithQuestionNumber && empty($options) && $correctAnswer === '' && $keywords === '' && $type !== 'essay') {
                continue;
            }

            // 5. Ekstraksi Teks Pertanyaan (hapus tag [ESSAY]/[PG], nomor urut, opsi PG, dan baris kunci)
            $cleaned = $block;
            $cleaned = preg_replace('/(?:^|\n)\s*(?:TIPE|TYPE)\s*:\s*[^\n\r]+/i', '', $cleaned);
            $cleaned = preg_replace('/(?:^|\n)\s*(?:JAWABAN(?:\s*BENAR)?|KUNCI(?:\s*JAWABAN)?)\s*:\s*.*?' . $answerStopLookahead . '/is', '', $cleaned);
            $cleaned = preg_replace('/(?:^|\n)\s*(?:KATA\s*KUNCI|KRITERIA(?:\s*PENILAIAN)?|RUBRIK|KEYWORDS?)\s*:\s*.*?' . $answerStopLookahead . '/is', '', $cleaned);
            if ($type === 'multiple_choice') {
                $cleaned = preg_replace('/(?:^|\n)\s*[A-Ea-e][\.\)]\s*[^\n\r]+/i', '', $cleaned);
            }
            $cleaned = preg_replace('/^\s*(?:\[\s*(?:ESSAY(?:[\s_]*MAKNA)?|URAIAN|ESAI|PG|PILIHAN\s*GANDA|MCQ)\s*\]\s*)?(?:(?:Soal\s*)?\b[0-9]+[\.\)\:\-]\s*)/i', '', trim($cleaned));
            $cleaned = preg_replace('/\[\s*(?:ESSAY(?:[\s_]*MAKNA)?|URAIAN|ESAI|PG|PILIHAN\s*GANDA|MCQ)\s*\]\s*/i', '', trim($cleaned));
            $questionText = trim($cleaned);

            // Bersihkan angka nomor urut/halaman nyasar di akhir teks pertanyaan
            while (preg_match('/\s+[0-9]+\.?$/u', $questionText)) {
                $questionText = trim(preg_replace('/\s+[0-9]+\.?$/u', '', $questionText));
            }
            $questionText = preg_replace('/\n\s*\n+/', "\n", $questionText);

            if ($questionText !== '') {
                $questions[] = [
                    'type'           => $type,
                    'question'       => $questionText,
                    'options'        => $type === 'multiple_choice' ? $options : null,
                    'correct_answer' => $correctAnswer,
                    'essay_rubric'   => $type === 'essay' ? $keywords : null,
                ];
            }
        }

        return $questions;
    }

    /**
     * Membaca teks dokumen Microsoft Word (.docx) secara terstruktur per Paragraf / Elemen.
     */
    public static function extractTextFromDocx(string $filePath): string
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new \Exception('Ekstensi ZipArchive PHP tidak aktif di server.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \Exception('Gagal membuka file DOCX. Pastikan file tidak korup atau diproteksi password.');
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if (!$xml) {
            return '';
        }

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadXML($xml);
        libxml_clear_errors();

        $paragraphs = [];
        $pNodes = $dom->getElementsByTagNameNS('*', 'p');

        if ($pNodes->length > 0) {
            foreach ($pNodes as $p) {
                $text = trim(preg_replace('/\s+/', ' ', $p->textContent));
                if ($text !== '' && !preg_match('/^(?:halaman\s*)?[0-9]+$/i', $text) && !preg_match('/^[-–—\s]*[0-9]+[-–—\s]*$/', $text)) {
                    $paragraphs[] = $text;
                }
            }
            $fullText = implode("\n", $paragraphs);
        } else {
            $xmlClean = preg_replace('/<w:p\b[^>]*>/i', "\n", $xml);
            $xmlClean = preg_replace('/<\/w:p>/i', "\n", $xmlClean);
            $xmlClean = preg_replace('/<w:br\b[^>]*\/?>/i', "\n", $xmlClean);
            $xmlClean = preg_replace('/<w:tab\b[^>]*\/?>/i', "\t", $xmlClean);
            $fullText = html_entity_decode(strip_tags($xmlClean), ENT_QUOTES, 'UTF-8');
        }

        return self::normalizeAndSanitizeText($fullText);
    }

    /**
     * Membaca teks dokumen PDF (.pdf) menggunakan Smalot PdfParser.
     */
    public static function extractTextFromPdf(string $filePath): string
    {
        if (!class_exists(PdfParser::class)) {
            throw new \Exception('Package smalot/pdfparser belum terpasang.');
        }

        $parser = new PdfParser();
        $pdf = $parser->parseFile($filePath);

        $pages = $pdf->getPages();
        $pageTexts = [];
        foreach ($pages as $page) {
            $pageTexts[] = $page->getText();
        }
        $rawText = implode("\n", $pageTexts);

        return self::normalizeAndSanitizeText($rawText);
    }

    /**
     * Menghasilkan konten biner file Word (.docx) yang rapi berisi petunjuk singkat
     * serta contoh 2 soal Pilihan Ganda dan 1 soal Essay sesuai format standar.
     */
    public static function generateDocxTemplate(): string
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new \Exception('Ekstensi ZipArchive PHP tidak aktif di server.');
        }

        $lines = [
            ['text' => 'TEMPLATE PENULISAN SOAL UJIAN — MICXAM MIC EXAMINATION SYSTEM', 'bold' => true, 'size' => 28, 'color' => '174D3A', 'spaceAfter' => 120],
            ['text' => 'Petunjuk Singkat Penggunaan:', 'bold' => true, 'size' => 22, 'color' => '1E293B', 'spaceAfter' => 60],
            ['text' => '- Awali setiap butir soal dengan nomor urut diikuti titik (contoh 1., 2., 3.).', 'bold' => false, 'size' => 20, 'color' => '475569', 'spaceAfter' => 40],
            ['text' => '- Untuk Pilihan Ganda, tulis opsi A sampai D (atau sampai E), lalu tulis baris Jawaban dan huruf kunci.', 'bold' => false, 'size' => 20, 'color' => '475569', 'spaceAfter' => 40],
            ['text' => '- Untuk Essay, awali pertanyaan dengan [ESSAY], lalu lengkapi baris Kunci serta Kata Kunci (dipisah koma).', 'bold' => false, 'size' => 20, 'color' => '475569', 'spaceAfter' => 40],
            ['text' => '- Edit atau ganti contoh soal di bawah ini dengan soal Anda sebelum disimpan dan diunggah.', 'bold' => false, 'size' => 20, 'color' => '475569', 'spaceAfter' => 200],

            ['text' => '1. Organel sel yang berfungsi untuk respirasi sel dan menghasilkan energi adalah?', 'bold' => true, 'size' => 22, 'color' => '0F172A', 'spaceAfter' => 40],
            ['text' => 'A. Mitokondria', 'bold' => false, 'size' => 22, 'color' => '0F172A', 'spaceAfter' => 20],
            ['text' => 'B. Ribosom', 'bold' => false, 'size' => 22, 'color' => '0F172A', 'spaceAfter' => 20],
            ['text' => 'C. Lisosom', 'bold' => false, 'size' => 22, 'color' => '0F172A', 'spaceAfter' => 20],
            ['text' => 'D. Kloroplas', 'bold' => false, 'size' => 22, 'color' => '0F172A', 'spaceAfter' => 40],
            ['text' => 'Jawaban: A', 'bold' => true, 'size' => 22, 'color' => '174D3A', 'spaceAfter' => 200],

            ['text' => '2. Siapakah tokoh proklamator kemerdekaan Republik Indonesia pada tanggal 17 Agustus 1945?', 'bold' => true, 'size' => 22, 'color' => '0F172A', 'spaceAfter' => 40],
            ['text' => 'A. Mohammad Hatta dan Sutan Syahrir', 'bold' => false, 'size' => 22, 'color' => '0F172A', 'spaceAfter' => 20],
            ['text' => 'B. Soekarno dan Mohammad Hatta', 'bold' => false, 'size' => 22, 'color' => '0F172A', 'spaceAfter' => 20],
            ['text' => 'C. Ahmad Soebardjo dan Soekarno', 'bold' => false, 'size' => 22, 'color' => '0F172A', 'spaceAfter' => 20],
            ['text' => 'D. Ki Hajar Dewantara dan Mohammad Hatta', 'bold' => false, 'size' => 22, 'color' => '0F172A', 'spaceAfter' => 20],
            ['text' => 'E. Jenderal Soedirman dan Tan Malaka', 'bold' => false, 'size' => 22, 'color' => '0F172A', 'spaceAfter' => 40],
            ['text' => 'Jawaban: B', 'bold' => true, 'size' => 22, 'color' => '174D3A', 'spaceAfter' => 200],

            ['text' => '3. [ESSAY] Jelaskan keistimewaan dan karakteristik kayu ulin khas Kalimantan!', 'bold' => true, 'size' => 22, 'color' => '0F172A', 'spaceAfter' => 40],
            ['text' => 'Kunci: Kayu ulin adalah jenis pohon kayu besi yang sangat kuat, awet, dan tahan terhadap air.', 'bold' => false, 'size' => 22, 'color' => '0F172A', 'spaceAfter' => 40],
            ['text' => 'Kata Kunci: ulin, kayu besi, kuat, tahan air', 'bold' => true, 'size' => 22, 'color' => '174D3A', 'spaceAfter' => 120],
        ];

        $paragraphsXml = '';
        foreach ($lines as $line) {
            $escaped = htmlspecialchars($line['text'], ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $boldXml = $line['bold'] ? '<w:b/>' : '';
            $paragraphsXml .= '<w:p>'
                . '<w:pPr><w:spacing w:before="0" w:after="' . (int) $line['spaceAfter'] . '"/></w:pPr>'
                . '<w:r><w:rPr>' . $boldXml . '<w:color w:val="' . $line['color'] . '"/><w:sz w:val="' . (int) $line['size'] . '"/><w:szCs w:val="' . (int) $line['size'] . '"/></w:rPr>'
                . '<w:t xml:space="preserve">' . $escaped . '</w:t></w:r>'
                . '</w:p>';
        }

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>' . $paragraphsXml . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440"/></w:sectPr></w:body>'
            . '</w:document>';

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>';

        $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';

        $tempPath = tempnam(sys_get_temp_dir(), 'mic_docx_');
        if ($tempPath === false) {
            throw new \Exception('Gagal membuat file sementara untuk template DOCX.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($tempPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($tempPath);
            throw new \Exception('Gagal mengemas file template DOCX.');
        }

        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $relsXml);
        $zip->addFromString('word/document.xml', $documentXml);
        $zip->close();

        $binary = file_get_contents($tempPath);
        @unlink($tempPath);

        if ($binary === false) {
            throw new \Exception('Gagal membaca hasil template DOCX.');
        }

        return $binary;
    }

    /**
     * Menyimpan kumpulan butir soal ke dalam database untuk ujian terkait.
     */
    public static function saveQuestions(Exam $exam, array $questions): int
    {
        $currentMaxOrder = (int) ($exam->questions()->max('order') ?? 0);
        $savedCount = 0;

        foreach ($questions as $qData) {
            $currentMaxOrder++;

            $data = [
                'exam_id'        => $exam->id,
                'type'           => $qData['type'],
                'correct_answer' => $qData['correct_answer'] ?? '',
                'order'          => $currentMaxOrder,
            ];

            $qText = trim($qData['question']);
            while (preg_match('/\s+[0-9]+\.?$/u', $qText)) {
                $qText = trim(preg_replace('/\s+[0-9]+\.?$/u', '', $qText));
            }

            if (Schema::hasColumn('questions', 'question')) {
                $data['question'] = $qText;
            }
            if (Schema::hasColumn('questions', 'question_text')) {
                $data['question_text'] = $qText;
            }

            if ($qData['type'] === 'multiple_choice') {
                $opts = $qData['options'] ?? [];
                if (Schema::hasColumn('questions', 'options')) {
                    $data['options'] = $opts;
                }
                if (Schema::hasColumn('questions', 'option_a')) {
                    $data['option_a'] = $opts['A'] ?? '';
                    $data['option_b'] = $opts['B'] ?? '';
                    $data['option_c'] = $opts['C'] ?? '';
                    $data['option_d'] = $opts['D'] ?? '';
                }
                if (Schema::hasColumn('questions', 'option_e')) {
                    $optionE = $opts['E'] ?? null;
                    $data['option_e'] = ($optionE !== null && trim((string) $optionE) !== '') ? $optionE : null;
                }
            } else {
                $rubric = $qData['essay_rubric'] ?? '';
                if (Schema::hasColumn('questions', 'essay_rubric')) {
                    $data['essay_rubric'] = $rubric;
                }
                if (Schema::hasColumn('questions', 'keywords')) {
                    $data['keywords'] = $rubric;
                }
            }

            $exam->questions()->create($data);
            $savedCount++;
        }

        return $savedCount;
    }
}
