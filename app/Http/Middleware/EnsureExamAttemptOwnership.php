<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\ExamAttempt;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureExamAttemptOwnership
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $attemptId = $request->route('attempt') ?? $request->route('id');
        
        $attempt = null;
        if ($attemptId instanceof ExamAttempt) {
            $attempt = $attemptId;
        } elseif ($attemptId) {
            $attempt = ExamAttempt::find($attemptId);
        }

        if (!$attempt && $request->route('exam')) {
            $examId = $request->route('exam') instanceof \App\Models\Exam 
                ? $request->route('exam')->id 
                : $request->route('exam');
                
            $attempt = ExamAttempt::where('student_id', Auth::id())
                ->where('exam_id', $examId)
                ->whereIn('status', ['in_progress', 'blocked'])
                ->first();
        }

        if ($attempt) {
            if ((int) $attempt->student_id !== (int) Auth::id()) {
                abort(403, 'Akses pengerjaan ujian ditolak.');
            }

            if ($attempt->status === 'blocked') {
                // Izinkan siswa membuka halaman terkunci (GET take) agar dapat mengajukan izin melanjutkan ujian.
                if ($request->isMethod('get') && $request->routeIs('student.exams.take') && !$request->ajax() && !$request->wantsJson()) {
                    return $next($request);
                }

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'status' => 'blocked',
                        'message' => 'Sesi ujian Anda telah dihentikan dan dikunci karena melanggar aturan (3 kali berpindah tab).',
                        'redirect' => route('dashboard')
                    ], 403);
                }
                
                return redirect()->route('dashboard')->with('error', 'Sesi ujian Anda telah dikunci otomatis karena melanggar aturan.');
            }
        }

        return $next($request);
    }
}
