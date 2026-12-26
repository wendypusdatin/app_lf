<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ekinerja_reports', function (Blueprint $table): void {
            if (! Schema::hasColumn('ekinerja_reports', 'status')) {
                $table->string('status', 30)->default('draft')->after('working_days_count');
            }
            if (! Schema::hasColumn('ekinerja_reports', 'draft_payload')) {
                $table->jsonb('draft_payload')->nullable()->after('generated_markdown');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ekinerja_reports', function (Blueprint $table): void {
            $cols = array_filter(['status', 'draft_payload'], fn (string $c): bool => Schema::hasColumn('ekinerja_reports', $c));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
