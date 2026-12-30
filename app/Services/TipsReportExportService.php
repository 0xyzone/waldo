<?php

namespace App\Services;

use App\Models\TipsDepartmentMapping;
use App\Models\TipsReport;
use App\Models\TipsReportItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TipsReportExportService
{
    /**
     * Ordered metadata map for all selectable TipsReportItem columns.
     *
     * @return array<string, array{
     *     label: string,
     *     type: 'text'|'int'|'decimal',
     *     decimals?: int,
     *     summable?: bool,
     *     width: float
     * }>
     */
    public static function getColumnDefinitions(): array
    {
        return [
            'row_index' => ['label' => '#', 'type' => 'int', 'width' => 7.0],
            'employee_code' => ['label' => 'Code', 'type' => 'text', 'width' => 13.0],
            'employee_name' => ['label' => 'Employee Name', 'type' => 'text', 'width' => 25.0],
            'department' => ['label' => 'Department / Tab', 'type' => 'text', 'width' => 18.0],
            'designation' => ['label' => 'Designation', 'type' => 'text', 'width' => 22.0],
            'department_rank' => ['label' => 'Dept. Rank', 'type' => 'int', 'width' => 12.0],
            'designation_rank' => ['label' => 'Desig. Rank', 'type' => 'int', 'width' => 12.0],
            'join_date' => ['label' => 'Join Date', 'type' => 'text', 'width' => 15.0],
            'working_duration' => ['label' => 'Tenure', 'type' => 'text', 'width' => 16.0],
            'working_days' => ['label' => 'Working Days', 'type' => 'decimal', 'decimals' => 2, 'width' => 14.0],
            'present_days' => ['label' => 'Present Days', 'type' => 'decimal', 'decimals' => 2, 'width' => 14.0],
            'absent_days' => ['label' => 'Absent Days', 'type' => 'decimal', 'decimals' => 2, 'width' => 13.0],
            'total_leaves' => ['label' => 'Leaves', 'type' => 'decimal', 'decimals' => 2, 'width' => 11.0],
            'late_in_count' => ['label' => 'Late In', 'type' => 'int', 'width' => 10.0],
            'early_out_count' => ['label' => 'Early Out', 'type' => 'int', 'width' => 11.0],
            'missing_punch_in_count' => ['label' => 'Missing Punch', 'type' => 'int', 'width' => 14.0],
            'completion_factor' => ['label' => 'Compl. Factor', 'type' => 'decimal', 'decimals' => 2, 'width' => 14.0],
            'point_value' => ['label' => 'Point Value (PV)', 'type' => 'decimal', 'decimals' => 4, 'width' => 16.0],
            'base_tips_amount' => ['label' => 'Base Tips', 'type' => 'decimal', 'decimals' => 2, 'summable' => true, 'width' => 15.0],
            'tips_percentage' => ['label' => 'Tips %', 'type' => 'decimal', 'decimals' => 2, 'width' => 11.0],
            'percentage_to_deduct' => ['label' => 'Error Deduct %', 'type' => 'decimal', 'decimals' => 2, 'width' => 14.0],
            'amount_to_adjust' => ['label' => 'Adj (+)', 'type' => 'decimal', 'decimals' => 2, 'summable' => true, 'width' => 13.0],
            'amount_to_deduct' => ['label' => 'Deduct (-)', 'type' => 'decimal', 'decimals' => 2, 'summable' => true, 'width' => 13.0],
            'calculated_tips' => ['label' => 'Calculated Tips', 'type' => 'decimal', 'decimals' => 2, 'summable' => true, 'width' => 16.0],
            'unrounded_amount' => ['label' => 'Unrounded Amount', 'type' => 'decimal', 'decimals' => 2, 'summable' => true, 'width' => 17.0],
            'final_distribution_amount' => ['label' => 'Actual Payout', 'type' => 'decimal', 'decimals' => 2, 'summable' => true, 'width' => 16.0],
            'tips_status' => ['label' => 'Tips Status', 'type' => 'text', 'width' => 13.0],
            'is_blank' => ['label' => 'Blank Tips', 'type' => 'text', 'width' => 12.0],
            'is_fixed' => ['label' => 'Fixed Tips', 'type' => 'text', 'width' => 12.0],
            'publish_tips' => ['label' => 'Publish Tips', 'type' => 'text', 'width' => 13.0],
            'is_left_out' => ['label' => 'Left Out', 'type' => 'text', 'width' => 11.0],
        ];
    }

    /**
     * Option labels for the column CheckboxList.
     *
     * @return array<string, string>
     */
    public static function getColumnOptions(): array
    {
        $options = [];
        foreach (static::getColumnDefinitions() as $key => $meta) {
            $options[$key] = $meta['label'];
        }

        return $options;
    }

    /**
     * Default columns matching the standard Tips Report table view.
     *
     * @return list<string>
     */
    public static function getDefaultColumns(): array
    {
        return [
            'row_index',
            'employee_code',
            'employee_name',
            'department',
            'designation',
            'working_duration',
            'completion_factor',
            'point_value',
            'base_tips_amount',
            'total_leaves',
            'absent_days',
            'missing_punch_in_count',
            'tips_percentage',
            'percentage_to_deduct',
            'amount_to_adjust',
            'amount_to_deduct',
            'final_distribution_amount',
            'tips_status',
        ];
    }

    /**
     * Resolve ordered department/tab names for a TipsReport (matching ViewTipsReport tabs).
     *
     * @return list<string>
     */
    public static function getReportDepartments(TipsReport $report): array
    {
        $masterPages = TipsDepartmentMapping::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('page_name')
            ->all();

        $existingDepts = TipsReportItem::query()
            ->where('tips_report_id', $report->id)
            ->whereNotNull('department')
            ->distinct()
            ->pluck('department')
            ->all();

        $merged = array_unique(array_merge($masterPages, $existingDepts));
        $final = array_values(array_filter(
            $merged,
            static fn ($dept): bool => ! in_array($dept, ['None Employee', 'Left Outs', 'Summary'], true),
        ));

        if (in_array('None Employee', $merged, true)) {
            $final[] = 'None Employee';
        }

        $hasLeftOuts = in_array('Left Outs', $existingDepts, true)
            || TipsReportItem::query()
                ->where('tips_report_id', $report->id)
                ->where('is_left_out', true)
                ->exists();

        if ($hasLeftOuts) {
            $final[] = 'Left Outs';
        }

        return $final;
    }

    /**
     * Query TipsReportItem rows matching scope, departments, and tips status in canonical order.
     *
     * @param  'all'|'active_tab'|'selected_departments'  $scope
     * @param  list<string>  $departments
     * @param  'all'|'Release'|'Hold'  $tipsStatus
     * @return Collection<int, TipsReportItem>
     */
    public static function queryScopedItems(
        TipsReport $report,
        string $scope = 'all',
        array $departments = [],
        string $tipsStatus = 'all',
    ): Collection {
        $query = TipsReportItem::query()->where('tips_report_id', $report->id);

        if ($scope === 'active_tab' || $scope === 'selected_departments') {
            $cleanDepts = array_values(array_unique(array_filter(
                array_map(static fn ($d): string => trim((string) $d), $departments),
                static fn (string $d): bool => $d !== '',
            )));

            if ($cleanDepts === []) {
                return collect();
            }

            $includeLeftOuts = in_array('Left Outs', $cleanDepts, true);
            $normalDepts = array_values(array_filter(
                $cleanDepts,
                static fn (string $d): bool => $d !== 'Left Outs',
            ));

            $query->where(function ($outer) use ($includeLeftOuts, $normalDepts): void {
                if ($normalDepts !== []) {
                    $outer->where(function ($q) use ($normalDepts): void {
                        $q->where('is_left_out', false)
                            ->whereIn('department', $normalDepts);
                    });
                }

                if ($includeLeftOuts) {
                    $method = $normalDepts !== [] ? 'orWhere' : 'where';
                    $outer->{$method}(function ($q): void {
                        $q->where('is_left_out', true)
                            ->orWhere('department', 'Left Outs');
                    });
                }
            });
        }

        if ($tipsStatus === 'Release' || $tipsStatus === 'Hold') {
            $query->whereRaw('UPPER(TRIM(COALESCE(tips_status, ""))) = ?', [strtoupper($tipsStatus)]);
        }

        return $query->orderByHierarchy()->get();
    }

    /**
     * Normalize selected column keys preserving canonical order.
     *
     * @param  array<int, string>  $selectedColumns
     * @return list<string>
     */
    public static function resolveSelectedColumns(array $selectedColumns): array
    {
        $definitions = static::getColumnDefinitions();
        $selectedSet = array_flip(array_map('strval', $selectedColumns));
        $ordered = array_values(array_filter(
            array_keys($definitions),
            static fn (string $key): bool => isset($selectedSet[$key]),
        ));

        return $ordered !== [] ? $ordered : static::getDefaultColumns();
    }

    /**
     * Resolve display tab group for an item (`Left Outs` or item department).
     */
    public static function resolveItemTabName(TipsReportItem $item): string
    {
        if ((bool) $item->is_left_out || trim((string) $item->department) === 'Left Outs') {
            return 'Left Outs';
        }

        return filled($item->department) ? (string) $item->department : 'Unassigned';
    }

    /**
     * Resolve raw scalar/formatted value for a column cell.
     */
    public static function resolveCellValue(TipsReportItem $item, string $columnKey, int $rowIndex): mixed
    {
        return match ($columnKey) {
            'row_index' => $rowIndex,
            'employee_code' => $item->employee_code ?: '-',
            'employee_name' => $item->employee_name ?: '-',
            'department' => static::resolveItemTabName($item),
            'designation' => $item->designation ?: '-',
            'department_rank' => $item->department_rank !== null ? (int) $item->department_rank : '-',
            'designation_rank' => $item->designation_rank !== null ? (int) $item->designation_rank : '-',
            'join_date' => $item->join_date ?: '-',
            'working_duration' => $item->working_duration ?: '-',
            'working_days' => $item->working_days !== null ? round((float) $item->working_days, 2) : 0.0,
            'present_days' => $item->present_days !== null ? round((float) $item->present_days, 2) : 0.0,
            'absent_days' => $item->absent_days !== null ? round((float) $item->absent_days, 2) : 0.0,
            'total_leaves' => $item->total_leaves !== null ? round((float) $item->total_leaves, 2) : 0.0,
            'late_in_count' => (int) ($item->late_in_count ?? 0),
            'early_out_count' => (int) ($item->early_out_count ?? 0),
            'missing_punch_in_count' => (int) ($item->missing_punch_in_count ?? 0),
            'completion_factor' => $item->completion_factor !== null ? round((float) $item->completion_factor, 2) : 0.0,
            'point_value' => $item->point_value !== null ? round((float) $item->point_value, 4) : 0.0,
            'base_tips_amount' => $item->is_blank || $item->base_tips_amount === null ? '-' : round((float) $item->base_tips_amount, 2),
            'tips_percentage' => $item->tips_percentage !== null ? round((float) $item->tips_percentage, 2) : 0.0,
            'percentage_to_deduct' => $item->percentage_to_deduct !== null ? round((float) $item->percentage_to_deduct, 2) : 0.0,
            'amount_to_adjust' => round((float) ($item->amount_to_adjust ?? 0), 2),
            'amount_to_deduct' => round((float) ($item->amount_to_deduct ?? 0), 2),
            'calculated_tips' => ($item->is_blank || $item->calculated_tips === null) ? '-' : round((float) $item->calculated_tips, 2),
            'unrounded_amount' => ($item->is_blank || $item->unrounded_amount === null) ? '-' : round((float) $item->unrounded_amount, 2),
            'final_distribution_amount' => ($item->is_blank || $item->final_distribution_amount === null) ? '-' : round((float) $item->final_distribution_amount, 2),
            'tips_status' => $item->tips_status ?: 'Release',
            'is_blank' => $item->is_blank ? 'Yes' : 'No',
            'is_fixed' => $item->is_fixed ? 'Yes' : 'No',
            'publish_tips' => $item->publish_tips ? 'Yes' : 'No',
            'is_left_out' => $item->is_left_out ? 'Yes' : 'No',
            default => '-',
        };
    }

    /**
     * Build the export payload structure (testable without streaming HTTP output).
     *
     * @param  array<int, string>  $selectedColumns
     * @param  'all'|'active_tab'|'selected_departments'  $scope
     * @param  list<string>  $departments
     * @param  'all'|'Release'|'Hold'  $tipsStatus
     * @param  'combined'|'per_department'  $layout
     * @return array{
     *     filename: string,
     *     columns: list<string>,
     *     items_count: int,
     *     sheets: list<array<string, mixed>>
     * }
     */
    public function buildPayload(
        TipsReport $report,
        array $selectedColumns,
        string $scope = 'all',
        array $departments = [],
        string $tipsStatus = 'all',
        string $layout = 'combined',
        bool $includeSummary = true,
    ): array {
        $columns = static::resolveSelectedColumns($selectedColumns);
        $items = static::queryScopedItems($report, $scope, $departments, $tipsStatus);
        $definitions = static::getColumnDefinitions();

        $sheets = [];
        $usedSheetNames = [];

        if ($items->isNotEmpty()) {
            if ($layout === 'per_department') {
                $orderedDepts = static::getReportDepartments($report);
                $grouped = $items->groupBy(fn (TipsReportItem $item): string => static::resolveItemTabName($item));
                $orderedKeys = array_values(array_unique(array_merge($orderedDepts, $grouped->keys()->all())));

                foreach ($orderedKeys as $tabName) {
                    $tabItems = $grouped->get($tabName);
                    if (! $tabItems || $tabItems->isEmpty()) {
                        continue;
                    }

                    $sheets[] = $this->buildItemsSheetDefinition(
                        name: $this->makeUniqueSheetName($tabName, $usedSheetNames),
                        items: $tabItems->values(),
                        columns: $columns,
                        definitions: $definitions,
                    );
                }
            } else {
                $sheetTitle = ($scope === 'active_tab' && ! empty($departments[0]))
                    ? $departments[0]
                    : 'Tips Distribution';

                $sheets[] = $this->buildItemsSheetDefinition(
                    name: $this->makeUniqueSheetName($sheetTitle, $usedSheetNames),
                    items: $items->values(),
                    columns: $columns,
                    definitions: $definitions,
                );
            }
        }

        if ($includeSummary) {
            $sheets[] = $this->buildSummarySheetDefinition(
                name: $this->makeUniqueSheetName('Summary & Collections', $usedSheetNames),
                report: $report,
            );
        }

        $periodSlug = Str::slug(trim((string) ($report->month ?: 'Report').'_'.($report->year ?: '')), '_');
        $suffix = match ($scope) {
            'active_tab' => ! empty($departments[0]) ? '_'.Str::slug((string) $departments[0], '_') : '',
            'selected_departments' => '_Selected_Depts',
            default => '',
        };

        return [
            'filename' => "Tips_Report_{$periodSlug}{$suffix}.xlsx",
            'columns' => $columns,
            'items_count' => $items->count(),
            'sheets' => $sheets,
        ];
    }

    /**
     * Stream an XLSX download for a Tips Report.
     *
     * @param  array<int, string>  $selectedColumns
     * @param  'all'|'active_tab'|'selected_departments'  $scope
     * @param  list<string>  $departments
     * @param  'all'|'Release'|'Hold'  $tipsStatus
     * @param  'combined'|'per_department'  $layout
     */
    public function export(
        TipsReport $report,
        array $selectedColumns,
        string $scope = 'all',
        array $departments = [],
        string $tipsStatus = 'all',
        string $layout = 'combined',
        bool $includeSummary = true,
    ): StreamedResponse {
        $payload = $this->buildPayload(
            report: $report,
            selectedColumns: $selectedColumns,
            scope: $scope,
            departments: $departments,
            tipsStatus: $tipsStatus,
            layout: $layout,
            includeSummary: $includeSummary,
        );

        return $this->streamPayload($payload);
    }

    /**
     * Stream a pre-built multi-sheet payload as XLSX via OpenSpout.
     *
     * @param  array{filename: string, sheets: list<array<string, mixed>>}  $payload
     */
    public function streamPayload(array $payload): StreamedResponse
    {
        return response()->streamDownload(function () use ($payload): void {
            $headerStyle = (new Style)
                ->setFontBold()
                ->setFontColor(Color::WHITE)
                ->setBackgroundColor('0F172A');

            $sectionStyle = (new Style)
                ->setFontBold()
                ->setFontColor('0F172A')
                ->setBackgroundColor('E2E8F0');

            $totalTextStyle = (new Style)
                ->setFontBold()
                ->setFontColor('0F172A')
                ->setBackgroundColor('F1F5F9');

            $totalMoneyStyle = (new Style)
                ->setFontBold()
                ->setFontColor('0F172A')
                ->setBackgroundColor('F1F5F9')
                ->setFormat('#,##0.00')
                ->setCellAlignment(CellAlignment::RIGHT);

            $totalIntStyle = (new Style)
                ->setFontBold()
                ->setFontColor('0F172A')
                ->setBackgroundColor('F1F5F9')
                ->setFormat('#,##0')
                ->setCellAlignment(CellAlignment::CENTER);

            $intStyle = (new Style)
                ->setFormat('0')
                ->setCellAlignment(CellAlignment::CENTER);

            $dec2Style = (new Style)
                ->setFormat('#,##0.00')
                ->setCellAlignment(CellAlignment::RIGHT);

            $dec4Style = (new Style)
                ->setFormat('0.0000')
                ->setCellAlignment(CellAlignment::RIGHT);

            $writer = new XlsxWriter(new Options);
            $writer->openToFile('php://output');

            foreach ($payload['sheets'] as $index => $sheetDef) {
                $sheet = $index === 0 ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
                $sheet->setName((string) $sheetDef['name']);

                foreach ($sheetDef['columnWidths'] ?? [] as $colIdx => $width) {
                    $sheet->setColumnWidth((float) $width, (int) $colIdx);
                }

                if (($sheetDef['kind'] ?? 'items') === 'summary') {
                    foreach ($sheetDef['rows'] as $rowSpec) {
                        $rowType = $rowSpec['type'] ?? 'data';
                        $cells = [];
                        foreach ($rowSpec['values'] as $val) {
                            if ($rowType === 'header') {
                                $cells[] = Cell::fromValue($val, $headerStyle);
                            } elseif ($rowType === 'section') {
                                $cells[] = Cell::fromValue($val, $sectionStyle);
                            } elseif ($rowType === 'total') {
                                if (is_float($val)) {
                                    $cells[] = Cell::fromValue($val, $totalMoneyStyle);
                                } elseif (is_int($val)) {
                                    $cells[] = Cell::fromValue($val, $totalIntStyle);
                                } else {
                                    $cells[] = Cell::fromValue($val, $totalTextStyle);
                                }
                            } elseif (is_float($val)) {
                                $cells[] = Cell::fromValue($val, $dec2Style);
                            } elseif (is_int($val)) {
                                $cells[] = Cell::fromValue($val, $intStyle);
                            } else {
                                $cells[] = Cell::fromValue($val);
                            }
                        }
                        $writer->addRow(new Row($cells));
                    }

                    continue;
                }

                $headers = $sheetDef['headers'];
                $writer->addRow(Row::fromValues($headers, $headerStyle));

                $columnMetas = $sheetDef['columnMetas'];
                foreach ($sheetDef['rows'] as $values) {
                    $cells = [];
                    foreach ($values as $colPos => $val) {
                        $meta = $columnMetas[$colPos];
                        $cellStyle = null;
                        if (is_int($val) || is_float($val)) {
                            if (($meta['type'] ?? 'text') === 'int') {
                                $cellStyle = $intStyle;
                            } elseif (($meta['decimals'] ?? 2) === 4) {
                                $cellStyle = $dec4Style;
                            } else {
                                $cellStyle = $dec2Style;
                            }
                        }
                        $cells[] = Cell::fromValue($val, $cellStyle);
                    }
                    $writer->addRow(new Row($cells));
                }

                if (! empty($sheetDef['totalRow'])) {
                    $totalCells = [];
                    foreach ($sheetDef['totalRow'] as $colPos => $val) {
                        $meta = $columnMetas[$colPos];
                        $style = (is_float($val) || is_int($val))
                            ? (($meta['type'] ?? 'text') === 'int' ? $totalIntStyle : $totalMoneyStyle)
                            : $totalTextStyle;
                        $totalCells[] = Cell::fromValue($val, $style);
                    }
                    $writer->addRow(new Row($totalCells));
                }
            }

            $writer->close();
        }, $payload['filename'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Build a worksheet payload for a collection of TipsReportItem records.
     *
     * @param  Collection<int, TipsReportItem>  $items
     * @param  list<string>  $columns
     * @param  array<string, array<string, mixed>>  $definitions
     * @return array<string, mixed>
     */
    protected function buildItemsSheetDefinition(
        string $name,
        Collection $items,
        array $columns,
        array $definitions,
    ): array {
        $headers = [];
        $columnWidths = [];
        $columnMetas = [];
        $totals = [];
        $hasSummable = false;

        foreach ($columns as $idx => $key) {
            $meta = $definitions[$key];
            $headers[] = $meta['label'];
            $columnWidths[$idx + 1] = $meta['width'];
            $columnMetas[] = $meta;
            $totals[$idx] = 0.0;
            if (! empty($meta['summable'])) {
                $hasSummable = true;
            }
        }

        $rows = [];
        foreach ($items->values() as $idx => $item) {
            $rowValues = [];
            foreach ($columns as $colPos => $key) {
                $val = static::resolveCellValue($item, $key, $idx + 1);
                $rowValues[] = $val;
                if (! empty($columnMetas[$colPos]['summable']) && (is_int($val) || is_float($val))) {
                    $totals[$colPos] += (float) $val;
                }
            }
            $rows[] = $rowValues;
        }

        $totalRow = null;
        if ($hasSummable && $rows !== []) {
            $totalRow = [];
            $labelPlaced = false;
            foreach ($columns as $colPos => $key) {
                if (! empty($columnMetas[$colPos]['summable'])) {
                    $totalRow[] = round($totals[$colPos], 2);
                } elseif (! $labelPlaced && in_array($key, ['employee_code', 'employee_name'], true)) {
                    $totalRow[] = 'TOTAL';
                    $labelPlaced = true;
                } else {
                    $totalRow[] = '';
                }
            }
            if (! $labelPlaced) {
                $totalRow[0] = 'TOTAL';
            }
        }

        return [
            'kind' => 'items',
            'name' => $name,
            'headers' => $headers,
            'columnMetas' => $columnMetas,
            'columnWidths' => $columnWidths,
            'rows' => $rows,
            'totalRow' => $totalRow,
        ];
    }

    /**
     * Build the Summary & Collections sheet matching Print Collections & Print Totals.
     *
     * @return array<string, mixed>
     */
    protected function buildSummarySheetDefinition(string $name, TipsReport $report): array
    {
        $rows = [];
        $rows[] = ['type' => 'section', 'values' => ["Tips Report Summary — {$report->title}", ucfirst((string) $report->month).' '.$report->year, '', '']];
        $rows[] = ['type' => 'data', 'values' => ['Cutoff Date', optional($report->cutoff_date)->format('d M, Y') ?? '-', 'Status', ucfirst((string) $report->status)]];
        $rows[] = ['type' => 'data', 'values' => ['', '', '', '']];

        // Collections Summary
        $rows[] = ['type' => 'section', 'values' => ['1. Department Collections Summary', '', '', '']];
        $rows[] = ['type' => 'header', 'values' => ['Department', 'Chips Amount (Rs.)', 'Cash Amount (Rs.)', 'Total Collection (Rs.)']];

        $rawCollections = collect($report->collection_summary ?? []);
        $sumChips = 0.0;
        $sumCash = 0.0;
        $sumColTotal = 0.0;

        foreach ($rawCollections as $item) {
            $chips = round((float) ($item['chips_amount'] ?? 0), 2);
            $cash = round((float) ($item['cash_amount'] ?? 0), 2);
            $total = isset($item['total_amount']) && $item['total_amount'] !== null && $item['total_amount'] !== ''
                ? round((float) $item['total_amount'], 2)
                : round($chips + $cash, 2);

            $sumChips += $chips;
            $sumCash += $cash;
            $sumColTotal += $total;

            $rows[] = ['type' => 'data', 'values' => [trim((string) ($item['department'] ?? 'Unknown')), $chips, $cash, $total]];
        }
        $rows[] = ['type' => 'total', 'values' => ['TOTAL COLLECTION', round($sumChips, 2), round($sumCash, 2), round($sumColTotal, 2)]];
        $rows[] = ['type' => 'data', 'values' => ['', '', '', '']];

        // Distribution Totals by Department
        $allItems = $report->items()->get();
        $leftOutsItems = $allItems->filter(fn (TipsReportItem $item): bool => (bool) $item->is_left_out || $item->department === 'Left Outs');
        $leftOutsTotal = round((float) $leftOutsItems->sum('final_distribution_amount'), 2);

        $orderedDepts = array_values(array_filter(
            static::getReportDepartments($report),
            static fn (string $d): bool => $d !== 'Left Outs',
        ));

        $rows[] = ['type' => 'section', 'values' => ['2. Distribution Allocation by Department', '', '', '']];
        $rows[] = ['type' => 'header', 'values' => ['Department / Sheet', 'Staff Count', 'Allocated Payout (Rs.)', '']];

        $totalStaffCount = 0;
        $totalToDistribute = 0.0;
        foreach ($orderedDepts as $deptName) {
            $deptItems = $allItems->where('is_left_out', false)->where('department', $deptName);
            $cnt = $deptItems->count();
            $amt = round((float) $deptItems->sum('final_distribution_amount'), 2);
            $totalStaffCount += $cnt;
            $totalToDistribute += $amt;

            $rows[] = ['type' => 'data', 'values' => [$deptName, $cnt, $amt, '']];
        }

        $companyShouldAdd = round(abs($sumColTotal + $leftOutsTotal - $totalToDistribute), 2);
        $rows[] = ['type' => 'total', 'values' => ['TOTAL TO DISTRIBUTE', $totalStaffCount, round($totalToDistribute, 2), '']];
        $rows[] = ['type' => 'data', 'values' => ['Left Outs Included', $leftOutsItems->count(), $leftOutsTotal, '']];
        $rows[] = ['type' => 'total', 'values' => ['Company Should Add (Subsidy)', '', $companyShouldAdd, '']];

        return [
            'kind' => 'summary',
            'name' => $name,
            'columnWidths' => [
                1 => 30.0,
                2 => 20.0,
                3 => 22.0,
                4 => 22.0,
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Sanitize and deduplicate Excel worksheet tab names (max 31 chars, no \ / ? * [ ] :).
     *
     * @param  array<string, bool>  $usedNames
     */
    protected function makeUniqueSheetName(string $rawName, array &$usedNames): string
    {
        $clean = trim((string) preg_replace('/[\\\\\/\?\*\[\]:]/', '-', $rawName));
        if ($clean === '') {
            $clean = 'Sheet';
        }

        $base = mb_substr($clean, 0, 31);
        $candidate = $base;
        $counter = 2;

        while (isset($usedNames[mb_strtolower($candidate)])) {
            $suffix = " ({$counter})";
            $candidate = mb_substr($base, 0, 31 - mb_strlen($suffix)).$suffix;
            $counter++;
        }

        $usedNames[mb_strtolower($candidate)] = true;

        return $candidate;
    }
}
