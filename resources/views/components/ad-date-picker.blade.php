@props([
    'wireModel' => null,
    'xModel' => null,
    'onChange' => null,
    'placeholder' => 'Select AD date...',
    'clearable' => false,
    'disabled' => false,
    'size' => 'md',
    'triggerClass' => '',
])

@php
    $todayYmd = now()->timezone(\Filament\Support\Facades\FilamentTimezone::get())->format('Y-m-d');
    $maxSelectableYear = max(2040, now()->year + 10);
    $isSmall = $size === 'sm';
    $triggerClasses = $isSmall
        ? 'rounded-xl border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-white/15 dark:bg-slate-800'
        : 'rounded-lg border-gray-300 bg-white px-2.5 py-1.5 text-sm shadow-2xs dark:border-white/10 dark:bg-white/5';
    $iconBadgeClasses = $isSmall ? 'h-5 w-5 rounded' : 'h-7 w-7 rounded-md';
    $iconClasses = $isSmall ? 'h-3.5 w-3.5' : 'h-4 w-4';
@endphp

<div
    @if ($wireModel) wire:ignore @endif
    {{ $attributes->class(['relative w-full']) }}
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
        todayYmd: @js($todayYmd),
        clearable: @js($clearable),
        locked: @js($disabled),
        isSmall: @js($isSmall),
        weekdays: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
        weekdaysShort: ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'],
        monthsFull: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        monthsShort: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        minYear: 1944,
        maxYear: @js($maxSelectableYear),
        init() {
            @if ($xModel)
                this.state = {{ $xModel }} ?? null;
                this.$watch('{{ $xModel }}', (v) => {
                    const next = v ?? null;
                    if (this.state !== next) this.state = next;
                });
                this.$watch('state', (v) => {
                    if (({{ $xModel }} ?? null) !== (v ?? null)) {
                        {{ $xModel }} = v ?? null;
                    }
                });
            @endif
            this.syncFromState();
            this.$watch('state', () => this.syncFromState());
            if (this.$refs.panel) {
                new MutationObserver(() => {
                    this.open = this.$refs.panel.style.display === 'block';
                }).observe(this.$refs.panel, { attributes: true, attributeFilter: ['style'] });
            }
        },
        parseYmd(val) {
            if (!val || typeof val !== 'string') return null;
            const m = val.trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (!m) return null;
            const y = Number(m[1]), mo = Number(m[2]) - 1, d = Number(m[3]);
            if (mo < 0 || mo > 11 || d < 1 || d > 31) return null;
            return { year: y, month: mo, day: d, ymd: `${m[1]}-${m[2]}-${m[3]}` };
        },
        formatYmd(y, mZero, d) {
            return `${y}-${String(mZero + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
        },
        syncFromState() {
            const parsed = this.parseYmd(this.state) || this.parseYmd(this.todayYmd);
            if (parsed) {
                this.viewYear = parsed.year;
                this.viewMonth = parsed.month;
            }
        },
        get formattedDisplay() {
            const p = this.parseYmd(this.state);
            if (!p) return '';
            if (this.isSmall) {
                return `${String(p.day).padStart(2, '0')} ${this.monthsShort[p.month]} ${p.year}`;
            }
            const dt = new Date(p.year, p.month, p.day);
            const wk = this.weekdays[dt.getDay()];
            return `${wk}, ${String(p.day).padStart(2, '0')} ${this.monthsShort[p.month]} ${p.year}`;
        },
        get isSelectedToday() {
            const p = this.parseYmd(this.state);
            return Boolean(p && p.ymd === this.todayYmd);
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
            const firstWeekday = new Date(y, m, 1).getDay();
            const daysInMonth = new Date(y, m + 1, 0).getDate();
            const daysInPrev = new Date(y, m, 0).getDate();

            const prevMonth = m === 0 ? 11 : m - 1;
            const prevYear = m === 0 ? y - 1 : y;
            const nextMonth = m === 11 ? 0 : m + 1;
            const nextYear = m === 11 ? y + 1 : y;

            const selected = this.parseYmd(this.state)?.ymd ?? null;
            const cells = [];

            for (let i = firstWeekday - 1; i >= 0; i--) {
                const day = daysInPrev - i;
                const ymd = this.formatYmd(prevYear, prevMonth, day);
                cells.push({
                    key: `p-${ymd}`,
                    day,
                    ymd,
                    inMonth: false,
                    isToday: ymd === this.todayYmd,
                    isSelected: ymd === selected,
                });
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const ymd = this.formatYmd(y, m, day);
                cells.push({
                    key: `c-${ymd}`,
                    day,
                    ymd,
                    inMonth: true,
                    isToday: ymd === this.todayYmd,
                    isSelected: ymd === selected,
                });
            }

            const remaining = 42 - cells.length;
            for (let day = 1; day <= remaining; day++) {
                const ymd = this.formatYmd(nextYear, nextMonth, day);
                cells.push({
                    key: `n-${ymd}`,
                    day,
                    ymd,
                    inMonth: false,
                    isToday: ymd === this.todayYmd,
                    isSelected: ymd === selected,
                });
            }

            return cells;
        },
        togglePanel() {
            if (this.locked) return;
            const currentlyOpen = this.$refs.panel?.style.display === 'block';
            if (currentlyOpen) {
                this.closePanel(true);
                return;
            }
            this.syncFromState();
            this.viewMode = 'days';
            this.$refs.panel.toggle(this.$refs.trigger);
        },
        closePanel(restoreFocus = false) {
            const focusWasInPanel = Boolean(this.$refs.panel?.contains(document.activeElement));
            this.$refs.panel?.close();
            this.open = false;
            if (restoreFocus || focusWasInPanel) {
                this.$nextTick(() => {
                    if (this.$refs.trigger?.isConnected) {
                        this.$refs.trigger.focus({ preventScroll: true });
                    }
                });
            }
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
        selectDate(ymd) {
            if (this.locked || !ymd) return;
            this.state = ymd;
            @if ($xModel)
                {{ $xModel }} = ymd;
            @endif
            this.syncFromState();
            this.closePanel(true);
            @if ($onChange)
                this.$nextTick(() => { {{ $onChange }}; });
            @endif
        },
        selectToday() {
            this.selectDate(this.todayYmd);
        },
        selectYesterday() {
            const p = this.parseYmd(this.todayYmd);
            if (!p) return;
            const d = new Date(p.year, p.month, p.day - 1);
            this.selectDate(this.formatYmd(d.getFullYear(), d.getMonth(), d.getDate()));
        },
        clearDate() {
            if (this.locked || !this.clearable) return;
            this.state = null;
            @if ($xModel)
                {{ $xModel }} = null;
            @endif
            this.closePanel(true);
            @if ($onChange)
                this.$nextTick(() => { {{ $onChange }}; });
            @endif
        }
    }"
    x-on:keydown.esc="if ($refs.panel?._x_isShown) { $event.stopPropagation(); closePanel(true); }"
>
    <div class="fi-input-wrp overflow-visible">
        <button
            x-ref="trigger"
            type="button"
            @disabled($disabled)
            x-on:click="togglePanel()"
            class="flex w-full min-w-0 items-center justify-between gap-2 overflow-hidden border text-left transition hover:border-orange-400 focus:border-orange-500 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60 dark:hover:border-orange-500/50 cursor-pointer {{ $triggerClasses }} {{ $triggerClass }}"
        >
            <span class="flex min-w-0 flex-1 items-center gap-2 overflow-hidden">
                <span class="flex {{ $iconBadgeClasses }} shrink-0 items-center justify-center bg-orange-50 text-orange-600 ring-1 ring-orange-200/70 dark:bg-orange-500/15 dark:text-orange-400 dark:ring-orange-500/25">
                    <x-filament::icon icon="heroicon-o-calendar-days" class="{{ $iconClasses }}" />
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
                    x-show="!isSmall && isSelectedToday"
                    class="hidden shrink-0 items-center rounded-full bg-orange-500/10 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-orange-600 sm:inline-flex dark:bg-orange-500/20 dark:text-orange-300"
                >Today</span>
            </span>

            <span class="ml-1 flex shrink-0 items-center gap-1">
                <span
                    x-cloak
                    x-show="clearable && !locked && formattedDisplay !== ''"
                    x-on:mousedown.prevent.stop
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
        x-on:mousedown="if (!$event.target.closest('input, textarea, select')) $event.preventDefault()"
        x-on:click.stop
        class="z-[95] w-[312px] overflow-hidden rounded-2xl border border-gray-200/90 bg-white shadow-2xl ring-1 ring-black/5 dark:border-white/10 dark:bg-gray-900 dark:ring-white/10"
    >
        {{-- Header Bar --}}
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

        {{-- Month & Year Picker View --}}
        <div x-show="viewMode === 'months'" class="space-y-3 p-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">Year</span>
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
                        aria-label="Year"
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
