<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\HasApiTokens;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'username', 'email', 'phone', 'avatar_url', 'password', 'must_change_password', 'is_active', 'can_view_other_ot_blocks', 'read_receipts_enabled', 'online_status_enabled', 'last_active_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAvatar, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasActionLogs, HasApiTokens, HasFactory, HasPushSubscriptions, HasRoles, Notifiable;

    /**
     * Flag to allow reactivation only when validated with Super Admin OTP.
     */
    public static bool $allowReactivationWithoutOtp = false;

    /**
     * Request-level memoized OT exclusion lists for this user.
     *
     * @var list<string>|null
     */
    protected ?array $cachedOtExcludedEmployeeCodes = null;

    /**
     * @var list<int>|null
     */
    protected ?array $cachedOtExcludedDepartmentIds = null;

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::updating(function (User $user) {
            if ($user->isDirty('is_active') && (bool) $user->is_active && ! (bool) $user->getOriginal('is_active')) {
                if (! static::$allowReactivationWithoutOtp) {
                    throw new ValidationException(
                        Validator::make([], []),
                        ['is_active' => ['Reactivating this account requires Super Admin OTP verification.']]
                    );
                }
            }
        });
    }

    /**
     * Determine if the user can access the Filament panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) ($this->is_active ?? true);
    }

    /**
     * Get the user's Filament avatar URL.
     */
    public function getFilamentAvatarUrl(): ?string
    {
        return $this->avatar_url ? asset('storage/'.$this->avatar_url) : null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
            'can_view_other_ot_blocks' => 'boolean',
            'read_receipts_enabled' => 'boolean',
            'online_status_enabled' => 'boolean',
            'last_active_at' => 'datetime',
        ];
    }

    /**
     * Check if this user and another user can mutually view online & last active status.
     * Follows WhatsApp / Messenger privacy model: if either disables online status, it is hidden for both.
     */
    public function canViewUserOnlineStatus(?User $otherUser): bool
    {
        if (! $otherUser) {
            return false;
        }

        $viewerEnabled = (bool) ($this->online_status_enabled ?? true);
        $otherEnabled = (bool) ($otherUser->online_status_enabled ?? true);

        return $viewerEnabled && $otherEnabled;
    }

    /**
     * Human readable last active timestamp.
     */
    public function getLastActiveFormatted(): ?string
    {
        if (! $this->last_active_at) {
            return null;
        }

        $now = now();
        $diffSeconds = $this->last_active_at->diffInSeconds($now);

        if ($diffSeconds < 60) {
            return 'Just now';
        }

        if ($this->last_active_at->isToday()) {
            return 'Today at '.$this->last_active_at->format('g:i A');
        }

        if ($this->last_active_at->isYesterday()) {
            return 'Yesterday at '.$this->last_active_at->format('g:i A');
        }

        if ($this->last_active_at->year === $now->year) {
            return $this->last_active_at->format('M j \a\t g:i A');
        }

        return $this->last_active_at->format('M j, Y \a\t g:i A');
    }

    /**
     * Get all of the mapUsers for the User
     */
    public function mapUsers(): HasMany
    {
        return $this->hasMany(MapUser::class);
    }

    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_participants')
            ->withPivot(['last_read_at'])
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function unreadMessagesCount(): int
    {
        return (int) Message::query()
            ->join('conversation_participants as cp', function ($join) {
                $join->on('cp.conversation_id', '=', 'messages.conversation_id')
                    ->where('cp.user_id', '=', $this->id);
            })
            ->where('messages.sender_id', '!=', $this->id)
            ->where(function ($q) {
                $q->whereNull('cp.last_read_at')
                    ->orWhereColumn('messages.created_at', '>', 'cp.last_read_at');
            })
            ->count();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(config('filament-shield.super_admin.name', 'super_admin'));
    }

    public function assignedOtBlocks(): BelongsToMany
    {
        return $this->belongsToMany(OtBlock::class, 'ot_block_user')->withTimestamps();
    }

    /**
     * Whether this user can view OT entries, adjustments, and totals from unassigned blocks in the OT Report view.
     */
    public function canViewOtherOtBlocks(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return (bool) ($this->can_view_other_ot_blocks ?? true);
    }

    public function otExcludedEmployees(): BelongsToMany
    {
        return $this->belongsToMany(
            Employee::class,
            'ot_excluded_employee_user',
            'user_id',
            'employee_code',
            'id',
            'employee_code',
        )->withTimestamps();
    }

    public function otExcludedDepartments(): BelongsToMany
    {
        return $this->belongsToMany(
            Department::class,
            'ot_excluded_department_user',
            'user_id',
            'department_id',
        )->withTimestamps();
    }

    public function clearOtExclusionCache(): void
    {
        $this->cachedOtExcludedEmployeeCodes = null;
        $this->cachedOtExcludedDepartmentIds = null;
    }

    /**
     * Directly excluded employee codes configured for this user in OT Settings.
     *
     * @return list<string>
     */
    public function getOtDirectlyExcludedEmployeeCodes(): array
    {
        if ($this->isSuperAdmin()) {
            return [];
        }

        if ($this->cachedOtExcludedEmployeeCodes === null) {
            $this->cachedOtExcludedEmployeeCodes = $this->otExcludedEmployees()
                ->pluck('employees.employee_code')
                ->map(fn ($code): string => (string) $code)
                ->values()
                ->all();
        }

        return $this->cachedOtExcludedEmployeeCodes;
    }

    /**
     * Department IDs excluded for this user in OT Settings.
     *
     * @return list<int>
     */
    public function getOtExcludedDepartmentIds(): array
    {
        if ($this->isSuperAdmin()) {
            return [];
        }

        if ($this->cachedOtExcludedDepartmentIds === null) {
            $this->cachedOtExcludedDepartmentIds = $this->otExcludedDepartments()
                ->pluck('departments.id')
                ->map(fn ($id): int => (int) $id)
                ->values()
                ->all();
        }

        return $this->cachedOtExcludedDepartmentIds;
    }

    /**
     * All employee codes effectively excluded for this user (direct + excluded departments).
     *
     * @return list<string>
     */
    public function getEffectiveOtExcludedEmployeeCodes(): array
    {
        if ($this->isSuperAdmin()) {
            return [];
        }

        $codes = $this->getOtDirectlyExcludedEmployeeCodes();
        $deptIds = $this->getOtExcludedDepartmentIds();

        if (! empty($deptIds)) {
            $deptCodes = Employee::query()
                ->whereIn('department_id', $deptIds)
                ->pluck('employee_code')
                ->map(fn ($code): string => (string) $code)
                ->all();

            $codes = array_merge($codes, $deptCodes);
        }

        return array_values(array_unique($codes));
    }

    public function isEmployeeExcludedFromOt(Employee|string|null $employee): bool
    {
        if ($this->isSuperAdmin() || $employee === null) {
            return false;
        }

        $employeeCode = $employee instanceof Employee ? $employee->employee_code : trim((string) $employee);
        if ($employeeCode === '') {
            return false;
        }

        if (in_array($employeeCode, $this->getOtDirectlyExcludedEmployeeCodes(), true)) {
            return true;
        }

        $excludedDeptIds = $this->getOtExcludedDepartmentIds();
        if (empty($excludedDeptIds)) {
            return false;
        }

        $departmentId = $employee instanceof Employee
            ? $employee->department_id
            : Employee::query()->where('employee_code', $employeeCode)->value('department_id');

        return $departmentId !== null && in_array((int) $departmentId, $excludedDeptIds, true);
    }

    /**
     * Determine whether this user may remove an OT entry or adjustment record.
     * Super Admins may remove any entry; all other users may only remove records they created
     * for accessible blocks and non-excluded employees.
     *
     * @param  list<int>|null  $preloadedAccessibleBlockIds
     */
    public function canRemoveOtRecord(?int $createdByUserId, ?int $blockId, Employee|string|null $employee = null, bool $requireActiveBlock = false, ?array $preloadedAccessibleBlockIds = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($createdByUserId === null || (int) $createdByUserId !== (int) $this->id) {
            return false;
        }

        if ($blockId !== null) {
            $hasBlockAccess = $preloadedAccessibleBlockIds !== null
                ? in_array($blockId, $preloadedAccessibleBlockIds, true)
                : OtBlock::userCanAccess($this, $blockId, $requireActiveBlock);

            if (! $hasBlockAccess) {
                return false;
            }
        }

        if ($employee !== null && $this->isEmployeeExcludedFromOt($employee)) {
            return false;
        }

        return true;
    }
}
