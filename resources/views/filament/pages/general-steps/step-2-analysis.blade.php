<x-filament::section>
    <x-slot name="heading">Tahap 2: Hasil Identifikasi Substansi &amp; Kerangka Analisis</x-slot>
    <x-slot name="description">
        Tinjau hasil pembacaan substansi, aspek yang ditetapkan AI, visualisasi data (bila ada angka), dan draf kerangka laporan sebelum lanjut ke Tahap 3.
    </x-slot>

    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        @if ($this->domainClassification !== '')
            <div style="padding: 0.95rem 1.1rem; border-radius: 0.75rem; border: 1px solid rgba(79,70,229,0.35); background: rgba(79,70,229,0.05);">
                <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #4f46e5; margin-bottom: 0.25rem;">
                    Substansi Utama, Metode Analisis &amp; Aspek Evaluasi
                </div>
                <p style="font-size: 0.875rem; margin: 0; line-height: 1.55;">{{ $this->domainClassification }}</p>
            </div>
        @endif

        @if (! empty($this->finalChartData['has_chart']) && ! empty($this->finalChartData['values']))
            <div style="padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(148,163,184,0.35);">
                <div style="font-size: 0.88rem; font-weight: 700; margin-bottom: 0.75rem;">
                    {{ $this->finalChartData['title'] ?: 'Visualisasi Data Kuantitatif' }}
                </div>
                @php
                    $maxChartVal = max(1, (float) max($this->finalChartData['values']));
                @endphp
                <div style="display: flex; flex-direction: column; gap: 0.55rem;">
                    @foreach ($this->finalChartData['labels'] as $cIdx => $cLabel)
                        @php
                            $cVal = (float) ($this->finalChartData['values'][$cIdx] ?? 0);
                            $cPct = min(100, max(3, round(($cVal / $maxChartVal) * 100, 1)));
                        @endphp
                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.2rem;">
                                <span>{{ $cLabel }}</span>
                                <span>{{ number_format($cVal, 0, ',', '.') }}</span>
                            </div>
                            <div style="width: 100%; height: 10px; border-radius: 9999px; background: rgba(148,163,184,0.25);">
                                <div style="width: {{ $cPct }}%; height: 10px; border-radius: 9999px; background: linear-gradient(90deg, #4f46e5, #0284c7);"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="gen-doc-prose" style="padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(148,163,184,0.35);">
            <h4 style="font-size: 0.92rem; font-weight: 700; margin-top: 0;">Pembedahan Aspek &amp; Temuan Utama</h4>
            {!! $this->executiveAnalysisHtml ?: '<p>Belum ada hasil analisis. Silakan jalankan proses dari Tahap 1.</p>' !!}
        </div>

        <div class="gen-doc-prose" style="padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(148,163,184,0.35);">
            <h4 style="font-size: 0.92rem; font-weight: 700; margin-top: 0;">Pratinjau Kerangka Laporan &amp; Rekomendasi</h4>
            {!! $this->recommendationsSopHtml ?: '<p>Belum ada kerangka laporan.</p>' !!}
        </div>

        <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                <x-filament::button color="gray" wire:click="goToStep(1)">← Kembali ke Tahap 1</x-filament::button>
                <x-filament::button color="warning" icon="heroicon-o-bookmark" wire:click="saveDraft" wire:loading.attr="disabled">
                    Simpan Draf
                </x-filament::button>
            </div>

            <x-filament::button color="primary" icon="heroicon-o-pencil-square" wire:click="goToStep(3)">
                Lanjut Tahap 3: Edit &amp; Arahan Tambahan →
            </x-filament::button>
        </div>
    </div>
</x-filament::section>
