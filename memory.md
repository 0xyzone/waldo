# Project Memory & Guidelines

## Core Strict Instructions
1. **No Dummy/Temporary Data**: Never create fake, mock, dummy, or temporary records in the database for testing, seeding, or demonstration purposes. Always utilize real existing records when needed.
2. **No Test Execution**: Do not run unit, feature, or integration tests (`php artisan test`, `phpunit`, etc.) unless explicitly commanded by the user.
3. **Continuous Documentation Updates**: Whenever modifications, new features, or architectural adjustments are made to the codebase, keep this `memory.md` updated with high-level overviews and structural context.
4. **Never Use `auth()->user()`**: Never use `auth()->user()` (or `auth()->id()`) under any condition. Always use alternatives such as `Gate::allows(...)` / `Gate::denies(...)`, `Auth::id()`, or `Auth::user()` narrowed with `$user instanceof App\Models\User` to keep static analysis (Intelephense) clean.

---

## Project Overview
- **Application**: Waldo (Internal HR & Employee Management Portal)
- **Framework**: Laravel 13 with PHP 8.4
- **Admin Panel**: Filament v5 (Panel ID: `kamkaj`, Path: `/kamkaj`)
- **Styling**: TailwindCSS v4
- **Roles & Permissions**: BezhanSalleh/FilamentShield (`super_admin`, `HR`, `Finance`, `IT`, etc.)

---

## Architecture & Domain Modules

### 1. Employees & Core Management
- **Model**: `App\Models\Employee` (Primary Key: `employee_code`, non-incrementing string)
- **Statuses**: `Active`, `Inactive`, `Suspended`, `Resigned`, `Resigning This Month`, `Terminated`.
- **Tips & Financials**: `tips_status` (`Release`, `Hold`), `tips_amount` (calculated via Google Sheet formula `AE+AF` and synced back to DB), `tips_adj` (synced to Sheet col AF), `point_value`, etc.
- **Resource**: `App\Filament\Resources\Employees\EmployeeResource`
  - Table Record Actions: Compact dropdown `ActionGroup` containing View, Edit, **Suspend** (with date range, reason & attachments modal), and **Terminate** (with date & reason modal) to prevent card button overflow.

### 2. Employee Suspensions
- **Model**: `App\Models\EmployeeSuspension`
  - Fields: `employee_id` (FK to `employees.employee_code`), `start_date`, `end_date`, `reason`, `attachments` (JSON array of file paths), `status` (`active`, `completed`, `cancelled`).
  - Saved event: Sets employee `employee_status` to `Suspended` and `tips_status` to `Hold`.
- **Resource**: `App\Filament\Resources\EmployeeSuspensions\EmployeeSuspensionResource` (HR & Admin group)
  - Features: Multi-file attachments (`suspension-attachments/` on `public` disk), status filter, Uplift action.
- **Scheduler**: `CheckSuspensionStatusCommand` (`suspensions:check-status`)
  - Runs daily via `routes/console.php`.
  - Automatically marks expired suspensions (`end_date < today`) as `completed` and resets employee `employee_status` back to `Active` (leaving `tips_status` as `Hold`).

### 3. Adjustments & Financial Holds
- **Model**: `App\Models\Adjustment` / `AdjustmentResource` (Finance group).
- **Statuses**: `pending` (Amber row highlight), `approved` (Emerald row highlight), `rejected` (Red row highlight), `cancelled` (Gray row highlight).
- **Tabs**: Dedicated list view tabs for `All`, `Pending`, `Approved`, `Rejected`, and `Cancelled` with real-time count badges.

### 4. Offboarding & Leavers
- **Leavers**: `App\Models\Leaver` / `LeaverResource` (Finance group). Tracks last dates, salary holds, tips holds, CL balance publishing, and offboard action setting status to `Resigned`.
- **Terminated Employees**: `App\Models\TerminatedEmployee` / `TerminatedEmployeeResource` (Finance group). Records termination date, last working date, reason; triggers employee status to `Terminated`.

### 5. Employee API Service
- **Endpoints**:
  - `GET /api/v1/employees` (or `/api/employees`): List employees with filtering (`status`, `department_id`, `designation_id`, `gender`, `tips_status`), keyword search (`search`), sorting (`sort_by`, `sort_order`), pagination (`per_page`, `page`), or full collection fetch (`all=true`).
  - `GET /api/v1/employees/{employeeCode}` (or `/api/employees/{employeeCode}`): Fetch single employee details with all relationships.
- **Relationship Inclusions via Query Params**:
  - `include_suspensions=1`, `include_leaver=1`, `include_termination=1`, `include_adjustments=1`, or `include_all=1`.
- **Resource Transformer**: `App\Http\Resources\EmployeeResource`.
- **Controller**: `App\Http\Controllers\Api\EmployeeApiController`.

### 6. Background Commands & Integration
- `employees:sync` (Every 15 minutes) - Syncs employee records from Google Sheets.
- `biometrics:sync` (Hourly) - Syncs biometric devices/attendance allotments.
- `suspensions:check-status` (Daily) - Checks and updates suspension life-cycle statuses.

### 7. Employee Promotions
- **Model**: `App\Models\EmployeePromotion`
  - Fields: `employee_id` (FK → `employees.employee_code`), `from_department_id`, `from_designation_id`, `to_department_id`, `to_designation_id`, `promotion_date`, `acknowledged`, `acknowledged_at`, `hrms_synced`, `hrms_synced_at`, `remarks`.
  - Created event: Immediately updates `employee.department_id` / `designation_id` to new values, then dispatches `SyncPromotionToSheetJob` in background.
- **Job**: `App\Jobs\SyncPromotionToSheetJob` (queued, database driver)
  - Calls `GoogleSheetsService::syncEmployee($employee, ['department_id', 'designation_id'])`
  - Sends Filament database notification to the triggering user on completion.
- **Resource**: `App\Filament\Resources\EmployeePromotions\EmployeePromotionResource` (HR & Admin group)
  - Simple resource (ManageRecords) with modal create/edit.
  - Table Actions: **Acknowledge** (one-way, shows when not acknowledged), **Mark HRMS Synced** (reversible toggle), **Congratulation Note** (A4 letterhead print with designation rank sorting and without ref number), **Wish Card** (16:9 1080p downloadable congratulation wish card with modern minimal light-glass design, promotion dates on cards, gap-free full-height grid, single spotlight layout, official Management copy, & max 25 records chunking per card).
  - Bulk Actions: **Acknowledge Selected**, **Mark HRMS Synced**, **Unmark HRMS Synced**, **Print Congratulation Note**, **Wish Card (16:9)**, **Download Selected Excel**.
  - Toolbar Actions: **Import Excel** (`EmployeePromotionImportService`), **Download Excel** (`EmployeePromotionExportService`).
  - Filters: New Department (`to_department_id`), New Designation (`to_designation_id` dependent multi-select), Promotion Date range (`promotion_date_from`, `promotion_date_to`), Acknowledged, HRMS Synced.
  - Row colors: emerald (acknowledged + hrms_synced), amber (acknowledged only).

### 7b. Employee Transfers & Ingestion
- **Model**: `App\Models\EmployeeTransfer`
  - Fields: `employee_id`, `from_department_id`, `from_designation_id`, `to_department_id`, `to_designation_id`, `transfer_date`, `acknowledged`, `acknowledged_at`, `hrms_synced`, `hrms_synced_at`, `remarks`.
- **Resource**: `App\Filament\Resources\EmployeeTransfers\EmployeeTransferResource`
  - Toolbar Actions: **Import Excel** (`EmployeeTransferImportService`), **Download Excel** (`EmployeeTransferExportService`).
- **Import Services**:
  - `App\Services\EmployeePromotionImportService` & `App\Services\EmployeeTransferImportService`.
  - Format mirrors downloaded HRMS change-type Excel export (`username`, `start_date`, `job_title`, `division`).
  - Imports execute quietly via `withoutEvents()` and `saveQuietly()`, deliberately avoiding external Google Sheet synchronization or background worker triggers.

### 8. Reports & Department Analytics
- **Department Statistics Widget**: `App\Filament\Widgets\DepartmentEmployeeStatsWidget`
  - Renders interactive department cards on the dashboard with designation progress bars.
  - Clicking any department card opens a detail modal matching `/reports/departments/view` (average service tenure, gender distribution progress bars, searchable active employee list, print report, and role-protected Excel export).
  - **Print Report Scope Modal**: Clicking "Print Report" in the widget header opens a dedicated scope modal allowing the user to choose between printing "All Departments" or "Select Departments". Selecting specific departments reveals a searchable multi-select dropdown with checkbox toggles, live staff counters, and Select All / Clear actions.
- **Interactive Department Reports Page**: `GET /reports/departments/view` (`ReportController@departmentsView`)
- **Printable Department Reports**: `GET /reports/departments` (supports `department_id` or multi-department `department_ids`) and `GET /reports/departments/{id}/print`
- **Department Employees Excel Export**: `GET /reports/departments/{id}/export` (Protected by `HR|super_admin` role)

### 9. Candidates & Document Printing
- **Model**: `App\Models\Candidate`
- **Resource**: `App\Filament\Resources\Candidates\CandidateResource` (HR & Admin group)
- **Features**:
  - Direct row action **Print** in `CandidatesTable` opening an interactive **Print Preview Modal** (`filament.resources.candidates.print-preview-modal`).
  - Supports previewing uploaded multi-image CVs, single-page and bulk printing via in-modal iframe print engine.
  - Standalone printable route: `GET /candidates/{candidate}/print` (`CandidatePrintController@print`).

### 10. Tips Reports & HRMS Attendance Processing
- **Models**: `App\Models\TipsReport`, `App\Models\TipsReportItem`, `App\Models\TipsDepartmentMapping`, `App\Models\TipsNonEmployee`
- **Service**: `App\Services\TipsCalculationService`
- **Resource**: `App\Filament\Resources\TipsReports\TipsReportResource`
- **Attendance Excel Parser**:
  - Parses uploaded HRMS leave/attendance Excel/CSV exports with support for legacy formats and new 2-tier header formats with blank offset rows.
  - Recognizes `Missing Punch In Count` (stored in `tips_report_items.missing_punch_in_count` and displayed in the report table).
  - Explicitly prioritizes direct `Absent Days` (Col I) and `Total Leave` (Col J) values from the HRMS export.
  - Preserves backward compatibility for earlier exports summing LOP / individual leave categories.

### 11. In-App Changelog & Semantic Versioning
- **Service**: `App\Services\ChangelogService` (`CURRENT_VERSION = '2.5.0'`). Provides `getCurrentVersion()`, `getCompactVersion()` (for collapsed sidebar), `parseVersion()`, and `getNextVersion()`.
- **Page**: `App\Filament\Pages\Changelog` (`/kamkaj/changelog`).
- **Sidebar Footer**: Dynamic version pill in `KamkajPanelProvider` linking directly to `/kamkaj/changelog`, supporting dynamic major, minor, and micro/patch displays.
- **Artisan Command**: `php artisan version:bump [micro|minor|major]` (`BumpVersionCommand`).
- **Changelog File**: `CHANGELOG.md` in root adhering to Keep a Changelog specifications.

### 12. Manual Attendance Management (Roster Management)
- **Manual Attendance Staff**:
  - **Model**: `App\Models\ManualAttendanceStaff` (`manual_attendance_staff` table)
  - **Resource**: `App\Filament\Resources\ManualAttendanceStaffs\ManualAttendanceStaffResource` (Slug: `manual-attendance-staff`, Navigation Group: `Roster Management`).
  - **Purpose**: Designate employees whose monthly attendance is maintained manually in HRMS instead of biometric clocks, with active status switches, notes, and department/designation previews.
- **Monthly Manual Attendance Checklist**:
  - **Models**: `App\Models\MonthlyManualAttendance` (`monthly_manual_attendances`) & `App\Models\MonthlyManualAttendanceItem` (`monthly_manual_attendance_items`).
  - **Resource**: `App\Filament\Resources\MonthlyManualAttendances\MonthlyManualAttendanceResource` (Slug: `monthly-manual-attendances`, Navigation Group: `Roster Management`).
  - **Features**: Period-based (Month & Year) checklist automatically populated from active `ManualAttendanceStaff`. Custom interactive view page (`view-monthly-manual-attendance`) with live KPI metric cards (Total Staff, Updated in HRMS, Pending, Progress Rate), department filter pills, status switches (All, Pending, Updated), CheckboxColumn `Attendance Done` updating `updated_at_hrms` & `updated_by`, "Sync Active Staff", "Add Staff", and bulk mark actions. Row clicks on the listing table directly navigate to this checklist view (`recordUrl` & `recordAction('view_checklist')`).
- **Global Slide-Over Modals & Mobile Card Action Triggering**:
  - `Action`, `CreateAction`, `EditAction`, and `ViewAction` are globally configured in `AppServiceProvider` with `modal(true)`, `slideOver()`, and `modalWidth(Width::SevenExtraLarge)` so that every modal action across all resources and screens opens as a wide slide-over drawer instead of navigating away or popping up.
  - Slide-over modals in `theme.css` use fixed edge-anchored flex positioning with full `100dvh` viewport height, sticky headers, sticky footers, and fluid horizontal slide transitions.
  - On mobile screen sizes (< 640px), all modals display as full-width (`100vw`) and full-height (`100dvh`) edge drawers, completely eliminating centered popup dialogs.
  - Mobile card views on stacked tables (`.fi-ta-table-stacked-on-mobile > tbody > tr`) automatically delegate taps to trigger the record's primary action (`view_checklist`, `view`, or `edit`) or column action.
  - Bulk action checkboxes on mobile card view styled with unsqueezed dimensions (`1.125rem`, `flex-shrink: 0`) and stripped of redundant `"Select Record"` text labels. Pointer events on `.fi-ta-cell-label` are ignored so card taps pass cleanly through.

### 13. Filament Shield Enhanced & Granular Authorization
- **Package**: `agroezinger/filament-shield-enhanced`
- **Role Management**: Published `App\Filament\Resources\Roles\RoleResource` using `EnhancedResourcePermissionsForm::make()` and `EnhancedPagePermissionsForm::make()`.
- **Navigation Group Clustering**: Configured `group_by_navigation => true` so that all resources and pages are grouped into sub-tabs matching the panel's navigation structure (`HR & Admin`, `Roster Management`, `IT`, `Finance`, `Tips`, `Purchase & Store`, `Filament Shield`, `System Settings`).
- **Fine-Grained Custom Permissions**:
  - `HasResourceShield` on resources declaring custom actions (`EmployeeResource`, `EmployeePromotionResource`, `EmployeeTransferResource`, `SalaryIncrementRequestResource`, `NametagFineResource`, `TipsReportResource`, `UserResource`, `IdCardRequestResource`).
  - `HasPageShield` on function pages (`SsfUploadGenerator`, `Chat`, `Changelog`).
  - Custom permissions tab: `access_letters_and_templates`, `access_employee_ssf_ids`, `access_salary_calculator`, `export_department_reports`.

### 14. Unofficial NameTag Requests (Purchase & Store)
- **Models**: `App\Models\UnofficialNametagRequest` (`unofficial_nametag_requests`) & `App\Models\UnofficialNametagRequestLog` (`unofficial_nametag_request_logs`).
- **Resource**: `App\Filament\Resources\UnofficialNametagRequests\UnofficialNametagRequestResource` (Navigation Group: `Purchase & Store`, Sort: 3).
- **Core Functionality**:
  - Records requests for existing employees (`source = employee`) with database search/autofill, or external non-employee persons (`source = custom`).
  - `name_on_tag`: Captures specific display name to be physically printed on the tag.
  - `remarks`: Reason or special printing/distribution instructions.
  - Automated Action Log History: Tracks status changes, user stamps, and timestamps.

### 15. Global Datepicker Configuration (Sunday-First Calendar)
- **Framework Components**: Filament `DatePicker` and `DateTimePicker` are globally configured via `configureUsing` in `AppServiceProvider::boot()` with `firstDayOfWeek(7)` (Sunday).
- **Behavior**: All date and datetime pickers across form schemas, action modals, and table filters display calendars starting on Sunday by default without needing manual per-field settings.
- **Flatpickr Integration**: Flatpickr calendar instances in the document studio layout explicitly default `firstDayOfWeek: 0` (Sunday).

### 16. Designation Default Tips & Employee Tips Calculation
- **Designation Baseline**: `default_tips_amount` (decimal 15,2) on `designations` table, model, and form allows setting the standard baseline tips for each designation.
- **Dynamic Expected Tips in Employee Form**: When selecting a designation in `EmployeeForm` or updating `tips_adj`, the form reactively renders the expected tips amount (`designation.default_tips_amount + tips_adj`).
- **Local Persistence & Sync Decoupling**: The rendered `tips_amount` is dehydrated and saved to the local database on employee creation/update (and auto-assigned via `Employee::saving` if null). It is explicitly omitted from Google Sheets push sync (`GoogleSheetsService::$columnMap`), preserving the Google Sheet formula as the sheet's source of truth while providing expected values locally.
- **Bulk Import & Pre-filled Sample Template**:
  - `DesignationImportService::importTipsFile()`: Imports default tips values from CSV or XLSX with flexible column matching (ID, title, department, tips) and currency symbol sanitization.
  - `DesignationImportService::downloadTipsSampleTemplate()`: Generates pre-populated sample templates (CSV & XLSX) containing all existing designations, department names, and currently assigned default tips amounts.
  - `DesignationsTable`: Dedicated `Import Tips` toolbar action with sample template download buttons and overwrite toggles.

### 17. Role Management & Livewire Memory Optimization
- **Schema Scale**: The Role management schema (`RoleResource`, `EnhancedResourcePermissionsForm`, `EnhancedPagePermissionsForm`) contains over 430 granular permissions arranged across navigation groups, tabs, grids, and collapsible sections.
- **Memory Optimization**: Livewire's component state snapshotting and JSON serialization across this large schema consumes ~147MB of memory, exceeding PHP's default `128M` limit. Runtime memory has been raised to `512M` across entry points (`public/index.php`, `AppServiceProvider::boot()`, and `CreateRole` / `EditRole` page `mount()` methods).
- **Sanitized Permission Sync**: In `CreateRole::mutateFormDataBeforeCreate` and `EditRole::mutateFormDataBeforeSave`, extracted permission collections are filtered to strictly non-empty string values before executing `firstOrCreate` and `syncPermissions`.
- **Dedicated Page Routing**: Removed global `modal(true)` override on `CreateAction`/`EditAction` in `AppServiceProvider` and bound `ListRoles` CreateAction and `RoleResource` EditAction to `getUrl('create')` and `getUrl('edit', ...)` respectively, ensuring role operations are routed to dedicated pages where permission arrays are filtered out before SQL insertion.

### 18. Vite & Tailwind Build Optimization
- **Multithreading**: Removed legacy single-thread Rayon limiter (`RAYON_NUM_THREADS=1`) from `package.json`, allowing Tailwind v4's Rust compiler to utilize all available CPU threads in parallel and eliminating cross-platform shell syntax errors on Windows Command Prompt/PowerShell.
- **Build Metrics**: Disabled `reportCompressedSize` in `vite.config.js` to avoid compute-heavy gzip calculations on 30+ font binaries and CSS stylesheets during production builds.
- **Cleaned Source Scanning**: Excluded compiled storage view paths (`storage/framework/views`) from Tailwind `@source` directives in `app.css` to prevent duplicate scanning of compiled PHP view templates.
- **Performance**: Production build time reduced from ~32.16s down to ~5.89s (>5.4x faster).

### 19. User Management & Bulk Role Assignment
- **Bulk Action**: `assignRoles` in `UsersTable` allows updating roles for multiple selected users simultaneously with automatic deselection on completion.
- **Amendment Modes**:
  - `append`: Preserves existing user roles and adds the newly selected roles using Spatie's `assignRole()`.
  - `replace`: Overwrites all existing roles and assigns only the newly selected roles using `syncRoles()`.
- **Security & Authorization**: Custom permission `AssignRoles` added to `UserResource::getShieldResourcePermissions()`. The action modal prevents non-super-admin users from assigning the `super_admin` role.

### 20. Date Converter Dashboard Widget Redesign & Custom Calendar
- **Widget**: `App\Filament\Widgets\DateConverterWidget` and `resources/views/filament/widgets/date-converter-widget.blade.php`.
- **Aesthetic & Layout**: Redesigned to adhere to Waldo's "Zen Soft Tech" dark/light design system:
  - **Eliminated Double Widget Box & Corner Outlines Globally**: Uncoupled `.fi-wi-widget` from elevated card rules in `theme.css` and made all widget grid wrappers strictly transparent (`border: none`, `box-shadow: none`, `background: transparent`). This ensures custom widgets (`BirthdayListWidget`, `DateConverterWidget`, `DepartmentEmployeeStatsWidget`) render clean, single-layer `rounded-3xl` cards without any secondary outline or ghost background peeking out around the corners.
  - **Height Alignment**: Used full-height flex column stretching so Date Converter aligns top and bottom borders cleanly with sibling widgets.
  - **Custom Interactive Calendar Popover**: Replaced native browser `<input type="date">` with an Alpine.js custom calendar popover featuring Sunday-first day alignment, month/year navigation dropdowns, active date glowing pills, and "Jump to Today" shortcut.
  - **Right-Aligned Date Trigger Icon**: Repositioned the calendar icon to the trailing end of the input inside a dedicated accent pill with active hover glow.
  - **Rich Date Typography**: Replaced raw numeric date formatting with bold localized day and date text (e.g. `Tuesday, October 27, 2026`) accompanied by an ISO helper preview.
  - **Sleek Segmented Switcher**: Refined segmented tab control with active dot pulse indicators and a bidirectional "Swap" button (`⇄`) to toggle direction while carrying over converted values.
  - **Bilingual Nepali Month Selector**: Added full Nepali script month titles (e.g., `01 - Baishakh (बैशाख)`) and custom chevrons.
  - **Ambient Glowing Result Card**: Upgraded output into an ambient glowing card displaying large bold localized typography, interactive copy button with green checkmark confirmation, monospaced numeric date badge, and bilingual weekday badge.

### 21. Dashboard Operations Suite & Shield Widget Permissions
- **Widgets**:
  - `App\Filament\Widgets\WorkforceOverviewWidget` (Sort: 4, `lg: 1`): Real-time metrics for active, suspended, resigning, and tips-on-hold employees, plus male/female diversity distribution bar.
  - `App\Filament\Widgets\PendingOperationsWidget` (Sort: 5, `lg: 1`): Operational queue monitoring pending adjustments, active suspensions, and pending salary increment requests.
  - `App\Filament\Widgets\LeaversTrackerWidget` (Sort: 6, `lg: 1`): Leaver tracking for this month, salary/tips financial holds, and recent exit timeline.
  - `App\Filament\Widgets\PromotionTransferActivityWidget` (Sort: 7, `lg: 1`): Staff advancement metrics, acknowledgement rate, HRMS sync status, and recent promotion records.
- **Visuals**: All 4 widgets adhere to Waldo's "Zen Soft Tech" dark aesthetic (`rounded-3xl`, ambient blur glow, metric stat cards, and full-height alignment).
- **Filament Shield Permissions**:
  - Trait: `BezhanSalleh\FilamentShield\Traits\HasWidgetShield` attached to all widgets.
  - Registered permissions: `View:WorkforceOverviewWidget`, `View:PendingOperationsWidget`, `View:LeaversTrackerWidget`, `View:PromotionTransferActivityWidget`.

### 22. Category Resource Operations Suite (Finance, IT, Purchase & Store)
- **Widgets**:
  - `App\Filament\Widgets\FinanceOverviewWidget` (Sort: 3, `lg: 1`): Real-time financial operations tracking pending and approved adjustments counts, active salary/tips holds, monthly leavers, terminations, and pending HRMS sync.
  - `App\Filament\Widgets\ItOverviewWidget` (Sort: 4, `lg: 1`): IT & hardware systems queue tracking ID card requests across statuses (pending, designed, sent for print, done), biometric allotments/enrollments, and print reports.
  - `App\Filament\Widgets\PurchaseStoreOverviewWidget` (Sort: 5, `lg: 1`): Supply & store tracker monitoring nametag distributions this month, pending unofficial nametag requests, nametag fines amount/count, and unacknowledged fines.
- **Filament Shield Permissions**:
  - Registered permissions: `View:FinanceOverviewWidget`, `View:ItOverviewWidget`, `View:PurchaseStoreOverviewWidget`.

### 23. Universal Action Logging & Dedicated Action Logs Resource (v2.8.0)
- **Model**: `App\Models\ActionLog` (`action_logs` table)
  - Fields: `actionable_type`, `actionable_id` (string supporting both integer IDs and alphanumeric codes like `CWD650`), `user_id`, `user_name`, `action` (`created`, `updated`, `status_changed`, `deleted`), `from_status`, `to_status`, `action_description`, `changes` (JSON attribute diffs with old/new values), `created_at`.
- **Trait**: `App\Traits\HasActionLogs`
  - Attached to all Eloquent models across the application.
  - Automatically captures model creation, attribute modifications (ignoring timestamps and secret fields), status transitions, and deletions without requiring manual hooks.
- **Form Component**: `App\Filament\Components\ActionLogSection`
  - Embedded at the bottom of edit/view forms across all resources.
  - Displays a clean, collapsible "Action Log History" repeater with User, Status Set, Action Log description, and timestamp.
- **Dedicated Central Resource**: `App\Filament\Resources\ActionLogs\ActionLogResource`
  - Located under *System Settings* (Sort: 15).
  - Displays audit trail across every resource in the entire system with search, resource filtering, action type filtering, date range filtering, and a slideover modal inspector with colored attribute diff tables.

