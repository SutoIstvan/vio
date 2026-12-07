<?php

namespace App\Filament\Resources\Redirects;

use App\Enums\Locale;
use App\Enums\RedirectStatus;
use App\Filament\Resources\Redirects\Pages\ManageRedirects;
use App\Models\Redirect;
use App\Models\Url;
use App\Support\Seo\UrlPaths;
use BackedEnum;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static string|UnitEnum|null $navigationGroup = 'SEO';

    protected static ?string $modelLabel = 'редірект';

    protected static ?string $pluralModelLabel = 'Редіректи';

    protected static ?string $recordTitleAttribute = 'from_path';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('from_path')
                    ->label('Звідки')
                    ->placeholder('/stara-storinka')
                    ->helperText('Адреса, якої більше немає: шлях або повний URL старого сайту. Регістр і параметри після «?» не враховуються.')
                    ->required()
                    ->maxLength(255)
                    ->rules([fn (?Redirect $record): Closure => self::fromPathRule($record)]),
                ...self::targetFields(),
            ])
            ->columns(1);
    }

    /**
     * Fields shared with the "create redirect" action of the 404 log.
     *
     * @return array<int, Component>
     */
    public static function targetFields(): array
    {
        return [
            TextInput::make('to_path')
                ->label('Куди')
                ->placeholder('/kava-v-zernakh')
                ->helperText('Нова адреса на сайті (/…, /ru/…) або повний URL.')
                ->required()
                ->maxLength(2048)
                ->regex('~^(/|https?://)~'),
            Select::make('status_code')
                ->label('Тип')
                ->options(RedirectStatus::class)
                ->default(RedirectStatus::Permanent)
                ->required(),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('from_path')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('from_path')
                    ->label('Звідки')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('to_path')
                    ->label('Куди')
                    ->searchable()
                    ->limit(60),
                TextColumn::make('status_code')
                    ->label('Тип')
                    ->badge(),
                TextColumn::make('hits')
                    ->label('Спрацювань')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('last_hit_at')
                    ->label('Останнє')
                    ->since()
                    ->sortable(),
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

    public static function getPages(): array
    {
        return [
            'index' => ManageRedirects::route('/'),
        ];
    }

    /**
     * A redirect only fires for addresses nothing else answers: it must be
     * unique and must not shadow a live page or a system route.
     */
    protected static function fromPathRule(?Redirect $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            $path = Redirect::normalizePath($value);
            $locale = Locale::fromPath($path);
            $localPath = $locale->stripPrefix($path);

            $isDuplicate = Redirect::query()
                ->where('from_path', $path)
                ->when($record?->exists, fn ($query) => $query->whereKeyNot($record?->getKey()))
                ->exists();

            if ($isDuplicate) {
                $fail('Редірект з цієї адреси вже існує.');
            } elseif ($localPath === '' || app(UrlPaths::class)->isReserved($locale, $localPath)) {
                $fail('За цією адресою працює сторінка сайту — редірект не спрацює.');
            } elseif (Url::query()->where('locale', $locale)->where('path', $localPath)->exists()) {
                $fail('Ця адреса належить сторінці сайту (або вже перенаправляється автоматично).');
            }
        };
    }
}
