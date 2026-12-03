<?php

namespace App\Console\Commands;

use App\Services\ServerMigration\ServerMigrationImportService;
use App\Services\ServerMigration\ServerMigrationStateService;
use Illuminate\Console\Command;

class ServerMigrationPullCommand extends Command
{
    protected $signature = 'server-migration:pull
        {source_url : Base URL of the Old Server (e.g. https://old.example.com)}
        {token : Pairing token generated on the Old Server}
        {--new-url= : Public URL of this New Server (shown on Old App if enabled)}
        {--hide-link : Do not expose the New Server link on Old App post-migration screen}
        {--no-files : Skip transferring storage files}
        {--no-sessions : Skip transferring active sessions}
        {--insecure : Skip SSL certificate verification for self-signed/LAN HTTPS}
        {--force : Run without interactive confirmation prompt}';

    protected $description = 'Pull all database tables and storage files from an Old App instance into this New Server.';

    public function handle(
        ServerMigrationImportService $importer,
        ServerMigrationStateService $state,
    ): int {
        $sourceUrl = (string) $this->argument('source_url');
        $token = (string) $this->argument('token');
        $includeFiles = ! (bool) $this->option('no-files');
        $includeSessions = ! (bool) $this->option('no-sessions');
        $verifySsl = ! (bool) $this->option('insecure');
        $showLink = ! (bool) $this->option('hide-link');
        $newUrl = filled($this->option('new-url')) ? (string) $this->option('new-url') : rtrim((string) config('app.url'), '/');

        $this->info("Connecting to {$sourceUrl} for pre-flight check...");

        try {
            $inspection = $importer->inspectSource($sourceUrl, $token, $includeSessions, $includeFiles, $verifySsl);
        } catch (\Throwable $e) {
            $this->error('Inspection failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $manifest = $inspection['manifest'];
        $parity = $inspection['parity'];

        $this->line(sprintf(
            'Source App: v%s | Tables: %d | Rows: %d | Files: %d (%.2f MB)',
            (string) ($manifest['app']['version'] ?? '?'),
            (int) ($manifest['totals']['tables'] ?? 0),
            (int) ($manifest['totals']['rows'] ?? 0),
            (int) ($manifest['totals']['files'] ?? 0),
            ((int) ($manifest['totals']['file_bytes'] ?? 0)) / 1048576,
        ));
        $this->line('Schema Exact Match : '.(($parity['schema_exact_match'] ?? false) ? 'YES' : 'COMPATIBLE / CHECK'));
        $this->line('APP_KEY Parity     : '.(($parity['app_key_matches'] ?? false) ? 'MATCHES' : 'DIFFERS (users must log in again unless APP_KEY matches)'));

        if (! ($parity['can_proceed'] ?? false)) {
            $this->error('Schema compatibility check failed on this target server. Ensure codebase and migrations match.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Lock the Old App into Maintenance Mode, create a local rollback snapshot, and replace local DB & files?', false)) {
            $this->warn('Aborted cleanly. No data was modified on either server.');

            return self::SUCCESS;
        }

        $run = $importer->startPullRun($sourceUrl, $token, [
            'new_app_url' => $newUrl,
            'show_new_app_link' => $showLink,
            'include_files' => $includeFiles,
            'include_sessions' => $includeSessions,
            'verify_ssl' => $verifySsl,
            'initiated_by' => 'CLI (server-migration:pull)',
        ]);

        $runId = (string) $run['id'];
        $this->info("Started run {$runId}. Executing chunked transfer...");

        $lastPhase = '';
        while (true) {
            $run = $importer->executeNextStep($runId);
            $phase = (string) ($run['phase'] ?? '');

            if ($phase !== $lastPhase) {
                $this->line(" -> Phase: {$phase}");
                $lastPhase = $phase;
            }

            if (($run['status'] ?? '') === 'completed') {
                $this->newLine();
                $this->info("Migration completed! Migrated {$run['rows_done']} rows and {$run['files_done']} files.");
                $this->line('Rollback snapshot saved at: '.$state->rollbackPath($runId));

                return self::SUCCESS;
            }

            if (($run['status'] ?? '') === 'failed') {
                $this->newLine();
                $this->error('Migration failed: '.(string) ($run['error'] ?? 'Unknown error'));
                $this->line('Rollback snapshot (if created): '.$state->rollbackPath($runId));

                return self::FAILURE;
            }
        }
    }
}