### 24. Employee SSID/SSF Public Directory UI Overhaul (v2.8.1)
- **View**: `resources/views/employees/ssid-list.blade.php` (Route: `/employee-ssids`)
- **Fixes & Enhancements**:
  - **Dark Mode Color Mismatch**: Added explicit `class="dark"` and `style="color-scheme: dark;"` to `<html>` and introduced `.directory-input` and `.directory-select` CSS tokens to prevent dark text (`#0f172a`) from rendering on dark inputs.
  - **Padding Collision Elimination**: Corrected search input padding (`padding-left: 2.75rem !important`) so the magnifying glass icon never overlaps placeholder or typed text.
  - **Modern Custom Dropdowns**: Restyled Department and Status `<select>` elements with sleek borders, custom chevron down SVG indicators, and dark-themed `<option>` popup backgrounds (`#0f172a`).
  - **Export Modal Improvements**: Unified export filter inputs and multiselect employee list with dark theme tokens and custom scrollbars.
  - **Interactive Copy Notification**: Connected `#copy-toast` floating glassmorphism banner with emerald check icon confirming copied SSID values.

### 25. Sidebar Slide Animations, Mobile Gestures & Topbar Chat Drawer (v2.8.2)
- **Sidebar Slide Animations (`resources/css/filament/kamkaj/theme.css`)**:
  - Upgraded `.fi-sidebar` with hardware-accelerated cubic-bezier transitions (`transform 320ms cubic-bezier(0.16, 1, 0.3, 1)`, `width 300ms cubic-bezier(0.16, 1, 0.3, 1)`, and `box-shadow 320ms ease`).
  - Mobile off-canvas drawer slides smoothly in and out without snappy jumps.
  - Desktop collapsible state transitions width and item labels smoothly without layout stutter.
  - Overlay `.fi-sidebar-close-overlay` enhanced with smooth opacity and `backdrop-filter: blur(8px)`.
- **Mobile Touch Screen Gestures (`resources/views/filament/mobile-sidebar-gestures.blade.php`)**:
  - Registered via `PanelsRenderHook::BODY_END` in `KamkajPanelProvider.php`.
  - Edge swipe right (`startX <= 45px`) initiates real-time touch dragging with responsive translation, proportional backdrop fade, and an orange glowing edge hint pill.
  - Swipe left when open smoothly closes the drawer with velocity and distance detection.
  - Guarded with vertical scroll lock (`absY > absX`) to prevent interfering with normal page scrolling, form inputs, or open modal windows.
- **Topbar Chat Drawer Overhaul**:
  - Replaced obstructive persistent bottom-right floating button with a top navigation icon button (`resources/views/filament/chat-topbar-button.blade.php`) featuring a real-time unread messages badge and Echo websocket listener.
  - Converted chat launcher into a full-height right-anchored slide-over drawer overlay (`resources/views/livewire/floating-chat-widget.blade.php`) with smooth backdrop blur.
  - Redesigned chat action icons (Reply, Forward, Forwarded indicator) using clean Heroicons across the chat widget.

### 26. Retirement of Dedicated Chat Page (v2.8.3)
- **Removed Dedicated Chat Page**: Removed `app/Filament/Pages/Chat.php` and its associated view `resources/views/filament/pages/chat.blade.php`.
- **Sidebar Cleanup**: Removed "Chat" from the sidebar navigation menu, giving full focus to Dashboard and domain operational groups.
- **Route & Notification Updates**: Retired route `/kamkaj/chat`. Database mentions and web push notifications now link directly to `/kamkaj` where the global drawer handles conversations.
- **Drawer Links**: Removed obsolete full-screen page toggle links from inside the chat drawer.
- **Unit Test Alignment**: Updated `tests/Unit/ShieldEnhancedPermissionsTest.php` to align with active Filament pages.

### 27. Sidebar Close Slide Animation, Modal Slide & Click-Outside, and Chat Close Fix (v2.8.4)
- **Sidebar Closing Slide Animation (`resources/css/filament/kamkaj/theme.css`)**:
  - Tailwind CSS v4 compiles `-translate-x-full` and `translate-x-0` into CSS `translate: -100% 0` and `translate: 0 0`.
  - Added dual CSS transitions on `.fi-sidebar`: `transition: translate 350ms cubic-bezier(0.16, 1, 0.3, 1), transform 350ms cubic-bezier(0.16, 1, 0.3, 1), box-shadow 350ms ease !important; will-change: translate, transform;`.
  - Explicitly styled `.fi-sidebar:not(.fi-sidebar-open)` with both `translate: -100% 0 !important; transform: translateX(-100%) !important;` so mobile drawer closes with the identical smooth slide as it opens.
- **Modal Slide Animations & Click-Outside Handling**:
  - Restored pointer events on `.fi-modal-window-ctn` (`pointer-events: auto !important; cursor: pointer;`) with child `.fi-modal-window` set to `pointer-events: auto !important; cursor: default;`.
  - Added delegated backdrop listener in `resources/views/filament/modal-click-outside.blade.php` (registered via `PanelsRenderHook::BODY_END` in `KamkajPanelProvider.php`) ensuring clicks anywhere outside the dialog window close the active modal via Alpine `$data(modal).close()`.
  - Added cubic-bezier slide transitions to all modals: centered modals slide up into place and slide down on close, and slide-over drawers smoothly slide to and from the right edge.
- **Chat Drawer Close Button Fix (`app/Livewire/FloatingChatWidget.php`)**:
  - Implemented explicit `closeWidget(): void` method setting `$this->isOpen = false` without inverting state.
  - Bound close button, backdrop, and Escape listener directly to `closeWidget()`, resolving the `@entangle('isOpen')` vs `wire:click="toggleWidget"` race condition that previously caused the drawer to toggle back open.

### 28. Navigation Crash Guard for Remote Filament Component Caches (v2.8.5)
- **Problem**: When a Filament page class (such as `App\Filament\Pages\Chat`) is deleted, remote or production environments running `php artisan filament:cache-components` continue to reference the class in `bootstrap/cache/filament/panels/kamkaj.php`. When `NavigationManager::mountNavigation()` iterates through cached pages, PHP throws a fatal error: `Class "App\Filament\Pages\Chat" not found` on every request.
- **Solution**:
  - Created a backward-compatible stub `App\Filament\Pages\Chat` extending `Filament\Pages\Page`.
  - Configured `shouldRegisterNavigation(): bool => false` so it registers no sidebar or navigation items.
  - Added redirect to `/kamkaj` on `mount()`.
  - Excluded `Chat::class` in `config/filament-shield.php` to prevent permission bloat.

### 29. Action Log Attribute Modifications (Old & New Values) Fix (v2.8.6)
- **Root Cause**: `ActionLogInfolist.php` used `TextEntry::make('changes')->formatStateUsing(...)`. In Filament v5, when state is an associative array, `TextEntry` treats it as a list of items and invokes `formatStateUsing` separately for each key-value pair. The formatter was receiving `['old' => ..., 'new' => ...]` as `$state` where `$field` was string `'old'` / `'new'` and `$val` was scalar, causing `is_array($val)` to fail and rendering duplicate tables showing `Field: Old | null | null` and `Field: New | null | null`.
- **Solution**:
  - Replaced `TextEntry` with `ViewEntry::make('changes')` in `ActionLogInfolist.php`.
  - Created `resources/views/filament/components/action-log-changes-table.blade.php`: renders a unified, beautiful comparison table showing the actual field names with old and new values, boolean true/false badges, null labels, numbers, and formatted dates.
  - Embedded `action-log-changes-table` into `ActionLogSection`'s repeater schema, allowing users to see field diffs directly within individual resource view/edit forms.
  - Enhanced `HasActionLogs::bootHasActionLogs()` updating hook to properly normalize `DateTimeInterface` instances and strict boolean comparisons.

### 30. Mobile Sidebar Gestures & Tactile Edge Pull Tab (v2.8.7)
- **Problem**: Opening the sidebar on mobile was difficult and took excessive effort. The swipe edge threshold was constrained to only 45px, touches over tables or links were blocked by aggressive interactive element filters, any vertical drift over 8px killed the gesture, and CSS `!important` rules on `.fi-sidebar:not(.fi-sidebar-open)` prevented inline translation styles from updating the sidebar position in real time.
- **Solution**:
  - **Tactile Edge Pull Tab**: Added an orange floating pull tab button (`#mobile-edge-handle`) on the left screen edge that opens the sidebar with a tap or live drag.
  - **Lower Friction & Wider Zone**: Broadened edge swipe threshold to 80px (or 25% of viewport width), reduced initiation trigger to 5px, and removed restrictive filters so swipes over tables, cards, and links initiate immediately.
  - **Real-Time Live Dragging**: Added `.fi-sidebar-dragging` to remove CSS transitions while moving and used `.style.setProperty('translate', ..., 'important')` to override stylesheet rules, providing smooth 1:1 finger tracking.
  - **W3C Pointer Events**: Upgraded gesture listeners to Pointer Events API with touch fallback for universal cross-device responsiveness.

### 31. Human-Readable Entity Resolution for Action Log Foreign Key Values (v2.8.8)
- **Problem**: Modifying foreign key fields (e.g. `designation_id` from 44 to 33) displayed raw numeric IDs in action logs, forcing users to guess which department, designation, employee, or user was affected.
- **Solution**:
  - **`App\Services\ActionLogValueResolver`**: Service mapping `designation_id`, `department_id`, `employee_id`, `user_id`, `candidate_id`, `letter_template_id`, and generic BelongsTo relationships to their human-readable names with per-request in-memory lookup caching.
  - **Enhanced Diff Table (`action-log-changes-table.blade.php`)**: Displays resolved entity names (e.g. "GRA → Driver") with subtle `#ID` badges, and strips trailing `_id` from field column labels (e.g. "Designation" instead of "Designation Id").
  - **Descriptive Action Summaries**: `HasActionLogs` updating event generates human-readable entity change summaries (e.g. "Updated: Designation (GRA → Driver)") rather than raw attribute keys.

### 32. Mobile Screen Touch Blocking by Backdrop Overlay Fix (v2.8.9)
- **Problem**: When tapping or clicking anywhere on mobile screens, a translucent black backdrop overlay with blur (`.fi-sidebar-close-overlay`) appeared, intercepting all clicks and preventing interaction with cards, buttons, tables, and links.
- **Root Cause**:
  - The swipe open gesture listener had an overly broad 80px threshold and a 5px drag trigger. Any regular tap on the left side of the mobile viewport with minimal finger jitter was classified as a drag gesture, forcing `display: block !important` and `pointer-events: auto !important` on `.fi-sidebar-close-overlay`.
  - When the gesture aborted, `cleanupStyles()` removed inline `display`, wiping out Alpine's `display: none` style while `$store.sidebar.isOpen` remained `false`. This left the overlay permanently rendered by default CSS stylesheet rules (`position: fixed; inset: 0; z-index: 30; background-color: rgba(...)`), blocking subsequent screen clicks.
- **Solution**:
  - **CSS Overlay Isolation (`theme.css`)**: Added `.fi-layout:not(:has(.fi-sidebar.fi-sidebar-open)):not(:has(.fi-sidebar.fi-sidebar-dragging)) .fi-sidebar-close-overlay` with `display: none !important; pointer-events: none !important; opacity: 0 !important; visibility: hidden !important` so the overlay can never display or capture pointer events unless the sidebar is open or actively dragging.
  - **Alpine Store Synchronization (`mobile-sidebar-gestures.blade.php`)**: Added a reactive `Alpine.effect` watcher that guarantees the overlay is explicitly hidden whenever `$store.sidebar.isOpen` is `false`, and only made visible when the sidebar is open or actively being dragged.
  - **Gesture Gate Precision**: Restricted open swipe detection strictly to within 25px of the viewport edge (or `#mobile-edge-handle`), increased horizontal trigger to 14px with dominant directional filtering (`absX >= absY * 1.3`), and excluded interactive buttons/links, ensuring standard taps anywhere on the screen pass directly through without interference.

### 33. Click-Outside Sidebar Dismissal & Enhanced Gesture Responsiveness (v2.8.10)
- **Problem**:
  - The mobile sidebar did not dismiss when clicking elsewhere on the screen (such as topbar or content outside the sidebar).
  - Edge gestures were excessively constricted to a 25px sliver and excluded elements like buttons, making swipe-to-open hard to trigger.
- **Solution**:
  - **Capture-Phase Click-Outside Dismissal (`mobile-sidebar-gestures.blade.php`)**: Added a global capture-phase click listener that intercepts any click outside `.fi-sidebar` when open and immediately closes the sidebar (`store.close()`), guaranteeing reliable one-tap dismissal anywhere on the screen.
  - **Refined Swipe Initiation (`mobile-sidebar-gestures.blade.php`)**: Expanded edge initiation zone to a natural 45-60px margin (or `#mobile-edge-handle`), lowered movement threshold to 10px, and restricted filtering strictly to form text inputs so edge swipes initiate effortlessly across headers, cards, and page elements.
  - **Auto-Hide Edge Pull Handle (`theme.css`)**: Added `.fi-layout:has(.fi-sidebar.fi-sidebar-open) #mobile-edge-handle` to slide and fade the handle out of view while the sidebar is open.

### 34. Chat UI Modernization, Jitter-Free Alignment & Real-Time Performance (v2.8.11)
- **Problem**:
  - The chat feed felt cramped and congested.
  - Message bubble alignment was irregular, sender names stretched containers, timestamps created awkward gaps, and hover action buttons sat in the same flex row, causing visible layout jitter when hovering messages.
  - Redundant Echo channel events triggered concurrent Livewire requests causing noticeable UI flickering. Sending messages had noticeable lag due to sequential client-to-server rounds.
- **Solution**:
  - **Natural Layout & Alignments (`floating-chat-widget.blade.php`)**: Restructured message feed with balanced widths (`max-w-[84%] sm:max-w-[76%]`), distinct bubble tail corners (`rounded-br-xs` for outgoing, `rounded-bl-xs` for incoming), inline floating timestamps (`float-right`), and clean separation between sender and receiver bubbles.
  - **Zero Jitter Floating Capsule (`floating-chat-widget.blade.php`)**: Moved quick-reaction emojis and message action buttons (reply, forward, pin, delete) into an anchored floating capsule above the message bubble on hover, completely preventing layout shifts.
  - **Modern Date Dividers & De-congested State**: Added elegant date separator chips ('Today', 'Yesterday', formatted dates) and styled deleted messages as subtle dashed border pills.
  - **Anti-Flicker & Realtime Responsiveness**: Deduplicated Echo channel listeners, debounced status and reaction updates, and implemented instantaneous 0ms client-side textarea reset on send.
  - **Sleek Pill Composer**: Modernized the bottom input form into a unified rounded-2xl island with glowing gradient send button, smooth auto-resizing, and quick attachment/mic controls.

### 35. Compact Chat Bubbles & Morphing Dynamic Composer (v2.8.12)
- **Problem**:
  - Chat bubbles had excessive padding and rendered unexpectedly large (102px high for single mentions like `@all` and `@test`), leaving massive empty orange boxes.
  - The message composer area was congested with redundant buttons (separate mic button on the left, Enter mode toggle button on the right, and send button).
- **Solution**:
  - **Compact Message Layout (`floating-chat-widget.blade.php`)**: Reduced bubble padding to `px-2.5 py-1.5`, removed `whitespace-pre-wrap` template newline artifacts, and switched from `float-right` to inline flex wrapping (`flex flex-wrap items-baseline gap-x-2`), cutting single mention/short message bubble height from 102px down to 33px.
  - **Morphing Action Button**: Replaced duplicate buttons with a unified dynamic action button on the far right. Displays a microphone icon when the textarea is empty, and automatically morphs into a glowing send button as soon as text is typed or an attachment is attached.
  - **De-congested Composer Row**: Removed the standalone Enter mode toggle button and left-side mic button, centering the auto-growing input with paperclip attachment and group mention controls.

### 36. Chat Performance Acceleration, Message Pagination & Context Menu Actions (v2.8.13)
- **Problem**:
  - Chat was loading slowly and actions took too long because `User::unreadMessagesCount()` and conversation list ran N+1 database queries across all conversations on every page load and Livewire request.
  - The message query fetched the complete chat history without pagination, inflating Livewire JSON payloads and DOM size.
  - Every message bubble rendered 16+ buttons with full dropdown state in a hover pill container, causing layout jitter, high DOM node count, and accidental triggers on touch screens.
- **Solution**:
  - **Single SQL Query Unread Counts (`User.php`, `FloatingChatWidget.php`)**: Replaced iterative queries with a single indexed SQL join in `unreadMessagesCount()` and batch pre-computed unread counts grouped by conversation ID before rendering the conversation list.
  - **Message Limit & Dynamic Pagination**: Limited active message feed loading to the latest 50 messages (`->latest('id')->take(50)->get()->reverse()->values()`) with an inline "Load earlier messages" action.
  - **Secondary-Click & 2-Second Mobile Long-Press Context Menu (`floating-chat-widget.blade.php`)**:
    - Completely removed the hover action pill from message bubbles.
    - Added an Alpine context menu triggered via secondary mouse click (`@contextmenu.prevent="openContextMenu($event, msg)"`) on desktop or a 2-second press (`@touchstart`, `@touchend`, `@touchmove` with >8px cancel check and `navigator.vibrate(35)`) on mobile devices.
    - Clamped menu positioning within chat bounds and included emoji reaction shortcuts, reply, forward, copy, pin, and delete options.
  - **In-Memory Caching (`Message.php`)**: Memoized regex parsing for `@mentions` and message delivery statuses to avoid repetitive database and regex computation per message.
  - **Self-Event Socket Filter**: Prevented redundant Livewire full-page re-renders when the current authenticated user initiates reactions or message deletions.

### 37. App-Wide Page Load Acceleration, Socket Timeout Elimination & Desktop Context Menu Fix (v2.8.14)
- **Problem**:
  - Entire application rendered sluggishly on every page transition. `WebsocketStatusIndicator` performed synchronous network socket checks to `127.0.0.1:8080` with dual 0.8s blocking connection timeouts whenever Reverb was not running, introducing a forced 1.6-second delay on every HTTP request.
  - `FloatingChatWidget` was rendered in full (all 3,400 lines of Blade HTML and all conversation queries) on every page load even when the chat drawer was closed (`isOpen === false`).
  - The chat context menu was not triggering on desktop right-click:
    - CSS `transform: translate-x-0` on the drawer panel caused `position: fixed` elements to be positioned relative to the drawer panel rather than the window, pushing the context menu ~1500px offscreen to the right on desktop monitors.
    - Blade `@js()` inside HTML event attributes generated unescaped double quotes, corrupting the attribute string and causing Alpine JavaScript syntax errors.
- **Solution**:
  - **Socket Check Optimization (`WebsocketStatusIndicator.php`)**: Cached Reverb socket status for 30s (`Cache::remember('reverb_status_check', 30, ...)`) and reduced probe timeout to 0.1s, immediately cutting 1.6+ seconds of latency off every page load in the app.
  - **Lazy-Loaded Chat Drawer (`FloatingChatWidget.php`, `floating-chat-widget.blade.php`)**: Added `@if ($isOpen)` around drawer markup and short-circuited `getConversations()` and `getMessagesProperty()` when closed. Closed chat now executes 0 queries and outputs 0 DOM nodes.
  - **Desktop Context Menu Coordinates & Anchoring**:
    - Anchored context menu with `absolute` positioning relative to `drawerPanel` (`clientX - panelRect.left`, `clientY - panelRect.top`), with boundary clamping ensuring it opens right under the cursor on all screen sizes.
    - Eliminated inline `@js()` double-quote syntax conflicts by passing scalar IDs and extracting text via DOM lookup on copy.

### 38. Instant Bottom Chat Loading, Sticky Date Headers, Waveform Voice Player & Changelog Guard (v2.8.15)
- **Problem**:
  - Opening a chat caused it to scroll visibly and slowly from top to bottom instead of loading instantly pinned at the bottom.
  - Date dividers were static, scrolling off the screen rather than staying pinned to the top while reading messages in that date range.
  - The voice note player UI was completely blank/broken, showing no media controls or seek bar, and failing to play audio.
  - Accessing the `/kamkaj/changelog` page resulted in a fatal 500 error (`TypeError: htmlspecialchars(): Argument #1 ($string) must be of type string, array given`) due to array-formatted highlights in `ChangelogService`.
- **Solution**:
  - **Instant Bottom Chat Loading (`floating-chat-widget.blade.php`)**: Removed the `scroll-smooth` Tailwind utility from `floatingFeed` and updated Alpine's `scrollToBottom(smooth = false)` method and event hooks (`floating-conversation-changed`, `scroll-floating-chat`, and conversation/open watchers) to jump directly to `scrollTop = scrollHeight` without delay or visible top-down animation.
  - **Sticky Date Range Headers (`floating-chat-widget.blade.php`)**:
    - Grouped messages collection by date (`$messages->groupBy(...)`).
    - Wrapped each date group into a relative `.date-group` container with a sticky `top-0 z-20` date pill. As a result, the active date remains pinned to the top of the chat view during scrolling and is naturally displaced when another date range enters the viewport.
  - **Interactive Waveform Voice Player (`floating-chat-widget.blade.php`)**:
    - Restored the voice player Alpine component definition with direct SVG play/pause controls (eliminating `<template x-if>` tag dropping).
    - Seeded deterministic, natural human-speech waveform bar visualization based on message ID, supplemented by `AudioContext` PCM decode analysis.
    - Implemented interactive waveform seeking (`@click.stop="handleBarClick($event)"`), synchronized elapsed/duration time display, and speed cycling (`1x`, `1.5x`, `2x`).
  - **Changelog TypeError Guard (`changelog.blade.php`)**: Updated the changelog Blade view to safely check whether `$release['highlights']` is a string or array, rendering release descriptions and formatting array highlights with clean bullet points.

### 39. Topbar Chat Drawer Toggle Binding, Livewire Single-Root Fix & Gesture Aria-Hidden Removal (v2.8.16)
- **Problem**:
  - Clicking the chat icon in the topbar did nothing; the slide-over chat modal failed to open.
  - In `floating-chat-widget.blade.php`, `<script>` tags were positioned before the root `<div>`, creating multiple root elements in Livewire 3 and breaking `$wire` method bindings.
  - `FloatingChatWidget` lacked Livewire `#[On]` event listener attributes for `toggle-floating-chat`, `open-floating-chat`, and `close-floating-chat`.
  - The browser console reported an accessibility warning: `Blocked aria-hidden on an element because its descendant retained focus` due to `aria-hidden="true"` on `#mobile-sidebar-gesture-root` containing the focusable `#mobile-edge-handle` button.
- **Solution**:
  - **Livewire 3 Single-Root Structure (`floating-chat-widget.blade.php`)**: Moved `<script>` tags inside the component's single root `<div>`, restoring `$wire` reactivity and Livewire DOM reconciliation.
  - **Livewire Event Listeners (`FloatingChatWidget.php`, `chat-topbar-button.blade.php`)**:
    - Added `#[On('toggle-floating-chat')]` to `toggleWidget()`, `#[On('open-floating-chat')]` to `openWidget()`, and `#[On('close-floating-chat')]` to `closeWidget()`.
    - Enhanced topbar chat button to dual-dispatch to both the native window event and the Livewire client event bus (`window.Livewire.dispatch('toggle-floating-chat')`).
  - **Resolved Console Accessibility Warning (`mobile-sidebar-gestures.blade.php`)**: Removed `aria-hidden="true"` from `#mobile-sidebar-gesture-root`.

### 40. Topbar Chat Drawer Instant Slideover & Alpine Event Race Fix (v2.8.17)
- **Problem**:
  - Clicking the chat icon in the topbar still failed to open the slide-over chat modal.
  - The drawer root container had a hardcoded inline `style="display: none;"` in `floating-chat-widget.blade.php`, which prevented Alpine's `x-show="isOpen"` transition from displaying the drawer.
  - A race condition existed where dual-dispatching both `window.dispatchEvent` and `window.Livewire.dispatch('toggle-floating-chat')` caused Livewire to invoke both `openWidget()` and `toggleWidget()` in the same request batch, immediately toggling `isOpen` back to `false` and closing the drawer.
- **Solution**:
  - **Removed Hardcoded Inline Style (`floating-chat-widget.blade.php`)**: Removed `style="display: none;"` from the drawer container, allowing Alpine's `x-show="isOpen"` and `x-cloak` to control visibility smoothly without inline style overrides.
  - **Eliminated Dispatch Race Condition (`chat-topbar-button.blade.php`)**: Kept clean single-dispatch `window.dispatchEvent(new CustomEvent('toggle-floating-chat'))` on the topbar button, allowing Alpine to toggle `isOpen` instantly with 0ms latency and notify Livewire via `$wire.openWidget()` / `$wire.closeWidget()`.
  - **Synchronized Livewire State (`FloatingChatWidget.php`)**: Removed redundant `#[On('toggle-floating-chat')]` from `toggleWidget()` to prevent double-execution, while maintaining clean `#[On('open-floating-chat')]` and `#[On('close-floating-chat')]` handlers and resetting modal states reliably.

### 42. Royalty Bonus Management Module (v2.9.0)
- **Problem & Requirements**:
  - Need for monthly royalty bonus calculation and distribution sheets based on employee designations, attendance records, and performance appraisal percentage deductions.
  - Eligible employees include `Active`, `Resigning This Month`, and `Suspended` employees. Resigned, terminated, and inactive staff must be excluded.
  - Designation royalty bonus configuration: User specifies `royalty_annual_budget`. The system must automatically determine:
    - Monthly Max Payout = `ceil((annual_budget / 12) / 100) * 100` (e.g., 8333.33 -> 8400).
    - Monthly Min Payout = `monthly_max_payout / 2`.
  - Excel file uploads when generating reports: Attendance summary (Absent Days, Late In / Early Out, Missing Thumbs) and Performance Deduction % report.
  - Deduction rules: Performance deduction applied to baseline max payout first, followed by attendance deductions (absent flat/per-day penalties, grace thresholds for late/early and missing biometric thumbs).
  - Payout floor: Net payout floored at Monthly Min Payout unless disabled in settings.
  - Dedicated Exempt Staff master list and interactive per-report toggle granting 100% max payout without deductions.
  - Audit validation & lock with one-click unlock capability.
  - OpenSpout Excel export and A4 landscape printable payout sheets with signatures matching Tips styling.
