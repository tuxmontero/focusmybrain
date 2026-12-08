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
                    ->label(__('admin.roadmaps.title'))
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Select::make('color')
                    ->label(__('admin.roadmaps.color'))
                    ->options(Palette::options())
                    ->placeholder(__('admin.roadmaps.neutral'))
                    ->native(false),
            ]);
    }
}
