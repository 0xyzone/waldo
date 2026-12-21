<?php

namespace App\Services;

use App\Models\EmployeeContract;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeContractsExportService
{
    /**
     * Get list of all available columns for export.
     *
     * @return array<string, string>
     */
    public static function getAvailableColumns(): array
    {
        return [
            'employee_id' => 'Employee Code',
            'employee_name' => 'Full Name',
            'department' => 'Department',
            'designation' => 'Designation',
            'employee_status' => 'Employee Status',
            'contract_label' => 'Contract Label',
            'is_current' => 'Contract Version',
            'stage_status' => 'Contract Status',
            'printed_date' => 'Printed Date',
            'printed_by' => 'Printed By',
            'signed_date' => 'Signed Date',
            'signed_by' => 'Signed By',
            'copy_provided_date' => 'Copy Provided Date',
            'copy_provided_by' => 'Copy Provided By',
            'has_scan' => 'Scanned Copy',
            'remarks' => 'Remarks',
            'created_at' => 'Recorded At',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function getDefaultColumns(): array
    {
        return [
            'employee_id',
            'employee_name',
            'department',
            'designation',
            'employee_status',
            'contract_label',
            'is_current',
            'stage_status',
            'printed_date',
            'signed_date',
            'copy_provided_date',
            'remarks',
        ];
    }

    /**
     * Resolve cell value for a given column key on an EmployeeContract record.
     */
    public static function getCellValue(EmployeeContract $contract, string $columnKey): mixed
    {
        return match ($columnKey) {
            'employee_id' => $contract->employee_id ?? '-',
            'employee_name' => $contract->employee?->name ?? '-',
            'department' => $contract->employee?->department?->name ?? '-',
            'designation' => $contract->employee?->designation?->name ?? '-',
            'employee_status' => $contract->employee?->employee_status ?? '-',
            'contract_label' => $contract->contract_label ?: 'Employment Contract',
            'is_current' => $contract->is_current ? 'Current' : 'Historical',
            'stage_status' => $contract->stage_status ?? '-',
            'printed_date' => $contract->printed_date ? $contract->printed_date->format('Y-m-d') : '-',
            'printed_by' => $contract->printedBy?->name ?? '-',
            'signed_date' => $contract->signed_date ? $contract->signed_date->format('Y-m-d') : '-',
            'signed_by' => $contract->signedBy?->name ?? '-',
            'copy_provided_date' => $contract->copy_provided_date ? $contract->copy_provided_date->format('Y-m-d') : '-',
            'copy_provided_by' => $contract->copyProvidedBy?->name ?? '-',
            'has_scan' => filled($contract->attachment_path) ? 'Yes' : 'No',
            'remarks' => $contract->remarks ?: '-',
            'created_at' => $contract->created_at ? $contract->created_at->format('Y-m-d H:i') : '-',
            default => '-',
        };
    }

    /**
     * Export employee contracts collection to Excel (.xlsx) or CSV (.csv) streamed response.
     *
     * @param  Collection<int, EmployeeContract>  $contracts
     * @param  array<int, string>  $selectedColumns
     */
    public function export(
        Collection $contracts,
        array $selectedColumns,
        string $format = 'xlsx',
        bool $applyStyling = true,
        bool $includeSummary = true,
    ): StreamedResponse {
        $available = static::getAvailableColumns();
        $columns = array_intersect_key($available, array_flip($selectedColumns));
        if (empty($columns)) {
            $columns = array_intersect_key($available, array_flip(static::getDefaultColumns()));
        }

        $extension = $format === 'csv' ? 'csv' : 'xlsx';
        $fileName = 'employee_contracts_'.now()->format('Y_m_d_His').'.'.$extension;

        return response()->streamDownload(function () use ($contracts, $columns, $format, $applyStyling, $includeSummary): void {
            $writer = $format === 'csv' ? new CsvWriter : new XlsxWriter;
            $writer->openToFile('php://output');

            $headerStyle = null;
            $dataStyle = null;
            $sectionStyle = null;

            if ($format === 'xlsx' && $applyStyling) {
                $headerStyle = (new Style)
                    ->setFontBold()
                    ->setFontSize(11)
                    ->setFontColor(Color::WHITE)
                    ->setBackgroundColor('EA580C');

                $dataStyle = (new Style)
                    ->setFontSize(10);

                $sectionStyle = (new Style)
                    ->setFontBold()
                    ->setFontSize(11)
                    ->setBackgroundColor('FFF7ED')
                    ->setFontColor('9A3412');

                $sheet = $writer->getCurrentSheet();
                $sheet->setName('Employee Contracts');

                $colIndex = 1;
                foreach ($columns as $key => $label) {
                    $width = match ($key) {
                        'employee_id', 'is_current', 'has_scan' => 15,
                        'printed_date', 'signed_date', 'copy_provided_date' => 16,
                        'employee_name', 'department', 'designation', 'contract_label' => 24,
                        'remarks' => 36,
                        default => 20,
                    };
                    $sheet->setColumnWidth($width, $colIndex);
                    $colIndex++;
                }
            }

            $writer->addRow(Row::fromValues(array_values($columns), $headerStyle));

            foreach ($contracts as $contract) {
                $row = [];
                foreach ($columns as $key => $label) {
                    $row[] = static::getCellValue($contract, $key);
                }
                $writer->addRow(Row::fromValues($row, $dataStyle));
            }

            if ($format === 'xlsx' && $includeSummary) {
                $summarySheet = $writer->addNewSheetAndMakeItCurrent();
                $summarySheet->setName('Summary');

                if ($applyStyling) {
                    $summarySheet->setColumnWidth(32, 1);
                    $summarySheet->setColumnWidth(16, 2);
                }

                $writer->addRow(Row::fromValues(['Employee Contracts Summary', 'Generated '.now()->format('Y-m-d H:i')], $headerStyle));
                $writer->addRow(Row::fromValues(['Total Contracts Exported', $contracts->count()], $dataStyle));
                $writer->addRow(Row::fromValues(['', '']));

                $writer->addRow(Row::fromValues(['Breakdown by Contract Status', 'Count'], $sectionStyle));
                foreach ($contracts->groupBy(fn (EmployeeContract $c): string => $c->stage_status) as $status => $group) {
                    $writer->addRow(Row::fromValues([$status, $group->count()], $dataStyle));
                }
                $writer->addRow(Row::fromValues(['', '']));

                $writer->addRow(Row::fromValues(['Breakdown by Employee Status', 'Count'], $sectionStyle));
                foreach ($contracts->groupBy(fn (EmployeeContract $c): string => $c->employee?->employee_status ?? 'Unknown') as $empStatus => $group) {
                    $writer->addRow(Row::fromValues([$empStatus, $group->count()], $dataStyle));
                }
                $writer->addRow(Row::fromValues(['', '']));

                $writer->addRow(Row::fromValues(['Breakdown by Department', 'Count'], $sectionStyle));
                foreach ($contracts->groupBy(fn (EmployeeContract $c): string => $c->employee?->department?->name ?? 'Unassigned')->sortKeys() as $dept => $group) {
                    $writer->addRow(Row::fromValues([$dept, $group->count()], $dataStyle));
                }
            }

            $writer->close();
        }, $fileName, [
            'Content-Type' => $format === 'csv'
                ? 'text/csv'
                : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
