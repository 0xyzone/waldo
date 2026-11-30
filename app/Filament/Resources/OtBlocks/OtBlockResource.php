<?php

namespace App\Filament\Resources\OtBlocks;

use App\Filament\Resources\OtBlocks\Pages\ManageOtBlocks;
use App\Models\OtBlock;
use App\Models\OtBlockHotkey;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class OtBlockResource extends Resource
{
    protected static ?string $model = OtBlock::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Overtime';

    protected static ?string $navigationLabel = 'OT Blocks';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Block Name')
                    ->placeholder('e.g. A, B, C, D, Wang, CoCo')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(100),
                TextInput::make('sort_order')
                    ->label('Sort Order')
                    ->numeric()
                    ->default(0)
                    ->required(),
                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true)
                    ->required(),
                Select::make('users')
                    ->label('Assigned Users')
                    ->relationship(
                        name: 'users',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query, ?OtBlock $record): Builder => $query
                            ->where(function (Builder $outer) use ($record): void {
                                $outer->where('is_active', true)
                                    ->when(
                                        $record,
                                        fn (Builder $q): Builder => $q->orWhereHas(
                                            'assignedOtBlocks',
                                            fn (Builder $bq): Builder => $bq->whereKey($record->getKey())
                                        )
                                    );
                            })
                            ->orderBy('name')
                    )
                    ->getOptionLabelFromRecordUsing(fn (User $record): string => $record->name.($record->email ? " ({$record->email})" : ''))
                    ->multiple()
                    ->searchable(['name', 'email', 'username'])
                    ->preload()
                    ->helperText('Only assigned users (plus Super Admins) can use this block when entering OT hours.')
                    ->columnSpanFull(),
                ViewField::make('my_hotkey')
                    ->label('My Hotkey (Personal)')
                    ->view('filament.forms.components.hotkey-recorder')
                    ->afterStateHydrated(function (ViewField $component, ?OtBlock $record): void {
                        $userId = auth()->id();
                        if (! $record || ! $userId) {
                            return;
                        }

                        $hotkey = OtBlockHotkey::where('user_id', $userId)
                            ->where('ot_block_id', $record->id)
                            ->value('hotkey');

                        $component->state($hotkey);
                    })
                    ->columnSpanFull(),
            ]);
    }

    public static function savePersonalHotkey(OtBlock $block, ?string $rawHotkey): void
    {
        $userId = auth()->id();
        if (! $userId) {
            return;
        }

        $result = OtBlockHotkey::setForUser($userId, $block->id, $rawHotkey);
        if (! $result['ok']) {
            Notification::make()
                ->title('Hotkey Not Saved')
                ->body($result['error'] ?? 'Could not save hotkey.')
                ->danger()
                ->send();
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'hotkeys' => fn ($hq) => $hq->where('user_id', auth()->id()),
                'users:id,name',
            ]))
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label('Block Name')
                    ->searchable()
                    ->sortable()
                    ->badge(),
                TextColumn::make('users.name')
                    ->label('Assigned Users')
                    ->badge()
                    ->color('info')
                    ->placeholder('None assigned')
                    ->limitList(4)
                    ->expandableLimitedList(),
                ViewColumn::make('my_hotkey')
                    ->label('My Hotkey (Click to Assign)')
                    ->view('filament.tables.columns.ot-block-hotkey-cell')
                    ->disabledClick(),
                TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('overtime_entries_count')
                    ->counts('overtimeEntries')
                    ->label('Entries'),
            ])
            ->recordActions([
                Action::make('assignUsers')
                    ->label('Assign Users')
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->color('gray')
                    ->modalHeading(fn (OtBlock $record): string => "Assign Users — Block {$record->name}")
                    ->modalWidth('lg')
                    ->visible(fn (OtBlock $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->schema([
                        Select::make('user_ids')
                            ->label('Users Allowed for This Block')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->options(function (OtBlock $record): array {
                                $assignedIds = $record->users()->pluck('users.id')->all();

                                return User::query()
                                    ->where(function (Builder $query) use ($assignedIds): void {
                                        $query->where('is_active', true);

                                        if (! empty($assignedIds)) {
                                            $query->orWhereIn('id', $assignedIds);
                                        }
                                    })
                                    ->orderBy('name')
                                    ->get(['id', 'name', 'email'])
                                    ->mapWithKeys(fn (User $u): array => [
                                        $u->id => $u->name.($u->email ? " ({$u->email})" : ''),
                                    ])
                                    ->all();
                            })
                            ->default(fn (OtBlock $record): array => $record->users()->pluck('users.id')->all())
                            ->helperText('Only assigned users (plus Super Admins) can use this block during OT hour entry.'),
                    ])
                    ->action(function (OtBlock $record, array $data): void {
                        $userIds = array_values(array_unique(array_map('intval', $data['user_ids'] ?? [])));
                        $record->users()->sync($userIds);

                        Notification::make()
                            ->title('Block Users Updated')
                            ->body('Assigned '.count($userIds)." user(s) to Block {$record->name}.")
                            ->success()
                            ->send();
                    }),
                EditAction::make()
                    ->using(function (OtBlock $record, array $data): OtBlock {
                        $myHotkey = $data['my_hotkey'] ?? null;
                        unset($data['my_hotkey']);
                        $record->update($data);
                        static::savePersonalHotkey($record, $myHotkey);

                        return $record;
                    }),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageOtBlocks::route('/'),
        ];
    }
}
