<x-filament-panels::page>
    <div class="space-y-6">
        @php
            $monthOptions = collect(range(1, 12))
                ->mapWithKeys(fn (int $m): array => [$m => \Carbon\Carbon::create()->month($m)->format('F')])
                ->all();

            $yearOptions = collect(range(now()->year - 2, now()->year + 1))
                ->mapWithKeys(fn (int $y): array => [$y => (string) $y])
                ->all();
        @endphp

        <div class="flex flex-wrap items-end gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-gray-900">
            <div class="w-44 sm:w-48" wire:key="ot-summary-month-wrap">
                <label for="ot-summary-month" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Month</label>
                <x-theme-select
                    id="ot-summary-month"
                    wire-model="month"
                    icon="heroicon-m-calendar"
                    size="md"
                    panel-min-width="176px"
                    trigger-class="ring-gray-300/80 dark:ring-white/12"
                    :options="$monthOptions"
                />
            </div>

            <div class="w-32 sm:w-36" wire:key="ot-summary-year-wrap">
                <label for="ot-summary-year" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Year</label>
                <x-theme-select
                    id="ot-summary-year"
                    wire-model="year"
                    icon="heroicon-m-calendar-days"
                    size="md"
                    panel-min-width="128px"
                    trigger-class="ring-gray-300/80 dark:ring-white/12"
                    :options="$yearOptions"
                />
            </div>
        </div>

        @php
            $blockSummary = $this->getBlockSummary();
            $employeeSummary = $this->getEmployeeSummary();
        @endphp

        <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-white/10 dark:bg-gray-900">
            <h2 class="mb-3 text-base font-semibold text-gray-900 dark:text-white">Block-wise OT Summary</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <tr>
                            <th class="px-3 py-2">Block</th>
                            <th class="px-3 py-2 text-right">Normal OT (×1.5)</th>
                            <th class="px-3 py-2 text-right">Special OT (×2)</th>
                            <th class="px-3 py-2 text-right">Total Hours</th>
                            <th class="px-3 py-2 text-right">Entries</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @forelse ($blockSummary as $row)
                            <tr>
                                <td class="px-3 py-2 font-medium text-gray-900 dark:text-white">{{ $row['block'] }}</td>
                                <td class="px-3 py-2 text-right">{{ number_format($row['normal_hours'], 2) }}</td>
                                <td class="px-3 py-2 text-right text-amber-600 dark:text-amber-400">{{ number_format($row['special_hours'], 2) }}</td>
                                <td class="px-3 py-2 text-right font-semibold">{{ number_format($row['total_hours'], 2) }}</td>
                                <td class="px-3 py-2 text-right text-gray-500">{{ $row['entries_count'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-6 text-center text-gray-500">No OT entries for this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-white/10 dark:bg-gray-900">
            <h2 class="mb-3 text-base font-semibold text-gray-900 dark:text-white">Employee OT Summary (Finance &amp; Block Breakdown)</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <tr>
                            <th class="px-3 py-2">Code</th>
                            <th class="px-3 py-2">Name</th>
                            <th class="px-3 py-2">Department</th>
                            <th class="px-3 py-2 text-right">Normal Adj.</th>
                            <th class="px-3 py-2 text-right">Normal OT (×1.5)</th>
                            <th class="px-3 py-2 text-right">Special Adj.</th>
                            <th class="px-3 py-2 text-right">Special OT (×2)</th>
                            <th class="px-3 py-2 text-right">Total Hours</th>
                            <th class="px-3 py-2">Blocks Breakdown</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @forelse ($employeeSummary as $row)
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">{{ $row['employee_code'] }}</td>
                                <td class="px-3 py-2 font-medium text-gray-900 dark:text-white">{{ $row['name'] }}</td>
                                <td class="px-3 py-2 text-gray-600 dark:text-gray-300">{{ $row['department'] }}</td>
                                <td class="px-3 py-2 text-right text-blue-600 dark:text-blue-400">{{ $row['normal_adj'] != 0 ? ($row['normal_adj'] > 0 ? '+' : '').number_format($row['normal_adj'], 2) : '0.00' }}</td>
                                <td class="px-3 py-2 text-right">{{ number_format($row['normal_hours'], 2) }}</td>
                                <td class="px-3 py-2 text-right text-amber-600 dark:text-amber-400">{{ $row['special_adj'] != 0 ? ($row['special_adj'] > 0 ? '+' : '').number_format($row['special_adj'], 2) : '0.00' }}</td>
                                <td class="px-3 py-2 text-right text-amber-600 dark:text-amber-400">{{ number_format($row['special_hours'], 2) }}</td>
                                <td class="px-3 py-2 text-right font-semibold">{{ number_format($row['total_hours'], 2) }}</td>
                                <td class="px-3 py-2">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($row['blocks'] as $blockName => $hrs)
                                            <span class="inline-flex items-center rounded bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700 dark:bg-white/10 dark:text-gray-200">
                                                {{ $blockName }}: {{ number_format($hrs, 2) }}h
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-3 py-6 text-center text-gray-500">No OT entries for this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
