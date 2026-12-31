<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\Tables\EmployeesTable;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Services\EmployeeExportService;
use App\Services\EmployeeSyncService;
use App\Support\TabCountCache;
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
        $counts = TabCountCache::remember('employees', function (): array {
            $agg = Employee::query()->selectRaw("
                COUNT(*) as total_cnt,
                SUM(CASE WHEN employee_status = 'Active' THEN 1 ELSE 0 END) as active_cnt,
                SUM(CASE WHEN employee_status = 'Inactive' THEN 1 ELSE 0 END) as inactive_cnt,
                SUM(CASE WHEN employee_status IN ('Resigning this month', 'Resigning This Month') THEN 1 ELSE 0 END) as resigning_cnt,
                SUM(CASE WHEN employee_status = 'Resigned' THEN 1 ELSE 0 END) as resigned_cnt,
                SUM(CASE WHEN employee_status = 'Terminated' THEN 1 ELSE 0 END) as terminated_cnt,
                SUM(CASE WHEN employee_status = 'Active' AND onboarded = 'no' THEN 1 ELSE 0 END) as not_boarded_cnt,
                SUM(CASE WHEN employee_status = 'Active' AND (ssid IS NULL OR ssid = '') THEN 1 ELSE 0 END) as no_ssf_cnt,
                SUM(CASE WHEN employee_status = 'Active' AND (
                    designation_id IS NULL OR name IS NULL OR gender IS NULL OR join_date_formatted IS NULL OR
                    contact_number IS NULL OR email IS NULL OR citizenship_number IS NULL OR
                    citizenship_issue_date IS NULL OR citizenship_issue_place IS NULL OR dob_ad IS NULL OR
                    marital_status IS NULL OR tips_amount IS NULL OR point_value IS NULL
                ) THEN 1 ELSE 0 END) as incomplete_cnt
            ")->first();

            $sixMonths = Employee::query()->completedSixMonths()->count();

            $contractCounts = [
                EmployeeContract::STAGE_NOT_STARTED => EmployeeContract::scopeEmployeesForStage(Employee::query()->where('employee_status', 'Active'), EmployeeContract::STAGE_NOT_STARTED)->count(),
                EmployeeContract::STAGE_PRINTED => EmployeeContract::scopeEmployeesForStage(Employee::query()->where('employee_status', 'Active'), EmployeeContract::STAGE_PRINTED)->count(),
                EmployeeContract::STAGE_SIGNED => EmployeeContract::scopeEmployeesForStage(Employee::query()->where('employee_status', 'Active'), EmployeeContract::STAGE_SIGNED)->count(),
                EmployeeContract::STAGE_COMPLETED => EmployeeContract::scopeEmployeesForStage(Employee::query()->where('employee_status', 'Active'), EmployeeContract::STAGE_COMPLETED)->count(),
            ];

            return [
                'all' => (int) ($agg->total_cnt ?? 0),
                'incomplete' => (int) ($agg->incomplete_cnt ?? 0),
                'active' => (int) ($agg->active_cnt ?? 0),
                'six_months' => $sixMonths,
                'inactive' => (int) ($agg->inactive_cnt ?? 0),
                'resigning' => (int) ($agg->resigning_cnt ?? 0),
                'resigned' => (int) ($agg->resigned_cnt ?? 0),
                'terminated' => (int) ($agg->terminated_cnt ?? 0),
                'not_boarded' => (int) ($agg->not_boarded_cnt ?? 0),
                'no_ssf' => (int) ($agg->no_ssf_cnt ?? 0),
                'contract_pending' => $contractCounts[EmployeeContract::STAGE_NOT_STARTED],
                'contract_printed' => $contractCounts[EmployeeContract::STAGE_PRINTED],
                'contract_signed' => $contractCounts[EmployeeContract::STAGE_SIGNED],
                'contract_completed' => $contractCounts[EmployeeContract::STAGE_COMPLETED],
            ];
        });

        return [
            'all' => Tab::make('All Employees')
                ->badge($counts['all']),
            'incomplete' => Tab::make('Incomplete')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('employee_status', 'Active')->isIncomplete())
                ->badge($counts['incomplete']),
            'active' => Tab::make('Active')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('employee_status', 'Active'))
                ->badge($counts['active']),
            'completed_six_months' => Tab::make('6 Months Completed')
                ->modifyQueryUsing(fn (Builder $query) => $query->completedSixMonths())
                ->badge($counts['six_months']),
            'inactive' => Tab::make('Inactive')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('employee_status', 'Inactive'))
                ->badge($counts['inactive']),
            'resigning_this_month' => Tab::make('Resigning This Month')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('employee_status', ['Resigning this month', 'Resigning This Month']))
                ->badge($counts['resigning']),
            'resigned' => Tab::make('Resigned')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('employee_status', 'Resigned'))
                ->badge($counts['resigned']),
            'terminated' => Tab::make('Terminated')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('employee_status', 'Terminated'))
                ->badge($counts['terminated']),
            'not_boarded' => Tab::make('Not Boarded')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('onboarded', 'no')->where('employee_status', 'Active'))
                ->badge($counts['not_boarded']),
            'no_ssf' => Tab::make('No SSF')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('employee_status', 'Active')->where(fn (Builder $q) => $q->where('ssid', '')->orWhereNull('ssid')))
                ->badge($counts['no_ssf']),
            'contract_pending' => Tab::make('Contract Pending')
                ->modifyQueryUsing(fn (Builder $query): Builder => EmployeeContract::scopeEmployeesForStage($query->where('employee_status', 'Active'), EmployeeContract::STAGE_NOT_STARTED))
                ->badge($counts['contract_pending']),
            'contract_printed' => Tab::make('Contract Printed')
                ->modifyQueryUsing(fn (Builder $query): Builder => EmployeeContract::scopeEmployeesForStage($query->where('employee_status', 'Active'), EmployeeContract::STAGE_PRINTED))
                ->badge($counts['contract_printed']),
            'contract_signed' => Tab::make('Contract Signed')
                ->modifyQueryUsing(fn (Builder $query): Builder => EmployeeContract::scopeEmployeesForStage($query->where('employee_status', 'Active'), EmployeeContract::STAGE_SIGNED))
                ->badge($counts['contract_signed']),
            'contract_completed' => Tab::make('Contract Completed')
                ->modifyQueryUsing(fn (Builder $query): Builder => EmployeeContract::scopeEmployeesForStage($query->where('employee_status', 'Active'), EmployeeContract::STAGE_COMPLETED))
                ->badge($counts['contract_completed']),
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

        TabCountCache::flush();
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

    public function assignSsidInline(string $employeeCode, string $ssid): ?string
    {
        $saved = EmployeesTable::assignSsid($employeeCode, $ssid);

        if ($saved === null) {
            Notification::make()
                ->title('Unable to Save SSF ID')
                ->body('Please enter a valid SSF ID or ensure you have permission to update this employee.')
                ->danger()
                ->send();

            return null;
        }

        unset($this->cachedTabs, $this->cachedSchemas['content']);
        $this->flushCachedTableRecords();

        return $saved;
    }
}
