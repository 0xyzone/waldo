@php
    $showItemColumn = $showItemColumn ?? false;
    $totalCount = count($entries);
    $batchCount = collect($entries)->where('scope', 'batch')->count();
    $itemCount = collect($entries)->where('scope', 'item')->count();
@endphp

<div
    x-data="{
        scopeFilter: 'all',
        expandedIds: {},
        expandAll() {
            const next = {};
            @foreach ($entries as $idx => $entry)
                next['{{ $idx }}'] = true;
            @endforeach
            this.expandedIds = next;
        },
        collapseAll() {
            this.expandedIds = {};
        },
        toggle(id) {
            this.expandedIds[id] = !this.expandedIds[id];
        },
    }"
    class="space-y-4"
>
    @if (empty($entries))
        <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500 dark:border-white/15 dark:text-gray-400">
            No action logs recorded yet for this record.
        </div>
    @else
        <div class="flex flex-wrap items-center justify-between gap-2">
            @if ($showItemColumn)
                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        type="button"
                        @click="scopeFilter = 'all'"
                        :class="scopeFilter === 'all'
                            ? 'bg-primary-600 text-white shadow-xs'
                            : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-white/10 dark:text-gray-300 dark:hover:bg-white/15'"
                        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold transition-colors"
                    >
                        <span>All</span>
                        <span class="rounded bg-black/15 px-1.5 py-0.2 text-[10px]">{{ $totalCount }}</span>
                    </button>
                    <button
                        type="button"
                        @click="scopeFilter = 'batch'"
                        :class="scopeFilter === 'batch'
                            ? 'bg-primary-600 text-white shadow-xs'
                            : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-white/10 dark:text-gray-300 dark:hover:bg-white/15'"
                        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold transition-colors"
                    >
                        <span>Batch Only</span>
                        <span class="rounded bg-black/15 px-1.5 py-0.2 text-[10px]">{{ $batchCount }}</span>
                    </button>
                    <button
                        type="button"
                        @click="scopeFilter = 'item'"
                        :class="scopeFilter === 'item'
                            ? 'bg-primary-600 text-white shadow-xs'
                            : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-white/10 dark:text-gray-300 dark:hover:bg-white/15'"
                        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold transition-colors"
                    >
                        <span>Items Only</span>
                        <span class="rounded bg-black/15 px-1.5 py-0.2 text-[10px]">{{ $itemCount }}</span>
                    </button>
                </div>
            @else
                <div class="text-xs text-gray-500 dark:text-gray-400">
                    {{ $totalCount }} {{ $totalCount === 1 ? 'entry' : 'entries' }}
                </div>
            @endif

            <div class="flex items-center gap-3 text-xs font-medium text-gray-600 dark:text-gray-300">
                <button type="button" @click="collapseAll()" class="hover:text-gray-900 dark:hover:text-white transition-colors">
                    Collapse all
                </button>
                <button type="button" @click="expandAll()" class="hover:text-gray-900 dark:hover:text-white transition-colors">
                    Expand all
                </button>
            </div>
        </div>

        <div class="space-y-2.5">
            @foreach ($entries as $idx => $entry)
                @php
                    $status = trim((string) ($entry['status'] ?? $entry['action'] ?? 'updated'));
                    if ($status === '') {
                        $status = trim((string) ($entry['action'] ?? 'updated'));
                    }
                    $statusLower = strtolower($status);
                    $badgeClasses = match (true) {
                        in_array($statusLower, ['created', 'approved', 'completed', 'active', 'released', 'release', 'validated']) => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30',
                        in_array($statusLower, ['deleted', 'rejected', 'terminated', 'suspended', 'cancelled', 'hold', 'on hold']) => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30',
                        in_array($statusLower, ['pending', 'draft', 'resigning this month', 'in office']) => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30',
                        default => 'bg-blue-500/15 text-blue-700 dark:text-blue-300 border-blue-500/30',
                    };

                    $changes = $entry['changes'] ?? null;
                    if (is_string($changes)) {
                        $decoded = json_decode($changes, true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            $changes = $decoded;
                        }
                    }
                    $changesCount = is_array($changes) ? count($changes) : 0;

                    $doneBy = trim((string) ($entry['done_by'] ?? ''));
                    $formattedTime = ! empty($entry['timestamp']) ? $entry['timestamp']->format('M d, Y h:i:s A') : '';
                    $scope = $entry['scope'] ?? 'item';
                @endphp

                <div
                    x-show="scopeFilter === 'all' || scopeFilter === '{{ $scope }}'"
                    class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-2xs dark:border-white/10 dark:bg-gray-900/80"
                >
                    <button
                        type="button"
                        @click="toggle('{{ $idx }}')"
                        class="flex w-full items-center justify-between gap-3 px-4 py-3 text-left transition-colors hover:bg-gray-50/80 dark:hover:bg-white/[0.03]"
                    >
                        <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2 text-xs">
                            <span class="inline-flex shrink-0 items-center rounded-md border px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $badgeClasses }}">
                                {{ ucfirst($status) }}
                            </span>

                            @if ($showItemColumn && filled($entry['item_label'] ?? null))
                                <span class="inline-flex shrink-0 items-center rounded-md border border-gray-200 bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-700 dark:border-white/10 dark:bg-white/5 dark:text-gray-200">
                                    {{ $entry['item_label'] }}
                                </span>
                            @endif

                            <span class="min-w-0 truncate font-bold text-gray-900 dark:text-gray-100">
                                {{ $entry['description'] }}
                            </span>

                            @if ($changesCount > 0)
                                <span class="inline-flex shrink-0 items-center rounded border border-gray-200/80 bg-gray-100 px-1.5 py-0.5 font-mono text-[10px] font-medium text-gray-500 dark:border-gray-700/80 dark:bg-gray-800 dark:text-gray-400">
                                    {{ $changesCount === 1 ? '1 field diff' : "{$changesCount} field diffs" }}
                                </span>
                            @endif

                            @if ($doneBy !== '')
                                <span class="shrink-0 text-[11px] text-gray-500 dark:text-gray-400">
                                    by <strong class="font-semibold text-gray-700 dark:text-gray-300">{{ $doneBy }}</strong>
                                </span>
                            @endif
                        </div>

                        <div class="flex shrink-0 items-center gap-2.5">
                            @if ($formattedTime !== '')
                                <span class="hidden font-mono text-[11px] text-gray-400 dark:text-gray-500 sm:inline">
                                    {{ $formattedTime }}
                                </span>
                            @endif
                            <svg
                                :class="expandedIds['{{ $idx }}'] ? 'rotate-180' : ''"
                                class="h-4 w-4 text-gray-400 transition-transform duration-150"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                    </button>

                    <div
                        x-show="expandedIds['{{ $idx }}']"
                        x-collapse
                        class="border-t border-gray-200/80 bg-gray-50/50 px-4 py-3.5 dark:border-white/10 dark:bg-white/[0.02]"
                    >
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                            <div>
                                <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400">Done By</div>
                                <div class="mt-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 dark:border-white/10 dark:bg-gray-900 dark:text-gray-200">
                                    {{ $doneBy !== '' ? $doneBy : '—' }}
                                </div>
                            </div>
                            <div>
                                <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400">Status Set</div>
                                <div class="mt-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 dark:border-white/10 dark:bg-gray-900 dark:text-gray-200">
                                    {{ ucwords($status) }}
                                </div>
                            </div>
                            <div>
                                <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400">Action Log</div>
                                <div class="mt-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 dark:border-white/10 dark:bg-gray-900 dark:text-gray-200">
                                    {{ $entry['description'] }}
                                </div>
                            </div>
                            <div>
                                <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400">Timestamp</div>
                                <div class="mt-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 font-mono text-xs text-gray-800 dark:border-white/10 dark:bg-gray-900 dark:text-gray-200">
                                    {{ $formattedTime !== '' ? $formattedTime : '—' }}
                                </div>
                            </div>
                        </div>

                        @if ($changesCount > 0)
                            <div class="mt-3">
                                @include('filament.components.action-log-changes-table', [
                                    'changes' => $changes,
                                    'record' => $entry['log_model'] ?? null,
                                ])
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
