<?php

namespace App\Services\System;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class ActivityLoggerService
{
    /**
     * Mencatat aktivitas atau error ke PostgreSQL secara aman (tidak mengganggu proses utama jika tabel belum siap).
     *
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        string $moduleName,
        string $activityType,
        string $status,
        string $title,
        ?string $description = null,
        array $metadata = []
    ): void {
        try {
            if (! Schema::hasTable('activity_logs')) {
                return;
            }

            ActivityLog::create([
                'user_id' => auth()->id(),
                'module_name' => Str::limit(strip_tags($moduleName), 95),
                'activity_type' => Str::limit(strip_tags($activityType), 55),
                'status' => in_array($status, ['success', 'warning', 'error'], true) ? $status : 'success',
                'title' => Str::limit(strip_tags($title), 250),
                'description' => $description !== null ? Str::limit(strip_tags($description), 4000) : null,
                'metadata' => ! empty($metadata) ? $metadata : null,
                'ip_address' => request()?->ip(),
            ]);
        } catch (Throwable) {
            // Jangan biarkan logging menggagalkan transaksi utama pengguna
        }
    }

    /**
     * Mendeteksi otomatis nama menu Filament yang sedang aktif berdasarkan URL/Referer saat ini.
     */
    public function detectCurrentModule(): string
    {
        $path = strtolower((string) (request()?->header('referer') ?: request()?->fullUrl() ?: ''));

        return match (true) {
            str_contains($path, 'ekinerja-report-generator') => 'Generator Laporan eKinerja',
            str_contains($path, 'ekinerja-document-auditor') => 'Audit Dokumen eKinerja',
            str_contains($path, 'general-document-analyzer') => 'Analisis Dokumen & SOP Umum',
            str_contains($path, 'monitored-articles'),
            str_contains($path, 'media-sources'),
            str_contains($path, 'policy-topics'),
            str_contains($path, 'media-intelligence-report'),
            str_contains($path, 'system-flow-guide') => 'Media & Policy Intelligence',
            str_contains($path, 'analysis-prompt-templates') => 'Template Prompt AI',
            str_contains($path, 'ui-theme-setting') => 'Tema & Gradasi Global',
            default => 'Sistem & Gemini API',
        };
    }
}
