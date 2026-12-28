<?php

use App\Console\Commands\DeployMaintenanceCommand;
use App\Http\Controllers\AccountDeactivatedController;
use App\Http\Controllers\ApiDocsController;
use App\Http\Controllers\CandidatePrintController;
use App\Http\Controllers\EmployeeIdPhotoBatchUploadController;
use App\Http\Controllers\EmployeePromotionPrintController;
use App\Http\Controllers\EmployeeSsidController;
use App\Http\Controllers\FontController;
use App\Http\Controllers\IdCardPrintReportPrintController;
use App\Http\Controllers\IdCardVerificationController;
use App\Http\Controllers\ImpersonationSwitchController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\LetterGlobalVariableController;
use App\Http\Controllers\OvertimeReportPrintController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SalaryCalculatorController;
use App\Http\Controllers\SalaryIncrementRequestPrintController;
use App\Http\Controllers\ServerMigrationBypassController;
use App\Http\Controllers\TipsEomGomReportPrintController;
use App\Http\Controllers\TipsReportPrintController;
use App\Http\Middleware\ShowEmployeeProfilePreview;
use App\Livewire\EmployeeProfilePage;
use App\Models\PanelNotice;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/sitemap.xml', function () {
    $pages = [
        ['loc' => url('/'), 'changefreq' => 'weekly', 'priority' => '1.0'],
        ['loc' => route('salary-calculator.index'), 'changefreq' => 'monthly', 'priority' => '0.8'],
        ['loc' => route('api.docs'), 'changefreq' => 'monthly', 'priority' => '0.8'],
    ];

    $lastmod = now()->toDateString();
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

    foreach ($pages as $page) {
        $xml .= "  <url>\n";
        $xml .= '    <loc>'.e($page['loc'])."</loc>\n";
        $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
        $xml .= "    <changefreq>{$page['changefreq']}</changefreq>\n";
        $xml .= "    <priority>{$page['priority']}</priority>\n";
        $xml .= "  </url>\n";
    }

    $xml .= '</urlset>';

    return response($xml, 200, [
        'Content-Type' => 'application/xml; charset=utf-8',
        'Cache-Control' => 'public, max-age=3600',
    ]);
})->name('sitemap');

// Account Deactivated Notice & Status Verification
Route::get('/account-deactivated', [AccountDeactivatedController::class, 'index'])
    ->name('account.deactivated');
Route::get('/account-deactivated/check', [AccountDeactivatedController::class, 'check'])
    ->name('account.deactivated.check');

// Super Admin Emergency Bypass during Server Migration Maintenance
Route::get('/server-migration/bypass/{token}', ServerMigrationBypassController::class)
    ->name('server-migration.bypass');

// Standalone Interactive Salary & OT Calculator
Route::get('/salary-calculator', [SalaryCalculatorController::class, 'index'])
    ->name('salary-calculator.index');

// Candidates Print
Route::get('/candidates/{candidate}/print', [CandidatePrintController::class, 'print'])
    ->name('candidates.print')
    ->middleware('auth');

// Employee Public SSID Search & Directory (intentionally accessible without login; rate-limited + noindex)
Route::middleware('throttle:public-lookup')->group(function () {
    Route::get('/employee-ssids', [EmployeeSsidController::class, 'index'])->name('employees.ssid-list');
    Route::get('/employee-ssids/export', [EmployeeSsidController::class, 'exportExcel'])->name('employees.ssid-list.export');
});

// Standalone Employee Profile Page (outside Filament panel)
Route::get('/employees/{employee}/profile', EmployeeProfilePage::class)
    ->name('employees.profile')
    ->middleware([ShowEmployeeProfilePreview::class, 'throttle:public-lookup']);

