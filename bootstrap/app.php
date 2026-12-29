<?php

use App\Console\Commands\DeployMaintenanceCommand;
use App\Http\Middleware\CheckServerMigrationMaintenance;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\NormalizeAmpersandQueryParameters;
use App\Http\Middleware\SanitizeSocketIdHeader;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Middleware\UpdateUserLastActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then: function (): void {
            Route::get('/deploy-maintenance-status', function () {
                return response()
                    ->json(DeployMaintenanceCommand::currentStatus())
                    ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
            })->name('deploy.maintenance.status');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(NormalizeAmpersandQueryParameters::class);
        $middleware->prepend(SanitizeSocketIdHeader::class);
        $middleware->append(SecurityHeadersMiddleware::class);
        $middleware->web(append: [
            CheckServerMigrationMaintenance::class,
            UpdateUserLastActive::class,
            EnsureUserIsActive::class,
        ]);

        $middleware->api(prepend: [
            CheckServerMigrationMaintenance::class,
        ]);

        $middleware->redirectGuestsTo(
            fn (Request $request): ?string => $request->is('api/*') ? null : route('filament.kamkaj.auth.login'),
        );

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
