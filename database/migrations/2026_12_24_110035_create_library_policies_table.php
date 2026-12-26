<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_policies', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Nama library/package');
            $table->string('language')->index()->comment('Bahasa pemrograman: php, javascript, python, java, dll');
            $table->string('tier')->comment('Tingkat kepercayaan: GOLD, SILVER, BRONZE, BLACKLIST');
            $table->json('allowed_versions')->nullable()->comment('Versi yang diizinkan, misal: [">=4.0", "<5.0"]');
            $table->text('reason')->nullable()->comment('Alasan penolakan atau catatan keamanan');
            $table->string('replacement_suggestion')->nullable()->comment('Saran library pengganti jika ditolak');
            $table->boolean('is_active')->default(true)->comment('Apakah kebijakan ini masih berlaku');
            $table->timestamps();

            // Mencegah duplikasi nama library untuk bahasa yang sama
            $table->unique(['name', 'language']);
            
            // Index untuk pencarian cepat berdasarkan bahasa dan status aktif
            $table->index(['language', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_policies');
    }
};