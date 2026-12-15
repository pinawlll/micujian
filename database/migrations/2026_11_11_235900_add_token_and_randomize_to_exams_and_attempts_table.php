<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            if (!Schema::hasColumn('exams', 'token')) {
                $table->string('token', 10)->nullable()->after('is_active');
            }
            if (!Schema::hasColumn('exams', 'randomize_questions')) {
                $table->boolean('randomize_questions')->default(false)->after('token');
            }
            if (!Schema::hasColumn('exams', 'randomize_options')) {
                $table->boolean('randomize_options')->default(false)->after('randomize_questions');
            }
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            if (!Schema::hasColumn('exam_attempts', 'question_order')) {
                $table->json('question_order')->nullable()->after('activity_log');
            }
            if (!Schema::hasColumn('exam_attempts', 'option_order')) {
                $table->json('option_order')->nullable()->after('question_order');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            if (Schema::hasColumn('exams', 'token')) {
                $table->dropColumn('token');
            }
            if (Schema::hasColumn('exams', 'randomize_questions')) {
                $table->dropColumn('randomize_questions');
            }
            if (Schema::hasColumn('exams', 'randomize_options')) {
                $table->dropColumn('randomize_options');
            }
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            if (Schema::hasColumn('exam_attempts', 'question_order')) {
                $table->dropColumn('question_order');
            }
            if (Schema::hasColumn('exam_attempts', 'option_order')) {
                $table->dropColumn('option_order');
            }
        });
    }
};

