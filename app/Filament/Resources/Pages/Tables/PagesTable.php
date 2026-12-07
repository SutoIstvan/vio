<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Enums\Locale;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('urls'))
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Заголовок')
                    ->searchable()
                    ->description(fn (Page $record): string => '/'.$record->translation('slug', Locale::Uk)),
                IconColumn::make('has_russian_version')
                    ->label('RU-версія')
                    ->state(fn (Page $record): bool => $record->hasVersionIn(Locale::Ru))
                    ->boolean(),
                ToggleColumn::make('is_published')
                    ->label('Опубліковано'),
                TextColumn::make('updated_at')
                    ->label('Змінено')
                    ->since()
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('На сайті')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Page $record): ?string => $record->urlFor(Locale::Uk), shouldOpenInNewTab: true)
                    ->visible(fn (Page $record): bool => $record->isPublishedIn(Locale::Uk)),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
