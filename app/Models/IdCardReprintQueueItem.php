<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdCardReprintQueueItem extends Model
{
    use HasActionLogs;
    public const STATUS_QUEUED = 'queued';

    public const STATUS_ADDED_TO_BATCH = 'added_to_batch';

    public const STATUS_CANCELLED = 'cancelled';

    public const REASON_DAMAGED = 'damaged';

    public const REASON_PROMOTED = 'promoted';

    public const REASON_DETAILS_CHANGED = 'details_changed';

    public const REASON_OTHER = 'other';

    protected $table = 'id_card_reprint_queue';

    protected $fillable = [
        'source_report_id',
        'source_item_id',
        'employee_code',
        'employee_name',
        'department',
        'designation',
        'reason_type',
        'reason_notes',
        'status',
        'target_report_id',
        'target_item_id',
        'queued_by',
        'resolved_by',
        'queued_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'queued_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function reasonOptions(): array
    {
        return [
            self::REASON_DAMAGED => 'Damaged Card',
            self::REASON_PROMOTED => 'Promoted / Role Changed',
            self::REASON_DETAILS_CHANGED => 'Details / Dept Updated',
            self::REASON_OTHER => 'Other Reprint',
        ];
    }

    /**
     * @return list<string>
     */
    public static function damageDefectPresets(): array
    {
        return [
            'Misprinted / Blurred Text',
            'Scratched / Lamination Defect',
            'Cracked / Bent Card',
            'Ink Smudge / Color Fade',
            'Wrong Photo / Crop Alignment',
            'Other Defect',
        ];
    }

    public static function reasonLabel(?string $reasonType): string
    {
        return self::reasonOptions()[strtolower(trim((string) $reasonType))] ?? 'Reprint';
    }

    public function scopeQueued(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_QUEUED);
    }

    public function sourceReport(): BelongsTo
    {
        return $this->belongsTo(IdCardPrintReport::class, 'source_report_id');
    }

    public function sourceItem(): BelongsTo
    {
        return $this->belongsTo(IdCardPrintReportItem::class, 'source_item_id');
    }

    public function targetReport(): BelongsTo
    {
        return $this->belongsTo(IdCardPrintReport::class, 'target_report_id');
    }

    public function targetItem(): BelongsTo
    {
        return $this->belongsTo(IdCardPrintReportItem::class, 'target_item_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_code', 'employee_code');
    }

    public function queuedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'queued_by');
    }

    public function resolvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
