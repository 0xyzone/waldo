<?php

namespace App\Services;

use App\Models\CustomFont;
use App\Models\Employee;
use App\Models\EmployeeIdPhoto;
use App\Models\IdCardPrintReport;
use App\Models\IdCardPrintReportItem;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;

class IdCardGenerationService
{
    /**
     * Format clean ZIP entry image filename preserving exact user preference:
     * "CWD001 - Prabal Pradhan" (with .jpg appended by frontend exporter).
     */
    public static function buildFilenameBase(string $employeeCode, string $employeeName): string
    {
        $code = strtoupper(trim($employeeCode));
        $name = preg_replace('/\s+/u', ' ', trim($employeeName)) ?? '';

        $raw = $name !== '' ? "{$code} - {$name}" : $code;
        $sanitized = preg_replace('/[<>:"\/\\\\|?*\x00-\x1F]+/', '-', $raw) ?? $raw;
        $sanitized = trim($sanitized, " .-\t\n\r\0\x0B");

        return $sanitized !== '' ? $sanitized : ($code !== '' ? $code : 'id-card');
    }

    /**
     * Build hydrated card payloads from an ID Card Print Report batch (honoring filters or selected item IDs).
     *
     * @param  list<int>|null  $itemIds
     * @return list<array<string, mixed>>
     */
    public function buildCardsFromReport(
        IdCardPrintReport $report,
        ?string $department = null,
        ?string $status = null,
        ?array $itemIds = null,
    ): array {
        $query = IdCardPrintReportItem::query()
            ->with([
                'employee.department',
                'employee.designation',
                'employee.idPhoto',
                'employee.idVerification',
            ])
            ->where('id_card_print_report_id', $report->id);

        if (is_array($itemIds) && $itemIds !== []) {
            $query->whereIn('id', $itemIds);
        } else {
            if ($department && strtoupper($department) !== 'ALL') {
                $query->where('department', $department);
            }

            if ($status && strtoupper($status) !== 'ALL') {
                $query->where('status', $status);
            }
        }

        $items = $query
            ->orderBy('department')
            ->orderBy('designation')
            ->orderByNumericCode()
            ->get();

        $allowedKeys = IdCardVariableService::allowedKeys();
        $photoAllowed = in_array('photo', $allowedKeys, true);

        $cards = [];
        foreach ($items as $item) {
            $employee = $item->employee;
            $issued = $item->getEffectiveIssuedDate($report);
            $expiry = $item->getEffectiveExpiryDate($report);

            if ($employee instanceof Employee) {
                $variables = IdCardVariableService::resolveEmployeeVariables(
                    employee: $employee,
                    issuedDate: $issued,
                    expiryDate: $expiry,
                    onlyAllowedKeys: $allowedKeys,
                    ensureVerificationToken: true,
                );

                // Keep batch-overridden department/designation/name if present on report item and allowed
                if (in_array('name', $allowedKeys, true) && filled($item->employee_name)) {
                    $variables['name'] = trim((string) $item->employee_name);
                }
                if (in_array('department', $allowedKeys, true) && filled($item->department)) {
                    $variables['department'] = trim((string) $item->department);
                }
                if (in_array('designation', $allowedKeys, true) && filled($item->designation)) {
                    $variables['designation'] = trim((string) $item->designation);
                }

                $photoInfo = $this->resolvePhotoInfo($employee);
                $displayName = trim((string) ($item->employee_name ?: $employee->name));
                $deptName = trim((string) ($item->department ?: ($employee->department?->name ?? '')));
                $desigName = trim((string) ($item->designation ?: ($employee->designation?->name ?? '')));
                $empStatus = $employee->employee_status ?? 'Active';
            } else {
                // Fallback if item code wasn't linked to a master employee record
                $displayName = trim((string) ($item->employee_name ?: $item->employee_code));
                $deptName = trim((string) ($item->department ?? ''));
                $desigName = trim((string) ($item->designation ?? ''));
                $empStatus = 'Unmatched';
                $variables = $this->filterVariablesMap([
                    'employee_code' => strtoupper(trim((string) $item->employee_code)),
                    'name' => $displayName,
                    'department' => $deptName,
                    'designation' => $desigName,
                    'issued_date' => IdCardVariableService::formatDate($issued),
                    'expiry_date' => IdCardVariableService::formatDate($expiry),
                ], $allowedKeys);
                $photoInfo = [
                    'has_photo' => false,
                    'photo_url' => null,
                    'id_photo_id' => null,
                ];
            }

            $cards[] = [
                'key' => 'item_'.$item->id,
                'employee_code' => strtoupper(trim((string) $item->employee_code)),
                'employee_name' => $displayName,
                'department' => $deptName,
                'designation' => $desigName,
                'employee_status' => $empStatus,
                'issued_date' => IdCardVariableService::formatDate($issued),
                'expiry_date' => IdCardVariableService::formatDate($expiry),
                'filename_base' => self::buildFilenameBase((string) $item->employee_code, $displayName),
                'has_photo' => $photoInfo['has_photo'],
                'photo_url' => $photoAllowed ? $photoInfo['photo_url'] : null,
                'id_photo_id' => $photoInfo['id_photo_id'],
                'can_upload_photo' => $photoInfo['id_photo_id'] !== null,
                'photo_required' => $photoAllowed,
                'variables' => $variables,
            ];
        }

        return $cards;
    }

