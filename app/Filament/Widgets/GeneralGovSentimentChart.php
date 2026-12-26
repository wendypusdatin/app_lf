<?php

namespace App\Filament\Widgets;

use App\Models\MonitoredArticle;
use App\Models\PolicyTopic;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class GeneralGovSentimentChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected ?string $heading = 'Sentimen Positif vs Negatif Kebijakan Pemerintah Umum (MBG, Kopdes, dll)';

    protected ?string $maxHeight = '320px';
	
	protected function getExtraAttributes(): array
    {
        return ['data-chart-theme' => 'chart_box_2'];
    }
    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $topics = PolicyTopic::where('is_active', true)
            ->where('scope', 'general_gov')
            ->orderBy('id')
            ->get(['id', 'name']);

        if ($topics->isEmpty()) {
            return [
                'datasets' => [],
                'labels' => ['Belum ada Master Fokus Kebijakan Pemerintah Umum'],
            ];
        }

        $rows = MonitoredArticle::query()
            ->select(
                'policy_topic_id',
                'public_sentiment',
                DB::raw('COUNT(*) as total')
            )
            ->where('user_id', auth()->id())
            ->where('status', 'analyzed')
            ->whereNotNull('policy_topic_id')
            ->groupBy('policy_topic_id', 'public_sentiment')
            ->get();

        $positiveData = [];
        $negativeData = [];
        $neutralData = [];

        foreach ($topics as $topic) {
            $positiveData[] = (int) ($rows->where('policy_topic_id', $topic->id)->where('public_sentiment', 'positive')->first()?->total ?? 0);
            $negativeData[] = (int) ($rows->where('policy_topic_id', $topic->id)->where('public_sentiment', 'negative')->first()?->total ?? 0);
            $neutralData[] = (int) ($rows->where('policy_topic_id', $topic->id)->where('public_sentiment', 'neutral')->first()?->total ?? 0);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Sentimen Positif',
                    'data' => $positiveData,
                    'backgroundColor' => '#16a34a',
                    'borderRadius' => 4,
                ],
                [
                    'label' => 'Sentimen Negatif',
                    'data' => $negativeData,
                    'backgroundColor' => '#dc2626',
                    'borderRadius' => 4,
                ],
                [
                    'label' => 'Netral',
                    'data' => $neutralData,
                    'backgroundColor' => '#94a3b8',
                    'borderRadius' => 4,
                ],
            ],
            'labels' => $topics->pluck('name')->toArray(),
        ];
    }
}
