<div class="space-y-4">
    @if (empty($entries))
        <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500 dark:border-white/15 dark:text-gray-400">
            No action logs recorded yet for this record.
        </div>
    @else
        <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-white/10">
            <table class="w-full divide-y divide-gray-200 text-left text-xs dark:divide-white/10">
                <thead class="bg-gray-50 dark:bg-white/5">
                    <tr>
                        <th class="px-3 py-2.5 font-semibold text-gray-600 dark:text-gray-300">Timestamp</th>
                        @if ($showItemColumn ?? false)
                            <th class="px-3 py-2.5 font-semibold text-gray-600 dark:text-gray-300">Record</th>
                        @endif
                        <th class="px-3 py-2.5 font-semibold text-gray-600 dark:text-gray-300">Done By</th>
                        <th class="px-3 py-2.5 font-semibold text-gray-600 dark:text-gray-300">Action / Details</th>
                        <th class="px-3 py-2.5 font-semibold text-gray-600 dark:text-gray-300">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white dark:divide-white/5 dark:bg-gray-900">
                    @foreach ($entries as $entry)
                        @php
                            $status = strtolower((string) ($entry['status'] ?? ''));
                            $statusClasses = match ($status) {
                                'released' => 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-800/50',
                                'printed' => 'bg-sky-50 text-sky-700 ring-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:ring-sky-800/50',
                                'in office', 'pending' => 'bg-amber-50 text-amber-700 ring-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:ring-amber-800/50',
                                'on hold', 'deleted' => 'bg-rose-50 text-rose-700 ring-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:ring-rose-800/50',
                                default => 'bg-gray-100 text-gray-700 ring-gray-200 dark:bg-white/10 dark:text-gray-300 dark:ring-white/15',
                            };
                        @endphp
                        <tr class="align-top">
                            <td class="whitespace-nowrap px-3 py-2.5 text-gray-700 dark:text-gray-300">
                                @if (! empty($entry['timestamp']))
                                    <div class="font-medium">{{ $entry['timestamp']->format('d M, Y h:i A') }}</div>
                                    <div class="text-[11px] text-gray-400 dark:text-gray-500">{{ $entry['timestamp']->diffForHumans() }}</div>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            @if ($showItemColumn ?? false)
                                <td class="px-3 py-2.5 font-medium text-gray-800 dark:text-gray-200">
                                    {{ $entry['item_label'] ?? 'Batch' }}
                                </td>
                            @endif
                            <td class="whitespace-nowrap px-3 py-2.5 text-gray-700 dark:text-gray-300">
                                @if (filled($entry['done_by'] ?? null))
                                    <span class="font-medium">{{ $entry['done_by'] }}</span>
                                @else
                                    <span class="text-gray-400 dark:text-gray-600"></span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-gray-700 dark:text-gray-200">
                                <div>{{ $entry['description'] }}</div>
                                @if (! empty($entry['changes']) && is_array($entry['changes']))
                                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                                        @foreach ($entry['changes'] as $field => $diff)
                                            <span class="inline-flex items-center gap-1 rounded bg-gray-100 px-1.5 py-0.5 text-[10px] text-gray-600 dark:bg-white/5 dark:text-gray-400">
                                                <span class="font-semibold">{{ \Illuminate\Support\Str::headline($field) }}:</span>
                                                <span>{{ is_scalar($diff['old'] ?? null) && $diff['old'] !== '' ? $diff['old'] : '—' }}</span>
                                                <span>→</span>
                                                <span class="font-medium text-gray-900 dark:text-gray-200">{{ is_scalar($diff['new'] ?? null) && $diff['new'] !== '' ? $diff['new'] : '—' }}</span>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-2.5">
                                @if (filled($entry['status'] ?? null))
                                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-medium ring-1 {{ $statusClasses }}">
                                        {{ ucwords((string) $entry['status']) }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
