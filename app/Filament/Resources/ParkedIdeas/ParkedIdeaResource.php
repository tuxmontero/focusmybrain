<?php

namespace App\Filament\Resources\ParkedIdeas;

use App\Filament\Resources\ParkedIdeas\Pages\CreateParkedIdea;
use App\Filament\Resources\ParkedIdeas\Pages\EditParkedIdea;
use App\Filament\Resources\ParkedIdeas\Pages\ListParkedIdeas;
use App\Filament\Resources\ParkedIdeas\Schemas\ParkedIdeaForm;
use App\Filament\Resources\ParkedIdeas\Tables\ParkedIdeasTable;
use App\Models\ParkedIdea;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ParkedIdeaResource extends Resource
{
    protected static ?string $model = ParkedIdea::class;

    protected static ?string $recordTitleAttribute = 'text';

    protected static ?string $modelLabel = 'idea estacionada';

    protected static ?string $pluralModelLabel = 'ideas estacionadas';

    protected static ?string $navigationLabel = 'Ideas estacionadas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('admin.parked.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.parked.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.parked.plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.groups.content');
    }

    public static function form(Schema $schema): Schema
    {
        return ParkedIdeaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ParkedIdeasTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListParkedIdeas::route('/'),
            'create' => CreateParkedIdea::route('/create'),
            'edit' => EditParkedIdea::route('/{record}/edit'),
        ];
    }
}
