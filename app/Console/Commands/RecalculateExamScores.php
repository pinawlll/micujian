<?php

namespace App\Console\Commands;

use App\Models\ExamAttempt;
use Illuminate\Console\Command;

class RecalculateExamScores extends Command
{
    /**
     * Nama dan opsi perintah.
     *
     * Secara default perintah berjalan dalam mode DRY-RUN (tidak menulis apa pun).
     * Gunakan --apply untuk menyimpan hasil rekalkulasi ke database.
     */
    protected $signature = 'mic:recalculate-scores
        {--exam= : ID ujian tertentu yang akan direkalkulasi (kosongkan untuk semua ujian)}
        {--apply : Tulis hasil rekalkulasi ke database (default hanya simulasi/dry-run)}';

    protected $description = 'Rekalkulasi aman nilai akhir dan status review esai seluruh attempt berdasarkan bobot per soal.';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $examId = $this->option('exam');

        $query = ExamAttempt::query()
            ->with(['exam.questions', 'answers'])
            ->orderBy('id');

        if ($examId !== null && $examId !== '') {
            $query->where('exam_id', (int) $examId);
        }

        $attempts = $query->get();

        if ($attempts->isEmpty()) {
            $this->warn('Tidak ada attempt yang ditemukan.');
            return self::SUCCESS;
        }

        $this->info(($apply ? 'MODE APPLY' : 'MODE DRY-RUN') . ' — ' . $attempts->count() . ' attempt akan diproses.');
        if (!$apply) {
            $this->line('Tambahkan --apply untuk menyimpan perubahan ke database.');
        }

        $changed = 0;
        $rows = [];

        foreach ($attempts as $attempt) {
            $before = [
                'score'               => $attempt->score,
                'mcq_score'           => $attempt->mcq_score,
                'essay_score'         => $attempt->essay_score,
                'needs_manual_review' => (bool) ($attempt->needs_manual_review ?? false),
            ];

            $result = $attempt->recalculateScore($apply);

            $after = [
                'score'               => $result['score'],
                'mcq_score'           => $result['mcq_score'],
                'essay_score'         => $result['essay_score'],
                'needs_manual_review' => (bool) $result['needs_manual_review'],
            ];

            $isChanged = (string) $before['score'] !== (string) $after['score']
                || (int) $before['mcq_score'] !== (int) $after['mcq_score']
                || (int) $before['essay_score'] !== (int) $after['essay_score']
                || $before['needs_manual_review'] !== $after['needs_manual_review'];

            if ($isChanged) {
                $changed++;
                $rows[] = [
                    $attempt->id,
                    $attempt->exam_id,
                    $before['score'] ?? '-',
                    $after['score'],
                    $after['mcq_score'],
                    $after['essay_score'],
                    $after['needs_manual_review'] ? 'Ya' : 'Tidak',
                ];
            }
        }

        if (!empty($rows)) {
            $this->table(
                ['Attempt', 'Exam', 'Skor Lama', 'Skor Baru', 'PG (%)', 'Essay (%)', 'Perlu Review'],
                $rows
            );
        } else {
            $this->info('Semua nilai sudah sesuai; tidak ada perubahan.');
        }

        $this->info("Selesai. Attempt berubah: {$changed} dari {$attempts->count()}.");

        return self::SUCCESS;
    }
}
