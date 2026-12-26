<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        {{-- Stepper Navigation Bar (Tahap 1 - 5) --}}
        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
            @php
                $steps = [
                    1 => '1. Identitas & RHK',
                    2 => '2. Detail Pekerjaan',
                    3 => '3. Uraian Harian & Bukti',
                    4 => '4. Rekap Bulanan & Ekspor',
                    5 => '5. Rekap Tahunan (Jan–Des)',
                ];
                $maxUnlocked = $this->maxUnlockedStep;
            @endphp

            @foreach ($steps as $num => $label)
                @php
                    $isActive = $this->currentStep === $num;
                    $isLocked = $num > $maxUnlocked;
                @endphp
                <button
                    type="button"
                    wire:click="goToStep({{ $num }})"
                    @if ($isLocked) disabled @endif
                    style="padding: 0.55rem 1rem; border-radius: 0.5rem; font-size: 0.85rem; font-weight: 600; border: 1px solid {{ $isActive ? '#4f46e5' : 'rgba(148,163,184,0.35)' }}; background: {{ $isActive ? '#4f46e5' : 'transparent' }}; color: {{ $isActive ? '#ffffff' : 'inherit' }}; opacity: {{ $isLocked ? '0.45' : '1' }}; cursor: {{ $isLocked ? 'not-allowed' : 'pointer' }};"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        @if ($this->currentStep === 1)
            @include('filament.pages.ekinerja-steps.step-1-rhk')
        @elseif ($this->currentStep === 2)
            @include('filament.pages.ekinerja-steps.step-2-details')
        @elseif ($this->currentStep === 3)
            @include('filament.pages.ekinerja-steps.step-3-narrative')
        @elseif ($this->currentStep === 4)
            @include('filament.pages.ekinerja-steps.step-4-evidence')
        @else
            @include('filament.pages.ekinerja-steps.step-5-annual')
        @endif
    </div>
</x-filament-panels::page>
