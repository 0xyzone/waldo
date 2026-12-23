<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Employee;
use App\Models\EmployeeIdVerification;
use Carbon\CarbonInterface;

class IdCardVariableService
{
    public const SETTING_ALLOWED_VARIABLES = 'id_card_allowed_variables';

    /**
     * Canonical list of all ID card variables derived strictly from existing DB attributes.
     *
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     category: string,
     *     kind: 'variable'|'photo'|'qr_code',
     *     default_enabled: bool,
     *     sample: string,
     *     description: string,
     * }>
     */
    public static function definitions(): array
    {
        return [
            'photo' => [
                'key' => 'photo',
                'label' => 'Circular Employee Photo',
                'category' => 'Visuals',
                'kind' => 'photo',
                'default_enabled' => true,
                'sample' => '',
                'description' => 'Always clipped circular PNG portrait from Employee ID Photos.',
            ],
            'qr_code' => [
                'key' => 'qr_code',
                'label' => 'Security Verification QR Code',
                'category' => 'Visuals',
                'kind' => 'qr_code',
                'default_enabled' => true,
                'sample' => 'https://waldo.suminshrestha.com.np/verify/sample-token',
                'description' => 'Tamper-proof employee verification link for security scanning.',
            ],
            'employee_code' => [
                'key' => 'employee_code',
                'label' => 'Employee Code',
                'category' => 'Identity',
                'kind' => 'variable',
                'default_enabled' => true,
                'sample' => 'CWD001',
                'description' => 'Employee directory code (e.g. CWD001).',
            ],
            'name' => [
                'key' => 'name',
                'label' => 'Full Name',
                'category' => 'Identity',
                'kind' => 'variable',
                'default_enabled' => true,
                'sample' => 'Prabal Pradhan',
                'description' => 'Full name as recorded on the employee profile.',
            ],
            'first_name' => [
                'key' => 'first_name',
                'label' => 'First Name',
                'category' => 'Identity',
                'kind' => 'variable',
                'default_enabled' => false,
                'sample' => 'Prabal',
                'description' => 'Employee first name.',
            ],
            'middle_name' => [
                'key' => 'middle_name',
                'label' => 'Middle Name',
                'category' => 'Identity',
                'kind' => 'variable',
                'default_enabled' => false,
                'sample' => 'Bahadur',
                'description' => 'Employee middle name.',
            ],
            'last_name' => [
                'key' => 'last_name',
                'label' => 'Last Name',
                'category' => 'Identity',
                'kind' => 'variable',
                'default_enabled' => false,
                'sample' => 'Pradhan',
                'description' => 'Employee last name.',
            ],
            'department' => [
                'key' => 'department',
                'label' => 'Department',
                'category' => 'Employment',
                'kind' => 'variable',
                'default_enabled' => true,
                'sample' => 'Corporate',
                'description' => 'Current department name.',
            ],
            'designation' => [
                'key' => 'designation',
                'label' => 'Designation',
                'category' => 'Employment',
                'kind' => 'variable',
                'default_enabled' => true,
                'sample' => 'General Manager',
                'description' => 'Current job designation.',
            ],
            'issued_date' => [
                'key' => 'issued_date',
                'label' => 'Issued Date (01 Jan 2027)',
                'category' => 'Card Dates',
                'kind' => 'variable',
                'default_enabled' => true,
                'sample' => '01 Jan 2027',
                'description' => 'Batch or custom issued date formatted as 01 Jan 2027.',
            ],
            'expiry_date' => [
                'key' => 'expiry_date',
                'label' => 'Expiry Date (01 Jan 2027)',
                'category' => 'Card Dates',
                'kind' => 'variable',
                'default_enabled' => true,
                'sample' => '31 Dec 2027',
                'description' => 'Card expiry date formatted as 01 Jan 2027.',
            ],
            'join_date' => [
                'key' => 'join_date',
                'label' => 'Join Date (01 Jan 2027)',
                'category' => 'Employment',
                'kind' => 'variable',
                'default_enabled' => false,
                'sample' => '01 Oct 2018',
                'description' => 'Joining date parsed and formatted as 01 Jan 2027.',
            ],
            'employee_status' => [
                'key' => 'employee_status',
                'label' => 'Employment Status',
                'category' => 'Employment',
                'kind' => 'variable',
                'default_enabled' => false,
                'sample' => 'Active',
                'description' => 'Current employment status.',
            ],
            'gender' => [
                'key' => 'gender',
                'label' => 'Gender',
                'category' => 'Personal & Contact',
                'kind' => 'variable',
                'default_enabled' => false,
                'sample' => 'Male',
                'description' => 'Employee gender.',
            ],
            'marital_status' => [
                'key' => 'marital_status',
                'label' => 'Marital Status',
                'category' => 'Personal & Contact',
                'kind' => 'variable',
                'default_enabled' => false,
                'sample' => 'Married',
                'description' => 'Employee marital status.',
            ],
            'dob_ad' => [
                'key' => 'dob_ad',
                'label' => 'Date of Birth (AD)',
                'category' => 'Personal & Contact',
                'kind' => 'variable',
                'default_enabled' => false,
                'sample' => '15 May 1992',
                'description' => 'AD date of birth formatted as 01 Jan 2027.',
            ],
            'dob_bs' => [
                'key' => 'dob_bs',
                'label' => 'Date of Birth (BS)',
                'category' => 'Personal & Contact',
                'kind' => 'variable',
                'default_enabled' => false,
                'sample' => '2049-02-02',
                'description' => 'Nepali Bikram Sambat date of birth as stored.',
            ],
            'contact_number' => [
                'key' => 'contact_number',
                'label' => 'Contact Number',
                'category' => 'Personal & Contact',
                'kind' => 'variable',
                'default_enabled' => false,
                'sample' => '9800000000',
                'description' => 'Employee contact phone number.',
            ],
            'email' => [
                'key' => 'email',
                'label' => 'Email Address',
                'category' => 'Personal & Contact',
                'kind' => 'variable',
                'default_enabled' => false,
                'sample' => 'employee@example.com',
                'description' => 'Employee email address.',
            ],
            'citizenship_number' => [
                'key' => 'citizenship_number',
                'label' => 'Citizenship Number',
                'category' => 'Government IDs',
                'kind' => 'variable',
                'default_enabled' => false,
                'sample' => '01-01-75-12345',
                'description' => 'Citizenship certificate number.',
            ],
            'citizenship_issue_date' => [
                'key' => 'citizenship_issue_date',
                'label' => 'Citizenship Issue Date',
                'category' => 'Government IDs',
                'kind' => 'variable',
                'default_enabled' => false,
                'sample' => '14 Aug 2012',
                'description' => 'Citizenship issue date formatted as 01 Jan 2027 when parseable.',
            ],
            'citizenship_issue_place' => [
                'key' => 'citizenship_issue_place',
                'label' => 'Citizenship Issue Place',
                'category' => 'Government IDs',
                'kind' => 'variable',
                'default_enabled' => false,
                'sample' => 'Kathmandu',
                'description' => 'District/office where citizenship was issued.',
            ],
            'ssid' => [
                'key' => 'ssid',
                'label' => 'SSF / SSID Number',
                'category' => 'Government IDs',
                'kind' => 'variable',
                'default_enabled' => false,
                'sample' => '1000234567',
                'description' => 'Social Security Fund ID number.',
            ],
        ];
    }

