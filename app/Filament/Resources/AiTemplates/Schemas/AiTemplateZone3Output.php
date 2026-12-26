<?php

namespace App\Filament\Resources\AiTemplates\Schemas;

use App\Services\AiTemplate\AiTemplateStudioService;
use App\Services\AiTemplate\AiTemplateVisualPromptBuilder;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Throwable;

class AiTemplateZone3Output
{
    /**
     * @return array<int, Section>
     */
    public static function make(): array
    {
        return [
            Section::make('Tahap 3: Konfigurasi 12 Komponen Visual, Statistika & Struktur Output')
                ->description('Pilih kombinasi grafik statistika (batang, garis, bulat/donat, radar, heatmap, kartu KPI), papan taktik 2D, diagram alur, atau minta AI merekomendasikannya.')
                ->schema([
                    Grid::make(['default' => 1, 'lg' => 12])->schema([
                        Grid::make(1)
                            ->schema([
                                CheckboxList::make('output_widgets')
                                    ->label('Komponen Visual & Statistika yang Disertakan')
                                    ->options(fn (): array => AiTemplateVisualPromptBuilder::catalogOptions())
                                    ->default(['executive_summary', 'narrative', 'table'])
                                    ->columns(2)
                                    ->hintAction(
                                        Action::make('recommendOutputAi')
                                            ->label('Rekomendasikan Visual & Struktur Terbaik (AI)')
                                            ->icon(Heroicon::OutlinedSparkles)
                                            ->color('success')
                                            ->action(function (Get $get, Set $set, AiTemplateStudioService $studio): void {
                                                try {
                                                    $rec = $studio->recommendOutputStructure([
                                                        'role_prompt' => $get('role_prompt'),
                                                        'context_prompt' => $get('context_prompt'),
                                                        'task_prompt' => $get('task_prompt'),
                                                    ]);
                                                    $set('output_widgets', $rec['widgets']);
                                                    $set('custom_output_structure', $rec['custom_structure']);

                                                    Notification::make()->title('Rekomendasi Visual Statistika & Kerangka Bab Diterapkan')->success()->send();
                                                } catch (Throwable $e) {
                                                    Notification::make()->title('Gagal Merekomendasikan Struktur')->body($e->getMessage())->danger()->send();
                                                }
                                            })
                                    ),

                                Textarea::make('custom_output_structure')
                                    ->label('Kerangka Susunan Bab / Struktur Kustom (Opsional — Bebas Sesuai Kebutuhan User)')
                                    ->placeholder("Contoh Statistika/Sepak Bola: 1. Kartu KPI & Ringkasan, 2. Peta Formasi 2D, 3. Grafik Batang & Donat Proporsi, 4. Grafik Radar Perbandingan, 5. Kesimpulan.\nContoh SOP/IT: I. Tujuan, II. Ruang Lingkup, III. Denah Topologi, IV. Matriks Risiko Heatmap, V. Prosedur.")
                                    ->rows(4),
                            ])
                            ->columnSpan(['default' => 1, 'lg' => 8]),

                        Placeholder::make('guide_zone_3')
                            ->label('Panduan Pilihan Grafik & Statistika')
                            ->content(new HtmlString(
                                '<div style="border-left: 3px solid #16a34a; padding-left: 12px; font-size: 0.8rem; line-height: 1.55;">'
                                . '<p style="margin:0 0 6px 0;"><strong>Grafik Statistika:</strong> Gunakan <em>Grafik Batang</em> untuk perbandingan angka, <em>Grafik Garis</em> untuk tren waktu, dan <em>Grafik Bulat/Donat</em> untuk komposisi persentase (%).</p>'
                                . '<p style="margin:0 0 6px 0;"><strong>Analisis Multi-Dimensi:</strong> Gunakan <em>Grafik Radar</em> untuk membandingkan 5–6 metrik sekaligus dan <em>Heatmap</em> untuk tingkat intensitas/risiko.</p>'
                                . '<p style="margin:0;"><strong>Papan Taktik / Denah 2D:</strong> Menggambar lapangan formasi pemain atau arsitektur jaringan.</p>'
                                . '</div>'
                            ))
                            ->columnSpan(['default' => 1, 'lg' => 4]),
                    ]),
                ]),
            Section::make('Tahap 4: Akurasi Sumber Data, Referensi Web & Parameter Model')
                ->description('Atur kebijakan sumber data akurat (ketat dari input, rujukan web/artikel terverifikasi, atau wawasan umum) yang berlaku otomatis saat template dijalankan maupun di Workspace Chat.')
                ->schema([
                    Grid::make(['default' => 1, 'lg' => 12])->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('data_source_mode_ui')
                                    ->label('Kebijakan Sumber Data & Referensi')
                                    ->options([
                                        'strict_input' => '1. Ketat Hanya dari Input & Lampiran (Anti-Halusinasi)',
                                        'web_grounding' => '2. Input + Referensi Web & Link Artikel Akurat (Google Search)',
                                        'general_knowledge' => '3. Wawasan Umum AI (Ide & Brainstorming Bebas)',
                                    ])
                                    ->default('web_grounding')
                                    ->dehydrated(false)
                                    ->afterStateHydrated(function (Select $component, Get $get): void {
                                        $params = is_array($get('parameters')) ? $get('parameters') : [];
                                        $legacyStrict = ($params['strict_data_mode'] ?? '1') === '1';
                                        $defaultMode = $params['data_source_mode'] ?? ($legacyStrict ? 'strict_input' : 'web_grounding');
                                        $component->state((string) $defaultMode);
                                    })
                                    ->live()
                                    ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                        $params = is_array($get('parameters')) ? $get('parameters') : [];
                                        $mode = (string) ($state ?? 'web_grounding');
                                        $params['data_source_mode'] = $mode;
                                        $params['strict_data_mode'] = $mode === 'strict_input' ? '1' : '0';
                                        $set('parameters', $params);
                                    }),

                                Select::make('output_depth_ui')
                                    ->label('Tingkat Kedalaman Pembahasan')
                                    ->options([
                                        'concise' => 'Ringkas & Padat (Eksekutif 1 Halaman)',
                                        'standard' => 'Standar Terstruktur (Seimbang)',
                                        'deep' => 'Mendalam & Komprehensif (Analisis Detail)',
                                    ])
                                    ->default('standard')
                                    ->dehydrated(false)
                                    ->afterStateHydrated(function (Select $component, Get $get): void {
                                        $params = is_array($get('parameters')) ? $get('parameters') : [];
                                        $component->state((string) ($params['output_depth'] ?? 'standard'));
                                    })
                                    ->live()
                                    ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                        $params = is_array($get('parameters')) ? $get('parameters') : [];
                                        $params['output_depth'] = (string) ($state ?? 'standard');
                                        $set('parameters', $params);
                                    }),

