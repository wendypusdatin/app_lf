<?php

namespace App\Filament\Pages\Auth;

use App\Services\CaptchaService;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

class CustomLogin extends BaseLogin
{
    public string $captchaImage = '';

    public function mount(): void
    {
        parent::mount();
        $this->refreshCaptcha();
    }

    public function refreshCaptcha(): void
    {
        $this->captchaImage = app(CaptchaService::class)->generateBase64Image();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                View::make('filament.components.captcha-field')
                    ->columnSpanFull(),
                $this->getCaptchaFormComponent(),
                $this->getRememberFormComponent(),
            ])
            ->statePath('data');
    }

    protected function getCaptchaFormComponent(): Component
    {
        return TextInput::make('captcha')
            ->label('Kode Keamanan (Captcha)')
            ->placeholder('Masukkan 5 karakter pada gambar di atas')
            ->required()
            ->string()
            ->minLength(5)
            ->maxLength(5)
            ->alphaNum()
            ->autocomplete('off')
            ->extraInputAttributes(['style' => 'text-transform: uppercase']);
    }

    public function authenticate(): ?LoginResponse
    {
        $data = $this->form->getState();

        $isCaptchaValid = app(CaptchaService::class)->verify($data['captcha'] ?? '');

        if (! $isCaptchaValid) {
            $this->refreshCaptcha();
            $this->data['captcha'] = '';

            throw ValidationException::withMessages([
                'data.captcha' => 'Kode keamanan salah atau sudah kedaluwarsa. Silakan coba lagi.',
            ]);
        }

        try {
            return parent::authenticate();
        } catch (ValidationException $e) {
            $this->refreshCaptcha();
            $this->data['captcha'] = '';
            throw $e;
        } catch (TooManyRequestsException $e) {
            $this->refreshCaptcha();
            $this->data['captcha'] = '';
            throw $e;
        }
    }
}
