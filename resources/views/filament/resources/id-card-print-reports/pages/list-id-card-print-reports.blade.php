<x-filament-panels::page>
    @if ($this->queuedReprintCount > 0)
        <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-amber-300/80 bg-amber-50/90 p-3.5 text-xs text-amber-950 shadow-xs dark:border-amber-500/30 dark:bg-amber-950/30 dark:text-amber-100">
            <div class="flex items-start gap-2.5">
                <div class="mt-0.5 rounded-lg bg-amber-500/20 p-1.5 text-amber-700 dark:text-amber-300">
                    <x-heroicon-m-queue-list class="h-5 w-5" />
                </div>
                <div>
                    <div class="font-bold text-sm">
                        {{ $this->queuedReprintCount }} Employee(s) Held for Next Print Batch
                    </div>
                    <div class="mt-0.5 text-amber-800/90 dark:text-amber-200/80">
                        Includes <strong>{{ $this->queuedDamagedCount }}</strong> Damaged card(s) and <strong>{{ $this->queuedInfoUpdatedCount }}</strong> Promoted / Updated-Info reprint(s). When creating a new batch or opening an active batch, you can pull them in with updated Directory info.
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button
                    type="button"
                    wire:click="mountAction('inspectReprintQueue')"
                    class="rounded-lg border border-amber-400/70 bg-white px-3 py-1.5 text-xs font-semibold text-amber-900 hover:bg-amber-100/70 dark:border-amber-400/30 dark:bg-amber-950/60 dark:text-amber-100 dark:hover:bg-amber-900/60 cursor-pointer"
                >
                    View Queue ({{ $this->queuedReprintCount }})
                </button>
            </div>
        </div>
    @endif

    {{ $this->table }}
</x-filament-panels::page>
