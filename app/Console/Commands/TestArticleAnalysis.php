<?php

namespace App\Console\Commands;

use App\Models\MediaSource;
use App\Models\MonitoredArticle;
use App\Models\User;
use App\Services\Gemini\GeminiAnalysisService;
use Illuminate\Console\Command;
use Throwable;

class TestArticleAnalysis extends Command
{
    protected $signature = 'gemini:test-analysis';

    protected $description = 'Menguji analisis berita kebijakan Kemensos (sentimen positif & negatif) ke PostgreSQL';

    public function handle(GeminiAnalysisService $analysisService): int
    {
        $user = User::first();

        if (! $user) {
            $this->error('User belum ditemukan.');
            return self::FAILURE;
        }

        $source = MediaSource::firstOrCreate(
            ['name' => 'Portal Berita Nasional (Simulasi)'],
            ['source_type' => 'web_url', 'url' => 'https://example.com', 'is_active' => true]
        );

        $samples = [
            [
                'title' => 'Penyaluran Bansos PKH dan BPNT Triwulan Ini Diapresiasi Warga Karena Tepat Waktu',
                'raw_content' => 'Kementerian Sosial mendapat apresiasi luas dari masyarakat dan pemerintah daerah atas kelancaran penyaluran bantuan sosial PKH dan BPNT yang cair tepat waktu melalui bank penyalur dan kantor pos. Warga menilai proses pencairan kini jauh lebih transparan dan membantu daya beli keluarga prasejahtera.',
            ],
            [
                'title' => 'Warga Keluhkan Pembaruan Data DTKS dan DTSEN Kemensos yang Dinilai Masih Banyak Salah Sasaran',
                'raw_content' => 'Sejumlah warga di media sosial mengeluhkan data penerima bantuan sosial dalam sistem DTKS dan DTSEN Kementerian Sosial yang dinilai belum akurat. Beberapa keluarga kurang mampu justru tercoret dari daftar penerima manfaat, sementara warga yang sudah mampu masih tercatat menerima bantuan.',
            ],
        ];

        try {
            foreach ($samples as $sample) {
                $article = MonitoredArticle::create([
                    'user_id' => $user->id,
                    'media_source_id' => $source->id,
                    'title' => $sample['title'],
                    'article_url' => 'https://example.com',
                    'raw_content' => $sample['raw_content'],
                    'published_at' => now(),
                ]);

                $this->info("Menganalisis: {$article->title}...");
                $analyzed = $analysisService->analyzeArticle($article);

                $this->line(" -> Cakupan   : {$analyzed->policy_scope}");
                $this->line(" -> Aspek     : {$analyzed->kemensos_aspect}");
                $this->line(" -> Sentimen  : {$analyzed->public_sentiment} (Skor: {$analyzed->sentiment_score})");
                $this->newLine();
            }

            $this->info('=== SELURUH ANALISIS KEBIJAKAN KEMENSOS BERHASIL TERSIMPAN KE POSTGRESQL ===');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Error: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
