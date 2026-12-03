<x-filament-panels::page>
    @php
        $pageState = $this->getPageState(
            app(\App\Services\ServerMigration\ServerMigrationStateService::class),
            app(\App\Services\ServerMigration\ServerMigrationExportService::class),
        );
        $maintenance = $pageState['maintenance'];
        $pairing = $pageState['pairing'];
        $activeRun = $pageState['activeRun'];
        $runs = $pageState['runs'];
        $localStats = $pageState['localStats'];

        $isRunning = is_array($activeRun) && ($activeRun['status'] ?? '') === 'running';

        $progressPct = 0;
        if (is_array($activeRun)) {
            if (($activeRun['status'] ?? '') === 'completed') {
                $progressPct = 100;
            } elseif (($activeRun['status'] ?? '') === 'running') {
                $totalTables = max(1, (int) ($activeRun['total_tables'] ?? 0));
                $tablesPct = ((int) ($activeRun['tables_done'] ?? 0) / $totalTables) * 55;
                $totalFiles = (int) ($activeRun['total_files'] ?? 0);
                $filesPct = $totalFiles > 0
                    ? (((int) ($activeRun['files_done'] ?? 0) / $totalFiles) * 35)
                    : 35;
                $applyPct = match ($activeRun['phase'] ?? '') {
                    'lock_and_backup' => 5,
                    'pulling_tables' => 5 + $tablesPct,
                    'pulling_files' => 60 + $filesPct,
                    'applying' => 95,
                    default => 2,
                };
                $progressPct = min(99, (int) round($applyPct));
            }
        }
    @endphp

    <div class="space-y-6">
        {{-- Active Maintenance Banner --}}
        @if ($maintenance)
            <div class="rounded-2xl border border-amber-300/80 bg-amber-50/80 p-5 shadow-xs dark:border-amber-500/40 dark:bg-amber-950/25">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-500 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-white">
                                <span class="h-2 w-2 rounded-full bg-white animate-pulse"></span>
                                Migration Maintenance Active
                            </span>
                            <span class="rounded-md bg-white/80 px-2 py-0.5 font-mono text-xs font-semibold text-amber-900 dark:bg-white/10 dark:text-amber-200">
                                Phase: {{ strtoupper((string) ($maintenance['phase'] ?? 'migrating')) }}
                            </span>
                        </div>
                        <p class="text-sm text-amber-950 dark:text-amber-100">
                            All regular users, guest logins, and standard APIs on this server currently receive the custom 503 Maintenance screen. Only active <code class="font-mono text-xs font-semibold">super_admin</code> sessions and emergency bypass links can enter.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <button
                            type="button"
                            wire:click="regenerateBypassLink"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-amber-400/70 bg-white px-3.5 py-2 text-xs font-semibold text-amber-900 shadow-xs transition hover:bg-amber-50 dark:border-amber-500/40 dark:bg-gray-900 dark:text-amber-200 dark:hover:bg-white/10"
                        >
                            <x-filament::icon icon="heroicon-o-key" class="h-4 w-4" />
                            New Bypass Link
                        </button>

                        <button
                            type="button"
                            wire:click="disableMaintenanceMode"
                            wire:confirm="Turn OFF Maintenance Mode on this server and bring it back online for all users?"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-500"
                        >
                            <x-filament::icon icon="heroicon-o-lock-open" class="h-4 w-4" />
                            Turn Off Maintenance Mode
                        </button>
                    </div>
                </div>

                @if (filled($generatedBypassUrl))
                    <div
                        x-data="{ copied: false }"
                        class="mt-4 flex flex-col gap-2 rounded-xl border border-amber-300/70 bg-white/90 p-3 text-xs dark:border-amber-500/30 dark:bg-gray-900/90 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <div class="font-bold text-amber-800 dark:text-amber-300">Super Admin Emergency Bypass URL (save securely):</div>
                            <code class="block truncate font-mono text-xs text-gray-800 dark:text-gray-200">{{ $generatedBypassUrl }}</code>
                        </div>
                        <button
                            type="button"
                            data-copy="{{ $generatedBypassUrl }}"
                            x-on:click="navigator.clipboard?.writeText($el.dataset.copy); copied = true; setTimeout(() => copied = false, 2000);"
                            class="shrink-0 rounded-lg bg-amber-500/15 px-3 py-1.5 font-semibold text-amber-800 transition hover:bg-amber-500/25 dark:text-amber-200"
                            x-text="copied ? 'Copied!' : 'Copy Bypass Link'"
                        ></button>
                    </div>
                @endif
            </div>
        @endif

        {{-- Mode Switcher & Current Instance Overview --}}
        <div class="flex flex-col gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-gray-900 sm:flex-row sm:items-center sm:justify-between">
            <div class="inline-flex rounded-xl bg-gray-100 p-1 dark:bg-white/[0.06]">
                <button
                    type="button"
                    wire:click="setTab('pull')"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs font-bold transition sm:text-sm {{ $activeTab === 'pull' ? 'bg-white text-orange-600 shadow-xs dark:bg-orange-500 dark:text-white' : 'text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white' }}"
                >
                    <x-filament::icon icon="heroicon-o-arrow-down-tray" class="h-4 w-4" />
                    <span>New Server: Pull from Old App</span>
                </button>
                <button
                    type="button"
                    wire:click="setTab('source')"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs font-bold transition sm:text-sm {{ $activeTab === 'source' ? 'bg-white text-orange-600 shadow-xs dark:bg-orange-500 dark:text-white' : 'text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white' }}"
                >
                    <x-filament::icon icon="heroicon-o-server-stack" class="h-4 w-4" />
                    <span>Old Server: Source Pairing & Lock</span>
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-3 text-xs text-gray-600 dark:text-gray-300">
                <span class="rounded-lg bg-gray-100 px-2.5 py-1 font-mono font-semibold dark:bg-white/10">
                    v{{ \App\Services\ChangelogService::getCurrentVersion() }}
                </span>
                <span>{{ $localStats['tables'] }} tables • {{ number_format($localStats['rows']) }} rows ({{ $localStats['db_mb'] }} MB)</span>
                <span>• {{ $localStats['files'] }} storage files ({{ $localStats['files_mb'] }} MB)</span>
            </div>
        </div>

        {{-- TAB 1: NEW SERVER PULL MODE --}}
        @if ($activeTab === 'pull')
            <div class="space-y-6">
                {{-- Live Progress Engine --}}
                @if (is_array($activeRun))
                    <div
                        wire:key="run-progress-{{ $activeRun['id'] }}"
                        data-running="{{ $isRunning ? '1' : '0' }}"
                        x-data="{
                            running: false,
                            init() {
                                if (this.$el.dataset.running === '1') {
                                    this.runLoop();
                                }
                            },
                            async runLoop() {
                                if (this.running) return;
                                this.running = true;
                                try {
                                    while (this.$el.isConnected && this.$el.dataset.running === '1') {
                                        await $wire.stepMigration();
                                        await this.$nextTick();
                                        if (this.$el.dataset.running !== '1') {
                                            break;
                                        }
                                        await new Promise((resolve) => setTimeout(resolve, 120));
                                    }
                                } finally {
                                    this.running = false;
                                }
                            }
                        }"
                        class="rounded-2xl border p-5 shadow-xs {{ ($activeRun['status'] ?? '') === 'completed' ? 'border-emerald-300 bg-emerald-50/50 dark:border-emerald-500/30 dark:bg-emerald-950/20' : (($activeRun['status'] ?? '') === 'failed' ? 'border-rose-300 bg-rose-50/50 dark:border-rose-500/30 dark:bg-rose-950/20' : 'border-orange-300 bg-orange-50/40 dark:border-orange-500/30 dark:bg-orange-950/15') }}"
                    >
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                        {{ $activeRun['id'] }}
                                    </span>
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase {{ ($activeRun['status'] ?? '') === 'completed' ? 'bg-emerald-600 text-white' : (($activeRun['status'] ?? '') === 'failed' ? 'bg-rose-600 text-white' : 'bg-orange-500 text-white') }}">
                                        {{ strtoupper((string) ($activeRun['phase'] ?? $activeRun['status'])) }}
                                    </span>
                                </div>
                                <h3 class="mt-1 text-base font-extrabold text-gray-950 dark:text-white">
                                    @if (($activeRun['status'] ?? '') === 'completed')
                                        Migration Completed Successfully
                                    @elseif (($activeRun['status'] ?? '') === 'failed')
                                        Migration Stopped — Live Target Data Protected
                                    @else
                                        Transferring Data & Files from {{ $activeRun['source_url'] }}…
                                    @endif
                                </h3>
                            </div>

                            <div class="text-right font-mono text-2xl font-black text-orange-600 dark:text-orange-400">
                                {{ $progressPct }}%
                            </div>
                        </div>

                        <div class="mt-3 h-3 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-white/10">
                            <div
                                class="h-full rounded-full transition-all duration-300 {{ ($activeRun['status'] ?? '') === 'failed' ? 'bg-rose-500' : (($activeRun['status'] ?? '') === 'completed' ? 'bg-emerald-500' : 'bg-gradient-to-r from-orange-500 to-amber-500') }}"
                                style="width: {{ $progressPct }}%"
                            ></div>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-3 text-xs sm:grid-cols-4">
                            <div class="rounded-xl bg-white/80 p-3 dark:bg-gray-900/70">
                                <div class="text-gray-500 dark:text-gray-400">Tables Verified</div>
                                <div class="mt-1 font-mono text-sm font-bold text-gray-900 dark:text-white">
                                    {{ $activeRun['tables_done'] ?? 0 }} / {{ $activeRun['total_tables'] ?? 0 }}
                                </div>
                            </div>
                            <div class="rounded-xl bg-white/80 p-3 dark:bg-gray-900/70">
                                <div class="text-gray-500 dark:text-gray-400">Rows Staged</div>
                                <div class="mt-1 font-mono text-sm font-bold text-gray-900 dark:text-white">
                                    {{ number_format((int) ($activeRun['rows_done'] ?? 0)) }} / {{ number_format((int) ($activeRun['total_rows'] ?? 0)) }}
                                </div>
                            </div>
                            <div class="rounded-xl bg-white/80 p-3 dark:bg-gray-900/70">
                                <div class="text-gray-500 dark:text-gray-400">Files Verified</div>
                                <div class="mt-1 font-mono text-sm font-bold text-gray-900 dark:text-white">
                                    {{ $activeRun['files_done'] ?? 0 }} / {{ $activeRun['total_files'] ?? 0 }}
                                </div>
                            </div>
                            <div class="rounded-xl bg-white/80 p-3 dark:bg-gray-900/70">
                                <div class="text-gray-500 dark:text-gray-400">Volume Transferred</div>
                                <div class="mt-1 font-mono text-sm font-bold text-gray-900 dark:text-white">
                                    {{ round(((int) ($activeRun['bytes_done'] ?? 0)) / 1048576, 2) }} MB
                                </div>
                            </div>
                        </div>

                        @if (filled($activeRun['error'] ?? null))
                            <div class="mt-3 rounded-xl border border-rose-300 bg-rose-100/70 p-3 text-xs text-rose-900 dark:border-rose-500/40 dark:bg-rose-950/50 dark:text-rose-200">
                                {{ $activeRun['error'] }}
                            </div>
                        @endif

                        @if (($activeRun['status'] ?? '') === 'completed' && ($activeRun['relogin_required'] ?? false))
                            <div class="mt-3 rounded-xl border border-sky-300 bg-sky-50 p-3 text-xs text-sky-900 dark:border-sky-500/30 dark:bg-sky-950/30 dark:text-sky-200">
                                Your previous setup user was replaced by the migrated user directory. Please <a href="{{ url('/kamkaj/login') }}" class="font-bold underline">sign in again</a> using your migrated <code class="font-mono">super_admin</code> credentials.
                            </div>
                        @endif

                        @if (! empty($activeRun['logs']))
                            <div class="mt-4 max-h-44 overflow-y-auto rounded-xl bg-gray-950 p-3 font-mono text-[11px] leading-relaxed text-gray-200">
                                @foreach (array_reverse($activeRun['logs']) as $entry)
                                    <div class="{{ ($entry['level'] ?? 'info') === 'error' ? 'text-rose-400' : (($entry['level'] ?? 'info') === 'warning' ? 'text-amber-300' : 'text-emerald-300') }}">
                                        <span class="text-gray-500">[{{ $entry['at'] ?? '' }}]</span> {{ $entry['message'] ?? '' }}
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Step 1: Connect & Configure Pull --}}
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <h3 class="text-base font-bold text-gray-950 dark:text-white">Step 1 — Connect to Old Production Server</h3>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Generate a pairing token on the Old Server (<span class="font-semibold">Source Mode</span> tab or <code class="font-mono">php artisan server-migration:pair</code>), paste it below, and inspect schema parity before transferring.
                    </p>

                    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Old Server Base URL</label>
                            <input
                                type="url"
                                wire:model="sourceUrl"
                                @disabled($isRunning)
                                placeholder="https://old-waldo.example.com"
                                class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-sm shadow-xs focus:border-orange-500 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                            />
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Pairing Token (from Old Server)</label>
                            <input
                                type="text"
                                wire:model="sourceToken"
                                @disabled($isRunning)
                                placeholder="waldo-mig-..."
                                class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 font-mono text-sm shadow-xs focus:border-orange-500 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                            />
                        </div>

                        <div class="lg:col-span-2">
                            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">New Server Public URL (for Old App post-migration redirect button)</label>
                            <input
                                type="url"
                                wire:model="targetPublicUrl"
                                @disabled($isRunning)
                                placeholder="https://new-waldo.example.com"
                                class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-sm shadow-xs focus:border-orange-500 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                            />
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <label class="flex items-center gap-2.5 rounded-xl border border-gray-200 p-3 text-xs dark:border-white/10">
                            <input type="checkbox" wire:model="includeFiles" @disabled($isRunning) class="rounded border-gray-300 text-orange-500 focus:ring-orange-500" />
                            <span class="font-medium text-gray-700 dark:text-gray-200">Transfer public, private &amp; Google files</span>
                        </label>

                        <label class="flex items-center gap-2.5 rounded-xl border border-gray-200 p-3 text-xs dark:border-white/10">
                            <input type="checkbox" wire:model="includeSessions" @disabled($isRunning) class="rounded border-gray-300 text-orange-500 focus:ring-orange-500" />
                            <span class="font-medium text-gray-700 dark:text-gray-200">Include active login sessions</span>
                        </label>

                        <label class="flex items-center gap-2.5 rounded-xl border border-gray-200 p-3 text-xs dark:border-white/10">
                            <input type="checkbox" wire:model="showLinkOnOldApp" @disabled($isRunning) class="rounded border-gray-300 text-orange-500 focus:ring-orange-500" />
                            <span class="font-medium text-gray-700 dark:text-gray-200">Show "Open New Portal" on Old App</span>
                        </label>

                        <label class="flex items-center gap-2.5 rounded-xl border border-gray-200 p-3 text-xs dark:border-white/10">
                            <input type="checkbox" wire:model="verifySsl" @disabled($isRunning) class="rounded border-gray-300 text-orange-500 focus:ring-orange-500" />
                            <span class="font-medium text-gray-700 dark:text-gray-200">Verify SSL certificate</span>
                        </label>
                    </div>

                    @if (filled($inspectionError))
                        <div class="mt-4 rounded-xl border border-rose-300 bg-rose-50 p-3 text-xs text-rose-800 dark:border-rose-500/40 dark:bg-rose-950/30 dark:text-rose-200">
                            {{ $inspectionError }}
                        </div>
                    @endif

                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <button
                            type="button"
                            wire:click="inspectSourceServer"
                            wire:loading.attr="disabled"
                            @disabled($isRunning)
                            class="inline-flex items-center gap-2 rounded-xl bg-gray-900 px-4 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-gray-800 disabled:opacity-50 dark:bg-white dark:text-gray-900 dark:hover:bg-gray-100"
                        >
                            <x-filament::icon icon="heroicon-o-magnifying-glass" class="h-4 w-4" />
                            <span>Inspect &amp; Check Parity</span>
                        </button>
                    </div>
                </div>

                {{-- Step 2: Pre-Flight Inspection Report --}}
                @if (is_array($inspectionResult))
                    @php
                        $manifest = $inspectionResult['manifest'];
                        $parity = $inspectionResult['parity'];
                    @endphp
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-base font-bold text-gray-950 dark:text-white">Step 2 — Pre-Flight Parity &amp; Safety Check</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    Old App v{{ $manifest['app']['version'] ?? '?' }} ({{ $manifest['totals']['tables'] ?? 0 }} tables, {{ number_format((int) ($manifest['totals']['rows'] ?? 0)) }} rows, {{ $manifest['totals']['files'] ?? 0 }} files / {{ round(((int) ($manifest['totals']['file_bytes'] ?? 0)) / 1048576, 2) }} MB)
                                </p>
                            </div>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold {{ ($parity['can_proceed'] ?? false) ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' : 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-200' }}">
                                {{ ($parity['can_proceed'] ?? false) ? 'Ready to Migrate' : 'Schema Mismatch Blocked' }}
                            </span>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 text-xs">
                            <div class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
                                <div class="font-semibold text-gray-500 dark:text-gray-400">Schema Migrations</div>
                                <div class="mt-1 font-bold {{ ($parity['can_proceed'] ?? false) ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                    @if ($parity['schema_exact_match'] ?? false)
                                        Exact Match
                                    @elseif ($parity['can_proceed'] ?? false)
                                        Compatible (Target has {{ count($parity['extra_migrations_on_target'] ?? []) }} newer)
                                    @else
                                        Missing {{ count($parity['missing_tables'] ?? []) }} table(s)
                                    @endif
                                </div>
                            </div>

                            <div class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
                                <div class="font-semibold text-gray-500 dark:text-gray-400">APP_KEY Parity</div>
                                <div class="mt-1 font-bold {{ ($parity['app_key_matches'] ?? false) ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                    {{ ($parity['app_key_matches'] ?? false) ? 'Matches Old Server' : 'Differs (Re-login required)' }}
                                </div>
                            </div>

                            <div class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
                                <div class="font-semibold text-gray-500 dark:text-gray-400">Public Storage Link</div>
                                <div class="mt-1 font-bold {{ ($parity['storage_link_ok'] ?? false) ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                    {{ ($parity['storage_link_ok'] ?? false) ? 'Linked' : 'Run php artisan storage:link' }}
                                </div>
                            </div>

                            <div class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
                                <div class="font-semibold text-gray-500 dark:text-gray-400">ZipArchive Extension</div>
                                <div class="mt-1 font-bold {{ ($parity['zip_archive_ok'] ?? false) ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                    {{ ($parity['zip_archive_ok'] ?? false) ? 'Available (Rollback Ready)' : 'Missing PHP ZipArchive' }}
                                </div>
                            </div>
                        </div>

                        @if (! ($parity['app_key_matches'] ?? false) && $includeSessions)
                            <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 dark:border-amber-500/30 dark:bg-amber-950/30 dark:text-amber-200">
                                Note: Your <code class="font-mono font-semibold">APP_KEY</code> on the New Server differs from the Old Server. Copy <code class="font-mono font-semibold">APP_KEY</code> from the Old Server's <code class="font-mono">.env</code> if you want users' existing browser cookies to remain valid without signing in again.
                            </div>
                        @endif

                        @if ($parity['can_proceed'] ?? false)
                            <div class="mt-4 space-y-3 border-t border-gray-100 pt-4 dark:border-white/10">
                                <label class="flex items-start gap-2.5 text-xs text-gray-700 dark:text-gray-300">
                                    <input type="checkbox" wire:model="confirmReplace" @disabled($isRunning) class="mt-0.5 rounded border-gray-300 text-orange-500 focus:ring-orange-500" />
                                    <span>
                                        I understand this will lock the Old App into Maintenance Mode, create an automatic local rollback snapshot of this New Server, and cleanly replace all tables and files here with Old App data.
                                    </span>
                                </label>

                                <button
                                    type="button"
                                    wire:click="startMigrationPull"
                                    @disabled($isRunning)
                                    class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 px-5 py-2.5 text-sm font-bold text-white shadow-md transition hover:brightness-105 disabled:opacity-50"
                                >
                                    <x-filament::icon icon="heroicon-o-play" class="h-4 w-4" />
                                    <span>Lock Old App &amp; Start Migration Pull</span>
                                </button>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Rollback & History --}}
                @if (! empty($runs))
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                        <h3 class="text-base font-bold text-gray-950 dark:text-white">Migration Runs &amp; Pre-Migration Rollback Snapshots</h3>
                        <div class="mt-3 divide-y divide-gray-100 dark:divide-white/10">
                            @foreach ($runs as $run)
                                <div class="flex flex-col gap-2 py-3 text-xs sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono font-bold text-gray-900 dark:text-white">{{ $run['id'] }}</span>
                                            <span class="rounded-full px-2 py-0.5 text-[11px] font-bold uppercase {{ ($run['status'] ?? '') === 'completed' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' : (($run['status'] ?? '') === 'failed' ? 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-200' : 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-200') }}">
                                                {{ $run['status'] }}
                                            </span>
                                        </div>
                                        <div class="mt-0.5 text-gray-500 dark:text-gray-400">
                                            Source: {{ $run['source_url'] ?? '—' }} • {{ $run['rows_done'] ?? 0 }} rows • {{ $run['files_done'] ?? 0 }} files • {{ $run['created_at'] ?? '' }}
                                        </div>
                                    </div>

                                    @if (($run['has_rollback'] ?? false) && ! $isRunning)
                                        <button
                                            type="button"
                                            wire:click="triggerRollback('{{ $run['id'] }}')"
                                            wire:confirm="Restore this server back to the exact pre-migration rollback snapshot saved before run {{ $run['id'] }}?"
                                            class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-950/30 dark:text-amber-200"
                                        >
                                            <x-filament::icon icon="heroicon-o-arrow-uturn-left" class="h-3.5 w-3.5" />
                                            Restore Rollback Snapshot
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- TAB 2: OLD SERVER SOURCE PAIRING & MAINTENANCE CONTROL --}}
        @if ($activeTab === 'source')
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <h3 class="text-base font-bold text-gray-950 dark:text-white">Source Pairing Token (Use on Old Server)</h3>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Generate a time-limited token so your freshly installed New Server can securely pull all tables and storage files over HTTPS. Zero data is altered on this server.
                    </p>

                    <div class="mt-4 flex flex-wrap items-end gap-3">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Token Lifetime</label>
                            <select
                                wire:model="pairingTtlMinutes"
                                class="h-10 rounded-xl border border-gray-300 bg-white px-3 text-sm dark:border-white/15 dark:bg-gray-800 dark:text-white"
                            >
                                <option value="30">30 Minutes</option>
                                <option value="60">1 Hour</option>
                                <option value="120">2 Hours</option>
                                <option value="360">6 Hours</option>
                                <option value="1440">24 Hours</option>
                            </select>
                        </div>

                        <button
                            type="button"
                            wire:click="generatePairingToken"
                            class="inline-flex h-10 items-center gap-2 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 px-4 text-xs font-bold text-white shadow-xs transition hover:brightness-105"
                        >
                            <x-filament::icon icon="heroicon-o-key" class="h-4 w-4" />
                            <span>Generate Pairing Token</span>
                        </button>

                        @if ($pairing)
                            <button
                                type="button"
                                wire:click="revokePairingToken"
                                class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-rose-300 px-3 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:border-rose-500/30 dark:text-rose-300 dark:hover:bg-rose-950/30"
                            >
                                Revoke Token
                            </button>
                        @endif
                    </div>

                    @if ($pairing && ! filled($generatedPairingToken))
                        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs text-emerald-900 dark:border-emerald-500/30 dark:bg-emerald-950/25 dark:text-emerald-200">
                            Active token: <code class="font-mono font-bold">{{ $pairing['token_prefix'] }}</code> • Expires {{ $pairing['expires_at'] }}. (Generate a new token if you didn't save the full secret.)
                        </div>
                    @endif

                    @if (filled($generatedPairingToken))
                        <div
                            x-data="{ copiedToken: false, copiedCli: false }"
                            class="mt-4 space-y-3 rounded-xl border border-orange-300 bg-orange-50/70 p-4 text-xs dark:border-orange-500/40 dark:bg-orange-950/25"
                        >
                            <div>
                                <div class="font-bold text-orange-900 dark:text-orange-200">Old Server URL:</div>
                                <code class="font-mono text-gray-900 dark:text-white">{{ url('/') }}</code>
                            </div>

                            <div>
                                <div class="font-bold text-orange-900 dark:text-orange-200">One-Time Pairing Token (expires {{ $generatedPairingExpiresAt }}):</div>
                                <div class="mt-1 flex items-center gap-2">
                                    <code class="flex-1 break-all rounded-lg bg-white px-2.5 py-1.5 font-mono font-bold text-gray-900 dark:bg-gray-900 dark:text-white">{{ $generatedPairingToken }}</code>
                                    <button
                                        type="button"
                                        data-copy="{{ $generatedPairingToken }}"
                                        x-on:click="navigator.clipboard?.writeText($el.dataset.copy); copiedToken = true; setTimeout(() => copiedToken = false, 2000);"
                                        class="rounded-lg bg-orange-500 px-3 py-1.5 font-bold text-white"
                                        x-text="copiedToken ? 'Copied' : 'Copy'"
                                    ></button>
                                </div>
                            </div>

                            <div>
                                <div class="font-bold text-orange-900 dark:text-orange-200">Headless CLI Pull Command (for New Server terminal):</div>
                                <div class="mt-1 flex items-center gap-2">
                                    <code class="flex-1 break-all rounded-lg bg-gray-950 px-2.5 py-1.5 font-mono text-[11px] text-emerald-300">php artisan server-migration:pull {{ url('/') }} {{ $generatedPairingToken }}</code>
                                    <button
                                        type="button"
                                        data-copy="php artisan server-migration:pull {{ url('/') }} {{ $generatedPairingToken }}"
                                        x-on:click="navigator.clipboard?.writeText($el.dataset.copy); copiedCli = true; setTimeout(() => copiedCli = false, 2000);"
                                        class="rounded-lg bg-gray-800 px-3 py-1.5 font-bold text-white"
                                        x-text="copiedCli ? 'Copied' : 'Copy'"
                                    ></button>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <h3 class="text-base font-bold text-gray-950 dark:text-white">Maintenance Page &amp; Post-Migration Redirect</h3>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Automatically activated when the New Server pulls data, or control it manually here anytime.
                    </p>

                    <div class="mt-4 space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">New Server Portal URL (Optional)</label>
                            <input
                                type="url"
                                wire:model="maintenanceNewAppUrl"
                                placeholder="https://new-waldo.example.com"
                                class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-sm dark:border-white/15 dark:bg-gray-800 dark:text-white"
                            />
                        </div>

                        <label class="flex items-center gap-2 text-xs text-gray-700 dark:text-gray-200">
                            <input type="checkbox" wire:model="maintenanceShowNewAppLink" class="rounded border-gray-300 text-orange-500 focus:ring-orange-500" />
                            <span>Show "Open New Portal" button on Maintenance Page once migration completes</span>
                        </label>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Custom Notice Message (Optional)</label>
                            <textarea
                                wire:model="maintenanceMessage"
                                rows="2"
                                placeholder="Leave blank for default Server Migration notice..."
                                class="w-full rounded-xl border border-gray-300 bg-white p-2.5 text-sm dark:border-white/15 dark:bg-gray-800 dark:text-white"
                            ></textarea>
                        </div>

                        <div class="flex flex-wrap gap-2 pt-1">
                            @if ($maintenance)
                                <button
                                    type="button"
                                    wire:click="saveMaintenanceSettings"
                                    class="rounded-xl bg-gray-900 px-4 py-2 text-xs font-bold text-white transition hover:bg-gray-800 dark:bg-white dark:text-gray-900"
                                >
                                    Update Maintenance Message
                                </button>
                            @else
                                <button
                                    type="button"
                                    wire:click="enableManualMaintenance"
                                    wire:confirm="Enable Migration Maintenance Mode on this server now? All non-super_admin users will see the 503 Maintenance screen."
                                    class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-amber-500"
                                >
                                    Enable Maintenance Lock Now
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
