<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ui_theme_assignments', function (Blueprint $table) {
            $table->id();
            $table->string('target_key', 100)->unique();
            $table->string('target_label', 150);
            $table->string('group_name', 80);
            $table->foreignId('ui_theme_preset_id')
                ->constrained('ui_theme_presets')
                ->cascadeOnDelete();
            $table->enum('render_style', ['vivid_gradient', 'soft_gradient', 'accent_border'])->default('soft_gradient');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ui_theme_assignments');
    }
};
