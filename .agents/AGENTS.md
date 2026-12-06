# Workspace Customization Rules

## Database & Data Integrity Rules
- **NEVER run fresh migrations**: Never execute `php artisan migrate:fresh`, `migrate:reset`, `migrate:refresh`, or any command that drops or resets database tables.
- **NEVER manipulate or alter existing database data**: Do not modify, update, overwrite, or delete any existing records in the database.
- **NEVER create dummy or test data in the database**: Do not insert dummy, mock, or temporary records (employees, candidates, users, etc.) into the application database for demonstration or testing purposes.
- **NEVER run `php artisan test` or tests with `RefreshDatabase`**: The test suite must never be run with commands that wipe/refresh the live MySQL database. Never execute `php artisan test` against the application database.

## Coding Standards & Static Analysis Rules
- **NEVER use `auth()->user()` (or `auth()->id()`) under any condition**: Always use type-safe alternatives such as `Gate::allows(...)` / `Gate::denies(...)`, `Auth::id()`, or `Auth::user()` narrowed with `$user instanceof \App\Models\User` (e.g., via a `currentUser(): ?User` helper) to avoid Intelephense `Undefined method 'user'` / `Authenticatable::can()` diagnostics.

## UI Copy & Mobile Readability Standards
- **Use Simple, Plain English Throughout the App**: All UI labels, headings, descriptions, tooltips, and messages must use clear, everyday English that is immediately easy to understand. Avoid jargon, overly technical phrasing, or filler words (e.g., prefer "Key Details", "Work History", "Quick Copy for HRMS", "Employee Profile" over "Telemetry", "Dossier", or "Mobility").
- **Keep Mobile UI Clean & Readable**: On mobile screens (`< 1024px`), never place body/hero text or buttons directly over bright 3D graphics or murky radial fog scrims. Use clean frosted cards with strong contrast, balanced 2-column or stacked button rows, and comfortable padding.

---

## Project Knowledge & Architecture Reference

### Tech Stack
- **Framework**: Laravel 13, PHP 8.4
- **Admin Panel**: Filament v5 (in `app/Filament/`)
- **Frontend Stack**: Tailwind CSS v4, Alpine.js, Blade views
- **Database**: MySQL (live data in development; data integrity rules apply)

### Key Modules & File Locations
1. **Candidate Management (`app/Filament/Resources/Candidates/`)**:
   - `CandidateResource.php`: Main resource configuration.
   - `Schemas/CandidateForm.php`: Form schema. Designation selector is dependent on `department_id` (`->options(fn (Get $get) => ...)`), nullable.
   - `Tables/CandidatesTable.php`: Table schema. Department column renders as badge showing `Department Name | Designation Name` when designation exists.
   - Models: `app/Models/Candidate.php`, `app/Models/Department.php`, `app/Models/Designation.php`.

2. **Document & Letter Studio (`resources/views/letters/`)**:
   - `create.blade.php` & `edit.blade.php`: Custom paginated A4 document editor using Alpine.js (`newTemplateState` / `editTemplateState`).
   - Page reflow engine: Uses DOM clone height measurement to split content into `.doc-page` divs with mm margins. `syncContent()` cleans internal markers and trailing empty blocks, then joins pages with `<!-- PAGE_BREAK -->`.
   - Table Editor:
     - Table resizing via `.col-resize-handle` on `td`/`th`.
     - Floating icon toolbar (`#table-ctx-menu`): Compact 2-row icon toolbar for table actions. Any button hovered for > 2 seconds triggers `#table-toolbar-tooltip` with tool info.
     - Cell merge & unmerge: `mergeSelectedCells()` and `unmergeSelectedCells()` using 2D `getTableMatrix()` coordinate map to compute rowSpan/colSpan and restore 1x1 cells on unmerge.
     - Multi-cell selection with `_selectedCells` (Drag, Click, Ctrl/Cmd/Shift+Click), styled with `.cell-selected`. Suppresses browser native drag selection and consumes trailing click with `_ignoreNextClick` to prevent accidental deselection.
     - Selection menu anchoring: `showTableMenuForSelection()` computes bounding rect across selected cells and anchors `#table-ctx-menu` below (or above if nearing viewport bottom).
     - Border side toggles (`_borderSides`: `all`, `inside`, `top`, `bottom`, `left`, `right`). When `inside` is toggled, applies to inner horizontal & vertical cell divider borders across the selection or table.
     - Floating `#ctx-swatch-popover` positioned beside trigger action row with 4x3 palette and custom color button.
     - Color inputs (`#cell-border-inp`, `#cell-bg-inp`) positioned dynamically at clicked trigger before `.click()`, preventing top-left browser default modal spawn.
     - Nested table guard in `insertTable`: checks `getCurrentCell()` to disallow tables inside table cells.
   - Controller: `app/Http/Controllers/LetterController.php`.

---

## Task Completion & Notification Rules
- **Always invoke Discord & ntfy.sh notifications**: At the end of every workflow or upon error, execute:
  ```bash
  php scripts/notify_discord.php <success|failure> "<summary of changes or error>"
  ```
- **Always update Version & Changelog**: Before committing, update the semantic version in `app/Services/ChangelogService.php`, `CHANGELOG.md`, and `memory.md`:
  - **Micro / Patch update** (`X.Y.Z`): For bug fixes, UI adjustments, tweaks, filters, or minor refinements.
  - **Minor update** (`X.Y.0`): For new features, modules, or significant enhancements.
  - **Major update** (`X.0.0`): For architectural overhauls, redesigns, or breaking changes.
  Ensure both the expanded version (`getCurrentVersion()`) and compact version (`getCompactVersion()`) reflect the update properly.
- **Automatic Git Commit & Push**: Upon finishing every task or workflow, always automatically stage, commit (using a descriptive conventional commit message), and push changes directly to the `main` branch. Do not prompt or ask the user for confirmation.
- **Automatic Production Deployment**: Immediately after pushing to `main`, automatically run `./scripts/deploy.sh` to deploy to production. If `./scripts/deploy.sh` exits with code `2` (SSH key not authorized on the current device), do not treat it as a task failure — report that `main` was pushed and show the user the SSH setup instructions from the script output.

