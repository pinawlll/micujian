<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Exam;
use App\Models\Question;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Administrator MIC',
            'username' => 'admin01',
            'email' => 'admin@mic-samarinda.test',
            'role' => 'admin',
            'password' => Hash::make('password'),
            'plain_password' => 'password',
        ]);

        $guru = User::create([
            'name' => 'Guru Demo',
            'username' => 'guru01',
            'nip' => 'guru01',
            'tempat_lahir' => 'Samarinda',
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'email' => 'guru@mic-samarinda.test',
            'role' => 'guru',
            'password' => Hash::make('password'),
            'plain_password' => 'password',
        ]);

        $siswa = User::create([
            'name' => 'Siswa Demo',
            'nis' => '20260001',
            'tempat_lahir' => 'Samarinda',
            'tanggal_lahir' => '2008-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'jenjang' => 'MA',
            'kelas' => 'Kelas 10',
            'email' => '20260001@mic-samarinda.test',
            'role' => 'siswa',
            'password' => Hash::make('password'),
            'plain_password' => 'password',
        ]);

        $exam = Exam::create([
            'teacher_id' => $guru->id,
            'title' => 'Ujian Demo Bahasa Indonesia',
            'subject' => 'Bahasa Indonesia',
            'description' => 'Ujian contoh untuk pengembangan.',
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        Question::create([
            'exam_id' => $exam->id,
            'type' => 'multiple_choice',
            'question' => 'Sinonim kata "cerdas" adalah ...',
            'options' => [
                'A' => 'Pintar',
                'B' => 'Lambat',
                'C' => 'Malas',
                'D' => 'Lemah',
            ],
            'correct_answer' => 'A',
            'points' => 10,
            'order' => 1,
        ]);

        Question::create([
            'exam_id' => $exam->id,
            'type' => 'essay',
            'question' => 'Tuliskan sinonim dari kata "indah".',
            'keywords' => 'cantik,elok,bagus',
            'points' => 10,
            'order' => 2,
        ]);
    }
}