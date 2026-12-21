<?php

namespace App\Filament\Resources\EmployeeContracts\Tables;

use App\Filament\Actions\CreateRecordLetterAction;
use App\Filament\Forms\Components\CleanDatePicker;
use App\Filament\Resources\EmployeeContracts\Schemas\EmployeeContractForm;
use App\Models\Department;
use App\Models\EmployeeContract;
use App\Models\User;
use App\Services\EmployeeContractsExportService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class EmployeeContractsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordAction(null)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'employee.department:id,name',
                'employee.designation:id,name',
                'printedBy:id,name',
                'signedBy:id,name',
                'copyProvidedBy:id,name',
                'creator:id,name',
            ]))
            ->columns([
                Stack::make([
                    Split::make([
                        TextColumn::make('employee_id')
                            ->label('Emp. Code')
                            ->badge()
                            ->color('primary')
                            ->fontFamily('mono')
                            ->copyable()
                            ->searchable()
                            ->sortable(query: function (Builder $query, string $direction): Builder {
                                $dir = strtolower($direction) === 'asc' ? 'asc' : 'desc';
                                $castType = $query->getConnection()->getDriverName() === 'sqlite' ? 'INTEGER' : 'UNSIGNED';

                                return $query
                                    ->orderByRaw("CAST(SUBSTR(employee_contracts.employee_id, 4) AS {$castType}) {$dir}")
                                    ->orderBy('employee_contracts.employee_id', $dir)
                                    ->orderByDesc('employee_contracts.is_current')
                                    ->orderByDesc('employee_contracts.id');
                            })
                            ->grow(false),

                        TextColumn::make('stage_status')
                            ->label('Contract Status')
                            ->badge()
                            ->state(fn (EmployeeContract $record): string => $record->stage_status)
                            ->color(fn (EmployeeContract $record): string => $record->stage_color)
                            ->alignEnd()
                            ->grow(false),
                    ])->extraAttributes(['class' => 'flex items-center justify-between gap-2']),

                    Stack::make([
                        TextColumn::make('employee.name')
                            ->label('Employee')
                            ->weight('bold')
                            ->size('lg')
                            ->wrap()
                            ->searchable()
                            ->sortable()
                            ->copyable(),

                        Split::make([
                            TextColumn::make('employee.department.name')
                                ->label('Department')
                                ->badge()
                                ->color('info')
                                ->searchable()
                                ->sortable()
                                ->placeholder('—')
                                ->grow(false),

                            TextColumn::make('contract_label')
                                ->label('Contract')
                                ->size('sm')
                                ->color('gray')
                                ->formatStateUsing(fn (EmployeeContract $record, ?string $state): string => ($state ?: 'Employment Contract').' · '.($record->is_current ? 'Current' : 'Historical'))
                                ->wrap()
                                ->searchable()
                                ->sortable(),
                        ])->extraAttributes(['class' => 'flex flex-wrap items-center gap-2']),
                    ])->extraAttributes(['class' => 'mt-3 space-y-1.5']),

                    Stack::make([
                        self::makeMilestoneColumn('printed', 'Printed', 'warning', true),
                        self::makeMilestoneColumn('signed', 'Signed', 'primary', true),
                        self::makeMilestoneColumn('copy_provided', 'Copy Provided', 'success', true),
                    ])
                        ->extraAttributes(['class' => 'mt-3 w-full divide-y divide-gray-200/70 rounded-xl border border-gray-200/70 bg-gray-50/60 px-3 py-1 dark:divide-white/[0.06] dark:border-white/[0.08] dark:bg-white/[0.03]']),

                    Split::make([
                        TextColumn::make('attachment_path')
                            ->label('Scan')
                            ->state(fn (EmployeeContract $record): string => filled($record->attachment_path) ? 'Scan: View File' : 'Scan: None')
                            ->badge()
                            ->color(fn (EmployeeContract $record): string => filled($record->attachment_path) ? 'info' : 'gray')
                            ->url(fn (EmployeeContract $record): ?string => filled($record->attachment_path) ? Storage::disk('public')->url($record->attachment_path) : null, shouldOpenInNewTab: true)
                            ->grow(false),

                        TextColumn::make('remarks')
                            ->label('Remarks')
                            ->icon('heroicon-m-chat-bubble-left-ellipsis')
                            ->iconColor('gray')
                            ->color('gray')
                            ->size('sm')
                            ->limit(45)
                            ->wrap()
                            ->tooltip(fn (EmployeeContract $record): ?string => $record->remarks)
                            ->placeholder('No remarks'),
                    ])->extraAttributes(['class' => 'mt-3 pt-2.5 border-t border-gray-200/70 dark:border-white/[0.08] flex flex-wrap items-center gap-2']),
                ])->extraAttributes(['class' => 'min-w-0 overflow-hidden']),
            ])
            ->contentGrid([
                'default' => 1,
                'md' => 2,
                'xl' => 3,
            ])
            ->paginationPageOptions([6, 12, 24, 30, 60])
            ->defaultSort('employee_id', 'desc')
            ->recordClasses(fn (EmployeeContract $record): ?string => match ($record->stage_status) {
                EmployeeContract::STAGE_COMPLETED => 'border-l-4 border-emerald-500',
                EmployeeContract::STAGE_COPY_PROVIDED => 'border-l-4 border-sky-500',
                EmployeeContract::STAGE_SIGNED => 'border-l-4 border-orange-500',
                EmployeeContract::STAGE_PRINTED => 'border-l-4 border-amber-500',
                default => null,
            })
            ->filters([
                SelectFilter::make('stage')
                    ->label('Contract Status')
                    ->options(EmployeeContract::stageFilterOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            filled($data['value'] ?? null),
                            fn (Builder $q): Builder => EmployeeContract::applyStageConstraintToContractQuery($q, (string) $data['value']),
                        );
                    })
                    ->native(false),

                SelectFilter::make('department_id')
                    ->label('Department')
                    ->options(fn (): array => Department::query()->orderBy('name')->pluck('name', 'id')->toArray())
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            filled($data['value'] ?? null),
                            fn (Builder $q): Builder => $q->whereHas('employee', fn (Builder $emp): Builder => $emp->where('department_id', $data['value'])),
                        );
                    })
                    ->searchable()
                    ->preload(),

                TernaryFilter::make('is_current')
                    ->label('Contract Version')
                    ->placeholder('All Contracts')
                    ->trueLabel('Active / Current Only')
                    ->falseLabel('Renewal History Only'),

                Filter::make('milestone_date_range')
                    ->schema([
                        CleanDatePicker::make('date_from')
                            ->label('Printed/Signed/Copy From')
                            ->clearable(),
                        CleanDatePicker::make('date_until')
                            ->label('Printed/Signed/Copy Until')
                            ->clearable(),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $from = $data['date_from'] ?? null;
                        $until = $data['date_until'] ?? null;

                        return $query
                            ->when(filled($from), function (Builder $q) use ($from): Builder {
                                return $q->where(function (Builder $sub) use ($from): void {
                                    $sub->whereDate('printed_date', '>=', $from)
                                        ->orWhereDate('signed_date', '>=', $from)
                                        ->orWhereDate('copy_provided_date', '>=', $from);
                                });
                            })
                            ->when(filled($until), function (Builder $q) use ($until): Builder {
                                return $q->where(function (Builder $sub) use ($until): void {
                                    $sub->whereDate('printed_date', '<=', $until)
                                        ->orWhereDate('signed_date', '<=', $until)
                                        ->orWhereDate('copy_provided_date', '<=', $until);
                                });
                            });
                    }),
            ])
            ->recordActions([
                CreateRecordLetterAction::make('contract')
                    ->label('Print')
                    ->icon('heroicon-o-printer')
                    ->color('primary')
                    ->visible(function (EmployeeContract $record): bool {
                        $user = Auth::user();

                        return (bool) $record->is_current
                            && ! $record->isPrinted()
                            && $user instanceof User
                            && EmployeeContract::canManage($user);
                    }),
                ActionGroup::make([
                    EditAction::make()
                        ->modalWidth('6xl'),
                    Action::make('startRenewal')
                        ->label('New Renewal')
                        ->icon('heroicon-o-arrow-path')
                        ->color('info')
                        ->visible(fn (EmployeeContract $record): bool => (bool) $record->is_current
                            && Auth::check()
                            && Gate::forUser(Auth::user())->allows('create', EmployeeContract::class))
                        ->modalHeading(fn (EmployeeContract $record): string => 'Start Contract Renewal — '.($record->employee?->name ?? $record->employee_id))
                        ->modalDescription('Creates a new active contract record for this employee and archives the previous contract in renewal history.')
                        ->schema([
                            TextInput::make('contract_label')
                                ->label('Renewal Label')
                                ->default('Contract Renewal '.now()->format('Y'))
                                ->required()
                                ->maxLength(120),
                        ])
                        ->action(function (EmployeeContract $record, array $data): void {
                            EmployeeContract::create([
                                'employee_id' => $record->employee_id,
                                'contract_label' => $data['contract_label'],
                                'is_current' => true,
                            ]);

                            Notification::make()
                                ->title('Renewal Contract Created')
                                ->body("New active contract ({$data['contract_label']}) started for {$record->employee_id}.")
                                ->success()
                                ->send();
                        }),
                    DeleteAction::make(),
                ])
                    ->label('More')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->button()
                    ->color('gray'),
            ])
            ->toolbarActions([
                Action::make('export')
                    ->label('Download Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->modalHeading('Download Employee Contracts')
                    ->modalDescription('Choose file format, scope, optional filters, and columns to include in your report.')
                    ->modalWidth('4xl')
                    ->modalSubmitActionLabel('Download Report')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Radio::make('format')
                                    ->label('Export Format')
                                    ->options([
                                        'xlsx' => 'Excel Spreadsheet (.xlsx) — styled headers & summary sheet',
                                        'csv' => 'CSV File (.csv) — plain text data',
                                    ])
                                    ->default('xlsx')
                                    ->required(),
                                Radio::make('scope')
                                    ->label('Export Scope')
                                    ->options([
                                        'filtered' => 'Current Table View (respects active tab, search & filters)',
                                        'current' => 'Current Contracts Only',
                                        'all' => 'All Contracts (including renewal history)',
                                    ])
                                    ->default('filtered')
                                    ->required(),
                            ]),
                        Section::make('Additional Export Filters')
                            ->description('Optional filters applied on top of the selected scope.')
                            ->collapsible()
                            ->columns(2)
                            ->schema([
                                Select::make('department_ids')
                                    ->label('Departments')
                                    ->options(fn (): array => Department::query()->orderBy('name')->pluck('name', 'id')->toArray())
                                    ->multiple()
                                    ->searchable()
                                    ->preload(),
                                Select::make('stages')
                                    ->label('Contract Statuses')
                                    ->options(EmployeeContract::stageFilterOptions())
                                    ->multiple()
                                    ->native(false),
                                Select::make('employee_statuses')
                                    ->label('Employee Statuses')
                                    ->options([
                                        'Active' => 'Active',
                                        'Resigning This Month' => 'Resigning This Month',
                                        'Suspended' => 'Suspended',
                                        'Resigned' => 'Resigned',
                                        'Terminated' => 'Terminated',
                                    ])
                                    ->multiple()
                                    ->native(false),
                                Grid::make(2)
                                    ->schema([
                                        CleanDatePicker::make('date_from')
                                            ->label('Milestone Date From')
                                            ->clearable(),
                                        CleanDatePicker::make('date_until')
                                            ->label('Milestone Date Until')
                                            ->clearable(),
                                    ]),
                            ]),
                        Section::make('Columns & Formatting')
                            ->columns(2)
                            ->schema([
                                Toggle::make('include_summary')
                                    ->label('Include Summary Sheet (Excel only)')
                                    ->default(true),
                                Toggle::make('apply_styling')
                                    ->label('Apply Header Styling & Auto Column Widths (Excel only)')
                                    ->default(true),
                                CheckboxList::make('columns')
                                    ->label('Select Columns to Include')
                                    ->options(EmployeeContractsExportService::getAvailableColumns())
                                    ->default(EmployeeContractsExportService::getDefaultColumns())
                                    ->columns(3)
                                    ->required()
                                    ->bulkToggleable()
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->action(function (array $data, HasTable $livewire, EmployeeContractsExportService $service) {
                        $relations = [
                            'employee.department:id,name',
                            'employee.designation:id,name',
                            'printedBy:id,name',
                            'signedBy:id,name',
                            'copyProvidedBy:id,name',
                            'creator:id,name',
                        ];

                        $scope = (string) ($data['scope'] ?? 'filtered');

                        $query = match ($scope) {
                            'current' => EmployeeContract::query()->with($relations)->where('is_current', true),
                            'all' => EmployeeContract::query()->with($relations),
                            default => $livewire->getFilteredTableQuery()->with($relations),
                        };

                        if (! empty($data['department_ids'])) {
                            $departmentIds = $data['department_ids'];
                            $query->whereHas('employee', fn (Builder $emp): Builder => $emp->whereIn('department_id', $departmentIds));
                        }

                        if (! empty($data['stages'])) {
                            $stages = array_values((array) $data['stages']);
                            $query->where(function (Builder $sub) use ($stages): void {
                                foreach ($stages as $index => $stage) {
                                    $method = $index === 0 ? 'where' : 'orWhere';
                                    $sub->{$method}(function (Builder $branch) use ($stage): void {
                                        EmployeeContract::applyStageConstraintToContractQuery($branch, (string) $stage);
                                    });
                                }
                            });
                        }

                        if (! empty($data['employee_statuses'])) {
                            $statuses = $data['employee_statuses'];
                            $query->whereHas('employee', fn (Builder $emp): Builder => $emp->whereIn('employee_status', $statuses));
                        }

                        $from = $data['date_from'] ?? null;
                        $until = $data['date_until'] ?? null;

                        if (filled($from)) {
                            $query->where(function (Builder $sub) use ($from): void {
                                $sub->whereDate('printed_date', '>=', $from)
                                    ->orWhereDate('signed_date', '>=', $from)
                                    ->orWhereDate('copy_provided_date', '>=', $from);
                            });
                        }

                        if (filled($until)) {
                            $query->where(function (Builder $sub) use ($until): void {
                                $sub->whereDate('printed_date', '<=', $until)
                                    ->orWhereDate('signed_date', '<=', $until)
                                    ->orWhereDate('copy_provided_date', '<=', $until);
                            });
                        }

                        if ($scope !== 'filtered') {
                            $query->orderByDesc('employee_id')
                                ->orderByDesc('is_current')
                                ->orderByDesc('id');
                        }

                        $contracts = $query->get();

                        return $service->export(
                            $contracts,
                            $data['columns'] ?? EmployeeContractsExportService::getDefaultColumns(),
                            (string) ($data['format'] ?? 'xlsx'),
                            (bool) ($data['apply_styling'] ?? true),
                            (bool) ($data['include_summary'] ?? true),
                        );
                    }),
                BulkActionGroup::make([
                    EmployeeContractForm::makeBulkUpdateMilestonesAction(
                        name: 'updateMilestones',
                        label: 'Update Milestones',
                        forEmployees: false,
                    )
                        ->visible(fn (): bool => self::canQuickEditMilestone()),
                    BulkAction::make('printContracts')
                        ->label('Print Selected Contracts')
                        ->icon('heroicon-o-printer')
                        ->color('primary')
                        ->visible(function (): bool {
                            $user = Auth::user();

                            return $user instanceof User && EmployeeContract::canManage($user);
                        })
                        ->action(function (Collection $records, $livewire): void {
                            $eligible = $records
                                ->filter(fn (EmployeeContract $record): bool => (bool) $record->is_current && ! $record->isPrinted())
                                ->values();

                            if ($eligible->isEmpty()) {
                                Notification::make()
                                    ->title('No Unprinted Active Contracts')
                                    ->body('Only active contracts whose print has not been initiated yet can be printed.')
                                    ->warning()
                                    ->send();

                                return;
                            }

                            $grouped = $eligible->groupBy(
                                fn (EmployeeContract $contract): string => EmployeeContract::resolveLetterTemplateId($contract) ?? ''
                            );

                            if ($grouped->has('')) {
                                Notification::make()
                                    ->title('No Letter Template Linked')
                                    ->body('Please link a letter template for Employee Contracts under System Settings → Letter Template Linking first.')
                                    ->warning()
                                    ->send();

                                return;
                            }

                            foreach ($grouped as $templateId => $group) {
                                $codes = $group->pluck('employee_id')->unique()->values()->all();
                                $params = [
                                    'template_id' => $templateId,
                                    'employee_codes' => implode(',', $codes),
                                    'source_type' => 'contract',
                                ];

                                if ($group->count() === 1) {
                                    $params['source_id'] = $group->first()->getKey();
                                }

                                $url = route('letters.generate', $params);
                                $livewire->js('window.open('.json_encode($url).', "_blank")');
                            }

                            $skipped = $records->count() - $eligible->count();
                            if ($skipped > 0) {
                                Notification::make()
                                    ->title('Batch Print Opened')
                                    ->body("Opened Letter Generator for {$eligible->count()} unprinted active contract(s). {$skipped} already-printed or historical record(s) skipped.")
                                    ->info()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function canQuickEditMilestone(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && ($user->isSuperAdmin() || Gate::forUser($user)->any([
                'Update:EmployeeContract',
                'ManageContract:Employee',
            ]));
    }

    private static function makeMilestoneColumn(string $prefix, string $label, string $activeColor, bool $showLabel = false): ViewColumn
    {
        $byRelation = match ($prefix) {
            'printed' => 'printedBy',
            'signed' => 'signedBy',
            'copy_provided' => 'copyProvidedBy',
            default => throw new \InvalidArgumentException("Unsupported milestone prefix: {$prefix}"),
        };

        $dateColumn = "{$prefix}_date";

        return ViewColumn::make($dateColumn)
            ->label($label)
            ->view('filament.tables.columns.contract-milestone-toggle', fn (): array => [
                'prefix' => $prefix,
                'label' => $label,
                'activeColor' => $activeColor,
                'byRelation' => $byRelation,
                'dateColumn' => $dateColumn,
                'canEdit' => self::canQuickEditMilestone(),
                'showLabel' => $showLabel,
            ])
            ->disabledClick()
            ->sortable();
    }
}
