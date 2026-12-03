<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdCardHolderDistribution extends Model
{
    use HasActionLogs;

    public const STATUS_PENDING = 'Pending';

    public const STATUS_ISSUED = 'Issued';

    public const STATUS_RETURNED = 'Returned';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'quantity',
        'distribution_date',
        'distribution_time',
        'status',
        'remarks',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'distribution_date' => 'date',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_ISSUED => 'Issued',
            self::STATUS_RETURNED => 'Returned',
        ];
    }

    /**
     * Normalize stored DB TIME values ('H:i:s') to consistent 'H:i' strings in forms
     * while accepting 'H:i', 'H:i:s', or 12-hour strings when persisting.
     */
    protected function distributionTime(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value): ?string {
                if (blank($value)) {
                    return null;
                }

                try {
                    return Carbon::parse((string) $value)->format('H:i');
                } catch (\Throwable) {
                    return (string) $value;
                }
            },
            set: function (mixed $value): ?string {
                if (blank($value)) {
                    return null;
                }

                try {
                    return Carbon::parse((string) $value)->format('H:i:s');
                } catch (\Throwable) {
                    return (string) $value;
                }
            },
        );
    }

    public function getFormattedTimeAttribute(): ?string
    {
        if (blank($this->distribution_time)) {
            return null;
        }

        try {
            return Carbon::parse((string) $this->distribution_time)->format('h:i A');
        } catch (\Throwable) {
            return (string) $this->distribution_time;
        }
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'employee_code');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
