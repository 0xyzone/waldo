<?php

use App\Http\Controllers\Api\EmployeeApiController;
use App\Http\Controllers\Api\ServerMigrationApiController;
use App\Http\Middleware\VerifyServerMigrationToken;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
    Route::prefix('v1')->group(function () {
        Route::get('/employees', [EmployeeApiController::class, 'index'])->name('api.v1.employees.index');
        Route::get('/employees/{employeeCode}', [EmployeeApiController::class, 'show'])->name('api.v1.employees.show');
    });

    // Default unversioned fallback / alias
    Route::get('/employees', [EmployeeApiController::class, 'index'])->name('api.employees.index');
    Route::get('/employees/{employeeCode}', [EmployeeApiController::class, 'show'])->name('api.employees.show');
});

// Server-to-Server Migration API (authenticated by pairing bearer token)
Route::prefix('server-migration')
    ->middleware(VerifyServerMigrationToken::class)
    ->group(function (): void {
        Route::get('/manifest', [ServerMigrationApiController::class, 'manifest'])->name('api.server-migration.manifest');
        Route::post('/lock', [ServerMigrationApiController::class, 'lock'])->name('api.server-migration.lock');
        Route::post('/table-chunk', [ServerMigrationApiController::class, 'tableChunk'])->name('api.server-migration.table-chunk');
        Route::get('/file', [ServerMigrationApiController::class, 'fileChunk'])->name('api.server-migration.file');
        Route::post('/complete', [ServerMigrationApiController::class, 'complete'])->name('api.server-migration.complete');
    });
