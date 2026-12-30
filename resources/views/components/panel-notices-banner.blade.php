@props([
    'variant' => 'panel',
])

@php
    $isLoginVariant = $variant === 'login';
    $iconClass = $isLoginVariant ? 'h-3.5 w-3.5' : 'h-4 w-4';
    $iconSvgs = collect(\App\Models\PanelNotice::iconCatalog())
        ->mapWithKeys(fn (array $meta, string $key): array => [
            $key => svg($meta['heroicon'], $iconClass)->toHtml(),
        ])
        ->all();

    if ($isLoginVariant) {
        $initialNotices = \App\Models\PanelNotice::toBannerPayloads(
            \App\Models\PanelNotice::activeForLoginPage()
        );
        $refreshUrl = '/panel-notices/login';
        $containerId = 'waldo-login-notices-container';
    } else {
        $currentUser = \Illuminate\Support\Facades\Auth::user();
        $userModel = $currentUser instanceof \App\Models\User ? $currentUser : null;
        $initialNotices = \App\Models\PanelNotice::toBannerPayloads(
            \App\Models\PanelNotice::activeForUser($userModel)
        );
        $refreshUrl = '/panel-notices/active';
        $containerId = 'waldo-panel-notices-container';
    }
@endphp

<div
    id="{{ $containerId }}"
    x-data="{
        notices: @js($initialNotices),
        icons: @js($iconSvgs),
        defaultIcon: @js(\App\Models\PanelNotice::DEFAULT_ICON),
        isLogin: @js($isLoginVariant),
        refreshUrl: @js($refreshUrl),
        dismissedKeys: {},
        init() {
            this.syncDismissed();
            this.bindEcho();
        },
        iconSvg(icon) {
            return this.icons[icon] || this.icons[this.defaultIcon] || '';
        },
        storageKey(notice) {
            return `waldo_panel_notice_dismissed_${notice.id}_${notice.version}`;
        },
        syncDismissed() {
            const map = {};
            for (const n of this.notices) {
                if (n.is_dismissible && localStorage.getItem(this.storageKey(n)) === '1') {
                    map[this.storageKey(n)] = true;
                }
            }
            this.dismissedKeys = map;
        },
        isVisible(notice) {
            if (!notice.is_dismissible) return true;
            return !this.dismissedKeys[this.storageKey(notice)];
        },
        hasVisibleNotices() {
            return this.notices.some((n) => this.isVisible(n));
        },
        dismiss(notice) {
            if (!notice.is_dismissible) return;
            const key = this.storageKey(notice);
            localStorage.setItem(key, '1');
            this.dismissedKeys = { ...this.dismissedKeys, [key]: true };
        },
        async refreshNotices() {
            try {
                const res = await fetch(this.refreshUrl, {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store',
                });
                if (!res.ok) return;
                const data = await res.json();
                if (Array.isArray(data?.notices)) {
                    this.notices = data.notices;
                    this.syncDismissed();
                }
            } catch (_) {
                // Ignore transient errors
            }
        },
        bindEcho() {
            const attach = () => {
                if (!window.Echo) return false;
                window.Echo.channel('panel.notices')
                    .listen('.PanelNoticeUpdated', () => {
                        this.refreshNotices();
                    });
                return true;
            };
            if (!attach()) {
                let attempts = 0;
                const timer = setInterval(() => {
                    attempts++;
                    if (attach() || attempts > 30) clearInterval(timer);
                }, 500);
            }
        },
        wrapperClass(style) {
            if (this.isLogin) {
                switch (style) {
                    case 'success':
                        return 'border-emerald-500/40 bg-gradient-to-br from-emerald-50/95 via-white/92 to-white/90 shadow-lg backdrop-blur-xl dark:border-emerald-400/30 dark:from-emerald-950/90 dark:via-slate-950/88 dark:to-slate-950/92';
                    case 'warning':
                        return 'border-amber-500/40 bg-gradient-to-br from-amber-50/95 via-white/92 to-white/90 shadow-lg backdrop-blur-xl dark:border-amber-400/30 dark:from-amber-950/90 dark:via-slate-950/88 dark:to-slate-950/92';
                    case 'danger':
                        return 'border-rose-500/40 bg-gradient-to-br from-rose-50/95 via-white/92 to-white/90 shadow-lg backdrop-blur-xl dark:border-rose-400/30 dark:from-rose-950/90 dark:via-slate-950/88 dark:to-slate-950/92';
                    default:
                        return 'border-sky-500/40 bg-gradient-to-br from-sky-50/95 via-white/92 to-white/90 shadow-lg backdrop-blur-xl dark:border-sky-400/30 dark:from-sky-950/90 dark:via-slate-950/88 dark:to-slate-950/92';
                }
            }

            switch (style) {
                case 'success':
                    return 'border-emerald-500/35 bg-gradient-to-r from-emerald-500/12 via-teal-500/8 to-transparent dark:border-emerald-400/25 dark:from-emerald-500/15 dark:via-teal-500/10 dark:to-slate-900/40';
                case 'warning':
                    return 'border-amber-500/35 bg-gradient-to-r from-amber-500/12 via-orange-500/8 to-transparent dark:border-amber-400/25 dark:from-amber-500/15 dark:via-orange-500/10 dark:to-slate-900/40';
                case 'danger':
                    return 'border-rose-500/35 bg-gradient-to-r from-rose-500/12 via-red-500/8 to-transparent dark:border-rose-400/25 dark:from-rose-500/15 dark:via-red-500/10 dark:to-slate-900/40';
                default:
                    return 'border-sky-500/35 bg-gradient-to-r from-sky-500/12 via-blue-500/8 to-transparent dark:border-sky-400/25 dark:from-sky-500/15 dark:via-blue-500/10 dark:to-slate-900/40';
            }
        },
        accentClass(style) {
            switch (style) {
                case 'success':
                    return 'bg-emerald-500/15 text-emerald-700 ring-emerald-500/30 dark:bg-emerald-400/15 dark:text-emerald-300 dark:ring-emerald-400/30';
                case 'warning':
                    return 'bg-amber-500/15 text-amber-700 ring-amber-500/30 dark:bg-amber-400/15 dark:text-amber-300 dark:ring-amber-400/30';
                case 'danger':
                    return 'bg-rose-500/15 text-rose-700 ring-rose-500/30 dark:bg-rose-400/15 dark:text-rose-300 dark:ring-rose-400/30';
                default:
                    return 'bg-sky-500/15 text-sky-700 ring-sky-500/30 dark:bg-sky-400/15 dark:text-sky-300 dark:ring-sky-400/30';
            }
        }
    }"
    x-show="hasVisibleNotices()"
    x-cloak
    class="{{ $isLoginVariant ? 'mb-3.5 space-y-2.5' : 'space-y-2' }}"
