<?php

namespace App\Http\Middleware;

use App\Services\ServerMigration\ServerMigrationStateService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyServerMigrationToken
{
    public function __construct(
        protected ServerMigrationStateService $stateService,
    ) {}

    /**
     * Verify incoming migration API bearer token against the active pairing secret.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken() ?: $request->header('X-Migration-Token');

        if (! $this->stateService->verifyPairingToken($bearer)) {
            return response()->json([
                'message' => 'Invalid or expired server migration pairing token.',
            ], 401);
        }

        return $next($request);
    }
}
