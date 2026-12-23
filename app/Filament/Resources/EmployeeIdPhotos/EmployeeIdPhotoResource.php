<?php

namespace App\Filament\Resources\EmployeeIdPhotos;

use Agroezinger\FilamentShieldEnhanced\Traits\HasResourceShield;
use App\Filament\Resources\EmployeeIdPhotos\Pages\BatchUploadEmployeeIdPhotos;
use App\Filament\Resources\EmployeeIdPhotos\Pages\ListEmployeeIdPhotos;
use App\Filament\Resources\EmployeeIdPhotos\Schemas\EmployeeIdPhotoForm;
use App\Filament\Resources\EmployeeIdPhotos\Tables\EmployeeIdPhotosTable;
use App\Models\EmployeeIdPhoto;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class EmployeeIdPhotoResource extends Resource
{
    use HasResourceShield;

    protected static ?string $model = EmployeeIdPhoto::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCamera;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Camera;

    protected static string|UnitEnum|null $navigationGroup = 'IT';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Employee ID Photos';

    protected static ?string $pluralModelLabel = 'Employee ID Photos';

    protected static ?string $modelLabel = 'Employee ID Photo';

    protected static ?string $recordTitleAttribute = 'employee_code';

    public static function canCreate(): bool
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

    public static function canBatchUpload(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->can('ViewAny:EmployeeIdPhoto')
            && $user->can('Update:EmployeeIdPhoto');
    }

    public static function getNavigationBadge(): ?string
    {
        $missingCount = EmployeeIdPhoto::query()
            ->where(function ($query): void {
                $query->whereNull('photo_path')
                    ->orWhere('photo_path', '');
            })
            ->whereHas('employee', fn ($query) => $query->where('employee_status', 'Active'))
            ->count();

        return $missingCount > 0 ? (string) $missingCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Active Employees Missing ID Photo';
    }

    public static function form(Schema $schema): Schema
    {
        return EmployeeIdPhotoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmployeeIdPhotosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployeeIdPhotos::route('/'),
            'batch-upload' => BatchUploadEmployeeIdPhotos::route('/batch-upload'),
        ];
    }
}
