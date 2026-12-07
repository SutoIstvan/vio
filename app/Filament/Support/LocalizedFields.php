<?php

namespace App\Filament\Support;

use App\Enums\Locale;
use App\Support\Seo\UrlPaths;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Form building blocks for translatable catalog records: one tab per
 * language, so an editor sees at once whether the Russian version is
 * missing. Ukrainian is required by law; Russian is optional but needs
 * both a name and an address.
 */
class LocalizedFields
{
    /**
     * @param  Closure(Locale): array<int, Component>  $fields  The fields of one language.
     */
    public static function tabs(Closure $fields, string $name = 'translations'): Tabs
    {
        return Tabs::make($name)->tabs(array_map(
            fn (Locale $locale): Tab => Tab::make($locale->nativeName())->schema($fields($locale)),
            Locale::cases(),
        ));
    }

    /**
     * A name and its address segment. Typing the name suggests the address.
     *
     * The base is the path the segment lives under: '' at the site root,
     * "kava-v-zernakh" for a subcategory, null when the parent has no
     * version in this language (then the address can't be checked yet).
     *
     * @param  (Closure(Get, Locale): ?string)|null  $baseOf
     * @return array{0: TextInput, 1: TextInput}
     */
    public static function nameAndSlug(Locale $locale, string $nameField, string $nameLabel, ?Closure $baseOf = null): array
    {
        $code = $locale->value;
        $baseOf ??= fn (): string => '';

        $name = TextInput::make("{$nameField}.{$code}")
            ->label($nameLabel)
            ->maxLength(255)
            ->live(onBlur: true)
            ->afterStateUpdated(function (Get $get, Set $set, ?string $state) use ($code): void {
                if (blank($get("slug.{$code}")) && filled($state)) {
                    $set("slug.{$code}", Str::slug($state, '-', $code));
                }
            });

        $slug = TextInput::make("slug.{$code}")
            ->label('Адреса')
            ->prefix(function (Get $get) use ($baseOf, $locale): string {
                $base = $baseOf($get, $locale);

                return rtrim($locale->url(), '/').'/'.match ($base) {
                    null => '…/',
                    '' => '',
                    default => $base.'/',
                };
            })
            ->helperText('Латиниця, цифри та дефіси. Після зміни стара адреса автоматично перенаправляє (301) на нову.')
            ->maxLength(255)
            ->regex(UrlPaths::SLUG_PATTERN)
            ->rules([fn (Get $get, ?Model $record): Closure => self::availablePathRule($locale, $record, $baseOf($get, $locale))]);

        if ($locale->isDefault()) {
            $name->required();
            $slug->required();
        } else {
            $name->requiredWith("slug.{$code}");
            $slug->requiredWith("{$nameField}.{$code}");
        }

        return [$name, $slug];
    }

    public static function seo(Locale $locale, string $titleHint, string $descriptionHint): Section
    {
        $code = $locale->value;

        return Section::make('SEO')
            ->description('Що бачить Google у результатах пошуку.')
            ->collapsible()
            ->schema([
                TextInput::make("meta_title.{$code}")
                    ->label('Title')
                    ->maxLength(70)
                    ->helperText($titleHint),
                Textarea::make("meta_description.{$code}")
                    ->label('Meta description')
                    ->rows(3)
                    ->maxLength(160)
                    ->helperText($descriptionHint),
            ]);
    }

    /**
     * A price entered in hryvnias and stored in kopecks.
     */
    public static function money(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->numeric()
            ->minValue(0)
            ->step(0.01)
            ->suffix('₴')
            ->formatStateUsing(fn (mixed $state): ?string => is_numeric($state) ? self::hryvnias((int) $state) : null)
            ->dehydrateStateUsing(fn (mixed $state): ?int => is_numeric($state) ? (int) round((float) $state * 100) : null);
    }

    /**
     * The address must not belong to a system page ("cart", "admin", …)
     * or to another page, category, landing or product.
     */
    public static function availablePathRule(Locale $locale, ?Model $record, ?string $base): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($locale, $record, $base): void {
            if (! is_string($value) || $value === '' || $base === null) {
                return;
            }

            $paths = app(UrlPaths::class);
            $path = $base === '' ? $value : "{$base}/{$value}";

            if ($base === '' && $paths->isReserved($locale, $path)) {
                $fail('Ця адреса зарезервована системною сторінкою сайту.');
            } elseif ($paths->isTaken($locale, $path, $record)) {
                $fail('Ця адреса вже використовується іншою сторінкою.');
            }
        };
    }

    protected static function hryvnias(int $kopecks): string
    {
        return $kopecks % 100 === 0
            ? (string) intdiv($kopecks, 100)
            : number_format($kopecks / 100, 2, '.', '');
    }
}
