<?php

namespace App\Filament\Pages;

use App\Models\AiMessage;
use App\Models\AiSession;
use App\Models\AiTemplate;
use App\Services\Gemini\WebContentFetcherService;
use App\Services\GeminiService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;
use UnitEnum;
use ZipArchive;

class GeminiWorkspace extends Page
{
    use WithFileUploads;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string | UnitEnum | null $navigationGroup = 'Manajemen Gemini AI';

    protected static ?string $navigationLabel = 'Workspace Chat AI';

    protected static ?string $title = 'Gemini AI Workspace';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.pages.gemini-workspace';

    public ?int $selectedSessionId = null;

    public ?int $selectedTemplateId = null;

    public string $selectedSearchDomain = 'all';

    public string $prompt = '';

    /** @var TemporaryUploadedFile|null */
    public $pastedImage = null;

    /** @var array<int, array<string, mixed>> */
    public array $chatMessages = [];

    /** @var array<int, array<string, mixed>> */
    public array $userSessions = [];

    /** @var array<string, array<int, array<string, mixed>>> */
    public array $groupedTemplates = [];

    /** @var array<int, array{title: string, link: string, description: string, source_domain: string}> */
    public array $webSearchResults = [];

    /** @var array<int, int|string> */
    public array $selectedResultIndexes = [];

    public function mount(): void
    {
        $this->loadTemplates();
        $this->loadUserSessions();

        if (! empty($this->userSessions)) {
            $this->selectSession((int) $this->userSessions[0]['id']);
        }
    }

