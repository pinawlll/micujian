<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'participant_number')) {
            try {
                Schema::table('users', function (Blueprint $table) {
                    $table->dropUnique('users_participant_number_unique');
                });
            } catch (\Throwable $e) {
                // Indeks unik mungkin sudah tidak ada pada database lama.
            }

            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('participant_number');
            });
        }

        if (Schema::hasTable('institution_settings')) {
            DB::table('institution_settings')
                ->whereIn('key', ['participant_number_last_seq', 'participant_number_finalized'])
                ->delete();
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('users', 'participant_number')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('participant_number', 32)->nullable()->unique()->after('nis');
            });
        }
    }
};
