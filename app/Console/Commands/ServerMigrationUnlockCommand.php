<?php

namespace App\Console\Commands;

use App\Services\ServerMigration\ServerMigrationStateService;
use Illuminate\Console\Command;

class ServerMigrationUnlockCommand extends Command
{
    protected $signature = 'server-migration:unlock';

    protected $description = 'Disable Server Migration Maintenance Mode and restore normal application access.';

    public function handle(ServerMigrationStateService $stateService): int
    {
        if (! $stateService->isMaintenanceActive()) {
            $this->info('Server Migration Maintenance Mode is already disabled.');

            return self::SUCCESS;
        }

        $stateService->disableMaintenance();
        $this->info('Server Migration Maintenance Mode disabled. Application is now accessible to all users.');

        return self::SUCCESS;
    }
}