    public function updatedSelectedTemplateId(): void
    {
        $this->selectedSearchDomain = 'all';
        $this->clearSearchResults();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getActiveTemplateProperty(): ?array
    {
        if (! $this->selectedTemplateId) {
            return null;
        }

        foreach ($this->groupedTemplates as $items) {
            foreach ($items as $tpl) {
                if ((int) $tpl['id'] === (int) $this->selectedTemplateId) {
                    return $tpl;
                }
            }
        }

        return null;
    }

    public function useTemplateExample(): void
    {
        $example = trim((string) ($this->activeTemplate['input_data_example'] ?? ''));
        if ($example !== '') {
            $this->prompt = $example;
        }
    }

    public function removePastedImage(): void
    {
        $this->pastedImage = null;
    }

    public function clearSearchResults(): void
    {
        $this->webSearchResults = [];
        $this->selectedResultIndexes = [];
    }

    public function searchWebReferences(WebContentFetcherService $fetcher): void
    {
        $query = trim($this->prompt);
        $templateDomains = trim((string) ($this->activeTemplate['trusted_domains'] ?? ''));
        $targetDomains = ($this->selectedSearchDomain !== '' && $this->selectedSearchDomain !== 'all')
            ? $this->selectedSearchDomain
            : $templateDomains;

        if ($query === '') {
            Notification::make()
                ->title('Ketik Kata Kunci Pencarian')
                ->body('Tulis topik yang ingin dicari pada kotak ketik di bawah lalu klik Cari Referensi.')
                ->warning()
                ->send();

            return;
        }

        $items = $fetcher->searchStructuredItems($query, $targetDomains, 12);
        $this->webSearchResults = $items;
        $this->selectedResultIndexes = [];

        if (empty($items)) {
            Notification::make()
                ->title('Tidak Ditemukan Hasil yang Cocok')
                ->body('Coba kata kunci yang lebih singkat atau sebutkan domain target (misal: bps.go.id).')
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title(count($items) . ' Referensi Ditemukan (0 Token AI Terpakai)')
            ->body('Centang item yang ingin dibedah pada daftar pilihan lalu klik Analisis Terpilih.')
            ->success()
            ->send();
    }

    public function analyzeSelectedReferences(GeminiService $geminiService): void
    {
        if (empty($this->selectedResultIndexes)) {
            Notification::make()
                ->title('Pilih Minimal 1 Item')
                ->body('Centang kotak di samping judul artikel/tabel yang ingin dianalisis.')
                ->warning()
                ->send();

            return;
        }

        $chosenBlocks = [];
        foreach ($this->selectedResultIndexes as $idx) {
            $intIdx = (int) $idx;
            if (isset($this->webSearchResults[$intIdx])) {
                $item = $this->webSearchResults[$intIdx];
                $chosenBlocks[] = "- Judul: {$item['title']}\n  URL: {$item['link']}\n  Ringkasan: {$item['description']}";
            }
        }

        if (empty($chosenBlocks)) {
            return;
        }

        $userNote = trim($this->prompt) !== ''
            ? trim($this->prompt)
            : 'Bedah rincian informasi dan buat analisis terstruktur dari referensi terpilih berikut.';

        $compiledPrompt = $userNote
            . "\n\n=== ISI REFERENSI SUMBER WEB TERVERIFIKASI ===\n"
            . implode("\n\n", $chosenBlocks)
            . "\n=== AKHIR REFERENSI SUMBER WEB ===";

        $this->prompt = $compiledPrompt;
        $this->clearSearchResults();
        $this->sendPrompt($geminiService);
    }
    public function startNewChat(): void
    {
        $this->selectedSessionId = null;
        $this->selectedSearchDomain = 'all';
        $this->chatMessages = [];
        $this->prompt = '';
        $this->pastedImage = null;
        $this->clearSearchResults();
    }

    public function selectSession(int $sessionId): void
    {
        $session = AiSession::where('id', $sessionId)
            ->where('user_id', auth()->id())
            ->first();

        if (! $session) {
            Notification::make()->title('Sesi tidak ditemukan atau akses ditolak.')->danger()->send();
            return;
        }

        $this->selectedSessionId = $session->id;
        $this->selectedTemplateId = $session->ai_template_id;
        $this->selectedSearchDomain = 'all';
        $this->pastedImage = null;
        $this->clearSearchResults();
        $this->loadChatMessages($session->id);
        $this->dispatch('gemini-chat-updated');
    }

    public function sendPrompt(GeminiService $geminiService): void
    {
        $this->validate([
            'prompt' => ['nullable', 'string', 'max:25000'],
            'pastedImage' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,csv,txt,json,xlsx,xls,pdf', 'max:10240'],
            'selectedTemplateId' => ['nullable', 'integer', 'exists:ai_templates,id'],
            'selectedSessionId' => ['nullable', 'integer', 'exists:ai_sessions,id'],
        ], [
            'pastedImage.mimes' => 'Format didukung: Gambar (PNG/JPG/WebP), Excel (XLSX/XLS), CSV, TXT, JSON, atau PDF.',
            'pastedImage.max' => 'Ukuran lampiran maksimal 10 MB.',
        ]);

        $cleanInput = trim($this->prompt);
        if ($cleanInput === '' && $this->pastedImage === null) {
            Notification::make()->title('Ketik pertanyaan, tempel data Excel, atau lampirkan file terlebih dahulu.')->warning()->send();
            return;
        }

        if ($cleanInput === '' && $this->pastedImage !== null) {
            $cleanInput = 'Analisis data atau visual pada file lampiran ini secara mendalam sesuai keahlian Anda.';
        }

        $fileAttachment = $this->prepareFileAttachment($this->pastedImage);

        try {
            $replyMessage = $geminiService->sendMessage(
                userId: (int) auth()->id(),
                prompt: $cleanInput,
                sessionId: $this->selectedSessionId,
                templateId: $this->selectedTemplateId,
                fileAttachment: $fileAttachment
            );

            $this->prompt = '';
            $this->pastedImage = null;
            $this->selectedSessionId = $replyMessage->ai_session_id;

            $this->loadUserSessions();
            $this->loadChatMessages($replyMessage->ai_session_id);
            $this->dispatch('gemini-chat-updated');
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal Memproses Permintaan AI')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * @return array{mime: string, data: string, name: string, extracted_text?: string}|null
     */
    private function prepareFileAttachment(mixed $uploaded): ?array
    {
        if (! ($uploaded instanceof TemporaryUploadedFile)) {
            return null;
        }

        $realPath = $uploaded->getRealPath();
        $origName = $uploaded->getClientOriginalName();
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $mime = $uploaded->getMimeType() ?: 'application/octet-stream';

        if (in_array($ext, ['csv', 'txt', 'json'], true)) {
            $rawText = (string) @file_get_contents($realPath);
            return [
                'mime' => $mime,
                'data' => '',
                'name' => $origName,
                'extracted_text' => mb_substr(trim($rawText), 0, 20000),
            ];
        }

        if ($ext === 'xlsx') {
            $extracted = $this->extractXlsxText($realPath);
            if ($extracted !== '') {
                return [
                    'mime' => $mime,
                    'data' => '',
                    'name' => $origName,
                    'extracted_text' => mb_substr($extracted, 0, 20000),
                ];
            }
        }

        $binary = @file_get_contents($realPath);
        if ($binary === false || $binary === '') {
            return null;
        }

        return [
            'mime' => $mime,
            'data' => base64_encode($binary),
            'name' => $origName,
        ];
    }

    private function extractXlsxText(string $filePath): string
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return '';
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $xml = @simplexml_load_string($sharedXml);
            if ($xml && isset($xml->si)) {
                foreach ($xml->si as $si) {
                    $sharedStrings[] = trim((string) ($si->t ?? ''));
                }
            }
        }

        $rowsOut = [];
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml !== false) {
            $sheet = @simplexml_load_string($sheetXml);
            if ($sheet && isset($sheet->sheetData->row)) {
                foreach ($sheet->sheetData->row as $row) {
                    $cells = [];
                    foreach ($row->c as $c) {
                        $type = (string) ($c['t'] ?? '');
                        $val = (string) ($c->v ?? '');
                        if ($type === 's' && isset($sharedStrings[(int) $val])) {
                            $val = $sharedStrings[(int) $val];
                        }
                        $cells[] = $val;
                    }
                    if (! empty(array_filter($cells, fn ($v) => $v !== ''))) {
                        $rowsOut[] = implode(' | ', $cells);
                    }
                }
            }
        }
        $zip->close();

        return implode("\n", $rowsOut);
    }

    private function loadTemplates(): void
    {
        $templates = AiTemplate::where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get(['id', 'name', 'category', 'role_prompt', 'input_data_label', 'input_data_example', 'parameters'])
            ->map(function (AiTemplate $tpl): array {
                $params = is_array($tpl->parameters) ? $tpl->parameters : [];

                return [
                    'id' => $tpl->id,
                    'name' => $tpl->name,
                    'category' => $tpl->category,
                    'role_prompt' => $tpl->role_prompt,
                    'input_data_label' => $tpl->input_data_label,
                    'input_data_example' => $tpl->input_data_example,
                    'trusted_domains' => (string) ($params['trusted_domains'] ?? ''),
                ];
            })
            ->toArray();

        $grouped = [];
        foreach ($templates as $tpl) {
            $cat = trim((string) ($tpl['category'] ?? '')) !== '' ? $tpl['category'] : 'Umum & Produktivitas';
            $grouped[$cat][] = $tpl;
        }

        $this->groupedTemplates = $grouped;
    }

    private function loadUserSessions(): void
    {
        $this->userSessions = AiSession::with('template:id,name')
            ->where('user_id', auth()->id())
            ->orderByDesc('updated_at')
            ->limit(25)
            ->get(['id', 'ai_template_id', 'title', 'updated_at'])
            ->map(fn (AiSession $session): array => [
                'id' => $session->id,
                'title' => $session->title,
                'template_name' => $session->template?->name ?? 'Asisten AI',
                'updated_at' => $session->updated_at?->diffForHumans() ?? '',
            ])
            ->toArray();
    }

    private function loadChatMessages(int $sessionId): void
    {
        $geminiService = app(GeminiService::class);

        $this->chatMessages = AiMessage::where('ai_session_id', $sessionId)
            ->whereHas('session', fn ($query) => $query->where('user_id', auth()->id()))
            ->orderBy('id', 'asc')
            ->get(['id', 'role', 'content', 'created_at'])
            ->map(function (AiMessage $msg) use ($geminiService): array {
                $html = $msg->role === 'model'
                    ? $geminiService->formatSafeHtml($msg->content)
                    : '';

                return [
                    'id' => $msg->id,
                    'role' => $msg->role,
                    'is_user' => $msg->role === 'user',
                    'plain_text' => $msg->content,
                    'safe_html' => $html,
                    'time' => $msg->created_at?->format('H:i') ?? '',
                ];
            })
            ->toArray();
    }
}