Route::prefix('/letters')->middleware('auth')->group(function () {
    Route::middleware('role_or_permission:super_admin|HR|HR Assist|HR Admin|AccessLettersAndTemplates|access_letters_and_templates|ManageContract:Employee|Create:EmployeeContract|Update:EmployeeContract')->group(function () {
        Route::get('/generate', [LetterController::class, 'generate'])->name('letters.generate');
        Route::get('/convert-date', [LetterController::class, 'convertDate'])->name('letters.convert-date');
        Route::get('/convert-number', [LetterController::class, 'convertNumber'])->name('letters.convert-number');
        Route::post('/save-generated', [LetterController::class, 'saveGenerated'])->name('letters.save-generated');
        Route::get('/variables/api', [LetterGlobalVariableController::class, 'apiList'])->name('letters.variables.api');
    });

    Route::middleware('role:super_admin|HR|HR Assist')->group(function () {
        Route::get('/', [LetterController::class, 'index'])->name('letters.index');
        Route::get('/create', [LetterController::class, 'create'])->name('letters.create');

        // Generated Letters History & Saving
        Route::get('/history', [LetterController::class, 'history'])->name('letters.history');
        Route::get('/history/{id}', [LetterController::class, 'showGenerated'])->name('letters.history.show');
        Route::get('/history/{id}/edit', [LetterController::class, 'editGenerated'])->name('letters.history.edit');
        Route::put('/history/{id}', [LetterController::class, 'updateGenerated'])->name('letters.history.update');
        Route::delete('/history/{id}', [LetterController::class, 'destroyGenerated'])->name('letters.history.destroy');

        // Font management (must be before /{id} routes)
        Route::get('/fonts', [FontController::class, 'index'])->name('letters.fonts');
        Route::post('/fonts', [FontController::class, 'store'])->name('letters.fonts.store');
        Route::get('/fonts/api', [FontController::class, 'apiList'])->name('letters.fonts.api');
        Route::delete('/fonts/{font}', [FontController::class, 'destroy'])->name('letters.fonts.destroy');

        // Global Variables management (must be before /{id} routes)
        Route::get('/variables', [LetterGlobalVariableController::class, 'index'])->name('letters.variables.index');
        Route::post('/variables', [LetterGlobalVariableController::class, 'store'])->name('letters.variables.store');
        Route::put('/variables/{variable}', [LetterGlobalVariableController::class, 'update'])->name('letters.variables.update');
        Route::delete('/variables/{variable}', [LetterGlobalVariableController::class, 'destroy'])->name('letters.variables.destroy');

        Route::post('/', [LetterController::class, 'store'])->name('letters.store');
        Route::get('/{id}/edit', [LetterController::class, 'edit'])->name('letters.edit');
        Route::put('/{id}', [LetterController::class, 'update'])->name('letters.update');
        Route::delete('/{id}', [LetterController::class, 'destroy'])->name('letters.destroy');
    });
});

// Department & Birthday Reports
Route::prefix('/reports')->middleware('auth')->group(function () {
    Route::get('/birthdays', [ReportController::class, 'birthdays'])->name('reports.birthdays');
    Route::get('/departments', [ReportController::class, 'departments'])->name('reports.departments');
    Route::get('/departments/view', [ReportController::class, 'viewDepartments'])->name('reports.departments.view');
    Route::get('/departments/{department}/print', [ReportController::class, 'printDepartmentEmployees'])->name('reports.departments.print');
    Route::get('/departments/{department}/export', [ReportController::class, 'exportDepartmentEmployees'])->name('reports.departments.export');
});

// Tips Report Printing
Route::get('/tips-reports/{report}/departments/{department}/print', [TipsReportPrintController::class, 'printDepartment'])
    ->name('tips.reports.print')
    ->middleware('auth');

Route::get('/tips-reports/{report}/print-summary', [TipsReportPrintController::class, 'printSummary'])
    ->name('tips.reports.print-summary')
    ->middleware('auth');

Route::get('/tips-reports/{report}/print-collections-summary', [TipsReportPrintController::class, 'printCollectionsSummary'])
    ->name('tips.reports.print-collections-summary')
    ->middleware('auth');

Route::get('/tips-reports/{report}/print-totals', [TipsReportPrintController::class, 'printTotals'])
    ->name('tips.reports.print-totals')
    ->middleware('auth');

Route::get('/tips-reports/{report}/print-adjustments-errors', [TipsReportPrintController::class, 'printAdjustmentsErrors'])
    ->name('tips.reports.print-adjustments-errors')
    ->middleware('auth');

Route::get('/overtime-reports/{report}/print-blockwise', [OvertimeReportPrintController::class, 'printBlockwise'])
    ->name('overtime.reports.print-blockwise')
    ->middleware('auth');

Route::get('/overtime-reports/{report}/export-excel', [OvertimeReportPrintController::class, 'exportExcel'])
    ->name('overtime.reports.export-excel')
    ->middleware('auth');

Route::get('/overtime-reports/{report}/export-totals-excel', [OvertimeReportPrintController::class, 'exportTotalsExcel'])
    ->name('overtime.reports.export-totals-excel')
    ->middleware('auth');

Route::prefix('/overtime-summary')->middleware('auth')->group(function () {
    Route::get('/print-blockwise', [OvertimeReportPrintController::class, 'printSummaryBlockwise'])->name('overtime.summary.print-blockwise');
    Route::get('/print-finance', [OvertimeReportPrintController::class, 'printSummaryFinance'])->name('overtime.summary.print-finance');
    Route::get('/export-summary-excel', [OvertimeReportPrintController::class, 'exportSummaryExcel'])->name('overtime.summary.export-summary-excel');
    Route::get('/export-daily-excel', [OvertimeReportPrintController::class, 'exportSummaryDailyExcel'])->name('overtime.summary.export-daily-excel');
});

