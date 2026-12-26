<?php

namespace App\Filament\Pages;

use App\Filament\Resources\MediaSources\MediaSourceResource;
use App\Filament\Resources\MonitoredArticles\MonitoredArticleResource;
use App\Filament\Resources\PolicyTopics\PolicyTopicResource;
use App\Models\MediaSource;
use App\Models\MonitoredArticle;
use App\Models\PolicyTopic;
use App\Services\Gemini\GeminiClientService;
use App\Services\Gemini\PolicyPromptBuilderService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Throwable;
use UnitEnum;

class SystemArchitectureFlow extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedMap;

    protected static string | UnitEnum | null $navigationGroup = 'Media & Policy Intelligence';

    protected static ?string $navigationLabel = 'Alur & Mekanisme Sistem';

    protected static ?string $title = 'Alur Kerja, Metodologi Skoring & Arsitektur Sistem';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.system-architecture-flow';

    public int $activeStep = 1;

    public string $selectedPreset = 'kemensos_negatif';

    public string $sandboxTitle = '';

    public string $sandboxContent = '';

    /** @var array<string, mixed>|null */
    public ?array $sandboxResult = null;

    /** @var array<string, int> */
    public array $liveMetrics = [];

    /** @var array<string, string> */
    public array $quickLinks = [];

    public function mount(): void
    {
        $this->loadLiveMetrics();
        $this->loadQuickLinks();
        $this->applyPreset('kemensos_negatif');
    }

    public function selectStep(int $step): void
    {
        $this->activeStep = max(1, min(5, $step));
    }

    public function applyPreset(string $presetKey): void
    {
        $this->selectedPreset = $presetKey;
        $this->sandboxResult = null;

        $presets = [
            'kemensos_negatif' => [
                'title' => 'Warga Keluhkan Data DTKS dan DTSEN Kemensos Belum Akurat di Lapangan',
                'content' => 'Sejumlah warga di media sosial mengeluhkan pemutakhiran data DTKS dan DTSEN Kementerian Sosial yang dinilai masih lambat dan salah sasaran. Beberapa keluarga prasejahtera justru tercoret dari daftar penerima bansos PKH dan BPNT.',
            ],
            'kemensos_positif' => [
                'title' => 'Penyaluran Bansos PKH dan Sekolah Rakyat Kemensos Diapresiasi Masyarakat',
                'content' => 'Masyarakat menyambut positif pencairan bantuan sosial PKH dan BPNT triwulan ini yang berjalan tepat waktu tanpa potongan. Program Sekolah Rakyat dari Kementerian Sosial juga dinilai membuka akses pendidikan berkualitas bagi anak keluarga miskin.',
            ],
            'gov_mbg' => [
                'title' => 'Pelaksanaan Program Makan Bergizi Gratis (MBG) Perkuat Gizi Siswa dan UMKM Lokal',
                'content' => 'Dapur SPPG pada program Makan Bergizi Gratis (MBG) mulai menyerap bahan pangan dari petani dan UMKM setempat sehingga menggerakkan ekonomi desa sekaligus meningkatkan kehadiran siswa di sekolah.',
            ],
            'gov_kopdes' => [
                'title' => 'Pengamat Ingatkan Pengawasan Tata Kelola Koperasi Desa (Kopdes) Merah Putih',
                'content' => 'Pembentukan Koperasi Desa Merah Putih diharapkan memperkuat rantai pasok desa, namun pengamat mengingatkan perlunya pendampingan manajemen keuangan agar tidak terjadi kredit macet atau penyalahgunaan dana.',
            ],
        ];

        $chosen = $presets[$presetKey] ?? $presets['kemensos_negatif'];
        $this->sandboxTitle = $chosen['title'];
        $this->sandboxContent = $chosen['content'];
    }

    public function runLiveSandboxTest(
        PolicyPromptBuilderService $promptBuilder,
        GeminiClientService $clientService
    ): void {
        $this->validate([
            'sandboxTitle' => ['required', 'string', 'min:5', 'max:250'],
            'sandboxContent' => ['required', 'string', 'min:20', 'max:3000'],
        ]);

        try {
            $activeTopics = PolicyTopic::where('is_active', true)
                ->get(['id', 'name', 'slug', 'scope', 'description'])
                ->toArray();

            $payload = $promptBuilder->buildPayload(
                strip_tags(trim($this->sandboxTitle)),
                strip_tags(trim($this->sandboxContent)),
                $activeTopics
            );

            $response = $clientService->generateContent($payload);
            $rawJson = $response['candidates'][0]['content']['parts'][0]['text'] ?? '';
            $parsed = json_decode($rawJson, true);

            if (! is_array($parsed)) {
                throw new \RuntimeException('Respons simulasi AI tidak valid.');
            }

            $this->sandboxResult = $parsed;

            Notification::make()
                ->title('Simulasi Analisis AI Berhasil')
                ->body('Hasil di bawah adalah output JSON langsung dari Gemini AI (tidak disimpan ke tabel utama).')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal Menjalankan Simulasi')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    private function loadLiveMetrics(): void
    {
        $userId = (int) auth()->id();

        $this->liveMetrics = [
            'topics' => PolicyTopic::where('is_active', true)->count(),
            'sources' => MediaSource::where('is_active', true)->count(),
            'articles' => MonitoredArticle::where('user_id', $userId)->where('status', 'analyzed')->count(),
            'negative' => MonitoredArticle::where('user_id', $userId)->where('status', 'analyzed')->where('public_sentiment', 'negative')->count(),
        ];
    }

    private function loadQuickLinks(): void
    {
        $this->quickLinks = [
            'topics' => PolicyTopicResource::getUrl('index'),
            'sources' => MediaSourceResource::getUrl('index'),
            'articles' => MonitoredArticleResource::getUrl('index'),
            'reports' => MediaIntelligenceReport::getUrl(),
        ];
    }
}
