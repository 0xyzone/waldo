<?php

namespace App\Filament\Pages;

use Agroezinger\FilamentShieldEnhanced\Traits\HasPageShield;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class ManageOtSettings extends Page
{
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::AdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'Overtime';

    protected static ?string $navigationLabel = 'OT Settings';

    protected static ?string $title = 'OT Settings — User Exclusions';

    protected static ?string $slug = 'overtime/settings';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.manage-ot-settings';

    public ?int $selected_user_id = null;

    /**
     * @var list<string>
     */
    public array $excluded_employee_codes = [];

    public string $paste_employee_codes = '';

    /**
     * @var list<int|string>
     */
    public array $excluded_department_ids = [];

    /**
     * @return array<string, string>
     */
    public static function getShieldPagePermissions(): array
    {
        return [
            'view' => 'View OT Settings',
            'save' => 'Manage OT User Exclusions',
        ];
    }

    public function getMaxContentWidth(): ?string
    {
        return 'full';
    }

    public function form(Schema $schema): Schema
    {
        $canEdit = $this->canShield('save');

        return $schema
            ->components([
                Section::make('Per-User OT Sheet & Entry Exclusions')
                    ->description('Select a user (such as a block operator) and specify employees or departments whose names and entries must be hidden from their OT Report sheet, OT Entries list/forms, and Block-wise/Daily exports. Super Admins are never excluded.')
                    ->icon(Heroicon::OutlinedUserMinus)
                    ->schema([
                        Select::make('selected_user_id')
                            ->label('User (OT Operator)')
                            ->options(fn (): array => $this->getSelectableUserOptions())
                            ->searchable()
                            ->preload()
                            ->placeholder('Select a user to configure exclusions...')
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set): void {
                                $this->loadUserExclusions($state ? (int) $state : null, $set);
                            })
                            ->disabled(! $canEdit),

                        Placeholder::make('block_scope_status')
                            ->label('OT Block Visibility')
                            ->content(fn (): string => $this->describeSelectedUserBlockScope()),

                        Grid::make(['default' => 1, 'lg' => 2])
                            ->schema([
                                Select::make('excluded_employee_codes')
                                    ->label('Excluded Employees')
                                    ->options(fn (): array => $this->getEmployeeOptions())
                                    ->multiple()
                                    ->searchable()
                                    ->preload()
                                    ->placeholder('Select specific employees to hide for this user...')
                                    ->helperText('These employees will not appear on this user\'s OT Report sheet or OT Entries.')
                                    ->disabled(fn (): bool => ! $canEdit || blank($this->selected_user_id)),

                                Select::make('excluded_department_ids')
                                    ->label('Excluded Departments (Entire Department)')
                                    ->options(fn (): array => Department::query()->orderBy('name')->pluck('name', 'id')->all())
                                    ->multiple()
                                    ->searchable()
                                    ->preload()
                                    ->placeholder('Optional: exclude entire departments...')
                                    ->helperText('All employees assigned to any selected department are hidden for this user.')
                                    ->disabled(fn (): bool => ! $canEdit || blank($this->selected_user_id)),
                            ]),

                        Textarea::make('paste_employee_codes')
                            ->label('Quick Paste Employee Codes')
                            ->rows(2)
                            ->placeholder('Paste employee codes separated by commas, spaces, or new lines (e.g. CWD001, CWD015, 834)')
                            ->helperText('Clicking "Apply Codes" or saving will match pasted codes against employees and add them to Excluded Employees.')
                            ->disabled(fn (): bool => ! $canEdit || blank($this->selected_user_id))
                            ->hintAction(
                                Action::make('applyPastedCodes')
                                    ->label('Apply Codes to Selection')
                                    ->icon(Heroicon::OutlinedPlusCircle)
                                    ->color('primary')
                                    ->visible(fn (): bool => $canEdit && filled($this->selected_user_id))
                                    ->action(fn () => $this->applyPastedCodes())
                            ),
                    ]),
            ]);
    }

    public function editUser(int $userId): void
    {
        $this->selected_user_id = $userId;
        $this->loadUserExclusions($userId);

        $this->form->fill([
            'selected_user_id' => $this->selected_user_id,
            'excluded_employee_codes' => $this->excluded_employee_codes,
            'excluded_department_ids' => $this->excluded_department_ids,
            'paste_employee_codes' => '',
        ]);
    }

    public function applyPastedCodes(): void
    {
        if (! $this->canShield('save') || ! $this->selected_user_id) {
            return;
        }

        if (trim($this->paste_employee_codes) === '') {
            Notification::make()
                ->title('No Codes Entered')
                ->body('Paste one or more employee codes (e.g. CWD001, CWD015) first.')
                ->warning()
                ->send();

            return;
        }

        $result = $this->mergePastedCodesIntoSelection();

        $this->form->fill([
            'selected_user_id' => $this->selected_user_id,
            'excluded_employee_codes' => $this->excluded_employee_codes,
            'excluded_department_ids' => $this->excluded_department_ids,
            'paste_employee_codes' => '',
        ]);

        $message = 'Added '.count($result['added']).' employee(s) to the selection.';
        if (! empty($result['unknown'])) {
            $message .= ' Unmatched tokens: '.implode(', ', $result['unknown']).'.';
        }

        Notification::make()
            ->title(! empty($result['added']) ? 'Employee Codes Applied' : 'No Matching Employees Found')
            ->body($message)
            ->color(! empty($result['unknown']) ? 'warning' : 'success')
            ->send();
    }

    public function save(): void
    {
        if (! $this->canShield('save')) {
            return;
        }

        if (! $this->selected_user_id) {
            Notification::make()
                ->title('Select a User First')
                ->body('Choose the user you want to configure OT exclusions for before saving.')
                ->warning()
                ->send();

            return;
        }

        $user = $this->findNonSuperAdminUser($this->selected_user_id);
        if (! $user) {
            Notification::make()
                ->title('User Cannot Be Excluded')
                ->body('Selected user was not found or holds the Super Admin role.')
                ->danger()
                ->send();

            return;
        }

        $pastedResult = trim($this->paste_employee_codes) !== ''
            ? $this->mergePastedCodesIntoSelection()
            : ['added' => [], 'unknown' => []];

        $validEmployeeCodes = Employee::query()
            ->whereIn('employee_code', array_values(array_unique(array_map('strval', $this->excluded_employee_codes))))
            ->pluck('employee_code')
            ->all();

        $validDepartmentIds = Department::query()
            ->whereIn('id', array_values(array_unique(array_map('intval', $this->excluded_department_ids))))
            ->pluck('id')
            ->all();

        DB::transaction(function () use ($user, $validEmployeeCodes, $validDepartmentIds): void {
            $user->otExcludedEmployees()->sync($validEmployeeCodes);
            $user->otExcludedDepartments()->sync($validDepartmentIds);
        });

        $user->clearOtExclusionCache();
        $this->excluded_employee_codes = $validEmployeeCodes;
        $this->excluded_department_ids = $validDepartmentIds;
        $this->paste_employee_codes = '';

        $this->form->fill([
            'selected_user_id' => $this->selected_user_id,
            'excluded_employee_codes' => $this->excluded_employee_codes,
            'excluded_department_ids' => $this->excluded_department_ids,
            'paste_employee_codes' => '',
        ]);

        $body = "Saved exclusions for {$user->name}: ".count($validEmployeeCodes).' employee(s) and '.count($validDepartmentIds).' department(s).';
        if (! empty($pastedResult['unknown'])) {
            $body .= ' Unmatched pasted codes ignored: '.implode(', ', $pastedResult['unknown']).'.';
        }

        Notification::make()
            ->title('OT Exclusion Settings Saved')
            ->body($body)
            ->color(! empty($pastedResult['unknown']) ? 'warning' : 'success')
            ->send();
    }

    public function clearUserExclusions(int $userId): void
    {
        if (! $this->canShield('save')) {
            return;
        }

        $user = $this->findNonSuperAdminUser($userId);
        if (! $user) {
            return;
        }

        DB::transaction(function () use ($user): void {
            $user->otExcludedEmployees()->detach();
            $user->otExcludedDepartments()->detach();
        });

        $user->clearOtExclusionCache();

        if ($this->selected_user_id === $userId) {
            $this->excluded_employee_codes = [];
            $this->excluded_department_ids = [];
            $this->paste_employee_codes = '';
            $this->form->fill([
                'selected_user_id' => $this->selected_user_id,
                'excluded_employee_codes' => [],
                'excluded_department_ids' => [],
                'paste_employee_codes' => '',
            ]);
        }

        Notification::make()
            ->title('Exclusions Cleared')
            ->body("Removed all OT employee and department exclusions for {$user->name}.")
            ->success()
            ->send();
    }

    /**
     * Active non-super-admin users with configured employee or department exclusions.
     *
     * @return Collection<int, User>
     */
    public function getConfiguredExclusionsProperty(): Collection
    {
        $superAdminRole = config('filament-shield.super_admin.name', 'super_admin');

        return User::query()
            ->with([
                'roles',
                'assignedOtBlocks:id,name',
                'otExcludedEmployees:employee_code,name',
                'otExcludedDepartments:id,name',
            ])
            ->whereDoesntHave('roles', fn (Builder $rq): Builder => $rq->where('name', $superAdminRole))
            ->where(function (Builder $q): void {
                $q->has('otExcludedEmployees')
                    ->orHas('otExcludedDepartments');
            })
            ->orderBy('name')
            ->get();
    }

    protected function describeSelectedUserBlockScope(): string
    {
        if (! $this->selected_user_id) {
            return 'Select a user above to inspect their OT block visibility. Users assigned to specific OT blocks automatically see only those blocks unless their role holds "View All OT Blocks" in Roles & Permissions.';
        }

        $user = $this->findNonSuperAdminUser($this->selected_user_id);
        if (! $user) {
            return 'All OT blocks visible.';
        }

        $assignedNames = $user->assignedOtBlocks()->orderBy('sort_order')->pluck('name')->all();

        if ($assignedNames === []) {
            if (! $user->canViewOtherOtBlocks()) {
                return 'Restricted (0 blocks assigned) — Assign OT blocks under OT Blocks or grant "View All OT Blocks" to their role.';
            }

            return 'All OT blocks visible — No OT blocks are assigned to this user (e.g. HR / Finance).';
        }

        $blockList = implode(', ', $assignedNames);
        if (Gate::forUser($user)->allows('ViewAllBlocks:OvertimeReport')) {
            return "All OT blocks visible (Role override) — Assigned to [{$blockList}], and their role holds \"View All OT Blocks\" in Roles & Permissions.";
        }

        return "Restricted to assigned block(s): {$blockList} — Entries, adjustments, totals, Print Block-wise OT, and Excel exports for other blocks are automatically hidden. To allow viewing all blocks, grant \"View All OT Blocks\" in Roles & Permissions.";
    }

    protected function loadUserExclusions(?int $userId, ?Set $set = null): void
    {
        if (! $userId) {
            $this->excluded_employee_codes = [];
            $this->excluded_department_ids = [];
            $this->paste_employee_codes = '';

            if ($set) {
                $set('excluded_employee_codes', []);
                $set('excluded_department_ids', []);
                $set('paste_employee_codes', '');
            }

            return;
        }

        $user = $this->findNonSuperAdminUser($userId);
        if (! $user) {
            $this->excluded_employee_codes = [];
            $this->excluded_department_ids = [];
            $this->paste_employee_codes = '';

            if ($set) {
                $set('excluded_employee_codes', []);
                $set('excluded_department_ids', []);
                $set('paste_employee_codes', '');
            }

            return;
        }

        $employeeCodes = $user->otExcludedEmployees()
            ->pluck('employees.employee_code')
            ->map(fn ($code): string => (string) $code)
            ->values()
            ->all();

        $departmentIds = $user->otExcludedDepartments()
            ->pluck('departments.id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        $this->excluded_employee_codes = $employeeCodes;
        $this->excluded_department_ids = $departmentIds;
        $this->paste_employee_codes = '';

        if ($set) {
            $set('excluded_employee_codes', $employeeCodes);
            $set('excluded_department_ids', $departmentIds);
            $set('paste_employee_codes', '');
        }
    }

    /**
     * Resolve pasted employee codes/numbers against existing Employee records.
     *
     * @return array{added: list<string>, unknown: list<string>}
     */
    protected function mergePastedCodesIntoSelection(): array
    {
        $tokens = preg_split('/[\s,;]+/', trim($this->paste_employee_codes), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (empty($tokens)) {
            return ['added' => [], 'unknown' => []];
        }

        $employeesByUpper = Employee::query()
            ->pluck('employee_code')
            ->mapWithKeys(fn (string $code): array => [strtoupper($code) => $code])
            ->all();

        $added = [];
        $unknown = [];
        $current = array_fill_keys(array_map('strval', $this->excluded_employee_codes), true);

        foreach ($tokens as $rawToken) {
            $upper = strtoupper(trim($rawToken));
            if ($upper === '') {
                continue;
            }

            $resolved = $employeesByUpper[$upper] ?? null;

            if ($resolved === null && ctype_digit($upper)) {
                $padded = str_pad($upper, 3, '0', STR_PAD_LEFT);
                $resolved = $employeesByUpper['CWD'.$upper]
                    ?? $employeesByUpper['CWD'.$padded]
                    ?? null;
            }

            if ($resolved !== null) {
                if (! isset($current[$resolved])) {
                    $current[$resolved] = true;
                    $added[] = $resolved;
                }
            } else {
                $unknown[] = $rawToken;
            }
        }

        $this->excluded_employee_codes = array_keys($current);
        $this->paste_employee_codes = '';

        return [
            'added' => array_values(array_unique($added)),
            'unknown' => array_values(array_unique($unknown)),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function getSelectableUserOptions(): array
    {
        $superAdminRole = config('filament-shield.super_admin.name', 'super_admin');

        return User::query()
            ->with('assignedOtBlocks:id,name')
            ->where('is_active', true)
            ->whereDoesntHave('roles', fn (Builder $rq): Builder => $rq->where('name', $superAdminRole))
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->mapWithKeys(function (User $u): array {
                $blocks = $u->assignedOtBlocks->pluck('name')->join(', ');
                $suffix = $blocks !== '' ? "Blocks: {$blocks}" : 'No blocks assigned';

                return [$u->id => "{$u->name} ({$suffix})"];
            })
            ->all();
    }

    /**
     * @return array<string, string>
     */
    protected function getEmployeeOptions(): array
    {
        return Employee::with('department:id,name')
            ->select(['employee_code', 'name', 'department_id'])
            ->orderByRaw("CAST(REPLACE(UPPER(employee_code), 'CWD', '') AS UNSIGNED) ASC")
            ->orderBy('employee_code')
            ->get()
            ->mapWithKeys(fn (Employee $e): array => [
                $e->employee_code => strtoupper($e->employee_code).' | '.$e->name
                    .($e->department?->name ? " ({$e->department->name})" : ''),
            ])
            ->all();
    }

    protected function findNonSuperAdminUser(int $userId): ?User
    {
        $superAdminRole = config('filament-shield.super_admin.name', 'super_admin');

        return User::query()
            ->whereKey($userId)
            ->whereDoesntHave('roles', fn (Builder $rq): Builder => $rq->where('name', $superAdminRole))
            ->first();
    }
}
