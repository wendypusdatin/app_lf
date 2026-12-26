@php
    $attachedScreenshotsCount = collect($this->dailyEntries ?? [])->sum(function ($e) {
        if (! empty($e['screenshots']) && is_array($e['screenshots'])) {
            return count($e['screenshots']);
        }
        return ! empty($e['screenshot_path']) ? 1 : 0;
    });
    $dutyDaysCount = collect($this->dailyEntries ?? [])->filter(fn ($e) => ! empty($e['is_duty']))->count();
@endphp

<x-filament::section>
    <x-slot name="heading">Tahap 4: Rekapitulasi Bukti Fisik &amp; Ekspor Laporan</x-slot>
    <x-slot name="description">
        Laporan hasil dari Tahap 3 siap dipratinjau ke PDF atau diunduh menjadi satu file Word utuh (Uraian Lengkap + {{ $attachedScreenshotsCount }} Screenshot Bukti Pekerjaan + {{ $dutyDaysCount }} Blok Tugas Kedinasan Cloud + Rekapitulasi RHK).
    </x-slot>

    <div class="fi-prose max-w-none text-sm leading-relaxed" style="padding: 0.5rem 0 1.25rem 0;">
        {!! $this->evidenceHtml ?: '<p>Belum ada rekap bukti fisik. Klik tombol Generate Bukti Fisik pada Tahap 3.</p>' !!}
    </div>

    <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; padding-top: 0.75rem; border-top: 1px solid rgba(148,163,184,0.25);">
        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
            <x-filament::button color="gray" wire:click="goToStep(3)">← Kembali ke Tahap 3</x-filament::button>
            <x-filament::button color="warning" icon="heroicon-o-bookmark" wire:click="saveDraft" wire:loading.attr="disabled">
                Simpan Draf
            </x-filament::button>
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
            <x-filament::button color="info" icon="heroicon-o-eye" wire:click="openEkinerjaPdfPreview" wire:loading.attr="disabled">
                View / Pratinjau PDF
            </x-filament::button>
            <x-filament::button color="gray" icon="heroicon-o-document-text" wire:click="exportEkinerjaMarkdown">
                Unduh Markdown (.md)
            </x-filament::button>
            <x-filament::button color="success" icon="heroicon-o-arrow-down-tray" wire:click="exportEkinerjaWordDoc">
                Unduh Paket Laporan Lengkap + Screenshot (.doc)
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
