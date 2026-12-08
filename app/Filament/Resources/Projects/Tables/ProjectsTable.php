<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Enums\ProjectStatus;
use App\Filament\Actions\ProjectImportAction;
use App\Filament\Exports\ProjectExporter;
use App\Filament\Imports\ProjectImporter;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Vite;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->striped()
            ->deferLoading()
            ->paginated([10, 25, 50, 100, 'all'])
            ->extremePaginationLinks()
            ->defaultPaginationPageOption(25)
            ->defaultSort('id', direction: 'desc')
            ->searchPlaceholder('Search by ID, Title, Slug')
            ->persistSortInSession()
            ->persistSearchInSession()
            ->reorderableColumns()
            ->deferColumnManager(false)
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),
                ImageColumn::make('image')
                    ->label('Image')
                    ->disk('public')
                    ->visibility('public')
                    ->defaultImageUrl(Vite::asset('resources/js/assets/images/default-image.webp'))
                    ->imageHeight(50),

                TextColumn::make('title')
                    ->limit(30)
                    ->searchable(),

                TextColumn::make('tags')
                    ->badge()
                    ->extraAttributes([
                        'class' => 'max-w-xs overflow-hidden',
                        'style' => 'max-width: 200px;',
                    ])
                    ->wrap()
                    ->separator(',')
                    ->color('primary')
                    ->size(TextSize::Medium)
                    ->icon(Heroicon::Tag)
                    ->searchable(),

                TextColumn::make('slug')
                    ->limit(30)
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('description')
                    ->limit(30)
                    ->searchable()
                    ->html()
                    ->formatStateUsing(fn (string $state): string => strip_tags($state))
                    ->tooltip(fn (string $state): string => strip_tags($state))
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('excerpt')
                    ->limit(30)
                    ->searchable()
                    ->tooltip(fn (string $state): string => $state)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('url')
                    ->limit(30)
                    ->searchable()
                    ->icon(Heroicon::Link)
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->openUrlInNewTab(),
                TextColumn::make('github_url')
                    ->limit(30)
                    ->searchable()
                    ->icon(Heroicon::ServerStack)
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->openUrlInNewTab(),

                TextColumn::make('completed_at')
                    ->date()
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                ToggleColumn::make('is_featured')
                    ->authorize()
                    ->sortable()
                    ->alignCenter()
                    ->onColor('success')
                    ->offColor('danger'),

                TextInputColumn::make('order')
                    ->authorize()
                    ->label('Order')
                    ->tooltip('For manual sorting, high:0, low:100')
                    ->type('number')
                    ->inputMode('numeric')
                    ->rules(['integer', 'min:0', 'max:100'])
                    ->alignCenter()
                    ->width('1%')
                    ->sortable(),

                IconColumn::make('status')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->stackedOnMobile()
            ->filters([
                SelectFilter::make('status')
                    ->label('Filter by status')
                    ->options(ProjectStatus::class)
                    ->multiple()
                    ->native(false),

                TernaryFilter::make('is_featured')
                    ->label('Recommended')
                    ->placeholder('All projects')
                    ->trueLabel('Only Recommended')
                    ->falseLabel('Without Recommendation')
                    ->native(false),

                TernaryFilter::make('image')
                    ->label('Availability of cover')
                    ->placeholder('All projects')
                    ->trueLabel('With cover')
                    ->falseLabel('Without cover')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('image'),
                        false: fn (Builder $query) => $query->whereNull('image'),
                    )
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->persistFiltersInSession()
            ->headerActions([
                ProjectImportAction::make()
                    ->importer(ProjectImporter::class)
                    ->authorize('create')
                    ->chunkSize(100)
                    ->csvDelimiter(';'),
                ExportAction::make()
                    ->exporter(ProjectExporter::class)
                    ->chunkSize(100),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()
                        ->hiddenLabel(),
                    EditAction::make()
                        ->hiddenLabel(),
                    DeleteAction::make()
                        ->hiddenLabel(),
                ])->buttonGroup(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
                ExportBulkAction::make()
                    ->exporter(ProjectExporter::class)
                    ->chunkSize(100),
            ]);
    }
}
