<?php

namespace App\Filament\Resources\GrindOptions;

use App\Filament\Resources\GrindOptions\Pages\ManageGrindOptions;
use App\Models\GrindOption;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Grind choices offered on coffee pages ("В зернах", "Під еспресо", …).
 */
class GrindOptionResource extends Resource
{
    protected static ?string $model = GrindOption::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|UnitEnum|null $navigationGroup = 'Каталог';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'помел';

    protected static ?string $pluralModelLabel = 'Помели';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name.uk')
                    ->label('Українською')
                    ->required()
                    ->maxLength(255),
                TextInput::make('name.ru')
                    ->label('Російською')
                    ->required()
                    ->maxLength(255),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->reorderable('position')
            ->columns([
                TextColumn::make('name')
                    ->label('Назва'),
                TextColumn::make('products_count')
                    ->label('Товарів')
                    ->counts('products'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGrindOptions::route('/'),
        ];
    }
}
