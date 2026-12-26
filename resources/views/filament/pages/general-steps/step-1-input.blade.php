<x-filament::section>
    <x-slot name="heading">Tahap 1: Input Dokumen, Spreadsheet, Gambar, atau Teks Mentah</x-slot>
    <x-slot name="description">
        Unggah file (PDF, Word, Excel, CSV, TXT, atau Gambar JPG/PNG/WEBP) untuk dibaca otomatis ke kotak pratinjau di bawah, atau klik tombol Contoh di atas.
    </x-slot>

    <div style="display: flex; flex-direction: column; gap: 1rem;">
        <div>
            <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.35rem;">
                Judul Dokumen / Laporan Analisis (Opsional — Otomatis Dirumuskan AI Jika Kosong)
            </label>
            <input
                type="text"
                wire:model.blur="documentTitle"
                placeholder="Kosongkan agar AI merumuskan judul otomatis dari isi dokumen/gambar Anda..."
                style="width: 100%; padding: 0.55rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.5); background: transparent; font-size: 0.9rem;"
            />
            @error('documentTitle')
                <p style="font-size: 0.78rem; color: #dc2626; margin-top: 0.25rem;">{{ $message }}</p>
            @enderror
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
            {{-- Kotak Upload File & Gambar Modern --}}
            <div style="padding: 1rem; border-radius: 0.75rem; border: 1.5px dashed rgba(79,70,229,0.55); background: rgba(79,70,229,0.04); display: flex; flex-direction: column; gap: 0.55rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                    <span style="font-size: 0.85rem; font-weight: 700;">
                        File Dokumen / Gambar (Maks 10MB)
                    </span>
                    <span style="font-size: 0.7rem; font-weight: 600; padding: 0.15rem 0.5rem; border-radius: 9999px; background: rgba(79,70,229,0.12); color: #4f46e5;">
                        Auto-OCR &amp; Extract
                    </span>
                </div>

                <label style="display: inline-flex; align-items: center; justify-content: center; gap: 0.45rem; padding: 0.55rem 0.9rem; border-radius: 0.5rem; background: #4f46e5; color: #ffffff; font-size: 0.82rem; font-weight: 600; cursor: pointer; width: fit-content; box-shadow: 0 1px 2px rgba(0,0,0,0.12);">
                    <x-heroicon-o-arrow-up-tray style="width: 1rem; height: 1rem;" />
                    <span>Pilih File dari Komputer</span>
                    <input
                        type="file"
                        wire:model="uploadedFile"
                        accept=".pdf,.docx,.doc,.xlsx,.csv,.txt,.md,.jpg,.jpeg,.png,.webp"
                        style="display: none;"
                    />
                </label>

                <p style="font-size: 0.74rem; opacity: 0.75; margin: 0;">
                    Format didukung: <strong>PDF, DOCX, DOC, XLSX, CSV, TXT, MD, JPG, PNG, WEBP</strong>.
                </p>

                <div wire:loading wire:target="uploadedFile,applyStatisticalImageSample" style="font-size: 0.78rem; color: #4f46e5; font-weight: 600;">
                    Sedang mengunggah &amp; membaca isi file dengan AI...
                </div>

                @error('uploadedFile')
                    <p style="font-size: 0.78rem; color: #dc2626; margin: 0; font-weight: 600;">{{ $message }}</p>
                @enderror

                @if ($this->uploadedFile)
                    <div style="margin-top: 0.25rem; padding: 0.5rem 0.65rem; border-radius: 0.45rem; border: 1px solid rgba(22,163,74,0.35); background: rgba(22,163,74,0.06); font-size: 0.78rem;">
                        <div style="font-weight: 600; color: #15803d;">
                            File terunggah: {{ $this->uploadedFile->getClientOriginalName() }}
                        </div>
                        @if (in_array(strtolower($this->uploadedFile->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'webp'], true))
                            <img
                                src="{{ $this->uploadedFile->temporaryUrl() }}"
                                alt="Pratinjau Gambar Dokumen"
                                style="margin-top: 0.5rem; max-height: 170px; border-radius: 0.4rem; border: 1px solid rgba(148,163,184,0.45);"
                            />
                        @endif
                    </div>
                @elseif (! empty($this->sampleImagePath) && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->sampleImagePath))
                    <div style="margin-top: 0.25rem;">
                        <div style="font-size: 0.72rem; font-weight: 600; color: #4f46e5; margin-bottom: 0.25rem;">
                            Pratinjau Gambar Sumber:
                        </div>
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($this->sampleImagePath) }}"
                            alt="Gambar Sumber"
                            style="max-height: 180px; border-radius: 0.4rem; border: 1px solid rgba(148,163,184,0.45);"
                        />
                    </div>
                @endif
            </div>

            <div>
                <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.35rem;">
                    Fokus / Pertanyaan Khusus Analisis (Opsional)
                </label>
                <input
                    type="text"
                    wire:model.blur="userFocus"
                    placeholder="Contoh: Analisa tren data, bedah celah regulasi, atau kupas alur visual"
                    style="width: 100%; padding: 0.55rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.5); background: transparent; font-size: 0.875rem;"
                />
            </div>
        </div>

        <div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                <label style="font-size: 0.85rem; font-weight: 600;">
                    Konten Teks / Hasil Pembacaan Visual (Dapat Diedit Sebelum Dianalisa)
                </label>
                @if (trim($this->inputText) !== '')
                    <span style="font-size: 0.75rem; opacity: 0.75;">
                        {{ number_format(mb_strlen($this->inputText)) }} karakter terbaca
                    </span>
                @endif
            </div>
            <textarea
                rows="10"
                wire:model.blur="inputText"
                placeholder="Isi teks dokumen atau hasil pembacaan gambar (OCR/Diagram/Statistik) akan otomatis muncul di sini..."
                style="width: 100%; padding: 0.65rem 0.8rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.5); background: transparent; font-size: 0.875rem; line-height: 1.55;"
            ></textarea>
            @error('inputText')
                <p style="font-size: 0.78rem; color: #dc2626; margin-top: 0.25rem;">{{ $message }}</p>
            @enderror
        </div>

        <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
            <x-filament::button color="warning" icon="heroicon-o-bookmark" wire:click="saveDraft" wire:loading.attr="disabled">
                Simpan Draf
            </x-filament::button>

            <x-filament::button
                color="primary"
                icon="heroicon-o-sparkles"
                wire:click="runStep2Analyze"
                wire:loading.attr="disabled"
                wire:target="runStep2Analyze"
            >
                <span wire:loading.remove wire:target="runStep2Analyze">Lanjut Tahap 2: Analisa Substansi &amp; Susun Kerangka</span>
                <span wire:loading wire:target="runStep2Analyze">Menganalisis Substansi Dokumen...</span>
            </x-filament::button>
        </div>
    </div>
</x-filament::section>
