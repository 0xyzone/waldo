@php
    $flagPath = \App\Console\Commands\DeployMaintenanceCommand::flagPath();
    $initialPayload = null;
    if (file_exists($flagPath)) {
        $decoded = json_decode((string) @file_get_contents($flagPath), true);
        if (is_array($decoded) && ! empty($decoded['active'])) {
            $initialPayload = $decoded;
        }
    }
    $initialActive = $initialPayload !== null;
    $initialMessage = $initialPayload['message'] ?? 'Deploying a new update to Waldo. Please wait...';
@endphp

<div
    id="waldo-deploy-maintenance-wall"
    x-data="{
        active: @js($initialActive),
        reloading: false,
        message: @js($initialMessage),
        pollTimer: null,
        init() {
            this.bindEcho();
            if (this.active) {
                this.startPolling();
            }
        },
        bindEcho() {
            const attach = () => {
                if (!window.Echo) return false;
                window.Echo.channel('system.maintenance')
                    .listen('.DeployMaintenanceUpdated', (e) => {
                        if (e && e.active) {
                            this.reloading = false;
                            this.message = e.message || 'Deploying a new update to Waldo. Please wait...';
                            this.active = true;
                            this.startPolling();
                        } else {
                            this.stopPolling();
                            this.reloading = true;
                            this.message = 'Update complete! Reloading...';
                            setTimeout(() => window.location.reload(), 700);
                        }
                    });
                return true;
            };

            if (!attach()) {
                let attempts = 0;
                const timer = setInterval(() => {
                    attempts++;
                    if (attach() || attempts > 30) {
                        clearInterval(timer);
                    }
                }, 500);
            }
        },
        startPolling() {
            if (this.pollTimer) return;
            this.pollTimer = setInterval(async () => {
                if (!this.active) return;
                try {
                    const res = await fetch('/deploy-maintenance-status', {
                        headers: { 'Accept': 'application/json' },
                        cache: 'no-store',
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data && data.active === false) {
                        this.stopPolling();
                        this.reloading = true;
                        this.message = 'Update complete! Reloading...';
                        setTimeout(() => window.location.reload(), 700);
                    }
                } catch (_) {
                    // Server may be mid-optimize; keep waiting
                }
            }, 4000);
        },
        stopPolling() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
        }
    }"
    x-cloak
    x-show="active || reloading"
    x-transition.opacity.duration.200ms
    role="dialog"
    aria-modal="true"
    aria-live="assertive"
    class="fixed inset-0 z-[99999] flex items-center justify-center bg-slate-950/85 p-6 backdrop-blur-xl select-none"
>
    <div class="relative w-full max-w-md overflow-hidden rounded-3xl border border-white/15 bg-slate-900/90 p-8 text-center shadow-2xl ring-1 ring-orange-500/20">
        <div class="pointer-events-none absolute -right-12 -top-12 h-36 w-36 rounded-full bg-orange-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-12 -left-12 h-36 w-36 rounded-full bg-amber-500/15 blur-3xl"></div>

        <div class="relative mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl border border-orange-500/30 bg-orange-500/15 text-orange-400 shadow-lg shadow-orange-500/20">
            <svg x-show="!reloading" class="h-8 w-8 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
            </svg>
            <svg x-show="reloading" x-cloak class="h-8 w-8 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </div>

        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-orange-400">
            <span x-text="reloading ? 'Deployment Complete' : 'Under Maintenance'"></span>
        </p>

        <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-white">
            <span x-text="reloading ? 'Waldo is Ready' : 'Updating Waldo'"></span>
        </h2>

        <p class="mt-2.5 text-sm leading-relaxed text-slate-300" x-text="message"></p>

        <div class="mt-6 inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3.5 py-1.5 text-xs font-medium text-slate-300">
            <span class="h-2 w-2 rounded-full" :class="reloading ? 'bg-emerald-400' : 'bg-orange-400 animate-ping'"></span>
            <span x-text="reloading ? 'Refreshing your workspace...' : 'This screen will refresh automatically'"></span>
        </div>
    </div>
</div>
