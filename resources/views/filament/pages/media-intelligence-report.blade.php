<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">
            Sintesis Laporan Eksekutif Otomatis (Gemini AI)
        </x-slot>

        <x-slot name="description">
            Rangkum seluruh data hasil pengelompokan kategori umum, kebijakan pemerintah, dan sentimen Kementerian Sosial menjadi laporan strategis.
        </x-slot>

        <x-slot name="afterHeader">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                @if (! empty($rawMarkdownReport))
                    <x-filament::button
                        color="gray"
                        size="sm"
                        icon="heroicon-o-arrow-down-tray"
                        wire:click="downloadMarkdownReport"
                    >
                        Unduh Laporan (.md)
                    </x-filament::button>
                @endif

                <x-filament::button
                    size="sm"
                    icon="heroicon-o-sparkles"
                    wire:click="generateExecutiveReport"
                    wire:loading.attr="disabled"
                    wire:target="generateExecutiveReport"
                >
                    <span wire:loading.remove wire:target="generateExecutiveReport">Susun Laporan Eksekutif AI</span>
                    <span wire:loading wire:target="generateExecutiveReport">Menyusun Analisis...</span>
                </x-filament::button>
            </div>
        </x-slot>

        @if (! empty($safeHtmlReport))
            <div class="fi-prose max-w-none text-sm leading-relaxed" style="padding: 0.5rem 0;">
                {!! $safeHtmlReport !!}
            </div>
        @else
            <div style="text-align: center; padding: 1.5rem 0;">
                <p style="font-size: 0.875rem; opacity: 0.8; margin-bottom: 1rem;">
                    Klik tombol di bawah ini untuk meminta Gemini AI menyusun analisis naratif lengkap berdasarkan grafik dan data terbaru di PostgreSQL.
                </p>

                <x-filament::button
                    icon="heroicon-o-sparkles"
                    wire:click="generateExecutiveReport"
                    wire:loading.attr="disabled"
                    wire:target="generateExecutiveReport"
                >
                    <span wire:loading.remove wire:target="generateExecutiveReport">Susun Laporan Eksekutif AI</span>
                    <span wire:loading wire:target="generateExecutiveReport">Sedang Menyusun Laporan...</span>
                </x-filament::button>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
