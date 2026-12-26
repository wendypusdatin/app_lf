<?php

namespace App\Services\Ekinerja;

use App\Models\EkinerjaReport;
use Illuminate\Support\Facades\Storage;

class EkinerjaDraftService
{
    public function getLatestDraftForUser(int $userId): ?EkinerjaReport
    {
        if ($userId <= 0) {
            return null;
        }

        return EkinerjaReport::query()
            ->where('user_id', $userId)
            ->where('status', 'draft')
            ->latest('updated_at')
            ->first();
    }

    /**
     * Menyimpan atau memperbarui draf laporan ke PostgreSQL agar aman dari gangguan AI/refresh.
     *
     * @param  array<string, mixed>  $payload
     */
    public function persistDraft(
        int $userId,
        ?int $draftReportId,
        array $payload,
        string $status = 'draft'
    ): int {
        $rhkItems = is_array($payload['rhk_items'] ?? null) ? $payload['rhk_items'] : [];
        $narrativeMd = (string) ($payload['narrative_markdown'] ?? '');
        $evidenceMd = (string) ($payload['evidence_markdown'] ?? '');

        $attributes = [
            'user_id' => $userId,
            'period_label' => (string) ($payload['period_label'] ?: ('Bulan ' . now()->translatedFormat('F Y'))),
            'start_date' => (string) ($payload['start_date'] ?: now()->startOfMonth()->toDateString()),
            'end_date' => (string) ($payload['end_date'] ?: now()->endOfMonth()->toDateString()),
            'working_days_count' => (int) ($payload['working_days_count'] ?? 0),
            'status' => $status,
            'duty_dates_raw' => ($payload['duty_dates_raw'] ?? '') !== '' ? (string) $payload['duty_dates_raw'] : null,
            'rhk_list' => implode("\n", array_filter(array_column($rhkItems, 'rhk_title'))),
            'generated_markdown' => trim($narrativeMd . ($evidenceMd !== '' ? "\n\n---\n\n" . $evidenceMd : '')),
            'draft_payload' => $payload,
        ];

        if ($draftReportId) {
            $existing = EkinerjaReport::query()
                ->where('id', $draftReportId)
                ->where('user_id', $userId)
                ->first();

            if ($existing) {
                $existing->update($attributes);

                return $existing->id;
            }
        }

        return EkinerjaReport::create($attributes)->id;
    }

    public function deletePublicFile(?string $relativePath): void
    {
        if (is_string($relativePath) && $relativePath !== '' && Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }
    }
}