                                TextInput::make('trusted_domains_ui')
                                    ->label('Domain / Situs Rujukan Prioritas (Opsional — Pisahkan dengan Koma)')
                                    ->placeholder('Contoh: bps.go.id, kemkes.go.id, peraturan.bpk.go.id, transfermarkt.com')
                                    ->dehydrated(false)
                                    ->afterStateHydrated(function (TextInput $component, Get $get): void {
                                        $params = is_array($get('parameters')) ? $get('parameters') : [];
                                        $component->state((string) ($params['trusted_domains'] ?? ''));
                                    })
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                        $params = is_array($get('parameters')) ? $get('parameters') : [];
                                        $params['trusted_domains'] = trim((string) ($state ?? ''));
                                        $set('parameters', $params);
                                    })
                                    ->columnSpanFull(),

                                KeyValue::make('parameters')
                                    ->label('Parameter Teknis Model')
                                    ->keyLabel('Nama Parameter')
                                    ->valueLabel('Nilai')
                                    ->default([
                                        'temperature' => '0.35',
                                        'max_tokens' => '8192',
                                        'data_source_mode' => 'web_grounding',
                                        'output_depth' => 'standard',
                                        'strict_data_mode' => '0',
                                        'trusted_domains' => '',
                                    ])
                                    ->formatStateUsing(function ($state): array {
                                        if (! is_array($state) || empty($state)) {
                                            return [
                                                'temperature' => '0.35',
                                                'max_tokens' => '8192',
                                                'data_source_mode' => 'web_grounding',
                                                'output_depth' => 'standard',
                                                'strict_data_mode' => '0',
                                                'trusted_domains' => '',
                                            ];
                                        }

                                        $clean = [];
                                        foreach ($state as $k => $v) {
                                            if (is_scalar($v) || $v === null) {
                                                $clean[(string) $k] = is_bool($v) ? ($v ? '1' : '0') : (string) $v;
                                            }
                                        }

                                        return $clean;
                                    })
                                    ->addActionLabel('Tambah Parameter')
                                    ->columnSpanFull(),
                            ])
                            ->columnSpan(['default' => 1, 'lg' => 8]),

                        Placeholder::make('guide_zone_4')
                            ->label('Panduan Kebijakan Sumber Data')
                            ->content(new HtmlString(
                                '<div style="border-left: 3px solid #d97706; padding-left: 12px; font-size: 0.8rem; line-height: 1.55;">'
                                . '<p style="margin:0 0 6px 0;"><strong>1. Ketat Hanya dari Input:</strong> AI dilarang mengambil data luar; wajib murni dari file Excel/CSV/teks Anda.</p>'
                                . '<p style="margin:0 0 6px 0;"><strong>2. Referensi Web & Link Akurat:</strong> AI otomatis membaca link artikel (<code>https://...</code>) yang Anda tempel & mencari data terverifikasi lewat Google Search dengan mencantumkan sumber rujukan.</p>'
                                . '<p style="margin:0;"><strong>Situs Prioritas:</strong> Batasi rujukan ke situs resmi (misal <code>bps.go.id</code>) agar data makin kredibel.</p>'
                                . '</div>'
                            ))
                            ->columnSpan(['default' => 1, 'lg' => 4]),
                    ]),
                ]),
        ];
    }
}
