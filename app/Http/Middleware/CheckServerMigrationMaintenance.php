<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\ServerMigration\ServerMigrationStateService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckServerMigrationMaintenance
{
    public const BYPASS_COOKIE = 'waldo_migration_bypass';

    public function __construct(
        protected ServerMigrationStateService $stateService,
    ) {}

    /**
     * Block normal application & API access during server migration maintenance while keeping
     * migration endpoints, emergency bypass login, and super_admin controls accessible.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $maintenance = $this->stateService->getMaintenanceState();
        if (! $maintenance) {
            return $next($request);
        }

        if (
            $request->is('api/server-migration/*')
            || $request->is('server-migration/bypass/*')
            || $request->is('up')
        ) {
            return $next($request);
        }

        if ($request->is('api/*')) {
            return response()->json([
                'message' => 'Server migration in progress. Application is temporarily in maintenance mode.',
                'maintenance' => true,
                'phase' => $maintenance['phase'] ?? 'migrating',
            ], 503);
        }

        $user = Auth::user();
        if ($user instanceof User) {
            if ($user->isSuperAdmin()) {
                return $next($request);
            }

            if ($request->is('kamkaj/logout') || $request->routeIs('filament.kamkaj.auth.logout')) {
                return $next($request);
            }

            return $this->renderMaintenanceResponse($request, $maintenance);
        }

        $cookieToken = $request->cookie(self::BYPASS_COOKIE);
        $hasValidBypass = is_string($cookieToken) && $this->stateService->verifyBypassToken($cookieToken);

        if ($hasValidBypass) {
            if (
                $request->is('kamkaj/login')
                || $request->is('kamkaj/login/*')
                || $request->is('livewire*')
                || $request->hasHeader('X-Livewire')
            ) {
                return $next($request);
            }

            return redirect('/kamkaj/login');
        }

        return $this->renderMaintenanceResponse($request, $maintenance);
    }

    /**
     * @param  array<string, mixed>  $maintenance
     */
    protected function renderMaintenanceResponse(Request $request, array $maintenance): Response
    {
        if ($request->expectsJson() && ! $request->hasHeader('X-Livewire')) {
            return response()->json([
                'message' => 'Server migration in progress. Application is temporarily in maintenance mode.',
                'maintenance' => true,
            ], 503);
        }

        return response()->view('errors.migration-maintenance', [
            'maintenance' => $maintenance,
        ], 503);
    }
}
