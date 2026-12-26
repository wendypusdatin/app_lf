<?php

namespace App\Services\General;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

class GeneralSampleDocumentService
{
    /**
     * @return array{title: string, focus: string, text: string}
     */
    public function getSample(string $type): array
    {
        return match ($type) {
            'policy_legal' => [
                'title' => 'Kajian Yuridis & Harmonisasi Draf Peraturan Kepala Daerah tentang Satu Data',
                'focus' => 'Evaluasi konsistensi antar-pasal, kejelasan kewenangan wali data, dan celah sanksi kepatuhan perangkat daerah',
                'text' => "Draf Rancangan Peraturan Kepala Daerah tentang Penyelenggaraan Satu Data Tingkat Kabupaten/Kota.\n"
                    . "Bab II Pasal 4 menyebutkan bahwa seluruh Perangkat Daerah wajib menyetorkan data sektoral paling lambat tanggal 10 setiap bulan kepada Wali Data. Namun pada Bab V tentang Pengawasan, belum diatur mekanisme verifikasi standar metadata maupun konsekuensi administratif apabila Perangkat Daerah terlambat atau tidak memperbarui data. Selain itu, pembagian peran antara Pembina Data Statistik dan Wali Data Utama masih tumpang tindih pada Pasal 7 ayat (2).",
            ],
            'social_survey' => [
                'title' => 'Analisis Hasil Survei Persepsi & Mobilitas Pengguna Transportasi Publik Perkotaan',
                'focus' => 'Analisa faktor utama ketidakpuasan penumpang, segmentasi kelompok usia, dan rekomendasi peningkatan layanan angkutan umum',
                'text' => "Ringkasan Hasil Survei Lapangan terhadap 1.500 Responden Pengguna Angkutan Umum Perkotaan:\n"
                    . "- Profil Responden: Pelajar/Mahasiswa (42%), Pekerja Swasta (35%), ASN/BUMN (13%), Umum (10%).\n"
                    . "- Alasan Utama Memilih Kendaraan Pribadi Dibanding Angkutan Umum: Waktu tunggu tidak pasti (68%), Rute tidak menjangkau permukiman (54%), Kondisi armada kurang nyaman (31%), Tarif dianggap kurang kompetitif (19%).\n"
                    . "- Waktu Tunggu Rata-Rata di Halte: Jam Sibuk Pagi 28 menit, Siang Hari 45 menit, Sore Hari 34 menit.\n"
                    . "- Tingkat Kesediaan Beralih ke Angkutan Umum jika Jadwal Terintegrasi Aplikasi: 78% menyatakan bersedia beralih.",
            ],
            'security' => [
                'title' => 'Analisis Insiden Keamanan Siber & Penyusunan SOP Tanggap Insiden (CSIRT)',
                'focus' => 'Susun SOP eskalasi insiden keamanan informasi, SLA penanganan, dan mitigasi berulang',
                'text' => "Laporan Kejadian Anomali Trafik & Percobaan Akses Ilegal pada Portal Layanan Publik.\n"
                    . "Kronologi: Terdeteksi lonjakan permintaan tidak wajar (brute-force & SQL injection probe) pada pukul 02.15 WIB selama 45 menit. Tim piket baru mengetahui kejadian pada pukul 07.40 WIB karena belum ada notifikasi otomatis dan belum tersedia alur eskalasi darurat di luar jam kerja.",
            ],
            default => [
                'title' => 'Analisis Epidemiologi Tren Kasus DBD & Evaluasi Intervensi Kesehatan Wilayah',
                'focus' => 'Analisa laju peningkatan kasus antar-kecamatan, korelasi faktor lingkungan, dan prioritas pengendalian vektor',
                'text' => "Data Rekapitulasi Kasus Demam Berdarah Dengue (DBD) & Indeks Bebas Jentik (ABJ) per Kecamatan (Semester I):\n"
                    . "1. Kecamatan Utara: Jumlah Penduduk 85.000 | Kasus DBD: 142 kasus | Angka Bebas Jentik (ABJ): 78% | Frekuensi Fogging: 6 kali\n"
                    . "2. Kecamatan Timur: Jumlah Penduduk 62.000 | Kasus DBD: 98 kasus | Angka Bebas Jentik (ABJ): 82% | Frekuensi Fogging: 4 kali\n"
                    . "3. Kecamatan Selatan: Jumlah Penduduk 91.000 | Kasus DBD: 54 kasus | Angka Bebas Jentik (ABJ): 94% | Frekuensi Fogging: 2 kali\n"
                    . "4. Kecamatan Barat: Jumlah Penduduk 58.000 | Kasus DBD: 119 kasus | Angka Bebas Jentik (ABJ): 75% | Frekuensi Fogging: 5 kali\n"
                    . "Catatan Lapangan: Kecamatan dengan ABJ di bawah 80% menunjukkan lonjakan kasus signifikan meskipun frekuensi fogging sudah tinggi.",
            ],
        };
    }
    /**
     * @return array{title: string, focus: string, storage_path: string}
     */
    public function generateStatisticalSampleImage(): array
    {
        if (! function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('Ekstensi PHP GD belum aktif di server PHP/Laragon Anda.');
        }

        $w = 1160;
        $h = 680;
        $img = imagecreatetruecolor($w, $h);

        $white = imagecolorallocate($img, 255, 255, 255);
        $bgSlate = imagecolorallocate($img, 248, 250, 252);
        $navy = imagecolorallocate($img, 15, 23, 42);
        $emerald = imagecolorallocate($img, 4, 120, 87);
        $blue = imagecolorallocate($img, 2, 132, 199);
        $amber = imagecolorallocate($img, 217, 119, 6);
        $red = imagecolorallocate($img, 220, 38, 38);
        $border = imagecolorallocate($img, 203, 213, 225);
        $rowAlt = imagecolorallocate($img, 241, 245, 249);
        $muted = imagecolorallocate($img, 71, 85, 105);

        imagefilledrectangle($img, 0, 0, $w, $h, $white);
        imagefilledrectangle($img, 0, 0, $w, 64, $emerald);

        imagestring($img, 5, 24, 14, 'EVALUASI RANTAI PASOK & DISTRIBUSI LOGISTIK BANTUAN BENCANA DAERAH', $white);
        imagestring($img, 3, 24, 38, 'Data Operasional Gudang Logistik BPBD | Analisis Efisiensi Rute & Rasio Kerusakan Paket', $rowAlt);

        imagestring($img, 4, 24, 82, 'A. ALUR RANTAI PASOK DARI GUDANG INDUK HINGGA POSKO PENGUNGSIAN', $emerald);

        $steps = [
            ['1. Gudang Induk', 'Penerimaan & Sortir', $navy],
            ['2. Verifikasi Stok', 'Pencatatan Kartu Gudang', $blue],
            ['3. Armada Angkut', 'Pengiriman Lintas Zona', $amber],
            ['4. Posko Lapangan', 'Serah Terima & Distribusi', $emerald],
        ];

        foreach ($steps as $i => $st) {
            $bx = 24 + ($i * 284);
            $by = 112;
            imagefilledrectangle($img, $bx, $by, $bx + 246, $by + 74, $bgSlate);
            imagerectangle($img, $bx, $by, $bx + 246, $by + 74, $st[2]);
            imagefilledrectangle($img, $bx, $by, $bx + 246, $by + 28, $st[2]);

            imagestring($img, 3, $bx + 12, $by + 7, $st[0], $white);
            imagestring($img, 3, $bx + 12, $by + 42, $st[1], $navy);

            if ($i < 3) {
                imageline($img, $bx + 248, $by + 37, $bx + 280, $by + 37, $navy);
                imagestring($img, 5, $bx + 266, $by + 29, '>', $navy);
            }
        }

        imagestring($img, 4, 24, 212, 'B. DATA REALISASI PENGIRIMAN, LEAD TIME & RASIO KERUSAKAN BARANG PER ZONA', $emerald);

        $tx = 24;
        $ty = 242;
        $tw = 1112;
        imagefilledrectangle($img, $tx, $ty, $tx + $tw, $ty + 38, $navy);

        $headers = [
            [38, 'ZONA WILAYAH'],
            [225, 'TOTAL PAKET (TON)'],
            [420, 'WAKTU TEMPUH RATA2'],
            [625, 'KETEPATAN JADWAL'],
            [815, 'RASIO RUSAK/SUSUT'],
            [980, 'KENDALA UTAMA'],
        ];
        foreach ($headers as $hd) {
            imagestring($img, 3, $hd[0], $ty + 12, $hd[1], $white);
        }

        $rows = [
            ['Zona Pesisir', '42.5 Ton', '3.2 Jam', '92.0 %', '1.4 %', 'Akses Pelabuhan'],
            ['Zona Dataran Tinggi', '38.0 Ton', '7.8 Jam', '64.5 %', '6.8 %', 'Longsor & Jalan Sempit'],
            ['Zona Perkotaan', '55.0 Ton', '1.8 Jam', '96.5 %', '0.9 %', 'Kepadatan Lalu Lintas'],
            ['Zona Kepulauan', '21.5 Ton', '11.4 Jam', '58.0 %', '8.5 %', 'Cuaca & Jadwal Kapal'],
        ];

        $ry = $ty + 38;
        foreach ($rows as $idx => $row) {
            if ($idx % 2 === 1) {
                imagefilledrectangle($img, $tx, $ry, $tx + $tw, $ry + 44, $rowAlt);
            }
            imagerectangle($img, $tx, $ry, $tx + $tw, $ry + 44, $border);

            imagestring($img, 4, 38, $ry + 14, $row[0], $navy);
            imagestring($img, 4, 225, $ry + 14, $row[1], $blue);
            imagestring($img, 4, 420, $ry + 14, $row[2], $amber);
            imagestring($img, 4, 625, $ry + 14, $row[3], $emerald);
            imagestring($img, 4, 815, $ry + 14, $row[4], $red);
            imagestring($img, 3, 980, $ry + 15, $row[5], $muted);

            $ry += 44;
        }

        imagestring($img, 4, 24, 480, 'C. GRAFIK RASIO KERUSAKAN & PENYUSUTAN PAKET BANTUAN PER ZONA (%)', $emerald);
        $bars = [
            ['Pesisir (1.4%)', 16, $blue],
            ['Dataran Tinggi (6.8%)', 78, $amber],
            ['Perkotaan (0.9%)', 11, $emerald],
            ['Kepulauan (8.5%)', 96, $red],
        ];
        foreach ($bars as $i => $b) {
            $gx = 48 + ($i * 270);
            $barW = (int) round(($b[1] / 100) * 210);
            imagestring($img, 3, $gx, 514, $b[0], $navy);
            imagefilledrectangle($img, $gx, 534, $gx + 210, 554, $rowAlt);
            imagefilledrectangle($img, $gx, 534, $gx + $barW, 554, $b[2]);
            imagestring($img, 3, $gx, 562, 'Tingkat Risiko Susut', $muted);
        }

        imagestring($img, 3, 24, 622, 'Catatan Evaluasi: Zona Kepulauan & Dataran Tinggi membutuhkan buffer stock lokal dan kemasan tahan air.', $muted);

        ob_start();
        imagepng($img);
        $png = (string) ob_get_clean();
        imagedestroy($img);

        $path = 'general-samples/sample-logistik-bencana.png';
        Storage::disk('public')->put($path, $png);

        return [
            'title' => 'Evaluasi Rantai Pasok & Efisiensi Distribusi Logistik Bantuan Bencana',
            'focus' => 'Analisa korelasi waktu tempuh terhadap rasio kerusakan barang antar-zona serta strategi buffer stock wilayah terpencil',
            'storage_path' => $path,
        ];
    }
}
