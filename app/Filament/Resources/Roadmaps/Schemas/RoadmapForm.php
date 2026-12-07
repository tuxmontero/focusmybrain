<?php

namespace App\Filament\Resources\Roadmaps\Schemas;

use App\Focus\Palette;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class RoadmapForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Título')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Select::make('color')
                    ->label('Color')
                    ->options(Palette::options())
                    ->placeholder('Neutro')
                    ->native(false),
            ]);
    }
}
