<?php

namespace App\Filament\Resources\MonitoredArticles\Tables;

use App\Models\MonitoredArticle;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class MonitoredArticlesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->columns([
                TextColumn::make('title')
                    ->label('Berita / Isu Trending')
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::SemiBold)
                    ->wrap()
                    ->limit(85)
                    ->description(function (MonitoredArticle $record): string {
                        $sourceName = $record->source?->name ?? 'Input Manual';
                        $timeAgo = $record->published_at?->diffForHumans() ?? $record->created_at?->diffForHumans();

                        return "{$sourceName} • {$timeAgo}";
                    }),

                TextColumn::make('policy_scope')
                    ->label('Cakupan & Fokus Kebijakan')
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
                    ->description(function (MonitoredArticle $record): string {
                        $topicName = $record->policyTopic?->name
                            ?? $record->ai_insights['policy_topic']
                            ?? $record->general_category
                            ?? 'Umum';

                        $tags = $record->ai_insights['trending_keywords'] ?? [];
                        $tagText = (! empty($tags) && is_array($tags))
                            ? ' • #' . implode(' #', array_slice($tags, 0, 2))
                            : '';

                        return Str::limit($topicName, 42) . $tagText;
                    })
                    ->sortable(),

                TextColumn::make('public_sentiment')
                    ->label('Sentimen Publik')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'positive' => 'success',
                        'negative' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'positive' => 'Positif',
                        'negative' => 'Negatif',
                        default => 'Netral',
                    })
                    ->description(function (MonitoredArticle $record): string {
                        $score = (float) ($record->sentiment_score ?? 0);
                        $formatted = ($score > 0 ? '+' : '') . number_format($score, 2);

                        return "Skor: {$formatted}";
                    })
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

                SelectFilter::make('public_sentiment')
                    ->label('Sentimen Publik')
                    ->placeholder('Semua Sentimen')
                    ->options([
                        'positive' => 'Positif',
                        'negative' => 'Negatif',
                        'neutral' => 'Netral',
                    ]),

                SelectFilter::make('policy_topic_id')
                    ->label('Fokus Kebijakan Master')
                    ->placeholder('Semua Fokus Kebijakan')
                    ->relationship('policyTopic', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('media_source_id')
                    ->label('Sumber Media')
                    ->placeholder('Semua Sumber Media')
                    ->relationship('source', 'name')
                    ->searchable()
                    ->preload(),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(4)
            ->recordActions([
                MonitoredArticleTableActions::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    MonitoredArticleTableActions::bulkReanalyze(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