>
    <template x-for="notice in notices" :key="`${notice.id}-${notice.version}`">
        <div
            x-show="isVisible(notice)"
            x-transition.opacity.duration.200ms
            role="status"
            aria-live="polite"
            class="{{ $isLoginVariant ? 'rounded-2xl border px-4 py-3 sm:px-5' : 'mt-4 rounded-2xl border px-4 py-3.5 shadow-sm backdrop-blur-md sm:px-5' }}"
            x-bind:class="wrapperClass(notice.style)"
        >
            <div class="{{ $isLoginVariant ? 'flex items-start justify-between gap-3' : 'flex items-start justify-between gap-3 sm:items-center' }}">
                <div class="{{ $isLoginVariant ? 'flex min-w-0 flex-col gap-1.5' : 'flex min-w-0 flex-col gap-2 sm:flex-row sm:items-center sm:gap-3.5' }}">
                    <div class="flex shrink-0 items-center gap-2">
                        <span
                            class="flex {{ $isLoginVariant ? 'h-7 w-7 rounded-lg' : 'h-8 w-8 rounded-xl' }} items-center justify-center ring-1"
                            x-bind:class="accentClass(notice.style)"
                            x-html="iconSvg(notice.icon)"
                        ></span>
                        <span
                            class="inline-block max-w-[180px] truncate whitespace-nowrap rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider ring-1"
                            x-bind:class="accentClass(notice.style)"
                            x-bind:title="notice.badge_label"
                            x-text="notice.badge_label"
                        ></span>
                    </div>

                    <p class="text-xs leading-relaxed text-slate-800 dark:text-slate-200 {{ $isLoginVariant ? '' : 'sm:text-sm' }}">
                        <strong class="font-bold text-slate-950 dark:text-white" x-text="notice.title"></strong>
                        <span class="mx-1 text-slate-400">—</span>
                        <span x-text="notice.message"></span>
                    </p>
                </div>

                <button
                    x-show="notice.is_dismissible"
                    type="button"
                    x-on:click="dismiss(notice)"
                    title="Dismiss notice"
                    aria-label="Dismiss notice"
                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-black/5 hover:text-slate-800 dark:text-slate-400 dark:hover:bg-white/10 dark:hover:text-white cursor-pointer"
                >
                    <x-filament::icon icon="heroicon-m-x-mark" class="h-4 w-4" />
                </button>
            </div>
        </div>
    </template>
</div>
