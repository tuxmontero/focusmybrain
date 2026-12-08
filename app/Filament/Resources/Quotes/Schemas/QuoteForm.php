<?php

namespace App\Filament\Resources\Quotes\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class QuoteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('text')
                    ->label(__('admin.quotes.text'))
                    ->required()
                    ->rows(3)
                    ->columnSpanFull(),
                TextInput::make('author')
                    ->label(__('admin.quotes.author'))
                    ->maxLength(255),
                TextInput::make('weight')
                    ->label(__('admin.quotes.weight'))
                    ->numeric()
                    ->minValue(1)
                    ->default(1)
                    ->required(),
                Toggle::make('is_active')
                    ->label(__('admin.quotes.active'))
                    ->default(true),
            ]);
    }
}
