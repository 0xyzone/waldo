<?php

namespace App\Filament\Pages;

use Agroezinger\FilamentShieldEnhanced\Traits\HasPageShield;
use App\Filament\Resources\IdCardVerificationLogs\IdCardVerificationLogResource;
use App\Models\EmployeeIdVerification;
use App\Models\IdCardVerificationLog;
use App\Services\IdCardVerificationService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class VerifyIdCard extends Page
{
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::QrCode;

    protected static string|UnitEnum|null $navigationGroup = 'IT';

    protected static ?string $navigationLabel = 'Verify ID Card';

    protected static ?string $title = 'Security ID Card Verifier';

    protected static ?string $slug = 'verify-id-card';

    protected static ?int $navigationSort = 9;

    protected string $view = 'filament.pages.verify-id-card';

    public string $manualInput = '';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $lastVerdict = null;

    /**
     * @return array<string, string>
     */
    public static function getShieldPagePermissions(): array
    {
        return [
            'view' => 'View Security ID Card Verifier',
            'scan' => 'Scan & Verify Employee ID Cards',
            'view_logs' => 'View Recent Verification Logs',
            'regenerate_token' => 'Revoke & Regenerate QR Tokens',
        ];
    }

    public static function canRegenerateTokens(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasRole')
            && $user->hasRole(config('filament-shield.super_admin.name', 'super_admin'))
        ) {
            return true;
        }

        return $user->can(static::resolvePermissionKeyForAction('regenerate_token'));
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function mount(): void
    {
        $token = trim((string) request()->query('token', ''));
        if ($token !== '' && $this->canShield('scan')) {
            $this->lastVerdict = app(IdCardVerificationService::class)->verifyAndLog(
                rawInput: $token,
                scanMethod: 'qr_link',
                request: request(),
            );
        }
    }

    public function verifyScannedValue(string $rawInput, string $scanMethod = 'camera_scanner'): void
    {
        if (! $this->canShield('scan')) {
            Notification::make()
                ->title('Permission Denied')
                ->body('You do not have permission to scan or verify ID cards.')
                ->danger()
                ->send();

            return;
        }

        $trimmed = trim($rawInput);
        if ($trimmed === '') {
            Notification::make()
                ->title('Empty Input')
                ->body('Enter an employee code or scan a valid QR token first.')
                ->warning()
                ->send();

            return;
        }

        $verdict = app(IdCardVerificationService::class)->verifyAndLog(
            rawInput: $trimmed,
            scanMethod: in_array($scanMethod, ['camera_scanner', 'manual_code', 'qr_link'], true) ? $scanMethod : 'camera_scanner',
            request: request(),
        );

        $this->lastVerdict = $verdict;
        $this->manualInput = '';

        $this->dispatch('id-card-verified', result: $verdict['result']);
    }

    public function verifyManualSubmit(): void
    {
        $raw = trim($this->manualInput);
        $method = str_contains($raw, '/verify/') || strlen($raw) >= 24 ? 'qr_link' : 'manual_code';
        $this->verifyScannedValue($raw, $method);
    }

    public function regenerateCurrentEmployeeToken(): void
    {
        if (! $this->canShield('regenerate_token')) {
            Notification::make()
                ->title('Permission Denied')
                ->body('Only authorized staff can revoke or regenerate employee QR verification tokens.')
                ->danger()
                ->send();

            return;
        }

        $code = $this->lastVerdict['employee_code'] ?? null;
        if (! $code) {
            return;
        }

        $verification = EmployeeIdVerification::ensureForEmployeeCode((string) $code)->rotateToken();

        Notification::make()
            ->title('QR Token Regenerated')
            ->body("Previous physical card QR codes for {$code} are now invalidated (Token v{$verification->token_version}).")
            ->success()
            ->send();
    }

    /**
     * @return Collection<int, IdCardVerificationLog>
     */
    public function getRecentLogsProperty(): Collection
    {
        if (! $this->canShield('view_logs')) {
            return collect();
        }

        return IdCardVerificationLog::query()
            ->orderByDesc('id')
            ->limit(15)
            ->get();
    }

    public function getAllLogsUrlProperty(): ?string
    {
        if (! IdCardVerificationLogResource::canAccess()) {
            return null;
        }

        return IdCardVerificationLogResource::getUrl('index');
    }
}
