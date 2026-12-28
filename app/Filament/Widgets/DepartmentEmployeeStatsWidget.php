<?php

namespace App\Filament\Widgets;

use App\Models\Department;
use App\Models\Employee;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Cache;

class DepartmentEmployeeStatsWidget extends Widget
{
    use HasWidgetShield;

    protected string $view = 'filament.widgets.department-employee-stats-widget';

    protected static ?int $sort = 99;

    // Full column span to let us constraint layout max-width in blade
    protected int|string|array $columnSpan = 'full';

    /**
     * Get statistics of departments and their designations.
     */
    public function getStatsProperty(): array
    {
        $ver = (int) Cache::get('waldo:widgets:version', 1);

        return Cache::remember("waldo:widgets:v{$ver}:department_stats", 120, static function (): array {
            $deptModels = Department::where('is_active', true)
                ->with(['designations' => fn ($query) => $query->where('is_active', true)])
                ->get();

            $activeEmployees = Employee::with('designation:id,name')
                ->select([
                    'employee_code',
                    'name',
                    'department_id',
                    'designation_id',
                    'gender',
                    'join_date_formatted',
                    'employee_status',
                    'tips_status',
                    'onboarded',
                ])
                ->where('employee_status', 'Active')
                ->get();

            $employeesByDept = $activeEmployees->groupBy('department_id');
            $desigCounts = $activeEmployees->groupBy('designation_id')->map->count();

            return $deptModels->map(function ($department) use ($employeesByDept, $desigCounts) {
                $deptEmployees = $employeesByDept->get($department->id, collect());

                $designations = $department->designations->map(function ($designation) use ($desigCounts) {
                    return [
                        'name' => $designation->name,
                        'count' => (int) ($desigCounts[$designation->id] ?? 0),
                    ];
                });

                $employees = $deptEmployees->map(function ($emp) {
                    $joinDate = $emp->getJoinDate();

                    return [
                        'code' => $emp->employee_code,
                        'name' => $emp->name,
                        'gender' => $emp->gender ?? 'N/A',
                        'join_date' => $emp->join_date_formatted ?? 'N/A',
                        'status' => $emp->employee_status,
                        'designation' => $emp->designation ? $emp->designation->name : 'N/A',
                        'tips_status' => $emp->tips_status ?? 'N/A',
                        'onboarded' => strtolower($emp->onboarded ?? '') === 'yes',
                        'on_boarded' => $emp->onboarded ?? 'no',
                        'join_years' => $joinDate ? max(0, $joinDate->diffInYears(now())) : 0,
                    ];
                });

                $totalEmp = $employees->count();
                $males = $employees->where('gender', 'Male')->count();
                $females = $employees->where('gender', 'Female')->count();
                $others = $totalEmp - $males - $females;

                $genderStats = [
                    'male_percent' => $totalEmp > 0 ? round(($males / $totalEmp) * 100) : 0,
                    'female_percent' => $totalEmp > 0 ? round(($females / $totalEmp) * 100) : 0,
                    'other_percent' => $totalEmp > 0 ? round(($others / $totalEmp) * 100) : 0,
                    'male_count' => $males,
                    'female_count' => $females,
                ];

                $avgTenure = $employees->avg('join_years') ?? 0;

                return [
                    'id' => $department->id,
                    'name' => $department->name,
                    'count' => $totalEmp,
                    'designations' => $designations->toArray(),
                    'employees' => $employees->toArray(),
                    'stats' => [
                        'gender' => $genderStats,
                        'avg_tenure' => round($avgTenure, 1),
                    ],
                ];
            })->toArray();
        });
    }
}
