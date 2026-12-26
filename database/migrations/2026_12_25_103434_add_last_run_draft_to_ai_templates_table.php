<?php /* > */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_templates', function (Blueprint $table): void {
            $table->jsonb('last_run_draft')->nullable()->after('parameters');
        });

        // Bersihkan key last_run_draft yang sempat menumpang di kolom parameters
        DB::table('ai_templates')->get()->each(function ($row): void {
            $params = json_decode((string) ($row->parameters ?? ''), true);
            if (is_array($params) && array_key_exists('last_run_draft', $params)) {
                $draft = $params['last_run_draft'];
                unset($params['last_run_draft']);

                DB::table('ai_templates')
                    ->where('id', $row->id)
                    ->update([
                        'parameters' => json_encode($params),
                        'last_run_draft' => is_array($draft) ? json_encode($draft) : null,
                    ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('ai_templates', function (Blueprint $table): void {
            $table->dropColumn('last_run_draft');
        });
    }
};
