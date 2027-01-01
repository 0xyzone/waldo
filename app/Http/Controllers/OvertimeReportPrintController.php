<?php

namespace App\Http\Controllers;

use App\Filament\Pages\OvertimeSummary;
use App\Filament\Resources\OvertimeReports\OvertimeReportResource;
use App\Models\Employee;
use App\Models\OtSpecialDate;
use App\Models\OvertimeAdjustment;
use App\Models\OvertimeEntry;
use App\Models\OvertimeReport;
use App\Models\User;
use App\Services\OvertimeReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OvertimeReportPrintController extends Controller
{
    public function printBlockwise(OvertimeReport $report): Response
    {
        $user = $this->currentUser();
        $this->authorizeOvertimeReportPermission($user, $report, 'PrintBlockwise');

        return $this->renderBlockwiseForPeriod($report->month, $report->year);
    }

    private function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    private function authorizeOvertimeReportPermission(?User $user, OvertimeReport $report, string $action): void
    {
        $permissionKey = OvertimeReportResource::resolveShieldPermissionKey($action);

        abort_unless(
            $user !== null && (
                $user->isSuperAdmin()
                || (Gate::forUser($user)->allows('view', $report) && Gate::forUser($user)->allows($permissionKey))
            ),
            403,
        );
    }

    public function exportExcel(OvertimeReport $report): StreamedResponse
    {
        $user = $this->currentUser();
        $this->authorizeOvertimeReportPermission($user, $report, 'DownloadExcel');

        return OvertimeReportService::streamXlsxPayload(
            OvertimeReportService::buildFilteredExportPayload(
                report: $report,
                user: $user,
                format: 'full',
            )
        );
    }

    public function exportTotalsExcel(OvertimeReport $report): StreamedResponse
    {
        $user = $this->currentUser();
        $this->authorizeOvertimeReportPermission($user, $report, 'DownloadExcel');

        return OvertimeReportService::streamXlsxPayload(
            OvertimeReportService::buildFilteredExportPayload(
                report: $report,
                user: $user,
                format: 'totals',
            )
        );
    }

    public function printSummaryBlockwise(Request $request): Response
    {
        abort_unless(app(OvertimeSummary::class)->canShield('print'), 403);

        [$month, $year] = $this->resolvePeriod($request);

        return $this->renderBlockwiseForPeriod($month, $year);
    }

    public function printSummaryFinance(Request $request): Response
    {
        abort_unless(app(OvertimeSummary::class)->canShield('print'), 403);

        [$month, $year] = $this->resolvePeriod($request);

        return $this->renderFinanceForPeriod($month, $year);
    }

    public function exportSummaryExcel(Request $request): StreamedResponse
    {
        abort_unless(app(OvertimeSummary::class)->canShield('export'), 403);

        [$month, $year] = $this->resolvePeriod($request);

        return $this->streamSummaryExcelForPeriod($month, $year);
    }

    public function exportSummaryDailyExcel(Request $request): StreamedResponse
    {
        abort_unless(app(OvertimeSummary::class)->canShield('export'), 403);

        [$month, $year] = $this->resolvePeriod($request);

        return $this->streamDailyExcelForPeriod($month, $year);
    }

    private function resolvePeriod(Request $request): array
    {
        $month = max(1, min(12, $request->integer('month', (int) now()->month)));
        $year = max(2000, min(2100, $request->integer('year', (int) now()->year)));

        return [$month, $year];
    }

    private function buildScopedSummaryData(int $month, int $year): array
    {
        $user = $this->currentUser();
        $excludedCodes = $user?->getEffectiveOtExcludedEmployeeCodes() ?? [];
        $scopedBlockIds = OvertimeReportService::resolveScopedBlockIds($user);
        $unblockedCreatorId = OvertimeReportService::resolveUnblockedCreatorUserId($user, $scopedBlockIds);

        return OvertimeReportService::buildPeriodSummaryData($month, $year, $excludedCodes, $scopedBlockIds, $unblockedCreatorId);
    }

    private function renderBlockwiseForPeriod(int $month, int $year): Response
    {
        return response()->view('overtime.print-blockwise', $this->buildScopedSummaryData($month, $year));
    }

    private function renderFinanceForPeriod(int $month, int $year): Response
    {
        return response()->view('overtime.print-finance', $this->buildScopedSummaryData($month, $year));
    }

    private function streamSummaryExcelForPeriod(int $month, int $year): StreamedResponse
    {
        $data = $this->buildScopedSummaryData($month, $year);
        $periodSlug = Carbon::create($year, $month, 1)->format('Y_m_F');
        $filename = "OT_Summary_{$periodSlug}.csv";

        return response()->streamDownload(function () use ($data): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            $allBlocks = $data['allBlocks'];
            $headers = [
                'Employee Code',
                'Name',
                'Department',
                'Designation',
                'Normal Adj.',
                'Normal OT (x1.5)',
                'Special Adj.',
                'Special OT (x2)',
                'Total OT',
            ];
            foreach ($allBlocks as $blk) {
                $headers[] = "Block {$blk}";
            }
            $headers[] = 'Adjustment Details';
            fputcsv($handle, $headers);

            foreach ($data['employeeBlockSummary'] as $emp) {
                $row = [
                    $emp['employee_code'],
                    $emp['name'],
                    $emp['department'],
                    $emp['designation'],
                    number_format($emp['normal_adj'], 2, '.', ''),
                    number_format($emp['normal_hours'], 2, '.', ''),
                    number_format($emp['special_adj'], 2, '.', ''),
                    number_format($emp['special_hours'], 2, '.', ''),
                    number_format($emp['total_hours'], 2, '.', ''),
                ];
                foreach ($allBlocks as $blk) {
                    $row[] = number_format((float) ($emp['blocks'][$blk] ?? 0.0), 2, '.', '');
                }
                $row[] = $emp['remarks'];
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function streamDailyExcelForPeriod(int $month, int $year): StreamedResponse
    {
        $report = OvertimeReport::where('month', $month)->where('year', $year)->first();
        if ($report instanceof OvertimeReport) {
            return OvertimeReportService::streamXlsxPayload(
                OvertimeReportService::buildFilteredExportPayload(
                    report: $report,
                    user: $this->currentUser(),
                    format: 'full',
                )
            );
        }

        [$periodStart, $periodEnd] = OvertimeReport::resolvePeriodRange($month, $year, $report);

        $periodDates = [];
        $cursor = $periodStart->copy();
        while ($cursor->lte($periodEnd)) {
            $periodDates[] = $cursor->copy();
            $cursor->addDay();
        }
        $daysInPeriod = count($periodDates);

        $periodSlug = Carbon::create($year, $month, 1)->format('Y_m_F');
        $filename = "OT_Report_{$periodSlug}.xlsx";

        $user = $this->currentUser();
        $excludedCodes = $user?->getEffectiveOtExcludedEmployeeCodes() ?? [];
        $scopedBlockIds = OvertimeReportService::resolveScopedBlockIds($user);

        $entriesQuery = OvertimeEntry::with('block')
            ->whereBetween('ot_date', [$periodStart->toDateString(), $periodEnd->toDateString()]);

        if (! empty($excludedCodes)) {
            $entriesQuery->whereNotIn('employee_id', $excludedCodes);
        }

        if ($scopedBlockIds !== null) {
            if ($scopedBlockIds === []) {
                $entriesQuery->whereRaw('1 = 0');
            } else {
                $entriesQuery->whereIn('ot_block_id', $scopedBlockIds);
            }
        }

        $entries = $entriesQuery->get();

        $adjustments = $report
            ? OvertimeAdjustment::with('block')
                ->where('overtime_report_id', $report->id)
                ->when(! empty($excludedCodes), fn ($query) => $query->whereNotIn('employee_id', $excludedCodes))
                ->get()
                ->groupBy('employee_id')
            : collect();

        $specialDates = OtSpecialDate::whereBetween('date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->toArray();

        $entriesMap = [];
        foreach ($entries as $entry) {
            $dateStr = $entry->ot_date->toDateString();
            $entriesMap[$entry->employee_id][$dateStr][] = $entry;
        }

        $employees = Employee::with(['department', 'designation'])
            ->visibleForOtUser($this->currentUser())
            ->orderByRaw("CAST(REPLACE(UPPER(employee_code), 'CWD', '') AS UNSIGNED) ASC")
            ->orderBy('employee_code')
            ->get();

        $headers = ['Employee Code', 'Name', 'Department', 'Designation'];
        foreach ($periodDates as $dateObj) {
            $dateStr = $dateObj->toDateString();
            $label = $dateObj->month !== $month ? $dateObj->format('d M') : $dateObj->format('d');
            if (in_array($dateStr, $specialDates, true)) {
                $label .= ' (x2)';
            }
            $headers[] = $label;
        }
        $headers[] = 'Normal Adj.';
        $headers[] = 'Normal OT (x1.5)';
        $headers[] = 'Special Adj.';
        $headers[] = 'Special OT (x2)';
        $headers[] = 'Total OT';
        $headers[] = 'Block Breakdown';

        $rows = [];
        foreach ($employees as $emp) {
            $row = [
                $emp->employee_code,
                $emp->name,
                $emp->department?->name ?? '',
                $emp->designation?->name ?? '',
            ];

            $normal = 0.0;
            $special = 0.0;
            $blockTotals = [];

            foreach ($periodDates as $dateObj) {
                $dayItems = $entriesMap[$emp->employee_code][$dateObj->toDateString()] ?? [];
                if (empty($dayItems)) {
                    $row[] = '';

                    continue;
                }

                $parts = [];
                foreach ($dayItems as $item) {
                    $hrs = (float) $item->hours;
                    $blk = $item->block?->name ?? '?';
                    $parts[] = rtrim(rtrim(number_format($hrs, 2), '0'), '.')."({$blk})";
                    $blockTotals[$blk] = ($blockTotals[$blk] ?? 0.0) + $hrs;

                    if ($item->is_special_ot) {
                        $special += $hrs;
                    } else {
                        $normal += $hrs;
                    }
                }
                $row[] = implode(', ', $parts);
            }

            $empAdjs = $adjustments->get($emp->employee_code, collect());
            $normalAdj = (float) $empAdjs->where('ot_type', 'normal')->sum('hours');
            $specialAdj = (float) $empAdjs->where('ot_type', 'special')->sum('hours');

            foreach ($empAdjs as $adj) {
                if ($adj->ot_block_id) {
                    $blk = $adj->block?->name ?? '?';
                    $blockTotals[$blk] = ($blockTotals[$blk] ?? 0.0) + (float) $adj->hours;
                }
            }

            $netNormal = $normal + $normalAdj;
            $netSpecial = $special + $specialAdj;

            $row[] = round($normalAdj, 2);
            $row[] = round($netNormal, 2);
            $row[] = round($specialAdj, 2);
            $row[] = round($netSpecial, 2);
            $row[] = round($netNormal + $netSpecial, 2);
            $row[] = collect($blockTotals)
                ->map(fn ($h, $b) => "{$b}: ".rtrim(rtrim(number_format($h, 2), '0'), '.').'h')
                ->implode(' | ');

            $rows[] = $row;
        }

        $columnWidths = [
            1 => 15.0,
            2 => 24.0,
            3 => 20.0,
            4 => 22.0,
        ];
        for ($col = 5; $col <= 4 + $daysInPeriod; $col++) {
            $columnWidths[$col] = 11.0;
        }
        $summaryStart = 4 + $daysInPeriod;
        $columnWidths[$summaryStart + 1] = 13.0;
        $columnWidths[$summaryStart + 2] = 16.0;
        $columnWidths[$summaryStart + 3] = 13.0;
        $columnWidths[$summaryStart + 4] = 15.0;
        $columnWidths[$summaryStart + 5] = 13.0;
        $columnWidths[$summaryStart + 6] = 28.0;

        $numericStyle = $this->numericStyle();
        $boldNumericStyle = $this->numericStyle(bold: true);

        return $this->streamXlsxDownload(
            filename: $filename,
            headers: $headers,
            rows: $rows,
            columnWidths: $columnWidths,
            columnStyles: [
                $summaryStart => $numericStyle,
                $summaryStart + 1 => $numericStyle,
                $summaryStart + 2 => $numericStyle,
                $summaryStart + 3 => $numericStyle,
                $summaryStart + 4 => $boldNumericStyle,
            ],
        );
    }

    private function numericStyle(bool $bold = false): Style
    {
        $style = (new Style)
            ->setFormat('0.00')
            ->setCellAlignment(CellAlignment::RIGHT);

        if ($bold) {
            $style->setFontBold();
        }

        return $style;
    }

    /**
     * Stream an XLSX workbook via OpenSpout with shared header styling and column formatting.
     *
     * @param  list<string>  $headers
     * @param  list<list<int|float|string|null>>  $rows
     * @param  array<positive-int, float>  $columnWidths
     * @param  array<int, Style>  $columnStyles
     */
    private function streamXlsxDownload(
        string $filename,
        array $headers,
        array $rows,
        array $columnWidths = [],
        array $columnStyles = [],
    ): StreamedResponse {
        return response()->streamDownload(function () use ($headers, $rows, $columnWidths, $columnStyles): void {
            $options = new Options;
            foreach ($columnWidths as $colIndex => $width) {
                $options->setColumnWidth($width, $colIndex);
            }

            $writer = new XlsxWriter($options);
            $writer->openToFile('php://output');

            $headerStyle = (new Style)
                ->setFontBold()
                ->setFontColor('FFFFFF')
                ->setBackgroundColor('0F172A');

            $writer->addRow(Row::fromValues($headers, $headerStyle));

            foreach ($rows as $row) {
                $writer->addRow(Row::fromValuesWithStyles($row, null, $columnStyles));
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