    /**
     * Build hydrated card payloads from an arbitrary list of employee codes + custom Issued/Expiry dates.
     *
     * @param  list<string>  $employeeCodes
     * @return list<array<string, mixed>>
     */
    public function buildCardsFromEmployees(
        array $employeeCodes,
        CarbonInterface|string|null $issuedDate = null,
        CarbonInterface|string|null $expiryDate = null,
    ): array {
        $normalizedCodes = array_values(array_unique(array_filter(array_map(
            fn ($c): string => strtoupper(trim((string) $c)),
            $employeeCodes
        ))));

        if ($normalizedCodes === []) {
            return [];
        }

        $employees = Employee::query()
            ->with(['department', 'designation', 'idPhoto', 'idVerification'])
            ->whereIn('employee_code', $normalizedCodes)
            ->orderByRaw('CAST(SUBSTR(employee_code, 4) AS UNSIGNED) ASC')
            ->get();

        $allowedKeys = IdCardVariableService::allowedKeys();
        $photoAllowed = in_array('photo', $allowedKeys, true);

        return $employees->map(function (Employee $employee) use ($issuedDate, $expiryDate, $allowedKeys, $photoAllowed): array {
            $variables = IdCardVariableService::resolveEmployeeVariables(
                employee: $employee,
                issuedDate: $issuedDate,
                expiryDate: $expiryDate,
                onlyAllowedKeys: $allowedKeys,
                ensureVerificationToken: true,
            );

            $photoInfo = $this->resolvePhotoInfo($employee);
            $displayName = trim((string) ($employee->name ?: $employee->employee_code));

            return [
                'key' => 'emp_'.$employee->employee_code,
                'employee_code' => strtoupper(trim((string) $employee->employee_code)),
                'employee_name' => $displayName,
                'department' => trim((string) ($employee->department?->name ?? '')),
                'designation' => trim((string) ($employee->designation?->name ?? '')),
                'employee_status' => $employee->employee_status ?? 'Active',
                'issued_date' => IdCardVariableService::formatDate($issuedDate),
                'expiry_date' => IdCardVariableService::formatDate($expiryDate),
                'filename_base' => self::buildFilenameBase((string) $employee->employee_code, $displayName),
                'has_photo' => $photoInfo['has_photo'],
                'photo_url' => $photoAllowed ? $photoInfo['photo_url'] : null,
                'id_photo_id' => $photoInfo['id_photo_id'],
                'can_upload_photo' => $photoInfo['id_photo_id'] !== null,
                'photo_required' => $photoAllowed,
                'variables' => $variables,
            ];
        })->values()->all();
    }

    /**
     * Hydrate a single sample employee payload for live preview inside the Template Designer.
     *
     * @return array<string, mixed>
     */
    public function buildSamplePreviewPayload(
        ?string $employeeCode = null,
        CarbonInterface|string|null $issuedDate = null,
        CarbonInterface|string|null $expiryDate = null,
    ): array {
        $employee = null;
        if (filled($employeeCode)) {
            $employee = Employee::query()
                ->with(['department', 'designation', 'idPhoto', 'idVerification'])
                ->where('employee_code', $employeeCode)
                ->first();
        }

        if (! $employee instanceof Employee) {
            $employee = Employee::query()
                ->with(['department', 'designation', 'idPhoto', 'idVerification'])
                ->whereHas('idPhoto', fn ($q) => $q->whereNotNull('photo_path')->where('photo_path', '!=', ''))
                ->orderByRaw('CAST(SUBSTR(employee_code, 4) AS UNSIGNED) ASC')
                ->first()
                ?? Employee::query()
                    ->with(['department', 'designation', 'idPhoto', 'idVerification'])
                    ->orderByRaw('CAST(SUBSTR(employee_code, 4) AS UNSIGNED) ASC')
                    ->first();
        }

        $defaultIssued = $issuedDate ?? IdCardPrintReport::computeExpiryDate(now())?->copy()->subYear()->addDay() ?? now();
        $defaultExpiry = $expiryDate ?? IdCardPrintReport::computeExpiryDate($defaultIssued) ?? now()->addYear()->subDay();

        if (! $employee instanceof Employee) {
            $allowedKeys = IdCardVariableService::allowedKeys();
            $sampleMap = [];
            foreach (IdCardVariableService::definitions() as $key => $def) {
                if (in_array($key, $allowedKeys, true)) {
                    $sampleMap[$key] = $def['sample'];
                }
            }

            return [
                'employee_code' => 'CWD001',
                'employee_name' => 'Prabal Pradhan',
                'has_photo' => false,
                'photo_url' => null,
                'variables' => $sampleMap,
            ];
        }

        $allowedKeys = IdCardVariableService::allowedKeys();
        $photoInfo = $this->resolvePhotoInfo($employee);
        $vars = IdCardVariableService::resolveEmployeeVariables(
            employee: $employee,
            issuedDate: $defaultIssued,
            expiryDate: $defaultExpiry,
            onlyAllowedKeys: $allowedKeys,
            ensureVerificationToken: false,
        );

        if (in_array('qr_code', $allowedKeys, true) && empty($vars['qr_code'])) {
            $vars['qr_code'] = IdCardVariableService::definitions()['qr_code']['sample'];
        }

        return [
            'employee_code' => strtoupper(trim((string) $employee->employee_code)),
            'employee_name' => trim((string) ($employee->name ?: $employee->employee_code)),
            'has_photo' => $photoInfo['has_photo'],
            'photo_url' => in_array('photo', $allowedKeys, true) ? $photoInfo['photo_url'] : null,
            'variables' => $vars,
        ];
    }

