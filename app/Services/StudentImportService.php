<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\User;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Smalot\PdfParser\Parser as PdfParser;
use Throwable;

class StudentImportService
{
    public const DEFAULT_PASSWORD = '123456';

    public const HEADERS = [
        'name'           => 'Nama Lengkap',
        'nis'            => 'NIS',
        'jenjang'        => 'Jenjang',
        'kelas'          => 'Kelas',
        'tempat_lahir'   => 'Tempat Lahir',
        'tanggal_lahir'  => 'Tanggal Lahir',
        'jenis_kelamin'  => 'Jenis Kelamin',
    ];

    private const HEADER_ALIASES = [
        'name'          => ['nama lengkap', 'nama', 'name', 'nama siswa'],
        'nis'           => ['nis', 'nomor induk siswa', 'nomor induk', 'id siswa'],
        'jenjang'       => ['jenjang', 'tingkat', 'unit'],
        'kelas'         => ['kelas', 'class'],
        'tempat_lahir'  => ['tempat lahir', 'tempat', 'tempatlahir'],
        'tanggal_lahir' => ['tanggal lahir', 'tanggal', 'tgl lahir', 'tanggallahir'],
        'jenis_kelamin' => ['jenis kelamin', 'jk', 'gender', 'jeniskelamin'],
    ];

    private const XLSX_MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    private const DOCX_MIME = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
    private const PDF_MIME = 'application/pdf';

    public static function sampleRows(): array
    {
        return [
            ['Ahmad Fauzi', '2026001', 'MA', 'Kelas 12', 'Samarinda', '2008-05-15', 'Laki-laki'],
            ['Anisa Putri', '2026002', 'MTs', 'Kelas 9', 'Balikpapan', '2011-03-20', 'Perempuan'],
            ['Budi Santoso', '2026003', 'MA', 'Kelas 11', 'Samarinda', '2009-08-10', 'Laki-laki'],
        ];
    }

    public static function validateFileExtension(string $extension): bool
    {
        return in_array(strtolower($extension), ['xlsx', 'docx', 'pdf'], true);
    }

    /**
     * Membaca file lalu menyiapkan data preview beserta hasil validasi.
     */
    public static function buildPreview(string $filePath, string $extension, string $originalName): array
    {
        $extension = strtolower($extension);
        if (!self::validateFileExtension($extension)) {
            throw new RuntimeException('Format file harus .xlsx, .docx, atau .pdf.');
        }

        $rawRows = self::parseFile($filePath, $extension);
        $analysis = self::validateRows($rawRows);

        if (empty($analysis['rows'])) {
            throw new RuntimeException('File tidak berisi data siswa yang dapat dibaca.');
        }

        return [
            'token'      => (string) Str::uuid(),
            'file_name'  => $originalName,
            'file_type'  => $extension,
            'rows'       => $analysis['rows'],
            'summary'    => $analysis['summary'],
        ];
    }

    public static function parseFile(string $filePath, string $extension): array
    {
        return match (strtolower($extension)) {
            'xlsx'  => self::parseXlsx($filePath),
            'docx'  => self::parseDocx($filePath),
            'pdf'   => self::parsePdf($filePath),
            default => throw new RuntimeException('Format file harus .xlsx, .docx, atau .pdf.'),
        };
    }

    private static function parseXlsx(string $filePath): array
    {
        try {
            $spreadsheet = IOFactory::load($filePath);
        } catch (Throwable $e) {
            throw new RuntimeException('File Excel tidak dapat dibaca. Pastikan file .xlsx valid dan tidak korup.');
        }

        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = max(1, $sheet->getHighestDataRow());
        $highestColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        $matrix = [];
        $headerRow = null;
        $headerMap = null;
        $firstRowCells = [];

        for ($rowNumber = 1; $rowNumber <= $highestRow; $rowNumber++) {
            $cells = [];
            for ($column = 1; $column <= $highestColumn; $column++) {
                $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($column) . $rowNumber);
                $value = $cell->getValue();

                if ($value instanceof \DateTimeInterface) {
                    $value = $value->format('Y-m-d');
                } elseif (is_numeric($value) && ExcelDate::isDateTime($cell)) {
                    try {
                        $value = ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
                    } catch (Throwable) {
                        $value = (string) $value;
                    }
                } elseif (is_bool($value)) {
                    $value = $value ? '1' : '0';
                } elseif ($value !== null) {
                    $value = (string) $value;
                } else {
                    $value = '';
                }

                $cells[] = trim($value);
            }

            if (empty($firstRowCells) && implode('', $cells) !== '') {
                $firstRowCells = $cells;
            }

            $candidateMap = self::headerMapFromValues($cells);
            if ($headerRow === null && count($candidateMap) === count(self::HEADERS)) {
                $headerRow = $rowNumber;
                $headerMap = $candidateMap;
            }

            $matrix[] = ['row' => $rowNumber, 'cells' => $cells];
        }

