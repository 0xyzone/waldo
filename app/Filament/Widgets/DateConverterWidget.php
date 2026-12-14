<?php

namespace App\Filament\Widgets;

use App\Helpers\NepaliDate\NepaliDate;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Carbon\Carbon;
use Filament\Widgets\Widget;

class DateConverterWidget extends Widget
{
    use HasWidgetShield;

    protected string $view = 'filament.widgets.date-converter-widget';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 1,
    ];

    public string $activeTab = 'ad_to_bs'; // 'ad_to_bs' or 'bs_to_ad'

    // AD to BS properties
    public ?string $adDate = null;

    public ?string $convertedBsDate = null;

    public ?string $convertedBsDateNp = null;

    public ?string $convertedBsWeekday = null;

    public ?string $convertedBsWeekdayEn = null;

    public ?string $adDateFormatted = null;

    // BS to AD properties
    public ?string $bsDate = null;

    public ?string $bsYear = null;

    public ?string $bsMonth = null;

    public ?string $bsDay = null;

    public ?string $convertedAdDate = null;

    public ?string $convertedAdWeekday = null;

    public ?string $convertedAdWeekdayNp = null;

    // Age Calculator properties
    public string $ageMode = 'ad'; // 'ad' or 'bs'

    public ?string $ageDobAd = null;

    public ?string $ageDobBs = null;

    /** @var array{years: int, months: int, days: int, total_days: int, next_birthday_days: int, equivalent_date: ?string, error: ?string}|null */
    public ?array $ageResult = null;

    // Available BS years and days options
    public array $bsYears = [];

    public array $bsDays = [];

    public function mount(): void
    {
        // Populate BS years: range is 2000 to 2089
        $this->bsYears = range(2000, 2089);
        $this->bsDays = range(1, 32);

        // Initialize with today's date
        $today = Carbon::today();
        $this->adDate = $today->format('Y-m-d');

        $converter = new NepaliDate;

        // Initial AD to BS conversion
        $this->convertAdToBs();

        // Initial BS to AD properties (initialized with today's equivalent BS date)
        $convertedToday = $converter->convertAdToBs($today->year, $today->month, $today->day);
        if (! empty($convertedToday)) {
            $this->bsYear = (string) $convertedToday['year'];
            $this->bsMonth = (string) $convertedToday['month'];
            $this->bsDay = (string) $convertedToday['day'];
            $this->bsDate = sprintf('%04d.%02d.%02d', $convertedToday['year'], $convertedToday['month'], $convertedToday['day']);
        } else {
            $this->bsYear = '2083';
            $this->bsMonth = '4';
            $this->bsDay = '5';
            $this->bsDate = '2083.04.05';
        }

        $this->convertBsToAd();

        // Initialize Age Calculator with a sensible default (25 years ago)
        $defaultDob = $today->copy()->subYears(25);
        $this->ageDobAd = $defaultDob->format('Y-m-d');
        $defaultDobBs = $converter->convertAdToBs($defaultDob->year, $defaultDob->month, $defaultDob->day);
        $this->ageDobBs = ! empty($defaultDobBs)
            ? sprintf('%04d.%02d.%02d', $defaultDobBs['year'], $defaultDobBs['month'], $defaultDobBs['day'])
            : '2058.08.28';
        $this->calculateAge();
    }

    public function updatedAdDate(): void
    {
        $this->convertAdToBs();
    }

    public function updatedBsDate(): void
    {
        if (filled($this->bsDate)) {
            $parts = preg_split('/[.\-\/]/', trim($this->bsDate));
            if (is_array($parts) && count($parts) === 3) {
                $this->bsYear = (string) (int) $parts[0];
                $this->bsMonth = (string) (int) $parts[1];
                $this->bsDay = (string) (int) $parts[2];
            }
        }
        $this->convertBsToAd();
    }

    public function setAgeMode(string $mode): void
    {
        $this->ageMode = $mode === 'bs' ? 'bs' : 'ad';
        $this->calculateAge();
    }

    public function updatedAgeDobAd(): void
    {
        $this->calculateAge();
    }

    public function updatedAgeDobBs(): void
    {
        $this->calculateAge();
    }

    public function updatedBsYear(): void
    {
        $this->convertBsToAd();
    }

    public function updatedBsMonth(): void
    {
        $this->convertBsToAd();
    }

    public function updatedBsDay(): void
    {
        $this->convertBsToAd();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function swapTab(): void
    {
        if ($this->activeTab === 'ad_to_bs') {
            if ($this->convertedBsDate && ! str_contains($this->convertedBsDate, ' ') && ! str_contains($this->convertedBsDate, 'failed')) {
                $parts = explode('.', $this->convertedBsDate);
                if (count($parts) === 3) {
                    $this->bsYear = (string) (int) $parts[0];
                    $this->bsMonth = (string) (int) $parts[1];
                    $this->bsDay = (string) (int) $parts[2];
                    $this->bsDate = sprintf('%04d.%02d.%02d', (int) $parts[0], (int) $parts[1], (int) $parts[2]);
                    $this->convertBsToAd();
                }
            }
            $this->activeTab = 'bs_to_ad';
        } else {
            if ($this->convertedAdDate && ! str_contains($this->convertedAdDate, ' ') && ! str_contains($this->convertedAdDate, 'failed')) {
                $this->adDate = $this->convertedAdDate;
                $this->convertAdToBs();
            }
            $this->activeTab = 'ad_to_bs';
        }
    }

    public function setToday(): void
    {
        $today = Carbon::today();
        $this->adDate = $today->format('Y-m-d');
        $this->convertAdToBs();

        $converter = new NepaliDate;
        $convertedToday = $converter->convertAdToBs($today->year, $today->month, $today->day);
        if (! empty($convertedToday)) {
            $this->bsYear = (string) $convertedToday['year'];
            $this->bsMonth = (string) $convertedToday['month'];
            $this->bsDay = (string) $convertedToday['day'];
            $this->bsDate = sprintf('%04d.%02d.%02d', $convertedToday['year'], $convertedToday['month'], $convertedToday['day']);
        }
        $this->convertBsToAd();
    }

    public function convertAdToBs(): void
    {
        if (empty($this->adDate)) {
            $this->convertedBsDate = null;
            $this->convertedBsDateNp = null;
            $this->convertedBsWeekday = null;
            $this->convertedBsWeekdayEn = null;
            $this->adDateFormatted = null;

            return;
        }

        try {
            $date = Carbon::parse($this->adDate);
            $this->adDateFormatted = $date->format('l, F j, Y');
            $this->convertedBsWeekdayEn = $date->format('l');

            $converter = new NepaliDate;

            // Check if year is within range 1944 to 2033
            if ($date->year < 1944 || $date->year > 2033) {
                $this->convertedBsDate = 'Out of supported range (1944 - 2033)';
                $this->convertedBsDateNp = null;
                $this->convertedBsWeekday = null;

                return;
            }

            $converted = $converter->convertAdToBs($date->year, $date->month, $date->day);
            if (! empty($converted)) {
                $this->convertedBsDate = sprintf('%04d.%02d.%02d', $converted['year'], $converted['month'], $converted['day']);

                // Get detailed localized date information
                $detailsNp = $converter->getDetails($date->year, $date->month, $date->day, 'ad', 'np');

                if (! empty($detailsNp)) {
                    $this->convertedBsDateNp = sprintf('%s %s %s', $detailsNp['Y'], $detailsNp['F'], $detailsNp['j']);
                    $this->convertedBsWeekday = $detailsNp['l']; // weekday in nepali
                } else {
                    $this->convertedBsDateNp = null;
                    $this->convertedBsWeekday = null;
                }
            } else {
                $this->convertedBsDate = 'Conversion failed';
                $this->convertedBsDateNp = null;
                $this->convertedBsWeekday = null;
            }
        } catch (\Exception $e) {
            $this->convertedBsDate = 'Invalid Date';
            $this->convertedBsDateNp = null;
            $this->convertedBsWeekday = null;
        }
    }

    public function convertBsToAd(): void
    {
        if (empty($this->bsYear) || empty($this->bsMonth) || empty($this->bsDay)) {
            $this->convertedAdDate = null;
            $this->convertedAdWeekday = null;
            $this->convertedAdWeekdayNp = null;

            return;
        }

        try {
            $converter = new NepaliDate;
            $y = (int) $this->bsYear;
            $m = (int) $this->bsMonth;
            $d = (int) $this->bsDay;

            // Validate date in BS
            $validation = $converter->validateDate($y, $m, $d, 'bs');
            if (empty($validation)) {
                $this->convertedAdDate = 'Invalid BS Date';
                $this->convertedAdWeekday = null;
                $this->convertedAdWeekdayNp = null;

                return;
            }

            $converted = $converter->convertBsToAd($y, $m, $d);
            if (! empty($converted)) {
                $carbonDate = Carbon::createFromDate($converted['year'], $converted['month'], $converted['day']);
                $this->convertedAdDate = $carbonDate->format('Y-m-d');
                $this->convertedAdWeekday = $carbonDate->format('l'); // Day of week e.g. Tuesday

                $detailsNp = $converter->getDetails($converted['year'], $converted['month'], $converted['day'], 'ad', 'np');
                $this->convertedAdWeekdayNp = ! empty($detailsNp) ? $detailsNp['l'] : null;
            } else {
                $this->convertedAdDate = 'Conversion failed';
                $this->convertedAdWeekday = null;
                $this->convertedAdWeekdayNp = null;
            }
        } catch (\Exception $e) {
            $this->convertedAdDate = 'Invalid Date';
            $this->convertedAdWeekday = null;
            $this->convertedAdWeekdayNp = null;
        }
    }

    public function calculateAge(): void
    {
        $today = Carbon::today();
        $converter = new NepaliDate;

        try {
            $dobCarbon = null;
            $equivalentDate = null;

            if ($this->ageMode === 'bs') {
                if (blank($this->ageDobBs)) {
                    $this->ageResult = null;

                    return;
                }

                $parts = preg_split('/[.\-\/]/', trim($this->ageDobBs));
                if (! is_array($parts) || count($parts) !== 3) {
                    $this->ageResult = ['years' => 0, 'months' => 0, 'days' => 0, 'total_days' => 0, 'next_birthday_days' => 0, 'equivalent_date' => null, 'error' => 'Invalid BS date'];

                    return;
                }

                $y = (int) $parts[0];
                $m = (int) $parts[1];
                $d = (int) $parts[2];
                $converted = $converter->convertBsToAd($y, $m, $d);

                if (empty($converted)) {
                    $this->ageResult = ['years' => 0, 'months' => 0, 'days' => 0, 'total_days' => 0, 'next_birthday_days' => 0, 'equivalent_date' => null, 'error' => 'BS date out of supported range (2000–2089)'];

                    return;
                }

                $dobCarbon = Carbon::createFromDate($converted['year'], $converted['month'], $converted['day'])->startOfDay();
                $equivalentDate = 'AD: '.$dobCarbon->format('M j, Y');
            } else {
                if (blank($this->ageDobAd)) {
                    $this->ageResult = null;

                    return;
                }

                $dobCarbon = Carbon::parse($this->ageDobAd)->startOfDay();
                if ($dobCarbon->year >= 1944 && $dobCarbon->year <= 2033) {
                    $bsArr = $converter->convertAdToBs($dobCarbon->year, $dobCarbon->month, $dobCarbon->day);
                    if (! empty($bsArr)) {
                        $equivalentDate = sprintf('BS: %04d.%02d.%02d', $bsArr['year'], $bsArr['month'], $bsArr['day']);
                    }
                }
            }

            if ($dobCarbon->greaterThan($today)) {
                $this->ageResult = ['years' => 0, 'months' => 0, 'days' => 0, 'total_days' => 0, 'next_birthday_days' => 0, 'equivalent_date' => $equivalentDate, 'error' => 'Birth date cannot be in the future'];

                return;
            }

            $diff = $dobCarbon->diff($today);
            $totalDays = (int) $dobCarbon->diffInDays($today);

            $nextBirthday = $dobCarbon->copy()->year($today->year);
            if ($nextBirthday->lessThan($today)) {
                $nextBirthday->addYear();
            }
            $nextBirthdayDays = (int) $today->diffInDays($nextBirthday);

            $this->ageResult = [
                'years' => (int) $diff->y,
                'months' => (int) $diff->m,
                'days' => (int) $diff->d,
                'total_days' => $totalDays,
                'next_birthday_days' => $nextBirthdayDays,
                'equivalent_date' => $equivalentDate,
                'error' => null,
            ];
        } catch (\Throwable) {
            $this->ageResult = ['years' => 0, 'months' => 0, 'days' => 0, 'total_days' => 0, 'next_birthday_days' => 0, 'equivalent_date' => null, 'error' => 'Invalid date'];
        }
    }
}
