<?php

namespace App\Filament\Resources\IdCardVerificationLogs;

use Agroezinger\FilamentShieldEnhanced\Traits\HasResourceShield;
use App\Filament\Resources\IdCardVerificationLogs\Pages\ListIdCardVerificationLogs;
use App\Filament\Resources\IdCardVerificationLogs\Tables\IdCardVerificationLogsTable;
use App\Models\IdCardVerificationLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class IdCardVerificationLogResource extends Resource
{
    use HasResourceShield;

    protected static ?string $model = IdCardVerificationLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::ClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'IT';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'ID Scan Logs';

    protected static ?string $pluralModelLabel = 'ID Card Scan Logs';

    protected static ?string $modelLabel = 'ID Card Scan Log';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return IdCardVerificationLogsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIdCardVerificationLogs::route('/'),
        ];
    }
}
