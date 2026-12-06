<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\Actions\EmployeeActions;
use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewEmployee extends ViewRecord
{
    protected static string $resource = EmployeeResource::class;

    public function getTitle(): string|Htmlable
    {
        return "{$this->record->name} — {$this->record->employee_code}";
    }

    public function getHeading(): string|Htmlable
    {
        return '';
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Edit Profile')
                ->icon('heroicon-o-pencil-square')
                ->modalWidth('7xl'),
            EmployeeActions::makeContractStatusAction('contract_status', 'Contract Status'),
            ActionGroup::make([
                EmployeeActions::makeOnboardAction('onboard', 'Onboard Employee'),
                EmployeeActions::makeSuspendAction('suspend', 'Suspend Employee'),
                EmployeeActions::makeTerminateAction('terminate', 'Terminate Employee'),
                EmployeeActions::makeMarkAsManagerAction('mark_as_manager', 'Mark as Manager'),
                EmployeeActions::makeRemoveManagerAction('remove_manager', 'Remove Manager'),
            ])
                ->label('Lifecycle Actions')
                ->icon('heroicon-m-ellipsis-horizontal')
                ->color('gray')
                ->button(),
        ];
    }
}
