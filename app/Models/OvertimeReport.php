<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OvertimeReport extends Model
{
    protected $fillable = [
        'month',
        'year',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'year' => 'integer',
            'hr_validated_at' => 'datetime',
            'finance_validated_at' => 'datetime',
        ];
    }

    public function hrValidator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hr_validated_by');
    }

    public function financeValidator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finance_validated_by');
    }

    public function getPeriodLabelAttribute(): string
    {
        return Carbon::create($this->year, $this->month, 1)->format('F Y');
    }

    public function isHrValidated(): bool
    {
        return $this->hr_validated_at !== null;
    }

    public function isFinanceValidated(): bool
    {
        return $this->finance_validated_at !== null;
    }

    /**
     * Once HR validates an OT report, all entry/adjustment mutations for that month lock.
     */
    public function isLocked(): bool
    {
        return $this->isHrValidated();
    }

    public static function isPeriodLockedForDate(CarbonInterface|string|null $date): bool
    {
        if (blank($date)) {
            return false;
        }

        try {
            $parsed = $date instanceof CarbonInterface ? $date : Carbon::parse($date);
        } catch (\Throwable) {
            return false;
        }

        return static::query()
            ->where('month', $parsed->month)
            ->where('year', $parsed->year)
            ->whereNotNull('hr_validated_at')
            ->exists();
    }

    public function canUserValidateHr(?User $user): bool
    {
        if (! $user || $this->isHrValidated()) {
            return false;
        }

        return $user->isSuperAdmin()
            || $user->hasRole(['HR', 'HR Assist'])
            || Gate::forUser($user)->allows('ValidateHr:OvertimeReport');
    }

    public function canUserRevertHr(?User $user): bool
    {
        if (! $user || ! $this->isHrValidated()) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        $hasPermission = $user->hasRole(['HR', 'HR Assist'])
            || Gate::forUser($user)->allows('RevertHr:OvertimeReport');

        return $hasPermission
            && $this->hr_validated_by !== null
            && (int) $this->hr_validated_by === (int) $user->id;
    }

    public function canUserValidateFinance(?User $user): bool
    {
        if (! $user || ! $this->isHrValidated() || $this->isFinanceValidated()) {
            return false;
        }

        return $user->isSuperAdmin()
            || $user->hasRole('Finance')
            || Gate::forUser($user)->allows('ValidateFinance:OvertimeReport');
    }

    public function canUserRevertFinance(?User $user): bool
    {
        if (! $user || ! $this->isFinanceValidated()) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        $hasPermission = $user->hasRole('Finance')
            || Gate::forUser($user)->allows('RevertFinance:OvertimeReport');

        return $hasPermission
            && $this->finance_validated_by !== null
            && (int) $this->finance_validated_by === (int) $user->id;
    }

    public function validateHr(int $userId): bool
    {
        $updated = DB::transaction(function () use ($userId): bool {
            $locked = static::query()->whereKey($this->getKey())->lockForUpdate()->first();
            if (! $locked || $locked->isHrValidated()) {
                return false;
            }

            $locked->forceFill([
                'hr_validated_at' => now(),
                'hr_validated_by' => $userId,
            ])->save();

            return true;
        });

        $this->refresh();
        $this->load(['hrValidator:id,name', 'financeValidator:id,name']);

        return $updated;
    }

    public function revertHr(): bool
    {
        $updated = DB::transaction(function (): bool {
            $locked = static::query()->whereKey($this->getKey())->lockForUpdate()->first();
            if (! $locked || ! $locked->isHrValidated()) {
                return false;
            }

            // Reverting HR validation also invalidates any downstream Finance validation.
            $locked->forceFill([
                'hr_validated_at' => null,
                'hr_validated_by' => null,
                'finance_validated_at' => null,
                'finance_validated_by' => null,
            ])->save();

            return true;
        });

        $this->refresh();
        $this->load(['hrValidator:id,name', 'financeValidator:id,name']);

        return $updated;
    }

    public function validateFinance(int $userId): bool
    {
        $updated = DB::transaction(function () use ($userId): bool {
            $locked = static::query()->whereKey($this->getKey())->lockForUpdate()->first();
            if (! $locked || ! $locked->isHrValidated() || $locked->isFinanceValidated()) {
                return false;
            }

            $locked->forceFill([
                'finance_validated_at' => now(),
                'finance_validated_by' => $userId,
            ])->save();

            return true;
        });

        $this->refresh();
        $this->load(['hrValidator:id,name', 'financeValidator:id,name']);

        return $updated;
    }

    public function revertFinance(): bool
    {
        $updated = DB::transaction(function (): bool {
            $locked = static::query()->whereKey($this->getKey())->lockForUpdate()->first();
            if (! $locked || ! $locked->isFinanceValidated()) {
                return false;
            }

            $locked->forceFill([
                'finance_validated_at' => null,
                'finance_validated_by' => null,
            ])->save();

            return true;
        });

        $this->refresh();
        $this->load(['hrValidator:id,name', 'financeValidator:id,name']);

        return $updated;
    }
}
