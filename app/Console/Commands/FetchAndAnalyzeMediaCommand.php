<?php

namespace App\Console\Commands;

use App\Models\MediaSource;
use App\Models\PolicyTopic;
use App\Models\User;
use App\Services\Media\RssFeedFetcherService;
use Illuminate\Console\Command;
use Throwable;

class FetchAndAnalyzeMediaCommand extends Command
{
    protected $signature = 'media:fetch-analyze {--limit=5 : Maksimal artikel per sumber RSS}';

    protected $description = 'Menarik berita/tren otomatis dari seluruh Sumber Media aktif dan menganalisisnya dengan Gemini AI';

    public function handle(RssFeedFetcherService $fetcher): int
    {
        $this->ensureDefaultMasterData();

        $user = User::first();
        if (! $user) {
            $this->error('User belum ditemukan.');
            return self::FAILURE;
        }

        $sources = MediaSource::where('is_active', true)
            ->whereIn('source_type', ['rss', 'google_trends'])
            ->whereNotNull('url')
            ->get();

        if ($sources->isEmpty()) {
            $this->warn('Tidak ada sumber RSS / Google Trends aktif yang memiliki URL.');
            return self::SUCCESS;
        }

        $limit = max(1, min(15, (int) $this->option('limit')));

        foreach ($sources as $source) {
            $this->info("Memproses sumber: {$source->name} ({$source->url})...");
            try {
                $stats = $fetcher->fetchAndAnalyzeFromSource($source, $user->id, $limit);
                $this->line(" -> Ditarik: {$stats['fetched']} | Dianalisis AI: {$stats['analyzed']} | Duplikat: {$stats['skipped']}");
            } catch (Throwable $e) {
                $this->error(" -> Error pada {$source->name}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }

    private function ensureDefaultMasterData(): void
    {
        $defaultTopics = [
            // Fokus Khusus Kementerian Sosial (Kemensos)
            ['slug' => 'akurasi_data', 'name' => 'Akurasi Data (DTKS/DTSEN)', 'scope' => 'kemensos', 'description' => 'Pemutakhiran data kemiskinan DTKS, DTSEN, penerima salah sasaran'],
            ['slug' => 'penyaluran_bansos', 'name' => 'Penyaluran Bansos (PKH/BPNT)', 'scope' => 'kemensos', 'description' => 'Pencairan, distribusi, dan ketepatan waktu bantuan sosial PKH, BPNT, BLT'],
            ['slug' => 'penyalahgunaan_korupsi', 'name' => 'Penyalahgunaan & Korupsi Bansos', 'scope' => 'kemensos', 'description' => 'Pemotongan bansos, pungli, dan penyelewengan dana bantuan sosial'],
            ['slug' => 'politisasi_bansos', 'name' => 'Politisasi Bansos', 'scope' => 'kemensos', 'description' => 'Pemanfaatan bantuan sosial untuk kepentingan politik atau elektoral'],
            ['slug' => 'pengawasan_sekolah_rakyat', 'name' => 'Pengawasan & Sekolah Rakyat', 'scope' => 'kemensos', 'description' => 'Program Sekolah Rakyat, rehabilitasi sosial, dan pemberdayaan masyarakat'],
            ['slug' => 'bantuan_kebencanaan_kemensos', 'name' => 'Bantuan Kebencanaan (Kemensos)', 'scope' => 'kemensos', 'description' => 'Distribusi logistik bencana, dapur umum, dan santunan korban bencana alam'],

            // Fokus Kebijakan Pemerintah Umum (MBG, Kopdes, dll)
            ['slug' => 'makan_bergizi_gratis', 'name' => 'Makan Bergizi Gratis (MBG)', 'scope' => 'general_gov', 'description' => 'Program Makan Bergizi Gratis, dapur SPPG, kualitas gizi siswa, anggaran dan pelaksanaan MBG'],
            ['slug' => 'koperasi_desa_merah_putih', 'name' => 'Koperasi Desa (Kopdes) Merah Putih', 'scope' => 'general_gov', 'description' => 'Pembentukan, pendanaan, dan tata kelola Koperasi Desa Merah Putih (KDMP)'],
            ['slug' => 'ketahanan_pangan_energi', 'name' => 'Ketahanan Pangan & Subsidi Energi', 'scope' => 'general_gov', 'description' => 'Swasembada pangan, harga beras, distribusi pupuk, BBM bersubsidi, dan LPG'],
            ['slug' => 'ekonomi_pajak_investasi', 'name' => 'Kebijakan Fiskal, Pajak & Investasi', 'scope' => 'general_gov', 'description' => 'Perpajakan, Danantara, hilirisasi industri, lapangan kerja, dan UMR/upah'],
        ];

        foreach ($defaultTopics as $topic) {
            PolicyTopic::firstOrCreate(['slug' => $topic['slug']], $topic);
        }

        $googleTrendsRss = (string) env('RSS_GOOGLE_TRENDS', '');
        if ($googleTrendsRss !== '') {
            MediaSource::firstOrCreate(
                ['name' => 'Google Trends Indonesia (Harian)'],
                [
                    'source_type' => 'google_trends',
                    'url' => $googleTrendsRss,
                    'is_active' => true,
                ]
            );
        }

        $antaraNewsRss = (string) env('RSS_ANTARA_NEWS', '');
        if ($antaraNewsRss !== '') {
            MediaSource::firstOrCreate(
                ['name' => 'Antara News - Berita Terkini'],
                [
                    'source_type' => 'rss',
                    'url' => $antaraNewsRss,
                    'is_active' => true,
                ]
            );
        }
    }
}
