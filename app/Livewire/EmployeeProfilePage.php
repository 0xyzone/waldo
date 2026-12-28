<?php

namespace App\Livewire;

use App\Filament\Resources\Employees\Actions\EmployeeActions;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\Schemas\EmployeeForm;
use App\Models\Employee;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\EditAction;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class EmployeeProfilePage extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    #[Locked]
    public Employee $employee;

    public function mount(Employee $employee): void
    {
        abort_unless(Auth::check(), 401);
        abort_unless(EmployeeResource::canView($employee), 403);

        $this->employee = $employee;
        $this->refreshEmployeeRelations();
    }

    public function hydrate(): void
    {
        abort_unless(Auth::check(), 401);
        abort_unless(EmployeeResource::canView($this->employee), 403);
    }

    public function refreshEmployeeRelations(): void
    {
        $this->employee->refresh();
        $this->employee->load([
            'department',
            'designation',
            'idPhoto',
            'currentContract.printedBy:id,name',
            'currentContract.signedBy:id,name',
            'currentContract.copyProvidedBy:id,name',
            'contracts.printedBy:id,name',
            'contracts.signedBy:id,name',
            'contracts.copyProvidedBy:id,name',
            'promotions.fromDepartment:id,name',
            'promotions.toDepartment:id,name',
            'promotions.fromDesignation:id,name',
            'promotions.toDesignation:id,name',
            'transfers.fromDepartment:id,name',
            'transfers.toDepartment:id,name',
            'transfers.fromDesignation:id,name',
            'transfers.toDesignation:id,name',
            'potentialTransfers.fromDepartment:id,name',
            'potentialTransfers.toDepartment:id,name',
            'potentialTransfers.fromDesignation:id,name',
            'potentialTransfers.toDesignation:id,name',
            'suspensions',
            'leaver',
            'terminatedEmployee',
            'adjustments',
            'tipsAdjustment',
            'nametagDistributions',
            'nametagReturns',
            'nametagFines',
            'idCardFines',
            'manualAttendance',
            'manualAttendanceStaff',
        ]);
    }

    public function editAction(): Action
    {
        return EditAction::make('edit')
            ->label('Edit Profile')
            ->icon('heroicon-o-pencil-square')
            ->color('primary')
            ->slideOver()
            ->modalWidth('5xl')
            ->modalHeading('Edit Employee Profile')
            ->modalDescription(fn (): string => $this->employee->employee_code.' • '.($this->employee->department?->name ?? 'Unassigned'))
            ->record(fn (): Employee => $this->employee)
            ->schema(fn (Schema $schema): Schema => EmployeeForm::configure($schema))
            ->after(fn () => $this->refreshEmployeeRelations());
    }

    public function contractStatusAction(): Action
    {
        return EmployeeActions::makeContractStatusAction('contractStatus', 'Contract Status')
            ->record(fn (): Employee => $this->employee)
            ->after(fn () => $this->refreshEmployeeRelations());
    }

    public function onboardAction(): Action
    {
        return EmployeeActions::makeOnboardAction('onboard', 'Onboard Employee')
            ->record(fn (): Employee => $this->employee)
            ->after(fn () => $this->refreshEmployeeRelations());
    }

    public function suspendAction(): Action
    {
        return EmployeeActions::makeSuspendAction('suspend', 'Suspend Employee')
            ->record(fn (): Employee => $this->employee)
            ->after(fn () => $this->refreshEmployeeRelations());
    }

    public function terminateAction(): Action
    {
        return EmployeeActions::makeTerminateAction('terminate', 'Terminate Employee')
            ->record(fn (): Employee => $this->employee)
            ->after(fn () => $this->refreshEmployeeRelations());
    }

    public function markManagerAction(): Action
    {
        return EmployeeActions::makeMarkAsManagerAction('markManager', 'Mark as Manager')
            ->record(fn (): Employee => $this->employee)
            ->after(fn () => $this->refreshEmployeeRelations());
    }

    public function removeManagerAction(): Action
    {
        return EmployeeActions::makeRemoveManagerAction('removeManager', 'Remove Manager')
            ->record(fn (): Employee => $this->employee)
            ->after(fn () => $this->refreshEmployeeRelations());
    }

    public function render(): View
    {
        $meta = $this->employee->profileShareMeta();

        return view('livewire.employee-profile-page')
            ->layout('components.layouts.employee-profile', [
                'title' => $meta['title'],
                'meta' => $meta,
            ]);
    }
}
