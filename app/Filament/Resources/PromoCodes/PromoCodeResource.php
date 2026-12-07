<?php

namespace App\Filament\Resources\PromoCodes;

use App\Enums\PromoCodeType;
use App\Filament\Resources\PromoCodes\Pages\ManagePromoCodes;
use App\Filament\Support\LocalizedFields;
use App\Models\PromoCode;
use App\Support\Money;
use BackedEnum;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Promo codes typed by buyers in the cart. A code is checked again on every
 * cart calculation; it is counted as used when an order is placed.
 */
class PromoCodeResource extends Resource
{
    protected static ?string $model = PromoCode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Маркетинг';

    protected static ?string $modelLabel = 'промокод';

    protected static ?string $pluralModelLabel = 'Промокоди';

    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Код')
                    ->helperText('Покупець вводить його в кошику; великі й малі літери не розрізняються.')
                    ->required()
                    ->maxLength(64)
                    ->regex('/^[\pL\pN_-]+$/u')
                    ->rules([fn (?PromoCode $record): Closure => self::uniqueCodeRule($record)]),
                Select::make('type')
                    ->label('Знижка')
                    ->options(PromoCodeType::class)
                    ->default(PromoCodeType::Percent)
                    ->required()
                    ->live(),
                TextInput::make('value')
                    ->label('Розмір знижки')
                    ->required()
                    ->numeric()
                    ->minValue(fn (Get $get): float => self::isFixed($get('type')) ? 0.01 : 1.0)
                    ->maxValue(fn (Get $get): ?int => self::isFixed($get('type')) ? null : 100)
                    ->step(fn (Get $get): float => self::isFixed($get('type')) ? 0.01 : 1.0)
                    ->suffix(fn (Get $get): string => self::isFixed($get('type')) ? '₴' : '%')
                    // Fixed sums are kept in kopecks, percents as they are.
                    ->formatStateUsing(fn (mixed $state, ?PromoCode $record): mixed => $record?->type === PromoCodeType::Fixed && is_numeric($state)
                        ? LocalizedFields::hryvnias((int) $state)
                        : $state)
                    ->dehydrateStateUsing(fn (mixed $state, Get $get): int => self::isFixed($get('type'))
                        ? (int) round((float) $state * 100)
                        : (int) $state),
                LocalizedFields::money('min_subtotal', 'Мінімальна сума товарів')
                    ->helperText('Порожньо — без обмеження.'),
                DateTimePicker::make('starts_at')
                    ->label('Діє з')
                    ->seconds(false),
                DateTimePicker::make('ends_at')
                    ->label('Діє до')
                    ->seconds(false)
                    ->after('starts_at'),
                TextInput::make('usage_limit')
                    ->label('Скільки разів можна використати')
                    ->helperText('Усього, для всіх покупців. Порожньо — без обмеження.')
                    ->integer()
                    ->minValue(1),
                Toggle::make('is_active')
                    ->label('Активний')
                    ->default(true),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Код')
                    ->searchable()
                    ->copyable()
                    ->weight('medium'),
                TextColumn::make('value')
                    ->label('Знижка')
                    ->formatStateUsing(fn (PromoCode $record): string => $record->type === PromoCodeType::Fixed
                        ? Money::format($record->value)
                        : "{$record->value} %"),
                TextColumn::make('min_subtotal')
                    ->label('Від суми')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : Money::format($state)),
                TextColumn::make('ends_at')
                    ->label('Діє до')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('Безстроково')
                    ->sortable(),
                TextColumn::make('used_count')
                    ->label('Використано')
                    ->formatStateUsing(fn (PromoCode $record): string => $record->usage_limit === null
                        ? (string) $record->used_count
                        : "{$record->used_count} / {$record->usage_limit}")
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Активний')
                    ->boolean(),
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
            'index' => ManagePromoCodes::route('/'),
        ];
    }

    protected static function isFixed(mixed $type): bool
    {
        $type = $type instanceof PromoCodeType ? $type : PromoCodeType::tryFrom((string) $type);

        return $type === PromoCodeType::Fixed;
    }

    /**
     * Codes are stored in upper case, so "vio10" and "VIO10" are one code.
     */
    protected static function uniqueCodeRule(?PromoCode $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            $existing = PromoCode::findByCode($value);

            if ($existing !== null && ! $existing->is($record)) {
                $fail('Такий промокод уже існує.');
            }
        };
    }
}
