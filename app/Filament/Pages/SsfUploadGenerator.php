<?php

namespace App\Filament\Pages;

use Agroezinger\FilamentShieldEnhanced\Traits\HasPageShield;
use App\Models\AppSetting;
use App\Models\Employee;
use App\Models\User;
use App\Services\SsfUploadExportService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class SsfUploadGenerator extends Page
{
    use HasPageShield;

    public const EXCLUDED_CODES_SETTING_KEY = 'ssf_generator_excluded_codes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentArrowDown;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::DocumentArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'HR & Admin';

    protected static ?string $navigationLabel = 'SSF Upload Generator';

    protected static ?string $title = 'SSF Upload File Generator';

    protected static ?string $slug = 'ssf-upload-generator';

    protected static ?int $navigationSort = 11;

    protected string $view = 'filament.pages.ssf-upload-generator';

    public static function getShieldPagePermissions(): array
    {
        return [
            'view' => 'View SSF Generator',
            'download' => 'Download SSF Excel',
            'generate' => 'Generate / Refresh Records',
        ];
    }

    /**
     * Search query string.
     */
    public string $search = '';

    /**
     * Filter tab status: 'all', 'missing', 'complete'.
     */
    public string $filterStatus = 'all';

    /**
     * List of employee codes excluded/deleted from the upload list in the current session.
     *
     * @var list<string>
     */
    public array $excludedCodes = [];

    /**
     * Cached list of generated records.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $records = [];

    /**
     * Timestamp of when the list was last generated.
     */
    public ?string $lastGeneratedAt = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return false;
        }

        if ($user->hasRole(['super_admin', 'HR', 'HR Assist'])) {
            return true;
        }

        foreach (static::resolveAllPermissionKeys() as $key) {
            if ($user->can($key)) {
                return true;
            }
        }

        return false;
    }

    public function mount(): void
    {
        $this->excludedCodes = $this->loadPersistedExcludedCodes();

        $legacySessionExcluded = session('ssf_generator_excluded', []);
        if (
            is_array($legacySessionExcluded)
            && ! empty($legacySessionExcluded)
            && AppSetting::query()->where('key', self::EXCLUDED_CODES_SETTING_KEY)->doesntExist()
        ) {
            $this->persistExcludedCodes($legacySessionExcluded);
        }
        session()->forget('ssf_generator_excluded');

        $cachedRecords = session('ssf_generator_records', null);
        $this->lastGeneratedAt = session('ssf_generator_time', null);
        $hasSchemaFields = ! empty($cachedRecords)
            && is_array($cachedRecords)
            && array_key_exists('department', $cachedRecords[0] ?? []);

        if ($hasSchemaFields) {
            $this->records = $cachedRecords;
        } else {
            $this->loadRecordsFromDatabase(clearExcluded: false);
        }
    }

    /**
     * Load permanently excluded employee codes from app settings.
     *
     * @return list<string>
     */
    protected function loadPersistedExcludedCodes(): array
    {
        $raw = AppSetting::get(self::EXCLUDED_CODES_SETTING_KEY);
        if (blank($raw)) {
            return [];
        }

        $decoded = json_decode((string) $raw, true);
        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map(static fn (mixed $code): string => trim((string) $code), $decoded),
            static fn (string $code): bool => $code !== '',
        )));
    }

    /**
     * Persist excluded employee codes to the database so exclusions survive restarts and sessions.
     *
     * @param  array<int, mixed>  $codes
     */
    protected function persistExcludedCodes(array $codes): void
    {
        $normalized = array_values(array_unique(array_filter(
            array_map(static fn (mixed $code): string => trim((string) $code), $codes),
            static fn (string $code): bool => $code !== '',
        )));

        $this->excludedCodes = $normalized;

        AppSetting::set(
            self::EXCLUDED_CODES_SETTING_KEY,
            json_encode($normalized, JSON_UNESCAPED_UNICODE) ?: '[]',
        );
    }

    /**
     * Query active employees with empty SSF ID from database and map to generator records.
     */
    public function loadRecordsFromDatabase(bool $clearExcluded = false): void
    {
        if ($clearExcluded) {
            $this->persistExcludedCodes([]);
            session()->forget('ssf_generator_excluded');
        } else {
            $this->excludedCodes = $this->loadPersistedExcludedCodes();
        }

        $employees = Employee::query()
            ->with(['department:id,name', 'designation:id,name'])
            ->where('employee_status', 'Active')
            ->where(function ($query) {
                $query->whereNull('ssid')
                    ->orWhere('ssid', '');
            })
            ->orderBy('employee_code', 'asc')
            ->get();

        $generated = [];

        foreach ($employees as $employee) {
            $record = $this->transformEmployeeToRecord($employee);
            $generated[] = $record;
        }

        $this->records = $generated;
        $this->lastGeneratedAt = now()->format('Y-m-d H:i:s');

        session([
            'ssf_generator_records' => $this->records,
            'ssf_generator_time' => $this->lastGeneratedAt,
        ]);
    }

    /**
     * Regenerate list fresh from employee database.
     */
    public function regenerateList(): void
    {
        $this->loadRecordsFromDatabase(clearExcluded: false);

        Notification::make()
            ->title('SSF List Regenerated')
            ->body('Active employee records without SSF ID have been refreshed from the database.')
            ->success()
            ->send();
    }

    /**
     * Delete / skip an employee record from the upload list persistently.
     */
    public function deleteRecord(string $employeeCode): void
    {
        if (! static::canAccess()) {
            return;
        }

        $code = trim($employeeCode);
        if ($code === '') {
            return;
        }

        $codes = $this->loadPersistedExcludedCodes();

        if (! in_array($code, $codes, true)) {
            $codes[] = $code;
            $this->persistExcludedCodes($codes);

            Notification::make()
                ->title('Record Excluded')
                ->body("Employee {$code} was removed and saved to skipped records.")
                ->info()
                ->send();
        } else {
            $this->excludedCodes = $codes;
        }
    }

    /**
     * Restore a previously skipped record back to the list.
     */
    public function restoreRecord(string $employeeCode): void
    {
        if (! static::canAccess()) {
            return;
        }

        $code = trim($employeeCode);
        $codes = array_values(array_filter(
            $this->loadPersistedExcludedCodes(),
            static fn (string $existing): bool => $existing !== $code,
        ));

        $this->persistExcludedCodes($codes);

        Notification::make()
            ->title('Record Restored')
            ->body("Employee {$code} was restored to the list.")
            ->success()
            ->send();
    }

    /**
     * Restore all excluded records.
     */
    public function restoreAllExcluded(): void
    {
        if (! static::canAccess()) {
            return;
        }

        $count = count($this->getExcludedRecords());
        $this->persistExcludedCodes([]);

        Notification::make()
            ->title('All Records Restored')
            ->body("Restored {$count} previously skipped employee record(s).")
            ->success()
            ->send();
    }

    /**
     * Get all excluded active batch records matching persisted excluded employee codes.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getExcludedRecords(): array
    {
        if (empty($this->excludedCodes)) {
            return [];
        }

        return array_values(array_filter(
            $this->records,
            fn (array $record): bool => in_array($record['employee_code'], $this->excludedCodes, true),
        ));
    }

    /**
     * Get all active (non-excluded) records with sequential Sno numbering.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveRecords(): array
    {
        $active = [];
        $sno = 1;

        foreach ($this->records as $record) {
            if (in_array($record['employee_code'], $this->excludedCodes, true)) {
                continue;
            }

            $record['sno'] = $sno++;
            $active[] = $record;
        }

        return $active;
    }

    /**
     * Get filtered records according to search and status tab.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getFilteredRecords(): array
    {
        $active = $this->getActiveRecords();
        $search = trim(strtolower($this->search));
        $filter = $this->filterStatus;

        return array_values(array_filter($active, function ($record) use ($search, $filter) {
            // Status tab filter
            if ($filter === 'missing' && $record['is_complete']) {
                return false;
            }
            if ($filter === 'complete' && ! $record['is_complete']) {
                return false;
            }

            // Search filter
            if ($search !== '') {
                $haystack = strtolower(implode(' ', [
                    $record['employee_code'] ?? '',
                    $record['name'] ?? '',
                    $record['first_name'] ?? '',
                    $record['last_name'] ?? '',
                    $record['email'] ?? '',
                    $record['contact_no'] ?? '',
                    $record['document_no'] ?? '',
                    $record['department'] ?? '',
                    $record['post'] ?? '',
                ]));

                return str_contains($haystack, $search);
            }

            return true;
        }));
    }

    /**
     * Build a WhatsApp-ready plain text summary (Code, Name, Department, Designation) for HOD chats.
     *
     * @param  array<int, array<string, mixed>>|null  $records
     */
    public function buildWhatsAppCopyText(?array $records = null): string
    {
        $list = $records ?? $this->getFilteredRecords();
        $count = count($list);

        if ($count === 0) {
            return '';
        }

        $heading = match ($this->filterStatus) {
            'missing' => "*SSF Missing Details List ({$count})*",
            'complete' => "*SSF Ready List ({$count})*",
            default => "*Employees Without SSF ID ({$count})*",
        };

        $lines = [$heading, '_'.now()->format('d M, Y').'_', ''];

        foreach (array_values($list) as $index => $record) {
            $num = $index + 1;
            $code = trim((string) ($record['employee_code'] ?? ''));
            $name = trim((string) ($record['name'] ?? ''));
            $dept = trim((string) ($record['department'] ?? ''));
            $desig = trim((string) ($record['post'] ?? ''));

            $deptLabel = $dept !== '' ? $dept : 'No Department';
            $desigLabel = $desig !== '' ? $desig : 'No Designation';

            $lines[] = "{$num}. *{$code}* — {$name} | {$deptLabel} | {$desigLabel}";
        }

        return implode("\n", $lines);
    }

    public function notifyWhatsappCopied(int $count): void
    {
        Notification::make()
            ->title('Copied for WhatsApp')
            ->body("Copied {$count} employee record(s) with department and designation to clipboard.")
            ->success()
            ->send();
    }

    /**
     * Check if any active record in the generator has missing required fields.
     */
    public function hasMissingRecords(): bool
    {
        foreach ($this->getActiveRecords() as $record) {
            if (! $record['is_complete']) {
                return true;
            }
        }

        return false;
    }

    /**
     * Count how many active records have missing values.
     */
    public function getMissingRecordsCount(): int
    {
        $count = 0;
        foreach ($this->getActiveRecords() as $record) {
            if (! $record['is_complete']) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Download the verified SSF upload Excel file.
     */
    public function downloadExcel(SsfUploadExportService $exportService): ?StreamedResponse
    {
        $user = Auth::user();
        if (! $this->canShield('download') && ! ($user instanceof User && $user->hasRole(['super_admin', 'HR']))) {
            Notification::make()
                ->title('Download Unauthorized')
                ->body('You do not have permission to download SSF Excel files.')
                ->danger()
                ->send();

            return null;
        }

        $activeRecords = $this->getActiveRecords();

        if (empty($activeRecords)) {
            Notification::make()
                ->title('No Records Available')
                ->body('There are no active employee records to download.')
                ->warning()
                ->send();

            return null;
        }

        $missingCount = $this->getMissingRecordsCount();

        if ($missingCount > 0) {
            Notification::make()
                ->title('Download Blocked')
                ->body("Cannot download Excel: {$missingCount} record(s) have missing required values. Please update the employee data and click Regenerate, or remove those records from the list to proceed.")
                ->danger()
                ->send();

            return null;
        }

        return $exportService->export($activeRecords);
    }

    /**
     * Transform Employee model to formatted generator array.
     *
     * @return array<string, mixed>
     */
    protected function transformEmployeeToRecord(Employee $employee): array
    {
        $firstName = trim((string) ($employee->first_name ?? ''));
        $midName = trim((string) ($employee->middle_name ?? ''));
        $lastName = trim((string) ($employee->last_name ?? ''));
        $gender = trim((string) ($employee->gender ?? ''));
        $dobBs = $this->normalizeDateString($employee->dob_bs);
        $country = 'NEPAL';
        $email = trim((string) ($employee->email ?? ''));
        $contactType = 'Mobile';
        $contactNo = trim((string) ($employee->contact_number ?? ''));
        $document = 'ना. प्र. प';
        $documentNo = trim((string) ($employee->citizenship_number ?? ''));
        $issuingOffice = trim((string) ($employee->citizenship_issue_place ?? ''));
        $issuedDate = $this->normalizeDateString($employee->citizenship_issue_date);
        $employementType = 'कार्यगत';
        $department = trim((string) ($employee->department?->name ?? ''));
        $post = trim((string) ($employee->designation?->name ?? ''));
        $joinDate = $this->formatJoinDate($employee->join_date_formatted);

        $missingFields = [];

        if ($firstName === '') {
            $missingFields[] = 'First name';
        }
        // Mid name is optional per user's confirmation
        if ($lastName === '') {
            $missingFields[] = 'Last Name';
        }
        if ($gender === '') {
            $missingFields[] = 'Gender';
        }
        if ($dobBs === '') {
            $missingFields[] = 'DOB(YYYY.MM.DD)';
        }
        if ($email === '') {
            $missingFields[] = 'Email';
        }
        if ($contactNo === '') {
            $missingFields[] = 'Contact No';
        }
        if ($documentNo === '') {
            $missingFields[] = 'Document No';
        }
        if ($issuingOffice === '') {
            $missingFields[] = 'Issuing Office';
        }
        if ($issuedDate === '') {
            $missingFields[] = 'Issued Date(YYYY.MM.DD)';
        }
        if ($post === '') {
            $missingFields[] = 'Post';
        }
        if ($joinDate === '') {
            $missingFields[] = 'Join Date(YYYY.MM.DD)';
        }

        return [
            'employee_code' => $employee->employee_code,
            'name' => $employee->name ?? trim("{$firstName} {$midName} {$lastName}"),
            'first_name' => $firstName,
            'mid_name' => $midName,
            'last_name' => $lastName,
            'gender' => $gender,
            'dob_bs' => $dobBs,
            'country' => $country,
            'email' => $email,
            'contact_type' => $contactType,
            'contact_no' => $contactNo,
            'document' => $document,
            'document_no' => $documentNo,
            'issuing_office' => $issuingOffice,
            'issued_date' => $issuedDate,
            'employement_type' => $employementType,
            'department' => $department,
            'post' => $post,
            'join_date' => $joinDate,
            'missing_fields' => $missingFields,
            'is_complete' => count($missingFields) === 0,
        ];
    }

    /**
     * Format join date from DB string (e.g. '15 September, 2026') to 'YYYY.MM.DD'.
     */
    protected function formatJoinDate(?string $raw): string
    {
        if (blank($raw)) {
            return '';
        }

        try {
            $clean = trim(str_replace(',', '', (string) $raw));

            return Carbon::parse($clean)->format('Y.m.d');
        } catch (\Throwable) {
            $clean = preg_replace('/[-\/]/', '.', trim((string) $raw));

            return (string) $clean;
        }
    }

    /**
     * Normalize BS dates to YYYY.MM.DD format.
     */
    protected function normalizeDateString(?string $raw): string
    {
        if (blank($raw)) {
            return '';
        }

        return trim(str_replace(['-', '/'], '.', (string) $raw));
    }
}
