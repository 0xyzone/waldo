@php
    /** @var \App\Models\EmployeeContract $record */
    $record = $getRecord();
    $currentYmd = $record->{$dateColumn}?->format('Y-m-d');
    $formattedDate = $record->formatMilestoneDate($prefix);
    $actorName = $record->{$byRelation}?->name;
    $todayYmd = now()->toDateString();

    $onToggleClasses = \Illuminate\Support\Arr::toCssClasses([
        'fi-toggle fi-toggle-on',
        ...\Filament\Support\get_component_color_classes(\Filament\Support\View\Components\ToggleComponent::class, $activeColor),
    ]);
    $offToggleClasses = \Illuminate\Support\Arr::toCssClasses([
        'fi-toggle fi-toggle-off',
        ...\Filament\Support\get_component_color_classes(\Filament\Support\View\Components\ToggleComponent::class, 'gray'),
    ]);

    $chipClasses = match ($activeColor) {
        'warning' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-500/30 hover:bg-amber-100/80 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-400/30 dark:hover:bg-amber-500/25',
        'primary' => 'bg-orange-50 text-orange-700 ring-1 ring-orange-500/30 hover:bg-orange-100/80 dark:bg-orange-500/15 dark:text-orange-300 dark:ring-orange-400/30 dark:hover:bg-orange-500/25',
        'success' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-500/30 hover:bg-emerald-100/80 dark:bg-emerald-500/15 dark:text-emerald-300 dark:ring-emerald-400/30 dark:hover:bg-emerald-500/25',
        default => 'bg-gray-100 text-gray-700 ring-1 ring-gray-300/70 hover:bg-gray-200 dark:bg-white/10 dark:text-gray-200 dark:ring-white/15',
    };
@endphp

@include('filament.tables.columns.contract-milestone-cell-script')

@if (! $canEdit)
    <div @class([
        'py-0.5',
        'flex items-center justify-between gap-2 py-1.5' => $showLabel ?? false,
    ])>
        @if ($showLabel ?? false)
            <div class="min-w-0">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    {{ $label }}
                </div>
                @if (filled($formattedDate) && filled($actorName))
                    <div class="truncate text-[11px] text-gray-500 dark:text-gray-400">
                        by {{ $actorName }}
                    </div>
                @endif
            </div>
        @endif
        <div @class(['shrink-0' => $showLabel ?? false])>
            @if (filled($formattedDate))
                <span class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-semibold tabular-nums {{ $chipClasses }}">
                    {{ $formattedDate }}
                </span>
                @if (! ($showLabel ?? false) && filled($actorName))
                    <div class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                        by {{ $actorName }}
                    </div>
                @endif
            @else
                <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-500 ring-1 ring-gray-300/60 dark:bg-white/[0.06] dark:text-gray-400 dark:ring-white/10">
                    Pending
                </span>
            @endif
        </div>
    </div>
