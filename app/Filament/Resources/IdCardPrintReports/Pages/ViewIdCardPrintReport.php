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
use App\Services\IdCardPrintProcessingService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewIdCardPrintReport extends ViewRecord implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = IdCardPrintReportResource::class;

    protected string $view = 'filament.resources.id-card-print-reports.pages.view-id-card-print-report';

    public string $activeDepartment = 'ALL';

    public string $activeStatus = 'ALL';

    public function setActiveDepartment(string $dept): void
    {
        $this->activeDepartment = $dept;
        $this->resetTable();
    }

    public function setActiveStatus(string $status): void
    {
        $this->activeStatus = $status;
        $this->resetTable();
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
        $query = IdCardPrintReportItem::where('id_card_print_report_id', $this->record->id);

        if ($dept !== 'ALL') {
            $query->where('department', $dept);
        }

        if ($this->activeStatus !== 'ALL') {
            $query->where('status', $this->activeStatus);
        }

        return $query->count();
    }

    public function getTotalCountProperty(): int
    {
        return IdCardPrintReportItem::where('id_card_print_report_id', $this->record->id)->count();
    }

    public function getPendingCountProperty(): int
    {
        return IdCardPrintReportItem::where('id_card_print_report_id', $this->record->id)
            ->where('status', 'pending')
            ->count();
    }

    public function getSentForPrintCountProperty(): int
    {
        return IdCardPrintReportItem::where('id_card_print_report_id', $this->record->id)
            ->where('status', 'sent for print')
            ->count();
    }

    public function getPrintedCountProperty(): int
    {
        return IdCardPrintReportItem::where('id_card_print_report_id', $this->record->id)
            ->where('status', 'printed')
            ->count();
    }

    public function getInOfficeCountProperty(): int
    {
        return IdCardPrintReportItem::where('id_card_print_report_id', $this->record->id)
            ->where('status', 'in office')
            ->count();
    }

    public function getReleasedCountProperty(): int
    {
        return IdCardPrintReportItem::where('id_card_print_report_id', $this->record->id)
            ->where('status', 'released')
            ->count();
    }

    public function getOnHoldCountProperty(): int
    {
        return IdCardPrintReportItem::where('id_card_print_report_id', $this->record->id)
            ->where('status', 'on hold')
            ->count();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $query = IdCardPrintReportItem::query()
                    ->with('employee:employee_code,employee_status')
                    ->where('id_card_print_report_id', $this->record->id);

                if ($this->activeDepartment !== 'ALL') {
                    $query->where('department', $this->activeDepartment);
                }

                if ($this->activeStatus !== 'ALL') {
                    $query->where('status', $this->activeStatus);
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
                    ->label('Employee Name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),

                TextColumn::make('department')
                    ->label('Department')
                    ->badge()
                    ->color('gray')
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('designation')
                    ->label('Designation')
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('issued_date')
                    ->label('Issued')
                    ->state(fn (IdCardPrintReportItem $record): ?string => $record->getEffectiveIssuedDate($this->record)?->format('d M Y'))
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('expiry_date')
                    ->label('Expiry')
                    ->state(fn (IdCardPrintReportItem $record): ?string => $record->getEffectiveExpiryDate($this->record)?->format('d M Y'))
                    ->placeholder('-')
                    ->sortable(),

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
                    ->sortable(),

                TextColumn::make('status')
                    ->label('ID Card Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucwords($state))
                    ->color(fn (string $state): string => match (strtolower($state)) {
                        'pending' => 'warning',
                        'sent for print' => 'gray',
                        'printed' => 'info',
                        'in office' => 'warning',
                        'released' => 'success',
                        'on hold' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('notes')
                    ->label('Notes / Receiver')
                    ->placeholder('-')
                    ->limit(25),

                TextColumn::make('status_updated_at')
                    ->label('Last Status Change')
                    ->dateTime('d M, h:i A')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'sent for print' => 'Sent for Print',
                        'printed' => 'Printed',
                        'in office' => 'In Office',
                        'released' => 'Released',
                        'on hold' => 'On Hold',
                    ]),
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
                            ->options([
                                'pending' => 'Pending',
                                'sent for print' => 'Sent for Print',
                                'printed' => 'Printed',
                                'in office' => 'In Office',
                                'released' => 'Released',
                                'on hold' => 'On Hold',
                            ])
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
            ->actions([
                ...$this->makeProgressiveStatusActions(),

                Action::make('updateStatus')
                    ->label('Status')
                    ->icon('heroicon-m-arrow-path')
                    ->color('primary')
                    ->modalHeading(fn ($record) => "Update Card Status: {$record->employee_name} ({$record->employee_code})")
                    ->schema([
                        Select::make('status')
                            ->label('New Status')
                            ->options([
                                'pending' => 'Pending (Queued in Batch)',
                                'sent for print' => 'Sent for Print (In Production)',
                                'printed' => 'Printed (Received in Office)',
                                'in office' => 'In Office (Ready for Pickup)',
                                'released' => 'Released (Handed Over)',
                                'on hold' => 'On Hold',
                            ])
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
                            ->body("Status updated to '{$data['status']}'.")
                            ->success()
                            ->send();

                        $this->resetTable();
                    }),

                ActionGroup::make([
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
                                ->options([
                                    'pending' => 'Pending',
                                    'sent for print' => 'Sent for Print',
                                    'printed' => 'Printed',
                                    'in office' => 'In Office',
                                    'released' => 'Released',
                                    'on hold' => 'On Hold',
                                ])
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
            Action::make('generateIdCardsZip')
                ->label('Generate ID Cards (ZIP)')
                ->icon('heroicon-m-archive-box-arrow-down')
                ->color('warning')
                ->visible(fn (): bool => GenerateIdCards::canAccess())
                ->url(fn (): string => GenerateIdCards::getUrl([
                    'report_id' => $this->record->id,
                    'department' => $this->activeDepartment !== 'ALL' ? $this->activeDepartment : null,
                    'status' => $this->activeStatus !== 'ALL' ? $this->activeStatus : null,
                ])),

            Action::make('downloadCsv')
                ->label('Download CSV')
                ->icon('heroicon-m-arrow-down-tray')
                ->color('primary')
                ->action(fn (): StreamedResponse => $this->downloadFilteredCsv()),

            Action::make('printFullSheet')
                ->label('Print Sheet')
                ->icon('heroicon-m-printer')
                ->color('success')
                ->url(fn () => route('id-card-print-reports.print', [
                    'report' => $this->record->id,
                    'department' => $this->activeDepartment !== 'ALL' ? $this->activeDepartment : null,
                ]))
                ->openUrlInNewTab(),

            Action::make('idCardSettings')
                ->label('Photo Settings')
                ->icon('heroicon-m-cog-6-tooth')
                ->color('gray')
                ->url(fn (): string => ManageIdCardPrintSettings::getUrl())
                ->visible(fn (): bool => ManageIdCardPrintSettings::canAccess()),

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
                    $this->resetTable();
                }),

            Action::make('resolveRecords')
                ->label('Resolve Records')
                ->icon('heroicon-m-wrench-screwdriver')
                ->color('warning')
                ->badge(fn (): ?string => ($count = $this->resolvablePendingItemsQuery()->count()) > 0 ? (string) $count : null)
                ->badgeColor('danger')
                ->requiresConfirmation()
                ->modalHeading('Resolve Pending ID Card Records')
                ->modalDescription(function (): string {
                    $count = $this->resolvablePendingItemsQuery()->count();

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
                        ];
                    }
                }
            }
        }

        usort($entries, fn (array $a, array $b): int => ($b['timestamp']?->getTimestamp() ?? 0) <=> ($a['timestamp']?->getTimestamp() ?? 0));

        return array_slice($entries, 0, 250);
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
