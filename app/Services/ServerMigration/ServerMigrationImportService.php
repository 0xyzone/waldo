<?php

namespace App\Services\ServerMigration;

use App\Models\User;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;
use ZipArchive;

class ServerMigrationImportService
{
    public function __construct(
        protected ServerMigrationStateService $state,
        protected ServerMigrationExportService $exporter,
    ) {}

    public function normalizeUrl(string $url): string
    {
        $trimmed = rtrim(trim($url), '/');
        if ($trimmed === '' || ! filter_var($trimmed, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Please enter a valid http:// or https:// source application URL.');
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new RuntimeException('Source URL must start with http:// or https://.');
        }

        return $trimmed;
    }

    /**
     * Inspect Old App manifest & compare schema, environment parity, and sizing cleanly without writing anything.
     *
     * @return array<string, mixed>
     */
    public function inspectSource(
        string $sourceUrl,
        string $token,
        bool $includeSessions = true,
        bool $includeFiles = true,
        bool $verifySsl = true,
    ): array {
        $baseUrl = $this->normalizeUrl($sourceUrl);
        $cleanToken = trim($token);
        if ($cleanToken === '') {
            throw new RuntimeException('Please provide the migration pairing token from the old server.');
        }

        $response = $this->sourceGet(
            $baseUrl,
            '/api/server-migration/manifest',
            $cleanToken,
            [
                'include_sessions' => $includeSessions ? '1' : '0',
                'include_files' => $includeFiles ? '1' : '0',
            ],
            30,
            $verifySsl,
        );

        $manifest = $response->json();
        if (! is_array($manifest) || ! isset($manifest['tables'], $manifest['totals'])) {
            throw new RuntimeException('Source server returned an unexpected migration manifest payload.');
        }

        $parityReport = $this->evaluateParity($manifest);

        return [
            'source_url' => $baseUrl,
            'manifest' => $manifest,
            'parity' => $parityReport,
        ];
    }

    /**
     * Compare Old Server manifest against the current target server.
     *
     * @param  array<string, mixed>  $manifest
     * @return array<string, mixed>
     */
    public function evaluateParity(array $manifest): array
    {
        $sourceMigrations = array_map('strval', $manifest['migrations'] ?? []);
        $localMigrations = Schema::hasTable('migrations')
            ? DB::table('migrations')->orderBy('id')->pluck('migration')->map(fn ($v): string => (string) $v)->all()
            : [];

        $missingMigrationsOnTarget = array_values(array_diff($sourceMigrations, $localMigrations));
        $extraMigrationsOnTarget = array_values(array_diff($localMigrations, $sourceMigrations));

        $localTables = collect($this->exporter->inspectTables([]))->keyBy('name');
        $missingTables = [];
        $columnMismatches = [];

        foreach ($manifest['tables'] ?? [] as $srcTable) {
            $name = (string) ($srcTable['name'] ?? '');
            if ($name === '') {
                continue;
            }

            $localMeta = $localTables->get($name);
            if (! $localMeta) {
                $missingTables[] = $name;

                continue;
            }

            $localCols = collect($localMeta['columns'])->pluck('name')->all();
            $srcCols = collect($srcTable['columns'] ?? [])->pluck('name')->all();
            $missingCols = array_values(array_diff($srcCols, $localCols));
            if (! empty($missingCols)) {
                $columnMismatches[$name] = $missingCols;
            }
        }

        $localFingerprint = hash_hmac('sha256', 'waldo-app-key-parity-v1', (string) config('app.key'));
        $srcParity = is_array($manifest['parity'] ?? null) ? $manifest['parity'] : [];
        $appKeyMatches = hash_equals($localFingerprint, (string) ($srcParity['app_key_fingerprint'] ?? ''));

        $storageLinkOk = is_link(public_path('storage')) || is_dir(public_path('storage'));
        $zipOk = class_exists(ZipArchive::class);
        $canProceed = empty($missingTables) && empty($columnMismatches) && $zipOk;

        return [
            'can_proceed' => $canProceed,
            'schema_exact_match' => empty($missingMigrationsOnTarget) && empty($extraMigrationsOnTarget),
            'missing_migrations_on_target' => $missingMigrationsOnTarget,
            'extra_migrations_on_target' => $extraMigrationsOnTarget,
            'missing_tables' => $missingTables,
            'column_mismatches' => $columnMismatches,
            'app_key_matches' => $appKeyMatches,
            'storage_link_ok' => $storageLinkOk,
            'zip_archive_ok' => $zipOk,
            'source_app' => $manifest['app'] ?? [],
            'source_parity' => $srcParity,
            'local_parity' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'has_reverb' => filled(config('reverb.apps.apps.0.key')),
                'has_ntfy' => filled(env('NTFY_TOPIC')),
                'has_vapid' => filled(config('webpush.vapid.public_key')),
                'has_public_storage_link' => $storageLinkOk,
            ],
        ];
    }

