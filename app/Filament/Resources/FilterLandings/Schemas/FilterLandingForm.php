<?php

namespace App\Filament\Resources\FilterLandings\Schemas;

use App\Enums\Locale;
use App\Filament\Support\LocalizedFields;
use App\Models\Category;
use App\Models\ProductAttribute;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class FilterLandingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                LocalizedFields::tabs(self::localeFields(...))
                    ->columnSpan(2),

                Section::make('Фільтр')
                    ->schema([
                        Select::make('category_id')
                            ->label('Категорія')
                            ->options(fn (): array => self::categoryOptions())
                            ->searchable()
                            ->required()
                            ->live(),
                        Select::make('attribute_value_id')
                            ->label('Значення фільтра')
                            ->options(fn (): array => self::valueOptions())
                            ->searchable()
                            ->required()
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('category_id', $get('category_id')),
                            )
                            ->validationMessages(['unique' => 'Для цієї категорії така сторінка вже є.'])
                            ->helperText('Лише фільтри, для яких дозволені посадкові сторінки.'),
                        Toggle::make('is_active')
                            ->label('Активна')
                            ->helperText('Посилання з фільтра в категорії веде сюди, щойно сторінка активна.'),
                    ])
                    ->columnSpan(1),
            ]);
    }

    /**
     * @return array<int, Component>
     */
    protected static function localeFields(Locale $locale): array
    {
        $code = $locale->value;

        return [
            ...LocalizedFields::nameAndSlug($locale, 'h1', 'Заголовок H1', self::categoryPath(...)),
            Textarea::make("description.{$code}")
                ->label('Вступ')
                ->rows(3)
                ->helperText('Коротко під заголовком, над товарами.'),
            RichEditor::make("seo_text.{$code}")
                ->label('SEO-текст')
                ->helperText('Під списком товарів, лише на першій сторінці.'),
            LocalizedFields::seo(
                $locale,
                'Порожньо — «Заголовок — купити в Україні, ціна від …».',
                'Порожньо — вступ або шаблон з мінімальною ціною.',
            ),
        ];
    }

    protected static function categoryPath(Get $get, Locale $locale): ?string
    {
        $categoryId = $get('category_id');

        if (blank($categoryId)) {
            return null;
        }

        return Category::query()->with('parent')->whereKey($categoryId)->first()?->urlPathFor($locale);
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

    /**
     * Values grouped by filter: ['Країна' => [id => 'Ефіопія', …], …].
     *
     * @return array<string, array<int, string>>
     */
    protected static function valueOptions(): array
    {
        $groups = [];

        $attributes = ProductAttribute::query()
            ->where('is_landing_allowed', true)
            ->with('values')
            ->orderBy('position')
            ->get();

        foreach ($attributes as $attribute) {
            $label = (string) $attribute->translation('name', Locale::Uk);

            foreach ($attribute->values as $value) {
                $groups[$label][$value->id] = (string) $value->translation('value', Locale::Uk);
            }
        }

        return $groups;
    }
}
