<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\IdCardFine;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IdCardFineExportService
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
            'id_card_request_id' => 'ID Card Request',
            'reason' => 'Reason',
            'amount' => 'Fine Amount (NPR)',
            'for_month_year' => 'Target Month/Year',
            'created_by' => 'Initiated By',
            'acknowledged' => 'HR Acknowledged Status',
            'acknowledged_by' => 'HR Acknowledged By',
            'acknowledged_at' => 'HR Acknowledged At',
            'finance_acknowledged' => 'Finance Acknowledged Status',
            'finance_acknowledged_by' => 'Finance Acknowledged By',
            'finance_acknowledged_at' => 'Finance Acknowledged At',
            'remarks' => 'Remarks',
            'created_at' => 'Recorded At',
        ];
    }

    /**
     * Get cell value for a given column key on an ID card fine record.
     */
    public static function getCellValue(IdCardFine $record, string $columnKey): mixed
    {
        return match ($columnKey) {
            'employee_id' => $record->employee_id ?? '-',
            'employee_name' => $record->employee?->name ?? '-',
            'department' => $record->employee?->department?->name ?? '-',
            'designation' => $record->employee?->designation?->name ?? '-',
            'id_card_request_id' => $record->id_card_request_id ? "#{$record->id_card_request_id}" : '-',
            'reason' => $record->reason ?? '-',
            'amount' => (float) ($record->amount ?? IdCardFine::FIXED_AMOUNT),
            'for_month_year' => ucfirst((string) $record->for_month).' '.$record->for_year,
            'created_by' => $record->creator?->name ?? 'System',
            'acknowledged' => $record->acknowledged ? 'Yes' : 'No',
            'acknowledged_by' => $record->acknowledger?->name ?? '-',
            'acknowledged_at' => $record->acknowledged_at ? $record->acknowledged_at->format('Y-m-d H:i') : '-',
            'finance_acknowledged' => $record->finance_acknowledged ? 'Yes' : 'No',
            'finance_acknowledged_by' => $record->financeAcknowledger?->name ?? '-',
            'finance_acknowledged_at' => $record->finance_acknowledged_at ? $record->finance_acknowledged_at->format('Y-m-d H:i') : '-',
            'remarks' => $record->remarks ?? '-',
            'created_at' => $record->created_at ? $record->created_at->format('Y-m-d H:i') : '-',
            default => '-',
        };
    }

    /**
     * Export ID card fines collection to CSV or Excel streamed response.
     *
     * @param  Collection<int, IdCardFine>  $records
     * @param  array<int, string>  $selectedColumns
     */
    public function export(Collection $records, array $selectedColumns, string $format = 'xlsx', bool $applyStyling = true): StreamedResponse
    {
        $available = static::getAvailableColumns();
        $columns = array_intersect_key($available, array_flip($selectedColumns));
        if (empty($columns)) {
            $columns = $available;
        }

        $extension = $format === 'csv' ? 'csv' : 'xlsx';
        $fileName = 'id_card_fines_report_'.now()->format('Y_m_d_His').'.'.$extension;

        return response()->streamDownload(function () use ($records, $columns, $format, $applyStyling): void {
            $writer = $format === 'csv' ? new CsvWriter : new XlsxWriter;
            $writer->openToFile('php://output');

            $headerStyle = $format === 'csv' ? null : (new Style)
                ->setFontBold()
                ->setFontColor('FFFFFF')
                ->setBackgroundColor('1E293B');

            $writer->addRow(Row::fromValues(array_values($columns), $headerStyle));

            foreach ($records as $record) {
                $rowValues = [];
                foreach (array_keys($columns) as $colKey) {
                    $rowValues[] = static::getCellValue($record, $colKey);
                }

                $rowStyle = null;
                if ($format !== 'csv' && $applyStyling) {
                    $rowStyle = ($record->acknowledged && $record->finance_acknowledged)
                        ? (new Style)->setBackgroundColor('D1FAE5')->setFontColor('065F46')
                        : (new Style)->setBackgroundColor('FEE2E2')->setFontColor('991B1B');
                }

                $writer->addRow(Row::fromValues($rowValues, $rowStyle));
            }

            $writer->close();
        }, $fileName, [
            'Content-Type' => $format === 'csv' ? 'text/csv' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
