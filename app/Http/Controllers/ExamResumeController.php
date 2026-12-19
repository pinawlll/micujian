<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamResumeRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExamResumeController extends Controller
{
    /**
     * Siswa yang terkena penguncian mengajukan permintaan melanjutkan ujian.
     */
    public function store(Request $request, Exam $exam)
    {
        $user = Auth::user();

        $attempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $user->id)
            ->first();

        if (!$attempt || $attempt->status !== 'blocked') {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi ujian Anda tidak sedang dikunci.',
                ], 422);
            }

            return redirect()->route('dashboard')
                ->with('error', 'Sesi ujian Anda tidak sedang dikunci.');
        }

        $resumeRequest = ExamResumeRequest::firstOrNew([
            'exam_attempt_id' => $attempt->id,
        ]);

        // Jika belum ada atau sebelumnya sudah pernah disetujui, buat ulang sebagai permintaan menunggu.
        if (!$resumeRequest->exists || $resumeRequest->status !== ExamResumeRequest::STATUS_PENDING) {
            $resumeRequest->fill([
                'exam_id'      => $exam->id,
                'student_id'   => $user->id,
                'status'       => ExamResumeRequest::STATUS_PENDING,
                'requested_at' => now(),
                'approved_at'  => null,
                'approved_by'  => null,
            ])->save();
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status'  => $resumeRequest->status,
                'message' => 'Permintaan melanjutkan ujian telah dikirim dan menunggu persetujuan guru.',
            ]);
        }

        if ($request->input('redirect_to') === 'locked') {
            return redirect()->route('student.exams.take', $exam->id)
                ->with('success', 'Permintaan melanjutkan ujian telah dikirim. Status: Menunggu Persetujuan guru.');
        }

        return redirect()->route($this->studentDashboardRoute($user))
            ->with('success', 'Permintaan melanjutkan ujian telah dikirim. Status: Menunggu Persetujuan guru.');
    }

    /**
     * Guru yang berwenang menyetujui permintaan melanjutkan ujian siswa.
     */
    public function approve(Request $request, ExamResumeRequest $resumeRequest)
    {
        $resumeRequest->loadMissing(['attempt.exam']);

        $attempt = $resumeRequest->attempt;
        $exam = $attempt?->exam;

        // Hanya guru pemilik ujian yang berhak menyetujui permintaan.
        if (!$exam || !$exam->teacher_id || (int) $exam->teacher_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menyetujui permintaan ujian ini.');
        }

        if ($resumeRequest->status === ExamResumeRequest::STATUS_PENDING) {
            $resumeRequest->update([
                'status'      => ExamResumeRequest::STATUS_APPROVED,
                'approved_at' => now(),
                'approved_by' => Auth::id(),
            ]);

            // Buka kembali akses pengerjaan tanpa menghapus jawaban yang sudah tersimpan.
            if ($attempt->status === 'blocked') {
                $attempt->update([
                    'status' => 'in_progress',
                ]);
            }
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status'  => $resumeRequest->status,
                'message' => 'Permintaan melanjutkan ujian telah disetujui. Siswa dapat melanjutkan pengerjaan.',
            ]);
        }

        return redirect()->back()
            ->with('success', 'Permintaan melanjutkan ujian siswa telah disetujui (ACC).');
    }

    protected function studentDashboardRoute($user): string
    {
        if ($user && $user->jenjang === 'MTs') {
            return 'dashboard.mts';
        }

        if ($user && $user->jenjang === 'MA') {
            return 'dashboard.ma';
        }

        return 'dashboard.siswa';
    }
}
