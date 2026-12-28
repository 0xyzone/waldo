<x-filament-panels::page>
    <div class="space-y-6">
        @if ($this->plainTextToken)
            <div
                x-data="{ copied: false }"
                class="rounded-2xl border border-emerald-500/40 bg-emerald-50 p-5 dark:border-emerald-500/30 dark:bg-emerald-950/30"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-emerald-900 dark:text-emerald-200">
                            New Bearer Token Ready
                        </h3>
                        <p class="mt-1 text-xs text-emerald-800 dark:text-emerald-300">
                            Save this token securely now. Once dismissed, it cannot be recovered.
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="dismissPlainToken"
                        class="rounded-lg border border-emerald-600/30 px-2.5 py-1 text-xs font-medium text-emerald-800 hover:bg-emerald-500/10 dark:text-emerald-200"
                    >
                        Dismiss
                    </button>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <code class="flex-1 select-all break-all rounded-xl border border-emerald-600/25 bg-white px-3.5 py-2 font-mono text-xs text-slate-900 dark:bg-black/40 dark:text-emerald-100">
                        {{ $this->plainTextToken }}
                    </code>
                    <button
                        type="button"
                        @click="navigator.clipboard.writeText(@js($this->plainTextToken)).then(() => { copied = true; setTimeout(() => copied = false, 2000); })"
                        class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-500"
                        x-text="copied ? 'Copied!' : 'Copy Token'"
                    ></button>
                </div>
            </div>
        @endif

        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-xs dark:border-white/10 dark:bg-gray-900">
            <h3 class="text-base font-semibold text-gray-950 dark:text-white">Create New Token</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                Use generated tokens via <code class="font-mono">Authorization: Bearer &lt;token&gt;</code> on <code class="font-mono">/api/v1/employees</code>.
            </p>

            <form wire:submit="createToken" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3 sm:items-end">
                <div>
                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300">Token Name</label>
                    <input
                        type="text"
                        wire:model="tokenName"
                        placeholder="e.g. Payroll Sync Service"
                        required
                        class="mt-1.5 w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-primary-500 focus:outline-none dark:border-white/15 dark:bg-gray-950 dark:text-white"
                    />
                    @error('tokenName')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300">Permission Scope</label>
                    <select
                        wire:model="tokenScope"
                        class="mt-1.5 w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-primary-500 focus:outline-none dark:border-white/15 dark:bg-gray-950 dark:text-white"
                    >
                        <option value="employees:read">Read Employees Only (employees:read)</option>
                        <option value="*">Full API Access (*)</option>
                    </select>
                </div>

                <div>
                    <button
                        type="submit"
                        class="w-full rounded-xl bg-primary-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-primary-500 sm:w-auto"
                    >
                        Generate Token
                    </button>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xs dark:border-white/10 dark:bg-gray-900">
            <div class="border-b border-gray-200 px-6 py-4 dark:border-white/10">
                <h3 class="text-base font-semibold text-gray-950 dark:text-white">Active Tokens</h3>
            </div>

            @if ($this->tokens->isEmpty())
                <div class="px-6 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                    No API tokens issued yet.
                </div>
            @else
                <div class="divide-y divide-gray-200 dark:divide-white/10">
                    @foreach ($this->tokens as $token)
                        <div class="flex flex-wrap items-center justify-between gap-4 px-6 py-4">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-semibold text-gray-950 dark:text-white">{{ $token->name }}</span>
                                    <span class="rounded-full bg-gray-100 px-2.5 py-0.5 font-mono text-[11px] text-gray-700 dark:bg-white/10 dark:text-gray-300">
                                        {{ implode(', ', $token->abilities ?? []) ?: '*' }}
                                    </span>
                                </div>
                                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    Created {{ $token->created_at?->diffForHumans() }} ·
                                    {{ $token->last_used_at ? 'Last used ' . $token->last_used_at->diffForHumans() : 'Never used' }}
                                </div>
                            </div>

                            <button
                                type="button"
                                wire:click="revokeToken({{ $token->id }})"
                                wire:confirm="Revoke API token '{{ $token->name }}'? Any integration using it will lose access immediately."
                                class="rounded-xl border border-rose-300 px-3.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-50 dark:border-rose-500/30 dark:text-rose-300 dark:hover:bg-rose-500/10"
                            >
                                Revoke
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