    /**
     * Default list of enabled variable keys before explicit customization.
     *
     * @return list<string>
     */
    public static function defaultAllowedKeys(): array
    {
        return array_values(array_keys(array_filter(
            self::definitions(),
            fn (array $item): bool => $item['default_enabled'] === true
        )));
    }

    /**
     * Retrieve the currently permitted variable keys configured by a super_admin.
     *
     * @return list<string>
     */
    public static function allowedKeys(): array
    {
        $raw = AppSetting::get(self::SETTING_ALLOWED_VARIABLES);
        if (! is_string($raw) || trim($raw) === '') {
            return self::defaultAllowedKeys();
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return self::defaultAllowedKeys();
        }

        $known = array_keys(self::definitions());
        $filtered = array_values(array_intersect($known, array_map('strval', $decoded)));

        return $filtered;
    }

    /**
     * Save the permitted variable keys list to AppSetting.
     *
     * @param  list<string>  $keys
     */
    public static function setAllowedKeys(array $keys): void
    {
        $known = array_keys(self::definitions());
        $normalized = array_values(array_unique(array_intersect($known, array_map('strval', $keys))));

        AppSetting::set(
            self::SETTING_ALLOWED_VARIABLES,
            json_encode($normalized, JSON_UNESCAPED_SLASHES) ?: '[]'
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function allowedDefinitions(): array
    {
        $allowed = array_flip(self::allowedKeys());

        return array_values(array_filter(
            self::definitions(),
            fn (array $def): bool => isset($allowed[$def['key']])
        ));
    }

    public static function isAllowed(string $key): bool
    {
        return in_array($key, self::allowedKeys(), true);
    }

    /**
     * Format any date into exact "01 Jan 2027" format.
     */
    public static function formatDate(CarbonInterface|string|null $value): string
    {
        $parsed = Employee::parseDateValue($value);

        return $parsed ? $parsed->format('d M Y') : '';
    }

    /**
     * Resolve all enabled variable values for a given Employee strictly respecting
     * the super_admin allowed variable whitelist.
     *
     * @param  list<string>|null  $onlyAllowedKeys
     * @return array<string, string>
     */
    public static function resolveEmployeeVariables(
        Employee $employee,
        CarbonInterface|string|null $issuedDate = null,
        CarbonInterface|string|null $expiryDate = null,
        ?array $onlyAllowedKeys = null,
        bool $ensureVerificationToken = true,
    ): array {
        $allowed = array_flip($onlyAllowedKeys ?? self::allowedKeys());
        $employee->loadMissing(['department:id,name', 'designation:id,name', 'idVerification']);

        $fullName = trim((string) ($employee->name ?: trim(($employee->first_name ?? '').' '.($employee->last_name ?? ''))));
        $joinFormatted = self::formatDate($employee->join_date_formatted) ?: trim((string) ($employee->join_date_formatted ?? ''));
        $citIssueParsed = self::formatDate($employee->citizenship_issue_date);
        $citIssueFormatted = $citIssueParsed !== '' ? $citIssueParsed : trim((string) ($employee->citizenship_issue_date ?? ''));

        $qrUrl = '';
        if (isset($allowed['qr_code'])) {
            $verification = $employee->idVerification;
            if (! $verification instanceof EmployeeIdVerification && $ensureVerificationToken) {
                $verification = EmployeeIdVerification::ensureForEmployeeCode($employee->employee_code);
            }
            if ($verification instanceof EmployeeIdVerification) {
                $qrUrl = $verification->verificationUrl();
            }
        }

        $all = [
            'employee_code' => strtoupper(trim((string) $employee->employee_code)),
            'name' => $fullName,
            'first_name' => trim((string) ($employee->first_name ?? '')),
            'middle_name' => trim((string) ($employee->middle_name ?? '')),
            'last_name' => trim((string) ($employee->last_name ?? '')),
            'department' => trim((string) ($employee->department?->name ?? '')),
            'designation' => trim((string) ($employee->designation?->name ?? '')),
            'issued_date' => self::formatDate($issuedDate),
            'expiry_date' => self::formatDate($expiryDate),
            'join_date' => $joinFormatted,
            'employee_status' => trim((string) ($employee->employee_status ?? '')),
            'gender' => trim((string) ($employee->gender ?? '')),
            'marital_status' => trim((string) ($employee->marital_status ?? '')),
            'dob_ad' => self::formatDate($employee->dob_ad),
            'dob_bs' => trim((string) ($employee->dob_bs ?? '')),
            'contact_number' => trim((string) ($employee->contact_number ?? '')),
            'email' => trim((string) ($employee->email ?? '')),
            'citizenship_number' => trim((string) ($employee->citizenship_number ?? '')),
            'citizenship_issue_date' => $citIssueFormatted,
            'citizenship_issue_place' => trim((string) ($employee->citizenship_issue_place ?? '')),
            'ssid' => trim((string) ($employee->ssid ?? '')),
            'qr_code' => $qrUrl,
        ];

        $result = [];
        foreach ($all as $key => $val) {
            if (isset($allowed[$key])) {
                $result[$key] = $val;
            }
        }

        return $result;
    }
}
