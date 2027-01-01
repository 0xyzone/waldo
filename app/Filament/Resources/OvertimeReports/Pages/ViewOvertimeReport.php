<?php

namespace App\Filament\Resources\OvertimeReports\Pages;

use App\Filament\Forms\Components\CleanDatePicker;
use App\Filament\Forms\Components\CleanTimePicker;
use App\Filament\Resources\OvertimeReports\OvertimeReportResource;
use App\Models\Department;
use App\Models\Employee;
use App\Models\OtBlock;
use App\Models\OtBlockHotkey;
use App\Models\OtSpecialDate;
use App\Models\OvertimeAdjustment;
use App\Models\OvertimeEntry;
use App\Models\OvertimeReport;
use App\Models\User;
use App\Services\OvertimeReportService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Renderless;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewOvertimeReport extends ViewRecord
{
    protected static string $resource = OvertimeReportResource::class;

    protected string $view = 'filament.resources.overtime-reports.pages.view-overtime-report';

    public string $search = '';

    public string $departmentId = '';

    public string $blockId = '';

    public string $otFilter = 'all';

    /**
     * @var list<string>
     */
    public array $employeeStatuses = [];

    public ?int $activeBlockId = null;

    public ?int $defaultBlockId = null;

    public int $page = 1;

    public int $perPage = 25;

    public ?string $editingEmployeeCode = null;

    public ?string $editingEmployeeName = null;

    public ?string $editingDate = null;

    public ?int $newBlockId = null;

    public string $newHours = '';

    public ?string $adjEmployeeCode = null;

    public ?string $adjEmployeeName = null;

    public ?string $adjType = null;

    public bool $adjIncludeDate = false;

    public string $adjDate = '';

    public ?int $adjBlockId = null;

    public string $adjHours = '';

    public string $adjRemarks = '';

    public function getOvertimeReport(): OvertimeReport
    {
        /** @var OvertimeReport $report */
        $report = $this->record;
        $report->loadMissing(['hrValidator:id,name', 'financeValidator:id,name', 'lockdownSetter:id,name']);

        return $report;
    }

    public function canEnterOtValues(): bool
    {
        if ($this->getOvertimeReport()->isLockedForUser($this->currentUser())) {
            return false;
        }

        return $this->cachedCanEnterOt ??= OvertimeReportResource::canShield('EnterOtValues');
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->getOvertimeReport();
        $canEnter = $this->canEnterOtValues();
        $this->defaultBlockId = $canEnter ? $this->resolveSavedDefaultBlockId() : null;
        $this->activeBlockId = $canEnter ? $this->resolveDefaultBlockId() : null;
    }

    /**
     * Get the user's saved default OT block ID if it is currently active and accessible, or null.
     */
    public function resolveSavedDefaultBlockId(): ?int
    {
        $savedId = $this->currentUser()?->default_ot_block_id;
        if ($savedId === null) {
            return null;
        }

        $accessibleIds = $this->getAccessibleBlockIds();

        return in_array((int) $savedId, $accessibleIds, true) ? (int) $savedId : null;
    }

    /**
     * Resolve the initial/reset OT block ID: user's saved default if accessible, else first assigned block.
     */
    public function resolveDefaultBlockId(): ?int
    {
        return $this->resolveSavedDefaultBlockId() ?? ($this->getAccessibleBlockIds()[0] ?? null);
    }

    protected function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    public function isSuperAdminUser(): bool
    {
        return $this->currentUser()?->isSuperAdmin() ?? false;
    }

    /**
     * Get the active OT block IDs the current user is allowed to enter/modify.
     *
     * @return list<int>
     */
    public function getAccessibleBlockIds(): array
    {
        return OtBlock::accessibleIdsFor($this->currentUser());
    }

    public function getAccessibleBlocks(): Collection
    {
        return $this->cachedAccessibleBlocks ??= OtBlock::accessibleQueryFor($this->currentUser())->get();
    }

    /**
     * @var list<int>|null
     */
    protected ?array $cachedAssignedBlockIdsAll = null;

    protected ?bool $cachedCanEnterOt = null;

    /**
     * @var array{0: string, 1: string}|null
     */
    protected ?array $cachedMonthDateRange = null;

    /**
     * @var array<int, string>|null
     */
    protected ?array $cachedBlockNamesById = null;

    protected ?Collection $cachedBlocks = null;

    protected ?Collection $cachedAccessibleBlocks = null;

    /**
     * @var list<int>|null
     */
    protected ?array $cachedSpecialDays = null;

    protected ?Collection $cachedDepartments = null;

    /**
     * @var array<string, Employee|null>
     */
    protected array $cachedEmployeesByCode = [];

    /**
     * @return array{0: string, 1: string}
     */
    protected function getMonthDateRange(): array
    {
        if ($this->cachedMonthDateRange === null) {
            [$start, $end] = $this->getOvertimeReport()->getPeriodRange();
            $this->cachedMonthDateRange = [
                $start->toDateString(),
                $end->toDateString(),
            ];
        }

        return $this->cachedMonthDateRange;
    }

    /**
     * @return array<int, string>
     */
    protected function getBlockNamesById(): array
    {
        return $this->cachedBlockNamesById ??= OtBlock::query()
            ->pluck('name', 'id')
            ->mapWithKeys(fn ($name, $id): array => [(int) $id => (string) $name])
            ->all();
    }

    public function canAccessBlock(?int $blockId, bool $requireActive = true): bool
    {
        return OtBlock::userCanAccess($this->currentUser(), $blockId, $requireActive);
    }

    public function canViewOtherBlocks(): bool
    {
        return $this->currentUser()?->canViewOtherOtBlocks() ?? false;
    }

    /**
     * Block IDs visible in OT Report data queries, or null when unrestricted.
     *
     * @return list<int>|null
     */
    protected function getVisibleBlockIdsForReport(): ?array
    {
        if ($this->canViewOtherBlocks()) {
            return null;
        }

        $this->cachedAssignedBlockIdsAll ??= OtBlock::accessibleIdsFor($this->currentUser(), requireActive: false);

        return $this->cachedAssignedBlockIdsAll;
    }

    public function canRemoveEntryRecord(?int $createdByUserId, ?int $blockId, ?string $employeeCode): bool
    {
        $user = $this->currentUser();

        if (! $user) {
            return false;
        }

        if (! $this->canEnterOtValues()) {
            return false;
        }

        $preloadedBlockIds = null;
        if (! $user->isSuperAdmin() && $blockId !== null) {
            $this->cachedAssignedBlockIdsAll ??= OtBlock::accessibleIdsFor($user, requireActive: false);
            $preloadedBlockIds = $this->cachedAssignedBlockIdsAll;
        }

        return $user->canRemoveOtRecord(
            $createdByUserId,
            $blockId,
            $employeeCode,
            requireActiveBlock: false,
            preloadedAccessibleBlockIds: $preloadedBlockIds,
        );
    }

    /**
     * Persist or reset the authenticated user's preferred default OT block.
     *
     * @return array{ok: bool, defaultBlockId: ?int, activeBlockId: ?int, error: ?string}
     */
    #[Renderless]
    public function saveDefaultBlock(?int $blockId): array
    {
        $user = $this->currentUser();
        if (! $user || ! $this->canEnterOtValues()) {
            return [
                'ok' => false,
                'defaultBlockId' => $this->defaultBlockId,
                'activeBlockId' => $this->activeBlockId,
                'error' => 'Permission denied.',
            ];
        }

        if ($blockId !== null) {
            if (! OtBlock::where('id', $blockId)->exists()) {
                return [
                    'ok' => false,
                    'defaultBlockId' => $this->defaultBlockId,
                    'activeBlockId' => $this->activeBlockId,
                    'error' => 'OT Block not found.',
                ];
            }

            if (! $this->canAccessBlock($blockId, requireActive: true)) {
                return [
                    'ok' => false,
                    'defaultBlockId' => $this->defaultBlockId,
                    'activeBlockId' => $this->activeBlockId,
                    'error' => 'You are not assigned to this OT Block.',
                ];
            }
        }

        $user->default_ot_block_id = $blockId;
        $user->save();

        $this->defaultBlockId = $blockId;
        $this->activeBlockId = $this->resolveDefaultBlockId();

        return [
            'ok' => true,
            'defaultBlockId' => $this->defaultBlockId,
            'activeBlockId' => $this->activeBlockId,
            'error' => null,
        ];
    }

    public function getBlockHotkeys(): array
    {
        $userId = Auth::id();
        if (! $userId) {
            return [];
        }

        return OtBlockHotkey::forUser($userId)
            ->only($this->getAccessibleBlockIds())
            ->toArray();
    }

    /**
     * @return array{ok: bool, hotkey: ?string, error: ?string}
     */
    #[Renderless]
    public function saveUserHotkey(int $blockId, ?string $rawHotkey): array
    {
        $userId = Auth::id();
        if (! $userId || ! $this->canEnterOtValues()) {
            return ['ok' => false, 'hotkey' => null, 'error' => 'Permission denied.'];
        }

        if (! OtBlock::where('id', $blockId)->exists()) {
            return ['ok' => false, 'hotkey' => null, 'error' => 'OT Block not found.'];
        }

        if (! $this->canAccessBlock($blockId)) {
            return ['ok' => false, 'hotkey' => null, 'error' => 'You are not assigned to this OT Block.'];
        }

        return OtBlockHotkey::setForUser($userId, $blockId, $rawHotkey);
    }

    public function findEmployeeForOt(?string $employeeCode): ?Employee
    {
        if (blank($employeeCode)) {
            return null;
        }

        if (! array_key_exists($employeeCode, $this->cachedEmployeesByCode)) {
            $this->cachedEmployeesByCode[$employeeCode] = Employee::query()
                ->select(['employee_code', 'name', 'join_date_formatted'])
                ->where('employee_code', $employeeCode)
                ->first();
        }

        return $this->cachedEmployeesByCode[$employeeCode];
    }

    public function getEmployeeJoiningErrorForDate(?string $employeeCode, Carbon|string|null $date): ?string
    {
        $employee = $this->findEmployeeForOt($employeeCode);

        return $employee?->getOtJoiningEligibilityError($date, $this->currentUser());
    }

    protected function isEmployeeExcluded(?string $employeeCode): bool
    {
        $user = $this->currentUser();

        if (! $user) {
            return true;
        }

        return $user->isEmployeeExcludedFromOt($employeeCode);
    }

    public function syncLiveLockdownState(): void
    {
        $this->refreshLiveValidationState();
    }

    private function refreshLiveValidationState(): OvertimeReport
    {
        $report = $this->getOvertimeReport();
        $report->refresh();
        $report->load(['hrValidator:id,name', 'financeValidator:id,name', 'lockdownSetter:id,name']);
        $this->cachedCanEnterOt = null;
        $canEnterOt = $this->canEnterOtValues();
        $accessibleBlockIds = $canEnterOt ? $this->getAccessibleBlockIds() : [];
        $this->defaultBlockId = $canEnterOt ? $this->resolveSavedDefaultBlockId() : null;
        $this->activeBlockId = $canEnterOt
            ? ($this->activeBlockId && in_array($this->activeBlockId, $accessibleBlockIds, true)
                ? $this->activeBlockId
                : $this->resolveDefaultBlockId())
            : null;

        $this->dispatch(
            'ot-validation-updated',
            canEnterOt: $canEnterOt,
            activeBlockId: $this->activeBlockId,
            defaultBlockId: $this->defaultBlockId,
            accessibleBlockIds: $accessibleBlockIds,
            blockHotkeys: $canEnterOt ? $this->getBlockHotkeys() : [],
        );

        return $report;
    }

    private function abortIfSheetLocked(): bool
    {
        $user = $this->currentUser();
        $fresh = $this->getOvertimeReport()->fresh();
        if (! $fresh || ! $fresh->isLockedForUser($user)) {
            return false;
        }

        $this->refreshLiveValidationState();
        $this->closeCell();
        $this->closeAdjustment();

        Notification::make()
            ->title('OT Sheet Locked')
            ->body($fresh->isHrValidated()
                ? 'HR has validated this OT report. OT entries and adjustments can no longer be modified.'
                : 'The scheduled OT submission lockdown deadline has passed. Only a Super Admin can modify entries now.')
            ->danger()
            ->send();

        return true;
    }

    #[Renderless]
    public function saveInlineCell(string $employeeCode, string $date, string $value, ?int $blockId = null): bool
    {
        $targetBlockId = $blockId ?: $this->activeBlockId;
        if (($this->getOvertimeReport()->fresh()?->isLockedForUser($this->currentUser()) ?? false)
            || ! $this->canEnterOtValues()
            || ! $this->canAccessBlock($targetBlockId)
            || $this->isEmployeeExcluded($employeeCode)) {
            return false;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || (float) $trimmed <= 0) {
            return false;
        }

        [$periodStart, $periodEnd] = $this->getMonthDateRange();
        if ($date < $periodStart || $date > $periodEnd) {
            return false;
        }

        $hours = min(24.0, (float) $trimmed);

        $joinError = $this->getEmployeeJoiningErrorForDate($employeeCode, $date);
        if ($joinError !== null) {
            Notification::make()
                ->title('OT Entry Disabled')
                ->body($joinError)
                ->danger()
                ->send();

            return false;
        }

        OvertimeEntry::create([
            'employee_id' => $employeeCode,
            'ot_date' => $date,
            'ot_block_id' => $targetBlockId,
            'hours' => $hours,
        ]);

        return true;
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedDepartmentId(): void
    {
        $this->page = 1;
    }

    public function updatedBlockId(): void
    {
        $this->page = 1;
    }

    public function updatedOtFilter(): void
    {
        $this->page = 1;
    }

    public function updatedEmployeeStatuses(): void
    {
        $this->page = 1;
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [25, 50, 100], true)) {
            $this->perPage = 25;
        }
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->departmentId = '';
        $this->blockId = '';
        $this->otFilter = 'all';
        $this->employeeStatuses = [];
        $this->page = 1;
    }

    /**
     * @return list<string>
     */
    public function getEmployeeStatusOptions(): array
    {
        return [
            'Active',
            'Inactive',
            'Suspended',
            'Resigned',
            'Resigning This Month',
            'Terminated',
        ];
    }

    public function previousPage(): void
    {
        if ($this->page > 1) {
            $this->page--;
        }
    }

    public function nextPage(): void
    {
        $this->page++;
    }

    public function hasActiveSheetFilters(): bool
    {
        return trim($this->search) !== ''
            || filled($this->departmentId)
            || filled($this->blockId)
            || $this->otFilter !== 'all'
            || ! empty($this->employeeStatuses);
    }

    public function describeActiveSheetFilters(): string
    {
        $parts = [];

        if (filled($this->search)) {
            $parts[] = 'Search: "'.trim($this->search).'"';
        }
        if (filled($this->departmentId)) {
            $deptName = $this->getDepartments()->firstWhere('id', (int) $this->departmentId)?->name ?? "Dept #{$this->departmentId}";
            $parts[] = "Department: {$deptName}";
        }
        if (filled($this->blockId)) {
            $blockName = $this->getBlockNamesById()[(int) $this->blockId] ?? "Block #{$this->blockId}";
            $parts[] = "Block: {$blockName} (hours summed from this block only)";
        }
        if ($this->otFilter === 'with_ot') {
            $parts[] = 'With OT Only';
        } elseif ($this->otFilter === 'without_ot') {
            $parts[] = 'Without OT Only';
        }
        if (! empty($this->employeeStatuses)) {
            $parts[] = 'Statuses: '.implode(', ', $this->employeeStatuses);
        }

        if ($parts === []) {
            return 'No sheet filters currently active — includes all visible employees.';
        }

        return implode(' • ', $parts);
    }

    /**
     * @return array<string, string>
     */
    public function getExportEmployeeOptions(): array
    {
        return Employee::query()
            ->with('department:id,name')
            ->visibleForOtUser($this->currentUser())
            ->orderByRaw("CAST(REPLACE(UPPER(employee_code), 'CWD', '') AS UNSIGNED) ASC")
            ->orderBy('employee_code')
            ->get(['employee_code', 'name', 'department_id', 'employee_status'])
            ->mapWithKeys(function (Employee $emp): array {
                $dept = $emp->department?->name ? " ({$emp->department->name})" : '';
                $status = ($emp->employee_status && strcasecmp($emp->employee_status, 'Active') !== 0)
                    ? " [{$emp->employee_status}]"
                    : '';

                return [$emp->employee_code => "{$emp->employee_code} — {$emp->name}{$dept}{$status}"];
            })
            ->all();
    }

    public function getTitle(): string
    {
        return 'OT Sheet — '.Carbon::create($this->record->year, $this->record->month, 1)->format('F Y');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manageLockdown')
                ->label(fn (): string => $this->getOvertimeReport()->lockdown_at ? 'Edit Lockdown Timer' : 'Lockdown Timer')
                ->icon('heroicon-o-clock')
                ->color(fn (): string => $this->getOvertimeReport()->isLockdownActive() ? 'danger' : ($this->getOvertimeReport()->lockdown_at ? 'warning' : 'gray'))
                ->visible(fn (): bool => OvertimeReport::canUserManageLockdown($this->currentUser()) && ! $this->getOvertimeReport()->isHrValidated())
                ->modalHeading('Schedule OT Submission Lockdown Timer')
                ->modalDescription('Set a deadline date and time for submitting OT entries and adjustments. Once the deadline passes, all users except Super Admin will be locked out. Clear the date to remove the timer.')
                ->modalWidth('lg')
                ->fillForm(fn (): array => [
                    'lockdown_date' => $this->getOvertimeReport()->lockdown_at?->toDateString(),
                    'lockdown_time' => $this->getOvertimeReport()->lockdown_at?->format('H:i'),
                ])
                ->schema([
                    Grid::make(['default' => 1, 'sm' => 2])
                        ->schema([
                            CleanDatePicker::make('lockdown_date')
                                ->label('Lockdown Date')
                                ->helperText('Leave empty to remove timer.')
                                ->clearable(),
                            CleanTimePicker::make('lockdown_time')
                                ->label('Lockdown Time')
                                ->helperText('Defaults to 23:59 if omitted.')
                                ->clearable(),
                        ]),
                ])
                ->modalSubmitActionLabel('Save Timer')
                ->extraModalFooterActions([
                    Action::make('removeLockdown')
                        ->label('Remove Lockdown')
                        ->icon('heroicon-m-trash')
                        ->color('danger')
                        ->visible(fn (): bool => $this->getOvertimeReport()->lockdown_at !== null)
                        ->requiresConfirmation()
                        ->modalHeading('Remove OT Lockdown Timer')
                        ->modalDescription('This will remove the scheduled lockdown deadline and reopen OT entries for all authorized users.')
                        ->cancelParentActions()
                        ->action(function (): void {
                            $user = $this->currentUser();
                            if (! $user || ! OvertimeReport::canUserManageLockdown($user)) {
                                return;
                            }

                            $report = $this->getOvertimeReport();
                            $report->update([
                                'lockdown_at' => null,
                                'lockdown_set_by' => null,
                            ]);

                            $this->refreshLiveValidationState();

                            Notification::make()
                                ->title('Lockdown Timer Removed')
                                ->body('OT entries are now open without a scheduled deadline.')
                                ->success()
                                ->send();
                        }),
                ])
                ->action(function (array $data): void {
                    $user = $this->currentUser();
                    if (! $user || ! OvertimeReport::canUserManageLockdown($user)) {
                        Notification::make()
                            ->title('Unauthorized')
                            ->body('You do not have permission to manage the OT lockdown timer.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $report = $this->getOvertimeReport();
                    if ($report->isHrValidated()) {
                        Notification::make()
                            ->title('Already HR Validated')
                            ->warning()
                            ->send();

                        return;
                    }

                    $date = $data['lockdown_date'] ?? null;
                    if (blank($date)) {
                        $report->update([
                            'lockdown_at' => null,
                            'lockdown_set_by' => null,
                        ]);

                        $this->refreshLiveValidationState();

                        Notification::make()
                            ->title('Lockdown Timer Cleared')
                            ->body('OT entries are now open without a scheduled deadline.')
                            ->success()
                            ->send();

                        return;
                    }

                    $time = filled($data['lockdown_time'] ?? null) ? (string) $data['lockdown_time'] : '23:59';
                    $lockdownAt = Carbon::parse("{$date} {$time}");

                    $report->update([
                        'lockdown_at' => $lockdownAt,
                        'lockdown_set_by' => $user->id,
                    ]);

                    $this->refreshLiveValidationState();

                    Notification::make()
                        ->title('Lockdown Timer Saved')
                        ->body('OT submission deadline set to '.$lockdownAt->format('d M, Y h:i A').'.')
                        ->success()
                        ->send();
                }),

            Action::make('validateHr')
                ->label('Validate (HR)')
                ->icon('heroicon-o-shield-check')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Validate OT Sheet (HR)')
                ->modalDescription('Validating as HR will lock all OT entries and adjustments for this month so users can no longer add, edit, or remove records. Finance validation will also become available.')
                ->modalSubmitActionLabel('Yes, Validate (HR)')
                ->visible(fn (): bool => $this->getOvertimeReport()->canUserValidateHr($this->currentUser()))
                ->action(function (): void {
                    $user = $this->currentUser();
                    $report = $this->refreshLiveValidationState();

                    if (! $user || ! $report->canUserValidateHr($user)) {
                        Notification::make()
                            ->title('Cannot Validate (HR)')
                            ->body('Validation status changed or you are not authorized.')
                            ->warning()
                            ->send();

                        return;
                    }

                    if (! $report->validateHr($user->id)) {
                        $this->refreshLiveValidationState();
                        Notification::make()
                            ->title('Already Validated by HR')
                            ->warning()
                            ->send();

                        return;
                    }

                    $this->refreshLiveValidationState();

                    Notification::make()
                        ->title('HR Validation Recorded')
                        ->body('OT entries and adjustments for this month are now locked.')
                        ->success()
                        ->send();
                }),
            Action::make('revertHr')
                ->label('Revert HR Validation')
                ->icon('heroicon-o-lock-open')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Revert HR Validation')
                ->modalDescription(fn (): string => $this->getOvertimeReport()->isFinanceValidated()
                    ? 'Reverting HR validation will also clear the existing Finance validation and unlock this OT sheet so authorized users can modify entries again.'
                    : 'This will unlock the OT sheet so authorized users can add, edit, or remove OT entries and adjustments again.')
                ->modalSubmitActionLabel('Yes, Revert HR Validation')
                ->visible(fn (): bool => $this->getOvertimeReport()->canUserRevertHr($this->currentUser()))
                ->action(function (): void {
                    $user = $this->currentUser();
                    $report = $this->refreshLiveValidationState();
                    $hadFinanceValidation = $report->isFinanceValidated();

                    if (! $user || ! $report->canUserRevertHr($user)) {
                        Notification::make()
                            ->title('Cannot Revert HR Validation')
                            ->body('Only the HR user who validated this sheet (or a Super Admin) can revert HR validation.')
                            ->warning()
                            ->send();

                        return;
                    }

                    if (! $report->revertHr()) {
                        $this->refreshLiveValidationState();
                        Notification::make()
                            ->title('Already Reverted')
                            ->warning()
                            ->send();

                        return;
                    }

                    $this->refreshLiveValidationState();

                    Notification::make()
                        ->title('HR Validation Reverted')
                        ->body($hadFinanceValidation
                            ? 'HR validation and Finance validation were cleared. The OT sheet is unlocked for entries.'
                            : 'The OT sheet is now unlocked for OT entries and adjustments.')
                        ->warning()
                        ->send();
                }),
            Action::make('validateFinance')
                ->label('Validate (Finance)')
                ->icon('heroicon-o-check-badge')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Validate OT Sheet (Finance)')
                ->modalDescription('Confirm Finance review and final validation sign-off for this HR-validated OT sheet?')
                ->modalSubmitActionLabel('Yes, Validate (Finance)')
                ->visible(fn (): bool => $this->getOvertimeReport()->canUserValidateFinance($this->currentUser()))
                ->action(function (): void {
                    $user = $this->currentUser();
                    $report = $this->refreshLiveValidationState();

                    if (! $user || ! $report->canUserValidateFinance($user)) {
                        Notification::make()
                            ->title('Cannot Validate (Finance)')
                            ->body('HR validation is required before Finance validation, or status already changed.')
                            ->warning()
                            ->send();

                        return;
                    }

                    if (! $report->validateFinance($user->id)) {
                        $this->refreshLiveValidationState();
                        Notification::make()
                            ->title('Validation State Changed')
                            ->warning()
                            ->send();

                        return;
                    }

                    $this->refreshLiveValidationState();

                    Notification::make()
                        ->title('Finance Validation Recorded')
                        ->body('Finance sign-off has been recorded on this OT sheet.')
                        ->success()
                        ->send();
                }),
            Action::make('revertFinance')
                ->label('Revert Finance Validation')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Revert Finance Validation')
                ->modalDescription('This will remove the Finance validation while keeping HR validation and the OT entry lock active.')
                ->modalSubmitActionLabel('Yes, Revert Finance Validation')
                ->visible(fn (): bool => $this->getOvertimeReport()->canUserRevertFinance($this->currentUser()))
                ->action(function (): void {
                    $user = $this->currentUser();
                    $report = $this->refreshLiveValidationState();

                    if (! $user || ! $report->canUserRevertFinance($user)) {
                        Notification::make()
                            ->title('Cannot Revert Finance Validation')
                            ->body('Only the Finance user who validated this sheet (or a Super Admin) can revert Finance validation.')
                            ->warning()
                            ->send();

                        return;
                    }

                    if (! $report->revertFinance()) {
                        $this->refreshLiveValidationState();
                        Notification::make()
                            ->title('Already Reverted')
                            ->warning()
                            ->send();

                        return;
                    }

                    $this->refreshLiveValidationState();

                    Notification::make()
                        ->title('Finance Validation Reverted')
                        ->body('Finance sign-off removed. HR validation remains active and the sheet stays locked.')
                        ->warning()
                        ->send();
                }),
            Action::make('printBlockwise')
                ->label('Print Block-wise OT')
                ->icon('heroicon-o-printer')
                ->color('info')
                ->url(fn () => route('overtime.reports.print-blockwise', $this->record), shouldOpenInNewTab: true)
                ->visible(fn (): bool => OvertimeReportResource::canShield('PrintBlockwise')),
            Action::make('downloadExcel')
                ->label('Download Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->visible(fn (): bool => OvertimeReportResource::canShield('DownloadExcel'))
                ->modalHeading('Download OT Monthly Report (Excel)')
                ->modalDescription('Export the Full Daily OT Report, Block-wise OT Breakdown, or Totals Only using your applied sheet filters, specific departments, specific employees, or all employees.')
                ->modalSubmitActionLabel('Download Excel')
                ->modalWidth('xl')
                ->schema([
                    Radio::make('format')
                        ->label('Report Format')
                        ->options([
                            'full' => 'Full OT Report (.xlsx) — Daily hours grid, adjustments & block breakdown',
                            'blockwise' => 'Block-wise OT (.xlsx) — Block totals & employee block-by-block breakdown',
                            'totals' => 'Totals Only (.xlsx) — Employee summary with Normal (×1.5) & Special (×2) hours',
                        ])
                        ->default('full')
                        ->required(),
                    Radio::make('scope')
                        ->label('Employees & Filters to Include')
                        ->options([
                            'filtered' => 'Respect Applied Sheet Filters',
                            'departments' => 'Specific Departments Only',
                            'employees' => 'Specific Employees Only',
                            'all' => 'All Employees (Ignore Sheet Filters)',
                        ])
                        ->default(fn (): string => $this->hasActiveSheetFilters() ? 'filtered' : 'all')
                        ->live()
                        ->required(),
                    Placeholder::make('active_filters_preview')
                        ->label('Currently Applied Sheet Filters')
                        ->content(fn (): string => $this->describeActiveSheetFilters())
                        ->visible(fn (Get $get): bool => $get('scope') === 'filtered'),
                    Select::make('department_ids')
                        ->label('Select Departments')
                        ->placeholder('Choose one or more departments...')
                        ->options(fn (): array => $this->getDepartments()->pluck('name', 'id')->all())
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->visible(fn (Get $get): bool => $get('scope') === 'departments')
                        ->required(fn (Get $get): bool => $get('scope') === 'departments'),
                    Select::make('employee_codes')
                        ->label('Select Employees')
                        ->placeholder('Search by employee code or name...')
                        ->options(fn (): array => $this->getExportEmployeeOptions())
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->visible(fn (Get $get): bool => $get('scope') === 'employees')
                        ->required(fn (Get $get): bool => $get('scope') === 'employees'),
                ])
                ->action(function (array $data): ?StreamedResponse {
                    abort_unless(OvertimeReportResource::canShield('DownloadExcel'), 403);

                    $format = in_array($data['format'] ?? 'full', ['full', 'totals', 'blockwise'], true)
                        ? (string) $data['format']
                        : 'full';
                    $scope = (string) ($data['scope'] ?? 'all');

                    $search = '';
                    $departmentIds = [];
                    $employeeCodes = [];
                    $filterBlockId = null;
                    $otFilter = 'all';
                    $employeeStatuses = [];
                    $includeZeroHoursInTotals = false;
                    $suffix = '';

                    if ($scope === 'filtered') {
                        $search = $this->search;
                        $departmentIds = filled($this->departmentId) ? [(int) $this->departmentId] : [];
                        $filterBlockId = filled($this->blockId) ? (int) $this->blockId : null;
                        $otFilter = $this->otFilter;
                        $employeeStatuses = $this->employeeStatuses;
                        $includeZeroHoursInTotals = ($this->otFilter === 'without_ot');
                        $suffix = $this->hasActiveSheetFilters() ? 'Filtered' : '';
                    } elseif ($scope === 'departments') {
                        $departmentIds = array_values(array_unique(array_filter(
                            array_map('intval', (array) ($data['department_ids'] ?? [])),
                            static fn (int $id): bool => $id > 0,
                        )));
                        $suffix = 'Departments';
                    } elseif ($scope === 'employees') {
                        $employeeCodes = array_values(array_unique(array_filter(
                            array_map('strval', (array) ($data['employee_codes'] ?? [])),
                            static fn (string $code): bool => trim($code) !== '',
                        )));
                        $includeZeroHoursInTotals = true;
                        $suffix = 'Selected';
                    }

                    $payload = OvertimeReportService::buildFilteredExportPayload(
                        report: $this->getOvertimeReport(),
                        user: $this->currentUser(),
                        format: $format,
                        search: $search,
                        departmentIds: $departmentIds,
                        employeeCodes: $employeeCodes,
                        filterBlockId: $filterBlockId,
                        otFilter: $otFilter,
                        employeeStatuses: $employeeStatuses,
                        includeZeroHoursInTotals: $includeZeroHoursInTotals,
                        filenameSuffix: $suffix,
                    );

                    if (empty($payload['rows'])) {
                        Notification::make()
                            ->title('No Employees to Export')
                            ->body('No matching employee records were found for the chosen format and filters.')
                            ->warning()
                            ->send();

                        return null;
                    }

                    return OvertimeReportService::streamXlsxPayload($payload);
                }),
        ];
    }

    /**
     * @return list<Carbon>
     */
    public function getPeriodDates(): array
    {
        return $this->getOvertimeReport()->getPeriodDates();
    }

    public function getDaysInMonth(): int
    {
        return count($this->getPeriodDates());
    }

    /**
     * @return list<string>
     */
    public function getSpecialDays(): array
    {
        if ($this->cachedSpecialDays === null) {
            [$monthStart, $monthEnd] = $this->getMonthDateRange();
            $this->cachedSpecialDays = OtSpecialDate::whereBetween('date', [$monthStart, $monthEnd])
                ->pluck('date')
                ->map(fn ($d): string => Carbon::parse($d)->toDateString())
                ->values()
                ->all();
        }

        return $this->cachedSpecialDays;
    }

    public function getBlocks(): Collection
    {
        if ($this->cachedBlocks === null) {
            $this->cachedBlocks = ! $this->canViewOtherBlocks()
                ? $this->getAccessibleBlocks()
                : OtBlock::where('is_active', true)->orderBy('sort_order')->get();
        }

        return $this->cachedBlocks;
    }

    public function getDepartments(): Collection
    {
        if ($this->cachedDepartments === null) {
            $excludedDeptIds = $this->currentUser()?->getOtExcludedDepartmentIds() ?? [];

            $query = Department::query()->orderBy('name');

            if (! empty($excludedDeptIds)) {
                $query->whereNotIn('id', $excludedDeptIds);
            }

            $this->cachedDepartments = $query->get(['id', 'name']);
        }

        return $this->cachedDepartments;
    }

    public function getEmployeesData(): array
    {
        $filterBlockId = filled($this->blockId) ? (int) $this->blockId : null;
        $scopedBlockIds = OvertimeReportService::resolveScopedBlockIds($this->currentUser(), $filterBlockId);

        $query = OvertimeReportService::buildFilteredEmployeesQuery(
            report: $this->getOvertimeReport(),
            user: $this->currentUser(),
            search: $this->search,
            departmentIds: filled($this->departmentId) ? [(int) $this->departmentId] : [],
            scopedBlockIds: $scopedBlockIds,
            filterBlockId: $filterBlockId,
            otFilter: $this->otFilter,
            employeeStatuses: $this->employeeStatuses,
        )
            ->with('department:id,name')
            ->select(['employee_code', 'name', 'department_id', 'join_date_formatted']);

        $total = (clone $query)->count();
        $totalPages = max(1, (int) ceil($total / $this->perPage));
        if ($this->page > $totalPages) {
            $this->page = $totalPages;
        }

        $items = $query
            ->forPage($this->page, $this->perPage)
            ->get();

        foreach ($items as $item) {
            $this->cachedEmployeesByCode[$item->employee_code] = $item;
        }

        return [
            'items' => $items,
            'total' => $total,
            'totalPages' => $totalPages,
        ];
    }

    public function getEntriesMap(array $employeeCodes): array
    {
        if (empty($employeeCodes)) {
            return [];
        }

        $visibleBlockIds = $this->getVisibleBlockIdsForReport();
        [$monthStart, $monthEnd] = $this->getMonthDateRange();
        $blockNamesById = $this->getBlockNamesById();

        $entriesQuery = DB::table('overtime_entries')
            ->select(['employee_id', 'ot_date', 'ot_block_id', 'hours', 'is_special_ot'])
            ->whereBetween('ot_date', [$monthStart, $monthEnd])
            ->whereIn('employee_id', $employeeCodes);

        if ($visibleBlockIds !== null) {
            $entriesQuery->whereIn('ot_block_id', $visibleBlockIds);
        }

        $map = [];
        foreach ($entriesQuery->get() as $entry) {
            $dateStr = substr((string) $entry->ot_date, 0, 10);
            $blockId = (int) $entry->ot_block_id;
            $emp = (string) $entry->employee_id;

            if (! isset($map[$emp])) {
                $map[$emp] = [
                    'normal' => 0.0,
                    'special' => 0.0,
                    'days' => [],
                ];
            }

            $hours = (float) $entry->hours;
            if ((bool) $entry->is_special_ot) {
                $map[$emp]['special'] += $hours;
            } else {
                $map[$emp]['normal'] += $hours;
            }

            $blockName = $blockNamesById[$blockId] ?? '?';
            $map[$emp]['days'][$dateStr][$blockName] = ($map[$emp]['days'][$dateStr][$blockName] ?? 0.0) + $hours;
        }

        return $map;
    }

    public function getAdjustmentsMap(array $employeeCodes): array
    {
        if (empty($employeeCodes)) {
            return [];
        }

        $user = $this->currentUser();
        $visibleBlockIds = $this->getVisibleBlockIdsForReport();
        $unblockedCreatorId = OvertimeReportService::resolveUnblockedCreatorUserId($user, $visibleBlockIds);

        $adjustmentsQuery = DB::table('overtime_adjustments')
            ->select(['employee_id', 'ot_type', 'hours'])
            ->where('overtime_report_id', $this->record->id)
            ->whereIn('employee_id', $employeeCodes);

        OvertimeReportService::applyAdjustmentVisibilityScope(
            query: $adjustmentsQuery,
            scopedBlockIds: $visibleBlockIds,
            unblockedCreatorUserId: $unblockedCreatorId,
        );

        $map = [];
        foreach ($adjustmentsQuery->get() as $adj) {
            $emp = (string) $adj->employee_id;
            if (! isset($map[$emp])) {
                $map[$emp] = [
                    'normal' => 0.0,
                    'special' => 0.0,
                    'normal_count' => 0,
                    'special_count' => 0,
                ];
            }

            $type = $adj->ot_type === 'special' ? 'special' : 'normal';
            $map[$emp][$type] += (float) $adj->hours;
            $map[$emp]["{$type}_count"]++;
        }

        return $map;
    }

    /**
     * Load detailed entries for the currently open cell modal only.
     *
     * @return list<array<string, mixed>>
     */
    public function getEditingCellEntries(): array
    {
        if (! $this->editingEmployeeCode || ! $this->editingDate) {
            return [];
        }

        $date = $this->editingDate;
        $visibleBlockIds = $this->getVisibleBlockIdsForReport();
        $blockNamesById = $this->getBlockNamesById();

        $query = OvertimeEntry::with('creator:id,name')
            ->select(['id', 'employee_id', 'ot_block_id', 'hours', 'created_by', 'created_at'])
            ->where('employee_id', $this->editingEmployeeCode)
            ->whereDate('ot_date', $date);

        if ($visibleBlockIds !== null) {
            $query->whereIn('ot_block_id', $visibleBlockIds);
        }

        return $query->get()->map(fn (OvertimeEntry $entry): array => [
            'id' => $entry->id,
            'ot_block_id' => $entry->ot_block_id,
            'block' => $blockNamesById[(int) $entry->ot_block_id] ?? '?',
            'hours' => (float) $entry->hours,
            'created_by_name' => $entry->creator?->name ?? 'System',
            'created_at' => $entry->created_at?->format('d M, Y h:i A') ?? '',
            'can_remove' => $this->canRemoveEntryRecord($entry->created_by, $entry->ot_block_id, $entry->employee_id),
        ])->all();
    }

    /**
     * Load detailed adjustments for the currently open adjustment modal only.
     *
     * @return list<array<string, mixed>>
     */
    public function getAdjustmentModalEntries(): array
    {
        if (! $this->adjEmployeeCode || ! $this->adjType) {
            return [];
        }

        $user = $this->currentUser();
        $visibleBlockIds = $this->getVisibleBlockIdsForReport();
        $unblockedCreatorId = OvertimeReportService::resolveUnblockedCreatorUserId($user, $visibleBlockIds);
        $blockNamesById = $this->getBlockNamesById();
        $otType = $this->adjType === 'special' ? 'special' : 'normal';

        $query = OvertimeAdjustment::with('creator:id,name')
            ->select(['id', 'employee_id', 'ot_block_id', 'adjustment_date', 'hours', 'remarks', 'created_by', 'created_at'])
            ->where('overtime_report_id', $this->record->id)
            ->where('employee_id', $this->adjEmployeeCode)
            ->where('ot_type', $otType)
            ->orderByRaw('COALESCE(adjustment_date, DATE(created_at)) DESC')
            ->orderBy('id', 'desc');

        OvertimeReportService::applyAdjustmentVisibilityScope(
            query: $query,
            scopedBlockIds: $visibleBlockIds,
            unblockedCreatorUserId: $unblockedCreatorId,
        );

        return $query->get()->map(fn (OvertimeAdjustment $adj): array => [
            'id' => $adj->id,
            'ot_block_id' => $adj->ot_block_id,
            'date' => $adj->adjustment_date?->format('d M, Y'),
            'block' => $adj->ot_block_id ? ($blockNamesById[(int) $adj->ot_block_id] ?? null) : null,
            'hours' => (float) $adj->hours,
            'remarks' => (string) ($adj->remarks ?? ''),
            'created_by_name' => $adj->creator?->name ?? 'System',
            'created_at' => $adj->created_at?->format('d M, Y h:i A') ?? '',
            'can_remove' => $this->canRemoveEntryRecord($adj->created_by, $adj->ot_block_id, $adj->employee_id),
        ])->all();
    }

    public function openCell(string $employeeCode, string $employeeName, string $date): void
    {
        if ($this->isEmployeeExcluded($employeeCode)) {
            return;
        }

        $this->editingEmployeeCode = $employeeCode;
        $this->editingEmployeeName = $employeeName;
        $this->editingDate = $date;
        $this->newBlockId = $this->resolveDefaultBlockId();
        $this->newHours = '';
    }

    public function closeCell(): void
    {
        $this->editingEmployeeCode = null;
        $this->editingEmployeeName = null;
        $this->editingDate = null;
        $this->newHours = '';
    }

    public function addCellEntry(): void
    {
        if ($this->abortIfSheetLocked()) {
            return;
        }

        if (! $this->canEnterOtValues() || ! $this->editingEmployeeCode || ! $this->editingDate || ! $this->canAccessBlock($this->newBlockId) || $this->isEmployeeExcluded($this->editingEmployeeCode)) {
            return;
        }

        $hours = (float) $this->newHours;
        if ($hours <= 0 || $hours > 24) {
            return;
        }

        $date = $this->editingDate;

        $joinError = $this->getEmployeeJoiningErrorForDate($this->editingEmployeeCode, $date);
        if ($joinError !== null) {
            Notification::make()
                ->title('OT Entry Disabled')
                ->body($joinError)
                ->danger()
                ->send();

            return;
        }

        OvertimeEntry::create([
            'employee_id' => $this->editingEmployeeCode,
            'ot_date' => $date,
            'ot_block_id' => $this->newBlockId,
            'hours' => $hours,
        ]);

        $this->closeCell();
    }

    public function deleteCellEntry(int $entryId): void
    {
        if ($this->abortIfSheetLocked()) {
            return;
        }

        $entry = OvertimeEntry::query()->find($entryId);
        if (! $entry || ! $this->canRemoveEntryRecord($entry->created_by, $entry->ot_block_id, $entry->employee_id)) {
            return;
        }

        $entry->delete();
    }

    public function openAdjustment(string $employeeCode, string $employeeName, string $type): void
    {
        if ($this->isEmployeeExcluded($employeeCode)) {
            return;
        }

        $employee = $this->findEmployeeForOt($employeeCode);
        $joinDate = $employee?->getJoinDate();
        $today = now()->startOfDay();
        $isSuperAdmin = $this->currentUser()?->isSuperAdmin() ?? false;
        $defaultAdjDate = (! $isSuperAdmin && $joinDate && $today->lt($joinDate))
            ? $joinDate->toDateString()
            : $today->toDateString();

        $this->adjEmployeeCode = $employeeCode;
        $this->adjEmployeeName = $employeeName;
        $this->adjType = $type === 'special' ? 'special' : 'normal';
        $this->adjIncludeDate = false;
        $this->adjDate = $defaultAdjDate;
        $this->adjBlockId = $this->resolveDefaultBlockId();
        $this->adjHours = '';
        $this->adjRemarks = '';
    }

    public function closeAdjustment(): void
    {
        $this->adjEmployeeCode = null;
        $this->adjEmployeeName = null;
        $this->adjType = null;
        $this->adjIncludeDate = false;
        $this->adjDate = '';
        $this->adjBlockId = null;
        $this->adjHours = '';
        $this->adjRemarks = '';
    }

    public function addAdjustmentEntry(): void
    {
        if ($this->abortIfSheetLocked()) {
            return;
        }

        if (! $this->canEnterOtValues() || ! $this->adjEmployeeCode || ! $this->adjType || $this->isEmployeeExcluded($this->adjEmployeeCode)) {
            return;
        }

        $adjustmentDate = $this->adjIncludeDate ? trim($this->adjDate) : null;
        if ($this->adjIncludeDate && blank($adjustmentDate)) {
            Notification::make()
                ->title('OT Date Required')
                ->body('Please select an OT Date or turn off "Include OT Date" to save without a date.')
                ->warning()
                ->send();

            return;
        }

        $employee = $this->findEmployeeForOt($this->adjEmployeeCode);
        $adjError = $employee?->getOtAdjustmentEligibilityError(
            adjustmentDate: $adjustmentDate,
            reportYear: (int) $this->record->year,
            reportMonth: (int) $this->record->month,
            user: $this->currentUser(),
        );
        if ($adjError !== null) {
            Notification::make()
                ->title('OT Adjustment Disabled')
                ->body($adjError)
                ->danger()
                ->send();

            return;
        }

        if ($this->adjBlockId && ! $this->canAccessBlock($this->adjBlockId)) {
            return;
        }

        $hours = (float) $this->adjHours;
        if ($hours == 0.0 || abs($hours) > 500) {
            return;
        }

        OvertimeAdjustment::create([
            'overtime_report_id' => $this->record->id,
            'employee_id' => $this->adjEmployeeCode,
            'ot_type' => $this->adjType === 'special' ? 'special' : 'normal',
            'adjustment_date' => $adjustmentDate,
            'ot_block_id' => $this->adjBlockId ?: null,
            'hours' => $hours,
            'remarks' => trim($this->adjRemarks) ?: null,
        ]);

        $this->adjHours = '';
        $this->adjRemarks = '';
    }

    public function deleteAdjustmentEntry(int $adjustmentId): void
    {
        if ($this->abortIfSheetLocked()) {
            return;
        }

        $adjustment = OvertimeAdjustment::query()
            ->where('id', $adjustmentId)
            ->where('overtime_report_id', $this->record->id)
            ->first();

        if (! $adjustment || ! $this->canRemoveEntryRecord($adjustment->created_by, $adjustment->ot_block_id, $adjustment->employee_id)) {
            return;
        }

        $adjustment->delete();
    }
}
