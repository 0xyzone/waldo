<?php

namespace App\Services\ServerMigration;

use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ServerMigrationStateService
{
    public function maintenanceFilePath(): string
    {
        return storage_path('framework/server-migration-maintenance.json');
    }

    public function rootDir(): string
    {
        return storage_path('app/private/server-migrations');
    }

    public function pairingFilePath(): string
    {
        return $this->rootDir().DIRECTORY_SEPARATOR.'pairing.json';
    }

    public function runsDir(): string
    {
        return $this->rootDir().DIRECTORY_SEPARATOR.'runs';
    }

    public function runFilePath(string $runId): string
    {
        $safeId = preg_replace('/[^A-Za-z0-9_-]/', '', $runId) ?: 'invalid';

        return $this->runsDir().DIRECTORY_SEPARATOR.$safeId.'.json';
    }

    public function stagingDir(string $runId): string
    {
        $safeId = preg_replace('/[^A-Za-z0-9_-]/', '', $runId) ?: 'invalid';

        return $this->rootDir().DIRECTORY_SEPARATOR.'staging_'.$safeId;
    }

    public function rollbackPath(string $runId): string
    {
        $safeId = preg_replace('/[^A-Za-z0-9_-]/', '', $runId) ?: 'invalid';

        return $this->rootDir().DIRECTORY_SEPARATOR.'rollback_'.$safeId.'.zip';
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getMaintenanceState(): ?array
    {
        $path = $this->maintenanceFilePath();
        if (! is_file($path)) {
            return null;
        }

        $raw = @file_get_contents($path);
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || ! ($decoded['active'] ?? false)) {
            return null;
        }

        return $decoded;
    }

    public function isMaintenanceActive(): bool
    {
        return $this->getMaintenanceState() !== null;
    }

    /**
     * @return array{state: array<string, mixed>, plain_bypass_token: ?string}
     */
    public function enableMaintenance(
        string $phase = 'migrating',
        ?string $newAppUrl = null,
        bool $showNewAppLink = false,
        ?string $initiatedBy = null,
        ?string $message = null,
        bool $regenerateBypass = false,
    ): array {
        $existing = $this->getMaintenanceState();
        $plainBypass = null;

        if ($existing && ! $regenerateBypass && filled($existing['bypass_token_hash'] ?? null)) {
            $bypassHash = (string) $existing['bypass_token_hash'];
        } else {
            $plainBypass = Str::random(40);
            $bypassHash = hash('sha256', $plainBypass);
        }

        $state = [
            'active' => true,
            'phase' => $phase,
            'bypass_token_hash' => $bypassHash,
            'new_app_url' => filled($newAppUrl) ? rtrim(trim($newAppUrl), '/') : ($existing['new_app_url'] ?? null),
            'show_new_app_link' => $showNewAppLink,
            'initiated_by' => $initiatedBy ?? ($existing['initiated_by'] ?? 'super_admin'),
            'message' => filled($message) ? trim($message) : ($existing['message'] ?? null),
            'started_at' => $existing['started_at'] ?? now()->toIso8601String(),
            'completed_at' => $phase === 'completed' ? now()->toIso8601String() : ($existing['completed_at'] ?? null),
            'updated_at' => now()->toIso8601String(),
        ];

        $this->writeJsonAtomically($this->maintenanceFilePath(), $state);

        return [
            'state' => $state,
            'plain_bypass_token' => $plainBypass,
        ];
    }

    public function regenerateBypassToken(): string
    {
        $existing = $this->getMaintenanceState();
        $plainBypass = Str::random(40);

        $state = [
            'active' => true,
            'phase' => $existing['phase'] ?? 'migrating',
            'bypass_token_hash' => hash('sha256', $plainBypass),
            'new_app_url' => $existing['new_app_url'] ?? null,
            'show_new_app_link' => (bool) ($existing['show_new_app_link'] ?? false),
            'initiated_by' => $existing['initiated_by'] ?? 'super_admin',
            'message' => $existing['message'] ?? null,
            'started_at' => $existing['started_at'] ?? now()->toIso8601String(),
            'completed_at' => $existing['completed_at'] ?? null,
            'updated_at' => now()->toIso8601String(),
        ];

        $this->writeJsonAtomically($this->maintenanceFilePath(), $state);

        return $plainBypass;
    }

    public function markMaintenanceCompleted(
        ?string $newAppUrl = null,
        ?bool $showNewAppLink = null,
        ?string $message = null,
    ): array {
        $existing = $this->getMaintenanceState() ?? [];

        $res = $this->enableMaintenance(
            phase: 'completed',
            newAppUrl: $newAppUrl ?? ($existing['new_app_url'] ?? null),
            showNewAppLink: $showNewAppLink ?? (bool) ($existing['show_new_app_link'] ?? false),
            initiatedBy: $existing['initiated_by'] ?? null,
            message: $message ?? ($existing['message'] ?? null),
        );

        return $res['state'];
    }

    public function updateMaintenanceSettings(
        ?string $newAppUrl,
        bool $showNewAppLink,
        ?string $message,
    ): void {
        $existing = $this->getMaintenanceState();
        if (! $existing) {
            return;
        }

        $existing['new_app_url'] = filled($newAppUrl) ? rtrim(trim($newAppUrl), '/') : null;
        $existing['show_new_app_link'] = $showNewAppLink;
        $existing['message'] = filled($message) ? trim($message) : null;
        $existing['updated_at'] = now()->toIso8601String();

        $this->writeJsonAtomically($this->maintenanceFilePath(), $existing);
    }

    public function disableMaintenance(): void
    {
        $path = $this->maintenanceFilePath();
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function verifyBypassToken(?string $token): bool
    {
        if (blank($token)) {
            return false;
        }

        $state = $this->getMaintenanceState();
        if (! $state || blank($state['bypass_token_hash'] ?? null)) {
            return false;
        }

        return hash_equals((string) $state['bypass_token_hash'], hash('sha256', (string) $token));
    }

    /**
     * @return array{token: string, expires_at: string, created_at: string, created_by: ?string}
     */
    public function createPairingToken(int $ttlMinutes = 120, ?string $createdBy = null): array
    {
        $ttlMinutes = max(5, min(1440, $ttlMinutes));
        $plain = 'waldo-mig-'.Str::random(40);
        $now = now();
        $expiresAt = $now->copy()->addMinutes($ttlMinutes);

        $payload = [
            'token_hash' => hash('sha256', $plain),
            'token_prefix' => substr($plain, 0, 16).'…',
            'created_at' => $now->toIso8601String(),
            'expires_at' => $expiresAt->toIso8601String(),
            'created_by' => $createdBy,
        ];

        $this->writeJsonAtomically($this->pairingFilePath(), $payload);

        return [
            'token' => $plain,
            'expires_at' => $payload['expires_at'],
            'created_at' => $payload['created_at'],
            'created_by' => $createdBy,
        ];
    }

    /**
     * @return array{token_prefix: string, created_at: string, expires_at: string, created_by: ?string, is_active: bool}|null
     */
    public function getPairingMetadata(): ?array
    {
        $path = $this->pairingFilePath();
        if (! is_file($path)) {
            return null;
        }

        $raw = @file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (! is_array($decoded) || blank($decoded['token_hash'] ?? null)) {
            return null;
        }

        $isActive = false;
        try {
            $isActive = Carbon::parse((string) ($decoded['expires_at'] ?? ''))->isFuture();
        } catch (\Throwable) {
            $isActive = false;
        }

        if (! $isActive) {
            return null;
        }

        return [
            'token_prefix' => (string) ($decoded['token_prefix'] ?? 'waldo-mig-…'),
            'created_at' => (string) ($decoded['created_at'] ?? ''),
            'expires_at' => (string) ($decoded['expires_at'] ?? ''),
            'created_by' => $decoded['created_by'] ?? null,
            'is_active' => true,
        ];
    }

    public function verifyPairingToken(?string $plainToken): bool
    {
        if (blank($plainToken)) {
            return false;
        }

        $path = $this->pairingFilePath();
        if (! is_file($path)) {
            return false;
        }

        $raw = @file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (! is_array($decoded) || blank($decoded['token_hash'] ?? null)) {
            return false;
        }

        try {
            if (! Carbon::parse((string) ($decoded['expires_at'] ?? ''))->isFuture()) {
                return false;
            }
        } catch (\Throwable) {
            return false;
        }

        return hash_equals((string) $decoded['token_hash'], hash('sha256', trim((string) $plainToken)));
    }

    public function revokePairingToken(): void
    {
        $path = $this->pairingFilePath();
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * @param  array<string, mixed>  $initial
     * @return array<string, mixed>
     */
    public function createRun(array $initial): array
    {
        $runId = 'mig_'.now()->format('Ymd_His').'_'.strtolower(Str::random(6));
        $run = array_merge([
            'id' => $runId,
            'status' => 'running',
            'phase' => 'initializing',
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
            'completed_at' => null,
            'error' => null,
            'logs' => [],
        ], $initial, ['id' => $runId]);

        $this->writeJsonAtomically($this->runFilePath($runId), $run);

        return $run;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getRun(string $runId): ?array
    {
        $path = $this->runFilePath($runId);
        if (! is_file($path)) {
            return null;
        }

        $raw = @file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param  array<string, mixed>  $patch
     * @return array<string, mixed>
     */
    public function updateRun(string $runId, array $patch): array
    {
        $existing = $this->getRun($runId) ?? ['id' => $runId, 'logs' => []];
        $merged = array_merge($existing, $patch, [
            'id' => $runId,
            'updated_at' => now()->toIso8601String(),
        ]);

        $this->writeJsonAtomically($this->runFilePath($runId), $merged);

        return $merged;
    }

    public function appendRunLog(string $runId, string $message, string $level = 'info'): void
    {
        $run = $this->getRun($runId);
        if (! $run) {
            return;
        }

        $logs = is_array($run['logs'] ?? null) ? $run['logs'] : [];
        $logs[] = [
            'at' => now()->format('H:i:s'),
            'level' => $level,
            'message' => $message,
        ];

        if (count($logs) > 250) {
            $logs = array_slice($logs, -250);
        }

        $this->updateRun($runId, ['logs' => $logs]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRuns(int $limit = 15): array
    {
        $dir = $this->runsDir();
        if (! is_dir($dir)) {
            return [];
        }

        $files = glob($dir.DIRECTORY_SEPARATOR.'*.json') ?: [];
        usort($files, fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));

        $runs = [];
        foreach (array_slice($files, 0, $limit) as $file) {
            $raw = @file_get_contents($file);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                $decoded['has_rollback'] = is_file($this->rollbackPath((string) ($decoded['id'] ?? '')));
                $runs[] = $decoded;
            }
        }

        return $runs;
    }

    public function cleanupStaging(string $runId): void
    {
        $dir = $this->stagingDir($runId);
        if (is_dir($dir)) {
            File::deleteDirectory($dir);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function writeJsonAtomically(string $path, array $data): void
    {
        $dir = dirname($path);
        if (! is_dir($dir)) {
            File::ensureDirectoryExists($dir);
        }

        $tmp = $path.'.tmp.'.Str::random(8);
        file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        @rename($tmp, $path);
    }
}
