<?php

namespace App\Filament\Resources\Employees\Actions;

use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Filament\Resources\EmployeeContracts\Schemas\EmployeeContractForm;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\Employee;
use App\Models\EmployeeSuspension;
use App\Models\TerminatedEmployee;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class EmployeeActions
{
    protected static function canPerform(string $shieldPermission): bool
    {
        $user = Auth::user();

        return EmployeeResource::canShield($shieldPermission)
            || ($user instanceof User && $user->hasRole(['super_admin', 'HR']));
    }

    public static function makeContractStatusAction(string $name = 'update_contract', string $label = 'Contract Status'): Action
    {
        return EmployeeContractForm::makeUpdateContractAction($name, $label);
    }

    public static function makeOnboardAction(string $name = 'onboard', string $label = 'Onboard'): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Onboard Employee')
            ->modalDescription(fn (Employee $record): string => "Are you sure you want to mark {$record->name} ({$record->employee_code}) as Onboarded?")
            ->modalSubmitActionLabel('Confirm Onboard')
            ->cancelParentActions()
            ->visible(fn (Employee $record): bool => self::canPerform('Onboard') && strtolower($record->onboarded ?? '') !== 'yes')
            ->action(function (Employee $record): void {
                $record->update(['onboarded' => 'yes']);

                Notification::make()
                    ->title('Employee Onboarded')
                    ->body("{$record->name} ({$record->employee_code}) has been marked as Onboarded.")
                    ->success()
                    ->send();
            });
    }

    public static function makeSuspendAction(string $name = 'suspend', string $label = 'Suspend'): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon('heroicon-o-exclamation-triangle')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Suspend Employee')
            ->modalDescription(fn (Employee $record): string => "Are you sure you want to suspend {$record->name} ({$record->employee_code})? This will update their status to Suspended and tips status to Hold.")
            ->modalSubmitActionLabel('Confirm Suspension')
            ->form([
                DatePicker::make('start_date')
                    ->label('Suspended From')
                    ->native(false)
                    ->default(now())
                    ->required(),
                DatePicker::make('end_date')
                    ->label('Suspended To')
                    ->native(false)
                    ->default(now()->addDays(7))
                    ->afterOrEqual('start_date')
                    ->required(),
                Textarea::make('reason')
                    ->label('Reason for Suspension')
                    ->placeholder('Describe the incident, breach of policy, or reason for suspension...')
                    ->rows(3)
                    ->required(),
                FileUpload::make('attachments')
                    ->label('Attachments / Evidence')
                    ->multiple()
                    ->directory('suspension-attachments')
                    ->disk('public')
                    ->maxSize(10240),
            ])
            ->visible(fn (Employee $record): bool => self::canPerform('Suspend') && $record->employee_status !== 'Suspended')
            ->action(function (Employee $record, array $data): void {
                EmployeeSuspension::create([
                    'employee_id' => $record->employee_code,
                    'start_date' => $data['start_date'],
                    'end_date' => $data['end_date'],
                    'reason' => $data['reason'],
                    'attachments' => $data['attachments'] ?? null,
                    'status' => 'active',
                ]);

                Notification::make()
                    ->title('Employee Suspended')
                    ->body("{$record->name} ({$record->employee_code}) has been marked as Suspended and Tips set to Hold.")
                    ->warning()
                    ->send();
            });
    }

    public static function makeTerminateAction(string $name = 'terminate', string $label = 'Terminate'): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon('heroicon-o-user-minus')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Terminate Employee')
            ->modalDescription(fn (Employee $record): string => "Are you sure you want to terminate {$record->name} ({$record->employee_code})? This will set their status to Terminated.")
            ->modalSubmitActionLabel('Confirm Termination')
            ->form([
                DatePicker::make('last_working_date')
                    ->label('Last Date of Working')
                    ->native(false)
                    ->default(now())
                    ->required(),
                DatePicker::make('termination_date')
                    ->label('Date of Termination')
                    ->native(false)
                    ->default(now())
                    ->required(),
                Textarea::make('reason')
                    ->label('Reason for Termination')
                    ->rows(3),
            ])
            ->visible(fn (Employee $record): bool => self::canPerform('Terminate') && $record->employee_status !== 'Terminated')
            ->action(function (Employee $record, array $data): void {
                TerminatedEmployee::create([
                    'employee_id' => $record->employee_code,
                    'last_working_date' => $data['last_working_date'],
                    'termination_date' => $data['termination_date'],
                    'reason' => $data['reason'] ?? null,
                ]);

                Notification::make()
                    ->title('Employee Terminated')
                    ->body("{$record->name} ({$record->employee_code}) has been marked as Terminated.")
                    ->success()
                    ->send();
            });
    }

    public static function makeMarkAsManagerAction(string $name = 'mark_as_manager', string $label = 'Mark as Manager'): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon('heroicon-o-user-group')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Mark as Manager')
            ->modalDescription(fn (Employee $record): string => "Are you sure you want to mark {$record->name} ({$record->employee_code}) as Manager? This will replace any currently assigned manager for this department.")
            ->modalSubmitActionLabel('Confirm Manager')
            ->visible(fn (Employee $record): bool => self::canPerform('ToggleManager') && ! $record->is_manager)
            ->action(function (Employee $record): void {
                if ($record->department_id) {
                    Employee::where('department_id', $record->department_id)
                        ->where('is_manager', true)
                        ->where('employee_code', '!=', $record->employee_code)
                        ->update(['is_manager' => false]);
                }

                $record->update(['is_manager' => true]);

                Notification::make()
                    ->title('Employee Marked as Manager')
                    ->body("{$record->name} ({$record->employee_code}) has been marked as Manager.")
                    ->success()
                    ->send();
            });
    }

    public static function makeRemoveManagerAction(string $name = 'remove_manager', string $label = 'Remove Manager'): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon('heroicon-o-user')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Remove Manager')
            ->modalDescription(fn (Employee $record): string => "Are you sure you want to remove {$record->name} ({$record->employee_code}) as Manager?")
            ->modalSubmitActionLabel('Confirm Removal')
            ->visible(fn (Employee $record): bool => self::canPerform('ToggleManager') && (bool) $record->is_manager)
            ->action(function (Employee $record): void {
                $record->update(['is_manager' => false]);

                Notification::make()
                    ->title('Manager Removed')
                    ->body("{$record->name} ({$record->employee_code}) has been removed as Manager.")
                    ->success()
                    ->send();
            });
    }

    public static function makeOpenFullPageAction(string $name = 'open_full_page'): Action
    {
        return Action::make($name)
            ->label('Open Full Page')
            ->icon('heroicon-o-arrow-top-right-on-square')
            ->color('gray')
            ->url(fn (Employee $record): string => route('employees.profile', ['employee' => $record->employee_code]));
    }

    /**
     * @return list<Action>
     */
    public static function makeModalActions(): array
    {
        return [
            self::makeOpenFullPageAction('modal_open_full_page'),
            self::makeContractStatusAction('modal_update_contract', 'Contract Status'),
            self::makeOnboardAction('modal_onboard', 'Onboard Employee'),
            self::makeSuspendAction('modal_suspend', 'Suspend'),
            self::makeTerminateAction('modal_terminate', 'Terminate'),
            self::makeMarkAsManagerAction('modal_mark_as_manager', 'Mark as Manager'),
            self::makeRemoveManagerAction('modal_remove_manager', 'Remove Manager'),
        ];
    }

    public static function makeTableActionGroup(): ActionGroup
    {
        return ActionGroup::make([
            self::makeContractStatusAction('update_contract', 'Contract Status'),
            self::makeOnboardAction('onboard', 'Onboard'),
            self::makeSuspendAction('suspend', 'Suspend'),
            self::makeTerminateAction('terminate', 'Terminate'),
            self::makeMarkAsManagerAction('mark_as_manager', 'Mark as Manager'),
            self::makeRemoveManagerAction('remove_manager', 'Remove Manager'),
        ])
            ->label('Acts')
            ->icon('heroicon-m-ellipsis-vertical')
            ->size('sm')
            ->color('gray')
            ->button();
    }
}
