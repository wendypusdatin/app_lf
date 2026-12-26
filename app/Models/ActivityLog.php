<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'module_name',
        'activity_type',
        'status',
        'title',
        'description',
        'metadata',
        'ip_address',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function moduleOptions(): array
    {
        return [
            'Media & Policy Intelligence' => 'Media & Policy Intelligence (Crawling & Sentimen)',
            'Generator Laporan eKinerja' => 'Produktivitas ASN: Generator Laporan eKinerja',
            'Audit Dokumen eKinerja' => 'Produktivitas ASN: Audit & Rekomendasi Dokumen',
            'Analisis Dokumen & SOP Umum' => 'Analisis & Standarisasi Umum (SOP)',
            'Template Prompt AI' => 'Pengaturan: Template Prompt AI',
            'Tema & Gradasi Global' => 'Pengaturan: Tema & Gradasi Global',
            'Sistem & Gemini API' => 'Sistem & Koneksi Gemini API',
        ];
    }

    public static function activityTypeOptions(): array
    {
        return [
            'ai_analysis' => 'Analisis & Pemrosesan Gemini AI',
            'crawling' => 'Penarikan Berita / Tren / Sosmed',
            'document_generation' => 'Generate Dokumen / Laporan / SOP',
            'document_audit' => 'Audit & Ekstraksi File Unggahan',
            'export_file' => 'Unduh / Pratinjau File (Word/PDF/MD)',
            'system_config' => 'Perubahan Konfigurasi & Master Data',
        ];
    }
}
