<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\GeneralCategoryChart;
use App\Filament\Widgets\GeneralGovSentimentChart;
use App\Filament\Widgets\KemensosPolicyStatsWidget;
use App\Filament\Widgets\KemensosSentimentChart;
use App\Filament\Widgets\MediaSourceSentimentChart;
use App\Filament\Widgets\NegativeSentimentArticlesTable;
use App\Filament\Widgets\SentimentTrendChart;
use App\Models\MonitoredArticle;
use App\Services\Gemini\GeminiClientService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use UnitEnum;

class MediaIntelligenceReport extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static string | UnitEnum | null $navigationGroup = 'Media & Policy Intelligence';

    protected static ?string $navigationLabel = 'Grafik & Laporan Analisis';

    protected static ?string $title = 'Grafik & Laporan Intelijen Media';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.media-intelligence-report';

    public string $rawMarkdownReport = '';

    public string $safeHtmlReport = '';

    protected function getHeaderWidgets(): array
    {
        return [
            KemensosPolicyStatsWidget::class,
            KemensosSentimentChart::class,
            GeneralGovSentimentChart::class,
            SentimentTrendChart::class,
            MediaSourceSentimentChart::class,
            GeneralCategoryChart::class,
            NegativeSentimentArticlesTable::class,
        ];
    }

    public function generateExecutiveReport(GeminiClientService $clientService): void
    {
        $articles = MonitoredArticle::with(['policyTopic:id,name', 'source:id,name'])
            ->where('user_id', auth()->id())
            ->where('status', 'analyzed')
            ->orderByDesc('created_at')
            ->limit(35)
            ->get([
                'title',
                'article_url',
                'media_source_id',
                'policy_topic_id',
                'general_category',
                'policy_scope',
                'policy_stance',
                'public_sentiment',
                'sentiment_score',
                'executive_summary',
            ]);

        if ($articles->isEmpty()) {
            Notification::make()
                ->title('Belum Ada Data Teranalisis')
                ->body('Silakan tambahkan dan analisis minimal 1 artikel berita terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        $datasetJson = $articles->toJson(JSON_UNESCAPED_UNICODE);

        $prompt = <<<PROMPT
Berikut adalah kumpulan data hasil monitoring media dan sentimen publik yang sudah dikelompokkan dalam format JSON:
{$datasetJson}

Susun sebuah **Laporan Eksekutif Intelijen Media & Analisis Kebijakan Nasional** dalam Bahasa Indonesia formal dengan struktur:
1. **Ringkasan Situasi Umum** (tren utama lintas kategori).
2. **Analisis Khusus Kebijakan Kementerian Sosial (Kemensos)** (bandingkan sentimen positif vs negatif pada akurasi data DTKS/DTSEN, penyaluran bansos, penyalahgunaan, politisasi, dan Sekolah Rakyat).
3. **Analisis Kebijakan Pemerintah Umum & Program Prioritas** (soroti program seperti Makan Bergizi Gratis / MBG, Koperasi Desa Merah Putih / Kopdes, ketahanan pangan, dan kebijakan nasional lainnya beserta sentimen positif vs negatifnya).
4. **Sorotan Berita Sentimen Negatif & Tautan Sumber** (cantumkan judul berita negatif beserta URL sumbernya jika tersedia dan poin keluhan utamanya).
5. **Rekomendasi Langkah Strategis & Mitigasi Krisis**.
PROMPT;

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => 'Anda adalah Kepala Analis Intelijen Media & Kebijakan Publik. Susun laporan eksekutif yang tajam, terstruktur dalam Markdown, menyertakan tautan sumber untuk isu negatif, dan berbasis data.'],
                ],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $prompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.3,
                'maxOutputTokens' => 2500,
            ],
        ];

        try {
            $response = $clientService->generateContent($payload);
            $replyText = $response['candidates'][0]['content']['parts'][0]['text'] ?? '';

            if (empty($replyText)) {
                throw new \RuntimeException('Gemini AI tidak mengembalikan teks laporan.');
            }

            $this->rawMarkdownReport = $replyText;
            $this->safeHtmlReport = $clientService->formatSafeHtml($replyText);

            Notification::make()
                ->title('Laporan Eksekutif Berhasil Disusun')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal Menyusun Laporan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function downloadMarkdownReport(): ?StreamedResponse
    {
        if (empty($this->rawMarkdownReport)) {
            return null;
        }

        $filename = 'laporan-intelijen-media-' . now()->format('Y-m-d-His') . '.md';
        $content = $this->rawMarkdownReport;

        return response()->streamDownload(function () use ($content): void {
            echo $content;
        }, $filename, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
        ]);
    }
}
