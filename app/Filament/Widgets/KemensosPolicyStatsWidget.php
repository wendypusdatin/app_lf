<?php

namespace App\Filament\Widgets;

use App\Models\MonitoredArticle;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class KemensosPolicyStatsWidget extends BaseWidget
{
    protected static bool $isDiscovered = false;

    protected function getStats(): array
    {
        $userId = (int) auth()->id();

        $baseQuery = MonitoredArticle::query()
            ->where('user_id', $userId)
            ->where('status', 'analyzed');

        $totalAnalyzed = (clone $baseQuery)->count();
        $totalPos = (clone $baseQuery)->where('public_sentiment', 'positive')->count();
        $totalNeg = (clone $baseQuery)->where('public_sentiment', 'negative')->count();

        $kemensosPos = (clone $baseQuery)->where('policy_scope', 'kemensos')->where('public_sentiment', 'positive')->count();
        $kemensosNeg = (clone $baseQuery)->where('policy_scope', 'kemensos')->where('public_sentiment', 'negative')->count();
        $kemensosAvg = (float) ((clone $baseQuery)->where('policy_scope', 'kemensos')->avg('sentiment_score') ?? 0);

        $govPos = (clone $baseQuery)->where('policy_scope', 'general_gov')->where('public_sentiment', 'positive')->count();
        $govNeg = (clone $baseQuery)->where('policy_scope', 'general_gov')->where('public_sentiment', 'negative')->count();
        $govAvg = (float) ((clone $baseQuery)->where('policy_scope', 'general_gov')->avg('sentiment_score') ?? 0);

        $dailyTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $dailyTrend[] = (clone $baseQuery)->whereDate('created_at', $date)->count();
        }

        $negRatio = $totalAnalyzed > 0 ? round(($totalNeg / $totalAnalyzed) * 100, 1) : 0;

        return [
            Stat::make('Total Berita Teranalisis', (string) $totalAnalyzed)
                ->description("Global: {$totalPos} Positif • {$totalNeg} Negatif")
                ->descriptionIcon(Heroicon::OutlinedDocumentText)
                ->chart($dailyTrend)
                ->extraAttributes(['data-stat-theme' => 'stat_card_1']),

            Stat::make('Khusus Kemensos (Pos vs Neg)', "{$kemensosPos} Pos / {$kemensosNeg} Neg")
                ->description('Skor Rata-Rata: ' . ($kemensosAvg > 0 ? '+' : '') . number_format($kemensosAvg, 2))
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->extraAttributes(['data-stat-theme' => 'stat_card_2']),

            Stat::make('Pemerintah Umum (Pos vs Neg)', "{$govPos} Pos / {$govNeg} Neg")
                ->description('Skor Rata-Rata: ' . ($govAvg > 0 ? '+' : '') . number_format($govAvg, 2))
                ->descriptionIcon(Heroicon::OutlinedBuildingLibrary)
                ->extraAttributes(['data-stat-theme' => 'stat_card_3']),

            Stat::make('Indeks Peringatan Isu Negatif', "{$negRatio}%")
                ->description("{$totalNeg} berita kritis perlu mitigasi")
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                ->extraAttributes(['data-stat-theme' => 'stat_card_4']),
        ];
    }
}
