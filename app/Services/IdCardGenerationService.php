<?php

namespace App\Services;

use App\Models\CustomFont;
use App\Models\Employee;
use App\Models\EmployeeIdPhoto;
use App\Models\EmployeeIdVerification;
use App\Models\IdCardPrintReport;
use App\Models\IdCardPrintReportItem;
use App\Models\IdCardRequest;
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
            } else {
                $query->where('status', '!=', IdCardPrintReportItem::STATUS_VOID);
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
     * Build hydrated card payloads from selected ID Card Request records (both Existing Employee & Custom Entry).
     *
     * @param  list<int>  $requestIds
     * @return list<array<string, mixed>>
     */
    public function buildCardsFromRequests(
        array $requestIds,
        CarbonInterface|string|null $issuedDate = null,
        CarbonInterface|string|null $expiryDate = null,
    ): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $requestIds), fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $requests = IdCardRequest::query()
            ->whereIn('id', $ids)
            ->orderByDesc('id')
            ->get();

        return $requests->map(fn (IdCardRequest $request): array => $this->buildCardFromRequest(
            request: $request,
            issuedDate: $issuedDate,
            expiryDate: $expiryDate,
        ))->values()->all();
    }

    /**
     * Build a hydrated card payload from a single IdCardRequest (supporting Existing Employee & Custom Entry).
     *
     * @return array<string, mixed>
     */
    public function buildCardFromRequest(
        IdCardRequest $request,
        CarbonInterface|string|null $issuedDate = null,
        CarbonInterface|string|null $expiryDate = null,
    ): array {
        $allowedKeys = IdCardVariableService::allowedKeys();
        $photoAllowed = in_array('photo', $allowedKeys, true);

        $code = strtoupper(trim((string) ($request->employee_code ?? '')));
        $employee = $code !== ''
            ? Employee::query()
                ->with(['department', 'designation', 'idPhoto', 'idVerification'])
                ->where('employee_code', $code)
                ->first()
            : null;

        $reqName = trim((string) ($request->employee_name ?? ''));
        $reqDept = trim((string) ($request->employee_department ?? ''));
        $reqDesig = trim((string) ($request->employee_designation ?? ''));

        if ($employee instanceof Employee) {
            $variables = IdCardVariableService::resolveEmployeeVariables(
                employee: $employee,
                issuedDate: $issuedDate,
                expiryDate: $expiryDate,
                onlyAllowedKeys: $allowedKeys,
                ensureVerificationToken: true,
            );

            if (in_array('name', $allowedKeys, true) && $reqName !== '') {
                $variables['name'] = $reqName;
            }
            if (in_array('department', $allowedKeys, true) && $reqDept !== '') {
                $variables['department'] = $reqDept;
            }
            if (in_array('designation', $allowedKeys, true) && $reqDesig !== '') {
                $variables['designation'] = $reqDesig;
            }

            $photoInfo = $this->resolvePhotoInfo($employee);
            $displayName = $reqName !== '' ? $reqName : trim((string) ($employee->name ?: $employee->employee_code));
            $deptName = $reqDept !== '' ? $reqDept : trim((string) ($employee->department?->name ?? ''));
            $desigName = $reqDesig !== '' ? $reqDesig : trim((string) ($employee->designation?->name ?? ''));
            $empStatus = $employee->employee_status ?? 'Active';
        } else {
            $displayName = $reqName !== '' ? $reqName : ($code !== '' ? $code : 'Custom Card #'.$request->id);
            $deptName = $reqDept;
            $desigName = $reqDesig;
            $empStatus = 'Custom Entry';
            $variables = $this->filterVariablesMap([
                'employee_code' => $code,
                'name' => $displayName,
                'first_name' => $displayName !== '' ? explode(' ', $displayName)[0] : '',
                'middle_name' => '',
                'last_name' => '',
                'department' => $deptName,
                'designation' => $desigName,
                'issued_date' => IdCardVariableService::formatDate($issuedDate),
                'expiry_date' => IdCardVariableService::formatDate($expiryDate),
                'employee_status' => 'Custom',
                'qr_code' => '',
            ], $allowedKeys);

            $photoInfo = [
                'has_photo' => false,
                'photo_url' => null,
                'id_photo_id' => null,
            ];
        }

        return [
            'key' => 'req_'.$request->id,
            'request_id' => $request->id,
            'request_status' => $request->status,
            'source' => $request->source,
            'employee_code' => $code,
            'employee_name' => $displayName,
            'department' => $deptName,
            'designation' => $desigName,
            'employee_status' => $empStatus,
            'issued_date' => IdCardVariableService::formatDate($issuedDate),
            'expiry_date' => IdCardVariableService::formatDate($expiryDate),
            'filename_base' => self::buildFilenameBase($code, $displayName),
            'has_photo' => $photoInfo['has_photo'],
            'photo_url' => $photoAllowed ? $photoInfo['photo_url'] : null,
            'id_photo_id' => $photoInfo['id_photo_id'],
            'can_upload_photo' => $photoInfo['id_photo_id'] !== null,
            'photo_required' => $photoAllowed,
            'variables' => $variables,
        ];
    }

    /**
     * Apply temporary export-only variable and photo overrides to a hydrated card payload
     * without altering any persisted Employee or EmployeeIdPhoto directory records.
     *
     * @param  array<string, mixed>  $card
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    public function applyCardOverrides(array $card, array $override): array
    {
        $card['base_photo_url'] ??= $card['photo_url'] ?? null;

        if ($override === []) {
            $card['has_overrides'] = false;
            $card['has_temp_photo'] = false;

            return $card;
        }

        $allowedKeys = IdCardVariableService::allowedKeys();
        $photoAllowed = in_array('photo', $allowedKeys, true);
        $variables = is_array($card['variables'] ?? null) ? $card['variables'] : [];
        $hasFieldOverride = false;

        $overrideVars = is_array($override['variables'] ?? null) ? $override['variables'] : [];
        foreach ($overrideVars as $key => $val) {
            if (! in_array((string) $key, $allowedKeys, true) || $key === 'photo') {
                continue;
            }
            $normalized = trim((string) ($val ?? ''));
            $current = (string) ($variables[$key] ?? '');
            if ($normalized !== $current) {
                $hasFieldOverride = true;
            }
            $variables[$key] = $normalized;
        }

        $code = isset($overrideVars['employee_code']) && in_array('employee_code', $allowedKeys, true)
            ? strtoupper(trim((string) $overrideVars['employee_code']))
            : (string) ($card['employee_code'] ?? '');
        if (isset($overrideVars['employee_code']) && in_array('employee_code', $allowedKeys, true)) {
            $variables['employee_code'] = $code;
        }

        $name = isset($overrideVars['name']) && in_array('name', $allowedKeys, true)
            ? trim((string) $overrideVars['name'])
            : (string) ($card['employee_name'] ?? '');
        $dept = isset($overrideVars['department']) && in_array('department', $allowedKeys, true)
            ? trim((string) $overrideVars['department'])
            : (string) ($card['department'] ?? '');
        $desig = isset($overrideVars['designation']) && in_array('designation', $allowedKeys, true)
            ? trim((string) $overrideVars['designation'])
            : (string) ($card['designation'] ?? '');
        $issued = isset($overrideVars['issued_date']) && in_array('issued_date', $allowedKeys, true)
            ? trim((string) $overrideVars['issued_date'])
            : (string) ($card['issued_date'] ?? '');
        $expiry = isset($overrideVars['expiry_date']) && in_array('expiry_date', $allowedKeys, true)
            ? trim((string) $overrideVars['expiry_date'])
            : (string) ($card['expiry_date'] ?? '');

        $hasTempPhoto = false;
        $tempPhotoUrl = trim((string) ($override['temp_photo_data_url'] ?? ''));
        if ($tempPhotoUrl !== '' && str_starts_with($tempPhotoUrl, 'data:image/')) {
            $card['photo_url'] = $photoAllowed ? $tempPhotoUrl : null;
            $card['has_photo'] = true;
            $hasTempPhoto = true;
        } else {
            $card['photo_url'] = $photoAllowed ? $card['base_photo_url'] : null;
        }

        $card['employee_code'] = $code;
        $card['employee_name'] = $name;
        $card['department'] = $dept;
        $card['designation'] = $desig;
        $card['issued_date'] = $issued;
        $card['expiry_date'] = $expiry;
        $card['filename_base'] = self::buildFilenameBase($code, $name);
        $card['variables'] = $variables;
        $card['has_temp_photo'] = $hasTempPhoto;
        $card['has_overrides'] = $hasFieldOverride || $hasTempPhoto;

        return $card;
    }

    /**
     * Build the dynamic list of overridable variable definitions allowed by super_admin.
     *
     * @return list<array<string, mixed>>
     */
    public function overridableFieldDefinitions(): array
    {
        return array_values(array_filter(
            IdCardVariableService::allowedDefinitions(),
            fn (array $def): bool => ($def['kind'] ?? 'variable') !== 'photo'
        ));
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

        $defaultIssued = $issuedDate ?? now();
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
     * Save exported card details (and optional one-off override portrait) onto each matched
     * EmployeeIdVerification record so public & security QR verification reflects printed cards.
     *
     * @param  list<array<string, mixed>>  $cards
     */
    public function persistVerificationSnapshots(array $cards): void
    {
        if ($cards === []) {
            return;
        }

        $verifService = app(IdCardVerificationService::class);

        foreach ($cards as $card) {
            if (! is_array($card)) {
                continue;
            }

            $qrRaw = (string) ($card['variables']['qr_code'] ?? '');
            $token = $qrRaw !== '' ? $verifService->extractToken($qrRaw) : '';

            $verification = null;
            if ($token !== '') {
                $verification = EmployeeIdVerification::query()
                    ->where('verify_token', $token)
                    ->first();
            }

            if (! $verification instanceof EmployeeIdVerification) {
                $code = strtoupper(trim((string) ($card['employee_code'] ?? '')));
                if ($code !== '') {
                    $verification = EmployeeIdVerification::query()
                        ->whereRaw('UPPER(TRIM(employee_code)) = ?', [$code])
                        ->first();
                }
            }

            if (! $verification instanceof EmployeeIdVerification) {
                continue;
            }

            $existingSnapshot = is_array($verification->card_snapshot) ? $verification->card_snapshot : [];
            $oldTempPath = ltrim(trim((string) ($existingSnapshot['temp_photo_path'] ?? '')), '/');

            $tempPhotoPath = null;
            $hasTempPhoto = (bool) ($card['has_temp_photo'] ?? false);
            $photoDataUrl = trim((string) ($card['photo_url'] ?? ''));

            if ($hasTempPhoto && str_starts_with($photoDataUrl, 'data:image/')) {
                $tempPhotoPath = $this->storeOverridePortrait($verification, $photoDataUrl);
            } elseif ($oldTempPath !== '' && Storage::disk(EmployeeIdPhoto::PHOTO_DISK)->exists($oldTempPath)) {
                Storage::disk(EmployeeIdPhoto::PHOTO_DISK)->delete($oldTempPath);
            }

            $issuedParsed = Employee::parseDateValue($card['issued_date'] ?? null);
            $expiryParsed = Employee::parseDateValue($card['expiry_date'] ?? null);

            $verification->update([
                'card_snapshot' => [
                    'employee_code' => strtoupper(trim((string) ($card['employee_code'] ?? $verification->employee_code))),
                    'employee_name' => trim((string) ($card['employee_name'] ?? '')),
                    'department' => trim((string) ($card['department'] ?? '')),
                    'designation' => trim((string) ($card['designation'] ?? '')),
                    'issued_date' => $issuedParsed?->toDateString(),
                    'expiry_date' => $expiryParsed?->toDateString(),
                    'has_overrides' => (bool) ($card['has_overrides'] ?? false),
                    'temp_photo_path' => $tempPhotoPath,
                    'updated_at' => now()->toIso8601String(),
                ],
            ]);
        }
    }

    private function storeOverridePortrait(EmployeeIdVerification $verification, string $dataUrl): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $commaPos = strpos($dataUrl, ',');
        if ($commaPos === false) {
            return null;
        }

        $rawBase64 = substr($dataUrl, $commaPos + 1);
        $binary = base64_decode($rawBase64, true);
        if ($binary === false || strlen($binary) === 0 || strlen($binary) > 5 * 1024 * 1024) {
            return null;
        }

        $gd = @imagecreatefromstring($binary);
        if ($gd === false) {
            return null;
        }

        imagealphablending($gd, false);
        imagesavealpha($gd, true);

        ob_start();
        imagepng($gd, null, 6);
        $pngBytes = ob_get_clean();
        imagedestroy($gd);

        if (! is_string($pngBytes) || $pngBytes === '') {
            return null;
        }

        $codeSlug = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $verification->employee_code) ?: (string) $verification->id;
        $path = EmployeeIdPhoto::PHOTO_DIRECTORY."/overrides/card-{$codeSlug}-{$verification->id}.png";

        Storage::disk(EmployeeIdPhoto::PHOTO_DISK)->put($path, $pngBytes, ['visibility' => 'public']);

        return $path;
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
