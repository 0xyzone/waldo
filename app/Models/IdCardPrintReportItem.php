<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdCardPrintReportItem extends Model
{
    use HasActionLogs;

    public const STATUS_PENDING = 'pending';

    public const STATUS_SENT_FOR_PRINT = 'sent for print';

    public const STATUS_PRINTED = 'printed';

    public const STATUS_IN_OFFICE = 'in office';

    public const STATUS_RELEASED = 'released';

    public const STATUS_ON_HOLD = 'on hold';

    public const STATUS_DAMAGED = 'damaged';

    public const STATUS_REPRINT_QUEUED = 'reprint queued';

    public const STATUS_VOID = 'void';

    /**
     * @var list<string>
     */
    public const TERMINATED_OR_LEFT_STATUSES = [
        'Resigned',
        'Terminated',
        'Inactive',
    ];

    protected $fillable = [
        'id_card_print_report_id',
        'employee_code',
        'employee_name',
        'department',
        'designation',
        'issued_date',
        'expiry_date',
        'status',
        'csv_name',
        'csv_department',
        'notes',
        'status_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'expiry_date' => 'date',
            'status_updated_at' => 'datetime',
        ];
    }

    public function getEffectiveIssuedDate(?IdCardPrintReport $report = null): ?Carbon
    {
        $resolvedReport = $report ?? ($this->relationLoaded('report') ? $this->report : null);

        return $this->issued_date ?? $resolvedReport?->issued_date;
    }

    public function getEffectiveExpiryDate(?IdCardPrintReport $report = null): ?Carbon
    {
        $resolvedReport = $report ?? ($this->relationLoaded('report') ? $this->report : null);

        if ($this->expiry_date !== null) {
            return $this->expiry_date;
        }

        if ($this->issued_date !== null) {
            return IdCardPrintReport::computeExpiryDate($this->issued_date);
        }

        if ($resolvedReport?->expiry_date !== null) {
            return $resolvedReport->expiry_date;
        }

        if ($resolvedReport?->issued_date !== null) {
            return IdCardPrintReport::computeExpiryDate($resolvedReport->issued_date);
        }

        return null;
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(IdCardPrintReport::class, 'id_card_print_report_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_code', 'employee_code');
    }

    /**
     * Ordered status select options for ID card batch items.
     *
     * @return array<string, string>
     */
    public static function statusOptions(bool $withDescriptions = false): array
    {
        return [
            self::STATUS_PENDING => $withDescriptions ? 'Pending (Queued in Batch)' : 'Pending',
            self::STATUS_SENT_FOR_PRINT => $withDescriptions ? 'Sent for Print (In Production)' : 'Sent for Print',
            self::STATUS_PRINTED => $withDescriptions ? 'Printed (Received in Office)' : 'Printed',
            self::STATUS_IN_OFFICE => $withDescriptions ? 'In Office (Ready for Pickup)' : 'In Office',
            self::STATUS_RELEASED => $withDescriptions ? 'Released (Handed Over)' : 'Released',
            self::STATUS_ON_HOLD => 'On Hold',
            self::STATUS_DAMAGED => $withDescriptions ? 'Damaged (Spoiled Card — Hold Reprint)' : 'Damaged',
            self::STATUS_REPRINT_QUEUED => $withDescriptions ? 'Reprint Queued (Promoted / Details Updated)' : 'Reprint Queued',
            self::STATUS_VOID => $withDescriptions ? 'Void / Left Job (Discard Card — No Reprint)' : 'Void / Left Job',
        ];
    }

    public static function statusLabel(?string $status): string
    {
        $normalized = self::normalizeStatus($status);

        return self::statusOptions()[$normalized] ?? ucwords($normalized);
    }

    public static function statusColor(?string $status): string
    {
        return match (self::normalizeStatus($status)) {
            self::STATUS_PENDING, self::STATUS_IN_OFFICE => 'warning',
            self::STATUS_SENT_FOR_PRINT, self::STATUS_VOID => 'gray',
            self::STATUS_PRINTED => 'info',
            self::STATUS_RELEASED => 'success',
            self::STATUS_ON_HOLD, self::STATUS_DAMAGED => 'danger',
            self::STATUS_REPRINT_QUEUED => 'primary',
            default => 'gray',
        };
    }

    public static function isExceptionStatus(?string $status): bool
    {
        return in_array(self::normalizeStatus($status), [
            self::STATUS_DAMAGED,
            self::STATUS_REPRINT_QUEUED,
            self::STATUS_VOID,
        ], true);
    }

    /**
     * Normalize stored status string for reliable comparison.
     */
    public static function normalizeStatus(?string $status): string
    {
        return strtolower(trim((string) ($status ?? '')));
    }

    /**
     * Resolve the next sequential print-workflow step for a given status, or null when terminal/on hold.
     *
     * @return array{
     *     from: string,
     *     action: string,
     *     label: string,
     *     target: string,
     *     title: string,
     *     verb: string,
     *     icon: string,
     *     color: string
     * }|null
     */
    public static function getNextWorkflowStep(?string $status): ?array
    {
        $normalized = self::normalizeStatus($status);

        foreach (self::workflowSteps() as $step) {
            if ($step['from'] === $normalized) {
                return $step;
            }
        }

        return null;
    }

    /**
     * Ordered sequential print-workflow transitions shown as 1-click row actions.
     *
     * @return list<array{
     *     from: string,
     *     action: string,
     *     label: string,
     *     target: string,
     *     title: string,
     *     verb: string,
     *     icon: string,
     *     color: string
     * }>
     */
    public static function workflowSteps(): array
    {
        return [
            [
                'from' => 'pending',
                'action' => 'sendForPrint',
                'label' => 'Send for Print',
                'target' => 'sent for print',
                'title' => 'Sent for Print',
                'verb' => 'moved to Sent for Print',
                'icon' => 'heroicon-m-arrow-up-tray',
                'color' => 'info',
            ],
            [
                'from' => 'sent for print',
                'action' => 'markAsPrinted',
                'label' => 'Mark as Printed',
                'target' => 'printed',
                'title' => 'Card Marked as Printed',
                'verb' => 'marked as Printed',
                'icon' => 'heroicon-m-check-badge',
                'color' => 'success',
            ],
            [
                'from' => 'printed',
                'action' => 'markInOffice',
                'label' => 'Mark In Office',
                'target' => 'in office',
                'title' => 'Marked In Office',
                'verb' => 'moved to In Office',
                'icon' => 'heroicon-m-building-office-2',
                'color' => 'warning',
            ],
            [
                'from' => 'in office',
                'action' => 'markReleased',
                'label' => 'Mark Released',
                'target' => 'released',
                'title' => 'Card Released',
                'verb' => 'marked as Released',
                'icon' => 'heroicon-m-check-circle',
                'color' => 'success',
            ],
        ];
    }

    /**
     * Scope query to order by numeric portion of employee code.
     */
    public function scopeOrderByNumericCode(Builder $query, string $direction = 'asc'): Builder
    {
        $dir = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';

        return $query
            ->orderByRaw('CASE WHEN employee_code IS NULL OR employee_code = "" THEN 1 ELSE 0 END ASC')
            ->orderByRaw('CAST(NULLIF(REGEXP_REPLACE(employee_code, "[^0-9]", ""), "") AS UNSIGNED) '.$dir);
    }
}
