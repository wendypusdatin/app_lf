<x-filament::section>
    <x-slot name="heading">Tahap 2: Rincian Teknis Pekerjaan & Dokumen Bukti Dukung</x-slot>
    <x-slot name="description">Anda bebas mengetik sendiri rincian teknis & dokumen output di bawah ini, atau gunakan tombol "Isi via AI" pada masing-masing RHK.</x-slot>

    <div style="display: flex; flex-direction: column; gap: 1rem; margin-bottom: 1.25rem;">
        @foreach ($this->rhkItems as $i => $item)
            <div style="padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(79,70,229,0.3);">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.65rem;">
                    <div style="font-weight: 700; font-size: 0.85rem; color: #4f46e5;">
                        RHK #{{ $i + 1 }}: {{ $item['rhk_title'] }}
                    </div>
                    <div style="display: flex; gap: 0.4rem;">
                        <x-filament::button size="xs" color="info" icon="heroicon-o-sparkles" wire:click="generateSingleRhkDetailAi({{ $i }})" wire:loading.attr="disabled">
                            Isi via AI
                        </x-filament::button>
                        <x-filament::button size="xs" color="gray" icon="heroicon-o-x-mark" wire:click="clearSingleRhkDetail({{ $i }})">
                            Kosongkan
                        </x-filament::button>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 0.85rem;">
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">Detail Teknis Pekerjaan (Parameter, Pengecekan & SOP) *</label>
                        <textarea rows="5" wire:model="rhkItems.{{ $i }}.work_details" placeholder="Ketik sendiri rincian teknis pekerjaan, parameter pengecekan, dan standar SOP yang dilakukan..." style="width: 100%; padding: 0.55rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem;"></textarea>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">Nama Dokumen Output / Bukti Fisik</label>
                        <textarea rows="5" wire:model="rhkItems.{{ $i }}.output_doc" placeholder="Contoh: Laporan Monitoring Sistem, Log Audit Keamanan, atau Surat Tugas dan Dokumen Laporan terlampir / ada di dalam cloud ini..." style="width: 100%; padding: 0.55rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem;"></textarea>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; padding-top: 0.75rem; border-top: 1px solid rgba(148,163,184,0.25);">
        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
            <x-filament::button color="gray" wire:click="goToStep(1)">← Kembali ke Tahap 1</x-filament::button>
            <x-filament::button color="warning" icon="heroicon-o-bookmark" wire:click="saveDraft" wire:loading.attr="disabled">
                Simpan Draf
            </x-filament::button>
        </div>

        <x-filament::button icon="heroicon-o-sparkles" wire:click="runStep3GenerateNarrative" wire:loading.attr="disabled">
            Lanjut Tahap 3: Generate Uraian Harian Komprehensif
        </x-filament::button>
    </div>
</x-filament::section>
