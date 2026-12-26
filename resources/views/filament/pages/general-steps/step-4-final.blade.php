<x-filament::section>
    <x-slot name="heading">Tahap 4: Hasil Dokumen Analisis &amp; Pendalaman Per-Bab</x-slot>
    <x-slot name="description">
        Anda dapat memperdalam masing-masing bab secara spesifik langsung pada kartu bab terkait, atau menyisipkan bab baru sebelum bagian Kesimpulan.
    </x-slot>

    @php
        $blocks = $this->finalDocumentBlocks;
    @endphp

    @if (empty($blocks))
        <div class="gen-doc-prose" style="padding: 1.15rem; border-radius: 0.75rem; border: 1px solid rgba(148,163,184,0.35); margin-bottom: 1.25rem;">
            <p>Dokumen final belum disusun. Klik tombol Susun Dokumen Final pada Tahap 3.</p>
        </div>
    @else
        <div style="display: flex; flex-direction: column; gap: 1rem; margin-bottom: 1.25rem;">
            @foreach ($blocks as $blk)
                @php
                    $idx = $blk['index'];
                @endphp
                <div wire:key="final-block-{{ $idx }}" style="padding: 1.1rem; border-radius: 0.75rem; border: 1px solid rgba(148,163,184,0.4);">
                    <div class="gen-doc-prose">
                        {!! $blk['html'] !!}
                    </div>

                    {{-- Panel Pendalaman Spesifik Per-Bab --}}
                    <div style="margin-top: 0.9rem; padding-top: 0.75rem; border-top: 1px dashed rgba(148,163,184,0.45); display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center;">
                        <input
                            type="text"
                            wire:model.blur="sectionDeepenNotes.{{ $idx }}"
                            placeholder="Opsional: Arahan khusus untuk memperkaya bagian ini (misal: tambah sub-bab, data, atau contoh)..."
                            style="flex: 1; min-width: 240px; padding: 0.42rem 0.65rem; border-radius: 0.45rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.8rem;"
                        />

                        <x-filament::button
                            color="info"
                            size="xs"
                            icon="heroicon-o-sparkles"
                            wire:click="deepenSpecificSectionAt({{ $idx }})"
                            wire:loading.attr="disabled"
                            wire:target="deepenSpecificSectionAt({{ $idx }})"
                        >
                            <span wire:loading.remove wire:target="deepenSpecificSectionAt({{ $idx }})">+ Perdalam Bab Ini (AI)</span>
                            <span wire:loading wire:target="deepenSpecificSectionAt({{ $idx }})">Memperkaya Bab...</span>
                        </x-filament::button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Indikator Status Ketuntasan & Sisipkan Bab Baru Sebelum Kesimpulan --}}
    @if (! empty($blocks))
        @if ($this->isDocumentComplete)
            <div style="padding: 0.95rem 1.1rem; border-radius: 0.75rem; border: 1px solid rgba(22,163,74,0.45); background: rgba(22,163,74,0.08); margin-bottom: 1.25rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                <div>
                    <div style="font-size: 0.88rem; font-weight: 700; color: #15803d;">
                        ✓ Pembahasan Telah Tuntas &amp; Lengkap
                    </div>
                    <p style="font-size: 0.8rem; opacity: 0.85; margin: 0.2rem 0 0 0;">
                        {{ $this->documentCompletionNote ?: 'Seluruh substansi dokumen dari Tahap 1 telah terkupas tuntas hingga kesimpulan akhir.' }}
                    </p>
                </div>

                <x-filament::button
                    color="gray"
                    size="xs"
                    icon="heroicon-o-plus"
                    wire:click="$set('isDocumentComplete', false)"
                >
                    Sisipkan Bab Ekstra Sebelum Kesimpulan
                </x-filament::button>
            </div>
        @else
            <div style="padding: 1rem; border-radius: 0.75rem; border: 1.5px dashed rgba(79,70,229,0.5); background: rgba(79,70,229,0.04); margin-bottom: 1.25rem; display: flex; flex-direction: column; gap: 0.65rem;">
                <div>
                    <h4 style="font-size: 0.88rem; font-weight: 700; color: #4f46e5; margin: 0;">
                        Sisipkan Bab Pembahasan Baru (Otomatis Ditempatkan Sebelum Kesimpulan)
                    </h4>
                    <p style="font-size: 0.78rem; opacity: 0.85; margin: 0.2rem 0 0 0;">
                        {{ $this->documentCompletionNote ?: 'AI akan menyisipkan bab baru secara berurutan sebelum bagian Kesimpulan dan memperbarui rangkuman akhirnya.' }}
                    </p>
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 0.6rem; align-items: center;">
                    <input
                        type="text"
                        wire:model.blur="continuationFocus"
                        placeholder="Opsional: Tulis topik bab tambahan (atau kosongkan agar AI menuntaskan aspek tersisa)..."
                        style="flex: 1; min-width: 260px; padding: 0.55rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.5); background: transparent; font-size: 0.85rem;"
                    />

                    <x-filament::button
                        color="primary"
                        icon="heroicon-o-arrow-right-circle"
                        wire:click="continueStep4Deepen"
                        wire:loading.attr="disabled"
                        wire:target="continueStep4Deepen"
                    >
                        <span wire:loading.remove wire:target="continueStep4Deepen">+ Sisipkan Bab Sebelum Kesimpulan</span>
                        <span wire:loading wire:target="continueStep4Deepen">Menyisipkan &amp; Merapikan Urutan Bab...</span>
                    </x-filament::button>
                </div>
            </div>
        @endif
    @endif

    {{-- Bar Navigasi & Tombol Ekspor --}}
    <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
            <x-filament::button color="gray" wire:click="goToStep(3)">← Kembali ke Tahap 3</x-filament::button>
            <x-filament::button color="warning" icon="heroicon-o-bookmark" wire:click="saveDraft" wire:loading.attr="disabled">
                Simpan Draf
            </x-filament::button>
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
            <x-filament::button color="info" icon="heroicon-o-eye" wire:click="openPdfPreview" wire:loading.attr="disabled">
                View / Pratinjau PDF
            </x-filament::button>
            <x-filament::button color="gray" icon="heroicon-o-document-text" wire:click="exportMarkdown">
                Unduh Markdown (.md)
            </x-filament::button>
            <x-filament::button color="success" icon="heroicon-o-arrow-down-tray" wire:click="exportWordDoc">
                Unduh Dokumen Word (.doc)
            </x-filament::button>
        </div>
    </div>
</x-filament::section>

@script
<script>
    $wire.on('open-general-doc-pdf-preview', ({ url }) => {
        window.open(url, '_blank', 'noopener,noreferrer');
    });
</script>
@endscript
