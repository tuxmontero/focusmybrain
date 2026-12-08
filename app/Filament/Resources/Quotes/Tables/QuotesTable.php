<?php

namespace App\Filament\Resources\Quotes\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class QuotesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('text')
                    ->label(__('admin.quotes.text'))
                    ->wrap()
                    ->limit(140)
                    ->searchable(),
                TextColumn::make('author')
                    ->label(__('admin.quotes.author_column'))
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('weight')
                    ->label(__('admin.quotes.weight'))
                    ->numeric()
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label(__('admin.quotes.active')),
                TextColumn::make('updated_at')
                    ->label(__('admin.quotes.updated'))
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('admin.quotes.filter_active'))
                    ->trueLabel(__('admin.quotes.only_active'))
                    ->falseLabel(__('admin.quotes.only_inactive')),
            ])
            ->recordActions([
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
