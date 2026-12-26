<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">

        {{-- RINGKASAN METRIK AKTIVITAS & ERROR --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
            <div style="padding: 1rem 1.25rem; border-radius: 0.85rem; background: linear-gradient(135deg, #4f46e5, #0284c7); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(0,0,0,0.16);">
                <div style="font-size: 0.78rem; font-weight: 700; opacity: 0.9;">TOTAL AKTIVITAS TERCATAT</div>
                <div style="font-size: 1.75rem; font-weight: 800; margin-top: 0.2rem;">{{ number_format($this->totalLogs) }}</div>
            </div>

            <div style="padding: 1rem 1.25rem; border-radius: 0.85rem; background: linear-gradient(135deg, #059669, #0d9488); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(0,0,0,0.16);">
                <div style="font-size: 0.78rem; font-weight: 700; opacity: 0.9;">EKSEKUSI BERHASIL</div>
                <div style="font-size: 1.75rem; font-weight: 800; margin-top: 0.2rem;">{{ number_format($this->totalSuccess) }}</div>
            </div>

            <div style="padding: 1rem 1.25rem; border-radius: 0.85rem; background: linear-gradient(135deg, #dc2626, #9f1239); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(0,0,0,0.16);">
                <div style="font-size: 0.78rem; font-weight: 700; opacity: 0.9;">TOTAL ERROR / KEGAGALAN</div>
                <div style="font-size: 1.75rem; font-weight: 800; margin-top: 0.2rem;">{{ number_format($this->totalErrors) }}</div>
            </div>
        </div>

        {{-- PANEL REKOMENDASI & DIAGNOSA SYSTEM AI --}}
        @if ($this->aiDiagnosticHtml !== '')
            <x-filament::section>
                <x-slot name="heading">
                    Hasil Diagnosa Error & Rekomendasi Perbaikan Sistem (AI)
                </x-slot>

                <div class="fi-prose max-w-none text-sm leading-relaxed">
                    {!! $this->aiDiagnosticHtml !!}
                </div>
            </x-filament::section>
        @endif

        {{-- TABEL LOG AKTIVITAS GLOBAL DENGAN FILTER MENU, AKTIVITAS & ERROR --}}
        {{ $this->table }}

    </div>
</x-filament-panels::page>
