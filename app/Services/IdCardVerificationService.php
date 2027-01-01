<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeIdPhoto;
use App\Models\EmployeeIdVerification;
use App\Models\IdCardPrintReportItem;
use App\Models\IdCardVerificationLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class IdCardVerificationService
{
    /**
     * Extract a raw verification token from either a scanned URL or bare token string.
     */
    public function extractToken(string $rawInput): string
    {
        $trimmed = trim($rawInput);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('#/verify/([A-Za-z0-9_-]{8,128})(?:[/?\#].*)?$#', $trimmed, $matches) === 1) {
            return trim($matches[1]);
        }

        return $trimmed;
    }

    /**
     * Resolve ID card authenticity and printed/overridden details without writing any scan logs
     * (used by the read-only public QR verification page so public views never clutter audit logs).
     *
     * @return array{
     *     result: 'verified'|'caution'|'invalid'|'revoked'|'not_found',
     *     status_label: string,
     *     headline: string,
     *     message: string,
     *     token: string,
     *     token_version: ?int,
     *     employee_code: ?string,
     *     employee_name: ?string,
     *     department: ?string,
     *     designation: ?string,
     *     employee_status: ?string,
     *     photo_url: ?string,
     *     has_photo: bool,
     *     issued_date: ?string,
     *     expiry_date: ?string,
     *     card_status: ?string,
     *     batch_title: ?string,
     *     scanned_at: ?string,
     *     scanner_name: ?string,
     *     log_id: ?int,
     *     verification_id: ?int,
     * }
     */
    public function resolveVerdict(
        string $rawInput,
        string $scanMethod = 'public_qr',
        bool $includeInternalDetails = false,
    ): array {
        $extracted = $this->extractToken($rawInput);
        $verification = null;
        $employee = null;

        if ($extracted !== '') {
            $verification = EmployeeIdVerification::query()
                ->with(['employee.department', 'employee.designation', 'employee.idPhoto'])
                ->where('verify_token', $extracted)
                ->first();

            if (! $verification && $scanMethod === 'manual_code') {
                $lookupCode = strtoupper($extracted);
                $employee = Employee::query()
                    ->with(['department', 'designation', 'idPhoto', 'idVerification'])
                    ->where('employee_code', $lookupCode)
                    ->first();

                if ($employee instanceof Employee) {
                    $verification = $employee->idVerification ?? EmployeeIdVerification::ensureForEmployeeCode($employee->employee_code);
                }
            } elseif ($verification instanceof EmployeeIdVerification) {
                $employee = $verification->employee;
            }
        }

        if (! $employee instanceof Employee) {
            return [
                'result' => 'not_found',
                'status_label' => 'Unrecognized ID',
                'headline' => 'INVALID OR UNRECOGNIZED ID CARD',
                'message' => 'This QR code does not match any registered Waldo staff ID card.',
                'token' => $extracted,
                'token_version' => null,
                'employee_code' => null,
                'employee_name' => null,
                'department' => null,
                'designation' => null,
                'employee_status' => null,
                'photo_url' => null,
                'has_photo' => false,
                'issued_date' => null,
                'expiry_date' => null,
                'card_status' => null,
                'batch_title' => null,
                'scanned_at' => null,
                'scanner_name' => null,
                'log_id' => null,
                'verification_id' => $verification?->id,
            ];
        }

        $latestCardItem = IdCardPrintReportItem::query()
            ->with('report:id,title,issued_date,expiry_date')
            ->where('employee_code', $employee->employee_code)
            ->orderByDesc('issued_date')
            ->orderByDesc('id')
            ->first();

        $snapshot = is_array($verification?->card_snapshot) ? $verification->card_snapshot : null;
        $snapshotAt = ! empty($snapshot['updated_at']) ? $this->parseTimestampSafe($snapshot['updated_at']) : null;
        $latestCardStatus = IdCardPrintReportItem::normalizeStatus($latestCardItem?->status);
        $latestIsBlockedStatus = $latestCardItem instanceof IdCardPrintReportItem
            && in_array($latestCardStatus, [
                IdCardPrintReportItem::STATUS_VOID,
                IdCardPrintReportItem::STATUS_DAMAGED,
                IdCardPrintReportItem::STATUS_ON_HOLD,
            ], true)
            && ($snapshotAt === null || $latestCardItem->updated_at === null || $latestCardItem->updated_at->gte($snapshotAt));

        $useSnapshot = ! $latestIsBlockedStatus
            && $snapshot !== null
            && (! $latestCardItem instanceof IdCardPrintReportItem
                || ($snapshotAt !== null && $latestCardItem->updated_at !== null && $snapshotAt->gte($latestCardItem->updated_at)));

        $issuedDate = $useSnapshot
            ? ($this->parseCarbonSafe($snapshot['issued_date'] ?? null) ?? $latestCardItem?->getEffectiveIssuedDate($latestCardItem->report))
            : $latestCardItem?->getEffectiveIssuedDate($latestCardItem->report);

        $expiryDate = $useSnapshot
            ? ($this->parseCarbonSafe($snapshot['expiry_date'] ?? null) ?? $latestCardItem?->getEffectiveExpiryDate($latestCardItem->report))
            : $latestCardItem?->getEffectiveExpiryDate($latestCardItem->report);

        $empStatus = trim((string) ($employee->employee_status ?? 'Active')) ?: 'Active';
        $isRevoked = $verification instanceof EmployeeIdVerification && (bool) $verification->is_revoked;
        $isExpired = $expiryDate !== null && $expiryDate->copy()->endOfDay()->lt(now());

        if ($isRevoked) {
            $result = 'revoked';
            $statusLabel = $includeInternalDetails ? 'Card Revoked' : $empStatus;
            $headline = $includeInternalDetails ? 'REVOKED ID CARD — DO NOT PERMIT' : 'REVOKED ID CARD — NO LONGER VALID';
            $message = $includeInternalDetails
                ? 'This verification token was explicitly revoked in Waldo Kamkaj.'
                : 'This ID card verification code has been revoked by administration.';
        } elseif (in_array($empStatus, IdCardPrintReportItem::TERMINATED_OR_LEFT_STATUSES, true)) {
            $result = 'invalid';
            $statusLabel = $includeInternalDetails ? "Employment {$empStatus}" : $empStatus;
            $headline = $includeInternalDetails ? 'INACTIVE EMPLOYEE — DO NOT PERMIT' : 'INACTIVE STAFF — NOT VALID';
            $message = $includeInternalDetails
                ? "Employee directory status is '{$empStatus}'."
                : "Employment status is '{$empStatus}'. This ID card is no longer active.";
        } elseif (! $useSnapshot && $latestCardItem && $latestCardStatus === IdCardPrintReportItem::STATUS_VOID) {
            $result = 'invalid';
            $statusLabel = $includeInternalDetails ? 'Card Void / Cancelled' : $empStatus;
            $headline = $includeInternalDetails ? 'VOID / CANCELLED ID CARD — DO NOT PERMIT' : 'CANCELLED ID CARD — NOT VALID';
            $message = $includeInternalDetails
                ? 'This ID card batch record was marked Void / Left Job and cancelled.'
                : 'This printed ID card has been cancelled and is no longer valid.';
        } elseif (! $useSnapshot && $latestCardItem && $latestCardStatus === IdCardPrintReportItem::STATUS_DAMAGED) {
            $result = 'invalid';
            $statusLabel = $includeInternalDetails ? 'Card Damaged' : $empStatus;
            $headline = $includeInternalDetails ? 'DAMAGED BATCH CARD — DO NOT PERMIT' : 'DAMAGED CARD RECORD — NOT VALID';
            $message = $includeInternalDetails
                ? 'This ID card batch record is marked Damaged and queued for replacement.'
                : 'This ID card was reported damaged and is no longer valid.';
        } elseif (! $useSnapshot && $latestCardItem && $latestCardStatus === IdCardPrintReportItem::STATUS_ON_HOLD) {
            $result = 'invalid';
            $statusLabel = $includeInternalDetails ? 'ID Card On Hold' : $empStatus;
            $headline = $includeInternalDetails ? 'CARD ON HOLD — DO NOT PERMIT' : 'CARD ON HOLD — DO NOT ACCEPT';
            $message = $includeInternalDetails
                ? 'This ID card batch record is marked On Hold.'
                : 'This ID card is currently placed on hold by administration.';
        } elseif ($isExpired) {
            $result = 'invalid';
            $statusLabel = $includeInternalDetails ? 'Card Expired' : $empStatus;
            $headline = $includeInternalDetails ? 'EXPIRED ID CARD — CHECK WITH HR / IT' : 'EXPIRED ID CARD';
            $message = ($includeInternalDetails ? 'Latest ID card expired on ' : 'This ID card expired on ').$expiryDate->format('d M Y').'.';
        } elseif (in_array($empStatus, ['Suspended', 'Resigning This Month', 'Resigning this month'], true)) {
            $result = 'caution';
            $statusLabel = $empStatus;
            $headline = 'VERIFY WITH CAUTION';
            $message = $includeInternalDetails
                ? "Employee current status is '{$empStatus}'. Confirm clearance before granting entry."
                : "Current employment status is '{$empStatus}'. Please confirm validity with HR.";
        } elseif (! $useSnapshot && $latestCardItem && $latestCardStatus === IdCardPrintReportItem::STATUS_REPRINT_QUEUED) {
            $result = 'caution';
            $statusLabel = $includeInternalDetails ? 'Reprint Queued (Updated Info)' : $empStatus;
            $headline = $includeInternalDetails
                ? 'ACTIVE STAFF • REPRINT PENDING IN NEXT BATCH'
                : 'VERIFIED • OFFICIAL WALDO STAFF';
            $message = $includeInternalDetails
                ? 'Employee is active; a replacement ID card is queued with updated Directory details.'
                : 'Confirmed active staff member of Waldo Company.';
        } else {
            $result = 'verified';
            $statusLabel = $includeInternalDetails ? 'Verified Active Employee' : $empStatus;
            $headline = $includeInternalDetails
                ? 'VERIFIED • AUTHENTIC EMPLOYEE ID'
                : 'VERIFIED • OFFICIAL WALDO STAFF';
            $message = $includeInternalDetails
                ? 'Active employee confirmed against live directory and security verification token.'
                : 'Confirmed active staff member of Waldo Company.';
        }

        // Photo priority: exported override photo -> live circular ID photo
        $snapshotPhotoUrl = $useSnapshot ? $verification?->snapshotPhotoUrl() : null;
        if ($snapshotPhotoUrl !== null) {
            $hasPhoto = true;
            $photoUrl = $snapshotPhotoUrl;
        } else {
            $photoPath = ltrim((string) ($employee->idPhoto?->photo_path ?? ''), '/');
            $hasPhoto = $photoPath !== '' && Storage::disk(EmployeeIdPhoto::PHOTO_DISK)->exists($photoPath);
            $photoUrl = $hasPhoto ? $employee->idPhoto?->photo_url : null;
        }

        // Identity text priority: explicit card snapshot -> printed batch row -> live Directory
        $liveName = trim((string) ($employee->name ?: $employee->employee_code));
        $liveDept = trim((string) ($employee->department?->name ?? 'Unassigned'));
        $liveDesig = trim((string) ($employee->designation?->name ?? 'Unassigned'));
        $liveCode = strtoupper(trim((string) $employee->employee_code));

        if ($useSnapshot) {
            $empCodeDisplay = strtoupper(trim((string) ($snapshot['employee_code'] ?? ''))) ?: $liveCode;
            $empName = trim((string) ($snapshot['employee_name'] ?? '')) ?: $liveName;
            $deptName = trim((string) ($snapshot['department'] ?? '')) ?: $liveDept;
            $desigName = trim((string) ($snapshot['designation'] ?? '')) ?: $liveDesig;
        } elseif ($latestCardItem instanceof IdCardPrintReportItem) {
            $empCodeDisplay = $liveCode;
            $empName = trim((string) $latestCardItem->employee_name) ?: $liveName;
            $deptName = trim((string) $latestCardItem->department) ?: $liveDept;
            $desigName = trim((string) $latestCardItem->designation) ?: $liveDesig;
        } else {
            $empCodeDisplay = $liveCode;
            $empName = $liveName;
            $deptName = $liveDept;
            $desigName = $liveDesig;
        }

        return [
            'result' => $result,
            'status_label' => $statusLabel,
            'headline' => $headline,
            'message' => $message,
            'token' => $extracted,
            'token_version' => $includeInternalDetails ? $verification?->token_version : null,
            'employee_code' => $empCodeDisplay,
            'employee_name' => $empName,
            'department' => $deptName,
            'designation' => $desigName,
            'employee_status' => $empStatus,
            'photo_url' => $photoUrl,
            'has_photo' => $hasPhoto,
            'issued_date' => $issuedDate?->format('d M Y'),
            'expiry_date' => $expiryDate?->format('d M Y'),
            'card_status' => $includeInternalDetails && $latestCardItem?->status
                ? IdCardPrintReportItem::statusLabel($latestCardItem->status)
                : null,
            'batch_title' => $includeInternalDetails ? $latestCardItem?->report?->title : null,
            'scanned_at' => null,
            'scanner_name' => null,
            'log_id' => null,
            'verification_id' => $verification?->id,
        ];
    }

    /**
     * Verify an employee ID card from the in-app Security Verifier and record an audit log entry.
     *
     * @return array<string, mixed>
     */
    public function verifyAndLog(
        string $rawInput,
        string $scanMethod = 'camera_scanner',
        ?Request $request = null,
    ): array {
        $verdict = $this->resolveVerdict(
            rawInput: $rawInput,
            scanMethod: $scanMethod,
            includeInternalDetails: true,
        );

        $actor = Auth::user();
        $user = $actor instanceof User ? $actor : null;
        $scannerName = $user?->name ?: ($user?->email ?: 'Authenticated User');

        $issuedParsed = $this->parseCarbonSafe($verdict['issued_date']);
        $expiryParsed = $this->parseCarbonSafe($verdict['expiry_date']);

        $log = IdCardVerificationLog::create([
            'employee_code' => $verdict['employee_code'],
            'employee_id_verification_id' => $verdict['verification_id'],
            'scanned_token' => substr($verdict['token'] !== '' ? $verdict['token'] : trim($rawInput), 0, 128),
            'verification_result' => $verdict['result'],
            'status_label' => $verdict['status_label'],
            'employee_name_snapshot' => $verdict['employee_name'],
            'employee_status_snapshot' => $verdict['employee_status'],
            'department_snapshot' => $verdict['department'],
            'designation_snapshot' => $verdict['designation'],
            'card_issued_date' => $issuedParsed?->toDateString(),
            'card_expiry_date' => $expiryParsed?->toDateString(),
            'scan_method' => $scanMethod,
            'scanned_by' => $user?->id,
            'scanner_name' => $scannerName,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'notes' => $verdict['result'] === 'not_found'
                ? 'Token or employee code did not match any active verification record.'
                : null,
        ]);

        $verdict['scanned_at'] = $log->created_at?->timezone(config('app.timezone', 'Asia/Kathmandu'))->format('d M Y, h:i:s A')
            ?? now()->format('d M Y, h:i:s A');
        $verdict['scanner_name'] = $scannerName;
        $verdict['log_id'] = $log->id;

        return $verdict;
    }

    private function parseCarbonSafe(mixed $value): ?Carbon
    {
        return Employee::parseDateValue($value);
    }

    private function parseTimestampSafe(mixed $value): ?Carbon
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return null;
        }

        try {
            return Carbon::parse($raw);
        } catch (\Throwable) {
            return null;
        }
    }
}
