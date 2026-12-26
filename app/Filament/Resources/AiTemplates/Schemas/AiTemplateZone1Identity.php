<?php

namespace App\Filament\Resources\AiTemplates\Schemas;

use App\Filament\Resources\AiTemplates\AiTemplateResource;
use App\Models\AiTemplate;
use App\Services\AiTemplate\AiTemplateSimilarityService;
use App\Services\AiTemplate\AiTemplateStudioService;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Throwable;

class AiTemplateZone1Identity
{
    public static function make(): Section
    {
        return Section::make('Tahap 1: Identitas Template & Asisten Perancang Cepat (AI)')
            ->description('Cek template yang sudah ada untuk dikustomisasi, atau ketik topik baru agar AI merancang 6 variabel dasarnya.')
            ->schema([
                Grid::make(['default' => 1, 'lg' => 12])->schema([
                    Grid::make(2)
                        ->schema([
                            Select::make('clone_from_template_id')
                                ->label('Gunakan Template yang Sudah Ada sebagai Basis Kustomisasi (Opsional)')
                                ->placeholder('-- Pilih template yang sudah ada untuk disalin & ditambah fiturnya --')
                                ->options(fn (?AiTemplate $record): array => app(AiTemplateSimilarityService::class)->getBaseTemplateOptions($record?->id))
                                ->searchable()
                                ->dehydrated(false)
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set): void {
                                    if (! $state) {
                                        return;
                                    }
                                    $base = AiTemplate::find((int) $state);
                                    if (! $base) {
                                        return;
                                    }

                                    $set('category', $base->category ?: 'Umum & Produktivitas');
                                    $set('ai_topic_seed', $base->ai_topic_seed ?? '');
                                    $set('role_prompt', $base->role_prompt ?? '');
                                    $set('context_prompt', $base->context_prompt ?? '');
                                    $set('task_prompt', $base->task_prompt ?? '');
                                    $set('constraints_prompt', $base->constraints_prompt ?? '');
                                    $set('format_output_prompt', $base->format_output_prompt ?? '');
                                    $set('input_data_label', $base->input_data_label ?? '');
                                    $set('input_data_example', $base->input_data_example ?? '');
                                    $set('output_widgets', is_array($base->output_widgets) ? $base->output_widgets : ['executive_summary', 'narrative', 'table']);
                                    $set('custom_output_structure', $base->custom_output_structure ?? '');

                                    Notification::make()
                                        ->title("Basis '{$base->name}' Berhasil Dimuat")
                                        ->body('Silakan beri nama varian baru dan tambahkan fitur grafik/struktur sesuai kebutuhan Anda.')
                                        ->success()
                                        ->send();
                                })
                                ->columnSpanFull(),
                            TextInput::make('name')
                                ->label('Nama Template')
                                ->placeholder('Contoh: Analis Taktik Sepak Bola / Penyusun SOP SPBE')
                                ->required()
                                ->maxLength(150)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug((string) $state))),

                            TextInput::make('slug')
                                ->label('Slug Unik')
                                ->required()
                                ->maxLength(160)
                                ->alphaDash()
                                ->unique(AiTemplate::class, 'slug', ignoreRecord: true),

                            Select::make('category')
                                ->label('Kategori Bidang (Pilih atau Buat Baru)')
                                ->options(function (Get $get): array {
                                    $opts = app(AiTemplateSimilarityService::class)->getDynamicCategories();
                                    $current = trim((string) $get('category'));
                                    if ($current !== '' && ! isset($opts[$current])) {
                                        $opts[$current] = $current;
                                    }

                                    return $opts;
                                })
                                ->searchable()
                                ->createOptionForm([
                                    TextInput::make('new_category')
                                        ->label('Nama Kategori Baru')
                                        ->placeholder('Contoh: Analisis Sepak Bola / Audit Keuangan')
                                        ->required(),
                                ])
                                ->createOptionUsing(fn (array $data): string => trim((string) ($data['new_category'] ?? 'Umum')))
                                ->default('Umum & Produktivitas')
                                ->required(),

                            Toggle::make('is_active')
                                ->label('Status Aktif')
                                ->default(true)
                                ->inline(false),

                            Placeholder::make('similarity_alert')
                                ->hiddenLabel()
                                ->visible(function (Get $get, ?AiTemplate $record): bool {
                                    $probe = trim((string) $get('name') . ' ' . (string) $get('ai_topic_seed'));
                                    return app(AiTemplateSimilarityService::class)->findSimilarTemplates($probe, $record?->id)->isNotEmpty();
                                })
                                ->content(function (Get $get, ?AiTemplate $record): HtmlString {
                                    $probe = trim((string) $get('name') . ' ' . (string) $get('ai_topic_seed'));
                                    $matches = app(AiTemplateSimilarityService::class)->findSimilarTemplates($probe, $record?->id);

                                    $itemsHtml = '';
                                    foreach ($matches as $m) {
                                        $runUrl = AiTemplateResource::getUrl('run', ['record' => $m['id']]);
                                        $editUrl = AiTemplateResource::getUrl('edit', ['record' => $m['id']]);
                                        $itemsHtml .= "<li style='margin: 3px 0;'><strong>" . e($m['name']) . "</strong> ({$m['category']} — kemiripan {$m['score']}%) — "
                                            . "<a href='{$runUrl}' style='color:#16a34a;font-weight:700;text-decoration:underline;'>Pakai Langsung</a> | "
                                            . "<a href='{$editUrl}' style='color:#2563eb;font-weight:700;text-decoration:underline;'>Edit Aslinya</a></li>";
                                    }

                                    return new HtmlString(
                                        '<div style="padding: 10px 14px; border-radius: 8px; border: 1px solid #f59e0b; background: rgba(245, 158, 11, 0.1); font-size: 0.82rem;">'
                                        . '<strong>Perhatian — Template Serupa Sudah Tersedia:</strong>'
                                        . '<ul style="margin: 4px 0 6px 18px; padding: 0;">' . $itemsHtml . '</ul>'
                                        . '<span>Jika tetap ingin membuat versi kustom dengan fitur tambahan, pilih template di atas pada dropdown <strong>Basis Kustomisasi</strong> agar tidak perlu mengetik dari nol.</span>'
                                        . '</div>'
                                    );
                                })
                                ->columnSpanFull(),
                            Textarea::make('ai_topic_seed')
                                ->label('Bantuan AI: Ketik Topik / Tujuan Template yang Ingin Dibuat')
                                ->placeholder('Contoh: Buatkan template untuk menganalisis formasi dan statistik pertandingan sepak bola...')
                                ->rows(2)
                                ->live(onBlur: true)
                                ->columnSpanFull()
                                ->hintAction(
                                    Action::make('autoDraftSixElements')
                                        ->label('Rancang 6 Variabel Otomatis (AI)')
                                        ->icon(Heroicon::OutlinedSparkles)
                                        ->color('info')
                                        ->action(function (Get $get, Set $set, AiTemplateStudioService $studio): void {
                                            $topic = trim((string) $get('ai_topic_seed'));
                                            if ($topic === '') {
                                                Notification::make()->title('Isi Topik Terlebih Dahulu')->warning()->send();
                                                return;
                                            }
                                            try {
                                                $draft = $studio->draftSixElementsFromTopic($topic, (string) $get('category'));
                                                if (trim((string) $get('name')) === '' && ! empty($draft['name'])) {
                                                    $set('name', $draft['name']);
                                                    $set('slug', Str::slug($draft['name']));
                                                }
                                                $set('role_prompt', $draft['role_prompt'] ?? '');
                                                $set('context_prompt', $draft['context_prompt'] ?? '');
                                                $set('task_prompt', $draft['task_prompt'] ?? '');
                                                $set('constraints_prompt', $draft['constraints_prompt'] ?? '');
                                                $set('format_output_prompt', $draft['format_output_prompt'] ?? '');
                                                $set('input_data_label', $draft['input_data_label'] ?? '');
                                                $set('input_data_example', $draft['input_data_example'] ?? '');

                                                Notification::make()->title('6 Variabel Dasar Berhasil Dirumuskan AI')->success()->send();
                                            } catch (Throwable $e) {
                                                Notification::make()->title('Gagal Merumuskan Template')->body($e->getMessage())->danger()->send();
                                            }
                                        })
                                ),
                        ])
                        ->columnSpan(['default' => 1, 'lg' => 8]),

                    Placeholder::make('guide_zone_1')
                        ->label('Panduan & Contoh Tahap 1')
                        ->content(new HtmlString(
                            '<div style="border-left: 3px solid #4f46e5; padding-left: 12px; font-size: 0.82rem; line-height: 1.55;">'
                            . '<p style="margin:0 0 6px 0;"><strong>Kustomisasi Template Ada:</strong> Pilih template pada dropdown paling atas untuk menyalin isinya lalu tambahkan grafik/fitur baru.</p>'
                            . '<p style="margin:0 0 6px 0;"><strong>Deteksi Otomatis:</strong> Sistem otomatis memberi tahu jika nama/topik mirip dengan template yang sudah dibuat.</p>'
                            . '<p style="margin:0;"><strong>Buat Baru via AI:</strong> Ketik topik pada kotak <em>Bantuan AI</em> lalu klik <strong>Rancang 6 Variabel Otomatis</strong>.</p>'
                            . '</div>'
                        ))
                        ->columnSpan(['default' => 1, 'lg' => 4]),
                ]),
            ]);
    }
}
