<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('answers')) {
            Schema::create('answers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
                $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
                $table->text('answer')->nullable();
                $table->decimal('points_awarded', 5, 2)->default(0);
                $table->timestamps();
                $table->unique(['exam_attempt_id','question_id']);
            });
            return;
        }

        // Tabel sudah ada (mis. dibuat manual sebelum migration tercatat): pastikan konstrain unik tersedia.
        try {
            Schema::table('answers', function (Blueprint $table) {
                $table->unique(['exam_attempt_id', 'question_id']);
            });
        } catch (\Throwable $e) {
            // Indeks unik mungkin sudah ada.
        }
    }
    public function down(): void { Schema::dropIfExists('answers'); }
};
