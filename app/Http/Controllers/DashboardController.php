<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    /**
     * Dispatcher route /dashboard ke dashboard spesifik berdasarkan role (Siswa atau Guru).
     */
    public function index()
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->role === 'admin') {
            return redirect()->route('admin.users.index');
        }

        if ($user->role === 'siswa') {
            if ($user->jenjang === 'MTs') {
                return redirect()->route('dashboard.mts');
            }
            if ($user->jenjang === 'MA') {
                return redirect()->route('dashboard.ma');
            }
            return redirect()->route('dashboard.siswa');
        }

        return redirect()->route('dashboard.guru');
    }

    /**
     * Tampilan Dashboard Guru (didelegasikan ke TeacherDashboardController).
     */
    public function guru()
    {
        return (new TeacherDashboardController())->index();
    }

    /**
     * Tampilan Dashboard Siswa.
     */
    public function siswa()
    {
        return (new StudentDashboardController())->index();
    }
}