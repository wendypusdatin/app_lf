<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('user')->after('email')->index();
            $table->jsonb('allowed_modules')->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('allowed_modules')->index();
        });

        // Jadikan user pertama (ID terkecil) otomatis sebagai superadmin agar tidak terkunci
        $firstUserId = DB::table('users')->orderBy('id')->value('id');
        if ($firstUserId !== null) {
            DB::table('users')
                ->where('id', $firstUserId)
                ->update([
                    'role' => 'superadmin',
                    'is_active' => true,
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'allowed_modules', 'is_active']);
        });
    }
};
