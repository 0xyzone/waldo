<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\IdCardPrintReport;
use App\Models\IdCardPrintReportItem;
use App\Models\IdCardReprintQueueItem;
use Illuminate\Support\Facades\DB;

class IdCardBatchExceptionService
{
    /**
     * Mark a batch item as Damaged and optionally queue a replacement for the next batch.
     *
     * @return array{item: IdCardPrintReportItem, queueItem: ?IdCardReprintQueueItem}
     */
    public function markDamaged(
        IdCardPrintReportItem $item,
        ?string $defect = null,
        ?string $customNotes = null,
        bool $holdForNextBatch = true,
        ?int $actorId = null,
    ): array {
        return DB::transaction(function () use ($item, $defect, $customNotes, $holdForNextBatch, $actorId): array {
            $detail = $this->composeNote('Damaged', [$defect, $customNotes]);

            $item->update([
                'status' => IdCardPrintReportItem::STATUS_DAMAGED,
                'notes' => $detail,
                'status_updated_at' => now(),
            ]);

            $queueItem = $holdForNextBatch
                ? $this->queueReprintForItem($item, IdCardReprintQueueItem::REASON_DAMAGED, $detail, $actorId)
                : null;

            return [
                'item' => $item->fresh(),
                'queueItem' => $queueItem,
            ];
        });
    }

    /**
     * Mark a batch item as Reprint Queued (e.g. promoted or updated details) and hold for next batch.
     *
     * @return array{item: IdCardPrintReportItem, queueItem: ?IdCardReprintQueueItem}
     */
    public function markReprintQueued(
        IdCardPrintReportItem $item,
        string $reasonType = IdCardReprintQueueItem::REASON_PROMOTED,
        ?string $customNotes = null,
        bool $holdForNextBatch = true,
        ?int $actorId = null,
    ): array {
        return DB::transaction(function () use ($item, $reasonType, $customNotes, $holdForNextBatch, $actorId): array {
            $employee = $this->loadLiveEmployee($item->employee_code);
            $diff = $this->describeDirectoryDiff($item, $employee);
            $reasonLabel = IdCardReprintQueueItem::reasonLabel($reasonType);
            $detail = $this->composeNote("Reprint ({$reasonLabel})", [$diff, $customNotes]);

            $item->update([
                'status' => IdCardPrintReportItem::STATUS_REPRINT_QUEUED,
                'notes' => $detail,
                'status_updated_at' => now(),
            ]);

            $queueItem = $holdForNextBatch
                ? $this->queueReprintForItem($item, $reasonType, $detail, $actorId, $employee)
                : null;

            return [
                'item' => $item->fresh(),
                'queueItem' => $queueItem,
            ];
        });
    }

    /**
     * Mark a batch item as Void / Cancelled (e.g. employee resigned or terminated) and cancel queued reprints.
     */
    public function markVoid(
        IdCardPrintReportItem $item,
        ?string $reason = null,
        ?int $actorId = null,
    ): IdCardPrintReportItem {
        return DB::transaction(function () use ($item, $reason, $actorId): IdCardPrintReportItem {
            $employee = $this->loadLiveEmployee($item->employee_code);
            $empStatus = trim((string) ($employee?->employee_status ?? ''));
            $prefix = $empStatus !== '' ? "Void ({$empStatus})" : 'Void / Cancelled';
            $detail = $this->composeNote($prefix, [$reason ?: 'Discard physical card — do not reprint']);

            $item->update([
                'status' => IdCardPrintReportItem::STATUS_VOID,
                'notes' => $detail,
                'status_updated_at' => now(),
            ]);

            IdCardReprintQueueItem::query()
                ->queued()
                ->whereRaw('UPPER(TRIM(employee_code)) = ?', [strtoupper(trim((string) $item->employee_code))])
                ->update([
                    'status' => IdCardReprintQueueItem::STATUS_CANCELLED,
                    'resolved_by' => $actorId,
                    'resolved_at' => now(),
                ]);

            return $item->fresh();
        });
    }

    /**
     * Enqueue (or update existing open queue row for) an employee needing a reprint in the next batch.
     */
    public function queueReprintForItem(
        IdCardPrintReportItem $item,
        string $reasonType,
        ?string $reasonNotes = null,
        ?int $actorId = null,
        ?Employee $preloadedEmployee = null,
    ): IdCardReprintQueueItem {
        $employee = $preloadedEmployee ?? $this->loadLiveEmployee($item->employee_code);
        [$name, $department, $designation] = $this->resolveLiveCardDetails(
            $item->employee_name,
            $item->department,
            $item->designation,
            $employee,
        );
        $code = trim((string) ($employee?->employee_code ?: $item->employee_code));

        $existing = IdCardReprintQueueItem::query()
            ->queued()
            ->whereRaw('UPPER(TRIM(employee_code)) = ?', [strtoupper($code)])
            ->first();

        $payload = [
            'source_report_id' => $item->id_card_print_report_id,
            'source_item_id' => $item->id,
            'employee_code' => $code,
            'employee_name' => $name,
            'department' => $department,
            'designation' => $designation,
            'reason_type' => $reasonType,
            'reason_notes' => $reasonNotes,
            'status' => IdCardReprintQueueItem::STATUS_QUEUED,
            'queued_by' => $actorId,
            'queued_at' => now(),
        ];

        if ($existing instanceof IdCardReprintQueueItem) {
            $existing->update($payload);

            return $existing->fresh();
        }

        return IdCardReprintQueueItem::create($payload);
    }

