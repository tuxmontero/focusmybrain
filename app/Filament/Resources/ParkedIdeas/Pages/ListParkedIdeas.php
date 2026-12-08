<?php

namespace App\Filament\Resources\ParkedIdeas\Pages;

use App\Filament\Resources\ParkedIdeas\ParkedIdeaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListParkedIdeas extends ListRecords
{
    protected static string $resource = ParkedIdeaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label(__('admin.parked.add')),
        ];
    }
}