- **Solution**:
  - **Database Migrations & Models**:
    - `designations`: Added `royalty_annual_budget`, `royalty_monthly_max`, and `royalty_monthly_min` with automatic lifecycle calculation.
    - `royalty_exempt_employees`: Master list of exempt employees referencing `employees.employee_code`.
    - `royalty_reports`: Stores report period, cutoff date, uploaded file paths, status (`draft`, `generated`, `validated`), totals, and validator timestamps.
    - `royalty_report_items`: Stores per-employee payout breakdown, attendance counts, performance %, total deductions, and net payout.
  - **Calculation Engine (`RoyaltyCalculationService.php`)**:
    - High-performance Excel/CSV readers for attendance and performance files with flexible column header matching.
    - Full deduction pipeline with minimum floor enforcement and fast recalculation.
    - OpenSpout streaming Excel export (`exportExcel()`).
  - **Filament Resources & Pages**:
    - `RoyaltyReportResource` (`ListRoyaltyReports`, `CreateRoyaltyReport`, `EditRoyaltyReport`, `ViewRoyaltyReport`).
    - `ViewRoyaltyReport`: Summary stats cards, department tabs, interactive table with instant exemption toggle, and header actions (Validate & Lock, Unlock, Recalculate, Download Excel, Print).
    - `RoyaltyExemptEmployeeResource`: Manage exempt employees master list.
    - `ManageRoyaltyBonusSettings`: Global settings page for absent, late/early, missing thumb rules, and floor protection.
  - **Print Layout (`royalty/print.blade.php`, `RoyaltyReportPrintController.php`)**:
    - Professional A4 landscape payout sheets with department filter, attendance/deduction columns, net payout highlights, and HR/Finance/Management signature blocks.

### 43. Royalty Held Balances Ledger & Annual Merit Release (v2.9.1)
- **Problem & Requirements**:
  - Need to track cumulative held royalty bonus amounts for employees who were suspended or had their bonuses held across monthly reports.
  - Requirement to view the detailed month-by-month historical list of what amount was held in what month for any employee.
  - Ability for management to release held amounts (full release or partial release based on merit points collected during the year, typically executed in December), with justification notes and audit logging.
  - Requirement for the attendance file upload logic in Royalty Bonus to match the exact same HRMS file uploaded in the Tips module.
  - Requirement for a sample performance percentage deduction Excel template.
- **Solution**:
  - **Database Migration & Models (`RoyaltyHeldRelease.php`, `RoyaltyReportItem.php`)**:
    - Added `payout_status` (`Release`, `Hold`) and `held_reason` to `royalty_report_items`. Suspended staff automatically default to `Hold`.
    - Created `royalty_held_releases` table tracking disbursements with `amount`, `merit_points`, `release_date`, `notes`, and `released_by`.
    - Added `royaltyReportItems` and `royaltyHeldReleases` relationships to `Employee`.
  - **Royalty Held Balances Resource (`RoyaltyHeldBalanceResource.php`)**:
    - Placed under `Royalty Bonus Management`.
    - Lists all employees with held bonuses, displaying Total Held, Total Released, Remaining Balance, and count of held months.
    - View page (`ViewRoyaltyHeldBalance.php`, `view-royalty-held-balance.blade.php`) shows profile banner, 4 stat cards, full month-by-month breakdown of held bonuses, and historical release transactions with revert capability.
    - "Release Held Amount" modal action allows full or partial merit-based disbursement.
  - **HRMS Attendance Parser Compatibility (`RoyaltyCalculationService.php`)**:
    - Enhanced `parseAttendanceFile()` to match `TipsCalculationService::parseHrmsFile()` with two-row category/header detection, LOP/absent used balance summing, and punch counts.
  - **Performance Upload Sample File**:
    - Generated sample Excel template at `public/samples/royalty_performance_deduction_sample.xlsx` and dynamic download endpoint (`/royalty/samples/performance-deduction`).
    - Added direct download link in `RoyaltyReportForm.php` helper text.

### 44. Streamlined 3-Column Performance Deduction Upload & Deduction List Scoping (v2.9.2)
- **Problem & Requirements**:
  - The user requested the performance deduction upload file to strictly have only 3 columns: `Employee Code`, `Percentage` (e.g. `10%` or `10`), and `Remarks`.
  - The deduction must strictly apply ONLY to the uploaded list. Any eligible active employee not listed in the file must receive 0% deduction.
  - The downloadable sample Excel template must reflect this exact 3-column format.
- **Solution**:
  - **3-Column Sample Template Generation (`RoyaltyCalculationService.php`, `public/samples/royalty_performance_deduction_sample.xlsx`)**:
    - Standardized `downloadPerformanceSample()` and regenerated physical sample spreadsheet with headers `['Employee Code', 'Percentage', 'Remarks']`.
    - Updated `RoyaltyReportForm.php` helper text with direct sample download link highlighting the 3 required columns and scope behavior.
  - **Flexible 3-Column Parser (`parsePerformanceFile()`)**:
    - Enhanced parser to identify Employee Code, Percentage (`percentage`, `deduction`, `number of percentage`, `perf %`, etc.), and Remarks (`remarks`, `reason`, `notes`, etc.) with positional fallbacks `[0 => Code, 1 => Percentage, 2 => Remarks]`.
    - Returns structured array `array<string, array{percent: float, remarks: ?string}>`.
  - **Strict Deduction Scoping (`generate()`)**:
    - Configured report generator so `$perfInfo = $performanceData[$code] ?? null`. If an employee code is not present in the uploaded performance file, their performance deduction percent strictly defaults to `0.0%` and remarks to `null`.
    - Deduced remarks from the uploaded file are saved directly into `royalty_report_items.remarks` and displayed in the Filament table with hover tooltips.
  - **Database Attribute Harmonization**:
    - Updated report viewing and print export queries to match exact database column names (`department`, `designation`, `performance_deduction_percent`, `performance_deduction_amount`) and added backward-compatible accessors to `RoyaltyReportItem`.

### 45. Designation Royalty Bonus Calculation Toggle & Settings Page Manager (v2.9.3)
- **Problem & Requirements**:
  - Need for a toggle option on designations to determine whether that designation is to be calculated in Royalty Bonus management.
  - Ability to manage this designation eligibility both directly from the Designations table and from the Royalty Bonus Settings page.
  - Report calculation engine must only include employees whose designations have this toggle enabled.
- **Solution**:
  - **Database & Model (`designations.is_royalty_eligible`, `Designation.php`)**:
    - Created migration `2026_10_29_171500_add_is_royalty_eligible_to_designations_table.php` adding boolean column `is_royalty_eligible` (default `false`).
    - Added `is_royalty_eligible` to `$fillable`, boolean cast, and query scope `scopeRoyaltyEligible()`.
  - **Designations Table & Form Integration (`DesignationsTable.php`, `DesignationForm.php`)**:
    - Added `ToggleColumn::make('is_royalty_eligible')` labeled "Royalty Bonus" with sorting and alignment, plus `TernaryFilter` for quick status filtering.
    - Added "Include in Royalty Bonus Calculation" toggle to `DesignationForm` under the Royalty Bonus Configuration section.
  - **Royalty Settings Designation Manager (`ManageRoyaltyBonusSettings.php`, `manage-royalty-bonus-settings.blade.php`)**:
    - Added interactive designation manager with search bar, department dropdown filter, status filter (All, Eligible, Excluded), and bulk enable/disable actions.
    - Integrated real-time Livewire toggle switches (`toggleDesignation()`) for 1-click status updating with instant toast notifications.
    - Added summary stats displaying total eligible designations and cumulative monthly max budget.
  - **Calculation Engine Filtering (`RoyaltyCalculationService.php`)**:
    - Updated `generate()` to filter employees with `whereHas('designation', fn ($q) => $q->where('is_royalty_eligible', true))`, ensuring only staff with eligible designations are calculated in royalty bonus monthly reports.

### 46. Sticky Sidebar Resource Menu Search with Real-Time Filtering (v2.9.4)
- **Problem & Requirements**:
  - The application has accumulated dozens of resource modules and menu groups, making manual navigation slow and tedious.
  - User requested a sticky search bar at the top of the sidebar navigation to quickly filter resource menus.
  - The search bar must stick to the top when scrolling down the sidebar.
  - When typing, menu items and groups in the sidebar must filter in real time to show only matching results.
  - If no matching resource menu is found, an empty-state message indicating no resource menu is available must be displayed.
- **Solution**:
  - **Render Hook Integration (`app/Providers/Filament/KamkajPanelProvider.php`)**:
    - Registered `PanelsRenderHook::SIDEBAR_NAV_START` to render `filament.components.sidebar-search`.
  - **Sticky Component UI (`resources/views/filament/components/sidebar-search.blade.php`)**:
    - Placed directly inside `.fi-sidebar-nav` right above navigation groups.
    - Uses `sticky -top-8 z-20 -mx-2 px-2 pb-2.5 pt-1.5 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-b border-gray-200/70 dark:border-white/10` to remain pinned to the top as users scroll through lengthy menus.
  - **Zero-Latency Client-Side DOM Filtering (`Alpine.js - sidebarMenuSearch`)**:
    - Scans `.fi-sidebar-item` labels and `.fi-sidebar-group` headers on input.
    - Hides non-matching items and empty groups while preserving parent groups that contain at least one match.
    - Temporarily auto-expands collapsed parent groups when a child item matches, restoring their original state when search is cleared.
  - **Empty-State Feedback & Reset**:
    - Renders an interactive empty state card when 0 results match: `No resource menu found for "<query>"` with an instant "Clear search" button.
  - **Keyboard Shortcuts & Collapsed Sidebar Mode**:
    - Added global shortcut `Ctrl+K` / `⌘K` to focus the search bar from anywhere in the panel, `Esc` to clear, and `Enter` to navigate directly to the first visible result.
    - When the desktop sidebar is collapsed (`$store.sidebar.isOpen === false`), displays a compact search icon button that expands the sidebar and focuses the input.

### 47. Search Icon Alignment Fix, 12-Month Join Date Tenure Budget & Royalty Balance Overview (v2.9.5)
- **Problem & Requirements**:
  - The search icon in both the sidebar search bar and the royalty bonus settings page was not properly aligned (hidden under input background due to missing z-index and DOM position).
  - In Royalty Bonus, each employee's join date determines their total budget for a 12-month tenure starting from their joining date.
  - A Balance Overview page was needed for the generated data to see how much budget is remaining after the calculations.
- **Solution**:
  - **Search Icon Realignment (`sidebar-search.blade.php`, `manage-royalty-bonus-settings.blade.php`, `royalty-balance-overview.blade.php`)**:
    - Wrapped magnifying glass SVG in `pointer-events-none absolute inset-y-0 left-0 z-10 flex items-center pl-3 text-gray-400 dark:text-gray-500`, guaranteeing perfect vertical centering and elevation above input backgrounds.
  - **12-Month Join Date Tenure Calculation Engine (`RoyaltyCalculationService.php`)**:
    - Created `calculateTenureCycle(?string $rawJoinDate, ?Carbon $referenceDate = null)` to map any reference date to the employee's personal 12-month tenure cycle (Tenure Year, Start Date, End Date, and Tenure Month 1-12) calculated from `join_date_formatted`.
  - **Database & Model Fields (`add_tenure_and_budget_balance_to_royalty_report_items_table.php`, `RoyaltyReportItem.php`)**:
    - Added columns: `join_date`, `tenure_year`, `tenure_start`, `tenure_end`, `tenure_month`, `starting_tenure_budget`, `consumed_tenure_budget`, and `remaining_budget`.
  - **Tenure Budget Capping (`generate()`, `recalculateItem()`)**:
    - Queries previous payouts in the same 12-month tenure cycle.
    - Caps proposed monthly payouts so the employee never exceeds their total 12-month tenure budget, updating `consumed_tenure_budget` and `remaining_budget` with automated audit remarks.
  - **Royalty Budget Balance Overview Module (`RoyaltyBalanceOverview.php`, `royalty-balance-overview.blade.php`)**:
    - Dedicated management page under `Royalty Bonus Management` (slug: `/royalty-bonus/balance-overview`, icon: `Heroicon::Scale`).
    - 4 KPI Stat Summary Cards: Total 12-Mo Budget, Total Utilized, Total Remaining Budget, and Overall Utilization %.
    - Multi-filter bar: Search input with aligned icon, Report scope selector (Cumulative 12-Month Balances vs. individual reports), Department filter, and Budget status pill toggles (`All`, `Healthy`, `Low Budget <20%`, `Exhausted`).
    - Interactive data table showing Join Date, 12-Mo Tenure Cycle, 12-Mo Budget, Utilized, Remaining Budget, visual usage progress bar, and status badge.
    - Interactive slide-over modal detailing the employee's month-by-month calculation breakdown across reports in the current 12-month tenure cycle.
    - Export to Excel feature via `RoyaltyReportPrintController::exportBalanceOverview()`.
  - **Report Table & Print Enhancements (`ViewRoyaltyReport.php`, `print.blade.php`)**:
    - Added `Join Date`, `Tenure Period`, and `Remaining Budget` columns to `ViewRoyaltyReport`.
    - Added "Balance Overview" header action button linking directly to the Balance Overview page.

### 48. Full-Screen Split Studio Layout & Zero-Scroll UX for Royalty Settings (v2.9.6)
- **Problem & Requirements**:
  - The Royalty Bonus Settings page had artificial width limits (`max-w-5xl`) and vertically stacked deduction form cards, forcing users to scroll past ~1500px of content just to access the designations table and save button.
  - User requested the settings page be full screen, the layout be much more convenient to eliminate excessive vertical scrolling, and the UI be more interesting, modern, and engaging.
- **Solution**:
  - **Full-Screen Width Studio (`ManageRoyaltyBonusSettings.php`, `manage-royalty-bonus-settings.blade.php`)**:
    - Added `getMaxContentWidth(): ?string { return 'full'; }` to the page class and replaced the narrow centered container with `w-full space-y-5`, taking full advantage of widescreen monitors.
  - **Side-by-Side Split Studio**:
    - Structured the page into a 2-column layout:
      - **Left Console (col-span-5)**: Compact Deduction Policy console containing Absent Days, Late In & Early Out, Missing Biometrics (Thumb), and Guaranteed Minimum Floor Protection, with an independent scroll container and sticky "Save Rules" triggers.
      - **Right Console (col-span-7)**: Designation Participation Matrix featuring live search, department selector, status tabs (`All`, `Eligible`, `Excluded`), bulk enable/disable actions, and a table with sticky headers and internal scroll container (`max-h-[580px]`).
    - Both consoles sit side-by-side above the fold, completely eliminating vertical page scrolling.
  - **Segmented View Mode Switcher**:
    - Added view tabs (`Split Studio`, `Designations Only`, `Rules Only`) controlled by Livewire property `public string $viewMode = 'split'`. Allows users to expand the designation table or deduction cards to 100% full width on demand.
  - **1-Click Policy Presets**:
    - Added `applyPreset(string $preset)` with `⚡ Standard`, `🛡️ Strict`, and `🌿 Lenient` triggers that populate balanced deductions, grace thresholds, and floor rules in 1 click.
  - **Executive KPI Dashboard**:
    - Added 4 real-time stat cards in the header strip: Total Roles, Eligible Roles with live percentage pill, Monthly Max Pool Cap, and Guaranteed Floor status.
  - **Refined Aesthetics & Ergonomics**:
    - Cleaned up currency prefixes (`Rs.`) to avoid overlaps, polished icon avatars, and added animated Livewire toggle switches.

### 49. Input Icon/Prefix Padding Fix & Live Eligible/Excluded Role Counts in Royalty Settings (v2.9.7)
- **Problem & Requirements**:
  - Global `padding: 0.55rem 0.875rem !important;` on standalone inputs in `resources/css/filament/kamkaj/theme.css` was overriding Tailwind `pl-8` / `pl-9` classes, causing:
    1. The magnifying glass search icon in the sidebar search bar to overlap with `"Search menus & resources..."`.
    2. The `Rs.` symbol in the Royalty Bonus Settings penalty fields to be hidden/overlapped behind the numeric field values (`500.00`, `100.00`).
    3. The magnifying glass search icon in `"Search designation title..."` to overlap with its placeholder.
  - The Eligible and Excluded counts were not displayed on the Status Filter tabs (`Eligible` and `Excluded` buttons lacked counts) or in the Excluded KPI / matrix badges on the Royalty Bonus Settings page.
- **Solution**:
  - **Theme CSS Rule Refinement (`resources/css/filament/kamkaj/theme.css`)**:
    - Replaced blanket `padding: 0.55rem 0.875rem !important;` on standalone inputs with directional padding rules guarded by `:not([class*="pl-"])`, `:not([class*="pr-"])`, and `:not([class*="py-"])`, and rebuilt Vite assets (`npm run build`).
  - **Explicit Input Padding & Prefix Z-Index (`sidebar-search.blade.php`, `manage-royalty-bonus-settings.blade.php`, `royalty-balance-overview.blade.php`)**:
    - Added explicit inline `style="padding-left: ... !important;"` alongside `!pl-9` / `!pl-10` classes on search inputs and `Rs.` penalty inputs, and added `z-10` to `Rs.` prefix spans so icons and currency prefixes always have clean visual separation from values and placeholders.
  - **Live Eligible & Excluded Counts (`ManageRoyaltyBonusSettings.php`, `manage-royalty-bonus-settings.blade.php`)**:
    - Added `getExcludedDesignationsCountProperty()`, `getExcludedPercentageProperty()`, `getScopedAllCountProperty()`, `getScopedEligibleCountProperty()`, and `getScopedExcludedCountProperty()`.
    - Displayed Eligible and Excluded counts in the Status Filter Tabs (`All (92)`, `Eligible (1)`, `Excluded (91)`), Top KPI Summary strip (added dedicated `Excluded Roles` card with percentage), Designation Eligibility Matrix header badges (`X Eligible`, `Y Excluded`), and table footer summary.

### 50. Royalty Reports Schema Fix (`notes`, `total_payout`, `total_deductions`) & Generation Sync (v2.9.8)
- **Problem & Requirements**:
  - Creating a Royalty Bonus report threw `SQLSTATE[42S22]: Column not found: 1054 Unknown column 'notes' in 'field list'` because `RoyaltyReportForm` included `Textarea::make('notes')` and `ViewRoyaltyReport` / `RoyaltyReportsTable` referenced `total_payout` and `total_deductions`, which were missing from the `royalty_reports` table.
- **Solution**:
  - **Migration (`2026_10_30_111748_add_notes_and_totals_to_royalty_reports_table.php`)**:
    - Added `notes` (`text`, nullable), `total_payout` (`decimal(14, 2)`), and `total_deductions` (`decimal(14, 2)`) to `royalty_reports`.
  - **Model & Calculation Service (`RoyaltyReport.php`, `RoyaltyCalculationService.php`, `ViewRoyaltyReport.php`)**:
    - Added `notes`, `total_payout`, and `total_deductions` to `RoyaltyReport::$fillable` and `casts()`.
    - Updated `RoyaltyCalculationService::generate()` to persist `status = 'generated'`, `total_payout`, and `total_deductions` on the `RoyaltyReport` record after generating items.
    - Updated `ViewRoyaltyReport::toggleExempt()` to call `recalculateItem()` so 12-month tenure balances and report totals remain in sync.

### 51. Net Missing Thumb Count Formula (`Missing Thumb − Absent Days`) (v2.9.9)
- **Problem & Requirements**:
  - In HRMS attendance exports, absent days are also counted inside the raw `Missing Punch In Count` column, causing employees who were absent to have those absent days counted again under `Missing Thumb Count`.
  - User requested that `missing_thumb_count` be calculated as `missing_thumb_count - absent_count`.
- **Solution**:
  - **Attendance File Parser (`RoyaltyCalculationService::parseAttendanceFile()`)**:
    - Computed `$netMissingThumbCount = max(0, (int) round($missingPunchIn - $cleanAbsentDays))` so absent days are subtracted from raw missing punch counts before applying the Missing Thumb grace threshold and penalty.
  - **UI & Tooltips (`manage-royalty-bonus-settings.blade.php`, `ViewRoyaltyReport.php`)**:
    - Updated description and column tooltip to document `Missing Thumb − Absent Days`.

### 52. Royalty Print Sheet Last-Page-Only Totals Row (v2.9.10)
- **Problem & Requirements**:
  - In `resources/views/royalty/print.blade.php`, the `TOTAL` summary row was wrapped in `<tfoot>`, causing browsers (`display: table-footer-group`) to repeat the totals row at the bottom of every printed page.
  - User requested that the totals row appear only on the last page.
- **Solution**:
  - Moved the `TOTAL` summary `<tr>` inside the end of `<tbody>` and added `table.sheet-table tfoot { display: table-row-group !important; }` inside `@media print` so the totals row renders only once at the very end of the table on the final page.

### 53. Inline Designation Annual Budget Editor in Royalty Bonus Settings (v2.9.11)
- **Problem & Requirements**:
  - User requested the ability to enter/update the Annual Budget for any designation directly from the Royalty Bonus Settings page without navigating away to individual Designation edit pages.
- **Solution**:
  - Added `updateDesignationBudget(int $id, mixed $amount)` to `ManageRoyaltyBonusSettings.php`.
  - Replaced the static Annual Budget cell in `manage-royalty-bonus-settings.blade.php` with an inline `Rs.` number input (`wire:change="updateDesignationBudget(...)"`, `x-on:keydown.enter.prevent="$el.blur()"`), which automatically triggers `Designation::saving` to recalculate `royalty_monthly_max` and `royalty_monthly_min` and refreshes the table and pool KPIs live.

### 54. Collapsed-by-Default Action Log Entries with Summary Heading Rows (v2.9.12)
- **Problem & Requirements**:
  - Action log entries inside `ActionLogSection` had empty repeater headers and were expanded by default, taking up excessive vertical space and showing blank bars when collapsed.
  - User requested that each action log entry have a clear summary row in its heading so it is informative even when collapsed, and that all action log entries be collapsed by default.
- **Solution**:
  - Updated `ActionLogSection::make()` (`app/Filament/Components/ActionLogSection.php`) with `->collapsed()`, `->truncateItemLabel(false)`, and `->itemLabel(fn (array $state, $container): HtmlString => self::formatItemLabel($state, $container?->getRecord()))`.
  - `formatItemLabel()` renders a full-width flex row displaying a color-coded status/action badge, bold action log brief (`action_description`), field diff count pill, user attribution (`by <user_name>`), and right-aligned timestamp.
  - Standardized `IdCardRequestForm` and `UnofficialNametagRequestForm` to use `ActionLogSection::make('actionLogs')`.

### 55. Independent Per-Employee Royalty Payout Status (`royalty_status`) (v2.9.13)
- **Problem & Requirements**:
  - Previously, `RoyaltyCalculationService::generate()` set an employee's Royalty Bonus `payout_status` to `Hold` if `$employee->tips_status === 'Hold'` or `$employee->employee_status === 'Suspended'`.
  - User clarified that Royalty Payout Status is NOT linked with `tips_status` or `employee_status`, and must be independently handled for every employee via a dedicated `royalty_status` (`Release`/`Hold`) field on each Employee profile as well as per-employee toggling inside Royalty Reports.
- **Solution**:
  - **Migration (`2026_10_30_124624_add_royalty_status_to_employees_table.php`)**: Added `royalty_status` (`string(20)`, default `'Release'`) to `employees`.
  - **Employee Resource (`Employee.php`, `EmployeeForm.php`, `EmployeesTable.php`, `EmployeeExportService.php`)**: Added `royalty_status` to `$fillable`, `EmployeeForm` (`Royalty Status` select with `Release`/`Hold`), `EmployeesTable` (`Royalty` badge + `Release Royalty` / `Hold Royalty` bulk actions), and `EmployeeExportService`.
  - **Royalty Calculation & Report Toggle (`RoyaltyCalculationService.php`, `ViewRoyaltyReport.php`)**: Removed `tips_status` and `employee_status` checks from `RoyaltyCalculationService::generate()`. New report items derive their initial `payout_status` solely from `$employee->royalty_status`, existing report item statuses are preserved across recalculations, and `ViewRoyaltyReport::togglePayoutStatus()` syncs the toggled `Release`/`Hold` state back to the employee's `royalty_status`.

### 56. Selected Employee Profile Summary Card in Employee Suspension Form (v2.9.14)
- **Problem & Requirements**:
  - User requested a brief summary of the selected employee's information to be displayed when selecting an employee on the Employee Suspension create and edit pages/modals.
- **Solution**:
  - Updated `EmployeeSuspensionForm::configure()` (`app/Filament/Resources/EmployeeSuspensions/Schemas/EmployeeSuspensionForm.php`) to include a reactive `Selected Employee Profile` section (`visible` when `employee_id` is filled) displaying **Employee Code**, **Full Name**, **Department**, **Designation**, **Employee Status**, **Tips Status**, **Join Date**, and **Contact Number**, and made the `employee_id` `Select` field `->live()`.

### 57. Employee Suspension Deduction Rule in Royalty Bonus Settings & Calculation Engine (v2.9.15)
- **Problem & Requirements**:
  - User requested an additional deduction rule in Royalty Bonus Settings so that if an employee was suspended in the report's billing month (determined from `EmployeeSuspension` records where `start_date` falls in that month/year, ignoring `cancelled` records), a fixed configurable deduction amount (`Rs.`) is deducted once from their monthly Royalty Bonus.
