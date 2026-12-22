<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\IdCardPrintReport;
use App\Models\IdCardPrintReportItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IdCardPrintProcessingService
{
    /**
     * Process the uploaded CSV or XLSX file and populate report items.
     */
    public function processUploadedFile(IdCardPrintReport $report): int
    {
        if (! $report->csv_file_path) {
            return 0;
        }

        $absolutePath = Storage::disk('public')->path($report->csv_file_path);
        if (! file_exists($absolutePath) && file_exists($report->csv_file_path)) {
            $absolutePath = $report->csv_file_path;
        }

        if (! file_exists($absolutePath)) {
            return 0;
        }

        $rows = $this->extractRowsFromFile($absolutePath);
        if (empty($rows)) {
            return 0;
        }

        // Identify header columns
        $headerInfo = $this->detectHeaderColumns($rows);
        if ($headerInfo === null) {
            // If no clear header found, assume standard 0 => code, 1 => name, 2 => depart, 3 => designation
            $codeCol = 0;
            $nameCol = 1;
            $deptCol = 2;
            $desigCol = 3;
            $issuedCol = null;
            $expiryCol = null;
            $startRow = 0;
        } else {
            $codeCol = $headerInfo['code'];
            $nameCol = $headerInfo['name'];
            $deptCol = $headerInfo['depart'];
            $desigCol = $headerInfo['designation'];
            $issuedCol = $headerInfo['issued'];
            $expiryCol = $headerInfo['expiry'];
            $startRow = $headerInfo['start_row'];
        }

        $batchIssuedDate = $report->issued_date;
        $batchExpiryDate = $report->expiry_date ?? IdCardPrintReport::computeExpiryDate($batchIssuedDate);

        // Preload employees indexed by uppercase employee_code (prefix preserved)
        $employees = Employee::with(['department', 'designation'])
            ->get()
            ->keyBy(fn ($e) => strtoupper(trim((string) $e->employee_code)));

        // Also build a clean alphanumeric index preserving prefix (e.g. 'CWD967' => Employee)
        $employeesByCleanCode = [];
        foreach ($employees as $code => $emp) {
            $clean = preg_replace('/[^A-Z0-9]/', '', (string) $code);
            if ($clean !== '') {
                $employeesByCleanCode[$clean] = $emp;
            }
        }

        $now = now();
        $itemsToInsert = [];

        for ($r = $startRow; $r < count($rows); $r++) {
            $cells = $rows[$r];
            if (empty($cells)) {
                continue;
            }

            $rawCode = $codeCol !== null && isset($cells[$codeCol]) ? trim((string) $cells[$codeCol]) : '';
            $rawCode = preg_replace('/\.0+$/', '', $rawCode);
            if ($rawCode === '') {
                continue;
            }

            $csvName = $nameCol !== null && isset($cells[$nameCol]) ? trim((string) $cells[$nameCol]) : null;
            $csvDepart = $deptCol !== null && isset($cells[$deptCol]) ? trim((string) $cells[$deptCol]) : null;
            $csvDesig = $desigCol !== null && isset($cells[$desigCol]) ? trim((string) $cells[$desigCol]) : null;
            $csvIssuedRaw = $issuedCol !== null && isset($cells[$issuedCol]) ? $this->unwrapExcelFormulaText((string) $cells[$issuedCol]) : '';
            $csvExpiryRaw = $expiryCol !== null && isset($cells[$expiryCol]) ? $this->unwrapExcelFormulaText((string) $cells[$expiryCol]) : '';
            $csvIssued = $csvIssuedRaw !== '' ? Employee::parseDateValue($csvIssuedRaw) : null;
            $csvExpiry = $csvExpiryRaw !== '' ? Employee::parseDateValue($csvExpiryRaw) : null;

            $itemIssuedDate = $csvIssued ?? $batchIssuedDate;
            $itemExpiryDate = $csvExpiry
                ?? ($csvIssued ? IdCardPrintReport::computeExpiryDate($csvIssued) : $batchExpiryDate);

            // Direct comparison with prefix (case-insensitive, e.g. 'cwd967' matches 'CWD967')
            $upperCode = strtoupper($rawCode);
            $cleanCode = preg_replace('/[^A-Z0-9]/', '', $upperCode);

            $matchedEmp = $employees->get($upperCode) ?? $employeesByCleanCode[$cleanCode] ?? null;

            // If raw code was entered without prefix (e.g. '967' instead of 'CWD967'), try adding 'CWD' prefix
            if (! $matchedEmp && is_numeric($rawCode)) {
                $prefixed = 'CWD'.$rawCode;
                $matchedEmp = $employees->get($prefixed) ?? $employeesByCleanCode[$prefixed] ?? null;
            }

            if ($matchedEmp) {
                $employeeCode = $matchedEmp->employee_code;
                $employeeName = $matchedEmp->name ?: trim(($matchedEmp->first_name ?? '').' '.($matchedEmp->last_name ?? ''));
                $department = $matchedEmp->department?->name ?? $csvDepart;
                $designation = $matchedEmp->designation?->name ?? $csvDesig;
            } else {
                $employeeCode = strtoupper($rawCode);
                $employeeName = $csvName ?: $employeeCode;
                $department = $csvDepart ?: 'General';
                $designation = $csvDesig ?: null;
            }

            $itemsToInsert[] = [
                'id_card_print_report_id' => $report->id,
                'employee_code' => $employeeCode,
                'employee_name' => $employeeName ?: 'Unknown Employee',
                'department' => $department,
                'designation' => $designation,
                'issued_date' => $itemIssuedDate?->toDateString(),
                'expiry_date' => $itemExpiryDate?->toDateString(),
                'status' => 'pending',
                'csv_name' => $csvName,
                'csv_department' => $csvDepart,
                'notes' => null,
                'status_updated_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::transaction(function () use ($report, $itemsToInsert) {
            $report->items()->delete();

            if (! empty($itemsToInsert)) {
                foreach (array_chunk($itemsToInsert, 250) as $chunk) {
                    IdCardPrintReportItem::insert($chunk);
                }
            }

            $report->update([
                'total_records' => count($itemsToInsert),
            ]);
        });

        return count($itemsToInsert);
    }

    /**
     * Resynchronize employee details (name, department, designation) from DB.
     */
    public function syncFromEmployeeDb(IdCardPrintReport $report): int
    {
        $items = $report->items()->get();
        if ($items->isEmpty()) {
            return 0;
        }

        $employees = Employee::with(['department', 'designation'])
            ->get()
            ->keyBy(fn ($e) => strtoupper(trim((string) $e->employee_code)));

        // Preload employees indexed by uppercase employee_code (prefix preserved)
        $employeesByCleanCode = [];
        foreach ($employees as $code => $emp) {
            $clean = preg_replace('/[^A-Z0-9]/', '', (string) $code);
            if ($clean !== '') {
                $employeesByCleanCode[$clean] = $emp;
            }
        }

        $updatedCount = 0;
        foreach ($items as $item) {
            $rawCode = trim((string) $item->employee_code);
            $rawCode = preg_replace('/\.0+$/', '', $rawCode);
            $upperCode = strtoupper($rawCode);
            $cleanCode = preg_replace('/[^A-Z0-9]/', '', $upperCode);

            $matchedEmp = $employees->get($upperCode) ?? $employeesByCleanCode[$cleanCode] ?? null;

            if (! $matchedEmp && is_numeric($rawCode)) {
                $prefixed = 'CWD'.$rawCode;
                $matchedEmp = $employees->get($prefixed) ?? $employeesByCleanCode[$prefixed] ?? null;
            }

            if ($matchedEmp) {
                $name = $matchedEmp->name ?: trim(($matchedEmp->first_name ?? '').' '.($matchedEmp->last_name ?? ''));
                $payload = [
                    'employee_code' => $matchedEmp->employee_code,
                    'employee_name' => $name ?: $item->employee_name,
                    'department' => $matchedEmp->department?->name ?? $item->department,
                    'designation' => $matchedEmp->designation?->name ?? $item->designation,
                ];

                if ($item->issued_date === null && $report->issued_date !== null) {
                    $payload['issued_date'] = $report->issued_date->toDateString();
                    $payload['expiry_date'] = ($report->expiry_date ?? IdCardPrintReport::computeExpiryDate($report->issued_date))?->toDateString();
                }

                $item->update($payload);
                $updatedCount++;
            }
        }

        return $updatedCount;
    }

    /**
     * Extract raw rows from either CSV or XLSX.
     *
     * @return array<int, array<int, mixed>>
     */
    protected function extractRowsFromFile(string $filePath): array
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        if (in_array($ext, ['xlsx', 'xls'])) {
            try {
                $reader = new XlsxReader;
                $reader->open($filePath);

                $rows = [];
                foreach ($reader->getSheetIterator() as $sheet) {
                    foreach ($sheet->getRowIterator() as $row) {
                        $rawCells = $row->toArray();
                        $cells = array_map(function ($c) {
                            if ($c instanceof \DateTimeInterface) {
                                return $c->format('Y-m-d');
                            }

                            return is_scalar($c) ? $c : '';
                        }, $rawCells);

                        if (! empty(array_filter($cells, fn ($c) => trim((string) $c) !== ''))) {
                            $rows[] = $cells;
                        }
                    }
                    break;
                }
                $reader->close();

                return $rows;
            } catch (\Throwable) {
                // fallback to CSV if xlsx reader failed
            }
        }

        // CSV parsing
        $rows = [];
        $handle = fopen($filePath, 'r');
        if (! $handle) {
            return [];
        }

        // Auto-detect delimiter
        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return [];
        }

        // Strip UTF-8 BOM if present
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);

        $delimiter = ',';
        if (substr_count($firstLine, ';') > substr_count($firstLine, ',')) {
            $delimiter = ';';
        } elseif (substr_count($firstLine, "\t") > substr_count($firstLine, ',')) {
            $delimiter = "\t";
        }

        // Parse first line
        $firstCells = str_getcsv($firstLine, $delimiter, '"', '\\');
        if (! empty($firstCells)) {
            $rows[] = $firstCells;
        }

        while (($cells = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            if (! empty(array_filter($cells, fn ($c) => trim((string) $c) !== ''))) {
                $rows[] = $cells;
            }
        }

        fclose($handle);

        return $rows;
    }

    /**
     * Stream a print-ready CSV file matching the screenshot layout:
     * code, name, depart, designation, issued, expiry, img.
     */
    public function exportCsv(
        IdCardPrintReport $report,
        Builder $itemsQuery,
        ?string $activeDepartment = null,
        ?string $activeStatus = null,
    ): StreamedResponse {
        $items = (clone $itemsQuery)
            ->reorder()
            ->orderByNumericCode('asc')
            ->get();

        $imagePath = IdCardPrintReport::getConfiguredImagePath();
        $imageExt = IdCardPrintReport::getConfiguredImageExtension();

        $parts = ['id-card-print-batch-'.$report->id];
        if ($activeDepartment && strtoupper($activeDepartment) !== 'ALL') {
            $parts[] = Str::slug($activeDepartment);
        }
        if ($activeStatus && strtoupper($activeStatus) !== 'ALL') {
            $parts[] = Str::slug($activeStatus);
        }
        $fileName = implode('-', $parts).'.csv';

        return response()->streamDownload(function () use ($items, $report, $imagePath, $imageExt): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, $this->formatCsvRow(['code', 'name', 'depart', 'designation', 'issued', 'expiry', 'img']));

            foreach ($items as $item) {
                $issued = $item->getEffectiveIssuedDate($report);
                $expiry = $item->getEffectiveExpiryDate($report);

                fwrite($handle, $this->formatCsvRow([
                    strtolower(trim((string) $item->employee_code)),
                    trim((string) $item->employee_name),
                    trim((string) ($item->department ?? '')),
                    trim((string) ($item->designation ?? '')),
                    $this->formatExcelTextDate($issued),
                    $this->formatExcelTextDate($expiry),
                    IdCardPrintReport::buildImagePathForEmployeeCode($item->employee_code, $imagePath, $imageExt),
                ]));
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Wrap formatted CSV dates as Excel string formulas (="01 Jan 2027") so Microsoft Excel
     * displays exact "d M Y" formatting instead of auto-converting cells to 1-Jan-27.
     */
    private function formatExcelTextDate(?Carbon $date): string
    {
        if (! $date) {
            return '';
        }

        return '="'.$date->format('d M Y').'"';
    }

    /**
     * Strip Excel formula wrappers (e.g. ="01 Jan 2027") when re-importing CSV files.
     */
    private function unwrapExcelFormulaText(?string $value): string
    {
        $trimmed = trim((string) ($value ?? ''));
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/^=\s*"(.*)"$/s', $trimmed, $matches) === 1) {
            return trim(str_replace('""', '"', $matches[1]));
        }

        return $trimmed;
    }

    /**
     * Format a CSV row using minimal RFC-4180 quoting (quotes only when a cell contains commas, quotes, or newlines).
     *
     * @param  list<string>  $cells
     */
    private function formatCsvRow(array $cells): string
    {
        $encoded = array_map(static function (string $value): string {
            if (strpbrk($value, ",\"\r\n") !== false) {
                return '"'.str_replace('"', '""', $value).'"';
            }

            return $value;
        }, $cells);

        return implode(',', $encoded)."\r\n";
    }

    /**
     * Detect header row and column positions for code, name, depart, designation, issued, expiry.
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @return array{code: ?int, name: ?int, depart: ?int, designation: ?int, issued: ?int, expiry: ?int, start_row: int}|null
     */
    protected function detectHeaderColumns(array $rows): ?array
    {
        for ($i = 0; $i < min(10, count($rows)); $i++) {
            $row = $rows[$i];
            $codeCol = null;
            $nameCol = null;
            $deptCol = null;
            $desigCol = null;
            $issuedCol = null;
            $expiryCol = null;

            foreach ($row as $idx => $rawVal) {
                $val = strtolower(trim((string) $rawVal));

                // Skip serial number columns from matching as code
                if (in_array($val, ['sn', 's.n.', 's/n', 's_n', 'sl no', 'sl.no', 'sr no', 'sr.no', 'no', '#', 'sno'])) {
                    continue;
                }

                // Code detection
                if (
                    in_array($val, [
                        'code', 'emp code', 'emp_code', 'employee code', 'employee_code',
                        'id', 'empid', 'emp_id', 'emp id', 'employee id', 'employee_id',
                        'emp no', 'emp_no', 'employee no', 'employee_no',
                        'staff id', 'staff_id', 'staff code', 'staff_code', 'id no', 'card no', 'card_no',
                    ]) ||
                    str_contains($val, 'code') ||
                    (str_contains($val, 'id') && ! str_contains($val, 'valid') && ! str_contains($val, 'paid'))
                ) {
                    $codeCol = $idx;
                }

                // Name detection
                if (
                    in_array($val, ['name', 'emp name', 'emp_name', 'employee name', 'employee_name', 'full name', 'fullname', 'staff name', 'staff_name', 'employee']) ||
                    (str_contains($val, 'name') && ! str_contains($val, 'code'))
                ) {
                    $nameCol = $idx;
                }

                // Depart detection
                if (
                    in_array($val, ['depart', 'department', 'dept', 'dept name', 'department name', 'division', 'section']) ||
                    str_contains($val, 'depart') || str_contains($val, 'dept')
                ) {
                    $deptCol = $idx;
                }

                // Designation detection
                if (
                    in_array($val, ['designation', 'desig', 'designation name', 'post', 'position', 'role', 'title', 'job title', 'job_title']) ||
                    str_contains($val, 'designat') || str_contains($val, 'desig') || str_contains($val, 'position')
                ) {
                    $desigCol = $idx;
                }

                // Issued / Expiry detection
                if (in_array($val, ['issued', 'issue date', 'issued date', 'issued_date', 'issue_date'], true)) {
                    $issuedCol = $idx;
                }

                if (in_array($val, ['expiry', 'expiry date', 'expiry_date', 'valid till', 'valid_till', 'valid until', 'valid_until'], true)) {
                    $expiryCol = $idx;
                }
            }

            // If at least code column is found
            if ($codeCol !== null) {
                return [
                    'code' => $codeCol,
                    'name' => $nameCol,
                    'depart' => $deptCol,
                    'designation' => $desigCol,
                    'issued' => $issuedCol,
                    'expiry' => $expiryCol,
                    'start_row' => $i + 1,
                ];
            }
        }

        return null;
    }
}
