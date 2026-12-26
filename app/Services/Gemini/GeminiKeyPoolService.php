<?php

namespace App\Services\Gemini;

use App\Models\GeminiApiKey;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class GeminiKeyPoolService
{
    /**
     * Mengambil daftar kandidat API Key aktif yang masih memiliki sisa kuota hari ini
     * dan tidak sedang cooldown (diurutkan dari pemakaian hari ini paling sedikit).
     *
     * @return array<int, array{id: ?int, name: string, key: string}>
     */
    public function getCandidateKeys(): array
    {
        $candidates = [];

        if (Schema::hasTable('gemini_api_keys')) {
            $this->resetExpiredDailyQuotas();

            /** @var Collection<int, GeminiApiKey> $records */
            $records = GeminiApiKey::query()->available()->get();

            foreach ($records as $record) {
                $rawKey = trim((string) $record->api_key);
                if ($rawKey !== '') {
                    $candidates[] = [
                        'id' => $record->id,
                        'name' => $record->name,
                        'key' => $rawKey,
                    ];
                }
            }
        }

        $envKey = trim((string) (config('services.gemini.api_key') ?: env('GEMINI_API_KEY', '')));
        if ($envKey !== '') {
            $alreadyExists = collect($candidates)->contains(fn (array $c): bool => $c['key'] === $envKey);
            if (! $alreadyExists) {
                $candidates[] = [
                    'id' => null,
                    'name' => 'Default .env GEMINI_API_KEY',
                    'key' => $envKey,
                ];
            }
        }

        if (empty($candidates)) {
            throw new RuntimeException('Seluruh kuota API Key Gemini hari ini sudah habis atau tidak ada token aktif. Silakan tambah akun API Key baru atau naikkan batas kuota harian.');
        }

        return $candidates;
    }

    /**
     * Mencatat pemakaian berhasil (+1 kuota harian & +1 total pemakaian).
     */
    public function markSuccess(?int $keyId): void
    {
        if (! $keyId || ! Schema::hasTable('gemini_api_keys')) {
            return;
        }

        $record = GeminiApiKey::query()->find($keyId);
        if (! $record) {
            return;
        }

        $today = now()->toDateString();
        $isToday = $record->quota_date && $record->quota_date->toDateString() === $today;
        $newDailyUsed = ($isToday ? (int) $record->daily_used : 0) + 1;

        $record->update([
            'quota_date' => $today,
            'daily_used' => $newDailyUsed,
            'usage_count' => (int) $record->usage_count + 1,
            'last_used_at' => now(),
            'cooldown_until' => null,
            'last_error' => null,
        ]);
    }

    /**
     * Menandai token gagal: jika HTTP 429 (kuota habis), langsung kunci sisa kuota hari ini menjadi 0
     * agar otomatis berpindah ke API Key lainnya.
     */
    public function markFailed(?int $keyId, int $httpStatus, string $errorMessage): void
    {
        if (! $keyId || ! Schema::hasTable('gemini_api_keys')) {
            return;
        }

        $record = GeminiApiKey::query()->find($keyId);
        if (! $record) {
            return;
        }

        $today = now()->toDateString();

        if ($httpStatus === 429) {
            $record->update([
                'quota_date' => $today,
                'daily_used' => max(1, (int) $record->daily_quota_limit),
                'cooldown_until' => now()->endOfDay(),
                'last_error' => '[Kuota Harian Penuh - HTTP 429] ' . mb_substr($errorMessage, 0, 450),
            ]);

            return;
        }

        $cooldownMinutes = in_array($httpStatus, [400, 401, 403], true) ? 60 : 2;

        $record->update([
            'cooldown_until' => now()->addMinutes($cooldownMinutes),
            'last_error' => "[HTTP {$httpStatus}] " . mb_substr($errorMessage, 0, 450),
        ]);
    }

    private function resetExpiredDailyQuotas(): void
    {
        $today = now()->toDateString();

        GeminiApiKey::query()
            ->where(function ($q) use ($today): void {
                $q->whereNull('quota_date')
                    ->orWhere('quota_date', '!=', $today);
            })
            ->where('daily_used', '>', 0)
            ->update([
                'daily_used' => 0,
                'quota_date' => $today,
            ]);
    }
}
