<div x-data="{ dismissed: [] }" class="space-y-3 text-xs">
    @if ($items->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 p-6 text-center text-gray-500 dark:border-white/15 dark:text-gray-400">
            No employees are currently waiting in the Next Batch Reprint Queue.
        </div>
    @else
        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
            <table class="w-full text-left border-collapse">
                <thead class="bg-gray-50 dark:bg-white/5 text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <tr>
                        <th class="px-3 py-2">Code</th>
                        <th class="px-3 py-2">Employee (Live Info)</th>
                        <th class="px-3 py-2">Reason</th>
                        <th class="px-3 py-2">Source Batch &amp; Notes</th>
                        <th class="px-3 py-2 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                    @foreach ($items as $item)
                        @php
                            $emp = $item->employee;
                            $liveName = trim((string) ($emp?->name ?: $item->employee_name));
                            $liveDept = $emp?->department?->name ?? $item->department ?? '—';
                            $liveDesig = $emp?->designation?->name ?? $item->designation ?? '—';
                            $empStatus = $emp?->employee_status ?? 'Active';
                            $isDamaged = $item->reason_type === \App\Models\IdCardReprintQueueItem::REASON_DAMAGED;
                            $isLeft = in_array($empStatus, \App\Models\IdCardPrintReportItem::TERMINATED_OR_LEFT_STATUSES, true);
                        @endphp
                        <tr x-show="!dismissed.includes({{ $item->id }})" class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                            <td class="px-3 py-2.5 font-mono font-bold text-gray-900 dark:text-white whitespace-nowrap">
                                {{ $item->employee_code }}
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="font-semibold text-gray-900 dark:text-white">{{ $liveName }}</div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400">
                                    {{ $liveDept }} • {{ $liveDesig }}
                                </div>
                                @if ($isLeft)
                                    <span class="mt-1 inline-block rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                                        Now {{ $empStatus }} (will auto-skip)
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $isDamaged
                                    ? 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300'
                                    : 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300' }}">
                                    {{ \App\Models\IdCardReprintQueueItem::reasonLabel($item->reason_type) }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 max-w-xs">
                                @if ($item->sourceReport)
                                    <div class="text-[11px] font-medium text-gray-700 dark:text-gray-300">
                                        From: {{ $item->sourceReport->title }}
                                    </div>
                                @endif
                                @if ($item->reason_notes)
                                    <div class="text-[11px] text-gray-500 dark:text-gray-400 break-words">
                                        {{ $item->reason_notes }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                <button
                                    type="button"
                                    x-on:click="dismissed.push({{ $item->id }}); $wire.removeQueuedReprint({{ $item->id }})"
                                    class="rounded-lg border border-gray-300 px-2.5 py-1 text-[11px] font-semibold text-gray-700 hover:bg-gray-100 dark:border-white/15 dark:text-gray-300 dark:hover:bg-white/10 cursor-pointer"
                                >
                                    Dismiss
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
