<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TeacherStudentController extends Controller
{
    /**
     * Menampilkan daftar siswa berdasarkan kelas-kelas yang diampu oleh Guru (taught_classes).
     */
    public function index(Request $request)
    {
        $teacher = Auth::user();

        // Ekstraksi dan urutkan kelas yang diampu guru sesuai urutan standar (Kelas 7 s.d. Kelas 12)
        $rawTaught = $teacher->taught_classes ?? [];
        if (is_string($rawTaught)) {
            $rawTaught = json_decode($rawTaught, true) ?? [];
        }
        $normalizedTaught = \App\Models\Exam::normalizeClassList(is_array($rawTaught) ? $rawTaught : []);
        $classOrder = array_flip(\App\Models\Exam::getAllClasses());
        usort($normalizedTaught, fn ($a, $b) => ($classOrder[$a] ?? 999) <=> ($classOrder[$b] ?? 999));
        $taughtClasses = $normalizedTaught;

        $selectedClass = $request->query('kelas', 'all');
        $search = trim((string) $request->query('search', ''));

        if (empty($taughtClasses)) {
            $students      = collect();
            $classCounts   = [];
            $totalStudents = 0;
            $maleCount     = 0;
            $femaleCount   = 0;
        } else {
            // Hitung jumlah siswa per kelas yang diampu
            $classCounts = User::where('role', 'siswa')
                ->whereIn('kelas', $taughtClasses)
                ->selectRaw('kelas, count(*) as total')
                ->groupBy('kelas')
                ->pluck('total', 'kelas')
                ->toArray();

            // Statistik global seluruh siswa di kelas ajar guru ini
            $allTaughtStudents = User::where('role', 'siswa')
                ->whereIn('kelas', $taughtClasses)
                ->get();

            $totalStudents = $allTaughtStudents->count();
            $maleCount     = $allTaughtStudents->where('jenis_kelamin', 'Laki-laki')->count();
            $femaleCount   = $allTaughtStudents->where('jenis_kelamin', 'Perempuan')->count();

            // Query daftar siswa yang ditampilkan pada tabel
            $query = User::where('role', 'siswa')
                ->whereIn('kelas', $taughtClasses);

            // Filter tab kelas spesifik
            if ($selectedClass !== 'all' && in_array($selectedClass, $taughtClasses, true)) {
                $query->where('kelas', $selectedClass);
            }

            // Pencarian nama atau NIS
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('nis', 'like', "%{$search}%");
                });
            }

            $students = $query->orderBy('kelas')->orderBy('name')->get();
        }

        return view('teacher.students', compact(
            'teacher',
            'taughtClasses',
            'selectedClass',
            'search',
            'students',
            'classCounts',
            'totalStudents',
            'maleCount',
            'femaleCount'
        ));
    }
}

