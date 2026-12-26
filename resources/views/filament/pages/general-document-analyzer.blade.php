<x-filament-panels::page>
    <style>
        .gen-doc-prose h1, .gen-doc-prose h2 { font-size: 1.12rem; font-weight: 700; margin: 1.1rem 0 0.5rem 0; color: #1e3a8a; }
        .gen-doc-prose h3, .gen-doc-prose h4 { font-size: 0.98rem; font-weight: 700; margin: 0.9rem 0 0.4rem 0; }
        .gen-doc-prose p { margin: 0.45rem 0; line-height: 1.65; }
        .gen-doc-prose ul, .gen-doc-prose ol { margin: 0.45rem 0 0.65rem 1.35rem; }
        .gen-doc-prose table { width: 100%; border-collapse: collapse; margin: 0.85rem 0; font-size: 0.85rem; }
        .gen-doc-prose th, .gen-doc-prose td { border: 1px solid rgba(148,163,184,0.45); padding: 0.5rem 0.65rem; text-align: left; vertical-align: top; }
        .gen-doc-prose th { background: rgba(79,70,229,0.08); font-weight: 700; }
    </style>

    @include('filament.components.sequential-stepper', [
        'steps' => [
            1 => '1. Input Dokumen / Visual',
            2 => '2. Identifikasi & Kerangka',
            3 => '3. Edit & Arahan Tambahan',
            4 => '4. Dokumen Final & Ekspor',
        ],
        'currentStep' => $this->currentStep,
        'maxUnlockedStep' => $this->maxUnlockedStep,
    ])

    @if ($this->currentStep === 1)
        @include('filament.pages.general-steps.step-1-input')
    @elseif ($this->currentStep === 2)
        @include('filament.pages.general-steps.step-2-analysis')
    @elseif ($this->currentStep === 3)
        @include('filament.pages.general-steps.step-3-edit')
    @else
        @include('filament.pages.general-steps.step-4-final')
    @endif
</x-filament-panels::page>
