<?php

namespace App\Filament\Pages\Concerns;

use App\Services\Ekinerja\EkinerjaStepAiService;
use Filament\Notifications\Notification;
use Throwable;

trait InteractsWithEkinerjaStep2
{
    public function generateSingleRhkDetailAi(int $index, EkinerjaStepAiService $ai): void
    {
        if (! isset($this->rhkItems[$index])) {
            return;
        }

        $title = trim((string) ($this->rhkItems[$index]['rhk_title'] ?? ''));
        if ($title === '') {
            Notification::make()
                ->title('Judul RHK Kosong')
                ->body('Pastikan judul RHK sudah terisi sebelum menjalankan Isi via AI.')
                ->warning()
                ->send();

            return;
        }

        try {
            $selectedScopes = method_exists($this, 'getSelectedWorkScopes')
                ? $this->getSelectedWorkScopes()
                : [];

            $result = $ai->generateDetailsFromRhks(
                [$this->rhkItems[$index]],
                $selectedScopes
            );

            if (! empty($result[0])) {
                $this->rhkItems[$index]['work_details'] = trim((string) ($result[0]['work_details'] ?? ''));
                $this->rhkItems[$index]['output_doc'] = trim((string) ($result[0]['output_doc'] ?? ''));
            }

            $this->saveDraft(silent: true);

            Notification::make()
                ->title('Detail RHK #' . ($index + 1) . ' Berhasil Disusun AI')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal Menyusun Detail RHK')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function clearSingleRhkDetail(int $index): void
    {
        if (! isset($this->rhkItems[$index])) {
            return;
        }

        $this->rhkItems[$index]['work_details'] = '';
        $this->rhkItems[$index]['output_doc'] = '';
        $this->saveDraft(silent: true);

        Notification::make()
            ->title('Isian RHK #' . ($index + 1) . ' Dikosongkan')
            ->info()
            ->send();
    }

    public function applyDefaultOutputDocs(): void
    {
        foreach ($this->rhkItems as $idx => $item) {
            if (trim((string) ($item['output_doc'] ?? '')) === '') {
                $this->rhkItems[$idx]['output_doc'] = 'Laporan Teknis Pelaksanaan & Dokumentasi Bukti Kerja';
            }
        }

        $this->saveDraft(silent: true);

        Notification::make()
            ->title('Dokumen Output Bawaan Diterapkan')
            ->body('Seluruh kolom output kosong telah diisi otomatis.')
            ->info()
            ->send();
    }

    public function validateStep2Details(): bool
    {
        $this->validate([
            'rhkItems' => ['required', 'array', 'min:1'],
            'rhkItems.*.rhk_title' => ['required', 'string', 'min:5'],
            'rhkItems.*.work_details' => ['required', 'string', 'min:5'],
        ], [
            'rhkItems.*.work_details.required' => 'Rincian kegiatan teknis untuk RHK ini wajib diisi sebelum masuk ke Tahap 3.',
            'rhkItems.*.work_details.min' => 'Rincian kegiatan teknis minimal 5 karakter.',
        ]);

        return true;
    }
}
