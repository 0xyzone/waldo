<?php

namespace App\Filament\Widgets;

use App\Models\Employee;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Cache;

class WorkforceOverviewWidget extends Widget
{
    use HasWidgetShield;

    protected string $view = 'filament.widgets.workforce-overview-widget';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 1,
    ];

    /**
     * Get real-time workforce metrics.
     *
     * @return array<string, mixed>
     */
    public function getMetricsProperty(): array
    {
        $ver = (int) Cache::get('waldo:widgets:version', 1);

        return Cache::remember("waldo:widgets:v{$ver}:workforce", 120, static function (): array {
            $agg = Employee::query()->selectRaw("
                COUNT(*) as total_cnt,
                SUM(CASE WHEN employee_status = 'Active' THEN 1 ELSE 0 END) as active_cnt,
                SUM(CASE WHEN employee_status = 'Suspended' THEN 1 ELSE 0 END) as suspended_cnt,
                SUM(CASE WHEN employee_status IN ('Resigning This Month', 'Resigning this month') THEN 1 ELSE 0 END) as resigning_cnt,
                SUM(CASE WHEN tips_status = 'Hold' THEN 1 ELSE 0 END) as tips_hold_cnt,
                SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END) as male_cnt,
                SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) as female_cnt
            ")->first();

            $total = (int) ($agg->total_cnt ?? 0);
            $active = (int) ($agg->active_cnt ?? 0);
            $suspended = (int) ($agg->suspended_cnt ?? 0);
            $resigning = (int) ($agg->resigning_cnt ?? 0);
            $tipsHold = (int) ($agg->tips_hold_cnt ?? 0);
            $male = (int) ($agg->male_cnt ?? 0);
            $female = (int) ($agg->female_cnt ?? 0);
            $otherGender = max(0, $total - ($male + $female));

            $malePercent = $total > 0 ? round(($male / $total) * 100, 1) : 0;
            $femalePercent = $total > 0 ? round(($female / $total) * 100, 1) : 0;

            return [
                'total' => $total,
                'active' => $active,
                'suspended' => $suspended,
                'resigning' => $resigning,
                'tips_hold' => $tipsHold,
                'male' => $male,
                'female' => $female,
                'other_gender' => $otherGender,
                'male_percent' => $malePercent,
                'female_percent' => $femalePercent,
            ];
        });
    }
}
