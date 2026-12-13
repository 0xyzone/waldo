<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class TipsReport extends Model
{
    use HasActionLogs;

    protected static function booted(): void
    {
        static::deleting(function (TipsReport $report): void {
            if ($report->isValidated()) {
                return;
            }

            $month = strtolower((string) ($report->month ?? ''));
            $year = (string) ($report->year ?? '');
            $processedCodes = $report->items()
                ->pluck('employee_code')
                ->map(fn ($c) => strtoupper(trim((string) $c)))
                ->filter()
                ->unique()
                ->values()
                ->toArray();

            if (! empty($processedCodes)) {
                $adjustmentsQuery = TipsAdjustment::query();
                if ($month !== '') {
                    $adjustmentsQuery->whereRaw('LOWER(for_month) = ?', [$month]);
                }
                if ($year !== '') {
                    $adjustmentsQuery->where('year', $year);
                }
                $adjustmentsQuery
                    ->where('status', 'applied')
                    ->whereIn(DB::raw('UPPER(TRIM(employee_id))'), $processedCodes)
                    ->update(['status' => 'pending']);
            }
        });
    }

    protected $fillable = [
        'title',
        'month',
        'year',
        'cutoff_date',
        'excel_file_path',
        'cage_tips_report_image_path',
        'department_error_image_path',
        'additional_attachments',
        'collection_summary',
        'company_errors',
        'left_outs',
        'held_tips',
        'status',
        'validated_at',
        'validated_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'cutoff_date' => 'date',
            'validated_at' => 'datetime',
            'additional_attachments' => 'array',
            'collection_summary' => 'array',
            'company_errors' => 'array',
            'left_outs' => 'array',
            'held_tips' => 'array',
        ];
    }

    /**
     * Normalize department_error_image_path to always return an array of paths
     * while remaining backward-compatible with legacy single-string values.
     */
    protected function departmentErrorImagePath(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value): array {
                if (empty($value)) {
                    return [];
                }

                if (is_array($value)) {
                    return array_values(array_filter($value));
                }

                $decoded = json_decode((string) $value, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    return array_values(array_filter($decoded));
                }

                return [(string) $value];
            },
            set: function (mixed $value): ?string {
                if (empty($value)) {
                    return null;
                }

                if (is_array($value)) {
                    $filtered = array_values(array_filter($value));

                    return empty($filtered) ? null : json_encode($filtered);
                }

                return json_encode([(string) $value]);
            },
        );
    }

    public function getValidTillDateAttribute(): string
    {
        try {
            $month = $this->month ?: 'January';
            $year = $this->year ?: date('Y');

            return Carbon::parse("1 {$month} {$year}")
                ->addMonthNoOverflow()
                ->day(18)
                ->format('d F, Y');
        } catch (\Throwable) {
            return Carbon::parse($this->cutoff_date ?? now())
                ->addMonthNoOverflow()
                ->day(18)
                ->format('d F, Y');
        }
    }

    public function isValidated(): bool
    {
        return $this->status === 'validated';
    }

    /**
     * Validate and lock the report, updating applied tips adjustments to 'completed'
     * and releasing held tips to 'Release' for active employees whose tips were held for this month.
     *
     * @return array{adjustments_count: int, released_held_count: int}
     */
    public function validateAndLock(?int $userId = null): array
    {
        $month = strtolower((string) ($this->month ?? ''));
        $year = (string) ($this->year ?? '');
        $processedCodes = $this->items()
            ->pluck('employee_code')
            ->map(fn ($c) => strtoupper(trim((string) $c)))
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $updatedCount = 0;
        if (! empty($processedCodes)) {
            $adjustmentsQuery = TipsAdjustment::query();
            if ($month !== '') {
                $adjustmentsQuery->whereRaw('LOWER(for_month) = ?', [$month]);
            }
            if ($year !== '') {
                $adjustmentsQuery->where('year', $year);
            }
            $updatedCount = $adjustmentsQuery
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', '!=', 'cancelled');
                })
                ->whereIn(DB::raw('UPPER(TRIM(employee_id))'), $processedCodes)
                ->update(['status' => 'completed']);
        }

        // Release tips status to Release for employees whose tips were held for this month
        $heldCodes = collect($this->held_tips ?? [])
            ->pluck('employee_code')
            ->merge(
                $this->items()->where(DB::raw('UPPER(TRIM(tips_status))'), 'HOLD')->pluck('employee_code')
            )
            ->map(fn ($c) => strtoupper(trim((string) $c)))
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $held = $this->held_tips ?? [];
        if (! is_array($held)) {
            $held = [];
        }
        $existingHeldCodes = collect($held)->map(fn ($h) => strtoupper(trim((string) ($h['employee_code'] ?? ''))))->filter()->all();
        foreach ($heldCodes as $code) {
            if (! in_array($code, $existingHeldCodes, true)) {
                $held[] = [
                    'employee_code' => $code,
                    'reason' => 'Tips held for this report period',
                    'held_at' => now()->toDateTimeString(),
                ];
            }
        }

        $releasedCount = 0;
        if (! empty($heldCodes)) {
            $employees = Employee::all()->filter(function ($e) use ($heldCodes) {
                return in_array(strtoupper(trim((string) $e->employee_code)), $heldCodes, true);
            });
            foreach ($employees as $employee) {
                $employee->update(['tips_status' => 'Release']);
                $releasedCount++;
            }

            $this->items()
                ->where(function ($q) use ($heldCodes) {
                    $q->whereIn('employee_code', $heldCodes)
                        ->orWhereIn(DB::raw('UPPER(TRIM(employee_code))'), $heldCodes)
                        ->orWhere(DB::raw('UPPER(TRIM(tips_status))'), 'HOLD');
                })
                ->update(['tips_status' => 'Release']);
        }

        $this->update([
            'status' => 'validated',
            'held_tips' => $held,
            'validated_at' => now(),
            'validated_by' => $userId,
        ]);

        return [
            'adjustments_count' => $updatedCount,
            'released_held_count' => $releasedCount,
        ];
    }

    /**
     * Unlock the report, reverting applied tips adjustments to 'pending' and held employees to 'Hold'.
     */
    public function unlock(): int
    {
        $month = strtolower((string) ($this->month ?? ''));
        $year = (string) ($this->year ?? '');
        $processedCodes = $this->items()
            ->pluck('employee_code')
            ->map(fn ($c) => strtoupper(trim((string) $c)))
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $revertedCount = 0;
        if (! empty($processedCodes)) {
            $adjustmentsQuery = TipsAdjustment::query();
            if ($month !== '') {
                $adjustmentsQuery->whereRaw('LOWER(for_month) = ?', [$month]);
            }
            if ($year !== '') {
                $adjustmentsQuery->where('year', $year);
            }
            $revertedCount = $adjustmentsQuery
                ->whereIn('status', ['completed', 'applied'])
                ->whereIn(DB::raw('UPPER(TRIM(employee_id))'), $processedCodes)
                ->update(['status' => 'pending']);
        }

        $heldCodes = collect($this->held_tips ?? [])
            ->pluck('employee_code')
            ->map(fn ($c) => strtoupper(trim((string) $c)))
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        if (! empty($heldCodes)) {
            $employees = Employee::all()->filter(function ($e) use ($heldCodes) {
                return in_array(strtoupper(trim((string) $e->employee_code)), $heldCodes, true);
            });
            foreach ($employees as $employee) {
                $employee->update(['tips_status' => 'Hold']);
            }

            $this->items()
                ->where(function ($q) use ($heldCodes) {
                    $q->whereIn('employee_code', $heldCodes)
                        ->orWhereIn(DB::raw('UPPER(TRIM(employee_code))'), $heldCodes);
                })
                ->update(['tips_status' => 'Hold']);
        }

        $this->update([
            'status' => 'generated',
        ]);

        return $revertedCount;
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TipsReportItem::class);
    }
}
