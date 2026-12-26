<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ui_theme_settings', function (Blueprint $table) {
            $table->id();
            $table->string('preset_key', 60)->default('royal_indigo');
            $table->string('card_bg_start', 30)->default('#eef2ff');
            $table->string('card_bg_end', 30)->default('#ecfeff');
            $table->string('accent_1', 30)->default('#4f46e5');
            $table->string('accent_2', 30)->default('#0284c7');
            $table->string('accent_3', 30)->default('#059669');
            $table->string('accent_4', 30)->default('#d97706');
            $table->boolean('enable_card_gradient')->default(true);
            $table->boolean('enable_hover_lift')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ui_theme_settings');
    }
};
