<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeIdPhoto;
use App\Models\EmployeeIdVerification;
use App\Models\IdCardPrintReportItem;
use App\Models\IdCardVerificationLog;
use App\Models\User;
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
     * Verify an employee ID card by scanned QR token (or manual employee code) and record an audit log entry.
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
     *     scanned_at: string,
     *     scanner_name: string,
     *     log_id: int,
     * }
     */
    public function verifyAndLog(
        string $rawInput,
        string $scanMethod = 'qr_link',
        ?Request $request = null,
    ): array {
        $extracted = $this->extractToken($rawInput);
        $actor = Auth::user();
        $user = $actor instanceof User ? $actor : null;
        $scannerName = $user?->name ?: ($user?->email ?: 'Authenticated User');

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
            $log = IdCardVerificationLog::create([
                'employee_code' => null,
                'employee_id_verification_id' => $verification?->id,
                'scanned_token' => substr($extracted !== '' ? $extracted : $rawInput, 0, 128),
                'verification_result' => 'not_found',
                'status_label' => 'Unrecognized QR / ID',
                'scan_method' => $scanMethod,
                'scanned_by' => $user?->id,
                'scanner_name' => $scannerName,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'notes' => 'Token or employee code did not match any active verification record.',
            ]);

            return [
                'result' => 'not_found',
                'status_label' => 'Unrecognized QR / ID',
                'headline' => 'INVALID OR FORGED ID CARD',
                'message' => 'This QR code does not match any active verification token in Waldo Kamkaj (it may have been regenerated, forged, or mistyped).',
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
                'scanned_at' => $log->created_at?->timezone(config('app.timezone', 'Asia/Kathmandu'))->format('d M Y, h:i:s A') ?? now()->format('d M Y, h:i:s A'),
                'scanner_name' => $scannerName,
                'log_id' => $log->id,
            ];
        }

        $latestCardItem = IdCardPrintReportItem::query()
            ->with('report:id,title,issued_date,expiry_date')
            ->where('employee_code', $employee->employee_code)
            ->orderByDesc('issued_date')
            ->orderByDesc('id')
            ->first();

        $issuedDate = $latestCardItem?->getEffectiveIssuedDate($latestCardItem->report);
        $expiryDate = $latestCardItem?->getEffectiveExpiryDate($latestCardItem->report);
        $latestCardStatus = IdCardPrintReportItem::normalizeStatus($latestCardItem?->status);
        $cardStatus = $latestCardItem?->status ? IdCardPrintReportItem::statusLabel($latestCardItem->status) : null;
        $batchTitle = $latestCardItem?->report?->title;

        $empStatus = trim((string) ($employee->employee_status ?? 'Active'));
        $isRevoked = $verification instanceof EmployeeIdVerification && (bool) $verification->is_revoked;
        $isExpired = $expiryDate !== null && $expiryDate->copy()->endOfDay()->lt(now());

        if ($isRevoked) {
            $result = 'revoked';
            $statusLabel = 'Card Revoked';
            $headline = 'REVOKED ID CARD — DO NOT PERMIT';
            $message = 'This verification token was explicitly revoked in Waldo Kamkaj.';
        } elseif (in_array($empStatus, ['Resigned', 'Terminated', 'Inactive'], true)) {
            $result = 'invalid';
            $statusLabel = "Employment {$empStatus}";
            $headline = 'INACTIVE EMPLOYEE — DO NOT PERMIT';
            $message = "Employee directory status is '{$empStatus}'.";
        } elseif ($latestCardItem && $latestCardStatus === IdCardPrintReportItem::STATUS_VOID) {
            $result = 'invalid';
            $statusLabel = 'Card Void / Cancelled';
            $headline = 'VOID / CANCELLED ID CARD — DO NOT PERMIT';
            $message = 'This ID card batch record was marked Void / Left Job and cancelled.';
        } elseif ($latestCardItem && $latestCardStatus === IdCardPrintReportItem::STATUS_DAMAGED) {
            $result = 'invalid';
            $statusLabel = 'Card Damaged';
            $headline = 'DAMAGED BATCH CARD — DO NOT PERMIT';
            $message = 'This ID card batch record is marked Damaged and queued for replacement.';
        } elseif ($latestCardItem && $latestCardStatus === IdCardPrintReportItem::STATUS_ON_HOLD) {
            $result = 'invalid';
            $statusLabel = 'ID Card On Hold';
            $headline = 'CARD ON HOLD — DO NOT PERMIT';
            $message = 'This ID card batch record is marked On Hold.';
        } elseif ($isExpired) {
            $result = 'invalid';
            $statusLabel = 'Card Expired';
            $headline = 'EXPIRED ID CARD — CHECK WITH HR / IT';
            $message = 'Latest ID card expired on '.$expiryDate->format('d M Y').'.';
        } elseif (in_array($empStatus, ['Suspended', 'Resigning This Month', 'Resigning this month'], true)) {
            $result = 'caution';
            $statusLabel = $empStatus;
            $headline = 'VERIFY WITH CAUTION';
            $message = "Employee current status is '{$empStatus}'. Confirm clearance before granting entry.";
        } elseif ($latestCardItem && $latestCardStatus === IdCardPrintReportItem::STATUS_REPRINT_QUEUED) {
            $result = 'caution';
            $statusLabel = 'Reprint Queued (Updated Info)';
            $headline = 'ACTIVE STAFF • REPRINT PENDING IN NEXT BATCH';
            $message = 'Employee is active; a replacement ID card is queued with updated Directory details.';
        } else {
            $result = 'verified';
            $statusLabel = 'Verified Active Employee';
            $headline = 'VERIFIED • AUTHENTIC EMPLOYEE ID';
            $message = 'Active employee confirmed against live directory and security verification token.';
        }

        $photoPath = ltrim((string) ($employee->idPhoto?->photo_path ?? ''), '/');
        $hasPhoto = $photoPath !== '' && Storage::disk(EmployeeIdPhoto::PHOTO_DISK)->exists($photoPath);
        $photoUrl = $hasPhoto ? $employee->idPhoto?->photo_url : null;

        $deptName = trim((string) ($employee->department?->name ?? 'Unassigned'));
        $desigName = trim((string) ($employee->designation?->name ?? 'Unassigned'));
        $empName = trim((string) ($employee->name ?: $employee->employee_code));

        $log = IdCardVerificationLog::create([
            'employee_code' => $employee->employee_code,
            'employee_id_verification_id' => $verification?->id,
            'scanned_token' => substr($extracted, 0, 128),
            'verification_result' => $result,
            'status_label' => $statusLabel,
            'employee_name_snapshot' => $empName,
            'employee_status_snapshot' => $empStatus,
            'department_snapshot' => $deptName,
            'designation_snapshot' => $desigName,
            'card_issued_date' => $issuedDate?->toDateString(),
            'card_expiry_date' => $expiryDate?->toDateString(),
            'scan_method' => $scanMethod,
            'scanned_by' => $user?->id,
            'scanner_name' => $scannerName,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);

        return [
            'result' => $result,
            'status_label' => $statusLabel,
            'headline' => $headline,
            'message' => $message,
            'token' => $extracted,
            'token_version' => $verification?->token_version,
            'employee_code' => strtoupper(trim((string) $employee->employee_code)),
            'employee_name' => $empName,
            'department' => $deptName,
            'designation' => $desigName,
            'employee_status' => $empStatus,
            'photo_url' => $photoUrl,
            'has_photo' => $hasPhoto,
            'issued_date' => $issuedDate?->format('d M Y'),
            'expiry_date' => $expiryDate?->format('d M Y'),
            'card_status' => $cardStatus,
            'batch_title' => $batchTitle,
            'scanned_at' => $log->created_at?->timezone(config('app.timezone', 'Asia/Kathmandu'))->format('d M Y, h:i:s A') ?? now()->format('d M Y, h:i:s A'),
            'scanner_name' => $scannerName,
            'log_id' => $log->id,
        ];
    }
}
