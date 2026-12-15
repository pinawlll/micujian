<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            // Cek dan tambah kolom 'answers' jika belum ada
            if (!Schema::hasColumn('exam_attempts', 'answers')) {
                $table->text('answers')->nullable()->after('student_id');
            }
            if (!Schema::hasColumn('exam_attempts', 'tab_switches_count')) {
                $table->integer('tab_switches_count')->default(0)->after('score');
            }
            if (!Schema::hasColumn('exam_attempts', 'activity_log')) {
                $table->text('activity_log')->nullable()->after('tab_switches_count');
            }
            if (!Schema::hasColumn('exam_attempts', 'needs_manual_review')) {
                $table->boolean('needs_manual_review')->default(false)->after('activity_log');
            }
            if (!Schema::hasColumn('exam_attempts', 'mcq_score')) {
                $table->integer('mcq_score')->default(0)->after('score');
            }
            if (!Schema::hasColumn('exam_attempts', 'essay_score')) {
                $table->integer('essay_score')->default(0)->after('mcq_score');
            }
        });
    }

    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            if (Schema::hasColumn('exam_attempts', 'answers')) {
                $table->dropColumn('answers');
            }
            if (Schema::hasColumn('exam_attempts', 'tab_switches_count')) {
                $table->dropColumn('tab_switches_count');
            }
            if (Schema::hasColumn('exam_attempts', 'activity_log')) {
                $table->dropColumn('activity_log');
            }
            if (Schema::hasColumn('exam_attempts', 'needs_manual_review')) {
                $table->dropColumn('needs_manual_review');
            }
            if (Schema::hasColumn('exam_attempts', 'mcq_score')) {
                $table->dropColumn('mcq_score');
            }
            if (Schema::hasColumn('exam_attempts', 'essay_score')) {
                $table->dropColumn('essay_score');
            }
        });
    }
};