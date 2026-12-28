<?php

namespace App\Support;

use App\Models\Adjustment;
use App\Models\BiometricAllotment;
use App\Models\Candidate;
use App\Models\EmployeeContract;
use App\Models\EmployeeIdPhoto;
use App\Models\EmployeePromotion;
use App\Models\EmployeeSuspension;
use App\Models\EmployeeTransfer;
use App\Models\IdCardFine;
use App\Models\IdCardHolderDistribution;
use App\Models\IdCardRequest;
use App\Models\Leaver;
use App\Models\NametagDistribution;
use App\Models\NametagFine;
use App\Models\PanelNotice;
use App\Models\PotentialTransfer;
use App\Models\SalaryIncrementRequest;
use App\Models\ScheduleRun;
use App\Models\TipsAdjustment;
use App\Models\UnofficialNametagRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class NavigationBadgeCache
{
    private const CACHE_KEY = 'waldo:nav_badges:v1';

    private const TTL_SECONDS = 300;

    /**
     * Request-level memoized map so all 20 resource badge calls share a single lookup.
     *
     * @var array<string, int>|null
     */
    private static ?array $memo = null;

    public static function get(string $key): ?string
    {
        $counts = self::all();
        $count = (int) ($counts[$key] ?? 0);

        return $count > 0 ? (string) $count : null;
    }

    public static function flush(): void
    {
        self::$memo = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, int>
     */
    public static function all(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        self::$memo = Cache::remember(self::CACHE_KEY, self::TTL_SECONDS, static function (): array {
            return [
                'adjustment' => Adjustment::query()->where('status', 'pending')->count(),
                'biometric_allotment' => BiometricAllotment::query()->where('status', 'Not Done Yet')->count(),
                'candidate' => Candidate::query()->where('status', 'pending')->count(),
                'employee_contract' => EmployeeContract::query()
                    ->where('is_current', true)
                    ->whereHas('employee', fn (Builder $q): Builder => EmployeeContract::scopeActiveEmployeesForContract($q))
                    ->where(function (Builder $q): void {
                        $q->whereNull('printed_date')
                            ->orWhereNull('signed_date')
                            ->orWhereNull('copy_provided_date');
                    })
                    ->count(),
                'employee_id_photo' => EmployeeIdPhoto::query()
                    ->where(function (Builder $q): void {
                        $q->whereNull('photo_path')
                            ->orWhere('photo_path', '');
                    })
                    ->whereHas('employee', fn (Builder $q): Builder => $q->where('employee_status', 'Active'))
                    ->count(),
                'employee_promotion' => EmployeePromotion::query()
                    ->where(function (Builder $q): void {
                        $q->where('acknowledged', false)
                            ->orWhere('hrms_synced', false);
                    })
                    ->count(),
                'employee_suspension' => EmployeeSuspension::query()->where('status', 'active')->count(),
                'employee_transfer' => EmployeeTransfer::query()
                    ->where(function (Builder $q): void {
                        $q->where('acknowledged', false)
                            ->orWhere('hrms_synced', false);
                    })
                    ->count(),
                'id_card_fine' => IdCardFine::query()
                    ->where(function (Builder $q): void {
                        $q->where('acknowledged', false)
                            ->orWhere('finance_acknowledged', false);
                    })
                    ->count(),
                'id_card_holder_distribution' => IdCardHolderDistribution::query()
                    ->where('status', IdCardHolderDistribution::STATUS_PENDING)
                    ->count(),
                'id_card_request' => IdCardRequest::query()->where('status', 'pending')->count(),
                'leaver' => Leaver::query()->where('offboarded', false)->count(),
                'nametag_distribution' => NametagDistribution::query()->where('status', 'Pending')->count(),
                'nametag_fine' => NametagFine::query()
                    ->where(function (Builder $q): void {
                        $q->where('acknowledged', false)
                            ->orWhere('finance_acknowledged', false);
                    })
                    ->count(),
                'panel_notice' => PanelNotice::query()->where('is_active', true)->count(),
                'potential_transfer' => PotentialTransfer::query()
                    ->whereIn('status', [
                        PotentialTransfer::STATUS_IN_TRAINING,
                        PotentialTransfer::STATUS_ELIGIBLE,
                    ])
                    ->count(),
                'salary_increment_request' => SalaryIncrementRequest::query()
                    ->where(function (Builder $q): void {
                        $q->where('hr_acknowledged', false)
                            ->orWhere('finance_acknowledged', false);
                    })
                    ->count(),
                'schedule_run' => ScheduleRun::query()->where('status', 'failed')->count(),
                'tips_adjustment' => TipsAdjustment::query()->where('status', 'pending')->count(),
                'unofficial_nametag_request' => UnofficialNametagRequest::query()->where('status', 'pending')->count(),
            ];
        });

        return self::$memo;
    }
}
