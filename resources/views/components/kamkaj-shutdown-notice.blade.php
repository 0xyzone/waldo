<div
    x-data="{
        dismissed: localStorage.getItem('waldo_kamkaj_shutdown_cancelled_dismissed') === '1',
        dismiss() {
            this.dismissed = true;
            localStorage.setItem('waldo_kamkaj_shutdown_cancelled_dismissed', '1');
        }
    }"
    x-cloak
    x-show="!dismissed"
    x-transition.opacity.duration.200ms
    role="status"
    aria-live="polite"
    class="mt-4 mb-2 rounded-2xl border border-emerald-500/35 bg-gradient-to-r from-emerald-500/12 via-teal-500/8 to-transparent px-4 py-3.5 shadow-sm backdrop-blur-md dark:border-emerald-400/25 dark:from-emerald-500/15 dark:via-teal-500/10 dark:to-slate-900/40 sm:px-5"
>
    <div class="flex items-start justify-between gap-3 sm:items-center">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3.5 min-w-0">
            <div class="flex items-center gap-2.5 shrink-0">
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-600 ring-1 ring-emerald-500/30 dark:bg-emerald-400/15 dark:text-emerald-300 dark:ring-emerald-400/30">
                    <x-filament::icon icon="heroicon-m-sparkles" class="h-4 w-4" />
                </span>
                <span class="inline-flex items-center rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-700 ring-1 ring-emerald-500/30 dark:bg-emerald-400/15 dark:text-emerald-300 dark:ring-emerald-400/30">
                    Update
                </span>
            </div>

            <p class="text-xs sm:text-sm leading-relaxed text-slate-800 dark:text-slate-200">
                <strong class="font-bold text-slate-950 dark:text-white">Good news! Kamkaj is staying</strong> —
                the planned January 2027 shutdown has been cancelled, and you can continue using all features as usual.
            </p>
        </div>

        <button
            type="button"
            x-on:click="dismiss()"
            title="Dismiss notice"
            aria-label="Dismiss notice"
            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-emerald-500/15 hover:text-emerald-700 dark:text-slate-400 dark:hover:bg-emerald-400/15 dark:hover:text-emerald-300 cursor-pointer"
        >
            <x-filament::icon icon="heroicon-m-x-mark" class="h-4 w-4" />
        </button>
    </div>
</div>
