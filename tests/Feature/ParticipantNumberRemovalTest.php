<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ParticipantNumberRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_participant_number_column_and_settings_are_removed(): void
    {
        $this->assertFalse(Schema::hasColumn('users', 'participant_number'));

        $this->assertDatabaseMissing('institution_settings', ['key' => 'participant_number_last_seq']);
        $this->assertDatabaseMissing('institution_settings', ['key' => 'participant_number_finalized']);
    }

    public function test_removal_migration_is_idempotent_on_sqlite(): void
    {
        $migration = require database_path('migrations/2026_12_17_000003_remove_participant_number_from_users_table.php');

        DB::table('institution_settings')->insert([
            ['key' => 'participant_number_last_seq', 'value' => '5'],
            ['key' => 'participant_number_finalized', 'value' => '1'],
        ]);

        $migration->up();

        $this->assertFalse(Schema::hasColumn('users', 'participant_number'));
        $this->assertDatabaseMissing('institution_settings', ['key' => 'participant_number_last_seq']);
        $this->assertDatabaseMissing('institution_settings', ['key' => 'participant_number_finalized']);
    }

    public function test_removal_migration_can_rollback_and_reapply_on_sqlite(): void
    {
        $migration = require database_path('migrations/2026_12_17_000003_remove_participant_number_from_users_table.php');

        $migration->down();
        $this->assertTrue(Schema::hasColumn('users', 'participant_number'));

        $migration->up();
        $this->assertFalse(Schema::hasColumn('users', 'participant_number'));
    }
}
