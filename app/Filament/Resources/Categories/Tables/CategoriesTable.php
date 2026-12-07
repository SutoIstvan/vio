<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Enums\Locale;
use App\Models\Category;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['urls', 'parent'])->withCount(['products', 'children']))
            ->defaultSort('position')
            ->reorderable('position')
            ->columns([
                SpatieMediaLibraryImageColumn::make('image')
                    ->label('')
                    ->collection('image')
                    ->conversion('w400-webp')
                    ->square()
                    ->imageSize(40),
                TextColumn::make('name')
                    ->label('Назва')
                    ->searchable()
                    ->description(fn (Category $record): string => '/'.$record->urlPathFor(Locale::Uk)),
                TextColumn::make('parent.name')
                    ->label('Батьківська')
                    ->placeholder('—'),
                TextColumn::make('products_count')
                    ->label('Товарів')
                    ->numeric(),
                IconColumn::make('has_russian_version')
                    ->label('RU-версія')
                    ->state(fn (Category $record): bool => $record->hasVersionIn(Locale::Ru))
                    ->boolean(),
                ToggleColumn::make('show_in_menu')
                    ->label('У меню'),
                ToggleColumn::make('is_active')
                    ->label('Активна'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('На сайті')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Category $record): ?string => $record->urlFor(Locale::Uk), shouldOpenInNewTab: true)
                    ->visible(fn (Category $record): bool => $record->isPublishedIn(Locale::Uk)),
                EditAction::make(),
                // Subcategories would lose their parent: move or delete them first.
                DeleteAction::make()
                    ->hidden(fn (Category $record): bool => $record->children_count > 0),
            ]);
    }
}
