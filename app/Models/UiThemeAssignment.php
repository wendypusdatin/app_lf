<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class UiThemeAssignment extends Model
{
    protected $fillable = [
        'target_key',
        'target_label',
        'group_name',
        'ui_theme_preset_id',
        'render_style',
    ];

    public function preset(): BelongsTo
    {
        return $this->belongsTo(UiThemePreset::class, 'ui_theme_preset_id');
    }

    /**
     * Mengambil peta styling seluruh page & widget dari PostgreSQL (di-cache sebagai array aman).
     *
     * @return array<string, array<string, string>>
     */
    public static function getMappedStyles(): array
    {
        return Cache::remember('ui_theme_assignments_map', 3600, function (): array {
            if (! Schema::hasTable('ui_theme_presets') || ! Schema::hasTable('ui_theme_assignments')) {
                return [];
            }

            self::seedDefaultsIfEmpty();

            $rows = self::with('preset')->get();
            $map = [];

            foreach ($rows as $row) {
                if ($row->preset) {
                    $map[$row->target_key] = [
                        'start' => $row->preset->color_start,
                        'end' => $row->preset->color_end,
                        'text' => $row->preset->text_color,
                        'style' => $row->render_style,
                    ];
                }
            }

            return $map;
        });
    }

    public static function clearCache(): void
    {
        Cache::forget('ui_theme_assignments_map');
    }

    public static function seedDefaultsIfEmpty(): void
    {
        if (UiThemePreset::count() === 0) {
            $presets = [
                ['slug' => 'royal_indigo', 'name' => 'Royal Indigo & Cyan', 'color_start' => '#4f46e5', 'color_end' => '#0284c7', 'text_color' => '#ffffff', 'is_default' => true],
                ['slug' => 'emerald_teal', 'name' => 'Emerald & Teal Mint', 'color_start' => '#059669', 'color_end' => '#0d9488', 'text_color' => '#ffffff', 'is_default' => false],
                ['slug' => 'violet_purple', 'name' => 'Deep Violet & Indigo', 'color_start' => '#7c3aed', 'color_end' => '#4f46e5', 'text_color' => '#ffffff', 'is_default' => false],
                ['slug' => 'amber_rose', 'name' => 'Sunset Amber & Rose', 'color_start' => '#d97706', 'color_end' => '#e11d48', 'text_color' => '#ffffff', 'is_default' => false],
                ['slug' => 'crimson_alert', 'name' => 'Crimson Alert (Peringatan)', 'color_start' => '#dc2626', 'color_end' => '#9f1239', 'text_color' => '#ffffff', 'is_default' => false],
            ];

            foreach ($presets as $p) {
                UiThemePreset::create($p);
            }
        }

        $pIndigo = UiThemePreset::where('slug', 'royal_indigo')->first()?->id ?? 1;
        $pEmerald = UiThemePreset::where('slug', 'emerald_teal')->first()?->id ?? $pIndigo;
        $pViolet = UiThemePreset::where('slug', 'violet_purple')->first()?->id ?? $pIndigo;
        $pAmber = UiThemePreset::where('slug', 'amber_rose')->first()?->id ?? $pIndigo;
        $pCrimson = UiThemePreset::where('slug', 'crimson_alert')->first()?->id ?? $pIndigo;

        $targets = [
            // Kartu Statistik (Stats Overview)
            ['target_key' => 'stat_card_1', 'target_label' => 'Kartu Statistik 1 (Total Berita)', 'group_name' => 'Widget Statistik', 'ui_theme_preset_id' => $pIndigo, 'render_style' => 'vivid_gradient'],
            ['target_key' => 'stat_card_2', 'target_label' => 'Kartu Statistik 2 (Khusus Kemensos)', 'group_name' => 'Widget Statistik', 'ui_theme_preset_id' => $pEmerald, 'render_style' => 'vivid_gradient'],
            ['target_key' => 'stat_card_3', 'target_label' => 'Kartu Statistik 3 (Pemerintah Umum)', 'group_name' => 'Widget Statistik', 'ui_theme_preset_id' => $pViolet, 'render_style' => 'vivid_gradient'],
            ['target_key' => 'stat_card_4', 'target_label' => 'Kartu Statistik 4 (Peringatan Negatif)', 'group_name' => 'Widget Statistik', 'ui_theme_preset_id' => $pAmber, 'render_style' => 'vivid_gradient'],

            // Kotak Grafik (Charts)
            ['target_key' => 'chart_box_1', 'target_label' => 'Kotak Grafik 1 (Sentimen Kemensos)', 'group_name' => 'Widget Grafik', 'ui_theme_preset_id' => $pIndigo, 'render_style' => 'soft_gradient'],
            ['target_key' => 'chart_box_2', 'target_label' => 'Kotak Grafik 2 (Pemerintah Umum)', 'group_name' => 'Widget Grafik', 'ui_theme_preset_id' => $pEmerald, 'render_style' => 'soft_gradient'],
            ['target_key' => 'chart_box_3', 'target_label' => 'Kotak Grafik 3 (Tren 14 Hari)', 'group_name' => 'Widget Grafik', 'ui_theme_preset_id' => $pViolet, 'render_style' => 'soft_gradient'],
            ['target_key' => 'chart_box_4', 'target_label' => 'Kotak Grafik 4 (Sebaran Media)', 'group_name' => 'Widget Grafik', 'ui_theme_preset_id' => $pAmber, 'render_style' => 'soft_gradient'],
            ['target_key' => 'chart_box_5', 'target_label' => 'Kotak Grafik 5 (Kategori Umum)', 'group_name' => 'Widget Grafik', 'ui_theme_preset_id' => $pIndigo, 'render_style' => 'soft_gradient'],

            // Kotak Tahapan Alur (Alur & Mekanisme Sistem)
            ['target_key' => 'flow_step_1', 'target_label' => 'Alur Tahap 1 (Ingestion)', 'group_name' => 'Halaman Alur Sistem', 'ui_theme_preset_id' => $pIndigo, 'render_style' => 'vivid_gradient'],
            ['target_key' => 'flow_step_2', 'target_label' => 'Alur Tahap 2 (Master Dinamis)', 'group_name' => 'Halaman Alur Sistem', 'ui_theme_preset_id' => $pEmerald, 'render_style' => 'vivid_gradient'],
            ['target_key' => 'flow_step_3', 'target_label' => 'Alur Tahap 3 (Klasifikasi AI)', 'group_name' => 'Halaman Alur Sistem', 'ui_theme_preset_id' => $pViolet, 'render_style' => 'vivid_gradient'],
            ['target_key' => 'flow_step_4', 'target_label' => 'Alur Tahap 4 (PostgreSQL JSONB)', 'group_name' => 'Halaman Alur Sistem', 'ui_theme_preset_id' => $pAmber, 'render_style' => 'vivid_gradient'],
            ['target_key' => 'flow_step_5', 'target_label' => 'Alur Tahap 5 (Laporan Akhir)', 'group_name' => 'Halaman Alur Sistem', 'ui_theme_preset_id' => $pCrimson, 'render_style' => 'vivid_gradient'],
        ];

        foreach ($targets as $t) {
            self::firstOrCreate(['target_key' => $t['target_key']], $t);
        }
    }
}
