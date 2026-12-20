<?php

namespace App\Filament\Resources\PanelNotices;

use App\Filament\Resources\PanelNotices\Pages\CreatePanelNotice;
use App\Filament\Resources\PanelNotices\Pages\EditPanelNotice;
use App\Filament\Resources\PanelNotices\Pages\ListPanelNotices;
use App\Filament\Resources\PanelNotices\Schemas\PanelNoticeForm;
use App\Filament\Resources\PanelNotices\Tables\PanelNoticesTable;
use App\Models\PanelNotice;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class PanelNoticeResource extends Resource
{
    protected static ?string $model = PanelNotice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Megaphone;

    protected static string|UnitEnum|null $navigationGroup = 'System Settings';

    protected static ?string $navigationLabel = 'Panel Notices';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 5;

    private static function isSuperAdmin(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasRole('super_admin');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::isSuperAdmin();
    }

    public static function canAccess(): bool
    {
        return self::isSuperAdmin();
    }

    public static function canViewAny(): bool
    {
        return self::isSuperAdmin();
    }

    public static function canCreate(): bool
    {
        return self::isSuperAdmin();
    }

    public static function canEdit(Model $record): bool
    {
        return self::isSuperAdmin();
    }

    public static function canDelete(Model $record): bool
    {
        return self::isSuperAdmin();
    }

    public static function canDeleteAny(): bool
    {
        return self::isSuperAdmin();
    }

    public static function getNavigationBadge(): ?string
    {
        if (! self::isSuperAdmin()) {
            return null;
        }

        $count = PanelNotice::query()->where('is_active', true)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Schema $schema): Schema
    {
        return PanelNoticeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PanelNoticesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPanelNotices::route('/'),
            'create' => CreatePanelNotice::route('/create'),
            'edit' => EditPanelNotice::route('/{record}/edit'),
        ];
    }
}
