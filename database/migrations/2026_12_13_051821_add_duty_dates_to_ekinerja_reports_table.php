<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ekinerja_reports', function (Blueprint $table) {
            $table->string('duty_dates_raw', 500)->nullable()->after('working_days_count');
        });
    }

    public function down(): void
    {
        Schema::table('ekinerja_reports', function (Blueprint $table) {
            $table->dropColumn('duty_dates_raw');
        });
    }
};
