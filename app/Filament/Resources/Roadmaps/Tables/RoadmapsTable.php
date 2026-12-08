<?php

namespace App\Filament\Resources\Roadmaps\Tables;

use App\Filament\Pages\ItemTree;
use App\Focus\Palette;
use App\Focus\RoadmapService;
use App\Models\Roadmap;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Component;

class RoadmapsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label(__('admin.roadmaps.label'))
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),
                TextColumn::make('color')
                    ->label(__('admin.roadmaps.color'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Palette::name($state))
                    ->color(fn (?string $state): string => Palette::filamentColor($state)),
                TextColumn::make('is_active')
                    ->label(__('admin.roadmaps.status'))
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? __('admin.roadmaps.active') : __('admin.roadmaps.inactive'))
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                TextColumn::make('root_items_count')
                    ->counts('rootItems')
                    ->label(__('admin.roadmaps.phases'))
                    ->numeric()
                    ->alignCenter(),
                TextColumn::make('items_count')
                    ->counts('items')
                    ->label(__('admin.roadmaps.items'))
                    ->numeric()
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('admin.roadmaps.updated'))
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('is_active', 'desc')
            ->recordActions([
                Action::make('tree')
                    ->label(__('admin.roadmaps.tree'))
                    ->icon(Heroicon::OutlinedQueueList)
                    ->url(fn (Roadmap $record): string => ItemTree::getUrl(['roadmap' => $record->id])),
                Action::make('activate')
                    ->label(__('admin.roadmaps.activate'))
                    ->icon(Heroicon::OutlinedBolt)
                    ->color('success')
                    ->visible(fn (Roadmap $record): bool => ! $record->is_active)
                    ->requiresConfirmation()
                    ->modalHeading(__('admin.roadmaps.activate_heading'))
                    ->modalDescription(__('admin.roadmaps.activate_description'))
                    ->action(function (Roadmap $record, Component $livewire): void {
                        app(RoadmapService::class)->activate($record);

                        Notification::make()
                            ->title(__('admin.roadmaps.activated', ['title' => $record->title]))
                            ->success()
                            ->send();

                        $livewire->resetTable();
                    }),
                Action::make('duplicate')
                    ->label(__('admin.roadmaps.duplicate'))
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->requiresConfirmation()
                    ->modalHeading(__('admin.roadmaps.duplicate_heading'))
                    ->modalDescription(__('admin.roadmaps.duplicate_description'))
                    ->action(function (Roadmap $record, Component $livewire): void {
                        $copy = app(RoadmapService::class)->duplicate($record);

                        Notification::make()
                            ->title(__('admin.roadmaps.duplicated', ['title' => $copy->title]))
                            ->success()
                            ->send();

                        $livewire->resetTable();
                    }),
                EditAction::make()->label(__('admin.roadmaps.edit')),
                DeleteAction::make()->label(__('admin.roadmaps.delete')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
