<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Leaver;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BirthdayListService
{
    /**
     * Employee statuses eligible to appear in monthly birthday lists before leaving-date checks.
     *
     * @var list<string>
     */
    public const ELIGIBLE_STATUSES = [
        'Active',
        'active',
        'Resigning this month',
        'Resigning This Month',
    ];

    /**
     * Fetch employees celebrating birthdays in the given month/year, enforcing:
     * 1) Joined before the 10th of the previous month.
     * 2) Eligible status (Active or Resigning This Month).
     * 3) Non-cancelled Leaver leaving_date is on/after their birthday day in the selected month.
     *
     * @return Collection<int, Employee>
     */
    public static function getEmployeesForMonth(int $month, int $year): Collection
    {
        if ($month < 1 || $month > 12 || $year < 1900 || $year > 2100) {
            return collect();
        }

        try {
            $selectedMonthStart = Carbon::createFromDate($year, $month, 1)->startOfDay();
        } catch (\Throwable) {
            return collect();
        }

        $cutoffDate = $selectedMonthStart->copy()->subMonth()->setDay(10)->startOfDay();
        $daysInSelectedMonth = $selectedMonthStart->daysInMonth;

        $candidates = Employee::with(['department:id,name', 'designation:id,name'])
            ->select([
                'employee_code',
                'name',
                'department_id',
                'designation_id',
                'dob_ad',
                'join_date_formatted',
                'employee_status',
                'dp_rank',
                'rank',
            ])
            ->whereIn('employee_status', self::ELIGIBLE_STATUSES)
            ->whereNotNull('dob_ad')
            ->whereMonth('dob_ad', $month)
            ->get();

        if ($candidates->isEmpty()) {
            return collect();
        }

        $activeLeavingDatesByCode = Leaver::query()
            ->whereIn('employee_id', $candidates->pluck('employee_code')->all())
            ->whereNotNull('leaving_date')
            ->where(function ($query): void {
                $query->whereNull('status')
                    ->orWhereRaw('LOWER(TRIM(status)) != ?', ['cancelled']);
            })
            ->orderByDesc('leaving_date')
            ->orderByDesc('id')
            ->get(['employee_id', 'leaving_date'])
            ->groupBy('employee_id')
            ->map(function (Collection $records): ?Carbon {
                $latest = $records->first();

                return $latest ? Employee::parseDateValue($latest->leaving_date) : null;
            });

        return $candidates
            ->filter(function (Employee $emp) use ($cutoffDate, $month, $year, $daysInSelectedMonth, $activeLeavingDatesByCode): bool {
                $joinDate = Employee::parseDateValue($emp->join_date_formatted);
                if (! $joinDate || ! $joinDate->lt($cutoffDate)) {
                    return false;
                }

                if (! $emp->dob_ad) {
                    return false;
                }

                $leavingDate = $activeLeavingDatesByCode->get($emp->employee_code);
                if ($leavingDate !== null) {
                    $birthdayDay = min((int) $emp->dob_ad->day, $daysInSelectedMonth);
                    $birthdayInSelectedMonth = Carbon::createFromDate($year, $month, $birthdayDay)->startOfDay();

                    if ($leavingDate->lt($birthdayInSelectedMonth)) {
                        return false;
                    }
                }

                return true;
            })
            ->map(function (Employee $emp): Employee {
                $emp->dob_day = $emp->dob_ad ? $emp->dob_ad->day : 99;

                return $emp;
            })
            ->sortBy([
                ['dp_rank', 'asc'],
                ['rank', 'asc'],
                ['dob_day', 'asc'],
            ])
            ->values();
    }
}
