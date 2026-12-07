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
                    ->label('Roadmap')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),
                TextColumn::make('color')
                    ->label('Color')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Palette::name($state))
                    ->color(fn (?string $state): string => Palette::filamentColor($state)),
                TextColumn::make('is_active')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Activo' : 'Inactivo')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                TextColumn::make('root_items_count')
                    ->counts('rootItems')
                    ->label('Fases')
                    ->numeric()
                    ->alignCenter(),
                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Ítems')
                    ->numeric()
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('is_active', 'desc')
            ->recordActions([
                Action::make('tree')
                    ->label('Árbol')
                    ->icon(Heroicon::OutlinedQueueList)
                    ->url(fn (Roadmap $record): string => ItemTree::getUrl(['roadmap' => $record->id])),
                Action::make('activate')
                    ->label('Activar')
                    ->icon(Heroicon::OutlinedBolt)
                    ->color('success')
                    ->visible(fn (Roadmap $record): bool => ! $record->is_active)
                    ->requiresConfirmation()
                    ->modalHeading('Activar roadmap')
                    ->modalDescription('El roadmap que está activo ahora pasará a inactivo. Solo puede haber uno activo.')
                    ->action(function (Roadmap $record, Component $livewire): void {
                        app(RoadmapService::class)->activate($record);

                        Notification::make()
                            ->title("Roadmap «{$record->title}» activado")
                            ->success()
                            ->send();

                        $livewire->resetTable();
                    }),
                Action::make('duplicate')
                    ->label('Duplicar')
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->requiresConfirmation()
                    ->modalHeading('Duplicar roadmap')
                    ->modalDescription('Se copiarán el roadmap, sus fases, pasos y fechas.')
                    ->action(function (Roadmap $record, Component $livewire): void {
                        $copy = app(RoadmapService::class)->duplicate($record);

                        Notification::make()
                            ->title("Copia creada: {$copy->title}")
                            ->success()
                            ->send();

                        $livewire->resetTable();
                    }),
                EditAction::make()->label('Editar'),
                DeleteAction::make()->label('Eliminar'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
