<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ServerMigration\ServerMigrationExportService;
use App\Services\ServerMigration\ServerMigrationStateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServerMigrationApiController extends Controller
{
    public function __construct(
        protected ServerMigrationStateService $stateService,
        protected ServerMigrationExportService $exportService,
    ) {}

    public function manifest(Request $request): JsonResponse
    {
        $includeSessions = $request->boolean('include_sessions', true);
        $includeFiles = $request->boolean('include_files', true);

        return response()->json(
            $this->exportService->getManifest($includeSessions, $includeFiles)
        );
    }

    public function lock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'new_app_url' => ['nullable', 'string', 'max:500'],
            'show_new_app_link' => ['nullable', 'boolean'],
            'initiated_by' => ['nullable', 'string', 'max:150'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $res = $this->stateService->enableMaintenance(
            phase: 'migrating',
            newAppUrl: $validated['new_app_url'] ?? null,
            showNewAppLink: (bool) ($validated['show_new_app_link'] ?? false),
            initiatedBy: $validated['initiated_by'] ?? 'Remote Migration Pull',
            message: $validated['message'] ?? null,
        );

        return response()->json([
            'ok' => true,
            'maintenance' => $res['state'],
            'bypass_url' => filled($res['plain_bypass_token'])
                ? url('/server-migration/bypass/'.$res['plain_bypass_token'])
                : null,
        ]);
    }

    public function tableChunk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'table' => ['required', 'string', 'max:128'],
            'after_pk' => ['nullable', 'string', 'max:255'],
            'offset' => ['nullable', 'integer', 'min:0'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'include_sessions' => ['nullable', 'boolean'],
        ]);

        try {
            $chunk = $this->exportService->exportTableChunk(
                table: (string) $validated['table'],
                afterPk: isset($validated['after_pk']) ? (string) $validated['after_pk'] : null,
                offset: (int) ($validated['offset'] ?? 0),
                limit: (int) ($validated['limit'] ?? 1000),
                includeSessions: (bool) ($validated['include_sessions'] ?? true),
            );

            return response()->json($chunk);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function fileChunk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'scope' => ['required', 'string', 'in:public,private,google'],
            'path' => ['required', 'string', 'max:1024'],
            'offset' => ['nullable', 'integer', 'min:0'],
            'length' => ['nullable', 'integer', 'min:1', 'max:4194304'],
        ]);

        try {
            $chunk = $this->exportService->readFileChunk(
                scope: (string) $validated['scope'],
                relativePath: (string) $validated['path'],
                offset: (int) ($validated['offset'] ?? 0),
                length: (int) ($validated['length'] ?? 1572864),
            );

            return response()->json($chunk);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function complete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'new_app_url' => ['nullable', 'string', 'max:500'],
            'show_new_app_link' => ['nullable', 'boolean'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $state = $this->stateService->markMaintenanceCompleted(
            newAppUrl: $validated['new_app_url'] ?? null,
            showNewAppLink: array_key_exists('show_new_app_link', $validated)
                ? (bool) $validated['show_new_app_link']
                : null,
            message: $validated['message'] ?? null,
        );

        return response()->json([
            'ok' => true,
            'maintenance' => $state,
        ]);
    }
}
