<?php

namespace App\Filament\Resources\EmployeeContracts;

use Agroezinger\FilamentShieldEnhanced\Traits\HasResourceShield;
use App\Filament\Resources\EmployeeContracts\Pages\ListEmployeeContracts;
use App\Filament\Resources\EmployeeContracts\Schemas\EmployeeContractForm;
use App\Filament\Resources\EmployeeContracts\Tables\EmployeeContractsTable;
use App\Models\EmployeeContract;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class EmployeeContractResource extends Resource
{
    use HasResourceShield;

    protected static ?string $model = EmployeeContract::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::DocumentCheck;

    protected static ?int $navigationSort = 5;

    protected static string|UnitEnum|null $navigationGroup = 'HR & Admin';

    protected static ?string $navigationLabel = 'Employee Contracts';

    protected static ?string $pluralModelLabel = 'Employee Contracts';

    protected static ?string $modelLabel = 'Employee Contract';

    protected static ?string $recordTitleAttribute = 'employee_id';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && EmployeeContract::canManage($user);
    }

    public static function getNavigationBadge(): ?string
    {
        $pendingCount = EmployeeContract::query()
            ->where('is_current', true)
            ->whereHas('employee', fn (Builder $query): Builder => $query->where('employee_status', 'Active'))
            ->where(function ($query): void {
                $query->whereNull('printed_date')
                    ->orWhereNull('signed_date')
                    ->orWhereNull('copy_provided_date');
            })
            ->count();

        return $pendingCount > 0 ? (string) $pendingCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Active Employees Missing Contract Milestones';
    }

    public static function form(Schema $schema): Schema
    {
        return EmployeeContractForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmployeeContractsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployeeContracts::route('/'),
        ];
    }
}
