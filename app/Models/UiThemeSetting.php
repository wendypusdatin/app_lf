<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class UiThemeSetting extends Model
{
    protected $fillable = [
        'preset_key',
        'card_bg_start',
        'card_bg_end',
        'accent_1',
        'accent_2',
        'accent_3',
        'accent_4',
        'enable_card_gradient',
        'enable_hover_lift',
    ];

    protected $casts = [
        'enable_card_gradient' => 'boolean',
        'enable_hover_lift' => 'boolean',
    ];

    public static function presets(): array
    {
        return [
            'royal_indigo' => [
                'card_bg_start' => '#eef2ff',
                'card_bg_end' => '#ecfeff',
                'accent_1' => '#4f46e5',
                'accent_2' => '#0284c7',
                'accent_3' => '#059669',
                'accent_4' => '#d97706',
            ],
            'emerald_mint' => [
                'card_bg_start' => '#ecfdf5',
                'card_bg_end' => '#f0fdfa',
                'accent_1' => '#059669',
                'accent_2' => '#0d9488',
                'accent_3' => '#2563eb',
                'accent_4' => '#d97706',
            ],
            'sunset_amber' => [
                'card_bg_start' => '#fffbeb',
                'card_bg_end' => '#fff1f2',
                'accent_1' => '#d97706',
                'accent_2' => '#e11d48',
                'accent_3' => '#7c3aed',
                'accent_4' => '#0284c7',
            ],
            'ocean_cyber' => [
                'card_bg_start' => '#eff6ff',
                'card_bg_end' => '#f5f3ff',
                'accent_1' => '#2563eb',
                'accent_2' => '#7c3aed',
                'accent_3' => '#0891b2',
                'accent_4' => '#db2777',
            ],
        ];
    }

    public static function current(): self
    {
        $defaults = array_merge(['id' => 1, 'preset_key' => 'royal_indigo', 'enable_card_gradient' => true, 'enable_hover_lift' => true], self::presets()['royal_indigo']);

        $data = Cache::remember('global_ui_theme_setting_arr', 3600, function () use ($defaults): array {
            if (! Schema::hasTable('ui_theme_settings')) {
                return $defaults;
            }

            return self::firstOrCreate(['id' => 1], $defaults)->toArray();
        });

        $instance = new self();
        $instance->forceFill(array_merge($defaults, is_array($data) ? $data : []));
        $instance->exists = true;

        return $instance;
    }

    public static function clearThemeCache(): void
    {
        Cache::forget('global_ui_theme_setting_arr');
    }
}