    /**
     * Initialize a chunked pull migration run (manifest check + staging queue).
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function startPullRun(
        string $sourceUrl,
        string $token,
        array $options = [],
    ): array {
        $includeSessions = (bool) ($options['include_sessions'] ?? true);
        $includeFiles = (bool) ($options['include_files'] ?? true);
        $verifySsl = (bool) ($options['verify_ssl'] ?? true);

        $inspection = $this->inspectSource($sourceUrl, $token, $includeSessions, $includeFiles, $verifySsl);
        $parity = $inspection['parity'];
        $manifest = $inspection['manifest'];

        if (! ($parity['zip_archive_ok'] ?? false)) {
            throw new RuntimeException('PHP ZipArchive extension is required on the target server to create rollback snapshots.');
        }

        if (! ($parity['can_proceed'] ?? false)) {
            $missing = implode(', ', array_merge(
                $parity['missing_tables'] ?? [],
                array_keys($parity['column_mismatches'] ?? []),
            ));

            throw new RuntimeException("Schema mismatch detected on target server ({$missing}). Deploy the matching codebase and run php artisan migrate before pulling.");
        }

        $run = $this->state->createRun([
            'status' => 'running',
            'phase' => 'lock_and_backup',
            'source_url' => $inspection['source_url'],
            'token' => trim($token),
            'new_app_url' => filled($options['new_app_url'] ?? null) ? rtrim(trim((string) $options['new_app_url']), '/') : rtrim((string) config('app.url'), '/'),
            'show_new_app_link' => (bool) ($options['show_new_app_link'] ?? true),
            'initiated_by' => (string) ($options['initiated_by'] ?? 'super_admin'),
            'include_sessions' => $includeSessions,
            'include_files' => $includeFiles,
            'verify_ssl' => $verifySsl,
            'manifest' => $manifest,
            'parity' => $parity,
            'tables' => array_values($manifest['tables'] ?? []),
            'files' => array_values($manifest['files'] ?? []),
            'table_index' => 0,
            'table_cursor' => null,
            'table_offset' => 0,
            'table_chunk_index' => 0,
            'tables_done' => 0,
            'rows_done' => 0,
            'total_tables' => (int) ($manifest['totals']['tables'] ?? count($manifest['tables'] ?? [])),
            'total_rows' => (int) ($manifest['totals']['rows'] ?? 0),
            'file_index' => 0,
            'file_offset' => 0,
            'files_done' => 0,
            'bytes_done' => 0,
            'total_files' => (int) ($manifest['totals']['files'] ?? count($manifest['files'] ?? [])),
            'total_bytes' => (int) ($manifest['totals']['file_bytes'] ?? 0),
            'session_preserved' => true,
        ]);

        $this->state->appendRunLog($run['id'], "Connected to {$inspection['source_url']}. Pre-flight check passed ({$run['total_tables']} tables, {$run['total_files']} files).");

        return $this->state->getRun($run['id']) ?? $run;
    }

    /**
     * Execute exactly one bounded work unit for the given migration run.
     *
     * @return array<string, mixed>
     */
    public function executeNextStep(string $runId, ?string $preserveSessionId = null, ?string $preserveAdminEmail = null): array
    {
        $run = $this->state->getRun($runId);
        if (! $run) {
            throw new RuntimeException("Migration run [{$runId}] was not found.");
        }

        if (($run['status'] ?? '') !== 'running') {
            return $run;
        }

        try {
            $phase = (string) ($run['phase'] ?? '');

            return match ($phase) {
                'lock_and_backup' => $this->stepLockAndCreateRollback($run),
                'pulling_tables' => $this->stepPullTableChunk($run),
                'pulling_files' => $this->stepPullFileChunk($run),
                'applying' => $this->stepApplyStagedData($run, $preserveSessionId, $preserveAdminEmail),
                default => $run,
            };
        } catch (\Throwable $e) {
            $this->state->appendRunLog($runId, 'Error: '.$e->getMessage(), 'error');

            return $this->state->updateRun($runId, [
                'status' => 'failed',
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Step 1: Put Old App into Maintenance Mode and save a complete local Rollback Zip on New Server.
     *
     * @param  array<string, mixed>  $run
     * @return array<string, mixed>
     */
    protected function stepLockAndCreateRollback(array $run): array
    {
        $runId = (string) $run['id'];
        $sourceUrl = (string) $run['source_url'];
        $token = (string) $run['token'];

        $lockRes = $this->sourcePost(
            $sourceUrl,
            '/api/server-migration/lock',
            $token,
            [
                'new_app_url' => $run['new_app_url'] ?? null,
                'show_new_app_link' => (bool) ($run['show_new_app_link'] ?? false),
                'initiated_by' => $run['initiated_by'] ?? 'super_admin',
            ],
            20,
            (bool) ($run['verify_ssl'] ?? true),
        )->json();

        $this->state->appendRunLog($runId, 'Old application locked into Maintenance Mode for all non-admin users.');

        $rollbackPath = $this->state->rollbackPath($runId);
        $this->createLocalRollbackSnapshot($rollbackPath);
        $this->state->appendRunLog($runId, 'Created pre-migration rollback snapshot on new server: '.basename($rollbackPath));

        $nextPhase = 'applying';
        if (($run['total_tables'] ?? 0) > 0) {
            $nextPhase = 'pulling_tables';
        } elseif (($run['total_files'] ?? 0) > 0) {
            $nextPhase = 'pulling_files';
        }

        return $this->state->updateRun($runId, [
            'phase' => $nextPhase,
            'source_locked' => true,
            'source_bypass_note' => filled($lockRes['bypass_url'] ?? null) ? 'Bypass link issued on old server' : null,
        ]);
    }

    /**
     * Step 2: Pull one compressed chunk (<= 1,000 rows) of the current table into staging.
     *
     * @param  array<string, mixed>  $run
     * @return array<string, mixed>
     */
    protected function stepPullTableChunk(array $run): array
    {
        $runId = (string) $run['id'];
        $tables = $run['tables'] ?? [];
        $idx = (int) ($run['table_index'] ?? 0);

        if ($idx >= count($tables)) {
            $nextPhase = (($run['total_files'] ?? 0) > 0 && ($run['include_files'] ?? true))
                ? 'pulling_files'
                : 'applying';

            return $this->state->updateRun($runId, ['phase' => $nextPhase]);
        }

        $tableMeta = $tables[$idx];
        $tableName = (string) $tableMeta['name'];
        $chunkNo = (int) ($run['table_chunk_index'] ?? 0);

        $chunkRes = $this->sourcePost(
            (string) $run['source_url'],
            '/api/server-migration/table-chunk',
            (string) $run['token'],
            [
                'table' => $tableName,
                'after_pk' => $run['table_cursor'] ?? null,
                'offset' => (int) ($run['table_offset'] ?? 0),
                'limit' => 1000,
                'include_sessions' => (bool) ($run['include_sessions'] ?? true),
            ],
            60,
            (bool) ($run['verify_ssl'] ?? true),
        )->json();

        if (! is_array($chunkRes) || ! isset($chunkRes['payload_gz_b64'], $chunkRes['sha256'])) {
            throw new RuntimeException("Malformed chunk payload received for table [{$tableName}].");
        }

        $gz = base64_decode((string) $chunkRes['payload_gz_b64'], true);
        if ($gz === false || ! hash_equals((string) $chunkRes['sha256'], hash('sha256', $gz))) {
            throw new RuntimeException("Checksum mismatch while staging table [{$tableName}] chunk #{$chunkNo}.");
        }

        $tableDir = $this->state->stagingDir($runId).DIRECTORY_SEPARATOR.'tables'.DIRECTORY_SEPARATOR.$tableName;
        if (! is_dir($tableDir)) {
            File::ensureDirectoryExists($tableDir);
        }

        $chunkPath = $tableDir.DIRECTORY_SEPARATOR.'chunk_'.str_pad((string) $chunkNo, 6, '0', STR_PAD_LEFT).'.json.gz';
        file_put_contents($chunkPath, $gz);

        $rowsPulled = (int) ($run['rows_done'] ?? 0) + (int) ($chunkRes['count'] ?? 0);
        $hasMore = (bool) ($chunkRes['has_more'] ?? false);

        if ($hasMore) {
            return $this->state->updateRun($runId, [
                'table_cursor' => $chunkRes['next_cursor'] ?? null,
                'table_offset' => (int) ($chunkRes['next_offset'] ?? 0),
                'table_chunk_index' => $chunkNo + 1,
                'rows_done' => $rowsPulled,
            ]);
        }

        $nextIdx = $idx + 1;
        $tablesDone = (int) ($run['tables_done'] ?? 0) + 1;

        if ($nextIdx % 10 === 0 || $nextIdx >= count($tables)) {
            $this->state->appendRunLog($runId, "Staged tables ({$tablesDone}/{$run['total_tables']}) — {$rowsPulled} rows verified.");
        }

        $nextPhase = 'pulling_tables';
        if ($nextIdx >= count($tables)) {
            $nextPhase = (($run['total_files'] ?? 0) > 0 && ($run['include_files'] ?? true))
                ? 'pulling_files'
                : 'applying';
        }

        return $this->state->updateRun($runId, [
            'phase' => $nextPhase,
            'table_index' => $nextIdx,
            'table_cursor' => null,
            'table_offset' => 0,
            'table_chunk_index' => 0,
            'tables_done' => $tablesDone,
            'rows_done' => $rowsPulled,
        ]);
    }

    /**
     * Step 3: Pull one chunk (<= 1.5 MB) of the current storage file into staging with full SHA-256 verification.
     *
     * @param  array<string, mixed>  $run
     * @return array<string, mixed>
     */
    protected function stepPullFileChunk(array $run): array
    {
        $runId = (string) $run['id'];
        $files = $run['files'] ?? [];
        $idx = (int) ($run['file_index'] ?? 0);

        if ($idx >= count($files)) {
            return $this->state->updateRun($runId, ['phase' => 'applying']);
        }

        $fileMeta = $files[$idx];
        $scope = (string) $fileMeta['scope'];
        $relPath = (string) $fileMeta['path'];
        $offset = (int) ($run['file_offset'] ?? 0);

        $chunkRes = $this->sourceGet(
            (string) $run['source_url'],
            '/api/server-migration/file',
            (string) $run['token'],
            [
                'scope' => $scope,
                'path' => $relPath,
                'offset' => $offset,
                'length' => 1572864,
            ],
            60,
            (bool) ($run['verify_ssl'] ?? true),
        )->json();

        if (! is_array($chunkRes) || ! isset($chunkRes['content_gz_b64'], $chunkRes['chunk_sha256'], $chunkRes['full_sha256'])) {
            throw new RuntimeException("Malformed file chunk payload for [{$scope}:{$relPath}].");
        }

        $gz = base64_decode((string) $chunkRes['content_gz_b64'], true);
        $rawBytes = $gz !== false ? @gzdecode($gz) : false;
        if (! is_string($rawBytes) || ! hash_equals((string) $chunkRes['chunk_sha256'], hash('sha256', $rawBytes))) {
            throw new RuntimeException("File chunk checksum failed for [{$scope}:{$relPath}].");
        }

        $safeRel = $this->exporter->sanitizeRelativePath($relPath);
        $destFile = $this->state->stagingDir($runId)
            .DIRECTORY_SEPARATOR.'files'
            .DIRECTORY_SEPARATOR.$scope
            .DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $safeRel);

        if (! is_dir(dirname($destFile))) {
            File::ensureDirectoryExists(dirname($destFile));
        }

        $partFile = $destFile.'.part';
        if ($offset === 0) {
            file_put_contents($partFile, $rawBytes);
        } else {
            file_put_contents($partFile, $rawBytes, FILE_APPEND);
        }

        $bytesDone = (int) ($run['bytes_done'] ?? 0) + (int) ($chunkRes['bytes_read'] ?? strlen($rawBytes));
        $eof = (bool) ($chunkRes['eof'] ?? false);

        if (! $eof) {
            return $this->state->updateRun($runId, [
                'file_offset' => $offset + (int) ($chunkRes['bytes_read'] ?? strlen($rawBytes)),
                'bytes_done' => $bytesDone,
            ]);
        }

        $actualFullHash = (string) hash_file('sha256', $partFile);
        $expectedHash = (string) ($fileMeta['sha256'] ?? $chunkRes['full_sha256']);
        if (! hash_equals($expectedHash, $actualFullHash)) {
            @unlink($partFile);
            throw new RuntimeException("Final SHA-256 verification failed for [{$scope}:{$safeRel}].");
        }

        @rename($partFile, $destFile);

        $nextIdx = $idx + 1;
        $filesDone = (int) ($run['files_done'] ?? 0) + 1;
        $nextPhase = $nextIdx >= count($files) ? 'applying' : 'pulling_files';

        if ($nextIdx % 10 === 0 || $nextIdx >= count($files)) {
            $this->state->appendRunLog($runId, "Verified & staged files ({$filesDone}/{$run['total_files']}).");
        }

        return $this->state->updateRun($runId, [
            'phase' => $nextPhase,
            'file_index' => $nextIdx,
            'file_offset' => 0,
            'files_done' => $filesDone,
            'bytes_done' => $bytesDone,
        ]);
    }

    /**
     * Step 4: Atomically apply verified staging tables & files onto New Server and notify Old Server.
     *
     * @param  array<string, mixed>  $run
     * @return array<string, mixed>
     */
    protected function stepApplyStagedData(array $run, ?string $preserveSessionId = null, ?string $preserveAdminEmail = null): array
    {
        $runId = (string) $run['id'];
        $stagingDir = $this->state->stagingDir($runId);
        $tables = $run['tables'] ?? [];

        $sessionState = $this->applyTablesAndFilesFromStaging(
            stagingDir: $stagingDir,
            tablesMeta: $tables,
            includeFiles: (bool) ($run['include_files'] ?? true),
            preserveSessionId: $preserveSessionId,
            preserveAdminEmail: $preserveAdminEmail,
        );

        $this->state->appendRunLog($runId, 'Database tables and storage files applied to target server cleanly.');

        // Notify Old Server to switch maintenance screen to "completed" (remains locked per user requirement).
        try {
            $this->sourcePost(
                (string) $run['source_url'],
                '/api/server-migration/complete',
                (string) $run['token'],
                [
                    'new_app_url' => $run['new_app_url'] ?? null,
                    'show_new_app_link' => (bool) ($run['show_new_app_link'] ?? false),
                    'rows_migrated' => (int) ($run['rows_done'] ?? 0),
                    'files_migrated' => (int) ($run['files_done'] ?? 0),
                ],
                15,
                (bool) ($run['verify_ssl'] ?? true),
            );
            $this->state->appendRunLog($runId, 'Old application notified (remains in post-migration Maintenance Mode until manually unlocked).');
        } catch (\Throwable $e) {
            $this->state->appendRunLog($runId, 'Target restore succeeded, but could not mark old server completed endpoint: '.$e->getMessage(), 'warning');
        }

        $this->state->cleanupStaging($runId);

        // Strip secret token from completed run JSON history cleanly.
        return $this->state->updateRun($runId, [
            'status' => 'completed',
            'phase' => 'completed',
            'token' => null,
            'completed_at' => now()->toIso8601String(),
            'session_preserved' => $sessionState['session_preserved'],
            'relogin_required' => $sessionState['relogin_required'],
        ]);
    }

    /**
     * Restore New Server completely back to its pre-migration rollback snapshot archive.
     *
     * @return array<string, mixed>
     */
    public function restoreRollbackSnapshot(string $runId, ?string $preserveSessionId = null, ?string $preserveAdminEmail = null): array
    {
        $zipPath = $this->state->rollbackPath($runId);
        if (! is_file($zipPath)) {
            throw new RuntimeException("Rollback snapshot not found for run [{$runId}].");
        }

        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZipArchive extension is required to restore rollback snapshots.');
        }

        $tmpDir = $this->state->rootDir().DIRECTORY_SEPARATOR.'restore_tmp_'.$runId.'_'.Str::random(6);
        File::ensureDirectoryExists($tmpDir);

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            File::deleteDirectory($tmpDir);
            throw new RuntimeException("Unable to open rollback archive [{$zipPath}].");
        }

        try {
            $zip->extractTo($tmpDir);
        } finally {
            $zip->close();
        }

        $metaFile = $tmpDir.DIRECTORY_SEPARATOR.'rollback_manifest.json';
        if (! is_file($metaFile)) {
            File::deleteDirectory($tmpDir);
            throw new RuntimeException('Rollback archive is missing rollback_manifest.json.');
        }

        try {
            $meta = json_decode((string) file_get_contents($metaFile), true, 512, JSON_THROW_ON_ERROR);
            $tablesMeta = is_array($meta['tables'] ?? null) ? $meta['tables'] : [];

            $sessionState = $this->applyTablesAndFilesFromStaging(
                stagingDir: $tmpDir,
                tablesMeta: $tablesMeta,
                includeFiles: true,
                preserveSessionId: $preserveSessionId,
                preserveAdminEmail: $preserveAdminEmail,
            );

            $this->state->appendRunLog($runId, 'Pre-migration rollback snapshot restored successfully.', 'warning');
            $this->state->updateRun($runId, [
                'status' => 'rolled_back',
                'phase' => 'rolled_back',
                'rolled_back_at' => now()->toIso8601String(),
            ]);

            return [
                'ok' => true,
                'session_preserved' => $sessionState['session_preserved'],
                'relogin_required' => $sessionState['relogin_required'],
            ];
        } finally {
            File::deleteDirectory($tmpDir);
        }
    }

    /**
     * Save all current target DB tables and storage files into a portable rollback zip.
     */
    public function createLocalRollbackSnapshot(string $zipPath): void
    {
        $dir = dirname($zipPath);
        if (! is_dir($dir)) {
            File::ensureDirectoryExists($dir);
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Could not create rollback archive at [{$zipPath}].");
        }

        try {
            $tables = $this->exporter->inspectTables(ServerMigrationExportService::ALWAYS_SKIP_TABLES, includeSessions: true);
            $manifest = [
                'created_at' => now()->toIso8601String(),
                'tables' => $tables,
            ];
            $zip->addFromString('rollback_manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

            foreach ($tables as $tMeta) {
                $tName = (string) $tMeta['name'];
                $cursor = null;
                $offset = 0;
                $chunkIdx = 0;

                do {
                    $chunk = $this->exporter->exportTableChunk(
                        table: $tName,
                        afterPk: $cursor,
                        offset: $offset,
                        limit: 1000,
                        includeSessions: true,
                    );

                    $gz = base64_decode((string) $chunk['payload_gz_b64']);
                    if ($gz !== false) {
                        $entryName = 'tables/'.$tName.'/chunk_'.str_pad((string) $chunkIdx, 6, '0', STR_PAD_LEFT).'.json.gz';
                        $zip->addFromString($entryName, $gz);
                    }

                    $cursor = $chunk['next_cursor'];
                    $offset = (int) $chunk['next_offset'];
                    $chunkIdx++;
                } while ($chunk['has_more']);
            }

            foreach ($this->exporter->inspectFiles() as $fMeta) {
                $root = $this->exporter->resolveScopeRoot((string) $fMeta['scope']);
                $full = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, (string) $fMeta['path']);
                if (is_file($full)) {
                    $zip->addFile($full, 'files/'.$fMeta['scope'].'/'.$fMeta['path']);
                }
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  list<array<string, mixed>>  $tablesMeta
     * @return array{session_preserved: bool, relogin_required: bool}
     */
    protected function applyTablesAndFilesFromStaging(
        string $stagingDir,
        array $tablesMeta,
        bool $includeFiles,
        ?string $preserveSessionId = null,
        ?string $preserveAdminEmail = null,
    ): array {
        $preservedSessionRow = null;
        if (filled($preserveSessionId) && Schema::hasTable('sessions')) {
            $row = DB::table('sessions')->where('id', $preserveSessionId)->first();
            if ($row) {
                $preservedSessionRow = (array) $row;
            }
        }

        $localTables = collect($this->exporter->inspectTables([]))->keyBy('name');

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement("SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO'");

        try {
            foreach ($tablesMeta as $srcTable) {
                $tableName = (string) ($srcTable['name'] ?? '');
                if ($tableName === '' || in_array($tableName, ServerMigrationExportService::ALWAYS_SKIP_TABLES, true)) {
                    continue;
                }

                $localMeta = $localTables->get($tableName);
                if (! $localMeta) {
                    continue;
                }

                $validCols = array_flip(collect($localMeta['columns'])->pluck('name')->all());

                DB::table($tableName)->truncate();

                $tableStagingDir = $stagingDir.DIRECTORY_SEPARATOR.'tables'.DIRECTORY_SEPARATOR.$tableName;
                if (is_dir($tableStagingDir)) {
                    $chunkFiles = glob($tableStagingDir.DIRECTORY_SEPARATOR.'chunk_*.json.gz') ?: [];
                    sort($chunkFiles);

                    foreach ($chunkFiles as $chunkFile) {
                        $gz = file_get_contents($chunkFile);
                        $json = $gz !== false ? @gzdecode($gz) : false;
                        if (! is_string($json)) {
                            throw new RuntimeException("Corrupt staged chunk [{$chunkFile}] for table [{$tableName}].");
                        }

                        $rows = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
                        if (! is_array($rows) || empty($rows)) {
                            continue;
                        }

                        foreach (array_chunk($rows, 250) as $batch) {
                            $insertBatch = [];
                            foreach ($batch as $row) {
                                if (! is_array($row)) {
                                    continue;
                                }
                                $filtered = [];
                                foreach ($row as $col => $val) {
                                    if (! isset($validCols[$col])) {
                                        continue;
                                    }
                                    if (is_array($val) && array_key_exists('__b64', $val)) {
                                        $decoded = base64_decode((string) $val['__b64'], true);
                                        $filtered[$col] = $decoded === false ? null : $decoded;
                                    } else {
                                        $filtered[$col] = $val;
                                    }
                                }
                                if (! empty($filtered)) {
                                    $insertBatch[] = $filtered;
                                }
                            }

                            if (! empty($insertBatch)) {
                                DB::table($tableName)->insert($insertBatch);
                            }
                        }
                    }
                }

                $autoInc = $srcTable['auto_increment'] ?? null;
                if ($autoInc !== null && (int) $autoInc > 0) {
                    DB::statement("ALTER TABLE `{$tableName}` AUTO_INCREMENT = ".(int) $autoInc);
                }
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        if ($includeFiles) {
            $this->replaceStorageFilesFromStaging($stagingDir);
        }

        // Preserve current browser session only if the same user or matching email super_admin exists in migrated users.
        $sessionPreserved = false;
        $reloginRequired = false;

        if ($preservedSessionRow !== null && Schema::hasTable('sessions')) {
            $matchedUser = null;
            if (filled($preserveAdminEmail)) {
                $matchedUser = User::query()->where('email', $preserveAdminEmail)->first();
            }

            if ($matchedUser && $matchedUser->isSuperAdmin()) {
                $preservedSessionRow['user_id'] = $matchedUser->id;
                DB::table('sessions')->updateOrInsert(
                    ['id' => $preservedSessionRow['id']],
                    $preservedSessionRow
                );
                if (Auth::hasUser()) {
                    Auth::login($matchedUser);
                }
                $sessionPreserved = true;
            } else {
                // Prevent mapping the old temporary user_id onto an unrelated imported user record.
                DB::table('sessions')->where('id', $preservedSessionRow['id'])->delete();
                $reloginRequired = true;
            }
        }

        try {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (\Throwable) {
            // Non-fatal if cache store differs during CLI execution.
        }

        try {
            Artisan::call('cache:clear');
        } catch (\Throwable) {
            // Non-fatal.
        }

        return [
            'session_preserved' => $sessionPreserved,
            'relogin_required' => $reloginRequired,
        ];
    }

    protected function replaceStorageFilesFromStaging(string $stagingDir): void
    {
        $filesRoot = $stagingDir.DIRECTORY_SEPARATOR.'files';
        $existingByScope = collect($this->exporter->inspectFiles())->groupBy('scope');

        foreach (['public', 'private', 'google'] as $scope) {
            $targetRoot = $this->exporter->resolveScopeRoot($scope);
            $stagedScopeRoot = $filesRoot.DIRECTORY_SEPARATOR.$scope;

            // Clean old files in target scope safely (retaining protected files & directories).
            if (is_dir($targetRoot)) {
                foreach ($existingByScope->get($scope, collect()) as $item) {
                    $oldPath = $targetRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $item['path']);
                    if (is_file($oldPath)) {
                        @unlink($oldPath);
                    }
                }
            }

            if (! is_dir($stagedScopeRoot)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($stagedScopeRoot, RecursiveDirectoryIterator::SKIP_DOTS)
            );
            $prefix = rtrim(str_replace('\\', '/', $stagedScopeRoot), '/').'/';

            foreach ($iterator as $fileInfo) {
                if (! $fileInfo->isFile()) {
                    continue;
                }
                $full = str_replace('\\', '/', $fileInfo->getPathname());
                if (! str_starts_with($full, $prefix)) {
                    continue;
                }
                $rel = substr($full, strlen($prefix));
                if ($this->exporter->shouldSkipRelativePath($scope, $rel)) {
                    continue;
                }

                $dest = $targetRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
                if (! is_dir(dirname($dest))) {
                    File::ensureDirectoryExists(dirname($dest));
                }
                if (! @copy($fileInfo->getPathname(), $dest)) {
                    throw new RuntimeException("Failed copying staged file [{$scope}:{$rel}] into storage.");
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $query
     */
    protected function sourceGet(string $baseUrl, string $path, string $token, array $query = [], int $timeoutSeconds = 30, bool $verifySsl = true): Response
    {
        $client = Http::acceptJson()
            ->withToken($token)
            ->timeout($timeoutSeconds)
            ->connectTimeout(10);

        if (! $verifySsl) {
            $client = $client->withoutVerifying();
        }

        $response = $client->get($baseUrl.$path, $query);

        if ($response->failed()) {
            $msg = (string) ($response->json('message') ?? $response->body());
            throw new RuntimeException("Old server responded ({$response->status()}): ".Str::limit(trim($msg), 220));
        }

        return $response;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function sourcePost(string $baseUrl, string $path, string $token, array $payload = [], int $timeoutSeconds = 30, bool $verifySsl = true): Response
    {
        $client = Http::acceptJson()
            ->withToken($token)
            ->timeout($timeoutSeconds)
            ->connectTimeout(10);

        if (! $verifySsl) {
            $client = $client->withoutVerifying();
        }

        $response = $client->post($baseUrl.$path, $payload);

        if ($response->failed()) {
            $msg = (string) ($response->json('message') ?? $response->body());
            throw new RuntimeException("Old server responded ({$response->status()}): ".Str::limit(trim($msg), 220));
        }

        return $response;
    }
}
