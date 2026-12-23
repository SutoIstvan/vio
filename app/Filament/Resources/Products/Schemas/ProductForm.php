<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\Availability;
use App\Enums\Locale;
use App\Enums\ProductType;
use App\Enums\RoastLevel;
use App\Enums\Unit;
use App\Filament\Support\LocalizedFields;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\GrindOption;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Support\Orders\BackorderTime;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('product')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Основне')->schema(self::mainTab()),
                        Tab::make('Варіанти')->schema(self::variantsTab()),
                        Tab::make('Профіль кави')
                            ->schema(self::profileTab())
                            ->visible(fn (Get $get): bool => self::type($get)->hasCoffeeProfile()),
                        Tab::make('Склад і харчова цінність')
                            ->schema(self::foodTab())
                            ->visible(fn (Get $get): bool => self::type($get)->isFood()),
                        Tab::make('Характеристики')->schema(self::attributesTab()),
                        Tab::make('Фото')->schema([
                            SpatieMediaLibraryFileUpload::make('images')
                                ->label('Фото')
                                ->collection('images')
                                ->multiple()
                                ->reorderable()
                                ->image()
                                ->imageEditor()
                                ->maxSize(8192)
                                ->panelLayout('grid')
                                ->helperText('Перше фото — головне (у каталозі та в Google). Квадратні, від 1200 px. AVIF/WebP створюються автоматично.'),
                        ]),
                        Tab::make('SEO')->schema([
                            LocalizedFields::tabs(fn (Locale $locale): array => [
                                LocalizedFields::seo(
                                    $locale,
                                    'Порожньо — «Назва — купити каву 250 г» або «Назва — купити з доставкою по Україні».',
                                    'Порожньо — шаблон з ціною та доставкою.',
                                )->collapsible(false),
                            ], 'seo'),
                        ]),
                        Tab::make('Пов\'язані')->schema(self::relatedTab()),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    /**
     * @return array<int, Component>
     */
    protected static function mainTab(): array
    {
        return [
            Grid::make(3)->schema([
                LocalizedFields::tabs(fn (Locale $locale): array => [
                    ...LocalizedFields::nameAndSlug($locale, 'name', 'Назва'),
                    Textarea::make("short_description.{$locale->value}")
                        ->label('Короткий опис')
                        ->rows(3)
                        ->maxLength(500)
                        ->helperText('Під назвою, поруч із ціною.'),
                    RichEditor::make("description.{$locale->value}")
                        ->label('Опис'),
                ])->columnSpan(2),

                Section::make('Публікація')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Активний')
                            ->helperText('На сайті — коли є хоча б один активний варіант.'),
                        Toggle::make('is_featured')
                            ->label('Хіт продажів')
                            ->helperText('На головній і першим у каталозі.'),
                        Select::make('type')
                            ->label('Тип')
                            ->options(ProductType::class)
                            ->default(ProductType::Coffee)
                            ->required()
                            ->live(),
                        Select::make('primary_category_id')
                            ->label('Основна категорія')
                            ->options(fn (): array => self::categoryOptions())
                            ->searchable()
                            ->helperText('Для хлібних крихт і «схожих товарів».'),
                        Select::make('categories')
                            ->label('Показувати в категоріях')
                            ->relationship('categories', 'name')
                            ->getOptionLabelFromRecordUsing(fn (Category $record): string => (string) $record->translation('name', Locale::Uk))
                            ->multiple()
                            ->preload(),
                    ])
                    ->columnSpan(1),
            ]),
        ];
    }

    /**
     * @return array<int, Component>
     */
    protected static function variantsTab(): array
    {
        return [
            Grid::make(3)->schema([
                Select::make('unit')
                    ->label('Фасування вимірюється в')
                    ->options(Unit::class)
                    ->default(Unit::Gram)
                    ->required()
                    ->live()
                    ->helperText('Мілілітри — для олії та інших рідин: «500 мл», «1 л», ціна за 100 мл.'),
            ]),

            Repeater::make('variants')
                ->label('Варіанти')
                ->relationship()
                ->orderColumn('position')
                ->minItems(1)
                ->defaultItems(1)
                ->schema([
                    Grid::make(4)->schema([
                        TextInput::make('sku')
                            ->label('Артикул')
                            ->required()
                            ->maxLength(64)
                            ->unique(ignoreRecord: true)
                            ->distinct(),
                        TextInput::make('net_quantity')
                            ->label(fn (Get $get): string => self::unit($get, '../../unit') === Unit::Milliliter ? 'Об\'єм нетто, мл' : 'Вага нетто, г')
                            ->numeric()
                            ->minValue(1)
                            ->helperText('Порожньо — для аксесуарів.'),
                        LocalizedFields::money('price', 'Ціна')
                            ->required(),
                        LocalizedFields::money('compare_at_price', 'Стара ціна')
                            ->helperText('Закреслена ціна, якщо більша за ціну.'),
                        Select::make('availability')
                            ->label('Наявність')
                            ->options(fn (Get $get): array => Availability::optionsFor(self::type($get, '../../type')))
                            ->default(Availability::InStock->value)
                            ->helperText(sprintf(
                                'Закінчився залишок — товар сам стає «під замовлення» (%d–%d дн., менеджер телефонує щодо ціни та наявності). «Немає в наявності» — зняти з продажу.',
                                BackorderTime::minDays(),
                                BackorderTime::maxDays(),
                            ))
                            ->required(),
                        TextInput::make('stock_qty')
                            ->label('Залишок')
                            ->numeric()
                            ->default(0)
                            ->helperText('Мінус — стільки вже замовили понад залишок (під замовлення).'),
                        Toggle::make('track_stock')
                            ->label('Враховувати залишок')
                            ->default(true)
                            ->helperText('Вимкнено — залишок не враховується, на сайті завжди обраний статус.')
                            ->inline(false),
                        LocalizedFields::money('cost_price', 'Собівартість'),
                        TextInput::make('barcode')
                            ->label('Штрихкод')
                            ->maxLength(64),
                        TextInput::make('shipping_weight_grams')
                            ->label('Вага з упаковкою, г')
                            ->numeric()
                            ->minValue(1),
                        Toggle::make('is_default')
                            ->label('Основний')
                            ->inline(false),
                        Toggle::make('is_active')
                            ->label('Активний')
                            ->default(true)
                            ->inline(false),
                    ]),
                ])
                ->itemLabel(fn (array $state): ?string => $state['sku'] ?? null)
                ->collapsible()
                ->addActionLabel('Додати варіант'),

            CheckboxList::make('grindOptions')
                ->label('Помел')
                ->relationship('grindOptions', 'name')
                ->getOptionLabelFromRecordUsing(fn (GrindOption $record): string => (string) $record->translation('name', Locale::Uk))
                ->columns(3)
                ->bulkToggleable()
                ->helperText('Варіанти помелу, які покупець обирає на сторінці товару.')
                ->visible(fn (Get $get): bool => self::type($get)->isGrindable()),
        ];
    }

    /**
     * @return array<int, Component>
     */
    protected static function profileTab(): array
    {
        $scale = fn (string $name, string $label): Select => Select::make($name)
            ->label($label)
            ->options([1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5']);

        return [
            Grid::make(4)->schema([
                Select::make('roast_level')
                    ->label('Обсмаження')
                    ->options(RoastLevel::class),
                TextInput::make('sca_score')
                    ->label('Оцінка SCA')
                    ->numeric()
                    ->minValue(60)
                    ->maxValue(100)
                    ->step(0.25),
                TextInput::make('altitude_min')
                    ->label('Висота від, м')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(5000),
                TextInput::make('altitude_max')
                    ->label('Висота до, м')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(5000)
                    ->gte('altitude_min'),
                $scale('acidity', 'Кислотність'),
                $scale('body', 'Тіло'),
                $scale('sweetness', 'Солодкість'),
                $scale('bitterness', 'Гіркота'),
            ]),
            Grid::make(2)->schema([
                TextInput::make('region.uk')
                    ->label('Регіон (укр.)')
                    ->maxLength(255),
                TextInput::make('region.ru')
                    ->label('Регіон (рос.)')
                    ->maxLength(255),
                TextInput::make('variety.uk')
                    ->label('Сорт (укр.)')
                    ->maxLength(255),
                TextInput::make('variety.ru')
                    ->label('Сорт (рос.)')
                    ->maxLength(255),
                TextInput::make('farm')
                    ->label('Ферма / станція')
                    ->maxLength(255),
            ]),
        ];
    }

    /**
     * One select per characteristic; together they fill the single
     * attribute_value_product pivot, each replacing only its own values.
     *
     * @return array<int, Component>
     */
    protected static function attributesTab(): array
    {
        $attributes = ProductAttribute::query()->with('values')->orderBy('position')->get();
        $fields = [];

        foreach ($attributes as $attribute) {
            $valueIds = $attribute->values->modelKeys();

            $fields[] = Select::make("attribute_values_{$attribute->code}")
                ->label((string) $attribute->translation('name', Locale::Uk))
                ->options($attribute->values->mapWithKeys(fn (AttributeValue $value): array => [
                    $value->id => (string) $value->translation('value', Locale::Uk),
                ])->all())
                ->multiple()
                ->searchable()
                ->dehydrated(false)
                ->loadStateFromRelationshipsUsing(function (Select $component, Product $record) use ($valueIds): void {
                    $component->state($record->attributeValues()->whereKey($valueIds)->pluck('attribute_values.id')->all());
                })
                ->saveRelationshipsUsing(function (Product $record, ?array $state) use ($valueIds): void {
                    $record->attributeValues()->detach($valueIds);
                    $record->attributeValues()->attach(array_values(array_intersect($valueIds, array_map(intval(...), $state ?? []))));
                });
        }

        return [Grid::make(2)->schema($fields)];
    }

    /**
     * @return array<int, Component>
     */
    protected static function relatedTab(): array
    {
        $related = fn (string $relationship, string $label, string $hint): Select => Select::make($relationship)
            ->label($label)
            ->relationship(
                $relationship,
                'name',
                modifyQueryUsing: fn (Builder $query, ?Product $record): Builder => $query->when(
                    $record?->exists,
                    fn (Builder $query) => $query->whereKeyNot($record?->getKey()),
                ),
            )
            ->getOptionLabelFromRecordUsing(fn (Product $record): string => (string) $record->translation('name', Locale::Uk))
            ->multiple()
            ->searchable()
            ->preload()
            ->helperText($hint);

        return [
            $related('crossSellProducts', 'З цим купують', 'Аксесуари й товари до цього товару. До 4 на сторінці.'),
            $related('similarProducts', 'Схожі товари', 'Порожньо — інші товари основної категорії.'),
        ];
    }

    /**
     * Ingredients, allergens, nutrition facts and storage: by law shown to
     * buyers of food before an online purchase.
     *
     * @return array<int, Component>
     */
    protected static function foodTab(): array
    {
        $nutrients = [
            'energy_kj' => 'Енергія, кДж',
            'energy_kcal' => 'Енергія, ккал',
            'fat' => 'Жири, г',
            'saturated_fat' => 'з них насичені, г',
            'carbohydrates' => 'Вуглеводи, г',
            'sugars' => 'з них цукри, г',
            'protein' => 'Білки, г',
            'salt' => 'Сіль, г',
        ];

        return [
            LocalizedFields::tabs(fn (Locale $locale): array => [
                Textarea::make("ingredients.{$locale->value}")
                    ->label('Склад')
                    ->rows(3)
                    ->maxLength(2000)
                    ->helperText('Як на етикетці, у порядку зменшення частки.'),
                TextInput::make("allergens.{$locale->value}")
                    ->label('Алергени')
                    ->maxLength(255)
                    ->helperText('Наприклад: «Містить молоко. Може містити сліди горіхів».'),
                TextInput::make("storage_conditions.{$locale->value}")
                    ->label('Умови зберігання')
                    ->maxLength(255),
                TextInput::make("shelf_life.{$locale->value}")
                    ->label('Термін придатності')
                    ->maxLength(255)
                    ->helperText('Наприклад: «12 місяців». Дата на упаковці — на етикетці товару.'),
                Textarea::make("manufacturer.{$locale->value}")
                    ->label('Виробник / імпортер')
                    ->rows(2)
                    ->maxLength(500)
                    ->helperText('Назва та адреса — як на етикетці.'),
            ], 'food'),

            Section::make(fn (Get $get): string => 'Харчова цінність на '.self::unit($get)->reference())
                ->description('Як на етикетці. Порожні поля на сайті не показуються.')
                ->schema([
                    Grid::make(4)->schema(array_map(
                        fn (string $key): TextInput => TextInput::make("nutrition.{$key}")
                            ->label($nutrients[$key])
                            ->numeric()
                            ->minValue(0)
                            ->step(0.01),
                        Product::NUTRIENTS,
                    )),
                ]),
        ];
    }

    protected static function type(Get $get, string $path = 'type'): ProductType
    {
        $type = $get($path);

        return $type instanceof ProductType ? $type : (ProductType::tryFrom((string) $type) ?? ProductType::Coffee);
    }

    protected static function unit(Get $get, string $path = 'unit'): Unit
    {
        $unit = $get($path);

        return $unit instanceof Unit ? $unit : (Unit::tryFrom((string) $unit) ?? Unit::Gram);
    }

    /**
     * @return array<int, string>
     */
    protected static function categoryOptions(): array
    {
        return Category::query()
            ->ordered()
            ->get()
            ->mapWithKeys(fn (Category $category): array => [$category->id => (string) $category->translation('name', Locale::Uk)])
            ->all();
    }
}
