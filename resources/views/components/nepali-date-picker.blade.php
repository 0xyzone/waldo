@props([
    'wireModel' => null,
    'placeholder' => 'Select BS date...',
    'clearable' => false,
    'disabled' => false,
    'separator' => '.',
])

@php
    $nepaliDate = new \App\Helpers\NepaliDate\NepaliDate();
    $bsMap = $nepaliDate->getBsCalendarMap();
    $today = now()->timezone(\Filament\Support\Facades\FilamentTimezone::get());
    $todayBsArr = $nepaliDate->convertAdToBs($today->year, $today->month, $today->day);
    $todayBs = ! empty($todayBsArr)
        ? sprintf('%04d%s%02d%s%02d', $todayBsArr['year'], $separator, $todayBsArr['month'], $separator, $todayBsArr['day'])
        : "2083{$separator}08{$separator}28";
@endphp

<div
    wire:ignore
    x-data="{
        @if ($wireModel)
            state: $wire.entangle('{{ $wireModel }}').live,
        @else
            state: null,
        @endif
        open: false,
        viewMode: 'days',
        viewYear: null,
        viewMonth: null,
        sep: @js($separator),
        todayBs: @js($todayBs),
        bsMap: @js($bsMap),
        clearable: @js($clearable),
        locked: @js($disabled),
        weekdays: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
        weekdaysShort: ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'],
        monthsFull: ['Baisakh', 'Jestha', 'Ashadh', 'Shrawan', 'Bhadra', 'Ashwin', 'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra'],
        monthsShort: ['Bai', 'Jes', 'Ash', 'Shr', 'Bha', 'Asw', 'Kar', 'Man', 'Pou', 'Mag', 'Fal', 'Cha'],
        minYear: 2000,
        maxYear: 2089,
        init() {
            this.syncFromState();
            this.$watch('state', () => this.syncFromState());
            if (this.$refs.panel) {
                new MutationObserver(() => {
                    this.open = this.$refs.panel.style.display === 'block';
                }).observe(this.$refs.panel, { attributes: true, attributeFilter: ['style'] });
            }
        },
        parseBs(val) {
            if (!val || typeof val !== 'string') return null;
            const m = val.trim().match(/^(\d{4})[.\-\/](\d{1,2})[.\-\/](\d{1,2})/);
            if (!m) return null;
            const y = Number(m[1]), mo = Number(m[2]) - 1, d = Number(m[3]);
            if (y < this.minYear || y > this.maxYear || mo < 0 || mo > 11) return null;
            const maxD = this.daysInBsMonth(y, mo);
            if (d < 1 || d > maxD) return null;
            return { year: y, month: mo, day: d, formatted: this.formatBs(y, mo, d) };
        },
        daysInBsMonth(y, mZero) {
            const arr = this.bsMap[y];
            if (!arr || mZero < 0 || mZero > 11) return 30;
            return Number(arr[mZero] ?? 30);
        },
        formatBs(y, mZero, d) {
            return `${y}${this.sep}${String(mZero + 1).padStart(2, '0')}${this.sep}${String(d).padStart(2, '0')}`;
        },
        // Anchor: 2001-01-01 BS = Thursday (4 in 0=Sun..6=Sat)
        getFirstWeekdayOfBsMonth(y, mZero) {
            let offsetDays = 0;
            if (y >= 2001) {
                for (let yr = 2001; yr < y; yr++) {
                    const months = this.bsMap[yr];
                    if (months) {
                        for (let i = 0; i < 12; i++) offsetDays += Number(months[i]);
                    }
                }
                for (let m = 0; m < mZero; m++) {
                    offsetDays += this.daysInBsMonth(y, m);
                }
            } else {
                // Year 2000: subtract days from 2001-01-01 backwards
                for (let m = 11; m >= mZero; m--) {
                    offsetDays -= this.daysInBsMonth(2000, m);
                }
            }
            return ((4 + offsetDays) % 7 + 7) % 7;
        },
        getWeekdayOfBsDate(y, mZero, d) {
            const first = this.getFirstWeekdayOfBsMonth(y, mZero);
            return (first + d - 1) % 7;
        },
        syncFromState() {
            const parsed = this.parseBs(this.state) || this.parseBs(this.todayBs);
            if (parsed) {
                this.viewYear = parsed.year;
                this.viewMonth = parsed.month;
            }
        },
        get formattedDisplay() {
            const p = this.parseBs(this.state);
            if (!p) return '';
            const wk = this.weekdays[this.getWeekdayOfBsDate(p.year, p.month, p.day)];
            return `${wk}, ${String(p.day).padStart(2, '0')} ${this.monthsShort[p.month]} ${p.year}`;
        },
        get isSelectedToday() {
            const p = this.parseBs(this.state);
            const t = this.parseBs(this.todayBs);
            return Boolean(p && t && p.year === t.year && p.month === t.month && p.day === t.day);
        },
        get headerMonthYearLabel() {
            if (this.viewYear === null || this.viewMonth === null) return '';
            return `${this.monthsFull[this.viewMonth]} ${this.viewYear}`;
        },
        get yearOptions() {
            const list = [];
            for (let y = this.maxYear; y >= this.minYear; y--) list.push(y);
            return list;
        },
        get calendarCells() {
            if (this.viewYear === null || this.viewMonth === null) return [];
            const y = this.viewYear;
            const m = this.viewMonth;
            const firstWeekday = this.getFirstWeekdayOfBsMonth(y, m);
            const daysInMonth = this.daysInBsMonth(y, m);

            const prevMonth = m === 0 ? 11 : m - 1;
            const prevYear = m === 0 ? y - 1 : y;
            const daysInPrev = prevYear >= this.minYear ? this.daysInBsMonth(prevYear, prevMonth) : 30;

            const nextMonth = m === 11 ? 0 : m + 1;
            const nextYear = m === 11 ? y + 1 : y;

            const selected = this.parseBs(this.state);
            const today = this.parseBs(this.todayBs);
            const cells = [];

            for (let i = firstWeekday - 1; i >= 0; i--) {
                const day = daysInPrev - i;
                const val = prevYear >= this.minYear ? this.formatBs(prevYear, prevMonth, day) : null;
                cells.push({
                    key: `p-${day}`,
                    day,
                    val,
                    inMonth: false,
                    disabled: !val,
                    isToday: Boolean(today && val === today.formatted),
                    isSelected: Boolean(selected && val === selected.formatted),
                });
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const val = this.formatBs(y, m, day);
                cells.push({
                    key: `c-${day}`,
                    day,
                    val,
                    inMonth: true,
                    disabled: false,
                    isToday: Boolean(today && val === today.formatted),
                    isSelected: Boolean(selected && val === selected.formatted),
                });
            }

            const remaining = 42 - cells.length;
            for (let day = 1; day <= remaining; day++) {
                const val = nextYear <= this.maxYear ? this.formatBs(nextYear, nextMonth, day) : null;
                cells.push({
                    key: `n-${day}`,
                    day,
                    val,
                    inMonth: false,
                    disabled: !val,
                    isToday: Boolean(today && val === today.formatted),
                    isSelected: Boolean(selected && val === selected.formatted),
                });
            }

            return cells;
        },
        togglePanel() {
            if (this.locked) return;
            const currentlyOpen = this.$refs.panel?.style.display === 'block';
            if (!currentlyOpen) {
                this.syncFromState();
                this.viewMode = 'days';
            }
            this.$refs.panel.toggle(this.$refs.trigger);
        },
        closePanel() {
            this.$refs.panel?.close();
            this.open = false;
        },
        prevMonth() {
            if (this.viewMonth === 0) {
                if (this.viewYear <= this.minYear) return;
                this.viewMonth = 11;
                this.viewYear--;
            } else {
                this.viewMonth--;
            }
        },
        nextMonth() {
            if (this.viewMonth === 11) {
                if (this.viewYear >= this.maxYear) return;
                this.viewMonth = 0;
                this.viewYear++;
            } else {
                this.viewMonth++;
            }
        },
        selectDate(val) {
            if (this.locked || !val) return;
            this.state = val;
            this.syncFromState();
            this.closePanel();
        },
        selectToday() {
            this.selectDate(this.todayBs);
        },
        selectYesterday() {
            const t = this.parseBs(this.todayBs);
            if (!t) return;
            let y = t.year, m = t.month, d = t.day - 1;
            if (d < 1) {
                if (m === 0) {
                    if (y <= this.minYear) return;
                    y--;
                    m = 11;
                } else {
                    m--;
                }
                d = this.daysInBsMonth(y, m);
            }
            this.selectDate(this.formatBs(y, m, d));
        },
        clearDate() {
            if (this.locked || !this.clearable) return;
            this.state = null;
            this.closePanel();
        }
    }"
    x-on:keydown.esc="if ($refs.panel?._x_isShown) { $event.stopPropagation(); closePanel(); }"
    class="relative w-full"
