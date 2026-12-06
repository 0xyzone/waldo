<?php

namespace App\Filament\Resources\Employees;

use Agroezinger\FilamentShieldEnhanced\Traits\HasResourceShield;
use App\Filament\Components\ActionLogSection;
use App\Filament\Resources\Employees\Pages\CreateEmployee;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Filament\Resources\Employees\Pages\ViewEmployee;
use App\Filament\Resources\Employees\Schemas\EmployeeForm;
use App\Filament\Resources\Employees\Tables\EmployeesTable;
use App\Models\Employee;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class EmployeeResource extends Resource
{
    use HasResourceShield;

    public static function getShieldResourcePermissions(): array
    {
        return [
            'Onboard' => 'Onboard Employee',
            'Suspend' => 'Suspend Employee',
            'Terminate' => 'Terminate Employee',
            'ToggleManager' => 'Toggle Manager Status',
            'ManageContract' => 'Manage Employee Contracts',
        ];
    }

    protected static ?string $model = Employee::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUser;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::User;

    protected static ?int $navigationSort = 4;

    protected static string|UnitEnum|null $navigationGroup = 'HR & Admin';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return EmployeeForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                View::make('filament.resources.employees.components.employee-slideover-view')
                    ->columnSpanFull(),
                ActionLogSection::make(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return EmployeesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployees::route('/'),
            // 'create' => CreateEmployee::route('/create'),
            // 'view' => ViewEmployee::route('/{record}'),
        ];
    }
}
