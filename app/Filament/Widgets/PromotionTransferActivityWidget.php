<?php

namespace App\Filament\Widgets;

use App\Models\EmployeePromotion;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Carbon\Carbon;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class PromotionTransferActivityWidget extends Widget
{
    use HasWidgetShield;

    protected string $view = 'filament.widgets.promotion-transfer-activity-widget';

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 1,
    ];

    /**
     * Get promotions statistics.
     *
     * @return array<string, mixed>
     */
    public function getStatsProperty(): array
    {
        $ver = (int) Cache::get('waldo:widgets:version', 1);

        return Cache::remember("waldo:widgets:v{$ver}:promotions", 120, static function (): array {
            $today = Carbon::today();
            $agg = EmployeePromotion::query()->selectRaw('
                COUNT(*) as total_cnt,
                SUM(CASE WHEN MONTH(promotion_date) = ? AND YEAR(promotion_date) = ? THEN 1 ELSE 0 END) as month_cnt,
                SUM(CASE WHEN acknowledged = 1 THEN 1 ELSE 0 END) as ack_cnt,
                SUM(CASE WHEN hrms_synced = 1 THEN 1 ELSE 0 END) as hrms_cnt
            ', [$today->month, $today->year])->first();

            $total = (int) ($agg->total_cnt ?? 0);
            $acknowledged = (int) ($agg->ack_cnt ?? 0);
            $hrmsSynced = (int) ($agg->hrms_cnt ?? 0);

            return [
                'total' => $total,
                'this_month' => (int) ($agg->month_cnt ?? 0),
                'acknowledged' => $acknowledged,
                'pending_ack' => $total - $acknowledged,
                'hrms_synced' => $hrmsSynced,
                'pending_hrms' => $total - $hrmsSynced,
            ];
        });
    }

    /**
     * Get recent promotion activities.
     */
    public function getRecentPromotionsProperty(): Collection
    {
        return EmployeePromotion::with(['employee', 'fromDesignation', 'toDesignation'])
            ->orderBy('promotion_date', 'desc')
            ->take(4)
            ->get();
    }
}
