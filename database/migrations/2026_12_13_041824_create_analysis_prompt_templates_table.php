<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysis_prompt_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('system_instruction');
            $table->longText('user_prompt_template');
            $table->decimal('temperature', 3, 2)->default(0.10);
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysis_prompt_templates');
    }
};
