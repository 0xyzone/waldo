<?php

namespace App\Services;

use App\Models\Employee;
use App\Traits\DetectsTestingEnvironment;
use Google\Client;
use Google\Service\Sheets;
use Google\Service\Sheets\BatchUpdateValuesRequest;
use Google\Service\Sheets\ClearValuesRequest;
use Google\Service\Sheets\ValueRange;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class GoogleSheetsService
{
    use DetectsTestingEnvironment;

    protected ?Client $client = null;

    protected ?Sheets $service = null;

    protected string $spreadsheetId = '';

    /**
     * Map of Employee model attribute -> sheet column index (0-based).
     * Columns NOT listed here (S. No. = 2, duplicate DOB BS = 18) are never touched.
     *
     * @var array<string, int>
     */
    protected array $columnMap = [
        // 0 = Dp. Rank (generated in sheet only, never written from app)
        // 1 = Rank (generated in sheet only, never written from app)
        // 2 = S. No. (never written)
        'employee_code' => 3,
        'name' => 4,
        'gender' => 5,
        'department_id' => 6,  // resolved to department name
        'designation_id' => 7,  // resolved to designation name
        'join_date_formatted' => 8,
        'contact_number' => 10,
        'email' => 11,
        'citizenship_number' => 12,
        'citizenship_issue_date' => 13,
        'citizenship_issue_place' => 14,
        'ssid' => 15,
        'dob_ad' => 16, // formatted as d F, Y
        'dob_bs' => 17,
        'marital_status' => 18,
        'employee_status' => 19,
        // 20 = tips_amount (generated in sheet formula: AE+AF, pulled into DB, never written from app)
        'tips_status' => 21,
        'point_value' => 22,
        'tips_blank' => 23,
        'publish_tips' => 24,
        'tips_fixed' => 25,
        // 26 = hrms_password (generated in sheet only, never written from app)
        // 27 = first_name (generated in sheet only, never written from app)
        // 28 = middle_name (generated in sheet only, never written from app)
        // 29 = last_name (generated in sheet only, never written from app)
        // 30 = tips_amt_desig_wise (generated in sheet only via formula, never written)
        'tips_adj' => 31,
    ];

    public function __construct()
    {
        if (self::isTestingEnvironment()) {
            return;
        }

        $this->client = new Client;
        if (config('app.env') === 'local') {
            $this->client->setHttpClient(new \GuzzleHttp\Client(['verify' => false]));
        }
        $this->client->setAuthConfig(storage_path('app/google/credentials.json'));
        $this->client->addScope(Sheets::SPREADSHEETS);
        $this->service = new Sheets($this->client);
        $this->spreadsheetId = env('GOOGLE_SPREADSHEET_ID', '1i8M_P8KejphnCEFpiUWIhaTvkDZtGqt1_AuWt-vNJGE');
    }

    /**
     * Determine whether any changed attribute maps to a column in Google Sheets.
     *
     * @param  array<int, string>  $changedAttributes
     */
    public function hasMappedChanges(array $changedAttributes): bool
    {
        foreach ($changedAttributes as $attribute) {
            if (array_key_exists($attribute, $this->columnMap)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Push all local employee records from DB to Google Sheet.
     */
    public function syncAllToSheet(): int
    {
        if (self::isTestingEnvironment() || $this->service === null) {
            return 0;
        }

        $employees = Employee::all();
        $count = 0;

        foreach ($employees as $employee) {
            $this->syncEmployee($employee);
            $count++;
        }

        return $count;
    }

    /**
     * Sync specific changed fields of an employee record to Google Sheet.
     *
     * @param  array<string>|null  $changedFields  Model attribute names that changed.
     *                                             Pass null to sync all managed columns (e.g. new record or manual full sync).
     */
    public function syncEmployee(Employee $employee, ?array $changedFields = null): void
    {
        if (self::isTestingEnvironment() || $this->service === null) {
            return;
        }

        Log::info('GoogleSheetsService syncEmployee triggered', [
            'employee_code' => $employee->employee_code,
            'changedFields' => $changedFields,
        ]);

        try {
            $employee->loadMissing(['department', 'designation']);

            // Find the sheet row for this employee
            $sheetRowNumber = $this->findSheetRow($employee->employee_code);

            Log::info('GoogleSheetsService findSheetRow result', [
                'row' => $sheetRowNumber,
            ]);

            if ($sheetRowNumber === null) {
                // Employee not found in sheet — append a full new row
                $this->appendEmployee($employee);

                return;
            }

            // Determine which columns to update
            if ($changedFields === null) {
                // Full sync: all managed columns
                $fieldsToSync = array_keys($this->columnMap);
            } else {
                // Partial sync: only the changed fields that have a column mapping
                $fieldsToSync = array_filter(
                    $changedFields,
                    fn (string $f) => isset($this->columnMap[$f])
                );
            }

            if (empty($fieldsToSync)) {
                return;
            }

            // Build individual ValueRange objects for each changed column
            $data = [];
            foreach ($fieldsToSync as $field) {
                $colIndex = $this->columnMap[$field];
                $colLetter = $this->columnLetter($colIndex);
                $cellRange = "Database!{$colLetter}{$sheetRowNumber}";
                $data[] = new ValueRange([
                    'range' => $cellRange,
                    'values' => [[$this->resolveFieldValue($employee, $field)]],
                ]);
            }

            $body = new BatchUpdateValuesRequest([
                'valueInputOption' => 'USER_ENTERED',
                'data' => $data,
            ]);

            $this->service->spreadsheets_values->batchUpdate(
                $this->spreadsheetId,
                $body
            );

            // Pull back formula-calculated fields (dp_rank, rank, first_name, middle_name, last_name, hrms_password)
            $this->pullRowValuesIntoEmployee($employee, $sheetRowNumber);
        } catch (\Exception $e) {
            Log::error('Google Sheets Sync Failed: '.$e->getMessage());
        }
    }

    /**
     * Delete employee record from Google Sheet (clears the row values).
     */
    public function deleteEmployee(string $employeeCode): void
    {
        if (self::isTestingEnvironment() || $this->service === null) {
            return;
        }

        try {
            $sheetRowNumber = $this->findSheetRow($employeeCode);

            if ($sheetRowNumber === null) {
                return;
            }

            $clearRange = "Database!A{$sheetRowNumber}:AF{$sheetRowNumber}";
            $clearRequest = new ClearValuesRequest;
            $this->service->spreadsheets_values->clear(
                $this->spreadsheetId,
                $clearRange,
                $clearRequest
            );
        } catch (\Exception $e) {
            Log::error('Google Sheets Delete Failed: '.$e->getMessage());
        }
    }

    /**
     * Find the 1-based row number of an employee in the Database sheet.
     * Returns null if not found.
     */
    protected function findSheetRow(string $employeeCode): ?int
    {
        if (self::isTestingEnvironment() || $this->service === null) {
            return null;
        }

        // Only fetch column D (employee_code) for efficiency
        $response = $this->service->spreadsheets_values->get(
            $this->spreadsheetId,
            'Database!D:D'
        );
        $rows = $response->getValues() ?: [];

        foreach ($rows as $idx => $row) {
            if (isset($row[0]) && trim($row[0]) === $employeeCode) {
                return $idx + 1; // 1-based
            }
        }

        return null;
    }

    /**
     * Find the first row number where Column D (employee_code) is empty.
     */
    protected function findFirstEmptyRow(): int
    {
        $response = $this->service->spreadsheets_values->get(
            $this->spreadsheetId,
            'Database!D:D'
        );
        $rows = $response->getValues() ?: [];

        // Scan starting from row 2 (index 1)
        for ($i = 1; $i < count($rows); $i++) {
            $val = isset($rows[$i][0]) ? trim($rows[$i][0]) : '';
            if ($val === '') {
                return $i + 1; // 1-based row number
            }
        }

        return count($rows) + 1;
    }

    /**
     * Append a brand-new employee row to the sheet (uses the first empty row).
     */
    protected function appendEmployee(Employee $employee): void
    {
        if (self::isTestingEnvironment() || $this->service === null) {
            return;
        }

        $targetRow = $this->findFirstEmptyRow();

        $newRow = array_fill(0, 32, '');

        foreach ($this->columnMap as $field => $colIndex) {
            $newRow[$colIndex] = $this->resolveFieldValue($employee, $field);
        }

        $newRow = array_map('strval', $newRow);

        $body = new ValueRange(['values' => [$newRow]]);
        $this->service->spreadsheets_values->update(
            $this->spreadsheetId,
            "Database!A{$targetRow}:AF{$targetRow}",
            $body,
            ['valueInputOption' => 'USER_ENTERED']
        );

        $this->pullRowValuesIntoEmployee($employee, $targetRow);
    }

    /**
     * Pull calculated formula fields from Google Sheets row back into the Employee model in DB.
     */
    public function pullRowValuesIntoEmployee(Employee $employee, int $sheetRowNumber): void
    {
        if (self::isTestingEnvironment() || $this->service === null) {
            return;
        }

        try {
            $range = "Database!A{$sheetRowNumber}:AF{$sheetRowNumber}";
            $response = $this->service->spreadsheets_values->get($this->spreadsheetId, $range);
            $rows = $response->getValues();
            $values = $rows[0] ?? [];

            if (empty($values)) {
                return;
            }

            if (count($values) < 32) {
                $values = array_pad($values, 32, '');
            }

            $tipsAmount = is_numeric(trim($values[20] ?? '')) ? (float) trim($values[20]) : null;
            $hrmsPassword = trim($values[26] ?? '') ?: null;
            $firstName = trim($values[27] ?? '') ?: null;
            $middleName = trim($values[28] ?? '') ?: null;
            $lastName = trim($values[29] ?? '') ?: null;

            Employee::withoutEvents(function () use ($employee, $tipsAmount, $hrmsPassword, $firstName, $middleName, $lastName) {
                $updateData = array_filter([
                    'tips_amount' => $tipsAmount,
                    'hrms_password' => $hrmsPassword,
                    'first_name' => $firstName,
                    'middle_name' => $middleName,
                    'last_name' => $lastName,
                ], fn ($val) => $val !== null);

                if (! empty($updateData)) {
                    $employee->update($updateData);
                }
            });
        } catch (\Exception $e) {
            Log::error('Pull row values from Google Sheets failed: '.$e->getMessage());
        }
    }

    /**
     * Resolve the sheet cell value for a given model field.
     */
    protected function resolveFieldValue(Employee $employee, string $field): string
    {
        return match ($field) {
            'name' => (string) ($employee->name ?: trim(implode(' ', array_filter([$employee->first_name, $employee->middle_name, $employee->last_name])))),
            'join_date_formatted' => (string) ($employee->join_date_formatted ?? ''),
            'dob_ad' => $employee->dob_ad
                                    ? Carbon::parse($employee->dob_ad)->format('d F, Y')
                                    : '',
            'department_id' => (string) ($employee->department?->name ?? ''),
            'designation_id' => (string) ($employee->designation?->name ?? ''),
            'tips_blank' => $employee->tips_blank ? 'TRUE' : 'FALSE',
            'publish_tips' => $employee->publish_tips ? 'TRUE' : 'FALSE',
            'tips_fixed' => $employee->tips_fixed ? 'TRUE' : 'FALSE',
            'tips_adj' => $employee->tips_adj !== null ? (string) $employee->tips_adj : '',
            'point_value' => $employee->point_value !== null ? (string) $employee->point_value : '',
            default => (string) ($employee->$field ?? ''),
        };
    }

    /**
     * Convert a 0-based column index to a spreadsheet column letter (A, B, ..., Z, AA, ...).
     */
    protected function columnLetter(int $index): string
    {
        $letter = '';
        $index++;  // make 1-based for the algorithm
        while ($index > 0) {
            $index--;
            $letter = chr(65 + ($index % 26)).$letter;
            $index = intdiv($index, 26);
        }

        return $letter;
    }
}
