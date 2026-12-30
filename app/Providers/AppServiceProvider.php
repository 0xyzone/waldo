<?php

namespace App\Providers;

use App\Events\MessageSent;
use App\Http\Middleware\CheckServerMigrationMaintenance;
use App\Http\Requests\Auth\CustomEmailVerificationRequest;
use App\Listeners\SendWebPushOnChatMessage;
use App\Listeners\SendWebPushOnDatabaseNotification;
use App\Models\Adjustment;
use App\Models\BiometricAllotment;
use App\Models\Candidate;
use App\Models\ConversationParticipant;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\EmployeeIdPhoto;
use App\Models\EmployeePromotion;
use App\Models\EmployeeSuspension;
use App\Models\EmployeeTransfer;
use App\Models\IdCardFine;
use App\Models\IdCardHolderDistribution;
use App\Models\IdCardPrintReport;
use App\Models\IdCardRequest;
use App\Models\Leaver;
use App\Models\ManualAttendanceEmployee;
use App\Models\ManualAttendanceStaff;
use App\Models\Message;
use App\Models\MonthlyManualAttendance;
use App\Models\MonthlyManualRoster;
use App\Models\NametagDistribution;
use App\Models\NametagFine;
use App\Models\NametagReturn;
use App\Models\PanelNotice;
use App\Models\PotentialTransfer;
use App\Models\SalaryIncrementRequest;
use App\Models\ScheduleRun;
use App\Models\TerminatedEmployee;
use App\Models\TipsAdjustment;
use App\Models\UnofficialNametagRequest;
use App\Observers\BiometricAllotmentObserver;
use App\Observers\EmployeeObserver;
use App\Support\NavigationBadgeCache;
use App\Support\TabCountCache;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Auth\Notifications\VerifyEmail;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\Table;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\HtmlString;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            EmailVerificationRequest::class,
            CustomEmailVerificationRequest::class
        );

        $this->app->booting(function (): void {
            foreach (Filament::getPanels() as $panel) {
                $panel->middleware([CheckServerMigrationMaintenance::class], isPersistent: true);
            }
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
        @ini_set('memory_limit', '512M');

        if (! getenv('OPENSSL_CONF')) {
            $defaultConf = 'D:\\wamp64\\bin\\php\\php8.4.15\\extras\\ssl\\openssl.cnf';
            if (file_exists($defaultConf)) {
                putenv('OPENSSL_CONF='.$defaultConf);
                $_ENV['OPENSSL_CONF'] = $defaultConf;
            }
        }

        if (str_starts_with(config('app.url'), 'https://') && (app()->isProduction() || request()->isSecure() || request()->header('X-Forwarded-Proto') === 'https')) {
            URL::forceScheme('https');
        }

        Model::unguard();
        Employee::observe(EmployeeObserver::class);
        BiometricAllotment::observe(BiometricAllotmentObserver::class);

        Event::listen(NotificationSent::class, SendWebPushOnDatabaseNotification::class);
        Event::listen(MessageSent::class, SendWebPushOnChatMessage::class);

        RateLimiter::for('api', static function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?: $request->ip();

            return Limit::perMinute(120)->by((string) $key);
        });

        RateLimiter::for('public-lookup', static function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) $request->ip());
        });

        $cacheTrackedModels = [
            Adjustment::class => true,
            BiometricAllotment::class => true,
            Candidate::class => true,
            Designation::class => true,
            Employee::class => true,
            EmployeeContract::class => true,
            EmployeeIdPhoto::class => true,
            EmployeePromotion::class => true,
            EmployeeSuspension::class => true,
            EmployeeTransfer::class => true,
            IdCardFine::class => true,
            IdCardHolderDistribution::class => true,
            IdCardRequest::class => true,
            Leaver::class => true,
            ManualAttendanceEmployee::class => true,
            ManualAttendanceStaff::class => true,
            MonthlyManualAttendance::class => true,
            MonthlyManualRoster::class => true,
            NametagDistribution::class => true,
            NametagFine::class => true,
            NametagReturn::class => true,
            PanelNotice::class => true,
            PotentialTransfer::class => true,
            SalaryIncrementRequest::class => true,
            ScheduleRun::class => true,
            TerminatedEmployee::class => true,
            TipsAdjustment::class => true,
            UnofficialNametagRequest::class => true,
        ];

        $widgetModels = [
            Adjustment::class => true,
            BiometricAllotment::class => true,
            Department::class => true,
            Designation::class => true,
            Employee::class => true,
            EmployeePromotion::class => true,
            EmployeeSuspension::class => true,
            EmployeeTransfer::class => true,
            IdCardFine::class => true,
            IdCardHolderDistribution::class => true,
            IdCardPrintReport::class => true,
            IdCardRequest::class => true,
            Leaver::class => true,
            NametagDistribution::class => true,
            NametagFine::class => true,
            NametagReturn::class => true,
            SalaryIncrementRequest::class => true,
            TerminatedEmployee::class => true,
            UnofficialNametagRequest::class => true,
        ];

        Event::listen(['eloquent.saved:*', 'eloquent.deleted:*', 'eloquent.restored:*'], static function (string $eventName, array $data) use ($cacheTrackedModels, $widgetModels): void {
            $model = $data[0] ?? null;
            if (! $model instanceof Model) {
                return;
            }

            $class = $model::class;
            if (isset($cacheTrackedModels[$class])) {
                NavigationBadgeCache::flush();
                TabCountCache::flush();
            }

            if (isset($widgetModels[$class])) {
                Cache::add('waldo:widgets:version', 1, now()->addYears(5));
                Cache::increment('waldo:widgets:version');
            }

            if ($model instanceof Message || $model instanceof ConversationParticipant) {
                if ($model instanceof ConversationParticipant && $model->user_id) {
                    $v = (int) Cache::get('waldo:chat_unread_v', 1);
                    Cache::forget("waldo:unread_count:v{$v}:u{$model->user_id}");
                } else {
                    $next = ((int) Cache::get('waldo:chat_unread_v', 1)) + 1;
                    Cache::forever('waldo:chat_unread_v', $next);
                }
            }
        });

        // Transform all tables into clean, responsive mobile cards and set default record action (view or edit)
        Table::configureUsing(function (Table $table): void {
            $table->stackedOnMobile();

            $table->recordAction(function (Model $record, Table $table): ?string {
                if ($table->hasCustomRecordUrl()) {
                    return null;
                }

                $flatActions = array_keys($table->getFlatRecordActions());

                if (in_array('view_checklist', $flatActions, true)) {
                    return 'view_checklist';
                }

                if (in_array('view', $flatActions, true)) {
                    return 'view';
                }

                if (in_array('edit', $flatActions, true)) {
                    return 'edit';
                }

                return null;
            });
        });

        // Globally configure modal Actions (Create, Edit, View, Table/Page Actions) to slide over with 7xl modal width when opened as modals
        Action::configureUsing(function (Action $action): void {
            $action->slideOver();
        });

        CreateAction::configureUsing(function (CreateAction $action): void {
            $action->slideOver()
                ->modalWidth(Width::SevenExtraLarge);
        });

        EditAction::configureUsing(function (EditAction $action): void {
            $action->slideOver()
                ->modalWidth(Width::SevenExtraLarge);
        });

        ViewAction::configureUsing(function (ViewAction $action): void {
            $action->slideOver()
                ->modalWidth(Width::SevenExtraLarge);
        });

        // Globally configure all datepicker and datetimepicker fields to start the week on Sunday
        DatePicker::configureUsing(function (DatePicker $datePicker): void {
            $datePicker->firstDayOfWeek(7);
        });

        DateTimePicker::configureUsing(function (DateTimePicker $dateTimePicker): void {
            $dateTimePicker->firstDayOfWeek(7);
        });

        Select::configureUsing(function (Select $select): void {
            $select->native(false);
        });

        // Inject OT Block Hotkey helper utilities into <head> so Alpine never encounters undefined globals
        FilamentView::registerRenderHook(
            'panels::head.end',
            fn () => view('overtime.partials.hotkey-helper-script'),
        );

        // Inject live WebSocket deployment maintenance wall into Filament panels
        FilamentView::registerRenderHook(
            'panels::body.end',
            fn () => view('components.deploy-maintenance-wall'),
        );

        // Enforce Save button upload-completion lock on ID Card Photo modals
        FilamentView::registerRenderHook(
            'panels::body.end',
            fn () => view('components.id-photo-upload-guard'),
        );

        // Inject dynamic super_admin-managed panel notices at the top of every panel page
        FilamentView::registerRenderHook(
            'panels::content.start',
            fn () => view('components.panel-notices-banner'),
        );

        // Inject custom CSS to style employees table rows based on status
        FilamentView::registerRenderHook(
            'panels::body.end',
            fn (): HtmlString => new HtmlString('
                <style>
                    /* Inactive - muted gray */
                    .bg-gray-row { background-color: rgba(226, 232, 240, 0.65) !important; color: rgb(71, 85, 105) !important; }
                    .bg-gray-row td { background-color: transparent !important; color: rgb(71, 85, 105) !important; }
                    .dark .bg-gray-row { background-color: rgba(71, 85, 105, 0.25) !important; color: rgb(203, 213, 225) !important; }
                    .dark .bg-gray-row td { background-color: transparent !important; color: rgb(203, 213, 225) !important; }

                    /* Suspended - soft amber */
                    .bg-amber-row { background-color: rgba(254, 243, 199, 0.75) !important; color: rgb(146, 64, 14) !important; }
                    .bg-amber-row td { background-color: transparent !important; color: rgb(146, 64, 14) !important; }
                    .dark .bg-amber-row { background-color: rgba(146, 64, 14, 0.24) !important; color: rgb(253, 230, 138) !important; }
                    .dark .bg-amber-row td { background-color: transparent !important; color: rgb(253, 230, 138) !important; }

                    /* Resigned - soft rose */
                    .bg-rose-row { background-color: rgba(254, 226, 226, 0.72) !important; color: rgb(153, 27, 27) !important; }
                    .bg-rose-row td { background-color: transparent !important; color: rgb(153, 27, 27) !important; }
                    .dark .bg-rose-row { background-color: rgba(153, 27, 27, 0.24) !important; color: rgb(254, 202, 202) !important; }
                    .dark .bg-rose-row td { background-color: transparent !important; color: rgb(254, 202, 202) !important; }

                    /* Resigning this month - soft violet */
                    .bg-violet-row { background-color: rgba(237, 233, 254, 0.78) !important; color: rgb(91, 33, 182) !important; }
                    .bg-violet-row td { background-color: transparent !important; color: rgb(91, 33, 182) !important; }
                    .dark .bg-violet-row { background-color: rgba(109, 40, 217, 0.26) !important; color: rgb(221, 214, 254) !important; }
                    .dark .bg-violet-row td { background-color: transparent !important; color: rgb(221, 214, 254) !important; }

                    /* Terminated - readable crimson tint */
                    .bg-red-row { background-color: rgba(254, 202, 202, 0.65) !important; color: rgb(127, 29, 29) !important; font-weight: 600; }
                    .bg-red-row td { background-color: transparent !important; color: rgb(127, 29, 29) !important; }
                    .dark .bg-red-row { background-color: rgba(153, 27, 27, 0.42) !important; color: rgb(254, 202, 202) !important; }
                    .dark .bg-red-row td { background-color: transparent !important; color: rgb(254, 202, 202) !important; }

                    /* Remove number input spinners / arrows globally */
                    input[type="number"]::-webkit-outer-spin-button,
                    input[type="number"]::-webkit-inner-spin-button {
                        -webkit-appearance: none !important;
                        margin: 0 !important;
                    }
                    input[type="number"] {
                        -moz-appearance: textfield !important;
                        appearance: textfield !important;
                    }
                </style>
                <script>
                    // Prevent mouse wheel from accidentally altering number inputs
                    document.addEventListener("wheel", function (event) {
                        if (document.activeElement && document.activeElement.tagName === "INPUT" && document.activeElement.type === "number") {
                            document.activeElement.blur();
                        }
                    }, { passive: true });

                    // Prevent ArrowUp and ArrowDown keys from changing number values
                    document.addEventListener("keydown", function (event) {
                        if (event.target && event.target.tagName === "INPUT" && event.target.type === "number") {
                            if (event.key === "ArrowUp" || event.key === "ArrowDown") {
                                event.preventDefault();
                            }
                        }
                    });

                    // Tips Report: Cycle through chips_amount and cash_amount inputs on Tab or Enter
                    document.addEventListener("keydown", function (event) {
                        if (event.key !== "Tab" && event.key !== "Enter") {
                            return;
                        }

                        // Allow default Enter if modifier keys are pressed
                        if (event.key === "Enter" && (event.shiftKey || event.ctrlKey || event.metaKey || event.altKey)) {
                            return;
                        }

                        var target = event.target;
                        if (!target || target.tagName !== "INPUT") {
                            return;
                        }

                        var isChips = target.classList.contains("collection-chips-input");
                        var isCash = target.classList.contains("collection-cash-input");

                        if (!isChips && !isCash) {
                            return;
                        }

                        var chipsInputs = Array.from(document.querySelectorAll(".collection-chips-input"))
                            .filter(function (el) { return el.offsetParent !== null && !el.disabled && !el.readOnly; });
                        var cashInputs = Array.from(document.querySelectorAll(".collection-cash-input"))
                            .filter(function (el) { return el.offsetParent !== null && !el.disabled && !el.readOnly; });

                        if (chipsInputs.length === 0 || cashInputs.length === 0) {
                            return;
                        }

                        // Build ordered sequence alternating [chips_0, cash_0, chips_1, cash_1, ...]
                        var sequence = [];
                        var maxLen = Math.max(chipsInputs.length, cashInputs.length);
                        for (var i = 0; i < maxLen; i++) {
                            if (chipsInputs[i]) {
                                sequence.push(chipsInputs[i]);
                            }
                            if (cashInputs[i]) {
                                sequence.push(cashInputs[i]);
                            }
                        }

                        var currentIndex = sequence.indexOf(target);
                        if (currentIndex === -1) {
                            return;
                        }

                        event.preventDefault();

                        var targetIndex;
                        if (event.shiftKey) {
                            // Move backward
                            targetIndex = (currentIndex - 1 + sequence.length) % sequence.length;
                        } else {
                            // Move forward
                            targetIndex = (currentIndex + 1) % sequence.length;
                        }

                        var nextEl = sequence[targetIndex];
                        if (nextEl) {
                            nextEl.focus();
                            if (typeof nextEl.select === "function") {
                                nextEl.select();
                            }
                        }
                    });

                    // Auto-select numeric text on focus for collection inputs
                    document.addEventListener("focus", function (event) {
                        if (event.target && event.target.tagName === "INPUT") {
                            if (event.target.classList.contains("collection-chips-input") || event.target.classList.contains("collection-cash-input")) {
                                setTimeout(function () {
                                    if (document.activeElement === event.target && typeof event.target.select === "function") {
                                        event.target.select();
                                    }
                                }, 30);
                            }
                        }
                    }, true);

                    // Mobile Table Card Click: Trigger main action (view or edit) when clicking anywhere on record card
                    document.addEventListener("click", function (event) {
                        var card = event.target.closest("table.fi-ta-table-stacked-on-mobile > tbody > tr");
                        if (!card) {
                            return;
                        }

                        // Ignore text selection
                        if (window.getSelection && window.getSelection().toString().length > 0) {
                            return;
                        }

                        // Ignore interactive controls so their actions, checkboxes, and buttons operate independently
                        if (event.target.closest("button, a, input, select, textarea, label, [role=\"button\"], [onclick], .fi-ta-actions, .fi-ta-selection-cell, .fi-ta-record-checkbox")) {
                            return;
                        }

                        // 1. Column link with URL (e.g. recordUrl / view_checklist)
                        var link = card.querySelector("a.fi-ta-col[href]:not([href=\"#\"]):not([href=\"\"])");
                        if (link) {
                            link.click();
                            return;
                        }

                        // 2. Column button with Livewire click action (e.g. recordAction like edit or view)
                        var colBtn = card.querySelector("button.fi-ta-col");
                        if (colBtn) {
                            colBtn.click();
                            return;
                        }

                        // 3. View action in .fi-ta-actions
                        var viewBtn = card.querySelector(".fi-ta-actions [wire\\:click*=\"view\"], .fi-ta-actions a[href*=\"/view\"], .fi-ta-actions [wire\\:click*=\"view_checklist\"], .fi-ta-actions a[href*=\"monthly-manual\"]");
                        if (viewBtn) {
                            viewBtn.click();
                            return;
                        }

                        // 4. Edit action in .fi-ta-actions
                        var editBtn = card.querySelector(".fi-ta-actions [wire\\:click*=\"edit\"], .fi-ta-actions a[href*=\"/edit\"]");
                        if (editBtn) {
                            editBtn.click();
                            return;
                        }

                        // 5. First safe action button in .fi-ta-actions
                        var firstAction = card.querySelector(".fi-ta-actions button:not([class*=\"danger\"]):not([class*=\"delete\"]), .fi-ta-actions a");
                        if (firstAction) {
                            firstAction.click();
                        }
                    });
                </script>
            ')
        );

        // Force Filament's VerifyEmail notification to generate the correct panel URL
        VerifyEmail::createUrlUsing(function ($notifiable) {
            return Filament::getVerifyEmailUrl($notifiable);
        });

        // Use a custom, branded verification email template
        VerifyEmail::toMailUsing(function ($notifiable, string $url) {
            return (new MailMessage)
                ->subject('🔐 One tiny step left – Verify your '.config('app.name').' email')
                ->view('emails.verify-email', ['url' => $url, 'user' => $notifiable]);
        });
    }
}
