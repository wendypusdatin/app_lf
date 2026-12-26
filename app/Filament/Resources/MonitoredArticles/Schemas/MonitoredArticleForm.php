<?php

namespace App\Filament\Resources\MonitoredArticles\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class MonitoredArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Artikel / Postingan Tren')
                    ->description('Masukkan teks berita atau postingan media sosial untuk dianalisis oleh Gemini AI.')
                    ->schema([
                        Select::make('media_source_id')
                            ->label('Sumber Media')
                            ->relationship('source', 'name', fn (Builder $query) => $query->where('is_active', true))
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        DateTimePicker::make('published_at')
                            ->label('Waktu Publikasi')
                            ->default(now()),

                        TextInput::make('title')
                            ->label('Judul Berita / Topik Tren')
                            ->required()
                            ->string()
                            ->minLength(5)
                            ->maxLength(300)
                            ->columnSpanFull()
                            ->dehydrateStateUsing(fn (string $state): string => strip_tags(trim($state))),

                        TextInput::make('article_url')
                            ->label('URL Sumber Artikel (Opsional)')
                            ->url()
                            ->maxLength(500)
                            ->nullable()
                            ->columnSpanFull(),

                        Textarea::make('raw_content')
                            ->label('Isi Teks Berita / Narasi Publik')
                            ->required()
                            ->string()
                            ->minLength(20)
                            ->maxLength(25000)
                            ->rows(7)
                            ->columnSpanFull()
                            ->dehydrateStateUsing(fn (string $state): string => strip_tags(trim($state))),
                    ])
                    ->columns(2),

                Section::make('Hasil Klasifikasi Kebijakan & Sentimen Gemini AI')
                    ->description('Otomatis dikelompokkan berdasarkan Kategori Umum, Kebijakan Pemerintah Umum, dan Khusus Kemensos.')
                    ->schema([
                        TextInput::make('general_category')
                            ->label('Kategori Umum')
                            ->disabled(),

                        Select::make('policy_scope')
                            ->label('Cakupan Kebijakan')
                            ->options([
                                'kemensos' => 'Khusus Kementerian Sosial (Kemensos)',
                                'general_gov' => 'Kebijakan Pemerintah Umum',
                                'non_policy' => 'Bukan Isu Kebijakan',
                            ])
                            ->disabled(),

                        Select::make('kemensos_aspect')
                            ->label('Aspek Kebijakan Kemensos')
                            ->options([
                                'akurasi_data' => 'Akurasi Data (DTKS / DTSEN)',
                                'penyaluran_bansos' => 'Penyaluran Bansos (PKH / BPNT)',
                                'penyalahgunaan_korupsi' => 'Penyalahgunaan / Korupsi Bansos',
                                'politisasi_bansos' => 'Politisasi Bansos',
                                'pengawasan_sekolah_rakyat' => 'Pengawasan & Sekolah Rakyat',
                                'bukan_kemensos' => 'Bukan Kebijakan Kemensos',
                            ])
                            ->disabled(),

                        Select::make('policy_stance')
                            ->label('Sikap Narasi Kebijakan')
                            ->options([
                                'pro_policy' => 'Pro Kebijakan',
                                'contra_policy' => 'Kontra / Kritik Kebijakan',
                                'neutral_policy' => 'Netral Kebijakan',
                                'non_policy' => 'Non-Kebijakan',
                            ])
                            ->disabled(),

                        Select::make('public_sentiment')
                            ->label('Sentimen Respon Publik')
                            ->options([
                                'positive' => 'Positif',
                                'negative' => 'Negatif',
                                'neutral' => 'Netral',
                            ])
                            ->disabled(),

                        TextInput::make('sentiment_score')
                            ->label('Skor Sentimen (-1.00 s/d +1.00)')
                            ->disabled(),

                        Textarea::make('executive_summary')
                            ->label('Ringkasan Eksekutif AI')
                            ->rows(3)
                            ->disabled()
                            ->columnSpanFull(),

                        KeyValue::make('ai_insights')
                            ->label('Detail Entitas, Catatan Sentimen & Kata Kunci (JSONB)')
                            ->disabled()
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
