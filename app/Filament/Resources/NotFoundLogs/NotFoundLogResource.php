<?php

namespace App\Filament\Resources\NotFoundLogs;

use App\Filament\Resources\NotFoundLogs\Pages\ManageNotFoundLogs;
use App\Filament\Resources\Redirects\RedirectResource;
use App\Models\NotFoundLog;
use App\Models\Redirect;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Read-only log of storefront addresses that answered 404. Each entry can
 * be turned into a redirect in one click.
 */
class NotFoundLogResource extends Resource
{
    protected static ?string $model = NotFoundLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'SEO';

    protected static ?string $navigationLabel = 'Журнал 404';

    protected static ?string $modelLabel = 'запис 404';

    protected static ?string $pluralModelLabel = 'Журнал 404';

    protected static ?string $recordTitleAttribute = 'path';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('path')
            ->defaultSort('hits', 'desc')
            ->description('Адреси, які відповіли «сторінку не знайдено». Записи, яких не запитували 90 днів, видаляються автоматично.')
            ->columns([
                TextColumn::make('path')
                    ->label('Адреса')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('hits')
                    ->label('Звернень')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('referer')
                    ->label('Звідки перейшли')
                    ->limit(50)
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('last_seen_at')
                    ->label('Востаннє')
                    ->since()
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('createRedirect')
                    ->label('Створити редірект')
                    ->icon(Heroicon::OutlinedArrowUturnRight)
                    ->modalHeading(fn (NotFoundLog $record): string => "Редірект з {$record->path}")
                    ->schema(RedirectResource::targetFields())
                    ->action(function (NotFoundLog $record, array $data): void {
                        Redirect::query()->updateOrCreate(
                            ['from_path' => $record->path],
                            ['to_path' => $data['to_path'], 'status_code' => $data['status_code']],
                        );

                        $record->delete();

                        Notification::make()->title('Редірект створено')->success()->send();
                    }),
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
            'index' => ManageNotFoundLogs::route('/'),
        ];
    }
}