- **Solution**:
  - **Migration (`2026_10_30_140124_add_suspension_fields_to_royalty_report_items_table.php`)**: Added `suspension_count` and `suspension_deduction_amount` to `royalty_report_items`.
  - **Settings Studio (`ManageRoyaltyBonusSettings.php`, `manage-royalty-bonus-settings.blade.php`)**: Added `royalty_suspension_amount` (`AppSetting` key `royalty_suspension_amount`, default `'1000.00'`) and an **Employee Suspension Policy** card in the Deduction Rules console.
  - **Calculation Engine (`RoyaltyCalculationService.php`)**: Preloads `EmployeeSuspension` records (`status != 'cancelled'`) with `start_date` between the start and end of the report's Billing Month & Year, applies the fixed `suspension_amount` deduction once when `suspension_count > 0`, and displays `Susp. Ded.` across `ViewRoyaltyReport`, `resources/views/royalty/print.blade.php`, and Excel exports.

### 58. Print Layout Formatting & High-Contrast Table Borders for Royalty Payout Sheet (v2.9.16)
- **Problem & Requirements**:
  - When printing the Royalty Bonus payout sheet, the rightmost columns (such as Signature and Net Payout) were getting cut off or not printing properly, and table border lines were either faint or completely omitted by browsers.
- **Solution**:
  - In `resources/views/royalty/print.blade.php`:
    - Set `@page { size: A4 landscape; margin: 6mm 6mm; }` to maximize horizontal printable area.
    - Added `-webkit-print-color-adjust: exact !important` and `print-color-adjust: exact !important` across `*`, `body`, and `@media print`.
    - Enforced explicit solid black borders (`border: 1px solid #000 !important; border-collapse: collapse !important;`) on table elements.
    - Tuned column width percentages so all 16 columns sum to 100% and fit cleanly with compact 9.5px font and 3px padding.

### 59. Print Sheet Margin Safety, Center Alignment & Removal of Signature Column (v2.9.17)
- **Problem & Requirements**:
  - Edge cut-off on physical paper prints due to tight margins, text was too small, financial deduction columns were right-aligned instead of centered, and signature column was not needed.
- **Solution**:
  - In `resources/views/royalty/print.blade.php`:
    - Adjusted `@page` margins to `12mm 10mm` so hardware printer non-printable margins never clip table borders.
    - Removed the Signature column completely across table headers, rows, and totals.
    - Center-aligned `Max Payout`, `Attn Ded.`, `Susp. Ded.`, `Perf Ded.`, `Total Ded.`, and `Net Payout`.
    - Increased text sizing to 10.5px (and 12px for meta/header info) with 5px vertical padding for sharper readability.

### 62. Fix Alpine Search Syntax Error & Add Department Error Report Image Upload for Tips Reports (v2.9.25)
- **Problem & Requirements**:
  - The browser console showed an Alpine expression error: `Uncaught SyntaxError: Invalid or unexpected token` evaluating expression `'"' + query + '"'`.
  - User requested a new image upload option in Tips Reports where an error report image from the department can be uploaded.
  - The attached image must be clearly displayed in the **Adjustments & Errors** page of the Tips Reports view.
- **Solution**:
  - In `resources/views/filament/components/sidebar-search.blade.php`:
    - Replaced the nested escaped double quotes string `x-text="'\"' + query + '\"'"` with `&ldquo;<span ... x-text="query"></span>&rdquo;`, fixing the Alpine.js evaluator parser error.
  - In `database/migrations/2026_11_01_135955_add_department_error_image_to_tips_reports_table.php` & `app/Models/TipsReport.php`:
    - Added `department_error_image_path` column to `tips_reports` table.
  - In `app/Filament/Resources/TipsReports/Schemas/TipsReportForm.php`:
    - Added `FileUpload::make('department_error_image_path')` under Step 1 with `image()`, `imageEditor()`, `openable()`, and `downloadable()` for convenient upload during report creation and editing.
  - In `app/Filament/Resources/TipsReports/Pages/ViewTipsReport.php` & `view-tips-report.blade.php`:
    - Added an interactive attachment preview card under the **Company Error Penalty Deductions** section in the **Adjustments & Errors** tab.
    - Integrated a click-to-enlarge full-screen lightbox modal preview, download button, full-window view, update action modal, and remove confirmation action.

### 61. Three-Tier Financial Summary Card in Royalty Bonus Print Header (v2.9.24)
- **Problem & Requirements**:
  - In the Royalty Bonus print sheet header area, the user requested that total payout be broken down into 3 distinct layers:
    1. `Total Payout W/o Deductions:`
    2. `Total Deductions:`
    3. `Total Payout:`
  - Kept in a dedicated styled container beside the existing metadata (Payout Period, Cutoff Date, and Total Staff).
- **Solution**:
  - In `resources/views/royalty/print.blade.php`:
    - Updated `.header-meta-box` into a flex layout separating `.meta-primary-info` (Payout Period, Cutoff Date, Eligible Staff count) from `.meta-financial-summary`.
    - Rendered 3 stacked layers:
      - `Total Payout W/o Deductions`: sum of `monthly_max_payout`.
      - `Total Deductions`: sum of `total_deduction_amount` (accented with `.text-red`).
      - `Total Payout`: sum of `final_payout` (accented with `.text-green` and bold).
    - Formatted with tabular numbers (`tabular-nums`) and clean borders.

- **Problem & Requirements**:
  - Held balances were not being populated for employees who had bonus deductions because `RoyaltyHeldBalanceResource` was querying only `payout_status = 'Hold'`.
  - When an employee has deductions, the difference between `Monthly Max Payout` and `Final Net Payout` (honoring the monthly minimum floor threshold) represents the withheld/deducted bonus amount that should be tracked in held balances and available for release.
  - User requested both held balance print sheets (individual employee breakdown statement and summary of all held balances) along with a print sheet for the Royalty Budget Balance Overview resource (`/kamkaj/royalty-bonus/balance-overview`).
  - Accessing the Held Balances print sheet threw `BadMethodCallException: Call to undefined method App\Models\Employee::royaltyReleases()`.
  - User requested removal of the Status column from the held balances print file, and adding a Designation filter to the Royalty Bonus print file alongside department filters.
  - Accessing the Royalty Budget Balance Overview print view threw `ErrorException: Undefined array key "joining_date"`.
  - User requested removal of the Status column from the Royalty Budget Balance Overview print file.
  - The footer totals row was repeating across every printed page in Balance Overview and Held sheets, and the typography used harsh monospace fonts instead of clean sans-serif.
- **Solution**:
  - Added `royaltyReleases()` `HasMany` relation alias on `App\Models\Employee` mapping to `RoyaltyHeldRelease` (v2.9.19).
  - Removed Status column from `print-held-balances-list.blade.php` and `print-held-balance.blade.php` (v2.9.20).
  - Added `Filter Designation` dropdown to `resources/views/royalty/print.blade.php` and handled `designation` query parameter in `RoyaltyReportPrintController@printReport` with scoped options and dynamic header subtitle updates (v2.9.20).
  - Updated `print-balance-overview.blade.php` to use `join_date` and `tenure_start` / `tenure_end` matching `RoyaltyCalculationService::getBalanceOverviewRecords()` schema (v2.9.21).
  - Removed Status column from `print-balance-overview.blade.php` (v2.9.22).
  - Configured `tfoot { display: table-row-group !important; }` in print media across `print-balance-overview.blade.php`, `print-held-balances-list.blade.php`, and `print-held-balance.blade.php` so totals appear only at the end on the last page. Replaced monospace font classes with clean, modern sans-serif typography (`-apple-system, Segoe UI, Roboto`) and `tabular-nums` for numeric alignment (v2.9.23).
  - **Held Balance Calculation & Query Logic (`RoyaltyHeldBalanceResource.php`, `ViewRoyaltyHeldBalance.php`, `view-royalty-held-balance.blade.php`)**:
    - Updated query filters across the resource table and detail view to include items where `payout_status = 'Hold'` OR `(monthly_max_payout - final_payout) > 0`.
    - Calculated `total_held` as `$item->payout_status === 'Hold' ? $item->monthly_max_payout : max(0, $item->monthly_max_payout - $item->final_payout)`, respecting the monthly minimum floor threshold protection.
    - Updated the breakdown table on the View page with badges for `Payout Held` vs `Deducted (Max - Floor)`.
  - **Individual Employee Held Balance Print Sheet (`resources/views/royalty/print-held-balance.blade.php`, `RoyaltyReportPrintController@printEmployeeHeldBalance`)**:
    - Added row action `Print Sheet` in the table and header action in the View page pointing to `/royalty/held-balances/{employee}/print`.
    - Formatted official A4 portrait statement with employee metadata, summary KPI cards, itemized monthly deduction breakdown, disbursement records, and authorization signatures.
  - **All Held Balances List Print Sheet (`resources/views/royalty/print-held-balances-list.blade.php`, `RoyaltyReportPrintController@printHeldBalancesList`)**:
    - Added header action `Print Held Balances Sheet` in `ListRoyaltyHeldBalances` pointing to `/royalty/held-balances/print`.
    - Generates a printable table of all employees with held balances, departments, total held, released, remaining balance, and status badges.
  - **Royalty Budget Balance Overview Print Sheet (`resources/views/royalty/print-balance-overview.blade.php`, `RoyaltyReportPrintController@printBalanceOverview`, `royalty-balance-overview.blade.php`)**:
    - Added `Print Sheet` button on the Balance Overview page opening `/royalty/balance-overview/print` in a new tab.
    - Generates an A4 landscape print-ready sheet with total budget, consumed, remaining metrics, and 12-month tenure tracking across all active staff.

### 63. Dynamic Resource Navigation Badges for Pending Actions & Acknowledgements (v2.9.26)
- **Problem & Requirements**:
  - Operators and managers lacked instant visibility from the Filament sidebar regarding pending actions requiring attention, such as HR/Finance acknowledgements, uncompleted biometrics, pending requests/fines, and active suspensions.
  - User requested appropriate badges with live counts in resource navigation without making assumptions, inspecting actual database schemas and statuses.
- **Solution**:
  - Implemented `getNavigationBadge()`, `getNavigationBadgeColor()`, and `getNavigationBadgeTooltip()` across 14 Filament resources:
    - **SalaryIncrementRequestResource**: `where('hr_acknowledged', false)->orWhere('finance_acknowledged', false)` (`warning`, "Pending HR or Finance Acknowledgements").
    - **NametagFineResource**: `where('acknowledged', false)->orWhere('finance_acknowledged', false)` (`warning`, "Pending HR or Finance Acknowledgements").
    - **AdjustmentResource**: `where('status', 'pending')` (`warning`, "Pending Adjustments").
    - **TipsAdjustmentResource**: `where('status', 'pending')` (`warning`, "Pending Tips Adjustments").
    - **CandidateResource**: `where('status', 'pending')` (`warning`, "Pending Candidates").
    - **BiometricAllotmentResource**: `where('status', 'Not Done Yet')` (`danger`, "Biometric Allotment Not Done Yet").
    - **NametagDistributionResource**: `where('status', 'Pending')` (`warning`, "Pending NameTag Distributions").
    - **EmployeeSuspensionResource**: `where('status', 'active')` (`danger`, "Active Employee Suspensions").
    - **EmployeePromotionResource**: `where('acknowledged', false)->orWhere('hrms_synced', false)` (`warning`, "Pending Acknowledgement or HRMS Sync").
    - **EmployeeTransferResource**: `where('acknowledged', false)->orWhere('hrms_synced', false)` (`warning`, "Pending Acknowledgement or HRMS Sync").
    - **IdCardRequestResource**: `where('status', 'pending')` (`warning`, "Pending ID Card Requests").
    - **UnofficialNametagRequestResource**: `where('status', 'pending')` (`warning`, "Pending Unofficial NameTag Requests").
    - **LeaverResource**: `where('offboarded', false)` (`danger`, "Pending Offboarding").
    - **ScheduleRunResource**: `where('status', 'failed')` (`danger`, "Failed Schedule Runs").
  - Badges automatically hide when the count is 0.

### 64. Full Email Address Copy on Click in Employee Directory (v2.9.27)
- **Problem & Requirements**:
  - In `EmployeesTable.php`, the employee email was truncated with `limit(15)` for display compactness.
  - When users clicked to copy the email, either custom Alpine handlers or standard column state only had access to the truncated string, failing to copy the complete address.
- **Solution**:
  - Added the email column to `EmployeesTable.php` with native `copyable()`, `copyableState(fn (Employee $record): ?string => $record->email)`, `copyMessage('Email copied!')`, and `tooltip(fn (Employee $record): ?string => $record->email)`.
  - While display remains neatly capped at 15 characters, clicking copies the full raw email string to the clipboard and shows a confirmation toast.

### 65. NameTag Returns Resource under Purchase & Store (v2.10.0)
- **Problem & Requirements**:
  - The Purchase & Store department needed a dedicated module to record and manage physical nametag returns from employees (due to resignation, transfer, replacement, or condition damage).
- **Solution**:
  - **Migration & Database**: Created `nametag_returns` table with `employee_id` (FK to `employees.employee_code`), `return_date`, `condition` (`Good`, `Damaged`, `Lost`), `remarks`, and `received_by` (FK to `users`).
  - **Model**: Created `NametagReturn` model with `BelongsTo` employee and receiver relationships, `HasActionLogs` trait, and added `nametagReturns()` relation to `Employee`.
  - **Filament Resource (`NametagReturnResource`)**: Placed in the `Purchase & Store` navigation group (sort order 4) with `Heroicon::OutlinedArrowUturnLeft`.
  - **Form Schema**: Added live employee preview card (Name, Code, Department, Designation), employee selector, return date picker, condition selector, and remarks textarea.
  - **Table Schema**: Received by, Code, Name, Department, Designation, Return Date, inline condition changer, condition color borders, condition tabs (All, Good, Damaged, Lost) with count badges, and filters.
  - **Dashboard Hub Widget**: Added shortcut button in `PurchaseStoreOverviewWidget`.
  - **Shield & Security**: Generated `NametagReturnPolicy` and permissions.

### 66. HRMS Import Compatibility for Promotions & Transfers Exports (v2.10.1)
- **Problem & Requirements**:
  - The Excel (.xlsx) files downloaded for HRMS import in Promotions and Transfers had extra/ghost row errors during import in the HRMS software.
  - The underlying template had data validation rules extending all the way down to row 1,048,576 (`D2:D1048576`, `F2:F1048576`, etc.) and a stray cursor selection box (`activeCell="K4"`), causing strict HRMS parsers to process hundreds of thousands of empty lines or fail with coordinate mismatches.
- **Solution**:
  - In `EmployeePromotionExportService.php` and `EmployeeTransferExportService.php`, clamped the data validation ranges to the exact populated records (`D2:D{totalRows}`) and reset the active cell selection to `A2` (or `A1` when empty).

### 67. Shield Role Permissions Validation Collision Fix (v2.10.2)
- **Problem & Requirements**:
  - Updating or toggling permissions for the Employee section in Shield Roles threw validation error: `The selected resource permissions employee is invalid.`
  - `RoyaltyHeldBalanceResource` was also backed by `Employee::class`. Because Filament Shield Enhanced generates CheckboxList fields based on `Str::snake(class_basename($resourceClass::getModel()))`, both resources mapped to `resource_permissions_employee`.
  - The field options for `resource_permissions_employee` were being overwritten by `RoyaltyHeldBalanceResource` permissions, so submitting employee actions like `Onboard:Employee` or `Suspend:Employee` was rejected by Laravel's `in:` rule.
- **Solution**:
  - Created `App\Models\RoyaltyHeldBalance` extending `Employee` with `$table = 'employees'`.
  - Pointed `RoyaltyHeldBalanceResource` to `RoyaltyHeldBalance::class`.
  - Generated dedicated Shield policy (`RoyaltyHeldBalancePolicy`) and synced permissions.
  - Both resources now maintain distinct fields: `resource_permissions_employee` and `resource_permissions_royalty_held_balance`.

### 68. Cage Department Tips Collection Report Image Support (v2.10.3)
- **Problem & Requirements**:
  - User requested an upload field in Tips Reports for an image provided by the Cage Department about the monthly tips collection report (holding data on tips collected across various departments).
  - The upload field must be placed to the left of the department error report image upload field.
  - The uploaded image must be displayed on the View Tips Report page with preview, enlargement, and management capabilities.
- **Solution**:
  - **Migration**: Added `cage_tips_report_image_path` to `tips_reports` table.
  - **Model**: Added `cage_tips_report_image_path` to `$fillable` in `TipsReport.php`.
  - **Form Schema**: Placed `FileUpload::make('cage_tips_report_image_path')` on the left side of `department_error_image_path` in Step 1 of `TipsReportForm.php`.
  - **View Page**: Added `uploadCageTipsReportImageAction()` and `removeCageTipsReportImage()` methods in `ViewTipsReport.php`.
  - **Blade Template**: Added quick trigger link in the Actual Total Collection KPI card and an interactive Sky/Blue-themed attachment card in `view-tips-report.blade.php` with full-screen lightbox preview and download support.

### 69. Dynamic Default Promotion Date Calculation (v2.10.4)
- **Problem & Requirements**:
  - In Employee Promotions, creating a new promotion record required setting a default promotion date based on the 15th cutoff:
    - If today < 15th of current month: Default to 1st of current month.
    - If today >= 15th of current month: Default to 1st of next month.
- **Solution**:
  - In `EmployeePromotionForm.php`, updated `DatePicker::make('promotion_date')->default(...)` using Carbon's `$today->day < 15 ? $today->copy()->startOfMonth()->toDateString() : $today->copy()->addMonthNoOverflow()->startOfMonth()->toDateString()`.

### 70. Department Collections Summary Print (v2.10.5)
- **Problem & Requirements**:
  - Requested a dedicated summary print for collections data from chips and cash collection entries showing department names and their totals only.
- **Solution**:
  - **Blade View (`resources/views/tips/print-collections-summary.blade.php`)**: Clean portrait A4 layout presenting department names and total amounts, grand total, metadata strip, and three-tier signature blocks (Prepared, Checked, Approved By).
  - **Controller (`TipsReportPrintController.php`)**: Added `printCollectionsSummary()` calculating individual department total collections (chips + cash) and overall sum.
  - **Routes (`routes/web.php`)**: Registered named route `tips.reports.print-collections-summary`.
  - **UI Integration (`ViewTipsReport.php` & `view-tips-report.blade.php`)**: Added "Print Collections" header action and quick inline "Print Summary" link within the Actual Total Collection KPI card.

### 71. Tips Totals Sheet Landscape Orientation (v2.10.6)
- **Problem & Requirements**:
  - The Tips Amount Summary (Totals) print sheet (`print-totals.blade.php`) was defaulting to portrait in print dialogs.
- **Solution**:
  - Updated both global `@page` and `@media print` `@page` settings to `size: A4 landscape;` in `resources/views/tips/print-totals.blade.php`.

### 72. Side-by-Side Collapsible Report Attachment Cards (v2.10.7)
- **Problem & Requirements**:
  - User requested the uploaded report images (Cage Department tips collection report and Department error report) to be rendered side-by-side with collapsible panels.
- **Solution**:
  - In `resources/views/filament/resources/tips-reports/pages/view-tips-report.blade.php`, organized both uploaded report attachments into a responsive 2-column grid (`grid-cols-1 lg:grid-cols-2`).
  - Added Alpine.js collapse controls (`x-data="{ collapsed: false, expanded: false }"`, `x-collapse`) allowing users to easily toggle card visibility.

### 73. Multi-Image Upload & Gallery for Department Error Reports (v2.10.8)
- **Problem & Requirements**:
  - User requested to upload multiple images in the Department Error Report image upload field and display them as a gallery in the Tips Report view page.
- **Solution**:
  - **Migration**: Altered `department_error_image_path` in `tips_reports` from `VARCHAR(255)` to `TEXT`.
  - **Model (`TipsReport.php`)**: Added `departmentErrorImagePath()` `Attribute` cast normalizing both JSON arrays and legacy single-string values to arrays.
  - **Form & View Action**: Enabled `->multiple()`, `->reorderable()`, `->appendFiles()`, and `->panelLayout('grid')` in `TipsReportForm.php` and `ViewTipsReport.php`, and updated `removeDepartmentErrorImage(?int $index = null)` for individual or bulk deletion.
  - **Gallery UI**: Updated `view-tips-report.blade.php` to display Department Error Report images in a responsive gallery grid with an interactive Previous/Next lightbox modal.

### 74. Additional Attachments & Unified Collapsible Attachments Section (v2.10.9)
- **Problem & Requirements**:
  - User requested another multi-image upload field for additional attachments (e.g., adjustment requests) displayed alongside Cage Report and Department Error Reports, with all attachment cards merged into one entirely collapsible, clean, responsive section.
- **Solution**:
  - **Migration & Model**: Added `additional_attachments` (`TEXT`, cast as `array`) to `tips_reports` and `TipsReport.php`.
  - **Form & View Actions**: Added `additional_attachments` multi-image `FileUpload` in `TipsReportForm.php`, plus `uploadAdditionalAttachmentsAction()` and `removeAdditionalAttachment()` in `ViewTipsReport.php`.
  - **Unified Collapsible UI**: Merged all three attachment panels into one collapsible container in `view-tips-report.blade.php` with a responsive 1/2/3-column grid, quick-upload header buttons, and full lightbox gallery support.

### 75. Resource-to-Letter Template Linking & One-Click Letter Generation (v2.11.0)
- **Problem & Requirements**:
  - User requested a "Create Letter" button on Promotions, Transfers, Leavers, and Terminated Employees records, plus a System Settings page to link a Letter Studio template to each resource and auto-populate record-specific variables.
- **Solution**:
  - **Settings Page (`ManageLetterTemplateSettings.php`)**: Placed under `System Settings` using `AppSetting` keys (`letter_template_promotion_id`, `letter_template_transfer_id`, `letter_template_leaver_id`, `letter_template_terminated_id`) with Shield permissions.
  - **Row Action (`CreateRecordLetterAction.php`)**: Added to all 4 resource tables; opens `/letters/generate` in a new tab with `template_id`, `employee_code`, `source_type`, and `source_id` (or shows a warning notification if unlinked).
  - **Generator Pre-fill (`LetterController::generate()`, `generate.blade.php`)**: Loads the source record, pre-selects the employee, and injects/substitutes all record-specific variables.

### 76. OT Sheet Hotkey Block-Switching Performance Fix (v2.11.1)
- **Problem**: Switching OT blocks with keyboard hotkeys in `view-overtime-report.blade.php` exhibited sluggish visual feedback due to CSS/Alpine transitions, banner show/hide layout reflow above the large employee grid, O(N) hotkey matching, and per-keydown Livewire `$wire` proxy reads.
- **Solution**:
  - Removed CSS `transition` on Active Block pills and bar wrapper, added `contain: layout style`, switched radio binding to one-way `:checked` + `x-on:change`, and moved `switchedBanner` to an out-of-flow `absolute right-full` visibility/opacity toggle without `x-transition`.
  - Precomputed `comboToBlockId` map, added `if (e.repeat) return;`, replaced `$wire` modal check with `data-modal-open` dataset check, excluded non-text inputs (e.g. radio buttons) from `isTextInput`, and precomputed `$daysMeta` once per render for the `<thead>` day loop.

### 77. Consistent OT Sheet Hotkey Switching Across Livewire Morphs (v2.11.2)
- **Problem**: Switching OT blocks with hotkeys became inconsistent and sometimes required a page reload during continuous OT entry because Livewire morphs updated the inline `x-data` attribute when `$activeBlockId` changed on `saveInlineCell`, causing Alpine's `MutationObserver` to re-create `x-data` while existing child directives and keydown listeners held stale `_x_dataStack` closures, and stripping `:class` highlights on un-ignored block pills.
- **Solution**:
  - Replaced inline `x-data="{ ... }"` with a static `waldoOtReportSheet()` factory + `wire:ignore` `#ot-sheet-init-config` JSON script and `wire:key="ot-sheet-desktop"` root.
  - Added `wire:ignore` on the Active Block bar, registered/cleaned up the `window` keydown capture listener in `init()`/`destroy()`, added `[data-ot-modal], .fi-modal.fi-modal-open` live checks, marked `saveUserHotkey()` `#[Renderless]`, removed `$this->activeBlockId` overwrite in `saveInlineCell()`, and reused `$daysMeta` in `<tbody>`.

### 78. Potential Transfers Module (v2.12.0)
- **Purpose**: Tracks employees scheduled for a future department/designation transfer pending training completion (`in_training` -> `eligible` / `not_eligible` -> `transferred`) before creating an actual `EmployeeTransfer` record.
- **Database & Model (`PotentialTransfer`, `2026_11_30_140228_create_potential_transfers_table.php`)**:
  - Stores `employee_id`, snapshotted `from_department_id` / `from_designation_id`, target `to_department_id` / `to_designation_id`, optional `training_start_date` and `expected_transfer_date`, `status`, `employee_transfer_id` FK (`employee_transfers.id`), `transferred_at`, `transferred_by`, `created_by`, and `remarks`.
  - Uses `HasActionLogs` and provides `convertToTransfer(array $data)` (atomic `DB::transaction` with `lockForUpdate()`) to create a formal `EmployeeTransfer` record cleanly.
- **Filament Resource (`PotentialTransferResource` under Finance)**:
  - Features workflow tabs (`All`, `In Training`, `Eligible`, `Transferred`, `Not Eligible`), dependent Target Department/Designation filter & form selectors, `Mark Eligible`, `Not Eligible`, and `Convert to Transfer` modal actions, and Shield protection (`PotentialTransferPolicy` + `MarkEligibility` / `ConvertToTransfer` enhanced permissions).

