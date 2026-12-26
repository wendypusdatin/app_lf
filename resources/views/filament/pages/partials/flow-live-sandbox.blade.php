<x-filament::section>
    <x-slot name="heading">
        4. Sandbox Simulasi Langsung (Uji Cara Kerja Otak Gemini AI)
    </x-slot>
    <x-slot name="description">
        Pilih contoh kasus berita di bawah atau ubah teksnya, lalu klik "Jalankan Simulasi Analisis AI" untuk melihat bagaimana AI mengubah teks mentah menjadi klasifikasi terstruktur.
    </x-slot>

    <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem;">
        <x-filament::button size="xs" :color="$selectedPreset === 'kemensos_negatif' ? 'primary' : 'gray'" wire:click="applyPreset('kemensos_negatif')">
            Contoh: Kemensos DTKS (Negatif)
        </x-filament::button>
        <x-filament::button size="xs" :color="$selectedPreset === 'kemensos_positif' ? 'primary' : 'gray'" wire:click="applyPreset('kemensos_positif')">
            Contoh: Bansos & Sekolah Rakyat (Positif)
        </x-filament::button>
        <x-filament::button size="xs" :color="$selectedPreset === 'gov_mbg' ? 'primary' : 'gray'" wire:click="applyPreset('gov_mbg')">
            Contoh: Makan Bergizi Gratis / MBG
        </x-filament::button>
        <x-filament::button size="xs" :color="$selectedPreset === 'gov_kopdes' ? 'primary' : 'gray'" wire:click="applyPreset('gov_kopdes')">
            Contoh: Koperasi Desa Merah Putih
        </x-filament::button>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
            <div>
                <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem;">Input Judul Berita Simulasi:</label>
                <input type="text" wire:model="sandboxTitle" style="width: 100%; padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); background: transparent; font-size: 0.875rem;" />
            </div>

            <div>
                <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem;">Input Narasi Berita:</label>
                <textarea rows="5" wire:model="sandboxContent" style="width: 100%; padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); background: transparent; font-size: 0.875rem;"></textarea>
            </div>

            <div>
                <x-filament::button
                    size="sm"
                    icon="heroicon-o-play"
                    wire:click="runLiveSandboxTest"
                    wire:loading.attr="disabled"
                    wire:target="runLiveSandboxTest"
                >
                    <span wire:loading.remove wire:target="runLiveSandboxTest">Jalankan Simulasi Analisis AI</span>
                    <span wire:loading wire:target="runLiveSandboxTest">Memproses Gemini AI...</span>
                </x-filament::button>
            </div>
        </div>

        <div style="padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.35); background: rgba(15, 23, 42, 0.04);">
            <div style="font-size: 0.8rem; font-weight: 700; margin-bottom: 0.5rem;">Output JSON Terstruktur dari Gemini AI:</div>
            @if (! empty($sandboxResult))
                <pre style="font-size: 0.78rem; white-space: pre-wrap; word-break: break-word; line-height: 1.5; max-height: 260px; overflow-y: auto;">{{ json_encode($sandboxResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            @else
                <p style="font-size: 0.825rem; opacity: 0.75; padding-top: 2rem; text-align: center;">
                    Klik tombol <strong>Jalankan Simulasi Analisis AI</strong> di sebelah kiri untuk melihat hasil ekstraksi JSON real-time.
                </p>
            @endif
        </div>
    </div>
</x-filament::section>
