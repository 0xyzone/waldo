<?php

namespace App\Filament\Resources\OvertimeReports\Pages;

use App\Filament\Resources\OvertimeReports\OvertimeReportResource;
use App\Models\Department;
use App\Models\Employee;
use App\Models\OtBlock;
use App\Models\OtBlockHotkey;
use App\Models\OtSpecialDate;
use App\Models\OvertimeAdjustment;
use App\Models\OvertimeEntry;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Renderless;

class ViewOvertimeReport extends ViewRecord
{
    protected static string $resource = OvertimeReportResource::class;

    protected string $view = 'filament.resources.overtime-reports.pages.view-overtime-report';

    public string $search = '';

    public string $departmentId = '';

    public string $blockId = '';

    public string $otFilter = 'all';

    public ?int $activeBlockId = null;

    public int $page = 1;

    public int $perPage = 50;

    public ?string $editingEmployeeCode = null;

    public ?string $editingEmployeeName = null;

    public ?int $editingDay = null;

    public ?int $newBlockId = null;

    public string $newHours = '';

    public ?string $adjEmployeeCode = null;

    public ?string $adjEmployeeName = null;

    public ?string $adjType = null;

    public string $adjDate = '';

    public ?int $adjBlockId = null;

    public string $adjHours = '';

    public string $adjRemarks = '';

    public function canEnterOtValues(): bool
    {
        return OvertimeReportResource::canShield('EnterOtValues');
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->activeBlockId = $this->canEnterOtValues()
            ? ($this->getAccessibleBlockIds()[0] ?? null)
            : null;
    }

