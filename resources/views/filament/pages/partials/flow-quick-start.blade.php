<x-filament::section>
    <x-slot name="heading">
        1. Panduan Operasional Praktis (Alur Kerja Operator)
    </x-slot>
    <x-slot name="description">
        Ikuti 4 langkah berurutan di bawah ini untuk menjalankan pemantauan portal berita, Google Trends, maupun diskusi publik X & TikTok hingga menghasilkan laporan eksekutif.
    </x-slot>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
        <a href="{{ $quickLinks['topics'] }}" class="app-grad-card app-grad-card-1" style="display: block; padding: 1.1rem; border-radius: 0.85rem; text-decoration: none; box-shadow: 0 6px 16px -4px rgba(0,0,0,0.16);">
            <div style="font-size: 0.72rem; font-weight: 700; opacity: 0.9;">LANGKAH 1 • {{ $liveMetrics['topics'] }} TOPIK AKTIF</div>
            <div style="font-weight: 700; font-size: 0.98rem; margin-top: 0.25rem;">Master Fokus Kebijakan</div>
            <p style="font-size: 0.8rem; opacity: 0.92; margin-top: 0.35rem;">Atur topik khusus Kemensos (DTKS/DTSEN, Bansos, Sekolah Rakyat) & Pemerintah Umum (MBG, Kopdes).</p>
        </a>

        <a href="{{ $quickLinks['sources'] }}" class="app-grad-card app-grad-card-2" style="display: block; padding: 1.1rem; border-radius: 0.85rem; text-decoration: none; box-shadow: 0 6px 16px -4px rgba(0,0,0,0.16);">
            <div style="font-size: 0.72rem; font-weight: 700; opacity: 0.9;">LANGKAH 2 • {{ $liveMetrics['sources'] }} KANAL AKTIF</div>
            <div style="font-weight: 700; font-size: 0.98rem; margin-top: 0.25rem;">Sumber Media, Tren & Sosmed</div>
            <p style="font-size: 0.8rem; opacity: 0.92; margin-top: 0.35rem;">Kelola kanal Portal Berita RSS, Google Trends Indonesia, serta jembatan diskusi publik X (Twitter) & TikTok.</p>
        </a>

        <a href="{{ $quickLinks['articles'] }}" class="app-grad-card app-grad-card-3" style="display: block; padding: 1.1rem; border-radius: 0.85rem; text-decoration: none; box-shadow: 0 6px 16px -4px rgba(0,0,0,0.16);">
            <div style="font-size: 0.72rem; font-weight: 700; opacity: 0.9;">LANGKAH 3 • {{ $liveMetrics['articles'] }} DATA TERANALISIS</div>
            <div style="font-weight: 700; font-size: 0.98rem; margin-top: 0.25rem;">Radar AI & Analisis Berita</div>
            <p style="font-size: 0.8rem; opacity: 0.92; margin-top: 0.35rem;">Klik "Radar AI: Pindai Tren & Analisis" agar AI menyaring isu strategis, menarik isi lengkap & mengklasifikasikan sentimen.</p>
        </a>

        <a href="{{ $quickLinks['reports'] }}" class="app-grad-card app-grad-card-4" style="display: block; padding: 1.1rem; border-radius: 0.85rem; text-decoration: none; box-shadow: 0 6px 16px -4px rgba(0,0,0,0.16);">
            <div style="font-size: 0.72rem; font-weight: 700; opacity: 0.9;">LANGKAH 4 • {{ $liveMetrics['negative'] }} ISU NEGATIF</div>
            <div style="font-weight: 700; font-size: 0.98rem; margin-top: 0.25rem;">Grafik & Laporan Analisis</div>
            <p style="font-size: 0.8rem; opacity: 0.92; margin-top: 0.35rem;">Pantau 5 grafik tren, saring Radar Isu Negatif per cakupan kebijakan, dan unduh laporan eksekutif.</p>
        </a>
    </div>
</x-filament::section>
