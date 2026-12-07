<?php

namespace App\Filament\Resources\Quotes\Pages;

use App\Filament\Resources\Quotes\QuoteResource;
use App\Focus\QuoteImportService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Livewire\Component;

class ListQuotes extends ListRecords
{
    protected static string $resource = QuoteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label('Importar frases')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->schema([
                    Textarea::make('payload')
                        ->label('Una frase por línea')
                        ->helperText('Formato: «frase — autor». El autor es opcional. Las frases repetidas se ignoran.')
                        ->required()
                        ->rows(10),
                ])
                ->action(function (array $data, Component $livewire): void {
                    $result = app(QuoteImportService::class)->import((string) $data['payload']);

                    Notification::make()
                        ->title("{$result['created']} frases importadas")
                        ->body("{$result['skipped']} ya existían y se han ignorado.")
                        ->success()
                        ->send();

                    $livewire->resetTable();
                }),
            CreateAction::make(),
        ];
    }
}
