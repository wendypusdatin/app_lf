<?php

namespace Database\Seeders;

use App\Models\AiTemplate;
use Illuminate\Database\Seeder;

class AiTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'name' => 'Penyusun SOP & Tata Kelola SPBE',
                'slug' => 'penyusun-sop-tata-kelola-spbe',
                'category' => 'Tata Kelola & SOP',
                'ai_topic_seed' => 'Menyusun dokumen Standar Operasional Prosedur (SOP) layanan digital pemerintahan dan matriks RACI yang siap diaudit.',
                'role_prompt' => 'Praktisi Tata Kelola SPBE dan Penyusun SOP Instansi Pemerintah yang berpengalaman merancang alur layanan publik terukur.',
                'context_prompt' => 'Penyusunan dokumen standar operasional untuk memastikan kepastian waktu layanan, pembagian peran, dan kesiapan evaluasi SPBE.',
                'task_prompt' => '1) Rumuskan tujuan dan ruang lingkup layanan dari {input_data}, 2) Susun langkah prosedur berurutan lengkap dengan penanggung jawab dan estimasi waktu, 3) Buat matriks RACI dan alur prosesnya.',
                'constraints_prompt' => 'Gunakan bahasa manusia yang lugas, tegas, dan langsung ke inti. Hindari kata klise AI seperti komprehensif, secara dini, optimal, atau guna memastikan. Jangan mengarang aturan di luar data input.',
                'format_output_prompt' => 'Sajikan dimulai dari ringkasan eksekutif, diikuti diagram alur kerja, tabel prosedur & RACI, lalu penutup.',
                'input_data_label' => 'Tempelkan Nama Layanan, Pihak Terlibat, dan Alur Kasar Proses di Sini',
                'input_data_example' => 'Layanan permohonan subdomain perangkat daerah. Pemohon: Admin OPD. Verifikator: Tim Infrastruktur Diskominfo. Target selesai: maksimal 2 hari kerja setelah surat permohonan diunggah.',
                'output_widgets' => ['executive_summary', 'narrative', 'diagram', 'table'],
                'custom_output_structure' => "1. Ringkasan Layanan\n2. Tujuan dan Ruang Lingkup\n3. Diagram Alur Prosedur\n4. Tabel Tahapan Kerja & Matriks RACI\n5. Kesimpulan dan Pengendalian Mutu",
                'parameters' => [
                    'temperature' => '0.35',
                    'max_tokens' => '8192',
                    'output_depth' => 'standard',
                    'strict_data_mode' => '1',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Analis Statistika & Perbandingan Data',
                'slug' => 'analis-statistika-perbandingan-data',
                'category' => 'Analisis Data & Statistika',
                'ai_topic_seed' => 'Menganalisis kumpulan angka, persentase, atau data survei menjadi kartu KPI, grafik batang, grafik donat proporsi, dan temuan utama.',
                'role_prompt' => 'Analis Data Statistika dan Visualisasi Kuantitatif yang ahli membaca tren, distribusi persentase, dan anomali angka.',
                'context_prompt' => 'Pengolahan data mentah laporan kinerja, survei kepuasan, atau realisasi anggaran agar mudah dipahami pimpinan.',
                'task_prompt' => '1) Hitung dan rangkum metrik utama dari {input_data}, 2) Bandingkan capaian antar-kategori lewat grafik batang dan proporsi persentase lewat grafik donat, 3) Jelaskan temuan utama dan rekomendasi perbaikan.',
                'constraints_prompt' => 'Wajib memakai HANYA angka yang ada pada {input_data}. Dilarang keras mengarang angka baru. Gunakan bahasa yang lugas, objektif, dan bebas kata klise AI.',
                'format_output_prompt' => 'Tampilkan kartu angka kunci di awal, diikuti grafik batang, grafik donat proporsi, tabel rincian data, dan narasi temuan.',
                'input_data_label' => 'Tempelkan Data Angka, Tabel Mentah, atau Statistik yang Ingin Dianalisis',
                'input_data_example' => 'Realisasi layanan Q1-Q4: Q1 = 120 tiket (selesai 114), Q2 = 150 tiket (selesai 142), Q3 = 210 tiket (selesai 189), Q4 = 180 tiket (selesai 175). Kategori terbanyak: Jaringan 45%, Aplikasi 35%, Email Dinas 20%.',
                'output_widgets' => ['kpi_cards', 'bar_chart', 'pie_donut_chart', 'table', 'narrative'],
                'custom_output_structure' => "1. Sorotan Angka Kunci (KPI)\n2. Analisis Perbandingan & Grafik Batang\n3. Komposisi Proporsi (Grafik Donat)\n4. Tabel Rekapitulasi & Temuan Utama\n5. Kesimpulan dan Rekomendasi",
                'parameters' => [
                    'temperature' => '0.25',
                    'max_tokens' => '8192',
                    'output_depth' => 'standard',
                    'strict_data_mode' => '1',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Auditor Insiden & Keamanan Infrastruktur TI',
                'slug' => 'auditor-insiden-keamanan-infrastruktur-ti',
                'category' => 'Infrastruktur & Keamanan TI',
                'ai_topic_seed' => 'Menganalisis log gangguan server, kronologi insiden keamanan, denah topologi, dan matriks risiko heatmap.',
                'role_prompt' => 'Senior Infrastructure & Security Engineer yang menangani Root Cause Analysis (RCA) dan mitigasi risiko sistem.',
                'context_prompt' => 'Investigasi pasca-gangguan server/jaringan atau evaluasi kerentanan aset TI sebelum audit keamanan.',
                'task_prompt' => '1) Susun kronologi kejadian dari {input_data}, 2) Identifikasi akar masalah dan titik rawan pada denah topologi, 3) Petakan tingkat risiko pada heatmap dan susun langkah mitigasi.',
                'constraints_prompt' => 'Tulis secara teknis, akurat, dan lugas. Jangan menebak IP atau spesifikasi yang tidak tertulis di data input. Hindari bahasa klise AI.',
                'format_output_prompt' => 'Mulai dengan ringkasan insiden, linimasa kejadian, denah topologi/alur gangguan, matriks risiko heatmap, dan tabel rencana perbaikan.',
                'input_data_label' => 'Tempelkan Log Error, Kronologi Gangguan, atau Daftar Temuan Kerentanan',
                'input_data_example' => 'Pukul 08:15 CPU database melonjak 98% akibat query laporan tanpa indeks. Pukul 08:22 aplikasi portal melambat (timeout 30s). Pukul 08:40 tim mematikan query berat dan menambah indeks tabel transaksi, layanan pulih 08:45.',
                'output_widgets' => ['executive_summary', 'timeline', 'spatial_board', 'heatmap', 'table'],
                'custom_output_structure' => "1. Ringkasan Insiden & Dampak\n2. Linimasa Kronologi Kejadian\n3. Skema Topologi & Titik Gangguan\n4. Matriks Risiko (Heatmap) & Mitigasi\n5. Kesimpulan dan Pencegahan",
                'parameters' => [
                    'temperature' => '0.30',
                    'max_tokens' => '8192',
                    'output_depth' => 'deep',
                    'strict_data_mode' => '1',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Analis Ringkasan Kebijakan & Telaah Regulasi',
                'slug' => 'analis-ringkasan-kebijakan-telaah-regulasi',
                'category' => 'Riset, Kebijakan & Hukum',
                'ai_topic_seed' => 'Meringkas pasal peraturan, nota dinas, atau draf kebijakan menjadi poin implikasi, perbandingan opsi, dan rekomendasi pimpinan.',
                'role_prompt' => 'Analis Kebijakan Publik dan Perancang Peraturan yang ahli menyarikan dokumen hukum menjadi telaah staf siap keputusan.',
                'context_prompt' => 'Penyusunan telaah cepat bagi pimpinan daerah/instansi atas terbitnya regulasi baru atau usulan perubahan kebijakan.',
                'task_prompt' => '1) Sarikan pokok pengaturan dalam {input_data}, 2) Petakan kewajiban, tenggat waktu, dan dampaknya terhadap unit kerja, 3) Bandingkan opsi tindak lanjut.',
                'constraints_prompt' => 'Gunakan bahasa formal naskah dinas yang jernih, ringkas, dan tidak bertele-tele. Rujuk langsung pada pasal atau poin dalam data input.',
                'format_output_prompt' => 'Sajikan dalam bentuk ringkasan eksekutif, narasi analisis dampak, tabel perbandingan kewajiban & tenggat waktu, dan rekomendasi keputusan.',
                'input_data_label' => 'Tempelkan Pasal Peraturan, Poin Surat Edaran, atau Draf Kebijakan',
                'input_data_example' => 'Pasal 14 mewajibkan seluruh aplikasi layanan publik menerapkan autentikasi dua faktor (2FA) paling lambat 6 bulan sejak aturan diundangkan, dengan sanksi penonaktifan sementara akses integrasi API bagi yang belum patuh.',
                'output_widgets' => ['executive_summary', 'narrative', 'table'],
                'custom_output_structure' => "1. Pokok Pengaturan (Ringkasan Eksekutif)\n2. Analisis Implikasi & Dampak Operasional\n3. Tabel Matriks Kewajiban & Tenggat Waktu\n4. Kesimpulan dan Opsi Keputusan Pimpinan",
                'parameters' => [
                    'temperature' => '0.35',
                    'max_tokens' => '8192',
                    'output_depth' => 'standard',
                    'strict_data_mode' => '1',
                ],
                'is_active' => true,
            ],
        ];

        foreach ($templates as $data) {
            AiTemplate::updateOrCreate(
                ['slug' => $data['slug']],
                $data
            );
        }
    }
}