### 79. OT Sheet Arrow Key Cell Navigation Fix (v2.12.1)
- **Problem**: Arrow keys and Enter failed to navigate between cells in `view-overtime-report.blade.php` because `moveCell()` used `this.$el.querySelector(...)` while `this.$el` inside child `<input x-on:keydown="moveCell(...)">` resolves to the `<input>` element itself.
- **Solution**: Stored `this._rootEl = this.$el` during root `init()` and queried neighbor cells from `this._rootEl || document` inside `moveCell()`.

### 80. User-Level OT Block Assignment & Access Control (v2.13.0)
- **Purpose**: Restrict OT entry blocks per user while keeping view/filter visibility of existing report totals intact.
- **Database & Models (`2026_11_30_184606_create_ot_block_user_table.php`, `OtBlock`, `User`)**: Added `ot_block_user` pivot table and centralized allowlist queries (`OtBlock::accessibleQueryFor()`, `accessibleIdsFor()`, `accessibleOptionsFor()`, `userCanAccess()`). `super_admin` (`User::isSuperAdmin()`) keeps full access to all active blocks; non-`super_admin` users are strictly limited to assigned blocks (0 assigned disables entry).
- **UI & Enforcement (`OtBlockResource`, `ViewOvertimeReport`, `view-overtime-report.blade.php`, `OvertimeEntryResource`, `ManageOvertimeEntries`, `OvertimeEntryPolicy`)**:
  - `OtBlockResource` exposes an `Assigned Users` form multi-select, `Assigned Users` badge column, and `Assign Users` table row action.
  - OT Report disables/grays out unassigned block pills, blocks hotkeys/recording for unassigned blocks, disables cell inputs when 0 blocks are assigned, scopes Cell/Adjustment entry modals and hides Remove buttons for unassigned-block entries, and restricts `OvertimeEntryResource` form/actions/policy to assigned blocks.

### 81. Per-User OT Employee & Department Exclusions / OT Settings (v2.14.0)
- **Purpose**: Allow administrators to exclude specific employees or entire departments from a user's OT Monthly Report view, OT entry forms, and daily/block-wise exports (`super_admin` is never excluded).
- **Database & Models (`2026_12_01_112355_create_ot_user_exclusions_tables.php`, `User`, `Employee`)**:
  - Added `ot_excluded_employee_user` (`user_id`, `employee_code`) and `ot_excluded_department_user` (`user_id`, `department_id`) tables.
  - `User` provides memoized `getOtDirectlyExcludedEmployeeCodes()`, `getOtExcludedDepartmentIds()`, `getEffectiveOtExcludedEmployeeCodes()`, `isEmployeeExcludedFromOt()`, and `clearOtExclusionCache()`; `Employee::scopeVisibleForOtUser()` filters queries cleanly while bypassing restrictions for `super_admin`.
- **OT Settings UI (`ManageOtSettings`, `manage-ot-settings.blade.php`)**:
  - Dedicated Filament page under **Overtime** (`overtime/settings`) protected by `HasPageShield` (`view`, `save`). Supports non-`super_admin` user selection, multi-select Employee & Department pickers, bulk paste employee code parsing (`Apply Codes` + merge on save), and quick `Edit` / `Clear` table actions.
- **Enforcement (`ViewOvertimeReport`, `OvertimeEntryResource`, `OvertimeEntryPolicy`, `OvertimeReportService`, `OvertimeReportPrintController`)**:
  - `ViewOvertimeReport` applies `visibleForOtUser()` to `getEmployeesData()`, hides excluded departments in `getDepartments()`, and rejects excluded employees in `saveInlineCell`, `openCell`, `addCellEntry`, `deleteCellEntry`, `openAdjustment`, `addAdjustmentEntry`, and `deleteAdjustmentEntry`.
  - `OvertimeEntryResource` filters `employee_id` options + validates against exclusions and scopes the table query; `OvertimeEntryPolicy` blocks `view`, `update`, and `delete` for excluded employees.
  - `OvertimeReportService::buildPeriodSummaryData()` and `OvertimeReportPrintController` apply per-user exclusions on `Print Block-wise OT` and daily Excel export while keeping finance and summary exports unfiltered.

### 82. Creator-Only OT Record Removal & Inline Confirmation (v2.14.1)
- **Purpose**: Prevent users from seeing or triggering Remove/Delete on OT entries or adjustments created by someone else, and require confirmation with immediate UI/data updates before deleting.
- **Shared Ownership Check (`User::canRemoveOtRecord()`, `OvertimeEntryPolicy::delete()`, `OvertimeEntryResource`)**: `super_admin` (`User::isSuperAdmin()`) can remove any entry; all other users can remove only entries where `created_by === auth()->id()`, the block is accessible, and the employee is not excluded.
- **OT Report Modals (`ViewOvertimeReport`, `view-overtime-report.blade.php`, `partials/confirm-remove-button.blade.php`)**: Added `can_remove` flags via `canRemoveEntryRecord()` in `getEntriesMap()` / `getAdjustmentsMap()`, enforced checks in `deleteCellEntry()` and `deleteAdjustmentEntry()`, added `wire:key` to modals and entry cards, and added inline `Remove` -> `Confirm / Cancel` confirmation that executes deletion immediately on confirm.

### 83. Pinned Right-Side Summary Columns in OT Monthly Report (v2.14.2)
- **Layout & Scroll UX (`view-overtime-report.blade.php`)**: Pinned `Normal Adj.`, `Normal (×1.5)`, `Special Adj.`, `Special (×2)`, and `Total` (`right-[318px]` down to `right-0` with fixed `82px`/`72px` widths, opaque light/dark backgrounds, and inset box-shadow dividers) so only the middle columns (`Department` and daily entry cells) scroll horizontally between left-pinned `Code`/`Name` and right-pinned totals/adjustments.
- **Keyboard Navigation (`moveCell` / `scrollCellIntoView`)**: Uses `preventScroll: true` on focus and adjusts `sheetScroller` against live sticky-left, sticky-right, and sticky-header bounding rects so arrow/Enter navigation never hides the focused day input underneath pinned columns.

### 84. OT Report Native `.xlsx` Full vs Totals Download Options (v2.15.0)
- **Header Dropdown (`ViewOvertimeReport::getHeaderActions()`)**: Converted **Download Excel** into a Filament `ActionGroup` button with **Full OT Report (.xlsx)** (`overtime.reports.export-excel`) and **Totals Only (.xlsx)** (`overtime.reports.export-totals-excel`).
- **Controllers & Native XLSX (`OvertimeReportPrintController`, `routes/web.php`)**: Added `exportTotalsExcel()` / `streamTotalsExcelForPeriod()` and unified `streamXlsxDownload()` using OpenSpout (`Options`, `Writer`, `Row::fromValuesWithStyles`). Totals export outputs 6 columns (`Employee Code`, `Name`, `Department`, `Designation`, `Normal OT (x1.5)`, `Special OT (x2)`) for non-zero employees only while respecting per-user OT Settings exclusions; Full export upgrades `streamDailyExcelForPeriod()` from `.csv` to `.xlsx`.

### 85. Compact & Minimal Sidebar Navigation (v2.15.1)
- **Change**: Tightened `.fi-sidebar-nav`, `.fi-sidebar-nav-groups`, `.fi-sidebar-group`, `.fi-sidebar-group-btn`, `.fi-sidebar-group-label`, `.fi-sidebar-group-items`, `.fi-sidebar-item-btn`, `.fi-sidebar-item-icon`, and `.fi-sidebar-footer` spacing/padding in `resources/css/filament/kamkaj/theme.css`, and aligned `.sidebar-search-container` sticky offset in `resources/views/filament/components/sidebar-search.blade.php`.

### 86. Complete Removal of Royalty Bonus System (v2.16.0)
- **Change**: Removed the entire Royalty Bonus Management module (`RoyaltyReport*`, `RoyaltyExemptEmployee*`, `RoyaltyHeldBalance*`, `RoyaltyHeldRelease`, `RoyaltyBalanceOverview`, `ManageRoyaltyBonusSettings`, `RoyaltyCalculationService`, `RoyaltyReportPrintController`, Blade views, `/royalty/*` routes, and `Royalty Bonus Management` nav group).
- **Shared Models & Schema (`2026_12_02_000633_drop_royalty_tables_and_columns.php`)**: Removed royalty fields/actions/exports from `Designation`, `Employee`, `DesignationForm`, `DesignationsTable`, `EmployeeForm`, `EmployeesTable`, and `EmployeeExportService`; dropped `royalty_held_releases`, `royalty_report_items`, `royalty_reports`, `royalty_exempt_employees`, `designations` royalty columns, and `employees.royalty_status`.

### 87. Terminated Employees Custom Action Visibility Fix (v2.16.1 - v2.16.2)
- **Problem**: `TerminatedEmployeesTable` called an undefined `canUpdate(TerminatedEmployee::class)` function on `CreateRecordLetterAction::make('terminated')`, and `markLetterPrinted` / `markLetterReleased` lacked update authorization visibility checks.
- **Solution**: Updated `createLetter`, `markLetterPrinted`, and `markLetterReleased` in `TerminatedEmployeesTable` to check `Gate::allows('update', $record)` (which cleanly delegates to `TerminatedEmployeePolicy::update` without IDE `Authenticatable::can()` warnings).

### 88. Type-Safe Auth & Gate Checks in LeaversTable (v2.16.3)
- **Change**: Replaced `auth()->user()->can('update', $record)` with `Gate::denies('update', $record)` and consolidated `Auth::user()->hasRole(['super_admin', 'HR'])` into `LeaversTable::isHrOrSuperAdmin()` (`$user instanceof User`) to eliminate Intelephense `P1013` diagnostics.

### 89. Type-Safe Auth Helper in ViewOvertimeReport (v2.16.4)
- **Change**: Added `ViewOvertimeReport::currentUser(): ?User` (`Auth::user() instanceof User`) and replaced `auth()->user()` / `auth()->id()` calls with `$this->currentUser()` and `Auth::id()` to eliminate Intelephense `Undefined method 'user'` diagnostics.

### 90. Per-User Other OT Blocks Visibility Toggle (v2.17.0)
- **Schema & Model (`2026_12_02_225543_add_can_view_other_ot_blocks_to_users_table.php`, `User`)**: Added `users.can_view_other_ot_blocks` (default `true`) and `User::canViewOtherOtBlocks()` (`super_admin` always `true`).
- **OT Settings (`ManageOtSettings`, `manage-ot-settings.blade.php`)**: Added **Allow Viewing Other Blocks Data in OT Report** toggle, synced on `save()`/`loadUserExclusions()`/`clearUserExclusions()`, included `can_view_other_ot_blocks = false` users in `getConfiguredExclusionsProperty()`, and rendered `Other Blocks: Hidden` badge.
- **OT Report View (`ViewOvertimeReport`)**: Scoped `getBlocks()`, `getEmployeesData()` (`blockId`, `otFilter`), `getEntriesMap()`, and `getAdjustmentsMap()` to `getVisibleBlockIdsForReport()` (assigned blocks only) when `! $this->canViewOtherBlocks()`.

### 91. OT Monthly Report View Performance Optimization (v2.17.1 - v2.17.2)
- **Database (`2026_12_02_230614_add_performance_indexes_to_overtime_tables.php`)**: Added composite indexes on `overtime_entries` (`ot_date`, `employee_id`, `ot_block_id` and `ot_date`, `ot_block_id`, `employee_id`) and `overtime_adjustments` (`overtime_report_id`, `employee_id`, `ot_block_id` and `overtime_report_id`, `ot_block_id`, `employee_id`).
- **Backend (`ViewOvertimeReport`)**: Replaced `whereMonth`/`whereYear` + `pluck()->whereIn()` with `whereBetween` + `whereExists`; moved grid aggregations to lean `DB::table` queries (`getEntriesMap`, `getAdjustmentsMap`) and modal details to `getEditingCellEntries()` / `getAdjustmentModalEntries()`; memoized request lookups; defaulted `$perPage` to `25`; marked `saveInlineCell()` `#[Renderless]` returning `bool`.
- **Frontend (`view-overtime-report.blade.php`)**: Replaced per-cell Alpine/Livewire listeners and input `wire:key`s with 5 delegated listeners on `<tbody>` (`contain: layout style`), added `25 / 50 / 100` `perPage` selector, and added `applyOptimisticCellUpdate()` so entered hours and row totals reflect at 0ms on blur/cell switch.

### 92. Global Dropdown Arrow Padding Fix & OT Sheet Grid UI Polish (v2.17.3 - v2.17.4)
- **Global Selects (`theme.css`)**: Used `background-color: transparent !important` on `.fi-input-wrp select`, set `background-position: right 0.75rem center !important` + `padding-right: 2.35rem !important` on `select.fi-select-input`, `.fi-select-input .fi-select-input-btn`, and standalone `select:not(.fi-input-wrp select):not([multiple])` (with `appearance: none` + custom SVG chevron), and shifted `.fi-select-input-value-remove-btn` to `inset-inline-end: 2.35rem !important`.
- **OT Sheet Grid (`theme.css`, `view-overtime-report.blade.php`)**: Excluded `[data-ot-cell]` from global standalone `input` pill borders so daily OT cells render flat and clean, added a search icon to the filter search box, and refined cell dividers.

### 93. Multi-Select Employee Status Filter in OT Monthly Report (v2.17.5)
- **Change**: Added `$employeeStatuses` (`ViewOvertimeReport`) and a multi-select checkbox dropdown (`Active`, `Inactive`, `Suspended`, `Resigned`, `Resigning This Month`, `Terminated`) in `view-overtime-report.blade.php` with `updatedEmployeeStatuses()`, `resetFilters()`, and `whereIn('employee_status', ...)` filtering.

### 94. Leave Impersonation on Deactivated Account Screen (v2.17.6)
- **Cause**: Impersonating a deactivated user redirected `/kamkaj` via `EnsureUserIsActive` to the standalone `auth.deactivated` Blade page outside Filament's layout, hiding the `filament-impersonate` banner and leaving only `Check Status` and `Sign Out`.
- **Fix (`AccountDeactivatedController`, `deactivated.blade.php`, `EnsureUserIsActive`)**: Passed `$isImpersonating` / `$impersonator` from `STS\FilamentImpersonate\Facades\Impersonation` to `resources/views/auth/deactivated.blade.php`, rendered both a fixed top impersonation banner and a prominent **Leave Impersonation** button pointing to `route('filament-impersonate.leave')`, and added `filament-impersonate.leave` (`filament-impersonate*`) to `EnsureUserIsActive` bypass routes.

### 95. Impersonation Banner UI Polish (v2.17.7)
- **Change (`resources/views/vendor/filament-impersonate/components/banner.blade.php`, `resources/views/auth/deactivated.blade.php`)**: Customized the published `filament-impersonate` banner component to match Kamkaj's Light/Dark frosted aesthetic (`#0b0f19`/`#141926` dark, `#fffbeb` light, `IMPERSONATING` pill, target identity + metadata, `from <Admin>` badge, orange gradient **Leave** button) and aligned `auth.deactivated`'s top bar with the same design.

### 96. Fix ntfy Notification Opening Behavior (v2.17.8)
- **Cause**: `scripts/notify_ntfy.php` set `'click' => 'https://waldo/kamkaj'`, causing mobile/desktop ntfy alerts to open a browser to `https://waldo/kamkaj` instead of opening inside the ntfy app.
- **Fix**: Removed the `click` field from `scripts/notify_ntfy.php` payload so tapping a push alert opens directly in the ntfy app pointing to that notification.

### 97. Dedicated Left-Side Impersonate Column in Users Table (v2.17.9)
- **Change (`UsersTable`)**: Added a dedicated clickable `TextColumn::make('impersonate')` badge action column at index 0 (before `#` and `Avatar`) invoking `Impersonate::make()->livewire($livewire)->backTo(...)->redirectTo(Dashboard::getUrl())->impersonate($record)` via `callTableColumnAction`, removed `Impersonate::make()` from `recordActions`, and added type-safe `canAccessImpersonateAction()` / `canImpersonateUser()` helpers using `Auth::user()` / `Auth::id()`.

### 98. Users Table Circular Initials Monogram Avatars (v2.17.10)
- **Change (`User`, `UsersTable`)**: Added `User::getAvatarInitials()` and `User::getDefaultAvatarDataUri()` producing offline-safe inline SVG gradient monogram `data:image/svg+xml;base64,...` URIs, and configured `ImageColumn::make('avatar_url')->defaultImageUrl(...)` so missing or unset user avatars render circular monogram circles instead of empty cells.

### 99. Two-Stage HR -> Finance OT Sheet Validation & Entry Locking (v2.18.0)
- **Schema & Model (`OvertimeReport`, migration `2026_12_03_110300_add_validation_columns_to_overtime_reports_table`)**: Added nullable `hr_validated_at`, `hr_validated_by`, `finance_validated_at`, and `finance_validated_by` columns (with `nullOnDelete()` user FKs) plus transactional `validateHr`, `revertHr` (cascades clearing Finance validation), `validateFinance`, `revertFinance`, `isLocked`, `isPeriodLockedForDate`, and role/Shield/ownership authorization helpers (`canUserValidateHr`, `canUserRevertHr`, `canUserValidateFinance`, `canUserRevertFinance`).
- **Permissions & Policies (`OvertimeReportResource`, `OvertimeReportPolicy`, `OvertimeEntryResource`, `OvertimeEntryPolicy`)**: Declared `ValidateHr`, `RevertHr`, `ValidateFinance`, and `RevertFinance` in `OvertimeReportResource::getShieldResourcePermissions()`; locked `OvertimeReportPolicy::update`/`delete`, `OvertimeEntryPolicy::update`/`delete`, and `OvertimeEntryResource` `ot_date` creation once HR validates that month; added HR/Finance validation columns to `OvertimeReportResource::table()`.
- **UI & Livewire (`ViewOvertimeReport`, `view-overtime-report.blade.php`)**: Added separate confirmation-guarded `Validate (HR)`, `Revert HR Validation`, `Validate (Finance)`, and `Revert Finance Validation` header buttons, enforced live lock checks inside `saveInlineCell`, `addCellEntry`, `deleteCellEntry`, `addAdjustmentEntry`, `deleteAdjustmentEntry`, and `canEnterOtValues()`, synced Alpine sheet state on `ot-validation-updated`, and added an always-visible validation audit banner showing who validated and when for all viewers.

### 100. ID Card Holder Distributions & Custom Calendar/Time Pickers (v2.19.0)
- **Schema & Model (`IdCardHolderDistribution`, migration `2026_12_03_113254_create_id_card_holder_distributions_table`)**: Stores `employee_id` (`employees.employee_code`), `quantity`, separate `distribution_date` & `distribution_time` (normalized `'H:i'` getter / `'H:i:s'` setter + `formatted_time`), `status` (`Pending`/`Issued`/`Returned`), `remarks`, `created_by`, and `HasActionLogs`.
- **Custom Pickers (`CleanDatePicker`, `CleanTimePicker`)**: Created reusable Filament `Field` components and Blade views (`resources/views/filament/forms/components/clean-date-picker.blade.php`, `clean-time-picker.blade.php`) using Alpine + Filament `x-float.teleport` popovers for crisp modal-safe Calendar selection and 12-hour `AM/PM` Hour/Minute/Stepper Time selection.
- **Resource, Table & Dashboard Widget**: Scaffolded `IdCardHolderDistributionResource` (`Purchase & Store`, sort `5`), modal Create/Edit dialogs with active `Employee` selector & preview card, Status tabs, Date Range / Department / Managers-Only filters, `Sum` quantity footer, Shield policy `IdCardHolderDistributionPolicy`, and ID Holder stats/link inside `PurchaseStoreOverviewWidget`.

### 101. Server-to-Server Release Migration & Maintenance Lock (v2.20.0)
- **Services (`ServerMigrationStateService`, `ServerMigrationExportService`, `ServerMigrationImportService`)**: File-backed state in `storage/framework/server-migration-maintenance.json` & `storage/app/private/server-migrations/`, pure-PHP chunked MySQL table exporter (with binary column base64 + gzip + SHA-256), byte-range storage copier (`public`, `private` excluding `livewire-tmp`/`server-migrations`, `google`), active non-expired `sessions` transfer, schema & `APP_KEY` pre-flight check, and automatic pre-migration `rollback_*.zip` snapshot/restore.
- **Maintenance Lock & Bypass (`CheckServerMigrationMaintenance`, `ServerMigrationBypassController`, `migration-maintenance.blade.php`)**: Attached to `web`, `api`, and Filament panels via `AppServiceProvider::register()` `$app->booting()`, returning HTTP `503` custom Maintenance Page to all non-`super_admin` users, guest `/kamkaj/login`, and external APIs while keeping active `super_admin` sessions, `/api/server-migration/*`, and `/server-migration/bypass/{token}` functional until manually unlocked.
- **UI & CLI (`ServerMigration` Filament page + `server-migration:pair`/`pull`/`unlock`/`rollback`)**: Interactive browser-driven step loop (zero queue worker required) and full headless CLI tools under `System Settings -> Server Migration` (`super_admin` only).

### 102. Employee Contract Lifecycle & Milestone Tracking (v2.21.0)
- **Schema & Model (`EmployeeContract`, migration `2026_12_04_122244_create_employee_contracts_table`)**: Tracks independent `printed`, `signed`, and `copy_provided` dates, times (normalized `'H:i'` / `'H:i:s'`), actor user FKs (`printed_by`, `signed_by`, `copy_provided_by`), `is_current` active vs historical renewal records, scanned attachment (`public/employee-contracts`), remarks, and `HasActionLogs`.
- **Resource & Access (`EmployeeContractResource`, `EmployeeContractPolicy`, `EmployeeResource::getShieldResourcePermissions`)**: Dedicated resource under `HR & Admin` accessible to `super_admin`, `HR`, and `HR Admin` with Shield `ManageContract:Employee` and full `EmployeeContract` policy; reuses shared `EmployeeContractForm` milestone schema (`CleanDatePicker` & `CleanTimePicker` defaulting to Today & Now) across `EmployeeContractResource`, `EmployeesTable` row/View modal actions, and bulk updates.
- **Employees UI & Export (`EmployeesTable`, `EmployeeForm`, `ListEmployees`, `EmployeeExportService`)**: Visible contract card strips (`employee-contract-badge.blade.php`) & timeline panel (`employee-contract-timeline.blade.php`) for all `Employees` viewers, contract tabs, stage filters, and 4 contract columns in Employee Excel/CSV exports.

### 103. Employee Contract UI Layout Fix, Auto-Creation & Existing Staff Backfill (v2.21.1)
- **Layout & Pickers (`EmployeeContractForm`, `clean-date-picker`, `clean-time-picker`, `employee-contract-badge`)**: Redesigned the 3 milestone cards into full-width 12-column rows inside `6xl` modals (`4 + 4 + 4`), added flex truncation guards so date/Today pills never overlap chevrons on narrow screens, and changed card milestone chips into full-width compact rows showing complete dates & times.
- **Auto-Creation & Backfill (`EmployeeObserver::created`, `EmployeeContract::syncMissingForEmployees`, `SyncMissingEmployeeContractsCommand`, `backfill_initial_employee_contracts`)**: Automatically provisions an initial `Employment Contract` on employee creation (including Biometric Allotment single/bulk conversions), backfilled all existing employees cleanly via migration, added header **Initialize Missing Contracts** action & `employee-contracts:sync` command, and scoped the sidebar pending badge to Active employees.

## Release v2.21.2 (2026-12-04) — Date-Only Employee Contract Milestones
- **Schema & Model (`2026_12_04_124408_drop_time_columns_from_employee_contracts_table`, `EmployeeContract`)**: Safely dropped `printed_time`, `signed_time`, and `copy_provided_time` columns and replaced milestone time formatters/accessors with `EmployeeContract::formatMilestoneDate()`.
- **Date-Only UI & Exports (`EmployeeContractForm`, `EmployeeContractsTable`, `EmployeesTable`, `EmployeeExportService`, `employee-contract-badge`, `employee-contract-timeline`)**: Removed `CleanTimePicker` and time fields from Contract forms and bulk Employee updates, restored 3-column date milestone cards in Contract modals, and updated table badges, timeline cards, and CSV/Excel exports to display dates only (keeping `CleanTimePicker` intact for ID Card Holder Distributions).

## Release v2.21.3 (2026-12-04) — Pre-Joining OT Entry Guard
- **Centralized Helpers & Model Guards (`Employee`, `OvertimeEntry`, `OvertimeAdjustment`)**: Added `Employee::getJoinDate()`, `getOtPreJoiningReason()`, `getOtJoiningEligibilityError()`, `getOtAdjustmentEligibilityError()`, and `assertOtDateEligible()`, enforced on `OvertimeEntry::saving()` and `OvertimeAdjustment::saving()` (blocking missing join dates or pre-join dates for non-`super_admin` actors while allowing `super_admin` bypass).
- **OT Sheet & OT Entries (`ViewOvertimeReport`, `view-overtime-report.blade.php`, `OvertimeEntryResource`)**: Shaded and disabled pre-joining cells (`—`) with hover tooltips, `Joined DD MMM` / `No Join Date` row pills, smart arrow-key cell navigation skipping disabled cells, reactive `minDate` & rules in `OvertimeEntryResource`, and server-side guards on `saveInlineCell`, `addCellEntry`, `openAdjustment`, and `addAdjustmentEntry`.

## Release v2.21.4 (2026-12-04) — Employee Card Contract Strip Redesign
- **Employees Directory Card Contract UI (`employee-contract-badge.blade.php`, `EmployeesTable`)**: Redesigned the Employee card Contract section from a tall stacked box-in-box into a compact divider-separated horizontal 3-column milestone strip (`Printed` | `Signed` | `Copy`) with crisp SVG checkmarks, `d M y` dates (`—` when unset, full date/status in tooltip), and matching card spacing.

