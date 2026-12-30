<?php

namespace App\Models;

use App\Events\PanelNoticeUpdated;
use App\Traits\HasActionLogs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;

class PanelNotice extends Model
{
    use HasActionLogs;

    public const STYLE_INFO = 'info';

    public const STYLE_SUCCESS = 'success';

    public const STYLE_WARNING = 'warning';

    public const STYLE_DANGER = 'danger';

    public const DEFAULT_ICON = 'megaphone';

    protected $fillable = [
        'title',
        'message',
        'badge_label',
        'icon',
        'style',
        'is_active',
        'is_dismissible',
        'show_in_panel',
        'show_on_login',
        'starts_at',
        'ends_at',
        'show_countdown',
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
            'show_countdown' => 'boolean',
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
     * Curated Heroicons available for notification banners.
     *
     * @return array<string, array{label: string, heroicon: string}>
     */
    public static function iconCatalog(): array
    {
        return [
            'megaphone' => ['label' => 'Announcement (Megaphone)', 'heroicon' => 'heroicon-m-megaphone'],
            'information-circle' => ['label' => 'Information', 'heroicon' => 'heroicon-m-information-circle'],
            'check-circle' => ['label' => 'Success (Checkmark)', 'heroicon' => 'heroicon-m-check-circle'],
            'exclamation-triangle' => ['label' => 'Warning (Triangle)', 'heroicon' => 'heroicon-m-exclamation-triangle'],
            'shield-exclamation' => ['label' => 'Urgent Alert (Shield)', 'heroicon' => 'heroicon-m-shield-exclamation'],
            'bell-alert' => ['label' => 'Notification (Bell)', 'heroicon' => 'heroicon-m-bell-alert'],
            'clock' => ['label' => 'Schedule / Time (Clock)', 'heroicon' => 'heroicon-m-clock'],
            'calendar-days' => ['label' => 'Date / Event (Calendar)', 'heroicon' => 'heroicon-m-calendar-days'],
            'wrench-screwdriver' => ['label' => 'Maintenance (Wrench)', 'heroicon' => 'heroicon-m-wrench-screwdriver'],
            'sparkles' => ['label' => 'Update / New (Sparkles)', 'heroicon' => 'heroicon-m-sparkles'],
            'shield-check' => ['label' => 'Security / Verified (Shield)', 'heroicon' => 'heroicon-m-shield-check'],
            'lock-closed' => ['label' => 'Sign-in / Access (Lock)', 'heroicon' => 'heroicon-m-lock-closed'],
            'rocket-launch' => ['label' => 'Release / Launch (Rocket)', 'heroicon' => 'heroicon-m-rocket-launch'],
            'user-group' => ['label' => 'Team / Staff (Users)', 'heroicon' => 'heroicon-m-user-group'],
        ];
    }

    public static function resolveIconKey(?string $icon): string
    {
        $catalog = static::iconCatalog();

        return ($icon && isset($catalog[$icon])) ? $icon : self::DEFAULT_ICON;
    }

    public static function resolveHeroicon(?string $icon): string
    {
        $key = static::resolveIconKey($icon);

        return static::iconCatalog()[$key]['heroicon'];
    }

    /**
     * HTML select options pairing each icon preview SVG with its plain-English label.
     *
     * @return array<string, string>
     */
    public static function iconSelectOptions(): array
    {
        $options = [];

        foreach (static::iconCatalog() as $key => $meta) {
            $iconHtml = svg($meta['heroicon'], 'h-4 w-4 shrink-0', [
                'style' => 'width:1rem;height:1rem;flex-shrink:0;',
            ])->toHtml();

            $options[$key] = '<span style="display:inline-flex;align-items:center;gap:0.5rem;">'
                .$iconHtml
                .'<span>'.e($meta['label']).'</span>'
                .'</span>';
        }

        return $options;
    }

    /**
     * Plain-text icon options for table filters.
     *
     * @return array<string, string>
     */
    public static function iconFilterOptions(): array
    {
        $options = [];

        foreach (static::iconCatalog() as $key => $meta) {
            $options[$key] = $meta['label'];
        }

        return $options;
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
     * @param  SupportCollection<int, PanelNotice>  $notices
     * @return list<array<string, mixed>>
     */
    public static function toBannerPayloads(SupportCollection $notices): array
    {
        return $notices
            ->map(fn (PanelNotice $notice): array => [
                'id' => $notice->id,
                'title' => $notice->title,
                'message' => $notice->message,
                'badge_label' => $notice->badge_label ?: 'Notice',
                'icon' => static::resolveIconKey($notice->icon),
                'style' => $notice->style ?: self::STYLE_INFO,
                'is_dismissible' => (bool) $notice->is_dismissible,
                'show_countdown' => (bool) $notice->show_countdown && $notice->ends_at !== null,
                'ends_at' => $notice->ends_at?->toIso8601String(),
                'ends_at_ms' => $notice->ends_at?->getTimestampMs(),
                'version' => (string) ($notice->updated_at?->timestamp ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * Build the full banner response payload with calibrated server clock timestamp.
     *
     * @param  SupportCollection<int, PanelNotice>  $notices
     * @return array{notices: list<array<string, mixed>>, server_now_ms: int}
     */
    public static function toBannerResponse(SupportCollection $notices): array
    {
        return [
            'notices' => static::toBannerPayloads($notices),
            'server_now_ms' => now()->getTimestampMs(),
        ];
    }
}
