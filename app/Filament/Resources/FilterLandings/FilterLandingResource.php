<?php

namespace App\Filament\Resources\FilterLandings;

use App\Filament\Resources\FilterLandings\Pages\CreateFilterLanding;
use App\Filament\Resources\FilterLandings\Pages\EditFilterLanding;
use App\Filament\Resources\FilterLandings\Pages\ListFilterLandings;
use App\Filament\Resources\FilterLandings\Schemas\FilterLandingForm;
use App\Filament\Resources\FilterLandings\Tables\FilterLandingsTable;
use App\Models\FilterLanding;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * SEO landings: a category narrowed to one filter value with its own
 * address and texts, e.g. /kava-v-zernakh/efiopiia.
 */
class FilterLandingResource extends Resource
{
    protected static ?string $model = FilterLanding::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFunnel;

    protected static string|UnitEnum|null $navigationGroup = 'SEO';

    protected static ?string $modelLabel = 'посадкова сторінка';

    protected static ?string $pluralModelLabel = 'Посадкові сторінки';

    protected static ?string $recordTitleAttribute = 'h1';

    public static function form(Schema $schema): Schema
    {
        return FilterLandingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FilterLandingsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFilterLandings::route('/'),
            'create' => CreateFilterLanding::route('/create'),
            'edit' => EditFilterLanding::route('/{record}/edit'),
        ];
    }
}
