<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OtBlock extends Model
{
    use HasActionLogs;

    protected $fillable = [
        'name',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function overtimeEntries(): HasMany
    {
        return $this->hasMany(OvertimeEntry::class, 'ot_block_id');
    }

    public function hotkeys(): HasMany
    {
        return $this->hasMany(OtBlockHotkey::class, 'ot_block_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ot_block_user')->withTimestamps();
    }

    /**
     * Scope query to OT blocks accessible by the given user.
     */
    public static function accessibleQueryFor(?User $user, bool $requireActive = true): Builder
    {
        $query = static::query()->orderBy('sort_order');

        if ($requireActive) {
            $query->where('is_active', true);
        }

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isSuperAdmin()) {
            return $query;
        }

        return $query->whereHas('users', fn (Builder $uq): Builder => $uq->whereKey($user->getKey()));
    }

    /**
     * Get the list of OT block IDs accessible to the user.
     *
     * @return list<int>
     */
    public static function accessibleIdsFor(?User $user, bool $requireActive = true): array
    {
        return static::accessibleQueryFor($user, $requireActive)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Get [id => name] options for active OT blocks accessible to the user.
     *
     * @return array<int, string>
     */
    public static function accessibleOptionsFor(?User $user): array
    {
        return static::accessibleQueryFor($user, requireActive: true)
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Check whether the user is allowed to use the given OT block.
     */
    public static function userCanAccess(?User $user, ?int $blockId, bool $requireActive = true): bool
    {
        if (! $user || ! $blockId) {
            return false;
        }

        return static::accessibleQueryFor($user, $requireActive)
            ->where('id', $blockId)
            ->exists();
    }
}
