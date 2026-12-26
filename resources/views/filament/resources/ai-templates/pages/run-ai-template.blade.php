<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        {{-- Zona Input Bahan Mentah & 12 Pilihan Visual/Statistika --}}
        <x-filament::section>
            <x-slot name="heading">{{ $this->record->name }} ({{ $this->record->category }})</x-slot>
            <x-slot name="description">
                Isi bahan mentah di sisi kiri, centang kombinasi grafik statistika/visual yang diinginkan, lalu klik <strong>Jalankan Template (AI)</strong>.
            </x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.25rem;">
                <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                            <label style="font-size: 0.85rem; font-weight: 700;">
                                {{ $this->record->input_data_label ?: 'Bahan Mentah / Data Input ({input_data})' }} *
                            </label>
                            @if (! empty($this->record->input_data_example))
                                <x-filament::button size="xs" color="gray" wire:click="useExampleInput">
                                    Isi Contoh Data
                                </x-filament::button>
                            @endif
                        </div>
                        <textarea
                            wire:model="inputData"
                            rows="6"
                            placeholder="{{ $this->record->input_data_example ?: 'Tempelkan data, catatan, statistik, formasi tim, atau poin masalah di sini...' }}"
                            style="width: 100%; padding: 0.65rem 0.85rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem; line-height: 1.6;"
                        ></textarea>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; margin-bottom: 0.45rem;">
                            Kombinasi Format Output &amp; Grafik Statistika (12 Pilihan):
                        </label>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 0.45rem; font-size: 0.8rem;">
                            @foreach (\App\Services\AiTemplate\AiTemplateVisualPromptBuilder::catalogOptions() as $code => $label)
                                <label style="display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer;">
                                    <input type="checkbox" value="{{ $code }}" wire:model="selectedWidgets" />
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; margin-bottom: 0.35rem;">
                            Kerangka Susunan Bab / Struktur Output (Dapat Diubah Langsung):
                        </label>
                        <textarea
                            wire:model="customStructure"
                            rows="3"
                            placeholder="Kosongkan untuk mengikuti bawaan template atau tulis urutan bab yang diinginkan..."
                            style="width: 100%; padding: 0.55rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.8rem;"
                        ></textarea>
                    </div>

                    <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                        <x-filament::button color="primary" icon="heroicon-o-play" wire:click="executePrompt" wire:loading.attr="disabled" wire:target="executePrompt">
                            <span wire:loading.remove wire:target="executePrompt">Jalankan Template (AI)</span>
                            <span wire:loading wire:target="executePrompt">Sedang Merakit Analisis &amp; Grafik...</span>
                        </x-filament::button>
                        <x-filament::button color="warning" icon="heroicon-o-bookmark" wire:click="saveRunDraft">
                            Simpan Draf
                        </x-filament::button>
                        <x-filament::button color="danger" icon="heroicon-o-arrow-path" wire:click="resetRunDraft" wire:confirm="Bersihkan hasil eksekusi sebelumnya (input tetap dipertahankan)?">
                            Reset Hasil
                        </x-filament::button>
                        <x-filament::button color="gray" tag="a" :href="\App\Filament\Resources\AiTemplates\AiTemplateResource::getUrl('index')">
                            ← Kembali ke Daftar Template
                        </x-filament::button>
                    </div>
                </div>

                <div style="border-left: 3px solid #4f46e5; padding-left: 1rem; font-size: 0.82rem; line-height: 1.6; display: flex; flex-direction: column; gap: 0.65rem;">
                    <div>
                        <strong>Peran AI ({role}):</strong>
                        <p style="margin: 0.15rem 0 0 0; opacity: 0.85;">{{ $this->record->role_prompt ?: '-' }}</p>
                    </div>
                    <div>
                        <strong>Tugas Utama ({task}):</strong>
                        <p style="margin: 0.15rem 0 0 0; opacity: 0.85;">{{ $this->record->task_prompt ?: '-' }}</p>
                    </div>
                    @if (! empty($this->record->input_data_example))
                        <div>
                            <strong>Contoh Bahan Mentah ({input_data}):</strong>
                            <p style="margin: 0.15rem 0 0 0; opacity: 0.85; font-style: italic;">"{{ $this->record->input_data_example }}"</p>
                        </div>
                    @endif
                </div>
            </div>
        </x-filament::section>

        {{-- Zona Output, Pendalaman Lanjutan & Ekspor --}}
        @if (trim($this->resultHtml) !== '')
            <x-filament::section>
                <x-slot name="heading">Hasil Eksekusi Template (Tersimpan Otomatis)</x-slot>

                <div class="fi-prose max-w-none text-sm leading-relaxed" style="padding: 0.5rem 0 1.25rem 0; overflow-x: auto;">
                    {!! $this->resultHtml !!}
                </div>

                <div style="padding-top: 0.85rem; border-top: 1px dashed rgba(148,163,184,0.4); display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1rem;">
                    <label style="font-size: 0.78rem; font-weight: 700; opacity: 0.85;">
                        Pilih Bagian yang Ingin Diperdalam atau Tambah Bab Baru:
                    </label>
                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                        <select
                            wire:model="deepenTargetSection"
                            style="min-width: 260px; max-width: 380px; padding: 0.48rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.8rem; font-weight: 600;"
                        >
                            @foreach ($this->sectionOptions as $secKey => $secLabel)
                                <option value="{{ $secKey }}">{{ $secLabel }}</option>
                            @endforeach
                        </select>

                        <input
                            type="text"
                            wire:model.defer="deepenInstruction"
                            placeholder="Arahan pendalaman (misal: bedah duel lini tengah pada bagian ini)..."
                            style="flex: 1; min-width: 240px; padding: 0.48rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.82rem;"
                        />

                        <x-filament::button color="info" size="sm" icon="heroicon-o-sparkles" wire:click="deepenResult" wire:loading.attr="disabled" wire:target="deepenResult">
                            <span wire:loading.remove wire:target="deepenResult">+ Lanjut Perdalam Hasil (AI)</span>
                            <span wire:loading wire:target="deepenResult">Menambah Pembahasan...</span>
                        </x-filament::button>
                    </div>
                </div>

                <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.5rem; padding-top: 0.75rem; border-top: 1px solid rgba(148,163,184,0.25);">
                    <x-filament::button color="warning" icon="heroicon-o-bookmark" wire:click="saveRunDraft">
                        Simpan Draf Hasil
                    </x-filament::button>

                    <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                        <x-filament::button
                            color="info"
                            icon="heroicon-o-eye"
                            tag="a"
                            :href="route('document.template-preview', ['template' => $this->record->id])"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            View / Pratinjau PDF
                        </x-filament::button>
                        <x-filament::button color="success" icon="heroicon-o-arrow-down-tray" wire:click="downloadResultWord">
                            Unduh Dokumen Word (.doc)
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
