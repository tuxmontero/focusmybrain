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
                    ->label(__('admin.parked.text'))
                    ->wrap()
                    ->limit(160)
                    ->searchable(),
                TextColumn::make('resolved_at')
                    ->label(__('admin.parked.state'))
                    ->badge()
                    ->formatStateUsing(fn (?\DateTimeInterface $state): string => $state === null ? __('admin.parked.pending') : __('admin.parked.discarded'))
                    ->color(fn (?\DateTimeInterface $state): string => $state === null ? 'warning' : 'gray'),
                TextColumn::make('created_at')
                    ->label(__('admin.parked.parked_at'))
                    ->since()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TernaryFilter::make('resolved_at')
                    ->label(__('admin.parked.filter'))
                    ->trueLabel(__('admin.parked.discarded_filter'))
                    ->falseLabel(__('admin.parked.pending_filter')),
            ])
            ->recordActions([
                Action::make('move')
                    ->label(__('admin.parked.move'))
                    ->icon(Heroicon::OutlinedArrowRightCircle)
                    ->visible(fn (ParkedIdea $record): bool => $record->resolved_at === null)
                    ->requiresConfirmation()
                    ->modalHeading(__('admin.parked.move_heading'))
                    ->modalDescription(__('admin.parked.move_description'))
                    ->action(function (ParkedIdea $record, Component $livewire): void {
                        try {
                            $item = app(ParkedIdeaService::class)->moveToRoadmap($record);

                            Notification::make()
                                ->title(__('admin.parked.moved'))
                                ->body(__('admin.parked.moved_body', ['title' => $item->title]))
                                ->success()
                                ->send();
                        } catch (RuntimeException $exception) {
                            Notification::make()
                                ->title(__('admin.parked.cannot_move'))
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();
                        }

                        $livewire->resetTable();
                    }),
                Action::make('discard')
                    ->label(__('admin.parked.discard'))
                    ->icon(Heroicon::OutlinedArchiveBoxXMark)
                    ->color('gray')
                    ->visible(fn (ParkedIdea $record): bool => $record->resolved_at === null)
                    ->requiresConfirmation()
                    ->modalHeading(__('admin.parked.discard_heading'))
                    ->modalDescription(__('admin.parked.discard_description'))
                    ->action(function (ParkedIdea $record, Component $livewire): void {
                        app(ParkedIdeaService::class)->discard($record);

                        Notification::make()
                            ->title(__('admin.parked.discarded_notice'))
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
