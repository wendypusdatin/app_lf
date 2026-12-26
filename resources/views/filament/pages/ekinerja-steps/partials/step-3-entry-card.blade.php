@php
    $cardShots = [];
    if (! empty($entry['screenshots']) && is_array($entry['screenshots'])) {
        foreach ($entry['screenshots'] as $s) {
            $p = (string) ($s['path'] ?? '');
            if ($p !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($p)) {
                $cardShots[] = [
                    'path' => $p,
                    'caption' => (string) ($s['caption'] ?? ''),
                ];
            }
        }
    } elseif (! empty($entry['screenshot_path'])) {
        $p = (string) $entry['screenshot_path'];
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($p)) {
            $cardShots[] = [
                'path' => $p,
                'caption' => (string) ($entry['screenshot_caption'] ?? ''),
            ];
        }
    }
@endphp

<div wire:key="daily-entry-{{ $index }}" style="padding: 1.15rem; border-radius: 0.75rem; border: 1px solid {{ ($entry['is_duty'] ?? false) ? 'rgba(245,158,11,0.5)' : 'rgba(148,163,184,0.35)' }}; background: {{ ($entry['is_duty'] ?? false) ? 'rgba(245,158,11,0.03)' : 'transparent' }}; display: flex; flex-direction: column; gap: 0.85rem;">
    {{-- Header Tanggal & Status --}}
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; padding-bottom: 0.65rem; border-bottom: 1px solid rgba(148,163,184,0.2);">
        <div style="display: flex; align-items: center; gap: 0.65rem;">
            <span style="display: inline-flex; align-items: center; justify-content: center; width: 1.75rem; height: 1.75rem; border-radius: 9999px; font-size: 0.8rem; font-weight: 700; background: rgba(79,70,229,0.12); color: #4f46e5;">
                {{ $index + 1 }}
            </span>
            <div>
                <h4 style="font-weight: 700; font-size: 0.92rem; margin: 0;">
                    {{ $entry['day_label'] ?? $entry['date'] }}
                    @if (($entry['is_duty'] ?? false) && !empty($entry['range_short']))
                        <span style="color: #d97706;">({{ $entry['range_short'] }})</span>
                    @endif
                </h4>
                <p style="font-size: 0.78rem; opacity: 0.75; margin: 0.1rem 0 0 0;">
                    RHK Acuan: {{ $entry['rhk_reference'] ?: 'Menunggu Generate Batch AI' }}
                </p>
            </div>
        </div>

        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.4rem;">
            @if ($entry['is_duty'] ?? false)
                <span style="padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background: rgba(245,158,11,0.16); color: #b45309;">
                    Tugas Kedinasan (Gabungan Cloud)
                </span>
            @else
                <x-filament::button
                    color="gray"
                    size="xs"
                    icon="heroicon-o-arrow-path"
                    wire:click="regenerateSingleEntryNarrative({{ $index }})"
                    wire:loading.attr="disabled"
                    wire:target="regenerateSingleEntryNarrative({{ $index }})"
                >
                    <span wire:loading.remove wire:target="regenerateSingleEntryNarrative({{ $index }})">
                        {{ trim((string) ($entry['narrative'] ?? '')) === '' ? 'Generate Uraian (AI)' : 'Generate Ulang Uraian' }}
                    </span>
                    <span wire:loading wire:target="regenerateSingleEntryNarrative({{ $index }})">
                        Menyusun Uraian...
                    </span>
                </x-filament::button>
            @endif
        </div>
    </div>

    {{-- Narasi Uraian Pekerjaan (Lebar 100% Penuh) --}}
    <div style="width: 100%;">
        <label style="display: block; font-size: 0.78rem; font-weight: 600; margin-bottom: 0.35rem; opacity: 0.85;">
            {{ ($entry['is_duty'] ?? false) ? 'Uraian Kegiatan Tugas Kedinasan (Dapat Diedit Langsung)' : 'Uraian Pekerjaan Teknis Harian (Bertahap Per Paragraf)' }}
        </label>
        <textarea
            wire:model.blur="dailyEntries.{{ $index }}.narrative"
            rows="{{ ($entry['is_duty'] ?? false) ? 3 : 8 }}"
            placeholder="{{ ($entry['is_duty'] ?? false) ? 'Contoh: Melaksanakan kegiatan Monitoring dan Evaluasi Terpadu Jaringan Komunikasi Data...' : 'Belum terisi. Klik tombol Generate 7 Hari Berikutnya (AI) di atas atau Generate Uraian (AI) pada kartu ini.' }}"
            style="width: 100%; padding: 0.65rem 0.85rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.875rem; line-height: 1.65;"
        ></textarea>

        {{-- Kotak Arahan Khusus + Tombol Tambah Paragraf Pendalaman (AI) --}}
        @if (! ($entry['is_duty'] ?? false))
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin-top: 0.55rem;">
                <input
                    type="text"
                    wire:model.defer="entryDeepenInstructions.{{ $index }}"
                    placeholder="Opsional: Topik paragraf tambahan berikutnya (misal: tuning HPA replika, analisis latensi ingress, atau pengecekan sertifikat TLS)..."
                    style="flex: 1; min-width: 240px; padding: 0.45rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.8rem;"
                />
                <x-filament::button
                    color="info"
                    size="sm"
                    icon="heroicon-o-sparkles"
                    wire:click="deepenSingleEntryNarrative({{ $index }})"
                    wire:loading.attr="disabled"
                    wire:target="deepenSingleEntryNarrative({{ $index }})"
                >
                    <span wire:loading.remove wire:target="deepenSingleEntryNarrative({{ $index }})">
                        + Perdalam Uraian Ini (AI)
                    </span>
                    <span wire:loading wire:target="deepenSingleEntryNarrative({{ $index }})">
                        Menambah Paragraf...
                    </span>
                </x-filament::button>
            </div>
        @endif
    </div>

    {{-- Output / Bukti Dukung (Lebar 100% Penuh) --}}
    <div style="width: 100%;">
        <label style="display: block; font-size: 0.78rem; font-weight: 600; margin-bottom: 0.35rem; opacity: 0.85;">
            Output / Bukti Dukung
        </label>
        @if ($entry['is_duty'] ?? false)
            <input
                type="text"
                readonly
                value="{{ \App\Services\Ekinerja\EkinerjaStepAiService::DUTY_OUTPUT_TEXT }}"
                style="width: 100%; padding: 0.55rem 0.8rem; border-radius: 0.5rem; border: 1px solid rgba(245,158,11,0.45); background: rgba(245,158,11,0.08); font-size: 0.85rem; font-weight: 600;"
            />
        @else
            <input
                type="text"
                wire:model.blur="dailyEntries.{{ $index }}.output_doc"
                style="width: 100%; padding: 0.55rem 0.8rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem;"
            />
        @endif
    </div>
    {{-- Slot Generate Screenshot Dinamis / Upload Manual (Khusus Hari Kerja Reguler) --}}
    @if (! ($entry['is_duty'] ?? false))
        <div style="padding-top: 0.75rem; border-top: 1px dashed rgba(148,163,184,0.35);">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                <div>
                    <p style="font-size: 0.8rem; font-weight: 600; margin: 0 0 0.15rem 0;">
                        Dokumentasi Screenshot Bukti Pekerjaan ({{ count($cardShots) }} Gambar Terlampir — Otomatis Masuk ke PDF &amp; Word)
                    </p>
                    <p style="font-size: 0.76rem; opacity: 0.75; margin: 0;">
                        AI merakit tampilan antarmuka resmi yang sinkron dengan angka metrik pada uraian di atas.
                    </p>
                </div>

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.45rem; width: 100%;">
                    <select
                        wire:model="entryScreenshotThemes.{{ $index }}"
                        style="padding: 0.35rem 0.6rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.75rem; font-weight: 600;"
                    >
                        <option value="auto">Tema: Auto (Asli Software)</option>
                        <option value="light">Tema: Terang / Putih (Light)</option>
                        <option value="dark">Tema: Gelap (Dark)</option>
                    </select>

                    <input
                        type="text"
                        wire:model.defer="entryScreenshotHints.{{ $index }}"
                        placeholder="Acuan tools official (misal: Grafana Official - Node Exporter, Kubernetes Pods, Zabbix, Metabase)..."
                        style="flex: 1; min-width: 240px; padding: 0.36rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.75rem;"
                    />

                    <x-filament::button
                        color="success"
                        size="xs"
                        icon="heroicon-o-sparkles"
                        wire:click="generateEntryScreenshotAi({{ $index }})"
                        wire:loading.attr="disabled"
                        wire:target="generateEntryScreenshotAi({{ $index }})"
                    >
                        <span wire:loading.remove wire:target="generateEntryScreenshotAi({{ $index }})">
                            {{ !empty($cardShots) ? '+ Generate Screenshot AI Lagi' : 'Generate Screenshot AI' }}
                        </span>
                        <span wire:loading wire:target="generateEntryScreenshotAi({{ $index }})">
                            Merakit Screenshot AI...
                        </span>
                    </x-filament::button>

                    <label style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.65rem; border-radius: 0.5rem; font-size: 0.75rem; font-weight: 600; cursor: pointer; border: 1px solid rgba(148,163,184,0.45);">
                        <span>+ Tambah Manual</span>
                        <input
                            type="file"
                            accept="image/*"
                            wire:model="entryScreenshots.{{ $index }}"
                            style="display: none;"
                        />
                    </label>
                </div>
            </div>

            <div wire:loading wire:target="entryScreenshots.{{ $index }}" style="margin-top: 0.4rem; font-size: 0.78rem; font-weight: 600; color: #4f46e5;">
                Mengunggah screenshot manual...
            </div>

            @error("entryScreenshots.{$index}")
                <p style="margin-top: 0.35rem; font-size: 0.78rem; color: #dc2626;">{{ $message }}</p>
            @enderror

            @if (!empty($cardShots))
                <div style="margin-top: 0.85rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 0.85rem;">
                    @foreach ($cardShots as $shotIdx => $shot)
                        @php
                            $shotPath = (string) ($shot['path'] ?? '');
                            $isSvg = str_ends_with(strtolower($shotPath), '.svg') && \Illuminate\Support\Facades\Storage::disk('public')->exists($shotPath);
                            $imgSrc = $isSvg
                                ? 'data:image/svg+xml;base64,' . base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($shotPath))
                                : \Illuminate\Support\Facades\Storage::disk('public')->url($shotPath);
                        @endphp

                        <div wire:key="shot-{{ $index }}-{{ $shotIdx }}-{{ md5($shotPath) }}" style="padding: 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.35); display: flex; flex-direction: column; gap: 0.55rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                                <span style="font-size: 0.75rem; font-weight: 700; color: #0284c7;">
                                    Bukti #{{ $shotIdx + 1 }}
                                </span>
                                <x-filament::button color="danger" size="xs" icon="heroicon-o-trash" wire:click="removeEntryScreenshot({{ $index }}, {{ $shotIdx }})">
                                    Hapus
                                </x-filament::button>
                            </div>

                            <img
                                src="{{ $imgSrc }}"
                                alt="Screenshot Bukti #{{ $shotIdx + 1 }}"
                                style="width: 100%; aspect-ratio: 16 / 9; height: auto; object-fit: cover; border-radius: 0.4rem; border: 1px solid rgba(148,163,184,0.4);"
                            />

                            @if (! empty($entry['screenshots'][$shotIdx]))
                                <input
                                    type="text"
                                    wire:model.blur="dailyEntries.{{ $index }}.screenshots.{{ $shotIdx }}.caption"
                                    style="width: 100%; padding: 0.4rem 0.6rem; border-radius: 0.4rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.78rem;"
                                />
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
