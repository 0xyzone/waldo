@php
    $record = $getRecord();
    $initialHotkey = $record->hotkeys->first()?->hotkey;
@endphp

<div wire:key="inline-hotkey-{{ $record->id }}"
    x-data="{
        hotkey: @js($initialHotkey),
        recording: false,
        saving: false,
        error: '',
        formatHotkey(val) {
            if (!val) return '';
            return window.WaldoOtHotkeys ? window.WaldoOtHotkeys.formatLabel(val) : String(val).toUpperCase();
        },
        startRecording() {
            this.error = '';
            this.recording = true;
        },
        async handleWindowKeydown(e) {
            if (!this.recording) return;
            e.preventDefault();
            e.stopPropagation();

            if (e.key === 'Escape') {
                this.recording = false;
                return;
            }

            if (!window.WaldoOtHotkeys) return;

            const parsed = window.WaldoOtHotkeys.normalizeEvent(e);
            if (parsed.isModifierOnly) return;

            const err = window.WaldoOtHotkeys.validateCombo(parsed);
            if (err) {
                this.error = err;
                return;
            }

            await this.persistHotkey(parsed.combo);
        },
        async persistHotkey(combo) {
            this.saving = true;
            this.error = '';
            const res = await $wire.saveInlineHotkey({{ $record->id }}, combo);
            this.saving = false;

            if (!res || !res.ok) {
                this.error = res?.error || 'Could not save hotkey.';
                this.recording = false;
                return;
            }

            this.hotkey = res.hotkey;
            this.recording = false;
        }
    }"
    x-on:keydown.window.capture="handleWindowKeydown($event)"
    x-on:click.outside="recording = false"
    x-on:click.stop
    class="py-1">
    <div class="inline-flex items-center gap-1.5">
        <button type="button"
            x-on:click.stop="startRecording()"
            :disabled="saving"
            class="inline-flex h-7 items-center gap-1.5 rounded-md border px-2.5 text-xs font-medium transition focus:outline-none"
            :class="recording
                ? 'border-primary-500 bg-primary-50 text-primary-700 ring-2 ring-primary-500/30 dark:bg-primary-900/40 dark:text-primary-200'
                : (hotkey
                    ? 'border-primary-300 bg-primary-50/70 text-primary-800 hover:bg-primary-100 dark:border-primary-700/60 dark:bg-primary-900/25 dark:text-primary-200'
                    : 'border-dashed border-gray-300 bg-transparent text-gray-500 hover:border-gray-400 hover:text-gray-700 dark:border-white/20 dark:text-gray-400 dark:hover:text-gray-200')">
            <span x-show="recording" class="animate-pulse">Press key... (Esc)</span>
            <kbd x-show="!recording && hotkey" x-text="formatHotkey(hotkey)" class="font-mono font-bold"></kbd>
            <span x-show="!recording && !hotkey">+ Assign Hotkey</span>
        </button>

        <button type="button"
            x-show="hotkey && !recording"
            x-on:click.stop="persistHotkey(null)"
            :disabled="saving"
            title="Clear hotkey"
            class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-gray-200 text-xs text-gray-500 hover:border-danger-300 hover:bg-danger-50 hover:text-danger-600 dark:border-white/10 dark:text-gray-400 dark:hover:bg-danger-900/20 dark:hover:text-danger-400">
            ✕
        </button>
    </div>

    <p x-show="error" x-text="error" class="mt-1 text-[11px] font-medium text-danger-600 dark:text-danger-400"></p>
</div>
