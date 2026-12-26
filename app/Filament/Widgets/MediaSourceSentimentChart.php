<?php

namespace App\Filament\Widgets;

use App\Models\MediaSource;
use App\Models\MonitoredArticle;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class MediaSourceSentimentChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected ?string $heading = 'Sebaran Sentimen Berdasarkan Sumber Media / Kanal';

    protected ?string $maxHeight = '300px';

	protected function getExtraAttributes(): array
    {
        return ['data-chart-theme' => 'chart_box_4'];
	}
	
    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $sources = MediaSource::orderBy('name')->get(['id', 'name']);

        $rows = MonitoredArticle::query()
            ->select(
                'media_source_id',
                'public_sentiment',
                DB::raw('COUNT(*) as total')
            )
            ->where('user_id', auth()->id())
            ->where('status', 'analyzed')
            ->groupBy('media_source_id', 'public_sentiment')
            ->get();

        $labels = [];
        $posData = [];
        $negData = [];

        foreach ($sources as $source) {
            $labels[] = $source->name;
            $posData[] = (int) ($rows->where('media_source_id', $source->id)->where('public_sentiment', 'positive')->first()?->total ?? 0);
            $negData[] = (int) ($rows->where('media_source_id', $source->id)->where('public_sentiment', 'negative')->first()?->total ?? 0);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Berita Positif',
                    'data' => $posData,
                    'backgroundColor' => '#16a34a',
                    'borderRadius' => 4,
                ],
                [
                    'label' => 'Berita Negatif',
                    'data' => $negData,
                    'backgroundColor' => '#dc2626',
                    'borderRadius' => 4,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
