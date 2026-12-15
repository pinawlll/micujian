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
        Schema::table('exam_attempts', function (Blueprint $table) {
            if (!Schema::hasColumn('exam_attempts', 'teacher_status')) {
                $table->string('teacher_status', 50)->nullable()->after('status');
            }
            if (!Schema::hasColumn('exam_attempts', 'teacher_note')) {
                $table->text('teacher_note')->nullable()->after('teacher_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            if (Schema::hasColumn('exam_attempts', 'teacher_note')) {
                $table->dropColumn('teacher_note');
            }
            if (Schema::hasColumn('exam_attempts', 'teacher_status')) {
                $table->dropColumn('teacher_status');
            }
        });
    }
};
