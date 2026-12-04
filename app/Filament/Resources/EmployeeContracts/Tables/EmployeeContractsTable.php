<?php

namespace App\Filament\Resources\EmployeeContracts\Tables;

use App\Filament\Actions\CreateRecordLetterAction;
use App\Filament\Forms\Components\CleanDatePicker;
use App\Filament\Resources\EmployeeContracts\Schemas\EmployeeContractForm;
use App\Models\Department;
use App\Models\EmployeeContract;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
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
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'employee.department:id,name',
                'employee.designation:id,name',
                'printedBy:id,name',
                'signedBy:id,name',
                'copyProvidedBy:id,name',
                'creator:id,name',
            ]))
            ->columns([
                TextColumn::make('employee_id')
                    ->label('Emp. Code')
                    ->badge()
                    ->color('primary')
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        $dir = strtolower($direction) === 'asc' ? 'asc' : 'desc';
                        $castType = $query->getConnection()->getDriverName() === 'sqlite' ? 'INTEGER' : 'UNSIGNED';

                        return $query
                            ->orderByRaw("CAST(SUBSTR(employee_contracts.employee_id, 4) AS {$castType}) {$dir}")
                            ->orderBy('employee_contracts.employee_id', $dir)
                            ->orderByDesc('employee_contracts.is_current')
                            ->orderByDesc('employee_contracts.id');
                    }),

                TextColumn::make('employee.name')
                    ->label('Employee')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('employee.department.name')
                    ->label('Department')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('contract_label')
                    ->label('Contract')
                    ->description(fn (EmployeeContract $record): string => $record->is_current ? 'Current Contract' : 'Historical / Superseded')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('stage_status')
                    ->label('Contract Status')
                    ->badge()
                    ->state(fn (EmployeeContract $record): string => $record->stage_status)
                    ->color(fn (EmployeeContract $record): string => $record->stage_color),

                self::makeMilestoneColumn('printed', 'Printed', 'warning'),

                self::makeMilestoneColumn('signed', 'Signed', 'primary'),

                self::makeMilestoneColumn('copy_provided', 'Copy Provided', 'success'),

                TextColumn::make('attachment_path')
                    ->label('Scan')
                    ->state(fn (EmployeeContract $record): string => filled($record->attachment_path) ? 'View File' : '—')
                    ->badge()
                    ->color(fn (EmployeeContract $record): string => filled($record->attachment_path) ? 'info' : 'gray')
                    ->url(fn (EmployeeContract $record): ?string => filled($record->attachment_path) ? Storage::disk('public')->url($record->attachment_path) : null, shouldOpenInNewTab: true),

                TextColumn::make('remarks')
                    ->label('Remarks')
                    ->limit(25)
                    ->tooltip(fn (EmployeeContract $record): ?string => $record->remarks)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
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
            ->toolbarActions([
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

    private static function canQuickEditMilestone(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && ($user->isSuperAdmin() || Gate::forUser($user)->any([
                'Update:EmployeeContract',
                'ManageContract:Employee',
            ]));
    }

    private static function makeMilestoneColumn(string $prefix, string $label, string $activeColor): TextColumn
    {
        $byRelation = match ($prefix) {
            'printed' => 'printedBy',
            'signed' => 'signedBy',
            'copy_provided' => 'copyProvidedBy',
            default => throw new \InvalidArgumentException("Unsupported milestone prefix: {$prefix}"),
        };

        $dateColumn = "{$prefix}_date";

        return TextColumn::make($dateColumn)
            ->label($label)
            ->state(fn (EmployeeContract $record): string => $record->formatMilestoneDate($prefix) ?? 'Pending')
            ->badge()
            ->color(fn (EmployeeContract $record): string => filled($record->{$dateColumn}) ? $activeColor : 'gray')
            ->description(fn (EmployeeContract $record): ?string => $record->{$byRelation}?->name ? 'by '.$record->{$byRelation}->name : null)
            ->tooltip(fn (EmployeeContract $record): ?string => self::canQuickEditMilestone()
                ? (filled($record->{$dateColumn}) ? "Click to change or clear {$label} date" : "Click to set {$label} date")
                : null)
            ->disabledClick(fn (): bool => ! self::canQuickEditMilestone())
            ->extraAttributes(fn (): array => self::canQuickEditMilestone()
                ? ['class' => 'cursor-pointer transition hover:opacity-80']
                : [])
            ->action(
                Action::make("quickUpdate_{$prefix}")
                    ->modalHeading(fn (EmployeeContract $record): string => "{$label} Date — ".($record->employee?->name ?? $record->employee_id)." ({$record->employee_id})")
                    ->modalDescription(fn (EmployeeContract $record): string => $record->contract_label.($record->is_current ? '' : ' (Renewal History)'))
                    ->modalWidth('md')
                    ->modalSubmitActionLabel('Save Date')
                    ->visible(fn (): bool => self::canQuickEditMilestone())
                    ->fillForm(fn (EmployeeContract $record): array => [
                        $dateColumn => $record->{$dateColumn}?->format('Y-m-d') ?? now()->toDateString(),
                    ])
                    ->schema([
                        CleanDatePicker::make($dateColumn)
                            ->label("{$label} Date")
                            ->clearable(true)
                            ->helperText('Pre-filled with Today. Choose any date or clear to revert to Pending.'),
                    ])
                    ->extraModalActions([
                        Action::make("clear_{$prefix}")
                            ->label('Clear to Pending')
                            ->icon('heroicon-o-x-mark')
                            ->color('gray')
                            ->visible(fn (EmployeeContract $record): bool => filled($record->{$dateColumn}))
                            ->action(function (EmployeeContract $record) use ($dateColumn, $label): void {
                                if (! self::canQuickEditMilestone()) {
                                    return;
                                }

                                $record->update([$dateColumn => null]);

                                Notification::make()
                                    ->title("{$label} Reverted")
                                    ->body("{$record->employee_id} — {$label} set back to Pending.")
                                    ->info()
                                    ->send();
                            })
                            ->cancelParentActions(),
                    ])
                    ->action(function (EmployeeContract $record, array $data) use ($dateColumn, $label, $prefix): void {
                        if (! self::canQuickEditMilestone()) {
                            return;
                        }

                        $value = $data[$dateColumn] ?? null;
                        $record->update([
                            $dateColumn => filled($value) ? $value : null,
                        ]);

                        Notification::make()
                            ->title(filled($value) ? "{$label} Date Updated" : "{$label} Reverted")
                            ->body(filled($value)
                                ? "{$record->employee_id} — {$label} set to ".$record->formatMilestoneDate($prefix).'.'
                                : "{$record->employee_id} — {$label} set back to Pending.")
                            ->success()
                            ->send();
                    })
            )
            ->sortable();
    }
}
