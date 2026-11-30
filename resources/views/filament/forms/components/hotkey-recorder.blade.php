<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div x-data="{
        state: $wire.$entangle('{{ $getStatePath() }}'),
        recording: false,
        error: '',
        formatHotkey(val) {
            if (!val) return '';
            return window.WaldoOtHotkeys ? window.WaldoOtHotkeys.formatLabel(val) : String(val).toUpperCase();
        },
        startRecording() {
            this.recording = true;
            this.error = '';
        },
        handleWindowKeydown(e) {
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

            this.state = parsed.combo;
            this.recording = false;
            this.error = '';
        },
        clearHotkey() {
            this.state = null;
            this.recording = false;
            this.error = '';
        }
    }"
        x-on:keydown.window.capture="handleWindowKeydown($event)"
        x-on:click.outside="recording = false"
        class="space-y-1.5">
        <div class="flex items-center gap-2">
            <button type="button"
                x-on:click.stop="startRecording()"
                class="flex h-10 min-w-[220px] items-center justify-between rounded-lg border px-3 text-sm transition focus:outline-none"
                :class="recording
                    ? 'border-primary-500 bg-primary-50 text-primary-700 ring-2 ring-primary-500/30 dark:bg-primary-900/30 dark:text-primary-200'
                    : 'border-gray-300 bg-white text-gray-800 hover:border-gray-400 dark:border-white/15 dark:bg-gray-900 dark:text-white'">
                <span x-show="recording" class="animate-pulse font-medium">Press any key or combo... (Esc)</span>
                <span x-show="!recording && state" class="font-mono font-semibold" x-text="formatHotkey(state)"></span>
                <span x-show="!recording && !state" class="text-gray-400">Click to record personal hotkey...</span>
            </button>

            <button type="button"
                x-show="state"
                x-on:click.stop="clearHotkey()"
                class="h-10 rounded-lg border border-gray-300 px-3 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-white/15 dark:text-gray-300 dark:hover:bg-white/5">
                Clear
            </button>
        </div>

        <p x-show="error" x-text="error" class="text-xs font-medium text-danger-600 dark:text-danger-400"></p>
    </div>
</x-dynamic-component>
