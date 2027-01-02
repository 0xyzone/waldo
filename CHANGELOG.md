# Changelog

All notable changes to the **Waldo Enterprise Operations Portal** are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.63.4] - 2027-01-02

### Changed
- **Tailwind v4 Canonical Classes (`view-overtime-report.blade.php`, `contract-milestone-toggle.blade.php`)**:
  - Replaced bracketed spacing/opacity and `bg-gradient-to-*` classes with canonical Tailwind v4 classes (`min-w-22.5`, `left-22.5`, `min-w-40`, `min-w-30`, `min-w-13`, `lg:min-h-104`, `min-h-9`, `w-76`, `bg-linear-to-*`, and `/2`–`/6` opacity utilities).

## [2.63.3] - 2027-01-02

### Changed
- **Tailwind v4 Canonical Classes (`item-action-logs-modal.blade.php`)**:
  - Replaced `dark:hover:bg-white/[0.03]` with `dark:hover:bg-white/3` and `dark:bg-white/[0.02]` with `dark:bg-white/2`.

## [2.63.2] - 2027-01-01

### Changed
- **OT Monthly Reports Listing Layout (`OvertimeReportResource`)**:
  - Converted the wide horizontal table into a responsive `contentGrid` (`1`/`2`/`3` columns) card layout showing Period, Cutoff, Lockdown Timer, Staff/Hours pills, HR & Finance Validation statuses, and directly reachable card actions with zero horizontal overflow.

## [2.63.1] - 2027-01-01

### Added
- **Remove Lockdown Button & Relative Locked Time (`ViewOvertimeReport`, `view-overtime-report.blade.php`)**:
  - Added a `Remove Lockdown` button inside the `Edit Lockdown Timer` modal (`extraModalFooterActions`) to clear `lockdown_at` and broadcast the unlock live via WebSocket.
  - Updated the `Lockdown Active` badge to display relative time (`diffForHumans()`) alongside the deadline timestamp when the deadline has already passed.

## [2.63.0] - 2027-01-01

### Added
- **Live WebSocket OT Lockdown Sync & Human-Readable Countdown (`OvertimeReportLockdownUpdated`, `OvertimeReport`, `ViewOvertimeReport`, `view-overtime-report.blade.php`)**:
  - Created `OvertimeReportLockdownUpdated` (`ShouldBroadcastNow` on `overtime.report.{id}`) and dispatched it automatically from `OvertimeReport::booted()` whenever `lockdown_at` changes.
  - Subscribed `ViewOvertimeReport` via Laravel Echo to invoke `syncLiveLockdownState()`, updating the lockdown banner, countdown, and input lock state across all connected viewers without a page reload.
  - Formatted the countdown timer in human-readable units (e.g. `1 day 2 hrs 15 mins 30 secs`).

## [2.62.1] - 2027-01-01

### Fixed
- **OT Sheet Lockdown Copy & Viewport Overflow (`view-overtime-report.blade.php`)**:
  - Updated the HR Validation subtitle and table legend to show `Locked by deadline` / `OT entries locked by submission deadline` when locked by the Lockdown Timer instead of saying entries remain editable or were locked by HR.
  - Constrained `ot-sheet-desktop` and `sheetScroller` with `w-full min-w-0 max-w-full` (and `w-max min-w-full` on `<table>`) so the wide date grid scrolls horizontally inside its container without overflowing the screen.

## [2.62.0] - 2027-01-01

### Added
- **OT Reports Scheduled Lockdown Timer (`OvertimeReport`, `OvertimeReportResource`, `ViewOvertimeReport`, `view-overtime-report.blade.php`)**:
  - Added `lockdown_at` and `lockdown_set_by` to `overtime_reports` (`2027_01_01_222100_add_lockdown_at_to_overtime_reports_table.php`) and synced the `ManageLockdown:OvertimeReport` Shield permission (`2027_01_01_222150_sync_manage_lockdown_overtime_permission.php`).
  - Added `isLockdownActive()`, `isLockedForUser()`, and `canUserManageLockdown()` on `OvertimeReport` so all OT entry/adjustment mutations (including `OvertimeEntryResource` via `isPeriodLockedForDate()`) lock automatically once the deadline passes for everyone except `super_admin`, while HR and Finance validations continue normally.
  - Added `Submission Lockdown Timer` (`CleanDatePicker` + `CleanTimePicker`) on `OvertimeReportResource` form, a `Lockdown Timer` badge column on `OT Monthly Reports`, a quick `Lockdown Timer` header action in `ViewOvertimeReport`, and a live Alpine countdown chip in the OT sheet banner that auto-refreshes to lock the sheet at deadline.

## [2.61.3] - 2027-01-01

### Fixed
- **Hide `Resolve Records` When Not Applicable (`ViewIdCardPrintReport`)**:
  - Added memoized `getResolvablePendingCountProperty()` (short-circuiting when `pendingCount === 0`) and gated `Action::make('resolveRecords')` with `->visible(...)` so the button stays hidden once cards have been sent for print or have no resolvable left-job `Pending` items.

## [2.61.2] - 2027-01-01

### Changed
- **Viewport-Locked View ID Card Print Workspace (`view-id-card-print-report.blade.php`, `theme.css`)**:
  - Locked the split layout on desktop (`lg`+) to the exact remaining viewport height (`window.innerHeight - top - 14px`) matching the OT Report Sheet behavior so no outer page scrolling is required.
  - Made the left sidebar compact enough to display batch details, searchable department dropdown, and all 10 clickable status cards cleanly with independent internal overflow, while keeping the right table toolbar, `<thead>` column header (`position: sticky; top: 0`), and pagination fixed around a scrollable `.fi-ta-content-ctn` row viewport.

## [2.61.1] - 2027-01-01

### Fixed
- **Blade Compilation Hotfix (`view-id-card-print-report.blade.php`, `item-view-modal.blade.php`)**:
  - Replaced `use` namespace statements inside `@php` blocks with fully-qualified class references so Filament component closures compile cleanly without `ParseError`.

## [2.61.0] - 2027-01-01

### Changed & Added
- **Split-Screen ID Card Print Workspace (`ViewIdCardPrintReport`, `view-id-card-print-report.blade.php`, `theme.css`)**:
  - Replaced stacked header banners, redundant status bar, and multi-row department pills with a clean `~30% / ~70%` two-column layout: left sidebar hosts the batch overview card, export/print buttons, compact searchable **Department Filter** dropdown with live counts, 2-column clickable status filter cards (`toggleStatusFilter()`), and exception alerts.
  - Dedicated the right ~70% panel to the ID card items table with a sticky column header (`position: sticky` below `.fi-topbar-ctn` using `overflow-x: clip`), consolidated status/department count queries into `GROUP BY` aggregates, and refined default visible columns (`#`, `Code`, `Employee` with `Department • Designation` and `Live DB:` diff subtext, `Employee Status`, `ID Card Status`, Actions) while preserving full toggleable columns.
- **ID Card Print Record View Modal (`item-view-modal.blade.php`, `ViewIdCardPrintReport`)**:
  - Added `Action::make('viewItem')` triggered by clicking any row (`->recordAction('viewItem')`) or the row **View** button, displaying the employee's circular ID photo, QR verification status/link, untruncated batch card details & notes, Live Employee Directory diff highlights, recent Action Logs, and quick status/exception actions.
- **Permanent Test-Leak Lockdown (`DetectsTestingEnvironment`, `GoogleSheetsService`, `BiometricSheetsService`, `tests/TestCase.php`)**:
  - Guarded `GoogleSheetsService` and `BiometricSheetsService` with `DetectsTestingEnvironment::isTestingEnvironment()` so tests/PHPUnit never initialize live Google Clients or mutate live Sheets, and locked `Tests\TestCase` to `testing` + `sqlite::memory:` with `Http::preventStrayRequests()`.

## [2.60.1] - 2027-01-01

### Fixed
- **OT Adjustment Preferred Default Block (`ViewOvertimeReport`)**:
  - Updated `openAdjustment()` to default `$adjBlockId` using `$this->resolveDefaultBlockId()` so saved preferred blocks (or first accessible blocks) are automatically selected, while keeping `None` (`ot_block_id = NULL`) optional without block restrictions.
- **Unblocked Adjustment Visibility for Block-Restricted Users (`OvertimeReportService`, `ViewOvertimeReport`, `OvertimeReportResource`, `OvertimeSummary`, `OvertimeReportPrintController`)**:
  - Added `OvertimeReportService::resolveUnblockedCreatorUserId()` and `OvertimeReportService::applyAdjustmentVisibilityScope()` so users restricted by assigned blocks (or with no assigned blocks and `can_view_other_ot_blocks = false`) see adjustments in their assigned blocks **plus** `ot_block_id IS NULL` adjustments they created (`created_by`), instead of SQL `WHERE ot_block_id IN (...)` hiding their own `None`-block records everywhere except for `super_admin`.
  - Applied consistently across OT Sheet adjustment cells & modal list, `OvertimeReportResource::getPeriodStats()` (with per-user cache keys), OT filters, daily/totals/blockwise Excel exports, OT Monthly Summary, and Block-wise / Finance print reports while honoring explicit block filters.

## [2.60.0] - 2027-01-01

### Changed & Added
- **Public Staff ID QR Verification (`routes/web.php`, `IdCardVerificationController`, `verify-result.blade.php`, `IdCardVerificationService`)**:
  - Opened `GET /verify/{token}` for public viewing without login (zero reprints needed for existing printed ID cards), protected by `throttle:public-lookup` and `noindex, nofollow, noarchive` headers.
  - Displays portrait photo, name, employee code, exact employment status, department, designation, and issued/expiry dates on a minimal public verification card while hiding internal batch titles, batch statuses, token versions, audit logs, and any in-app verifier link.
  - Split read-only `IdCardVerificationService::resolveVerdict()` from `verifyAndLog()` so public phone scans never clutter `id_card_verification_logs`—only scans performed inside **IT -> Verify ID Card** are logged.
- **Printed Card Override Reflection (`2027_01_01_114459_add_card_snapshot_to_employee_id_verifications_table`, `IdCardGenerationService`, `GenerateIdCards`, `IdCardRequestQuickGenerator`)**:
  - Added `card_snapshot` storage on `EmployeeIdVerification` synced whenever cards are exported from **Generate ID Cards** or **ID Card Requests Quick Generator** (including re-encoded override circular PNG portraits on public storage), ensuring overridden card details appear cleanly on QR verification alongside live `Employee::employee_status`.

## [2.59.0] - 2027-01-01

### Added
- **ID Card Print Exceptions & Next Batch Reprint Queue (`IdCardReprintQueueItem`, `IdCardBatchExceptionService`, `ViewIdCardPrintReport`, `ListIdCardPrintReports`, `IdCardPrintReportForm`)**:
  - Added three batch item statuses via `IdCardPrintReportItem`: `Damaged` (spoiled physical print held for next batch), `Reprint Queued` (non-damaged replacement for promoted or details-updated staff held for next batch), and `Void / Left Job` (card cancelled/discarded for resigned/terminated employees with no reprint).
  - Created `id_card_reprint_queue` table (`2027_01_01_105211_create_id_card_reprint_queue_table`) and `IdCardBatchExceptionService` to hold damaged/promoted replacements cleanly across batches, auto-cancel queued reprints if voided/separated, and pull queued staff into new or active batches using live Employee Directory details.
  - Added batch KPI counters, live mismatch detection (`Live DB: Desig: X -> Y`) and left-job alerts with 1-click **Queue All for Next Batch**, **Void All (Discard Cards)**, **Pull Held Reprints**, and **Next Batch Queue** preview/dismiss modal.
- **Verification & Export Guards (`IdCardVerificationService`, `IdCardGenerationService`, `generate-id-cards`)**:
  - Blocked `Damaged` and `Void / Left Job` cards during QR verification, showed active-employee caution when `Reprint Queued`, excluded `Void` items from default full-batch ZIP exports, and synced status options in `GenerateIdCards`.

## [2.58.2] - 2026-12-31

### Changed
- **ID Card Print Action Logs UI (`item-action-logs-modal.blade.php`, `ViewIdCardPrintReport`)**:
  - Updated the row and batch `Action Logs` slide-over modals to match `ActionLogSection`'s collapsible card UI (uppercase status badge, record badge, bold description, `X field diffs` pill, `by User`, timestamp, `Collapse all` / `Expand all`, and shared `action-log-changes-table`).
  - Added `All`, `Batch Only`, and `Items Only` filter pills with counts to the Batch & Item Action Logs modal.

## [2.58.1] - 2026-12-31

### Changed
- **ID Card Print Header Layout (`ViewIdCardPrintReport`)**:
  - Removed duplicate `Generate ID Cards (ZIP)`, `Download CSV`, and `Print Sheet` buttons from the top header (already shown in the batch banner below) and grouped `Import CSV`, `Re-sync from Employee DB`, and `Photo Settings` into a compact `Batch Tools` dropdown.

## [2.58.0] - 2026-12-31

### Added
- **ID Card Print Item Action Logs (`ViewIdCardPrintReport`, `item-action-logs-modal.blade.php`)**:
  - Added an `Action Logs` slide-over modal on every row (`Action::make('logs')`) and a batch-wide `Action Logs` header button (`Action::make('batchActionLogs')`).
  - Displays `ActionLog` entries for all new changes and synthesizes historical fallback entries from existing `created_at` / `status_updated_at` / `updated_at` timestamps (leaving `Done By` blank for pre-logging records).
  - Updated `Resolve Records` to delete via Eloquent (`$items->each->delete()`) so removals are logged.
- **App-Wide `HasActionLogs` Coverage**:
  - Enabled `HasActionLogs` on `IdCardPrintReportItem`, `OvertimeReport`, `OtBlock`, `OtSpecialDate`, `GeneratedLetter`, `TipsReportItem`, `MonthlyManualAttendanceItem`, `MonthlyManualRosterItem`, `TipsYearlyEomGomReportEntry`, `LetterGlobalVariable`, and `CustomFont`.

## [2.57.6] - 2026-12-31

### Changed
- **Employee Cards Inline SSF ID Entry (`EmployeesTable`, `ListEmployees`, `employee-ssid-inline`)**:
  - Replaced the quick-entry dialog with true inline editing directly on the Employee card when clicking `SSID not assigned` (`ViewColumn` + Alpine editor with immediate autofocus, Enter to save, Escape/outside-click to cancel, and Save/Cancel controls).
  - Enforced `Update:Employee` authorization server-side via `EmployeesTable::assignSsid()` / `ListEmployees::assignSsidInline()`, isolated input/Space/Enter events from the outer card `<button>` wrapper, preserved SSID searchability and click-to-copy on filled SSIDs, flushed `TabCountCache`, and synced via `EmployeeObserver`.

## [2.57.5] - 2026-12-31

### Fixed
- **Employees Card Grid Layout & Quick SSF ID Assignment (`EmployeesTable`, `ListEmployees`)**:
  - Removed the column-level `->action(...)` on `TextColumn::make('ssid')` that rendered a nested `<button>` inside `<button class="fi-ta-record-content">` and broke card alignment across the grid.
  - Moved the modal handler to `ListEmployees::assignSsidAction()` / `openAssignSsidModal()` triggered via Alpine `x-on:click.prevent.stop` + keyboard handlers on `SSID not assigned` badges (`role="button"`), preserving valid DOM structure and click-to-copy for assigned SSF IDs.
- **Verify ID Card In-App QR Camera Scanner (`id-card-engine.js`, `verify-id-card`)**:
  - Replaced `Html5Qrcode.start()`'s CSS-coupled frame sampling (which skewed aspect ratios under `object-fit: cover` and downsampled QR frames to CSS pixel sizes) with `WaldoQrScanner.startLiveScanner()`.
  - Pairs native full-frame HD `BarcodeDetector` (`qr_code`) with un-distorted 1:1 multi-scale QR-only ZXing canvas crops (`reticle`, `full square`, `zoomed center` with white quiet-zone padding), continuous autofocus constraints, tap-to-refocus, and `Auto (Rear Camera)` default selection.

## [2.57.4] - 2026-12-31

### Added
- **Employee Cards Quick SSF ID Assignment (`EmployeesTable`)**:
  - Clicking `SSID not assigned` on an employee card (when authorized via `EmployeeResource::canEdit()`) now opens a compact quick-entry modal (`assign_ssid`) with an autofocused SSF ID input instead of copying placeholder text.
  - Preserves click-to-copy when an SSID is already present, automatically syncs updates via `EmployeeObserver`, and flushes `TabCountCache` so `No SSF` counts update immediately.

## [2.57.3] - 2026-12-31

### Fixed
- **Quick ID Card Request Live Preview Inside Action Modal (`id-card-request-quick-generator`)**:
  - Removed the trailing `<script>` block outside the Livewire single-root `<div>` (which was stripped/unexecuted when injected via Filament Action modal `partials` updates) and inlined the Alpine preview component (`initialPayload: @js($payload)`), restoring live `<canvas>` preview rendering, metadata display, and JPG download button text/state.

## [2.57.2] - 2026-12-31

### Added
- **Biometric Allotments Converted Employee Shortcut & Permission Control (`BiometricAllotment`, `BiometricAllotmentResource`, `BiometricAllotmentsTable`)**:
  - Added a `viewConvertedEmployee` icon button on converted Biometric Allotment rows that navigates directly in the same tab to `EmployeeResource` (`tableAction=view&tableActionRecord=...`, including `tab=all` for non-Active staff) and opens that employee's View modal.
  - Added Shield permission `ViewConvertedEmployee:BiometricAllotment` (granted initially to `HR` and `super_admin` via `2026_12_31_170501_sync_biometric_allotment_view_converted_employee_permission`), requiring both the Biometric Allotment permission and `EmployeeResource` view access (`ViewAny:Employee` + `View:Employee`), while eager-loading `BiometricAllotment::employee()` to avoid per-row queries.

## [2.57.1] - 2026-12-31

### Fixed
- **Calendar Date Picker Modal Scroll-Jump & Focus Loss (`clean-date-picker`, `ad-date-picker`, `modal-scroll-lock-guard`, `IdCardRequestQuickGenerator`, `id-card-request-quick-generator`)**:
  - Prevented calendar buttons in `CleanDatePicker` and `AdDatePicker` from stranding focus on `document.body` when the popover closes, restoring focus cleanly to the trigger button using `{ preventScroll: true }` so Filament modal focus traps (`x-trap`) never jump back to the top input on subsequent interaction or `Tab`.
  - Wrapped `Alpine.morph` in `modal-scroll-lock-guard.blade.php` to prevent server-rendered `x-cloak` attributes from temporarily collapsing already-open `.fi-modal` containers to `display: none` during `->live()` partial updates, while snapshotting and restoring `.fi-modal-content` and scrollable `.overflow-y-auto` offsets across morphs.
  - Fixed `IdCardRequestQuickGenerator::getQuickPayloadProperty()` resetting `issuedDate`, `tenure`, and `expiryDate` back to today on every Livewire render and added a stable `wire:key` to the Quick Generator scrollable form column.

## [2.57.0] - 2026-12-31

### Added & Improved
- **Calendar Date Pickers & Card Tenure Dropdown Across All ID Card Workflows (`IdCardPrintReport`, `IdCardValidityFields`, `ManageIdCardPrintSettings`, `IdCardPrintReportForm`, `ViewIdCardPrintReport`, `GenerateIdCards`, `IdCardRequestQuickGenerator`, `InteractsWithIdCardStudio`, `ad-date-picker`, `theme-select`, `id-card-date-tenure-controls`)**:
  - Added preset tenure options (`1 Month`, `2 Months`, `3 Months`, `6 Months`, `9 Months`, `1 Year`, `2 Years`, `3 Years`, plus `Custom Expiry Date`) using inclusive duration math (`Issued Date + duration - 1 day`) and automatic preset inference when editing existing records or overrides.
  - Added **Default ID Card Tenure** under **IT -> ID Card Print Settings** (`id_card_default_tenure`, defaulting to `1 Year`) with live preview and Action Log tracking.
  - Unified all ID Card date selection across batch creation/editing, item modals, ZIP generation, Export-Only `Override ID Card Data`, `ID Card Requests` quick generation/overrides, and `ID Card Template Studio` preview toolbars to display custom **Issued Date** calendar pickers and **Card Tenure** dropdowns with inline `Expires: DD MMM YYYY` preview text, revealing **Custom Expiry Date** only when `Custom Expiry Date` is selected.

## [2.56.0] - 2026-12-31

### Added & Improved
- **Export-Only ID Card Overrides & Direct ID Card Request Generation (`IdCardGenerationService`, `GenerateIdCards`, `IdCardRequestQuickGenerator`, `IdCardRequestsTable`, `ListIdCardRequests`, `id-card-circle-cropper`)**:
  - Added per-card temporary overrides in `GenerateIdCards` (`Override Card Data` + inline `Override`/`Reset` controls) supporting all enabled template variables and an interactive drag-and-zoom inline circle portrait cropper without mutating `Employee` or `EmployeeIdPhoto` directory records.
  - Added `Requests` source mode in `GenerateIdCards` (`?request_ids=...`) and `IdCardGenerationService::buildCardFromRequest()` / `applyCardOverrides()` supporting both `Existing Employee` and `Custom Entry` requests cleanly.
  - Added a direct **Design & Download ID Card (.jpg)** modal (`IdCardRequestQuickGenerator`) and **Generate ID Cards (ZIP)** bulk action on **ID Card Requests**, automatically advancing `Pending` requests to `Designed` upon JPG/ZIP export.

## [2.55.2] - 2026-12-31

### Fixed & Improved
- **ID Card Prints Sequential Row Actions & Compact Action Menu (`IdCardPrintReportItem`, `ViewIdCardPrintReport`)**:
  - Fixed `Mark as Printed` visibility on `ViewIdCardPrintReport` (which previously showed on `Released`, `In Office`, `Pending`, and `On Hold` rows) so it appears strictly on `Sent for Print` cards.
  - Implemented sequential 1-click row actions via `IdCardPrintReportItem::workflowSteps()`: `Pending` -> **Send for Print**, `Sent for Print` -> **Mark as Printed**, `Printed` -> **Mark In Office**, `In Office` -> **Mark Released** (hidden once `Released` or `On Hold`, while keeping **Status** available for manual transitions).
  - Grouped **Edit** and **Remove** into an `ActionGroup` (`More actions`) dropdown so row buttons no longer clip off the right edge of the batch table.

## [2.55.1] - 2026-12-30

### Fixed & Improved
- **Birthday List Leaving-Date Cutoff & PDF/Widget Parity (`BirthdayListService`, `ReportController`, `BirthdayListWidget`, `AppServiceProvider`)**:
  - Unified both `/reports/birthdays` (`ReportController::birthdays()`) and `BirthdayListWidget` (Dashboard list & Wishing Card) under `BirthdayListService::getEmployeesForMonth()`.
  - Excludes employees (even if still marked `Active` or `Resigning This Month` due to missed offboarding) when they have a non-cancelled `Leaver` record whose `leaving_date` is earlier than their birthday day in the selected month, while retaining `Resigning This Month` staff without a recorded leaving date.
  - Seeded `waldo:widgets:version` via `Cache::add(..., 1)` before `Cache::increment()` in `AppServiceProvider` so first-save widget cache invalidation bumps cleanly from `1` to `2`.

## [2.55.0] - 2026-12-30

### Changed & Added
- **Loyalty Bonus (LBS) 70% / 30% Split & Configurable Finance Settings (`LoyaltyBonusSettingsService`, `ManageLoyaltyBonusSettings`, `SalaryCalculatorController`, `resources/views/salary-calculator/index.blade.php`, `2026_12_30_154500_sync_loyalty_bonus_settings_and_permissions`)**:
  - Updated the company-wide Loyalty Bonus (LBS) default ratio from `55% Released / 45% Held` to `70% Released / 30% Held` (24-month cycle) backed by `app_settings` (`loyalty_bonus_release_percentage`, `loyalty_bonus_hold_percentage`, `loyalty_bonus_hold_months`).
  - Added **Finance -> Loyalty Bonus Settings** (`ManageLoyaltyBonusSettings`) with reactive complementary Release % / Hold % split inputs, editable Hold Cycle Duration (months), live calculation preview, Action Log History, and Shield page permissions (`Page:View:ManageLoyaltyBonusSettings`, `Page:Save:ManageLoyaltyBonusSettings`) seeded initially to `super_admin`.
  - Updated `SalaryCalculatorController` and `salary-calculator/index.blade.php` (sticky summary pills, card inputs/badges, breakdown panel, printable A4 slip, and **Copy Summary** clipboard export) to compute and display live global LBS ratios and cycle months dynamically.

## [2.54.0] - 2026-12-30

### Added
- **Tips Report Selectable-Column Excel Export (`TipsReportExportService`, `TipsReportResource`, `ViewTipsReport`, `2026_12_30_115417_sync_tips_report_download_excel_permission`)**:
  - Added a **Download Excel** action on the Tips Report page (`ViewTipsReport`) gated solely by `DownloadExcel:TipsReport` in **Roles & Permissions** (seeded initially only to `super_admin`).
  - Added selectable columns covering all 31 `TipsReportItem` fields via a bulk-toggleable 3-column checklist, scope selector (`Current Active Tab`, `Specific Tabs / Departments`, `Entire Tips Report`), `Tips Status` filter (`All`, `Release Only`, `Hold Only`), worksheet layout (`Single Combined Sheet` vs `Separate Sheet per Department`), TOTAL footer rows, and optional **Summary & Collections** sheet.

## [2.53.3] - 2026-12-30

### Added
- **Opt-In Adaptive Notice Expiry Countdown (`PanelNotice`, `PanelNoticeForm`, `PanelNoticesTable`, `panel-notices-banner.blade.php`, `routes/web.php`, `2026_12_30_103855_add_show_countdown_to_panel_notices_table`)**:
  - Added `show_countdown` (`default false`) to `panel_notices` and an opt-in **Show Expiry Countdown** toggle in `PanelNoticeForm` tied to `ends_at` (with validation & `Countdown enabled` indicator in `PanelNoticesTable`).
  - Added `PanelNotice::toBannerResponse()` returning `server_now_ms` alongside `ends_at_ms` / `show_countdown` to calibrate client clocks, display adaptive countdowns (`Ends in 3d 4h`, `Ends in 2h 15m`, and ticking seconds only in the final hour), and automatically expire notices out of the carousel at zero.

## [2.53.2] - 2026-12-30

### Improved
- **Panel & Login Notices Carousel (`panel-notices-banner.blade.php`)**:
  - Replaced vertical multi-notice stacking with a compact horizontal slider using smooth `500ms ease-in-out` transitions so multiple active notices never push Portal or Login page content down.
  - Added automatic `5000ms` (5-second) notice rotation (pausing cleanly on hover/focus), touch/pointer horizontal swipe-dragging, clickable pagination dots with `1 / N` counter, and **Previous / Next** buttons whenever 2+ active notices are visible.

## [2.53.1] - 2026-12-30

### Added & Improved
- **Panel Notice Icon Picker & 20-Char Badge Pill Limit (`PanelNotice`, `PanelNoticeForm`, `PanelNoticesTable`, `panel-notices-banner.blade.php`, `2026_12_30_100033_add_icon_to_panel_notices_table`)**:
  - Added `icon` (`default 'megaphone'`) and `PanelNotice::iconCatalog()` offering 14 selectable Heroicons with live SVG option previews in `PanelNoticeForm`, dynamic icon rendering in Portal/Login banners, and badge icon + `Icon` filter support in `PanelNoticesTable`.
  - Tightened **Badge Text** validation in `PanelNoticeForm` from 40 to 20 characters and added `max-w-[180px] truncate whitespace-nowrap` on banner pills (`->limit(20)` in `PanelNoticesTable`) to guarantee clean pill sizing across mobile and desktop layouts.

## [2.53.0] - 2026-12-30

### Added
- **Panel Notices Display Controls & Login / Sign-in Page Banner (`PanelNotice`, `PanelNoticeForm`, `PanelNoticesTable`, `panel-notices-banner.blade.php`, `auth/login.blade.php`, `routes/web.php`, `2026_12_30_094410_add_display_locations_to_panel_notices_table`)**:
  - Added `show_in_panel` (default `true`) and `show_on_login` (default `false`) options in `PanelNoticeForm` so administrators can show notices inside the Portal only, on the Login / Sign-in page only, or on both, with validation preventing role-targeted notices on the unauthenticated sign-in page.
  - Added `Display On` badges (`Portal`, `Login Page`, `Hidden`) and display filters to `PanelNoticesTable`.
  - Added `PanelNotice::activeForLoginPage()`, shared `toBannerPayloads()`, `/panel-notices/login` JSON refresh endpoint, and `<x-panel-notices-banner variant="login" />` frosted card banner above the Sign-in form in `auth/login.blade.php`.

## [2.52.5] - 2026-12-29

### Changed & Fixed
- **Automatic OT Block Scoping & Roles Override (`User`, `OvertimeReportResource`, `OvertimeEntryResource`, `ManageOtSettings`, `2026_12_29_164957_sync_view_all_blocks_overtime_permission`)**:
  - Updated `User::canViewOtherOtBlocks()` so users assigned to specific OT block(s) are automatically restricted to seeing, printing, and exporting only their assigned block(s) — unless they are `super_admin`, have no assigned blocks (such as HR/Finance), or hold the new `ViewAllBlocks:OvertimeReport` permission in **Roles & Permissions**.
  - Added `ViewAllBlocks:OvertimeReport` (`View All OT Blocks (Override Block Restriction)`) to `OvertimeReportResource::getShieldResourcePermissions()`, seeded to `super_admin`, `HR`, and `Finance` roles via migration.
  - Scoped `OvertimeEntryResource` listing and Block filter via `OvertimeReportService::resolveScopedBlockIds()` for consistent block isolation across OT Sheet, OT Entries, Print Block-wise OT, OT Summary, and all Excel downloads (while Full Daily Excel keeps listing all non-excluded employees with empty cells for hours in hidden blocks).
  - Replaced the per-user toggle in `ManageOtSettings` with a live OT Block Visibility status summary.

## [2.52.4] - 2026-12-29