    /**
     * Compare a batch item's printed snapshot with the live Employee Directory.
     */
    public function describeDirectoryDiff(IdCardPrintReportItem $item, ?Employee $employee = null): ?string
    {
        if (! $employee instanceof Employee) {
            return null;
        }

        $changes = [];

        $liveDept = trim((string) ($employee->department?->name ?? ''));
        $snapDept = trim((string) ($item->department ?? ''));
        if ($liveDept !== '' && strcasecmp($liveDept, $snapDept) !== 0) {
            $changes[] = $snapDept !== '' ? "Dept: {$snapDept} -> {$liveDept}" : "Dept: {$liveDept}";
        }

        $liveDesig = trim((string) ($employee->designation?->name ?? ''));
        $snapDesig = trim((string) ($item->designation ?? ''));
        if ($liveDesig !== '' && strcasecmp($liveDesig, $snapDesig) !== 0) {
            $changes[] = $snapDesig !== '' ? "Desig: {$snapDesig} -> {$liveDesig}" : "Desig: {$liveDesig}";
        }

        $liveName = trim((string) ($employee->name ?: trim(($employee->first_name ?? '').' '.($employee->last_name ?? ''))));
        $snapName = trim((string) $item->employee_name);
        if ($liveName !== '' && strcasecmp($liveName, $snapName) !== 0) {
            $changes[] = "Name: {$liveName}";
        }

        return $changes !== [] ? implode(' | ', $changes) : null;
    }

    /**
     * Return IDs of batch items whose Department, Designation, or Name changed after card generation.
     *
     * @return list<int>
     */
    public function outdatedItemIdsForReport(IdCardPrintReport $report): array
    {
        $items = IdCardPrintReportItem::query()
            ->with(['employee.department', 'employee.designation'])
            ->where('id_card_print_report_id', $report->id)
            ->get();

        $ids = [];
        foreach ($items as $item) {
            if (IdCardPrintReportItem::isExceptionStatus($item->status)) {
                continue;
            }

            if (! $item->employee instanceof Employee) {
                continue;
            }

            if (in_array($item->employee->employee_status, IdCardPrintReportItem::TERMINATED_OR_LEFT_STATUSES, true)) {
                continue;
            }

            if ($this->describeDirectoryDiff($item, $item->employee) !== null) {
                $ids[] = (int) $item->id;
            }
        }

        return $ids;
    }

