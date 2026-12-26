<?php /* > */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_templates', function (Blueprint $table): void {
            $table->text('ai_topic_seed')->nullable()->after('category');
        });
    }

    public function down(): void
    {
        Schema::table('ai_templates', function (Blueprint $table): void {
            $table->dropColumn('ai_topic_seed');
        });
    }
};
