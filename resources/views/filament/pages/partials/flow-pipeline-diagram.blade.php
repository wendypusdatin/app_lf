<x-filament::section>
    <x-slot name="heading">
        2. Diagram Alur & Arsitektur Pemrosesan Data (Klik Tahap untuk Bedah Teknis)
    </x-slot>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0.65rem; margin-bottom: 1.25rem;">
        @foreach ([
            1 => ['label' => 'Tahap 1', 'title' => 'Multi-Source Grab & Sosmed'],
            2 => ['label' => 'Tahap 2', 'title' => 'Radar Triage & Full Text'],
            3 => ['label' => 'Tahap 3', 'title' => 'Prompt Dinamis & Klasifikasi AI'],
            4 => ['label' => 'Tahap 4', 'title' => 'PostgreSQL JSONB'],
            5 => ['label' => 'Tahap 5', 'title' => 'Grafik & Radar Negatif'],
        ] as $num => $stepInfo)
            <button
                type="button"
                wire:click="selectStep({{ $num }})"
                class="flow-step-btn-{{ $num }}"
                style="padding: 0.85rem; border-radius: 0.75rem; text-align: left; outline: {{ $activeStep === $num ? '3px solid #1e293b' : 'none' }}; cursor: pointer; box-shadow: 0 4px 12px rgba(0,0,0,0.12);"
            >
                <div style="font-size: 0.75rem; font-weight: 700; opacity: 0.92;">{{ $stepInfo['label'] }} →</div>
                <div style="font-size: 0.875rem; font-weight: 700; margin-top: 0.15rem;">{{ $stepInfo['title'] }}</div>
            </button>
        @endforeach
    </div>

    <div style="padding: 1rem 1.25rem; border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.35); background: rgba(148, 163, 184, 0.06); font-size: 0.9rem; line-height: 1.6;">
        @if ($activeStep === 1)
            <strong>Tahap 1 — Multi-Source Ingestion & Jembatan Sosial Media (RssXmlParserService & SocialMediaFetcherService):</strong><br>
            Sistem menarik hingga 20–30 item terbaru dari <strong>Portal Berita RSS</strong>, <strong>Google Trends Indonesia</strong>, maupun <strong>Diskusi Publik X (Twitter) & TikTok</strong> melalui jembatan RSS tanpa perlu API berbayar. Dilengkapi <em>fallback</em> otomatis jika portal memblokir akses langsung (HTTP 403) serta sidik jari unik <code>SHA-256 (external_hash)</code> untuk mencegah duplikasi dan menghemat kuota token AI.
        @elseif ($activeStep === 2)
            <strong>Tahap 2 — Radar Seleksi 2-Tahap AI & Ekstraksi Isi Penuh (SmartTrendingDiscoveryService & ArticleContentExtractorService):</strong><br>
            Gemini AI terlebih dahulu memindai puluhan judul tren untuk menyaring otomatis mana berita kebijakan pemerintah atau isu publik yang memicu reaksi kuat (mengabaikan gosip/hiburan). Untuk berita portal yang lolos seleksi, sistem mengekstrak paragraf artikel lengkap dari URL aslinya agar AI membaca konteks utuh sebelum menilai.
        @elseif ($activeStep === 3)
            <strong>Tahap 3 — Template Prompt Dinamis, Pemisahan Aktor & Kalibrasi Skor (PolicyPromptBuilderService):</strong><br>
            Menggunakan template aktif dari tabel <code>analysis_prompt_templates</code> serta daftar <strong>Master Fokus Kebijakan</strong> di PostgreSQL. AI membedakan secara ketat aktor pelaksana (<strong>Khusus Kemensos</strong> vs <strong>Pemerintah Umum</strong> seperti Pemda/Polri/MBG/Kopdes), menentukan sentimen (Positif/Negatif/Netral), dan mengukur skor polaritas <code>-1.00</code> s/d <code>+1.00</code>.
        @elseif ($activeStep === 4)
            <strong>Tahap 4 — Penyimpanan Relasional & Keamanan Data (PostgreSQL JSONB):</strong><br>
            Hasil ekstraksi disimpan ke tabel <code>monitored_articles</code> yang berelasi dengan <code>policy_topics</code> dan <code>media_sources</code> (mendukung fitur <em>Analisis Ulang AI Massal / Bulk Action</em>). Seluruh query dilindungi <em>Eloquent Parameter Binding</em> dan isolasi kepemilikan per pengguna (<code>user_id</code>).
        @else
            <strong>Tahap 5 — Visualisasi Grafik, Radar Isu Negatif & Laporan Eksekutif (MediaIntelligenceReport):</strong><br>
            Data terkelompok langsung menggerakkan 5 grafik analitik, menyusun daftar prioritas pada <em>Radar Isu Sentimen Negatif</em> (dilengkapi filter cepat cakupan kebijakan & tautan sumber asli), serta dapat dirangkum menjadi dokumen laporan eksekutif siap unduh (<code>.md</code>).
        @endif
    </div>
</x-filament::section>