### Changed & Fixed
- **OT Report Download Excel & Print Permissions (`OvertimeReportResource`, `ViewOvertimeReport`, `OvertimeReportPrintController`, `2026_12_29_162640_sync_overtime_report_download_and_print_permissions`)**:
  - Declared `DownloadExcel` (`DownloadExcel:OvertimeReport`) and `PrintBlockwise` (`PrintBlockwise:OvertimeReport`) on `OvertimeReportResource::getShieldResourcePermissions()` so both can be granted or revoked per role inside **Roles & Permissions** (`HR`, `Finance`, and `super_admin` seeded initially via migration).
  - Replaced hardcoded `hasRole(['super_admin', 'HR', 'Finance'])` UI checks on `ViewOvertimeReport` with `OvertimeReportResource::canShield(...)` and enforced server-side authorization in `downloadExcel` and `OvertimeReportPrintController` routes (`printBlockwise`, `exportExcel`, `exportTotalsExcel`).
- **OT Monthly Summary & Finance Print Exclusion Filtering (`OvertimeReportService`, `OvertimeReportPrintController`, `OvertimeSummary`)**:
  - Added optional `$scopedBlockIds` filtering to `OvertimeReportService::buildPeriodSummaryData()` and passed both `$excludedEmployeeCodes` and `$scopedBlockIds` across `OvertimeSummary`, `Print Finance Summary`, `Print Block-wise OT`, `Download Summary Excel`, and `Download Daily Sheet Excel`.

## [2.52.3] - 2026-12-29

### Fixed
- **Employee Onboarding Modal Freeze & Unnecessary Google Sheet Sync (`modal-scroll-lock-guard`, `KamkajPanelProvider`, `EmployeeObserver`, `GoogleSheetsService`)**:
  - Registered `modal-scroll-lock-guard` in `KamkajPanelProvider` to release Alpine `x-trap.noscroll` (`isTrapActive = false`) on `close-modal-quietly` before child confirmation modals open, and clear any orphaned `overflow: hidden` / `paddingRight` on `document.documentElement` after stacked modals teardown (`sync-action-modals`, `close-modal`, `modal-closed`, and Livewire morph removals).
  - Added `GoogleSheetsService::hasMappedChanges()` and split `EmployeeObserver` sheet sync handling into `created()` and `updated()` to skip blocking Google Sheets API syncs on updates that only modify unmapped database fields (such as `onboarded = 'yes'`), while preserving full syncs on creation and mapped-column edits.

## [2.52.2] - 2026-12-29

### Fixed
- **Biometric Allotment to Employee Join Date Parsing (`BiometricAllotmentsTable`, `BiometricAllotmentForm`, `CleanDatePicker`)**:
  - Replaced raw `Carbon::parse($record->join_date)` in `bulk_convert_to_employee` and normalized both single `Convert` and bulk `Convert to Employee` through `Employee::parseDateValue()`, preventing PHP `strtotime()` from misreading `", 2027"` in `"01 January, 2027"` as `20:27` time and resetting the joining year to the current calendar year (`2026`).
  - Updated `CleanDatePicker::getDefaultStateCasts()` and `BiometricAllotmentForm` `join_date` hydration/dehydration hooks to resolve comma-year strings via `Employee::parseDateValue()` before `DateTimeStateCast` falls back to `Carbon::parse()`.

## [2.52.1] - 2026-12-29

### Fixed & Improved
- **Biometric Allotment Create & Create Another Defaults & Autofocus (`ListBiometricAllotments`, `BiometricAllotmentForm`)**:
  - Preserved previously selected `department_id`, `shift`, and `join_date` across **Create & create another** submissions so consecutive entries inherit those selections instead of resetting while clearing `name`, `phone`, and `remarks`.
  - Added a `reset-schema-component-state` listener on the `Full Name` (`name`) input during `create` operations so focus automatically returns to **Full Name** after each record is stored.

## [2.52.0] - 2026-12-29

### Added
- **Favorite / Default OT Block Preference (`User`, `ViewOvertimeReport`, `view-overtime-report.blade.php`, `2026_12_29_135412_add_default_ot_block_id_to_users_table`)**:
  - Added per-user persistent `default_ot_block_id` on `users` so your preferred block stays automatically pre-selected in both the **ACTIVE BLOCK** bar and the cell **Add Entry** modal across reloads, OT months, and devices (while keeping OT Adjustments **Block (Optional)** at `None`).
  - Added clickable **Star (`☆` / `★`)** buttons on each accessible block pill and a **Default (`Auto (First)` / block selector) + Reset** control beside **Assign Hotkeys**, falling back to the first accessible active block when reset or revoked.

## [2.51.3] - 2026-12-29

### Fixed & Improved
- **ID Card Requests Table & Header UI Redesign (`IdCardRequestResource`, `ListIdCardRequests`, `IdCardRequestsTable`)**:
  - Fixed header button casing (`New ID Card Request`) and moved **Send to Discord** into `ListIdCardRequests::getHeaderActions()` so Search, Filters, and Column Toggle sit cleanly at the top without a wasted dark toolbar strip.
  - Replaced wide 9-column overflow and plain `SelectColumn` dropdowns with scannable striped rows, status-colored left borders (`border-l-4`), copyable mono `Code` badges, stacked `Employee` (Name + Designation), `Department` badge, 2-line wrapped `IT Notes`, clear `ID Fine` pills, clickable color-coded `Status` badges (`update_status` modal), and two-line `Requested` timestamps.
  - Positioned compact row actions (`Advance Status`, `Log Fine`, `View` slide-over, `More Actions` `Edit`/`Delete` group) via `RecordActionsPosition::BeforeColumns` so actions never clip off-screen, added a `Department` filter, bulk `Update Status` action, and `TabCountCache` refresh on action calls.

## [2.51.2] - 2026-12-29

### Added
- **Copy for WhatsApp HOD Summary (`SsfUploadGenerator`, `ssf-upload-generator.blade.php`)**:
  - Added a **Copy for WhatsApp** action button on the **SSF Upload File Generator** page that copies a formatted summary (`Employee Code — Name | Department | Designation`) ready to paste into WhatsApp HOD groups.
  - Eager-loaded employee `department` alongside `designation` in `SsfUploadGenerator`, added `department` to live search filtering, and respected active status tabs, search queries, and excluded records automatically.

## [2.51.1] - 2026-12-29

### Fixed
- **Persistent SSF Upload Generator Exclusions (`SsfUploadGenerator`, `ssf-upload-generator.blade.php`)**:
  - Persisted skipped/excluded employee codes in the database via `AppSetting` (`app_settings` key `ssf_generator_excluded_codes`) instead of session-only `session('ssf_generator_excluded')`, so excluded records stay excluded across PC restarts, browser closes, logouts, and **Regenerate List** refreshes.
  - Added concurrency-safe DB reloads in `deleteRecord()` / `restoreRecord()`, `getExcludedRecords()` synchronization so skipped metrics match rendered chips, one-time migration of any legacy session exclusions, and `Auth::user()` type narrowing.

## [2.51.0] - 2026-12-29

### Added
- **Pre-Deployment Client Countdown Warning (`DeployMaintenanceCommand`, `DeployMaintenanceUpdated`, `deploy-maintenance-wall.blade.php`, `scripts/deploy.sh`)**:
  - Extended `deploy:maintenance` to support a `countdown` phase (`--seconds=10`, default 10s) with unified zero-DB `DeployMaintenanceCommand::currentStatus()` timestamp calculation (eliminating browser clock-skew bugs) and excluded session/DB middleware from `GET /deploy-maintenance-status`.
  - Updated `scripts/deploy.sh` (with `--countdown=N` and `--skip-countdown` flags and Ctrl+C abort cleanup) to broadcast the countdown warning and wait before activating `deploy:maintenance on` and running updates.
  - Added a fixed, top-center, non-blocking floating countdown pill (`Update starting soon` + `MM:SS` timer + progress bar) that is non-dismissible and collapsible to a compact `Update in MM:SS` pill, transitioning cleanly into the full-screen `Updating Waldo` wall when deployment begins and hidden in `@media print`.
  - Rolled out `deploy-maintenance-wall` with visibility-aware lightweight polling across standalone layouts ([employee-profile.blade.php](resources/views/components/layouts/employee-profile.blade.php), [letters/layout.blade.php](resources/views/letters/layout.blade.php), and [salary-calculator/index.blade.php](resources/views/salary-calculator/index.blade.php)) in addition to Filament panels.

## [2.50.2] - 2026-12-29

### Added & Improved
- **Optional OT Date Toggle on OT Sheet Adjustments (`ViewOvertimeReport`, `view-overtime-report.blade.php`)**:
  - Added an **Include OT Date** switch (`$adjIncludeDate`, off by default) for both Normal (`×1.5`) and Special (`×2`) OT adjustments so `OT Date` stays hidden unless toggled on.
  - Updated `addAdjustmentEntry()` to save `adjustment_date = null` when toggled off (using existing monthly joining-date checks), validate missing date when toggled on, display a **No Date** badge on dateless adjustment entries, and sort newly added dateless/dated adjustments consistently.

## [2.50.1] - 2026-12-29

### Fixed
- **SSF Upload File Generator Row Action Link (`resources/views/filament/pages/ssf-upload-generator.blade.php`)**:
  - Updated each row's external link button from `route('filament.kamkaj.resources.employees.index', ['tableSearch' => ...])` (which used the deprecated Filament v3 `tableSearch` parameter and opened an unfiltered Employees list) to `route('employees.profile', ['employee' => $record['employee_code']])`, opening the dedicated Employee Profile page directly in a new tab with missing-field highlights and the **Edit Profile** action.
  - Updated the button tooltip, `aria-label`, and Download Blocked helper instructions to clearly reference opening the employee profile.

## [2.50.0] - 2026-12-28

### Added & Improved
- **Google Search Indexing & SEO (`public/robots.txt`, `routes/web.php`, `config/services.php`, `welcome.blade.php`, `salary-calculator/index.blade.php`, `docs/api-docs.blade.php`)**:
  - Updated `public/robots.txt` and added dynamic `/sitemap.xml` exposing only public non-employee pages (`/`, `/salary-calculator`, `/api-docs`) while disallowing all `/kamkaj`, `/employees`, `/reports`, `/api`, and internal routes.
  - Added canonical `<link>` tags, `index, follow` robots meta tags, OpenGraph metadata, JSON-LD (`WebApplication`) schema, optional `GOOGLE_SITE_VERIFICATION` meta tag support, and internal footer navigation links on `/`.
- **Privacy-Safe Logged-Out Employee Profile Previews (`ShowEmployeeProfilePreview`, `Employee::profileShareMeta()`, `profile-preview.blade.php`, `profile-meta-tags.blade.php`, `ssid-list.blade.php`)**:
  - Updated unauthenticated `/employees/{employee}/profile` cards and share metadata to expose Name and Profile Photo only — removing department, designation, and internal details — while enforcing `noindex, nofollow, noarchive` meta tags, `X-Robots-Tag`, and `Cache-Control: private, no-store, max-age=0`.
