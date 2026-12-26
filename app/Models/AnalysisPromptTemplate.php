<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class AnalysisPromptTemplate extends Model
{
    protected $fillable = [
        'name',
        'module_code',
        'system_instruction',
        'user_prompt_template',
        'temperature',
        'placeholders_hint',
        'is_active',
    ];

    protected $casts = [
        'temperature' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public static function availableModules(): array
    {
        return [
            'media_policy' => 'Media & Policy Intelligence (Analisis Berita)',
            'ekinerja_bkn' => 'Laporan Kinerja Pegawai (eKinerja BKN)',
            'general_custom' => 'Modul Umum / Aplikasi Lainnya',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $template): void {
            if ($template->is_active) {
                self::where('module_code', $template->module_code)
                    ->where('id', '!=', $template->id)
                    ->update(['is_active' => false]);
            }
            self::clearCache($template->module_code);
        });

        static::deleted(fn (self $template) => self::clearCache($template->module_code));
    }

    public static function getActiveForModule(string $moduleCode = 'media_policy'): self
    {
        $defaults = self::defaultTemplateForModule($moduleCode);

        $data = Cache::remember("active_prompt_template_{$moduleCode}", 3600, function () use ($moduleCode, $defaults): array {
            if (! Schema::hasTable('analysis_prompt_templates')) {
                return $defaults;
            }

            $active = self::where('module_code', $moduleCode)
                ->where('is_active', true)
                ->first();

            if (! $active) {
                $active = self::firstOrCreate(
                    ['module_code' => $moduleCode, 'name' => $defaults['name']],
                    $defaults
                );
            }

            return $active->toArray();
        });

        $instance = new self();
        $instance->forceFill(array_merge($defaults, is_array($data) ? $data : []));
        $instance->exists = true;

        return $instance;
    }

    public static function getActiveTemplate(): self
    {
        return self::getActiveForModule('media_policy');
    }

    public static function clearCache(string $moduleCode = 'media_policy'): void
    {
        Cache::forget("active_prompt_template_{$moduleCode}");
    }

    public static function defaultTemplateForModule(string $moduleCode): array
    {
        if ($moduleCode === 'ekinerja_bkn') {
            return [
                'name' => 'Template Laporan Harian eKinerja BKN (Senin-Jumat)',
                'module_code' => 'ekinerja_bkn',
                'system_instruction' => 'Anda adalah Asisten Penyusun Laporan Kinerja ASN (eKinerja BKN). Susun narasi aktivitas harian yang akuntabel, terukur sesuai RHK/SKP, dan hanya mencakup hari kerja efektif (Senin hingga Jumat).',
                'user_prompt_template' => "Susun laporan kinerja harian lengkap untuk periode {{periode}} berdasarkan Rencana Hasil Kerja (RHK) berikut:\n{{rhk_list}}\n\nData pendukung/catatan aktivitas:\n{{raw_notes}}\n\nATURAN WAJIB:\n1. Hanya buat rincian aktivitas pada hari kerja efektif (Senin s/d Jumat). WAJIB lewati/tiadakan hari Sabtu, Minggu, dan tanggal merah.\n2. Gabungkan seluruh hari kerja tersebut menjadi satu dokumen laporan utuh yang rapi dengan format: Tanggal & Hari, Uraian Kegiatan Harian, Output/Dokumen Hasil, serta Kuantitas.",
                'temperature' => 0.25,
                'placeholders_hint' => '{{periode}}, {{rhk_list}}, {{raw_notes}}',
                'is_active' => true,
            ];
        }

        if ($moduleCode === 'general_custom') {
            return [
                'name' => 'Template Umum Fleksibel',
                'module_code' => 'general_custom',
                'system_instruction' => 'Anda adalah asisten profesional yang menyusun dokumen dan analisis terstruktur sesuai instruksi pengguna dalam Bahasa Indonesia baku.',
                'user_prompt_template' => "Kerjakan tugas berikut berdasarkan konteks dan data yang diberikan:\n\nKONTEKS / TOPIK:\n{{topic}}\n\nDATA INPUT:\n{{input_data}}\n\nSusun hasil akhir yang rapi, sistematis, dan siap digunakan.",
                'temperature' => 0.30,
                'placeholders_hint' => '{{topic}}, {{input_data}}',
                'is_active' => true,
            ];
        }

        return [
            'name' => 'Standar Intelijen Kemensos & Pemerintah Umum (Default)',
            'module_code' => 'media_policy',
            'system_instruction' => 'Anda adalah Senior Media Intelligence & Social Policy Analyst Indonesia. Bedakan secara ketat antara kebijakan Kementerian Sosial RI (Kemensos) dengan kebijakan Pemda, Kepolisian, TNI, atau Kementerian lain. Kembalikan output JSON sesuai skema.',
            'user_prompt_template' => "Lakukan analisis intelijen media secara objektif terhadap artikel berikut:\n\nJUDUL: {{title}}\n\nISI ARTIKEL LENGKAP:\n{{content}}\n\nDAFTAR MASTER FOKUS KEBIJAKAN AKTIF:\n{{topics_catalog}}\n\nATURAN CAKUPAN ('policy_scope'):\n- 'kemensos': Hanya jika eksplisit melibatkan Kementerian Sosial RI.\n- 'general_gov': Kebijakan Pemda, Polri, TNI, atau Kementerian lain (MBG, Kopdes, dll).\n- 'non_policy': Berita umum/non-kebijakan.\n\nTentukan 'general_category', 'matched_topic_slug', 'policy_stance', 'public_sentiment', 'sentiment_score' (-1.00 s/d +1.00), 'policy_topic', 'executive_summary', 'public_reaction_notes', 'key_entities', dan 'trending_keywords'.",
            'temperature' => 0.10,
            'placeholders_hint' => '{{title}}, {{content}}, {{topics_catalog}}',
            'is_active' => true,
        ];
    }
}
