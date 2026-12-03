<?php

namespace App\Http\Controllers;

use App\Http\Middleware\CheckServerMigrationMaintenance;
use App\Models\User;
use App\Services\ServerMigration\ServerMigrationStateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

class ServerMigrationBypassController extends Controller
{
    public function __invoke(Request $request, string $token, ServerMigrationStateService $stateService): RedirectResponse
    {
        if (! $stateService->isMaintenanceActive() || ! $stateService->verifyBypassToken($token)) {
            abort(403, 'Invalid or expired migration maintenance bypass link.');
        }

        Cookie::queue(
            name: CheckServerMigrationMaintenance::BYPASS_COOKIE,
            value: $token,
            minutes: 120,
            path: '/',
            domain: null,
            secure: $request->isSecure(),
            httpOnly: true,
        );

        $user = Auth::user();
        if ($user instanceof User && $user->isSuperAdmin()) {
            return redirect('/kamkaj/system-settings/server-migration');
        }

        return redirect('/kamkaj/login');
    }
}