// EOM / GOM Monthly Report & HRMS Wish Card
Route::prefix('/tips/eom-gom-reports/{report}')->middleware('auth')->group(function () {
    Route::get('/months/{month}/print', [TipsEomGomReportPrintController::class, 'printMonthly'])
        ->name('tips.eom-gom.print-monthly');
    Route::get('/months/{month}/card', [TipsEomGomReportPrintController::class, 'hrmsCard'])
        ->name('tips.eom-gom.hrms-card');
});

// ID Card Print Reports Sheet
Route::get('/id-card-print-reports/{report}/print', [IdCardPrintReportPrintController::class, 'print'])
    ->name('id-card-print-reports.print')
    ->middleware('auth');

// Security QR Verification for Printed Employee ID Cards (Option A: authenticated + Scan permission)
Route::get('/verify/{token}', [IdCardVerificationController::class, 'show'])
    ->name('id-card.verify')
    ->where('token', '[A-Za-z0-9_-]{8,128}')
    ->middleware('auth');

// Employee ID Photo Batch Upload Endpoint
Route::post('/employee-id-photos/batch-upload/process', [EmployeeIdPhotoBatchUploadController::class, 'store'])
    ->name('employee-id-photos.batch-upload.process')
    ->middleware('auth');

// Salary Increment Recommendation Form Printing (Blank & Record)
Route::get('/salary-increment-requests/print-blank', [SalaryIncrementRequestPrintController::class, 'printBlank'])
    ->name('salary-increment-requests.print-blank')
    ->middleware('auth');

Route::get('/salary-increment-requests/{record}/print', [SalaryIncrementRequestPrintController::class, 'printRecord'])
    ->name('salary-increment-requests.print-record')
    ->middleware('auth');

// Employee Promotions Congratulations Letterhead Print
Route::get('/employee-promotions/print-congratulations', [EmployeePromotionPrintController::class, 'printCongratulations'])
    ->name('employee-promotions.print-congratulations')
    ->middleware('auth');

// Employee Promotions Congratulations 16:9 Wish Card
Route::get('/employee-promotions/wish-card', [EmployeePromotionPrintController::class, 'wishCard'])
    ->name('employee-promotions.wish-card')
    ->middleware('auth');

// API Documentation & Testing Console
Route::get('/api-docs', [ApiDocsController::class, 'index'])->name('api.docs');
Route::get('/api-docs/spec', [ApiDocsController::class, 'spec'])->name('api.docs.spec');

// Push Notifications
Route::middleware('auth')->group(function () {
    Route::get('/push-subscriptions/vapid-key', [PushSubscriptionController::class, 'vapidPublicKey'])->name('push.vapid-key');
    Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push.store');
    Route::post('/push-subscriptions/delete', [PushSubscriptionController::class, 'destroy'])->name('push.destroy');
    Route::post('/push-subscriptions/test', [PushSubscriptionController::class, 'test'])->name('push.test');
});

// Quick Impersonation User Switcher (authorized against the true impersonator in session)
Route::prefix('/filament-impersonate')->middleware('auth')->group(function () {
    Route::get('/switch/users', [ImpersonationSwitchController::class, 'users'])
        ->name('impersonation.switch.users');
    Route::post('/switch', [ImpersonationSwitchController::class, 'switch'])
        ->name('impersonation.switch');
});

Route::get('/deploy-maintenance-status', function () {
    $flagPath = DeployMaintenanceCommand::flagPath();
    if (! file_exists($flagPath)) {
        return response()->json(['active' => false]);
    }

    $decoded = json_decode((string) @file_get_contents($flagPath), true);

    return response()->json([
        'active' => is_array($decoded) && ! empty($decoded['active']),
        'message' => $decoded['message'] ?? null,
    ]);
})->name('deploy.maintenance.status');

Route::get('/panel-notices/active', function () {
    $user = Auth::user();
    $userModel = $user instanceof User ? $user : null;

    $notices = PanelNotice::activeForUser($userModel)
        ->map(fn (PanelNotice $notice): array => [
            'id' => $notice->id,
            'title' => $notice->title,
            'message' => $notice->message,
            'badge_label' => $notice->badge_label ?: 'Notice',
            'style' => $notice->style ?: 'info',
            'is_dismissible' => (bool) $notice->is_dismissible,
            'version' => (string) ($notice->updated_at?->timestamp ?? 0),
        ])
        ->values()
        ->all();

    return response()->json(['notices' => $notices]);
})->middleware('auth')->name('panel.notices.active');