## Release v2.21.5 (2026-12-04) — Employee Contract Shield Permissions Fix
- **Shield Authorization & Navigation (`EmployeeContractResource`, `EmployeeContract`, `ListEmployeeContracts`, `EmployeeContractsTable`, `EmployeesTable`)**: Removed the hardcoded role override on `EmployeeContractResource::canAccess()` so navigation & access honor `EmployeeContractPolicy` (`ViewAny:EmployeeContract`, etc.) directly; updated `EmployeeContract::canManage()` to authorize via `isSuperAdmin()` or `ManageContract:Employee` / `Create:EmployeeContract` / `Update:EmployeeContract`; gated `syncMissingContracts` and `startRenewal` by `create` policy; and moved `canManage()` visibility onto `EmployeesTable`'s `update_contract_status` bulk action rather than the whole `BulkActionGroup`.

## Release v2.21.6 (2026-12-04) — Direct User Switcher in Impersonation Top Bar
- **Controller & Routes (`ImpersonationSwitchController`, `routes/web.php`)**: Added `impersonation.switch.users` (`GET /filament-impersonate/switch/users`, filters `is_active = true` excluding current target + impersonator, searches name/email/username/roles) and `impersonation.switch` (`POST /filament-impersonate/switch`), always authorizing against `Impersonation::getImpersonator()` while preserving `SESSION_KEY`, `impersonate.back_to`, and remember cookie across chained switches.
- **Top Bar UI (`resources/views/vendor/filament-impersonate/components/banner.blade.php`)**: Added a `Switch User` trigger beside `Leave` and an external fixed glass popover (`backdrop-filter`-safe outside `#impersonate-banner`) with auto-focused search, DOM-safe rendering, role pills, and keyboard navigation (`↑`/`↓`/`Enter`/`Esc`).

## Release v2.21.7 (2026-12-04) — Active-Only Employee Contract Generation & Initialization
- **Scoped Eligibility (`EmployeeContract`, `EmployeeObserver`, `EmployeeSyncService`)**: Added `CONTRACT_ACTIVE_STATUSES` (`Active`, `Resigning This Month`), `isEligibleActiveStatus()`, and `scopeActiveEmployeesForContract()`; auto-creation now runs only for eligible active statuses (on create, status change into active, and post-Sheets sync).
- **Initialize & Cleanup (`ListEmployeeContracts`, `SyncMissingEmployeeContractsCommand`, `EmployeeContractResource`, migration `cleanup_untouched_inactive_employee_contracts`)**: Scoped `Initialize Missing Contracts`, CLI `employee-contracts:sync`, and navigation badge strictly to Active / Resigning This Month staff, and removed untouched empty contracts for inactive (`Resigned` / `Terminated`) staff via migration.

## Release v2.21.8 (2026-12-04) — Employee Contracts Numeric Code Sorting
- **Table Sorting (`EmployeeContractsTable`)**: Switched `defaultSort` from `id desc` to `employee_id desc` using numeric `CAST(SUBSTR(employee_contracts.employee_id, 4) AS UNSIGNED/INTEGER)` ordering (with `is_current DESC`, `id DESC` tie-breakers), matching `EmployeesTable`.

## Release v2.21.9 (2026-12-04) — Employee Contract Letter Template Linking & Print Actions
- **Template Linking & Resolution (`ManageLetterTemplateSettings`, `EmployeeContract`)**: Added `letter_template_contract_id` and optional `letter_template_contract_renewal_id` under `AppSetting`; `EmployeeContract::resolveLetterTemplateId()` uses renewal template for renewals (`isRenewal()`) falling back to default contract template.
- **Generator & Actions (`LetterController`, `generate.blade.php`, `routes/web.php`, `CreateRecordLetterAction`, `EmployeeContractsTable`)**: Added `source_type=contract` variables, batch `employee_codes` support in `generate.blade.php`, `role_or_permission` access for contract managers on `/letters/generate`, row **Print** button (`is_current && !isPrinted() && canManage()`), and **Print Selected Contracts** bulk action.

## Release v2.21.10 (2026-12-04) — Quick List-View Contract Milestone Updates & Bulk Action
- **Clickable Columns (`EmployeeContractsTable`)**: Extracted `makeMilestoneColumn()` + `canQuickEditMilestone()` (`super_admin` or `Update:EmployeeContract` / `ManageContract:Employee`) so clicking `Printed`, `Signed`, or `Copy Provided` badges opens a compact `md` `CleanDatePicker` modal prefilled with Today + `Clear to Pending` extra action.
- **Shared Bulk Action (`EmployeeContractForm`, `EmployeeContractsTable`, `EmployeesTable`)**: Extracted `EmployeeContractForm::makeBulkUpdateMilestonesAction()` to share bulk milestone toggle/picker/save logic cleanly across both tables.

## Release v2.21.11 (2026-12-04) — True In-Row Inline Contract Milestone Toggles & Popover Calendar
- **In-Row Toggle & Popover (`EmployeeContractsTable`, `contract-milestone-toggle`, `contract-milestone-cell-script`)**: Converted `makeMilestoneColumn()` to `ViewColumn` with native Filament `fi-toggle` switches; toggling ON reveals an inline `Today` / `Pick Date` / `Cancel` strip; clicking `Pick Date` or an active date chip opens an anchored `CleanDatePicker`-style calendar popover (`x-float.teleport`); toggling OFF shows an inline `Confirm` / `Keep` step before clearing.
- **Live Server Mutation (`ListEmployeeContracts::updateContractMilestone`)**: Added server-side authorization (`EmployeeContractsTable::canQuickEditMilestone()`), strict `Y-m-d` validation, toast notifications, `getFooter()` script registration, and automatic Livewire refresh of `Contract Status`, `Print` action visibility, and tab counters.

## Release v2.21.12 (2026-12-04) — Fix Employee Contracts Tab Query Injection Crash
- **Tab Query Parameter Fix (`ListEmployeeContracts`)**: Updated all 5 `Tab::modifyQueryUsing(...)` closures in `getTabs()` from `fn (Builder $q)` to `fn (Builder $query)` so Filament injects the bound `EmployeeContract` Eloquent query rather than a null-model container `Builder` (`newQueryWithoutRelationships() on null`).
### 102. OT Monthly Reports List Totals Fix & UI Upgrade (v2.20.1)
- **Fix & UI (`OvertimeReportResource::getPeriodStats`, `table()`)**: Included `overtime_adjustments` alongside `overtime_entries` (using `whereBetween` and respecting user OT exclusions + `canViewOtherOtBlocks()`), memoized per-record stats, and upgraded the list table with `Staff`, `Normal (×1.5)`, `Special (×2)`, and `Total OT Hours` badges, `Year` filter, and `Open Sheet` button.

### 103. Livewire 401/419 Session Expiry Redirect (v2.21.13)
- **Cause**: When a session expired during inactivity (e.g. sleep or `SESSION_LIFETIME` expiry before `SessionGuard::logout()` or user click), `/livewire/update` returned `401 Unauthorized`, causing Livewire v4 `showHtmlModal()` to display a white `401 | Unauthorized` overlay.
- **Fix (`resources/views/filament/session-expiry-redirect.blade.php`, `KamkajPanelProvider`)**: Hooked `Livewire.interceptRequest(({ onError }))` via `PanelsRenderHook::BODY_END` to call `preventDefault()` on `401` and `419` responses and redirect to `filament()->getLoginUrl()`.

### 104. Smart Local SSH Production Deploy Script (v2.22.0 - v2.22.1)
- **Script (`scripts/deploy.sh`)**: Resolves `DEPLOY_SSH_HOST`, `~/.ssh/config` `sumn` alias, or falls back to `suminshr@69.57.172.153`; verifies `BatchMode=yes` SSH access (exiting with code `2` + setup instructions if unauthorized on a secondary device); activates the server's `waldo` alias (`source /home/suminshr/nodevenv/waldo/22/bin/activate && cd /home/suminshr/waldo`), pulls `main` (`--ff-only`), diffs `OLD_HEAD..NEW_HEAD`, and conditionally runs `composer install --no-dev`, `filament:assets`, `php artisan migrate --force`, and `npm ci` / `npm run build` on the server, always finishing with `optimize:clear` and `optimize`.
- **Agent Rule (`.agents/AGENTS.md`)**: Automatically runs `./scripts/deploy.sh` after `git push origin main` on every task completion, skipping gracefully with setup instructions on exit code `2`.

### 105. Guest Authentication Redirect Fix for Non-Panel Web Routes (v2.22.2)
- **Fix (`bootstrap/app.php`)**: Added `$middleware->redirectGuestsTo(fn (Request $request): ?string => $request->is('api/*') ? null : route('filament.kamkaj.auth.login'))` so Laravel's `auth` middleware redirects unauthenticated web requests (e.g., `/letters/generate`, print controllers, push endpoints) to `/kamkaj/login` instead of failing on a missing `login` named route.

### 106. Animated Folded-W Logo & Unified Brand Lockup (v2.23.0 - v2.23.1)
- **Component (`resources/views/components/animated-logo.blade.php`)**: Faithful vector trace of the 4-ribbon folded `W` from `public/img/logo.png` (warm coral-orange-gold) and `public/img/logo-http.png` (cyan-sky-cobalt when `FaviconHelper::isLocal()`), using unique per-instance `<defs>` IDs, periodic `6.8s` sequential 4-stroke draw-in/sweep-out replay (`waldo-w-trace`) over a `16%` ghost silhouette under-track, continuous staggered ribbon pulse (`waldo-w-pulse`), and self-contained scoped CSS for dark/light/auto polarity.
- **App-Wide Integration**: Wired into `KamkajPanelProvider::brandLogo()` (sidebar, topbar, login, custom pages) plus `welcome` (nav & footer), `letters/layout`, `employees/ssid-list`, `salary-calculator/index`, `reports/departments-view`, `docs/api-docs`, `auth/deactivated`, and `errors/layout`.

### 107. Spatial Editorial Homepage Redesign, Three.js W-Ribbon & Auth Version Pill (v2.24.0)
- **Auth Version Pill (`<x-animated-logo :auth-version="true" />`)**: Exposed `showVersion` / `authVersion` props and `.fi-simple-header .waldo-brand__version--auth-only` styling in `resources/views/components/animated-logo.blade.php` paired with `:auth-version="true"` in `KamkajPanelProvider`. Anchoring visibility to `.fi-simple-header` ensures the glowing version badge appears strictly next to the animated brand logo on Login, Password Reset, and Email Verification pages (surviving Livewire `/livewire/update` validation re-renders) without duplicating inside the panel topbar.
- **Three.js 3D Emblem & Homepage (`resources/js/welcome-3d.js`, `vite.config.js`, `resources/views/welcome.blade.php`)**: Added `three` (`package.json`) and dedicated Vite entry `resources/js/welcome-3d.js` rendering a 4-ribbon 3D folded `W` sculpture with `THREE.Timer`, `ACESFilmicToneMapping`, `ResizeObserver`, `IntersectionObserver`, pointer parallax, dark/light theme sync, and reduced-motion snapshot. Redesigned `welcome.blade.php` with monumental ultra-thin `Outfit` typography, brief captions (`<= 6–7` words), interactive 6-pillar capability schematics, and strict zero-leak privacy (omitting internal employee headcounts, codes, and public directory URLs).
- **Auth, Deactivated & Error Screen Refresh**: Styled `.fi-simple-layout` / `.fi-simple-main` in `resources/css/filament/kamkaj/theme.css`, and unified `resources/views/auth/deactivated.blade.php` plus `resources/views/errors/layout.blade.php` and child views (`403`, `404`, `419`, `429`, `500`, `503`, `migration-maintenance`) under the `#06070a` spatial hairline grid aesthetic while preserving all impersonation, deactivation, countdown, and migration state logic.

### 108. Faceted Crystal-Blade 3D W, Minimal Homepage Bento & Scroll Choreography (v2.25.0)
- **Sharp Crystal-Blade WebGL W (`resources/js/welcome-3d.js`)**: Replaced `TubeGeometry` / `SphereGeometry` with 4 bevelled flat-shaded `ExtrudeGeometry` prism louver blades, `EdgesGeometry` edge highlights, metallic backing spines, polygon reticles, and instanced `OctahedronGeometry` shards whose dispersion, tilt, and camera Z respond continuously to `scrollY` and pointer parallax.
- **Expanded Minimal Sections & Bidirectional Scroll Engine (`resources/views/welcome.blade.php`)**: Added opposing scroll-scrubbed typographic ticker (`#manifesto`), asymmetric visual bento (`#suite`: Print Studio, Payroll & SSF, Roster Grid, Letter Studio), sticky scroll-scrubbed circuit pipeline (`#pipeline`), and realtime pulse strip (`#realtime`), all animated smoothly on both down and up scroll via a lerped `requestAnimationFrame` loop (`prefers-reduced-motion` guarded).

### 109. Orbital GLSL Shader Particle Constellation (v2.25.1 - v2.25.2)
- **Hero Constellation Centerpiece (`resources/js/welcome-3d.js`)**: Replaced the beveled 3D W with a GPU-morphed 6,400-particle `ShaderMaterial` constellation arranged in 6-arm spiral meridian streams + tilted Saturnian halo bands, paired with an internal geodesic wireframe lattice, soft backlit shader aura, sleek `TorusGeometry` orbital rim, and crisp dark/light button contrast (`v2.25.2`).

### 110. Brand-First Hero & Wafer-Thin Curved Glass-Ribbon Waldo W (v2.26.0 - v2.26.2)
- **Wafer-Thin Folded-W Three.js Sculpture (`resources/js/welcome-3d.js`)**: Removed the unrelated galaxy/sphere motif and modeled the exact 4 curved quadratic Bezier capsule strokes of `public/img/logo.png` / `logo-http.png` (`M 110 114 Q 235 290 295 523 ...`) into sleek wafer-thin (`depth: 0.042`) translucent overlapping silk/glass ribbons with luminous perimeter lines and calm bidirectional scroll depth separation.
- **Brand-First Hero & Opposing Wing-Slide Card Motion (`resources/views/welcome.blade.php`)**: Replaced generic hero text with `Waldo Kamkaj.`, faint scroll-parallax `WALDO` architectural watermark, brand-led manifesto (`One portal. / Waldo precision.`), closing folded-W silhouette (`Enter Waldo Kamkaj.`), and bidirectional opposing wing-slides (`data-slide-wing="left|right"`) on cards, boxes, steps, and section headers (`v2.26.1`).
- **Topbar Homepage Button (`KamkajPanelProvider`, `resources/views/filament/homepage-topbar-button.blade.php`)**: Added a `w-9 h-9` homepage icon launcher via `PanelsRenderHook::USER_MENU_BEFORE` opening `/` in a new tab (`v2.26.2`).

### 111. Split Spatial Login, Obsidian PWA Icons/Splash & Zero-Reflow 120Hz Motion (v2.27.0 - v2.27.4)
- **Zero-Reflow 120Hz Homepage Motion (`resources/views/welcome.blade.php`, `resources/js/welcome-3d.js`)**: Eliminated moving `backdrop-filter` GPU framebuffer stalls over `<canvas>`, pre-cached static `offsetTop`/`offsetHeight` document bounds & marquee `scrollWidth` cleanly outside the animation loop (zero `getBoundingClientRect()`/`scrollHeight` calls during scrolling, sticky container-aware effective top calculation, and idle-sleep `rAF` scheduling), and capped WebGL DPR at `1.5`.
- **Gigantic Behind-Card Full-Bleed Login & Brand Draw-In (`app/Filament/Pages/Auth/Login.php`, `resources/views/filament/pages/auth/login.blade.php`, `theme.css`, `welcome-3d.js`)**: Positioned a gigantic (`1.42–1.82x`) curved glass-ribbon 3D `W` behind the translucent frosted auth card (`baseX = 2.05`), adding responsive pointer camera/sculpture parallax and custom GLSL `aCurveT` sequential `6.8s` stroke draw-in/hold/sweep-out shaders matching `<x-animated-logo />` without splitting ribbon joints (`v2.27.4`).
- **Obsidian PWA Icons & Splash (`public/pwa-icons/*`, `public/icons/*`, `public/manifest.webmanifest`, `public/sw.js`, `pwa-scripts.blade.php`, `favicon.blade.php`)**: Replaced white-box icons with `#06070a` obsidian radial folded-W PNGs and iOS startup splash PNGs, updated manifest/offline colors to `#06070a`, bumped SW cache to `kamkaj-pwa-v1.4.0`, and added a standalone cold-start animated splash overlay.

### 112. OT Joining Date Policy Year-Aware Parsing Fix (v2.27.5)
- **Root Cause (`app/Models/Employee.php`)**: Employee `join_date_formatted` values are stored as `"dd Month, YYYY"` (e.g. `"03 December, 2025"`). Calling `Carbon::parse("03 December, 2025")` triggered PHP `strtotime()` grammar where `", 2025"` was parsed as `20:25` time on the current year (`2026`), turning all historical joining dates into `2026-MM-DD` and blocking valid OT entries such as `2026-12-02` for employees hired `03 December, 2025`.
- **Fix (`Employee::parseDateValue`, `Employee::getJoinDate`, `Employee::getOtPreJoiningReason`)**: Added `Employee::parseDateValue()` matching explicit date formats (`JOIN_DATE_FORMATS`) and safely normalizing commas before 4-digit years on fallback. Also updated `DepartmentEmployeeStatsWidget`, `ReportController::viewDepartments()`, and `EmployeeForm` `copyDateOfJoining` to reuse the same year-aware helper.

### 113. Plain-English Homepage, Mobile UI Polish & Unified Obsidian Panel Design (v2.28.0)
- **Homepage (`resources/views/welcome.blade.php`)**: Rewrote all sections in plain, direct English; tightened mobile section spacing and bento card footers; added `.wk-hero-scrim` for mobile contrast; reordered `#architecture` stage panel above list on `< lg`; tuned `tickMotion()` (`0.34` smooth lerp, `vh * 1.02` -> `vh * 0.78` entrance, `vh * 0.08` exit, `0.28` mobile wing factor).
- **Login & Panel Unity (`login.blade.php`, `KamkajPanelProvider.php`, `theme.css`)**: Added `.wk-login-mobile-top` (env badge + theme toggle) on mobile, hid `#mobile-sidebar-gesture-root` when unauthenticated / on `.fi-simple-layout`, aligned `--surface-bg` / `--surface-card` / `--surface-border` with `#06070a` / `#0c0f17` / `#f6f7fa`, added `Outfit` display headings on `.fi-header-heading`, and added `< 640px` mobile padding/radius/tabs polish.

### 114. Unified Light/Dark Theme Sync Across All Pages & Panels (v2.28.1)
- **Cause**: `welcome.blade.php` prioritized `localStorage.getItem('waldo_welcome_theme')` over `localStorage.getItem('theme')`, while Filament's theme switcher only updates `localStorage.theme`, causing the homepage to revert to its stale theme.
- **Fix (`welcome.blade.php`, `login.blade.php`, `brand-theme-head.blade.php`, `letters/layout.blade.php`)**: Standardized all pages on `localStorage.getItem('theme')`, removed `waldo_welcome_theme`, added `system` (`prefers-color-scheme: dark`) resolution, and added `theme-changed` + `storage` event syncing.

### 115. Realtime Cross-Tab Theme Sync in Filament Panel (v2.28.2)
- **Cause**: Filament's built-in `dark-mode.js` only listens to same-tab `theme-changed` and `prefers-color-scheme` events, not cross-tab `storage` or `BroadcastChannel` events — so toggling the theme on the Homepage did not update open Filament panel tabs in real time.
- **Fix (`resources/views/filament/theme-sync.blade.php`, `KamkajPanelProvider.php`, `welcome.blade.php`, `brand-theme-head.blade.php`, `letters/layout.blade.php`)**: Added `theme-sync.blade.php` via `PanelsRenderHook::BODY_END` and `BroadcastChannel('waldo-theme')` + `storage` listeners across all pages to sync `Alpine.store('theme')` and `document.documentElement.classList` in real time without feedback loops.

### 117. Independent Three.js Employee Profile Page & Minimalistic Slideover (v2.30.0–v2.31.0)
- **Slideover (`EmployeeResource.php`, `EmployeesTable.php`, `EmployeeForm.php`, `employee-slideover-view.blade.php`, `employee-contract-timeline.blade.php`, `theme.css`)**: Removed `'view' => ViewEmployee::route('/{record}')` from `EmployeeResource::getPages()` and added `->recordAction(ViewAction::class)` so clicking an employee card or `View` button opens a minimalistic 5xl slideover modal with frosted glass + thin `Outfit` typography (`v2.30.4`), frosted contract timeline + gradient surname (`v2.30.5`), and `EmployeeActions`. Converted `EditAction` to a frosted `5xl` slideover with clean Heroicon Wizard steps and frosted `.fi-fo-wizard`/`.fi-section` styling (`v2.30.6`).
- **HRMS Onboarding Serial Copy Kit (`employee-copy-kit.blade.php`, `v2.31.0`)**: Collapsible serial copy kit included on both `employee-slideover-view.blade.php` and `employee-profile-page.blade.php` (auto-expanded when `Pending Onboard`, collapsed when `Onboarded`), covering First/Middle/Last/Full Name, Phone, Designation, Department, Shift, HRMS Username/Email/Password, Code without prefix, Join Date (`YYYY.MM.DD` + formatted), DOB AD/BS multi-formats, Citizenship details, and SSID with per-session copy checkmarks.
- **Work History Timeline (`EmployeeWorkHistoryService.php`, `v2.32.0` / `v2.32.1`)**: Centralized chronological event builder covering Joined, Contracts, Promotions, Transfers, Planned Transfers, Suspensions, Nametags, Adjustments, Tips Adjustments, Leavers, and Terminations; rendered as a scroll-animated frosted spine timeline with category filters and single-open accordion `Details` (`v2.32.1`) on the standalone page and slideover.

### 118. Salary Calculator Loyalty Bonus, Sticky Preview & CL Release (v2.33.0–v2.34.3)
- **Calculator (`resources/views/salary-calculator/index.blade.php`)**: Added `Loyalty Bonus` section with `Monthly Bonus` and `Biannual (÷ 24)` entry modes. Automatically adds `55%` (`loyaltyReleasedAmount`) to `netPayable`, `totalCTC`, and `grossEarningsForPrint`, while displaying `45%` (`loyaltyHeldAmount`) and `loyaltyTwoYearHeldTotal` (`45% × 24`) as informational items in the breakdown and print slip. Made the top KPI summary banner sticky below the navbar (`v2.33.1`). Added `CL Balance Release` (`(grossSalary / daysInSelectedMonth) * clBalance`) automatically included in `netPayable`, `totalCTC`, and `grossEarningsForPrint` (`v2.34.0`). Grouped Employer SSF (20%) and Loyalty Held (45%) into a distinct `Company Deposits & Held Reserves` box and added compact inline summary pills to the sticky banner (`v2.34.1`). Fixed Month/Year `<select>` chevron inset with `appearance-none pr-8` (`v2.34.2`). Fixed mobile sticky banner clipping by keeping `<header>` single-row + dynamic `stickyTop` from `offsetHeight` and added `Adj`/`Festival` pills (`v2.34.3`).

### 119. Tips Adjustments `Applied`/`Completed` Lifecycle & Leavers Card Grid (v2.35.0)
- **Tips Adjustments (`TipsAdjustmentsTable.php`, `ListTipsAdjustments.php`, `TipsCalculationService.php`, `TipsReport.php`, `ViewTipsReport.php`)**: Added `applied` (`Applied`, info/blue) and replaced `updated` with `completed` (`Completed`, emerald green). `TipsCalculationService::generate()` transitions matching `pending` adjustments for included employees to `applied`; `TipsReport::validateAndLock()` updates them to `completed`; `TipsReport::unlock()` and draft `TipsReport` `deleting` revert them to `pending`. Migration `2026_12_13_103522_update_tips_adjustments_updated_status_to_completed.php` updates legacy `'updated'` rows to `'completed'`.
- **Leavers (`LeaversTable.php`)**: Converted from a wide flat table to a responsive `contentGrid` (`1`/`2`/`3` columns) card layout displaying Code, Offboarded badge, Name, Dept/Designation, Leaving Date + inline Status selector (`w-32`), Salary/Tips/CL badges, Remarks, and directly reachable card footer actions, with `wrap()` and `min-w-0 overflow-hidden` guards (`v2.35.1`).
- **Employee Contracts (`EmployeeContractsTable.php`, `contract-milestone-toggle.blade.php`, `v2.36.0`–`v2.36.3`)**: Converted from a wide 9-column table into a responsive `contentGrid` (`1`/`2`/`3` columns) card layout with `->recordAction(null)` (`v2.36.2`), `Emp. Code`, `Contract Status` badge, `Employee`, `Department`, `Contract` label/version, a vertically stacked `Printed`/`Signed`/`Copy Provided` interactive milestone panel (`Stack::make` with `divide-y` and left-label / right-toggle `$showLabel` rows, `v2.36.3`), `Scan` link, `Remarks`, primary `Print` button, and a compact `More` `ActionGroup` (`Edit`, `New Renewal`, `Delete`).

