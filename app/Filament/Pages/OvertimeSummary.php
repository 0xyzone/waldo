<?php

namespace App\Filament\Pages;

use Agroezinger\FilamentShieldEnhanced\Traits\HasPageShield;
use App\Models\User;
use App\Services\OvertimeReportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class OvertimeSummary extends Page
{
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Overtime';

    protected static ?string $navigationLabel = 'OT Monthly Summary';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.pages.overtime-summary';

    public int $month;

    public int $year;

    public static function getShieldPagePermissions(): array
    {
        return [
            'view' => 'View OT Monthly Summary',
            'print' => 'Print Block-wise & Finance Summary',
            'export' => 'Download Excel Exports',
        ];
    }

    public function mount(): void
    {
        $this->month = (int) now()->month;
        $this->year = (int) now()->year;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printBlockwise')
                ->label('Print Block-wise OT')
                ->icon('heroicon-o-printer')
                ->color('info')
                ->visible(fn (): bool => $this->canShield('print'))
                ->url(fn (): string => route('overtime.summary.print-blockwise', ['month' => $this->month, 'year' => $this->year]), shouldOpenInNewTab: true),
            Action::make('printFinance')
                ->label('Print Finance Summary')
                ->icon('heroicon-o-document-text')
                ->color('primary')
                ->visible(fn (): bool => $this->canShield('print'))
                ->url(fn (): string => route('overtime.summary.print-finance', ['month' => $this->month, 'year' => $this->year]), shouldOpenInNewTab: true),
            Action::make('exportSummaryExcel')
                ->label('Download Summary Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->visible(fn (): bool => $this->canShield('export'))
                ->url(fn (): string => route('overtime.summary.export-summary-excel', ['month' => $this->month, 'year' => $this->year])),
            Action::make('exportDailyExcel')
                ->label('Download Daily Sheet Excel')
                ->icon('heroicon-o-table-cells')
                ->color('gray')
                ->visible(fn (): bool => $this->canShield('export'))
                ->url(fn (): string => route('overtime.summary.export-daily-excel', ['month' => $this->month, 'year' => $this->year])),
        ];
    }

    /**
     * @var array<string, array<string, mixed>>
     */
    protected array $summaryCache = [];

    /**
     * @return array<string, mixed>
     */
    protected function getScopedSummaryData(): array
    {
        $key = "{$this->month}-{$this->year}";
        if (isset($this->summaryCache[$key])) {
            return $this->summaryCache[$key];
        }

        $authUser = Auth::user();
        $user = $authUser instanceof User ? $authUser : null;
        $excludedCodes = $user?->getEffectiveOtExcludedEmployeeCodes() ?? [];
        $scopedBlockIds = OvertimeReportService::resolveScopedBlockIds($user);
        $unblockedCreatorId = OvertimeReportService::resolveUnblockedCreatorUserId($user, $scopedBlockIds);

        return $this->summaryCache[$key] = OvertimeReportService::buildPeriodSummaryData(
            month: $this->month,
            year: $this->year,
            excludedEmployeeCodes: $excludedCodes,
            scopedBlockIds: $scopedBlockIds,
            unblockedCreatorUserId: $unblockedCreatorId,
        );
    }

    public function getBlockSummary(): Collection
    {
        return $this->getScopedSummaryData()['blockSummary'];
    }

    public function getEmployeeSummary(): Collection
    {
        return $this->getScopedSummaryData()['employeeBlockSummary'];
    }
}
