<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(79,70,229,0.3); background: rgba(79,70,229,0.04);">
        <div>
            <h3 style="font-size: 1rem; font-weight: 700; margin: 0 0 0.25rem 0;">
                Tahap 3: Uraian Pekerjaan Harian Panjang &amp; Generate Screenshot Bukti AI
            </h3>
            <p style="font-size: 0.85rem; margin: 0; opacity: 0.85;">
                Total <strong>{{ $workingDaysCount }} item kegiatan</strong>. Setiap hari kerja diisi uraian teknis mendalam (5–6 kalimat) dan dapat langsung dibuatkan <strong>Screenshot AI</strong>.
            </p>
        </div>

        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
            <x-filament::button color="gray" icon="heroicon-o-arrow-left" wire:click="goToStep(2)">
                Kembali ke Tahap 2
            </x-filament::button>

            <x-filament::button color="warning" icon="heroicon-o-bookmark" wire:click="saveDraft" wire:loading.attr="disabled">
                Simpan Draf
            </x-filament::button>

            <x-filament::button color="primary" icon="heroicon-o-document-magnifying-glass" wire:click="runStep4GenerateEvidence" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="runStep4GenerateEvidence">Lanjut Tahap 4: Generate Bukti Fisik</span>
                <span wire:loading wire:target="runStep4GenerateEvidence">Menyusun Bukti Fisik...</span>
            </x-filament::button>
        </div>
    </div>

    {{-- Banner Progres Batching 7 Hari --}}
    @if (! empty($dailyEntries))
        @php
            $remainingDays = $this->unfilledEntriesCount;
        @endphp

        @if ($remainingDays > 0)
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(59,130,246,0.4); background: rgba(59,130,246,0.06);">
                <div>
                    <h4 style="font-size: 0.9rem; font-weight: 700; margin: 0 0 0.2rem 0;">
                        Masih Ada {{ $remainingDays }} Hari Kerja Belum Terisi Uraian Panjang
                    </h4>
                    <p style="font-size: 0.8rem; margin: 0; opacity: 0.85;">
                        Agar setiap tanggal mendapatkan uraian teknis mendalam (5–6 kalimat) tanpa risiko timeout, sistem memproses bertahap per 7 hari kerja.
                    </p>
                </div>

                <x-filament::button color="info" icon="heroicon-o-sparkles" wire:click="generateNextBatchNarrative" wire:loading.attr="disabled" wire:target="generateNextBatchNarrative">
                    <span wire:loading.remove wire:target="generateNextBatchNarrative">Generate 7 Hari Berikutnya (AI)</span>
                    <span wire:loading wire:target="generateNextBatchNarrative">Menyusun 7 Hari Berikutnya...</span>
                </x-filament::button>
            </div>
        @else
            <div style="padding: 0.85rem 1rem; border-radius: 0.75rem; border: 1px solid rgba(16,185,129,0.4); background: rgba(16,185,129,0.08); font-size: 0.85rem; font-weight: 600;">
                Seluruh hari kerja efektif dalam periode ini sudah terisi uraian panjang &amp; berbobot.
            </div>
        @endif

        {{-- Kotak Dinamis: Sisipkan / Gabung Tugas Kedinasan (Format Per Baris) --}}
        <div style="padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(245,158,11,0.45); background: rgba(245,158,11,0.06); display: flex; flex-direction: column; gap: 0.75rem;">
            <div>
                <h4 style="font-size: 0.9rem; font-weight: 700; margin: 0 0 0.2rem 0;">
                    Sisipkan / Gabung Tugas Kedinasan (Tekan Enter untuk Setiap Item Baru)
                </h4>
                <p style="font-size: 0.8rem; margin: 0; opacity: 0.85;">
                    Tulis 1 kegiatan per baris dengan format <strong>Tanggal: Uraian Kegiatan</strong>. Jika di kotak kiri sudah ditulis lengkap dengan titik dua, kotak kanan <strong>boleh dikosongkan</strong>.
                </p>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 0.85rem;">
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.3rem;">
                        Daftar Rentang &amp; Kegiatan (1 Baris = 1 Kegiatan) *
                    </label>
                    <textarea
                        rows="5"
                        wire:model="newDutyRange"
                        placeholder="6-9: Melaksanakan Kegiatan Rekonsiliasi Sewa Jaringan...&#10;10-12: Melaksanakan Rapat Penyusunan Spesifikasi Teknis...&#10;16-19: Melaksanakan Kegiatan Monev di Kab. Pasuruan"
                        style="width: 100%; padding: 0.6rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(245,158,11,0.5); background: transparent; font-size: 0.85rem; line-height: 1.55;"
                    ></textarea>
                </div>

                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.3rem;">
                        Uraian Cadangan (Opsional — Hanya Jika Kotak Kiri Hanya Angka)
                    </label>
                    <textarea
                        rows="5"
                        wire:model="newDutyActivity"
                        placeholder="Kosongkan jika di kotak kiri sudah memakai format '6-9: Uraian Kegiatan'. Hanya diisi jika kotak kiri hanya ditulis '6-9, 10-12'."
                        style="width: 100%; padding: 0.6rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(245,158,11,0.5); background: transparent; font-size: 0.85rem; line-height: 1.55;"
                    ></textarea>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end;">
                <x-filament::button color="warning" icon="heroicon-o-arrows-pointing-in" wire:click="applyDynamicDutyRange" wire:loading.attr="disabled">
                    Gabungkan ke Laporan
                </x-filament::button>
            </div>
        </div>
    @endif

    @if (empty($dailyEntries))
        <div style="padding: 2rem; text-align: center; border-radius: 0.75rem; border: 1px dashed rgba(148,163,184,0.5);">
            <p style="font-size: 0.85rem; opacity: 0.75; margin: 0;">
                Belum ada uraian harian yang digenerate. Silakan kembali ke Tahap 1 atau Tahap 2 untuk menjalankan generate AI.
            </p>
        </div>
    @else
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            @foreach ($dailyEntries as $index => $entry)
                @include('filament.pages.ekinerja-steps.partials.step-3-entry-card', [
                    'index' => $index,
                    'entry' => $entry,
                ])
            @endforeach
        </div>

        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding-top: 1rem; border-top: 1px solid rgba(148,163,184,0.25);">
            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                <x-filament::button color="gray" wire:click="goToStep(2)">← Kembali ke Tahap 2</x-filament::button>
                <x-filament::button color="warning" icon="heroicon-o-bookmark" wire:click="saveDraft" wire:loading.attr="disabled">
                    Simpan Draf
                </x-filament::button>
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                @if ($this->unfilledEntriesCount > 0)
                    <x-filament::button color="info" icon="heroicon-o-sparkles" wire:click="generateNextBatchNarrative" wire:loading.attr="disabled">
                        Generate 7 Hari Berikutnya (AI)
                    </x-filament::button>
                @endif

                <x-filament::button color="primary" icon="heroicon-o-document-magnifying-glass" wire:click="runStep4GenerateEvidence" wire:loading.attr="disabled">
                    Lanjut Tahap 4: Generate Bukti Fisik
                </x-filament::button>
            </div>
        </div>
    @endif
</div>
