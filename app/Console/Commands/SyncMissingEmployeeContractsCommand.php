<?php

namespace App\Console\Commands;

use App\Models\EmployeeContract;
use Illuminate\Console\Command;

class SyncMissingEmployeeContractsCommand extends Command
{
    protected $signature = 'employee-contracts:sync';

    protected $description = 'Create initial Not Started contract entries for existing active employees (Active / Resigning This Month) that do not have a contract record yet.';

    public function handle(): int
    {
        $count = EmployeeContract::syncMissingForEmployees(activeOnly: true);

        $this->info("Created initial contract entries for {$count} active employee(s).");

        return self::SUCCESS;
    }
}
