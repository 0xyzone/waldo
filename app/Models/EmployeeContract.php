<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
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
     * Employee statuses considered active for automatic contract creation and initialization.
     *
     * @var list<string>
     */
    public const CONTRACT_ACTIVE_STATUSES = [
        'Active',
        'Resigning This Month',
        'Resigning this month',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'contract_label',
        'is_current',
        'printed_date',
        'printed_by',
        'signed_date',
        'signed_by',
        'copy_provided_date',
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
                ['date' => 'printed_date', 'by' => 'printed_by'],
                ['date' => 'signed_date', 'by' => 'signed_by'],
                ['date' => 'copy_provided_date', 'by' => 'copy_provided_by'],
            ] as $map) {
                $dateField = $map['date'];
                $byField = $map['by'];

                if (blank($contract->{$dateField})) {
                    $contract->{$byField} = null;
                } elseif ($contract->isDirty($dateField) && $actorId) {
                    $contract->{$byField} = $actorId;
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
     * Authorize Employee Contract management via Shield permissions (with super_admin bypass).
     */
    public static function canManage(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->isSuperAdmin()
            || Gate::forUser($user)->any([
                'ManageContract:Employee',
                'Create:EmployeeContract',
                'Update:EmployeeContract',
            ]);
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

    public function formatMilestoneDate(string $prefix, string $format = 'd M, Y'): ?string
    {
        $date = $this->{"{$prefix}_date"};
        if (! $date) {
            return null;
        }

        return Carbon::parse($date)->format($format);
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
     * Determine whether an employee status is eligible for automatic contract creation.
     */
    public static function isEligibleActiveStatus(?string $status): bool
    {
        if ($status === null) {
            return false;
        }

        return in_array(strtolower(trim($status)), ['active', 'resigning this month'], true);
    }

    /**
     * Scope an Employee query to staff eligible for automatic contract tracking.
     */
    public static function scopeActiveEmployeesForContract(Builder $employeeQuery): Builder
    {
        return $employeeQuery->whereIn('employee_status', self::CONTRACT_ACTIVE_STATUSES);
    }

    /**
     * Determine whether this record represents a contract renewal rather than the initial Employment Contract.
     */
    public function isRenewal(): bool
    {
        $label = trim((string) $this->contract_label);

        if ($label !== '' && $label !== 'Employment Contract') {
            return true;
        }

        if ($this->exists && filled($this->employee_id)) {
            return static::query()
                ->where('employee_id', $this->employee_id)
                ->where('id', '<', $this->id)
                ->exists();
        }

        return false;
    }

    /**
     * Resolve the linked LetterTemplate ID for the given contract (or default Employment Contract).
     */
    public static function resolveLetterTemplateId(?self $contract = null): ?string
    {
        if ($contract?->isRenewal()) {
            $renewalTemplateId = AppSetting::get('letter_template_contract_renewal_id');
            if (filled($renewalTemplateId)) {
                return (string) $renewalTemplateId;
            }
        }

        $defaultTemplateId = AppSetting::get('letter_template_contract_id');

        return filled($defaultTemplateId) ? (string) $defaultTemplateId : null;
    }

    /**
     * Ensure an active employee has at least one active/current contract tracker row.
     */
    public static function ensureCurrentContractForEmployee(string $employeeCode, bool $activeOnly = true): ?self
    {
        if ($activeOnly) {
            $isEligible = static::scopeActiveEmployeesForContract(
                Employee::query()->where('employee_code', $employeeCode)
            )->exists();

            if (! $isEligible) {
                return null;
            }
        }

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
     * Backfill baseline contract records for active employees that do not yet have any contract entry.
     */
    public static function syncMissingForEmployees(bool $activeOnly = true): int
    {
        $codes = Employee::query()
            ->when($activeOnly, fn (Builder $q): Builder => static::scopeActiveEmployeesForContract($q))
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
