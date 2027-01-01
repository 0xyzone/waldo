<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\OtBlock;
use App\Models\OtSpecialDate;
use App\Models\OvertimeAdjustment;
use App\Models\OvertimeEntry;
use App\Models\OvertimeReport;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilderContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OvertimeReportService
{
    /**
     * Resolve effective OT block IDs visible for queries or exports.
     * Returns null when unrestricted across all blocks, or an array of allowed block IDs.
     *
     * @return list<int>|null
     */
    public static function resolveScopedBlockIds(?User $user, ?int $filterBlockId = null): ?array
    {
        $visibleBlockIds = ($user && $user->canViewOtherOtBlocks())
            ? null
            : ($user ? OtBlock::accessibleIdsFor($user, requireActive: false) : []);

        if ($filterBlockId !== null) {
            if ($visibleBlockIds !== null && ! in_array($filterBlockId, $visibleBlockIds, true)) {
                return [];
            }

            return [$filterBlockId];
        }

        return $visibleBlockIds;
    }

    /**
     * Resolve whether a block-scoped query should also include unblocked (`ot_block_id IS NULL`)
     * adjustments created by the given user.
     *
     * Unrestricted users already see unblocked rows. When an explicit block filter is active,
     * only adjustments belonging to that selected block should match.
     *
     * @param  list<int>|null  $scopedBlockIds
     */
    public static function resolveUnblockedCreatorUserId(?User $user, ?array $scopedBlockIds, ?int $filterBlockId = null): ?int
    {
        if (! $user || $scopedBlockIds === null || $filterBlockId !== null) {
            return null;
        }

        return (int) $user->getKey();
    }

    /**
     * Scope an `overtime_adjustments` query to visible OT blocks while preserving unblocked
     * (`ot_block_id IS NULL`) adjustments created by the current user when applicable.
     *
     * @param  list<int>|null  $scopedBlockIds
     */
    public static function applyAdjustmentVisibilityScope(
        QueryBuilderContract $query,
        ?array $scopedBlockIds,
        ?int $unblockedCreatorUserId = null,
        string $tablePrefix = '',
    ): void {
        if ($scopedBlockIds === null) {
            return;
        }

        $blockColumn = $tablePrefix !== '' ? "{$tablePrefix}.ot_block_id" : 'ot_block_id';
        $creatorColumn = $tablePrefix !== '' ? "{$tablePrefix}.created_by" : 'created_by';

        if ($unblockedCreatorUserId === null) {
            if ($scopedBlockIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn($blockColumn, $scopedBlockIds);
            }

            return;
        }

        $query->where(function (QueryBuilderContract $q) use ($scopedBlockIds, $unblockedCreatorUserId, $blockColumn, $creatorColumn): void {
            if ($scopedBlockIds !== []) {
                $q->whereIn($blockColumn, $scopedBlockIds);
            } else {
                $q->whereRaw('1 = 0');
            }

            $q->orWhere(function (QueryBuilderContract $uq) use ($unblockedCreatorUserId, $blockColumn, $creatorColumn): void {
                $uq->whereNull($blockColumn)
                    ->where($creatorColumn, $unblockedCreatorUserId);
            });
        });
    }

    /**
     * Build a shared Employee query honoring OT visibility rules and optional filters.
     *
     * @param  list<int>  $departmentIds
     * @param  list<string>  $employeeCodes
     * @param  list<string>  $employeeStatuses
     * @param  list<int>|null  $scopedBlockIds
     */
    public static function buildFilteredEmployeesQuery(
        OvertimeReport $report,
        ?User $user,
        string $search = '',
        array $departmentIds = [],
        array $employeeCodes = [],
        ?array $scopedBlockIds = null,
        ?int $filterBlockId = null,
        string $otFilter = 'all',
        array $employeeStatuses = [],
    ): Builder {
        [$periodStart, $periodEnd] = $report->getPeriodRange();
        $monthStart = $periodStart->toDateString();
        $monthEnd = $periodEnd->toDateString();

        $query = Employee::query()
            ->visibleForOtUser($user)
            ->orderByRaw("CAST(REPLACE(UPPER(employee_code), 'CWD', '') AS UNSIGNED) ASC")
            ->orderBy('employee_code');

        if (filled($search)) {
            $raw = trim($search);
            $term = '%'.$raw.'%';
            $query->where(function (Builder $q) use ($term, $raw): void {
                $q->where('employee_code', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhereHas('department', fn (Builder $dq): Builder => $dq->where('name', 'like', $term));

                if (ctype_digit($raw)) {
                    $q->orWhere('employee_code', 'like', '%CWD'.$raw.'%');
                }
            });
        }

        $cleanDepartmentIds = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => (int) $id, $departmentIds),
            static fn (int $id): bool => $id > 0,
        )));
        if ($cleanDepartmentIds !== []) {
            $query->whereIn('department_id', $cleanDepartmentIds);
        }

        $cleanEmployeeCodes = array_values(array_unique(array_filter(
            array_map(static fn ($code): string => trim((string) $code), $employeeCodes),
            static fn (string $code): bool => $code !== '',
        )));
        if ($cleanEmployeeCodes !== []) {
            $query->whereIn('employee_code', $cleanEmployeeCodes);
        }

        if ($employeeStatuses !== []) {
            $statuses = [];
            foreach ($employeeStatuses as $status) {
                $statuses[] = $status;
                if ($status === 'Resigning This Month') {
                    $statuses[] = 'Resigning this month';
                }
            }
            $query->whereIn('employee_status', array_values(array_unique($statuses)));
        }

        $unblockedCreatorId = self::resolveUnblockedCreatorUserId($user, $scopedBlockIds, $filterBlockId);

        $applyOtExists = function (Builder $sub) use ($report, $monthStart, $monthEnd, $scopedBlockIds, $unblockedCreatorId): void {
            $sub->whereExists(function ($eq) use ($monthStart, $monthEnd, $scopedBlockIds): void {
                $eq->selectRaw('1')
                    ->from('overtime_entries')
                    ->whereColumn('overtime_entries.employee_id', 'employees.employee_code')
                    ->whereBetween('overtime_entries.ot_date', [$monthStart, $monthEnd]);

                if ($scopedBlockIds !== null) {
                    if ($scopedBlockIds === []) {
                        $eq->whereRaw('1 = 0');
                    } else {
                        $eq->whereIn('overtime_entries.ot_block_id', $scopedBlockIds);
                    }
                }
            })->orWhereExists(function ($aq) use ($report, $scopedBlockIds, $unblockedCreatorId): void {
                $aq->selectRaw('1')
                    ->from('overtime_adjustments')
                    ->whereColumn('overtime_adjustments.employee_id', 'employees.employee_code')
                    ->where('overtime_adjustments.overtime_report_id', $report->id);

                self::applyAdjustmentVisibilityScope(
                    query: $aq,
                    scopedBlockIds: $scopedBlockIds,
                    unblockedCreatorUserId: $unblockedCreatorId,
                    tablePrefix: 'overtime_adjustments',
                );
            });
        };

        if ($filterBlockId !== null) {
            if ($scopedBlockIds === []) {
                $query->whereRaw('1 = 0');
            } elseif ($otFilter === 'without_ot') {
                $query->whereNot($applyOtExists);
            } else {
                // When filtering by a specific block ('all' or 'with_ot'), show staff with entries/adjustments in that block
                $query->where($applyOtExists);
            }
        } elseif ($otFilter === 'with_ot') {
            $query->where($applyOtExists);
        } elseif ($otFilter === 'without_ot') {
            $query->whereNot($applyOtExists);
        }

        return $query;
    }

    /**
     * Export either the Full Daily OT Sheet or Totals Only XLSX workbook for a report.
     *
     * @param  'full'|'totals'  $format
     * @param  list<int>  $departmentIds
     * @param  list<string>  $employeeCodes
     * @param  list<string>  $employeeStatuses
     */
    public static function buildFilteredExportPayload(
        OvertimeReport $report,
        ?User $user,
        string $format = 'full',
        string $search = '',
        array $departmentIds = [],
        array $employeeCodes = [],
        ?int $filterBlockId = null,
        string $otFilter = 'all',
        array $employeeStatuses = [],
        bool $includeZeroHoursInTotals = false,
        string $filenameSuffix = '',
    ): array {
        $scopedBlockIds = self::resolveScopedBlockIds($user, $filterBlockId);
        $unblockedCreatorId = self::resolveUnblockedCreatorUserId($user, $scopedBlockIds, $filterBlockId);

        $employees = self::buildFilteredEmployeesQuery(
            report: $report,
            user: $user,
            search: $search,
            departmentIds: $departmentIds,
            employeeCodes: $employeeCodes,
            scopedBlockIds: $scopedBlockIds,
            filterBlockId: $filterBlockId,
            otFilter: $otFilter,
            employeeStatuses: $employeeStatuses,
        )
            ->with(['department:id,name', 'designation:id,name'])
            ->get([
                'employee_code',
                'name',
                'department_id',
                'designation_id',
            ]);

        $targetCodes = $employees->pluck('employee_code')->all();

        [$periodStart, $periodEnd] = $report->getPeriodRange();
        $periodDates = $report->getPeriodDates();
        $daysInPeriod = count($periodDates);

        $entriesMap = [];
        $adjustmentsByEmp = collect();
        $specialDates = [];

        if ($targetCodes !== [] && ($scopedBlockIds !== [] || $unblockedCreatorId !== null)) {
            if ($scopedBlockIds !== []) {
                $entriesQuery = OvertimeEntry::with('block:id,name')
                    ->whereBetween('ot_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
                    ->whereIn('employee_id', $targetCodes);

                if ($scopedBlockIds !== null) {
                    $entriesQuery->whereIn('ot_block_id', $scopedBlockIds);
                }

                foreach ($entriesQuery->get() as $entry) {
                    $dateStr = $entry->ot_date->toDateString();
                    $entriesMap[$entry->employee_id][$dateStr][] = $entry;
                }
            }

            $adjustmentsQuery = OvertimeAdjustment::with('block:id,name')
                ->where('overtime_report_id', $report->id)
                ->whereIn('employee_id', $targetCodes);

            self::applyAdjustmentVisibilityScope(
                query: $adjustmentsQuery,
                scopedBlockIds: $scopedBlockIds,
                unblockedCreatorUserId: $unblockedCreatorId,
            );

            $adjustmentsByEmp = $adjustmentsQuery->get()->groupBy('employee_id');

            $specialDates = OtSpecialDate::whereBetween('date', [$periodStart->toDateString(), $periodEnd->toDateString()])
                ->pluck('date')
                ->map(fn ($d): string => Carbon::parse($d)->toDateString())
                ->all();
        }

        $periodSlug = Carbon::create($report->year, $report->month, 1)->format('Y_m_F');
        $cleanSuffix = $filenameSuffix !== '' ? '_'.Str::slug($filenameSuffix, '_') : '';

        if ($format === 'blockwise') {
            return self::buildBlockwiseExportPayload(
                report: $report,
                employees: $employees,
                entriesMap: $entriesMap,
                adjustmentsByEmp: $adjustmentsByEmp,
                scopedBlockIds: $scopedBlockIds,
                includeZeroHours: $includeZeroHoursInTotals,
                periodSlug: $periodSlug,
                cleanSuffix: $cleanSuffix,
            );
        }

        if ($format === 'totals') {
            $headers = [
                'Employee Code',
                'Name',
                'Department',
                'Designation',
                'Normal OT (x1.5)',
                'Special OT (x2)',
            ];

            $rows = [];
            foreach ($employees as $emp) {
                $normal = 0.0;
                $special = 0.0;

                foreach ($entriesMap[$emp->employee_code] ?? [] as $dayItems) {
                    foreach ($dayItems as $item) {
                        $hrs = (float) $item->hours;
                        if ($item->is_special_ot) {
                            $special += $hrs;
                        } else {
                            $normal += $hrs;
                        }
                    }
                }

                $empAdjs = $adjustmentsByEmp->get($emp->employee_code, collect());
                $normalAdj = (float) $empAdjs->where('ot_type', 'normal')->sum('hours');
                $specialAdj = (float) $empAdjs->where('ot_type', 'special')->sum('hours');

                $netNormal = round($normal + $normalAdj, 2);
                $netSpecial = round($special + $specialAdj, 2);

                if (! $includeZeroHoursInTotals && $netNormal == 0.0 && $netSpecial == 0.0) {
                    continue;
                }

                $rows[] = [
                    $emp->employee_code,
                    $emp->name,
                    $emp->department?->name ?? '',
                    $emp->designation?->name ?? '',
                    $netNormal,
                    $netSpecial,
                ];
            }

            return [
                'filename' => "OT_Totals_{$periodSlug}{$cleanSuffix}.xlsx",
                'headers' => $headers,
                'rows' => $rows,
                'columnWidths' => [
                    1 => 16.0,
                    2 => 26.0,
                    3 => 22.0,
                    4 => 24.0,
                    5 => 18.0,
                    6 => 18.0,
                ],
                'numericColumnIndexes' => [4, 5],
                'boldNumericColumnIndexes' => [],
            ];
        }

        $headers = ['Employee Code', 'Name', 'Department', 'Designation'];
        foreach ($periodDates as $dateObj) {
            $dateStr = $dateObj->toDateString();
            $label = $dateObj->month !== (int) $report->month ? $dateObj->format('d M') : $dateObj->format('d');
            if (in_array($dateStr, $specialDates, true)) {
                $label .= ' (x2)';
            }
            $headers[] = $label;
        }
        $headers[] = 'Normal Adj.';
        $headers[] = 'Normal OT (x1.5)';
        $headers[] = 'Special Adj.';
        $headers[] = 'Special OT (x2)';
        $headers[] = 'Total OT';
        $headers[] = 'Block Breakdown';

        $rows = [];
        foreach ($employees as $emp) {
            $row = [
                $emp->employee_code,
                $emp->name,
                $emp->department?->name ?? '',
                $emp->designation?->name ?? '',
            ];

            $normal = 0.0;
            $special = 0.0;
            $blockTotals = [];

            foreach ($periodDates as $dateObj) {
                $dayItems = $entriesMap[$emp->employee_code][$dateObj->toDateString()] ?? [];
                if ($dayItems === []) {
                    $row[] = '';

                    continue;
                }

                $parts = [];
                foreach ($dayItems as $item) {
                    $hrs = (float) $item->hours;
                    $blk = $item->block?->name ?? '?';
                    $parts[] = rtrim(rtrim(number_format($hrs, 2), '0'), '.')."({$blk})";
                    $blockTotals[$blk] = ($blockTotals[$blk] ?? 0.0) + $hrs;

                    if ($item->is_special_ot) {
                        $special += $hrs;
                    } else {
                        $normal += $hrs;
                    }
                }
                $row[] = implode(', ', $parts);
            }

            $empAdjs = $adjustmentsByEmp->get($emp->employee_code, collect());
            $normalAdj = (float) $empAdjs->where('ot_type', 'normal')->sum('hours');
            $specialAdj = (float) $empAdjs->where('ot_type', 'special')->sum('hours');

            foreach ($empAdjs as $adj) {
                if ($adj->ot_block_id) {
                    $blk = $adj->block?->name ?? '?';
                    $blockTotals[$blk] = ($blockTotals[$blk] ?? 0.0) + (float) $adj->hours;
                }
            }

            $netNormal = $normal + $normalAdj;
            $netSpecial = $special + $specialAdj;

            $row[] = round($normalAdj, 2);
            $row[] = round($netNormal, 2);
            $row[] = round($specialAdj, 2);
            $row[] = round($netSpecial, 2);
            $row[] = round($netNormal + $netSpecial, 2);
            $row[] = collect($blockTotals)
                ->map(fn ($h, $b): string => "{$b}: ".rtrim(rtrim(number_format($h, 2), '0'), '.').'h')
                ->implode(' | ');

            $rows[] = $row;
        }

        $columnWidths = [
            1 => 15.0,
            2 => 24.0,
            3 => 20.0,
            4 => 22.0,
        ];
        for ($col = 5; $col <= 4 + $daysInPeriod; $col++) {
            $columnWidths[$col] = 11.0;
        }
        $summaryStart = 4 + $daysInPeriod;
        $columnWidths[$summaryStart + 1] = 13.0;
        $columnWidths[$summaryStart + 2] = 16.0;
        $columnWidths[$summaryStart + 3] = 13.0;
        $columnWidths[$summaryStart + 4] = 15.0;
        $columnWidths[$summaryStart + 5] = 13.0;
        $columnWidths[$summaryStart + 6] = 28.0;

        return [
            'filename' => "OT_Report_{$periodSlug}{$cleanSuffix}.xlsx",
            'headers' => $headers,
            'rows' => $rows,
            'columnWidths' => $columnWidths,
            'numericColumnIndexes' => [$summaryStart, $summaryStart + 1, $summaryStart + 2, $summaryStart + 3],
            'boldNumericColumnIndexes' => [$summaryStart + 4],
        ];
    }

    /**
     * Build a two-sheet Block-wise OT XLSX payload (Block-wise Totals + Employee Breakdown).
     *
     * @param  Collection<int, Employee>  $employees
     * @param  array<string, array<string, list<OvertimeEntry>>>  $entriesMap
     * @param  Collection<string, Collection<int, OvertimeAdjustment>>  $adjustmentsByEmp
     * @param  list<int>|null  $scopedBlockIds
     * @return array<string, mixed>
     */
    protected static function buildBlockwiseExportPayload(
        OvertimeReport $report,
        Collection $employees,
        array $entriesMap,
        Collection $adjustmentsByEmp,
        ?array $scopedBlockIds,
        bool $includeZeroHours,
        string $periodSlug,
        string $cleanSuffix,
    ): array {
        $referencedBlockIds = [];
        foreach ($entriesMap as $byDate) {
            foreach ($byDate as $dayItems) {
                foreach ($dayItems as $item) {
                    if ($item->ot_block_id) {
                        $referencedBlockIds[(int) $item->ot_block_id] = true;
                    }
                }
            }
        }
        foreach ($adjustmentsByEmp as $empAdjs) {
            foreach ($empAdjs as $adj) {
                if ($adj->ot_block_id) {
                    $referencedBlockIds[(int) $adj->ot_block_id] = true;
                }
            }
        }

        $blocksQuery = OtBlock::query()
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($scopedBlockIds !== null) {
            if ($scopedBlockIds === []) {
                $blocksQuery->whereRaw('1 = 0');
            } else {
                $blocksQuery->whereIn('id', $scopedBlockIds);
            }
        } else {
            $refIds = array_keys($referencedBlockIds);
            $blocksQuery->where(function (Builder $q) use ($refIds): void {
                $q->where('is_active', true);
                if ($refIds !== []) {
                    $q->orWhereIn('id', $refIds);
                }
            });
        }

        $orderedBlocks = $blocksQuery->get(['id', 'name']);
        $blockNamesById = $orderedBlocks->pluck('name', 'id')->all();

        $blockMap = [];
        $uniqueBlockEmployeeCodes = [];
        $employeeRows = [];

        foreach ($employees as $emp) {
            $empCode = (string) $emp->employee_code;
            $rawNormal = 0.0;
            $rawSpecial = 0.0;
            $empBlockTotals = [];

            foreach ($entriesMap[$empCode] ?? [] as $dayItems) {
                foreach ($dayItems as $item) {
                    $hrs = (float) $item->hours;
                    $bId = (int) $item->ot_block_id;
                    $bName = $blockNamesById[$bId] ?? $item->block?->name ?? 'Unknown';

                    if (! isset($blockMap[$bId])) {
                        $blockMap[$bId] = [
                            'block' => $bName,
                            'normal_hours' => 0.0,
                            'special_hours' => 0.0,
                            'employees' => [],
                        ];
                    }

                    if ($item->is_special_ot) {
                        $rawSpecial += $hrs;
                        $blockMap[$bId]['special_hours'] += $hrs;
                    } else {
                        $rawNormal += $hrs;
                        $blockMap[$bId]['normal_hours'] += $hrs;
                    }

                    $blockMap[$bId]['employees'][$empCode] = true;
                    $uniqueBlockEmployeeCodes[$empCode] = true;
                    $empBlockTotals[$bName] = ($empBlockTotals[$bName] ?? 0.0) + $hrs;
                }
            }

            $empAdjs = $adjustmentsByEmp->get($empCode, collect());
            $normalAdj = (float) $empAdjs->where('ot_type', 'normal')->sum('hours');
            $specialAdj = (float) $empAdjs->where('ot_type', 'special')->sum('hours');

            foreach ($empAdjs as $adj) {
                if (! $adj->ot_block_id) {
                    continue;
                }
                $hrs = (float) $adj->hours;
                $bId = (int) $adj->ot_block_id;
                $bName = $blockNamesById[$bId] ?? $adj->block?->name ?? 'Unknown';

                if (! isset($blockMap[$bId])) {
                    $blockMap[$bId] = [
                        'block' => $bName,
                        'normal_hours' => 0.0,
                        'special_hours' => 0.0,
                        'employees' => [],
                    ];
                }

                if ($adj->ot_type === 'special') {
                    $blockMap[$bId]['special_hours'] += $hrs;
                } else {
                    $blockMap[$bId]['normal_hours'] += $hrs;
                }

                $blockMap[$bId]['employees'][$empCode] = true;
                $uniqueBlockEmployeeCodes[$empCode] = true;
                $empBlockTotals[$bName] = ($empBlockTotals[$bName] ?? 0.0) + $hrs;
            }

            $netNormal = round($rawNormal + $normalAdj, 2);
            $netSpecial = round($rawSpecial + $specialAdj, 2);
            $netTotal = round($netNormal + $netSpecial, 2);

            if (! $includeZeroHours && $netNormal == 0.0 && $netSpecial == 0.0 && $empBlockTotals === []) {
                continue;
            }

            $remarks = $empAdjs
                ->map(function (OvertimeAdjustment $a): ?string {
                    $typeLabel = $a->ot_type === 'special' ? 'Special' : 'Normal';
                    $hrsLabel = ($a->hours > 0 ? '+' : '').number_format((float) $a->hours, 2).'h';
                    $dateLabel = $a->adjustment_date?->format('d M, Y');
                    $prefix = $dateLabel ? "{$typeLabel} {$hrsLabel} ({$dateLabel})" : "{$typeLabel} {$hrsLabel}";

                    return filled($a->remarks) ? "{$prefix}: {$a->remarks}" : $prefix;
                })
                ->filter()
                ->implode(' | ');

            $row = [
                $empCode,
                $emp->name,
                $emp->department?->name ?? '',
                $emp->designation?->name ?? '',
            ];
            foreach ($orderedBlocks as $blk) {
                $row[] = round((float) ($empBlockTotals[$blk->name] ?? 0.0), 2);
            }
            $row[] = round($normalAdj, 2);
            $row[] = $netNormal;
            $row[] = round($specialAdj, 2);
            $row[] = $netSpecial;
            $row[] = $netTotal;
            $row[] = $remarks;

            $employeeRows[] = $row;
        }

        // Build Sheet 1: Block-wise Totals in block sort order
        $blockSummaryRows = [];
        $sumBlockNormal = 0.0;
        $sumBlockSpecial = 0.0;
        foreach ($orderedBlocks as $blk) {
            if (! isset($blockMap[$blk->id])) {
                continue;
            }
            $stats = $blockMap[$blk->id];
            $bNormal = round((float) $stats['normal_hours'], 2);
            $bSpecial = round((float) $stats['special_hours'], 2);
            $bTotal = round($bNormal + $bSpecial, 2);

            $sumBlockNormal += $bNormal;
            $sumBlockSpecial += $bSpecial;

            $blockSummaryRows[] = [
                (string) $blk->name,
                count($stats['employees']),
                $bNormal,
                $bSpecial,
                $bTotal,
            ];
        }

        $totalRowIndexesSheet1 = [];
        if ($blockSummaryRows !== []) {
            $totalRowIndexesSheet1[] = count($blockSummaryRows);
            $blockSummaryRows[] = [
                'TOTAL',
                count($uniqueBlockEmployeeCodes),
                round($sumBlockNormal, 2),
                round($sumBlockSpecial, 2),
                round($sumBlockNormal + $sumBlockSpecial, 2),
            ];
        }

        $empHeaders = ['Employee Code', 'Name', 'Department', 'Designation'];
        foreach ($orderedBlocks as $blk) {
            $empHeaders[] = (string) $blk->name;
        }
        $empHeaders[] = 'Normal Adj.';
        $empHeaders[] = 'Normal OT (x1.5)';
        $empHeaders[] = 'Special Adj.';
        $empHeaders[] = 'Special OT (x2)';
        $empHeaders[] = 'Total OT';
        $empHeaders[] = 'Adjustment Details';

        $empColumnWidths = [
            1 => 15.0,
            2 => 24.0,
            3 => 20.0,
            4 => 22.0,
        ];
        $blockCount = $orderedBlocks->count();
        $empNumericCols = [];
        for ($i = 0; $i < $blockCount; $i++) {
            $empColumnWidths[5 + $i] = 13.0;
            $empNumericCols[] = 4 + $i;
        }
        $summaryStart = 4 + $blockCount;
        $empNumericCols[] = $summaryStart;
        $empNumericCols[] = $summaryStart + 1;
        $empNumericCols[] = $summaryStart + 2;
        $empNumericCols[] = $summaryStart + 3;

        $empColumnWidths[$summaryStart + 1] = 13.0;
        $empColumnWidths[$summaryStart + 2] = 16.0;
        $empColumnWidths[$summaryStart + 3] = 13.0;
        $empColumnWidths[$summaryStart + 4] = 15.0;
        $empColumnWidths[$summaryStart + 5] = 13.0;
        $empColumnWidths[$summaryStart + 6] = 30.0;

        return [
            'filename' => "OT_Blockwise_{$periodSlug}{$cleanSuffix}.xlsx",
            'rows' => $employeeRows,
            'sheets' => [
                [
                    'name' => 'Block-wise Totals',
                    'headers' => ['Block', 'Staff Count', 'Normal OT (x1.5)', 'Special OT (x2)', 'Total OT'],
                    'rows' => $blockSummaryRows,
                    'columnWidths' => [
                        1 => 22.0,
                        2 => 14.0,
                        3 => 18.0,
                        4 => 18.0,
                        5 => 18.0,
                    ],
                    'numericColumnIndexes' => [2, 3],
                    'boldNumericColumnIndexes' => [4],
                    'boldRowIndexes' => $totalRowIndexesSheet1,
                ],
                [
                    'name' => 'Employee Breakdown',
                    'headers' => $empHeaders,
                    'rows' => $employeeRows,
                    'columnWidths' => $empColumnWidths,
                    'numericColumnIndexes' => $empNumericCols,
                    'boldNumericColumnIndexes' => [$summaryStart + 4],
                    'boldRowIndexes' => [],
                ],
            ],
        ];
    }

    /**
     * Stream an already-built XLSX payload array to the browser using OpenSpout.
     * Supports single-sheet and multi-sheet ('sheets') payloads.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function streamXlsxPayload(array $payload): StreamedResponse
    {
        $numericStyle = (new Style)
            ->setFormat('0.00')
            ->setCellAlignment(CellAlignment::RIGHT);

        $boldNumericStyle = (new Style)
            ->setFormat('0.00')
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setFontBold();

        $boldTextStyle = (new Style)->setFontBold();

        $sheets = $payload['sheets'] ?? [[
            'name' => 'OT Report',
            'headers' => $payload['headers'] ?? [],
            'rows' => $payload['rows'] ?? [],
            'columnWidths' => $payload['columnWidths'] ?? [],
            'numericColumnIndexes' => $payload['numericColumnIndexes'] ?? [],
            'boldNumericColumnIndexes' => $payload['boldNumericColumnIndexes'] ?? [],
            'boldRowIndexes' => [],
        ]];

        return response()->streamDownload(function () use ($sheets, $numericStyle, $boldNumericStyle, $boldTextStyle): void {
            $writer = new XlsxWriter;
            $writer->openToFile('php://output');

            $headerStyle = (new Style)
                ->setFontBold()
                ->setFontColor('FFFFFF')
                ->setBackgroundColor('0F172A');

            foreach ($sheets as $sheetIdx => $sheetCfg) {
                $sheet = $sheetIdx === 0
                    ? $writer->getCurrentSheet()
                    : $writer->addNewSheetAndMakeItCurrent();

                if (filled($sheetCfg['name'] ?? null)) {
                    $sheet->setName(substr((string) $sheetCfg['name'], 0, 31));
                }

                foreach (($sheetCfg['columnWidths'] ?? []) as $colIndex => $width) {
                    $sheet->setColumnWidth((float) $width, (int) $colIndex);
                }

                $columnStyles = [];
                foreach (($sheetCfg['numericColumnIndexes'] ?? []) as $idx) {
                    $columnStyles[(int) $idx] = $numericStyle;
                }
                foreach (($sheetCfg['boldNumericColumnIndexes'] ?? []) as $idx) {
                    $columnStyles[(int) $idx] = $boldNumericStyle;
                }

                $boldRowSet = array_flip($sheetCfg['boldRowIndexes'] ?? []);

                $writer->addRow(Row::fromValues($sheetCfg['headers'] ?? [], $headerStyle));

                foreach (($sheetCfg['rows'] ?? []) as $rowIndex => $row) {
                    if (isset($boldRowSet[$rowIndex])) {
                        $rowStyles = [];
                        foreach ($row as $colPos => $val) {
                            $rowStyles[(int) $colPos] = (in_array((int) $colPos, $sheetCfg['numericColumnIndexes'] ?? [], true)
                                || in_array((int) $colPos, $sheetCfg['boldNumericColumnIndexes'] ?? [], true))
                                ? $boldNumericStyle
                                : $boldTextStyle;
                        }
                        $writer->addRow(Row::fromValuesWithStyles($row, null, $rowStyles));
                    } else {
                        $writer->addRow(Row::fromValuesWithStyles($row, null, $columnStyles));
                    }
                }
            }

            $writer->close();
        }, (string) $payload['filename'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Build block-wise and employee-wise OT summary (including adjustments) for a month/year.
     *
     * @param  list<string>  $excludedEmployeeCodes
     * @param  list<int>|null  $scopedBlockIds
     * @return array{
     *     report: OvertimeReport|null,
     *     periodLabel: string,
     *     blockSummary: Collection<int, array<string, mixed>>,
     *     employeeBlockSummary: Collection<int, array<string, mixed>>,
     *     allBlocks: array<int, string>
     * }
     */
    public static function buildPeriodSummaryData(
        int $month,
        int $year,
        array $excludedEmployeeCodes = [],
        ?array $scopedBlockIds = null,
        ?int $unblockedCreatorUserId = null,
    ): array {
        $report = OvertimeReport::where('month', $month)->where('year', $year)->first();
        [$periodStart, $periodEnd] = OvertimeReport::resolvePeriodRange($month, $year, $report);

        $entriesQuery = OvertimeEntry::with('block:id,name')
            ->whereBetween('ot_date', [$periodStart->toDateString(), $periodEnd->toDateString()]);

        if (! empty($excludedEmployeeCodes)) {
            $entriesQuery->whereNotIn('employee_id', $excludedEmployeeCodes);
        }

        if ($scopedBlockIds !== null) {
            if ($scopedBlockIds === []) {
                $entriesQuery->whereRaw('1 = 0');
            } else {
                $entriesQuery->whereIn('ot_block_id', $scopedBlockIds);
            }
        }

        $entries = $entriesQuery->get();

        $adjustments = collect();
        if ($report) {
            $adjustmentsQuery = OvertimeAdjustment::with('block:id,name')
                ->where('overtime_report_id', $report->id)
                ->when(! empty($excludedEmployeeCodes), fn ($query) => $query->whereNotIn('employee_id', $excludedEmployeeCodes));

            self::applyAdjustmentVisibilityScope(
                query: $adjustmentsQuery,
                scopedBlockIds: $scopedBlockIds,
                unblockedCreatorUserId: $unblockedCreatorUserId,
            );

            $adjustments = $adjustmentsQuery->get();
        }

        $blockMap = [];
        foreach ($entries as $entry) {
            $bId = $entry->ot_block_id;
            $bName = $entry->block?->name ?? 'Unknown';
            if (! isset($blockMap[$bId])) {
                $blockMap[$bId] = [
                    'block' => $bName,
                    'normal_hours' => 0.0,
                    'special_hours' => 0.0,
                    'entries_count' => 0,
                    'employees' => [],
                ];
            }
            $hrs = (float) $entry->hours;
            if ($entry->is_special_ot) {
                $blockMap[$bId]['special_hours'] += $hrs;
            } else {
                $blockMap[$bId]['normal_hours'] += $hrs;
            }
            $blockMap[$bId]['entries_count']++;
            $blockMap[$bId]['employees'][$entry->employee_id] = true;
        }

        foreach ($adjustments as $adj) {
            if (! $adj->ot_block_id) {
                continue;
            }
            $bId = $adj->ot_block_id;
            $bName = $adj->block?->name ?? 'Unknown';
            if (! isset($blockMap[$bId])) {
                $blockMap[$bId] = [
                    'block' => $bName,
                    'normal_hours' => 0.0,
                    'special_hours' => 0.0,
                    'entries_count' => 0,
                    'employees' => [],
                ];
            }
            $hrs = (float) $adj->hours;
            if ($adj->ot_type === 'special') {
                $blockMap[$bId]['special_hours'] += $hrs;
            } else {
                $blockMap[$bId]['normal_hours'] += $hrs;
            }
            $blockMap[$bId]['entries_count']++;
            $blockMap[$bId]['employees'][$adj->employee_id] = true;
        }

        $blockSummary = collect($blockMap)
            ->map(fn (array $b): array => [
                'block' => $b['block'],
                'normal_hours' => $b['normal_hours'],
                'special_hours' => $b['special_hours'],
                'total_hours' => $b['normal_hours'] + $b['special_hours'],
                'entries_count' => $b['entries_count'],
                'employees_count' => count($b['employees']),
            ])
            ->sortBy('block')
            ->values();

        $allEmpCodes = $entries->pluck('employee_id')
            ->merge($adjustments->pluck('employee_id'))
            ->unique()
            ->values();

        $employeesByCode = Employee::with(['department:id,name', 'designation:id,name'])
            ->whereIn('employee_code', $allEmpCodes)
            ->get()
            ->keyBy('employee_code');

        $entriesByEmployee = $entries->groupBy('employee_id');
        $adjustmentsByEmployee = $adjustments->groupBy('employee_id');

        $employeeBlockSummary = $allEmpCodes
            ->map(function (string $empCode) use ($entriesByEmployee, $adjustmentsByEmployee, $employeesByCode): array {
                $group = $entriesByEmployee->get($empCode, collect());
                $empAdjustments = $adjustmentsByEmployee->get($empCode, collect());
                $emp = $employeesByCode->get($empCode);

                $rawNormal = (float) $group->where('is_special_ot', false)->sum('hours');
                $rawSpecial = (float) $group->where('is_special_ot', true)->sum('hours');
                $normalAdj = (float) $empAdjustments->where('ot_type', 'normal')->sum('hours');
                $specialAdj = (float) $empAdjustments->where('ot_type', 'special')->sum('hours');

                $netNormal = $rawNormal + $normalAdj;
                $netSpecial = $rawSpecial + $specialAdj;

                $blocks = [];
                foreach ($group as $entry) {
                    $blkName = $entry->block?->name ?? 'Unknown';
                    $blocks[$blkName] = ($blocks[$blkName] ?? 0.0) + (float) $entry->hours;
                }
                foreach ($empAdjustments as $adj) {
                    if ($adj->ot_block_id) {
                        $blkName = $adj->block?->name ?? 'Unknown';
                        $blocks[$blkName] = ($blocks[$blkName] ?? 0.0) + (float) $adj->hours;
                    }
                }

                $remarks = $empAdjustments
                    ->map(function (OvertimeAdjustment $a): ?string {
                        $typeLabel = $a->ot_type === 'special' ? 'Special' : 'Normal';
                        $hrsLabel = ($a->hours > 0 ? '+' : '').number_format((float) $a->hours, 2).'h';
                        $dateLabel = $a->adjustment_date?->format('d M, Y');
                        $prefix = $dateLabel ? "{$typeLabel} {$hrsLabel} ({$dateLabel})" : "{$typeLabel} {$hrsLabel}";

                        return filled($a->remarks) ? "{$prefix}: {$a->remarks}" : $prefix;
                    })
                    ->filter()
                    ->implode(' | ');

                return [
                    'employee_code' => $empCode,
                    'sort_num' => (int) preg_replace('/\D+/', '', $empCode),
                    'name' => $emp?->name ?? 'Unknown',
                    'department' => $emp?->department?->name ?? '—',
                    'designation' => $emp?->designation?->name ?? '—',
                    'normal_adj' => $normalAdj,
                    'raw_normal_hours' => $rawNormal,
                    'normal_hours' => $netNormal,
                    'special_adj' => $specialAdj,
                    'raw_special_hours' => $rawSpecial,
                    'special_hours' => $netSpecial,
                    'total_hours' => $netNormal + $netSpecial,
                    'remarks' => $remarks,
                    'blocks' => $blocks,
                ];
            })
            ->sortBy([
                ['sort_num', 'asc'],
                ['employee_code', 'asc'],
            ])
            ->values();

        $allBlocksQuery = OtBlock::where('is_active', true)->orderBy('sort_order');
        if ($scopedBlockIds !== null) {
            if ($scopedBlockIds === []) {
                $allBlocksQuery->whereRaw('1 = 0');
            } else {
                $allBlocksQuery->whereIn('id', $scopedBlockIds);
            }
        }
        $allBlocks = $allBlocksQuery->pluck('name')->toArray();

        return [
            'report' => $report,
            'periodLabel' => Carbon::create($year, $month, 1)->format('F Y'),
            'blockSummary' => $blockSummary,
            'employeeBlockSummary' => $employeeBlockSummary,
            'allBlocks' => $allBlocks,
        ];
    }
}
