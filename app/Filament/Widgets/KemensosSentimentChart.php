<?php

namespace App\Filament\Widgets;

use App\Models\MonitoredArticle;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class KemensosSentimentChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected ?string $heading = 'Sentimen Positif vs Negatif Kebijakan Kementerian Sosial (Per Aspek)';

    protected ?string $maxHeight = '320px';

	protected function getExtraAttributes(): array
    {
        return ['data-chart-theme' => 'chart_box_1'];
	}
	
    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $aspects = [
            'akurasi_data' => 'Akurasi Data (DTKS/DTSEN)',
            'penyaluran_bansos' => 'Penyaluran Bansos',
            'penyalahgunaan_korupsi' => 'Penyalahgunaan/Korupsi',
            'politisasi_bansos' => 'Politisasi Bansos',
            'pengawasan_sekolah_rakyat' => 'Pengawasan & Sekolah Rakyat',
        ];

        $rows = MonitoredArticle::query()
            ->select(
                'kemensos_aspect',
                'public_sentiment',
                DB::raw('COUNT(*) as total')
            )
            ->where('user_id', auth()->id())
            ->where('status', 'analyzed')
            ->where('policy_scope', 'kemensos')
            ->groupBy('kemensos_aspect', 'public_sentiment')
            ->get();

        $positiveData = [];
        $negativeData = [];
        $neutralData = [];

        foreach (array_keys($aspects) as $aspectKey) {
            $positiveData[] = (int) ($rows->where('kemensos_aspect', $aspectKey)->where('public_sentiment', 'positive')->first()?->total ?? 0);
            $negativeData[] = (int) ($rows->where('kemensos_aspect', $aspectKey)->where('public_sentiment', 'negative')->first()?->total ?? 0);
            $neutralData[] = (int) ($rows->where('kemensos_aspect', $aspectKey)->where('public_sentiment', 'neutral')->first()?->total ?? 0);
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
            'labels' => array_values($aspects),
        ];
    }
}
