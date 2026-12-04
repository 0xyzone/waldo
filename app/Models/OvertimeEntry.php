<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class OvertimeEntry extends Model
{
    use HasActionLogs;

    protected $fillable = [
        'employee_id',
        'ot_date',
        'ot_block_id',
        'hours',
        'is_special_ot',
        'remarks',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'ot_date' => 'date',
            'hours' => 'decimal:2',
            'is_special_ot' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (OvertimeEntry $entry): void {
            $authId = Auth::id();
            if (! $entry->created_by && $authId !== null) {
                $entry->created_by = $authId;
            }
        });

        static::saving(function (OvertimeEntry $entry): void {
            if ($entry->ot_date) {
                $entry->is_special_ot = OtSpecialDate::whereDate('date', $entry->ot_date)->exists();
            }

            if ($entry->employee_id && $entry->ot_date) {
                Employee::assertOtDateEligible(
                    employeeCode: $entry->employee_id,
                    date: $entry->ot_date,
                    loadedEmployee: $entry->relationLoaded('employee') ? $entry->employee : null,
                    errorField: 'ot_date',
                );
            }
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'employee_code');
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(OtBlock::class, 'ot_block_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
