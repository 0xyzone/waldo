<?php

namespace App\Console\Commands;

use App\Events\DeployMaintenanceUpdated;
use Illuminate\Console\Command;

class DeployMaintenanceCommand extends Command
{
    protected $signature = 'deploy:maintenance
        {state : Whether to turn maintenance mode "on" or "off"}
        {--message=Deploying a new update to Waldo. Please wait... : Message to display on the maintenance wall}';

    protected $description = 'Toggle the live WebSocket deployment maintenance wall.';

    public static function flagPath(): string
    {
        return storage_path('framework/deploy-maintenance.json');
    }

    public function handle(): int
    {
        $state = strtolower(trim((string) $this->argument('state')));
        $message = (string) $this->option('message');
        $flagPath = self::flagPath();

        if ($state === 'on') {
            $payload = [
                'active' => true,
                'message' => $message,
                'started_at' => now()->toIso8601String(),
            ];

            file_put_contents($flagPath, json_encode($payload, JSON_PRETTY_PRINT));

            try {
                broadcast(new DeployMaintenanceUpdated(true, $message, $payload['started_at']));
            } catch (\Throwable $e) {
                $this->warn('Broadcast failed (flag still written): '.$e->getMessage());
            }

            $this->info('Deployment maintenance wall ACTIVATED.');

            return self::SUCCESS;
        }

        if ($state === 'off') {
            if (file_exists($flagPath)) {
                @unlink($flagPath);
            }

            try {
                broadcast(new DeployMaintenanceUpdated(false, 'Update complete! Reloading...', null));
            } catch (\Throwable $e) {
                $this->warn('Broadcast failed (flag removed): '.$e->getMessage());
            }

            $this->info('Deployment maintenance wall DEACTIVATED.');

            return self::SUCCESS;
        }

        $this->error('Invalid state. Use "on" or "off".');

        return self::FAILURE;
    }
}