>
    <div class="fi-input-wrp overflow-visible">
        <button
            x-ref="trigger"
            type="button"
            @disabled($disabled)
            x-on:click="togglePanel()"
            class="flex w-full min-w-0 items-center justify-between gap-2 overflow-hidden rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-left text-sm shadow-2xs transition hover:border-orange-400 focus:border-orange-500 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60 dark:border-white/10 dark:bg-white/5 dark:hover:border-orange-500/50"
        >
            <span class="flex min-w-0 flex-1 items-center gap-2 overflow-hidden">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-orange-50 text-orange-600 ring-1 ring-orange-200/70 dark:bg-orange-500/15 dark:text-orange-400 dark:ring-orange-500/25">
                    <x-filament::icon icon="heroicon-o-calendar-days" class="h-4 w-4" />
                </span>
                <span
                    x-show="formattedDisplay !== ''"
                    x-text="formattedDisplay"
                    class="min-w-0 truncate font-medium text-gray-950 dark:text-white"
                ></span>
                <span
                    x-show="formattedDisplay === ''"
                    class="min-w-0 truncate text-gray-400 dark:text-gray-500"
                >{{ $placeholder }}</span>
                <span
                    x-cloak
                    x-show="isSelectedToday"
                    class="hidden shrink-0 items-center rounded-full bg-orange-500/10 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-orange-600 sm:inline-flex dark:bg-orange-500/20 dark:text-orange-300"
                >Today</span>
            </span>

            <span class="ml-1 flex shrink-0 items-center gap-1">
                <span
                    x-cloak
                    x-show="clearable && !locked && formattedDisplay !== ''"
                    x-on:click.stop="clearDate()"
                    title="Clear date"
                    role="button"
                    tabindex="-1"
                    class="flex h-5 w-5 items-center justify-center rounded-full text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-white/10 dark:hover:text-gray-200"
                >
                    <x-filament::icon icon="heroicon-m-x-mark" class="h-3.5 w-3.5" />
                </span>
                <x-filament::icon
                    icon="heroicon-m-chevron-down"
                    class="h-4 w-4 text-gray-400 transition-transform duration-150"
                    x-bind:class="open ? 'rotate-180 text-orange-500' : ''"
                />
            </span>
        </button>
    </div>

    <div
        x-ref="panel"
        x-cloak
        x-float.teleport.placement.bottom-start.offset.flip.shift="{ offset: 8 }"
        x-on:click.stop
        class="z-50 w-[312px] overflow-hidden rounded-2xl border border-gray-200/90 bg-white shadow-2xl ring-1 ring-black/5 dark:border-white/10 dark:bg-gray-900 dark:ring-white/10"
    >
        {{-- Header Bar --}}
        <div class="flex items-center justify-between border-b border-gray-100 bg-gradient-to-r from-orange-50/70 via-amber-50/40 to-white px-3.5 py-2.5 dark:border-white/[0.06] dark:from-orange-950/25 dark:via-gray-900 dark:to-gray-900">
            <button
                type="button"
                x-on:click="prevMonth()"
                x-bind:disabled="viewMode !== 'days'"
                class="flex h-7 w-7 items-center justify-center rounded-lg text-gray-600 transition hover:bg-white hover:text-orange-600 hover:shadow-xs disabled:pointer-events-none disabled:opacity-30 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-orange-400"
                aria-label="Previous BS month"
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
                aria-label="Next BS month"
            >
                <x-filament::icon icon="heroicon-m-chevron-right" class="h-4 w-4" />
            </button>
        </div>

        {{-- Days View --}}
        <div x-show="viewMode === 'days'" class="p-3">
            <div class="mb-1.5 grid grid-cols-7 gap-1 text-center">
                <template x-for="wk in weekdaysShort" :key="wk">
                    <span x-text="wk" class="py-1 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500"></span>
                </template>
            </div>

            <div class="grid grid-cols-7 gap-1">
                <template x-for="cell in calendarCells" :key="cell.key">
                    <button
                        type="button"
                        x-bind:disabled="cell.disabled"
                        x-on:click="selectDate(cell.val)"
                        x-text="cell.day"
                        class="flex h-8 w-full items-center justify-center rounded-xl text-xs font-medium transition-all focus:outline-none disabled:pointer-events-none disabled:opacity-25"
                        x-bind:class="{
                            'bg-gradient-to-br from-orange-500 to-amber-500 text-white font-bold shadow-md shadow-orange-500/25': cell.isSelected,
                            'ring-1 ring-orange-500/70 bg-orange-50/70 text-orange-700 font-bold dark:bg-orange-500/15 dark:text-orange-300': !cell.isSelected && cell.isToday,
                            'text-gray-800 hover:bg-orange-50 hover:text-orange-700 dark:text-gray-100 dark:hover:bg-white/10 dark:hover:text-orange-300': !cell.isSelected && !cell.isToday && cell.inMonth && !cell.disabled,
                            'text-gray-300 hover:bg-gray-50 hover:text-gray-500 dark:text-gray-600 dark:hover:bg-white/5 dark:hover:text-gray-400': !cell.isSelected && !cell.isToday && !cell.inMonth && !cell.disabled,
                        }"
                    ></button>
                </template>
            </div>
        </div>

        {{-- Month & Year Picker View --}}
        <div x-show="viewMode === 'months'" class="space-y-3 p-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">BS Year</span>
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        x-on:click="if (viewYear > minYear) viewYear--"
                        class="flex h-7 w-7 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-white/10 dark:text-gray-300 dark:hover:bg-white/5"
                    >
                        <x-filament::icon icon="heroicon-m-minus" class="h-3.5 w-3.5" />
                    </button>
                    <input
                        type="text"
                        inputmode="numeric"
                        maxlength="4"
                        x-bind:value="viewYear"
                        x-on:input="const v = $event.target.value.replace(/\D/g, '').slice(0, 4); $event.target.value = v; if (v.length === 4) { const n = Number(v); if (n >= minYear && n <= maxYear) viewYear = n; }"
                        x-on:blur="const n = Number($event.target.value); if (n >= minYear && n <= maxYear) { viewYear = n; } else { $event.target.value = viewYear; }"
                        x-on:keydown.enter.prevent="viewMode = 'days'"
                        placeholder="YYYY"
                        aria-label="BS Year"
                        class="h-7 w-16 rounded-lg border border-gray-200 bg-white px-2 text-center text-xs font-bold tabular-nums text-gray-900 focus:border-orange-500 focus:outline-none dark:border-white/10 dark:bg-gray-800 dark:text-white"
                    />
                    <button
                        type="button"
                        x-on:click="if (viewYear < maxYear) viewYear++"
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

        {{-- Footer Quick Actions --}}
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
                x-show="clearable && state"
                type="button"
                x-on:click="clearDate()"
                class="rounded-lg px-2.5 py-1 text-xs font-medium text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"
            >Clear</button>
        </div>
    </div>
</div>