    /**
     * Collect all available fonts (app defaults + uploaded CustomFonts) for the canvas designer/renderer.
     *
     * @return list<array{family: string, label: string, url: ?string, weight: string, style: string}>
     */
    public function availableFonts(): array
    {
        $fonts = [
            ['family' => 'Plus Jakarta Sans', 'label' => 'Plus Jakarta Sans', 'url' => null, 'weight' => '400', 'style' => 'normal'],
            ['family' => 'Inter', 'label' => 'Inter', 'url' => null, 'weight' => '400', 'style' => 'normal'],
            ['family' => 'Poppins', 'label' => 'Poppins', 'url' => null, 'weight' => '400', 'style' => 'normal'],
            ['family' => 'Montserrat', 'label' => 'Montserrat', 'url' => null, 'weight' => '400', 'style' => 'normal'],
            ['family' => 'Outfit', 'label' => 'Outfit', 'url' => null, 'weight' => '400', 'style' => 'normal'],
            ['family' => 'Roboto', 'label' => 'Roboto', 'url' => null, 'weight' => '400', 'style' => 'normal'],
            ['family' => 'Lato', 'label' => 'Lato', 'url' => null, 'weight' => '400', 'style' => 'normal'],
            ['family' => 'Open Sans', 'label' => 'Open Sans', 'url' => null, 'weight' => '400', 'style' => 'normal'],
            ['family' => 'Playfair Display', 'label' => 'Playfair Display (Serif)', 'url' => null, 'weight' => '400', 'style' => 'normal'],
            ['family' => 'Oswald', 'label' => 'Oswald (Condensed)', 'url' => null, 'weight' => '400', 'style' => 'normal'],
            ['family' => 'JetBrains Mono', 'label' => 'JetBrains Mono', 'url' => null, 'weight' => '400', 'style' => 'normal'],
            ['family' => 'Arial', 'label' => 'Arial / Sans', 'url' => null, 'weight' => '400', 'style' => 'normal'],
            ['family' => 'Georgia', 'label' => 'Georgia / Serif', 'url' => null, 'weight' => '400', 'style' => 'normal'],
            ['family' => 'Times New Roman', 'label' => 'Times New Roman', 'url' => null, 'weight' => '400', 'style' => 'normal'],
            ['family' => 'Courier New', 'label' => 'Courier New / Mono', 'url' => null, 'weight' => '400', 'style' => 'normal'],
        ];

        $customFonts = CustomFont::query()
            ->orderBy('family_name')
            ->get(['family_name', 'file_name', 'style', 'weight']);

        foreach ($customFonts as $font) {
            $fonts[] = [
                'family' => $font->family_name,
                'label' => $font->family_name.' (Custom)',
                'url' => Storage::disk('public')->url('letter-fonts/'.$font->file_name),
                'weight' => (string) ($font->weight ?: '400'),
                'style' => (string) ($font->style ?: 'normal'),
            ];
        }

        return $fonts;
    }

    /**
     * Resolve or auto-create the employee's EmployeeIdPhoto metadata.
     *
     * @return array{has_photo: bool, photo_url: ?string, id_photo_id: ?int}
     */
    private function resolvePhotoInfo(Employee $employee): array
    {
        $idPhoto = $employee->idPhoto;
        if (! $idPhoto instanceof EmployeeIdPhoto) {
            $idPhoto = EmployeeIdPhoto::query()->firstOrCreate([
                'employee_code' => $employee->employee_code,
            ]);
        }

        $path = ltrim((string) ($idPhoto->photo_path ?? ''), '/');
        $exists = $path !== '' && Storage::disk(EmployeeIdPhoto::PHOTO_DISK)->exists($path);

        return [
            'has_photo' => $exists,
            'photo_url' => $exists ? $idPhoto->photo_url : null,
            'id_photo_id' => $idPhoto->id,
        ];
    }

    /**
     * @param  array<string, string>  $map
     * @param  list<string>  $allowedKeys
     * @return array<string, string>
     */
    private function filterVariablesMap(array $map, array $allowedKeys): array
    {
        $allowed = array_flip($allowedKeys);
        $filtered = [];

        foreach ($map as $key => $val) {
            if (isset($allowed[$key])) {
                $filtered[$key] = $val;
            }
        }

        return $filtered;
    }
}
