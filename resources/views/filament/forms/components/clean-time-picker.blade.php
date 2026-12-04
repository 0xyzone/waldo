@php
    $fieldWrapperView = $getFieldWrapperView();
    $extraAttributeBag = $getExtraAttributeBag();
    $id = $getId();
    $isDisabled = $isDisabled();
    $isReadOnly = $isReadOnly();
    $isLocked = $isDisabled || $isReadOnly;
    $isClearable = $isClearable();
    $placeholder = $getPlaceholder() ?: 'Select time...';
    $statePath = $getStatePath();
    $livewireKey = $getLivewireKey();
@endphp

<x-dynamic-component
    :component="$fieldWrapperView"
    :field="$field"
    :inline-label-vertical-alignment="\Filament\Support\Enums\VerticalAlignment::Center"
>
    <x-filament::input.wrapper
        :disabled="$isDisabled"
        :valid="! $errors->has($statePath)"
        :attributes="\Filament\Support\prepare_inherited_attributes($extraAttributeBag)->class(['overflow-visible'])"
    >
        <div
            wire:ignore
            wire:key="{{ $livewireKey }}.{{ substr(md5(serialize([$isLocked, $isClearable])), 0, 16) }}"
            x-data="{
                state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }},
                open: false,
                hour12: 12,
                minute: 0,
                meridiem: 'AM',
                locked: @js($isLocked),
                clearable: @js($isClearable),
                hoursList: [12, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11],
                minutePresets: [0, 5, 10, 15, 20, 25, 30, 35, 40, 45, 50, 55],
                init() {
                    this.syncFromState();
                    this.$watch('state', () => this.syncFromState());
                    if (this.$refs.panel) {
                        new MutationObserver(() => {
                            this.open = this.$refs.panel.style.display === 'block';
                        }).observe(this.$refs.panel, { attributes: true, attributeFilter: ['style'] });
                    }
                },
                parseTime(val) {
                    if (!val || typeof val !== 'string') return null;
                    const m = val.trim().match(/^(\d{1,2}):(\d{2})(?::\d{2})?$/);
                    if (!m) return null;
                    const h24 = Number(m[1]), min = Number(m[2]);
                    if (h24 < 0 || h24 > 23 || min < 0 || min > 59) return null;
                    const mer = h24 >= 12 ? 'PM' : 'AM';
                    let h12 = h24 % 12;
                    if (h12 === 0) h12 = 12;
                    return { h24, h12, min, mer };
                },
                syncFromState() {
                    const p = this.parseTime(this.state);
                    if (p) {
                        this.hour12 = p.h12;
                        this.minute = p.min;
                        this.meridiem = p.mer;
                    } else {
                        const now = new Date();
                        const h24 = now.getHours();
                        this.meridiem = h24 >= 12 ? 'PM' : 'AM';
                        let h12 = h24 % 12;
                        this.hour12 = h12 === 0 ? 12 : h12;
                        this.minute = now.getMinutes();
                    }
                },
                commitState() {
                    if (this.locked) return;
                    let h24 = Number(this.hour12) % 12;
                    if (this.meridiem === 'PM') h24 += 12;
                    const m = Math.max(0, Math.min(59, Number(this.minute) || 0));
                    this.minute = m;
                    this.state = `${String(h24).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
                },
                get formattedTimeOnly() {
                    const p = this.parseTime(this.state);
                    if (!p) return '';
                    return `${String(p.h12).padStart(2, '0')}:${String(p.min).padStart(2, '0')}`;
                },
                get formattedMeridiem() {
                    const p = this.parseTime(this.state);
                    return p ? p.mer : '';
                },
                get livePreviewTime() {
                    return `${String(this.hour12).padStart(2, '0')} : ${String(this.minute).padStart(2, '0')}`;
                },
                togglePanel() {
                    if (this.locked) return;
                    const currentlyOpen = this.$refs.panel?.style.display === 'block';
                    if (!currentlyOpen) {
                        this.syncFromState();
                    }
                    this.$refs.panel.toggle(this.$refs.trigger);
                },
                closePanel() {
                    this.$refs.panel?.close();
                    this.open = false;
                },
                setHour(h) {
                    this.hour12 = h;
                    this.commitState();
                },
                setMinute(m) {
                    this.minute = Math.max(0, Math.min(59, Number(m) || 0));
                    this.commitState();
                },
                stepMinute(delta) {
                    let next = (Number(this.minute) || 0) + delta;
                    if (next < 0) next = 59;
                    if (next > 59) next = 0;
                    this.minute = next;
                    this.commitState();
                },
                setMeridiem(mer) {
                    this.meridiem = mer === 'PM' ? 'PM' : 'AM';
                    this.commitState();
                },
                setNow() {
                    const now = new Date();
                    const h24 = now.getHours();
                    this.meridiem = h24 >= 12 ? 'PM' : 'AM';
                    let h12 = h24 % 12;
                    this.hour12 = h12 === 0 ? 12 : h12;
                    this.minute = now.getMinutes();
                    this.commitState();
                },
                applyPreset(h12, min, mer) {
                    this.hour12 = h12;
                    this.minute = min;
                    this.meridiem = mer;
                    this.commitState();
                },
                clearTime() {
                    if (this.locked || !this.clearable) return;
                    this.state = null;
                    this.closePanel();
                }
            }"
            x-on:keydown.esc="if ($refs.panel?._x_isShown) { $event.stopPropagation(); closePanel(); }"
            {{ $getExtraAlpineAttributeBag() }}
            class="relative w-full"
        >
            <button
                @if ($id) id="{{ $id }}" @endif
                x-ref="trigger"
                type="button"
                @disabled($isLocked)
                x-on:click="togglePanel()"
                class="flex w-full min-w-0 items-center justify-between gap-2 overflow-hidden rounded-lg px-2.5 py-1.5 text-left text-sm transition focus:outline-none disabled:cursor-not-allowed disabled:opacity-60"
            >
                <span class="flex min-w-0 flex-1 items-center gap-2 overflow-hidden">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-orange-50 text-orange-600 ring-1 ring-orange-200/70 dark:bg-orange-500/15 dark:text-orange-400 dark:ring-orange-500/25">
                        <x-filament::icon icon="heroicon-o-clock" class="h-4 w-4" />
                    </span>

                    <span x-show="formattedTimeOnly !== ''" class="flex min-w-0 items-center gap-1.5">
                        <span x-text="formattedTimeOnly" class="font-mono text-sm font-semibold tabular-nums text-gray-950 dark:text-white"></span>
                        <span
                            x-text="formattedMeridiem"
                            class="inline-flex shrink-0 items-center rounded-md px-1.5 py-0.5 text-[11px] font-bold tracking-wide"
                            x-bind:class="formattedMeridiem === 'AM'
                                ? 'bg-amber-100 text-amber-800 ring-1 ring-amber-300/70 dark:bg-amber-500/20 dark:text-amber-200 dark:ring-amber-500/30'
                                : 'bg-indigo-100 text-indigo-800 ring-1 ring-indigo-300/70 dark:bg-indigo-500/20 dark:text-indigo-200 dark:ring-indigo-500/30'"
                        ></span>
                    </span>

                    <span
                        x-show="formattedTimeOnly === ''"
                        class="min-w-0 truncate text-gray-400 dark:text-gray-500"
                    >{{ $placeholder }}</span>
                </span>

                <span class="ml-1 flex shrink-0 items-center gap-1">
                    <span
                        x-cloak
                        x-show="clearable && !locked && formattedTimeOnly !== ''"
                        x-on:click.stop="clearTime()"
                        title="Clear time"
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

            <div
                x-ref="panel"
                x-cloak
                x-float.teleport.placement.bottom-start.offset.flip.shift="{ offset: 8 }"
                x-on:click.stop
                class="z-50 w-[328px] overflow-hidden rounded-2xl border border-gray-200/90 bg-white shadow-2xl ring-1 ring-black/5 dark:border-white/10 dark:bg-gray-900 dark:ring-white/10"
            >
                {{-- Top Digital Display & AM/PM Switch --}}
                <div class="flex items-center justify-between gap-2 border-b border-gray-100 bg-gradient-to-r from-orange-50/70 via-amber-50/40 to-white px-4 py-3 dark:border-white/[0.06] dark:from-orange-950/25 dark:via-gray-900 dark:to-gray-900">
                    <div class="flex items-center gap-2.5">
                        <span x-text="livePreviewTime" class="font-mono text-xl font-extrabold tracking-tight tabular-nums text-gray-950 dark:text-white"></span>
                        <div class="inline-flex rounded-xl bg-gray-100 p-0.5 ring-1 ring-gray-200/80 dark:bg-white/10 dark:ring-white/10">
                            <button
                                type="button"
                                x-on:click="setMeridiem('AM')"
                                class="rounded-lg px-2.5 py-1 text-[11px] font-bold transition"
                                x-bind:class="meridiem === 'AM'
                                    ? 'bg-white text-amber-600 shadow-xs dark:bg-amber-500 dark:text-white'
                                    : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white'"
                            >AM</button>
                            <button
                                type="button"
                                x-on:click="setMeridiem('PM')"
                                class="rounded-lg px-2.5 py-1 text-[11px] font-bold transition"
                                x-bind:class="meridiem === 'PM'
                                    ? 'bg-white text-indigo-600 shadow-xs dark:bg-indigo-500 dark:text-white'
                                    : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white'"
                            >PM</button>
                        </div>
                    </div>

                    <button
                        type="button"
                        x-on:click="setNow()"
                        class="rounded-lg bg-orange-500/10 px-2.5 py-1 text-xs font-semibold text-orange-600 transition hover:bg-orange-500 hover:text-white dark:bg-orange-500/20 dark:text-orange-300 dark:hover:bg-orange-500 dark:hover:text-white"
                    >Now</button>
                </div>

                <div class="space-y-3.5 p-3.5">
                    {{-- Hour Selector Grid (01..12) --}}
                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">Hour</span>
                            <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400">12-Hour Clock</span>
                        </div>
                        <div class="grid grid-cols-6 gap-1.5">
                            <template x-for="h in hoursList" :key="h">
                                <button
                                    type="button"
                                    x-on:click="setHour(h)"
                                    x-text="String(h).padStart(2, '0')"
                                    class="h-8 rounded-xl font-mono text-xs font-semibold tabular-nums transition"
                                    x-bind:class="hour12 === h
                                        ? 'bg-gradient-to-br from-orange-500 to-amber-500 text-white font-bold shadow-md shadow-orange-500/20'
                                        : 'bg-gray-50 text-gray-700 hover:bg-orange-50 hover:text-orange-700 dark:bg-white/[0.04] dark:text-gray-200 dark:hover:bg-white/10'"
                                ></button>
                            </template>
                        </div>
                    </div>

                    {{-- Minute Selector (Fine Step + Exact Input + 5-Min Quick Grid) --}}
                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">Minute</span>
                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    x-on:click="stepMinute(-1)"
                                    class="flex h-6 w-6 items-center justify-center rounded-md border border-gray-200 bg-white text-gray-600 transition hover:bg-gray-50 hover:text-orange-600 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/10"
                                    title="Decrease 1 minute"
                                >
                                    <x-filament::icon icon="heroicon-m-minus" class="h-3 w-3" />
                                </button>
                                <input
                                    type="number"
                                    min="0"
                                    max="59"
                                    x-model.number="minute"
                                    x-on:change="commitState()"
                                    x-on:blur="commitState()"
                                    x-on:keydown.enter.prevent.stop="commitState(); closePanel();"
                                    class="h-6 w-12 rounded-md border border-gray-200 bg-white px-1 text-center font-mono text-xs font-bold tabular-nums text-gray-900 focus:border-orange-500 focus:outline-none dark:border-white/10 dark:bg-gray-800 dark:text-white"
                                />
                                <button
                                    type="button"
                                    x-on:click="stepMinute(1)"
                                    class="flex h-6 w-6 items-center justify-center rounded-md border border-gray-200 bg-white text-gray-600 transition hover:bg-gray-50 hover:text-orange-600 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/10"
                                    title="Increase 1 minute"
                                >
                                    <x-filament::icon icon="heroicon-m-plus" class="h-3 w-3" />
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-6 gap-1.5">
                            <template x-for="m in minutePresets" :key="m">
                                <button
                                    type="button"
                                    x-on:click="setMinute(m)"
                                    x-text="':' + String(m).padStart(2, '0')"
                                    class="h-8 rounded-xl font-mono text-xs font-semibold tabular-nums transition"
                                    x-bind:class="minute === m
                                        ? 'bg-gradient-to-br from-orange-500 to-amber-500 text-white font-bold shadow-md shadow-orange-500/20'
                                        : 'bg-gray-50 text-gray-700 hover:bg-orange-50 hover:text-orange-700 dark:bg-white/[0.04] dark:text-gray-200 dark:hover:bg-white/10'"
                                ></button>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Footer Presets & Done --}}
                <div class="flex items-center justify-between border-t border-gray-100 bg-gray-50/70 px-3 py-2 dark:border-white/[0.06] dark:bg-white/[0.02]">
                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            x-on:click="applyPreset(9, 0, 'AM')"
                            class="rounded-lg px-2 py-1 text-[11px] font-medium text-gray-600 transition hover:bg-white hover:text-gray-900 hover:shadow-xs dark:text-gray-300 dark:hover:bg-white/10"
                        >9 AM</button>
                        <button
                            type="button"
                            x-on:click="applyPreset(12, 0, 'PM')"
                            class="rounded-lg px-2 py-1 text-[11px] font-medium text-gray-600 transition hover:bg-white hover:text-gray-900 hover:shadow-xs dark:text-gray-300 dark:hover:bg-white/10"
                        >12 PM</button>
                        <button
                            type="button"
                            x-on:click="applyPreset(5, 0, 'PM')"
                            class="rounded-lg px-2 py-1 text-[11px] font-medium text-gray-600 transition hover:bg-white hover:text-gray-900 hover:shadow-xs dark:text-gray-300 dark:hover:bg-white/10"
                        >5 PM</button>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button
                            x-cloak
                            x-show="clearable && formattedTimeOnly !== ''"
                            type="button"
                            x-on:click="clearTime()"
                            class="rounded-lg px-2 py-1 text-xs font-medium text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"
                        >Clear</button>
                        <button
                            type="button"
                            x-on:click="commitState(); closePanel();"
                            class="rounded-lg bg-gradient-to-r from-orange-500 to-amber-500 px-3 py-1 text-xs font-bold text-white shadow-sm transition hover:brightness-105"
                        >Done</button>
                    </div>
                </div>
            </div>
        </div>
    </x-filament::input.wrapper>
</x-dynamic-component>
