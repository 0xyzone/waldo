@php
    /** @var \App\Models\Employee $record */
    $record = $getRecord();
    $ssid = filled($record->ssid) ? (string) $record->ssid : null;
    $canQuickAssign = \App\Filament\Resources\Employees\Tables\EmployeesTable::canQuickAssignSsid($record);
    $employeeCode = (string) $record->employee_code;
@endphp

@if ($ssid !== null)
    <div
        wire:key="emp-ssid-{{ $employeeCode }}-{{ md5($ssid) }}"
        x-data="{
            savedSsid: @js($ssid),
            copySsid() {
                window.navigator?.clipboard?.writeText(this.savedSsid);
                try {
                    if (typeof $tooltip === 'function') {
                        $tooltip('SSID copied', { theme: $store?.theme, timeout: 1500 });
                    }
                } catch (_e) {
                    // Ignore if tooltip store is unavailable
                }
            },
        }"
        class="fi-ta-text fi-inline flex min-w-0 w-full items-center gap-1.5 text-sm"
    >
        <div
            role="button"
            tabindex="0"
            title="Click to copy SSID"
            x-on:click.prevent.stop="copySsid()"
            x-on:keydown.enter.prevent.stop="copySsid()"
            x-on:keydown.space.prevent.stop="copySsid()"
            class="flex min-w-0 items-center gap-1.5 cursor-pointer text-gray-500 dark:text-gray-400 hover:opacity-85"
        >
            <x-filament::icon icon="heroicon-o-document-text" class="h-5 w-5 shrink-0 text-primary-500" />
            <span x-text="savedSsid" class="truncate"></span>
        </div>
    </div>
