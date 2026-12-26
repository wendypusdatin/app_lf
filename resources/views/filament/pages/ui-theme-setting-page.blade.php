<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">

        {{-- BAGIAN 1: MASTER PALET GRADASI --}}
        <x-filament::section>
            <x-slot name="heading">
                1. Master Palet Gradasi Warna (Tabel `ui_theme_presets`)
            </x-slot>
            <x-slot name="description">
                Koleksi palet warna gradasi yang dapat dipasang ke setiap kartu statistik, grafik, maupun kotak alur sistem.
            </x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 0.75rem; margin-bottom: 1.25rem;">
                @foreach ($this->presetsList as $preset)
                    <div style="padding: 0.85rem; border-radius: 0.75rem; color: #ffffff; background: linear-gradient(135deg, {{ $preset['color_start'] }}, {{ $preset['color_end'] }}); box-shadow: 0 4px 12px rgba(0,0,0,0.14);">
                        <div style="font-weight: 700; font-size: 0.85rem;">{{ $preset['name'] }}</div>
                        <div style="font-size: 0.72rem; opacity: 0.9;">{{ $preset['color_start'] }} → {{ $preset['color_end'] }}</div>
                    </div>
                @endforeach
            </div>

            <div style="display: flex; flex-wrap: wrap; align-items: end; gap: 0.75rem; padding-top: 0.75rem; border-top: 1px solid rgba(148,163,184,0.25);">
                <div style="flex: 1; min-width: 200px;">
                    <label style="display: block; font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">Nama Palet Baru</label>
                    <input type="text" wire:model="newPresetName" placeholder="Contoh: Tosca & Biru Laut" style="width: 100%; padding: 0.45rem 0.7rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem;" />
                </div>
                <div>
                    <label style="display: block; font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">Warna Awal</label>
                    <input type="color" wire:model="newColorStart" style="height: 36px; width: 64px; border-radius: 0.4rem; cursor: pointer;" />
                </div>
                <div>
                    <label style="display: block; font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">Warna Akhir</label>
                    <input type="color" wire:model="newColorEnd" style="height: 36px; width: 64px; border-radius: 0.4rem; cursor: pointer;" />
                </div>
                <x-filament::button size="sm" color="gray" icon="heroicon-o-plus" wire:click="addPreset">
                    Tambah Palet
                </x-filament::button>
            </div>
        </x-filament::section>

        {{-- BAGIAN 2: PEMETAAN RELASI PALET & EFEK GERAK MOUSE --}}
        <x-filament::section>
            <x-slot name="heading">
                2. Pemetaan Warna Gradasi Otomatis per Kartu, Grafik & Efek Hover
            </x-slot>
            <x-slot name="description">
                Setiap target di bawah ini otomatis mendapat warna berbeda. Anda juga dapat memilih palet dan gaya tampilannya secara bebas.
            </x-slot>

            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1rem; padding: 0.75rem; border-radius: 0.65rem; border: 1px solid rgba(148,163,184,0.3);">
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 600; font-size: 0.875rem;">
                    <input type="checkbox" wire:model="enable_hover_lift" />
                    <span>Aktifkan Efek Gerak Mouse (Kartu Melayang & Bayangan Saat Disorot)</span>
                </label>

                <x-filament::button size="xs" color="warning" icon="heroicon-o-sparkles" wire:click="shuffleAllDistinctColors">
                    Pasangkan Warna Berbeda Otomatis
                </x-filament::button>
            </div>

            <div style="overflow-x: auto; margin-bottom: 1.25rem;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 2px solid rgba(148,163,184,0.35);">
                            <th style="padding: 0.65rem;">Kelompok</th>
                            <th style="padding: 0.65rem;">Target Kartu / Widget</th>
                            <th style="padding: 0.65rem;">Pilih Palet Gradasi</th>
                            <th style="padding: 0.65rem;">Gaya Tampilan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->assignmentsList as $index => $item)
                            <tr style="border-bottom: 1px solid rgba(148,163,184,0.2);">
                                <td style="padding: 0.6rem; font-weight: 600; opacity: 0.8;">{{ $item['group_name'] }}</td>
                                <td style="padding: 0.6rem; font-weight: 700;">{{ $item['target_label'] }}</td>
                                <td style="padding: 0.6rem;">
                                    <select wire:model="assignmentsList.{{ $index }}.ui_theme_preset_id" style="width: 100%; padding: 0.4rem 0.6rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem;">
                                        @foreach ($this->presetsList as $preset)
                                            <option value="{{ $preset['id'] }}">{{ $preset['name'] }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td style="padding: 0.6rem;">
                                    <select wire:model="assignmentsList.{{ $index }}.render_style" style="width: 100%; padding: 0.4rem 0.6rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem;">
                                        <option value="vivid_gradient">Gradasi Penuh Berwarna (Vivid)</option>
                                        <option value="soft_gradient">Gradasi Lembut (Soft Background)</option>
                                        <option value="accent_border">Aksen Border Atas Tebal</option>
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-filament::button icon="heroicon-o-check" wire:click="saveAssignments">
                Simpan & Terapkan ke Seluruh Aplikasi
            </x-filament::button>
        </x-filament::section>

    </div>
</x-filament-panels::page>