### 120. Nepali BS Calendar Picker, Age Calculator, Global CleanDatePicker & Live Deploy Maintenance Wall (v2.37.0)
- **BS Picker & Age Calculator (`NepaliCalendar.php`, `NepaliDate.php`, `nepali-date-picker.blade.php`, `ad-date-picker.blade.php`, `DateConverterWidget.php`)**: Added `getBsCalendarMap()` (`2000–2089` BS) and `<x-nepali-date-picker>` + `<x-ad-date-picker>` matching `CleanDatePicker`. `DateConverterWidget` uses `<x-nepali-date-picker>` in `BS → AD` mode and includes a compact AD/BS **Age Calculator** section below the converter tabs.
- **Global `CleanDatePicker` (`CleanDatePicker.php`, `clean-date-picker.blade.php`)**: Added `HasAffixes` (`v2.39.1`), replaced the Year dropdown with a direct 4-digit numeric text input (`v2.40.3`, also in `ad-date-picker.blade.php` & `nepali-date-picker.blade.php`), and added `format()`/`native()`/`displayFormat()`/`closeOnDateSelection()`/`weekStartsOnSunday()` compatibility; replaced all 34 Filament `DatePicker` usages across forms and table filters with `CleanDatePicker` (keeping `dob_bs` `TextInput` fields unchanged).
- **WebSocket Maintenance Wall (`DeployMaintenanceUpdated`, `DeployMaintenanceCommand`, `deploy-maintenance-wall.blade.php`, `AppServiceProvider.php`, `routes/web.php`, `scripts/deploy.sh`)**: `scripts/deploy.sh` runs `php artisan deploy:maintenance on` over SSH before pulling/building (broadcasting `ShouldBroadcastNow` on public channel `system.maintenance` and writing `storage/framework/deploy-maintenance.json`), and `deploy:maintenance off` after `php artisan optimize` so users' browsers auto-reload cleanly.
- **Birthdays Widget UI & Auto-Height (`birthday-list-widget.blade.php`, `v2.37.1`–`v2.38.2`)**: Redesigned to match `Date Converter` (`v2.38.0`) with ambient glow, header `PDF`/`Card`/`Expand` pills, unified Month/Year filter bar, mini calendar date tiles, full-width rows with `Today!` / `In Xd` highlights, pure-CSS `flex-1 min-h-[260px]` + `lg:absolute lg:inset-0` list container (`v2.38.2`), and bottom vanishing gradient fade.

### 121. Global Frosted & Gliding Custom Select Dropdown UI (v2.39.0)
- **Reusable Component (`resources/views/components/theme-select.blade.php`)**: Alpine + `x-float.teleport` custom dropdown with frosted glass popover, orange-amber ring glow, keyboard navigation, and a smoothly gliding hover-highlight pill (`cubic-bezier(0.22, 1, 0.36, 1)`). Used in `Birthdays & Cards` Month filter.
- **Global Frosted & Gliding Selects (`theme-select.blade.php`, `theme.css`, `AppServiceProvider.php`, `v2.39.0`)**: Added `<x-theme-select>` and global Filament `Select` frosted-glass + hover-glide styling.
- **EOM / GOM Wish Card (`resources/views/tips/eom-gom/hrms-card.blade.php`, `v2.39.2`)**: Unassigned EOM/GOM slots display `N/A` in the Award column instead of `Pending`.
- **Kamkaj Notice Banner (`kamkaj-shutdown-notice.blade.php`, `AppServiceProvider.php`, `v2.39.3`–`v2.39.4`)**: Superseded by `PanelNotice` (`v2.40.0`).

### 122. Panel Notices Manager (`super_admin` Only, Live WebSocket) (v2.40.0)
- **Model & Migration (`App\Models\PanelNotice`, `2026_12_20_112445_create_panel_notices_table.php`)**: Stores `title`, `message`, `badge_label`, `style` (`info`, `success`, `warning`, `danger`), `is_active`, `is_dismissible`, `starts_at`, `ends_at`, `target_roles`, `sort_order`, `created_by`; seeded with the initial `"Good news! Kamkaj is staying"` notice.
- **Resource (`PanelNoticeResource`, `PanelNoticeForm`, `PanelNoticesTable`)**: Strictly restricted to `super_admin` (`canAccess`, `canViewAny`, `canCreate`, `canEdit`, `canDelete`, `shouldRegisterNavigation`) under `System Settings` (fixed `ActionLogSection` import in `v2.40.1`).
- **Live Delivery (`PanelNoticeUpdated`, `panel-notices-banner.blade.php`, `/panel-notices/active`)**: Saving/deleting a `PanelNotice` broadcasts `PanelNoticeUpdated` (`ShouldBroadcastNow` on `panel.notices`), updating connected users' banners live via `/panel-notices/active` with per-notice `localStorage` dismissal (`waldo_panel_notice_dismissed_{id}_{version}`).
- **Standalone Page (`EmployeeProfilePage.php`, `ShowEmployeeProfilePreview.php`, `employee-profile-page.blade.php`, `employees/profile-preview.blade.php`, `employees/partials/profile-meta-tags.blade.php`, `components/layouts/employee-profile.blade.php`, `routes/web.php`, `welcome-3d.js`)**: Added `/employees/{employee}/profile` outside Filament protected by `ShowEmployeeProfilePreview` (serving minimal branded OpenGraph preview card `"View Profile of {Name} — Waldo Kamkaj"` with `{Name} • {Department} • {Designation}` and employee ID photo or `pwa-icons/icon-512x512.png` fallback to unauthenticated visitors/crawlers with `url.intended` login redirect, while `EmployeeProfilePage::mount()` strictly enforces `Auth::check()` + `EmployeeResource::canView()`). Features `HasActions` + `HasSchemas`, `#waldo-3d-canvas`, `<x-animated-logo />`, `Outfit` display typography, Dossier Stage Explorer, `tickMotion()` scroll reveals, and frosted glass modals.
- **Architecture (`EmployeeResource.php`, `ViewEmployee.php`, `EmployeesTable.php`, `EmployeeActions.php`, `employee-profile-view.blade.php`)**:
  - Enabled `'view' => ViewEmployee::route('/{record}')` and defined `EmployeeResource::infolist()` with `employee-profile-view.blade.php` + `ActionLogSection::make()`, so both `ViewEmployee` and `EmployeesTable` `ViewAction::make()->slideOver()->modalWidth('7xl')` render the exact same homepage-styled UI.
  - Added `Action::make('open_page')` on employee cards to open the standalone `ViewEmployee` page directly.
  - Centralized `Contract Status`, `Onboard` (with `cancelParentActions()`, `v2.47.1`, and instant tab-badge/table invalidation via `ListEmployees::afterActionCalled()`, `v2.47.2`), `Suspend`, `Terminate`, `Mark as Manager`, and `Remove Manager` into `EmployeeActions` for consistent permissions and modals across table, slideover, and full page.
  - (`v2.29.1`): Restored `DatePicker`, `EmployeeContract`, and `User` imports in `EmployeesTable.php`.
  - (`v2.29.2`): Restored `EmployeeContractForm` import in `EmployeesTable.php` and fixed `Employee::adjustments()` keys (`'employee_id', 'employee_code'`).

### 123. ID Card Print `Pending` Status & Employee Contracts Excel Export (v2.41.0–v2.41.1)
- **ID Card Print (`IdCardPrintProcessingService.php`, `IdCardPrintReport.php`, `IdCardPrintReportItem.php`, `IdCardPrintReportsTable.php`, `ViewIdCardPrintReport.php`, `item-action-logs-modal.blade.php`, `view-id-card-print-report.blade.php`)**: New imported and manually added ID Card Print items default to `'pending'` (`Pending`). Added `Send for Print` row action for pending items, `Pending` KPI card and filter pill, `pending_count` batch column, live `employee.employee_status` badge column + `Employee Status` filter, and a `Resolve Records` header action in `ViewIdCardPrintReport` (`v2.41.1`) that removes `Pending` items whose employee status is `Resigned`, `Resigning This Month`, `Terminated`, or `Inactive` via Eloquent (`$items->each->delete()`) and updates `total_records`. Added `HasActionLogs` to `IdCardPrintReportItem` and 10 other operational models (`OvertimeReport`, `OtBlock`, `OtSpecialDate`, `GeneratedLetter`, `TipsReportItem`, `MonthlyManualAttendanceItem`, `MonthlyManualRosterItem`, `TipsYearlyEomGomReportEntry`, `LetterGlobalVariable`, `CustomFont`), plus row-level and batch-level `Action Logs` slide-over modals with historical timestamp fallback (`Done By` left blank for pre-logging records) (`v2.58.0`–`v2.58.2`).
- **Employee Contracts Export (`EmployeeContractsExportService.php`, `EmployeeContractsTable.php`)**: Added `Download Excel` modal action using OpenSpout (`.xlsx` / `.csv`) with scope (`filtered`, `current`, `all`), `Department`, `Contract Status`, `Employee Status`, `Milestone Date Range` filters, column picker, styling toggle, and optional `Summary` sheet.

### 124. OT Monthly Cutoff Date, Carry-Over & Lockdown Timer (v2.42.0–v2.62.0)
- **Schema & Model (`2026_12_21_105902_add_cutoff_date_to_overtime_reports_table.php`, `OvertimeReport.php`)**: Added nullable `cutoff_date` (`null` by default so existing full-month reports remain unchanged). `OvertimeReport::resolvePeriodRange($month, $year)` starts on the day after the previous month's `cutoff_date` (or 1st of month if none) and ends on the current report's `cutoff_date` (or end of month if none). `findReportForDate()` and `isPeriodLockedForDate()` route post-cutoff dates to the next month's report.
- **Lockdown Timer (`2027_01_01_222100_add_lockdown_at_to_overtime_reports_table.php`, `2027_01_01_222150_sync_manage_lockdown_overtime_permission.php`, `OvertimeReport.php`, `OvertimeReportResource.php`, `ViewOvertimeReport.php`, `view-overtime-report.blade.php`, `v2.62.0`)**: Added `lockdown_at` + `lockdown_set_by` and Shield permission `ManageLockdown:OvertimeReport` (`OvertimeReport::canUserManageLockdown()`). Once `now() >= lockdown_at`, `isLockedForUser()` locks all OT entry/adjustment mutations for everyone except `super_admin` while HR/Finance validations remain independent; includes form & header `CleanDatePicker` + `CleanTimePicker` scheduling and a live Alpine countdown banner that auto-locks at deadline.
- **UI, Summary & Exports (`OvertimeReportResource.php`, `ViewOvertimeReport.php`, `view-overtime-report.blade.php`, `OvertimeReportService.php`, `OvertimeReportPrintController.php`)**: Added `CleanDatePicker::make('cutoff_date')` (locked after HR validation), Cutoff badge, date-keyed OT sheet columns (`Y-m-d` with carry-over month tag), and cutoff-aware summary/print/Excel queries. Fixed `OvertimeSummary::canShield()` static call in `OvertimeReportPrintController` (`app(OvertimeSummary::class)->canShield(...)`) and `changelog.blade.php` missing `badge_color`/`sections` fallbacks (`v2.42.1`). Fixed `$monthStartDay`/`$monthEndDay` in `view-overtime-report.blade.php` (`v2.42.2`).
- **Custom Navigation Item Permissions (`KamkajPanelProvider.php`, `routes/web.php`, `v2.42.3`)**: Shield (`permissions.case = 'pascal'`) transforms `custom_permissions` into PascalCase (`AccessSalaryCalculator`, `AccessLettersAndTemplates`, `AccessEmployeeSsfIds`); updated `KamkajPanelProvider::canAccessNavigationItem()` and `/letters` route middleware to check both PascalCase and snake_case keys.
- **OT Summary Month/Year Dropdowns & Global Select Fallback (`overtime-summary.blade.php`, `theme-select.blade.php`, `theme.css`, `v2.42.4`)**: Added `size` (`sm`/`md`) and `panelMinWidth` props to `<x-theme-select>`, upgraded Month and Year selectors on `OT Monthly Summary` to `<x-theme-select size="md">`, and added fallback vertical/left padding for standalone `<select>` elements without explicit padding/height classes in `theme.css`.

