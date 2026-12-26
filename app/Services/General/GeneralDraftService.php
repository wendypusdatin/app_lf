<?php

namespace App\Services\General;

use App\Models\GeneralDocumentReport;
use Illuminate\Support\Facades\Schema;

class GeneralDraftService
{
    public function getLatestDraftForUser(int $userId): ?GeneralDocumentReport
    {
        if ($userId <= 0 || ! Schema::hasTable('general_document_reports')) {
            return null;
        }

        return GeneralDocumentReport::query()
            ->where('user_id', $userId)
            ->orderByDesc('updated_at')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function persistDraft(int $userId, ?int $reportId, array $payload, string $status = 'draft'): ?int
    {
        if ($userId <= 0 || ! Schema::hasTable('general_document_reports')) {
            return $reportId;
        }

        $title = trim((string) ($payload['document_title'] ?? ''));
        if ($title === '') {
            $title = 'Dokumen Analisis & Standarisasi SOP';
        }

        $domain = mb_substr(trim((string) ($payload['domain_classification'] ?? '')), 0, 480);

        $attributes = [
            'user_id' => $userId,
            'document_title' => mb_substr($title, 0, 195),
            'domain_classification' => $domain !== '' ? $domain : null,
            'status' => $status,
            'draft_payload' => $payload,
        ];

        if ($reportId) {
            $existing = GeneralDocumentReport::query()
                ->where('id', $reportId)
                ->where('user_id', $userId)
                ->first();

            if ($existing) {
                $existing->update($attributes);

                return $existing->id;
            }
        }

        return GeneralDocumentReport::query()->create($attributes)->id;
    }
}
