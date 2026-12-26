<?php

namespace App\Filament\Pages\Concerns;

use Filament\Notifications\Notification;

trait HasSequentialStepGuard
{
    /**
     * Setiap halaman modul wajib mendefinisikan batas tahap tertinggi yang sah terbuka
     * berdasarkan kelengkapan data pada tahap-tahap sebelumnya.
     */
    abstract protected function resolveMaxUnlockedStep(): int;

    public function getMaxUnlockedStepProperty(): int
    {
        return max(1, $this->resolveMaxUnlockedStep());
    }

    /**
     * Memastikan tahap aktif saat halaman dimuat tidak melompati tahap yang belum selesai.
     */
    protected function clampStepToUnlocked(int $desiredStep, int $maxTotalSteps = 4): int
    {
        $bounded = max(1, min($maxTotalSteps, $desiredStep));

        return min($bounded, $this->maxUnlockedStep);
    }

    /**
     * Validasi universal saat pengguna mengklik navigasi tahap.
     */
    protected function canNavigateToStep(int $targetStep, int $maxTotalSteps = 4): bool
    {
        $target = max(1, min($maxTotalSteps, $targetStep));
        $unlocked = $this->maxUnlockedStep;

        if ($target > $unlocked) {
            Notification::make()
                ->title("Tahap {$target} Belum Terbuka")
                ->body("Selesaikan proses pada Tahap {$unlocked} terlebih dahulu sebelum melanjutkan.")
                ->warning()
                ->send();

            return false;
        }

        return true;
    }
}
