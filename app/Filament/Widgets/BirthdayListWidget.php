<?php

namespace App\Filament\Widgets;

use App\Services\BirthdayListService;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Carbon\Carbon;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class BirthdayListWidget extends Widget
{
    use HasWidgetShield;

    protected string $view = 'filament.widgets.birthday-list-widget';

    protected static ?int $sort = 1;

    // Full column span so container extends, but width is capped in blade for elegant look
    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 1,
    ];

    public $month;

    public $year;

    public function mount()
    {
        $this->month = date('n'); // current month
        $this->year = date('Y');  // current year
    }

    /**
     * Get birthdays celebrating in the selected month.
     */
    public function getBirthdaysProperty(): Collection
    {
        if (empty($this->month) || empty($this->year)) {
            return collect();
        }

        $month = (int) $this->month;
        $year = (int) $this->year;
        $ver = (int) Cache::get('waldo:widgets:version', 1);

        return Cache::remember("waldo:widgets:v{$ver}:birthdays:{$year}_{$month}", 120, static function () use ($month, $year): Collection {
            return BirthdayListService::getEmployeesForMonth($month, $year);
        });
    }

    public function getMonthNameProperty(): string
    {
        if (empty($this->month)) {
            return '';
        }

        try {
            return Carbon::create(null, (int) $this->month)->format('F');
        } catch (\Exception) {
            return '';
        }
    }
}
