@props([
    'steps' => [],
    'currentStep' => 1,
    'maxUnlockedStep' => 1,
])

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.6rem; margin-bottom: 1rem;">
    @foreach ($steps as $stepNum => $stepLabel)
        @php
            $isActive = (int) $currentStep === (int) $stepNum;
            $isUnlocked = (int) $stepNum <= (int) $maxUnlockedStep;
            $isCompleted = (int) $stepNum < (int) $maxUnlockedStep && ! $isActive;
        @endphp

        <button
            type="button"
            @if ($isUnlocked) wire:click="goToStep({{ $stepNum }})" @else disabled @endif
            style="
                padding: 0.65rem 0.85rem;
                border-radius: 0.65rem;
                font-size: 0.82rem;
                font-weight: 700;
                text-align: left;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.4rem;
                border: 1.5px solid {{ $isActive ? '#4f46e5' : ($isUnlocked ? 'rgba(79,70,229,0.35)' : 'rgba(148,163,184,0.3)') }};
                background: {{ $isActive ? '#4f46e5' : ($isUnlocked ? 'rgba(79,70,229,0.06)' : 'rgba(148,163,184,0.08)') }};
                color: {{ $isActive ? '#ffffff' : ($isUnlocked ? 'inherit' : '#94a3b8') }};
                cursor: {{ $isUnlocked ? 'pointer' : 'not-allowed' }};
                opacity: {{ $isUnlocked ? '1' : '0.65' }};
            "
        >
            <span>{{ $stepLabel }}</span>

            @if (! $isUnlocked)
                <x-heroicon-o-lock-closed style="width: 0.95rem; height: 0.95rem; flex-shrink: 0;" />
            @elseif ($isCompleted)
                <x-heroicon-o-check-circle style="width: 0.95rem; height: 0.95rem; flex-shrink: 0; color: #16a34a;" />
            @endif
        </button>
    @endforeach
</div>
