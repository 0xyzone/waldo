<?php

namespace App\Models;

use App\Events\OvertimeReportLockdownUpdated;
use App\Traits\HasActionLogs;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OvertimeReport extends Model
{
    use HasActionLogs;

    protected $fillable = [
        'month',
        'year',
        'cutoff_date',
        'lockdown_at',
        'lockdown_set_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'year' => 'integer',
            'cutoff_date' => 'date',
            'lockdown_at' => 'datetime',
            'hr_validated_at' => 'datetime',
            'finance_validated_at' => 'datetime',
        ];
    }

    public function lockdownSetter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lockdown_set_by');
    }

    protected static function booted(): void
    {
        static::saved(function (OvertimeReport $report): void {
            if (! $report->wasChanged('lockdown_at')) {
                return;
            }

            try {
                broadcast(new OvertimeReportLockdownUpdated(
                    reportId: (int) $report->id,
                    lockdownAtIso: $report->lockdown_at?->toIso8601String(),
                ));
            } catch (\Throwable) {
                // Keep saving functional even if WebSocket server is temporarily unreachable.
            }
        });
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

    /**
     * Resolve [startDate, endDate] for a given OT report month/year.
     * Starts the day after the previous month's cutoff_date (or 1st of month if none),
     * and ends at this report's cutoff_date (or endOfMonth if none).
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function resolvePeriodRange(int $month, int $year, ?self $currentReport = null): array
    {
        $monthStart = Carbon::create($year, $month, 1)->startOfDay();
        $prevMonth = $monthStart->copy()->subMonth();

        $prevReport = static::query()
            ->where('month', $prevMonth->month)
            ->where('year', $prevMonth->year)
            ->first(['id', 'month', 'year', 'cutoff_date']);

        $start = $prevReport?->cutoff_date
            ? $prevReport->cutoff_date->copy()->startOfDay()->addDay()
            : $monthStart;

        $report = $currentReport ?? static::query()
            ->where('month', $month)
            ->where('year', $year)
            ->first(['id', 'month', 'year', 'cutoff_date']);

        $end = $report?->cutoff_date
            ? $report->cutoff_date->copy()->startOfDay()
            : $monthStart->copy()->endOfMonth()->startOfDay();

        if ($end->lt($start)) {
            $end = $start->copy();
        }

        return [$start, $end];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function getPeriodRange(): array
    {
        return static::resolvePeriodRange((int) $this->month, (int) $this->year, $this);
    }

    /**
     * @return list<Carbon>
     */
    public function getPeriodDates(): array
    {
        [$start, $end] = $this->getPeriodRange();
        $dates = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $dates[] = $cursor->copy();
            $cursor->addDay();
        }

        return $dates;
    }

    public function getPeriodRangeLabelAttribute(): string
    {
        [$start, $end] = $this->getPeriodRange();

        if ($start->year !== $end->year) {
            return $start->format('d M Y').' – '.$end->format('d M Y');
        }

        if ($start->month !== $end->month) {
            return $start->format('d M').' – '.$end->format('d M Y');
        }

        return $start->format('d').' – '.$end->format('d M Y');
    }

    public static function findReportForDate(CarbonInterface|string $date): ?self
    {
        $parsed = ($date instanceof CarbonInterface ? $date->copy() : Carbon::parse($date))->startOfDay();

        $currentMonthReport = static::query()
            ->where('month', $parsed->month)
            ->where('year', $parsed->year)
            ->first();

        if ($currentMonthReport?->cutoff_date && $parsed->gt($currentMonthReport->cutoff_date->copy()->startOfDay())) {
            $next = $parsed->copy()->startOfMonth()->addMonth();

            return static::query()
                ->where('month', $next->month)
                ->where('year', $next->year)
                ->first();
        }

        return $currentMonthReport;
    }

    public function isHrValidated(): bool
    {
        return $this->hr_validated_at !== null;
    }

    public function isFinanceValidated(): bool
    {
        return $this->finance_validated_at !== null;
    }

    public function isLockdownActive(): bool
    {
        return $this->lockdown_at !== null && now()->greaterThanOrEqualTo($this->lockdown_at);
    }

    /**
     * Once HR validates an OT report, or the lockdown deadline passes, entries lock.
     */
    public function isLocked(): bool
    {
        return $this->isHrValidated() || $this->isLockdownActive();
    }

    public function isLockedForUser(?User $user = null): bool
    {
        if ($this->isHrValidated()) {
            return true;
        }

        if (! $this->isLockdownActive()) {
            return false;
        }

        return ! ($user?->isSuperAdmin() ?? false);
    }

    public static function isPeriodLockedForDate(CarbonInterface|string|null $date, ?User $user = null): bool
    {
        if (blank($date)) {
            return false;
        }

        try {
            $report = static::findReportForDate($date);
        } catch (\Throwable) {
            return false;
        }

        $authUser = $user ?? Auth::user();
        $resolvedUser = $authUser instanceof User ? $authUser : null;

        return $report?->isLockedForUser($resolvedUser) ?? false;
    }

    public static function canUserManageLockdown(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->isSuperAdmin()
            || Gate::forUser($user)->allows('ManageLockdown:OvertimeReport');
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
