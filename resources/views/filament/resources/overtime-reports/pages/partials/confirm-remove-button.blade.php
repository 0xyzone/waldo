<div x-data="{ confirming: false, removing: false }"
    x-on:click.outside="confirming = false"
    class="flex shrink-0 items-center gap-1.5">
    <button x-show="!confirming" type="button"
        x-on:click="confirming = true"
        class="rounded-md px-2 py-1 text-xs font-medium text-danger-600 transition hover:bg-danger-50 dark:text-danger-400 dark:hover:bg-danger-900/20">
        Remove
    </button>
    <div x-show="confirming" x-cloak class="flex items-center gap-1">
        <button type="button"
            x-bind:disabled="removing"
            x-on:click="if (removing) return; removing = true; $wire.{{ $method }}({{ $recordId }}).finally(() => { removing = false; confirming = false; })"
            class="rounded-md bg-danger-600 px-2 py-1 text-xs font-semibold text-white shadow-2xs transition hover:bg-danger-500 disabled:cursor-wait disabled:opacity-60">
            <span x-show="!removing">Confirm</span>
            <span x-show="removing" x-cloak>Removing...</span>
        </button>
        <button x-show="!removing" type="button"
            x-on:click="confirming = false"
            class="rounded-md border border-gray-300 bg-white px-2 py-1 text-xs font-medium text-gray-600 transition hover:bg-gray-50 dark:border-white/15 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/10">
            Cancel
        </button>
    </div>
</div>
