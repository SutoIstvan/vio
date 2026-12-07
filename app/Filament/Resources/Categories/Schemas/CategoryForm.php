<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Enums\Locale;
use App\Filament\Support\LocalizedFields;
use App\Models\Category;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * A category lives under its parent's address: /kava-v-zernakh/monosorty.
 */
class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                LocalizedFields::tabs(self::localeFields(...))
                    ->columnSpan(2),

                Section::make('Публікація')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Активна')
                            ->helperText('Російська версія з\'являється на сайті, лише коли заповнені її назва і адреса.'),
                        Toggle::make('show_in_menu')
                            ->label('Показувати в меню')
                            ->default(true),
                        Select::make('parent_id')
                            ->label('Батьківська категорія')
                            ->placeholder('— верхній рівень —')
                            ->options(fn (?Category $record): array => self::parentOptions($record))
                            ->searchable()
                            ->live(),
                        SpatieMediaLibraryFileUpload::make('image')
                            ->label('Зображення')
                            ->collection('image')
                            ->image()
                            ->imageEditor()
                            ->maxSize(5120)
                            ->helperText('Плитка на головній. Квадратне або 4:5, від 1200 px.'),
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
            ...LocalizedFields::nameAndSlug($locale, 'name', 'Назва', self::parentPath(...)),
            TextInput::make("h1.{$code}")
                ->label('Заголовок H1')
                ->maxLength(255)
                ->helperText('Порожньо — використовується назва.'),
            Textarea::make("description.{$code}")
                ->label('Вступ')
                ->rows(3)
                ->helperText('Коротко під заголовком, над товарами.'),
            RichEditor::make("seo_text.{$code}")
                ->label('SEO-текст')
                ->helperText('Під списком товарів, лише на першій сторінці.'),
            LocalizedFields::seo(
                $locale,
                'Порожньо — «Назва — купити в Україні, ціна від …».',
                'Порожньо — вступ або шаблон з мінімальною ціною.',
            ),
        ];
    }

    /**
     * The path of the chosen parent: '' at the top level, null when the
     * parent has no version in this language.
     */
    protected static function parentPath(Get $get, Locale $locale): ?string
    {
        $parentId = $get('parent_id');

        if (blank($parentId)) {
            return '';
        }

        return Category::query()->with('urls')->whereKey($parentId)->first()?->urlPathFor($locale);
    }

    /**
     * Every category except this one and its subcategories (no cycles),
     * labelled with the full path: "Кава в зернах → Моносорти".
     *
     * @return array<int, string>
     */
    protected static function parentOptions(?Category $record): array
    {
        $excluded = $record?->exists ? $record->selfAndDescendantIds() : [];
        $categories = Category::query()->ordered()->get()->keyBy('id');
        $options = [];

        foreach ($categories as $category) {
            if (in_array($category->id, $excluded, true)) {
                continue;
            }

            $names = [];
            $current = $category;

            while ($current !== null && count($names) < 10) {
                array_unshift($names, (string) $current->translation('name', Locale::Uk));
                $current = $current->parent_id === null ? null : $categories->get($current->parent_id);
            }

            $options[$category->id] = implode(' → ', $names);
        }

        asort($options);

        return $options;
    }
}
