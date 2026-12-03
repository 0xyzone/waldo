<?php

namespace App\Console\Commands;

use App\Services\ServerMigration\ServerMigrationImportService;
use App\Services\ServerMigration\ServerMigrationStateService;
use Illuminate\Console\Command;

class ServerMigrationRollbackCommand extends Command
{
    protected $signature = 'server-migration:rollback
        {run_id? : Migration Run ID whose pre-migration rollback snapshot should be restored}
        {--force : Restore without confirmation prompt}';

    protected $description = 'Restore this server from a saved pre-migration rollback snapshot archive.';

    public function handle(
        ServerMigrationStateService $state,
        ServerMigrationImportService $importer,
    ): int {
        $runId = $this->argument('run_id');

        if (blank($runId)) {
            $runs = array_values(array_filter(
                $state->listRuns(20),
                fn (array $r): bool => (bool) ($r['has_rollback'] ?? false),
            ));

            if (empty($runs)) {
                $this->warn('No rollback snapshots found in storage.');

                return self::SUCCESS;
            }

            $runId = (string) $runs[0]['id'];
            $this->line("Latest available rollback snapshot: {$runId}");
        }

        if (! $this->option('force') && ! $this->confirm("Restore local database & files from rollback snapshot [{$runId}]?", false)) {
            $this->warn('Cancelled cleanly.');

            return self::SUCCESS;
        }

        try {
            $importer->restoreRollbackSnapshot((string) $runId);
            $this->info("Rollback snapshot [{$runId}] restored cleanly.");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Rollback failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
