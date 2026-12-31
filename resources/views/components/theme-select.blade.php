@props([
    'wireModel' => null,
    'xModel' => null,
    'onChange' => null,
    'name' => null,
    'id' => null,
    'options' => [],
    'placeholder' => 'Select option...',
    'icon' => null,
    'disabled' => false,
    'triggerClass' => '',
    'size' => 'sm',
    'panelMinWidth' => '180px',
])

@php
    $isMedium = $size === 'md';
    $triggerSizeClasses = $isMedium
        ? 'h-10 px-3.5 py-2 text-sm font-semibold'
        : 'px-3 py-2 text-xs font-bold';
    $optionSizeClasses = $isMedium
        ? 'px-3 py-2 text-sm font-semibold'
        : 'px-3 py-2 text-xs font-semibold';
    $iconSizeClass = $isMedium ? 'h-4 w-4' : 'h-3.5 w-3.5';
@endphp

<div
    {{ $attributes->class(['relative w-full']) }}
    x-data="{
        @if ($wireModel)
            value: $wire.entangle('{{ $wireModel }}').live,
        @elseif ($xModel)
            value: null,
        @else
            value: null,
        @endif
        open: false,
        hoveredIndex: -1,
        pillTop: 0,
        pillHeight: 0,
        pillVisible: false,
        options: @js(collect($options)->map(fn ($label, $val) => ['value' => (string) $val, 'label' => (string) $label])->values()->all()),
        init() {
            @if ($xModel)
                this.value = String({{ $xModel }} ?? '');
                this.$watch('{{ $xModel }}', (v) => {
                    const next = String(v ?? '');
                    if (this.value !== next) this.value = next;
                });
                this.$watch('value', (v) => {
                    const num = Number(v);
                    {{ $xModel }} = (!Number.isNaN(num) && String(num) === String(v)) ? num : v;
                });
            @endif
            if (this.$refs.panel) {
                new MutationObserver(() => {
                    this.open = this.$refs.panel.style.display === 'block';
                    if (this.open) {
                        this.$nextTick(() => this.focusSelectedOrFirst());
                    } else {
                        this.pillVisible = false;
                    }
                }).observe(this.$refs.panel, { attributes: true, attributeFilter: ['style'] });
            }
        },
        get selectedLabel() {
            const valStr = String(this.value ?? '');
            const found = this.options.find(o => String(o.value) === valStr);
            return found ? found.label : '';
        },
        toggle() {
            if (@js($disabled)) return;
            this.$refs.panel.toggle(this.$refs.trigger);
        },
        close() {
            this.$refs.panel?.close();
            this.open = false;
        },
        selectOption(opt) {
            if (@js($disabled)) return;
            this.value = opt.value;
            @if ($xModel)
                const num = Number(opt.value);
                {{ $xModel }} = (!Number.isNaN(num) && String(num) === String(opt.value)) ? num : opt.value;
            @endif
            this.close();
            @if ($onChange)
                this.$nextTick(() => { {{ $onChange }}; });
            @endif
        },
        focusSelectedOrFirst() {
            const valStr = String(this.value ?? '');
            const idx = this.options.findIndex(o => String(o.value) === valStr);
            this.moveHover(idx >= 0 ? idx : 0, true);
        },
        moveHover(idx, scrollIntoView = false) {
            if (idx < 0 || idx >= this.options.length) return;
            this.hoveredIndex = idx;
            const list = this.$refs.optionsList;
            const btn = list?.querySelector(`[data-opt-idx='${idx}']`);
            if (!btn || !list) return;
            this.pillTop = btn.offsetTop;
            this.pillHeight = btn.offsetHeight;
            this.pillVisible = true;
            if (scrollIntoView) {
                btn.scrollIntoView({ block: 'nearest' });
            }
        },
        onKeydown(e) {
            if (!this.open) {
                if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) {
                    e.preventDefault();
                    this.toggle();
                }
                return;
            }
            if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();
                this.close();
                this.$refs.trigger?.focus();
            } else if (e.key === 'ArrowDown') {
                e.preventDefault();
                const next = this.hoveredIndex < this.options.length - 1 ? this.hoveredIndex + 1 : 0;
                this.moveHover(next, true);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                const prev = this.hoveredIndex > 0 ? this.hoveredIndex - 1 : this.options.length - 1;
                this.moveHover(prev, true);
            } else if (e.key === 'Enter' && this.hoveredIndex >= 0) {
                e.preventDefault();
                const opt = this.options[this.hoveredIndex];
                if (opt) this.selectOption(opt);
            }
        }
    }"
    x-on:keydown="onKeydown($event)"
    class="relative w-full"
