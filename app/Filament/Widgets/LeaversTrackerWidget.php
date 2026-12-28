<?php

namespace App\Filament\Widgets;

use App\Models\Leaver;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Carbon\Carbon;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class LeaversTrackerWidget extends Widget
{
    use HasWidgetShield;

    protected string $view = 'filament.widgets.leavers-tracker-widget';

    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 1,
    ];

    /**
     * Get leaver statistics.
     *
     * @return array<string, mixed>
     */
    public function getStatsProperty(): array
    {
        $ver = (int) Cache::get('waldo:widgets:version', 1);

        return Cache::remember("waldo:widgets:v{$ver}:leavers", 120, static function (): array {
            $today = Carbon::today();
            $agg = Leaver::query()->selectRaw('
                COUNT(*) as total_cnt,
                SUM(CASE WHEN MONTH(leaving_date) = ? AND YEAR(leaving_date) = ? THEN 1 ELSE 0 END) as month_cnt,
                SUM(CASE WHEN hold_salary = 1 THEN 1 ELSE 0 END) as salary_cnt,
                SUM(CASE WHEN hold_tips = 1 THEN 1 ELSE 0 END) as tips_cnt
            ', [$today->month, $today->year])->first();

            return [
                'total' => (int) ($agg->total_cnt ?? 0),
                'this_month' => (int) ($agg->month_cnt ?? 0),
                'salary_holds' => (int) ($agg->salary_cnt ?? 0),
                'tips_holds' => (int) ($agg->tips_cnt ?? 0),
            ];
        });
    }

    /**
     * Get recent and upcoming leavers.
     */
    public function getRecentLeaversProperty(): Collection
    {
        return Leaver::with(['employee.department', 'employee.designation'])
            ->orderBy('leaving_date', 'desc')
            ->take(4)
            ->get();
    }
}
