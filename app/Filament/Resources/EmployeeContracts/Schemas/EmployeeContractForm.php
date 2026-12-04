<?php

namespace App\Filament\Resources\EmployeeContracts\Schemas;

use App\Filament\Components\ActionLogSection;
use App\Filament\Forms\Components\CleanDatePicker;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EmployeeContractForm
{
    /**
     * @var array<string, Employee|null>
     */
    protected static array $employeePreviewCache = [];

    protected static function resolvePreviewEmployee(?string $employeeCode): ?Employee
    {
        if (blank($employeeCode)) {
            return null;
        }

        if (! array_key_exists($employeeCode, self::$employeePreviewCache)) {
            self::$employeePreviewCache[$employeeCode] = Employee::query()
                ->with(['department:id,name', 'designation:id,name'])
                ->find($employeeCode);
        }

        return self::$employeePreviewCache[$employeeCode];
    }

    /**
     * @return array<string, mixed>
     */
    public static function formDataFromContract(?EmployeeContract $contract): array
    {
        if (! $contract) {
            return [
                'contract_label' => 'Employment Contract',
                'is_current' => true,
                'mark_printed' => false,
                'printed_date' => null,
                'mark_signed' => false,
                'signed_date' => null,
                'mark_copy_provided' => false,
                'copy_provided_date' => null,
                'attachment_path' => null,
                'remarks' => null,
            ];
        }

        return [
            'contract_label' => $contract->contract_label ?: 'Employment Contract',
            'is_current' => (bool) $contract->is_current,
            'mark_printed' => $contract->isPrinted(),
            'printed_date' => $contract->printed_date?->format('Y-m-d'),
            'mark_signed' => $contract->isSigned(),
            'signed_date' => $contract->signed_date?->format('Y-m-d'),
            'mark_copy_provided' => $contract->isCopyProvided(),
            'copy_provided_date' => $contract->copy_provided_date?->format('Y-m-d'),
            'attachment_path' => $contract->attachment_path,
            'remarks' => $contract->remarks,
        ];
    }

    protected static function milestoneCard(
        string $prefix,
        string $toggleName,
        string $title,
        string $description,
        string $icon,
        string $byRelation,
    ): Section {
        return Section::make($title)
            ->description($description)
            ->icon($icon)
            ->compact()
            ->schema([
                Toggle::make($toggleName)
                    ->label("Record {$title}")
                    ->dehydrated(false)
                    ->live()
                    ->afterStateHydrated(function (Toggle $component, mixed $record, Get $get) use ($prefix): void {
                        $contract = $record instanceof EmployeeContract
                            ? $record
                            : ($record instanceof Employee ? $record->currentContract : null);

                        $component->state(filled($get("{$prefix}_date")) || ($contract?->{"{$prefix}_date"} !== null));
                    })
                    ->afterStateUpdated(function (bool $state, Set $set) use ($prefix): void {
                        $set("{$prefix}_date", $state ? now()->toDateString() : null);
                    }),

                CleanDatePicker::make("{$prefix}_date")
                    ->label('Date')
                    ->clearable(false)
                    ->dehydratedWhenHidden()
                    ->required(fn (Get $get): bool => (bool) $get($toggleName))
                    ->visible(fn (Get $get): bool => (bool) $get($toggleName)),

                TextEntry::make("{$prefix}_by_info")
                    ->label('Recorded By')
                    ->badge()
                    ->color('gray')
                    ->state(function (mixed $record) use ($byRelation): ?string {
                        $contract = $record instanceof EmployeeContract
                            ? $record
                            : ($record instanceof Employee ? $record->currentContract : null);

                        return $contract?->{$byRelation}?->name;
                    })
                    ->visible(function (mixed $record, Get $get) use ($toggleName, $byRelation): bool {
                        $contract = $record instanceof EmployeeContract
                            ? $record
                            : ($record instanceof Employee ? $record->currentContract : null);

                        return (bool) $get($toggleName) && filled($contract?->{$byRelation}?->name);
                    }),
            ]);
    }

    /**
     * Reusable contract milestone + attachment schema shared between EmployeeContractResource and Employee quick actions.
     *
     * @return list<Component>
     */
    public static function milestoneFormComponents(bool $includeEmployeeSelect = true, bool $includeCurrentToggle = true): array
    {
        $components = [];

        if ($includeEmployeeSelect) {
            $components[] = Section::make('Selected Employee Information')
                ->description('Details loaded directly from the employee directory.')
                ->icon('heroicon-o-user-circle')
                ->columnSpanFull()
                ->schema([
                    Grid::make(['default' => 1, 'sm' => 2, 'lg' => 5])
                        ->schema([
                            TextEntry::make('info_code')
                                ->label('Employee Code')
                                ->badge()
                                ->color('primary')
                                ->fontFamily('mono')
                                ->state(fn (Get $get): ?string => self::resolvePreviewEmployee($get('employee_id'))?->employee_code),
                            TextEntry::make('info_name')
                                ->label('Full Name')
                                ->weight('bold')
                                ->state(fn (Get $get): ?string => self::resolvePreviewEmployee($get('employee_id'))?->name),
                            TextEntry::make('info_department')
                                ->label('Department')
                                ->badge()
                                ->color('info')
                                ->placeholder('—')
                                ->state(fn (Get $get): ?string => self::resolvePreviewEmployee($get('employee_id'))?->department?->name),
                            TextEntry::make('info_designation')
                                ->label('Designation')
                                ->badge()
                                ->color('gray')
                                ->placeholder('—')
                                ->state(fn (Get $get): ?string => self::resolvePreviewEmployee($get('employee_id'))?->designation?->name),
                            TextEntry::make('info_status')
                                ->label('Status')
                                ->badge()
                                ->color('success')
                                ->state(fn (Get $get): ?string => self::resolvePreviewEmployee($get('employee_id'))?->employee_status),
                        ]),
                ])
                ->visible(fn (Get $get): bool => filled($get('employee_id')));
        }

        $headerFields = [];
        if ($includeEmployeeSelect) {
            $headerFields[] = Select::make('employee_id')
                ->label('Employee')
                ->relationship(
                    name: 'employee',
                    titleAttribute: 'name',
                    modifyQueryUsing: fn (Builder $query): Builder => $query->with(['department:id,name', 'designation:id,name'])->orderBy('name'),
                )
                ->getOptionLabelFromRecordUsing(function (Employee $record): string {
                    $dept = $record->department?->name ? " [{$record->department->name}]" : '';

                    return strtoupper($record->employee_code).' | '.$record->name.$dept;
                })
                ->searchable(['name', 'employee_code'])
                ->preload()
                ->required()
                ->live()
                ->columnSpan(['default' => 'full', 'lg' => 2]);
        }

        $headerFields[] = TextInput::make('contract_label')
            ->label('Contract / Renewal Label')
            ->placeholder('e.g. Employment Contract, Annual Renewal 2026')
            ->default('Employment Contract')
            ->required()
            ->maxLength(120);

        if ($includeCurrentToggle) {
            $headerFields[] = Toggle::make('is_current')
                ->label('Active / Current Contract')
                ->helperText('Automatically marks older contracts for this employee as historical.')
                ->default(true)
                ->inline(false);
        }

        $components[] = Section::make('Contract Record Details')
            ->icon('heroicon-o-document-text')
            ->columnSpanFull()
            ->schema([
                Grid::make(['default' => 1, 'sm' => 2, 'lg' => 4])
                    ->schema($headerFields),
            ]);

        $components[] = Grid::make(['default' => 1, 'lg' => 3])
            ->columnSpanFull()
            ->schema([
                self::milestoneCard(
                    prefix: 'printed',
                    toggleName: 'mark_printed',
                    title: 'Contract Printed',
                    description: 'When the physical contract was printed.',
                    icon: 'heroicon-o-printer',
                    byRelation: 'printedBy',
                ),
                self::milestoneCard(
                    prefix: 'signed',
                    toggleName: 'mark_signed',
                    title: 'Contract Signed',
                    description: 'When the employee signed the contract.',
                    icon: 'heroicon-o-pencil-square',
                    byRelation: 'signedBy',
                ),
                self::milestoneCard(
                    prefix: 'copy_provided',
                    toggleName: 'mark_copy_provided',
                    title: 'Copy Provided',
                    description: 'When a contract copy was handed to the employee.',
                    icon: 'heroicon-o-hand-raised',
                    byRelation: 'copyProvidedBy',
                ),
            ]);

        $components[] = Section::make('Scanned Contract & Notes')
            ->icon('heroicon-o-paper-clip')
            ->columnSpanFull()
            ->schema([
                Grid::make(['default' => 1, 'lg' => 2])
                    ->schema([
                        FileUpload::make('attachment_path')
                            ->label('Scanned Contract Copy (PDF / Image)')
                            ->disk('public')
                            ->directory('employee-contracts')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                            ->downloadable()
                            ->openable()
                            ->maxSize(10240),

                        Textarea::make('remarks')
                            ->label('Remarks / Notes')
                            ->placeholder('Optional notes regarding signing, witness, renewal terms, or copy handover...')
                            ->rows(4),
                    ]),
            ]);

        return $components;
    }

    /**
     * Save or create a contract record from an Employee quick/view modal action.
     *
     * @param  array<string, mixed>  $data
     */
    public static function saveContractForEmployee(Employee $employee, array $data): EmployeeContract
    {
        $createNew = (bool) ($data['create_new_renewal'] ?? false);
        unset($data['create_new_renewal']);

        $payload = [
            'employee_id' => $employee->employee_code,
            'contract_label' => filled($data['contract_label'] ?? null) ? (string) $data['contract_label'] : 'Employment Contract',
            'is_current' => (bool) ($data['is_current'] ?? true),
            'printed_date' => $data['printed_date'] ?? null,
            'signed_date' => $data['signed_date'] ?? null,
            'copy_provided_date' => $data['copy_provided_date'] ?? null,
            'attachment_path' => $data['attachment_path'] ?? null,
            'remarks' => $data['remarks'] ?? null,
        ];

        $existing = $employee->currentContract;

        if (! $createNew && $existing) {
            $existing->update($payload);

            return $existing;
        }

        return EmployeeContract::create($payload);
    }

    public static function makeUpdateContractAction(
        string $name = 'update_contract',
        string $label = 'Contract Status',
    ): Action {
        return Action::make($name)
            ->label($label)
            ->icon('heroicon-o-document-check')
            ->color('info')
            ->modalWidth('6xl')
            ->modalHeading(fn (Employee $record): string => "Contract Status — {$record->name} ({$record->employee_code})")
            ->modalSubmitActionLabel('Save Contract Status')
            ->visible(function (): bool {
                $user = Auth::user();

                return $user instanceof User && EmployeeContract::canManage($user);
            })
            ->fillForm(fn (Employee $record): array => [
                'create_new_renewal' => false,
                ...self::formDataFromContract($record->currentContract),
            ])
            ->schema(fn (Employee $record): array => [
                Toggle::make('create_new_renewal')
                    ->label('Start New Contract Renewal')
                    ->helperText('Turn on to archive the current contract in history and record a fresh renewal contract.')
                    ->visible(fn (): bool => $record->currentContract !== null)
                    ->live()
                    ->afterStateUpdated(function (bool $state, Set $set) use ($record): void {
                        $source = $state ? null : $record->currentContract;
                        foreach (self::formDataFromContract($source) as $key => $val) {
                            $set($key, $val);
                        }
                        if ($state) {
                            $set('contract_label', 'Contract Renewal '.now()->format('Y'));
                        }
                    }),
                ...self::milestoneFormComponents(includeEmployeeSelect: false, includeCurrentToggle: false),
            ])
            ->action(function (Employee $record, array $data): void {
                $contract = self::saveContractForEmployee($record, $data);

                Notification::make()
                    ->title('Contract Status Updated')
                    ->body("{$record->name} ({$record->employee_code}) — {$contract->stage_status}.")
                    ->success()
                    ->send();
            });
    }

    public static function makeBulkUpdateMilestonesAction(
        string $name = 'update_contract_status',
        string $label = 'Update Contract Status',
        bool $forEmployees = true,
    ): BulkAction {
        $milestones = [
            ['toggle' => 'apply_printed', 'date' => 'printed_date', 'toggleLabel' => 'Update Contract Printed', 'dateLabel' => 'Printed Date'],
            ['toggle' => 'apply_signed', 'date' => 'signed_date', 'toggleLabel' => 'Update Contract Signed', 'dateLabel' => 'Signed Date'],
            ['toggle' => 'apply_copy_provided', 'date' => 'copy_provided_date', 'toggleLabel' => 'Update Copy Provided', 'dateLabel' => 'Copy Provided Date'],
        ];

        $schema = [];
        foreach ($milestones as $m) {
            $toggleKey = $m['toggle'];
            $dateKey = $m['date'];

            $schema[] = Toggle::make($toggleKey)
                ->label($m['toggleLabel'])
                ->live()
                ->afterStateUpdated(function (bool $state, Set $set) use ($dateKey): void {
                    $set($dateKey, $state ? now()->toDateString() : null);
                });

            $picker = CleanDatePicker::make($dateKey)
                ->label($m['dateLabel'])
                ->dehydratedWhenHidden()
                ->visible(fn (Get $get): bool => (bool) $get($toggleKey));

            if ($forEmployees) {
                $picker->clearable(false)->required(fn (Get $get): bool => (bool) $get($toggleKey));
            } else {
                $picker->clearable(true)->helperText('Defaults to Today. Clear the date while toggled on to revert selected rows to Pending.');
            }

            $schema[] = $picker;
        }

        $schema[] = Textarea::make('remarks')
            ->label('Optional Remarks (applied only if entered)')
            ->rows(2);

        return BulkAction::make($name)
            ->label($label)
            ->icon('heroicon-o-document-check')
            ->color('info')
            ->modalHeading($forEmployees ? 'Bulk Update Employee Contract Status' : 'Bulk Update Contract Milestones')
            ->modalDescription($forEmployees
                ? 'Select the contract milestone(s) to record for all selected employees. Enabled milestones update the employee\'s active contract (or create one if none exists).'
                : 'Select the contract milestone(s) to update across all selected contract records.')
            ->modalSubmitActionLabel($forEmployees ? 'Apply to Selected Employees' : 'Apply to Selected Contracts')
            ->modalWidth('2xl')
            ->schema($schema)
            ->action(function (Collection $records, array $data) use ($forEmployees, $milestones): void {
                $anySelected = collect($milestones)->contains(fn (array $m): bool => (bool) ($data[$m['toggle']] ?? false));

                if (! $anySelected && blank($data['remarks'] ?? null)) {
                    Notification::make()
                        ->title('No Changes Selected')
                        ->body('Please toggle at least one milestone or enter remarks to apply.')
                        ->warning()
                        ->send();

                    return;
                }

                DB::transaction(function () use ($records, $data, $forEmployees, $milestones): void {
                    foreach ($records as $record) {
                        if ($forEmployees) {
                            /** @var Employee $record */
                            $contract = $record->currentContract ?? new EmployeeContract([
                                'employee_id' => $record->employee_code,
                                'contract_label' => 'Employment Contract',
                                'is_current' => true,
                            ]);
                        } else {
                            /** @var EmployeeContract $record */
                            $contract = $record;
                        }

                        foreach ($milestones as $m) {
                            if ($data[$m['toggle']] ?? false) {
                                $val = $data[$m['date']] ?? null;
                                $contract->{$m['date']} = filled($val) ? $val : null;
                            }
                        }

                        if (filled($data['remarks'] ?? null)) {
                            $contract->remarks = trim((string) $data['remarks']);
                        }

                        $contract->save();
                    }
                });

                Notification::make()
                    ->title('Contract Milestones Updated')
                    ->body('Updated contract milestones for '.$records->count().' record(s).')
                    ->success()
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ...self::milestoneFormComponents(includeEmployeeSelect: true, includeCurrentToggle: true),
                ActionLogSection::make(),
            ]);
    }
}