        if ($headerRow === null || $headerMap === null) {
            throw new RuntimeException(self::missingHeaderMessage($firstRowCells));
        }

        $rows = [];
        foreach ($matrix as $item) {
            if ($item['row'] <= $headerRow) {
                continue;
            }

            $row = ['row' => $item['row']];
            foreach (self::HEADERS as $key => $label) {
                $row[$key] = $item['cells'][$headerMap[$key]] ?? '';
            }
            $rows[] = $row;
        }

        return self::trimTrailingEmptyRows($rows);
    }

    private static function parseDocx(string $filePath): array
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new RuntimeException('Ekstensi ZipArchive PHP tidak aktif di server.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('File Word tidak dapat dibuka. Pastikan file .docx valid dan tidak korup.');
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if (!$xml) {
            throw new RuntimeException('Struktur file Word tidak dikenali. Pastikan file menggunakan format .docx.');
        }

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml);
        libxml_clear_errors();

        if (!$loaded) {
            throw new RuntimeException('Isi file Word tidak dapat dibaca.');
        }

        $namespace = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
        $firstRowCells = [];

        foreach ($dom->getElementsByTagNameNS($namespace, 'tbl') as $table) {
            $matrix = [];
            $rowNumber = 0;

            foreach ($table->childNodes as $tr) {
                if (!($tr instanceof \DOMElement) || $tr->localName !== 'tr') {
                    continue;
                }

                $rowNumber++;
                $cells = [];
                foreach ($tr->childNodes as $tc) {
                    if ($tc instanceof \DOMElement && $tc->localName === 'tc') {
                        $cells[] = self::normalizeCellText($tc->textContent);
                    }
                }

                if (empty($firstRowCells) && implode('', $cells) !== '') {
                    $firstRowCells = $cells;
                }

                $matrix[] = ['row' => $rowNumber, 'cells' => $cells];
            }

            $rows = self::rowsFromMatrix($matrix);
            if ($rows !== null) {
                return self::trimTrailingEmptyRows($rows);
            }
        }

        // Fallback untuk dokumen Word tanpa tabel (format baris dipisah |, ;, tab, atau spasi ganda).
        $lines = [];
        foreach ($dom->getElementsByTagNameNS($namespace, 'p') as $paragraph) {
            $line = self::normalizeCellText($paragraph->textContent);
            if ($line !== '') {
                $lines[] = $line;
            }
        }

        $rows = self::parseDelimitedLines($lines);
        if ($rows !== null) {
            return self::trimTrailingEmptyRows($rows);
        }

        throw new RuntimeException(self::missingHeaderMessage($firstRowCells));
    }

    private static function parsePdf(string $filePath): array
    {
        try {
            $parser = new PdfParser();
            $pdf = $parser->parseFile($filePath);
        } catch (Throwable $e) {
            throw new RuntimeException('File PDF tidak dapat dibaca. Pastikan file PDF valid dan memiliki teks yang bisa diekstrak.');
        }

        $lines = [];
        foreach ($pdf->getPages() as $page) {
            $text = html_entity_decode((string) $page->getText(), ENT_QUOTES, 'UTF-8');
            $text = str_replace(["\r\n", "\r"], "\n", $text);
            foreach (preg_split('/\n/u', $text) as $line) {
                $line = self::normalizeCellText($line);
                if ($line !== '') {
                    $lines[] = $line;
                }
            }
        }

        $headerIndex = null;
        foreach ($lines as $index => $line) {
            if (self::lineContainsAllHeaders($line)) {
                $headerIndex = $index;
                break;
            }
        }

        if ($headerIndex === null) {
            throw new RuntimeException(self::missingHeaderMessage($lines[0] ?? ''));
        }

        $rows = [];
        for ($index = $headerIndex + 1; $index < count($lines); $index++) {
            $line = trim($lines[$index]);
            if ($line === '' || self::isPdfFooterOrPageNumber($line) || self::lineContainsAllHeaders($line)) {
                continue;
            }

            $parsed = self::parsePdfDataLine($line);

            if ($parsed === null) {
                $rows[] = [
                    'row'           => $index + 1,
                    'name'          => '',
                    'nis'           => '',
                    'jenjang'       => '',
                    'kelas'         => '',
                    'tempat_lahir'  => '',
                    'tanggal_lahir' => '',
                    'jenis_kelamin' => '',
                    '_parse_error'  => 'Format baris PDF tidak sesuai template: "' . Str::limit($line, 80) . '".',
                ];
                continue;
            }

            $parsed['row'] = $index + 1;
            $rows[] = $parsed;
        }

        return self::trimTrailingEmptyRows($rows);
    }

    private static function parsePdfDataLine(string $line): ?array
    {
        foreach (['|', ';', "\t"] as $delimiter) {
            if (str_contains($line, $delimiter)) {
                $parts = array_map('trim', explode($delimiter, $line));
                if (count(array_filter($parts, fn ($v) => $v !== '')) === 0) {
                    return null;
                }
                if (count($parts) < count(self::HEADERS)) {
                    $parts = array_pad($parts, count(self::HEADERS), '');
                }

                return self::mapRowValues($parts);
            }
        }

        $pattern = '/^(?<name>.+?)\s+(?<nis>\S+)\s+(?<jenjang>MTs|MA)\s+(?<kelas>(?:Kelas\s*)?(?:7|8|9|10|11|12))(?:\s+(?<rest>.*))?$/iu';
        if (!preg_match($pattern, $line, $matches)) {
            return null;
        }

        $rest = trim((string) ($matches['rest'] ?? ''));
        $tanggal = '';
        $jenisKelamin = '';

        if ($rest !== '') {
            if (preg_match('/(?:^|\s)(Laki-laki|Perempuan|L|P)$/iu', $rest, $jkMatch)) {
                $jenisKelamin = $jkMatch[1];
                $rest = trim(substr($rest, 0, -strlen($jkMatch[0])));
            }

            if ($rest !== '' && preg_match('/(?:^|\s)((?:19|20)\d{2}-\d{1,2}-\d{1,2}|\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4})$/', $rest, $dateMatch)) {
                $tanggal = $dateMatch[1];
                $rest = trim(substr($rest, 0, -strlen($dateMatch[0])));
            }
        }

        return [
            'name'          => trim($matches['name']),
            'nis'           => trim($matches['nis']),
            'jenjang'       => trim($matches['jenjang']),
            'kelas'         => trim($matches['kelas']),
            'tempat_lahir'  => trim($rest),
            'tanggal_lahir' => trim($tanggal),
            'jenis_kelamin' => trim($jenisKelamin),
        ];
    }

    private static function parseDelimitedLines(array $lines): ?array
    {
        $delimiters = ["\t", '|', ';'];
        $headerIndex = null;
        $headerMap = null;
        $usedDelimiter = null;

        foreach ($lines as $index => $line) {
            foreach ($delimiters as $delimiter) {
                if (!str_contains($line, $delimiter)) {
                    continue;
                }

                $parts = array_map('trim', explode($delimiter, $line));
                $map = self::headerMapFromValues($parts);
                if (count($map) === count(self::HEADERS)) {
                    $headerIndex = $index;
                    $headerMap = $map;
                    $usedDelimiter = $delimiter;
                    break 2;
                }
            }

            $parts = preg_split('/\s{2,}/u', $line);
            if (is_array($parts) && count($parts) > 1) {
                $parts = array_map('trim', $parts);
                $map = self::headerMapFromValues($parts);
                if (count($map) === count(self::HEADERS)) {
                    $headerIndex = $index;
                    $headerMap = $map;
                    $usedDelimiter = null;
                    break;
                }
            }
        }

        if ($headerIndex === null || $headerMap === null) {
            return null;
        }

        $rows = [];
        for ($index = $headerIndex + 1; $index < count($lines); $index++) {
            $line = trim($lines[$index]);
            if ($line === '') {
                continue;
            }

            if ($usedDelimiter !== null) {
                $parts = array_map('trim', explode($usedDelimiter, $line));
            } else {
                $parts = preg_split('/\s{2,}/u', $line);
                $parts = is_array($parts) ? array_map('trim', $parts) : [$line];
            }

            if (count($parts) < count(self::HEADERS)) {
                $parts = array_pad($parts, count(self::HEADERS), '');
            }

            $row = ['row' => $index + 1];
            foreach (self::HEADERS as $key => $label) {
                $row[$key] = $parts[$headerMap[$key]] ?? '';
            }
            $rows[] = $row;
        }

        return $rows;
    }

    private static function mapRowValues(array $values): array
    {
        $row = [];
        $index = 0;
        foreach (self::HEADERS as $key => $label) {
            $row[$key] = trim((string) ($values[$index] ?? ''));
            $index++;
        }

        return $row;
    }

    private static function rowsFromMatrix(array $matrix): ?array
    {
        $headerIndex = null;
        $headerMap = null;

        foreach ($matrix as $index => $item) {
            $map = self::headerMapFromValues($item['cells']);
            if (count($map) === count(self::HEADERS)) {
                $headerIndex = $index;
                $headerMap = $map;
                break;
            }
        }

        if ($headerIndex === null || $headerMap === null) {
            return null;
        }

        $rows = [];
        for ($index = $headerIndex + 1; $index < count($matrix); $index++) {
            $item = $matrix[$index];
            $row = ['row' => $item['row']];
            foreach (self::HEADERS as $key => $label) {
                $row[$key] = $item['cells'][$headerMap[$key]] ?? '';
            }
            $rows[] = $row;
        }

        return $rows;
    }

    private static function headerMapFromValues(array $values): array
    {
        $map = [];

        foreach ($values as $index => $value) {
            $token = self::normalizeHeaderToken((string) $value);
            if ($token === '') {
                continue;
            }

            foreach (self::HEADER_ALIASES as $key => $aliases) {
                if (!isset($map[$key]) && in_array($token, $aliases, true)) {
                    $map[$key] = $index;
                }
            }
        }

        return $map;
    }

    private static function normalizeHeaderToken(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        $value = preg_replace('/[^a-z0-9]+/u', ' ', $value) ?? '';

        return trim(preg_replace('/\s+/', ' ', $value) ?? '');
    }

    private static function normalizeCellText(?string $value): string
    {
        $value = html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8');
        $value = str_replace(["\xC2\xA0", "\r", "\n", "\t"], ' ', $value);

        return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    }

    private static function lineContainsAllHeaders(string $line): bool
    {
        $normalized = ' ' . self::normalizeHeaderToken($line) . ' ';
        $found = 0;

        foreach (self::HEADER_ALIASES as $aliases) {
            foreach ($aliases as $alias) {
                if (str_contains($normalized, ' ' . $alias . ' ')) {
                    $found++;
                    break;
                }
            }
        }

        return $found === count(self::HEADER_ALIASES);
    }

    private static function isPdfFooterOrPageNumber(string $line): bool
    {
        return (bool) preg_match('/^(?:halaman\s*)?\d+(?:\s*(?:\/|dari)\s*\d+)?$/iu', $line)
            || (bool) preg_match('/^[-–—\s]*\d+[-–—\s]*$/u', $line)
            || (bool) preg_match('/^(?:halaman|page)\s+\d+/iu', $line);
    }

    private static function missingHeaderMessage(array $cells): string
    {
        $map = self::headerMapFromValues($cells);
        $missing = [];
        foreach (self::HEADERS as $key => $label) {
            if (!isset($map[$key])) {
                $missing[] = $label;
            }
        }

        return 'Format file tidak sesuai template. Kolom tidak ditemukan: ' . implode(', ', $missing) . '.';
    }

    private static function trimTrailingEmptyRows(array $rows): array
    {
        while (!empty($rows)) {
            $last = end($rows);
            $hasValue = false;
            foreach (self::HEADERS as $key => $label) {
                if (trim((string) ($last[$key] ?? '')) !== '') {
                    $hasValue = true;
                    break;
                }
            }
            if ($hasValue || !empty($last['_parse_error'])) {
                break;
            }
            array_pop($rows);
        }

        return $rows;
    }

    /**
     * Validasi seluruh baris: data kosong, format salah, dan NIS duplikat.
     */
    public static function validateRows(array $rawRows): array
    {
        $results = [];
        $seenNis = [];
        $dbNisCache = [];
        $summary = [
            'total'     => 0,
            'valid'     => 0,
            'invalid'   => 0,
            'duplicate' => 0,
        ];

        foreach ($rawRows as $index => $raw) {
            $rowNumber = (int) ($raw['row'] ?? ($index + 2));
            $errors = [];

            $rawName = trim((string) ($raw['name'] ?? ''));
            $rawNis = trim((string) ($raw['nis'] ?? ''));
            $rawJenjang = trim((string) ($raw['jenjang'] ?? ''));
            $rawKelas = trim((string) ($raw['kelas'] ?? ''));
            $rawTempat = trim((string) ($raw['tempat_lahir'] ?? ''));
            $rawTanggal = trim((string) ($raw['tanggal_lahir'] ?? ''));
            $rawGender = trim((string) ($raw['jenis_kelamin'] ?? ''));

            $parseError = trim((string) ($raw['_parse_error'] ?? ''));
            if ($parseError !== '') {
                $errors[] = $parseError;
            }

            $allEmpty = $rawName === '' && $rawNis === '' && $rawJenjang === ''
                && $rawKelas === '' && $rawTempat === '' && $rawTanggal === ''
                && $rawGender === '' && $parseError === '';

            $name = $rawName;
            $nis = $rawNis;
            $jenjang = $rawJenjang;
            $kelas = $rawKelas;
            $tempat = $rawTempat;
            $tanggal = $rawTanggal;
            $gender = $rawGender;

            if ($allEmpty) {
                $errors[] = 'Data kosong pada baris ini.';
            } else {
                if ($rawName === '') {
                    $errors[] = 'Nama Lengkap wajib diisi.';
                } elseif (mb_strlen($rawName, 'UTF-8') > 255) {
                    $errors[] = 'Nama Lengkap maksimal 255 karakter.';
                }

                if ($rawNis === '') {
                    $errors[] = 'NIS wajib diisi.';
                } else {
                    if (mb_strlen($rawNis, 'UTF-8') > 20) {
                        $errors[] = 'NIS maksimal 20 karakter.';
                    }
                    if (!preg_match('/^[A-Za-z0-9._\/-]+$/', $rawNis)) {
                        $errors[] = 'Format NIS tidak valid (hanya huruf, angka, titik, garis miring, garis bawah, atau tanda hubung).';
                    }

                    $nisKey = mb_strtolower($rawNis, 'UTF-8');
                    if (isset($seenNis[$nisKey])) {
                        $errors[] = "NIS duplikat dengan baris {$seenNis[$nisKey]}.";
                        $summary['duplicate']++;
                    } else {
                        $seenNis[$nisKey] = $rowNumber;
                    }

                    if (!array_key_exists($nisKey, $dbNisCache)) {
                        $dbNisCache[$nisKey] = User::whereRaw('LOWER(nis) = ?', [$nisKey])->exists();
                    }
                    if ($dbNisCache[$nisKey]) {
                        $errors[] = 'NIS sudah terdaftar di sistem.';
                        $summary['duplicate']++;
                    }
                }

                $normalizedJenjang = self::normalizeJenjang($rawJenjang);
                if ($rawJenjang === '') {
                    $errors[] = 'Jenjang wajib diisi.';
                    $jenjang = '';
                } elseif ($normalizedJenjang === null) {
                    $errors[] = 'Format Jenjang tidak valid (gunakan MTs atau MA).';
                    $jenjang = $rawJenjang;
                } else {
                    $jenjang = $normalizedJenjang;
                }

                $normalizedKelas = Exam::normalizeClassName($rawKelas);
                if ($rawKelas === '') {
                    $errors[] = 'Kelas wajib diisi.';
                    $kelas = '';
                } elseif ($normalizedKelas === null || !in_array($normalizedKelas, Exam::getAllClasses(), true)) {
                    $errors[] = 'Format Kelas tidak valid (gunakan Kelas 7 sampai Kelas 12).';
                    $kelas = $rawKelas;
                } else {
                    $kelas = $normalizedKelas;
                    if ($normalizedJenjang !== null && !in_array($normalizedKelas, Exam::getClassesByJenjang($normalizedJenjang), true)) {
                        $errors[] = "Kelas {$normalizedKelas} tidak sesuai dengan jenjang {$normalizedJenjang}.";
                    }
                }

                if (mb_strlen($rawTempat, 'UTF-8') > 100) {
                    $errors[] = 'Tempat Lahir maksimal 100 karakter.';
                }
                $tempat = $rawTempat;

                if ($rawTanggal === '') {
                    $tanggal = null;
                } else {
                    $normalizedTanggal = self::normalizeDate($rawTanggal);
                    if ($normalizedTanggal === null) {
                        $errors[] = 'Format Tanggal Lahir tidak valid (gunakan YYYY-MM-DD).';
                        $tanggal = $rawTanggal;
                    } else {
                        $tanggal = $normalizedTanggal;
                    }
                }

                if ($rawGender === '') {
                    $gender = null;
                } else {
                    $normalizedGender = self::normalizeGender($rawGender);
                    if ($normalizedGender === null) {
                        $errors[] = 'Format Jenis Kelamin tidak valid (gunakan Laki-laki atau Perempuan).';
                        $gender = $rawGender;
                    } else {
                        $gender = $normalizedGender;
                    }
                }
            }

            $isValid = empty($errors);
            $summary['total']++;
            if ($isValid) {
                $summary['valid']++;
            } else {
                $summary['invalid']++;
            }

            $results[] = [
                'row'            => $rowNumber,
                'name'           => $name,
                'nis'            => $nis,
                'jenjang'        => $jenjang,
                'kelas'          => $kelas,
                'tempat_lahir'   => $tempat,
                'tanggal_lahir'  => $tanggal ?? '',
                'jenis_kelamin'  => $gender ?? '',
                'errors'         => $errors,
                'is_valid'       => $isValid,
                '_raw'           => [
                    'row'            => $rowNumber,
                    'name'           => $rawName,
                    'nis'            => $rawNis,
                    'jenjang'        => $rawJenjang,
                    'kelas'          => $rawKelas,
                    'tempat_lahir'   => $rawTempat,
                    'tanggal_lahir'  => $rawTanggal,
                    'jenis_kelamin'  => $rawGender,
                    '_parse_error'   => $parseError,
                ],
            ];
        }

        return [
            'rows'    => $results,
            'summary' => $summary,
        ];
    }

    /**
     * Impor seluruh baris valid dari preview. Identitas siswa menggunakan NIS.
     */
    public static function importPreview(array $previewRows): array
    {
        $rawRows = [];
        foreach ($previewRows as $row) {
            $rawRows[] = $row['_raw'] ?? [
                'row'            => $row['row'] ?? null,
                'name'           => $row['name'] ?? '',
                'nis'            => $row['nis'] ?? '',
                'jenjang'        => $row['jenjang'] ?? '',
                'kelas'          => $row['kelas'] ?? '',
                'tempat_lahir'   => $row['tempat_lahir'] ?? '',
                'tanggal_lahir'  => $row['tanggal_lahir'] ?? '',
                'jenis_kelamin'  => $row['jenis_kelamin'] ?? '',
            ];
        }

        $analysis = self::validateRows($rawRows);
        $imported = [];
        $skipped = [];

        foreach ($analysis['rows'] as $row) {
            if (!$row['is_valid']) {
                $skipped[] = [
                    'row'    => $row['row'],
                    'name'   => $row['name'],
                    'nis'    => $row['nis'],
                    'errors' => $row['errors'],
                ];
                continue;
            }

            try {
                $username = self::generateUniqueUsername($row['nis'] !== '' ? $row['nis'] : $row['name']);
                $email = self::generateUniqueEmail($username);
                $plainPassword = self::DEFAULT_PASSWORD;

                $user = User::create([
                    'name'           => $row['name'],
                    'username'       => $username,
                    'role'           => 'siswa',
                    'nis'            => $row['nis'],
                    'jenjang'        => $row['jenjang'],
                    'kelas'          => $row['kelas'],
                    'tempat_lahir'   => $row['tempat_lahir'] !== '' ? $row['tempat_lahir'] : null,
                    'tanggal_lahir'  => $row['tanggal_lahir'] !== '' ? $row['tanggal_lahir'] : null,
                    'jenis_kelamin'  => $row['jenis_kelamin'] !== '' ? $row['jenis_kelamin'] : null,
                    'email'          => $email,
                    'password'       => Hash::make($plainPassword),
                    'plain_password' => $plainPassword,
                ]);

                $imported[] = [
                    'id'   => $user->id,
                    'name' => $user->name,
                    'nis'  => $user->nis,
                ];
            } catch (Throwable $e) {
                $skipped[] = [
                    'row'    => $row['row'],
                    'name'   => $row['name'],
                    'nis'    => $row['nis'],
                    'errors' => ['Gagal menyimpan data: ' . $e->getMessage()],
                ];
            }
        }

        return [
            'imported' => $imported,
            'skipped'  => $skipped,
        ];
    }

    private static function normalizeJenjang(string $value): ?string
    {
        $normalized = mb_strtolower(trim($value), 'UTF-8');
        $normalized = preg_replace('/\s+/', ' ', $normalized) ?? '';

        if (in_array($normalized, ['mts', 'madrasah tsanawiyah', 'tsanawiyah'], true)) {
            return 'MTs';
        }
        if (in_array($normalized, ['ma', 'madrasah aliyah', 'aliyah'], true)) {
            return 'MA';
        }

        return null;
    }

    private static function normalizeGender(string $value): ?string
    {
        $normalized = mb_strtolower(trim($value), 'UTF-8');
        $normalized = preg_replace('/\s+/', ' ', $normalized) ?? '';

        if (in_array($normalized, ['l', 'laki-laki', 'laki laki', 'pria', 'male'], true)) {
            return 'Laki-laki';
        }
        if (in_array($normalized, ['p', 'perempuan', 'wanita', 'female'], true)) {
            return 'Perempuan';
        }

        return null;
    }

    private static function normalizeDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{1,2}-\d{1,2}$/', $value)) {
            [$year, $month, $day] = array_map('intval', explode('-', $value));
            if (checkdate($month, $day, $year) && $year >= 1900 && $year <= (int) date('Y')) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
            return null;
        }

        $formats = ['d/m/Y', 'd-m-Y', 'd.m.Y', 'Y/m/d'];
        foreach ($formats as $format) {
            $date = \DateTimeImmutable::createFromFormat('!' . $format, $value);
            $lastErrors = \DateTimeImmutable::getLastErrors();
            if ($date !== false && ($lastErrors === false || ($lastErrors['warning_count'] === 0 && $lastErrors['error_count'] === 0))) {
                $year = (int) $date->format('Y');
                if ($year >= 1900 && $year <= (int) date('Y')) {
                    return $date->format('Y-m-d');
                }
            }
        }

        return null;
    }

    private static function generateUniqueUsername(string $baseSource): string
    {
        $clean = trim($baseSource);
        $base = $clean !== '' ? Str::limit(preg_replace('/\s+/', '-', $clean), 45, '') : 'siswa';
        if (strlen($base) < 3) {
            $base = 'siswa-' . Str::slug($clean ?: Str::random(4));
        }

        $candidate = $base;
        $counter = 1;
        while (User::where('username', $candidate)->exists()) {
            $candidate = $base . '-' . $counter;
            $counter++;
        }

        return $candidate;
    }

    private static function generateUniqueEmail(string $username): string
    {
        $slug = Str::slug($username) ?: 'siswa';
        $candidate = "{$slug}@mic-samarinda.test";
        $counter = 1;
        while (User::where('email', $candidate)->exists()) {
            $candidate = "{$slug}-{$counter}@mic-samarinda.test";
            $counter++;
        }

        return $candidate;
    }

    public static function generateXlsxTemplate(): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Siswa');

        $headers = array_values(self::HEADERS);
        $widths = [28, 16, 12, 14, 22, 16, 18];

        foreach ($headers as $index => $header) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue($column . '1', $header);
            $sheet->getColumnDimension($column)->setWidth($widths[$index]);
        }

        $sheet->getStyle('A1:G1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '174D3A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => [
                'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'C6A45B']],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $rowIndex = 2;
        foreach (self::sampleRows() as $sample) {
            foreach ($sample as $colIndex => $value) {
                $column = Coordinate::stringFromColumnIndex($colIndex + 1);
                $sheet->setCellValueExplicit($column . $rowIndex, $value, DataType::TYPE_STRING);
            }
            if ($rowIndex % 2 === 1) {
                $sheet->getStyle('A' . $rowIndex . ':G' . $rowIndex)->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F7F5ED']],
                ]);
            }
            $sheet->getStyle('A' . $rowIndex . ':G' . $rowIndex)->applyFromArray([
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DCE8DF']],
                ],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $rowIndex++;
        }

        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:G1');

        $tempPath = tempnam(sys_get_temp_dir(), 'mic_siswa_xlsx_');
        if ($tempPath === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk template XLSX.');
        }

        try {
            (new Xlsx($spreadsheet))->save($tempPath);
            $binary = file_get_contents($tempPath);
        } finally {
            @unlink($tempPath);
        }

        if ($binary === false) {
            throw new RuntimeException('Gagal membaca hasil template XLSX.');
        }

        return $binary;
    }

    public static function generateDocxTemplate(): string
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new RuntimeException('Ekstensi ZipArchive PHP tidak aktif di server.');
        }

        $headers = array_values(self::HEADERS);
        $widths = [2300, 1400, 1100, 1400, 2200, 1700, 1800];

        $gridXml = '';
        foreach ($widths as $width) {
            $gridXml .= '<w:gridCol w:w="' . $width . '"/>';
        }

        $headerCellsXml = '';
        foreach ($headers as $index => $header) {
            $headerCellsXml .= self::docxCellXml($header, $widths[$index], true, '174D3A', 'FFFFFF');
        }

        $rowsXml = '<w:tr><w:trPr><w:tblHeader/></w:trPr>' . $headerCellsXml . '</w:tr>';

        foreach (self::sampleRows() as $rowIndex => $sample) {
            $shade = $rowIndex % 2 === 1 ? 'F7F5ED' : null;
            $cellsXml = '';
            foreach ($sample as $colIndex => $value) {
                $cellsXml .= self::docxCellXml($value, $widths[$colIndex], false, $shade, '27352F');
            }
            $rowsXml .= '<w:tr>' . $cellsXml . '</w:tr>';
        }

        $title = self::docxParagraphXml(
            'TEMPLATE IMPOR DATA SISWA — MICXAM MIC EXAMINATION SYSTEM',
            true,
            28,
            '174D3A',
            120
        );
        $subtitle = self::docxParagraphXml(
            'Isi setiap kolom sesuai data siswa. Hapus baris contoh sebelum mengunggah file.',
            false,
            20,
            '475569',
            60
        );
        $hint = self::docxParagraphXml(
            'Format: Jenjang MTs/MA • Kelas 7–12 sesuai jenjang • Tanggal Lahir YYYY-MM-DD • Jenis Kelamin Laki-laki/Perempuan',
            false,
            18,
            '475569',
            160
        );

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>' . $title . $subtitle . $hint
            . '<w:tbl>'
            . '<w:tblPr>'
            . '<w:tblW w:w="0" w:type="auto"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="single" w:sz="4" w:space="0" w:color="C6A45B"/>'
            . '<w:left w:val="single" w:sz="4" w:space="0" w:color="C6A45B"/>'
            . '<w:bottom w:val="single" w:sz="4" w:space="0" w:color="C6A45B"/>'
            . '<w:right w:val="single" w:sz="4" w:space="0" w:color="C6A45B"/>'
            . '<w:insideH w:val="single" w:sz="4" w:space="0" w:color="DCE8DF"/>'
            . '<w:insideV w:val="single" w:sz="4" w:space="0" w:color="DCE8DF"/>'
            . '</w:tblBorders>'
            . '<w:tblCellMar>'
            . '<w:top w:w="80" w:type="dxa"/><w:left w:w="100" w:type="dxa"/>'
            . '<w:bottom w:w="80" w:type="dxa"/><w:right w:w="100" w:type="dxa"/>'
            . '</w:tblCellMar>'
            . '</w:tblPr>'
            . '<w:tblGrid>' . $gridXml . '</w:tblGrid>'
            . $rowsXml
            . '</w:tbl>'
            . '<w:sectPr><w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/>'
            . '<w:pgMar w:top="1000" w:right="1000" w:bottom="1000" w:left="1000"/></w:sectPr>'
            . '</w:body></w:document>';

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

        $tempPath = tempnam(sys_get_temp_dir(), 'mic_siswa_docx_');
        if ($tempPath === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk template DOCX.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($tempPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('Gagal mengemas file template DOCX.');
        }

        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $relsXml);
        $zip->addFromString('word/document.xml', $documentXml);
        $zip->close();

        $binary = file_get_contents($tempPath);
        @unlink($tempPath);

        if ($binary === false) {
            throw new RuntimeException('Gagal membaca hasil template DOCX.');
        }

        return $binary;
    }

    private static function docxParagraphXml(string $text, bool $bold, int $size, string $color, int $spaceAfter): string
    {
        $escaped = htmlspecialchars($text, ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $boldXml = $bold ? '<w:b/>' : '';

        return '<w:p><w:pPr><w:spacing w:before="0" w:after="' . $spaceAfter . '"/></w:pPr>'
            . '<w:r><w:rPr>' . $boldXml . '<w:color w:val="' . $color . '"/>'
            . '<w:sz w:val="' . $size . '"/><w:szCs w:val="' . $size . '"/></w:rPr>'
            . '<w:t xml:space="preserve">' . $escaped . '</w:t></w:r></w:p>';
    }

    private static function docxCellXml(string $text, int $width, bool $bold, ?string $shade, string $color): string
    {
        $escaped = htmlspecialchars($text, ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $boldXml = $bold ? '<w:b/>' : '';
        $shadeXml = $shade ? '<w:shd w:val="clear" w:color="auto" w:fill="' . $shade . '"/>' : '';

        return '<w:tc><w:tcPr><w:tcW w:w="' . $width . '" w:type="dxa"/>' . $shadeXml . '</w:tcPr>'
            . '<w:p><w:pPr><w:spacing w:before="0" w:after="0"/></w:pPr>'
            . '<w:r><w:rPr>' . $boldXml . '<w:color w:val="' . $color . '"/>'
            . '<w:sz w:val="18"/><w:szCs w:val="18"/></w:rPr>'
            . '<w:t xml:space="preserve">' . $escaped . '</w:t></w:r></w:p></w:tc>';
    }

    public static function generatePdfTemplate(): string
    {
        $headers = array_values(self::HEADERS);
        $headerHtml = '';
        foreach ($headers as $header) {
            $headerHtml .= '<th>' . htmlspecialchars($header, ENT_QUOTES, 'UTF-8') . '</th>';
        }

        $rowsHtml = '';
        foreach (self::sampleRows() as $sample) {
            $rowsHtml .= '<tr>';
            foreach ($sample as $value) {
                $rowsHtml .= '<td>' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '</td>';
            }
            $rowsHtml .= '</tr>';
        }

        $html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>'
            . '@page { margin: 28px 30px; }'
            . 'body { font-family: DejaVu Sans, sans-serif; color: #27352F; font-size: 10px; }'
            . '.eyebrow { color: #174D3A; font-size: 8px; font-weight: bold; letter-spacing: 1.2px; text-transform: uppercase; margin-bottom: 4px; }'
            . 'h1 { color: #174D3A; font-size: 19px; margin: 0 0 6px; }'
            . '.note { color: #475569; font-size: 9px; line-height: 1.5; margin: 0 0 14px; }'
            . 'table { width: 100%; border-collapse: collapse; }'
            . 'th { background: #174D3A; color: #FFFFFF; border: 1px solid #174D3A; padding: 7px 7px; text-align: left; font-size: 9px; }'
            . 'td { border: 1px solid #DCE8DF; padding: 7px 7px; font-size: 9px; }'
            . 'tr:nth-child(even) td { background: #F7F5ED; }'
            . '</style></head><body>'
            . '<div class="eyebrow">MICXAM MIC Examination System</div>'
            . '<h1>Template Impor Data Siswa</h1>'
            . '<p class="note">Isi data sesuai kolom di bawah. Hapus baris contoh sebelum mengunggah file. '
            . 'Jenjang: MTs/MA, Kelas: Kelas 7–12, Tanggal Lahir: YYYY-MM-DD, Jenis Kelamin: Laki-laki/Perempuan.</p>'
            . '<table><thead><tr>' . $headerHtml . '</tr></thead><tbody>' . $rowsHtml . '</tbody></table>'
            . '</body></html>';

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }

    public static function templateResponseData(string $format): array
    {
        $format = strtolower($format);

        return match ($format) {
            'xlsx' => [
                'binary'   => self::generateXlsxTemplate(),
                'mime'     => self::XLSX_MIME,
                'filename' => 'template_impor_siswa_micxam.xlsx',
            ],
            'docx' => [
                'binary'   => self::generateDocxTemplate(),
                'mime'     => self::DOCX_MIME,
                'filename' => 'template_impor_siswa_micxam.docx',
            ],
            'pdf' => [
                'binary'   => self::generatePdfTemplate(),
                'mime'     => self::PDF_MIME,
                'filename' => 'template_impor_siswa_micxam.pdf',
            ],
            default => throw new RuntimeException('Format template tidak didukung.'),
        };
    }
}
