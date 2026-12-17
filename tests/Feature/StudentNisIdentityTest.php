<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentNisIdentityTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name'     => 'Admin NIS',
            'username' => 'admin-nis',
            'email'    => 'admin-nis@test.local',
            'role'     => 'admin',
            'password' => 'secret123',
        ]);
    }

    private function createStudent(): User
    {
        return User::create([
            'name'     => 'Siswa NIS',
            'username' => 'siswa-nis',
            'nis'      => '20261234',
            'email'    => 'siswa-nis@test.local',
            'role'     => 'siswa',
            'jenjang'  => 'MTs',
            'kelas'    => 'Kelas 8',
            'password' => 'secret123',
        ]);
    }

    public function test_student_list_and_search_display_nis_without_participant_number(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent();

        $this->actingAs($admin)
            ->get(route('admin.users.siswas'))
            ->assertOk()
            ->assertDontSee('No. Peserta')
            ->assertDontSee('Nomor Peserta');

        $this->actingAs($admin)
            ->get(route('admin.users.siswas', ['jenjang' => 'MTs', 'kelas' => 'Kelas 8']))
            ->assertOk()
            ->assertSee('NIS')
            ->assertSee('20261234')
            ->assertDontSee('No. Peserta')
            ->assertDontSee('Nomor Peserta');

        $this->actingAs($admin)
            ->get(route('admin.users.siswas', ['search' => '20261234']))
            ->assertOk()
            ->assertSee($student->name)
            ->assertSee('20261234')
            ->assertDontSee('No. Peserta')
            ->assertDontSee('Nomor Peserta');
    }

    public function test_cards_preview_and_student_card_use_nis_without_participant_number(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent();

        $this->actingAs($admin)
            ->get(route('admin.users.cards.preview'))
            ->assertOk()
            ->assertSee('20261234')
            ->assertDontSee('No. Peserta')
            ->assertDontSee('Nomor Peserta');

        $this->actingAs($student)
            ->get(route('student.card'))
            ->assertOk()
            ->assertSee('20261234')
            ->assertDontSee('No. Peserta')
            ->assertDontSee('Nomor Peserta');
    }

    public function test_card_and_account_pdf_templates_use_nis_without_participant_number(): void
    {
        $student = $this->createStudent();

        $cardsHtml = view('admin.users.cards', [
            'users' => collect([$student]),
        ])->render();

        $this->assertStringContainsString('20261234', $cardsHtml);
        $this->assertStringNotContainsString('No. Peserta', $cardsHtml);
        $this->assertStringNotContainsString('Nomor Peserta', $cardsHtml);

        $exportHtml = view('admin.users.export-pdf', [
            'users'           => collect([$student]),
            'gurus'           => collect(),
            'siswaSections'   => collect([
                ['label' => 'MTs • Kelas 8', 'students' => collect([$student])],
            ]),
            'exportRole'      => 'siswa',
            'exportScopeLabel' => 'MTs • Kelas 8',
            'isLulusExport'   => false,
        ])->render();

        $this->assertStringContainsString('20261234', $exportHtml);
        $this->assertStringNotContainsString('No. Peserta', $exportHtml);
        $this->assertStringNotContainsString('Nomor Peserta', $exportHtml);
    }

    public function test_profile_and_account_forms_use_nis_without_participant_number(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent();

        $this->actingAs($student)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Nomor Induk Siswa')
            ->assertSee('20261234')
            ->assertDontSee('No. Peserta')
            ->assertDontSee('Nomor Peserta');

        $this->actingAs($admin)
            ->get(route('admin.users.edit', $student))
            ->assertOk()
            ->assertSee('NIS Siswa')
            ->assertSee('20261234')
            ->assertDontSee('No. Peserta')
            ->assertDontSee('Nomor Peserta');

        $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('NIS Siswa')
            ->assertDontSee('No. Peserta')
            ->assertDontSee('Nomor Peserta');
    }

    public function test_participant_number_service_is_removed(): void
    {
        $this->assertFileDoesNotExist(app_path('Services/ParticipantNumberService.php'));
    }
}
