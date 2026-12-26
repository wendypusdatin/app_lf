<x-filament::section>
    <x-slot name="heading">Tahap 3: Penyempurnaan Kerangka &amp; Arahan Tambahan</x-slot>
    <x-slot name="description">
        Anda dapat menyunting langsung draf kerangka analisis di bawah ini dan menambahkan arahan khusus sebelum AI menyusun dokumen laporan utuh.
    </x-slot>

    <div style="display: flex; flex-direction: column; gap: 1rem;">
        <div>
            <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.35rem;">
                Kerangka Kajian &amp; Rekomendasi (Markdown — Dapat Diedit Langsung)
            </label>
            <textarea
                rows="14"
                wire:model.blur="recommendationsSopMarkdown"
                style="width: 100%; padding: 0.65rem 0.8rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.5); background: transparent; font-family: monospace; font-size: 0.85rem; line-height: 1.55;"
            ></textarea>
        </div>

        <div>
            <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.35rem;">
                Catatan / Arahan Tambahan untuk Laporan Akhir (Opsional)
            </label>
            <textarea
                rows="3"
                wire:model.blur="userAdditionalNotes"
                placeholder="Contoh: Fokuskan pembahasan pada aspek efisiensi waktu dan sertakan ringkasan eksekutif di awal..."
                style="width: 100%; padding: 0.6rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.5); background: transparent; font-size: 0.875rem;"
            ></textarea>
        </div>

        <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                <x-filament::button color="gray" wire:click="goToStep(2)">← Kembali ke Tahap 2</x-filament::button>
                <x-filament::button color="warning" icon="heroicon-o-bookmark" wire:click="saveDraft" wire:loading.attr="disabled">
                    Simpan Draf
                </x-filament::button>
            </div>

            <x-filament::button
                color="primary"
                icon="heroicon-o-document-check"
                wire:click="runStep4GenerateFinal"
                wire:loading.attr="disabled"
                wire:target="runStep4GenerateFinal"
            >
                <span wire:loading.remove wire:target="runStep4GenerateFinal">Lanjut Tahap 4: Susun Dokumen Final</span>
                <span wire:loading wire:target="runStep4GenerateFinal">Menyusun Dokumen Final...</span>
            </x-filament::button>
        </div>
    </div>
</x-filament::section>
