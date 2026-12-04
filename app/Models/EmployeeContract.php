<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EmployeeContract extends Model
{
    use HasActionLogs;

    public const STAGE_NOT_STARTED = 'Not Started';

    public const STAGE_PRINTED = 'Printed';

    public const STAGE_SIGNED = 'Signed';

    public const STAGE_COPY_PROVIDED = 'Copy Provided';

    public const STAGE_COMPLETED = 'Completed';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'contract_label',
        'is_current',
        'printed_date',
        'printed_time',
        'printed_by',
        'signed_date',
        'signed_time',
        'signed_by',
        'copy_provided_date',
        'copy_provided_time',
        'copy_provided_by',
        'attachment_path',
        'remarks',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_current' => 'boolean',
            'printed_date' => 'date',
            'signed_date' => 'date',
            'copy_provided_date' => 'date',
            'printed_by' => 'integer',
            'signed_by' => 'integer',
            'copy_provided_by' => 'integer',
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (EmployeeContract $contract): void {
            if (blank($contract->contract_label)) {
                $contract->contract_label = 'Employment Contract';
            }

            $actorId = Auth::id();
            if ($actorId && ! $contract->exists && $contract->created_by === null) {
                $contract->created_by = $actorId;
            }
            if ($actorId) {
                $contract->updated_by = $actorId;
            }

            foreach ([
                ['date' => 'printed_date', 'time' => 'printed_time', 'by' => 'printed_by'],
                ['date' => 'signed_date', 'time' => 'signed_time', 'by' => 'signed_by'],
                ['date' => 'copy_provided_date', 'time' => 'copy_provided_time', 'by' => 'copy_provided_by'],
            ] as $map) {
                $dateField = $map['date'];
                $timeField = $map['time'];
                $byField = $map['by'];

                if (blank($contract->{$dateField})) {
                    $contract->{$timeField} = null;
                    $contract->{$byField} = null;
                } elseif ($contract->isDirty($dateField) || $contract->isDirty($timeField)) {
                    if ($actorId) {
                        $contract->{$byField} = $actorId;
                    }
                }
            }
        });

        static::saved(function (EmployeeContract $contract): void {
            if ($contract->is_current && filled($contract->employee_id)) {
                static::query()
                    ->where('employee_id', $contract->employee_id)
                    ->where('id', '!=', $contract->id)
                    ->where('is_current', true)
                    ->update(['is_current' => false]);
            }
        });
    }

    /**
     * Authorize super_admin, HR, HR Admin (plus Shield permission fallback).
     */
    public static function canManage(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->hasRole(['super_admin', 'HR', 'HR Admin'])
            || Gate::forUser($user)->allows('ManageContract:Employee');
    }

    /**
     * @return array<string, string>
     */
    public static function stageFilterOptions(): array
    {
        return [
            self::STAGE_NOT_STARTED => 'Not Started',
            self::STAGE_PRINTED => 'Printed (Pending Signature)',
            self::STAGE_SIGNED => 'Signed (Copy Pending)',
            self::STAGE_COPY_PROVIDED => 'Copy Provided (Partial)',
            self::STAGE_COMPLETED => 'Completed (All 3 Steps)',
            'missing_printed' => 'Missing Printed Date',
            'missing_signed' => 'Missing Signed Date',
            'missing_copy' => 'Missing Copy Provided',
        ];
    }

    protected function makeNormalizedTimeAttribute(): Attribute
    {
        return Attribute::make(
            get: static function (mixed $value): ?string {
                if (blank($value)) {
                    return null;
                }

                try {
                    return Carbon::parse((string) $value)->format('H:i');
                } catch (\Throwable) {
                    return (string) $value;
                }
            },
            set: static function (mixed $value): ?string {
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

    protected function printedTime(): Attribute
    {
        return $this->makeNormalizedTimeAttribute();
    }

    protected function signedTime(): Attribute
    {
        return $this->makeNormalizedTimeAttribute();
    }

    protected function copyProvidedTime(): Attribute
    {
        return $this->makeNormalizedTimeAttribute();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'employee_code');
    }

    public function printedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'printed_by');
    }

    public function signedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public function copyProvidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'copy_provided_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isPrinted(): bool
    {
        return $this->printed_date !== null;
    }

    public function isSigned(): bool
    {
        return $this->signed_date !== null;
    }

    public function isCopyProvided(): bool
    {
        return $this->copy_provided_date !== null;
    }

    public function getCompletedStepsCountAttribute(): int
    {
        return (int) $this->isPrinted() + (int) $this->isSigned() + (int) $this->isCopyProvided();
    }

    public function getStageStatusAttribute(): string
    {
        return static::stageStatusFor($this);
    }

    public function getStageColorAttribute(): string
    {
        return static::stageColorFor($this->stage_status);
    }

    public static function stageStatusFor(?self $contract): string
    {
        if (! $contract) {
            return self::STAGE_NOT_STARTED;
        }

        if ($contract->isPrinted() && $contract->isSigned() && $contract->isCopyProvided()) {
            return self::STAGE_COMPLETED;
        }

        if ($contract->isCopyProvided()) {
            return self::STAGE_COPY_PROVIDED;
        }

        if ($contract->isSigned()) {
            return self::STAGE_SIGNED;
        }

        if ($contract->isPrinted()) {
            return self::STAGE_PRINTED;
        }

        return self::STAGE_NOT_STARTED;
    }

    public static function stageColorFor(string $stage): string
    {
        return match ($stage) {
            self::STAGE_COMPLETED => 'success',
            self::STAGE_COPY_PROVIDED => 'info',
            self::STAGE_SIGNED => 'primary',
            self::STAGE_PRINTED => 'warning',
            default => 'gray',
        };
    }

    public function formatMilestoneDateTime(string $prefix): ?string
    {
        $date = $this->{"{$prefix}_date"};
        if (! $date) {
            return null;
        }

        $dateStr = Carbon::parse($date)->format('d M, Y');
        $time = $this->{"{$prefix}_time"};

        if (blank($time)) {
            return $dateStr;
        }

        try {
            return $dateStr.' • '.Carbon::parse((string) $time)->format('h:i A');
        } catch (\Throwable) {
            return $dateStr;
        }
    }

    public function formatMilestoneCompact(string $prefix): ?string
    {
        $date = $this->{"{$prefix}_date"};
        if (! $date) {
            return null;
        }

        $dateStr = Carbon::parse($date)->format('M d, y');
        $time = $this->{"{$prefix}_time"};

        if (blank($time)) {
            return $dateStr;
        }

        try {
            return $dateStr.' • '.Carbon::parse((string) $time)->format('h:i A');
        } catch (\Throwable) {
            return $dateStr;
        }
    }

    public static function applyStageConstraintToContractQuery(Builder $query, string $stage): Builder
    {
        return match ($stage) {
            self::STAGE_NOT_STARTED => $query
                ->whereNull('printed_date')
                ->whereNull('signed_date')
                ->whereNull('copy_provided_date'),
            self::STAGE_PRINTED => $query
                ->whereNotNull('printed_date')
                ->whereNull('signed_date')
                ->whereNull('copy_provided_date'),
            self::STAGE_SIGNED => $query
                ->whereNotNull('signed_date')
                ->whereNull('copy_provided_date'),
            self::STAGE_COPY_PROVIDED => $query
                ->whereNotNull('copy_provided_date')
                ->where(function (Builder $q): void {
                    $q->whereNull('printed_date')->orWhereNull('signed_date');
                }),
            self::STAGE_COMPLETED => $query
                ->whereNotNull('printed_date')
                ->whereNotNull('signed_date')
                ->whereNotNull('copy_provided_date'),
            'missing_printed' => $query->whereNull('printed_date'),
            'missing_signed' => $query->whereNull('signed_date'),
            'missing_copy' => $query->whereNull('copy_provided_date'),
            default => $query,
        };
    }

    public static function scopeEmployeesForStage(Builder $employeeQuery, string $stage): Builder
    {
        if (in_array($stage, [self::STAGE_NOT_STARTED, 'missing_printed', 'missing_signed', 'missing_copy'], true)) {
            return $employeeQuery->where(function (Builder $q) use ($stage): void {
                $q->whereDoesntHave('currentContract')
                    ->orWhereHas('currentContract', fn (Builder $c): Builder => static::applyStageConstraintToContractQuery($c, $stage));
            });
        }

        return $employeeQuery->whereHas(
            'currentContract',
            fn (Builder $c): Builder => static::applyStageConstraintToContractQuery($c, $stage),
        );
    }

    /**
     * Ensure an employee has at least one active/current contract tracker row.
     */
    public static function ensureCurrentContractForEmployee(string $employeeCode): self
    {
        $existing = static::query()
            ->where('employee_id', $employeeCode)
            ->where('is_current', true)
            ->first();

        if ($existing) {
            return $existing;
        }

        return static::create([
            'employee_id' => $employeeCode,
            'contract_label' => 'Employment Contract',
            'is_current' => true,
        ]);
    }

    /**
     * Backfill baseline contract records for employees that do not yet have any contract entry.
     */
    public static function syncMissingForEmployees(bool $activeOnly = false): int
    {
        $codes = Employee::query()
            ->when($activeOnly, fn (Builder $q): Builder => $q->where('employee_status', 'Active'))
            ->whereDoesntHave('contracts')
            ->pluck('employee_code')
            ->all();

        if (empty($codes)) {
            return 0;
        }

        $actorId = Auth::id();
        $now = now();
        $created = 0;

        DB::transaction(function () use ($codes, $actorId, $now, &$created): void {
            foreach (array_chunk($codes, 500) as $batch) {
                $rows = [];
                foreach ($batch as $code) {
                    $rows[] = [
                        'employee_id' => $code,
                        'contract_label' => 'Employment Contract',
                        'is_current' => true,
                        'created_by' => $actorId,
                        'updated_by' => $actorId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                static::query()->insert($rows);
                $created += count($rows);
            }
        });

        return $created;
    }
}
