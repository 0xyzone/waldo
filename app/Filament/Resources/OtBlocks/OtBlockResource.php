<?php

namespace App\Filament\Resources\OtBlocks;

use App\Filament\Resources\OtBlocks\Pages\ManageOtBlocks;
use App\Models\OtBlock;
use App\Models\OtBlockHotkey;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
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
            ->modifyQueryUsing(fn ($query) => $query->with(['hotkeys' => fn ($hq) => $hq->where('user_id', auth()->id())]))
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label('Block Name')
                    ->searchable()
                    ->sortable()
                    ->badge(),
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