- **Security Hardening & API Token Management (`SecurityHeadersMiddleware`, `ApiTokens`, `routes/api.php`, `EmployeeApiController`, `HtmlSanitizer`, RBAC)**:
  - Registered global `SecurityHeadersMiddleware` setting `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, `Content-Security-Policy`, HTTPS `Strict-Transport-Security`, and automatic `X-Robots-Tag: noindex, nofollow, noarchive` on non-public paths.
  - Protected `/api/employees` and `/api/v1/employees` behind `auth:sanctum` bearer tokens, active-account + `EmployeeResource::canView` authorization, and `throttle:api` / `throttle:public-lookup` rate limiters; added a super-admin **API Tokens** page (`System Settings`) and Bearer Token authentication tester in `/api-docs` (`ApiDocsController`, `api-docs.blade.php`).
  - Locked `/reports/*` behind `auth` and added explicit permission checks across `ReportController`, `CandidatePrintController`, `EmployeePromotionPrintController`, `IdCardPrintReportPrintController`, `SalaryIncrementRequestPrintController`, `TipsReportPrintController`, and `TipsEomGomReportPrintController`.
  - Restricted `WebsocketStatusIndicator::startWebsocket()` to local super admins, added `#[Locked]` and `hydrate()` access checks to `EmployeeProfilePage`, sanitized stored letter HTML via `App\Support\HtmlSanitizer`, and escaped verification URLs in `verify-email.blade.php`.
- **System-Wide Performance Optimization & Indexes (`NavigationBadgeCache`, `TabCountCache`, Widgets, `FloatingChatWidget`, `2026_12_28_181902_add_performance_indexes_to_core_tables`, `.htaccess`)**:
  - Consolidated 20 resource navigation badge counts into one cached/request-memoized `NavigationBadgeCache` query batch with automatic Eloquent model event invalidation in `AppServiceProvider`.
  - Replaced repeated multi-tab count queries across 20 Filament list pages with grouped/conditional-sum queries cached via `TabCountCache`, eliminated N+1 queries across `EmployeesTable`, `DesignationsTable`, `ReportController`, and all 9 dashboard widgets.
  - Deferred `FloatingChatWidget::markPendingConversationsDelivered()` off `mount()`, gated closed drawer markup behind `@if ($isOpen)`, cached `User::unreadMessagesCount()` with event invalidation, shortened `WebsocketStatusIndicator` socket checks (`0.03s`, 90s cache, 180s poll), added composite MySQL indexes across 22 core tables, and enabled Apache gzip compression + immutable caching on Vite `/build/assets` and `/fonts`.

## [2.49.1] - 2026-12-28

### Fixed & Improved
- **Employee Profile Work History Timeline Alignment & UX (`employee-profile-page.blade.php`, `EmployeeWorkHistoryService`)**:
  - Fixed the vertical timeline spine line stopping above the final event node by dynamically measuring visible `.ep-timeline-node` center coordinates via `ResizeObserver` and post-reveal frame sync, completing smoothly to the bottom node when in view or near page bottom (and collapsing to `0px` when fewer than 2 events are shown).
  - Added the `Milestones` filter category so category totals match `All`, a career/fines summary bar, live timeline keyword search with empty-state reset, multi-event expansion with **Expand All / Collapse All**, standardized `NPR` currency and clean month/year/status formatting (`September 2026`, `Cleared`, `Deduct`), and cleaner mobile event card headers.
- **Smarter Profile Overview, Header & Contrast (`employee-profile-page.blade.php`, `employee-contract-timeline.blade.php`, `employee-slideover-view.blade.php`)**:
  - Improved header backdrop contrast and section `scroll-margin-top` offsets, added scroll-spy active section highlighting, 1-click **Share** link copy, wrapped mobile quick-jump pills (zero horizontal scrollbar), and a floating **Top** button.
  - Added contextual hero status alerts (separation holds, pending fines in NPR, next contract milestone step/expiry), clickable incomplete-fields drawer ignoring `-` placeholders, clickable copy fields for contact number, email, SSID, and join date, circular monogram avatar when no ID photo exists, a visual 3-step contract progress bar, and crisp light-mode typography weight.

## [2.49.0] - 2026-12-28

### Added
- **ID Card Fines Resource (`IdCardFine`, `IdCardFineResource`, `IdCardFineExportService`, `IdCardFinePolicy`)**:
  - Added the **ID Card Fines** module under **IT** (`navigationSort = 6`) with fixed `NPR 500.00` fine locking, `Lost` / `Damaged` / `Other` reasons, Target Month/Year, remarks, optional linked ID Card Request (`id_card_request_id`), `ActionLogSection` audit history, and pending acknowledgement nav badge.
  - Added two-stage **HR Ack** and **Finance Ack** row & bulk actions, five status tabs, full filters, and formatted `.xlsx` / `.csv` exports via `IdCardFineExportService`.
  - Added Shield permissions (`IdCardFinePolicy` + `HrAcknowledge:IdCardFine`, `FinanceAcknowledge:IdCardFine`) synced via migration across existing matching roles.
- **ID Card Requests, Employee Profile & IT Overview Integrations**:
  - Added a quick **Log Fine** row action and **ID Fine** badge column on `ID Card Requests` (`IdCardRequestsTable`), pre-populating employee details and linking `id_card_request_id`.
  - Integrated `Employee::idCardFines()` into `EmployeeWorkHistoryService`, employee profile & slide-over views, and `ItOverviewWidget`.

## [2.48.3] - 2026-12-28

### Fixed & Optimized
- **Eliminate 3.8s Mobile Sidebar Open Freeze & Blank Drawer Flash (`mobile-sidebar-optimize.blade.php`, `KamkajPanelProvider`, `theme.css`, `mobile-sidebar-gestures.blade.php`)**:
  - Injected [mobile-sidebar-optimize.blade.php](resources/views/filament/mobile-sidebar-optimize.blade.php) via `PanelsRenderHook::SCRIPTS_BEFORE` so viewports `< 1024px` strip desktop icon-rail Alpine directives (`x-show`, `x-transition:enter*`, `x-collapse.duration.200ms`, and `x-tooltip.html` / collapsed dropdowns) from `.fi-main-sidebar` before Alpine initializes, keeping desktop `sidebarCollapsibleOnDesktop()` tooltips/collapse 100% intact.
  - Scoped `.fi-layout` `:has()` overlay guards to direct children (`> .fi-sidebar`), removed expensive sticky topbar `backdrop-filter` and mobile label transition delays in [theme.css](resources/css/filament/kamkaj/theme.css), and hardened phantom click suppression in [mobile-sidebar-gestures.blade.php](resources/views/filament/mobile-sidebar-gestures.blade.php).

## [2.48.2] - 2026-12-28

### Fixed
- **Mobile Dimmed Overlay & Hamburger Toggle Speed (`resources/views/filament/mobile-sidebar-gestures.blade.php`, `resources/css/filament/kamkaj/theme.css`)**:
  - Replaced blind `display` style removal in `cleanupStyles()` with Alpine-store-aware `syncOverlayState()`, preventing `livewire:navigated` and aborted touches from leaving `.fi-sidebar-close-overlay` stuck visible (`rgba(6, 9, 16, 0.54)`) across the viewport and topbar (`z-30`).
  - Restored strict CSS hiding on `.fi-sidebar-close-overlay` whenever the sidebar has neither `.fi-sidebar-open` nor `.fi-sidebar-dragging`, set mobile drawer `z-index: 35`, and added `pointer-events: none` to `.fi-topbar::before` and toggle button SVGs.
  - Added instant `pointerup`/`touchend` activation for mobile hamburger/close buttons with phantom synthetic `click` suppression at tap coordinates so tapping the hamburger opens the sidebar immediately at the same speed as the edge pull button.

## [2.48.1] - 2026-12-27

### Added
- **Block-wise OT Excel Export Option (`ViewOvertimeReport`, `OvertimeReportService`)**: Added `Block-wise OT (.xlsx)` to the **Download Excel** modal options, exporting a two-sheet workbook (`Block-wise Totals` and `Employee Breakdown`) that honors active sheet filters, selected departments, selected employees, or all employees.

## [2.48.0] - 2026-12-27

### Added & Improved
- **Scoped & Filtered OT Monthly Excel Downloads (`ViewOvertimeReport`, `OvertimeReportService`, `OvertimeReportPrintController`)**:
  - Replaced static `Download Excel` links with a unified **Download Excel** modal supporting both **Full OT Report (.xlsx)** and **Totals Only (.xlsx)** across four scopes: **Respect Applied Sheet Filters**, **Specific Departments Only**, **Specific Employees Only**, and **All Employees**.
  - Unified filtering in `OvertimeReportService::buildFilteredEmployeesQuery()` and `buildFilteredExportPayload()` so Full OT Report matches OT Sheet employee status visibility (instead of restricting to `Active` only), `Totals Only` hides 0-hour rows unless specific employees are picked or `Without OT Only` is filtered, and an active Block filter limits exported OT hours strictly to that Block.

## [2.47.4] - 2026-12-26

### Changed
- **Roster Management Naming & Toggle Column (`ManualAttendanceEmployeeResource`, `ManualAttendanceStaffResource`, `ViewMonthlyManualRoster`)**:
  - Updated navigation and resource labels under **Roster Management** to:
    1. `Manual Rosters Employees`
    2. `Monthly Manual Rosters`
    3. `Manual Attendance Employees`
    4. `Monthly Manual Attendances`
    with matching internal form, table, and sync prompt wording.
  - Replaced `CheckboxColumn` with `ToggleColumn` (`onColor('success')`, `offColor('gray')`) on the `Roster Done` column in `ViewMonthlyManualRoster`.

## [2.47.3] - 2026-12-24

### Fixed & Improved
- **Mobile Sidebar Hamburger Speed (`resources/css/filament/kamkaj/theme.css`, `resources/views/filament/mobile-sidebar-gestures.blade.php`)**:
  - Removed stacked `-200%` double-transform (`translate` + `transform`), animated `width`/`min-width`/`max-width` layout reflows, full-viewport animated `backdrop-filter: blur(8px)`, and root `:has()` invalidations on mobile `< 1024px`, switching to a snappy `180ms` GPU `translate` slide and `touch-action: manipulation` on topbar/sidebar toggles.
  - Updated `mobile-sidebar-gestures.blade.php` so taps on `.fi-topbar` / `.fi-topbar-open-sidebar-btn` / `.fi-topbar-close-sidebar-btn` never trigger edge-swipe interception or synchronous DOM reflows, and attached `pointermove` listeners only during active edge swipes.

## [2.47.2] - 2026-12-24

### Fixed
- **Live Employee Tab Count Refresh (`ListEmployees`)**: Overrode `afterActionCalled()` to clear `cachedTabs`, `cachedSchemas['content']`, and cached table records so tab badge counts (such as `Not Boarded`) update immediately when onboarding or other employee actions are confirmed.

## [2.47.1] - 2026-12-23

### Fixed
- **Employee Onboarding Modal Dismissal (`EmployeeActions`)**: Added `cancelParentActions()` to `EmployeeActions::makeOnboardAction()` so confirming onboarding from within the Employee Profile slide-over or any stacked action modal closes both the confirmation modal and parent modal cleanly.

## [2.47.0] - 2026-12-23

### Added
- **Batch Upload & Auto-Match Employee ID Photos (`EmployeeIdPhotoBatchService`, `EmployeeIdPhotoBatchUploadController`, `BatchUploadEmployeeIdPhotos`, `batch-upload.blade.php`, `id-card-engine.js`)**:
  - Added a dedicated **Batch Upload Photos** page under **IT → Employee ID Photos** accessible to any role with `Update:EmployeeIdPhoto`.
  - Accepts multiple raster images (`.png`, `.jpg`, `.jpeg`, `.webp`), folder selection, and `.zip` archives (unpacked in-browser via `JSZip` and uploaded in small chunks for reliability).
  - Extracts employee codes cleanly from filenames (`CWD001.png`, `cwd001.jpg`, `CWD001 - Name.png`), displays a searchable/filterable dry-run table with `Current` vs `Result` circular previews, flags duplicates/unmatched filenames (with inline manual code linking), and lets users toggle **Overwrite existing employee photos** (off by default).
  - Automatically detects pre-cropped circular PNGs and normalizes non-circular photos into `1024×1024` circular transparent PNGs (`{lowercase_code}.png`) synced with action logs.

## [2.46.6] - 2026-12-23

### Fixed
- **ID Card Studio Layer Property Persistence (`template-studio.blade.php`)**: Fixed inspector inputs and `<select>` dropdowns resetting visually to defaults when unselecting and reselecting a layer by replacing conditional `<template x-if>` inspector teardown and `<template x-for>` select options with persistent `activeLayer` reactive bindings, static Blade `<option>` lists, `normalizeLayerDefaults()`, and fallback box-style updates when no text range is highlighted.

## [2.46.5] - 2026-12-23

### Fixed
- **Duplicate Image Overlay Upload in ID Card Studio (`InteractsWithIdCardStudio`, `template-studio.blade.php`, `generate-id-cards.blade.php`, `verify-id-card.blade.php`)**: Removed redundant `x-init="init()"` directives that caused Alpine v3's `init()` lifecycle hook to run twice and register duplicate `$wire.on()` listeners, and added unique `uploadId` event deduplication plus file input clearing.

## [2.46.4] - 2026-12-23

### Added & Improved
- **Multi-Line Text Wrapping & Rich Text Studio (`id-card-engine.js`, `template-studio.blade.php`, `IdCardGenerationService`, `generate-id-cards.blade.php`)**:
  - Upgraded canvas text layout (`drawTextLayer`, `layoutRichLines`, `buildNormalizedTextRuns`) to automatically wrap paragraph blocks inside box bounds (`wrapText: true`, `maxLines: 0 = unlimited`), preserve explicit newlines, justify text lines, render inline rich runs, underline/strikethrough, highlight pills, text backdrop cards, and drop shadows.
  - Replaced single-line plain text input with an interactive Rich Text toolbar allowing mixed per-selection colors, font families, font weights (`300`–`900`), font sizes, Bold/Italic/Underline/Strikethrough, bullet points, newline insertion, vertical alignment, line height, and letter spacing.
  - Expanded available font families with `Poppins`, `Montserrat`, `Outfit`, `Roboto`, `Lato`, `Open Sans`, `Playfair Display`, `Oswald`, and `JetBrains Mono` loaded identically in both Studio and Batch ZIP generation.

## [2.46.3] - 2026-12-23

### Fixed & Improved
- **Security QR Verifier Mobile UX (`verify-id-card.blade.php`)**: Constrained `html5-qrcode` camera feed to a compact edge-to-edge `210px` mobile / `250px` desktop viewport (`object-fit: cover`), added auto-pause on scan with a 1-tap `Scan Next` button, and reordered the Verification Verdict Card above the scanner on mobile once scanned.
- **ID Card Studio Layer Icons & Drag-and-Drop Sorting (`template-studio.blade.php`)**: Replaced ASCII text placeholders (`↑`, `↓`, `Eye`, `+`, `×`) with SVG icons (drag grip, type badge, show/hide, lock/unlock, duplicate, delete) and added drag-and-drop layer stacking reorder.

## [2.46.2] - 2026-12-23

### Fixed
- **ID Card Studio Live Employee Preview (`template-studio.blade.php`)**: Auto-loads the searched employee preview on exact code match or single search result, prevents native `<select>` option snapping from suppressing `@change` events when browsing multiple search matches, and adds a live `Showing: {Code}` status pill.

## [2.46.1] - 2026-12-23

### Fixed
- **ID Card Templates Icon Constant (`IdCardTemplatesTable`)**: Replaced invalid `Heroicon::SolidStar` with `Heroicon::Star` on the `is_default` boolean icon column.

## [2.46.0] - 2026-12-23

### Added
- **Layered ID Card Template Studio (`IdCardTemplate`, `IdCardTemplateResource`, `CreateIdCardTemplate`, `EditIdCardTemplate`, `template-studio.blade.php`, `resources/js/id-card-engine.js`)**:
  - Added single-sided ID card template builder under `IT` defaulting to `55 × 85 mm` (85 × 55 mm portrait) @ `300 DPI` (`650 × 1004 px`), supporting portrait/landscape presets, custom dimensions, configurable DPI/bleed/corner radius/JPG quality, and starter layout generation.
  - Supports uploaded background artwork, solid fills, multi-stop linear/radial gradients, shapes (`rect`, `rounded_rect`, `circle`, `line`), static text/logo layers, custom fonts (`CustomFont`), strictly circular employee photos, dynamic employee variables (`01 Jan 2027` date formatting), and crisp QR code layers with live database preview switching and Undo/Redo.
- **Batch Print-Ready JPG + ZIP Generator (`GenerateIdCards`, `IdCardGenerationService`, `ViewIdCardPrintReport`, `IdCardPrintReportsTable`)**:
  - Powered by client-side HTML5 `<canvas>` + `jszip` + `qrcode`, exporting individual `CWD001 - Prabal Pradhan.jpg` files packaged into a `.zip` directly from `ID Card Prints` batches (header button + table bulk action) or direct employee selection.
  - Added pre-flight Missing Photo warning banner listing employees without a circle photo, featuring inline Circle Cropper photo upload modals plus `Skip` / `Initials Fallback` options.
- **Super Admin Variable Governance & Print Defaults (`ManageIdCardPrintSettings`, `IdCardVariableService`)**:
  - Added default print-shop card dimensions/DPI/bleed settings and `super_admin`-only toggles governing which DB variables, photo, and QR code fields are permitted across template design and card export payloads.
- **Authenticated Security QR Verification & Scan Logs (`EmployeeIdVerification`, `IdCardVerificationLog`, `IdCardVerificationService`, `IdCardVerificationController`, `VerifyIdCard`, `IdCardVerificationLogResource`, `verify-result.blade.php`)**:
  - Added `employee_id_verifications` (backfilled revocable cryptographic tokens, auto-provisioned on `Employee::created`, and rotatable from `VerifyIdCard` & `EmployeeIdPhotosTable`) and `id_card_verification_logs` plus a dedicated `Security` role migration (`2026_12_23_100516_sync_id_card_feature_permissions_and_security_role`).
  - Added login-gated `/verify/{token}` mobile verification page and in-app `html5-qrcode` camera scanner + manual lookup under `IT → Verify ID Card` and read-only audit history under `IT → ID Scan Logs`.

## [2.45.1] - 2026-12-22

### Fixed
- **Upload-Completion Save Lock for ID Card Photos (`EmployeeIdPhotoForm`, `id-photo-upload-guard.blade.php`, `AppServiceProvider`, `employee-profile.blade.php`)**:
  - Disabled `Save ID Photo` in `Employee ID Photos` whenever no completed photo is present (including empty or cleared states) and whenever FilePond or the circle cropper editor is actively processing an upload, unlocking cleanly once upload finishes (`PROCESSING_COMPLETE`) with server-side `required` validation fallback.
  - Applied the active upload/crop Save lock to `Edit Employee` (`Save changes`) whenever `ID Card Photo (Circle PNG)` is actively cropping or uploading, without requiring a photo when editing unrelated employee fields.

## [2.45.0] - 2026-12-22

### Added
- **Dynamic OpenGraph Link Previews & Logged-Out Profile Preview Card (`ShowEmployeeProfilePreview`, `Employee::profileShareMeta()`, `employees/profile-preview.blade.php`, `profile-meta-tags.blade.php`)**:
  - Replaced the hard `auth` redirect on `/employees/{employee}/profile` with `ShowEmployeeProfilePreview` middleware so social/messaging link crawlers (WhatsApp, Discord, Telegram, Slack) and logged-out visitors receive `HTTP 200` with dynamic OpenGraph/Twitter meta tags and a minimal branded preview card containing only the employee name, department, designation, portrait photo (or `pwa-icons/icon-512x512.png` fallback), and a `Sign in to View Full Profile` CTA (saving `url.intended`).
  - Formatted preview metadata as `"View Profile of {Name} — Waldo Kamkaj"` with `"{Name} • {Department} • {Designation}"` description.
  - Enforced `abort_unless(Auth::check(), 401)` directly in `EmployeeProfilePage::mount()` and shared `profile-meta-tags.blade.php` inside `components/layouts/employee-profile.blade.php`.

## [2.44.6] - 2026-12-22

### Changed
- **Quick Copy for HRMS Field Order (`employee-copy-kit.blade.php`)**:
  - Reordered sections and fields to match the HRMS entry workflow: `01 Identity` (First Name, Middle Name, Last Name, Gender, Marital Status, Full Name) → `02 Date of Birth` → `03 Contact Number` → `04 Employment` (Designation, Department, Join Date, Shift) → `05 HRMS Credentials` → `06 Citizenship & SSID`.

## [2.44.5] - 2026-12-22

### Changed
- **Employee Profile Hero Portrait Size (`employee-profile-page.blade.php`, `employee-slideover-view.blade.php`)**:
  - Enlarged the standalone Employee Profile hero circular portrait (`h-36 w-36 sm:h-44 sm:w-44 lg:h-52 lg:w-52`, `208px` on desktop) and slide-over portrait (`h-24 w-24 sm:h-32 sm:w-32`) with transparent circular framing matching the hero typography scale.

## [2.44.4] - 2026-12-22

### Fixed
- **Centered Floating Modal Overflow & Z-Index Layering (`resources/css/filament/kamkaj/theme.css`)**:
  - Updated desktop centered modals (`.fi-modal:not(.fi-modal-slide-over):not(.fi-width-screen)`) to constrain `.fi-modal-window-ctn` inside `100vw x 100dvh`, clip `.fi-modal-window` with `display: flex; flex-direction: column; overflow: hidden; max-height: calc(100dvh - 3rem)`, and scroll `.fi-modal-content` internally (`flex: 1 1 auto; min-height: 0; overflow-y: auto`) so headers, sections, and footer buttons never leak outside the modal box.
  - Added consistent header/footer padding and elevated modal overlay/container `z-index` (`45`/`50`, `55`/`60` when stacked) cleanly above `.fi-topbar`.

## [2.44.3] - 2026-12-22

### Fixed
- **Row-Click Action on `Employee ID Photos` (`EmployeeIdPhotosTable`)**:
  - Replaced `EditAction::make('uploadPhoto')` with `EditAction::make()` (default name `'edit'`) so `->recordAction(EditAction::class)` resolves cleanly to `mountTableAction('edit', ...)` instead of throwing `Livewire\Exceptions\MethodNotFoundException: Public method [edit] not found on component`.

## [2.44.2] - 2026-12-22

### Fixed
- **Compiled CSS Containing-Block Breakout for FileUpload Cropper (`resources/css/filament/kamkaj/theme.css`)**:
  - Removed `translate` and `scale` properties that LightningCSS compiled into `transform: translate(0) scale(1) !important`, restoring true `transform: none !important`, `backdrop-filter: none !important`, and `-webkit-backdrop-filter: none !important` across modal and section ancestors when `.fi-fo-file-upload-editor` is open.
  - Added `.fi-sc`, `.fi-sc-section`, `.fi-section-content-ctn`, `.fi-section-content`, `form`, `.fi-fo-field`, and `.fi-fo-file-upload` to the breakout rule, removed permanent rest `will-change`/`transform` from settled modals, and dropped `.fi-modal-header`/`.fi-modal-footer` `z-index` below the full-viewport cropper while active.

## [2.44.1] - 2026-12-22

### Fixed
- **Light Mode Table Row Contrast (`EmployeePromotionsTable`, `EmployeeTransfersTable`, `AdjustmentsTable`, `LeaversTable`, `TipsAdjustmentsTable`, `AppServiceProvider`)**:
  - Replaced dark-only row background classes (`bg-emerald-950`, `bg-amber-950`, `bg-red-950`, `bg-gray-500`) that rendered near-black behind dark text in light mode with soft light-mode pastel highlights (`bg-emerald-50/90`, `bg-amber-50/90`, `bg-rose-50/90`, `bg-slate-100/90`, `bg-sky-50/90`) paired with `dark:` equivalents.
  - Added `.bg-amber-row` styling and balanced light/dark contrast rules in `AppServiceProvider` for employee status highlights.
- **Full-Screen Circle Cropper Inside Modals & Slide-Overs (`resources/css/filament/kamkaj/theme.css`, `EmployeeIdPhotosTable`)**:
  - Disabled ancestor `backdrop-filter`, `transform`, `translate`, `will-change`, and `overflow` clipping on `.fi-modal` / `.fi-section` containers whenever Filament's `.fi-fo-file-upload-editor` is open so the cropper viewport and sticky `Cancel` / `Reset` / `Save` controls render unclipped across desktop and mobile screens.
  - Updated `EmployeeIdPhotosTable::uploadPhoto` to open in a centered `3xl` modal (`->slideOver(false)`).

## [2.44.0] - 2026-12-22

### Added
- **Employee ID Photos Resource under `IT` (`EmployeeIdPhoto`, `EmployeeIdPhotoResource`, `EmployeeIdPhotoForm`, `EmployeeIdPhotosTable`, `ListEmployeeIdPhotos`, `EmployeeIdPhotoPolicy`)**:
  - Added `employee_id_photos` table (`2026_12_22_140434_create_employee_id_photos_table`) with backfill for all existing employees and automatic creation on every `Employee::created` event (manual creation, biometric conversion, and Google Sheet sync).
  - Read-only employee directory metadata (`employee_code`, `name`, `department`, `designation`, `employee_status`) paired with `Missing Photo` / `Uploaded` tabs, department/designation/status filters, Action Log history, and one-click `Download PNG` (`{lowercase_code}.png`).
  - Disabled record creation and deletion (`canCreate() => false`, policy `create`/`delete* => false`) so the list mirrors the employee directory automatically.
- **Circular PNG Crop & Server-Side Normalization (`EmployeeIdPhoto::normalizeUploadedPhotoToCircularPng()`)**:
  - Configured Filament's `FileUpload` with `->imageEditor()->circleCropper()->imageAspectRatio('1:1')->automaticallyOpenImageEditorForAspectRatio()` supporting PNG, JPG, JPEG, and WebP.
  - Added server-side GD normalization with EXIF orientation fix, square center crop (capped at `1024px`), smooth anti-aliased circular transparency mask, and canonical storage (`employee-id-photos/{lowercase_code}.png`).
- **Bidirectional Employee Profile Photo Sync (`EmployeeForm`, `EmployeesTable`, `EmployeeProfilePage`, `employee-slideover-view.blade.php`, `employee-profile-page.blade.php`)**:
  - Added synced `ID Card Photo (Circle PNG)` upload section to `EmployeeForm` (edit mode) and rendered circular portraits across employee cards, slide-over modals, and standalone employee profile pages.

## [2.43.3] - 2026-12-22

### Fixed
- **Excel-Safe Date Text in ID Card CSV Export (`IdCardPrintProcessingService`)**:
  - Formatted `issued` and `expiry` values as Excel string-literal formulas (`="01 Jan 2027"`, RFC-4180 encoded as `"=""01 Jan 2027"""`) so opening the `.csv` directly in Microsoft Excel displays `01 Jan 2027` and `31 Dec 2027` instead of auto-reformatting to `1-Jan-27`.
  - Added formula-wrapper unwrapping (`unwrapExcelFormulaText()`) when re-importing CSV files.

## [2.43.2] - 2026-12-22

### Added
- **ID Card Print Settings Action Log History (`ManageIdCardPrintSettings`, `manage-id-card-print-settings.blade.php`)**:
  - Added an interactive collapsible `Action Log History` section below the ID Card Photo Path settings form displaying recorded changes for `Photo Folder Path` (`id_card_print_image_path`) and `Image File Extension` (`id_card_print_image_extension`) with expandable before/after field diffs (`action-log-changes-table`) and user/timestamp metadata.

## [2.43.1] - 2026-12-22

### Fixed
- **Clean Unquoted ID Card CSV Output (`IdCardPrintProcessingService`)**:
  - Replaced `fputcsv()` whitespace quoting in `IdCardPrintProcessingService::exportCsv()` with RFC-4180 minimal quoting (`formatCsvRow()`), omitting double quotes around dates (`01 Jan 2027`, `31 Dec 2027`), names, designations, and Windows photo paths unless a value contains commas, quotes, or newlines.

## [2.43.0] - 2026-12-22

### Added
- **ID Card Print CSV Export & Photo Path Settings (`ManageIdCardPrintSettings`, `IdCardPrintProcessingService`, `ViewIdCardPrintReport`)**:
  - Added `ManageIdCardPrintSettings` page under the `IT` group (`id-card-print-settings`, persisted in `AppSetting`) to configure the local photo directory (`Z:\New ID Card\Photos\circle\`), file extension (`.png`, `.jpg`, etc.), and live path preview.
  - Added `Download CSV` button to `ViewIdCardPrintReport` (matching active Status, Department, and table filters) exporting UTF-8 CSV rows sorted by employee code with headers `code,name,depart,designation,issued,expiry,img` using lowercase codes (`cwd001`) and `path + lowercase_code + extension`.
- **1-Year ID Card Validity Range on Batches & Items (`2026_12_22_124551_add_issued_and_expiry_dates_to_id_card_print_tables`, `IdCardPrintReportForm`, `IdCardPrintReport`, `IdCardPrintReportItem`)**:
  - Added `issued_date` and auto-calculated `expiry_date` (`Issued Date + 1 year - 1 day`, e.g., `01 Jan 2027` → `31 Dec 2027`) to batch creation/editing, CSV/Excel imports, manual `Add Employee` & `Edit` item modals, and batch table/meta views.

## [2.42.4] - 2026-12-21

### Fixed
- **OT Monthly Summary Month & Year Dropdowns (`overtime-summary.blade.php`, `theme-select.blade.php`, `theme.css`)**:
  - Replaced the unpadded Month and Year native `<select>` elements in `resources/views/filament/pages/overtime-summary.blade.php` with `<x-theme-select size="md">` dropdowns featuring icons, accessible labels, and frosted-glass gliding menus.
  - Added `size` (`sm` / `md`) and `panelMinWidth` props to `resources/views/components/theme-select.blade.php`.
  - Fixed standalone `select` fallback padding in `resources/css/filament/kamkaj/theme.css` so native `<select>` controls without utility height/padding classes receive proper top, bottom, and left padding instead of collapsing into pinched ovals.

## [2.42.3] - 2026-12-21

### Fixed
- **Custom Navigation Item Permissions (`KamkajPanelProvider`, `routes/web.php`)**:
  - Updated `Salary Calculator`, `Letters & Templates`, and `Employee SSF IDs` visibility checks in `KamkajPanelProvider` to match Filament Shield's PascalCase custom permission keys (`AccessSalaryCalculator`, `AccessLettersAndTemplates`, `AccessEmployeeSsfIds`) as well as snake_case keys.
  - Updated `/letters` middleware in `routes/web.php` to also accept `AccessLettersAndTemplates`.

## [2.42.2] - 2026-12-21

### Fixed
- **OT Report Sheet (`view-overtime-report.blade.php`)**:
  - Restored `$monthStartDay` and `$monthEndDay` from `$periodDates` to resolve `Undefined variable $monthStartDay` when opening an OT Monthly Report.

## [2.42.1] - 2026-12-21

### Fixed
- **OT Summary Print & Export Permission Check (`OvertimeReportPrintController`, `OvertimeSummary`)**:
  - Replaced static `OvertimeSummary::canShield(...)` calls in `OvertimeReportPrintController` with `app(OvertimeSummary::class)->canShield(...)` (since `HasPageShield::canShield()` is an instance method) and updated `OvertimeSummary` header actions to use `$this->canShield(...)`.
- **Changelog Page (`resources/views/filament/pages/changelog.blade.php`)**:
  - Added safe fallbacks for `badge_color`, `badge`, and `description` and added rendering support for `sections`-structured releases to fix `Undefined array key "badge_color"`.

## [2.42.0] - 2026-12-21

### Added
- **OT Monthly Cutoff Date & Carry-Over (`OvertimeReport`, `OvertimeReportResource`, `ViewOvertimeReport`, `OvertimeReportService`, `OvertimeReportPrintController`)**:
  - Added nullable `cutoff_date` to `overtime_reports` (`2026_12_21_105902_add_cutoff_date_to_overtime_reports_table.php`), keeping all existing reports untouched as full calendar months when `cutoff_date` is `null`.
  - Added `OvertimeReport::resolvePeriodRange()`, `getPeriodRange()`, `getPeriodDates()`, and `findReportForDate()` so a month with a cutoff ends on `cutoff_date`, and the next month automatically starts the day after the previous month's `cutoff_date` (carrying over remaining days without altering existing `overtime_entries`).
  - Updated `OvertimeReport::isPeriodLockedForDate()`, `OvertimeReportResource::getPeriodStats()`, `ViewOvertimeReport` (sheet grid, inline save, and cell modal using `Y-m-d` dates), `OvertimeReportService::buildPeriodSummaryData()`, and `OvertimeReportPrintController` (daily Excel & summary/print endpoints) to follow the cutoff period range.

## [2.41.1] - 2026-12-21

### Added
- **ID Card Print `Resolve Records` Action (`ViewIdCardPrintReport`)**:
  - Added a `Resolve Records` header action with a live count badge and confirmation modal to remove `Pending` batch records whose linked employee has status `Resigned`, `Resigning This Month`, `Terminated`, or `Inactive`, while keeping cards in other statuses and unmatched records untouched.

## [2.41.0] - 2026-12-21

### Added
- **ID Card Print `Pending` Status & Employee Status (`IdCardPrintProcessingService`, `IdCardPrintReport`, `IdCardPrintReportsTable`, `ViewIdCardPrintReport`, `view-id-card-print-report.blade.php`)**:
  - Added `'pending'` (`Pending`) as the default status for newly imported and manually added ID Card Print items, with a quick `Send for Print` row action, `Pending` KPI card/filter pill, and `Pending` count column on batch reports.
  - Added live `Employee Status` badge column and `Employee Status` filter on ID Card Print batch items so records for `Resigned` or `Terminated` employees can be identified and deleted.
- **Employee Contracts Download Excel (`EmployeeContractsExportService`, `EmployeeContractsTable`)**:
  - Added `Download Excel` modal action supporting `.xlsx` and `.csv`, export scope (`Current Table View`, `Current Contracts Only`, `All Contracts`), optional `Department`, `Contract Status`, `Employee Status`, and `Milestone Date Range` filters, column selection, styling toggle, and an Excel `Summary` sheet.

## [2.40.3] - 2026-12-20

### Changed
- **Typeable Year Input (`clean-date-picker.blade.php`, `ad-date-picker.blade.php`, `nepali-date-picker.blade.php`)**:
  - Replaced the Year `<select>` dropdown in the month/year view with a 4-digit numeric `<input type="text">` so users can type any year directly (with blur range validation and Enter to jump to days).

## [2.40.2] - 2026-12-20

### Fixed
- **`CleanDatePicker` Year Dropdown Range (`resources/views/filament/forms/components/clean-date-picker.blade.php`)**:
  - Expanded `yearOptions` from `±4` years to the full `1944`–`current + 10` range (respecting `minDate` / `maxDate`) so birth and historical years are immediately selectable without clicking `-`/`+`.
  - Added `x-bind:selected="yr === viewYear"` on `<option>` so the dropdown displays the active year instead of defaulting to the first option.

## [2.40.1] - 2026-12-20

### Fixed
- **PanelNoticeForm Import (`app/Filament/Resources/PanelNotices/Schemas/PanelNoticeForm.php`)**:
  - Corrected `ActionLogSection` import to `App\Filament\Components\ActionLogSection`.

## [2.40.0] - 2026-12-20

### Added
- **Panel Notices Manager (`PanelNotice`, `PanelNoticeResource`, `PanelNoticeUpdated`, `panel-notices-banner.blade.php`)**:
  - Added `panel_notices` table (seeded with the `"Good news! Kamkaj is staying"` notice) and `PanelNotice` model.
  - Built `super_admin`-only `PanelNoticeResource` under `System Settings` supporting Heading, Message, Badge Text, Banner Style (`info`, `success`, `warning`, `danger`), Active/Dismissible toggles, `starts_at`/`ends_at` schedule, `target_roles` audience targeting, and sort order.
  - Replaced the static notice banner with `<x-panel-notices-banner />` (`panels::content.start`) and `/panel-notices/active`, listening to `PanelNoticeUpdated` (`ShouldBroadcastNow` on `panel.notices`) for real-time updates without page reload.

## [2.39.4] - 2026-12-20

### Changed
- **Kamkaj Notice Banner (`resources/views/components/kamkaj-shutdown-notice.blade.php`)**:
  - Updated the notice to an emerald `Update` banner announcing that the planned January 2027 shutdown has been cancelled and users can continue using all features as usual, with a `localStorage`-persisted dismiss button.

## [2.39.3] - 2026-12-17

### Added
- **Kamkaj Shutdown Notice Banner (`kamkaj-shutdown-notice.blade.php`, `AppServiceProvider.php`)**:
  - Added a persistent, friendly notice banner at the top of every Kamkaj panel page (`panels::content.start`) advising users that Kamkaj will be shutting down from January 2027 and to transition to spreadsheets or alternative tools.

## [2.39.2] - 2026-12-15

### Changed
- **EOM / GOM Wish Card Unassigned Badge (`resources/views/tips/eom-gom/hrms-card.blade.php`)**:
  - Replaced `Pending` with `N/A` on unassigned Employee of the Month and Grooming of the Month slots.

## [2.39.1] - 2026-12-15

### Fixed
- **`CleanDatePicker::suffixAction()` Support (`CleanDatePicker.php`, `clean-date-picker.blade.php`)**:
  - Added `Filament\Forms\Components\Concerns\HasAffixes` to `CleanDatePicker` and wired prefix/suffix labels, icons, and actions into `<x-filament::input.wrapper>` so fields like `join_date_formatted` on `EmployeeForm` work without `BadMethodCallException`.

## [2.39.0] - 2026-12-14

### Added
- **Global Frosted & Gliding Select Dropdown UI (`theme-select.blade.php`, `theme.css`, `AppServiceProvider.php`, `birthday-list-widget.blade.php`)**:
  - Created `<x-theme-select>` with a frosted-glass popover (`backdrop-blur-xl`), theme glow, keyboard navigation, and a smoothly gliding hover-highlight pill.
  - Defaulted all Filament `Select` fields to `native(false)` in `AppServiceProvider` and styled `.fi-select-input-dropdown` / `.fi-select-input-option` in `theme.css` with frosted glass, orange-amber glow, and smooth hover slide transitions.
  - Upgraded the `Birthdays & Cards` Month selector to `<x-theme-select>`, removing the duplicate native chevron.

## [2.38.2] - 2026-12-14

### Fixed
- **Birthdays & Cards Full-Height List (`resources/views/filament/widgets/birthday-list-widget.blade.php`)**:
  - Replaced `syncListHeight()` JS + `max-h-56` with pure CSS `relative flex-1 min-h-[260px]` + `lg:absolute lg:inset-0 overflow-y-auto` so the list always fills 100% of the card down to the bottom vanishing fade without stretching the grid row.

## [2.38.1] - 2026-12-14

### Fixed
- **Birthdays & Cards Sibling Grid Lookup (`resources/views/filament/widgets/birthday-list-widget.blade.php`)**:
  - Traversed `closest('.fi-grid-col')` in `syncListHeight()` and `ResizeObserver` so sibling widgets in Filament's grid are detected and `#birthdayList` expands to fill the full card down to the bottom fade.

## [2.38.0] - 2026-12-14

### Changed
- **Birthdays & Cards Widget UI Redesign (`resources/views/filament/widgets/birthday-list-widget.blade.php`)**:
  - Matched `Date Converter` styling with ambient glow, frosted icon badge, and compact `PDF`, `Card`, and `Expand` action pills in the header.
  - Consolidated Month and Year into a single unified filter bar and upgraded celebration rows with mini calendar date tiles (`MMM DD`), full-width untrunacted text, `Today!` and `In Xd` highlights, and the bottom vanishing fade.

## [2.37.4] - 2026-12-14

### Changed
- **Birthdays & Cards Bottom Fade (`resources/views/filament/widgets/birthday-list-widget.blade.php`)**:
  - Extended `#birthdayList` to the bottom edge of the widget card and added a `pointer-events-none` vanishing gradient fade overlay (`pb-8` inside list).

## [2.37.3] - 2026-12-14

### Fixed
- **Birthdays & Cards Height Sync Feedback Loop (`resources/views/filament/widgets/birthday-list-widget.blade.php`)**:
  - Kept `max-h-56` initial cap and temporarily capped `#birthdayList` to `14rem` before reading sibling `offsetHeight` so the list never inflates the CSS Grid row past `Date Converter`.

## [2.37.2] - 2026-12-14

### Fixed
- **Birthdays & Cards List Stretch (`resources/views/filament/widgets/birthday-list-widget.blade.php`)**:
  - Replaced the `max-h-56` cap and `card.offsetHeight - list.offsetHeight` calculation with `getBoundingClientRect().top` + `paddingBottom` measurement so the celebrations list stretches to fill the full card height matching adjacent widgets.

## [2.37.1] - 2026-12-14

### Fixed
- **Birthdays & Cards Widget Auto-Height (`resources/views/filament/widgets/birthday-list-widget.blade.php`)**:
  - Added `h-full` flex layout and a `ResizeObserver` height sync so the celebrations list automatically expands or retracts to match adjacent widgets (such as `Date Converter`) on desktop.

## [2.37.0] - 2026-12-14

### Added
- **Nepali (BS) Calendar Picker & Age Calculator (`DateConverterWidget`, `nepali-date-picker.blade.php`, `ad-date-picker.blade.php`, `NepaliDate.php`, `NepaliCalendar.php`)**:
  - Added `getBsCalendarMap()` to `NepaliCalendar`/`NepaliDate` and built `<x-nepali-date-picker>` (`BS 2000–2089`) with exact weekday alignment, quick year/month selector, and theme-matched UI.
  - Upgraded `DateConverterWidget` `BS → AD` tab to use `<x-nepali-date-picker>` and added a compact **Age Calculator** section below the converter supporting both **AD** and **BS** birth dates (years, months, days, total days, next birthday countdown, and equivalent AD/BS date).
- **Live WebSocket Deployment Maintenance Wall (`DeployMaintenanceUpdated`, `DeployMaintenanceCommand`, `deploy-maintenance-wall.blade.php`, `scripts/deploy.sh`)**:
  - Added `php artisan deploy:maintenance <on|off>` broadcasting `DeployMaintenanceUpdated` (`ShouldBroadcastNow` on `system.maintenance`) with a persistent `storage/framework/deploy-maintenance.json` flag and `/deploy-maintenance-status` fallback.
  - Updated `./scripts/deploy.sh` to activate the maintenance wall immediately before `git pull` / `build` and deactivate it right after `php artisan optimize` (auto-reloading connected browsers).

### Changed
- **Global `CleanDatePicker` Rollout (`CleanDatePicker.php`, 34 Filament resources/tables/actions)**:
  - Added `format()`, `native()`, `displayFormat()`, `closeOnDateSelection()`, and `weekStartsOnSunday()` compatibility methods on `CleanDatePicker` and switched all Filament `DatePicker` usages across forms, modals, and table filters to `CleanDatePicker` (keeping `dob_bs` `TextInput` fields unchanged).

## [2.36.3] - 2026-12-13

### Fixed
- **Employee Contracts Card Horizontal Overflow (`EmployeeContractsTable.php`, `contract-milestone-toggle.blade.php`)**:
  - Stacked `Printed`, `Signed`, and `Copy Provided` as clean horizontal rows (`Stack::make` with `divide-y`) inside each card's milestone panel so dated milestones and actor attribution never overflow the right edge.

## [2.36.2] - 2026-12-13

### Fixed
- **Nested `<button>` & Alpine Initialization (`EmployeeContractsTable.php`, `contract-milestone-toggle.blade.php`)**:
  - Added `->recordAction(null)` on `EmployeeContractsTable` so `contentGrid` cards render `<div class="fi-ta-record-content">` instead of `<button class="fi-ta-record-content">`, preventing the milestone `<button role="switch">` from closing the card prematurely.
  - Restored `@include('filament.tables.columns.contract-milestone-cell-script')` in `contract-milestone-toggle.blade.php` so `window.WaldoContractMilestoneCell` is defined before Alpine evaluates milestone expressions.

## [2.36.1] - 2026-12-13

### Fixed
- **Employee Contracts Card Grid DOM (`EmployeeContractsTable.php`, `contract-milestone-toggle.blade.php`)**:
  - Moved `@include('filament.tables.columns.contract-milestone-cell-script')` into `@pushOnce('scripts')` so `<script>` is never injected inside a `contentGrid` card's `ViewColumn`.
  - Added `$showLabel` support inside `contract-milestone-toggle.blade.php` and switched the milestone panel to `Split::make(...)->from('sm')`.

## [2.36.0] - 2026-12-13

### Changed
- **Employee Contracts Card Grid Layout (`app/Filament/Resources/EmployeeContracts/Tables/EmployeeContractsTable.php`)**:
  - Redesigned the Employee Contracts list into a responsive `1` / `2` / `3`-column `contentGrid` card layout with `Emp. Code`, `Contract Status` badge, `Employee`, `Department`, `Contract` label/version, `Scan` link, and `Remarks`.
  - Placed the interactive `Printed`, `Signed`, and `Copy Provided` milestone toggles in a 3-column panel inside each card.
  - Kept `Print` as the primary action button and grouped `Edit`, `New Renewal`, and `Delete` into a compact `More` `ActionGroup` dropdown.

## [2.35.1] - 2026-12-13

### Fixed
- **Leavers Card Overflow (`app/Filament/Resources/Leavers/Tables/LeaversTable.php`)**:
  - Moved the inline `Status` dropdown beside `Leaving Date` with `w-32 max-w-full` so the top row cleanly holds only `Employee Code` and the `Offboarded` badge.
  - Added `wrap()`, `min-w-0`, and `overflow-hidden` guards so all card contents stay within card bounds.

## [2.35.0] - 2026-12-13

### Added
- **Tips Adjustments `Applied` & `Completed` Lifecycle (`TipsAdjustmentsTable.php`, `ListTipsAdjustments.php`, `TipsCalculationService.php`, `TipsReport.php`, `ViewTipsReport.php`)**:
  - Added `Applied` (blue/info) status and replaced `Updated` with `Completed` (emerald green) across the status selector, row highlights, and list tabs.
  - Matching `pending` adjustments automatically transition to `applied` when a Tips Report is generated, move to `completed` when `validateAndLock()` runs, and revert to `pending` when unlocked or when a draft Tips Report is deleted.
  - Added migration `2026_12_13_103522_update_tips_adjustments_updated_status_to_completed.php` to convert all existing `status = 'updated'` records to `'completed'`.

### Changed
- **Leavers Card Grid Layout (`app/Filament/Resources/Leavers/Tables/LeaversTable.php`)**:
  - Redesigned the Leavers list from a wide 13-column table into a responsive 1/2/3-column `contentGrid` card layout with all employee details, inline status selector, Salary/Tips/CL release badges, remarks, and directly reachable action buttons on every card.

## [2.34.3] - 2026-12-13

### Fixed
- **Mobile Sticky Header Overlap & Complete Summary Pills (`resources/views/salary-calculator/index.blade.php`)**:
  - Kept `<header>` single-row on mobile (`#sc-top-header`) and dynamically bound the sticky banner's `top` offset to `#sc-top-header.offsetHeight` so the banner and mobile `Summary ▾` button never get clipped behind the header.
  - Added `Adj` and `Festival` pills to the inline sticky summary strip so all active factors are visible.

## [2.34.2] - 2026-12-13

### Fixed
- **Select Dropdown Arrow Alignment (`resources/views/salary-calculator/index.blade.php`)**:
  - Replaced native browser chevrons on the Month and Year `<select>` fields with `appearance-none pr-8` and properly inset `right-2.5` chevron icons.

## [2.34.1] - 2026-12-13

### Changed
- **Distinct Reserves Card & Sticky Summary Strip (`resources/views/salary-calculator/index.blade.php`)**:
  - Grouped **Employer SSF Deposit (20%)** and **Loyalty Bonus Held (45%)** into a distinct amber-bordered **Company Deposits & Held Reserves** box (`Not deducted from take-home`) inside the Net Remuneration Summary.
  - Added compact inline summary pills (`Base`, `OT`, `Loyalty 55%`, `CL`, `SSF 11%`, `Co. SSF 20%`, `Held 45%`) directly inside the sticky quick-preview banner (always visible on desktop, toggleable via `Summary ▾` on mobile).

## [2.34.0] - 2026-12-13

### Added
- **CL Balance Release in Salary Calculator (`resources/views/salary-calculator/index.blade.php`)**:
  - Added a `CL Balance Release` card with `CL Balance (Days)` input, quick `+0.5`, `+1`, `+2`, `+5` steppers, and a Clear button.
  - Calculates `(Gross Salary / Days in Selected Month) × CL Balance` and automatically adds it to **Net Take-Home**, **Total Company Outlay (CTC)**, **Print Gross Earnings**, the live breakdown, and the printable slip.

## [2.33.1] - 2026-12-12

### Changed
- **Sticky Quick-Preview Banner (`resources/views/salary-calculator/index.blade.php`)**:
  - Made the `Salary & Benefits Calculator` summary banner (`Take-Home` & `Company CTC`) sticky below the top navbar (`sticky top-[56px] sm:top-[62px] z-30`) with frosted backdrop blur, and switched `body` to `overflow-x-clip`.

## [2.33.0] - 2026-12-12

### Added
- **Loyalty Bonus in Salary Calculator (`resources/views/salary-calculator/index.blade.php`)**:
  - Added a Loyalty Bonus card with **Monthly Bonus** and **Biannual (÷ 24)** entry modes plus `localStorage` persistence and Clear button.
  - Automatically computes the **55% Released** amount (added to Net Take-Home, Total Company Outlay / CTC, and Print Gross Earnings) and displays the **45% Held / mo** and **24-Month Hold** (`45% × 24`) as informational figures in both the live summary and printable statement.

## [2.32.1] - 2026-12-07

### Changed
- **Accordion Timeline Cards (`employee-profile-page.blade.php`, `employee-slideover-view.blade.php`)**:
  - Updated Work History timeline event cards on both the Standalone Profile page and Slideover modal to operate as an accordion (expanding one event automatically collapses any previously open event).

## [2.32.0] - 2026-12-07

### Added
- **Scroll-Animated Chronological Work History Timeline (`EmployeeWorkHistoryService.php`, `employee-profile-page.blade.php`, `employee-slideover-view.blade.php`)**:
  - Created `EmployeeWorkHistoryService::build()` to normalize and sort all employee lifecycle events newest-first (Joined, Contracts with handlers & scanned links, Promotions/Transfers with ack & HRMS sync, Planned Transfers, Suspensions with duration & attachments, Nametag issues/returns/fines, Adjustments & Tips Adjustments, and Leaver/Termination details).
  - Replaced the standalone page's tab stage with a scroll-animated frosted spine timeline featuring category filter pills, a scroll-reactive glowing progress bar (`#ep-timeline-progress`), and compact cards with an expandable `Details` toggle.
  - Upgraded the Slideover modal with a compact frosted chronological timeline and inline `Details` toggles.

## [2.31.5] - 2026-12-07

### Changed
- **Mobile Hero Card & Plain-English Standards (`employee-profile-page.blade.php`, `.agents/AGENTS.md`, `EmployeesTable.php`, `EmployeeProfilePage.php`, `employee-copy-kit.blade.php`)**:
  - Replaced the murky mobile radial scrim with a clean `.wk-mobile-hero-card` frosted card, balanced 2-column + full-width CTA grid, and `0.42 -> 0.14` 3D W backdrop opacity on mobile (`< 1024px`).
  - Simplified labels to plain English (`Employee Profile`, `Quick Copy for HRMS`, `Shift & Rank`) and added permanent UI Copy & Mobile Readability Standards to `.agents/AGENTS.md`.

## [2.31.4] - 2026-12-07

### Changed
- **Mobile Hero Contrast & Darker Frosted Glass (`employee-profile-page.blade.php`, `theme.css`, `employee-copy-kit.blade.php`, `employee-slideover-view.blade.php`)**:
  - Strengthened mobile `.wk-hero-scrim` (`92%` center radial scrim), added a frosted surface to the `Work History ↓` button, and tightened mobile hero spacing so text and CTAs remain crisp over the 3D W.
  - Darkened frosted glass surfaces across Filament modals/slideovers (`rgba(8, 10, 16, 0.91)`), profile cards (`rgba(10, 13, 20, 0.90)`), and the Serial Copy Kit (`#0a0d15/85`).

## [2.31.3] - 2026-12-07

### Changed
- **3D W Scale & Alignment (`welcome-3d.js`, `employee-profile-page.blade.php`)**:
  - Added `data-mode="profile"` to `#waldo-3d-canvas` on the Employee Profile page, increasing `baseScale` (`1.15–1.38` desktop, `0.88` mobile) and lifting `baseY` (`0.42` desktop, `0.25` mobile) so the 3D W frames cleanly alongside the hero name.

## [2.31.2] - 2026-12-07

### Changed
- **Employee Hero Cleanup & Visual Presence (`employee-slideover-view.blade.php`, `employee-profile-page.blade.php`)**:
  - Removed the redundant 4-button quick-copy strip from both hero sections (now handled cleanly by the Serial Copy Kit).
  - Boosted the slideover hero card with an environment-aware accent border, dual radial glow, larger `Outfit` name scale, and higher-contrast role eyebrow.

## [2.31.1] - 2026-12-07

### Changed
- **Frosted Edit Employee Hero & Filament v5 Wizard Glass (`employee-edit-hero.blade.php`, `EmployeeForm.php`, `theme.css`)**:
  - Added a frosted hero header inside `EmployeeForm` on edit with gigantic thin `Outfit` typography and an environment-aware gradient surname.
  - Fixed Filament v5 Schema Wizard CSS selectors (`.fi-sc-wizard`, `.fi-sc-wizard-header`, `.fi-sc-wizard-header-step-label`, `.fi-input-wrp`, `.fi-fo-field-label-content`) in `theme.css` so the Edit Wizard and inputs render with translucent frosted glass and mono uppercase labels.

## [2.31.0] - 2026-12-07

### Added
- **HRMS Onboarding Serial Copy Kit (`employee-copy-kit.blade.php`, `employee-slideover-view.blade.php`, `employee-profile-page.blade.php`)**:
  - Added a collapsible, serially ordered copy kit across both the Employee slideover modal and standalone Profile page.
  - Groups fields in exact HRMS onboarding order: Identity & Contact (First/Middle/Last/Full Name, Phone), Employment (Designation, Department, Shift), HRMS & Biometrics (Username, Email, revealable Password, Code without prefix, Full Code), Joining & Birth Dates (`YYYY.MM.DD`, `YYYY-MM-DD`, `d F, Y`, and BS formats), and Citizenship & SSID.
  - Auto-expands when `Pending Onboard`, collapses when `Onboarded`, and tracks session copy checkmarks with a Reset button.

## [2.30.6] - 2026-12-07

### Changed
- **Frosted 5xl Edit Employee Slideover & Clean Wizard (`EmployeesTable.php`, `EmployeeProfilePage.php`, `EmployeeForm.php`, `theme.css`)**:
  - Converted `EditAction` to a frosted `5xl` slideover matching the View and Contract modals.
  - Replaced emoji step labels in `EmployeeForm` with clean Heroicon steps (`Personal`, `Employment`, `ID & Payroll`).
  - Styled `.fi-fo-wizard`, `.fi-fo-wizard-header`, and `.fi-section` inside `.fi-modal-window` with translucent frosted glass and hairline borders.

## [2.30.5] - 2026-12-07

### Changed
- **Frosted Contract Timeline & Gradient Hero Name (`employee-contract-timeline.blade.php`, `employee-slideover-view.blade.php`, `employee-profile-page.blade.php`, `EmployeesTable.php`)**:
  - Updated `employee-contract-timeline.blade.php` from opaque `bg-white dark:bg-gray-900` to translucent frosted glass (`bg-white/55 dark:bg-white/[0.04] backdrop-blur-md`).
  - Added an environment-aware accent gradient (`blue/cyan` on local, `orange/amber` on production) to the employee surname and a soft ambient glow in the hero card, and simplified the slideover modal heading to `Employee Dossier` to avoid repeating the name.

## [2.30.4] - 2026-12-07

### Fixed & Changed
- **Frosted Glass Modals & Slideover Z-Index (`theme.css`, `employee-profile-page.blade.php`, `employee-slideover-view.blade.php`)**:
  - Lowered the standalone Employee Profile fixed `<header>` from `z-50` to `z-30` so Filament slideover headers and close buttons are never clipped behind the navbar.
  - Added frosted glass surfaces (`backdrop-filter: blur(26px)`), hairline borders, and thin `Outfit` display headings (`.fi-modal-heading`) across all Filament Kamkaj modals and slideovers.
  - Updated `employee-slideover-view.blade.php` with translucent frosted cards and thin `Outfit` display metrics.

## [2.30.3] - 2026-12-07

### Changed
- **Actions Dropdown, Plain-English Copy & Scroll Offsets (`employee-profile-page.blade.php`)**:
  - Replaced raw colored Filament pills inside `Actions ▾` with minimal Obsidian/Porcelain menu rows featuring environment-aware `--wk-accent` hover and subtle amber/rose tints on `Suspend` / `Terminate`.
  - Simplified headings and navigation labels to plain English (`Overview`, `Details`, `History`, `Key Details.`, `Work History.`, `ID & Login`).
  - Added `scroll-mt-24 sm:scroll-mt-28` on `#top`, `#details`, and `#history` so anchor links stop cleanly below the fixed top bar.

## [2.30.2] - 2026-12-07

### Changed
- **Employee Profile Spacing & Scroll Dimming (`employee-profile-page.blade.php`)**:
  - Smoothly dims `#waldo-3d-shell` from `1.0` to `0.18` opacity as you scroll past the hero so `#telemetry` and `#dossier` stay crisp and readable.
  - Tightened hero and section vertical spacing to eliminate the excess gap above `Core Metrics.`.
  - Streamlined the top navbar by keeping `Edit Profile` and `Contract Status` inside the `Actions ▾` menu alongside lifecycle actions.

## [2.30.1] - 2026-12-07

### Changed
- **Standalone Employee Profile Page Upgrade (`employee-profile-page.blade.php`, `welcome-3d.js`)**:
  - Added the homepage's live scroll/pointer-reactive 3D Waldo **W** ribbon (`#waldo-3d-canvas`) behind `.wk-hero-scrim` and `.wk-grid-bg`.
  - Replaced the floating pill header with the homepage-style full-width sticky hairline header featuring `<x-animated-logo />`, section jump links (`Overview`, `Telemetry`, `Dossier`), Filament modal actions, theme toggle, and scroll progress bar.
  - Added the interactive two-column **Dossier Stage Explorer** (`Contract`, `Promotions`, `Transfers`, `Suspensions`, `Nametags & Adjustments`, `Separation`), accent-glowing `.wk-bento-card` tiles, and smooth `tickMotion()` scroll reveals.

## [2.30.0] - 2026-12-07

### Added
- **Independent Three.js Employee Profile Page (`/employees/{employee}/profile`, `EmployeeProfilePage.php`, `employee-profile-page.blade.php`, `welcome-3d.js`)**:
  - Built a standalone page outside the Filament panel layout following the homepage Obsidian/Porcelain design language with gigantic thin `Outfit` display typography, ambient pointer/scroll-reactive Three.js particles & orbital rings, realtime cross-tab theme sync, and full interactive Filament modals (`Edit Profile`, `Contract Status`, `Onboard`, `Suspend`, `Terminate`, `Mark/Remove Manager`).
- **Minimalistic Slideover Modal (`employee-slideover-view.blade.php`, `EmployeesTable.php`, `EmployeeResource.php`)**:
  - Removed Filament's `view` page route so clicking an employee card or the `View` button opens a minimalistic 5xl slideover modal with all employee details and actions, while the card `Page` button opens `/employees/{employee}/profile`.

## [2.29.2] - 2026-12-07

### Fixed
- **Employee List & View Runtime Fixes (`EmployeesTable.php`, `Employee.php`, `employee-profile-view.blade.php`)**:
  - Restored the `EmployeeContractForm` import in `EmployeesTable.php` used by the bulk contract milestone action.
  - Fixed `Employee::adjustments()` relationship keys to `('employee_id', 'employee_code')` instead of defaulting to `employee_employee_code`, and displayed `type`, `for_month`, and `status` in the Employee profile view.

## [2.29.1] - 2026-12-07

### Fixed
- **Missing Imports in `EmployeesTable.php`**: Restored `DatePicker`, `EmployeeContract`, and `User` imports required by the `join_date` filter and bulk contract actions.

## [2.29.0] - 2026-12-07

### Added
- **Homepage-Styled Employee Profile View (`employee-profile-view.blade.php`, `EmployeeResource::infolist`, `ViewEmployee.php`)**:
  - Enabled the dedicated `kamkaj/employees/{record}` view route and shared `EmployeeResource::infolist()` schema so both the full View page and the `EmployeesTable` 7xl slideover modal render the same homepage-inspired Obsidian/Porcelain UI with gigantic thin `Outfit` display typography.
  - Added click-to-copy chips for Employee Code, Contact, Email, SSID, Citizenship Number, and HRMS credentials, plus an explicit Reveal/Hide toggle for `hrms_password`.
  - Added dynamic conditional sections for Contract & Lifecycle Timeline, Promotions, Transfers & Planned Transfers, Suspensions, Separation/Termination, Nametag Activity, Adjustments, and Action Logs.
  - Added a `Page` action button on each employee card to jump directly to the full Employee Profile page.
- **Shared Employee Lifecycle Actions (`app/Filament/Resources/Employees/Actions/EmployeeActions.php`)**:
  - Centralized `Contract Status`, `Onboard`, `Suspend`, `Terminate`, `Mark as Manager`, and `Remove Manager` actions across the table row menu, slideover modal, and `ViewEmployee` header.

## [2.28.2] - 2026-12-07

### Fixed
- **Realtime Cross-Tab Theme Sync (`resources/views/filament/theme-sync.blade.php`, `KamkajPanelProvider.php`, `welcome.blade.php`, `brand-theme-head.blade.php`, `letters/layout.blade.php`)**:
  - Added a `PanelsRenderHook::BODY_END` theme sync script in `KamkajPanelProvider` so the Filament Kamkaj panel listens to cross-tab `storage` and `BroadcastChannel('waldo-theme')` events and updates `Alpine.store('theme')` and `.dark` in real time when the theme is toggled on the Homepage or another tab.
  - Added `BroadcastChannel('waldo-theme')` and `storage` listeners across the Homepage, standalone pages, and Letter Studio for instant two-way synchronization.

## [2.28.1] - 2026-12-07

### Fixed
- **Unified Light/Dark Theme Sync (`welcome.blade.php`, `login.blade.php`, `brand-theme-head.blade.php`, `letters/layout.blade.php`)**:
  - Removed the separate `waldo_welcome_theme` `localStorage` key so the Homepage, Login screen, Letter Studio, and Filament Kamkaj panel all share Filament's single `localStorage.theme` key (`dark`, `light`, or `system`).
  - Added `system` mode resolution (`prefers-color-scheme: dark`), `theme-changed` event dispatch, and cross-tab `storage` event syncing on the homepage.

## [2.28.0] - 2026-12-06

### Changed
- **Plain-English Homepage, Mobile UI Polish & Scroll Timing (`welcome.blade.php`)**:
  - Replaced abstract marketing jargon with plain, direct English across the hero, ticker, bento tools, 6-area explorer, 4-step workflow, live updates, and sign-in CTA.
  - Optimized mobile spacing (`py-16 sm:py-24 lg:py-32`), added a subtle hero readability scrim behind text, stacked bento card footers cleanly on small screens, moved the explorer stage panel above the list on mobile, and tuned `tickMotion()` scroll entrance/exit thresholds and mobile slide distances (`0.28`).
- **Mobile Login & Unified Panel Design Language (`login.blade.php`, `KamkajPanelProvider.php`, `theme.css`)**:
  - Added `.wk-login-mobile-top` (environment badge + theme toggle) inside `.wk-login-card` on `< 1024px`, increased frosted card contrast, and prevented `#mobile-sidebar-gesture-root` from rendering on login/simple pages.
  - Unified all Kamkaj panel pages with the Obsidian/Porcelain surface tokens (`#06070a` / `#0c0f17` / `#f6f7fa`), hairline borders, `Outfit` display font on `.fi-header-heading`, horizontally scrollable `.fi-tabs`, and tighter mobile padding/radii.

## [2.27.5] - 2026-12-06

### Fixed
- **Overtime Joining Date Policy Year Parsing (`app/Models/Employee.php`, `DepartmentEmployeeStatsWidget.php`, `ReportController.php`, `EmployeeForm.php`)**:
  - Added `Employee::parseDateValue()` with explicit format matching (`!d F, Y`, `!j F, Y`, ISO, dot/slash variants) and comma-before-year normalization so PHP `strtotime()` / `Carbon::parse()` no longer misreads `, YYYY` (e.g. `03 December, 2025`) as `HH:MM` time in the current calendar year (`2026`).
  - Routed `Employee::getJoinDate()`, `Employee::getOtPreJoiningReason()`, `DepartmentEmployeeStatsWidget`, `ReportController::viewDepartments()`, and `EmployeeForm` `copyDateOfJoining` through the year-aware parser so OT entries on dates like `02 December, 2026` are allowed for employees who joined `03 December, 2025`.

## [2.27.4] - 2026-12-06

### Changed
- **Cohesive Brand Stroke Draw-In & Trace Replay on 3D `W` (`resources/js/welcome-3d.js`)**:
  - Replaced independent ribbon tilting/scaling with custom GLSL ribbon and perimeter shaders driven by parametric stroke projection (`aCurveT`), animating a synchronized `6.8s` sequential draw-in (`f1 -> f2 -> f3 -> f4` with a subtle glowing pen tip), steady hold over a faint ghost glass silhouette, and forward sweep-out while keeping all four `W` joints locked cleanly together under cursor parallax.

## [2.27.3] - 2026-12-06

### Changed
- **Gigantic Behind-Card Interactive & Periodic W (`welcome-3d.js`, `theme.css`)**:
  - Scaled the Three.js curved glass-ribbon `W` colossally behind the right-side auth card (`scale 1.42–1.82x` centered at `baseX = 2.05` on desktop, `1.08x` centered on mobile), added smooth multi-axis cursor tilt + camera & ribbon layer parallax, added a periodic `5.8s` sequential 4-ribbon Z-ripple & rim highlight wave, and tuned `.wk-login-card` frosted glass translucency so the giant animated `W` glows through cleanly behind the inputs.

## [2.27.2] - 2026-12-06

### Fixed & Improved
- **Unobstructed Spatial Login & Environment Harmony (`welcome-3d.js`, `login.blade.php`, `theme.css`)**:
  - Repositioned and scaled the 3D curved `W` ribbons in `data-mode="login-full"` (`baseX = -0.62`, responsive `0.44–0.62` scale) between a constrained `380px` left editorial block and the `440px` right auth panel so all four curves remain 100% unobstructed without clipping behind the form card.
  - Harmonized backdrop radial lighting, accent rules, and primary `Sign in` CTA gradients to match environment colors cleanly (cyan-cobalt locally, ember-orange in production) and added an inline dark/light theme switcher beside the Homepage button.

## [2.27.1] - 2026-12-06

### Changed
- **Full-Bleed Spatial Login Backdrop (`login.blade.php`, `Login.php`, `theme.css`, `welcome-3d.js`)**:
  - Removed the left showcase box/border on `/kamkaj/login` (`Width::Full`), expanding `.wk-login-bg-stage` (`#waldo-3d-canvas` with `data-mode="login-full"`) and the `Waldo Kamkaj.` editorial showcase seamlessly edge-to-edge across the entire viewport behind the docked right frosted auth card.

## [2.27.0] - 2026-12-06

### Added & Changed
- **120Hz Butter-Smooth Homepage Motion (`welcome.blade.php`, `resources/js/welcome-3d.js`)**:
  - Removed live per-card `backdrop-filter` blur over the WebGL `<canvas>`, cached static element layout coordinates (`offsetTop`/`offsetHeight`/`scrollWidth`) via debounced `ResizeObserver` so `tickMotion()` performs zero synchronous DOM reflows, added automatic sleep-on-idle `requestAnimationFrame` termination, capped Three.js `devicePixelRatio` at `1.5`, and supported `data-mode="login"` in the Three.js scene.
- **Asymmetric Spatial Split Login Page (`app/Filament/Pages/Auth/Login.php`, `resources/views/filament/pages/auth/login.blade.php`, `theme.css`, `KamkajPanelProvider.php`)**:
  - Upgraded `/kamkaj/login` to a two-column architectural split featuring the live 3D curved glass-ribbon W sculpture, monumental thin `Outfit` `Waldo Kamkaj.` showcase, environment badge, and homepage link on the left paired with a frosted auth form card preserving `<x-animated-logo :auth-version="true" />`, MFA, password reset, and clean mobile fallback.
- **Obsidian PWA App Icons & Animated Standalone Splash (`public/pwa-icons/*`, `public/icons/*`, `public/manifest.webmanifest`, `public/sw.js`, `pwa-scripts.blade.php`, `favicon.blade.php`, `public/offline.html`)**:
  - Generated crisp `#06070a` obsidian radial app icons (`512x512`, `192x192`, maskable safe-zone variants, `apple-touch-icon.png`, favicons) plus 5 iOS startup splash PNGs, updated `manifest.webmanifest` to `#06070a`, bumped service worker cache to `kamkaj-pwa-v1.4.0`, and added an animated cold-start splash overlay rendered cleanly on standalone PWA launches.

## [2.26.2] - 2026-12-06

### Added
- **Filament Topbar Homepage Button (`KamkajPanelProvider`, `homepage-topbar-button.blade.php`)**:
  - Added a direct homepage icon button in the Kamkaj panel topbar (`PanelsRenderHook::USER_MENU_BEFORE`) next to the Chat and Notification controls, opening the public homepage (`/`) cleanly in a new tab (`target="_blank" rel="noopener noreferrer"`).

## [2.26.1] - 2026-12-06

### Added & Changed
- **Bidirectional Wing-Slide Card Motion (`resources/views/welcome.blade.php`)**:
  - Added opposing left/right scroll-reactive wing-slides across the Suite Bento cards, Engine Explorer rail & stage container, Pipeline steps & trajectory stage, Realtime Pulse cards, and section headers—gliding in (`64–108px`), resting crisp through the viewport sweet-spot, and gliding cleanly back out near exit edges in both scroll directions (`overflow-x: clip` sticky-safe, reduced-motion guarded).

## [2.26.0] - 2026-12-06

### Changed
- **Brand-First 3D Curved Glass-Ribbon W (`resources/js/welcome-3d.js`)**:
  - Replaced the orbital sphere scene with the exact 4 quadratic Bezier rounded-tip ribbons traced from `public/img/logo.png` (prod ember-gold) & `logo-http.png` (local cyan-cobalt), rendered as sleek wafer-thin translucent floating ribbons (`0.042` depth) with delicate edge lines, subtle backlit aura, and bidirectional scroll Z-fanning.
- **Brand-First Homepage Hero & Copy (`resources/views/welcome.blade.php`)**:
  - Re-centered the Hero directly on `Waldo Kamkaj.` with a faint parallax `WALDO` watermark, updated the scrolling manifesto to `One portal. / Waldo precision.`, and anchored the closing entry with `Enter Waldo Kamkaj.` + folded-W outline seam while keeping copy at 4–6 words per block.

## [2.25.2] - 2026-12-06

### Fixed & Improved
- **Shader Constellation Luminosity & Halo Geometry (`resources/js/welcome-3d.js`)**:
  - Upgraded the particle field to 6,400 points arranged in structured 6-arm spiral meridian streams and tilted Saturnian orbital disks with luminous radial starlight cores, improved `vDepth` back-hemisphere visibility, an internal geodesic lattice, an ambient backlit shader glow, and a sleek `TorusGeometry` ring replacing the edge-on 1px line artifact.
- **CTA Button Contrast (`resources/views/welcome.blade.php`)**:
  - Updated `Enter Portal` and `Launch Kamkaj` gradient stops so white button labels maintain sharp WCAG contrast in both local cyan and production ember themes.

## [2.25.1] - 2026-12-06

### Changed
- **Orbital Shader Particle Constellation (`resources/js/welcome-3d.js`)**:
  - Replaced the beveled 3D W prism blades on the homepage with a custom GPU-morphed 4,400-particle WebGL constellation (`ShaderMaterial` + dual orbital rings) transitioning continuously on scroll between a Fibonacci sphere with inclined triple halo, a torus-helix vortex, and an architectural portal wave ring, reacting smoothly to pointer magnetism, dark/light polarity, and bidirectional scrolling.

## [2.25.0] - 2026-12-06

### Added & Changed
- **Faceted Crystal-Blade 3D W (`resources/js/welcome-3d.js`)**:
  - Replaced the rounded tubular/spherical W with four sharp chamfered `ExtrudeGeometry` crystal-prism blades, glowing `EdgesGeometry` crease lines, inner dark metallic backing fins, hexagonal/octagonal architectural frames, and instanced octahedron shards mounted in a fixed spatial canvas shell reacting smoothly to scroll depth.
- **Minimal Homepage Expansion & Bidirectional Scroll Choreography (`resources/views/welcome.blade.php`)**:
  - Added **Monumental Scrolling Type Band** (`#manifesto`), **Suite Visual Bento** (`#suite`: Print Studio, Payroll & SSF, Roster Grid, Letter Studio), **Interactive Scroll Pipeline** (`#pipeline` with live-scrubbed SVG stroke-dashoffset curve & stage highlight), and **Realtime Infrastructure Strip** (`#realtime`: Reverb Chat, Schedules, Push Alerts, REST Core) — keeping copy at `4–6` words per block and zero leaked internal data.
  - Added a smoothed bidirectional `requestAnimationFrame` scroll engine so downward and upward scrolling continuously scrubs the top hairline bar, WebGL canvas blade spread/camera depth, split hero type, opposing marquee rows, card parallax offsets, and pipeline telemetry (`prefers-reduced-motion` safe).

## [2.24.0] - 2026-12-06

### Added & Changed
- **Auth Version Pill on Animated Brand Logo (`<x-animated-logo />`, `KamkajPanelProvider`)**:
  - Added `showVersion` and `authVersion` props plus `.fi-simple-header .waldo-brand__version--auth-only` styling in [animated-logo.blade.php](resources/views/components/animated-logo.blade.php) and enabled `:auth-version="true"` in [KamkajPanelProvider.php](app/Providers/Filament/KamkajPanelProvider.php), displaying the glowing environment-aware version pill (`v2.24.0`) right beside `<x-animated-logo />` on Login, Password Reset, and Email Verification screens while remaining hidden in the main panel topbar.
- **Spatial Editorial Homepage & Three.js 3D Emblem (`welcome.blade.php`, `resources/js/welcome-3d.js`, `vite.config.js`)**:
  - Installed `three` via npm and registered `resources/js/welcome-3d.js` in `vite.config.js` to render an interactive 4-ribbon 3D `W` sculpture (`THREE.Timer`, `ACESFilmicToneMapping`, orbital rings, shader particles, `ResizeObserver`, `IntersectionObserver`, pointer parallax, and reduced-motion support).
  - Rebuilt [welcome.blade.php](resources/views/welcome.blade.php) around monumental ultra-thin `Outfit` typography (`100–300` weights), crisp minimal captions (`<= 6–7` words), interactive 6-pillar SVG architectural schematics, dark/light polarity switcher, and zero public exposure of staff counts, internal codes, or directory links.
- **Unified Auth, Deactivated & Error Pages (`theme.css`, `auth/deactivated.blade.php`, `errors/*.blade.php`)**:
  - Styled `.fi-simple-layout`, `.fi-simple-main`, `.fi-simple-header`, and updated [deactivated.blade.php](resources/views/auth/deactivated.blade.php) plus [errors/layout.blade.php](resources/views/errors/layout.blade.php) and HTTP status views (`403`, `404`, `419`, `429`, `500`, `503`, `migration-maintenance`) with matching `#06070a` hairline grids, frosted surfaces, and thin editorial typography while keeping functional checks, impersonation controls, countdowns, and migration locks intact.

## [2.23.1] - 2026-12-06

### Changed
- **Periodic W Logo Redraw Animation (`<x-animated-logo />`)**:
  - Updated [animated-logo.blade.php](resources/views/components/animated-logo.blade.php) with a continuous `6.8s` `waldo-w-trace` cycle (sequential 4-stroke draw-in, ~5.2s resting display with staggered ribbon pulse, sequential forward sweep-out, and automatic replay) backed by a subtle `16%` ghost under-track so the folded `W` never flashes blank between cycles.

## [2.23.0] - 2026-12-06

### Added & Changed
- **App-Wide Animated Logo & Unified Brand Lockup (`<x-animated-logo />`, `KamkajPanelProvider`, Public & Custom Views)**:
  - Built a self-contained Blade `<x-animated-logo />` SVG component faithfully tracing the 4 overlapping ribbon strokes and gradients of `public/img/logo.png` (production warm red-orange-gold) and `public/img/logo-http.png` (local dev cyan-cobalt via `FaviconHelper::isLocal()`), featuring sequential 4-stroke draw-in on load, continuous staggered ribbon pulse loop, hover lift glow, and reduced-motion/print guards.
  - Configured `KamkajPanelProvider::brandLogo()` with `<x-animated-logo />` so the unified `[Animated W] Waldo Kamkaj` lockup reflects across the Filament sidebar, topbar, login screen, and all panel/custom pages.
  - Applied `<x-animated-logo />` across Homepage navbar & footer (`welcome`), Document Studio (`letters/layout`), Employee SSID Directory (`employees/ssid-list`), Salary & OT Calculator (`salary-calculator/index`), Department & Designation Insights (`reports/departments-view`), REST API Docs (`docs/api-docs`), Account Deactivated (`auth/deactivated`), and Error/Maintenance templates (`errors/layout`).

## [2.22.2] - 2026-12-06

### Fixed
- **Guest Auth Redirect (`bootstrap/app.php`)**:
  - Configured `$middleware->redirectGuestsTo(...)` to direct unauthenticated web requests to `route('filament.kamkaj.auth.login')` (`/kamkaj/login`, while leaving `api/*` as `null`), fixing `Route [login] not defined.` when opening `/letters/generate` or any other `auth`-guarded web route while unauthenticated.

## [2.22.1] - 2026-12-05

### Changed
- **Multi-Device SSH Fallback & Automatic Deploy Rule (`scripts/deploy.sh`, `.agents/AGENTS.md`)**:
  - Updated `scripts/deploy.sh` to automatically fall back to `suminshr@69.57.172.153` when `Host sumn` is not present in `~/.ssh/config`, and to run a pre-flight `BatchMode=yes` SSH check that exits with code `2` and prints clear key-authorization instructions if the device lacks SSH access.
  - Added an **Automatic Production Deployment** directive in `.agents/AGENTS.md` to run `./scripts/deploy.sh` after every `git push origin main` (skipping gracefully with setup instructions if exit code `2` is returned).

## [2.22.0] - 2026-12-05

### Added
- **Smart Local SSH Production Deploy Script (`scripts/deploy.sh`)**:
  - Connects to `sumn` using the `waldo` shell alias (activating Node 22 virtualenv + `/home/suminshr/waldo`), runs `git pull --ff-only origin main`, and inspects `git diff --name-only` between `OLD_HEAD` and `NEW_HEAD` to dynamically run only what changed:
    - `composer install --no-dev --optimize-autoloader` (and `php artisan filament:assets` if `composer.lock` changed).
    - `php artisan migrate --force` (only when `database/migrations/` changed).
    - `npm ci` (if `package*.json` changed) and `npm run build` on the server (only when `resources/css/`, `resources/js/`, `resources/views/`, `app/Filament/`, `app/Livewire/`, `vite.config.*`, or `package*.json` changed, with `--with-build` / `--skip-build` flags).
  - Always ensures `public/storage` symlink and runs `php artisan optimize:clear` + `php artisan optimize` at the end.

## [2.21.13] - 2026-12-05

### Fixed
- **Livewire `401 Unauthorized` Modal After Inactivity (`session-expiry-redirect.blade.php`, `KamkajPanelProvider.php`)**:
  - Registered a global `Livewire.interceptRequest` error handler via `PanelsRenderHook::BODY_END` to intercept `401` and `419` Livewire responses, suppress the default HTML error modal (`preventDefault()`), and redirect cleanly to the Filament login page.

## [2.21.12] - 2026-12-04

### Fixed
- **Employee Contracts Tab Query Crash (`ListEmployeeContracts`)**:
  - Renamed the `Tab::modifyQueryUsing(...)` parameter from `Builder $q` to `Builder $query` across `Not Started`, `Printed`, `Signed`, `Completed`, and `Renewal History` tabs so Filament's closure injector supplies the bound `EmployeeContract` query builder instead of resolving a model-less `Builder` from the container (`Call to a member function newQueryWithoutRelationships() on null`).

## [2.21.11] - 2026-12-04

### Changed
- **True In-Row Inline Contract Milestone Editing (`EmployeeContractsTable`, `ListEmployeeContracts`, `contract-milestone-toggle`, `contract-milestone-cell-script`)**:
  - Replaced modal-based badge clicking on `Printed`, `Signed`, and `Copy Provided` columns with an interactive `ViewColumn` featuring native Filament toggle switches right inside each table row cell.
  - Turning a Pending toggle **ON** reveals an inline confirm strip (`Today` / `Pick Date` / `Cancel`) directly in the cell; clicking `Pick Date` (or an active date pill) opens an anchored `CleanDatePicker` mini-calendar popover (`x-float.teleport`) with Month/Year jump, `Yesterday`, `Today`, and `Clear` controls.
  - Switching an active toggle **OFF** reveals an inline `Clear date?` (`Confirm` / `Keep`) confirmation strip inside the cell before reverting to `Pending`.
  - Wired `ListEmployeeContracts::updateContractMilestone()` with server-side permission checks (`Update:EmployeeContract` / `ManageContract:Employee` / `super_admin`), strict `Y-m-d` validation, `ActionLog` recording, toast notifications, and live re-rendering of `Contract Status`, row `Print` visibility, and stage tab counts (while keeping bulk `Update Milestones` and Employee directory quick toggles intact).

## [2.21.10] - 2026-12-04

### Added & Changed
- **Quick List-View Contract Milestone Updates (`EmployeeContractsTable`, `EmployeeContractForm`, `EmployeesTable`)**:
  - Made the `Printed`, `Signed`, and `Copy Provided` badge columns in `EmployeeContractsTable` directly clickable (`makeMilestoneColumn()`), opening a compact `CleanDatePicker` modal defaulted to Today with a one-click `Clear to Pending` action for users authorized via `Update:EmployeeContract` or `ManageContract:Employee`.
  - Extracted `EmployeeContractForm::makeBulkUpdateMilestonesAction()` to remove duplication and added a **Update Milestones** bulk action directly to `EmployeeContractsTable` (supporting setting dates or clearing selected milestones back to Pending) alongside `EmployeesTable`.

## [2.21.9] - 2026-12-04

### Added
- **Employee Contract Letter Template Linking & Print Actions (`ManageLetterTemplateSettings`, `EmployeeContract`, `CreateRecordLetterAction`, `EmployeeContractsTable`, `LetterController`, `generate.blade.php`, `routes/web.php`)**:
  - Added **Employee Contracts Letter Template** (`letter_template_contract_id`) and optional **Contract Renewals Letter Template** (`letter_template_contract_renewal_id`) mappings in **System Settings → Letter Template Linking**, resolved automatically via `EmployeeContract::resolveLetterTemplateId()` and `isRenewal()`.
  - Added a row **Print** button in `EmployeeContractsTable` (shown on active `is_current` records where `printed_date` is not set yet, for users authorized via `EmployeeContract::canManage()`) plus a **Print Selected Contracts** bulk action supporting multi-employee batch pre-selection in Letter Studio Generator (`employee_codes`).
  - Added `source_type=contract` variable injection (`{{contract_label}}`, `{{contract_status}}`, `{{printed_date}}`, `{{signed_date}}`, `{{copy_provided_date}}`, `{{contract_remarks}}`) and updated `/letters/generate` route middleware to also authorize Contract managers cleanly.

## [2.21.8] - 2026-12-04

### Changed
- **Employee Contracts Sorting (`EmployeeContractsTable`)**:
  - Updated `EmployeeContractsTable` to default-sort numerically by `employee_id` descending (`CWD1380` → `CWD1`), matching `EmployeesTable` (`CAST(SUBSTR(..., 4) AS UNSIGNED/INTEGER)` with `is_current` and `id` tie-breakers).

## [2.21.7] - 2026-12-04

### Changed & Cleaned
- **Active-Only Employee Contract Generation & Initialization (`EmployeeContract`, `EmployeeObserver`, `EmployeeSyncService`, `ListEmployeeContracts`, `EmployeeContractResource`)**:
  - Defined eligible active statuses (`Active` and `Resigning This Month`) via `EmployeeContract::CONTRACT_ACTIVE_STATUSES`, `isEligibleActiveStatus()`, and `scopeActiveEmployeesForContract()`.
  - Auto-generates contracts exclusively for active staff on employee creation, on employee status change to an active status, and after `EmployeeSyncService::sync()`.
  - Updated **Initialize Missing Contracts**, `EmployeeContract::syncMissingForEmployees()`, `php artisan employee-contracts:sync`, and `EmployeeContractResource::getNavigationBadge()` to process and count active employees only, removing the all-employees option.
  - Added and ran migration `2026_12_04_154957_cleanup_untouched_inactive_employee_contracts` to remove 349 untouched empty `Not Started` records created for Resigned/Terminated employees while preserving any contract with dates, files, or remarks.

## [2.21.6] - 2026-12-04

### Added
- **Direct Impersonation User Switcher (`ImpersonationSwitchController`, `routes/web.php`, `banner.blade.php`)**:
  - Added `GET /filament-impersonate/switch/users` (searching active users by name, email, username, or role) and `POST /filament-impersonate/switch` authorized strictly against the underlying impersonator in session (`isSuperAdmin()` or `Impersonate:User`) while preserving the original impersonator (`from ...`), remember-me state, and `impersonate.back_to` across consecutive switches.
  - Added a sleek `Switch User` button and searchable dark/light glass popover inside the top impersonation bar with avatars, role pills, keyboard navigation, and CSRF-protected switching.

## [2.21.5] - 2026-12-04

### Fixed
- **Employee Contract Filament Shield Permissions & Navigation (`EmployeeContractResource`, `EmployeeContract`, `ListEmployeeContracts`, `EmployeeContractsTable`, `EmployeesTable`)**:
  - Removed the custom `EmployeeContractResource::canAccess()` override that hardcoded `HR`/`HR Admin` role names and ignored `ViewAny:EmployeeContract` in Filament Shield, restoring standard policy-driven navigation visibility and resource access.
  - Updated `EmployeeContract::canManage()` to authorize via `super_admin` or Shield `ManageContract:Employee`, `Create:EmployeeContract`, or `Update:EmployeeContract` permissions.
  - Scoped `syncMissingContracts` and `startRenewal` actions to `create` policy checks, and moved `canManage()` visibility from `EmployeesTable`'s entire `BulkActionGroup` onto `update_contract_status` only.

## [2.21.4] - 2026-12-04

### Changed
- **Employee Card Contract UI Polish (`employee-contract-badge.blade.php`, `EmployeesTable`)**:
  - Replaced the tall nested dark box and 3 stacked `"Pending"` bars on Employee directory cards with a clean, divider-separated horizontal `Printed` / `Signed` / `Copy` 3-column milestone strip using crisp SVG check icons, subtle stage accent tints, compact `d M y` dates (with full `d M, Y` tooltip on hover), and aligned card spacing.

## [2.21.3] - 2026-12-04

### Fixed & Added
- **Employee Joining Date Enforcement in Overtime (`Employee`, `OvertimeEntry`, `OvertimeAdjustment`, `OvertimeEntryResource`, `ViewOvertimeReport`)**:
  - Blocked OT entries and adjustments on dates earlier than an employee's Joining Date (and for employees without a recorded Joining Date), while allowing `super_admin` to bypass the restriction across all entry points.
  - Shaded and disabled pre-joining date cells in `view-overtime-report.blade.php` with hover Joining Date tooltips, skipped disabled cells in keyboard grid navigation, showed `Joined DD MMM` / `No Join Date` row badges for mid-month, post-month, or undated staff (keeping all rows visible), and enforced validation across `saveInlineCell`, `addCellEntry`, `addAdjustmentEntry`, and `OvertimeEntryResource`.

## [2.21.2] - 2026-12-04

### Changed & Removed
- **Date-Only Employee Contract Milestones (`2026_12_04_124408_drop_time_columns_from_employee_contracts_table`, `EmployeeContract`, `EmployeeContractForm`, `EmployeesTable`)**:
  - Dropped `printed_time`, `signed_time`, and `copy_provided_time` columns from `employee_contracts` while preserving all existing contract dates and records.
  - Removed `CleanTimePicker`, time attributes, and time formatting across `EmployeeContract`, `EmployeeContractForm` (now a crisp 3-column date card layout), `EmployeeContractsTable`, `EmployeesTable` bulk contract update, `EmployeeExportService`, `employee-contract-badge.blade.php`, and `employee-contract-timeline.blade.php`.

## [2.21.1] - 2026-12-04

### Fixed & Added
- **Employee Contract Form Layout & Picker Overflow Fix (`EmployeeContractForm`, `clean-date-picker`, `clean-time-picker`, `employee-contract-badge`)**:
  - Switched the 3 contract milestones (`Contract Printed`, `Contract Signed`, `Copy Provided`) to spacious full-width 12-column rows in `6xl` modals so separate `CleanDatePicker` and 12h `CleanTimePicker` fields never clip or overlap (`Today` pill / chevron).
  - Updated `employee-contract-badge.blade.php` to display full un-truncated milestone timestamps vertically on Employee list cards.
- **Automatic Contract Creation & Existing Employee Backfill (`EmployeeObserver`, `EmployeeContract`, `ListEmployeeContracts`)**:
  - Hooked `EmployeeObserver::created` to automatically initialize a baseline `Employment Contract` (`is_current = true`) whenever any employee is created directly, converted from `BiometricAllotmentsTable`, or synced from Google Sheets.
  - Added `EmployeeContract::syncMissingForEmployees()`, `php artisan employee-contracts:sync`, the **Initialize Missing Contracts** action in `ListEmployeeContracts`, Active-staff scoping on `EmployeeContractResource::getNavigationBadge()`, and additive backfill migration `2026_12_04_123448_backfill_initial_employee_contracts`.

## [2.21.0] - 2026-12-04

### Added
- **Employee Contract Lifecycle Tracking (`EmployeeContract`, `EmployeeContractResource`, `Employees` Integration)**:
  - Created `employee_contracts` table and `EmployeeContract` model (`HasActionLogs`, current/historical renewal support, independent `printed`, `signed`, and `copy_provided` date/time milestones, actor user tracking, and scanned PDF/image uploads).
  - Created `EmployeeContractResource` under `HR & Admin` (`super_admin`, `HR`, `HR Admin` only) with `EmployeeContractPolicy`, Shield `ManageContract:Employee` permission, shared custom `CleanDatePicker` + 12-hour `CleanTimePicker` milestone controls, renewal creation, and tabs/filters.
  - Added compact Contract Status + 3-milestone cards (`employee-contract-badge.blade.php`) on `EmployeesTable`, full Contract Lifecycle & Renewal History timeline (`employee-contract-timeline.blade.php`) inside `EmployeeForm` View/Edit modals, `Contract Status` row/View modal actions, bulk `Update Contract Status` action, `Contract Pending`/`Printed`/`Signed`/`Completed` list tabs on `ListEmployees`, table filters, and Contract Excel/CSV export columns in `EmployeeExportService`.

## [2.20.1] - 2026-12-03

### Fixed & Changed
- **OT Monthly Reports List Totals & UI (`OvertimeReportResource.php`)**:
  - Added `OvertimeReportResource::getPeriodStats()` (memoized per record) combining `overtime_entries` (`whereBetween`) and `overtime_adjustments` (`overtime_report_id`) while respecting the user's OT exclusions and `canViewOtherOtBlocks()` visibility.
  - Upgraded the table UI with `Staff` count, `Normal (×1.5)`, `Special (×2)`, and `Total OT Hours` badges alongside HR/Finance validation columns, `Period` calendar icon + notes description, `Year` filter, `year`/`month` descending sort, striped rows, and a compact `Open Sheet` button.

## [2.20.0] - 2026-12-03

### Added
- **Server-to-Server Release Migration & Maintenance Mode (`System Settings > Server Migration`, `super_admin` only)**:
  - Added file-backed state management (`ServerMigrationStateService`), pure-PHP chunked MySQL & storage exporter (`ServerMigrationExportService`), and pre-flight parity + rollback + pull orchestrator (`ServerMigrationImportService`).
  - Added token-authenticated `/api/server-migration/*` endpoints (`VerifyServerMigrationToken`, `ServerMigrationApiController`) to inspect manifest/parity, lock Old App, stream compressed table chunks and byte-range files with SHA-256 checksums, and mark post-migration completion.
  - Added `CheckServerMigrationMaintenance` middleware across `web`, `api`, and Filament panel routes plus custom `resources/views/errors/migration-maintenance.blade.php` 503 page (blocks regular users, guest logins, and APIs while keeping active `super_admin` sessions & emergency `/server-migration/bypass/{token}` operational; stays locked after completion until manually turned off).
  - Built step-by-step live pull UI (`ServerMigration`, `server-migration.blade.php`) with Source Mode pairing token generator, pre-flight schema & `APP_KEY` check, live progress loop, rollback history, and full CLI commands (`server-migration:pair` / `migration:pair`, `server-migration:pull`, `server-migration:unlock`, `server-migration:rollback`).

## [2.19.0] - 2026-12-03

### Added
- **ID Card Holder Distributions (`Purchase & Store` Module)**:
  - Created `id_card_holder_distributions` table, `IdCardHolderDistribution` model (`HasActionLogs`, time normalization accessors/mutators), `IdCardHolderDistributionPolicy` via Filament Shield, and `IdCardHolderDistributionResource` under `Purchase & Store`.
  - Built searchable active employee recipient selection with `[Manager]` tags and live Recipient Employee Information preview card, `quantity`, `status` (`Pending`, `Issued`, `Returned`), and `remarks` inside modal dialogs (`ListIdCardHolderDistributions`).
  - Built reusable custom Filament form components (`CleanDatePicker`, `CleanTimePicker`) featuring custom Calendar popovers (month/year grid, Today/Yesterday chips) and 12-hour `hh:mm AM/PM` Time popovers (hour/minute grids, fine ±1m stepper, `Now`/quick presets), both defaulting to current date & time.
  - Added status tabs, Date Range / Department / Managers-Only filters, Total Quantity summarizer footer, and ID Card Holder metrics & link inside `PurchaseStoreOverviewWidget`.

## [2.18.0] - 2026-12-03

### Added
- **Two-Stage HR & Finance OT Sheet Validation & Locking (`OvertimeReport`, `OvertimeReportResource`, `ViewOvertimeReport`)**:
  - Added `hr_validated_at`, `hr_validated_by`, `finance_validated_at`, and `finance_validated_by` to `overtime_reports` with atomic `lockForUpdate()` validation/revert helpers (`validateHr`, `revertHr`, `validateFinance`, `revertFinance`).
  - Registered Filament Shield custom permissions `ValidateHr:OvertimeReport`, `RevertHr:OvertimeReport`, `ValidateFinance:OvertimeReport`, and `RevertFinance:OvertimeReport`, integrated with `HR`, `HR Assist`, `Finance`, and `super_admin` roles.
  - Added separate confirmation-guarded header buttons (`Validate (HR)`, `Revert HR Validation`, `Validate (Finance)`, `Revert Finance Validation`) in `ViewOvertimeReport`, enforcing sequential HR-before-Finance ordering, cascading Finance clear when HR reverts, and validator-ownership checks on revert.
  - Locked OT Sheet daily entries, modal add/remove actions, adjustment entries, `OvertimeReport` edit/delete (`OvertimeReportPolicy`), and `OvertimeEntry` create/update/delete (`OvertimeEntryPolicy`, `OvertimeEntryResource`) for HR-validated periods.
  - Added an always-visible HR & Finance validation status and audit banner (`view-overtime-report.blade.php`) plus validation status columns in `OvertimeReportResource::table()`.

## [2.17.10] - 2026-12-03

### Changed
- **Users Table Avatar Fallback (`User`, `UsersTable`)**:
  - Added `User::getAvatarInitials()` and `User::getDefaultAvatarDataUri()` generating offline-safe base64 SVG circular monogram avatars with deterministic gradients.
  - Wired `ImageColumn::defaultImageUrl()` in `UsersTable` so users without uploaded profile photos display crisp circular initials badges instead of empty blank spaces.

## [2.17.9] - 2026-12-03

### Changed
- **Users Table Left-Side Impersonate Column (`UsersTable`)**:
  - Moved the **Impersonate** button out of the right-hand Actions column into its own dedicated first column before `#` and `Avatar`.
  - Uses type-safe `Auth::user()` / `Auth::id()` helpers (`canAccessImpersonateAction()`, `canImpersonateUser()`), hides self-impersonation on the active user's own row, and keeps `Reactivate`, `Deactivate`, `Edit`, and `Delete` on the right.

## [2.17.8] - 2026-12-03

### Fixed
- **ntfy Push Notification Click Behavior (`scripts/notify_ntfy.php`)**:
  - Removed `'click' => 'https://waldo/kamkaj'` from the ntfy JSON payload so tapping a task alert opens the notification directly inside the ntfy app instead of redirecting to `https://waldo/kamkaj` in a browser.

## [2.17.7] - 2026-12-03

### Changed
- **Impersonation Banner UI Polish (`resources/views/vendor/filament-impersonate/components/banner.blade.php`, `resources/views/auth/deactivated.blade.php`)**:
  - Overrode the `filament-impersonate::banner` view with a Kamkaj-matched light/dark frosted 44px bar featuring a glowing orange `IMPERSONATING` badge, `Viewing as <Name> (<email/username>)`, a `from <Admin>` pill, and an accented gradient **Leave** button while preserving panel sidebar/topbar/modal offset variables.
  - Updated the top impersonation banner in `auth.deactivated` to match the same unified visual design.

## [2.17.6] - 2026-12-03

### Fixed
- **Leave Impersonation on Deactivated Account Screen (`AccountDeactivatedController`, `deactivated.blade.php`, `EnsureUserIsActive`)**:
  - Detected active impersonation sessions (`Impersonation::isImpersonating()`) on `/account-deactivated` and added both a top **Leave Impersonation** banner and a prominent **Leave Impersonation** action button linking to `route('filament-impersonate.leave')` so administrators can return from impersonating a deactivated user without signing out.
  - Added `filament-impersonate.leave` (`filament-impersonate*`) to `EnsureUserIsActive` bypass routes as a safeguard.

## [2.17.5] - 2026-12-02

### Added
- **Multi-Select Employee Status Filter (`ViewOvertimeReport.php`, `view-overtime-report.blade.php`)**:
  - Added a multi-select **Employee Status** dropdown filter (`Active`, `Inactive`, `Suspended`, `Resigned`, `Resigning This Month`, `Terminated`) with live `wire:model.live` checkbox selection, active count badge, quick Clear action, and Reset integration.

## [2.17.4] - 2026-12-02

### Fixed & Changed
- **Global Native `<select>` Arrow Alignment & OT Sheet Grid Polish (`theme.css`, `view-overtime-report.blade.php`)**:
  - Styled all standalone `select:not(.fi-input-wrp select):not([multiple])` controls globally with `appearance: none`, a crisp SVG chevron, `background-position: right 0.75rem center`, `padding-right: 2.35rem`, and matching dark/light surfaces and focus rings.
  - Excluded `[data-ot-cell]` inputs from the global standalone `input` pill border rule so OT Sheet daily cells render as clean, flat spreadsheet cells instead of dark oval boxes.
  - Added a search icon inside the OT Sheet search input and refined cell dividers (`border-dashed`) for a cleaner grid look.

## [2.17.3] - 2026-12-02

### Fixed
- **Global Dropdown Arrow Alignment (`theme.css`)**:
  - Replaced `background: transparent !important` with `background-color: transparent !important` on `.fi-input-wrp select` so Filament's dropdown chevron `background-image` is not stripped.
  - Set `background-position: right 0.875rem center !important` and `padding-right: 2.5rem !important` on `select.fi-select-input` and `.fi-select-input .fi-select-input-btn` (with RTL mirror), and adjusted `.fi-select-input-value-remove-btn` to `inset-inline-end: 2.35rem !important`.

## [2.17.2] - 2026-12-02

### Changed
- **Instant Optimistic UI for Inline OT Entry (`ViewOvertimeReport.php`, `view-overtime-report.blade.php`)**:
  - Marked `ViewOvertimeReport::saveInlineCell()` as `#[Renderless]` returning `bool`, preventing full-grid Livewire re-renders and DOM morphs during rapid cell-to-cell entry.
  - Added `applyOptimisticCellUpdate()` to immediately update the cell's block display (`data-block-sums`) and the row's `Normal (×1.5)` / `Special (×2)` and `Total` cells on blur or cell switch (refreshing only if the background save returns `false` or errors), and enabled `bubbles: true` on delegated `Enter` change events.

## [2.17.1] - 2026-12-02

### Changed
- **OT Monthly Report View Performance Optimization (`ViewOvertimeReport.php`, `view-overtime-report.blade.php`, `2026_12_02_230614_add_performance_indexes_to_overtime_tables.php`)**:
  - Added composite database indexes on `overtime_entries` and `overtime_adjustments` covering date/report, employee, and block columns.
  - Replaced non-sargable `whereMonth`/`whereYear` queries and `pluck()->whereIn()` PHP merges with index-friendly `whereBetween` and `whereExists` SQL subqueries.
  - Switched grid data loading (`getEntriesMap`, `getAdjustmentsMap`) to lean `DB::table` aggregations and moved `creator`/`can_remove` hydration to on-demand modal methods (`getEditingCellEntries`, `getAdjustmentModalEntries`).
  - Added request-level memoization for month range, block names, special days, departments, and `canEnterOtValues()`.
  - Replaced ~7,750 per-cell Alpine/Livewire event listeners and per-input `wire:key` attributes with 5 delegated listeners on `<tbody>` (`contain: layout style`), and defaulted pagination to 25 rows with a `25 / 50 / 100` selector.

## [2.17.0] - 2026-12-02

### Added
- **Per-User Other OT Blocks Visibility Toggle (`ManageOtSettings`, `ViewOvertimeReport`, `User`)**:
  - **Database & Model (`2026_12_02_225543_add_can_view_other_ot_blocks_to_users_table.php`, `User.php`)**: Added `can_view_other_ot_blocks` boolean column (default `true`) and `User::canViewOtherOtBlocks()` (`super_admin` always returns `true`).
  - **OT Settings (`ManageOtSettings.php`, `manage-ot-settings.blade.php`)**: Added the **Allow Viewing Other Blocks Data in OT Report** toggle for the selected user, saved/loaded/cleared alongside exclusions, and displayed an `Other Blocks: Hidden` badge in the Configured User Exclusions list.
  - **OT Report View (`ViewOvertimeReport.php`)**: When disabled for the current user, scoped the Block filter dropdown (`getBlocks()`), `blockId` / `otFilter` employee filtering (`getEmployeesData()`), daily entries (`getEntriesMap()`), and adjustments (`getAdjustmentsMap()`) strictly to the user's assigned OT blocks.

## [2.16.4] - 2026-12-02

### Changed
- **Overtime Report Type-Safe Auth (`ViewOvertimeReport.php`)**:
  - Added `ViewOvertimeReport::currentUser(): ?User` (`Auth::user() instanceof User`) and replaced all `auth()->user()` / `auth()->id()` calls with `$this->currentUser()` / `Auth::id()` to eliminate Intelephense `Undefined method 'user'` diagnostics.

## [2.16.3] - 2026-12-02

### Changed
- **Leavers Table Type-Safe Auth & Gate Checks (`LeaversTable.php`)**:
  - Replaced `auth()->user()->can('update', $record)` with `Gate::denies('update', $record)`.
  - Added `LeaversTable::isHrOrSuperAdmin()` (`$user instanceof User && $user->hasRole(['super_admin', 'HR'])`) for `hold_tips`, `createLetter`, and `Offboard` visibility checks to eliminate Intelephense `P1013` warnings.

## [2.16.2] - 2026-12-02

### Changed
- **Terminated Employees Table Policy Check (`TerminatedEmployeesTable.php`)**:
  - Replaced `auth()->user()?->can('update', $record) ?? false` with `Gate::allows('update', $record)` on `createLetter`, `markLetterPrinted`, and `markLetterReleased` to eliminate IDE `Authenticatable::can()` warnings while preserving identical policy behavior.

## [2.16.1] - 2026-12-02

### Fixed
- **Terminated Employees Custom Row Actions (`TerminatedEmployeesTable.php`)**:
  - Replaced the undefined `canUpdate(TerminatedEmployee::class)` call with `auth()->user()?->can('update', $record) ?? false` on `CreateRecordLetterAction::make('terminated')`.
  - Added the same `update` policy visibility check to `markLetterPrinted` and `markLetterReleased` so users without edit permission do not see these custom actions.

## [2.16.0] - 2026-12-02

### Removed
- **Complete Removal of Royalty Bonus System**:
  - Deleted all Royalty models (`RoyaltyReport`, `RoyaltyReportItem`, `RoyaltyExemptEmployee`, `RoyaltyHeldBalance`, `RoyaltyHeldRelease`), policies, `RoyaltyCalculationService`, `RoyaltyReportPrintController`, Filament resources/pages (`RoyaltyReportResource`, `RoyaltyExemptEmployeeResource`, `RoyaltyHeldBalanceResource`, `RoyaltyBalanceOverview`, `ManageRoyaltyBonusSettings`), Blade views, `KamkajPanelProvider` navigation group, and `/royalty/*` routes.
  - Removed royalty configuration, status, relationships, bulk actions, and export fields from `Designation`, `Employee`, `DesignationForm`, `DesignationsTable`, `EmployeeForm`, `EmployeesTable`, and `EmployeeExportService`.
  - Added and ran `2026_12_02_000633_drop_royalty_tables_and_columns.php` to drop `royalty_held_releases`, `royalty_report_items`, `royalty_reports`, and `royalty_exempt_employees`, plus `designations` (`royalty_annual_budget`, `royalty_monthly_max`, `royalty_monthly_min`, `is_royalty_eligible`) and `employees` (`royalty_status`) columns.

## [2.15.1] - 2026-12-01

### Changed
- **Compact & Minimal Sidebar Navigation (`theme.css`, `sidebar-search.blade.php`)**:
  - Reduced vertical and horizontal padding and row gaps across `.fi-sidebar-nav`, `.fi-sidebar-nav-groups`, `.fi-sidebar-group`, `.fi-sidebar-group-btn`, `.fi-sidebar-group-label`, `.fi-sidebar-group-items`, `.fi-sidebar-item-btn`, `.fi-sidebar-footer`, and desktop collapsed sidebar buttons.
  - Scaled `.fi-sidebar-item-icon` to `1.125rem` for a cleaner, more proportional compact layout and adjusted `.sidebar-search-container` sticky offset to align with the tighter `.fi-sidebar-nav` padding.

## [2.15.0] - 2026-12-01

### Added
- **OT Report Excel Download Options & Native `.xlsx` Export (`ViewOvertimeReport`, `OvertimeReportPrintController`, `routes/web.php`)**:
  - Replaced the single **Download Excel** action on the OT Monthly Report page with an `ActionGroup` dropdown letting users choose **Full OT Report (.xlsx)** or **Totals Only (.xlsx)**.
  - Added `/overtime-reports/{report}/export-totals-excel` (`overtime.reports.export-totals-excel`), exporting only employees with non-zero OT/adjustments (respecting OT Settings exclusions) with 6 columns: `Employee Code`, `Name`, `Department`, `Designation`, `Normal OT (x1.5)`, and `Special OT (x2)`.
  - Upgraded both Full OT Report (`OT_Report_*.xlsx`) and Totals Only (`OT_Totals_*.xlsx`) downloads to native `.xlsx` via OpenSpout with styled headers, column widths, and `0.00` numeric formatting.

## [2.14.2] - 2026-12-01

### Changed
- **Fixed Right-Side OT Summary Columns (`view-overtime-report.blade.php`)**:
  - Pinned `Normal Adj.`, `Normal (×1.5)`, `Special Adj.`, `Special (×2)`, and `Total` as opaque sticky right columns with inset divider borders and edge drop shadow so daily OT entry columns scroll smoothly between fixed left identity columns and right summary columns.
  - Updated `moveCell()` with `scrollCellIntoView()` so arrow/Enter keyboard navigation keeps focused day inputs uncovered inside the middle scroll viewport instead of sliding behind pinned left or right columns.

## [2.14.1] - 2026-12-01

### Changed
- **Creator-Only OT Record Removal & Inline Confirmation (`User`, `ViewOvertimeReport`, `view-overtime-report.blade.php`, `OvertimeEntryPolicy`, `OvertimeEntryResource`)**:
  - Added `User::canRemoveOtRecord()` and `ViewOvertimeReport::canRemoveEntryRecord()` so only the user who created an OT entry or adjustment sees the **Remove** button or is permitted to delete it (`super_admin` retains ability to remove any record).
  - Replaced direct single-click removal in OT Monthly Report cell and adjustment modals with an inline `Remove` -> `Confirm / Cancel` row confirmation ([confirm-remove-button.blade.php](resources/views/filament/resources/overtime-reports/pages/partials/confirm-remove-button.blade.php)) that immediately executes deletion and refreshes both the modal and underlying sheet totals on confirm.
  - Enforced the same creator/Super Admin check in `OvertimeEntryPolicy::delete()` and `OvertimeEntryResource` `DeleteAction`.

## [2.14.0] - 2026-12-01

### Added
- **Per-User OT Employee & Department Exclusions (`ManageOtSettings`)**:
  - **Database & Models (`2026_12_01_112355_create_ot_user_exclusions_tables.php`, `User.php`, `Employee.php`)**: Added `ot_excluded_employee_user` and `ot_excluded_department_user` pivot tables, memoized exclusion helpers on `User` (`getOtDirectlyExcludedEmployeeCodes()`, `getOtExcludedDepartmentIds()`, `getEffectiveOtExcludedEmployeeCodes()`, `isEmployeeExcludedFromOt()`, `clearOtExclusionCache()`), and `Employee::scopeVisibleForOtUser()`. Users with `super_admin` always bypass exclusions.
  - **OT Settings Page (`ManageOtSettings.php`, `manage-ot-settings.blade.php`)**: Added an **OT Settings** page under **Overtime** (`overtime/settings`) supporting per-user multi-select employee/department exclusions, comma/whitespace/newline employee code paste import (`Apply Codes` & merge on save), configured-users summary table (`Edit` / `Clear`), and Shield page permissions (`Page:View:ManageOtSettings`, `Page:Save:ManageOtSettings`).
  - **OT Sheet, Entries, Prints & Exports Enforcement (`ViewOvertimeReport.php`, `OvertimeEntryResource.php`, `OvertimeEntryPolicy.php`, `OvertimeReportService.php`, `OvertimeReportPrintController.php`)**: Hidden excluded employees and departments in OT Monthly Reports, blocked excluded employees across all Livewire OT entry/adjustment actions, scoped `OvertimeEntry` form/table/policies, and filtered excluded employees from `Print Block-wise OT` and daily Excel exports while keeping finance/summary reports unfiltered.

## [2.13.0] - 2026-11-30

### Added
- **User-Level OT Block Access Control (`ot_block_user`)**:
  - **Migration & Models (`2026_11_30_184606_create_ot_block_user_table.php`, `OtBlock.php`, `User.php`)**: Added `ot_block_user` many-to-many table (`ot_block_id`, `user_id`), `User::assignedOtBlocks()`, `User::isSuperAdmin()`, and `OtBlock::accessibleQueryFor()` / `accessibleIdsFor()` / `accessibleOptionsFor()` / `userCanAccess()`.
  - **OT Blocks Resource (`OtBlockResource.php`)**: Added `Assigned Users` multi-select field in the Create/Edit form, `Assigned Users` badge column, and quick `Assign Users` row action in the table.
  - **OT Report & Entries Enforcement (`ViewOvertimeReport.php`, `view-overtime-report.blade.php`, `OvertimeEntryResource.php`, `ManageOvertimeEntries.php`, `OvertimeEntryPolicy.php`)**: Enforced strict allowlist for non-`super_admin` users (`super_admin` retains access to all active blocks). Unassigned blocks are grayed out and disabled in the Active Block bar and hotkey switcher/recorder; inline cell inputs disable cleanly when zero blocks are assigned; Cell/Adjustment modal dropdowns and `OvertimeEntry` form/actions/policy restrict creation, edits, and deletions to assigned blocks while keeping report filter viewing open for all blocks.

## [2.12.1] - 2026-11-30

### Fixed
- **OT Sheet Arrow Key & Enter Navigation (`view-overtime-report.blade.php`)**:
  - Cached the desktop sheet root element as `this._rootEl` inside `waldoOtReportSheet::init()` and updated `moveCell()` to query neighbor cell inputs against `this._rootEl || document` instead of `this.$el` (which resolves to the `<input>` itself inside child `x-on:keydown` listeners).

## [2.12.0] - 2026-11-30

### Added
- **Potential Transfers Resource & Training-to-Transfer Workflow**:
  - **Database Migration (`2026_11_30_140228_create_potential_transfers_table.php`)**: Created `potential_transfers` table with employee FK, snapshotted `from_department_id` / `from_designation_id`, target `to_department_id` / `to_designation_id`, optional `training_start_date` and `expected_transfer_date`, `status` (`in_training`, `eligible`, `not_eligible`, `transferred`), `employee_transfer_id` link, audit timestamps/users, and `remarks`.
  - **Model (`PotentialTransfer.php`, `Employee.php`)**: Added `HasActionLogs`, workflow status labels/colors, relationships, and atomic `convertToTransfer()` transactional helper creating an `EmployeeTransfer` record without mutating the employee record beforehand.
  - **Filament Resource (`PotentialTransferResource.php`, `PotentialTransferForm.php`, `PotentialTransfersTable.php`, `ManagePotentialTransfers.php`)**: Placed under **Finance** navigation group with status tabs, department/designation filters, `Mark Eligible`, `Not Eligible`, and `Convert to Transfer` actions, read-only lock after transfer conversion, and Shield permissions (`PotentialTransferPolicy` + `MarkEligibility:PotentialTransfer`, `ConvertToTransfer:PotentialTransfer`).

## [2.11.2] - 2026-11-30

### Fixed
- **Consistent OT Sheet Hotkey Block Switching Across Livewire Updates (`ViewOvertimeReport.php`, `view-overtime-report.blade.php`)**:
  - Moved the Alpine OT sheet controller out of the inline morphable `x-data` attribute into a static `waldoOtReportSheet()` factory initialized from a `wire:ignore` JSON config block, preventing Livewire morphs from tearing down and desyncing `_x_dataStack` after inline cell saves.
  - Wrapped the Active Block selector bar in `wire:ignore` so Livewire morphs cannot strip active `:class` pill highlights, `:checked` radio state, or the switch banner.
  - Added `#[Renderless]` to `saveUserHotkey()`, stopped mutating server `$activeBlockId` inside `saveInlineCell()`, managed the window `keydown` capture listener cleanly inside `init()`/`destroy()` with live DOM modal checks (`[data-ot-modal], .fi-modal.fi-modal-open`), and reused `$daysMeta` in the `<tbody>` day loop instead of repeating 1,550 `Carbon::create` and collection calls per save.

## [2.11.1] - 2026-11-30

### Fixed
- **Instant OT Sheet Hotkey Block Switching (`view-overtime-report.blade.php`)**:
  - Removed `150ms` CSS `transition` delays on the Active Block selector pills and container wrapper so switching active blocks reflects on screen immediately.
  - Eliminated `x-transition` animations and `x-show` layout reflow on the `switchedBanner` badge by positioning it `absolute right-full` with opacity/visibility toggling inside CSS-contained layout (`contain: layout style`).
  - Precomputed a direct `comboToBlockId` lookup object (`O(1)`), added an `e.repeat` key-repeat guard, replaced per-keydown `$wire` proxy checks with a `data-modal-open` DOM dataset attribute, and allowed hotkeys even while focus sits on non-text inputs (such as radio pills).
  - Precomputed `$daysMeta` once per render so the table header avoids repeating `Carbon::create` and `in_array` checks across columns.

## [2.11.0] - 2026-11-13

### Added
- **Resource-to-Letter Template Linking & One-Click Letter Generation**:
  - **Settings Page (`ManageLetterTemplateSettings.php`)**: Added **Letter Template Linking** under **System Settings** (`system-settings/letter-templates`) to map Letter Studio templates to Promotions, Transfers, Leavers, and Terminated Employees.
  - **Reusable Row Action (`CreateRecordLetterAction.php`)**: Added a **Create Letter** button to `EmployeePromotionsTable`, `EmployeeTransfersTable`, `LeaversTable`, and `TerminatedEmployeesTable` that opens the Letter Studio Generator in a new tab (or warns if no template is linked).
  - **Automatic Variable Pre-filling (`LetterController.php`, `generate.blade.php`)**: Passes `employee_code`, `source_type`, and `source_id` to `/letters/generate`, automatically selecting the employee and populating record-specific variables (`{{promotion_date}}`, `{{from_department}}`, `{{to_department}}`, `{{transfer_date}}`, `{{last_working_date}}`, `{{resignation_date}}`, `{{termination_date}}`, reasons, and remarks).

---

## [2.10.9] - 2026-11-13

### Added
- **Additional Attachments Multi-Image Upload & Unified Collapsible Gallery**:
  - **Database Migration (`2026_11_13_114944_add_additional_attachments_to_tips_reports_table.php`)**: Added nullable `additional_attachments` TEXT column to `tips_reports`.
  - **Model & Form (`TipsReport.php`, `TipsReportForm.php`)**: Added `additional_attachments` to `$fillable` and `casts()` (`array`), and added a multi-image `FileUpload` in Step 1.
  - **View Actions (`ViewTipsReport.php`)**: Added `uploadAdditionalAttachmentsAction()` and `removeAdditionalAttachment(?int $index = null)` for managing and deleting individual or all additional attachments.
  - **Unified Collapsible Section (`view-tips-report.blade.php`)**: Merged Cage Tips Collection Report, Department Error Reports, and Additional Attachments into a single, entirely collapsible responsive section with side-by-side cards, clean spacing, and interactive lightbox galleries.

---

## [2.10.8] - 2026-11-13

### Added
- **Multi-Image Upload & Gallery Preview for Department Error Reports**:
  - **Database Migration (`2026_11_13_112525_alter_department_error_image_path_to_text_in_tips_reports_table.php`)**: Altered `department_error_image_path` column from `VARCHAR(255)` to `TEXT` (nullable) to store multiple image paths.
  - **Model (`TipsReport.php`)**: Added `departmentErrorImagePath()` Eloquent `Attribute` accessor/mutator to normalize stored paths as arrays while remaining backward-compatible with legacy single-string values.
  - **Form & Action (`TipsReportForm.php`, `ViewTipsReport.php`)**: Enabled `->multiple()`, `->reorderable()`, `->appendFiles()`, and `->panelLayout('grid')` on `department_error_image_path`, plus per-index or full-clear removal in `removeDepartmentErrorImage(?int $index = null)`.
  - **Gallery View (`view-tips-report.blade.php`)**: Rendered Department Error Report images as a responsive gallery grid with Previous/Next lightbox navigation, keyboard arrow support, image counter, and individual/all removal controls.

---

## [2.10.7] - 2026-11-12

### Added
- **Side-by-Side Collapsible Report Attachment Cards in View Tips Report (`view-tips-report.blade.php`)**:
  - Arranged the Cage Department Tips Collection Report and Department Error Report image attachment previews into a clean, responsive 2-column grid (`grid-cols-1 lg:grid-cols-2`).
  - Added individual Alpine.js collapse toggles (`x-collapse` / `x-show="!collapsed"`) to each card header so users can fold or expand each attachment section independently.

---

## [2.10.6] - 2026-11-12

### Changed
- **Landscape Print Orientation for Tips Totals Sheet (`print-totals.blade.php`)**:
  - Updated `@media print` `@page` rule from `size: A4 portrait` to `size: A4 landscape`, ensuring the browser print dialog defaults to landscape.

---

## [2.10.5] - 2026-11-12

### Added
- **Collections Summary Print View for Tips Reports**:
  - Created a focused print layout (`resources/views/tips/print-collections-summary.blade.php`) showing each collection department and its total collection amount from chips and cash data, formatted for clean portrait A4 printing.
  - Added controller action `TipsReportPrintController::printCollectionsSummary()` and authenticated route `tips.reports.print-collections-summary`.
  - Added a "Print Collections" header action and a quick inline "Print Summary" link within the Actual Total Collection KPI card in `view-tips-report.blade.php`.

---

## [2.10.4] - 2026-11-05

### Changed
- **Default Promotion Date Logic for Employee Promotions (`EmployeePromotionForm.php`)**:
  - Updated the default date calculation when creating an employee promotion record.
  - If today's day of the month is less than the 15th (`$today->day < 15`), the promotion date defaults to the 1st date of the current month (`$today->copy()->startOfMonth()`).
  - If today's day of the month is greater than or equal to the 15th (`$today->day >= 15`), the promotion date defaults to the 1st date of next month (`$today->copy()->addMonthNoOverflow()->startOfMonth()`).

---

## [2.10.3] - 2026-11-05

### Added
- **Cage Department Tips Collection Report Image Support in Tips Reports**:
  - **Database Migration (`2026_11_05_113326_add_cage_tips_report_image_to_tips_reports_table.php`)**: Added nullable `cage_tips_report_image_path` string column to `tips_reports` table.
  - **Model (`TipsReport.php`)**: Added `cage_tips_report_image_path` to `$fillable`.
  - **Form Schema (`TipsReportForm.php`)**: Added `cage_tips_report_image_path` upload field positioned on the **left side** of the department error report upload field inside Step 1's grid.
  - **View Component (`ViewTipsReport.php`)**: Added `uploadCageTipsReportImageAction()` and `removeCageTipsReportImage()` Livewire modal actions.
  - **Blade View (`view-tips-report.blade.php`)**: Added quick "Upload/Update Cage Report" action in the Actual Total Collection KPI card and an interactive Cage Collection Report attachment card with click-to-enlarge lightbox modal and download option.

---

## [2.10.2] - 2026-11-04

### Fixed
- **Shield Role Permissions Validation Collision Between Employee & Royalty Held Balance Resources**:
  - Resolved `The selected resource permissions employee is invalid` validation exception when saving or toggling employee permissions in Shield Roles.
  - Root Cause: `RoyaltyHeldBalanceResource` was referencing `Employee::class` as its model without a distinct model identity, causing Shield's `EnhancedResourcePermissionsForm` to overwrite `resource_permissions_employee` checkboxes and validation options with Royalty Held Balance permissions (`Release:Employee`, etc.) instead of the standard and custom Employee permissions (`Onboard:Employee`, `Suspend:Employee`, `Terminate:Employee`, `ToggleManager:Employee`).
  - Created `App\Models\RoyaltyHeldBalance` proxy model extending `Employee`, separating `RoyaltyHeldBalanceResource`'s permission namespace into `resource_permissions_royalty_held_balance` and isolating standard `Employee` permissions.
  - Generated dedicated Shield policy (`RoyaltyHeldBalancePolicy`) and synced enhanced permissions.

---

## [2.10.1] - 2026-11-04

### Fixed
- **HRMS Import Compatibility for Promotion & Transfer Excel Exports (`EmployeePromotionExportService.php`, `EmployeeTransferExportService.php`)**:
  - Clamped data validation reference ranges (`sqref`) on the generated export file from the unlimited Excel sheet height (`D2:D1048576`, etc.) to the exact populated data row boundaries (`D2:D{totalRows}`), preventing HRMS parsers from detecting ghost/empty rows and failing the import.
  - Reset active cell selection focus in `sheet1.xml` from stray/out-of-bounds cells (e.g. `K4`) to `A2` (or `A1`), preventing import tools from reading empty selection coordinates.
  - Corrected sheet dimension boundary calculation when no records are present (`A1:K1`).

---

## [2.10.0] - 2026-11-04

### Added
- **NameTag Returns Management Resource (`NametagReturnResource`)**:
  - Created a dedicated resource under the **Purchase & Store** navigation group to record and audit nametags returned by employees (resigned, transferred, replaced, or damaged).
  - **Database Migration (`2026_11_04_112620_create_nametag_returns_table.php`)**:
    - Created `nametag_returns` table with foreign key `employee_id` referencing `employees.employee_code`, `return_date`, `condition` (`Good`, `Damaged`, `Lost`), `remarks`, and `received_by` foreign key referencing `users`.
  - **Eloquent Model (`NametagReturn.php`)**:
    - Added relationships `employee()` (`BelongsTo Employee`) and `receiver()` (`BelongsTo User`).
    - Integrated `HasActionLogs` trait for full audit activity logging.
    - Added `nametagReturns()` HasMany relation to `Employee.php`.
  - **Form Schema (`NametagReturnForm.php`)**:
    - Interactive selected employee info preview card displaying live Code, Name, Department, and Designation upon choosing an employee.
    - Inputs for employee selection, return date, physical condition (`Good Condition`, `Damaged`, `Lost / Missing`), and remarks/handover notes.
  - **Table Schema (`NametagReturnsTable.php`)**:
    - Columns for Received By, Code, Employee Name, Department, Designation, Return Date, inline editable Condition, and Remarks with tooltip.
    - Condition row accent indicator borders (Emerald for Good, Amber for Damaged, Rose for Lost).
    - Status tabs for All Returns, Good Condition, Damaged, and Lost / Missing with real-time record count badges.
    - Department, designation, and return date range filters.
  - **Purchase & Store Hub Widget (`PurchaseStoreOverviewWidget`)**:
    - Integrated quick shortcut link directly to NameTag Returns.
  - **Permissions & Security**:
    - Generated Filament Shield policy and permissions (`NametagReturnPolicy`).

---

## [2.9.27] - 2026-11-03

### Fixed & Enhanced
- **Full Email Copy on Click in Employee Directory (`EmployeesTable.php`)**:
  - Configured native `copyable()`, `copyableState(fn (Employee $record): ?string => $record->email)`, and `copyMessage('Email copied!')` on the email column.
  - When the email address is truncated to 15 characters via `limit(15)`, clicking now accurately copies the full email address to the user's clipboard and displays a tooltip with the complete email on hover.

---

## [2.9.26] - 2026-11-02

### Added
- **Dynamic Resource Navigation Badges for Pending Records & Acknowledgements**:
  - Implemented live badge counts, context-aware colors, and informative tooltips in the Filament sidebar across 14 operational resources:
    1. **Salary Increment Requests (`SalaryIncrementRequestResource`)**: Counts requests requiring HR or Finance acknowledgement (`hr_acknowledged = false` OR `finance_acknowledged = false`) with `warning` badge.
    2. **NameTag Fines (`NametagFineResource`)**: Counts fines requiring HR acknowledgement or Finance acknowledgement (`acknowledged = false` OR `finance_acknowledged = false`) with `warning` badge.
    3. **Adjustments (`AdjustmentResource`)**: Counts adjustments pending approval (`status = 'pending'`) with `warning` badge.
    4. **Tips Adjustments (`TipsAdjustmentResource`)**: Counts tips adjustments pending review (`status = 'pending'`) with `warning` badge.
    5. **Candidates (`CandidateResource`)**: Counts pending candidate applications (`status = 'pending'`) with `warning` badge.
    6. **Biometric Allotment (`BiometricAllotmentResource`)**: Counts staff awaiting biometric enrollment (`status = 'Not Done Yet'`) with `danger` badge.
    7. **NameTag Distributions (`NametagDistributionResource`)**: Counts distributions pending release (`status = 'Pending'`) with `warning` badge.
    8. **Employee Suspensions (`EmployeeSuspensionResource`)**: Counts currently active suspensions (`status = 'active'`) with `danger` badge.
    9. **Employee Promotions (`EmployeePromotionResource`)**: Counts promotions pending acknowledgement or HRMS synchronization (`acknowledged = false` OR `hrms_synced = false`) with `warning` badge.
    10. **Employee Transfers (`EmployeeTransferResource`)**: Counts transfers pending acknowledgement or HRMS synchronization (`acknowledged = false` OR `hrms_synced = false`) with `warning` badge.
    11. **ID Card Requests (`IdCardRequestResource`)**: Counts pending ID card requests (`status = 'pending'`) with `warning` badge.
    12. **Unofficial NameTag Requests (`UnofficialNametagRequestResource`)**: Counts pending requests (`status = 'pending'`) with `warning` badge.
    13. **Leavers (`LeaverResource`)**: Counts offboarding leavers awaiting formal completion (`offboarded = false`) with `danger` badge.
    14. **Schedule Runs (`ScheduleRunResource`)**: Counts failed background task executions (`status = 'failed'`) with `danger` badge.
  - Automatically hides badges when the count resolves to 0 (`null` return).

---

## [2.9.25] - 2026-11-01

### Fixed & Added
- **Alpine.js Expression Syntax Error in Sidebar Search (`sidebar-search.blade.php`)**:
  - Replaced unescaped quote concatenation (`x-text="'\"' + query + '\"'"`) with HTML typographic quotation entities (`&ldquo;` / `&rdquo;`) and bound `x-text="query"`, eliminating the `Uncaught SyntaxError: Invalid or unexpected token` console exception.
- **Department Error Report Image Upload for Tips Reports**:
  - **Database Migration (`2026_11_01_135955_add_department_error_image_to_tips_reports_table.php`)**: Added `department_error_image_path` string column to `tips_reports`.
  - **Tips Report Form (`TipsReportForm.php`)**: Added an image `FileUpload` component with image editing, preview, and 10MB limit in Step 1 of the report wizard.
  - **Adjustments & Errors Attachment Card & Lightbox (`view-tips-report.blade.php`, `ViewTipsReport.php`)**:
    - Embedded an interactive preview card at the top of the **Company Error Penalty Deductions** section showing the department's error report image.
    - Added click-to-enlarge full-screen lightbox modal preview, download button, full tab view, and upload/update/remove actions.

---

## [2.9.24] - 2026-10-30

### Enhanced
- **3-Tier Financial Summary Card in Royalty Bonus Print Header (`print.blade.php`)**:
  - Replaced the single inline payout total in the print header with a dedicated side summary box featuring 3 distinct stacked rows:
    1. **Total Payout W/o Deductions** (`monthly_max_payout` sum)
    2. **Total Deductions** (`total_deduction_amount` sum, styled in red)
    3. **Total Payout** (`final_payout` net sum, bolded in emerald green)
  - Separated metadata (Payout Period, Cutoff Date, and Total Staff) into an independent flex column next to this financial summary card.

---

## [2.9.23] - 2026-10-30

### Fixed & Enhanced
- **Single-Page Footer Totals & Clean Sans-Serif Typography for Royalty Print Sheets**:
  - **Footer Row on Final Page Only (`print-balance-overview.blade.php`, `print-held-balances-list.blade.php`, `print-held-balance.blade.php`)**: Applied `tfoot { display: table-row-group !important; }` in `@media print` across the Royalty Budget Balance Overview and Held Balances print sheets, stopping the footer totals from repeating across every printed page.
  - **Clean Sans-Serif Typography**: Modernized typography to clean, highly-readable system sans-serif font stack (`-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif`) with `font-variant-numeric: tabular-nums` for crisp number alignments, replacing the monospace font styling.

---

## [2.9.22] - 2026-10-30

### Removed & Cleaned
- **Status Column on Royalty Budget Balance Overview Print Sheet (`print-balance-overview.blade.php`)**:
  - Removed the `Status` column from the table headers, row items, and footer summary, expanding the columns for Employee, Department, Designation, and financial budget balances.

---

## [2.9.21] - 2026-10-30

### Fixed
- **Balance Overview Print Blade Array Keys (`print-balance-overview.blade.php`)**:
  - Fixed `ErrorException: Undefined array key "joining_date"` by referencing `join_date` (with fallback to `joining_date`) and constructing the tenure cycle range using `tenure_start` and `tenure_end`.

---

## [2.9.20] - 2026-10-30

### Enhanced & Cleaned
- **Designation Filter on Royalty Bonus Print Sheet (`RoyaltyReportPrintController.php`, `print.blade.php`)**:
  - Added a reactive **Filter Designation** selector in the print toolbar alongside the Department filter.
  - Automatically scopes designations based on the selected department and dynamically updates the subtitle (`DEPARTMENT: [NAME] | DESIGNATION: [NAME] PAYOUT SHEET`), eligible count, and totals.
- **Removed Status Column from Held Balances Print Sheets (`print-held-balances-list.blade.php`, `print-held-balance.blade.php`)**:
  - Removed the `Status` column from both the all-held-balances directory sheet and the employee statement sheet, expanding financial balance columns and keeping prints concise.

---

## [2.9.19] - 2026-10-30

### Fixed
- **Employee Model Royalty Releases Relationship (`app/Models/Employee.php`)**:
  - Added `royaltyReleases()` `HasMany` relation method on the `Employee` model as a direct alias for `royaltyHeldReleases()`, fixing the `BadMethodCallException: Call to undefined method App\Models\Employee::royaltyReleases()` encountered when generating the Held Balances print sheet.

---

## [2.9.18] - 2026-10-30

### Added & Fixed
- **Populate Held Balances from Deductions & Added Printable Sheets for Held Balances and Budget Balance Overview**:
  - **Deducted Amount Held Balance Calculation (`RoyaltyHeldBalanceResource.php`, `ViewRoyaltyHeldBalance.php`, `view-royalty-held-balance.blade.php`)**: Updated the Held Balances resource and detail page to detect and populate employees who have deducted bonus amounts (`(monthly_max_payout - final_payout) > 0`) alongside manual `'Hold'` payout statuses. Respects minimum floor thresholds so the exact withheld bonus difference is tracked and available for release.
  - **Individual Employee Held Balance Print Sheet (`royalty.held-balances.print-employee`, `resources/views/royalty/print-held-balance.blade.php`)**: Added row and header print actions generating an official A4 portrait statement with employee details, summary KPI cards, itemized monthly deduction breakdown, release history, and authorization signatures.
  - **All Held Balances Printable Directory (`royalty.held-balances.print-list`, `resources/views/royalty/print-held-balances-list.blade.php`)**: Added header print action in `ListRoyaltyHeldBalances` producing a summary sheet of all employees with held balances, departments, total held, released amounts, and remaining payable balances.
  - **Royalty Budget Balance Overview Print Sheet (`royalty.balance-overview.print`, `resources/views/royalty/print-balance-overview.blade.php`, `royalty-balance-overview.blade.php`)**: Added a direct "Print Sheet" button alongside "Export Excel" on the 12-Month Royalty Budget Balance Overview page, rendering a landscape print-friendly report with aggregate metrics and tenure balance details.

---

## [2.9.17] - 2026-10-30

### Fixed & Enhanced
- **Print Sheet Margin Safety, Center Alignment & Removal of Signature Column (`resources/views/royalty/print.blade.php`)**:
  - **Printer Margin Safety**: Adjusted `@page` margins to `12mm 10mm` so physical printer hardware margins do not cut off table borders or outer text edges.
  - **Removed Signature Column**: Removed the signature column completely across the table header, rows, and footer totals, allocating full width to employee and financial details.
  - **Center-Aligned Financial & Deduction Columns**: Centered values across **Max Payout**, **Attn Ded.**, **Susp. Ded.**, **Perf Ded.**, **Total Ded.**, and **Net Payout** (both in row items and footer totals).
  - **Increased Text Size**: Bumped table cell font size to `10.5px` (from `9.5px`), headers to `10px`, and meta details for significantly sharper and easier-to-read printouts.

---

## [2.9.16] - 2026-10-30

### Fixed
- **Print Layout Formatting & High-Contrast Table Borders for Royalty Payout Sheet (`resources/views/royalty/print.blade.php`)**:
  - **Fixed Right-Side Clipping**: Streamlined landscape print margins (`margin: 6mm 6mm`), tightened cell padding (`padding: 3px 3px`), adjusted base font to 9.5px, and precisely reallocated table column percentages (totaling 100%) so all 16 columns (including Net Payout and Signature) fit within the printable area without overflowing or getting cut off.
  - **High-Contrast Print Borders**: Added `-webkit-print-color-adjust: exact !important` and `print-color-adjust: exact !important` alongside high-contrast solid black table borders (`border: 1px solid #000 !important; border-collapse: collapse !important;`) so borders are rendered crisp and clear on all printers and PDF exports.

---

## [2.9.15] - 2026-10-30

### Added & Enhanced
- **Employee Suspension Deduction Rule in Royalty Bonus Settings & Calculation Engine**:
  - **Royalty Settings Configuration (`ManageRoyaltyBonusSettings.php`, `manage-royalty-bonus-settings.blade.php`)**: Added `royalty_suspension_amount` (`AppSetting`, default `Rs. 1000.00`) and a dedicated **Employee Suspension Policy** card in the Deduction Rules console (plus Standard/Strict/Lenient preset values).
  - **Database Schema (`2026_10_30_140124_add_suspension_fields_to_royalty_report_items_table.php`, `RoyaltyReportItem.php`)**: Added `suspension_count` and `suspension_deduction_amount` columns to `royalty_report_items`.
  - **Automatic Suspension Month Matching (`RoyaltyCalculationService.php`)**: Queries non-cancelled `EmployeeSuspension` records whose `start_date` falls within the Royalty Report's Billing Month & Year (`1 {month} {year}` to end of month). When an employee has a suspension starting in that billing month, the configured fixed suspension deduction amount is applied once and included in `total_deduction_amount`.
  - **Report Table, Print Sheet & Excel Export (`ViewRoyaltyReport.php`, `print.blade.php`, `RoyaltyCalculationService::exportExcel()`)**: Added `Susp. Ded.` column and totals across the Royalty Report table, printable payout sheet, and Excel export.

---

## [2.9.14] - 2026-10-30

### Enhanced
- **Selected Employee Profile Summary Card in Employee Suspension Form (`app/Filament/Resources/EmployeeSuspensions/Schemas/EmployeeSuspensionForm.php`)**:
  - Added a reactive **Selected Employee Profile** card above the suspension details form that displays a brief overview of the selected employee (**Employee Code**, **Full Name**, **Department**, **Designation**, **Employee Status**, **Tips Status**, **Join Date**, and **Contact Number**) in both create and edit views/modals.
  - Enabled `->live()` on the `employee_id` selector and added department context (`CODE | Name [Department]`) to the dropdown option labels.

---

## [2.9.13] - 2026-10-30

### Fixed & Enhanced
- **Independent Per-Employee Royalty Payout Status (`royalty_status`)**:
  - **Database Migration (`2026_10_30_124624_add_royalty_status_to_employees_table.php`)**: Added `royalty_status` (`VARCHAR(20)`, default `'Release'`) to the `employees` table so each employee has a dedicated Royalty payout status completely independent of `tips_status` and `employee_status`.
  - **Employee Profile, Table & Export (`Employee.php`, `EmployeeForm.php`, `EmployeesTable.php`, `EmployeeExportService.php`)**: Added `Royalty Status` (`Release` / `Hold`) selector in the Employee form, a `Royalty: Release/Hold` badge on Employee cards, `Release Royalty` / `Hold Royalty` bulk actions, and export column support.
  - **Decoupled Report Calculation & Sync (`RoyaltyCalculationService.php`, `ViewRoyaltyReport.php`)**: Removed `tips_status` and `employee_status === 'Suspended'` checks from `RoyaltyCalculationService::generate()`. Report items now use each employee's independent `royalty_status` (and preserve existing item statuses when recalculating a report), while toggling `Release` / `Hold` in `ViewRoyaltyReport::togglePayoutStatus()` also updates the employee's `royalty_status`.

---

## [2.9.12] - 2026-10-30

### Enhanced
- **Collapsed-by-Default Action Log Entries with Summary Heading Rows (`app/Filament/Components/ActionLogSection.php`)**:
  - **Collapsed by Default**: Added `->collapsed()` to the `ActionLogSection` repeater so individual action log entries start collapsed by default while keeping the history compact.
  - **Detailed Header Brief (`formatItemLabel()`)**: Configured `->itemLabel()` with `->truncateItemLabel(false)` to display a full-width summary row in each repeater item header showing:
    - Color-coded **Status / Action Badge** (`Updated`, `Created`, `Approved`, `Rejected`, etc.)
    - **Action Log Brief** (`action_description`, e.g., `Updated: Reference`)
    - **Field Diff Count Pill** (e.g., `1 field diff`)
    - **Done By** user attribution (`by Sumina Manandhar`)
    - Right-aligned **Timestamp** (`Oct 28, 2026 06:25:49 PM`)
  - **Unified Component Usage**: Updated `IdCardRequestForm` and `UnofficialNametagRequestForm` to use `ActionLogSection::make('actionLogs')`.

---

## [2.9.11] - 2026-10-30

### Added & Enhanced
- **Inline Designation Annual Budget Editor in Royalty Bonus Settings (`ManageRoyaltyBonusSettings.php`, `manage-royalty-bonus-settings.blade.php`)**:
  - Replaced the static Annual Budget column in the Designation Eligibility Matrix with an inline numeric input (`Rs.`) supporting instant save on `Enter`, `Tab`, or blur via `updateDesignationBudget(int $id, mixed $amount)`.
  - Automatically recalculates and updates the designation's **Monthly Max** (`ceil((budget / 12) / 100) * 100`), **Monthly Min** (`Monthly Max / 2`), and the top **Monthly Max Pool** KPI in real time.

---

## [2.9.10] - 2026-10-30

### Fixed
- **Royalty Print Sheet Last-Page-Only Totals Row (`resources/views/royalty/print.blade.php`)**:
  - Moved the `TOTAL` summary row into the end of `<tbody>` (instead of `<tfoot>`, which browsers repeat as `table-footer-group` on every printed page) and added `display: table-row-group !important` in `@media print`, ensuring the totals row appears only on the final printed page.

---

## [2.9.9] - 2026-10-30

### Fixed & Enhanced
- **Net Missing Thumb Count Formula (`Missing Thumb − Absent Days`)**:
  - **Attendance Parser Update (`RoyaltyCalculationService.php`)**: Updated `parseAttendanceFile()` so `missing_thumb_count` is calculated as `max(0, (int) round($missingPunchIn - $cleanAbsentDays))`, subtracting absent days from the raw HRMS missing punch count since absent days are already included in raw missing punch totals.
  - **UI & Tooltip Clarification (`manage-royalty-bonus-settings.blade.php`, `ViewRoyaltyReport.php`)**: Updated the Missing Thumb Punches policy card description and report table tooltip to reflect `Net Missing Thumb Count = Raw Missing Punch − Absent Days`.

---

## [2.9.8] - 2026-10-30

### Fixed
- **Royalty Reports Schema Fix (`notes`, `total_payout`, `total_deductions`) & Generation Sync**:
  - **Database Migration (`add_notes_and_totals_to_royalty_reports_table.php`)**: Added `notes` (`text()->nullable()`), `total_payout` (`decimal(14, 2)`), and `total_deductions` (`decimal(14, 2)`) columns to `royalty_reports`, resolving `SQLSTATE[42S22]: Unknown column 'notes' in 'field list'` when creating or updating a Royalty Bonus report.
  - **Model & Calculation Sync (`RoyaltyReport.php`, `RoyaltyCalculationService.php`, `ViewRoyaltyReport.php`)**: Added `notes`, `total_payout`, and `total_deductions` to `RoyaltyReport::$fillable`, updated `RoyaltyCalculationService::generate()` to persist `status = 'generated'` and aggregate payout/deduction totals on the parent report, and updated `ViewRoyaltyReport::toggleExempt()` to recalculate 12-month tenure balances via `recalculateItem()`.

---

## [2.9.7] - 2026-10-30

### Fixed & Enhanced
- **Input Icon/Prefix Padding Fix & Live Eligible/Excluded Role Counts in Royalty Settings**:
  - **Theme CSS Input Padding Override Fix (`resources/css/filament/kamkaj/theme.css`)**: Scoped standalone input default padding rules with `:not([class*="pl-"])` / `:not([class*="pr-"])` so custom left and right padding classes are no longer overridden by `padding: 0.55rem 0.875rem !important`.
  - **Sidebar & Designation Search Bar Icon Clearance**: Applied explicit left/right padding (`!pl-9`, `padding-left: 2.25rem !important`) on the sidebar menu search bar (`sidebar-search.blade.php`), designation title search input (`manage-royalty-bonus-settings.blade.php`), and balance overview search input (`royalty-balance-overview.blade.php`) so search icons never overlap with placeholder text.
  - **Penalty Currency Prefix (`Rs.`) Alignment**: Added `z-10` elevation to the `Rs.` prefix labels and increased input left padding (`!pl-10` / `2.5rem`) on Absent Days, Late In/Early Out, and Missing Thumb penalty inputs so `Rs.` is never hidden behind numeric field values.
  - **Live Eligible & Excluded Role Counts**: Added computed properties (`excludedDesignationsCount`, `excludedPercentage`, `scopedAllCount`, `scopedEligibleCount`, `scopedExcludedCount`) in `ManageRoyaltyBonusSettings.php` and displayed both Eligible and Excluded counts across the Status Filter Tabs (`All (X)`, `Eligible (Y)`, `Excluded (Z)`), the Top Executive KPI strip, the Designation Eligibility Matrix header badges, and the table footer summary.

---

## [2.9.6] - 2026-10-29

### Added & Enhanced
- **Full-Screen Split Studio Layout, Policy Presets & Zero-Scroll UX for Royalty Settings**:
  - **Full-Screen Canvas Expansion**: Eliminated artificial width constraints (`max-w-5xl`) and configured `getMaxContentWidth(): ?string { return 'full'; }` so the settings workspace stretches across the full display.
  - **Side-by-Side Split Studio**: Restructured the layout into an ergonomic 2-column studio: Deduction Policy Console on the left (col-span-5) and Designation Eligibility Matrix on the right (col-span-7). Both consoles fit comfortably above the fold, completely eliminating the need to scroll down to configure job role eligibility.
  - **Segmented View Mode Switcher**: Added responsive layout toggle buttons in the studio header supporting **Split Studio** (side-by-side), **Designations Only** (expands matrix to 100% full width), and **Rules Only** (presents deduction cards in a 2x2 grid).
  - **1-Click Policy Presets**: Added instant preset triggers (`Standard`, `Strict`, `Lenient`) to apply balanced, pre-configured deduction rates, grace thresholds, and floor rules with 1 click.
  - **Executive KPI Dashboard**: Added 4 real-time stat cards to the top banner displaying Total Roles, Participating Active Roles with percentage badges, Monthly Max Pool Cap, and Guaranteed Payout Floor status.
  - **Ergonomic Refinements**: Added sticky "Save Rules" triggers at the top of the policy console, aligned currency prefixes, and streamlined Livewire toggle switches.

---

## [2.9.5] - 2026-10-29

### Added & Enhanced
- **Search Icon Alignment Fix, 12-Month Join Date Tenure Budget & Royalty Balance Overview**:
  - **Search Icon Centering & Z-Index Realignment**: Fixed search icon positioning in `sidebar-search.blade.php`, `manage-royalty-bonus-settings.blade.php`, and `royalty-balance-overview.blade.php` using `pointer-events-none absolute inset-y-0 left-0 z-10 flex items-center pl-3` so icons are always vertically centered and visible above input backgrounds.
  - **12-Month Join Date Tenure Engine**: Integrated `calculateTenureCycle()` in `RoyaltyCalculationService` to compute personal 12-month tenure cycles (Year 1, 2, ..., Month 1-12) calculated from each employee's exact joining date (`join_date_formatted`).
  - **Tenure Budget Capping & Audit Balance Tracking**: Added migration `add_tenure_and_budget_balance_to_royalty_report_items_table` capturing `join_date`, `tenure_year`, `tenure_start`, `tenure_end`, `tenure_month`, `starting_tenure_budget`, `consumed_tenure_budget`, and `remaining_budget`. Payouts in `generate()` and `recalculateItem()` are automatically capped at the available 12-month tenure balance.
  - **Royalty Budget Balance Overview Module**: Created a dedicated overview page (`/kamkaj/royalty-bonus/balance-overview`) featuring 4 KPI stat cards, multi-scope report filtering, department selectors, health status pill toggles (`Healthy`, `Low Budget <20%`, `Exhausted`), and an interactive slide-over modal detailing month-by-month historical payouts in the current 12-month tenure.
  - **View Royalty Report & Excel Export Updates**: Added `Join Date`, `Tenure Period`, and `Remaining Budget` columns to `ViewRoyaltyReport` and OpenSpout Excel exports, with a direct "Balance Overview" header action.

---

## [2.9.4] - 2026-10-29

### Added & Enhanced
- **Sticky Sidebar Resource Menu Search with Real-Time Filtering**:
  - **Sticky Top Search Input**: Embedded at the very top of `.fi-sidebar-nav` using `PanelsRenderHook::SIDEBAR_NAV_START` with glassmorphic backdrop blur and pinned sticky positioning (`sticky -top-8 z-20`) so it remains readily accessible while scrolling through lengthy menu structures.
  - **Zero-Latency Client-Side Filtering**: High-performance Alpine.js component (`sidebarMenuSearch`) that scans and matches menu item labels and group headers on every keystroke, hiding non-matching elements instantaneously without server roundtrips.
  - **Auto-Expansion of Matching Groups**: Automatically uncollapses and reveals parent navigation groups containing matching resources, and restores their previous collapsed/open state seamlessly when the search is cleared.
  - **Empty-State Messaging**: When no resource menus match the search query, displays a clean feedback card ("No resource menu is available for '<query>'") along with a 1-click "Clear search" action.
  - **Keyboard Shortcuts & Power Navigation**: Full keyboard control including `Ctrl+K` / `⌘K` to focus the search bar from anywhere on the page, `Esc` to clear and reset the sidebar, and `Enter` to navigate directly to the first visible matching resource.
  - **Collapsed Desktop Sidebar Compatibility**: Gracefully transitions to a compact search icon button when the desktop sidebar is collapsed, clicking which smoothly expands the sidebar and focuses the search input.

---

## [2.9.3] - 2026-10-29

### Added & Enhanced
- **Designation Royalty Bonus Calculation Toggle & Settings Page Manager**:
  - **Designation Schema Toggle (`is_royalty_eligible`)**: Added `is_royalty_eligible` boolean flag to designations table with model casts and scope `scopeRoyaltyEligible()`.
  - **Inline Table Toggle & Filter**: Added interactive `ToggleColumn` and `TernaryFilter` in `DesignationsTable` allowing direct one-click inclusion/exclusion of designations from Royalty Bonus calculation.
  - **Form Configuration**: Added "Include in Royalty Bonus Calculation" toggle to `DesignationForm` under the Royalty Bonus Configuration section.
  - **Royalty Settings Designation Manager**: Added comprehensive real-time management section in `ManageRoyaltyBonusSettings` with instant Livewire toggle switches, search filtering, department selector, and bulk enable/disable actions.
  - **Calculation Engine Filtering**: Updated `RoyaltyCalculationService::generate()` to strictly include employees holding designations with `is_royalty_eligible` enabled.

---

## [2.9.2] - 2026-10-29

### Enhanced & Streamlined
- **Streamlined 3-Column Performance Deduction Upload & Deduction List Scoping**:
  - **Streamlined 3-Column Format**: Standardized performance deduction Excel template to strictly 3 columns: `Employee Code`, `Percentage`, and `Remarks`.
  - **Strict Deduction Scoping**: Performance deductions strictly apply only to employees listed in the uploaded file; all unlisted eligible employees automatically default to 0% deduction.
  - **Remarks Preservation & Display**: Performance remarks from the uploaded file are saved directly into the report items and displayed in the Filament report table with hover tooltips.
  - **Sample Template Updated**: Regenerated sample Excel file and updated download endpoint and form helper text to reflect the exact 3-column format.

---

## [2.9.1] - 2026-10-29

### Added & Enhanced
- **Royalty Held Balances Ledger & Annual Merit Release**:
  - **Royalty Held Balances Resource**: Added a dedicated management resource (`RoyaltyHeldBalanceResource`) under the Royalty Bonus Management group. Tracks each employee's total accumulated held bonuses across monthly reports, total releases disbursed, and current remaining held balance.
  - **Annual Merit Release Action**: Interactive release modal enabling management to disburse held funds in full or partially based on merit points collected during the year, recording justification notes and audit metadata.
  - **View Details Page**: Comprehensive view featuring employee profile, stat overview cards, month-by-month historical breakdown of held bonuses with deduction details, and release ledger with revert capability.
  - **HRMS Attendance Format Standardization**: Updated `RoyaltyCalculationService::parseAttendanceFile` to fully mirror the Tips HRMS attendance parser, supporting two-row category headers, LOP/absent used balance summing, and biometric punch count mapping.
  - **Performance Deduction Sample Excel**: Added pre-formatted sample Excel template at `public/samples/royalty_performance_deduction_sample.xlsx` and dynamic download endpoint (`/royalty/samples/performance-deduction`) linked directly from the report upload form.

---

## [2.9.0] - 2026-10-29

### Added
- **Royalty Bonus Management Module**:
  - **Designation Royalty Budget Configuration**: Added `royalty_annual_budget`, `royalty_monthly_max`, and `royalty_monthly_min` to the designations schema. Inputting annual budget automatically calculates monthly max (`ceil((annual_budget / 12) / 100) * 100`) and monthly minimum (`monthly_max / 2`) with real-time reactive calculations.
  - **Royalty Reports**: Implemented monthly generation of royalty bonus distribution reports for eligible staff (`Active`, `Resigning This Month`, `Suspended`), skipping resigned and terminated staff.
  - **Excel File Parsers**: Support for uploading biometric attendance reports (Absent Days, Late In / Early Out, Missing Thumbs) and performance appraisal percentage deduction files.
  - **Global Royalty Rules & Settings**: Dedicated settings page under Royalty Bonus Management to configure absent bulk vs. per-day penalties, tardiness grace thresholds, missing thumb penalties, and minimum payout floor protection.
  - **Royalty Exempt Staff**: Master exemption resource and interactive per-report toggle enabling employees to receive 100% max payout regardless of attendance metrics.
  - **Validation & Locking**: Audit-compliant validation workflow that locks reports and enables controlled unlocking.
  - **Spreadsheet Export & Landscape Printing**: OpenSpout Excel export streaming and A4 landscape printable payout sheets with signatures matching Tips styling.

---

## [2.8.18] - 2026-10-29

### Fixed
- **Chat Conversation Flex Layout & Unclosed Message DOM Tag Fix**:
  - **Fixed Unclosed float-msg DOM Container**: Added missing closing `</div>` for individual message wrappers inside the `@foreach` loop in `floating-chat-widget.blade.php`, eliminating nested flex-row distortion that caused messages to render horizontally side-by-side.
  - **Pinned Composer Layout Restored**: Restored proper vertical flex layout and full-width bottom pinning for the capsule composer input bar across all devices.

---

## [2.8.17] - 2026-10-29

### Fixed
- **Topbar Chat Drawer Instant Slideover & Alpine Event Race Fix**:
  - **Slide-over Inline Style Override Removed**: Removed hardcoded `style="display: none;"` on the drawer root container in `floating-chat-widget.blade.php` so Alpine's `x-show` and `x-cloak` handle transitions smoothly without being locked hidden.
  - **Event Race Condition Eliminated**: Streamlined topbar chat launcher event dispatching to eliminate race condition where dual-dispatching Livewire and native DOM events caused back-to-back open and `toggleWidget` calls that immediately re-closed the modal.
  - **Modal State Synchronization**: Updated `toggleWidget`, `openWidget`, and `closeWidget` in `FloatingChatWidget` to reliably sync state with Alpine and mark pending messages delivered without race condition regressions.

---

## [2.8.16] - 2026-10-29

### Fixed
- **Topbar Chat Drawer Toggle Binding, Livewire Single-Root Fix & Gesture Aria-Hidden Removal**:
  - **Topbar Chat Launcher Binding**: Added Livewire `#[On('toggle-floating-chat')]`, `#[On('open-floating-chat')]`, and `#[On('close-floating-chat')]` attributes to `FloatingChatWidget`, and enhanced `chat-topbar-button.blade.php` to dual-dispatch events to both native DOM and the Livewire event bus.
  - **Livewire 3 Single Root Element Enforced**: Moved top `<script>` definitions inside the single root `<div>` element in `floating-chat-widget.blade.php`, fixing multi-root DOM diffing issues that broke Livewire `$wire` binding.
  - **Blocked aria-hidden Console Warning Removed**: Removed `aria-hidden="true"` from `#mobile-sidebar-gesture-root` which was conflicting with the focusable `#mobile-edge-handle` button and causing browser console accessibility warnings.

---

## [2.8.15] - 2026-10-29

### Fixed & Enhanced
- **Instant Bottom Chat Loading, Sticky Date Headers, Interactive Waveform Voice Player & Changelog Guard**:
  - **Instant Bottom Chat Loading**: Removed `scroll-smooth` class from the floating chat feed container and tuned `scrollToBottom(false)` in Alpine so conversations load instantly pinned at the bottom without animating from top to bottom.
  - **Sticky Date Headers**: Grouped messages by date into `.date-group` containers with sticky `top-0` date pills, ensuring date indicators stick to the top during scrolling until pushed by another date range.
  - **Interactive Waveform Voice Note Player**: Restored the voice player UI with direct SVG play/pause controls, deterministic seed-based waveform bar visualization, `AudioContext` PCM decoding, interactive click-to-seek, and 1x/1.5x/2x playback speed cycling.
  - **Changelog TypeError Fix**: Resolved `TypeError: htmlspecialchars(): Argument #1 ($string) must be of type string, array given` in `resources/views/filament/pages/changelog.blade.php` by properly rendering release descriptions and formatting array highlights safely.

---

## [2.8.14] - 2026-10-29

### Fixed & Enhanced
- **App-Wide Page Load Acceleration, Socket Timeout Elimination & Desktop Context Menu Fix**:
  - **Eliminated 1.6s Blocking Socket Timeout**: Fixed `WebsocketStatusIndicator` which probed port 8080 with dual 0.8s blocking connection timeouts on every single HTTP request across the application, adding a 30s cache layer and reducing the loopback probe to 0.1s.
  - **Lazy-Loaded Chat Drawer**: Wrapped the 3,400-line chat drawer in an `@if ($isOpen)` guard and added open-state checks to `getConversations()` and `getMessagesProperty()`, ensuring closed chat consumes 0 database queries and 0 DOM nodes on all app pages.
  - **Desktop Secondary-Click Context Menu Fix**: Fixed context menu coordinates being calculated in viewport space while inside a CSS transformed container (`translate-x-0`), which previously displaced the menu 1500px offscreen to the right on desktop displays. Coordinates are now accurately anchored relative to the drawer panel with boundary clamping.
  - **Clean Context Menu Directives**: Removed inline `@js`-generated double quotes from HTML event attributes to eliminate JavaScript syntax parsing errors on text messages.

---

## [2.8.13] - 2026-10-29

### Added & Enhanced
- **Chat Performance Acceleration, Message Pagination & Context Menu Actions**:
  - **Eliminated N+1 Unread Count Queries**: Replaced the loop querying every single participant conversation with a single indexed SQL join in `User::unreadMessagesCount()`, and batch pre-calculated unread counts for all conversations in one grouped query in `FloatingChatWidget`.
  - **Message Limit & Dynamic Pagination**: Limited initial message feed load to the latest 50 messages, slashing Livewire response payload size and DOM complexity by up to 90%, with an inline "Load earlier messages" trigger.
  - **Secondary-Click & 2-Second Mobile Long-Press Context Menu**: Removed the layout-shifting, 16-button hover pill from every message bubble in favor of a sleek floating context menu opened via right-click on desktop or holding for 2 seconds on mobile (with tactile haptic feedback).
  - **Delivery and Mention Caching**: In-memory memoization for mentioned user IDs and delivery statuses in `Message` model, preventing thousands of repetitive regex executions and relationship lookups.
  - **Filtered Self-Events in Echo**: Prevented sender Livewire full re-renders on self reaction or deletion socket events.

---

## [2.8.12] - 2026-10-28

### Added & Enhanced
- **Compact Chat Bubbles & Morphing Dynamic Composer**:
  - **Compact Message Bubbles**: Eliminated `whitespace-pre-wrap` template gaps and replaced `float-right` with inline flex wrapping, reducing short message bubble height from 102px down to a crisp 33px.
  - **Reduced Bubble Padding**: Tuned bubble padding to compact `px-2.5 py-1.5` for a space-efficient chat experience.
  - **Dynamic Morphing Action Button**: The action button dynamically displays a microphone icon when the textarea is empty, and automatically morphs into a glowing send button as soon as text is typed or an attachment is selected.
  - **Streamlined Bottom Composer**: Removed the redundant Enter-toggle button and duplicate mic button from the composer row, giving full focus and room to the input textarea with attachment and mention controls.

---

## [2.8.11] - 2026-10-28

### Added & Enhanced
- **Chat UI Modernization, Jitter-Free Alignment & Real-Time Performance**:
  - **Natural Message Alignments**: Restructured chat feed layout with balanced widths (`max-w-[84%] sm:max-w-[76%]`), distinct bubble tail corners (`rounded-br-xs` for outgoing, `rounded-bl-xs` for incoming), inline floating timestamps, and clean separation between sender and receiver bubbles.
  - **Zero Jitter Floating Actions Capsule**: Moved quick-reaction emojis and message action buttons (reply, forward, pin, delete) into an anchored floating capsule above the message bubble on hover, completely preventing layout shifts.
  - **Modern Date Dividers & De-congested State**: Added elegant date separator chips ('Today', 'Yesterday', formatted dates) and styled deleted messages as subtle dashed border pills.
  - **Anti-Flicker & Realtime Responsiveness**: Deduplicated Echo channel listeners, debounced status and reaction updates, and implemented instantaneous 0ms client-side textarea reset on send.
  - **Sleek Pill Composer**: Modernized the bottom input form into a unified rounded-2xl island with glowing gradient send button, smooth auto-resizing, and quick attachment/mic controls.

---

## [2.8.10] - 2026-10-28

### Added & Enhanced
- **Click-Outside Sidebar Dismissal & Enhanced Gesture Responsiveness**:
  - **Global Click-Outside Dismissal**: Added a capture-phase global click listener that immediately closes the mobile sidebar when clicking anywhere on the screen outside the sidebar (including topbar, cards, and backdrop overlay).
  - **Refined Edge Gesture Zone**: Tuned the edge swipe margin to a natural 45-60px mobile touch zone with a 10px initiation trigger and directional dominance filtering, restoring effortless swipe-to-open mechanics.
  - **Bi-directional Finger Dragging**: Maintained 1:1 finger tracking when swiping right to open or swiping left to close with velocity-assisted snap animations.
  - **Edge Pull Handle Auto-Hide**: Configured CSS to automatically hide the orange edge pull tab (`#mobile-edge-handle`) while the sidebar is open to keep navigation clean.

---

## [2.8.9] - 2026-10-28

### Fixed & Enhanced
- **Fix Mobile Screen Touch Blocking by Sidebar Backdrop Overlay**:
  - **Strict Backdrop Isolation**: Added CSS rules guaranteeing `.fi-sidebar-close-overlay` is strictly hidden (`display: none !important; pointer-events: none !important; opacity: 0 !important; visibility: hidden !important`) whenever the sidebar is not open or actively dragging.
  - **Alpine Store Synchronization**: Added real-time reactive Alpine effect watcher that synchronizes overlay visibility with `$store.sidebar.isOpen` across all page navigations, viewport resizes, and component life-cycles.
  - **Swipe Activation Precision**: Restricted open gesture triggering strictly to within 25px of the viewport edge (or the edge pull handle `#mobile-edge-handle`) and raised the horizontal threshold to 14px with dominant directional checks, preventing taps anywhere on the screen from triggering drags.
  - **Restored Complete Mobile Interactivity**: Users can now tap cards, links, tables, and buttons freely across the entire mobile screen without triggering backdrops.

---

## [2.8.8] - 2026-10-28

### Added & Enhanced
- **Human-Readable Entity Resolution for Action Log Foreign Key Values**:
  - **Entity Name Resolution**: Built `App\Services\ActionLogValueResolver` to resolve foreign key IDs (such as `designation_id`, `department_id`, `employee_id`, `user_id`, `candidate_id`, `letter_template_id`) to their actual human-readable names (e.g. "Senior Barista", "Food & Beverage", "Sunil Thakur") with per-request in-memory lookup caching.
  - **Action Log Diffs Presentation**: Updated `action-log-changes-table.blade.php` to display resolved entity names in clear font with the numeric `#ID` attached as a subtle subtext label, providing instant clarity on exactly what was changed.
  - **Clean Field Labels**: Cleaned column names by removing trailing `_id` (e.g. displaying "Designation" instead of "Designation Id") while keeping the raw database field identifier in mono subtext.
  - **Descriptive Action Summaries**: Updated `HasActionLogs` updating event to format human-readable summaries (e.g. "Updated: Designation (GRA → Driver)") rather than raw attribute keys.

---

## [2.8.7] - 2026-10-28

### Added & Enhanced
- **Mobile Sidebar Swipe Gestures & Tactile Edge Pull Tab Overhaul**:
  - **Tactile Edge Pull Tab**: Added an orange floating pull tab (`#mobile-edge-handle`) on the left screen edge on mobile viewports. Users can tap it to open the sidebar immediately or drag it to slide the sidebar open.
  - **Effortless Swipe Triggering**: Expanded the left edge activation zone from 45px to 80px (or 25% of viewport width) and reduced the swipe initiation threshold from 12px to 5px with forgiving vertical motion tolerance.
  - **Removed Restrictive Element Filters**: Swiping over tables, cards, and links now initiates smoothly without being aborted (only active form inputs like textareas and dropdowns are excluded).
  - **Real-Time Finger Tracking**: Fixed CSS `!important` stylesheet conflicts during dragging by utilizing `.style.setProperty('translate', ..., 'important')` and adding `.fi-sidebar-dragging` to disable transitions while moving, providing 1:1 synchronous finger response.
  - **Unified Pointer Events**: Migrated gesture detection to the W3C Pointer Events API (`pointerdown`, `pointermove`, `pointerup`) with touch fallback for universal support across touchscreens, trackpads, and devtools.

---

## [2.8.6] - 2026-10-28

### Fixed & Enhanced
- **Action Log Attribute Modifications (Old & New Values) Display**:
  - **Fixed Attribute Modifications Infolist View**: Resolved an issue in `ActionLogInfolist` where Filament's `TextEntry` treated associative diff arrays as item lists, passing each element (`['old' => ..., 'new' => ...]`) into the formatter and causing field names to show as "Old" / "New" with `null` values. Replaced with `ViewEntry` using a clean `action-log-changes-table` Blade component that renders proper field names, before/after comparisons, boolean badges (`true`/`false`), and formatted values.
  - **In-Form Record View Field Diffs**: Integrated the changes diff table into `ActionLogSection`'s repeater schema across all admin panel resources (Employees, Candidates, Promotions, Transfers, Leavers, Suspensions, etc.), allowing users to view exact before/after field values directly within each record's edit or view form.
  - **Normalized Value Tracking**: Enhanced `HasActionLogs` model trait to cleanly normalize `DateTimeInterface` instances (`Y-m-d H:i:s`), strict boolean equality comparisons, and JSON scalars before computing diffs.

---

## [2.8.5] - 2026-10-28

### Fixed & Stability
- **Navigation Crash Guard for Remote Filament Component Caches**:
  - Restored a lightweight `App\Filament\Pages\Chat` stub with `shouldRegisterNavigation(): bool => false` and a redirect to `/kamkaj`.
  - Resolves fatal `Class "App\Filament\Pages\Chat" not found` errors triggered on remote environments (such as staging/production) where `php artisan filament:cache-components` had cached page classes from before the page was removed.
  - Excluded `Chat::class` in `config/filament-shield.php` to prevent redundant role permission generation.

---

## [2.8.4] - 2026-10-28

### Added & Fixed
- **Sidebar Closing Slide Animation, Modal Slide & Click-Outside, and Chat Close Button**:
  - **Sidebar Close Slide Animation**: Configured dual `translate` and `transform` CSS transitions on `.fi-sidebar` using `cubic-bezier(0.16, 1, 0.3, 1)` matching Tailwind CSS v4's property output, ensuring the sidebar slides out to the left smoothly when closed rather than snapping shut abruptly.
  - **Modal Slide-In & Slide-Out Animations**: Implemented cubic-bezier slide transitions across all modal dialogs. Standard dialogs slide up into the viewport on open and down on close, while slide-over drawers smoothly translate from and to the screen edge.
  - **Modal Click-Outside Close**: Restored pointer events on `.fi-modal-window-ctn` (`pointer-events: auto !important`) and installed a delegated backdrop click-outside handler (`resources/views/filament/modal-click-outside.blade.php`), ensuring clicks anywhere outside the dialog window immediately and smoothly close the modal.
  - **Chat Drawer Close Button Fix**: Added an explicit `closeWidget(): void` method in `FloatingChatWidget.php` and bound it directly to the drawer close button, backdrop, and Escape listener, fixing the Livewire `@entangle` vs `wire:click="toggleWidget"` state inversion race condition.

---

## [2.8.3] - 2026-10-28

### Removed & Cleaned
- **Retired Dedicated Chat Page in Favor of Global Chat Drawer**:
  - **Removed Full-Page Chat Resource**: Deleted `app/Filament/Pages/Chat.php` and its associated view `resources/views/filament/pages/chat.blade.php`.
  - **Sidebar Menu Declutter**: Removed the redundant "Chat" navigation link from the main sidebar navigation under Dashboard.
  - **Route & Notification Cleanup**: Retired `/kamkaj/chat` route and updated database and web push notification handlers to link cleanly to `/kamkaj` where the global topbar chat drawer operates.
  - **Widget Link Streamlining**: Removed full-view popup transition buttons from the quick chat drawer header and conversation list footer.
  - **Permission Test Alignment**: Updated `tests/Unit/ShieldEnhancedPermissionsTest.php` to match active Filament pages.

---

## [2.8.2] - 2026-10-28

### Added & Enhanced
- **Sidebar Slide Animations & Mobile Screen Gestures**:
  - **Smooth Cubic-Bezier Slide Transitions**: Enhanced `.fi-sidebar` with hardware-accelerated transform, width, and box-shadow cubic-bezier animations (`cubic-bezier(0.16, 1, 0.3, 1)`) across desktop collapsible modes and mobile viewports.
  - **Mobile Touch Screen Gestures**: Added edge swipe detection (`resources/views/filament/mobile-sidebar-gestures.blade.php`) where swiping from the left screen edge (`<= 45px`) smoothly slides the sidebar open with real-time finger translation and a subtle tactile edge indicator.
  - **Swipe Left to Close**: Enabled intuitive right-to-left swipe gestures while the sidebar drawer is open to slide it closed, guarded by a vertical scroll lock to prevent interfering with normal page scrolling.
  - **Topbar Chat Drawer Overhaul**: Replaced the persistent floating bottom-right chat bubble with a top navigation icon button (`filament.chat-topbar-button`) with live unread badge, opening a full-height right-anchored slide-over drawer that never obstructs page controls.
  - **Chat Action Icons Redesign**: Replaced distorted and inconsistent custom SVG paths for Reply, Forward, and Forwarded indicators with clean, modern Heroicons across both the floating drawer widget and the main chat page.

---

## [2.8.1] - 2026-10-28

### Fixed & Enhanced
- **Employee SSID/SSF Directory Dark Theme & Dropdown UI Overhaul**:
  - **High-Contrast Input Contrast**: Resolved color mismatch in dark mode where typed query text in the search bar blended invisibly into the dark container background.
  - **Padding Collision Fix**: Fixed search input icon padding overlap to prevent the magnifying glass from encroaching on placeholders and query text.
  - **Modern Custom Dropdown Chevrons**: Replaced clunky native OS select dropdowns with custom chevron-down indicators, sleek borders, and styled option popups.
  - **Modal Dark Theme Integration**: Enhanced export modal inputs, filters, and scrollable employee selector.
  - **Interactive Copy Notifications**: Implemented floating copy toast alert with green check badge when copying employee SSIDs.

---

## [2.8.0] - 2026-10-28

### Added
- **Universal Action Logging System**:
  - **`HasActionLogs` Trait**: Polymorphic model trait that automatically logs record creations, deletions, status transitions, and individual attribute modifications (with before/after diffs in JSON).
  - **In-Form Action Log History**: Embedded `ActionLogSection` component at the bottom of edit/view forms across all application resources (Biometric Allotments, Candidates, Employees, Leavers, Promotions, Transfers, Suspensions, Salary Increments, Tips Reports, Nametag Distributions, Nametag Fines, Settings, etc.).
  - **Dedicated Action Logs Resource (`ActionLogResource`)**: Central audit trail resource under *System Settings* featuring searchable and filterable log history by resource type, action, user, and date range, with a detailed slideover inspector displaying full attribute diffs.
  - **Unified `action_logs` Migration**: Created polymorphic `action_logs` table with composite indexing and backfilled existing history from legacy ID card request and unofficial nametag logs.

---

## [2.7.1] - 2026-10-27

### Fixed
- **Resolved QueryException in Finance Overview Widget**: Removed query on non-existent `amount` column in `adjustments` table (`select sum(amount)`), replacing it with approved adjustments count (`adjustments_approved`) and total adjustments count to align with database schema.

---

## [2.7.0] - 2026-10-27

### Added
- **Category Resource Operations Suite (3 New Widgets)**: Created dedicated dashboard widgets covering Finance, IT & Systems, and Purchase & Store navigation groups:
  - **Finance Operations Widget (`FinanceOverviewWidget`)**: Real-time hub tracking pending adjustments (count & total amount in NPR), active salary/tips holds, monthly leavers, terminations, and pending HRMS sync with direct resource navigation.
  - **IT & Systems Hub Widget (`ItOverviewWidget`)**: Dedicated operational view monitoring ID card requests across lifecycles (pending design, designed, in print queue, completed), biometric allotments/enrollments, print batches, and user mapping.
  - **Purchase & Store Hub Widget (`PurchaseStoreOverviewWidget`)**: Inventory and supply queue tracking monthly nametag distribution, pending unofficial nametag requests, total nametag fines amount/count, and unacknowledged fines.
- **Filament Shield Widget Permissions**: Registered Shield permissions (`View:FinanceOverviewWidget`, `View:ItOverviewWidget`, `View:PurchaseStoreOverviewWidget`) with `HasWidgetShield` integration for role-based category visibility.

---

## [2.6.0] - 2026-10-27

### Added
- **Dashboard Operations Suite (4 New Widgets)**: Created 4 high-fidelity widgets matching Waldo's "Zen Soft Tech" dark aesthetic (`rounded-3xl`, ambient blur glows, custom metric pills, and quick action links):
  - **Workforce Overview Widget (`WorkforceOverviewWidget`)**: Real-time staff statistics tracking Active, Suspended, Resigning This Month, and Tips on Hold counts, along with male/female diversity distribution bars.
  - **Pending Operations Widget (`PendingOperationsWidget`)**: Operational queue hub tracking pending financial adjustments, ongoing employee suspensions, and pending salary increment requests with action status pills.
  - **Offboarding & Leavers Tracker Widget (`LeaversTrackerWidget`)**: Dedicated exit management overview highlighting monthly leaver counts, salary/tips holds, and a recent leaver activity timeline.
  - **Promotions & Growth Widget (`PromotionTransferActivityWidget`)**: Staff advancement tracker monitoring monthly promotions, acknowledgement completion rates, HRMS sync statuses, and recent promotion milestones.
- **Filament Shield Widget Permissions**: Registered Shield permissions (`View:WorkforceOverviewWidget`, `View:PendingOperationsWidget`, `View:LeaversTrackerWidget`, `View:PromotionTransferActivityWidget`) with `HasWidgetShield` integration for role-based widget access control.

---

## [2.5.13] - 2026-10-27

### Fixed
- **Global Elimination of Nested Widget Corner Outlines**: Uncoupled `.fi-wi-widget` from the elevated card border rules in `theme.css`. Because all custom dashboard widgets (`BirthdayListWidget`, `DateConverterWidget`, `DepartmentEmployeeStatsWidget`) render their own `rounded-3xl` cards, the outer `.fi-wi-widget` wrapper has been made strictly transparent with zero borders and zero shadows globally, eliminating the secondary outline previously peeking around the corners of every widget on the dashboard.

---

## [2.5.12] - 2026-10-27

### Fixed
- **Eliminated Double Widget Box**: Added `.fi-wi-clean` and `[data-widget-card]` zero-border/transparent styling in `theme.css`. This prevents the outer `.fi-wi-widget` grid wrapper from rendering a second empty card box beneath `DateConverterWidget`.
- **Harmonious Height Alignment**: Configured full-height flex column stretching so the Date Converter card aligns top and bottom borders cleanly with sibling widgets.

### Improved
- **Custom Interactive Calendar Popover**: Replaced native browser `<input type="date">` with an Alpine.js custom calendar popover featuring Sunday-first day alignment, month/year navigation dropdowns, active date glowing pills, and "Jump to Today" shortcut.
- **Right-Aligned Date Trigger Icon**: Repositioned the calendar icon to the trailing end of the input inside a dedicated accent pill with active hover glow.
- **Rich Date Typography**: Replaced raw numeric date formatting with bold localized day and date text (e.g. `Tuesday, October 27, 2026`) accompanied by an ISO helper preview.

---

## [2.5.11] - 2026-10-27

### Improved
- **Date Converter Widget Overhaul**: Redesigned the Date Converter dashboard widget (`DateConverterWidget`) with Waldo's premium "Zen Soft Tech" dark/light design system:
  - **Sleek Segmented Switcher**: Replaced the harsh red-orange pill buttons with modern segmented tab controls featuring active pulse dot indicators.
  - **Quick Action Controls**: Added an instant "Today" reset button with sparkle icon and a bidirectional "Swap" button (`⇄`) to seamlessly toggle direction while carrying over converted dates.
  - **Native Dark Theme Picker**: Fixed Chromium Windows styling with `[color-scheme:light] dark:[color-scheme:dark]` and calendar icon adornment.
  - **Bilingual Nepali Month Selector**: Added full Nepali script month titles (e.g., `01 - Baishakh (बैशाख)`) and custom chevrons.
  - **Ambient Glowing Result Card**: Upgraded output into an ambient glowing card displaying large bold localized typography, an interactive copy button with green checkmark confirmation, monospaced numeric date badge, and bilingual weekday badge.

---

## [2.5.10] - 2026-10-27

### Added
- **Bulk Role Assignment for Users**: Added an `Assign Roles` bulk action to the Users table (`UsersTable`), enabling administrators to assign multiple roles to any selected group of users at once.
- **Append vs Replace Role Amendment**: Built an assignment mode selector in the bulk action modal:
  - **Append**: Keeps the users' current roles and merges the newly selected roles.
  - **Replace**: Overwrites and syncs only the newly selected roles.
- **Security & Shield Integration**: Registered `AssignRoles` custom permission in `UserResource::getShieldResourcePermissions()` and restricted assigning the `super_admin` role to super administrators only.

---

## [2.5.9] - 2026-10-27

### Fixed
- **Removed Global Action `modal(true)` Override**: Removed the forced `modal(true)` call from `CreateAction`, `EditAction`, and `ViewAction` in `AppServiceProvider`. Now, resources with full dedicated create/edit page routes (such as Roles, Employees, and Candidates) correctly navigate to their dedicated page URLs instead of forcing a raw modal that bypassed page lifecycle hooks and triggered `Array to string conversion` query errors.
- **Explicit Role Page URL Routing**: Bound `CreateAction` on `ListRoles` and `EditAction` on `RoleResource` explicitly to `RoleResource::getUrl('create')` and `RoleResource::getUrl('edit', ...)` respectively.
- **Guard Name Safety Fallback**: Ensured `afterCreate()` and `afterSave()` in `CreateRole` and `EditRole` safely fall back to `Utils::getFilamentAuthGuard()` if `guard_name` is missing from submitted form data.

---

## [2.5.8] - 2026-10-27

### Changed
- **Removed Single-Thread Rayon Limitation**: Removed `RAYON_NUM_THREADS=1` from `package.json` build script. The Tailwind v4 Rust engine now utilizes all available CPU cores via multi-threading, cutting Vite build times from ~32s down to ~5.8s and restoring native cross-platform build execution on Windows Command Prompt and PowerShell.
- **Vite Build Report Optimization**: Set `reportCompressedSize: false` in `vite.config.js` to skip calculating gzip metrics for 30+ bundled font and CSS assets during production builds.
- **Cleaned Tailwind Source Paths**: Removed redundant `@source '../../storage/framework/views/*.php'` directive in `resources/css/app.css` to prevent duplicate scanning of cached compiled blade views.

---

## [2.5.7] - 2026-10-27

### Changed
- **Raised Request Memory Limit**: Configured runtime PHP memory limit to 512M across application bootstrap (`public/index.php`, `AppServiceProvider`) and role resource pages (`CreateRole`, `EditRole`) to resolve 500 internal server errors caused by memory exhaustion when Livewire snapshots the 400+ permission schema.
- **Sanitized Role Permissions Filtering**: Filtered raw flattened role permissions to ensure only valid non-empty string permission names are passed to `firstOrCreate` and `syncPermissions`.

---

## [2.5.6] - 2026-10-27

### Added
- **Designation Default Tips Import**: Added a dedicated `Import Tips` action to the Designations table toolbar allowing bulk import of default tips amounts from CSV or Excel (`.xlsx`) files with overwrite control.
- **Pre-filled Sample Template Downloads**: Built sample file generation (in both `.csv` and `.xlsx` formats) that automatically pre-populates all existing designations, associated departments, and their current default tips amounts.

### Changed
- **Multi-Format Header & Value Parsing**: Added resilient column detection for designation ID, title, department, and tips columns with currency stripping and support for headerless spreadsheets.

---

## [2.5.5] - 2026-10-27

### Added
- **Designation Default Tips Amount**: Added a `default_tips_amount` field to designations (`designations` table, model, form schema, table columns, and export service) to store the baseline expected tips for each designation.
- **Automatic Tips Default on Model Save**: Added model saving hook in `Employee` to auto-populate `tips_amount` from the designation's `default_tips_amount` plus adjustment whenever creating or saving an employee without explicit tips.

### Changed
- **Reactive Expected Tips Rendering**: Configured `designation_id` and `tips_adj` in `EmployeeForm` to dynamically calculate and render the expected tips amount (`default_tips_amount + tips_adj`) during employee creation and editing.
- **Local DB Tips Persistence**: Dehydrated `tips_amount` so the expected tips amount is properly stored in the local database while remaining decoupled from Google Sheets push synchronization.

---

## [2.5.4] - 2026-10-27

### Added
- **Department Overview Print Scope Modal**: Added an interactive modal popup to the Print Report button on the Department Overview widget, providing options to print either all departments or choose specific ones.
- **Searchable Multi-Department Dropdown**: Built a custom multi-select department dropdown with live search, individual checkbox toggles, Select All / Clear quick actions, and selection counter badges.

### Changed
- **Multi-Department Filtering Route**: Enhanced `ReportController@departments` to parse and filter by `department_ids` (as array or comma-delimited string) for targeted printable reports.

---

## [2.5.3] - 2026-10-27

### Changed
- **Global Action Slide-Over Modals**: Configured base `Action` and `ViewAction` (alongside `CreateAction` and `EditAction`) with `slideOver()` globally in `AppServiceProvider` so that every modal action opens as a slide-over drawer across all screens.
- **Edge-Anchored Slide-Over CSS**: Upgraded slide-over modal styling in `theme.css` with a fixed flex container, full `100dvh` viewport height, sticky headers and footers, and smooth horizontal slide animations.
- **Mobile Full-Width Drawer Support**: Ensured that on mobile viewports (< 640px), all modals display as full-width (100vw) full-height edge-to-edge sliding drawers, completely replacing centered popup dialogs.

---

## [2.5.2] - 2026-10-27

### Changed
- **Global Sunday-First Calendar Default**: Configured `DatePicker` and `DateTimePicker` components globally in `AppServiceProvider` via `configureUsing` so that all datepicker fields start the week on Sunday (`firstDayOfWeek(7)`).
- **Streamlined Resource Form Schemas**: Removed manual `firstDayOfWeek(0)` calls from Candidate, Employee, and Biometric Allotment schemas to inherit the global Sunday-first configuration cleanly.
- **Flatpickr Global Default**: Ensured Flatpickr calendar instances in the document studio layout explicitly default `firstDayOfWeek` to 0 (Sunday).

---

## [2.5.1] - 2026-10-26

### Fixed
- **Mobile Selection Checkbox**: Removed the artificial `"Select Record"` text label and desktop width constraints from `.fi-ta-selection-cell` in mobile card view, giving bulk checkboxes dedicated, unsqueezed dimensions (`1.125rem` / `flex-shrink: 0`).
- **Mobile Record Card Action Triggering**: Configured global dynamic record actions resolving to `view_checklist`, `view`, or `edit`, and added a mobile tap delegator so tapping stacked record cards smoothly activates their primary view/edit action or navigation target.
- **Card Label Tap Passthrough**: Set `.fi-ta-cell-label` to `pointer-events: none` on mobile so touching column labels forwards clicks cleanly to the record card.

---

## [2.5.0] - 2026-10-26

### Added
- **Global 7XL Slide-Over Modals**: Configured `CreateAction` and `EditAction` globally in `AppServiceProvider` with `modal(true)`, `slideOver()`, and `modalWidth(Width::SevenExtraLarge)` so that creating and editing records across all resources opens a wide slide-over modal drawer instead of navigating to separate pages.

### Changed
- **Checklist Row Click Routing**: Clicking rows on `MonthlyManualAttendancesTable` and `MonthlyManualRostersTable` now opens the interactive checklist view directly via `recordUrl` and `recordAction` instead of opening the edit form.

---

## [2.4.1] - 2026-10-26

### Fixed
- **Manual Attendance Checkbox Column Alignment**: Added `alignCenter()` to `is_attendance_updated` on `ViewMonthlyManualAttendance` and to `is_roster_updated` on `ViewMonthlyManualRoster`.
- **Table Cell & Checkbox Flex Centering**: Added `.fi-ta-cell.fi-align-center` and `.fi-ta-checkbox.fi-align-center` styling to `theme.css` to properly align checkbox containers and row checkboxes across both light and dark modes.

---

## [2.4.0] - 2026-10-25

### Added
- **Unofficial NameTag Requests Resource**: Added new standalone resource under `Purchase & Store` to record and track nametag requests for existing employees or non-employee personnel.
- **Autofill & Custom Source Handling**: Features toggle to search and autofill details from the employee database or enter external personnel manually.
- **Custom Name on Tag**: Added explicit field to capture exact name/text to be printed on the nametag.
- **List View Status Editing**: Enabled interactive `SelectColumn` for real-time status transitions directly from the table (`Pending`, `In Progress`, `Ready`, `Distributed`, `Cancelled`).
- **Automated Action Logging**: Preserves full audit history of status transitions with user, timestamp, and action description.

### Fixed
- **RoleResource Navigation Fatal Error**: Fixed `Call to undefined method BezhanSalleh\FilamentShield\Support\Utils::isResourceNavigationRegistered()` by delegating navigation calls to `FilamentShieldPlugin::get()`.

---

## [2.3.0] - 2026-10-25

### Added
- **Shield Enhanced Integration**: Installed and configured `agroezinger/filament-shield-enhanced` to intuitively cluster role permissions into sub-tabs by panel navigation groups (`HR & Admin`, `Roster Management`, `IT`, `Finance`, `Tips`, `Purchase & Store`, `Filament Shield`, `System Settings`).
- **Fine-Grained Resource Permissions**: Refactored hardcoded role checks into granular Shield permissions on Resources:
  - `EmployeeResource`: `Onboard:Employee`, `Suspend:Employee`, `Terminate:Employee`, `ToggleManager:Employee`.
  - `EmployeePromotionResource`: `SyncHrms:EmployeePromotion`, `ImportPromotions:EmployeePromotion`.
  - `EmployeeTransferResource`: `SyncHrms:EmployeeTransfer`, `ImportTransfers:EmployeeTransfer`.
  - `SalaryIncrementRequestResource`: `HrAcknowledge:SalaryIncrementRequest`, `FinanceAcknowledge:SalaryIncrementRequest`.
  - `NametagFineResource`: `HrAcknowledge:NametagFine`, `FinanceAcknowledge:NametagFine`.
  - `TipsReportResource`: `ValidateReport:TipsReport`, `UnlockReport:TipsReport`.
  - `UserResource`: `ToggleActive:User`, `ConfigureOtpEmail:User`, `Impersonate:User`.
  - `IdCardRequestResource`: `SendDiscordNotification:IdCardRequest`.
- **Fine-Grained Function Pages Permissions**: Added `HasPageShield` and multi-action permission declarations for pages:
  - `SsfUploadGenerator`: `Page:View:SsfUploadGenerator`, `Page:Download:SsfUploadGenerator`, `Page:Generate:SsfUploadGenerator`.
  - `Chat`: `Page:View:Chat`, `Page:CreateGroupChat:Chat`.
  - `Changelog`: `Page:View:Changelog` (categorized under System Settings).
- **Custom Application Capabilities**: Configured custom permission tokens for external tools including `access_letters_and_templates`, `access_employee_ssf_ids`, `access_salary_calculator`, and `export_department_reports`.

---

## [2.2.0] - 2026-10-25

### Added
- **Manual Attendance Staff Resource**: Added standalone resource under Roster Management allowing administrators to designate and manage staff members whose monthly attendance is maintained manually in HRMS. Includes employee preview details (department, designation) and active/inactive status switches.
- **Monthly Manual Attendance Checklist Resource**: Added month-based checklist resource under Roster Management that automatically populates all designated active manual attendance staff upon monthly record generation.
- **Live Attendance KPI & Department Filters**: Built dedicated view page with real-time statistics (Total Staff, Updated in HRMS, Pending Entry, Progress %), department filter pills, status switches (All, Pending, Updated), and single-click checkbox status toggling.
- **Batch & Synchronization Actions**: Added header actions to sync newly designated staff, add individual employees to existing periods, and bulk mark attendances as done or pending.

---

## [2.1.2] - 2026-10-23

### Added
- **Mark as Left Action**: Added section header action to the Biometric Allotment form allowing mapped users to transition status to "Left Job" with optional remarks and automatic `set_by` tracking.
- **Mark as Not Required Action**: Added section header action allowing mapped users to transition status to "Bio Not Required" with optional remarks and automatic `set_by` tracking.

### Changed
- **Mobile Header Action Optimization**: Applied `labeledFrom('md')` and compact `size('sm')` with tooltips across all Biometric Allotment section header actions (`Mark as Done`, `Mark as Left`, `Mark as Not Required`, `Call`), ensuring buttons gracefully collapse into sleek icon buttons on mobile viewports to prevent wrapping or clustering.

---

## [2.1.1] - 2026-10-22

### Fixed
- **Reverb WebSocket Hostname Config**: Restored missing `hostname` configuration key in `config/reverb.php`, resolving `ErrorException: Undefined array key "hostname"` when starting the Reverb WebSocket daemon.
- **cPanel Watchdog Resilience**: Added CloudLinux alt-php (`/opt/alt/php84/usr/bin/php`, `/opt/alt/php83/usr/bin/php`) and system PHP (`/usr/local/bin/php`) candidate paths to `scripts/run_reverb.sh`.
- **Health Check Robustness**: Added `stream_socket_client` fallback and increased probe timeout in `WebsocketStatusIndicator` for servers with restrictive socket configs.

---

## [2.1.0] - 2026-10-16

### Added
- **Excel & CSV Import for Promotions**: Added toolbar action to upload and import promotions from Excel (.xlsx) and CSV files matching the HRMS change-type format, enabling seamless transfer of entries between production and local environments.
- **Excel & CSV Import for Transfers**: Added toolbar action to upload and import employee transfers from Excel (.xlsx) and CSV files matching the HRMS change-type format.
- **Silent Database Ingestion**: Guaranteed zero Google Sheets updates or background queue jobs during import via Eloquent `withoutEvents()` and `saveQuietly()`, fulfilling data isolation requirements.
- **Intelligent Division & Job Title Mapping**: Auto-normalization of HRMS slug variants and cross-department designation resolution.
- **Update Existing Toggle**: Optional switch to quietly update existing records matching employee code and effective date.

---

## [2.0.6] - 2026-10-16

### Changed
- **Rich Structured Record Card Layout**: Redesigned the interior of each employee promotion card to eliminate barren gaps and empty vertical whitespace.
- **Monogram Avatar Badges**: Added styled circular monogram initial avatars to employee cards for an executive, personalized presentation.
- **Centered Career Elevation Deck**: Replaced thin bottom bars with a dedicated, centered 2-column career elevation container showing previous role, directional arrow badge, and promoted designation.
- **Metadata Status Footer**: Added a dedicated bottom line on each card with a calendar date badge and career advancement tag.

---

## [2.0.5] - 2026-10-16

### Changed
- **Modern Minimal Light-Glass Wish Card Redesign**: Complete architectural design overhaul of the promotion wish card using a minimal light glass concept. Built on a soft, calm slate-ivory canvas with clean translucent frosted glass panels and high-contrast typography.
- **Promotion Date Display**: Added the effective promotion date to every individual card within the multi-record grid.
- **Gap-Free Full-Height Grid**: Re-engineered CSS grid to proportionally stretch all rows to fill the 1080p canvas, completely resolving bottom spacing gaps.
- **Streamlined Minimal Header & Footer**: Removed awkward floating footer container, seamlessly weaving the Management congratulatory note into the header and adding a subtle, unobtrusive watermark line at the bottom.

---

## [2.0.4] - 2026-10-16

### Changed
- **Glassmorphic Wish Card Redesign**: Fully redesigned the 16:9 1080p promotion wish card from the ground up using authentic glassmorphism techniques. Features a calm obsidian-slate canvas with ambient mesh glows, translucent frosted glass cards, and zero harsh brightness or flashy elements.
- **Official Management Copy Integration**: Integrated the verbatim Management congratulatory text and closing dedication from the promotion print letterhead across both single spotlight and multi-grid cards.
- **Spotlight & Multi Card Refinement**: Formatted single-recipient view into an executive recognition card with career progression tiles and streamlined multi-record cards (max 25 names) with balanced 5-column glass layout.

---

## [2.0.3] - 2026-10-16

### Added
- **16:9 1080p Promotion Congratulation Wish Card**: Full high-resolution (1920x1080) celebratory wish card generator available via both row and bulk actions in Employee Promotions.
- **Dedicated Single Spotlight Design**: When a single promotion record is chosen, renders a personalized celebratory spotlight layout with prominent employee badge, role progression comparison, and welcoming personal wishes.
- **Multi-Card Pagination (Max 25)**: When multiple records are selected, cards are automatically chunked into at most 25 names per card (e.g. 30 records chunk into Card 1 with 25 and Card 2 with 5), with interactive card switcher tabs and batch export.
- **Client-Side High-Res Rasterization**: Instant 1:1 image download as crisp JPG or PNG using unscaled html2canvas rendering with interactive zoom preview controls (Fit, 50%, 100%).
- **Clean & Bright Aesthetic**: Pure white and warm ivory canvas styling with cheerful, welcoming copy and zero dark glares.

---

## [2.0.2] - 2026-10-16

### Added
- **Dependent Multi-Select Designation Filters**: Table filters for designations (in Employee Promotions, Employee Transfers, and Employees) now dynamically display only the designations related to the chosen department.
- **Multi-Select Capability**: Users can select multiple designations simultaneously to filter tables across career milestones and employee directories.
- **Conditional Visibility & Auto-Reset**: The designation filter is automatically hidden and disabled until a department is selected, and automatically resets if the selected department changes or is cleared.

---

## [2.0.1] - 2026-10-16

### Added
- **Promotion Date Range Filter**: Added a comprehensive date range filter (`From Date` and `To Date`) to the Employee Promotions table with active indicator tags for easy filtering and reset.

### Changed
- **Rank-Sorted Promotion Congratulations**: Printed congratulatory announcements now sort promoted employees strictly by their updated designation rank in ascending hierarchical order, with unranked designations positioned at the bottom.
- **Reference Number Removal**: Completely stripped internal reference number (`REF: WLD/HR/PROMO/...`) from the promotion congratulations print letterhead for a cleaner presentation.
- **Dynamic Compact Versioning**: Fixed collapsed desktop sidebar version pill to dynamically calculate and display major, minor, and micro versions rather than truncating to a static value.

### Fixed
- **Semantic Versioning Synchronization**: Added dynamic version resolution and semver parsing in `ChangelogService`, ensuring major, minor, and micro/patch version bumps propagate automatically across the application.

---

## [2.0.0] - 2026-10-16

### Added
- **Universal Responsive Mobile Card Transform**: Every standard table row across the entire portal automatically transforms on mobile devices into a high-contrast, touch-friendly card with neat label-value pairs and dedicated action bars, completely eliminating horizontal scrolling.
- **Enterprise Typography (Plus Jakarta Sans)**: Replaced default system typography with Plus Jakarta Sans across the entire portal for a clean, sharp, corporate aesthetic.
- **Brand Identity & Color System**: Shifted the portal theme to a high-contrast Vibrant Orange (`#f97316`) and Fiery Red (`#ef4444`) modern tech palette with crisp white surfaces and slate dark mode.
- **Native Mobile Application Experience**: Added native iOS/Android safe-area-inset padding, momentum touch scrolling, tap-highlight suppression, and mobile sheet sidebar with rounded corners.
- **Tactile Micro-Interactions**: Tactile button press scaling (`active:scale-[0.96]`), smooth card slide-in animations, modal entrance transitions, and topbar brand gradient accent.

### Changed
- Refactored sidebar active indicators with brand orange gradients and live status ping.
- Enhanced form inputs with rounded-xl containers, smooth focus halo transitions, and responsive touch padding.
- Upgraded PWA theme color to brand orange (`#ea580c`) and enabled `viewport-fit=cover`.

---

## [1.4.0] - 2026-10-16

### Added
- **In-App Changelog System**: Interactive release notes viewer page (`/kamkaj/changelog`) with version timeline, badge categorizations (`Added`, `Changed`, `Fixed`), and mobile-responsive layout.
- **Centralized Changelog Service**: `App\Services\ChangelogService` managing release history, semantic versioning, and feature tracking.
- **Dynamic Version Indicators**: Dynamic version badge in sidebar footer linking directly to the Changelog.
- **Standardized Repository Changelog**: `CHANGELOG.md` adhering to Keep a Changelog specifications.

---

## [1.3.0] - 2026-10-15

### Added
- **SSF Upload Generator**: Dedicated generator page (`SsfUploadGenerator`) for preparing Social Security Fund contribution spreadsheets.
- **Daily Attendance Reconciliation**: Reporting pipeline with Excel data exports.
- **Template Upload Persistence**: Persisted uploaded HRMS templates in `storage/app/templates` to maintain clean git states on deployments.

### Fixed
- Fixed FileUpload disk configuration and stripped undeclared XML prefixes from row exports.

---

## [1.2.0] - 2026-10-14

### Added
- **EOM/GOM 4K Wish Card Generator**: Complete redesign with 2:1 4K resolution matching presentation screens.
- **Champagne & Glassmorphism Styling**: Warm champagne pattern backgrounds and orange glassmorphism styling.
- **Live Unscale Capture**: Ensures pixel-identical export between preview and downloaded cards.

### Changed
- Simplified wish card typography and streamlined wording layout.

---

## [1.1.0] - 2026-10-10

### Added
- **Promotions & Transfers Management**: Employee Promotions and Transfers tracking with exact HRMS template replication.
- **Bulk HRMS Actions**: Bulk sync and unsync actions for employee career milestones.
- **Batch Google Sheets Synchronization**: Single summary notification dispatch upon completion of bulk promotions sync.

### Fixed
- Resolved employee lookup issues in tips adjustments by querying against primary key `employee_code`.

---

## [1.0.0] - 2026-09-01

### Added
- **Core Workforce Management**: Baseline launch on Laravel 13 and Filament v5 (`kamkaj` panel) with Amber theme.
- **Employee Directory**: Non-incrementing `employee_code` primary keys and status lifecycle tracking.
- **Employee Suspensions**: Suspension lifecycle tracking with auto-expiry scheduler (`suspensions:check-status`).
- **Financial Holds & Adjustments**: Adjustments ledger, Leavers offboarding, and Terminations module.
- **Bi-Directional Google Sheets Sync**: Automated sync for employee records (`employees:sync`).
- **Public REST API**: Employee REST API endpoints with flexible relationship inclusions.
