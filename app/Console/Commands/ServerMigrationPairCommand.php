<?php

namespace App\Console\Commands;

use App\Services\ServerMigration\ServerMigrationStateService;
use Illuminate\Console\Command;

class ServerMigrationPairCommand extends Command
{
    /**
     * @var list<string>
     */
    protected $aliases = ['migration:pair'];

    protected $signature = 'server-migration:pair
        {--ttl=120 : Lifetime of the pairing token in minutes}
        {--lock : Also enable Maintenance Mode immediately on this server}
        {--new-url= : Optional New Server URL shown on the maintenance screen}
        {--show-link : Display the Open New Portal button once migration completes}';

    protected $description = 'Generate a one-time Server Migration pairing token (and optional maintenance lock) on the Old App.';

    public function handle(ServerMigrationStateService $stateService): int
    {
        $ttl = (int) $this->option('ttl');
        $created = $stateService->createPairingToken($ttl, 'CLI ('.get_current_user().')');

        $this->info('Server Migration Pairing Token Generated');
        $this->line('Old App URL : '.url('/'));
        $this->line('Pairing Key : '.$created['token']);
        $this->line('Expires At  : '.$created['expires_at']);
        $this->newLine();
        $this->line('Run on the New Server CLI:');
        $this->comment('  php artisan server-migration:pull '.url('/').' '.$created['token']);

        if ($this->option('lock')) {
            $res = $stateService->enableMaintenance(
                phase: 'migrating',
                newAppUrl: $this->option('new-url') ?: null,
                showNewAppLink: (bool) $this->option('show-link'),
                initiatedBy: 'CLI (server-migration:pair)',
                regenerateBypass: true,
            );

            $this->newLine();
            $this->warn('Maintenance Mode enabled immediately on this server.');
            if (filled($res['plain_bypass_token'])) {
                $this->line('Emergency Bypass URL: '.url('/server-migration/bypass/'.$res['plain_bypass_token']));
            }
        }

        return self::SUCCESS;
    }
}
