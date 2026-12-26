<x-filament::section>
    <x-slot name="heading">Tahap 5: Rekapitulasi &amp; Simulasi Laporan Tahunan (Januari – Desember {{ $this->annualYear }})</x-slot>
    <x-slot name="description">
        Menggabungkan seluruh laporan bulanan yang sudah tersimpan di database ({{ $this->annualRealMonthsCount }} bulan data riil) dengan proyeksi otomatis berbasis RHK Anda ({{ $this->annualProjectedMonthsCount }} bulan simulasi) agar wujud laporan tahunan 12 bulan langsung terlihat utuh.
    </x-slot>

    {{-- Kontrol Tahun & Generate Simulasi 12 Bulan --}}
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.85rem 1rem; border-radius: 0.75rem; border: 1px solid rgba(79,70,229,0.35); background: rgba(79,70,229,0.04); margin-bottom: 1.25rem;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.65rem;">
            <label style="font-size: 0.82rem; font-weight: 700;">Tahun Pelaporan:</label>
            <input
                type="number"
                min="2020"
                max="2040"
                wire:model="annualYear"
                style="width: 100px; padding: 0.4rem 0.6rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem; font-weight: 700;"
            />
            <span style="font-size: 0.78rem; opacity: 0.8;">
                (Data Riil: <strong>{{ $this->annualRealMonthsCount }} bln</strong> | Proyeksi RHK: <strong>{{ $this->annualProjectedMonthsCount }} bln</strong>)
            </span>
        </div>

        <x-filament::button
            color="primary"
            size="sm"
            icon="heroicon-o-sparkles"
            wire:click="runStep5GenerateAnnual"
            wire:loading.attr="disabled"
            wire:target="runStep5GenerateAnnual"
        >
            <span wire:loading.remove wire:target="runStep5GenerateAnnual">
                Generate / Perbarui Simulasi Setahun (Jan–Des)
            </span>
            <span wire:loading wire:target="runStep5GenerateAnnual">
                Menyusun Matriks 12 Bulan...
            </span>
        </x-filament::button>
    </div>

    {{-- Hasil Matriks & Ringkasan 12 Bulan --}}
    <div class="fi-prose max-w-none text-sm leading-relaxed" style="overflow-x: auto; padding: 0.25rem 0 1.25rem 0;">
        {!! $this->annualHtml ?: '<p>Belum ada data rekap tahunan. Klik tombol <strong>Generate / Perbarui Simulasi Setahun (Jan–Des)</strong> di atas.</p>' !!}
    </div>

    {{-- Navigasi & Ekspor Tahunan --}}
    <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; padding-top: 0.75rem; border-top: 1px solid rgba(148,163,184,0.25);">
        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
            <x-filament::button color="gray" wire:click="goToStep(4)">← Kembali ke Tahap 4</x-filament::button>
            <x-filament::button color="warning" icon="heroicon-o-bookmark" wire:click="saveDraft" wire:loading.attr="disabled">
                Simpan Draf
            </x-filament::button>
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
            <x-filament::button color="info" icon="heroicon-o-eye" wire:click="openAnnualPdfPreview" wire:loading.attr="disabled">
                View / Pratinjau PDF Tahunan
            </x-filament::button>
            <x-filament::button color="success" icon="heroicon-o-arrow-down-tray" wire:click="exportAnnualWordDoc">
                Unduh Laporan Tahunan (.doc)
            </x-filament::button>
        </div>
    </div>
</x-filament::section>

@script
<script>
    $wire.on('open-ekinerja-pdf-preview', ({ url }) => {
        window.open(url, '_blank', 'noopener,noreferrer');
    });
</script>
@endscript
