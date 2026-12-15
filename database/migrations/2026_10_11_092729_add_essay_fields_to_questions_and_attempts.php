<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            // Cek apakah kolom 'type' belum ada sebelum dibuat
            if (!Schema::hasColumn('questions', 'type')) {
                $table->string('type')->default('mcq');
            }
            // Cek apakah kolom 'essay_rubric' belum ada sebelum dibuat
            if (!Schema::hasColumn('questions', 'essay_rubric')) {
                $table->text('essay_rubric')->nullable();
            }
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            // Cek apakah kolom 'feedback' belum ada sebelum dibuat
            if (!Schema::hasColumn('exam_attempts', 'feedback')) {
                $table->text('feedback')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            if (Schema::hasColumn('questions', 'type')) {
                $table->dropColumn('type');
            }
            if (Schema::hasColumn('questions', 'essay_rubric')) {
                $table->dropColumn('essay_rubric');
            }
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            if (Schema::hasColumn('exam_attempts', 'feedback')) {
                $table->dropColumn('feedback');
            }
        });
    }
};