>
    @if ($name)
        <input type="hidden" name="{{ $name }}" :value="value ?? ''">
    @endif

    <button
        @if ($id) id="{{ $id }}" @endif
        x-ref="trigger"
        type="button"
        @disabled($disabled)
        x-on:click="toggle()"
        aria-haspopup="listbox"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        class="flex w-full min-w-0 items-center justify-between gap-2 rounded-xl bg-white dark:bg-slate-800 {{ $triggerSizeClasses }} text-left text-slate-900 dark:text-white shadow-xs ring-1 ring-slate-900/5 dark:ring-white/10 transition-all hover:ring-orange-500/40 focus:outline-none focus:ring-2 focus:ring-orange-500/50 cursor-pointer disabled:cursor-not-allowed disabled:opacity-60 {{ $triggerClass }}"
        x-bind:class="open ? 'ring-2 ring-orange-500/50 shadow-[0_0_16px_rgba(249,115,22,0.12)]' : ''"
    >
        <span class="flex min-w-0 flex-1 items-center gap-2 overflow-hidden">
            @if ($icon)
                <x-filament::icon :icon="$icon" class="{{ $iconSizeClass }} shrink-0 text-orange-500" />
            @endif
            <span
                x-show="selectedLabel !== ''"
                x-text="selectedLabel"
                class="min-w-0 truncate"
            ></span>
            <span
                x-show="selectedLabel === ''"
                class="min-w-0 truncate font-medium text-slate-400 dark:text-slate-500"
            >{{ $placeholder }}</span>
        </span>

        <x-filament::icon
            icon="heroicon-m-chevron-down"
            class="{{ $iconSizeClass }} shrink-0 text-slate-400 transition-transform duration-200"
            x-bind:class="open ? 'rotate-180 text-orange-500' : ''"
        />
    </button>

    <div
        x-ref="panel"
        x-cloak
        x-float.teleport.placement.bottom-start.offset.flip.shift="{ offset: 6 }"
        x-on:click.stop
        style="min-width: {{ $panelMinWidth }};"
        x-bind:style="{ width: ($refs.trigger?.offsetWidth || 200) + 'px', minWidth: @js($panelMinWidth) }"
        class="z-[90] overflow-hidden rounded-2xl border border-slate-200/80 bg-white/90 p-1.5 shadow-[0_18px_48px_rgba(15,23,42,0.18)] backdrop-blur-xl ring-1 ring-orange-500/15 dark:border-orange-500/20 dark:bg-[#0f172a]/90 dark:shadow-[0_20px_50px_rgba(0,0,0,0.65)] dark:ring-orange-500/20"
    >
        <div
            x-ref="optionsList"
            role="listbox"
            x-on:mouseleave="pillVisible = false"
            class="relative max-h-64 overflow-y-auto pr-0.5"
        >
            {{-- Smooth Gliding Hover Highlight Pill --}}
            <div
                aria-hidden="true"
                class="pointer-events-none absolute inset-x-0 rounded-xl bg-gradient-to-r from-orange-500/15 via-amber-500/10 to-orange-500/5 ring-1 ring-orange-500/25 shadow-[0_0_18px_rgba(249,115,22,0.18)] dark:from-orange-500/20 dark:via-amber-500/12 dark:to-orange-500/5 dark:ring-orange-400/30"
                style="transition: top 180ms cubic-bezier(0.22, 1, 0.36, 1), height 180ms cubic-bezier(0.22, 1, 0.36, 1), opacity 140ms ease;"
                x-bind:style="{
                    top: pillTop + 'px',
                    height: pillHeight + 'px',
                    opacity: pillVisible ? 1 : 0,
                }"
            ></div>

            <template x-for="(opt, idx) in options" :key="opt.value">
                <button
                    type="button"
                    role="option"
                    :data-opt-idx="idx"
                    x-on:mouseenter="moveHover(idx)"
                    x-on:click="selectOption(opt)"
                    class="relative z-10 flex w-full items-center justify-between gap-2 rounded-xl {{ $optionSizeClasses }} text-left transition-colors duration-150 focus:outline-none cursor-pointer"
                    x-bind:class="String(value ?? '') === String(opt.value)
                        ? 'text-orange-600 dark:text-orange-400 font-bold'
                        : (hoveredIndex === idx ? 'text-slate-950 dark:text-white' : 'text-slate-700 dark:text-slate-300')"
                >
                    <span class="truncate" x-text="opt.label"></span>
                    <span
                        x-show="String(value ?? '') === String(opt.value)"
                        class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-orange-500/15 text-orange-600 dark:bg-orange-500/25 dark:text-orange-400"
                    >
                        <x-filament::icon icon="heroicon-m-check" class="h-3 w-3" />
                    </span>
                </button>
            </template>
        </div>
    </div>
</div>
