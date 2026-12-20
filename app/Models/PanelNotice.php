<?php

namespace App\Models;

use App\Events\PanelNoticeUpdated;
use App\Traits\HasActionLogs;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class PanelNotice extends Model
{
    use HasActionLogs;

    public const STYLE_INFO = 'info';

    public const STYLE_SUCCESS = 'success';

    public const STYLE_WARNING = 'warning';

    public const STYLE_DANGER = 'danger';

    protected $fillable = [
        'title',
        'message',
        'badge_label',
        'style',
        'is_active',
        'is_dismissible',
        'starts_at',
        'ends_at',
        'target_roles',
        'sort_order',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_dismissible' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'target_roles' => 'array',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PanelNotice $notice): void {
            if ($notice->created_by === null) {
                $notice->created_by = Auth::id();
            }
        });

        static::saved(function (PanelNotice $notice): void {
            try {
                broadcast(new PanelNoticeUpdated($notice->id));
            } catch (\Throwable) {
                // Non-blocking if Reverb is offline
            }
        });

        static::deleted(function (PanelNotice $notice): void {
            try {
                broadcast(new PanelNoticeUpdated($notice->id));
            } catch (\Throwable) {
                // Non-blocking if Reverb is offline
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<string, string>
     */
    public static function styleOptions(): array
    {
        return [
            self::STYLE_INFO => 'Info (Blue)',
            self::STYLE_SUCCESS => 'Update (Green)',
            self::STYLE_WARNING => 'Warning (Amber)',
            self::STYLE_DANGER => 'Urgent (Red)',
        ];
    }

    /**
     * Fetch all currently active, scheduled notices visible to the given user.
     *
     * @return Collection<int, PanelNotice>
     */
    public static function activeForUser(?User $user): Collection
    {
        $now = now();

        return static::query()
            ->where('is_active', true)
            ->where(function ($query) use ($now): void {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($query) use ($now): void {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $now);
            })
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->filter(function (PanelNotice $notice) use ($user): bool {
                $roles = $notice->target_roles ?? [];
                if (empty($roles)) {
                    return true;
                }

                if (! $user instanceof User) {
                    return false;
                }

                return $user->hasRole($roles);
            })
            ->values();
    }
}
