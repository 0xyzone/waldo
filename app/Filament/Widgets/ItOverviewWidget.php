<?php

namespace App\Filament\Widgets;

use App\Models\BiometricAllotment;
use App\Models\IdCardFine;
use App\Models\IdCardPrintReport;
use App\Models\IdCardRequest;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class ItOverviewWidget extends Widget
{
    use HasWidgetShield;

    protected string $view = 'filament.widgets.it-overview-widget';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 1,
    ];

    /**
     * Get real-time IT & Systems metrics.
     *
     * @return array<string, mixed>
     */
    public function getMetricsProperty(): array
    {
        $ver = (int) Cache::get('waldo:widgets:version', 1);

        return Cache::remember("waldo:widgets:v{$ver}:it_overview", 120, static function (): array {
            $idCounts = IdCardRequest::query()
                ->selectRaw('status, COUNT(*) as cnt')
                ->groupBy('status')
                ->pluck('cnt', 'status')
                ->all();

            $bioAgg = BiometricAllotment::query()->selectRaw('
                COUNT(*) as total_cnt,
                SUM(CASE WHEN enrolled_date IS NOT NULL THEN 1 ELSE 0 END) as enrolled_cnt
            ')->first();

            $fineAgg = IdCardFine::query()->selectRaw('
                COUNT(*) as total_cnt,
                COALESCE(SUM(amount), 0) as total_amount,
                SUM(CASE WHEN acknowledged = 0 OR finance_acknowledged = 0 THEN 1 ELSE 0 END) as pending_ack_cnt
            ')->first();

            $idPending = (int) ($idCounts['pending'] ?? 0);
            $idDesigned = (int) ($idCounts['designed'] ?? 0);
            $idSentForPrint = (int) ($idCounts['sent for print'] ?? 0);
            $idDone = (int) ($idCounts['done'] ?? 0);

            return [
                'id_pending' => $idPending,
                'id_designed' => $idDesigned,
                'id_sent_for_print' => $idSentForPrint,
                'id_done' => $idDone,
                'biometric_total' => (int) ($bioAgg->total_cnt ?? 0),
                'biometric_enrolled' => (int) ($bioAgg->enrolled_cnt ?? 0),
                'print_reports_count' => IdCardPrintReport::count(),
                'id_fines_total' => (int) ($fineAgg->total_cnt ?? 0),
                'id_fines_amount' => (float) ($fineAgg->total_amount ?? 0),
                'id_fines_pending_ack' => (int) ($fineAgg->pending_ack_cnt ?? 0),
                'action_required' => $idPending + $idDesigned,
            ];
        });
    }

    /**
     * Get recent active ID card requests.
     */
    public function getActiveRequestsProperty(): Collection
    {
        return IdCardRequest::where('status', '!=', 'done')
            ->orderBy('created_at', 'desc')
            ->take(4)
            ->get();
    }
}
