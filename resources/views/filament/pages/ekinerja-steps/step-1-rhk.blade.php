@php
    $quickChips1a = [
        'Pods & Nodes Health',
        'CPU/Memory Limits (HPA)',
        'Rollout Deployment',
        'ConfigMap & Secrets',
        'TLS/SSL & RBAC Hardening',
        'Acunetix / Security Scan',
    ];
    $quickChips1b = [
        'Zabbix NMS Monitoring',
        'ICMP Ping & Packet Loss',
        'Bandwidth Interface (SNMP)',
        'Grafana & Ingress Traffic',
        'API Gateway Latency',
        'Metabase BI Analytics',
    ];
@endphp

<x-filament::section>
    <x-slot name="heading">Tahap 1: Identitas Periode, Peta Cakupan Kerja &amp; Daftar RHK</x-slot>
    <x-slot name="description">Centang paket cakupan kerja nyata Anda (1.a / 1.b) agar AI menyusun butir RHK dan uraian harian yang 100% sesuai pekerjaan Anda di layar.</x-slot>

    {{-- Blok 1: Identitas Pegawai & Periode --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
        <div>
            <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem;">Jabatan Pegawai *</label>
            <input type="text" wire:model="jabatan" style="width: 100%; padding: 0.5rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem;" />
        </div>
        <div>
            <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem;">Tim Kerja</label>
            <input type="text" wire:model="unit_kerja" style="width: 100%; padding: 0.5rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem;" />
        </div>
        <div>
            <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem;">Nama Periode Laporan</label>
            <input type="text" wire:model="period_label" style="width: 100%; padding: 0.5rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem;" />
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.35rem;">
        <div>
            <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem;">Tanggal Mulai</label>
            <input type="date" wire:model="start_date" style="width: 100%; padding: 0.5rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem;" />
        </div>
        <div>
            <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem;">Tanggal Selesai</label>
            <input type="date" wire:model="end_date" style="width: 100%; padding: 0.5rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem;" />
        </div>
        <div>
            <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem;">Tanggal Libur (Dilewati)</label>
            <input type="text" wire:model="holidays_raw" placeholder="Contoh: 25 atau 1, 17-18" style="width: 100%; padding: 0.5rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem;" />
        </div>
        <div>
            <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem;">Tanggal Tugas Kedinasan</label>
            <input type="text" wire:model="duty_dates_raw" placeholder="Contoh: 6-9, 16-19 atau 6, 7, 8" style="width: 100%; padding: 0.5rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem;" />
        </div>
    </div>

    {{-- Blok 2: Tabel Master Paket Cakupan Kerja (Reusable) --}}
    <div style="padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(79,70,229,0.35); background: rgba(79,70,229,0.03); margin-bottom: 1.35rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.5rem;">
            <div>
                <h3 style="font-size: 0.92rem; font-weight: 700; margin: 0;">
                    Tabel Master Paket Cakupan Kerja &amp; Penyelarasan RHK Atasan (Tersimpan &amp; Dipakai Berulang)
                </h3>
                <p style="font-size: 0.78rem; opacity: 0.85; margin: 0.15rem 0 0 0;">
                    Centang cakupan yang dikerjakan bulan ini. Klik kata kunci menu/tools di bawah tiap baris, lalu klik <strong>"Perjelas Cakupan (AI)"</strong> bila ingin merangkai kalimat otomatis.
                </p>
            </div>
            <x-filament::button size="xs" color="gray" icon="heroicon-o-plus" wire:click="addWorkScopeRow">
                + Tambah Paket Cakupan
            </x-filament::button>
        </div>

        <div style="overflow-x: auto; margin-top: 0.75rem;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.82rem;">
                <thead>
                    <tr style="background: rgba(79,70,229,0.08); text-align: left;">
                        <th style="padding: 0.55rem; border: 1px solid rgba(148,163,184,0.35); width: 42px; text-align: center;">Pakai</th>
                        <th style="padding: 0.55rem; border: 1px solid rgba(148,163,184,0.35); min-width: 210px;">RHK Atasan &amp; Fokus Peran Nyata</th>
                        <th style="padding: 0.55rem; border: 1px solid rgba(148,163,184,0.35); min-width: 250px;">Kata Kunci Menu / Tools Layar (Quick Chips)</th>
                        <th style="padding: 0.55rem; border: 1px solid rgba(148,163,184,0.35); min-width: 280px;">Kalimat Cakupan Kerja (Acuan AI)</th>
                        <th style="padding: 0.55rem; border: 1px solid rgba(148,163,184,0.35); width: 44px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->workScopes as $sIdx => $scope)
                        <tr wire:key="work-scope-{{ $sIdx }}" style="vertical-align: top; background: {{ !empty($scope['is_selected']) ? 'transparent' : 'rgba(148,163,184,0.06)' }};">
                            <td style="padding: 0.6rem; border: 1px solid rgba(148,163,184,0.35); text-align: center;">
                                <input
                                    type="checkbox"
                                    wire:model.live="workScopes.{{ $sIdx }}.is_selected"
                                    style="width: 1.05rem; height: 1.05rem; cursor: pointer;"
                                />
                            </td>
                            <td style="padding: 0.6rem; border: 1px solid rgba(148,163,184,0.35);">
                                <label style="display: block; font-size: 0.72rem; font-weight: 700; opacity: 0.75; margin-bottom: 0.2rem;">RHK Atasan Langsung:</label>
                                <input
                                    type="text"
                                    wire:model.blur="workScopes.{{ $sIdx }}.supervisor_rhk"
                                    placeholder="Contoh: 1.a. Pengelolaan Sistem DC & Keamanan Informasi"
                                    style="width: 100%; padding: 0.4rem 0.55rem; border-radius: 0.4rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.8rem; margin-bottom: 0.45rem;"
                                />
                                <label style="display: block; font-size: 0.72rem; font-weight: 700; opacity: 0.75; margin-bottom: 0.2rem;">Fokus Peran Anda:</label>
                                <input
                                    type="text"
                                    wire:model.blur="workScopes.{{ $sIdx }}.role_focus"
                                    placeholder="Contoh: Orkestrasi Kubernetes & Keamanan Aplikasi"
                                    style="width: 100%; padding: 0.4rem 0.55rem; border-radius: 0.4rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.8rem;"
                                />
                            </td>
                            <td style="padding: 0.6rem; border: 1px solid rgba(148,163,184,0.35);">
                                <textarea
                                    rows="2"
                                    wire:model.blur="workScopes.{{ $sIdx }}.keywords"
                                    placeholder="Ketik kata kunci menu/tools atau klik tombol chip di bawah..."
                                    style="width: 100%; padding: 0.4rem 0.55rem; border-radius: 0.4rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.78rem; margin-bottom: 0.4rem;"
                                ></textarea>

                                @php
                                    $isNetworkRow = str_contains(mb_strtolower((string) ($scope['supervisor_rhk'] ?? '')), 'jaringan')
                                        || str_contains(mb_strtolower((string) ($scope['role_focus'] ?? '')), 'trafik')
                                        || $sIdx === 1;
                                    $chipsToRender = $isNetworkRow ? $quickChips1b : $quickChips1a;
                                @endphp

                                <div style="display: flex; flex-wrap: wrap; gap: 0.3rem;">
                                    @foreach ($chipsToRender as $chip)
                                        <button
                                            type="button"
                                            wire:click="appendKeywordChip({{ $sIdx }}, '{{ $chip }}')"
                                            style="padding: 0.18rem 0.45rem; border-radius: 9999px; font-size: 0.7rem; border: 1px solid rgba(79,70,229,0.4); background: rgba(79,70,229,0.08); color: inherit; cursor: pointer;"
                                        >
                                            + {{ $chip }}
                                        </button>
                                    @endforeach
                                </div>
                            </td>
                            <td style="padding: 0.6rem; border: 1px solid rgba(148,163,184,0.35);">
                                <textarea
                                    rows="4"
                                    wire:model.blur="workScopes.{{ $sIdx }}.scope_description"
                                    placeholder="Klik tombol 'Perjelas Cakupan (AI)' di bawah untuk merangkai kalimat otomatis dari kata kunci..."
                                    style="width: 100%; padding: 0.45rem 0.55rem; border-radius: 0.4rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.78rem; line-height: 1.45; margin-bottom: 0.4rem;"
                                ></textarea>

                                <x-filament::button
                                    size="xs"
                                    color="info"
                                    icon="heroicon-o-sparkles"
                                    wire:click="expandScopeWithAi({{ $sIdx }})"
                                    wire:loading.attr="disabled"
                                    wire:target="expandScopeWithAi({{ $sIdx }})"
                                >
                                    <span wire:loading.remove wire:target="expandScopeWithAi({{ $sIdx }})">Perjelas Cakupan (AI)</span>
                                    <span wire:loading wire:target="expandScopeWithAi({{ $sIdx }})">Merangkai...</span>
                                </x-filament::button>
                            </td>
                            <td style="padding: 0.6rem; border: 1px solid rgba(148,163,184,0.35); text-align: center;">
                                <x-filament::button
                                    size="xs"
                                    color="danger"
                                    icon="heroicon-o-trash"
                                    wire:click="removeWorkScopeRow({{ $sIdx }})"
                                    wire:confirm="Hapus paket cakupan ini dari tabel master?"
                                />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top: 0.75rem; display: flex; align-items: center; gap: 0.5rem;">
            <input type="checkbox" id="includeDirectiveRhk" wire:model.live="includeDirectiveRhk" style="width: 1rem; height: 1rem; cursor: pointer;" />
            <label for="includeDirectiveRhk" style="font-size: 0.8rem; cursor: pointer;">
                Sertakan RHK tambahan: <strong>Pemenuhan Direktif Pimpinan / Tugas Kedinasan</strong> (centang hanya jika bulan ini ada Surat Tugas / disposisi khusus)
            </label>
        </div>
    </div>

    {{-- Blok 3: Daftar Butir RHK SKP --}}
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem;">
        <span style="font-weight: 700; font-size: 0.875rem;">Daftar Butir RHK SKP Pegawai:</span>
        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
            <x-filament::button size="xs" color="info" icon="heroicon-o-sparkles" wire:click="runStep1GenerateRhks" wire:loading.attr="disabled" wire:target="runStep1GenerateRhks">
                <span wire:loading.remove wire:target="runStep1GenerateRhks">Generate RHK dari Jabatan &amp; Cakupan Terpilih (AI)</span>
                <span wire:loading wire:target="runStep1GenerateRhks">Merumuskan RHK...</span>
            </x-filament::button>
            <x-filament::button size="xs" color="gray" icon="heroicon-o-plus" wire:click="addRhk">
                Tambah RHK Manual
            </x-filament::button>
        </div>
    </div>

    <div style="display: flex; flex-direction: column; gap: 0.65rem; margin-bottom: 1.25rem;">
        @foreach ($this->rhkItems as $i => $item)
            <div style="display: flex; gap: 0.5rem; align-items: center;">
                <span style="font-weight: 700; font-size: 0.85rem; min-width: 55px;">RHK #{{ $i + 1 }}</span>
                <input type="text" wire:model="rhkItems.{{ $i }}.rhk_title" placeholder="Tulis Uraian RHK SKP..." style="flex: 1; padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.45); background: transparent; font-size: 0.85rem;" />
                @if (count($this->rhkItems) > 1)
                    <x-filament::button size="xs" color="danger" icon="heroicon-o-trash" wire:click="removeRhk({{ $i }})" />
                @endif
            </div>
        @endforeach
    </div>

    {{-- Blok 4: Navigasi & Simpan --}}
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; padding-top: 0.75rem; border-top: 1px solid rgba(148,163,184,0.25);">
        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
            <x-filament::button color="warning" icon="heroicon-o-bookmark" wire:click="saveDraft" wire:loading.attr="disabled">
                Simpan Draf
            </x-filament::button>
            <x-filament::button color="gray" icon="heroicon-o-document-plus" wire:click="startNewDraft" wire:confirm="Mulai laporan baru? Pastikan draf saat ini sudah Anda simpan.">
                Laporan Baru
            </x-filament::button>
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
            <x-filament::button color="gray" icon="heroicon-o-pencil-square" wire:click="goToStep2Manual" wire:loading.attr="disabled">
                Lanjut Tahap 2: Isi Detail Manual
            </x-filament::button>
<x-filament::button icon="heroicon-o-sparkles" wire:click="runStep2GenerateDetails" wire:loading.attr="disabled">
Lanjut Tahap 2: Susun Detail via AI
</x-filament::button>


</x-filament::section>