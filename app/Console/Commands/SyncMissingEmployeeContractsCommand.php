<?php

namespace App\Console\Commands;

use App\Models\EmployeeContract;
use Illuminate\Console\Command;

class SyncMissingEmployeeContractsCommand extends Command
{
    protected $signature = 'employee-contracts:sync
        {--active-only : Backfill only Active employees instead of all employees}';

    protected $description = 'Create initial Not Started contract entries for existing employees that do not have a contract record yet.';

    public function handle(): int
    {
        $activeOnly = (bool) $this->option('active-only');
        $count = EmployeeContract::syncMissingForEmployees($activeOnly);

        $this->info("Created initial contract entries for {$count} employee(s).");

        return self::SUCCESS;
    }
}
