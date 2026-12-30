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
        $initialResponse = \App\Models\PanelNotice::toBannerResponse(
            \App\Models\PanelNotice::activeForLoginPage()
        );
        $refreshUrl = '/panel-notices/login';
        $containerId = 'waldo-login-notices-container';
    } else {
        $currentUser = \Illuminate\Support\Facades\Auth::user();
        $userModel = $currentUser instanceof \App\Models\User ? $currentUser : null;
        $initialResponse = \App\Models\PanelNotice::toBannerResponse(
            \App\Models\PanelNotice::activeForUser($userModel)
        );
        $refreshUrl = '/panel-notices/active';
        $containerId = 'waldo-panel-notices-container';
    }

    $initialNotices = $initialResponse['notices'];
    $serverNowMs = $initialResponse['server_now_ms'];
@endphp

<div
    id="{{ $containerId }}"
    x-data="{
        notices: @js($initialNotices),
        icons: @js($iconSvgs),
        defaultIcon: @js(\App\Models\PanelNotice::DEFAULT_ICON),
        isLogin: @js($isLoginVariant),
        refreshUrl: @js($refreshUrl),
        serverNowMs: @js($serverNowMs),
        serverOffsetMs: 0,
        currentMs: @js($serverNowMs),
        dismissedKeys: {},
        activeIndex: 0,
        isPaused: false,
        isPointerDown: false,
        isDragging: false,
        startX: 0,
        startY: 0,
        dragOffset: 0,
        autoplayIntervalMs: 5000,
        autoplayTimer: null,
        countdownTimer: null,
        init() {
            this.calibrateClock(this.serverNowMs);
            this.syncDismissed();
            this.clampIndex();
            this.startAutoplay();
            this.startCountdownTicker();
            this.bindEcho();
        },
        destroy() {
            this.stopAutoplay();
            this.stopCountdownTicker();
        },
        calibrateClock(serverMs) {
            if (typeof serverMs === 'number' && Number.isFinite(serverMs)) {
                this.serverOffsetMs = serverMs - Date.now();
            }
            this.currentMs = Date.now() + this.serverOffsetMs;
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
            if (notice.ends_at_ms !== null && notice.ends_at_ms !== undefined && this.currentMs > notice.ends_at_ms) {
                return false;
            }
            if (!notice.is_dismissible) return true;
            return !this.dismissedKeys[this.storageKey(notice)];
        },
        hasCountdown(notice) {
            return Boolean(notice.show_countdown && notice.ends_at_ms && notice.ends_at_ms > this.currentMs);
        },
        formatCountdown(notice) {
            if (!this.hasCountdown(notice)) return '';

            const totalSeconds = Math.max(1, Math.ceil((notice.ends_at_ms - this.currentMs) / 1000));

            if (totalSeconds >= 86400) {
                const days = Math.floor(totalSeconds / 86400);
                const hours = Math.floor((totalSeconds % 86400) / 3600);
                return hours > 0 ? `Ends in ${days}d ${hours}h` : `Ends in ${days}d`;
            }

            if (totalSeconds >= 3600) {
                const hours = Math.floor(totalSeconds / 3600);
                const minutes = Math.floor((totalSeconds % 3600) / 60);
                return minutes > 0 ? `Ends in ${hours}h ${minutes}m` : `Ends in ${hours}h`;
            }

            const minutes = Math.floor(totalSeconds / 60);
            const seconds = totalSeconds % 60;
            if (minutes > 0) {
                return `Ends in ${minutes}m ${String(seconds).padStart(2, '0')}s`;
            }

            return `Ends in ${seconds}s`;
        },
        startCountdownTicker() {
            this.stopCountdownTicker();

            const expirableDiffs = this.notices
                .filter((n) => n.ends_at_ms && n.ends_at_ms > this.currentMs)
                .map((n) => n.ends_at_ms - this.currentMs);

            if (expirableDiffs.length === 0) {
                return;
            }

            const minDiffMs = Math.min(...expirableDiffs);
            const hasActiveSecondTicker = this.notices.some(
                (n) => this.hasCountdown(n) && (n.ends_at_ms - this.currentMs) < 3600000
            );

            let delayMs;
            if (hasActiveSecondTicker) {
                delayMs = 1000;
            } else {
                const nextMinuteBoundary = 15000;
                const timeToFinalHour = this.notices
                    .filter((n) => n.show_countdown && n.ends_at_ms && (n.ends_at_ms - this.currentMs) >= 3600000)
                    .map((n) => (n.ends_at_ms - this.currentMs) - 3599500);
                const candidates = [minDiffMs + 50, nextMinuteBoundary, ...timeToFinalHour]
                    .filter((ms) => ms > 0);
                delayMs = Math.max(250, Math.min(...candidates));
            }

            this.countdownTimer = setTimeout(() => {
                const prevCount = this.visibleNotices().length;
                this.currentMs = Date.now() + this.serverOffsetMs;
                const nextCount = this.visibleNotices().length;
                if (nextCount !== prevCount) {
                    this.clampIndex();
                    this.restartAutoplay();
                }
                this.startCountdownTicker();
            }, delayMs);
        },
        stopCountdownTicker() {
            if (this.countdownTimer !== null) {
                clearTimeout(this.countdownTimer);
                this.countdownTimer = null;
            }
        },
        visibleNotices() {
            return this.notices.filter((n) => this.isVisible(n));
        },
        hasVisibleNotices() {
            return this.visibleNotices().length > 0;
        },
        hasMultiple() {
            return this.visibleNotices().length > 1;
        },
        clampIndex() {
            const count = this.visibleNotices().length;
            if (count === 0) {
                this.activeIndex = 0;
                return;
            }
            if (this.activeIndex >= count) {
                this.activeIndex = count - 1;
            } else if (this.activeIndex < 0) {
                this.activeIndex = 0;
            }
        },
        next(fromUser = false) {
            const count = this.visibleNotices().length;
            if (count <= 1) return;
            this.activeIndex = (this.activeIndex + 1) % count;
            if (fromUser) {
                this.restartAutoplay();
            }
        },
        prev(fromUser = false) {
            const count = this.visibleNotices().length;
            if (count <= 1) return;
            this.activeIndex = (this.activeIndex - 1 + count) % count;
            if (fromUser) {
                this.restartAutoplay();
            }
        },
        goTo(index) {
            const count = this.visibleNotices().length;
            if (index < 0 || index >= count) return;
            this.activeIndex = index;
            this.restartAutoplay();
        },
        startAutoplay() {
            this.stopAutoplay();
            if (!this.hasMultiple()) return;
            this.autoplayTimer = setInterval(() => {
                if (!this.isPaused && !this.isPointerDown && !document.hidden && this.hasMultiple()) {
                    this.next(false);
                }
            }, this.autoplayIntervalMs);
        },
        stopAutoplay() {
            if (this.autoplayTimer !== null) {
                clearInterval(this.autoplayTimer);
                this.autoplayTimer = null;
            }
        },
        restartAutoplay() {
            this.startAutoplay();
        },
        pauseAutoplay() {
            this.isPaused = true;
        },
        resumeAutoplay() {
            this.isPaused = false;
        },
        onPointerDown(event) {
            if (!this.hasMultiple()) return;
            if (event.target && event.target.closest('button, a')) return;
            if (event.pointerType === 'mouse' && event.button !== 0) return;

            this.isPointerDown = true;
            this.isDragging = false;
            this.startX = event.clientX;
            this.startY = event.clientY;
            this.dragOffset = 0;
        },
        onPointerMove(event) {
            if (!this.isPointerDown) return;

            const dx = event.clientX - this.startX;
            const dy = event.clientY - this.startY;

            if (!this.isDragging) {
                if (Math.abs(dy) > 10 && Math.abs(dy) > Math.abs(dx)) {
                    this.isPointerDown = false;
                    return;
                }
                if (Math.abs(dx) > 8 && Math.abs(dx) >= Math.abs(dy)) {
                    this.isDragging = true;
                }
            }

            if (this.isDragging) {
                this.dragOffset = dx;
            }
        },
        onPointerUp() {
            if (!this.isPointerDown) return;

            const wasDragging = this.isDragging;
            const delta = this.dragOffset;

            this.isPointerDown = false;
            this.isDragging = false;
            this.dragOffset = 0;

            if (wasDragging && Math.abs(delta) >= 40) {
                if (delta < 0) {
                    this.next(true);
                } else {
                    this.prev(true);
                }
            } else if (wasDragging) {
                this.restartAutoplay();
            }
        },
        trackStyle() {
            const basePercent = -(this.activeIndex * 100);
            if (this.dragOffset !== 0) {
                return `transform: translate3d(calc(${basePercent}% + ${this.dragOffset}px), 0, 0);`;
            }

            return `transform: translate3d(${basePercent}%, 0, 0);`;
        },
        dismiss(notice) {
            if (!notice.is_dismissible) return;
            const key = this.storageKey(notice);
            localStorage.setItem(key, '1');
            this.dismissedKeys = { ...this.dismissedKeys, [key]: true };
            this.clampIndex();
            this.restartAutoplay();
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
                    this.calibrateClock(data?.server_now_ms);
                    this.notices = data.notices;
                    this.syncDismissed();
                    this.clampIndex();
                    this.restartAutoplay();
                    this.startCountdownTicker();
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
    x-on:mouseenter="pauseAutoplay()"
    x-on:mouseleave="resumeAutoplay()"
    x-on:focusin="pauseAutoplay()"
    x-on:focusout="resumeAutoplay()"
    x-on:pointermove.window="onPointerMove($event)"
    x-on:pointerup.window="onPointerUp()"
    x-on:pointercancel.window="onPointerUp()"
    x-show="hasVisibleNotices()"
    x-cloak
    class="{{ $isLoginVariant ? 'mb-3.5' : 'mt-4' }}"
>
    <div
        x-on:pointerdown="onPointerDown($event)"
        x-bind:class="hasMultiple() ? (isDragging ? 'cursor-grabbing select-none' : 'cursor-grab select-none') : ''"
        class="overflow-hidden rounded-2xl touch-pan-y"
        role="region"
        aria-roledescription="carousel"
        aria-label="Active notices"
    >
        <div
            class="flex items-stretch will-change-transform"
            x-bind:class="isDragging ? 'transition-none' : 'transition-transform duration-500 ease-in-out'"
            x-bind:style="trackStyle()"
        >
            <template x-for="notice in visibleNotices()" :key="`${notice.id}-${notice.version}`">
                <div
                    role="status"
                    aria-live="polite"
                    class="{{ $isLoginVariant ? 'w-full shrink-0 flex items-center rounded-2xl border px-4 py-3 sm:px-5' : 'w-full shrink-0 flex items-center rounded-2xl border px-4 py-3.5 shadow-sm backdrop-blur-md sm:px-5' }}"
                    x-bind:class="wrapperClass(notice.style)"
                >
                    <div class="{{ $isLoginVariant ? 'flex w-full items-start justify-between gap-3' : 'flex w-full items-start justify-between gap-3 sm:items-center' }}">
                        <div class="{{ $isLoginVariant ? 'flex min-w-0 flex-1 flex-col gap-1.5' : 'flex min-w-0 flex-1 flex-col gap-2 sm:flex-row sm:items-center sm:gap-3.5' }}">
                            <div class="flex shrink-0 flex-wrap items-center gap-2">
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
                                <span
                                    x-show="hasCountdown(notice)"
                                    class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-slate-900/6 px-2 py-0.5 text-[11px] font-semibold tabular-nums text-slate-700 ring-1 ring-slate-900/12 dark:bg-white/10 dark:text-slate-200 dark:ring-white/15"
                                >
                                    <x-filament::icon icon="heroicon-m-clock" class="h-3 w-3 shrink-0 opacity-75" />
                                    <span x-text="formatCountdown(notice)"></span>
                                </span>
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
    </div>

    <div
        x-show="hasMultiple()"
        class="mt-2 flex items-center justify-between gap-3 {{ $isLoginVariant ? 'rounded-full bg-white/85 px-2.5 py-1 shadow-sm ring-1 ring-slate-900/10 backdrop-blur-md dark:bg-slate-950/80 dark:ring-white/10' : 'px-1' }}"
    >
        <div class="flex items-center gap-1.5">
            <button
                type="button"
                x-on:click="prev(true)"
                title="Previous notice"
                aria-label="Previous notice"
                class="flex h-6 w-6 cursor-pointer items-center justify-center rounded-full border border-slate-300/70 bg-white/80 text-slate-600 transition hover:border-slate-400 hover:bg-white hover:text-slate-900 dark:border-white/12 dark:bg-white/5 dark:text-slate-300 dark:hover:border-white/25 dark:hover:bg-white/10 dark:hover:text-white"
            >
                <x-filament::icon icon="heroicon-m-chevron-left" class="h-3.5 w-3.5" />
            </button>
            <button
                type="button"
                x-on:click="next(true)"
                title="Next notice"
                aria-label="Next notice"
                class="flex h-6 w-6 cursor-pointer items-center justify-center rounded-full border border-slate-300/70 bg-white/80 text-slate-600 transition hover:border-slate-400 hover:bg-white hover:text-slate-900 dark:border-white/12 dark:bg-white/5 dark:text-slate-300 dark:hover:border-white/25 dark:hover:bg-white/10 dark:hover:text-white"
            >
                <x-filament::icon icon="heroicon-m-chevron-right" class="h-3.5 w-3.5" />
            </button>
        </div>

        <div class="flex items-center gap-1.5" role="tablist" aria-label="Choose notice slide">
            <template x-for="(notice, idx) in visibleNotices()" :key="`dot-${notice.id}-${notice.version}`">
                <button
                    type="button"
                    x-on:click="goTo(idx)"
                    x-bind:aria-label="`Show notice ${idx + 1}`"
                    x-bind:aria-selected="activeIndex === idx ? 'true' : 'false'"
                    class="h-1.5 cursor-pointer rounded-full transition-all duration-300 ease-in-out"
                    x-bind:class="activeIndex === idx ? 'w-5 bg-slate-800 dark:bg-white' : 'w-1.5 bg-slate-400/50 hover:bg-slate-500/75 dark:bg-slate-600 dark:hover:bg-slate-400'"
                ></button>
            </template>
        </div>

        <span
            class="text-[11px] font-semibold tabular-nums text-slate-600 dark:text-slate-400"
            x-text="`${activeIndex + 1} / ${visibleNotices().length}`"
        ></span>
    </div>
</div>
