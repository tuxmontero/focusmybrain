<?php

namespace App\Filament\Resources\ParkedIdeas\Tables;

use App\Focus\ParkedIdeaService;
use App\Models\ParkedIdea;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Livewire\Component;
use RuntimeException;

class ParkedIdeasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('text')
                    ->label('Idea')
                    ->wrap()
                    ->limit(160)
                    ->searchable(),
                TextColumn::make('resolved_at')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (?\DateTimeInterface $state): string => $state === null ? 'Pendiente' : 'Descartada')
                    ->color(fn (?\DateTimeInterface $state): string => $state === null ? 'warning' : 'gray'),
                TextColumn::make('created_at')
                    ->label('Estacionada')
                    ->since()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TernaryFilter::make('resolved_at')
                    ->label('Estado')
                    ->trueLabel('Descartadas')
                    ->falseLabel('Pendientes'),
            ])
            ->recordActions([
                Action::make('move')
                    ->label('Mover al roadmap')
                    ->icon(Heroicon::OutlinedArrowRightCircle)
                    ->visible(fn (ParkedIdea $record): bool => $record->resolved_at === null)
                    ->requiresConfirmation()
                    ->modalHeading('Mover a la fase actual')
                    ->modalDescription('La idea se añadirá como paso nuevo al final de la fase en la que estás ahora.')
                    ->action(function (ParkedIdea $record, Component $livewire): void {
                        try {
                            $item = app(ParkedIdeaService::class)->moveToRoadmap($record);

                            Notification::make()
                                ->title('Idea añadida al roadmap')
                                ->body("Ahora forma parte de «{$item->title}».")
                                ->success()
                                ->send();
                        } catch (RuntimeException $exception) {
                            Notification::make()
                                ->title('No se pudo mover la idea')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();
                        }

                        $livewire->resetTable();
                    }),
                Action::make('discard')
                    ->label('Descartar')
                    ->icon(Heroicon::OutlinedArchiveBoxXMark)
                    ->color('gray')
                    ->visible(fn (ParkedIdea $record): bool => $record->resolved_at === null)
                    ->requiresConfirmation()
                    ->modalHeading('Descartar idea')
                    ->modalDescription('Dejará de aparecer como pendiente, pero no se borrará.')
                    ->action(function (ParkedIdea $record, Component $livewire): void {
                        app(ParkedIdeaService::class)->discard($record);

                        Notification::make()
                            ->title('Idea descartada')
                            ->success()
                            ->send();

                        $livewire->resetTable();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
