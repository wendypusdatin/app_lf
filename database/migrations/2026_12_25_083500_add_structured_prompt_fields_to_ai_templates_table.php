<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_templates', function (Blueprint $table): void {
            $table->string('category', 100)->default('Umum & Produktivitas')->after('slug');
            $table->text('role_prompt')->nullable()->after('category');
            $table->text('context_prompt')->nullable()->after('role_prompt');
            $table->text('task_prompt')->nullable()->after('context_prompt');
            $table->text('constraints_prompt')->nullable()->after('task_prompt');
            $table->text('format_output_prompt')->nullable()->after('constraints_prompt');
            $table->text('input_data_label')->nullable()->after('format_output_prompt');
            $table->text('input_data_example')->nullable()->after('input_data_label');
            $table->jsonb('output_widgets')->nullable()->after('input_data_example');
            $table->text('custom_output_structure')->nullable()->after('output_widgets');
        });
    }

    public function down(): void
    {
        Schema::table('ai_templates', function (Blueprint $table): void {
            $table->dropColumn([
                'category',
                'role_prompt',
                'context_prompt',
                'task_prompt',
                'constraints_prompt',
                'format_output_prompt',
                'input_data_label',
                'input_data_example',
                'output_widgets',
                'custom_output_structure',
            ]);
        });
    }
};
