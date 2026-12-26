<?php

namespace App\Services\Gemini;

use App\Models\GeminiApiKey;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GeminiKeyTransferService
{
    /**
     * Ekspor seluruh daftar API Key ke file CSV (bisa langsung dibuka di Excel).
     */
    public function exportCsv(bool $onlyTemplate = false): StreamedResponse
    {
        $filename = $onlyTemplate
            ? 'template_import_gemini_api_keys.csv'
            : 'backup_gemini_api_keys_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($onlyTemplate): void {
            $out = fopen('php://output', 'w');
            // Tambahkan UTF-8 BOM agar Excel membaca kolom dengan rapi
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'name',
                'account_email',
                'api_key',
                'daily_quota_limit',
                'priority',
                'is_active',
            ]);

            if ($onlyTemplate) {
                fputcsv($out, [
                    'Akun Google Cadangan #1',
                    'akun1@gmail.com',
                    'AIzaSyContohApiKeyAndaDisini12345',
                    20,
                    1,
                    1,
                ]);
            } else {
                GeminiApiKey::query()
                    ->orderBy('priority')
                    ->orderBy('id')
                    ->chunk(100, function ($keys) use ($out): void {
                        foreach ($keys as $k) {
                            fputcsv($out, [
                                $k->name,
                                $k->account_email ?? '',
                                (string) $k->api_key,
                                (int) $k->daily_quota_limit,
                                (int) $k->priority,
                                $k->is_active ? 1 : 0,
                            ]);
                        }
                    });
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Impor daftar API Key dari file CSV, XLSX, atau XLS.
     *
     * @return array{created: int, updated: int, skipped: int}
     */
    public function importFromFile(string $filePath): array
    {
        if (! is_file($filePath)) {
            throw new RuntimeException('File impor tidak ditemukan.');
        }

        $rows = $this->readRows($filePath);
        if (count($rows) < 2) {
            throw new RuntimeException('File kosong atau tidak memiliki baris data di bawah header.');
        }

        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
        $colMap = [
            'name' => array_search('name', $headers, true),
            'account_email' => array_search('account_email', $headers, true),
            'api_key' => array_search('api_key', $headers, true),
            'daily_quota_limit' => array_search('daily_quota_limit', $headers, true),
            'priority' => array_search('priority', $headers, true),
            'is_active' => array_search('is_active', $headers, true),
        ];

        if ($colMap['api_key'] === false) {
            throw new RuntimeException('Kolom wajib "api_key" tidak ditemukan pada baris pertama file.');
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach (array_slice($rows, 1) as $idx => $row) {
            $rawKey = trim((string) ($row[$colMap['api_key']] ?? ''));
            if ($rawKey === '' || str_starts_with($rawKey, 'AIzaSyContoh')) {
                $skipped++;
                continue;
            }

            $name = $colMap['name'] !== false
                ? trim((string) ($row[$colMap['name']] ?? ''))
                : '';
            if ($name === '') {
                $name = 'Akun Import #' . ($idx + 1);
            }

            $email = $colMap['account_email'] !== false
                ? trim((string) ($row[$colMap['account_email']] ?? ''))
                : '';

            $quota = $colMap['daily_quota_limit'] !== false
                ? max(1, (int) ($row[$colMap['daily_quota_limit']] ?? 20))
                : 20;

            $priority = $colMap['priority'] !== false
                ? max(1, (int) ($row[$colMap['priority']] ?? ($idx + 1)))
                : ($idx + 1);

            $activeRaw = $colMap['is_active'] !== false
                ? strtolower(trim((string) ($row[$colMap['is_active']] ?? '1')))
                : '1';
            $isActive = in_array($activeRaw, ['1', 'true', 'yes', 'ya', 'aktif'], true);

            // Cek apakah API Key yang sama sudah terdaftar
            $existing = GeminiApiKey::query()->get()->first(
                fn (GeminiApiKey $item): bool => (string) $item->api_key === $rawKey || $item->name === $name
            );

            $payload = [
                'name' => mb_substr($name, 0, 100),
                'account_email' => $email !== '' ? mb_substr($email, 0, 150) : null,
                'api_key' => $rawKey,
                'daily_quota_limit' => $quota,
                'priority' => $priority,
                'is_active' => $isActive,
            ];

            if ($existing) {
                $existing->update($payload);
                $updated++;
            } else {
                GeminiApiKey::query()->create($payload);
                $created++;
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
        ];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function readRows(string $filePath): array
    {
        if (class_exists(IOFactory::class)) {
            $spreadsheet = IOFactory::load($filePath);

            return $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        }

        $rows = [];
        if (($handle = fopen($filePath, 'r')) !== false) {
            while (($data = fgetcsv($handle, 4096, ',')) !== false) {
                $rows[] = $data;
            }
            fclose($handle);
        }

        return $rows;
    }
}
