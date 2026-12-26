<?php

namespace App\Filament\Widgets;

use App\Models\MonitoredArticle;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class SentimentTrendChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected ?string $heading = 'Tren Pergerakan Sentimen Publik (14 Hari Terakhir)';

    protected ?string $maxHeight = '300px';

	protected function getExtraAttributes(): array
    {
        return ['data-chart-theme' => 'chart_box_3'];
	}
	
    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $startDate = now()->subDays(13)->startOfDay();

        $rows = MonitoredArticle::query()
            ->select(
                DB::raw("DATE(COALESCE(published_at, created_at)) as date_key"),
                'public_sentiment',
                DB::raw('COUNT(*) as total')
            )
            ->where('user_id', auth()->id())
            ->where('status', 'analyzed')
            ->where(DB::raw('COALESCE(published_at, created_at)'), '>=', $startDate)
            ->groupBy('date_key', 'public_sentiment')
            ->get();

        $labels = [];
        $posData = [];
        $negData = [];
        $neuData = [];

        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $key = $day->toDateString();
            $labels[] = $day->format('d M');

            $posData[] = (int) ($rows->where('date_key', $key)->where('public_sentiment', 'positive')->first()?->total ?? 0);
            $negData[] = (int) ($rows->where('date_key', $key)->where('public_sentiment', 'negative')->first()?->total ?? 0);
            $neuData[] = (int) ($rows->where('date_key', $key)->where('public_sentiment', 'neutral')->first()?->total ?? 0);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Positif',
                    'data' => $posData,
                    'borderColor' => '#16a34a',
                    'backgroundColor' => 'rgba(22, 163, 74, 0.15)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Negatif',
                    'data' => $negData,
                    'borderColor' => '#dc2626',
                    'backgroundColor' => 'rgba(220, 38, 38, 0.15)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Netral',
                    'data' => $neuData,
                    'borderColor' => '#94a3b8',
                    'tension' => 0.35,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
