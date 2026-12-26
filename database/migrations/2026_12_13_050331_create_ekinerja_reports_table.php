<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ekinerja_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('period_label', 120);
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('working_days_count')->default(0);
            $table->text('rhk_list');
            $table->text('raw_notes')->nullable();
            $table->longText('generated_markdown');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ekinerja_reports');
    }
};
