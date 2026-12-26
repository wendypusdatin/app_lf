<x-filament-panels::page>
    <style>
        .ekinerja-preview table { width: 100%; border-collapse: collapse; margin: 0.75rem 0; font-size: 0.84rem; }
        .ekinerja-preview th, .ekinerja-preview td { border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.55rem 0.65rem; text-align: left; vertical-align: top; }
        .ekinerja-preview th { background: rgba(79, 70, 229, 0.08); font-weight: 700; }
    </style>

    <div style="display: flex; flex-direction: column; gap: 1.5rem;">

        {{-- BAGIAN 1: UPLOAD DOKUMEN ATAU TEMPEL TEKS --}}
        <x-filament::section>
            <x-slot name="heading">
                1. Unggah Dokumen Laporan yang Sudah Ada (Word / PDF / Teks)
            </x-slot>
            <x-slot name="description">
                Unggah file laporan bulanan eKinerja Anda (.pdf, .docx, .doc, .txt, .md) atau tempelkan teksnya untuk diaudit bentuknya dan disusun ulang oleh Gemini AI.
            </x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                <div style="padding: 1rem; border-radius: 0.75rem; border: 1px dashed rgba(79, 70, 229, 0.5); background: rgba(79, 70, 229, 0.04);">
                    <label style="display: block; font-size: 0.825rem; font-weight: 700; margin-bottom: 0.4rem;">Opsi A: Upload File Dokumen (Maks. 10 MB)</label>
                    <input type="file" wire:model="uploadedDocument" accept=".pdf,.docx,.doc,.txt,.md" style="width: 100%; font-size: 0.85rem;" />
                    <div wire:loading wire:target="uploadedDocument" style="font-size: 0.78rem; color: #4f46e5; margin-top: 0.35rem; font-weight: 600;">
                        Mengunggah file ke server...
                    </div>
                    @error('uploadedDocument')
                        <div style="font-size: 0.78rem; color: #dc2626; margin-top: 0.3rem;">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label style="display: block; font-size: 0.825rem; font-weight: 700; margin-bottom: 0.4rem;">Opsi B: Atau Tempelkan Teks Dokumen Langsung</label>
                    <textarea rows="4" wire:model="pastedContent" placeholder="Salin dan tempel isi dokumen laporan Anda di sini jika tidak mengunggah file..." style="width: 100%; padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem;"></textarea>
                </div>
            </div>

            <div style="margin-bottom: 1.25rem;">
                <label style="display: block; font-size: 0.825rem; font-weight: 600; margin-bottom: 0.3rem;">Arahan Tambahan untuk Revisi AI (Opsional)</label>
                <input type="text" wire:model="customInstruction" placeholder="Contoh: Pertahankan format tabel aslinya, hapus tanggal Sabtu & Minggu jika ada, dan pertajam uraian teknis serta nama bukti dukungnya." style="width: 100%; padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem;" />
            </div>

            <x-filament::button
                icon="heroicon-o-sparkles"
                wire:click="analyzeAndRegenerate"
                wire:loading.attr="disabled"
                wire:target="analyzeAndRegenerate, uploadedDocument"
            >
                <span wire:loading.remove wire:target="analyzeAndRegenerate">Analisa Bentuk Dokumen, Beri Rekomendasi & Generate Ulang</span>
                <span wire:loading wire:target="analyzeAndRegenerate">AI Sedang Menganalisis & Menyusun Ulang Dokumen...</span>
            </x-filament::button>
        </x-filament::section>

        {{-- BAGIAN 2: HASIL ANALISIS BENTUK & REKOMENDASI PERBAIKAN --}}
        @if ($this->detectedFormatSummary !== '')
            <x-filament::section>
                <x-slot name="heading">
                    2. Hasil Identifikasi Bentuk Dokumen & Rekomendasi Perbaikan AI
                </x-slot>

                <div style="padding: 0.85rem 1rem; border-radius: 0.65rem; border-left: 4px solid #4f46e5; background: rgba(79, 70, 229, 0.06); margin-bottom: 1rem; font-size: 0.875rem; line-height: 1.6;">
                    <strong>Identifikasi Struktur & Pola Dokumen Asli:</strong><br>
                    {{ $this->detectedFormatSummary }}
                </div>

                <div class="fi-prose ekinerja-preview max-w-none text-sm leading-relaxed">
                    {!! $this->auditRecommendationsHtml !!}
                </div>
            </x-filament::section>
        @endif

        {{-- BAGIAN 3: LAPORAN BARU HASIL GENERATE ULANG AI --}}
        @if ($this->regeneratedReportHtml !== '')
            <x-filament::section>
                <x-slot name="heading">
                    3. Dokumen Laporan eKinerja Baru (Hasil Penyempurnaan AI)
                </x-slot>

                <x-slot name="afterHeader">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <x-filament::button size="sm" color="success" icon="heroicon-o-document-text" wire:click="downloadImprovedWord">
                            Unduh Word Revisi (.doc)
                        </x-filament::button>

                        <x-filament::button size="sm" color="gray" icon="heroicon-o-arrow-down-tray" wire:click="downloadImprovedMarkdown">
                            Unduh Markdown (.md)
                        </x-filament::button>
                    </div>
                </x-slot>

                <div class="fi-prose ekinerja-preview max-w-none text-sm leading-relaxed" style="padding: 0.5rem 0; overflow-x: auto;">
                    {!! $this->regeneratedReportHtml !!}
                </div>
            </x-filament::section>
        @endif

    </div>
</x-filament-panels::page>
