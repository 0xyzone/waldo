<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\ServerMigration\ServerMigrationExportService;
use App\Services\ServerMigration\ServerMigrationImportService;
use App\Services\ServerMigration\ServerMigrationStateService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ServerMigration extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::ArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'System Settings';

    protected static ?string $navigationLabel = 'Server Migration';

    protected static ?string $title = 'Server-to-Server Migration';

    protected static ?string $slug = 'system-settings/server-migration';

    protected static ?int $navigationSort = 95;

    protected string $view = 'filament.pages.server-migration';

    public string $activeTab = 'pull';

    // Source Mode (Old Server) Properties
    public int $pairingTtlMinutes = 120;

    public ?string $generatedPairingToken = null;

    public ?string $generatedPairingExpiresAt = null;

    public ?string $generatedBypassUrl = null;

    public string $maintenanceNewAppUrl = '';

    public bool $maintenanceShowNewAppLink = true;

    public string $maintenanceMessage = '';

    // Target Mode (New Server Pull) Properties
    public string $sourceUrl = '';

    public string $sourceToken = '';

    public string $targetPublicUrl = '';

    public bool $showLinkOnOldApp = true;

    public bool $includeFiles = true;

    public bool $includeSessions = true;

    public bool $verifySsl = true;

    public bool $confirmReplace = false;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $inspectionResult = null;

    public ?string $inspectionError = null;

    public ?string $activeRunId = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public function getMaxContentWidth(): ?string
    {
        return 'full';
    }

    public function mount(ServerMigrationStateService $state): void
    {
        $this->targetPublicUrl = rtrim(url('/'), '/');

        $maintenance = $state->getMaintenanceState();
        if ($maintenance) {
            $this->activeTab = 'source';
            $this->maintenanceNewAppUrl = (string) ($maintenance['new_app_url'] ?? '');
            $this->maintenanceShowNewAppLink = (bool) ($maintenance['show_new_app_link'] ?? false);
            $this->maintenanceMessage = (string) ($maintenance['message'] ?? '');
        } elseif ($state->getPairingMetadata()) {
            $this->activeTab = 'source';
        }

        $runs = $state->listRuns(5);
        foreach ($runs as $run) {
            if (($run['status'] ?? '') === 'running') {
                $this->activeRunId = (string) $run['id'];
                $this->activeTab = 'pull';
                break;
            }
        }
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['pull', 'source'], true) ? $tab : 'pull';
    }

    public function generatePairingToken(ServerMigrationStateService $state): void
    {
        if (! self::canAccess()) {
            abort(403);
        }

        $user = Auth::user();
        $createdBy = $user instanceof User ? $user->name : 'super_admin';

        $created = $state->createPairingToken($this->pairingTtlMinutes, $createdBy);
        $this->generatedPairingToken = $created['token'];
        $this->generatedPairingExpiresAt = $created['expires_at'];

        Notification::make()
            ->title('Migration Pairing Token Generated')
            ->body('Copy this token into the New Server migration screen to inspect and pull data safely.')
            ->success()
            ->send();
    }

    public function revokePairingToken(ServerMigrationStateService $state): void
    {
        if (! self::canAccess()) {
            abort(403);
        }

        $state->revokePairingToken();
        $this->generatedPairingToken = null;
        $this->generatedPairingExpiresAt = null;

        Notification::make()
            ->title('Pairing Token Revoked')
            ->warning()
            ->send();
    }

    public function enableManualMaintenance(ServerMigrationStateService $state): void
    {
        if (! self::canAccess()) {
            abort(403);
        }

        $user = Auth::user();
        $initiatedBy = $user instanceof User ? $user->name : 'super_admin';

        $res = $state->enableMaintenance(
            phase: 'migrating',
            newAppUrl: $this->maintenanceNewAppUrl ?: null,
            showNewAppLink: $this->maintenanceShowNewAppLink,
            initiatedBy: $initiatedBy,
            message: $this->maintenanceMessage ?: null,
            regenerateBypass: true,
        );

        if (filled($res['plain_bypass_token'])) {
            $this->generatedBypassUrl = url('/server-migration/bypass/'.$res['plain_bypass_token']);
        }

        Notification::make()
            ->title('Maintenance Mode Enabled')
            ->body('All non-super_admin users and external routes now see the Migration Maintenance page.')
            ->warning()
            ->send();
    }

    public function saveMaintenanceSettings(ServerMigrationStateService $state): void
    {
        if (! self::canAccess()) {
            abort(403);
        }

        $state->updateMaintenanceSettings(
            newAppUrl: $this->maintenanceNewAppUrl ?: null,
            showNewAppLink: $this->maintenanceShowNewAppLink,
            message: $this->maintenanceMessage ?: null,
        );

        Notification::make()
            ->title('Maintenance Page Updated')
            ->success()
            ->send();
    }

    public function regenerateBypassLink(ServerMigrationStateService $state): void
    {
        if (! self::canAccess()) {
            abort(403);
        }

        if (! $state->isMaintenanceActive()) {
            return;
        }

        $plain = $state->regenerateBypassToken();
        $this->generatedBypassUrl = url('/server-migration/bypass/'.$plain);

        Notification::make()
            ->title('New Emergency Bypass Link Generated')
            ->body('Save this URL safely in case your super_admin session expires while locked.')
            ->success()
            ->send();
    }

    public function disableMaintenanceMode(ServerMigrationStateService $state): void
    {
        if (! self::canAccess()) {
            abort(403);
        }

        $state->disableMaintenance();
        $this->generatedBypassUrl = null;

        Notification::make()
            ->title('Maintenance Mode Disabled')
            ->body('The application is back online for all users.')
            ->success()
            ->send();
    }

    public function inspectSourceServer(ServerMigrationImportService $importer): void
    {
        if (! self::canAccess()) {
            abort(403);
        }

        $this->inspectionResult = null;
        $this->inspectionError = null;
        $this->confirmReplace = false;

        try {
            $this->inspectionResult = $importer->inspectSource(
                sourceUrl: $this->sourceUrl,
                token: $this->sourceToken,
                includeSessions: $this->includeSessions,
                includeFiles: $this->includeFiles,
                verifySsl: $this->verifySsl,
            );

            Notification::make()
                ->title('Pre-Flight Inspection Complete')
                ->body('Review schema & environment parity below before starting the migration pull.')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            $this->inspectionError = $e->getMessage();

            Notification::make()
                ->title('Connection or Pre-Flight Failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function startMigrationPull(ServerMigrationImportService $importer): void
    {
        if (! self::canAccess()) {
            abort(403);
        }

        if (! $this->confirmReplace) {
            Notification::make()
                ->title('Confirmation Required')
                ->body('Please tick the confirmation checkbox before starting data replacement.')
                ->warning()
                ->send();

            return;
        }

        $user = Auth::user();
        $initiatedBy = $user instanceof User ? $user->name : 'super_admin';

        try {
            $run = $importer->startPullRun(
                sourceUrl: $this->sourceUrl,
                token: $this->sourceToken,
                options: [
                    'new_app_url' => $this->targetPublicUrl ?: rtrim(url('/'), '/'),
                    'show_new_app_link' => $this->showLinkOnOldApp,
                    'include_sessions' => $this->includeSessions,
                    'include_files' => $this->includeFiles,
                    'verify_ssl' => $this->verifySsl,
                    'initiated_by' => $initiatedBy,
                ],
            );

            $this->activeRunId = (string) $run['id'];
            $this->inspectionError = null;

            Notification::make()
                ->title('Migration Pull Initiated')
                ->body('Transfer running step-by-step. Keep this tab open until completion.')
                ->info()
                ->send();
        } catch (\Throwable $e) {
            $this->inspectionError = $e->getMessage();

            Notification::make()
                ->title('Could Not Start Migration')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function stepMigration(ServerMigrationImportService $importer): void
    {
        if (! self::canAccess() || blank($this->activeRunId)) {
            return;
        }

        $user = Auth::user();
        $email = $user instanceof User ? $user->email : null;
        $sessionId = session()->isStarted() ? session()->getId() : null;

        $updated = $importer->executeNextStep(
            runId: $this->activeRunId,
            preserveSessionId: $sessionId,
            preserveAdminEmail: $email,
        );

        if (($updated['status'] ?? '') === 'completed') {
            Notification::make()
                ->title('Server Migration Completed')
                ->body('All tables and files migrated cleanly. Pre-migration rollback snapshot remains saved on disk.')
                ->success()
                ->send();
        } elseif (($updated['status'] ?? '') === 'failed') {
            Notification::make()
                ->title('Migration Failed Safely')
                ->body((string) ($updated['error'] ?? 'Unknown error'))
                ->danger()
                ->send();
        }
    }

    public function triggerRollback(string $runId, ServerMigrationImportService $importer): void
    {
        if (! self::canAccess()) {
            abort(403);
        }

        $user = Auth::user();
        $email = $user instanceof User ? $user->email : null;
        $sessionId = session()->isStarted() ? session()->getId() : null;

        try {
            $importer->restoreRollbackSnapshot(
                runId: $runId,
                preserveSessionId: $sessionId,
                preserveAdminEmail: $email,
            );

            Notification::make()
                ->title('Rollback Restored Successfully')
                ->body('Database tables and storage files were reverted to their pre-migration state.')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Rollback Failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getPageState(
        ServerMigrationStateService $state,
        ServerMigrationExportService $exporter,
    ): array {
        $maintenance = $state->getMaintenanceState();
        $pairing = $state->getPairingMetadata();
        $activeRun = filled($this->activeRunId) ? $state->getRun($this->activeRunId) : null;
        $runs = $state->listRuns(10);

        $localTables = $exporter->inspectTables();
        $localFiles = $exporter->inspectFiles();

        return [
            'maintenance' => $maintenance,
            'pairing' => $pairing,
            'activeRun' => $activeRun,
            'runs' => $runs,
            'localStats' => [
                'tables' => count($localTables),
                'rows' => array_sum(array_column($localTables, 'row_count')),
                'db_mb' => round(array_sum(array_column($localTables, 'data_bytes')) / 1048576, 2),
                'files' => count($localFiles),
                'files_mb' => round(array_sum(array_column($localFiles, 'size')) / 1048576, 2),
            ],
        ];
    }
}
