<x-filament-panels::page>
    <div class="space-y-6">
        <form wire:submit="save" class="space-y-6">
            {{ $this->form }}

            @if ($this->canShield('save'))
                <div class="flex items-center justify-end gap-3">
                    <x-filament::button type="submit" icon="heroicon-m-check">
                        Save OT Exclusion Settings
                    </x-filament::button>
                </div>
            @endif
        </form>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="border-b border-gray-200 px-5 py-4 dark:border-white/10">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white">Configured User Exclusions</h3>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Users listed below will not see their excluded employees or excluded departments when viewing or entering OT hours.
                </p>
            </div>

            @php
                $configuredUsers = $this->configuredExclusions;
                $canEdit = $this->canShield('save');
            @endphp

            @if ($configuredUsers->isEmpty())
                <div class="px-5 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                    No user-level OT employee exclusions are configured yet. Select a user above to exclude specific employees or departments.
                </div>
            @else
                <div class="divide-y divide-gray-200 dark:divide-white/10">
                    @foreach ($configuredUsers as $configuredUser)
                        <div wire:key="ot-exclusion-user-{{ $configuredUser->id }}"
                            class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                            <div class="space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $configuredUser->name }}</span>
                                    @if ($configuredUser->email)
                                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $configuredUser->email }}</span>
                                    @endif
                                    @if ($configuredUser->assignedOtBlocks->isNotEmpty())
                                        <span class="rounded-md bg-primary-50 px-2 py-0.5 text-[11px] font-medium text-primary-700 dark:bg-primary-900/30 dark:text-primary-300">
                                            Blocks: {{ $configuredUser->assignedOtBlocks->pluck('name')->join(', ') }}
                                        </span>
                                    @endif
                                    @if (! ($configuredUser->can_view_other_ot_blocks ?? true))
                                        <span class="rounded-md bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                            Other Blocks: Hidden
                                        </span>
                                    @endif
                                </div>

                                @if ($configuredUser->otExcludedDepartments->isNotEmpty())
                                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                        <span class="font-medium text-gray-500 dark:text-gray-400">Excluded Departments:</span>
                                        @foreach ($configuredUser->otExcludedDepartments as $dept)
                                            <span class="rounded-md bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                                {{ $dept->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($configuredUser->otExcludedEmployees->isNotEmpty())
                                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                        <span class="font-medium text-gray-500 dark:text-gray-400">
                                            Excluded Employees ({{ $configuredUser->otExcludedEmployees->count() }}):
                                        </span>
                                        @foreach ($configuredUser->otExcludedEmployees as $emp)
                                            <span class="rounded-md bg-danger-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-danger-700 dark:bg-danger-900/30 dark:text-danger-300">
                                                {{ strtoupper($emp->employee_code) }} &bull; {{ $emp->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            @if ($canEdit)
                                <div class="flex shrink-0 items-center gap-2">
                                    <x-filament::button size="xs" color="gray" wire:click="editUser({{ $configuredUser->id }})">
                                        Edit
                                    </x-filament::button>
                                    <x-filament::button size="xs" color="danger" outlined
                                        wire:click="clearUserExclusions({{ $configuredUser->id }})"
                                        wire:confirm="Remove all OT exclusions for {{ $configuredUser->name }}?">
                                        Clear
                                    </x-filament::button>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