@else
    <div
        wire:key="milestone-{{ $record->id }}-{{ $prefix }}"
        x-data="window.WaldoContractMilestoneCell({
            recordId: {{ $record->id }},
            prefix: @js($prefix),
            canEdit: true,
            todayYmd: @js($todayYmd),
            savedYmd: @js($currentYmd),
            savedLabel: @js($formattedDate),
            actorName: @js($actorName),
        })"
        x-on:click.outside="handleClickOutside($event)"
        x-on:keydown.esc.window="handleEscape($event)"
        x-on:contract-milestone-cell-open.window="if ($event.detail.key !== cellKey) { cancelInline(); }"
        @class([
            'py-0.5',
            'flex flex-wrap items-center justify-between gap-2 py-1.5' => $showLabel ?? false,
        ])
    >
        @if ($showLabel ?? false)
            <div class="min-w-0 flex-1">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    {{ $label }}
                </div>
                <div
                    x-cloak
                    x-show="!saving && mode === 'idle' && savedYmd && actorName"
                    x-text="actorName ? ('by ' + actorName) : ''"
                    class="truncate text-[11px] text-gray-500 dark:text-gray-400"
                ></div>
            </div>
        @endif
        <div @class(['shrink-0 flex flex-col items-end' => $showLabel ?? false])>
        {{-- Keeps Alpine synchronized if external actions/modals alter this contract --}}
        <span
            class="hidden"
            wire:key="srv-{{ $record->id }}-{{ $prefix }}-{{ $currentYmd ?? 'null' }}-{{ md5($actorName ?? '') }}"
            x-init="syncFromServer(@js($currentYmd), @js($formattedDate), @js($actorName))"
        ></span>

        <div class="flex items-center gap-2 whitespace-nowrap">
            <button
                type="button"
                role="switch"
                x-bind:aria-checked="displayToggleOn ? 'true' : 'false'"
                x-bind:disabled="saving"
                x-on:click.prevent.stop="handleToggleClick()"
                x-bind:class="displayToggleOn ? @js($onToggleClasses) : @js($offToggleClasses)"
                x-bind:title="savedYmd
                    ? (mode === 'confirmClear' ? 'Keep existing {{ $label }} date' : 'Turn off to clear {{ $label }} date')
                    : (mode === 'confirmSet' ? 'Cancel setting {{ $label }}' : 'Toggle on to set {{ $label }} date')"
                class="shrink-0"
            >
                <div>
                    <div aria-hidden="true">
                        {{ \Filament\Support\generate_icon_html(null, size: \Filament\Support\Enums\IconSize::ExtraSmall) }}
                    </div>
                    <div aria-hidden="true">
                        {{ \Filament\Support\generate_icon_html(null, size: \Filament\Support\Enums\IconSize::ExtraSmall) }}
                    </div>
                </div>
            </button>

            <span
                x-cloak
                x-show="saving"
                class="inline-flex items-center gap-1 text-xs font-medium text-gray-500 dark:text-gray-400"
            >
                <svg class="h-3.5 w-3.5 animate-spin text-orange-500" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                </svg>
                Saving...
            </span>

            <span
                x-show="!saving && mode === 'idle' && !savedYmd"
                class="text-xs font-medium text-gray-400 dark:text-gray-500"
            >
                Pending
            </span>

            <button
                x-cloak
                x-show="!saving && mode === 'idle' && savedYmd"
                x-ref="dateChip"
                type="button"
                x-on:click.prevent.stop="openPicker($refs.dateChip)"
                title="Click to change {{ $label }} date"
                class="group inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-semibold tabular-nums transition {{ $chipClasses }}"
            >
                <span x-text="savedLabel"></span>
                <x-filament::icon
                    icon="heroicon-m-calendar-days"
                    class="h-3 w-3 opacity-65 transition group-hover:opacity-100"
                />
            </button>

            <span
                x-cloak
                x-show="!saving && mode === 'confirmSet'"
                class="text-[11px] font-semibold text-orange-600 dark:text-orange-400"
            >
                Select date
            </span>

            <span
                x-cloak
                x-show="!saving && mode === 'confirmClear'"
                class="text-[11px] font-semibold text-rose-600 dark:text-rose-400"
            >
                Clear date?
            </span>
        </div>

        {{-- Inline Confirm Strip when toggling OFF -> ON (Today / Pick Date / Cancel) --}}
        <div
            x-cloak
            x-show="!saving && mode === 'confirmSet'"
            class="mt-1.5 inline-flex items-center gap-1 whitespace-nowrap rounded-lg border border-gray-200/90 bg-gray-50/90 p-0.5 shadow-2xs dark:border-white/10 dark:bg-white/[0.04]"
        >
            <button
                type="button"
                x-on:click.prevent.stop="selectToday()"
                title="Confirm with today's date ({{ $todayYmd }})"
                class="inline-flex items-center gap-1 rounded-md bg-emerald-500/15 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-500 hover:text-white dark:bg-emerald-500/20 dark:text-emerald-300 dark:hover:bg-emerald-500 dark:hover:text-white"
            >
                <x-filament::icon icon="heroicon-m-check" class="h-3 w-3" />
                Today
            </button>

            <button
                type="button"
                x-ref="pickBtn"
                x-on:click.prevent.stop="openPicker($refs.pickBtn)"
                title="Pick another date"
                class="inline-flex items-center gap-1 rounded-md bg-orange-500/10 px-2 py-0.5 text-[11px] font-semibold text-orange-700 transition hover:bg-orange-500 hover:text-white dark:bg-orange-500/20 dark:text-orange-300 dark:hover:bg-orange-500 dark:hover:text-white"
            >
                <x-filament::icon icon="heroicon-m-calendar-days" class="h-3 w-3" />
                Pick Date
            </button>

            <button
                type="button"
                x-on:click.prevent.stop="cancelInline()"
                title="Cancel"
                aria-label="Cancel setting {{ $label }}"
                class="inline-flex h-5 w-5 items-center justify-center rounded-md text-gray-400 transition hover:bg-gray-200/80 hover:text-gray-700 dark:hover:bg-white/10 dark:hover:text-gray-200"
            >
                <x-filament::icon icon="heroicon-m-x-mark" class="h-3 w-3" />
            </button>
        </div>

        {{-- Inline Confirmation Strip when toggling ON -> OFF (Confirm / Keep) --}}
        <div
            x-cloak
            x-show="!saving && mode === 'confirmClear'"
            class="mt-1.5 inline-flex items-center gap-1 whitespace-nowrap rounded-lg border border-rose-200/80 bg-rose-50/70 p-0.5 dark:border-rose-500/25 dark:bg-rose-500/10"
        >
            <button
                type="button"
                x-on:click.prevent.stop="saveDate(null)"
                class="inline-flex items-center gap-1 rounded-md bg-rose-600 px-2 py-0.5 text-[11px] font-semibold text-white transition hover:bg-rose-500"
            >
                <x-filament::icon icon="heroicon-m-trash" class="h-3 w-3" />
                Confirm
            </button>

            <button
                type="button"
                x-on:click.prevent.stop="cancelInline()"
                class="inline-flex items-center rounded-md bg-white px-2 py-0.5 text-[11px] font-semibold text-gray-700 ring-1 ring-gray-300/70 transition hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-200 dark:ring-white/15 dark:hover:bg-white/10"
            >
                Keep
            </button>
        </div>

        @if (! ($showLabel ?? false))
            <div
                x-cloak
                x-show="!saving && mode === 'idle' && savedYmd && actorName"
                x-text="actorName ? ('by ' + actorName) : ''"
                class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400"
            ></div>
        @endif

        <div
            x-cloak
            x-show="error"
            x-text="error"
            class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
        ></div>
        </div>

        {{-- Anchored CleanDatePicker-Style Mini Calendar Popover --}}
        <div
            x-ref="panel"
            x-cloak
            x-float.teleport.placement.bottom-start.offset.flip.shift="{ offset: 6 }"
            x-on:click.stop
            class="z-50 w-[304px] overflow-hidden rounded-2xl border border-gray-200/90 bg-white shadow-2xl ring-1 ring-black/5 dark:border-white/10 dark:bg-gray-900 dark:ring-white/10"
        >
            <div class="flex items-center justify-between border-b border-gray-100 bg-gradient-to-r from-orange-50/70 via-amber-50/40 to-white px-3.5 py-2.5 dark:border-white/[0.06] dark:from-orange-950/25 dark:via-gray-900 dark:to-gray-900">
                <button
                    type="button"
                    x-on:click="prevMonth()"
                    x-bind:disabled="viewMode !== 'days'"
                    class="flex h-7 w-7 items-center justify-center rounded-lg text-gray-600 transition hover:bg-white hover:text-orange-600 hover:shadow-xs disabled:pointer-events-none disabled:opacity-30 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-orange-400"
                    aria-label="Previous month"
                >
                    <x-filament::icon icon="heroicon-m-chevron-left" class="h-4 w-4" />
                </button>

                <button
                    type="button"
                    x-on:click="viewMode = viewMode === 'days' ? 'months' : 'days'"
                    class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-sm font-bold text-gray-900 transition hover:bg-white hover:text-orange-600 hover:shadow-xs dark:text-white dark:hover:bg-white/10 dark:hover:text-orange-400"
                >
                    <span x-text="headerMonthYearLabel"></span>
                    <x-filament::icon
                        icon="heroicon-m-chevron-down"
                        class="h-3.5 w-3.5 text-gray-400 transition-transform"
                        x-bind:class="viewMode === 'months' ? 'rotate-180 text-orange-500' : ''"
                    />
                </button>

                <button
                    type="button"
                    x-on:click="nextMonth()"
                    x-bind:disabled="viewMode !== 'days'"
                    class="flex h-7 w-7 items-center justify-center rounded-lg text-gray-600 transition hover:bg-white hover:text-orange-600 hover:shadow-xs disabled:pointer-events-none disabled:opacity-30 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-orange-400"
                    aria-label="Next month"
                >
                    <x-filament::icon icon="heroicon-m-chevron-right" class="h-4 w-4" />
                </button>
            </div>

            <div x-show="viewMode === 'days'" class="p-3">
                <div class="mb-1.5 grid grid-cols-7 gap-1 text-center">
                    <template x-for="wk in weekdays" :key="wk">
                        <span x-text="wk" class="py-1 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500"></span>
                    </template>
                </div>

                <div class="grid grid-cols-7 gap-1">
                    <template x-for="cell in calendarCells" :key="cell.key">
                        <button
                            type="button"
                            x-on:click="selectDate(cell.ymd)"
                            x-text="cell.day"
                            class="flex h-8 w-full items-center justify-center rounded-xl text-xs font-medium transition-all focus:outline-none"
                            x-bind:class="{
                                'bg-gradient-to-br from-orange-500 to-amber-500 text-white font-bold shadow-md shadow-orange-500/25': cell.isSelected,
                                'ring-1 ring-orange-500/70 bg-orange-50/70 text-orange-700 font-bold dark:bg-orange-500/15 dark:text-orange-300': !cell.isSelected && cell.isToday,
                                'text-gray-800 hover:bg-orange-50 hover:text-orange-700 dark:text-gray-100 dark:hover:bg-white/10 dark:hover:text-orange-300': !cell.isSelected && !cell.isToday && cell.inMonth,
                                'text-gray-300 hover:bg-gray-50 hover:text-gray-500 dark:text-gray-600 dark:hover:bg-white/5 dark:hover:text-gray-400': !cell.isSelected && !cell.isToday && !cell.inMonth,
                            }"
                        ></button>
                    </template>
                </div>
            </div>

            <div x-show="viewMode === 'months'" class="space-y-3 p-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">Year</span>
                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            x-on:click="viewYear--"
                            class="flex h-7 w-7 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-white/10 dark:text-gray-300 dark:hover:bg-white/5"
                        >
                            <x-filament::icon icon="heroicon-m-minus" class="h-3.5 w-3.5" />
                        </button>
                        <select
                            x-model.number="viewYear"
                            class="h-7 rounded-lg border border-gray-200 bg-white px-2 text-xs font-bold text-gray-900 focus:border-orange-500 focus:outline-none dark:border-white/10 dark:bg-gray-800 dark:text-white"
                        >
                            <template x-for="yr in yearOptions" :key="yr">
                                <option x-bind:value="yr" x-text="yr"></option>
                            </template>
                        </select>
                        <button
                            type="button"
                            x-on:click="viewYear++"
                            class="flex h-7 w-7 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-white/10 dark:text-gray-300 dark:hover:bg-white/5"
                        >
                            <x-filament::icon icon="heroicon-m-plus" class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-1.5">
                    <template x-for="(mName, idx) in monthsShort" :key="mName">
                        <button
                            type="button"
                            x-on:click="viewMonth = idx; viewMode = 'days';"
                            x-text="mName"
                            class="rounded-xl py-2 text-xs font-semibold transition"
                            x-bind:class="viewMonth === idx
                                ? 'bg-gradient-to-br from-orange-500 to-amber-500 text-white shadow-sm'
                                : 'bg-gray-50 text-gray-700 hover:bg-orange-50 hover:text-orange-700 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10'"
                        ></button>
                    </template>
                </div>
            </div>

            <div class="flex items-center justify-between border-t border-gray-100 bg-gray-50/70 px-3 py-2 dark:border-white/[0.06] dark:bg-white/[0.02]">
                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        x-on:click="selectYesterday()"
                        class="rounded-lg px-2.5 py-1 text-xs font-medium text-gray-600 transition hover:bg-white hover:text-gray-900 hover:shadow-xs dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white"
                    >Yesterday</button>
                    <button
                        type="button"
                        x-on:click="selectToday()"
                        class="rounded-lg bg-orange-500/10 px-2.5 py-1 text-xs font-semibold text-orange-600 transition hover:bg-orange-500 hover:text-white dark:bg-orange-500/20 dark:text-orange-300 dark:hover:bg-orange-500 dark:hover:text-white"
                    >Today</button>
                </div>

                <button
                    x-cloak
                    x-show="savedYmd || mode === 'confirmSet'"
                    type="button"
                    x-on:click="handleCalendarClear()"
                    class="rounded-lg px-2.5 py-1 text-xs font-medium text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"
                >Clear</button>
            </div>
        </div>
    </div>
@endif
