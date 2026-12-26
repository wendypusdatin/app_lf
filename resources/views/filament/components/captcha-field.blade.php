<div style="display: flex; flex-direction: row; align-items: center; justify-content: center; width: 100%; gap: 0.625rem; margin: -0.25rem 0;">
    <div style="overflow: hidden; border-radius: 0.5rem; border: 1px solid #cbd5e1; background-color: #f1f5f9;">
        <img
            src="{{ $this->captchaImage }}"
            alt="Kode Keamanan Captcha"
            style="display: block; width: 165px; height: 44px; object-fit: contain; user-select: none;"
        />
    </div>

    <x-filament::button
        type="button"
        color="gray"
        size="sm"
        icon="heroicon-o-arrow-path"
        wire:click="refreshCaptcha"
    >
        Ganti Kode
    </x-filament::button>
</div>
