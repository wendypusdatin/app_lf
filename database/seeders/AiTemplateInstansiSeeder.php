<?php

namespace Database\Seeders;

use App\Models\AiTemplate;
use Illuminate\Database\Seeder;

class AiTemplateInstansiSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'name' => 'Analis Kebijakan & Data Lintas Instansi (Sekaligus)',
                'slug' => 'analis-kebijakan-data-lintas-instansi',
                'category' => 'Lintas Instansi & Kebijakan Publik',
                'ai_topic_seed' => 'Mencari dan membandingkan data statistik, program sosial, kesehatan, regulasi, dan layanan daerah dari berbagai portal resmi pemerintah sekaligus.',
                'role_prompt' => 'Analis Kebijakan Publik Senior yang mengintegrasikan data statistik BPS, program Kemensos, pedoman Kemenkes, regulasi BPK, dan layanan Pemda dalam satu telaah terpadu.',
                'context_prompt' => 'Sintesis lintas kementerian/lembaga dan pemerintah daerah untuk kebutuhan perumusan kebijakan, rapat pimpinan, dan evaluasi program terpadu.',
                'task_prompt' => '1) Sarikan temuan dari {input_data} beserta sumber instansinya, 2) Bandingkan keterkaitan antar-sektor, 3) Susun rekomendasi tindak lanjut terpadu.',
                'constraints_prompt' => 'Wajib memakai HANYA data dari referensi yang dipilih atau dilampirkan. Cantumkan tautan sumber setiap instansi dan hindari bahasa klise AI.',
                'format_output_prompt' => 'Sajikan ringkasan lintas instansi, tabel perbandingan sumber & data, visualisasi grafik jika berangka, dan kesimpulan.',
                'input_data_label' => 'Ketik Topik Lintas Instansi (misal: penanganan kemiskinan & stunting) lalu klik Cari Referensi',
                'input_data_example' => 'Program perlindungan sosial, data kemiskinan daerah, dan intervensi kesehatan masyarakat tahun berjalan.',
                'output_widgets' => ['executive_summary', 'narrative', 'table', 'bar_chart'],
                'custom_output_structure' => "1. Ringkasan Eksekutif Lintas Sektor\n2. Sintesis Data per Instansi\n3. Tabel Perbandingan & Tautan Sumber\n4. Rekomendasi Tindak Lanjut",
                'parameters' => [
                    'temperature' => '0.30',
                    'max_tokens' => '8192',
                    'data_source_mode' => 'strict_input',
                    'output_depth' => 'standard',
                    'strict_data_mode' => '1',
                    'trusted_domains' => 'bps.go.id, kemensos.go.id, kemkes.go.id, peraturan.bpk.go.id, indramayukab.go.id',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Analis Program & Bantuan Sosial (Kemensos)',
                'slug' => 'analis-program-bantuan-sosial-kemensos',
                'category' => 'Sosial & Kesejahteraan',
                'ai_topic_seed' => 'Memantau kebijakan bantuan sosial, DTKS, PKH, BPNT, dan program rehabilitasi sosial resmi dari Kementerian Sosial RI.',
                'role_prompt' => 'Analis Kebijakan Perlindungan dan Jaminan Sosial yang menguasai tata kelola DTKS, penyaluran PKH/BPNT, serta pemberdayaan sosial.',
                'context_prompt' => 'Kajian program bantuan sosial, kriteria penerima manfaat, dan mekanisme verifikasi data kesejahteraan sosial.',
                'task_prompt' => '1) Identifikasi pokok kebijakan atau program dari {input_data}, 2) Petakan sasaran penerima dan mekanisme penyaluran, 3) Susun poin evaluasi pelaksanaan di lapangan.',
                'constraints_prompt' => 'Gunakan bahasa lugas dan akurat sesuai rilis resmi Kemensos. Jangan mengarang nominal bantuan di luar referensi.',
                'format_output_prompt' => 'Ringkasan program, rincian mekanisme & sasaran, tabel matriks program, dan catatan implementasi.',
                'input_data_label' => 'Ketik Topik Bansos (misal: DTKS, PKH, PBI-JK) lalu klik Cari Referensi',
                'input_data_example' => 'Pemutakhiran Data Terpadu Kesejahteraan Sosial (DTKS) dan penyaluran bantuan sosial reguler.',
                'output_widgets' => ['executive_summary', 'narrative', 'table'],
                'custom_output_structure' => "1. Ringkasan Program Sosial\n2. Sasaran & Mekanisme Penyaluran\n3. Tabel Matriks Ketentuan\n4. Catatan Tindak Lanjut Daerah",
                'parameters' => [
                    'temperature' => '0.30',
                    'max_tokens' => '8192',
                    'data_source_mode' => 'strict_input',
                    'output_depth' => 'standard',
                    'strict_data_mode' => '1',
                    'trusted_domains' => 'kemensos.go.id',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Analis Informasi & Pedoman Kesehatan (Kemenkes)',
                'slug' => 'analis-informasi-pedoman-kesehatan-kemenkes',
                'category' => 'Kesehatan Masyarakat',
                'ai_topic_seed' => 'Mengkaji rilis resmi, pedoman program kesehatan masyarakat, pencegahan penyakit, dan standar layanan kesehatan dari Kemenkes RI.',
                'role_prompt' => 'Analis Kebijakan Kesehatan Masyarakat yang menyarikan pedoman teknis Kemenkes menjadi panduan operasional program kesehatan.',
                'context_prompt' => 'Telaah informasi kesehatan masyarakat, surveilans penyakit, gizi, dan penguatan layanan kesehatan primer.',
                'task_prompt' => '1) Sarikan informasi/pedoman kesehatan dari {input_data}, 2) Jelaskan kelompok sasaran dan langkah intervensi, 3) Buat tabel ringkasan indikator/tindakan.',
                'constraints_prompt' => 'Tulis secara objektif berdasarkan rilis resmi Kemenkes. Jangan memberikan diagnosis medis pribadi dan cantumkan tautan sumber resmi.',
                'format_output_prompt' => 'Ringkasan kebijakan kesehatan, poin intervensi utama, tabel ringkasan, dan referensi resmi.',
                'input_data_label' => 'Ketik Topik Kesehatan (misal: stunting, imunisasi, DBD) lalu klik Cari Referensi',
                'input_data_example' => 'Pedoman percepatan penurunan stunting dan integrasi layanan kesehatan primer.',
                'output_widgets' => ['executive_summary', 'narrative', 'table'],
                'custom_output_structure' => "1. Ringkasan Informasi Kesehatan\n2. Sasaran & Langkah Intervensi\n3. Tabel Matriks Indikator\n4. Sumber Referensi Resmi",
                'parameters' => [
                    'temperature' => '0.30',
                    'max_tokens' => '8192',
                    'data_source_mode' => 'strict_input',
                    'output_depth' => 'standard',
                    'strict_data_mode' => '1',
                    'trusted_domains' => 'kemkes.go.id',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Penelaah Peraturan & Produk Hukum (BPK / JDIH)',
                'slug' => 'penelaah-peraturan-produk-hukum-bpk',
                'category' => 'Riset, Kebijakan & Hukum',
                'ai_topic_seed' => 'Mencari dan menelaah Undang-Undang, Peraturan Pemerintah, Perpres, dan Permendagri resmi dari database peraturan BPK dan Kemendagri.',
                'role_prompt' => 'Perancang Peraturan Perundang-undangan dan Analis Hukum Pemerintahan yang teliti memetakan dasar hukum dan kewajiban regulasi.',
                'context_prompt' => 'Inventarisasi dasar hukum, status keberlakuan peraturan, serta kewajiban instansi pemerintah.',
                'task_prompt' => '1) Identifikasi nomor, judul, dan pokok pengaturan dari {input_data}, 2) Petakan kewajiban dan pihak yang terdampak, 3) Susun matriks regulasi.',
                'constraints_prompt' => 'Rujuk persis pada nomor dan judul peraturan yang ditemukan. Jangan mengarang nomor pasal atau tahun peraturan.',
                'format_output_prompt' => 'Ringkasan regulasi, analisis pokok pengaturan, tabel matriks peraturan, dan tautan JDIH resmi.',
                'input_data_label' => 'Ketik Kata Kunci Peraturan (misal: SPBE, pengelolaan keuangan daerah) lalu klik Cari Referensi',
                'input_data_example' => 'Peraturan Presiden tentang Sistem Pemerintahan Berbasis Elektronik (SPBE).',
                'output_widgets' => ['executive_summary', 'narrative', 'table'],
                'custom_output_structure' => "1. Identitas & Ringkasan Regulasi\n2. Pokok-Pokok Pengaturan\n3. Tabel Matriks Kewajiban & Dampak\n4. Tautan Dokumen Hukum Resmi",
                'parameters' => [
                    'temperature' => '0.25',
                    'max_tokens' => '8192',
                    'data_source_mode' => 'strict_input',
                    'output_depth' => 'standard',
                    'strict_data_mode' => '1',
                    'trusted_domains' => 'peraturan.bpk.go.id, jdih.kemendagri.go.id',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Pemantau Informasi & Layanan Daerah (Indramayu & Jabar)',
                'slug' => 'pemantau-informasi-layanan-daerah-indramayu-jabar',
                'category' => 'Pemerintahan & Layanan Daerah',
                'ai_topic_seed' => 'Memantau pengumuman resmi, program pembangunan, dan layanan publik Pemerintah Kabupaten Indramayu dan Pemerintah Provinsi Jawa Barat.',
                'role_prompt' => 'Analis Informasi Publik dan Layanan Pemerintahan Daerah yang merangkum kebijakan, agenda, dan layanan masyarakat di wilayah Indramayu dan Jawa Barat.',
                'context_prompt' => 'Pemantauan rilis resmi Pemkab Indramayu dan Pemprov Jawa Barat untuk mendukung diseminasi informasi dan evaluasi layanan publik.',
                'task_prompt' => '1) Rangkum informasi utama dari {input_data}, 2) Identifikasi perangkat daerah pelaksana dan manfaat bagi masyarakat, 3) Susun poin ringkasan siap publikasi/laporan.',
                'constraints_prompt' => 'Gunakan bahasa informatif, jelas, dan berbasis rilis resmi pemda. Sertakan tautan sumber berita pemda.',
                'format_output_prompt' => 'Ringkasan berita/kebijakan daerah, poin penting layanan, tabel ringkasan, dan tautan sumber resmi.',
                'input_data_label' => 'Ketik Topik Daerah (misal: layanan publik, pertanian, infrastruktur Indramayu) lalu klik Cari Referensi',
                'input_data_example' => 'Program peningkatan layanan digital dan pembangunan infrastruktur di Kabupaten Indramayu.',
                'output_widgets' => ['executive_summary', 'narrative', 'table'],
                'custom_output_structure' => "1. Ringkasan Informasi Daerah\n2. Rincian Program & Perangkat Daerah\n3. Tabel Poin Utama & Tautan Resmi",
                'parameters' => [
                    'temperature' => '0.30',
                    'max_tokens' => '8192',
                    'data_source_mode' => 'strict_input',
                    'output_depth' => 'standard',
                    'strict_data_mode' => '1',
                    'trusted_domains' => 'indramayukab.go.id, jabarprov.go.id',
                ],
                'is_active' => true,
            ],
        ];

        foreach ($templates as $data) {
            AiTemplate::updateOrCreate(['slug' => $data['slug']], $data);
        }
    }
}
