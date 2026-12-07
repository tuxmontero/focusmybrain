<?php

namespace App\Filament\Resources\ParkedIdeas\Pages;

use App\Filament\Resources\ParkedIdeas\ParkedIdeaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditParkedIdea extends EditRecord
{
    protected static string $resource = ParkedIdeaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
