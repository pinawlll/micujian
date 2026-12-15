<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->enum('type', ['multiple_choice','essay']);
            $table->text('question');
            $table->json('options')->nullable();
            $table->string('correct_answer')->nullable();
            $table->text('keywords')->nullable();
            $table->unsignedInteger('points')->default(1);
            $table->unsignedInteger('order')->default(1);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('questions'); }
};
