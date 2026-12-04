<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Filament\Forms\Components\CleanDatePicker;
use App\Filament\Forms\Components\CleanTimePicker;
use App\Filament\Resources\EmployeeContracts\Schemas\EmployeeContractForm;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\EmployeeSuspension;
use App\Models\TerminatedEmployee;
use App\Models\User;
use App\Services\EmployeeExportService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid as SchemaGrid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\Layout\Grid;
use Filament\Tables\Columns\Layout\Panel;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'department',
                'designation',
                'currentContract.printedBy',
                'currentContract.signedBy',
                'currentContract.copyProvidedBy',
                'contracts',
            ]))
            ->heading('‼️ You can copy info like employee code, name, SSID and phone number by clicking on the values in employee card.')
            ->columns([
                Stack::make([
                    Split::make([
                        TextColumn::make('employee_code')
                            ->fontFamily('mono')
                            ->copyable()
                            ->searchable()
                            ->sortable(query: function (Builder $query, string $direction): Builder {
                                $driver = $query->getConnection()->getDriverName();
                                if ($driver === 'sqlite') {
                                    return $query->orderByRaw('CAST(SUBSTR(employee_code, 4) AS INTEGER) '.$direction);
                                }

                                return $query->orderByRaw('CAST(SUBSTR(employee_code, 4) AS UNSIGNED) '.$direction);
                            })
                            ->color('primary')
                            ->badge()
                            ->grow(false),
                        Split::make([
                            TextColumn::make('gender')
                                ->formatStateUsing(fn (string $state) => $state === 'Male' ? '♂️' : ($state === 'Female' ? '♀️' : '⚧️'))
                                ->tooltip(fn (string $state) => $state),
                            TextColumn::make('employee_status')
                                ->badge()
                                ->color(fn (string $state): string => match ($state) {
                                    'Active' => 'success',
                                    'Inactive' => 'gray',
                                    'Suspended' => 'warning',
                                    'Resigned' => 'danger',
                                    'Resigning this month', 'Resigning This Month' => 'warning',
                                    'Terminated' => 'danger',
                                    default => 'gray',
                                }),
                            TextColumn::make('onboarded')
                                ->formatStateUsing(fn (string $state) => $state === 'yes' ? '✅' : '❌'),
                            TextColumn::make('isIncomplete')
                                ->getStateUsing(function ($record) {
                                    return $record->isIncomplete() ? '⏳' : '☑️';
                                })
                                ->color(fn (string $state): string => match ($state) {
                                    '☑️' => 'success',
                                    '⏳' => 'gray',
                                })
                                ->tooltip(function ($record) {
                                    $fields = [
                                        'designation_id',
                                        'name',
                                        'gender',
                                        'join_date_formatted',
                                        'contact_number',
                                        'email',
                                        'citizenship_number',
                                        'citizenship_issue_date',
                                        'citizenship_issue_place',
                                        'dob_ad',
                                        'marital_status',
                                        'tips_amount',
                                        'point_value',
                                    ];

                                    $missing = collect($fields)->filter(fn ($field) => empty($record->$field));

                                    if ($missing->count() > 0) {
                                        return 'Missing fields: '.$missing->implode(', ');
                                    }

                                    return 'All fields complete';
                                }),
                        ])->grow(false),
                    ])->extraAttributes(['class' => 'justify-between items-center']),
                    Split::make([
                        TextColumn::make('is_manager')
                            ->getStateUsing(fn (Employee $record) => $record->is_manager ? '(M)' : '')
                            ->color('primary')
                            ->size('lg')
                            ->weight('bold')
                            ->grow(false),
                        TextColumn::make('name')
                            ->searchable()
                            ->sortable()
                            ->weight('bold')
                            ->size('lg')
                            ->copyable(),
                    ])->extraAttributes(['class' => 'mt-3 justify-between items-center']),
                    Panel::make([
                        Grid::make([
                            'lg' => 2,
                        ])->schema([
                            TextColumn::make('department.name')
                                ->icon('heroicon-m-building-office-2')
                                ->iconColor('primary')
                                ->color('gray')
                                ->size('sm'),
                            TextColumn::make('designation.name')
                                ->icon('heroicon-m-briefcase')
                                ->iconColor('primary')
                                ->color('gray')
                                ->size('sm'),
                            TextColumn::make('dob_ad')
                                ->icon('heroicon-m-cake')
                                ->getStateUsing(fn (Employee $record) => $record->dob_ad ? Carbon::parse($record->dob_ad)->format('d F, Y').' ('.Carbon::parse($record->dob_ad)->age.')' : null)
                                ->iconColor('primary')
                                ->color('gray')
                                ->size('sm'),
                            TextColumn::make('contact_number')
                                ->icon('heroicon-m-phone')
                                ->iconColor('primary')
                                ->searchable()
                                ->color('gray')
                                ->size('sm')
                                ->copyable(),
                            TextColumn::make('ssid')
                                ->icon('heroicon-o-document-text')
                                ->getStateUsing(fn (Employee $record): string => $record->ssid ? $record->ssid : 'SSID not assigned')
                                ->iconColor('primary')
                                ->searchable()
                                ->color(fn (Employee $record): string => $record->ssid ? 'gray' : 'danger')
                                ->size('sm')
                                ->copyable()
                                ->copyMessage('SSID copied'),
                            TextColumn::make('email')
                                ->icon('heroicon-m-envelope')
                                ->iconColor('primary')
                                ->searchable()
                                ->color('gray')
                                ->size('sm')
                                ->limit(15)
                                ->tooltip(fn (Employee $record): ?string => $record->email)
                                ->copyable()
                                ->copyableState(fn (Employee $record): ?string => $record->email)
                                ->copyMessage('Email copied!'),
                        ]),
                    ])
                        ->extraAttributes(['class' => 'my-4']),
                    Split::make([
                        TextColumn::make('tips_label')
                            ->default('Tips:'),
                        TextColumn::make('tips_amount')
                            ->formatStateUsing(fn ($state) => $state == (int) $state ? number_format($state, 0) : number_format($state, 2)),
                        TextColumn::make('tips_status')
                            ->label('Tips Status')
                            ->badge()
                            ->color(fn ($state) => $state === 'Release' ? 'success' : 'danger')
                            ->formatStateUsing(fn ($state) => ucfirst((string) $state))
                            ->extraAttributes(['class' => 'mt-1 block']),
                        TextColumn::make('publish_tips')
                            ->label('Tips Published')
                            ->badge()
                            ->color(fn ($state) => $state === true ? 'success' : 'danger')
                            ->formatStateUsing(fn ($state) => $state ? 'Published' : 'Not Published')
                            ->extraAttributes(['class' => 'mt-1 block']),
                    ])->extraAttributes(['class' => 'flex gap-2 justify-start'])->grow(false),
                    ViewColumn::make('contract_overview')
                        ->view('filament.tables.columns.employee-contract-badge')
                        ->extraAttributes(['class' => 'mt-3 block']),
                    TextColumn::make('join_date_formatted')
                        ->icon('heroicon-m-calendar')
                        ->color('gray')
                        ->size('sm')
                        ->extraAttributes(['class' => 'mt-3 block border-t pt-2 border-gray-150 dark:border-gray-800']),
                ]),
            ])
            ->contentGrid([
                'default' => 1,
                'sm' => 2,
                'md' => 3,
            ])
            ->recordClasses(fn (Employee $record) => match ($record->employee_status) {
                'Active' => null,
                'Inactive' => 'bg-gray-row border-gray-200 dark:border-gray-700',
                'Suspended' => 'bg-amber-row border-amber-200 dark:border-amber-900',
                'Resigned' => 'bg-rose-row border-rose-200 dark:border-rose-900',
                'Resigning This Month' => 'bg-violet-row border-violet-200 dark:border-violet-900',
                'Terminated' => 'bg-red-row border-red-200 dark:border-red-900',
                default => null,
            })
            ->paginationPageOptions([3 * 2, 3 * 4, 3 * 8, 3 * 10, 3 * 20])
            ->filters([
                Filter::make('department_designation')
                    ->schema([
                        Select::make('department_id')
                            ->label('Department')
                            ->placeholder('All Departments')
                            ->options(fn () => Department::pluck('name', 'id')->toArray())
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn (callable $set) => $set('designation_ids', [])),
                        Select::make('designation_ids')
                            ->label('Designation')
                            ->placeholder('All Related Designations')
                            ->multiple()
                            ->searchable()
                            ->native(false)
                            ->hidden(fn (callable $get): bool => blank($get('department_id')))
                            ->disabled(fn (callable $get): bool => blank($get('department_id')))
                            ->options(function (callable $get) {
                                $deptId = $get('department_id');
                                if (blank($deptId)) {
                                    return [];
                                }

                                return Designation::where('department_id', $deptId)
                                    ->active()
                                    ->ordered()
                                    ->pluck('name', 'id')
                                    ->toArray();
                            }),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['department_id'] ?? null,
                                fn (Builder $query, $deptId): Builder => $query->where('department_id', $deptId)
                            )
                            ->when(
                                ! empty($data['designation_ids']),
                                fn (Builder $query): Builder => $query->whereIn('designation_id', (array) $data['designation_ids'])
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if (! empty($data['department_id'])) {
                            $dept = Department::find($data['department_id']);
                            if ($dept) {
                                $indicators[] = Indicator::make("Department: {$dept->name}")
                                    ->removeField('department_id');
                            }
                        }

                        if (! empty($data['designation_ids'])) {
                            $desigNames = Designation::whereIn('id', (array) $data['designation_ids'])
                                ->pluck('name')
                                ->join(', ');

                            if ($desigNames) {
                                $indicators[] = Indicator::make("Designations: {$desigNames}")
                                    ->removeField('designation_ids');
                            }
                        }

                        return $indicators;
                    }),
                SelectFilter::make('employee_status')
                    ->label('Status')
                    ->options([
                        'Active' => 'Active',
                        'Inactive' => 'Inactive',
                        'Suspended' => 'Suspended',
                        'Resigned' => 'Resigned',
                        'Resigning this month' => 'Resigning this month',
                        'Terminated' => 'Terminated',
                    ])
                    ->native(false),
                Filter::make('join_date')
                    ->form([
                        DatePicker::make('join_date_from')
                            ->label('Joined From')
                            ->native(false),
                        DatePicker::make('join_date_to')
                            ->label('Joined To')
                            ->native(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['join_date_from'],
                                function (Builder $query, string $date): Builder {
                                    $driver = $query->getConnection()->getDriverName();
                                    if ($driver === 'sqlite') {
                                        $codes = Employee::whereNotNull('join_date_formatted')
                                            ->get()
                                            ->filter(function ($emp) use ($date) {
                                                try {
                                                    return Carbon::createFromFormat('d F, Y', $emp->join_date_formatted)->format('Y-m-d') >= $date;
                                                } catch (\Throwable $e) {
                                                    return false;
                                                }
                                            })
                                            ->pluck('employee_code');

                                        return $query->whereIn('employee_code', $codes);
                                    }

                                    return $query->whereRaw("STR_TO_DATE(join_date_formatted, '%d %M, %Y') >= ?", [$date]);
                                }
                            )
                            ->when(
                                $data['join_date_to'],
                                function (Builder $query, string $date): Builder {
                                    $driver = $query->getConnection()->getDriverName();
                                    if ($driver === 'sqlite') {
                                        $codes = Employee::whereNotNull('join_date_formatted')
                                            ->get()
                                            ->filter(function ($emp) use ($date) {
                                                try {
                                                    return Carbon::createFromFormat('d F, Y', $emp->join_date_formatted)->format('Y-m-d') <= $date;
                                                } catch (\Throwable $e) {
                                                    return false;
                                                }
                                            })
                                            ->pluck('employee_code');

                                        return $query->whereIn('employee_code', $codes);
                                    }

                                    return $query->whereRaw("STR_TO_DATE(join_date_formatted, '%d %M, %Y') <= ?", [$date]);
                                }
                            );
                    }),
                SelectFilter::make('gender')
                    ->label('Gender')
                    ->options([
                        'Male' => 'Male',
                        'Female' => 'Female',
                        'Other' => 'Other',
                    ])
                    ->native(false),
                SelectFilter::make('marital_status')
                    ->label('Marital Status')
                    ->options([
                        'Married' => 'Married',
                        'Single' => 'Single',
                        'Others' => 'Others',
                    ])
                    ->native(false),
                SelectFilter::make('contract_status')
                    ->label('Contract Status')
                    ->options(EmployeeContract::stageFilterOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            filled($data['value'] ?? null),
                            fn (Builder $q): Builder => EmployeeContract::scopeEmployeesForStage($q, (string) $data['value']),
                        );
                    })
                    ->native(false),
                TernaryFilter::make('incomplete')
                    ->label('Profile Completion')
                    ->placeholder('All Employees')
                    ->trueLabel('Incomplete Profiles Only')
                    ->falseLabel('Complete Profiles Only')
                    ->queries(
                        true: fn (Builder $query) => $query->isIncomplete(),
                        false: fn (Builder $query) => $query->where(function (Builder $q) {
                            $q
                                ->whereNotNull('designation_id')
                                ->whereNotNull('name')
                                ->whereNotNull('gender')
                                ->whereNotNull('join_date_formatted')
                                ->whereNotNull('contact_number')
                                ->whereNotNull('email')
                                ->whereNotNull('citizenship_number')
                                ->whereNotNull('citizenship_issue_date')
                                ->whereNotNull('citizenship_issue_place')
                                ->whereNotNull('dob_ad')
                                ->whereNotNull('marital_status')
                                ->whereNotNull('tips_amount')
                                ->whereNotNull('point_value');
                        }),
                    ),
            ])
            ->filtersFormColumns(3)
            ->defaultSort('employee_code', 'desc')
            ->recordActions([
                ViewAction::make()
                    ->modalWidth('7xl')
                    ->modalDescription(fn (Model $record) => $record->employee_code.' • '.$record->contact_number)
                    ->extraModalActions([
                        EmployeeContractForm::makeUpdateContractAction('modal_update_contract', 'Update Contract'),
                        Action::make('modal_onboard')
                            ->label('Onboard Employee')
                            ->icon('heroicon-o-check-badge')
                            ->color('success')
                            ->requiresConfirmation()
                            ->modalHeading('Onboard Employee')
                            ->modalDescription(fn (Employee $record) => "Are you sure you want to mark {$record->name} ({$record->employee_code}) as Onboarded?")
                            ->modalSubmitActionLabel('Confirm Onboard')
                            ->visible(fn (Employee $record): bool => (EmployeeResource::canShield('Onboard') || Auth::user()->hasRole(['super_admin', 'HR'])) && strtolower($record->onboarded ?? '') !== 'yes')
                            ->action(function (Employee $record): void {
                                $record->update(['onboarded' => 'yes']);

                                Notification::make()
                                    ->title('Employee Onboarded')
                                    ->body("{$record->name} ({$record->employee_code}) has been marked as Onboarded.")
                                    ->success()
                                    ->send();
                            }),
                    ]),
                EditAction::make()->modalWidth('7xl'),
                ActionGroup::make([
                    EmployeeContractForm::makeUpdateContractAction('update_contract', 'Contract Status'),
                    Action::make('onboard')
                        ->label('Onboard')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Onboard Employee')
                        ->modalDescription(fn (Employee $record) => "Are you sure you want to mark {$record->name} ({$record->employee_code}) as Onboarded?")
                        ->modalSubmitActionLabel('Confirm Onboard')
                        ->visible(fn (Employee $record): bool => (EmployeeResource::canShield('Onboard') || Auth::user()->hasRole(['super_admin', 'HR'])) && strtolower($record->onboarded ?? '') !== 'yes')
                        ->action(function (Employee $record): void {
                            $record->update(['onboarded' => 'yes']);

                            Notification::make()
                                ->title('Employee Onboarded')
                                ->body("{$record->name} ({$record->employee_code}) has been marked as Onboarded.")
                                ->success()
                                ->send();
                        }),
                    Action::make('suspend')
                        ->label('Suspend')
                        ->icon('heroicon-o-exclamation-triangle')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Suspend Employee')
                        ->modalDescription(fn (Employee $record) => "Are you sure you want to suspend {$record->name} ({$record->employee_code})? This will update their status to Suspended and tips status to Hold.")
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
                        ->visible(fn (Employee $record): bool => (EmployeeResource::canShield('Suspend') || Auth::user()->hasRole(['super_admin', 'HR'])) && $record->employee_status !== 'Suspended')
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
                        }),
                    Action::make('terminate')
                        ->label('Terminate')
                        ->icon('heroicon-o-user-minus')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Terminate Employee')
                        ->modalDescription(fn (Employee $record) => "Are you sure you want to terminate {$record->name} ({$record->employee_code})? This will set their status to Terminated.")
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
                        ->visible(fn (): bool => EmployeeResource::canShield('Terminate') || Auth::user()->hasRole(['super_admin', 'HR']))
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
                        }),
                    Action::make('onboarded')
                        ->label('Onboard')
                        ->icon('heroicon-o-check')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Onboard Employee')
                        ->modalDescription(fn (Employee $record) => "Are you sure you want to onboard {$record->name} ({$record->employee_code})?")
                        ->modalSubmitActionLabel('Confirm Onboarding')
                        ->visible(fn (Employee $record): bool => (EmployeeResource::canShield('Onboard') || Auth::user()->hasRole(['super_admin', 'HR'])) && $record->onboarded === 'no')
                        ->action(function (Employee $record): void {
                            $record->update(['onboarded' => 'yes']);

                            Notification::make()
                                ->title('Employee Onboarded')
                                ->body("{$record->name} ({$record->employee_code}) has been marked as Onboarded.")
                                ->success()
                                ->send();
                        }),
                    Action::make('mark_as_manager')
                        ->label('Mark as Manager')
                        ->icon('heroicon-o-user-group')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Mark as Manager')
                        ->modalDescription(fn (Employee $record) => "Are you sure you want to mark {$record->name} ({$record->employee_code}) as Manager? This will replace any currently assigned manager for this department.")
                        ->modalSubmitActionLabel('Confirm Manager')
                        ->visible(fn (Employee $record): bool => (EmployeeResource::canShield('ToggleManager') || Auth::user()->hasRole(['super_admin', 'HR'])) && ! $record->is_manager)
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
                        }),
                    Action::make('remove_manager')
                        ->label('Remove Manager')
                        ->icon('heroicon-o-user')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Remove Manager')
                        ->modalDescription(fn (Employee $record) => "Are you sure you want to remove {$record->name} ({$record->employee_code}) as Manager?")
                        ->modalSubmitActionLabel('Confirm Removal')
                        ->visible(fn (Employee $record): bool => (EmployeeResource::canShield('ToggleManager') || Auth::user()->hasRole(['super_admin', 'HR'])) && (bool) $record->is_manager)
                        ->action(function (Employee $record): void {
                            $record->update(['is_manager' => false]);

                            Notification::make()
                                ->title('Manager Removed')
                                ->body("{$record->name} ({$record->employee_code}) has been removed as Manager.")
                                ->success()
                                ->send();
                        }),
                ])
                    ->label('Acts')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->size('sm')
                    ->color('gray')
                    ->button(),
            ])
            ->toolbarActions([
                Action::make('export')
                    ->label('Export Data')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->modalHeading('Export Filtered Employees')
                    ->modalDescription('Choose file format and select header columns to include in your report.')
                    ->modalSubmitActionLabel('Download Report')
                    ->form([
                        Radio::make('format')
                            ->label('Export Format')
                            ->options([
                                'xlsx' => 'Excel Spreadsheet (.xlsx) — formatted with status colors',
                                'csv' => 'CSV File (.csv) — plain text data',
                            ])
                            ->default('xlsx')
                            ->required(),
                        Toggle::make('apply_styling')
                            ->label('Apply Employee Status Colors & Formatting (Excel only)')
                            ->default(true),
                        CheckboxList::make('columns')
                            ->label('Select Headers to Include')
                            ->options(EmployeeExportService::getAvailableColumns())
                            ->default(array_keys(EmployeeExportService::getAvailableColumns()))
                            ->columns(3)
                            ->required()
                            ->bulkToggleable(),
                    ])
                    ->action(function (array $data, HasTable $livewire, EmployeeExportService $service) {
                        $employees = $livewire
                            ->getFilteredTableQuery()
                            ->with(['department', 'designation', 'currentContract'])
                            ->get();

                        return $service->export(
                            $employees,
                            $data['columns'] ?? array_keys(EmployeeExportService::getAvailableColumns()),
                            $data['format'] ?? 'xlsx',
                            (bool) ($data['apply_styling'] ?? true)
                        );
                    }),
                BulkActionGroup::make([
                    BulkAction::make('update_contract_status')
                        ->label('Update Contract Status')
                        ->icon('heroicon-o-document-check')
                        ->color('info')
                        ->modalHeading('Bulk Update Employee Contract Status')
                        ->modalDescription('Select the contract milestone(s) to record for all selected employees. Enabled milestones update the employee\'s active contract (or create one if none exists).')
                        ->modalSubmitActionLabel('Apply to Selected Employees')
                        ->modalWidth('3xl')
                        ->schema([
                            Toggle::make('apply_printed')
                                ->label('Mark Contract Printed')
                                ->live()
                                ->afterStateUpdated(function (bool $state, Set $set): void {
                                    $set('printed_date', $state ? now()->toDateString() : null);
                                    $set('printed_time', $state ? now()->format('H:i') : null);
                                }),
                            SchemaGrid::make(['default' => 1, 'sm' => 2])
                                ->schema([
                                    CleanDatePicker::make('printed_date')
                                        ->label('Printed Date')
                                        ->clearable(false)
                                        ->dehydratedWhenHidden()
                                        ->required(fn (Get $get): bool => (bool) $get('apply_printed')),
                                    CleanTimePicker::make('printed_time')
                                        ->label('Printed Time (12h)')
                                        ->clearable(false)
                                        ->dehydratedWhenHidden()
                                        ->required(fn (Get $get): bool => (bool) $get('apply_printed')),
                                ])
                                ->visible(fn (Get $get): bool => (bool) $get('apply_printed')),

                            Toggle::make('apply_signed')
                                ->label('Mark Contract Signed')
                                ->live()
                                ->afterStateUpdated(function (bool $state, Set $set): void {
                                    $set('signed_date', $state ? now()->toDateString() : null);
                                    $set('signed_time', $state ? now()->format('H:i') : null);
                                }),
                            SchemaGrid::make(['default' => 1, 'sm' => 2])
                                ->schema([
                                    CleanDatePicker::make('signed_date')
                                        ->label('Signed Date')
                                        ->clearable(false)
                                        ->dehydratedWhenHidden()
                                        ->required(fn (Get $get): bool => (bool) $get('apply_signed')),
                                    CleanTimePicker::make('signed_time')
                                        ->label('Signed Time (12h)')
                                        ->clearable(false)
                                        ->dehydratedWhenHidden()
                                        ->required(fn (Get $get): bool => (bool) $get('apply_signed')),
                                ])
                                ->visible(fn (Get $get): bool => (bool) $get('apply_signed')),

                            Toggle::make('apply_copy_provided')
                                ->label('Mark Copy Provided to Employee')
                                ->live()
                                ->afterStateUpdated(function (bool $state, Set $set): void {
                                    $set('copy_provided_date', $state ? now()->toDateString() : null);
                                    $set('copy_provided_time', $state ? now()->format('H:i') : null);
                                }),
                            SchemaGrid::make(['default' => 1, 'sm' => 2])
                                ->schema([
                                    CleanDatePicker::make('copy_provided_date')
                                        ->label('Copy Provided Date')
                                        ->clearable(false)
                                        ->dehydratedWhenHidden()
                                        ->required(fn (Get $get): bool => (bool) $get('apply_copy_provided')),
                                    CleanTimePicker::make('copy_provided_time')
                                        ->label('Copy Provided Time (12h)')
                                        ->clearable(false)
                                        ->dehydratedWhenHidden()
                                        ->required(fn (Get $get): bool => (bool) $get('apply_copy_provided')),
                                ])
                                ->visible(fn (Get $get): bool => (bool) $get('apply_copy_provided')),

                            Textarea::make('remarks')
                                ->label('Optional Remarks (applied only if entered)')
                                ->rows(2),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            if (! ($data['apply_printed'] ?? false) && ! ($data['apply_signed'] ?? false) && ! ($data['apply_copy_provided'] ?? false)) {
                                Notification::make()
                                    ->title('No Milestones Selected')
                                    ->body('Please toggle at least one contract milestone to update.')
                                    ->warning()
                                    ->send();

                                return;
                            }

                            DB::transaction(function () use ($records, $data): void {
                                foreach ($records as $employee) {
                                    $contract = $employee->currentContract ?? new EmployeeContract([
                                        'employee_id' => $employee->employee_code,
                                        'contract_label' => 'Employment Contract',
                                        'is_current' => true,
                                    ]);

                                    if ($data['apply_printed'] ?? false) {
                                        $contract->printed_date = $data['printed_date'];
                                        $contract->printed_time = $data['printed_time'];
                                    }
                                    if ($data['apply_signed'] ?? false) {
                                        $contract->signed_date = $data['signed_date'];
                                        $contract->signed_time = $data['signed_time'];
                                    }
                                    if ($data['apply_copy_provided'] ?? false) {
                                        $contract->copy_provided_date = $data['copy_provided_date'];
                                        $contract->copy_provided_time = $data['copy_provided_time'];
                                    }
                                    if (filled($data['remarks'] ?? null)) {
                                        $contract->remarks = trim((string) $data['remarks']);
                                    }

                                    $contract->save();
                                }
                            });

                            Notification::make()
                                ->title('Contract Statuses Updated')
                                ->body("Updated contract milestones for {$records->count()} employee(s).")
                                ->success()
                                ->send();
                        }),
                    DeleteBulkAction::make(),
                    BulkAction::make('publish_tips')
                        ->label('Publish Tips')
                        ->icon('heroicon-o-arrow-up-tray')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Publish Tips for Selected Employees')
                        ->modalDescription('Are you sure you want to publish tips for all selected employees?')
                        ->modalSubmitActionLabel('Confirm Publish')
                        ->action(function (Collection $records): void {
                            $records->each(fn (Employee $record) => $record->update(['publish_tips' => true]));

                            Notification::make()
                                ->title('Tips Published')
                                ->body("Tips have been published for {$records->count()} employee(s).")
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('release_tips')
                        ->label('Release Tips')
                        ->icon('heroicon-o-arrow-up-tray')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Release Tips for Selected Employees')
                        ->modalDescription('Are you sure you want to release tips for all selected employees?')
                        ->modalSubmitActionLabel('Confirm Release')
                        ->action(function (Collection $records): void {
                            $records->each(fn (Employee $record) => $record->update(['tips_status' => 'Release']));

                            Notification::make()
                                ->title('Tips Released')
                                ->body("Tips have been released for {$records->count()} employee(s).")
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('hold_tips')
                        ->label('Hold Tips')
                        ->icon('heroicon-o-clock')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Hold Tips for Selected Employees')
                        ->modalDescription('Are you sure you want to hold tips for all selected employees?')
                        ->modalSubmitActionLabel('Confirm Hold')
                        ->action(function (Collection $records): void {
                            $records->each(fn (Employee $record) => $record->update(['tips_status' => 'Hold']));

                            Notification::make()
                                ->title('Tips Held')
                                ->body("Tips have been held for {$records->count()} employee(s).")
                                ->warning()
                                ->send();
                        }),
                    BulkAction::make('onboarded')
                        ->label('Onboard Selected')
                        ->icon('heroicon-o-check')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Onboard Selected Employees')
                        ->modalDescription('Are you sure you want to mark all selected employees as Onboarded?')
                        ->modalSubmitActionLabel('Confirm Onboarding')
                        ->action(function (Collection $records): void {
                            $records->each(fn (Employee $record) => $record->update(['onboarded' => 'yes']));

                            Notification::make()
                                ->title('Employees Onboarded')
                                ->body("{$records->count()} employee(s) have been marked as Onboarded.")
                                ->success()
                                ->send();
                        }),
                ])
                    ->visible(function (): bool {
                        $user = Auth::user();

                        return $user instanceof User && EmployeeContract::canManage($user);
                    }),
            ]);
    }
}
