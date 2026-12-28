<?php

namespace App\Filament\Widgets;

use App\Models\IdCardHolderDistribution;
use App\Models\NametagDistribution;
use App\Models\NametagFine;
use App\Models\NametagReturn;
use App\Models\UnofficialNametagRequest;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Carbon\Carbon;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class PurchaseStoreOverviewWidget extends Widget
{
    use HasWidgetShield;

    protected string $view = 'filament.widgets.purchase-store-overview-widget';

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 1,
    ];

    /**
     * Get real-time Purchase & Store metrics.
     *
     * @return array<string, mixed>
     */
    public function getMetricsProperty(): array
    {
        $ver = (int) Cache::get('waldo:widgets:version', 1);

        return Cache::remember("waldo:widgets:v{$ver}:purchase_store", 120, static function (): array {
            $today = Carbon::today();
            $m = $today->month;
            $y = $today->year;

            $distAgg = NametagDistribution::query()->selectRaw('
                COUNT(*) as total_cnt,
                SUM(CASE WHEN MONTH(date) = ? AND YEAR(date) = ? THEN 1 ELSE 0 END) as month_cnt
            ', [$m, $y])->first();

            $fineAgg = NametagFine::query()->selectRaw('
                COUNT(*) as total_cnt,
                COALESCE(SUM(amount), 0) as total_amount,
                SUM(CASE WHEN acknowledged = 0 THEN 1 ELSE 0 END) as pending_ack_cnt
            ')->first();

            $reqAgg = UnofficialNametagRequest::query()->selectRaw("
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_cnt,
                SUM(CASE WHEN status != 'done' THEN 1 ELSE 0 END) as active_cnt
            ")->first();

            $retAgg = NametagReturn::query()->selectRaw('
                COUNT(*) as total_cnt,
                SUM(CASE WHEN MONTH(return_date) = ? AND YEAR(return_date) = ? THEN 1 ELSE 0 END) as month_cnt
            ', [$m, $y])->first();

            $holderAgg = IdCardHolderDistribution::query()->selectRaw('
                COUNT(*) as entries_cnt,
                COALESCE(SUM(quantity), 0) as units_total,
                COALESCE(SUM(CASE WHEN MONTH(distribution_date) = ? AND YEAR(distribution_date) = ? THEN quantity ELSE 0 END), 0) as units_month
            ', [$m, $y])->first();

            return [
                'distributed_total' => (int) ($distAgg->total_cnt ?? 0),
                'distributed_this_month' => (int) ($distAgg->month_cnt ?? 0),
                'fines_count' => (int) ($fineAgg->total_cnt ?? 0),
                'fines_amount' => (float) ($fineAgg->total_amount ?? 0),
                'fines_pending_ack' => (int) ($fineAgg->pending_ack_cnt ?? 0),
                'requests_pending' => (int) ($reqAgg->pending_cnt ?? 0),
                'requests_active' => (int) ($reqAgg->active_cnt ?? 0),
                'returns_total' => (int) ($retAgg->total_cnt ?? 0),
                'returns_this_month' => (int) ($retAgg->month_cnt ?? 0),
                'holder_units_total' => (int) ($holderAgg->units_total ?? 0),
                'holder_units_this_month' => (int) ($holderAgg->units_month ?? 0),
                'holder_entries_total' => (int) ($holderAgg->entries_cnt ?? 0),
            ];
        });
    }

    /**
     * Get recent active unofficial nametag requests.
     */
    public function getActiveRequestsProperty(): Collection
    {
        return UnofficialNametagRequest::where('status', '!=', 'done')
            ->orderBy('created_at', 'desc')
            ->take(4)
            ->get();
    }
}
