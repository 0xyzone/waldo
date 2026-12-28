<?php

namespace App\Filament\Widgets;

use App\Models\Adjustment;
use App\Models\EmployeePromotion;
use App\Models\EmployeeTransfer;
use App\Models\Leaver;
use App\Models\TerminatedEmployee;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Carbon\Carbon;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Cache;

class FinanceOverviewWidget extends Widget
{
    use HasWidgetShield;

    protected string $view = 'filament.widgets.finance-overview-widget';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 1,
    ];

    /**
     * Get real-time metrics across all Finance resources.
     *
     * @return array<string, mixed>
     */
    public function getMetricsProperty(): array
    {
        $ver = (int) Cache::get('waldo:widgets:version', 1);

        return Cache::remember("waldo:widgets:v{$ver}:finance_overview", 120, static function (): array {
            $adjAgg = Adjustment::query()->selectRaw("
                COUNT(*) as total_cnt,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_cnt,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_cnt
            ")->first();

            $today = Carbon::today();
            $leaverAgg = Leaver::query()->selectRaw('
                SUM(CASE WHEN hold_salary = 1 THEN 1 ELSE 0 END) as salary_holds_cnt,
                SUM(CASE WHEN hold_tips = 1 THEN 1 ELSE 0 END) as tips_holds_cnt,
                SUM(CASE WHEN MONTH(leaving_date) = ? AND YEAR(leaving_date) = ? THEN 1 ELSE 0 END) as month_cnt
            ', [$today->month, $today->year])->first();

            $totalTerminations = TerminatedEmployee::count();
            $pendingPromotionsHrms = EmployeePromotion::where('hrms_synced', false)->count();
            $pendingTransfersHrms = EmployeeTransfer::where('hrms_synced', false)->count();

            return [
                'adjustments_pending' => (int) ($adjAgg->pending_cnt ?? 0),
                'adjustments_approved' => (int) ($adjAgg->approved_cnt ?? 0),
                'adjustments_total' => (int) ($adjAgg->total_cnt ?? 0),
                'salary_holds' => (int) ($leaverAgg->salary_holds_cnt ?? 0),
                'tips_holds' => (int) ($leaverAgg->tips_holds_cnt ?? 0),
                'leavers_this_month' => (int) ($leaverAgg->month_cnt ?? 0),
                'total_terminations' => $totalTerminations,
                'pending_hrms_sync' => $pendingPromotionsHrms + $pendingTransfersHrms,
            ];
        });
    }
}
