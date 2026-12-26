<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gemini_api_keys', function (Blueprint $table): void {
            if (! Schema::hasColumn('gemini_api_keys', 'daily_quota_limit')) {
                $table->unsignedInteger('daily_quota_limit')->default(20)->after('priority');
            }
            if (! Schema::hasColumn('gemini_api_keys', 'daily_used')) {
                $table->unsignedInteger('daily_used')->default(0)->after('daily_quota_limit');
            }
            if (! Schema::hasColumn('gemini_api_keys', 'quota_date')) {
                $table->date('quota_date')->nullable()->after('daily_used');
            }
        });
    }

    public function down(): void
    {
        Schema::table('gemini_api_keys', function (Blueprint $table): void {
            $cols = array_filter(
                ['daily_quota_limit', 'daily_used', 'quota_date'],
                fn (string $c): bool => Schema::hasColumn('gemini_api_keys', $c)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
