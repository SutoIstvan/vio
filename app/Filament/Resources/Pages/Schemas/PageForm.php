<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Enums\Locale;
use App\Models\Page;
use App\Support\Seo\UrlPaths;
use Closure;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * Both languages side by side (one tab each), so an editor sees at once
 * whether the Russian version is missing. Ukrainian is required by law;
 * the Russian version is optional but needs both a title and an address.
 */
class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Tabs::make('translations')
                    ->tabs(array_map(self::localeTab(...), Locale::cases()))
                    ->columnSpan(2),

                Section::make('Публікація')
                    ->schema([
                        Toggle::make('is_published')
                            ->label('Опубліковано')
                            ->helperText('Російська версія з\'являється на сайті, лише коли заповнені її заголовок і адреса.'),
                    ])
                    ->columnSpan(1),
            ]);
    }

    protected static function localeTab(Locale $locale): Tab
    {
        $code = $locale->value;

        $title = TextInput::make("title.{$code}")
            ->label('Заголовок (H1)')
            ->maxLength(255)
            ->live(onBlur: true)
            ->afterStateUpdated(function (Get $get, Set $set, ?string $state) use ($code): void {
                if (blank($get("slug.{$code}")) && filled($state)) {
                    $set("slug.{$code}", Str::slug($state, '-', $code));
                }
            });

        $slug = TextInput::make("slug.{$code}")
            ->label('Адреса сторінки')
            ->prefix(rtrim($locale->url(), '/').'/')
            ->helperText('Латиниця, цифри та дефіси. Після зміни стара адреса автоматично перенаправляє (301) на нову.')
            ->maxLength(255)
            ->regex(UrlPaths::SLUG_PATTERN)
            ->rules([fn (?Page $record): Closure => self::availablePathRule($locale, $record)]);

        if ($locale->isDefault()) {
            $title->required();
            $slug->required();
        } else {
            $title->requiredWith("slug.{$code}");
            $slug->requiredWith("title.{$code}");
        }

        return Tab::make($locale->nativeName())
            ->schema([
                $title,
                $slug,
                RichEditor::make("body.{$code}")
                    ->label('Текст'),
                Section::make('SEO')
                    ->description('Що бачить Google у результатах пошуку.')
                    ->collapsible()
                    ->schema([
                        TextInput::make("meta_title.{$code}")
                            ->label('Title')
                            ->maxLength(70)
                            ->helperText('До 60 символів, « | Vio» додається автоматично. Порожньо — використовується заголовок.'),
                        Textarea::make("meta_description.{$code}")
                            ->label('Meta description')
                            ->rows(3)
                            ->maxLength(160)
                            ->helperText('До 160 символів. Порожньо — початок тексту сторінки.'),
                    ]),
            ]);
    }

    /**
     * The address must not belong to a system page ("cart", "admin", …)
     * or to another page, product or category.
     */
    protected static function availablePathRule(Locale $locale, ?Page $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($locale, $record): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            $paths = app(UrlPaths::class);

            if ($paths->isReserved($locale, $value)) {
                $fail('Ця адреса зарезервована системною сторінкою сайту.');
            } elseif ($paths->isTaken($locale, $value, $record)) {
                $fail('Ця адреса вже використовується іншою сторінкою.');
            }
        };
    }
}
