<?php

namespace App\Filament\Resources\AiTemplates\Schemas;

use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Illuminate\Support\HtmlString;

class AiTemplateZone2Variables
{
    public static function make(): Section
    {
        return Section::make('Tahap 2: 6 Variabel Dasar Template ({role}, {context}, {task}, {constraints}, {format_output}, {input_data})')
            ->description('Setiap variabel di sisi kiri dilengkapi panduan dan contoh konkret di sisi kanan.')
            ->schema([
                self::row(
                    Textarea::make('role_prompt')->label('1. {role} — Peran & Keahlian AI')->placeholder('Siapa AI ini? Sebutkan keahlian dan sudut pandangnya...')->required()->rows(3),
                    'Panduan & Contoh {role}',
                    '<strong>Fungsi:</strong> Menentukan kepakaran AI agar jawabannya tajam.<br><strong>Contoh A:</strong> <em>"Analis Taktik Sepak Bola berlisensi AFC Pro yang ahli membaca data xG dan transisi."</em><br><strong>Contoh B:</strong> <em>"Praktisi Tata Kelola SPBE & Penyusun SOP Instansi Pemerintah."</em>'
                ),
                self::row(
                    Textarea::make('context_prompt')->label('2. {context} — Latar Belakang & Situasi')->placeholder('Jelaskan situasi, regulasi, atau lingkungan penggunaan template ini...')->required()->rows(3),
                    'Panduan & Contoh {context}',
                    '<strong>Fungsi:</strong> Memberi batasan situasi agar AI tidak melenceng keluar topik.<br><strong>Contoh A:</strong> <em>"Evaluasi jeda babak pertama untuk menentukan pergantian pemain di babak kedua."</em><br><strong>Contoh B:</strong> <em>"Dokumen standar operasional layanan pusat data untuk persiapan audit."</em>'
                ),
                self::row(
                    Textarea::make('task_prompt')->label('3. {task} — Tugas Utama yang Harus Dikerjakan')->placeholder('Tuliskan langkah-langkah kerja spesifik yang harus dilakukan AI terhadap {input_data}...')->required()->rows(3),
                    'Panduan & Contoh {task}',
                    '<strong>Fungsi:</strong> Instruksi langkah demi langkah atas bahan yang diberikan user.<br><strong>Contoh:</strong> <em>"1) Identifikasi kelemahan lini pertahanan, 2) Bandingkan efektivitas serangan sayap, 3) Berikan 3 opsi penyesuaian taktik."</em>'
                ),
                self::row(
                    Textarea::make('constraints_prompt')->label('4. {constraints} — Batasan, Aturan & Gaya Bahasa')->placeholder('Aturan yang wajib dipatuhi atau dilarang (misal: gaya bahasa manusia, tidak bertele-tele)...')->required()->rows(3),
                    'Panduan & Contoh {constraints}',
                    '<strong>Fungsi:</strong> Mencegah bahasa klise AI dan menjaga objektivitas data.<br><strong>Contoh:</strong> <em>"Gunakan bahasa manusia yang lugas dan langsung ke inti, hindari kata klise seperti komprehensif/optimal, dan wajib merujuk pada angka pada data input."</em>'
                ),
                self::row(
                    Textarea::make('format_output_prompt')->label('5. {format_output} — Bentuk Dasar Penyajian Hasil')->placeholder('Jelaskan bagaimana hasil akhir harus disusun...')->required()->rows(3),
                    'Panduan & Contoh {format_output}',
                    '<strong>Fungsi:</strong> Mengatur susunan jawaban agar siap baca atau siap cetak.<br><strong>Contoh:</strong> <em>"Sajikan dimulai dari ringkasan poin kunci, diikuti tabel perbandingan angka, dan ditutup rekomendasi tindakan nyata."</em>'
                ),
                self::row(
                    Grid::make(1)->schema([
                        TextInput::make('input_data_label')->label('6. {input_data} — Label Petunjuk Bahan Mentah untuk Pengguna')->placeholder('Contoh: Tempelkan Statistik Pertandingan / Draf Log / Poin Masalah di Sini')->required(),
                        Textarea::make('input_data_example')->label('Contoh Isi {input_data} (Sebagai Panduan User saat Menjalankan Template)')->placeholder('Contoh: Penguasaan bola 58% vs 42%, shots on target 6 vs 2...')->rows(2),
                    ]),
                    'Panduan & Contoh {input_data}',
                    '<strong>Fungsi:</strong> Slot dinamis yang akan diisi bahan mentah oleh pengguna setiap kali template dijalankan.<br><strong>Tips:</strong> Tuliskan contoh input yang realistis agar pengguna langsung paham data apa yang harus ditempel.'
                ),
            ]);
    }

    private static function row($leftComponent, string $guideTitle, string $guideHtml): Grid
    {
        return Grid::make(['default' => 1, 'lg' => 12])->schema([
            $leftComponent->columnSpan(['default' => 1, 'lg' => 8]),
            Placeholder::make(md5($guideTitle))
                ->label($guideTitle)
                ->content(new HtmlString('<div style="border-left: 3px solid #0284c7; padding-left: 12px; font-size: 0.8rem; line-height: 1.5;">' . $guideHtml . '</div>'))
                ->columnSpan(['default' => 1, 'lg' => 4]),
        ]);
    }
}
