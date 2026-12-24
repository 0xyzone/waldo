<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Services\EmployeeExportService;
use App\Services\EmployeeSyncService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ListEmployees extends ListRecords
{
    protected static string $resource = EmployeeResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All Employees')
                ->badge(Employee::count()),
            'incomplete' => Tab::make('Incomplete')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('employee_status', 'Active')->isIncomplete())
                ->badge(Employee::query()->where('employee_status', 'Active')->isIncomplete()->count()),
            'active' => Tab::make('Active')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('employee_status', 'Active'))
                ->badge(Employee::where('employee_status', 'Active')->count()),
            'completed_six_months' => Tab::make('6 Months Completed')
                ->modifyQueryUsing(fn (Builder $query) => $query->completedSixMonths())
                ->badge(Employee::query()->completedSixMonths()->count()),
            'inactive' => Tab::make('Inactive')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('employee_status', 'Inactive'))
                ->badge(Employee::where('employee_status', 'Inactive')->count()),
            'resigning_this_month' => Tab::make('Resigning This Month')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('employee_status', ['Resigning this month', 'Resigning This Month']))
                ->badge(Employee::whereIn('employee_status', ['Resigning this month', 'Resigning This Month'])->count()),
            'resigned' => Tab::make('Resigned')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('employee_status', 'Resigned'))
                ->badge(Employee::where('employee_status', 'Resigned')->count()),
            'terminated' => Tab::make('Terminated')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('employee_status', 'Terminated'))
                ->badge(Employee::where('employee_status', 'Terminated')->count()),
            'not_boarded' => Tab::make('Not Boarded')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('onboarded', 'no')->where('employee_status', 'Active'))
                ->badge(Employee::where('onboarded', 'no')->where('employee_status', 'Active')->count()),
            'no_ssf' => Tab::make('No SSF')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('employee_status', 'Active')->where(fn (Builder $q) => $q->where('ssid', '')->orWhereNull('ssid')))
                ->badge(Employee::where('employee_status', 'Active')->where(fn (Builder $q) => $q->where('ssid', '')->orWhereNull('ssid'))->count()),
            'contract_pending' => Tab::make('Contract Pending')
                ->modifyQueryUsing(fn (Builder $query): Builder => EmployeeContract::scopeEmployeesForStage($query->where('employee_status', 'Active'), EmployeeContract::STAGE_NOT_STARTED))
                ->badge(EmployeeContract::scopeEmployeesForStage(Employee::query()->where('employee_status', 'Active'), EmployeeContract::STAGE_NOT_STARTED)->count()),
            'contract_printed' => Tab::make('Contract Printed')
                ->modifyQueryUsing(fn (Builder $query): Builder => EmployeeContract::scopeEmployeesForStage($query->where('employee_status', 'Active'), EmployeeContract::STAGE_PRINTED))
                ->badge(EmployeeContract::scopeEmployeesForStage(Employee::query()->where('employee_status', 'Active'), EmployeeContract::STAGE_PRINTED)->count()),
            'contract_signed' => Tab::make('Contract Signed')
                ->modifyQueryUsing(fn (Builder $query): Builder => EmployeeContract::scopeEmployeesForStage($query->where('employee_status', 'Active'), EmployeeContract::STAGE_SIGNED))
                ->badge(EmployeeContract::scopeEmployeesForStage(Employee::query()->where('employee_status', 'Active'), EmployeeContract::STAGE_SIGNED)->count()),
            'contract_completed' => Tab::make('Contract Completed')
                ->modifyQueryUsing(fn (Builder $query): Builder => EmployeeContract::scopeEmployeesForStage($query->where('employee_status', 'Active'), EmployeeContract::STAGE_COMPLETED))
                ->badge(EmployeeContract::scopeEmployeesForStage(Employee::query()->where('employee_status', 'Active'), EmployeeContract::STAGE_COMPLETED)->count()),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'active';
    }

    /**
     * Invalidate cached tab badges, content schema, and table records after
     * any row, modal, bulk, or header action finishes so badge counts (e.g.
     * "Not Boarded" after onboarding) reflect updated database state immediately.
     */
    protected function afterActionCalled(Action $action): void
    {
        parent::afterActionCalled($action);

        unset($this->cachedTabs, $this->cachedSchemas['content']);
        $this->flushCachedTableRecords();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadDaysWorked')
                ->visible(fn () => Auth::user()->hasRole(['super_admin', 'HR', 'HR Admin', 'Finance']))
                ->label('Days Worked')
                ->icon('heroicon-o-calendar-days')
                ->color('info')
                ->modalHeading('Calculate & Download Days Worked')
                ->modalDescription('Calculates total days worked from each employee\'s date of joining up to the chosen ending date and exports an Excel report.')
                ->modalSubmitActionLabel('Download Report')
                ->modalWidth('xl')
                ->form([
                    DatePicker::make('end_date')
                        ->label('Ending Date (Cutoff)')
                        ->helperText('Total days worked is calculated up to and including this date.')
                        ->default(now()->toDateString())
                        ->displayFormat('d F, Y')
                        ->native(false)
                        ->required(),
                    Radio::make('scope')
                        ->label('Employees to Include')
                        ->options([
                            'all' => 'All Employees (Entire organization)',
                            'active' => 'Active Employees Only',
                            'selected' => 'Choose Specific Employees',
                        ])
                        ->default('all')
                        ->live()
                        ->required(),
                    Select::make('selected_employees')
                        ->label('Select Employees')
                        ->helperText('Search by name or employee code')
                        ->placeholder('Choose one or more employees...')
                        ->options(function () {
                            return Employee::query()
                                ->with(['department', 'designation'])
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(function (Employee $emp) {
                                    $dept = $emp->department?->name ?? 'No Dept';
                                    $desig = $emp->designation?->name ? " • {$emp->designation->name}" : '';

                                    return [$emp->employee_code => "{$emp->name} ({$emp->employee_code}) — {$dept}{$desig}"];
                                });
                        })
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->visible(fn (callable $get) => $get('scope') === 'selected')
                        ->required(fn (callable $get) => $get('scope') === 'selected'),
                    Radio::make('format')
                        ->label('File Format')
                        ->options([
                            'xlsx' => 'Excel Spreadsheet (.xlsx) — formatted with status colors',
                            'csv' => 'CSV File (.csv)',
                        ])
                        ->default('xlsx')
                        ->required(),
                ])
                ->action(function (array $data, EmployeeExportService $service) {
                    $scope = $data['scope'] ?? 'all';
                    $endDate = $data['end_date'] ?? now()->toDateString();
                    $format = $data['format'] ?? 'xlsx';

                    $query = Employee::query()->with(['department', 'designation']);

                    if ($scope === 'active') {
                        $query->where('employee_status', 'Active');
                    } elseif ($scope === 'selected') {
                        $selectedCodes = $data['selected_employees'] ?? [];
                        if (empty($selectedCodes)) {
                            Notification::make()
                                ->title('No employees selected')
                                ->danger()
                                ->send();

                            return null;
                        }
                        $query->whereIn('employee_code', $selectedCodes);
                    }

                    $employees = $query->get();

                    if ($employees->isEmpty()) {
                        Notification::make()
                            ->title('No employees found')
                            ->body('There are no employees matching the chosen scope.')
                            ->warning()
                            ->send();

                        return null;
                    }

                    return $service->exportDaysWorked($employees, $endDate, $format);
                }),
            Action::make('downloadIncomplete')
                ->visible(fn () => Auth::user()->hasRole(['super_admin', 'HR', 'HR Admin', 'Finance']))
                ->label('Download Incomplete')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('warning')
                ->modalHeading('Download Incomplete Employee List')
                ->modalDescription('Downloads a report of active employees with missing profile information, including a list of the missing fields.')
                ->modalSubmitActionLabel('Download')
                ->form([
                    Radio::make('format')
                        ->label('File Format')
                        ->options([
                            'xlsx' => 'Excel Spreadsheet (.xlsx)',
                            'csv' => 'CSV File (.csv)',
                        ])
                        ->default('xlsx')
                        ->required(),
                ])
                ->action(function (array $data, EmployeeExportService $service) {
                    $employees = Employee::query()
                        ->where('employee_status', 'Active')
                        ->isIncomplete()
                        ->with(['department', 'designation'])
                        ->get();

                    return $service->exportIncomplete($employees, $data['format'] ?? 'xlsx');
                }),
            Action::make('sync')
                ->visible(fn () => Auth::user()->hasRole(['super_admin', 'HR', 'HR Admin']))
                ->label('Sync Employees')
                ->color('success')
                ->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()
                ->modalHeading('Sync Employees from Google Sheet')
                ->modalDescription('Are you sure you want to pull data from the Google Sheet? This will update existing employees and create new ones.')
                ->action(function (EmployeeSyncService $syncService): void {
                    try {
                        $count = $syncService->sync();

                        Notification::make()
                            ->title('Sync Completed')
                            ->body("Successfully synced {$count} employees from Google Sheet!")
                            ->success()
                            ->send();
                    } catch (\Exception $e) {
                        Notification::make()
                            ->title('Sync Failed')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            // CreateAction::make()
            //     ->visible(fn () => Auth::user()->hasRole(['super_admin', 'HR', 'HR Admin']))
            //     ->modalWidth('7xl')
            //     ->successNotificationTitle('🎉 Employee added successfully!'),
            Action::make('Visit Sheet')
                ->visible(fn () => Auth::user()->hasRole(['super_admin', 'HR', 'HR Admin']))
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('info')
                ->url('https://docs.google.com/spreadsheets/d/1i8M_P8KejphnCEFpiUWIhaTvkDZtGqt1_AuWt-vNJGE/edit?gid=0#gid=0', true)
                ->openUrlInNewTab(),
        ];
    }
}
