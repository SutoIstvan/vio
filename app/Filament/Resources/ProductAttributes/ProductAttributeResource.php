<?php

namespace App\Filament\Resources\ProductAttributes;

use App\Enums\Locale;
use App\Filament\Resources\ProductAttributes\Pages\CreateProductAttribute;
use App\Filament\Resources\ProductAttributes\Pages\EditProductAttribute;
use App\Filament\Resources\ProductAttributes\Pages\ListProductAttributes;
use App\Filament\Support\LocalizedFields;
use App\Models\ProductAttribute;
use App\Support\Seo\UrlPaths;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Product characteristics used as catalog filters: country, processing,
 * brewing method, flavour notes. The code and value slugs appear in
 * filter URLs (?country=efiopiia).
 */
class ProductAttributeResource extends Resource
{
    protected static ?string $model = ProductAttribute::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'Каталог';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'характеристика';

    protected static ?string $pluralModelLabel = 'Характеристики';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                LocalizedFields::tabs(fn (Locale $locale): array => [
                    TextInput::make("name.{$locale->value}")
                        ->label('Назва')
                        ->maxLength(255)
                        ->required($locale->isDefault()),
                ])->columnSpan(2),

                Section::make('Налаштування')
                    ->schema([
                        TextInput::make('code')
                            ->label('Код')
                            ->helperText('Латиниця та «_». Використовується в адресах фільтрів, після створення не змінюється.')
                            ->required()
                            ->maxLength(50)
                            ->regex('/^[a-z][a-z_]*$/')
                            ->unique(ignoreRecord: true)
                            ->disabledOn('edit'),
                        Toggle::make('is_filterable')
                            ->label('Фільтр у каталозі')
                            ->default(true),
                        Toggle::make('is_landing_allowed')
                            ->label('Посадкові сторінки')
                            ->helperText('Можна створювати SEO-сторінки «категорія + значення».'),
                    ])
                    ->columnSpan(1),

                Repeater::make('values')
                    ->label('Значення')
                    ->relationship()
                    ->orderColumn('position')
                    ->schema([
                        Grid::make(4)->schema([
                            TextInput::make('value.uk')
                                ->label('Українською')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('value.ru')
                                ->label('Російською')
                                ->maxLength(255),
                            TextInput::make('slug')
                                ->label('У адресі')
                                ->required()
                                ->maxLength(100)
                                ->regex(UrlPaths::SLUG_PATTERN)
                                ->distinct(),
                            ColorPicker::make('color')
                                ->label('Колір')
                                ->helperText('Для нот смаку.'),
                        ]),
                    ])
                    ->itemLabel(fn (array $state): ?string => $state['value']['uk'] ?? null)
                    ->collapsible()
                    ->addActionLabel('Додати значення')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->reorderable('position')
            ->columns([
                TextColumn::make('name')
                    ->label('Назва')
                    ->description(fn (ProductAttribute $record): string => $record->code),
                TextColumn::make('values_count')
                    ->label('Значень')
                    ->counts('values'),
                ToggleColumn::make('is_filterable')
                    ->label('Фільтр'),
                ToggleColumn::make('is_landing_allowed')
                    ->label('Посадкові'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProductAttributes::route('/'),
            'create' => CreateProductAttribute::route('/create'),
            'edit' => EditProductAttribute::route('/{record}/edit'),
        ];
    }
}
