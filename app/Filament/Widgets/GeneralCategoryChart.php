<?php

namespace App\Filament\Widgets;

use App\Models\MonitoredArticle;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class GeneralCategoryChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected ?string $heading = 'Distribusi Isu Berdasarkan Kategori Umum';

    protected ?string $maxHeight = '320px';

	protected function getExtraAttributes(): array
    {
        return ['data-chart-theme' => 'chart_box_5'];
	}
	
    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $rows = MonitoredArticle::query()
            ->select(
                DB::raw("COALESCE(general_category, 'Lainnya') as category"),
                DB::raw('COUNT(*) as total')
            )
            ->where('user_id', auth()->id())
            ->where('status', 'analyzed')
            ->groupBy('general_category')
            ->orderByDesc('total')
            ->get();

        $palette = [
            '#4f46e5',
            '#0ea5e9',
            '#10b981',
            '#f59e0b',
            '#ef4444',
            '#8b5cf6',
            '#64748b',
        ];

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Artikel',
                    'data' => $rows->pluck('total')->map(fn ($val) => (int) $val)->toArray(),
                    'backgroundColor' => array_slice($palette, 0, max(1, $rows->count())),
                ],
            ],
            'labels' => $rows->pluck('category')->toArray(),
        ];
    }
}
