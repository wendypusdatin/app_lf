<div>
    <x-filament-panels::header
        :actions="$actions"
        :breadcrumbs="$this->getBreadcrumbs()"
        :heading="$this->getHeading()"
        :subheading="$this->getSubheading()"
    />

    {{-- Indikator Loading Aktif Saat Proses Penarikan & Analisis Berjalan --}}
    <div wire:loading wire:target="mountAction,callMountedAction" style="margin-top: 1rem;">
        <x-filament::section>
            <div style="display: flex; align-items: center; gap: 0.75rem; color: #2563eb; font-weight: 600; font-size: 0.9rem;">
                <x-filament::loading-indicator style="width: 1.25rem; height: 1.25rem;" />
                <span>Sedang menarik RSS / Google Trends dan menganalisis sentimen dengan Gemini AI... Mohon tunggu hingga selesai.</span>
            </div>
        </x-filament::section>
    </div>

    {{-- Panel Laporan Progress Berhasil / Gagal --}}
    @if (! empty($syncSummary))
        <div style="margin-top: 1rem;">
            <x-filament::section>
                <x-slot name="heading">
                    Status Hasil Penarikan & Analisis AI
                </x-slot>

                <x-slot name="headerEnd">
                    <x-filament::button
                        size="xs"
                        color="gray"
                        icon="heroicon-o-x-mark"
                        wire:click="clearSyncProgress"
                    >
                        Tutup Log
                    </x-filament::button>
                </x-slot>

                {{-- Ringkasan Angka & Progress Bar Visual --}}
                <div style="display: flex; flex-wrap: wrap; gap: 1rem; margin-bottom: 0.75rem; font-size: 0.875rem;">
                    <span style="padding: 0.25rem 0.75rem; border-radius: 9999px; background-color: #dcfce7; color: #166534; font-weight: 600;">
                        Berhasil Dianalisis: {{ $syncSummary['analyzed'] ?? 0 }}
                    </span>

                    <span style="padding: 0.25rem 0.75rem; border-radius: 9999px; background-color: #fee2e2; color: #991b1b; font-weight: 600;">
                        Gagal: {{ $syncSummary['failed'] ?? 0 }}
                    </span>

                    <span style="padding: 0.25rem 0.75rem; border-radius: 9999px; background-color: #fef3c7; color: #92400e; font-weight: 600;">
                        Dilewati (Duplikat): {{ $syncSummary['skipped'] ?? 0 }}
                    </span>
                </div>

                {{-- Rincian Per Item Berita --}}
                <div style="display: flex; flex-direction: column; gap: 0.5rem; max-height: 260px; overflow-y: auto;">
                    @forelse ($syncLogs as $item)
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.25); font-size: 0.8125rem;">
                            <div style="min-width: 0; flex: 1;">
                                <span style="font-weight: 600;">[{{ $item['source'] }}]</span>
                                <span>{{ $item['title'] }}</span>
                                <div style="opacity: 0.8; margin-top: 0.15rem;">
                                    {{ $item['detail'] }}
                                </div>
                            </div>

                            <div>
                                @if ($item['status'] === 'success')
                                    <x-filament::badge color="success">BERHASIL</x-filament::badge>
                                @elseif ($item['status'] === 'failed')
                                    <x-filament::badge color="danger">GAGAL</x-filament::badge>
                                @else
                                    <x-filament::badge color="warning">DUPLIKAT</x-filament::badge>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p style="font-size: 0.8125rem; opacity: 0.75;">Tidak ada item baru pada feed saat ini.</p>
                    @endforelse
                </div>
            </x-filament::section>
        </div>
    @endif
</div>
