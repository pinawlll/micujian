<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom accepted_variations pada tabel questions
     * agar variasi jawaban esai yang diterima dapat disimpan.
     */
    public function up(): void
    {
        if (Schema::hasTable('questions') && !Schema::hasColumn('questions', 'accepted_variations')) {
            Schema::table('questions', function (Blueprint $table) {
                $table->text('accepted_variations')->nullable()->after('essay_rubric');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('questions') && Schema::hasColumn('questions', 'accepted_variations')) {
            Schema::table('questions', function (Blueprint $table) {
                $table->dropColumn('accepted_variations');
            });
        }
    }
};
