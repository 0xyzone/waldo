<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class Employee extends Model
{
    use HasActionLogs;

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'employee_code';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The "type" of the auto-incrementing ID.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'employee_code',
        'department_id',
        'designation_id',
        'dp_rank',
        'rank',
        'name',
        'gender',
        'join_date_formatted',
        'contact_number',
        'email',
        'citizenship_number',
        'citizenship_issue_date',
        'citizenship_issue_place',
        'ssid',
        'dob_ad',
        'dob_bs',
        'marital_status',
        'employee_status',
        'tips_amount',
        'tips_adj',
        'tips_status',
        'point_value',
        'tips_blank',
        'publish_tips',
        'tips_fixed',
        'hrms_password',
        'first_name',
        'middle_name',
        'last_name',
        'onboarded',
        'is_manager',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dob_ad' => 'date',
            'tips_amount' => 'decimal:2',
            'tips_adj' => 'decimal:2',
            'point_value' => 'decimal:4',
            'tips_blank' => 'boolean',
            'publish_tips' => 'boolean',
            'tips_fixed' => 'boolean',
            'is_manager' => 'boolean',
        ];
    }

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::created(function (Employee $employee): void {
            EmployeeIdPhoto::firstOrCreate([
                'employee_code' => $employee->employee_code,
            ]);

            EmployeeIdVerification::ensureForEmployeeCode($employee->employee_code);
        });

        static::saving(function (Employee $employee) {
            if ($employee->tips_amount === null && $employee->designation_id) {
                $designation = $employee->relationLoaded('designation')
                    ? $employee->designation
                    : Designation::find($employee->designation_id);

                if ($designation && $designation->default_tips_amount !== null) {
                    $employee->tips_amount = (float) $designation->default_tips_amount + (float) ($employee->tips_adj ?? 0);
                }
            }
        });
    }

    /**
     * Get the department that the employee belongs to.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Get the designation that the employee belongs to.
     */
    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    /**
     * Get all of the adjustments for the Employee
     */
    public function adjustments(): HasMany
    {
        return $this->hasMany(Adjustment::class, 'employee_id', 'employee_code');
    }

    /**
     * Get the leaver record associated with the Employee.
     */
    public function leaver(): HasOne
    {
        return $this->hasOne(Leaver::class, 'employee_id', 'employee_code');
    }

    /**
     * Get the terminated employee record associated with the Employee.
     */
    public function terminatedEmployee(): HasOne
    {
        return $this->hasOne(TerminatedEmployee::class, 'employee_id', 'employee_code');
    }

    /**
     * Get the tips adjustment record associated with the Employee.
     */
    public function tipsAdjustment(): HasMany
    {
        return $this->hasMany(TipsAdjustment::class, 'employee_id', 'employee_code');
    }

    /**
     * Get the suspensions associated with the Employee.
     */
    public function suspensions(): HasMany
    {
        return $this->hasMany(EmployeeSuspension::class, 'employee_id', 'employee_code');
    }

    /**
     * Get the nametag distributions associated with the Employee.
     */
    public function nametagDistributions(): HasMany
    {
        return $this->hasMany(NametagDistribution::class, 'employee_id', 'employee_code');
    }

    /**
     * Get the nametag returns associated with the Employee.
     */
    public function nametagReturns(): HasMany
    {
        return $this->hasMany(NametagReturn::class, 'employee_id', 'employee_code');
    }

    /**
     * Get the nametag fines associated with the Employee.
     */
    public function nametagFines(): HasMany
    {
        return $this->hasMany(NametagFine::class, 'employee_id', 'employee_code');
    }

    /**
     * Get the ID card fines associated with the Employee.
     */
    public function idCardFines(): HasMany
    {
        return $this->hasMany(IdCardFine::class, 'employee_id', 'employee_code');
    }

    /**
     * Get all promotions for the Employee.
     */
    public function promotions(): HasMany
    {
        return $this->hasMany(EmployeePromotion::class, 'employee_id', 'employee_code');
    }

    /**
     * Get all transfers for the Employee.
     */
    public function transfers(): HasMany
    {
        return $this->hasMany(EmployeeTransfer::class, 'employee_id', 'employee_code');
    }

    /**
     * Get all potential transfers for the Employee.
     */
    public function potentialTransfers(): HasMany
    {
        return $this->hasMany(PotentialTransfer::class, 'employee_id', 'employee_code');
    }

    /**
     * Get all contracts (current and historical/renewed) for the Employee.
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(EmployeeContract::class, 'employee_id', 'employee_code')
            ->orderByDesc('is_current')
            ->orderByDesc('id');
    }

    /**
     * Get the employee's active/current employment contract record.
     */
    public function currentContract(): HasOne
    {
        return $this->hasOne(EmployeeContract::class, 'employee_id', 'employee_code')
            ->where('is_current', true)
            ->orderByDesc('id');
    }

    /**
     * Get the latest suspension record for the Employee.
     */
    public function latestSuspension(): HasOne
    {
        return $this->hasOne(EmployeeSuspension::class, 'employee_id', 'employee_code')->latestOfMany();
    }

    /**
     * Get the manual attendance record for the Employee.
     */
    public function manualAttendance(): HasOne
    {
        return $this->hasOne(ManualAttendanceEmployee::class, 'employee_code', 'employee_code');
    }

    /**
     * Get the manual attendance staff designation record for the Employee.
     */
    public function manualAttendanceStaff(): HasOne
    {
        return $this->hasOne(ManualAttendanceStaff::class, 'employee_code', 'employee_code');
    }

    /**
     * Get the ID card photo record for the Employee.
     */
    public function idPhoto(): HasOne
    {
        return $this->hasOne(EmployeeIdPhoto::class, 'employee_code', 'employee_code');
    }

    /**
     * Get the ID card QR verification token record for the Employee.
     */
    public function idVerification(): HasOne
    {
        return $this->hasOne(EmployeeIdVerification::class, 'employee_code', 'employee_code');
    }

    /**
     * Get all security scan verification logs for the Employee.
     */
    public function idVerificationLogs(): HasMany
    {
        return $this->hasMany(IdCardVerificationLog::class, 'employee_code', 'employee_code');
    }

    /**
     * Check if the employee is incomplete.
     */
    public function isIncomplete()
    {
        $checkFields = [
            'designation_id',
            'name',
            'gender',
            'join_date_formatted',
            'contact_number',
            'email',
            'citizenship_number',
            'citizenship_issue_date',
            'citizenship_issue_place',
            'dob_ad',
            'marital_status',
            'tips_amount',
            'point_value',
        ];

        $incompleteFields = collect($checkFields)->filter(function ($field) {
            return $this->{$field} == null;
        })->values();

        return $incompleteFields->count() > 0 ? $incompleteFields : false;
    }

    /**
     * Scope a query to only include incomplete employees.
     */
    public function scopeIsIncomplete(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('designation_id')
                ->orWhereNull('name')
                ->orWhereNull('gender')
                ->orWhereNull('join_date_formatted')
                ->orWhereNull('contact_number')
                ->orWhereNull('email')
                ->orWhereNull('citizenship_number')
                ->orWhereNull('citizenship_issue_date')
                ->orWhereNull('citizenship_issue_place')
                ->orWhereNull('dob_ad')
                ->orWhereNull('marital_status')
                ->orWhereNull('tips_amount')
                ->orWhereNull('point_value');
        });
    }

    /**
     * Scope a query to only include active employees who completed 6 months last month
     * (joining date between 15th of the month 8 months prior and 14th of the month 7 months prior to current date).
     */
    public function scopeCompletedSixMonths(Builder $query, ?Carbon $asOf = null): Builder
    {
        $base = ($asOf ? $asOf->copy() : now())->copy()->startOfMonth();
        $start = $base->copy()->subMonths(8)->format('Y-m-15');
        $end = $base->copy()->subMonths(7)->format('Y-m-14');

        return $query->where('employee_status', 'Active')
            ->whereRaw("COALESCE(STR_TO_DATE(REPLACE(join_date_formatted, ',', ''), '%d %M %Y'), STR_TO_DATE(join_date_formatted, '%Y-%m-%d')) BETWEEN ? AND ?", [
                $start,
                $end,
            ]);
    }

    public function getAgeAttribute()
    {
        if (empty($this->dob_ad)) {
            return null;
        }

        return Carbon::parse($this->dob_ad)->age;
    }

    /**
     * Restrict an Employee query to records visible to the given user in Overtime screens.
     */
    public function scopeVisibleForOtUser(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isSuperAdmin()) {
            return $query;
        }

        $excludedCodes = $user->getOtDirectlyExcludedEmployeeCodes();
        $excludedDeptIds = $user->getOtExcludedDepartmentIds();

        if (! empty($excludedCodes)) {
            $query->whereNotIn('employee_code', $excludedCodes);
        }

        if (! empty($excludedDeptIds)) {
            $query->where(function (Builder $q) use ($excludedDeptIds): void {
                $q->whereNull('department_id')
                    ->orWhereNotIn('department_id', $excludedDeptIds);
            });
        }

        return $query;
    }

    /**
     * Explicit date formats supported for joining date strings and manual inputs.
     *
     * Matching explicit formats prevents PHP strtotime() / Carbon::parse() from interpreting
     * a comma-separated 4-digit year (e.g. "03 December, 2025") as an HH:MM time (20:25)
     * and falling back to the current calendar year.
     *
     * @var list<string>
     */
    private const JOIN_DATE_FORMATS = [
        '!d F, Y',
        '!j F, Y',
        '!d F Y',
        '!j F Y',
        '!d M, Y',
        '!j M, Y',
        '!d M Y',
        '!j M Y',
        '!F d, Y',
        '!F j, Y',
        '!F d Y',
        '!F j Y',
        '!M d, Y',
        '!M j, Y',
        '!M d Y',
        '!M j Y',
        '!Y-m-d',
        '!Y.m.d',
        '!Y/m/d',
        '!d-m-Y',
        '!d/m/Y',
    ];

    /**
     * Parse a stored or user-supplied date value as a start-of-day Carbon instance while preserving
     * explicit years even when formatted with commas (e.g. "03 December, 2025").
     */
    public static function parseDateValue(CarbonInterface|string|null $value): ?Carbon
    {
        if ($value instanceof CarbonInterface) {
            return Carbon::instance($value)->startOfDay();
        }

        $normalized = preg_replace('/\s+/', ' ', trim((string) ($value ?? '')));

        if ($normalized === null || $normalized === '') {
            return null;
        }

        foreach (self::JOIN_DATE_FORMATS as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $normalized);
                $plainFormat = ltrim($format, '!');

                if ($parsed !== false && strcasecmp($parsed->format($plainFormat), $normalized) === 0) {
                    return $parsed->startOfDay();
                }
            } catch (\Throwable) {
                continue;
            }
        }

        // Remove commas immediately preceding a 4-digit year (e.g. "15 September , 2026")
        // so strtotime() does not parse the year as an HHMM time while keeping weekday commas intact.
        $cleaned = preg_replace('/([A-Za-z0-9])\s*,\s*(\d{4})\b/', '$1 $2', $normalized) ?? $normalized;

        try {
            return Carbon::parse($cleaned)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Parse the employee's joining date from join_date_formatted as a start-of-day Carbon instance.
     */
    public function getJoinDate(): ?Carbon
    {
        return static::parseDateValue($this->join_date_formatted);
    }

    /**
     * Return a human-readable reason if OT cannot be logged for the given date based on joining date,
     * ignoring any role bypasses. Returns null when the date is on or after the joining date.
     */
    public function getOtPreJoiningReason(CarbonInterface|string|null $date = null): ?string
    {
        $joinDate = $this->getJoinDate();

        if (! $joinDate) {
            return 'No Joining Date is recorded for this employee. Set a Joining Date before recording OT.';
        }

        if ($date !== null && $date !== '') {
            $targetDate = static::parseDateValue($date);

            if ($targetDate !== null && $targetDate->lt($joinDate)) {
                return 'OT cannot be entered before joining date (Joined '.$joinDate->format('d M, Y').').';
            }
        }

        return null;
    }

    /**
     * Return the joining-date error for an OT entry date and actor (super_admin bypasses), or null if allowed.
     */
    public function getOtJoiningEligibilityError(CarbonInterface|string|null $date = null, ?User $user = null): ?string
    {
        if ($user?->isSuperAdmin()) {
            return null;
        }

        return $this->getOtPreJoiningReason($date);
    }

    /**
     * Return the joining-date error for a monthly OT adjustment and actor (super_admin bypasses), or null if allowed.
     */
    public function getOtAdjustmentEligibilityError(
        CarbonInterface|string|null $adjustmentDate,
        ?int $reportYear = null,
        ?int $reportMonth = null,
        ?User $user = null,
    ): ?string {
        if ($user?->isSuperAdmin()) {
            return null;
        }

        $joinDate = $this->getJoinDate();

        if (! $joinDate) {
            return 'No Joining Date is recorded for this employee. Set a Joining Date before recording OT adjustments.';
        }

        if (filled($adjustmentDate)) {
            $reason = $this->getOtPreJoiningReason($adjustmentDate);

            if ($reason !== null) {
                return str_replace('OT cannot be entered', 'OT adjustment cannot be entered', $reason);
            }

            return null;
        }

        if ($reportYear !== null && $reportMonth !== null) {
            $reportMonthEnd = Carbon::create($reportYear, $reportMonth, 1)->endOfMonth()->startOfDay();
            if ($joinDate->gt($reportMonthEnd)) {
                return 'OT adjustment cannot be entered for this month before joining date (Joined '.$joinDate->format('d M, Y').').';
            }
        }

        return null;
    }

    /**
     * Assert model-level joining date eligibility for an OT entry or adjustment (respecting super_admin bypass).
     *
     * @throws ValidationException
     */
    public static function assertOtDateEligible(
        ?string $employeeCode,
        CarbonInterface|string|null $date = null,
        ?int $reportYear = null,
        ?int $reportMonth = null,
        ?self $loadedEmployee = null,
        string $errorField = 'ot_date',
    ): void {
        $actor = Auth::user();
        $user = $actor instanceof User ? $actor : null;

        if ($user?->isSuperAdmin() || blank($employeeCode)) {
            return;
        }

        $employee = ($loadedEmployee && $loadedEmployee->employee_code === $employeeCode)
            ? $loadedEmployee
            : static::query()
                ->select(['employee_code', 'name', 'join_date_formatted'])
                ->where('employee_code', $employeeCode)
                ->first();

        if (! $employee) {
            return;
        }

        $error = ($reportYear !== null && $reportMonth !== null)
            ? $employee->getOtAdjustmentEligibilityError($date, $reportYear, $reportMonth, $user)
            : $employee->getOtJoiningEligibilityError($date, $user);

        if ($error !== null) {
            throw ValidationException::withMessages([
                $errorField => $error,
            ]);
        }
    }

    /**
     * Build OpenGraph share metadata and public preview summary for the employee profile route.
     *
     * @return array{
     *     title: string,
     *     description: string,
     *     image: string,
     *     imageAlt: string,
     *     isCustomPhoto: bool,
     *     url: string,
     *     name: string,
     *     department: string,
     *     designation: string,
     * }
     */
    public function profileShareMeta(bool $publicMinimal = false): array
    {
        $this->loadMissing($publicMinimal ? ['idPhoto'] : ['department:id,name', 'designation:id,name', 'idPhoto']);

        $name = trim((string) ($this->name ?? $this->employee_code));
        $photoPath = ltrim((string) ($this->idPhoto?->photo_path ?? ''), '/');
        $hasCustomPhoto = $photoPath !== '' && Storage::disk(EmployeeIdPhoto::PHOTO_DISK)->exists($photoPath);
        $image = $hasCustomPhoto
            ? ($this->idPhoto?->photo_url ?? asset('pwa-icons/icon-512x512.png'))
            : asset('pwa-icons/icon-512x512.png');

        if ($publicMinimal) {
            return [
                'title' => "{$name} — Waldo Kamkaj",
                'description' => "Sign in to view {$name}'s profile on Waldo Kamkaj.",
                'image' => $image,
                'imageAlt' => $hasCustomPhoto ? "{$name} — Profile Photo" : 'Waldo Kamkaj Logo',
                'isCustomPhoto' => $hasCustomPhoto,
                'url' => route('employees.profile', ['employee' => $this->employee_code]),
                'name' => $name,
                'department' => '',
                'designation' => '',
            ];
        }

        $department = trim((string) ($this->department?->name ?? ''));
        $designation = trim((string) ($this->designation?->name ?? ''));

        $title = "View Profile of {$name} — Waldo Kamkaj";

        $descParts = array_values(array_filter([
            $name,
            $department !== '' ? $department : 'Unassigned Department',
            $designation !== '' ? $designation : null,
        ]));
        $description = implode(' • ', $descParts);

        return [
            'title' => $title,
            'description' => $description,
            'image' => $image,
            'imageAlt' => $hasCustomPhoto ? "{$name} — Profile Photo" : 'Waldo Kamkaj Logo',
            'isCustomPhoto' => $hasCustomPhoto,
            'url' => route('employees.profile', ['employee' => $this->employee_code]),
            'name' => $name,
            'department' => $department !== '' ? $department : 'Unassigned Department',
            'designation' => $designation,
        ];
    }
}
