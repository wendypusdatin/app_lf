<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\MonitoredArticles\MonitoredArticleResource;
use App\Models\MonitoredArticle;
use Filament\Actions\Action;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Str;

class NegativeSentimentArticlesTable extends BaseWidget
{
    protected static bool $isDiscovered = false;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Radar Isu Sentimen Negatif & Tautan Sumber Berita')
            ->description('Daftar berita bersentimen negatif diurutkan dari skor paling kritis beserta tautan langsung ke sumber aslinya.')
            ->query(
                MonitoredArticle::query()
                    ->with(['source:id,name', 'policyTopic:id,name'])
                    ->where('user_id', auth()->id())
                    ->where('status', 'analyzed')
                    ->where('public_sentiment', 'negative')
                    ->orderBy('sentiment_score', 'asc')
            )
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Berita / Isu Negatif')
                    ->weight(FontWeight::SemiBold)
                    ->wrap()
                    ->limit(80)
                    ->url(fn (MonitoredArticle $record): ?string => $record->article_url, shouldOpenInNewTab: true)
                    ->color('danger')
                    ->description(function (MonitoredArticle $record): string {
                        $source = $record->source?->name ?? 'Input Manual';
                        $date = $record->published_at?->format('d M Y H:i') ?? $record->created_at?->format('d M Y H:i');
                        $note = $record->ai_insights['public_reaction_notes'] ?? $record->executive_summary ?? '';

                        return "{$source} ({$date}) — " . Str::limit($note, 110);
                    }),

                TextColumn::make('policy_scope')
                    ->label('Cakupan & Fokus')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'kemensos' => 'primary',
                        'general_gov' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'kemensos' => 'Khusus Kemensos',
                        'general_gov' => 'Pemerintah Umum',
                        default => 'Non-Kebijakan',
                    })
                    ->description(fn (MonitoredArticle $record): string => $record->policyTopic?->name ?? $record->general_category ?? '-'),

                TextColumn::make('sentiment_score')
                    ->label('Skor Kritis')
                    ->badge()
                    ->color('danger')
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 2))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('policy_scope')
                    ->label('Cakupan Kebijakan')
                    ->placeholder('Semua Cakupan')
                    ->options([
                        'kemensos' => 'Khusus Kemensos',
                        'general_gov' => 'Pemerintah Umum',
                        'non_policy' => 'Non-Kebijakan',
                    ]),

                SelectFilter::make('policy_topic_id')
                    ->label('Fokus Kebijakan Master')
                    ->placeholder('Semua Fokus Kebijakan')
                    ->relationship('policyTopic', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('media_source_id')
                    ->label('Sumber Media')
                    ->placeholder('Semua Sumber')
                    ->relationship('source', 'name'),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->recordActions([
                Action::make('visitSource')
                    ->label('Buka Sumber')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('danger')
                    ->size('xs')
                    ->visible(fn (MonitoredArticle $record): bool => ! empty($record->article_url))
                    ->url(fn (MonitoredArticle $record): ?string => $record->article_url, shouldOpenInNewTab: true),

                Action::make('viewDetail')
                    ->label('Detail AI')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->size('xs')
                    ->url(fn (MonitoredArticle $record): string => MonitoredArticleResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
