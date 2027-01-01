<?php

namespace App\Filament\Resources\IdCardPrintReports\Pages;

use App\Filament\Components\IdCardValidityFields;
use App\Filament\Pages\GenerateIdCards;
use App\Filament\Pages\ManageIdCardPrintSettings;
use App\Filament\Resources\IdCardPrintReports\IdCardPrintReportResource;
use App\Models\ActionLog;
use App\Models\Employee;
use App\Models\IdCardPrintReport;
use App\Models\IdCardPrintReportItem;
use App\Models\IdCardReprintQueueItem;
use App\Services\IdCardBatchExceptionService;
use App\Services\IdCardPrintProcessingService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewIdCardPrintReport extends ViewRecord implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = IdCardPrintReportResource::class;

    protected string $view = 'filament.resources.id-card-print-reports.pages.view-id-card-print-report';

    public string $activeDepartment = 'ALL';

    public string $activeStatus = 'ALL';

    public string $exceptionFilter = 'ALL';

    /**
     * @var list<int>|null
     */
    private ?array $memoOutdatedIds = null;

    /**
     * @var list<int>|null
     */
    private ?array $memoSeparatedIds = null;

    /**
     * @var array<string, int>|null
     */
    private ?array $memoStatusCounts = null;

    /**
     * @var array<string, int>|null
     */
    private ?array $memoDepartmentCounts = null;

    private ?int $memoResolvablePendingCount = null;

    public function setActiveDepartment(string $dept): void
    {
        $this->activeDepartment = $dept;
        $this->resetTable();
    }

    public function setActiveStatus(string $status): void
    {
        $this->activeStatus = $status;
        $this->memoDepartmentCounts = null;
        $this->resetTable();
    }

    public function toggleStatusFilter(string $status): void
    {
        $next = ($status === 'ALL' || $this->activeStatus === $status) ? 'ALL' : $status;
        $this->setActiveStatus($next);
    }

    public function clearQuickFilters(): void
    {
        $this->activeDepartment = 'ALL';
        $this->activeStatus = 'ALL';
        $this->exceptionFilter = 'ALL';
        $this->memoDepartmentCounts = null;
        $this->resetTable();
    }

    public function setExceptionFilter(string $filter): void
    {
        $this->exceptionFilter = $filter;
        $this->resetTable();
    }

    public function resetDetectionMemo(): void
    {
        $this->memoOutdatedIds = null;
        $this->memoSeparatedIds = null;
        $this->memoStatusCounts = null;
        $this->memoDepartmentCounts = null;
        $this->memoResolvablePendingCount = null;
    }

    public function getResolvablePendingCountProperty(): int
    {
        if ($this->memoResolvablePendingCount !== null) {
            return $this->memoResolvablePendingCount;
        }

        if ($this->pendingCount === 0) {
            return $this->memoResolvablePendingCount = 0;
        }

        return $this->memoResolvablePendingCount = $this->resolvablePendingItemsQuery()->count();
    }

    /**
     * @return array<string, int>
     */
    public function getStatusCountsProperty(): array
    {
        if ($this->memoStatusCounts !== null) {
            return $this->memoStatusCounts;
        }

        $rows = IdCardPrintReportItem::query()
            ->where('id_card_print_report_id', $this->record->id)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->get();

        $counts = [
            'ALL' => 0,
            IdCardPrintReportItem::STATUS_PENDING => 0,
            IdCardPrintReportItem::STATUS_SENT_FOR_PRINT => 0,
            IdCardPrintReportItem::STATUS_PRINTED => 0,
            IdCardPrintReportItem::STATUS_IN_OFFICE => 0,
            IdCardPrintReportItem::STATUS_RELEASED => 0,
            IdCardPrintReportItem::STATUS_ON_HOLD => 0,
            IdCardPrintReportItem::STATUS_DAMAGED => 0,
            IdCardPrintReportItem::STATUS_REPRINT_QUEUED => 0,
            IdCardPrintReportItem::STATUS_VOID => 0,
        ];

        foreach ($rows as $row) {
            $normalized = IdCardPrintReportItem::normalizeStatus($row->status);
            $cnt = (int) $row->aggregate;
            $counts['ALL'] += $cnt;
            $counts[$normalized] = ($counts[$normalized] ?? 0) + $cnt;
        }

        return $this->memoStatusCounts = $counts;
    }

    /**
     * @return array<string, int>
     */
    public function getDepartmentCountsProperty(): array
    {
        if ($this->memoDepartmentCounts !== null) {
            return $this->memoDepartmentCounts;
        }

        $query = IdCardPrintReportItem::query()
            ->where('id_card_print_report_id', $this->record->id);

        if ($this->activeStatus !== 'ALL') {
            $query->where('status', $this->activeStatus);
        }

        $rows = $query
            ->selectRaw("COALESCE(NULLIF(department, ''), '') as dept_name, COUNT(*) as aggregate")
            ->groupBy('dept_name')
            ->get();

        $counts = ['ALL' => 0];
        foreach ($rows as $row) {
            $cnt = (int) $row->aggregate;
            $counts['ALL'] += $cnt;
            if ($row->dept_name !== '') {
                $counts[(string) $row->dept_name] = $cnt;
            }
        }

        return $this->memoDepartmentCounts = $counts;
    }

    public function getDepartmentsProperty(): array
    {
        $depts = IdCardPrintReportItem::where('id_card_print_report_id', $this->record->id)
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->orderBy('department')
            ->pluck('department')
            ->toArray();

        return array_merge(['ALL'], $depts);
    }

    public function getDepartmentCount(string $dept): int
    {
        return $this->departmentCounts[$dept] ?? 0;
    }

    public function getTotalCountProperty(): int
    {
        return $this->statusCounts['ALL'] ?? 0;
    }

    public function getPendingCountProperty(): int
    {
        return $this->statusCounts[IdCardPrintReportItem::STATUS_PENDING] ?? 0;
    }

    public function getSentForPrintCountProperty(): int
    {
        return $this->statusCounts[IdCardPrintReportItem::STATUS_SENT_FOR_PRINT] ?? 0;
    }

    public function getPrintedCountProperty(): int
    {
        return $this->statusCounts[IdCardPrintReportItem::STATUS_PRINTED] ?? 0;
    }

    public function getInOfficeCountProperty(): int
    {
        return $this->statusCounts[IdCardPrintReportItem::STATUS_IN_OFFICE] ?? 0;
    }

    public function getReleasedCountProperty(): int
    {
        return $this->statusCounts[IdCardPrintReportItem::STATUS_RELEASED] ?? 0;
    }

    public function getOnHoldCountProperty(): int
    {
        return $this->statusCounts[IdCardPrintReportItem::STATUS_ON_HOLD] ?? 0;
    }

    public function getDamagedCountProperty(): int
    {
        return $this->statusCounts[IdCardPrintReportItem::STATUS_DAMAGED] ?? 0;
    }

    public function getReprintQueuedCountProperty(): int
    {
        return $this->statusCounts[IdCardPrintReportItem::STATUS_REPRINT_QUEUED] ?? 0;
    }

    public function getVoidCountProperty(): int
    {
        return $this->statusCounts[IdCardPrintReportItem::STATUS_VOID] ?? 0;
    }

    /**
     * @return list<int>
     */
    public function getOutdatedItemIdsProperty(): array
    {
        if ($this->memoOutdatedIds === null) {
            $this->memoOutdatedIds = app(IdCardBatchExceptionService::class)->outdatedItemIdsForReport($this->record);
        }

        return $this->memoOutdatedIds;
    }

    public function getOutdatedCountProperty(): int
    {
        return count($this->outdatedItemIds);
    }

    /**
     * @return list<int>
     */
    public function getSeparatedItemIdsProperty(): array
    {
        if ($this->memoSeparatedIds === null) {
            $this->memoSeparatedIds = app(IdCardBatchExceptionService::class)->separatedItemIdsForReport($this->record);
        }

        return $this->memoSeparatedIds;
    }

    public function getSeparatedCountProperty(): int
    {
        return count($this->separatedItemIds);
    }

    public function getQueuedReprintCountProperty(): int
    {
        return IdCardReprintQueueItem::query()->queued()->count();
    }

    public function openItemTableAction(string $actionName, int $itemId): void
    {
        $exists = IdCardPrintReportItem::query()
            ->where('id', $itemId)
            ->where('id_card_print_report_id', $this->record->id)
            ->exists();

        if (! $exists) {
            return;
        }

        $this->replaceMountedAction($actionName, [], [
            'table' => true,
            'recordKey' => (string) $itemId,
        ]);
    }

    public function quickAdvanceItemStatus(int $itemId): void
    {
        $record = IdCardPrintReportItem::query()
            ->with('employee:employee_code,employee_status')
            ->where('id', $itemId)
            ->where('id_card_print_report_id', $this->record->id)
            ->first();

        if (! $record) {
            return;
        }

        $normalized = IdCardPrintReportItem::normalizeStatus($record->status);
        $nextStep = collect(IdCardPrintReportItem::workflowSteps())
            ->first(fn (array $step): bool => $step['from'] === $normalized);

        if (! $nextStep) {
            return;
        }

        if ($nextStep['action'] === 'markReleased'
            && in_array($record->employee?->employee_status, IdCardPrintReportItem::TERMINATED_OR_LEFT_STATUSES, true)) {
            $this->openItemTableAction('markReleased', $itemId);

            return;
        }

        $record->update([
            'status' => $nextStep['target'],
            'status_updated_at' => now(),
        ]);

        Notification::make()
            ->title($nextStep['title'])
            ->body("{$record->employee_name} ({$record->employee_code}) {$nextStep['verb']}.")
            ->success()
            ->send();

        $this->resetDetectionMemo();
        $this->resetTable();
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordAction('viewItem')
            ->query(function (): Builder {
                $query = IdCardPrintReportItem::query()
                    ->with([
                        'employee:employee_code,name,department_id,designation_id,employee_status',
                        'employee.department:id,name',
                        'employee.designation:id,name',
                        'employee.idPhoto:id,employee_code,photo_path,photo_uploaded_at',
                        'employee.idVerification:id,employee_code,verify_token,is_revoked',
                    ])
                    ->where('id_card_print_report_id', $this->record->id);

                if ($this->activeDepartment !== 'ALL') {
                    $query->where('department', $this->activeDepartment);
                }

                if ($this->activeStatus !== 'ALL') {
                    $query->where('status', $this->activeStatus);
                }

                if ($this->exceptionFilter === 'outdated') {
                    $ids = $this->outdatedItemIds;
                    $query->whereIn('id', $ids !== [] ? $ids : [-1]);
                } elseif ($this->exceptionFilter === 'separated') {
                    $ids = $this->separatedItemIds;
                    $query->whereIn('id', $ids !== [] ? $ids : [-1]);
                }

                return $query
                    ->orderBy('department')
                    ->orderBy('designation')
                    ->orderByNumericCode();
            })
            ->columns([
                TextColumn::make('#')
                    ->rowIndex(),

                TextColumn::make('employee_code')
                    ->label('Code')
                    ->copyable()
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderByNumericCode($direction))
                    ->weight('bold'),

                TextColumn::make('employee_name')
                    ->label('Employee')
                    ->searchable(['employee_name', 'employee_code', 'department', 'designation'])
                    ->sortable()
                    ->weight('medium')
                    ->wrap()
                    ->description(function (IdCardPrintReportItem $record): ?HtmlString {
                        $metaParts = array_filter([
                            filled($record->department) ? trim((string) $record->department) : null,
                            filled($record->designation) ? trim((string) $record->designation) : null,
                        ]);
                        $metaLine = $metaParts !== [] ? e(implode(' • ', $metaParts)) : '-';

                        $diffLine = null;
                        if (! IdCardPrintReportItem::isExceptionStatus($record->status)
                            && $record->employee instanceof Employee
                            && ! in_array($record->employee->employee_status, IdCardPrintReportItem::TERMINATED_OR_LEFT_STATUSES, true)) {
                            $diff = app(IdCardBatchExceptionService::class)->describeDirectoryDiff($record, $record->employee);
                            if ($diff) {
                                $diffLine = '<span class="block text-[11px] font-medium text-amber-600 dark:text-amber-400">Live DB: '.e($diff).'</span>';
                            }
                        }

                        $html = '<span class="block text-xs text-gray-500 dark:text-gray-400">'.$metaLine.'</span>'.($diffLine ?? '');

                        return new HtmlString($html);
                    }),

                TextColumn::make('department')
                    ->label('Department')
                    ->badge()
                    ->color('gray')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('designation')
                    ->label('Designation')
                    ->placeholder('-')
                    ->wrap()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('issued_date')
                    ->label('Issued')
                    ->state(fn (IdCardPrintReportItem $record): ?string => $record->getEffectiveIssuedDate($this->record)?->format('d M Y'))
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('expiry_date')
                    ->label('Expiry')
                    ->state(fn (IdCardPrintReportItem $record): ?string => $record->getEffectiveExpiryDate($this->record)?->format('d M Y'))
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('employee.employee_status')
                    ->label('Employee Status')
                    ->badge()
                    ->placeholder('Not Found')
                    ->color(fn (?string $state): string => match ($state) {
                        'Active' => 'success',
                        'Resigning This Month', 'Resigning this month', 'Suspended' => 'warning',
                        'Resigned', 'Terminated' => 'danger',
                        default => 'gray',
                    })
                    ->description(function (IdCardPrintReportItem $record): ?string {
                        $empStatus = $record->employee?->employee_status;
                        if (! in_array($empStatus, IdCardPrintReportItem::TERMINATED_OR_LEFT_STATUSES, true)) {
                            return null;
                        }

                        if (in_array(IdCardPrintReportItem::normalizeStatus($record->status), [
                            IdCardPrintReportItem::STATUS_VOID,
                            IdCardPrintReportItem::STATUS_DAMAGED,
                            IdCardPrintReportItem::STATUS_RELEASED,
                        ], true)) {
                            return null;
                        }

                        return 'Left job — mark Void / discard card';
                    })
                    ->sortable(),

                TextColumn::make('status')
                    ->label('ID Card Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => IdCardPrintReportItem::statusLabel($state))
                    ->color(fn (?string $state): string => IdCardPrintReportItem::statusColor($state))
                    ->sortable(),

                TextColumn::make('notes')
                    ->label('Notes / Receiver')
                    ->placeholder('-')
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('status_updated_at')
                    ->label('Last Status Change')
                    ->dateTime('d M, h:i A')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(IdCardPrintReportItem::statusOptions()),
                SelectFilter::make('employee_status')
                    ->label('Employee Status')
                    ->options([
                        'Active' => 'Active',
                        'Resigning This Month' => 'Resigning This Month',
                        'Resigned' => 'Resigned',
                        'Terminated' => 'Terminated',
                        'Suspended' => 'Suspended',
                        'Inactive' => 'Inactive',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            filled($data['value'] ?? null),
                            fn (Builder $q): Builder => $q->whereHas('employee', fn (Builder $emp): Builder => $emp->where('employee_status', $data['value']))
                        );
                    }),
            ])
            ->headerActions([
                Action::make('addEmployee')
                    ->label('Add Employee')
                    ->icon('heroicon-m-user-plus')
                    ->color('primary')
                    ->modalHeading('Add Employee to Batch')
                    ->schema([
                        Select::make('employee_code')
                            ->label('Select Existing Employee')
                            ->options(fn () => Employee::with(['department', 'designation'])
                                ->orderBy('employee_code')
                                ->get()
                                ->mapWithKeys(fn ($e) => [
                                    $e->employee_code => strtoupper($e->employee_code).' — '.$e->name.' ('.($e->department?->name ?? 'No Dept').')',
                                ]))
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set) {
                                if (! $state) {
                                    return;
                                }
                                $emp = Employee::with(['department', 'designation'])->where('employee_code', $state)->first();
                                if ($emp) {
                                    $name = $emp->name ?: trim(($emp->first_name ?? '').' '.($emp->last_name ?? ''));
                                    $set('employee_name', $name);
                                    $set('department', $emp->department?->name ?? '');
                                    $set('designation', $emp->designation?->name ?? '');
                                }
                            })
                            ->required(),

                        Grid::make(3)->schema([
                            TextInput::make('employee_name')
                                ->label('Name')
                                ->required(),

                            TextInput::make('department')
                                ->label('Department'),

                            TextInput::make('designation')
                                ->label('Designation'),
                        ]),

                        $this->makeIssuedAndExpiryGrid(forAdd: true),

                        Select::make('status')
                            ->label('Card Status')
                            ->options(IdCardPrintReportItem::statusOptions())
                            ->default('pending')
                            ->required(),

                        TextInput::make('notes')
                            ->label('Notes / Receiver')
                            ->placeholder('Optional notes...'),
                    ])
                    ->action(function (array $data) {
                        $issuedDate = $data['issued_date'] ?? null;
                        $expiryDate = $data['expiry_date'] ?? IdCardPrintReport::computeExpiryDate($issuedDate)?->toDateString();

                        IdCardPrintReportItem::create([
                            'id_card_print_report_id' => $this->record->id,
                            'employee_code' => $data['employee_code'],
                            'employee_name' => $data['employee_name'],
                            'department' => $data['department'] ?? null,
                            'designation' => $data['designation'] ?? null,
                            'issued_date' => $issuedDate,
                            'expiry_date' => $expiryDate,
                            'status' => $data['status'] ?? 'pending',
                            'notes' => $data['notes'] ?? null,
                            'status_updated_at' => now(),
                        ]);

                        $this->record->increment('total_records');

                        Notification::make()
                            ->title('Employee Added')
                            ->body("Added {$data['employee_name']} to batch.")
                            ->success()
                            ->send();

                        $this->resetDetectionMemo();
                        $this->resetTable();
                    }),

                Action::make('printDepartmentSheet')
                    ->label(fn () => $this->activeDepartment === 'ALL' ? 'Print Sheet (All)' : 'Print '.$this->activeDepartment.' Sheet')
                    ->icon('heroicon-m-printer')
                    ->color('success')
                    ->url(fn () => route('id-card-print-reports.print', [
                        'report' => $this->record->id,
                        'department' => $this->activeDepartment !== 'ALL' ? $this->activeDepartment : null,
                    ]))
                    ->openUrlInNewTab(),
            ])
            ->emptyStateHeading(fn (): string => ($this->activeStatus !== 'ALL' || $this->activeDepartment !== 'ALL' || $this->exceptionFilter !== 'ALL')
                ? 'No ID card records match the active filters'
                : 'No ID card records in this batch')
            ->emptyStateActions([
                Action::make('clearQuickFiltersEmpty')
                    ->label('Clear Filters')
                    ->icon('heroicon-m-x-mark')
                    ->color('gray')
                    ->visible(fn (): bool => $this->activeStatus !== 'ALL' || $this->activeDepartment !== 'ALL' || $this->exceptionFilter !== 'ALL')
                    ->action(fn () => $this->clearQuickFilters()),
            ])
            ->actions([
                Action::make('viewItem')
                    ->label('View')
                    ->icon('heroicon-m-eye')
                    ->color('gray')
                    ->iconButton()
                    ->tooltip('View full card details')
                    ->slideOver()
                    ->modalWidth('4xl')
                    ->modalHeading(fn (IdCardPrintReportItem $record): string => "ID Card Details — {$record->employee_name} ({$record->employee_code})")
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalContent(function (IdCardPrintReportItem $record): View {
                        $record->refresh();
                        $record->load([
                            'employee:employee_code,name,department_id,designation_id,employee_status',
                            'employee.department:id,name',
                            'employee.designation:id,name',
                            'employee.idPhoto:id,employee_code,photo_path,photo_uploaded_at',
                            'employee.idVerification:id,employee_code,verify_token,is_revoked',
                        ]);

                        $employee = $record->employee;
                        $directoryDiff = $employee instanceof Employee
                            ? app(IdCardBatchExceptionService::class)->describeDirectoryDiff($record, $employee)
                            : null;
                        $isLeftOrTerminated = $employee instanceof Employee
                            && in_array($employee->employee_status, IdCardPrintReportItem::TERMINATED_OR_LEFT_STATUSES, true);

                        $timeline = $this->buildItemTimeline($record);

                        return view('filament.resources.id-card-print-reports.components.item-view-modal', [
                            'record' => $record,
                            'report' => $this->record,
                            'directoryDiff' => $directoryDiff,
                            'isLeftOrTerminated' => $isLeftOrTerminated,
                            'recentLogs' => array_slice($timeline, 0, 8),
                            'totalLogsCount' => count($timeline),
                        ]);
                    }),

                ...$this->makeProgressiveStatusActions(),

                Action::make('updateStatus')
                    ->label('Status')
                    ->icon('heroicon-m-arrow-path')
                    ->color('primary')
                    ->modalHeading(fn ($record) => "Update Card Status: {$record->employee_name} ({$record->employee_code})")
                    ->schema([
                        Select::make('status')
                            ->label('New Status')
                            ->options(IdCardPrintReportItem::statusOptions(withDescriptions: true))
                            ->default(fn ($record) => $record->status)
                            ->required(),

                        TextInput::make('notes')
                            ->label('Notes / Handover Details')
                            ->placeholder('e.g. Handed to John, ID verified...')
                            ->default(fn ($record) => $record->notes),
                    ])
                    ->action(function (IdCardPrintReportItem $record, array $data) {
                        $record->update([
                            'status' => $data['status'],
                            'notes' => $data['notes'] ?? $record->notes,
                            'status_updated_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Card Status Updated')
                            ->body("Status updated to '".IdCardPrintReportItem::statusLabel($data['status'])."'.")
                            ->success()
                            ->send();

                        $this->resetDetectionMemo();
                        $this->resetTable();
                    }),

                ActionGroup::make([
                    Action::make('markDamaged')
                        ->label('Mark Damaged (Hold Reprint)')
                        ->icon('heroicon-m-exclamation-triangle')
                        ->color('danger')
                        ->modalHeading(fn (IdCardPrintReportItem $record): string => "Report Damaged Card — {$record->employee_name} ({$record->employee_code})")
                        ->modalDescription('Marks this printed card as Damaged in the current batch and optionally queues a replacement with fresh Directory info for the next print batch.')
                        ->visible(fn (IdCardPrintReportItem $record): bool => IdCardPrintReportItem::normalizeStatus($record->status) !== IdCardPrintReportItem::STATUS_VOID)
                        ->schema($this->damageFormSchema())
                        ->action(function (IdCardPrintReportItem $record, array $data): void {
                            $hold = (bool) ($data['hold_for_next_batch'] ?? true);
                            app(IdCardBatchExceptionService::class)->markDamaged(
                                item: $record,
                                defect: $data['defect'] ?? null,
                                customNotes: $data['custom_notes'] ?? null,
                                holdForNextBatch: $hold,
                                actorId: Auth::id(),
                            );

                            Notification::make()
                                ->title('Card Marked as Damaged')
                                ->body($hold
                                    ? "{$record->employee_name} marked Damaged and held in Next Batch Reprint Queue."
                                    : "{$record->employee_name} marked Damaged.")
                                ->warning()
                                ->send();

                            $this->resetDetectionMemo();
                            $this->resetTable();
                        }),

                    Action::make('queueReprint')
                        ->label('Reprint Queued (Promoted / Updated)')
                        ->icon('heroicon-m-arrow-path-rounded-square')
                        ->color('info')
                        ->modalHeading(fn (IdCardPrintReportItem $record): string => "Queue Reprint (Updated Info) — {$record->employee_name} ({$record->employee_code})")
                        ->modalDescription('Records that the old card is not damaged, just outdated (e.g. Promoted or Department changed), and queues a replacement using live Directory data for the next batch.')
                        ->visible(fn (IdCardPrintReportItem $record): bool => IdCardPrintReportItem::normalizeStatus($record->status) !== IdCardPrintReportItem::STATUS_VOID)
                        ->schema(fn (IdCardPrintReportItem $record): array => $this->reprintFormSchema($record))
                        ->action(function (IdCardPrintReportItem $record, array $data): void {
                            $hold = (bool) ($data['hold_for_next_batch'] ?? true);
                            app(IdCardBatchExceptionService::class)->markReprintQueued(
                                item: $record,
                                reasonType: (string) ($data['reason_type'] ?? IdCardReprintQueueItem::REASON_PROMOTED),
                                customNotes: $data['custom_notes'] ?? null,
                                holdForNextBatch: $hold,
                                actorId: Auth::id(),
                            );

                            Notification::make()
                                ->title('Reprint Queued for Next Batch')
                                ->body("{$record->employee_name} queued for the next batch with updated Employee Directory details.")
                                ->success()
                                ->send();

                            $this->resetDetectionMemo();
                            $this->resetTable();
                        }),

                    Action::make('markVoid')
                        ->label('Void / Left Job (No Reprint)')
                        ->icon('heroicon-m-no-symbol')
                        ->color('gray')
                        ->modalHeading(fn (IdCardPrintReportItem $record): string => "Void / Cancel Card — {$record->employee_name} ({$record->employee_code})")
                        ->modalDescription('Marks this card Void (Resigned / Terminated / No Longer Needed) so IT knows to discard the physical card without reprinting. Any queued reprint for this employee is also cancelled.')
                        ->visible(fn (IdCardPrintReportItem $record): bool => IdCardPrintReportItem::normalizeStatus($record->status) !== IdCardPrintReportItem::STATUS_VOID)
                        ->schema($this->voidFormSchema())
                        ->action(function (IdCardPrintReportItem $record, array $data): void {
                            app(IdCardBatchExceptionService::class)->markVoid(
                                item: $record,
                                reason: $data['reason'] ?? null,
                                actorId: Auth::id(),
                            );

                            Notification::make()
                                ->title('Card Marked Void')
                                ->body("{$record->employee_name} marked Void / Left Job and excluded from reprints & pickup.")
                                ->info()
                                ->send();

                            $this->resetDetectionMemo();
                            $this->resetTable();
                        }),

                    Action::make('editItem')
                        ->label('Edit')
                        ->icon('heroicon-m-pencil-square')
                        ->color('gray')
                        ->schema([
                            TextInput::make('employee_name')->label('Name')->required(),
                            TextInput::make('department')->label('Department'),
                            TextInput::make('designation')->label('Designation'),
                            $this->makeIssuedAndExpiryGrid(forAdd: false),
                            Select::make('status')
                                ->label('Status')
                                ->options(IdCardPrintReportItem::statusOptions())
                                ->required(),
                            TextInput::make('notes')->label('Notes'),
                        ])
                        ->fillForm(function (IdCardPrintReportItem $record): array {
                            $issuedYmd = $record->getEffectiveIssuedDate($this->record)?->toDateString();
                            $expiryYmd = $record->getEffectiveExpiryDate($this->record)?->toDateString();

                            return [
                                'employee_name' => $record->employee_name,
                                'department' => $record->department,
                                'designation' => $record->designation,
                                'issued_date' => $issuedYmd,
                                'tenure' => IdCardPrintReport::inferTenureFromDates($issuedYmd, $expiryYmd),
                                'expiry_date' => $expiryYmd,
                                'status' => $record->status,
                                'notes' => $record->notes,
                            ];
                        })
                        ->action(function (IdCardPrintReportItem $record, array $data) {
                            $issuedDate = $data['issued_date'] ?? null;
                            $expiryDate = $data['expiry_date'] ?? IdCardPrintReport::computeExpiryDate($issuedDate)?->toDateString();

                            $record->update([
                                'employee_name' => $data['employee_name'],
                                'department' => $data['department'],
                                'designation' => $data['designation'],
                                'issued_date' => $issuedDate,
                                'expiry_date' => $expiryDate,
                                'status' => $data['status'],
                                'notes' => $data['notes'],
                                'status_updated_at' => now(),
                            ]);

                            Notification::make()
                                ->title('Item Updated')
                                ->success()
                                ->send();

                            $this->resetDetectionMemo();
                            $this->resetTable();
                        }),

                    Action::make('logs')
                        ->label('Action Logs')
                        ->icon('heroicon-m-clock')
                        ->color('gray')
                        ->slideOver()
                        ->modalWidth('2xl')
                        ->modalHeading(fn (IdCardPrintReportItem $record): string => "Action Logs — {$record->employee_code} ({$record->employee_name})")
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Close')
                        ->modalContent(fn (IdCardPrintReportItem $record): View => view(
                            'filament.resources.id-card-print-reports.components.item-action-logs-modal',
                            [
                                'entries' => $this->buildItemTimeline($record),
                                'showItemColumn' => false,
                            ]
                        )),

                    Action::make('deleteItem')
                        ->label('Remove')
                        ->icon('heroicon-m-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(function (IdCardPrintReportItem $record) {
                            $record->delete();
                            $this->record->decrement('total_records');

                            Notification::make()
                                ->title('Item Removed')
                                ->success()
                                ->send();

                            $this->resetDetectionMemo();
                            $this->resetTable();
                        }),
                ])
                    ->tooltip('More actions'),
            ])
            ->bulkActions([
                BulkAction::make('markAsPrintedBulk')
                    ->label('Mark as Printed')
                    ->icon('heroicon-m-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Mark Selected Cards as Printed')
                    ->modalDescription('Mark all selected employee ID cards as Printed (received in office)?')
                    ->action(function (Collection $records) {
                        $records->each->update([
                            'status' => 'printed',
                            'status_updated_at' => now(),
                        ]);
                        Notification::make()
                            ->title('Marked as Printed')
                            ->body("{$records->count()} cards set to Printed.")
                            ->success()
                            ->send();
                        $this->resetDetectionMemo();
                        $this->resetTable();
                    }),

                BulkAction::make('bulkSentForPrint')
                    ->label('Set Status: Sent for Print')
                    ->icon('heroicon-m-arrow-up-tray')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->action(function (Collection $records) {
                        $records->each->update([
                            'status' => 'sent for print',
                            'status_updated_at' => now(),
                        ]);
                        Notification::make()
                            ->title('Updated to Sent for Print')
                            ->body("{$records->count()} cards set to Sent for Print.")
                            ->success()
                            ->send();
                        $this->resetDetectionMemo();
                        $this->resetTable();
                    }),

                BulkAction::make('bulkInOffice')
                    ->label('Set Status: In Office')
                    ->icon('heroicon-m-building-office-2')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (Collection $records) {
                        $records->each->update([
                            'status' => 'in office',
                            'status_updated_at' => now(),
                        ]);
                        Notification::make()
                            ->title('Updated to In Office')
                            ->body("{$records->count()} cards set to In Office.")
                            ->success()
                            ->send();
                        $this->resetDetectionMemo();
                        $this->resetTable();
                    }),

                BulkAction::make('bulkReleased')
                    ->label('Set Status: Released')
                    ->icon('heroicon-m-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Collection $records) {
                        $records->each->update([
                            'status' => 'released',
                            'status_updated_at' => now(),
                        ]);
                        Notification::make()
                            ->title('Updated to Released')
                            ->body("{$records->count()} cards set to Released.")
                            ->success()
                            ->send();
                        $this->resetDetectionMemo();
                        $this->resetTable();
                    }),

                BulkAction::make('bulkOnHold')
                    ->label('Set Status: On Hold')
                    ->icon('heroicon-m-pause-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (Collection $records) {
                        $records->each->update([
                            'status' => 'on hold',
                            'status_updated_at' => now(),
                        ]);
                        Notification::make()
                            ->title('Updated to On Hold')
                            ->body("{$records->count()} cards set to On Hold.")
                            ->warning()
                            ->send();
                        $this->resetDetectionMemo();
                        $this->resetTable();
                    }),

                BulkAction::make('bulkMarkDamaged')
                    ->label('Mark Damaged (Next Batch)')
                    ->icon('heroicon-m-exclamation-triangle')
                    ->color('danger')
                    ->modalHeading('Mark Selected Cards as Damaged')
                    ->modalDescription('Selected cards will be recorded as Damaged in this batch and queued for reprinting in the next batch.')
                    ->schema($this->damageFormSchema())
                    ->action(function (Collection $records, array $data): void {
                        $service = app(IdCardBatchExceptionService::class);
                        $hold = (bool) ($data['hold_for_next_batch'] ?? true);
                        $count = 0;

                        foreach ($records as $record) {
                            if (IdCardPrintReportItem::normalizeStatus($record->status) === IdCardPrintReportItem::STATUS_VOID) {
                                continue;
                            }
                            $service->markDamaged(
                                item: $record,
                                defect: $data['defect'] ?? null,
                                customNotes: $data['custom_notes'] ?? null,
                                holdForNextBatch: $hold,
                                actorId: Auth::id(),
                            );
                            $count++;
                        }

                        Notification::make()
                            ->title('Cards Marked Damaged')
                            ->body($hold
                                ? "Marked {$count} card(s) Damaged and added them to the Next Batch Reprint Queue."
                                : "Marked {$count} card(s) Damaged.")
                            ->warning()
                            ->send();

                        $this->resetDetectionMemo();
                        $this->resetTable();
                    }),

                BulkAction::make('bulkQueueReprint')
                    ->label('Reprint Queued (Promoted / Updated)')
                    ->icon('heroicon-m-arrow-path-rounded-square')
                    ->color('info')
                    ->modalHeading('Queue Selected Cards for Next Batch Reprint')
                    ->modalDescription('Records old cards as outdated (not damaged) and holds updated replacements for the next batch.')
                    ->schema($this->reprintFormSchema())
                    ->action(function (Collection $records, array $data): void {
                        $service = app(IdCardBatchExceptionService::class);
                        $hold = (bool) ($data['hold_for_next_batch'] ?? true);
                        $reasonType = (string) ($data['reason_type'] ?? IdCardReprintQueueItem::REASON_PROMOTED);
                        $count = 0;

                        foreach ($records as $record) {
                            if (IdCardPrintReportItem::normalizeStatus($record->status) === IdCardPrintReportItem::STATUS_VOID) {
                                continue;
                            }
                            $service->markReprintQueued(
                                item: $record,
                                reasonType: $reasonType,
                                customNotes: $data['custom_notes'] ?? null,
                                holdForNextBatch: $hold,
                                actorId: Auth::id(),
                            );
                            $count++;
                        }

                        Notification::make()
                            ->title('Reprints Queued for Next Batch')
                            ->body("Queued {$count} employee(s) for reprint with updated Employee Directory details.")
                            ->success()
                            ->send();

                        $this->resetDetectionMemo();
                        $this->resetTable();
                    }),

                BulkAction::make('bulkMarkVoid')
                    ->label('Void / Left Job (No Reprint)')
                    ->icon('heroicon-m-no-symbol')
                    ->color('gray')
                    ->modalHeading('Void Selected Cards (Left Job / Terminated)')
                    ->modalDescription('Marks selected cards Void so IT knows to discard them without reprinting, and cancels any queued reprint.')
                    ->schema($this->voidFormSchema())
                    ->action(function (Collection $records, array $data): void {
                        $service = app(IdCardBatchExceptionService::class);
                        foreach ($records as $record) {
                            $service->markVoid(
                                item: $record,
                                reason: $data['reason'] ?? null,
                                actorId: Auth::id(),
                            );
                        }

                        Notification::make()
                            ->title('Cards Marked Void')
                            ->body("Marked {$records->count()} card(s) Void / Left Job.")
                            ->info()
                            ->send();

                        $this->resetDetectionMemo();
                        $this->resetTable();
                    }),

                BulkAction::make('generateSelectedIdCardsZip')
                    ->label('Generate ID Cards (ZIP)')
                    ->icon('heroicon-m-archive-box-arrow-down')
                    ->color('primary')
                    ->visible(fn (): bool => GenerateIdCards::canAccess())
                    ->action(function (Collection $records): void {
                        $ids = $records->pluck('id')->filter()->values()->all();

                        $this->redirect(GenerateIdCards::getUrl([
                            'report_id' => $this->record->id,
                            'item_ids' => implode(',', $ids),
                        ]));
                    }),

                DeleteBulkAction::make()
                    ->after(function () {
                        $this->record->update([
                            'total_records' => $this->record->items()->count(),
                        ]);
                        $this->resetDetectionMemo();
                    }),
            ]);
    }

    public function downloadFilteredCsv(): StreamedResponse
    {
        $query = $this->getFilteredTableQuery() ?? IdCardPrintReportItem::query()
            ->where('id_card_print_report_id', $this->record->id);

        return app(IdCardPrintProcessingService::class)->exportCsv(
            report: $this->record,
            itemsQuery: $query,
            activeDepartment: $this->activeDepartment,
            activeStatus: $this->activeStatus,
        );
    }

    /**
     * Build sequential 1-click progression actions from IdCardPrintReportItem workflow map.
     *
     * @return list<Action>
     */
    private function makeProgressiveStatusActions(): array
    {
        return array_map(function (array $step): Action {
            return Action::make($step['action'])
                ->label($step['label'])
                ->icon($step['icon'])
                ->color($step['color'])
                ->visible(fn (IdCardPrintReportItem $record): bool => IdCardPrintReportItem::normalizeStatus($record->status) === $step['from'])
                ->requiresConfirmation(fn (IdCardPrintReportItem $record): bool => $step['action'] === 'markReleased'
                    && in_array($record->employee?->employee_status, IdCardPrintReportItem::TERMINATED_OR_LEFT_STATUSES, true))
                ->modalHeading(fn (IdCardPrintReportItem $record): string => "Employee {$record->employee?->employee_status} — Release Card Anyway?")
                ->modalDescription('This employee is no longer Active in the Employee Directory. Consider choosing "Void / Left Job (No Reprint)" under More actions instead.')
                ->action(function (IdCardPrintReportItem $record) use ($step): void {
                    $record->update([
                        'status' => $step['target'],
                        'status_updated_at' => now(),
                    ]);

                    Notification::make()
                        ->title($step['title'])
                        ->body("{$record->employee_name} ({$record->employee_code}) {$step['verb']}.")
                        ->success()
                        ->send();

                    $this->resetDetectionMemo();
                    $this->resetTable();
                });
        }, IdCardPrintReportItem::workflowSteps());
    }

    private function makeIssuedAndExpiryGrid(bool $forAdd = false): Grid
    {
        $defaultIssued = $forAdd
            ? ($this->record->issued_date?->toDateString() ?? now()->toDateString())
            : null;
        $defaultExpiry = $forAdd
            ? ($this->record->expiry_date?->toDateString()
                ?? IdCardPrintReport::computeExpiryDate($defaultIssued)?->toDateString())
            : null;

        return IdCardValidityFields::makeGrid(
            issuedKey: 'issued_date',
            tenureKey: 'tenure',
            expiryKey: 'expiry_date',
            issuedLabel: 'Issued Date',
            tenureLabel: 'Card Tenure',
            expiryLabel: 'Custom Expiry Date',
            required: $forAdd,
            defaultIssued: $defaultIssued,
            defaultExpiry: $defaultExpiry,
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pullReprintQueue')
                ->label('Pull Held Reprints')
                ->icon('heroicon-m-queue-list')
                ->color('warning')
                ->badge(fn (): ?string => ($c = $this->queuedReprintCount) > 0 ? (string) $c : null)
                ->badgeColor('danger')
                ->visible(fn (): bool => $this->queuedReprintCount > 0)
                ->requiresConfirmation()
                ->modalHeading('Pull Held Reprints Into This Batch')
                ->modalDescription(fn (): string => "Import {$this->queuedReprintCount} employee(s) waiting in the Next Batch Reprint Queue into this batch using their latest Employee Directory Name, Department, and Designation?")
                ->modalSubmitActionLabel('Import Into Batch')
                ->action(function (): void {
                    $result = app(IdCardBatchExceptionService::class)->pullQueuedReprintsIntoBatch(
                        targetReport: $this->record,
                        actorId: Auth::id(),
                    );

                    Notification::make()
                        ->title('Held Reprints Processed')
                        ->body("Added {$result['added']} card(s), skipped {$result['skipped_duplicate']} duplicate(s), and auto-cancelled {$result['skipped_separated']} separated employee(s).")
                        ->success()
                        ->send();

                    $this->resetDetectionMemo();
                    $this->resetTable();
                }),

            Action::make('resolveRecords')
                ->label('Resolve Records')
                ->icon('heroicon-m-wrench-screwdriver')
                ->color('warning')
                ->badge(fn (): ?string => ($count = $this->resolvablePendingCount) > 0 ? (string) $count : null)
                ->badgeColor('danger')
                ->visible(fn (): bool => $this->resolvablePendingCount > 0)
                ->requiresConfirmation()
                ->modalHeading('Resolve Pending ID Card Records')
                ->modalDescription(function (): string {
                    $count = $this->resolvablePendingCount;

                    if ($count === 0) {
                        return 'No Pending records in this batch belong to Resigned, Resigning This Month, Terminated, or Inactive employees.';
                    }

                    return "Remove {$count} Pending record(s) for employees whose status is Resigned, Resigning This Month, Terminated, or Inactive? Cards in other statuses (Sent for Print, Printed, In Office, Released, On Hold) and unmatched records will remain untouched.";
                })
                ->modalSubmitActionLabel('Remove Pending Records')
                ->action(function (): void {
                    $items = $this->resolvablePendingItemsQuery()->get();
                    $deleted = $items->count();

                    if ($deleted === 0) {
                        Notification::make()
                            ->title('No Records to Resolve')
                            ->body('No Pending records matched Resigned, Resigning This Month, Terminated, or Inactive employees.')
                            ->info()
                            ->send();

                        return;
                    }

                    $items->each->delete();

                    $this->record->update([
                        'total_records' => $this->record->items()->count(),
                    ]);

                    Notification::make()
                        ->title('Records Resolved')
                        ->body("Removed {$deleted} Pending record(s) for Resigned, Resigning This Month, Terminated, or Inactive employees.")
                        ->success()
                        ->send();

                    $this->resetDetectionMemo();
                    $this->resetTable();
                }),

            Action::make('batchActionLogs')
                ->label('Action Logs')
                ->icon('heroicon-m-clock')
                ->color('gray')
                ->slideOver()
                ->modalWidth('4xl')
                ->modalHeading('Batch & Item Action Logs')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->modalContent(fn (): View => view(
                    'filament.resources.id-card-print-reports.components.item-action-logs-modal',
                    [
                        'entries' => $this->buildBatchTimeline(),
                        'showItemColumn' => true,
                    ]
                )),

            ActionGroup::make([
                Action::make('importCsv')
                    ->label('Import CSV')
                    ->icon('heroicon-m-arrow-up-tray')
                    ->color('info')
                    ->modalHeading('Import Employees from CSV / Excel')
                    ->modalDescription('Upload a CSV or Excel file containing columns: code, name, depart. This will match employee codes with the master database and import them into this batch.')
                    ->schema([
                        FileUpload::make('uploaded_file')
                            ->label('CSV / Excel File (.csv / .xlsx)')
                            ->disk('public')
                            ->directory('id-card-batches')
                            ->acceptedFileTypes([
                                'text/csv',
                                'text/plain',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                                'application/csv',
                            ])
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        $this->record->update([
                            'csv_file_path' => $data['uploaded_file'],
                        ]);

                        $count = app(IdCardPrintProcessingService::class)->processUploadedFile($this->record);

                        Notification::make()
                            ->title('CSV Imported')
                            ->body("Successfully imported {$count} employee records into this batch.")
                            ->success()
                            ->send();

                        $this->resetDetectionMemo();
                        $this->resetTable();
                    }),

                Action::make('syncDb')
                    ->label('Re-sync from Employee DB')
                    ->icon('heroicon-m-arrow-path')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Synchronize with Employee Master Data')
                    ->modalDescription('This will refresh Names, Departments, and Designations from the master Employee database for all codes in this batch. Card statuses will not be modified. Proceed?')
                    ->action(function () {
                        $updated = app(IdCardPrintProcessingService::class)->syncFromEmployeeDb($this->record);
                        Notification::make()
                            ->title('Synced with Employee DB')
                            ->body("Refreshed data for {$updated} employee records.")
                            ->success()
                            ->send();
                        $this->resetDetectionMemo();
                        $this->resetTable();
                    }),

                Action::make('idCardSettings')
                    ->label('Photo Settings')
                    ->icon('heroicon-m-cog-6-tooth')
                    ->color('gray')
                    ->url(fn (): string => ManageIdCardPrintSettings::getUrl())
                    ->visible(fn (): bool => ManageIdCardPrintSettings::canAccess()),
            ])
                ->label('Batch Tools')
                ->icon('heroicon-m-ellipsis-vertical')
                ->color('gray')
                ->button(),

            EditAction::make(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildItemTimeline(IdCardPrintReportItem $item): array
    {
        $logs = ActionLog::query()
            ->where('actionable_type', $item->getMorphClass())
            ->where('actionable_id', (string) $item->getKey())
            ->orderByDesc('created_at')
            ->get();

        $entries = [];
        $hasCreatedLog = false;

        foreach ($logs as $log) {
            if ($log->action === 'created') {
                $hasCreatedLog = true;
            }

            $entries[] = [
                'timestamp' => $log->created_at,
                'action' => $log->action,
                'status' => $log->to_status ?: ($log->action === 'deleted' ? 'deleted' : null),
                'description' => $log->action_description,
                'done_by' => $log->user_name,
                'changes' => $log->changes,
                'item_label' => "{$item->employee_code} • {$item->employee_name}",
                'scope' => 'item',
                'log_model' => $log,
            ];
        }

        $hasLoggedNear = function (?Carbon $target) use ($logs): bool {
            if (! $target) {
                return true;
            }

            return $logs->contains(fn (ActionLog $log): bool => $log->created_at && abs($log->created_at->diffInSeconds($target)) <= 5);
        };

        if (! $hasCreatedLog && $item->created_at) {
            $entries[] = [
                'timestamp' => $item->created_at,
                'action' => 'created',
                'status' => $item->status_updated_at === null ? $item->status : null,
                'description' => 'Added to batch (historical record)',
                'done_by' => '',
                'changes' => null,
                'item_label' => "{$item->employee_code} • {$item->employee_name}",
                'scope' => 'item',
                'log_model' => null,
            ];
        }

        if ($item->status_updated_at && ! $hasLoggedNear($item->status_updated_at)) {
            $desc = 'Status set to '.ucwords((string) $item->status);
            if (filled($item->notes)) {
                $desc .= ' • Notes: '.$item->notes;
            }

            $entries[] = [
                'timestamp' => $item->status_updated_at,
                'action' => 'status_changed',
                'status' => $item->status,
                'description' => $desc,
                'done_by' => '',
                'changes' => null,
                'item_label' => "{$item->employee_code} • {$item->employee_name}",
                'scope' => 'item',
                'log_model' => null,
            ];
        } elseif ($item->updated_at && $item->created_at && $item->updated_at->ne($item->created_at) && ! $hasLoggedNear($item->updated_at)) {
            $desc = 'Record updated (current status: '.ucwords((string) $item->status).')';
            if (filled($item->notes)) {
                $desc .= ' • Notes: '.$item->notes;
            }

            $entries[] = [
                'timestamp' => $item->updated_at,
                'action' => 'updated',
                'status' => $item->status,
                'description' => $desc,
                'done_by' => '',
                'changes' => null,
                'item_label' => "{$item->employee_code} • {$item->employee_name}",
                'scope' => 'item',
                'log_model' => null,
            ];
        }

        usort($entries, fn (array $a, array $b): int => ($b['timestamp']?->getTimestamp() ?? 0) <=> ($a['timestamp']?->getTimestamp() ?? 0));

        return $entries;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildBatchTimeline(): array
    {
        $entries = [];

        $batchLogs = ActionLog::query()
            ->where('actionable_type', $this->record->getMorphClass())
            ->where('actionable_id', (string) $this->record->getKey())
            ->orderByDesc('created_at')
            ->get();

        foreach ($batchLogs as $log) {
            $entries[] = [
                'timestamp' => $log->created_at,
                'action' => $log->action,
                'status' => $log->to_status,
                'description' => $log->action_description,
                'done_by' => $log->user_name,
                'changes' => $log->changes,
                'item_label' => 'Batch #'.$this->record->id,
                'scope' => 'batch',
                'log_model' => $log,
            ];
        }

        $items = $this->record->items()->get();
        $itemIds = $items->pluck('id')->map(fn ($id): string => (string) $id)->all();
        $itemsById = $items->keyBy(fn (IdCardPrintReportItem $item): string => (string) $item->getKey());

        if (! empty($itemIds)) {
            $itemLogs = ActionLog::query()
                ->where('actionable_type', (new IdCardPrintReportItem)->getMorphClass())
                ->whereIn('actionable_id', $itemIds)
                ->orderByDesc('created_at')
                ->limit(250)
                ->get();

            foreach ($itemLogs as $log) {
                $item = $itemsById->get((string) $log->actionable_id);
                $entries[] = [
                    'timestamp' => $log->created_at,
                    'action' => $log->action,
                    'status' => $log->to_status ?: ($log->action === 'deleted' ? 'deleted' : null),
                    'description' => $log->action_description,
                    'done_by' => $log->user_name,
                    'changes' => $log->changes,
                    'item_label' => $item ? "{$item->employee_code} • {$item->employee_name}" : "Item #{$log->actionable_id}",
                    'scope' => 'item',
                    'log_model' => $log,
                ];
            }

            if ($itemLogs->isEmpty()) {
                foreach ($items->sortByDesc('status_updated_at')->take(100) as $item) {
                    if ($item->status_updated_at) {
                        $entries[] = [
                            'timestamp' => $item->status_updated_at,
                            'action' => 'status_changed',
                            'status' => $item->status,
                            'description' => 'Status set to '.ucwords((string) $item->status).(filled($item->notes) ? ' • Notes: '.$item->notes : ''),
                            'done_by' => '',
                            'changes' => null,
                            'item_label' => "{$item->employee_code} • {$item->employee_name}",
                            'scope' => 'item',
                            'log_model' => null,
                        ];
                    }
                }
            }
        }

        usort($entries, fn (array $a, array $b): int => ($b['timestamp']?->getTimestamp() ?? 0) <=> ($a['timestamp']?->getTimestamp() ?? 0));

        return array_slice($entries, 0, 250);
    }

    public function bulkQueueOutdatedReprintsAction(): Action
    {
        return Action::make('bulkQueueOutdatedReprints')
            ->label('Queue All Outdated for Next Batch')
            ->requiresConfirmation()
            ->modalHeading('Queue Outdated / Promoted Cards for Next Batch')
            ->modalDescription(fn (): string => "Mark {$this->outdatedCount} card(s) with changed Directory info as 'Reprint Queued' and hold updated replacements in the Next Batch Queue?")
            ->modalSubmitActionLabel('Queue All Reprints')
            ->action(function (): void {
                $ids = $this->outdatedItemIds;
                if ($ids === []) {
                    return;
                }

                $service = app(IdCardBatchExceptionService::class);
                $items = IdCardPrintReportItem::query()
                    ->where('id_card_print_report_id', $this->record->id)
                    ->whereIn('id', $ids)
                    ->get();

                $count = 0;
                foreach ($items as $item) {
                    $service->markReprintQueued(
                        item: $item,
                        reasonType: IdCardReprintQueueItem::REASON_PROMOTED,
                        holdForNextBatch: true,
                        actorId: Auth::id(),
                    );
                    $count++;
                }

                $this->exceptionFilter = 'ALL';
                $this->resetDetectionMemo();
                $this->resetTable();

                Notification::make()
                    ->title('Outdated Cards Queued')
                    ->body("Marked {$count} card(s) as Reprint Queued and held updated records for Next Batch.")
                    ->success()
                    ->send();
            });
    }

    public function voidAllSeparatedCardsAction(): Action
    {
        return Action::make('voidAllSeparatedCards')
            ->label('Void All Left / Terminated Cards')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Void Cards for Left / Terminated Staff')
            ->modalDescription(fn (): string => "Mark {$this->separatedCount} card(s) (currently Sent for Print / Printed / In Office / On Hold) belonging to Resigned, Terminated, or Inactive staff as 'Void / Left Job' so they are discarded cleanly and never reprinted?")
            ->modalSubmitActionLabel('Void Cards (No Reprint)')
            ->action(function (): void {
                $ids = $this->separatedItemIds;
                if ($ids === []) {
                    return;
                }

                $service = app(IdCardBatchExceptionService::class);
                $items = IdCardPrintReportItem::query()
                    ->where('id_card_print_report_id', $this->record->id)
                    ->whereIn('id', $ids)
                    ->get();

                $count = 0;
                foreach ($items as $item) {
                    $service->markVoid(
                        item: $item,
                        actorId: Auth::id(),
                    );
                    $count++;
                }

                $this->exceptionFilter = 'ALL';
                $this->resetDetectionMemo();
                $this->resetTable();

                Notification::make()
                    ->title('Separated Staff Cards Voided')
                    ->body("Marked {$count} card(s) Void / Left Job.")
                    ->info()
                    ->send();
            });
    }

    /**
     * Shared schema for reporting a physically damaged card.
     *
     * @return list<Component>
     */
    private function damageFormSchema(): array
    {
        return [
            Select::make('defect')
                ->label('Damage Reason')
                ->options(array_combine(
                    IdCardReprintQueueItem::damageDefectPresets(),
                    IdCardReprintQueueItem::damageDefectPresets(),
                ))
                ->required()
                ->native(false),
            Textarea::make('custom_notes')
                ->label('Additional Details (Optional)')
                ->placeholder('e.g. Smudge on corner, lamination peeling...')
                ->rows(2),
            Toggle::make('hold_for_next_batch')
                ->label('Hold replacement in Next Batch Reprint Queue')
                ->default(true)
                ->inline(false),
        ];
    }

    /**
     * Shared schema for queueing an un-damaged card needing updated details (promoted / transfer).
     *
     * @return list<Component>
     */
    private function reprintFormSchema(?IdCardPrintReportItem $record = null): array
    {
        $detectedDiff = null;
        if ($record instanceof IdCardPrintReportItem) {
            $detectedDiff = app(IdCardBatchExceptionService::class)->describeDirectoryDiff($record, $record->employee);
        }

        return [
            Select::make('reason_type')
                ->label('Reprint Reason')
                ->options([
                    IdCardReprintQueueItem::REASON_PROMOTED => 'Promoted / Designation Changed',
                    IdCardReprintQueueItem::REASON_DETAILS_CHANGED => 'Department / Name Updated',
                    IdCardReprintQueueItem::REASON_OTHER => 'Other Non-Damage Reprint',
                ])
                ->default(IdCardReprintQueueItem::REASON_PROMOTED)
                ->required()
                ->native(false),
            Textarea::make('custom_notes')
                ->label('Notes (Optional)')
                ->helperText($detectedDiff ? "Detected Directory change: {$detectedDiff}" : 'Fresh Department, Designation, and Name from the Employee Directory will be used in the next batch.')
                ->rows(2),
            Toggle::make('hold_for_next_batch')
                ->label('Hold replacement in Next Batch Reprint Queue')
                ->default(true)
                ->inline(false),
        ];
    }

    /**
     * Shared schema for voiding a card when employee left / terminated (no reprint).
     *
     * @return list<Component>
     */
    private function voidFormSchema(): array
    {
        return [
            Textarea::make('reason')
                ->label('Cancellation / Discard Note')
                ->placeholder('e.g. Employee resigned; discard physical card on delivery...')
                ->default('Employee left / terminated — discard physical card, do not reprint')
                ->rows(2),
        ];
    }

    private function resolvablePendingItemsQuery(): Builder
    {
        return IdCardPrintReportItem::query()
            ->where('id_card_print_report_id', $this->record->id)
            ->where('status', 'pending')
            ->whereHas('employee', fn (Builder $query): Builder => $query->whereIn('employee_status', [
                'Resigned',
                'Resigning This Month',
                'Terminated',
                'Inactive',
            ]));
    }
}
