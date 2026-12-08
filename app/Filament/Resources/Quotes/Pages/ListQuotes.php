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
                ->label(__('admin.quotes.import'))
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->schema([
                    Textarea::make('payload')
                        ->label(__('admin.quotes.payload'))
                        ->helperText(__('admin.quotes.payload_help'))
                        ->required()
                        ->rows(10),
                ])
                ->action(function (array $data, Component $livewire): void {
                    $result = app(QuoteImportService::class)->import((string) $data['payload']);

                    Notification::make()
                        ->title(trans_choice('admin.quotes.imported', $result['created'], ['count' => $result['created']]))
                        ->body(trans_choice('admin.quotes.skipped', $result['skipped'], ['count' => $result['skipped']]))
                        ->success()
                        ->send();

                    $livewire->resetTable();
                }),
            CreateAction::make(),
        ];
    }
}
