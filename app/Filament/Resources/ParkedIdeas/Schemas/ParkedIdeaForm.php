<?php

namespace App\Filament\Resources\ParkedIdeas\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class ParkedIdeaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('text')
                    ->label('Idea')
                    ->required()
                    ->rows(4)
                    ->columnSpanFull(),
            ]);
    }
}