    private function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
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
        return OtBlock::accessibleQueryFor($this->currentUser())->get();
    }

    /**
     * @var list<int>|null
     */
    protected ?array $cachedAssignedBlockIdsAll = null;

    protected ?bool $cachedCanEnterOt = null;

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

        $this->cachedCanEnterOt ??= $this->canEnterOtValues();
        if (! $this->cachedCanEnterOt) {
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

    protected function isEmployeeExcluded(?string $employeeCode): bool
    {
        $user = $this->currentUser();

        if (! $user) {
            return true;
        }

        return $user->isEmployeeExcludedFromOt($employeeCode);
    }

    public function saveInlineCell(string $employeeCode, int $day, string $value, ?int $blockId = null): void
    {
        $targetBlockId = $blockId ?: $this->activeBlockId;
        if (! $this->canEnterOtValues() || ! $this->canAccessBlock($targetBlockId) || $this->isEmployeeExcluded($employeeCode)) {
            return;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || (float) $trimmed <= 0) {
            return;
        }

        $hours = min(24.0, (float) $trimmed);
        $date = Carbon::create($this->record->year, $this->record->month, $day)->toDateString();

        OvertimeEntry::create([
            'employee_id' => $employeeCode,
            'ot_date' => $date,
            'ot_block_id' => $targetBlockId,
            'hours' => $hours,
        ]);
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

    public function resetFilters(): void
    {
        $this->search = '';
        $this->departmentId = '';
        $this->blockId = '';
        $this->otFilter = 'all';
        $this->page = 1;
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

    public function getTitle(): string
    {
        return 'OT Sheet — '.Carbon::create($this->record->year, $this->record->month, 1)->format('F Y');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printBlockwise')
                ->label('Print Block-wise OT')
                ->icon('heroicon-o-printer')
                ->color('info')
                ->url(fn () => route('overtime.reports.print-blockwise', $this->record), shouldOpenInNewTab: true)
                ->visible(fn (): bool => $this->currentUser()?->hasRole(['super_admin', 'HR', 'Finance']) ?? false),
            ActionGroup::make([
                Action::make('exportFullExcel')
                    ->label('Full OT Report (.xlsx)')
                    ->icon('heroicon-o-table-cells')
                    ->url(fn (): string => route('overtime.reports.export-excel', $this->record)),
                Action::make('exportTotalsExcel')
                    ->label('Totals Only (.xlsx)')
                    ->icon('heroicon-o-document-chart-bar')
                    ->url(fn (): string => route('overtime.reports.export-totals-excel', $this->record)),
            ])
                ->label('Download Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->visible(fn (): bool => $this->currentUser()?->hasRole(['super_admin', 'HR', 'Finance']) ?? false)
                ->button(),
        ];
    }

    public function getDaysInMonth(): int
    {
        return Carbon::create($this->record->year, $this->record->month, 1)->daysInMonth;
    }

    public function getSpecialDays(): array
    {
        return OtSpecialDate::whereMonth('date', $this->record->month)
            ->whereYear('date', $this->record->year)
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->day)
            ->toArray();
    }

    public function getBlocks(): Collection
    {
        if (! $this->canViewOtherBlocks()) {
            return $this->getAccessibleBlocks();
        }

        return OtBlock::where('is_active', true)->orderBy('sort_order')->get();
    }

    public function getDepartments(): Collection
    {
        $excludedDeptIds = $this->currentUser()?->getOtExcludedDepartmentIds() ?? [];

        $query = Department::query()->orderBy('name');

        if (! empty($excludedDeptIds)) {
            $query->whereNotIn('id', $excludedDeptIds);
        }

        return $query->get(['id', 'name']);
    }

    public function getEmployeesData(): array
    {
        $query = Employee::with('department:id,name')
            ->select(['employee_code', 'name', 'department_id'])
            ->visibleForOtUser($this->currentUser())
            // ->where('employee_status', 'active')
            ->orderByRaw("CAST(REPLACE(UPPER(employee_code), 'CWD', '') AS UNSIGNED) ASC")
            ->orderBy('employee_code');

        if (filled($this->search)) {
            $raw = trim($this->search);
            $term = '%'.$raw.'%';
            $query->where(function ($q) use ($term, $raw): void {
                $q->where('employee_code', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhereHas('department', fn ($dq) => $dq->where('name', 'like', $term));

                if (ctype_digit($raw)) {
                    $q->orWhere('employee_code', 'like', '%CWD'.$raw.'%');
                }
            });
        }

        if (filled($this->departmentId)) {
            $query->where('department_id', (int) $this->departmentId);
        }

        $visibleBlockIds = $this->getVisibleBlockIdsForReport();

        if (filled($this->blockId)) {
            $selectedBlockId = (int) $this->blockId;
            if ($visibleBlockIds !== null && ! in_array($selectedBlockId, $visibleBlockIds, true)) {
                $query->whereRaw('1 = 0');
            } else {
                $empCodesWithBlock = OvertimeEntry::whereMonth('ot_date', $this->record->month)
                    ->whereYear('ot_date', $this->record->year)
                    ->where('ot_block_id', $selectedBlockId)
                    ->distinct()
                    ->pluck('employee_id');

                $empCodesWithAdjBlock = OvertimeAdjustment::where('overtime_report_id', $this->record->id)
                    ->where('ot_block_id', $selectedBlockId)
                    ->distinct()
                    ->pluck('employee_id');

                $query->whereIn('employee_code', $empCodesWithBlock->merge($empCodesWithAdjBlock)->unique()->toArray());
            }
        }

        if ($this->otFilter !== 'all') {
            $otEntryQuery = OvertimeEntry::whereMonth('ot_date', $this->record->month)
                ->whereYear('ot_date', $this->record->year);

            $otAdjQuery = OvertimeAdjustment::where('overtime_report_id', $this->record->id);

            if ($visibleBlockIds !== null) {
                $otEntryQuery->whereIn('ot_block_id', $visibleBlockIds);
                $otAdjQuery->whereIn('ot_block_id', $visibleBlockIds);
            }

            $empCodesWithOt = $otEntryQuery->distinct()->pluck('employee_id');
            $empCodesWithAdj = $otAdjQuery->distinct()->pluck('employee_id');

            $mergedOtCodes = $empCodesWithOt->merge($empCodesWithAdj)->unique()->toArray();

            if ($this->otFilter === 'with_ot') {
                $query->whereIn('employee_code', $mergedOtCodes);
            } elseif ($this->otFilter === 'without_ot') {
                $query->whereNotIn('employee_code', $mergedOtCodes);
            }
        }

        $total = (clone $query)->count();
        $totalPages = max(1, (int) ceil($total / $this->perPage));
        if ($this->page > $totalPages) {
            $this->page = $totalPages;
        }

        $items = $query
            ->forPage($this->page, $this->perPage)
            ->get();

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

        $entriesQuery = OvertimeEntry::with(['block:id,name', 'creator:id,name'])
            ->whereMonth('ot_date', $this->record->month)
            ->whereYear('ot_date', $this->record->year)
            ->whereIn('employee_id', $employeeCodes);

        if ($visibleBlockIds !== null) {
            $entriesQuery->whereIn('ot_block_id', $visibleBlockIds);
        }

        $entries = $entriesQuery->get();

        $map = [];
        foreach ($entries as $entry) {
            $day = $entry->ot_date->day;
            $map[$entry->employee_id][$day][] = [
                'id' => $entry->id,
                'ot_block_id' => $entry->ot_block_id,
                'block' => $entry->block?->name ?? '?',
                'hours' => (float) $entry->hours,
                'is_special_ot' => (bool) $entry->is_special_ot,
                'created_by' => $entry->created_by,
                'created_by_name' => $entry->creator?->name ?? 'System',
                'created_at' => $entry->created_at?->format('d M, Y h:i A') ?? '',
                'can_remove' => $this->canRemoveEntryRecord($entry->created_by, $entry->ot_block_id, $entry->employee_id),
            ];
        }

        return $map;
    }

    public function getAdjustmentsMap(array $employeeCodes): array
    {
        if (empty($employeeCodes)) {
            return [];
        }

        $visibleBlockIds = $this->getVisibleBlockIdsForReport();

        $adjustmentsQuery = OvertimeAdjustment::with(['block:id,name', 'creator:id,name'])
            ->where('overtime_report_id', $this->record->id)
            ->whereIn('employee_id', $employeeCodes);

        if ($visibleBlockIds !== null) {
            $adjustmentsQuery->whereIn('ot_block_id', $visibleBlockIds);
        }

        $adjustments = $adjustmentsQuery
            ->orderBy('adjustment_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $map = [];
        foreach ($adjustments as $adj) {
            $emp = $adj->employee_id;
            if (! isset($map[$emp])) {
                $map[$emp] = [
                    'normal' => 0.0,
                    'special' => 0.0,
                    'normal_entries' => [],
                    'special_entries' => [],
                ];
            }

            $type = $adj->ot_type === 'special' ? 'special' : 'normal';
            $hours = (float) $adj->hours;
            $map[$emp][$type] += $hours;
            $map[$emp]["{$type}_entries"][] = [
                'id' => $adj->id,
                'ot_block_id' => $adj->ot_block_id,
                'date' => $adj->adjustment_date?->format('d M, Y') ?? '—',
                'block' => $adj->block?->name,
                'hours' => $hours,
                'remarks' => (string) ($adj->remarks ?? ''),
                'created_by' => $adj->created_by,
                'created_by_name' => $adj->creator?->name ?? 'System',
                'created_at' => $adj->created_at?->format('d M, Y h:i A') ?? '',
                'can_remove' => $this->canRemoveEntryRecord($adj->created_by, $adj->ot_block_id, $adj->employee_id),
            ];
        }

        return $map;
    }

    public function openCell(string $employeeCode, string $employeeName, int $day): void
    {
        if ($this->isEmployeeExcluded($employeeCode)) {
            return;
        }

        $this->editingEmployeeCode = $employeeCode;
        $this->editingEmployeeName = $employeeName;
        $this->editingDay = $day;
        $this->newBlockId = $this->getAccessibleBlockIds()[0] ?? null;
        $this->newHours = '';
    }

    public function closeCell(): void
    {
        $this->editingEmployeeCode = null;
        $this->editingEmployeeName = null;
        $this->editingDay = null;
        $this->newHours = '';
    }

    public function addCellEntry(): void
    {
        if (! $this->canEnterOtValues() || ! $this->editingEmployeeCode || ! $this->editingDay || ! $this->canAccessBlock($this->newBlockId) || $this->isEmployeeExcluded($this->editingEmployeeCode)) {
            return;
        }

        $hours = (float) $this->newHours;
        if ($hours <= 0 || $hours > 24) {
            return;
        }

        $date = Carbon::create($this->record->year, $this->record->month, $this->editingDay)->toDateString();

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

        $this->adjEmployeeCode = $employeeCode;
        $this->adjEmployeeName = $employeeName;
        $this->adjType = $type === 'special' ? 'special' : 'normal';
        $this->adjDate = now()->toDateString();
        $this->adjBlockId = null;
        $this->adjHours = '';
        $this->adjRemarks = '';
    }

    public function closeAdjustment(): void
    {
        $this->adjEmployeeCode = null;
        $this->adjEmployeeName = null;
        $this->adjType = null;
        $this->adjDate = '';
        $this->adjBlockId = null;
        $this->adjHours = '';
        $this->adjRemarks = '';
    }

    public function addAdjustmentEntry(): void
    {
        if (! $this->canEnterOtValues() || ! $this->adjEmployeeCode || ! $this->adjType || $this->isEmployeeExcluded($this->adjEmployeeCode)) {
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
            'adjustment_date' => filled($this->adjDate) ? $this->adjDate : null,
            'ot_block_id' => $this->adjBlockId ?: null,
            'hours' => $hours,
            'remarks' => trim($this->adjRemarks) ?: null,
        ]);

        $this->adjHours = '';
        $this->adjRemarks = '';
    }

    public function deleteAdjustmentEntry(int $adjustmentId): void
    {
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