### 125. ID Card Print CSV Export, Photo Path Settings & 1-Year Validity Dates (v2.43.0)
- **Settings (`ManageIdCardPrintSettings.php`, `manage-id-card-print-settings.blade.php`, `AppSetting`, `v2.43.2`)**: Placed under `IT` (`id-card-print-settings`) using `HasPageShield`; stores `id_card_print_image_path` (default `Z:\New ID Card\Photos\circle\`) and `id_card_print_image_extension` (default `.png`) with automatic separator/dot normalization via `IdCardPrintReport::normalizeImagePath()` / `normalizeImageExtension()` / `buildImagePathForEmployeeCode()`, and displays an interactive collapsible **Action Log History** panel (`actionLogs` query over `AppSetting` keys + shared `action-log-changes-table`) below the form.
- **Issued & Expiry Dates (`2026_12_22_124551_add_issued_and_expiry_dates_to_id_card_print_tables.php`, `IdCardPrintReport`, `IdCardPrintReportItem`, `IdCardPrintReportForm`)**: Stores nullable `issued_date` and `expiry_date` on both batches and items. Auto-calculates `expiry_date` as `issued_date + 1 year - 1 day` (`IdCardPrintReport::computeExpiryDate()`) in batch creation/editing, CSV/XLSX imports, and `ViewIdCardPrintReport` `Add Employee` / `Edit` modals; updates inherited batch items automatically when batch dates change.
- **CSV Export (`IdCardPrintProcessingService::exportCsv()`, `ViewIdCardPrintReport::downloadFilteredCsv()`, `view-id-card-print-report.blade.php`, `v2.43.3`)**: Exports active filtered batch items ordered numerically by code using lowercase code & filename (`code,name,depart,designation,issued,expiry,img`), wrapping `issued`/`expiry` dates as Excel-safe text formulas (`="01 Jan 2027"` -> RFC-4180 `"=""01 Jan 2027"""`) so MS Excel displays exact `d M Y` text instead of `1-Jan-27`, while unwrapping `="..."` automatically on CSV re-import (`v2.43.3`).

### 126. Employee Circle ID Photos (`IT` Directory & Profile Sync) (v2.44.0)
- **Schema & Auto-Generation (`2026_12_22_140434_create_employee_id_photos_table.php`, `App\Models\EmployeeIdPhoto`, `Employee::booted()`)**: Stores `employee_code` (unique FK -> `employees.employee_code` cascadeOnUpdate/cascadeOnDelete), `photo_path`, `uploaded_by`, `photo_uploaded_at`, and `HasActionLogs`. Migration backfilled existing employees; `Employee::created` auto-creates matching rows on manual create, biometric conversion, and Google Sheet sync.
- **Resource & Policy (`EmployeeIdPhotoResource`, `EmployeeIdPhotoForm`, `EmployeeIdPhotosTable`, `ListEmployeeIdPhotos`, `BatchUploadEmployeeIdPhotos`, `EmployeeIdPhotoBatchService`, `EmployeeIdPhotoBatchUploadController`, `EmployeeIdPhotoPolicy`, `id-photo-upload-guard.blade.php`, `v2.47.0`)**: Listed under `IT` (`navigationLabel = 'Employee ID Photos'`), fetches basic info live via `employee()` relation (`name`, `department`, `designation`, `employee_status`), enforces zero Create/Delete (`canCreate() => false`, policy denies `create` and `delete*`), includes `Missing Photo` / `Uploaded` tabs & filters, provides one-click `Download PNG` (`{lowercase_code}.png`), locks the modal Save button until photo upload completes (`v2.45.1`), and includes a dedicated `Batch Upload Photos` workflow (`Update:EmployeeIdPhoto`) supporting multi-file, folder, and `.zip` imports matched by employee code with dry-run circular previews, an overwrite toggle, and chunked server GD normalization (`v2.47.0`).
- **Circular PNG Processing & Sync (`EmployeeForm`, `EmployeesTable`, `EmployeeProfilePage`, `employee-slideover-view.blade.php`, `employee-profile-page.blade.php`)**: Uses Filament's 1:1 `circleCropper()` editor plus server-side GD EXIF rotation and anti-aliased circular transparent PNG normalization to `employee-id-photos/{lowercase_code}.png` on the `public` disk, synced bidirectionally with `EmployeeForm` edit view and displayed across employee cards, slide-overs, and standalone profiles.
- **UI & Contrast Polish (`v2.44.1`–`v2.44.6`)**: Replaced dark-only `recordClasses` (`bg-emerald-950`, `bg-amber-950`, `bg-red-950`, `bg-gray-500`) across Promotions, Transfers, Adjustments, Leavers, Tips Adjustments, and `AppServiceProvider` (`.bg-*-row`) with accessible light/dark variants; updated `theme.css` modal transitions and `:has(.fi-fo-file-upload-editor)` breakout rules (avoiding `translate`/`scale` properties that LightningCSS lowered into `transform: translate(0) scale(1)`) so `transform: none` and `backdrop-filter: none` allow Filament's circle cropper to render full-viewport above slide-over headers/footers; aligned `EmployeeIdPhotosTable` to default `EditAction::make()` (`edit`) matching `recordAction(EditAction::class)` in a centered `3xl` modal (`v2.44.3`); fixed desktop centered floating modals to use flex containment (`overflow: hidden` window, internal scrollable `.fi-modal-content`, pinned padded header/footer, and `z-index` above topbar, `v2.44.4`); enlarged Employee Profile hero portraits (`lg:h-52 lg:w-52` standalone / `sm:h-32 sm:w-32` slide-over, `v2.44.5`); and reordered `employee-copy-kit.blade.php` (`01 Identity` incl. Gender/Marital Status → `02 Date of Birth` → `03 Contact Number` → `04 Employment` incl. Join Date → `05 HRMS Credentials` → `06 Citizenship & SSID`, `v2.44.6`).

### 127. ID Card Template Studio, Batch JPG ZIP Generator & Security QR Verification (v2.46.0–v2.46.6)
- **Templates & Studio (`IdCardTemplate`, `IdCardTemplateResource`, `CreateIdCardTemplate`, `EditIdCardTemplate`, `template-studio.blade.php`, `resources/js/id-card-engine.js`)**: Single-sided `55 × 85 mm` portrait (or landscape/custom mm/DPI/bleed) visual designer supporting uploaded background artwork, solid colors, linear/radial multi-stop gradients, shapes, custom fonts + Google Fonts (`Poppins`, `Montserrat`, `Outfit`, `Roboto`, `Lato`, `Open Sans`, `Playfair Display`, `Oswald`, `JetBrains Mono`), mandatory circular employee photos, allowed DB fields (`01 Jan 2027` date format), and crisp `<canvas>` QR codes built with `qrcode` + `jszip`. (`v2.46.1`: Fixed `Heroicon::SolidStar` -> `Heroicon::Star`; `v2.46.2`: Auto-loaded exact/single search hits for live preview; `v2.46.3`: Drag-and-drop layer sorting with SVG Heroicons; `v2.46.4`: Multi-line automatic wrapping, explicit newlines, Rich Text inline formatting (`richTokens` with per-selection color/font/weight/size/B/I/U/S/bullets), Justify/Vertical align, backdrop pills, and text shadows; `v2.46.5`: Removed redundant `x-init="init()"` listener bindings and added `uploadId` deduplication; `v2.46.6`: Switched Element inspector to persistent `activeLayer` bindings with static Blade `<option>` lists and `normalizeLayerDefaults()` so properties never reset on unselect/reselect).
- **Batch Generator & Print Controls (`GenerateIdCards`, `IdCardGenerationService`, `ManageIdCardPrintSettings`, `IdCardVariableService`, `ViewIdCardPrintReport`)**: Exports individual `CWD001 - Prabal Pradhan.jpg` files in a `.zip` directly from `ID Card Prints` batches or employee selection, enforces `super_admin` variable toggles (`AppSetting::get('id_card_allowed_variables')`), and prompts inline Circle Cropper photo uploads when queued employees are missing photos.
- **Security QR Verification (`EmployeeIdVerification`, `IdCardVerificationLog`, `IdCardVerificationService`, `IdCardVerificationController`, `VerifyIdCard`, `IdCardVerificationLogResource`)**: Authenticated Option A verification (`/verify/{token}` + in-app `html5-qrcode` camera scanner & manual code lookup) backed by revocable cryptographic tokens, `Security` role permissions (`2026_12_23_100516_sync_id_card_feature_permissions_and_security_role`), live employment status verdicts, and read-only audit scan logs. (`v2.46.3`: Compact full-bleed `html5-qrcode` viewport, auto-pause on scan with `Scan Next` trigger, and verdict-first mobile ordering).

### 128. Mobile Hamburger Sidebar Performance (`v2.47.3`)
- **CSS Drawer & Overlay Optimization (`resources/css/filament/kamkaj/theme.css`)**: Removed stacked `-200%` off-screen transforms (`translate` + `transform`), animated `width`/`min-width`/`max-width` layout reflows, full-viewport animated `backdrop-filter: blur(8px)`, and root `.fi-layout:has(...)` invalidations under `< 1024px`. Fixed mobile sidebar width upfront (`contain: layout style paint`), switched to a fast `180ms` compositor-only `translate` slide, lightweight `150ms` opacity overlay, and `touch-action: manipulation` on topbar/sidebar toggles.
- **Gesture Contention Fix (`resources/views/filament/mobile-sidebar-gestures.blade.php`)**: Excluded `.fi-topbar`, `.fi-topbar-open-sidebar-btn`, `.fi-topbar-close-sidebar-btn`, and sidebar toggle buttons from edge-swipe capture and click-outside interception, hid `#mobile-edge-handle` natively via Alpine `x-show`, exited fast outside the left edge threshold before forced layout/DOM checks, and attached `{ passive: false }` move listeners only while actively swiping.

### 129. Roster Management Naming & Roster Done Toggle (`v2.47.4`)
- **Sidebar & Copy Standardization (`ManualAttendanceEmployeeResource`, `ManualAttendanceStaffResource`)**: Kept class names, slugs, and Shield policies intact while renaming UI labels under `Roster Management` to: `1. Manual Rosters Employees` (`sort 9`), `2. Monthly Manual Rosters` (`sort 10`), `3. Manual Attendance Employees` (`sort 11`), `4. Monthly Manual Attendances` (`sort 12`), and aligned form/table/checklist copy across both resources.
- **Roster Done Switch (`ViewMonthlyManualRoster.php`)**: Converted `is_roster_updated` (`Roster Done`) from `CheckboxColumn` to `ToggleColumn` (`onColor('success')`, `offColor('gray')`).

### 130. Filtered & Scoped OT Monthly Excel Downloads (`v2.48.0`)
- **Unified Export Modal (`ViewOvertimeReport.php`, `OvertimeReportService.php`, `OvertimeReportPrintController.php`, `v2.48.0`–`v2.48.1`)**: Replaced static `Download Excel` GET links with a single `downloadExcel` modal supporting **Full OT Report (.xlsx)**, **Block-wise OT (.xlsx)** (`v2.48.1`, two-sheet OpenSpout workbook with `Block-wise Totals` + `TOTAL` row and `Employee Breakdown`), and **Totals Only (.xlsx)** scoped by `Respect Applied Sheet Filters`, `Specific Departments Only`, `Specific Employees Only`, or `All Employees`. Unified query logic via `OvertimeReportService::buildFilteredEmployeesQuery()`, `resolveScopedBlockIds()`, `buildFilteredExportPayload()`, `buildBlockwiseExportPayload()`, and multi-sheet `streamXlsxPayload()`.

### 131. Mobile Dimmed Overlay & Instant Hamburger Tap Fix (`v2.48.2`)
- **Root Cause**: In `v2.47.3`, `cleanupStyles()` in `mobile-sidebar-gestures.blade.php` ran on `livewire:navigated` (immediately after Alpine initialization) and removed `.fi-sidebar-close-overlay`'s inline `display: none` while `_x_isShown` remained `false`. With the `.fi-layout:not(:has(.fi-sidebar.fi-sidebar-open)):not(:has(.fi-sidebar.fi-sidebar-dragging))` CSS guard removed, `.fi-sidebar-close-overlay` (`fixed inset-0 z-30`, `rgba(6, 9, 16, 0.54)`) rendered across the whole viewport and `.fi-topbar` (`z-30` earlier in DOM), dimming everything below `#mobile-edge-handle` (`z-40`) and intercepting hamburger taps.
- **Fix (`mobile-sidebar-gestures.blade.php`, `theme.css`)**: Added store-aware `syncOverlayState()` so `cleanupStyles()` preserves `display: none` when `!isOpen`, restored strict CSS isolation on `.fi-sidebar-close-overlay`, elevated mobile `.fi-sidebar` to `z-index: 35`, added `pointer-events: none` to `.fi-topbar::before` and toggle button SVGs, and implemented `pointerup`/`touchend` toggle handling with coordinate-matched phantom click suppression on topbar/sidebar hamburger buttons so opening responds instantaneously like `#mobile-edge-handle`.

### 132. Mobile Sidebar 3.8s Open Reflow Bottleneck & Blank Slide Fix (`v2.48.3`)
- **Root Cause**: Video analysis (`storage/issue vids`) and Chrome 6x-CPU CDP profiling revealed that `->sidebarCollapsibleOnDesktop()` attaches `x-show="$store.sidebar.isOpen"`, `x-transition:enter="fi-transition-enter"`, `x-collapse.duration.200ms`, and `x-tooltip.html` (Tippy.js) across ~60+ sidebar links and 10+ groups (~140 nodes), causing `11.6s` (6x CPU) / `3.83s` (mobile device) interleaved style+layout recalculations and an `opacity: 0` blank menu flash whenever the hamburger opened the drawer.
- **Fix (`mobile-sidebar-optimize.blade.php`, `KamkajPanelProvider.php`, `theme.css`, `mobile-sidebar-gestures.blade.php`)**: Added `PanelsRenderHook::SCRIPTS_BEFORE` mobile pre-boot optimizer (< 1024px) stripping desktop rail transitions/collapse/tooltips cleanly while keeping group accordion toggling and leaving desktop >= 1024px untouched, scoped `:has()` CSS guards to `> .fi-sidebar`, disabled mobile sticky `.fi-topbar` backdrop blur, and cut 6x-CPU hamburger open latency from `11,643ms` to `~180ms`.

### 133. ID Card Fines Module & ID Card Requests Integration (`v2.49.0`)
- **Schema & Model (`2026_12_28_171527_create_id_card_fines_table`, `2026_12_28_171528_sync_id_card_fine_permissions`, `IdCardFine`, `IdCardFinePolicy`)**: Added `id_card_fines` (FKs to `employees.employee_code`, `id_card_requests.id`, `users.id`), enforcing fixed `NPR 500.00` (`IdCardFine::FIXED_AMOUNT`), `HasActionLogs` audit trail, and two-stage HR & Finance acknowledgements synced via Shield (`HrAcknowledge:IdCardFine`, `FinanceAcknowledge:IdCardFine`).
- **IT Resource & Exports (`IdCardFineResource`, `IdCardFineForm`, `IdCardFinesTable`, `ListIdCardFines`, `IdCardFineExportService`)**: Placed under `IT` (`navigationSort = 6`) with pending-ack nav badge, live employee card preview, optional `id_card_request_id` selector, 5 tabs, filters, HR/Finance ack single & bulk actions, and `.xlsx`/`.csv` exports.
- **Cross-Module Integration (`IdCardRequest`, `IdCardRequestsTable`, `Employee`, `EmployeeWorkHistoryService`, `employee-profile-view`, `ItOverviewWidget`)**: Added `Log Fine` row action and fine status column on `ID Card Requests`, employee work history & profile display, and pending/total ID Card Fines card + quick link inside `ItOverviewWidget`.

### 134. Employee Profile Work History Timeline Fix & Smarter UI Upgrade (`v2.49.1`)
- **Timeline Root Cause & Fix (`employee-profile-page.blade.php`)**: `#ep-timeline-progress` previously scaled against `(vh * 0.65 - spineRect.top) / spineRect.height`, preventing the line from reaching the bottom node near the end of the page, while static `top-2`/`bottom-2` offsets extended past the first/last dots and `var(--wk-hairline)` faded out behind the backdrop. Switched to dynamic first-visible-node to last-visible-node center geometry aligned on a strict `16px` axis (`ResizeObserver` + post-reveal frame sync), finishing cleanly to `scaleY(1)` when the last node enters view or scroll reaches page bottom.
- **Formatting & Smart Profile Upgrades (`EmployeeWorkHistoryService.php`, `employee-profile-page.blade.php`, `employee-contract-timeline.blade.php`, `employee-slideover-view.blade.php`)**: Standardized `NPR` currency and clean TitleCase periods/statuses (`September 2026`, `Cleared`, `Deduct`), added `Milestones` category pill, live timeline search, multi-card `Expand All / Collapse All`, career/fines summary bar, contextual hero status alerts, `-` placeholder filtering for missing fields inspection drawer, header scroll-spy, `Share` link copy, contract progress bar, monogram avatar fallback, and verified desktop/mobile (`1440x900` & `390x844`) dark/light rendering in Chrome CDP (`<= 0.09px` spine delta, zero horizontal overflow).

### 135. Public SEO Indexing, Logged-Out Privacy, Security Hardening & Global Speed Optimization (v2.50.0)
- **Public Indexing & Sitemap (`public/robots.txt`, `routes/web.php`, `config/services.php`, `welcome.blade.php`, `salary-calculator/index.blade.php`, `docs/api-docs.blade.php`)**: Allowed crawling strictly on `/`, `/salary-calculator`, and `/api-docs` with dynamic `/sitemap.xml`, canonical links, OpenGraph/JSON-LD metadata, optional `GOOGLE_SITE_VERIFICATION`, and internal footer crawl links while blocking private routes.
- **Privacy & Security (`ShowEmployeeProfilePreview`, `SecurityHeadersMiddleware`, `ApiTokens`, `routes/api.php`, `EmployeeApiController`, `HtmlSanitizer`, RBAC)**: Logged-out `/employees/{employee}/profile` cards now expose only Name + Photo (`noindex, nofollow, noarchive`); REST APIs require `auth:sanctum` bearer tokens managed via `System Settings -> API Tokens`; global `SecurityHeadersMiddleware` sets CSP, frame/content-type/referrer/permissions headers and default `X-Robots-Tag: noindex`; `/reports/*` and print controllers enforce `auth` + policy/permission checks; and `HtmlSanitizer` strips unsafe scripts/handlers from generated letter HTML while preserving A4 pagination markers.
- **Performance & Indexing (`NavigationBadgeCache`, `TabCountCache`, Widgets, `FloatingChatWidget`, `2026_12_28_181902_add_performance_indexes_to_core_tables`, `.htaccess`)**: Consolidated 20 nav badges and 20 multi-tab `List*` pages into event-invalidated cached queries, aggregated all 9 dashboard widgets and eliminated N+1 loops in `EmployeesTable`, `DesignationsTable`, and `ReportController`, deferred chat delivery writes and gated closed chat drawer DOM, added indexes across 22 core tables, and configured Apache gzip + immutable Vite/font caching.
- **SSF Upload Generator Link Fix (`ssf-upload-generator.blade.php`, `v2.50.1`)**: Replaced the deprecated `filament.kamkaj.resources.employees.index` + `tableSearch` row link with `route('employees.profile', ['employee' => $record['employee_code']])` so each row's external-link icon opens the dedicated Employee Profile page directly in a new tab.
- **Optional OT Date Toggle (`ViewOvertimeReport`, `view-overtime-report.blade.php`, `v2.50.2`)**: Added `$adjIncludeDate` (default `false`) and an Alpine-entangled **Include OT Date** switch in the OT adjustment modal for both Normal and Special OT so `OT Date` only displays when toggled on and dateless adjustments save `adjustment_date = null` cleanly with `No Date` display badges.
- **Pre-Deployment Client Countdown Warning (`DeployMaintenanceCommand`, `DeployMaintenanceUpdated`, `deploy-maintenance-wall.blade.php`, `scripts/deploy.sh`, `v2.51.0`)**: Added a 10-second `countdown` phase before `deploy:maintenance on` (`--countdown=N` / `--skip-countdown` + `SIGINT` cleanup in `scripts/deploy.sh`), displaying a fixed top-center collapsible non-dismissible pill (`00:10`) via Reverb WebSockets + stateless zero-DB `/deploy-maintenance-status` polling across Filament panels and standalone workspace layouts (`employee-profile`, `letters/layout`, `salary-calculator`).
- **Persistent SSF Upload Generator Exclusions (`SsfUploadGenerator`, `ssf-upload-generator.blade.php`, `v2.51.1`)**: Replaced volatile session-only `ssf_generator_excluded` storage with database persistence via `AppSetting::get/set('ssf_generator_excluded_codes')` so excluded records survive PC/browser restarts, logouts, and `Regenerate List` refreshes, backed by `getExcludedRecords()` synchronization.
- **SSF WhatsApp HOD Copy Button (`SsfUploadGenerator`, `ssf-upload-generator.blade.php`, `v2.51.2`)**: Loaded employee `department` alongside `designation` in generator records, expanded search matching to include department, and added a **Copy for WhatsApp** button (`buildWhatsAppCopyText()`) formatting visible/non-excluded records with bold employee codes, names, departments, and designations ready to paste in HOD chats.
- **ID Card Requests UI Redesign (`IdCardRequestResource`, `ListIdCardRequests`, `IdCardRequestsTable`, `v2.51.3`)**: Fixed `New ID Card Request` label casing, moved `Send to Discord` into page header actions, eliminated 9-column horizontal overflow via stacked `Employee` (`Name` + `Designation`) and `Requested` columns, wrapped `IT Notes`, status-colored left row borders, clickable `Status` badges + 1-click `advance_status`, `RecordActionsPosition::BeforeColumns` with `ViewAction` slide-over + `Log Fine` + `ActionGroup`, `Department` filter, and bulk `Update Status`.
- **Per-User Default OT Block Preference (`User`, `ViewOvertimeReport`, `view-overtime-report.blade.php`, `2026_12_29_135412_add_default_ot_block_id_to_users_table`, `v2.52.0`)**: Added persistent nullable `users.default_ot_block_id` FK and `User::defaultOtBlock()` relation, exposing Star (`☆/★`) toggles on accessible block pills plus a `Default` selector and `Reset` button beside `Assign Hotkeys`; pre-selects on `ACTIVE BLOCK` and `openCell()` `Add Entry` modal (reverting to first accessible block on reset/revocation) while keeping Adjustment Block optional (`None`).
- **Biometric Allotment Create & Create Another (`ListBiometricAllotments`, `BiometricAllotmentForm`, `v2.52.1`)**: Configured `CreateAction::preserveFormDataWhenCreatingAnother(['department_id', 'shift', 'join_date'])` to carry forward Department, Shift, and Joined Date across **Create & create another** runs, and added a schema-scoped `reset-schema-component-state` listener on `TextInput::make('name')` during `create` to autofocus Full Name after storing each record.
- **Biometric Allotment Join Date Conversion Fix (`BiometricAllotmentsTable`, `BiometricAllotmentForm`, `CleanDatePicker`, `v2.52.2`)**: Replaced raw `Carbon::parse()` on comma-formatted `"d F, Y"` joining dates (which PHP `strtotime()` misread as `HH:MM` and defaulted to the current year) with `Employee::parseDateValue()` across single/bulk employee conversion, `BiometricAllotmentForm` hydration/dehydration, and `CleanDatePicker` state casts.
- **Employee Onboarding Freeze & Targeted Sheet Sync Fix (`modal-scroll-lock-guard`, `KamkajPanelProvider`, `EmployeeObserver`, `GoogleSheetsService`, `v2.52.3`)**: Registered `modal-scroll-lock-guard` in `KamkajPanelProvider` to deactivate `isTrapActive` on `close-modal-quietly` before stacked confirmation modals capture `overflow: hidden` and clear orphaned `document.documentElement` scroll locks after modal stack closure; added `GoogleSheetsService::hasMappedChanges()` and moved `EmployeeObserver` sync handling to `created()` and `updated()` so updates touching only unmapped DB columns (`onboarded`, etc.) skip blocking Google Sheets API calls.
- **OT Report Download & Print Roles & Permissions Control (`OvertimeReportResource`, `ViewOvertimeReport`, `OvertimeReportPrintController`, `OvertimeReportService`, `OvertimeSummary`, `v2.52.4`)**: Added `DownloadExcel:OvertimeReport` and `PrintBlockwise:OvertimeReport` to `OvertimeReportResource::getShieldResourcePermissions()` (synced via `2026_12_29_162640_sync_overtime_report_download_and_print_permissions`), replaced hardcoded `hasRole(['super_admin', 'HR', 'Finance'])` gates on `ViewOvertimeReport` with `canShield()` + controller route authorization, and enforced both `$excludedEmployeeCodes` and `$scopedBlockIds` across `OvertimeSummary`, `Print Finance Summary`, `Print Block-wise OT`, and Summary/Daily Excel exports.
- **Auto-Restrict Assigned OT Block Users & `ViewAllBlocks` Override (`User`, `OvertimeReportResource`, `OvertimeEntryResource`, `ManageOtSettings`, `v2.52.5`)**: Updated `User::canViewOtherOtBlocks()` to automatically restrict block-assigned users to their own assigned block(s) across OT Sheet, Print Block-wise OT, OT Summary, OT Entries, and Excel exports unless `super_admin` or granted `ViewAllBlocks:OvertimeReport` in Roles & Permissions (`2026_12_29_164957_sync_view_all_blocks_overtime_permission`), while unassigned users (HR/Finance) remain unrestricted.
- **Panel Notices Login Page Display Controls (`PanelNotice`, `PanelNoticeForm`, `PanelNoticesTable`, `panel-notices-banner.blade.php`, `auth/login.blade.php`, `v2.53.0`)**: Added `show_in_panel` and `show_on_login` (`2026_12_30_094410_add_display_locations_to_panel_notices_table`) so Super Admins control whether each notice appears in the Portal, on the Sign-in page, or both; added validation preventing role-targeted notices on guest login, `Display On` table badges/filters, `PanelNotice::activeForLoginPage()`, `/panel-notices/login`, and `<x-panel-notices-banner variant="login" />` above the Sign-in card.
- **Panel Notice Icon Picker & Badge Length Cap (`PanelNotice`, `PanelNoticeForm`, `PanelNoticesTable`, `panel-notices-banner.blade.php`, `v2.53.1`)**: Added `icon` (`2026_12_30_100033_add_icon_to_panel_notices_table`) with 14 selectable Heroicons rendered via inline SVG previews in `PanelNoticeForm`, dynamic SVG lookup in `panel-notices-banner.blade.php`, and badge icon + filter in `PanelNoticesTable`; tightened `badge_label` form cap to 20 characters with banner truncation guards.
- **Panel & Login Notices Carousel Slider (`panel-notices-banner.blade.php`, `v2.53.2`)**: Replaced vertical stacking with a compact horizontal `duration-500 ease-in-out` carousel advancing every `5000ms` (with hover/focus pause, touch/pointer drag-swiping, **Previous / Next** controls, pagination dots, and automatic `activeIndex` clamping on dismissal or live refresh).
- **Opt-In Adaptive Notice Countdown (`PanelNotice`, `PanelNoticeForm`, `PanelNoticesTable`, `panel-notices-banner.blade.php`, `v2.53.3`)**: Added `show_countdown` (`2026_12_30_103855_add_show_countdown_to_panel_notices_table`) enabled when `ends_at` is set; added `PanelNotice::toBannerResponse()` (`server_now_ms` + `ends_at_ms`), adaptive relative/live-seconds pill (`Ends in 3d 4h`, `Ends in 2h 15m`, `Ends in 14m 05s`), and automatic carousel expiry removal at zero.
- **Tips Report Selectable-Column Excel Export & Shield Permission (`TipsReportExportService`, `TipsReportResource`, `ViewTipsReport`, `v2.54.0`)**: Added `DownloadExcel:TipsReport` (`2026_12_30_115417_sync_tips_report_download_excel_permission`, initially granted only to `super_admin`) and `TipsReportExportService` powering a **Download Excel** modal on `ViewTipsReport` with 31 selectable snapshot columns, tab/report scoping, `Release`/`Hold` filtering, combined vs per-department sheets, TOTAL rows, and optional Collections & Distribution Summary sheet.
- **Configurable Loyalty Bonus (LBS) 70% / 30% Split & Finance Settings (`LoyaltyBonusSettingsService`, `ManageLoyaltyBonusSettings`, `SalaryCalculatorController`, `resources/views/salary-calculator/index.blade.php`, `v2.55.0`)**: Updated LBS defaults from `55% / 45%` to `70% Released / 30% Held` over `24` months via `AppSetting` (`loyalty_bonus_release_percentage`, `loyalty_bonus_hold_percentage`, `loyalty_bonus_hold_months`); added **Finance -> Loyalty Bonus Settings** (`HasPageShield` permissions `Page:View:ManageLoyaltyBonusSettings` / `Page:Save:ManageLoyaltyBonusSettings`, initially granted only to `super_admin`, with complementary 100% split lock, configurable hold months, live preview, and Action Log history) and wired dynamic LBS percentages, cycle months, and Loyalty Bonus clipboard breakdown (`copySummary()`) into the Salary Calculator.
- **Birthday List Leaving-Date Filtering & Parity (`BirthdayListService`, `ReportController`, `BirthdayListWidget`, `AppServiceProvider`, `v2.55.1`)**: Unified `/reports/birthdays` and `BirthdayListWidget` under `BirthdayListService::getEmployeesForMonth()`, excluding both `Active` and `Resigning This Month` employees when a non-cancelled `Leaver` `leaving_date` falls before their birthday day in the selected month while keeping `Resigning This Month` employees without a recorded leaving date; ensured `AppServiceProvider` seeds `waldo:widgets:version` at `1` before `Cache::increment()` for immediate first-save cache invalidation.
- **ID Card Prints Sequential Row Actions & Dropdown Menu (`IdCardPrintReportItem`, `ViewIdCardPrintReport`, `v2.55.2`)**: Fixed `Mark as Printed` showing on `Released`/`In Office`/`Pending`/`On Hold` rows by gating 1-click transitions sequentially (`Pending` -> `Send for Print`, `Sent for Print` -> `Mark as Printed`, `Printed` -> `Mark In Office`, `In Office` -> `Mark Released`, hidden on `Released`/`On Hold`) via `IdCardPrintReportItem::workflowSteps()` and `makeProgressiveStatusActions()`, and grouped `Edit`/`Remove` into a compact `More actions` `ActionGroup` beside `Status`.
- **Export-Only ID Card Overrides & Direct Request Card Downloads (`GenerateIdCards`, `IdCardGenerationService`, `IdCardRequestQuickGenerator`, `IdCardRequestsTable`, `ListIdCardRequests`, `id-card-circle-cropper`, `v2.56.0`)**: Added card-only temporary variable & inline circle-cropped photo overrides (`cardOverrides`) across **Generate ID Cards** and **ID Card Requests** (leaving master Employee Directory & `EmployeeIdPhotos` untouched); added `Requests` source mode alongside an instant `generate_id_card` modal and **Generate ID Cards (ZIP)** bulk action on **ID Card Requests** supporting both `Existing Employee` and `Custom Entry` requests, automatically updating `Pending` requests to `Designed` on JPG/ZIP download.
- **Calendar Date Pickers & Card Tenure Controls Across All ID Card Workflows (`IdCardPrintReport`, `IdCardValidityFields`, `ManageIdCardPrintSettings`, `IdCardPrintReportForm`, `ViewIdCardPrintReport`, `GenerateIdCards`, `IdCardRequestQuickGenerator`, `InteractsWithIdCardStudio`, `ad-date-picker`, `theme-select`, `id-card-date-tenure-controls`, `v2.57.0`)**: Added preset card validity tenures (`1_month`–`3_years` + `custom`) computing inclusive `addMonthsNoOverflow($months)->subDay()` expiry dates, inverse `inferTenureFromDates()`, and configurable global `id_card_default_tenure` (default `1_year`) in `ManageIdCardPrintSettings`; standardized all ID card batch, item, generator, override modal, quick request, and Template Studio preview date controls to custom calendar pickers + tenure dropdowns with live `Expires:` preview text and conditional `Custom Expiry Date` visibility (`->dehydratedWhenHidden()`).
- **Modal Date-Picker Scroll Preservation & Quick Generator Date Persistence (`clean-date-picker`, `ad-date-picker`, `modal-scroll-lock-guard`, `IdCardRequestQuickGenerator`, `id-card-request-quick-generator`, `v2.57.1`)**: Stopped non-input mouse clicks inside `CleanDatePicker` / `AdDatePicker` panels from stealing trigger focus (restoring focus to `$refs.trigger` with `{ preventScroll: true }` on close/select/clear/`Esc`), wrapped `Alpine.morph` in `modal-scroll-lock-guard.blade.php` to strip `x-cloak` from open modals and restore `.fi-modal-content` / `.overflow-y-auto` scroll offsets across `->live()` partial morphs, and removed the per-render reset in `IdCardRequestQuickGenerator::getQuickPayloadProperty()`.
- **Biometric Allotments Converted Employee Profile Shortcut (`BiometricAllotment`, `BiometricAllotmentResource`, `BiometricAllotmentsTable`, `v2.57.2`)**: Added `BiometricAllotment::employee()` eager loading and a compact `viewConvertedEmployee` icon button on converted rows that opens the matching employee's View modal in `EmployeeResource` (`tableAction=view&tableActionRecord=...` plus `tab=all` when non-Active); added `HasResourceShield` (`ViewConvertedEmployee:BiometricAllotment`, seeded to `HR` and `super_admin`) and gated button visibility on both `ViewConvertedEmployee:BiometricAllotment` and `EmployeeResource` view access.
- **Quick ID Card Request Live Preview Initialization Fix (`id-card-request-quick-generator`, `v2.57.3`)**: Eliminated the out-of-root `<script>` block that did not execute inside Filament's AJAX `modalContent` partial morph and moved the preview Alpine controller inline (`initialPayload: @js($payload)`) under the single Livewire root `<div>`, restoring `<canvas>` preview painting and download button bindings inside the **ID Card Requests** modal.
- **Employee Cards Quick SSF ID Entry (`EmployeesTable`, `v2.57.4`)**: Added an inline `assign_ssid` compact modal (`->slideOver(false)->modalWidth('md')`) on `TextColumn::make('ssid')` when `blank($record->ssid)` and `EmployeeResource::canEdit($record)`, restricting `copyable` to filled SSIDs and flushing `TabCountCache` on save while `EmployeeObserver` syncs to Google Sheets.
- **Employee Card Layout & In-App QR Camera Scanner Fixes (`EmployeesTable`, `ListEmployees`, `id-card-engine.js`, `verify-id-card.blade.php`, `v2.57.5`)**: Fixed card DOM breakage caused by column-level `->action(...)` nesting a `<button>` inside `<button class="fi-ta-record-content">` by triggering `ListEmployees::openAssignSsidModal()` / `assignSsidAction()` from `extraAttributes` (`role="button"`, `x-on:click.prevent.stop`); replaced `Html5Qrcode.start()` in **Verify ID Card** with `WaldoQrScanner.startLiveScanner()` pairing full-frame HD `BarcodeDetector` (`qr_code`) and 1:1 un-distorted multi-scale QR-only ZXing crops with white quiet-zone padding and continuous autofocus.
- **Inline SSF ID Entry on Employee Directory Cards (`EmployeesTable`, `ListEmployees`, `employee-ssid-inline`, `v2.57.6`)**: Replaced the quick-assign modal with a searchable `ViewColumn` inline Alpine editor (`employee-ssid-inline.blade.php`) that switches `SSID not assigned` into an autofocused input (`Enter` saves via `ListEmployees::assignSsidInline()` / `EmployeesTable::assignSsid()`, `Escape` or outside click cancels, `mousedown.prevent.stop` + Space/Enter isolation keeps outer `.fi-ta-record-content` unclicked) while preserving click-to-copy for assigned SSIDs.
- **ID Card Print Exceptions, Left-Job Voiding & Next Batch Reprint Queue (`IdCardReprintQueueItem`, `IdCardBatchExceptionService`, `ListIdCardPrintReports`, `ViewIdCardPrintReport`, `IdCardVerificationService`, `v2.59.0`)**: Added `Damaged` (`damaged`), `Reprint Queued` (`reprint queued`), and `Void / Left Job` (`void`) batch statuses alongside `id_card_reprint_queue` (`2027_01_01_105211_create_id_card_reprint_queue_table`) so spoiled/promoted cards stay accurately logged in their source batch while holding live-updated replacements cleanly for the next batch via **New ID Card Batch** (`include_reprint_queue`) or **Pull Held Reprints**; added automatic Directory diff (`Live DB:` mismatch) and left-job alerts, **Void All (Discard Cards)**, auto-cancellation on void/separation, `Damaged`/`Void` QR verification blocks, and `Void` exclusion from default batch ZIP generation.
- **Public ID Card QR Verification & Card Override Snapshots (`routes/web.php`, `IdCardVerificationController`, `verify-result.blade.php`, `IdCardVerificationService`, `IdCardGenerationService`, `v2.60.0`)**: Opened existing `/verify/{token}` QR URLs publicly (throttled + `noindex`, requiring zero reprints) using `IdCardVerificationService::resolveVerdict()` so external viewers see exact employment status and printed/overridden card details (`EmployeeIdVerification.card_snapshot` + `temp_photo_path` synced on JPG/ZIP export and batch edits) without creating log noise or exposing internal batch/log/scanner controls, while keeping audit logging strictly inside `VerifyIdCard`.
- **OT Adjustment Preferred Default Block & Option A Visibility (`OvertimeReportService`, `ViewOvertimeReport`, `OvertimeReportResource`, `OvertimeSummary`, `OvertimeReportPrintController`, `v2.60.1`)**: Updated `ViewOvertimeReport::openAdjustment()` to pre-select `$this->resolveDefaultBlockId()` (respecting saved preferred OT block while keeping `None` optional), and introduced `OvertimeReportService::resolveUnblockedCreatorUserId()` + `applyAdjustmentVisibilityScope()` so block-scoped users see adjustments in their assigned blocks plus `ot_block_id IS NULL` adjustments they created (`created_by`), keeping `periodStatsCache` keyed per user and respecting explicit block filters across OT sheets, modals, stats, print views, and Excel exports.
- **Split-Screen View ID Card Print Workspace, Record View Modal & Test-Leak Lockdown (`ViewIdCardPrintReport`, `view-id-card-print-report.blade.php`, `item-view-modal.blade.php`, `theme.css`, `DetectsTestingEnvironment`, `GoogleSheetsService`, `BiometricSheetsService`, `tests/TestCase.php`, `v2.61.0`–`v2.61.3`)**: Rebuilt `ViewIdCardPrintReport` into a viewport-locked `~30% / ~70%` split workspace (zero outer page scroll on desktop via dynamic `rect.top` viewport height calculation, independent scrollable left sidebar + `.fi-ta-content-ctn` row viewport with sticky `top: 0` `<thead>` and pinned pagination) featuring batch info/exports, a searchable Department dropdown, 2-column clickable status filter cards (removing the old status bar and multi-row pills), compact table columns (`Employee` + `Dept • Desig` + `Live DB` diff), hidden `Resolve Records` header button when `resolvablePendingCount === 0` (`v2.61.3`), and a row-click / **View** slide-over modal (`item-view-modal`) with circular ID photo, full untruncated details, Directory comparison, logs, and quick status actions (hotfixed `@php` imports in `v2.61.1`); hardened `GoogleSheetsService`, `BiometricSheetsService`, and `Tests\TestCase` (`sqlite::memory:` + `Http::preventStrayRequests()`) against test-time external syncs.





















