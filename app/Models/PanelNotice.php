<?php

namespace App\Models;

use App\Events\PanelNoticeUpdated;
use App\Traits\HasActionLogs;
use Illuminate\Database\Eloquent\Builder;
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
        'show_in_panel',
        'show_on_login',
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
            'show_in_panel' => 'boolean',
            'show_on_login' => 'boolean',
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
     * Base query for active, within-schedule notices ordered for banner display.
     */
    protected static function activeScheduleQuery(): Builder
    {
        $now = now();

        return static::query()
            ->where('is_active', true)
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $now);
            })
            ->orderBy('sort_order')
            ->orderByDesc('id');
    }

    /**
     * Fetch all currently active, scheduled notices visible inside the authenticated panel for the given user.
     *
     * @return Collection<int, PanelNotice>
     */
    public static function activeForUser(?User $user): Collection
    {
        return static::activeScheduleQuery()
            ->where('show_in_panel', true)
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

    /**
     * Fetch all currently active, scheduled notices configured to show on the login/sign-in page.
     * Role-restricted notices are excluded on unauthenticated screens.
     *
     * @return Collection<int, PanelNotice>
     */
    public static function activeForLoginPage(): Collection
    {
        return static::activeScheduleQuery()
            ->where('show_on_login', true)
            ->get()
            ->filter(fn (PanelNotice $notice): bool => empty($notice->target_roles))
            ->values();
    }

    /**
     * Format a collection of notices into JSON/Alpine banner payloads.
     *
     * @param  Collection<int, PanelNotice>  $notices
     * @return list<array<string, mixed>>
     */
    public static function toBannerPayloads(Collection $notices): array
    {
        return $notices
            ->map(fn (PanelNotice $notice): array => [
                'id' => $notice->id,
                'title' => $notice->title,
                'message' => $notice->message,
                'badge_label' => $notice->badge_label ?: 'Notice',
                'style' => $notice->style ?: self::STYLE_INFO,
                'is_dismissible' => (bool) $notice->is_dismissible,
                'version' => (string) ($notice->updated_at?->timestamp ?? 0),
            ])
            ->values()
            ->all();
    }
}
