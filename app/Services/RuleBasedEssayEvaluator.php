<?php

namespace App\Services;

class RuleBasedEssayEvaluator
{
    /**
     * Kamus sinonim bawaan untuk pencocokan kata kunci.
     *
     * @var array<int, array<int, string>>
     */
    private const DEFAULT_SYNONYMS = [
        ['hewan', 'binatang', 'satwa', 'fauna'],
        ['tumbuhan', 'tanaman', 'flora'],
        ['manusia', 'orang', 'individu'],
    ];

    /**
     * Kata umum Bahasa Indonesia yang diabaikan saat fallback ekstraksi kata kunci dari acuan jawaban.
     *
     * @var array<int, string>
     */
    private const STOPWORDS = [
        'adalah', 'agar', 'akan', 'atau', 'bagi', 'bahwa', 'bisa', 'bukan', 'dalam', 'dan',
        'dapat', 'dari', 'dengan', 'ini', 'itu', 'jadi', 'jika', 'juga', 'karena', 'kepada',
        'ketika', 'merupakan', 'oleh', 'pada', 'sangat', 'sebagai', 'seperti', 'serta',
        'suatu', 'terhadap', 'tidak', 'untuk', 'yaitu', 'yakni', 'yang',
    ];

    /**
     * Mem-parsing string kriteria kata kunci menjadi array kata kunci unik (lowercase).
     */
    public static function parseKeywords(?string ...$sources): array
    {
        $combined = [];
        foreach ($sources as $source) {
            if ($source !== null && trim($source) !== '') {
                $combined[] = trim($source);
            }
        }

        if (empty($combined)) {
            return [];
        }

        $raw = preg_split('/[,;\r\n|]+/', implode(',', $combined));
        $list = [];
        foreach ($raw as $item) {
            $clean = self::normalizeText($item);
            if ($clean !== '') {
                $list[] = $clean;
            }
        }

        return array_values(array_unique($list));
    }

    /**
     * Semi-Automated Essay Grading (Skor Rekomendasi Bulat: 0 / 75 / 100).
     *
     * - Skor 0   : Jawaban kosong atau tidak ada satu pun kata kunci yang cocok.
     * - Skor 75  : 1 kata kunci cocok, tetapi jawaban terlalu singkat (< 5 kata).
     * - Skor 100 : 1 kata kunci cocok dan dijelaskan dalam kalimat utuh (>= 5 kata).
     */
    public function evaluate(?string $studentAnswer, ?string $keyAnswer = '', ?string ...$keywordSources): array
    {
        $studentRaw = trim((string) $studentAnswer);
        $studentNormalized = self::normalizeText($studentRaw);
        $idealNormalized = self::normalizeText((string) $keyAnswer);
        $explicitKeywords = self::parseKeywords(...$keywordSources);

        if ($studentNormalized === '') {
            return [
                'score'            => 0,
                'earned_points'    => 0.0,
                'word_count'       => 0,
                'matched_keywords' => [],
                'all_keywords'     => $explicitKeywords,
                'needs_review'     => false,
                'reason'           => 'Siswa tidak mengisi jawaban. Skor otomatis: 0.',
            ];
        }

        $wordCount = self::countWords($studentRaw);

        $activeKeywords = !empty($explicitKeywords)
            ? $explicitKeywords
            : self::extractFallbackKeywords($idealNormalized);

        $matchedKeywords = [];
        foreach ($activeKeywords as $kw) {
            if ($this->matchesKeyword($studentNormalized, $kw)) {
                $matchedKeywords[] = $kw;
                // Hentikan pencarian setelah 1 kata kunci utama ditemukan agar tidak dijumlahkan berlipat.
                break;
            }
        }

        $isExactIdealMatch = ($idealNormalized !== '' && $studentNormalized === $idealNormalized);
        $hasMatchedConcept = !empty($matchedKeywords) || $isExactIdealMatch;

        if (!$hasMatchedConcept) {
            return [
                'score'            => 0,
                'earned_points'    => 0.0,
                'word_count'       => $wordCount,
                'matched_keywords' => [],
                'all_keywords'     => $explicitKeywords,
                'needs_review'     => true,
                'reason'           => 'Tidak ada kata kunci kriteria yang cocok dalam jawaban siswa. Skor otomatis: 0 (Perlu Dicek Guru).',
            ];
        }

        $matchedLabel = !empty($matchedKeywords) ? $matchedKeywords[0] : 'kunci jawaban ideal';

        if ($wordCount < 5) {
            return [
                'score'            => 75,
                'earned_points'    => 1.5,
                'word_count'       => $wordCount,
                'matched_keywords' => $matchedKeywords,
                'all_keywords'     => $explicitKeywords,
                'needs_review'     => true,
                'reason'           => "Kata kunci cocok ({$matchedLabel}), tetapi jawaban terlalu singkat ({$wordCount} kata, < 5 kata). Skor otomatis: 75 (Perlu Dicek Guru).",
            ];
        }

        return [
            'score'            => 100,
            'earned_points'    => 2.0,
            'word_count'       => $wordCount,
            'matched_keywords' => $matchedKeywords,
            'all_keywords'     => $explicitKeywords,
            'needs_review'     => false,
            'reason'           => "Sesuai konsep: kata kunci cocok ({$matchedLabel}) dan dijelaskan dalam kalimat utuh ({$wordCount} kata). Skor otomatis: 100.",
        ];
    }

    private function matchesKeyword(string $studentNormalized, string $keyword): bool
    {
        $candidates = [$keyword];
        foreach (self::DEFAULT_SYNONYMS as $group) {
            if (in_array($keyword, $group, true)) {
                $candidates = array_merge($candidates, $group);
            }
        }

        foreach (array_unique($candidates) as $candidate) {
            if ($candidate !== '' && mb_stripos($studentNormalized, $candidate) !== false) {
                return true;
            }
        }

        return false;
    }

    private static function extractFallbackKeywords(string $idealNormalized): array
    {
        if ($idealNormalized === '') {
            return [];
        }

        $tokens = preg_split('/[\s,.;:!?()\[\]"\']+/u', $idealNormalized, -1, PREG_SPLIT_NO_EMPTY);
        $keywords = [];
        foreach ($tokens as $token) {
            if (mb_strlen($token) >= 3 && !in_array($token, self::STOPWORDS, true)) {
                $keywords[] = $token;
            }
        }

        $keywords = array_values(array_unique($keywords));
        if (!empty($keywords)) {
            return $keywords;
        }

        return [$idealNormalized];
    }

    private static function normalizeText(string $text): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim(strip_tags($text)));

        return mb_strtolower((string) $collapsed);
    }

    private static function countWords(string $text): int
    {
        $cleanText = trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));
        if ($cleanText === '') {
            return 0;
        }

        $tokens = preg_split('/\s+/u', $cleanText, -1, PREG_SPLIT_NO_EMPTY);
        $words = array_filter($tokens, static function (string $token): bool {
            return preg_match('/[\p{L}\p{N}]/u', $token) === 1;
        });

        return count($words);
    }
}