@elseif ($canQuickAssign)
    <div
        wire:key="emp-ssid-{{ $employeeCode }}-empty-editable"
        x-data="{
            editing: false,
            saving: false,
            invalid: false,
            draft: '',
            savedSsid: null,
            employeeCode: @js($employeeCode),
            openEditor() {
                if (this.saving || this.savedSsid) {
                    return;
                }
                this.invalid = false;
                this.draft = '';
                this.editing = true;
                const focusInput = () => {
                    const el = this.$refs.ssidInput;
                    if (el && typeof el.focus === 'function') {
                        el.focus({ preventScroll: true });
                    }
                };
                this.$nextTick(() => {
                    focusInput();
                    requestAnimationFrame(focusInput);
                    setTimeout(focusInput, 30);
                });
            },
            cancel() {
                if (this.saving) {
                    return;
                }
                this.editing = false;
                this.invalid = false;
                this.draft = '';
            },
            async save() {
                if (this.saving) {
                    return;
                }
                const value = (this.draft || '').trim();
                if (!value) {
                    this.invalid = true;
                    this.$nextTick(() => this.$refs.ssidInput?.focus());
                    return;
                }
                this.invalid = false;
                this.saving = true;
                try {
                    const saved = await this.$wire.assignSsidInline(this.employeeCode, value);
                    if (typeof saved === 'string' && saved.length > 0) {
                        this.savedSsid = saved;
                        this.editing = false;
                        this.draft = '';
                    }
                } finally {
                    this.saving = false;
                }
            },
            copySsid() {
                if (!this.savedSsid) {
                    return;
                }
                window.navigator?.clipboard?.writeText(this.savedSsid);
                try {
                    if (typeof $tooltip === 'function') {
                        $tooltip('SSID copied', { theme: $store?.theme, timeout: 1500 });
                    }
                } catch (_e) {
                    // Ignore if tooltip store is unavailable
                }
            },
        }"
        x-on:click.outside="if (editing && !saving) cancel()"
        class="fi-ta-text fi-inline flex min-w-0 w-full items-center gap-1.5 text-sm"
    >
        <template x-if="!editing && savedSsid">
            <div
                role="button"
                tabindex="0"
                title="Click to copy SSID"
                x-on:click.prevent.stop="copySsid()"
                x-on:keydown.enter.prevent.stop="copySsid()"
                x-on:keydown.space.prevent.stop="copySsid()"
                class="flex min-w-0 items-center gap-1.5 cursor-pointer text-gray-500 dark:text-gray-400 hover:opacity-85"
            >
                <x-filament::icon icon="heroicon-o-document-text" class="h-5 w-5 shrink-0 text-primary-500" />
                <span x-text="savedSsid" class="truncate"></span>
            </div>
        </template>

        <div
            x-show="!editing && !savedSsid"
            role="button"
            tabindex="0"
            title="Click to add SSF ID inline"
            x-on:mousedown.prevent.stop
            x-on:click.prevent.stop="openEditor()"
            x-on:keydown.enter.prevent.stop="openEditor()"
            x-on:keydown.space.prevent.stop="openEditor()"
            class="flex min-w-0 items-center gap-1.5 cursor-pointer text-danger-600 dark:text-danger-400 hover:opacity-80"
        >
            <x-filament::icon icon="heroicon-o-document-text" class="h-5 w-5 shrink-0 text-primary-500" />
            <span class="truncate underline decoration-dashed underline-offset-4">SSID not assigned</span>
        </div>

        <div
            x-show="editing"
            x-cloak
            x-on:click.stop
            x-on:mousedown.stop
            class="flex w-full min-w-0 items-center gap-1"
        >
            <input
                x-ref="ssidInput"
                type="text"
                x-model="draft"
                placeholder="Enter SSF ID..."
                maxlength="255"
                :disabled="saving"
                aria-label="SSF ID"
                x-on:click.stop
                x-on:input="invalid = false"
                x-on:keydown.enter.prevent.stop="save()"
                x-on:keydown.escape.prevent.stop="cancel()"
                x-on:keydown.space.stop
                x-on:keyup.space.prevent.stop
                :class="invalid
                    ? 'border-danger-500 focus:ring-danger-500/30 dark:border-danger-400'
                    : 'border-primary-500/80 focus:ring-primary-500/30 dark:border-primary-400/70'"
                class="min-w-0 flex-1 rounded-md border bg-white px-2 py-0.5 text-xs font-medium text-gray-900 shadow-xs outline-hidden focus:ring-2 dark:bg-gray-900 dark:text-white"
            />
            <span
                role="button"
                tabindex="0"
                title="Save SSF ID"
                x-on:mousedown.prevent.stop
                x-on:click.prevent.stop="save()"
                x-on:keydown.enter.prevent.stop="save()"
                x-on:keydown.space.prevent.stop="save()"
                :class="saving ? 'opacity-50 pointer-events-none' : 'cursor-pointer'"
                class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-emerald-600 text-white hover:bg-emerald-500"
            >
                <x-filament::icon icon="heroicon-m-check" class="h-3.5 w-3.5" />
            </span>
            <span
                role="button"
                tabindex="0"
                title="Cancel"
                x-on:mousedown.prevent.stop
                x-on:click.prevent.stop="cancel()"
                x-on:keydown.enter.prevent.stop="cancel()"
                x-on:keydown.space.prevent.stop="cancel()"
                :class="saving ? 'opacity-50 pointer-events-none' : 'cursor-pointer'"
                class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-gray-200 text-gray-700 hover:bg-gray-300 dark:bg-white/10 dark:text-gray-300 dark:hover:bg-white/20"
            >
                <x-filament::icon icon="heroicon-m-x-mark" class="h-3.5 w-3.5" />
            </span>
        </div>
    </div>
@else
    <div
        wire:key="emp-ssid-{{ $employeeCode }}-empty-readonly"
        class="fi-ta-text fi-inline flex min-w-0 w-full items-center gap-1.5 text-sm text-danger-600 dark:text-danger-400"
    >
        <x-filament::icon icon="heroicon-o-document-text" class="h-5 w-5 shrink-0 text-primary-500" />
        <span class="truncate">SSID not assigned</span>
    </div>
@endif
