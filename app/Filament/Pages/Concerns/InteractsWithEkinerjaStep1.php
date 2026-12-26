<?php

namespace App\Filament\Pages\Concerns;

use App\Models\EkinerjaWorkScope;
use App\Services\Ekinerja\EkinerjaCalendarService;
use App\Services\Ekinerja\EkinerjaStepAiService;
use Filament\Notifications\Notification;
use Illuminate\Support\Carbon;
use Throwable;

trait InteractsWithEkinerjaStep1
{
    public function loadReusableWorkScopes(): void
    {
        $userId = (int) auth()->id();

        $userScopes = EkinerjaWorkScope::where('user_id', $userId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($userScopes->isEmpty()) {
            $globalDefaults = EkinerjaWorkScope::whereNull('user_id')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($globalDefaults->isEmpty()) {
                (new \Database\Seeders\EkinerjaWorkScopeSeeder())->run();
                $globalDefaults = EkinerjaWorkScope::whereNull('user_id')
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();
            }

            foreach ($globalDefaults as $def) {
                $created = EkinerjaWorkScope::create([
                    'user_id' => $userId > 0 ? $userId : null,
                    'supervisor_rhk' => $def->supervisor_rhk,
                    'role_focus' => $def->role_focus,
                    'keywords' => $def->keywords,
                    'scope_description' => $def->scope_description,
                    'is_selected' => $def->is_selected,
                    'sort_order' => $def->sort_order,
                ]);
                $userScopes->push($created);
            }
        }

        $this->workScopes = $userScopes->map(fn (EkinerjaWorkScope $s): array => [
            'id' => $s->id,
            'supervisor_rhk' => (string) $s->supervisor_rhk,
            'role_focus' => (string) $s->role_focus,
            'keywords' => (string) ($s->keywords ?? ''),
            'scope_description' => (string) ($s->scope_description ?? ''),
            'is_selected' => (bool) $s->is_selected,
        ])->values()->all();
    }

    public function persistWorkScopesToDatabase(): void
    {
        $userId = (int) auth()->id();
        if ($userId <= 0 || empty($this->workScopes)) {
            return;
        }

        foreach ($this->workScopes as $order => $row) {
            $sup = trim((string) ($row['supervisor_rhk'] ?? ''));
            $focus = trim((string) ($row['role_focus'] ?? ''));
            if ($sup === '' && $focus === '') {
                continue;
            }

            $payload = [
                'user_id' => $userId,
                'supervisor_rhk' => $sup !== '' ? $sup : 'RHK Atasan Langsung',
                'role_focus' => $focus !== '' ? $focus : 'Fokus Peran Teknis',
                'keywords' => trim((string) ($row['keywords'] ?? '')),
                'scope_description' => trim((string) ($row['scope_description'] ?? '')),
                'is_selected' => (bool) ($row['is_selected'] ?? true),
                'sort_order' => $order + 1,
            ];

            if (! empty($row['id'])) {
                $existing = EkinerjaWorkScope::where('id', (int) $row['id'])
                    ->where('user_id', $userId)
                    ->first();

                if ($existing) {
                    $existing->update($payload);
                    continue;
                }
            }

            $created = EkinerjaWorkScope::create($payload);
            $this->workScopes[$order]['id'] = $created->id;
        }
    }

    public function addWorkScopeRow(): void
    {
        $this->workScopes[] = [
            'id' => null,
            'supervisor_rhk' => '',
            'role_focus' => '',
            'keywords' => '',
            'scope_description' => '',
            'is_selected' => true,
        ];
    }

    public function removeWorkScopeRow(int $index): void
    {
        if (! isset($this->workScopes[$index])) {
            return;
        }

        $id = $this->workScopes[$index]['id'] ?? null;
        if ($id) {
            EkinerjaWorkScope::where('id', (int) $id)
                ->where('user_id', (int) auth()->id())
                ->delete();
        }

        unset($this->workScopes[$index]);
        $this->workScopes = array_values($this->workScopes);

        Notification::make()
            ->title('Baris Cakupan Kerja Dihapus')
            ->info()
            ->send();
    }

    public function appendKeywordChip(int $index, string $chip): void
    {
        if (! isset($this->workScopes[$index])) {
            return;
        }

        $current = trim((string) ($this->workScopes[$index]['keywords'] ?? ''));
        $parts = array_values(array_filter(array_map('trim', explode(',', $current))));

        if (! in_array($chip, $parts, true)) {
            $parts[] = $chip;
        }

        $this->workScopes[$index]['keywords'] = implode(', ', $parts);
        $this->persistWorkScopesToDatabase();
    }

    public function expandScopeWithAi(int $index, EkinerjaStepAiService $ai): void
    {
        if (! isset($this->workScopes[$index])) {
            return;
        }

        $row = $this->workScopes[$index];
        $sup = trim((string) ($row['supervisor_rhk'] ?? ''));
        $focus = trim((string) ($row['role_focus'] ?? ''));
        $kw = trim((string) ($row['keywords'] ?? ''));

        if ($kw === '' && $focus === '') {
            Notification::make()
                ->title('Kata Kunci Masih Kosong')
                ->body('Klik salah satu tombol kata kunci cepat (chips) atau ketik tools/menu layar terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        try {
            $description = $ai->expandKeywordsToScope($sup, $focus, $kw);
            $this->workScopes[$index]['scope_description'] = $description;
            $this->persistWorkScopesToDatabase();

            Notification::make()
                ->title('Cakupan Kerja Berhasil Dirangkai AI')
                ->body('Kalimat cakupan teknis otomatis tersimpan ke tabel master untuk dipakai berulang.')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal Merangkai Cakupan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
    /**
     * @return array<int, array<string, mixed>>
     */
    protected function getSelectedWorkScopes(): array
    {
        return array_values(array_filter(
            $this->workScopes,
            fn (array $row): bool => ! empty($row['is_selected'])
                && (trim((string) ($row['supervisor_rhk'] ?? '')) !== ''
                    || trim((string) ($row['role_focus'] ?? '')) !== ''
                    || trim((string) ($row['keywords'] ?? '')) !== '')
        ));
    }

    public function runStep1GenerateRhks(EkinerjaStepAiService $ai): void
    {
        $this->validate([
            'jabatan' => ['required', 'string', 'min:3'],
            'unit_kerja' => ['required', 'string', 'min:3'],
        ]);

        $this->persistWorkScopesToDatabase();
        $selectedScopes = $this->getSelectedWorkScopes();

        try {
            $titles = $ai->generateRhksFromRole(
                $this->jabatan,
                $this->unit_kerja,
                $selectedScopes,
                $this->includeDirectiveRhk
            );

            if (empty($titles)) {
                throw new \RuntimeException('AI tidak mengembalikan daftar butir RHK.');
            }

            $this->rhkItems = array_map(fn (string $title): array => [
                'rhk_title' => trim($title),
                'work_details' => '',
                'output_doc' => '',
            ], $titles);

            $this->saveDraft(silent: true);

            Notification::make()
                ->title(count($this->rhkItems) . ' Butir RHK Berhasil Dirumuskan AI')
                ->body('Butir RHK telah disesuaikan dengan paket cakupan kerja yang Anda centang.')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal Generate RHK (AI)')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function addRhk(): void
    {
        $this->addRhkRow();
    }

    public function removeRhk(int $index): void
    {
        $this->removeRhkRow($index);
    }

    public function addRhkRow(): void
    {
        $this->rhkItems[] = [
            'rhk_title' => '',
            'work_details' => '',
            'output_doc' => '',
        ];
    }

    public function removeRhkRow(int $index): void
    {
        if (count($this->rhkItems) <= 1) {
            return;
        }

        unset($this->rhkItems[$index]);
        $this->rhkItems = array_values($this->rhkItems);
        $this->saveDraft(silent: true);
    }

    public function updatedStartDate(string $value): void
    {
        if ($value === '') {
            return;
        }

        try {
            $parsed = Carbon::parse($value);
            $this->period_label = $parsed->translatedFormat('F Y');
            if ($this->end_date === '' || Carbon::parse($this->end_date)->lt($parsed)) {
                $this->end_date = $parsed->copy()->endOfMonth()->toDateString();
            }
        } catch (Throwable) {
            // Abaikan format tanggal parsial saat diketik
        }
    }

    public function goToStep2Manual(EkinerjaCalendarService $calendar): void
    {
        $this->proceedToStep2($calendar);
    }

    public function proceedToStep2(EkinerjaCalendarService $calendar): void
    {
        $this->validate([
            'period_label' => ['required', 'string', 'min:3'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'jabatan' => ['required', 'string', 'min:3'],
            'unit_kerja' => ['required', 'string', 'min:3'],
            'rhkItems' => ['required', 'array', 'min:1'],
            'rhkItems.*.rhk_title' => ['required', 'string', 'min:5'],
        ], [
            'rhkItems.*.rhk_title.required' => 'Judul RHK wajib diisi minimal 5 karakter sebelum lanjut ke Tahap 2.',
            'rhkItems.*.rhk_title.min' => 'Judul RHK minimal 5 karakter.',
        ]);

        $days = $calendar->getWorkingDays(
            $this->start_date,
            $this->end_date,
            $this->holidays_raw,
            $this->duty_dates_raw
        );

        $this->workingDaysCount = count($days);
        $this->currentStep = 2;
        $this->saveDraft(silent: true);

        Notification::make()
            ->title("Tahap 2 Terbuka ({$this->workingDaysCount} Hari Kerja Efektif)")
            ->body('Silakan lengkapi detail uraian tugas dan dokumen output untuk masing-masing RHK.')
            ->success()
            ->send();
    }

    public function runStep2GenerateDetails(
        EkinerjaCalendarService $calendar,
        EkinerjaStepAiService $ai
    ): void {
        $this->validate([
            'period_label' => ['required', 'string', 'min:3'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'jabatan' => ['required', 'string', 'min:3'],
            'unit_kerja' => ['required', 'string', 'min:3'],
            'rhkItems' => ['required', 'array', 'min:1'],
            'rhkItems.*.rhk_title' => ['required', 'string', 'min:5'],
        ]);

        $this->saveDraft(silent: true);

        try {
            $days = $calendar->getWorkingDays(
                $this->start_date,
                $this->end_date,
                $this->holidays_raw,
                $this->duty_dates_raw
            );
            $this->workingDaysCount = count($days);

            $this->rhkItems = $ai->generateDetailsFromRhks(
                $this->rhkItems,
                $this->getSelectedWorkScopes()
            );

            $this->currentStep = 2;
            $this->saveDraft(silent: true);

            Notification::make()
                ->title('Tahap 2 Siap: Detail Teknis RHK Berhasil Disusun')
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
}
