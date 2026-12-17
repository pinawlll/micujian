<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom nullable option_e pada tabel questions
     * agar pilihan E (soal 5 opsi A–E) tersimpan juga di kolom terpisah.
     */
    public function up(): void
    {
        if (Schema::hasTable('questions') && !Schema::hasColumn('questions', 'option_e')) {
            Schema::table('questions', function (Blueprint $table) {
                $table->string('option_e')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('questions') && Schema::hasColumn('questions', 'option_e')) {
            Schema::table('questions', function (Blueprint $table) {
                $table->dropColumn('option_e');
            });
        }
    }
};