    /**
     * Return IDs of non-released, non-void batch items whose employees have left or been terminated.
     *
     * @return list<int>
     */
    public function separatedItemIdsForReport(IdCardPrintReport $report, bool $includePending = false): array
    {
        $query = IdCardPrintReportItem::query()
            ->where('id_card_print_report_id', $report->id)
            ->whereNotIn('status', [
                IdCardPrintReportItem::STATUS_VOID,
                IdCardPrintReportItem::STATUS_DAMAGED,
                IdCardPrintReportItem::STATUS_RELEASED,
            ])
            ->whereHas('employee', fn ($q) => $q->whereIn('employee_status', IdCardPrintReportItem::TERMINATED_OR_LEFT_STATUSES));

        if (! $includePending) {
            $query->where('status', '!=', IdCardPrintReportItem::STATUS_PENDING);
        }

        return $query->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    /**
     * Pull queued Next-Batch reprints into a target print batch using live Employee Directory info.
     *
     * @param  list<int>|null  $queueIds
     * @return array{added: int, skipped_duplicate: int, skipped_separated: int}
     */
    public function pullQueuedReprintsIntoBatch(
        IdCardPrintReport $targetReport,
        ?array $queueIds = null,
        ?int $actorId = null,
    ): array {
        return DB::transaction(function () use ($targetReport, $queueIds, $actorId): array {
            $query = IdCardReprintQueueItem::query()
                ->queued()
                ->with(['employee.department', 'employee.designation', 'sourceReport:id,title'])
                ->orderBy('queued_at')
                ->orderBy('id');

            if (is_array($queueIds) && $queueIds !== []) {
                $query->whereIn('id', $queueIds);
            }

            $queueItems = $query->get();

            $activeCodes = IdCardPrintReportItem::query()
                ->where('id_card_print_report_id', $targetReport->id)
                ->whereNotIn('status', [
                    IdCardPrintReportItem::STATUS_DAMAGED,
                    IdCardPrintReportItem::STATUS_REPRINT_QUEUED,
                    IdCardPrintReportItem::STATUS_VOID,
                ])
                ->pluck('employee_code')
                ->map(fn ($code): string => strtoupper(trim((string) $code)))
                ->flip()
                ->all();

            $added = 0;
            $skippedDuplicate = 0;
            $skippedSeparated = 0;

            $defaultIssued = $targetReport->issued_date?->toDateString();
            $defaultExpiry = $targetReport->expiry_date?->toDateString()
                ?? ($defaultIssued ? IdCardPrintReport::computeExpiryDate($defaultIssued)?->toDateString() : null);

            foreach ($queueItems as $queueItem) {
                $employee = $queueItem->employee;

                if ($employee instanceof Employee
                    && in_array($employee->employee_status, IdCardPrintReportItem::TERMINATED_OR_LEFT_STATUSES, true)) {
                    $queueItem->update([
                        'status' => IdCardReprintQueueItem::STATUS_CANCELLED,
                        'reason_notes' => $this->composeNote(
                            "Cancelled ({$employee->employee_status})",
                            [$queueItem->reason_notes],
                        ),
                        'resolved_by' => $actorId,
                        'resolved_at' => now(),
                    ]);
                    $skippedSeparated++;

                    continue;
                }

                $codeKey = strtoupper(trim((string) ($employee?->employee_code ?: $queueItem->employee_code)));
                if (isset($activeCodes[$codeKey])) {
                    $skippedDuplicate++;

                    continue;
                }

                [$name, $department, $designation] = $this->resolveLiveCardDetails(
                    $queueItem->employee_name,
                    $queueItem->department,
                    $queueItem->designation,
                    $employee,
                );
                $reasonLabel = IdCardReprintQueueItem::reasonLabel($queueItem->reason_type);
                $sourceRef = $queueItem->sourceReport?->title ?: ($queueItem->source_report_id ? "Batch #{$queueItem->source_report_id}" : 'Previous Batch');
                $note = $this->composeNote("Reprint ({$reasonLabel} • {$sourceRef})", [$queueItem->reason_notes]);

                $newItem = IdCardPrintReportItem::create([
                    'id_card_print_report_id' => $targetReport->id,
                    'employee_code' => $employee?->employee_code ?: $queueItem->employee_code,
                    'employee_name' => $name,
                    'department' => $department,
                    'designation' => $designation,
                    'issued_date' => $defaultIssued,
                    'expiry_date' => $defaultExpiry,
                    'status' => IdCardPrintReportItem::STATUS_PENDING,
                    'notes' => $note,
                    'status_updated_at' => now(),
                ]);

                $queueItem->update([
                    'status' => IdCardReprintQueueItem::STATUS_ADDED_TO_BATCH,
                    'target_report_id' => $targetReport->id,
                    'target_item_id' => $newItem->id,
                    'resolved_by' => $actorId,
                    'resolved_at' => now(),
                ]);

                $activeCodes[$codeKey] = true;
                $added++;
            }

            if ($added > 0) {
                $targetReport->update([
                    'total_records' => $targetReport->items()->count(),
                ]);
            }

            return [
                'added' => $added,
                'skipped_duplicate' => $skippedDuplicate,
                'skipped_separated' => $skippedSeparated,
            ];
        });
    }

    private function loadLiveEmployee(?string $employeeCode): ?Employee
    {
        $code = trim((string) $employeeCode);
        if ($code === '') {
            return null;
        }

        return Employee::query()
            ->with(['department:id,name', 'designation:id,name'])
            ->whereRaw('UPPER(TRIM(employee_code)) = ?', [strtoupper($code)])
            ->first();
    }

    /**
     * Resolve updated Name, Department, and Designation from the live Employee Directory when available.
     *
     * @return array{0: string, 1: ?string, 2: ?string}
     */
    private function resolveLiveCardDetails(
        string $fallbackName,
        ?string $fallbackDepartment,
        ?string $fallbackDesignation,
        ?Employee $employee,
    ): array {
        if (! $employee instanceof Employee) {
            return [$fallbackName, $fallbackDepartment, $fallbackDesignation];
        }

        $name = trim((string) ($employee->name ?: trim(($employee->first_name ?? '').' '.($employee->last_name ?? ''))));

        return [
            $name !== '' ? $name : $fallbackName,
            $employee->department?->name ?? $fallbackDepartment,
            $employee->designation?->name ?? $fallbackDesignation,
        ];
    }

    /**
     * @param  list<?string>  $parts
     */
    private function composeNote(string $prefix, array $parts): string
    {
        $clean = array_values(array_filter(array_map(
            static fn (?string $p): string => trim((string) $p),
            $parts
        ), static fn (string $p): bool => $p !== ''));

        if ($clean === []) {
            return $prefix;
        }

        return $prefix.': '.implode(' — ', $clean);
    }
}
