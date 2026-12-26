<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitored_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('media_source_id')->nullable()->constrained('media_sources')->nullOnDelete();
            $table->string('title', 300);
            $table->string('article_url', 500)->nullable();
            $table->text('raw_content');

            $table->string('general_category', 100)->nullable()->index();
            $table->enum('policy_scope', ['kemensos', 'general_gov', 'non_policy'])
                ->default('non_policy')
                ->index();
            $table->enum('kemensos_aspect', [
                'akurasi_data',
                'penyaluran_bansos',
                'penyalahgunaan_korupsi',
                'politisasi_bansos',
                'pengawasan_sekolah_rakyat',
                'bukan_kemensos',
            ])->default('bukan_kemensos')->index();
            $table->enum('policy_stance', ['pro_policy', 'contra_policy', 'neutral_policy', 'non_policy'])
                ->default('non_policy')
                ->index();
            $table->enum('public_sentiment', ['positive', 'negative', 'neutral'])
                ->default('neutral')
                ->index();
            $table->decimal('sentiment_score', 4, 2)->default(0.00);
            $table->text('executive_summary')->nullable();
            $table->jsonb('ai_insights')->nullable();

            $table->enum('status', ['pending', 'analyzed', 'failed'])->default('pending')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitored_articles');
    }
};
