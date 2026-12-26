<?php

namespace App\Filament\Pages;

use App\Models\UiThemeAssignment;
use App\Models\UiThemePreset;
use App\Models\UiThemeSetting;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use UnitEnum;

class UiThemeSettingPage extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedSwatch;
    protected static string | UnitEnum | null $navigationGroup = 'Pengaturan Sistem';
    protected static ?string $navigationLabel = 'Tema & Gradasi Global';
    protected static ?string $title = 'Pengaturan Tema & Relasi Gradasi Kartu / Widget';
    protected static ?int $navigationSort = 10;
    protected string $view = 'filament.pages.ui-theme-setting-page';

    /** @var array<int, array<string, mixed>> */
    public array $presetsList = [];

    /** @var array<int, array<string, mixed>> */
    public array $assignmentsList = [];

    public string $newPresetName = '';
    public string $newColorStart = '#2563eb';
    public string $newColorEnd = '#06b6d4';
    public bool $enable_hover_lift = true;

    public function mount(): void
    {
        UiThemeAssignment::seedDefaultsIfEmpty();
        $this->enable_hover_lift = (bool) UiThemeSetting::current()->enable_hover_lift;
        $this->reloadData();
    }

    public function reloadData(): void
    {
        $this->presetsList = UiThemePreset::orderBy('id')->get()->toArray();
        $this->assignmentsList = UiThemeAssignment::orderBy('id')->get()->toArray();
    }

    public function addPreset(): void
    {
        $this->validate([
            'newPresetName' => ['required', 'string', 'min:3', 'max:80'],
            'newColorStart' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'newColorEnd' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        UiThemePreset::create([
            'name' => strip_tags(trim($this->newPresetName)),
            'slug' => Str::slug($this->newPresetName, '_') . '_' . rand(10, 99),
            'color_start' => $this->newColorStart,
            'color_end' => $this->newColorEnd,
            'text_color' => '#ffffff',
        ]);

        $this->newPresetName = '';
        $this->reloadData();

        Notification::make()->title('Palet Gradasi Baru Ditambahkan')->success()->send();
    }

    public function shuffleAllDistinctColors(): void
    {
        $presetIds = collect($this->presetsList)->pluck('id')->all();
        if (empty($presetIds)) {
            return;
        }

        $count = count($presetIds);
        foreach ($this->assignmentsList as $idx => &$item) {
            $item['ui_theme_preset_id'] = $presetIds[$idx % $count];
        }
        unset($item);

        Notification::make()
            ->title('Kombinasi Warna Diacak Otomatis')
            ->body('Setiap kartu & grafik telah dipasangkan dengan palet berbeda. Klik Simpan untuk menerapkan.')
            ->info()
            ->send();
    }

    public function saveAssignments(): void
    {
        foreach ($this->assignmentsList as $item) {
            if (! empty($item['id']) && ! empty($item['ui_theme_preset_id'])) {
                UiThemeAssignment::where('id', (int) $item['id'])->update([
                    'ui_theme_preset_id' => (int) $item['ui_theme_preset_id'],
                    'render_style' => in_array($item['render_style'], ['vivid_gradient', 'soft_gradient', 'accent_border'], true)
                        ? $item['render_style']
                        : 'soft_gradient',
                ]);
            }
        }

        UiThemeSetting::updateOrCreate(
            ['id' => 1],
            ['enable_hover_lift' => $this->enable_hover_lift]
        );

        UiThemeAssignment::clearCache();
        UiThemeSetting::clearThemeCache();

        Notification::make()
            ->title('Relasi Gradasi & Efek Hover Berhasil Diterapkan')
            ->success()
            ->send();

        $this->redirect(static::getUrl());
    }
}
