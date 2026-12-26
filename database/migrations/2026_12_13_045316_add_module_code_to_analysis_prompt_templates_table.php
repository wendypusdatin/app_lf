<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('analysis_prompt_templates', function (Blueprint $table) {
            $table->string('module_code', 60)->default('media_policy')->after('name')->index();
            $table->string('placeholders_hint', 255)->nullable()->after('temperature');
        });
    }

    public function down(): void
    {
        Schema::table('analysis_prompt_templates', function (Blueprint $table) {
            $table->dropColumn(['module_code', 'placeholders_hint']);
        });
    }
};
