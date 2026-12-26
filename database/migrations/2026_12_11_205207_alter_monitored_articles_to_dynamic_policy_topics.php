<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monitored_articles', function (Blueprint $table) {
            $table->foreignId('policy_topic_id')
                ->nullable()
                ->after('media_source_id')
                ->constrained('policy_topics')
                ->nullOnDelete();

            $table->string('external_hash', 64)->nullable()->after('article_url')->index();
        });
    }

    public function down(): void
    {
        Schema::table('monitored_articles', function (Blueprint $table) {
            $table->dropForeign(['policy_topic_id']);
            $table->dropColumn(['policy_topic_id', 'external_hash']);
        });
    }
};
