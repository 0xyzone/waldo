<x-filament-panels::page>
    <div class="space-y-6">
        <form wire:submit="save" class="space-y-6">
            {{ $this->form }}

            @if ($this->canShield('save'))
                <div class="flex items-center justify-end gap-3">
                    <x-filament::button type="submit" icon="heroicon-m-check">
                        Save Loyalty Bonus Settings
                    </x-filament::button>
                </div>
            @endif
        </form>

        @php
            $logs = $this->actionLogs;
            $tz = config('app.timezone', 'Asia/Kathmandu');
        @endphp

        <div x-data="{ sectionOpen: true }"
            class="fi-section rounded-xl border border-gray-200 bg-white shadow-xs dark:border-white/10 dark:bg-gray-900">
            <button type="button"
                x-on:click="sectionOpen = !sectionOpen"
                class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left cursor-pointer">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-300">
                        <x-filament::icon icon="heroicon-o-clock" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Action Log History</h3>
                            <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-700 dark:bg-white/10 dark:text-gray-300">
                                {{ $logs->count() }}
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            Automated history of Loyalty Bonus split percentage and hold duration updates.
                        </p>
                    </div>
                </div>

                <x-filament::icon
                    icon="heroicon-m-chevron-down"
                    class="h-4 w-4 shrink-0 text-gray-400 transition-transform duration-200"
                    x-bind:class="sectionOpen ? 'rotate-180' : ''"
                />
            </button>

            <div x-show="sectionOpen" x-collapse class="border-t border-gray-200 px-5 py-4 dark:border-white/10">
                @if ($logs->isEmpty())
                    <div class="rounded-lg border border-dashed border-gray-200 px-4 py-6 text-center text-xs text-gray-500 dark:border-white/10 dark:text-gray-400">
                        No Loyalty Bonus setting changes recorded yet. Save updated values above to begin tracking history.
                    </div>
                @else
                    <div class="space-y-2.5">
                        @foreach ($logs as $log)
                            @php
                                $actionLower = strtolower((string) ($log->action ?? 'updated'));
                                $badgeClasses = match ($actionLower) {
                                    'created' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30',
                                    'deleted' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30',
                                    default => 'bg-blue-500/15 text-blue-700 dark:text-blue-300 border-blue-500/30',
                                };
                                $changesCount = is_array($log->changes) ? count($log->changes) : 0;
                                $settingLabel = $this->getSettingLabel((string) $log->actionable_id);
                                $formattedTime = $log->created_at?->copy()->timezone($tz)->format('M d, Y h:i:s A') ?? '';
                            @endphp
                            <div wire:key="lbs-setting-log-{{ $log->id }}"
                                x-data="{ open: false }"
                                class="rounded-xl border border-gray-200/90 bg-gray-50/60 dark:border-white/10 dark:bg-white/[0.02]">
                                <button type="button"
                                    x-on:click="open = !open"
                                    class="flex w-full flex-wrap items-center justify-between gap-x-3 gap-y-1.5 px-3.5 py-2.5 text-left text-xs cursor-pointer">
                                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                                        <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $badgeClasses }}">
                                            {{ ucfirst($actionLower) }}
                                        </span>
                                        <span class="inline-flex items-center rounded-md bg-orange-500/10 px-2 py-0.5 text-[10px] font-semibold text-orange-700 ring-1 ring-orange-500/20 dark:bg-orange-500/15 dark:text-orange-300">
                                            {{ $settingLabel }}
                                        </span>
                                        <span class="font-semibold text-gray-900 dark:text-gray-100 truncate max-w-md">
                                            {{ $log->action_description ?: 'Setting updated' }}
                                        </span>
                                        @if ($changesCount > 0)
                                            <span class="inline-flex items-center rounded border border-gray-200/80 bg-gray-100 px-1.5 py-0.5 font-mono text-[10px] font-medium text-gray-500 dark:border-gray-700/80 dark:bg-gray-800 dark:text-gray-400">
                                                {{ $changesCount === 1 ? '1 field diff' : "{$changesCount} field diffs" }}
                                            </span>
                                        @endif
                                        <span class="text-[11px] text-gray-500 dark:text-gray-400">
                                            by <strong class="font-semibold text-gray-700 dark:text-gray-300">{{ $log->user_name ?: 'System' }}</strong>
                                        </span>
                                    </div>

                                    <div class="ml-auto flex items-center gap-2 shrink-0">
                                        @if ($formattedTime !== '')
                                            <span class="font-mono text-[11px] text-gray-400 dark:text-gray-500">
                                                {{ $formattedTime }}
                                            </span>
                                        @endif
                                        <x-filament::icon
                                            icon="heroicon-m-chevron-down"
                                            class="h-3.5 w-3.5 text-gray-400 transition-transform duration-150"
                                            x-bind:class="open ? 'rotate-180' : ''"
                                        />
                                    </div>
                                </button>

                                <div x-show="open" x-collapse x-cloak class="border-t border-gray-200/80 px-3.5 pb-3 pt-2 dark:border-white/10">
                                    @include('filament.components.action-log-changes-table', [
                                        'record' => $log,
                                        'changes' => $log->changes,
                                    ])
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
