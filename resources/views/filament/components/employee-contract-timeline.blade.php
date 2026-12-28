@php
    $record = (isset($getRecord) && is_callable($getRecord)) ? $getRecord() : ($record ?? null);
    $contracts = $record instanceof \App\Models\Employee
        ? $record->contracts()->with(['printedBy:id,name', 'signedBy:id,name', 'copyProvidedBy:id,name'])->get()
        : collect();
    $current = $contracts->firstWhere('is_current', true) ?? $contracts->first();
    $history = $current ? $contracts->where('id', '!=', $current->id)->values() : collect();
    $stage = \App\Models\EmployeeContract::stageStatusFor($current);
@endphp

@if ($record instanceof \App\Models\Employee)
    <div class="space-y-4">
        @php
            $stepsCompleted = (int) ($current?->completed_steps_count ?? 0);
            $progressPercent = (int) round(($stepsCompleted / 3) * 100);
        @endphp
        <div class="rounded-2xl border border-gray-200/85 bg-white/85 p-4 shadow-sm backdrop-blur-md dark:border-white/10 dark:bg-[#0d111c]/90">
            <div class="flex flex-col gap-2 border-b border-gray-100 pb-3 dark:border-white/10 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-orange-500/12 text-orange-600 dark:text-orange-400">
                        <x-filament::icon icon="heroicon-o-document-check" class="h-5 w-5" />
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h4 class="text-sm font-bold text-gray-950 dark:text-white">
                                {{ $current?->contract_label ?? 'Employment Contract Status' }}
                            </h4>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ match ($stage) {
                                \App\Models\EmployeeContract::STAGE_COMPLETED => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200',
                                \App\Models\EmployeeContract::STAGE_COPY_PROVIDED => 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-200',
                                \App\Models\EmployeeContract::STAGE_SIGNED => 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-200',
                                \App\Models\EmployeeContract::STAGE_PRINTED => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200',
                                default => 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',
                            } }}">
                                {{ $stage }} ({{ $stepsCompleted }}/3)
                            </span>
                        </div>
                        <p class="text-xs text-gray-600 dark:text-gray-400">
                            Tracks contract printing, employee signing, and employee copy handover milestones.
                        </p>
                    </div>
                </div>

                @if ($current && filled($current->attachment_path))
                    <a
                        href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($current->attachment_path) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-sky-300 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 transition hover:bg-sky-100 dark:border-sky-500/30 dark:bg-sky-950/30 dark:text-sky-200"
                    >
                        <x-filament::icon icon="heroicon-o-arrow-down-tray" class="h-3.5 w-3.5" />
                        <span>View Scanned Contract</span>
                    </a>
                @endif
            </div>

            <div class="mt-3 flex items-center gap-3">
                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-gray-200/80 dark:bg-white/10">
                    <div
                        class="h-full rounded-full transition-all duration-500 {{ $stepsCompleted >= 3 ? 'bg-emerald-500' : ($stepsCompleted > 0 ? 'bg-orange-500' : 'bg-gray-400') }}"
                        style="width: {{ $progressPercent }}%;"
                    ></div>
                </div>
                <span class="font-mono text-[11px] font-semibold text-gray-600 dark:text-gray-400">{{ $progressPercent }}%</span>
            </div>

            <div class="mt-3.5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                @foreach ([
                    ['key' => 'printed', 'title' => '1. Contract Printed', 'icon' => 'heroicon-o-printer', 'by' => 'printedBy', 'color' => 'amber'],
                    ['key' => 'signed', 'title' => '2. Contract Signed', 'icon' => 'heroicon-o-pencil-square', 'by' => 'signedBy', 'color' => 'orange'],
                    ['key' => 'copy_provided', 'title' => '3. Copy Provided', 'icon' => 'heroicon-o-hand-raised', 'by' => 'copyProvidedBy', 'color' => 'emerald'],
                ] as $step)
                    @php
                        $formatted = $current?->formatMilestoneDate($step['key']);
                        $actor = $current?->{$step['by']}?->name;
                    @endphp
                    <div class="rounded-xl border p-3 {{ $formatted ? 'border-emerald-200/80 bg-emerald-50/40 dark:border-emerald-500/25 dark:bg-emerald-950/15' : 'border-gray-200/70 bg-gray-50/60 dark:border-white/10 dark:bg-white/[0.02]' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-1.5 text-xs font-bold {{ $formatted ? 'text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400' }}">
                                <x-filament::icon :icon="$step['icon']" class="h-4 w-4 {{ $formatted ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400' }}" />
                                {{ $step['title'] }}
                            </span>
                            @if ($formatted)
                                <span class="rounded-full bg-emerald-500/15 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 dark:text-emerald-300">Done</span>
                            @else
                                <span class="rounded-full bg-gray-200/70 px-1.5 py-0.5 text-[10px] font-medium text-gray-500 dark:bg-white/10 dark:text-gray-400">Pending</span>
                            @endif
                        </div>

                        <div class="mt-2 font-mono text-xs font-semibold {{ $formatted ? 'text-gray-900 dark:text-gray-100' : 'text-gray-400 dark:text-gray-500' }}">
                            {{ $formatted ?? 'Not recorded yet' }}
                        </div>

                        @if ($actor)
                            <div class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                Recorded by {{ $actor }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($current && filled($current->remarks))
                <div class="mt-3 rounded-xl border border-gray-200/70 bg-gray-50/80 px-3 py-2 text-xs text-gray-700 dark:border-white/10 dark:bg-white/[0.03] dark:text-gray-300">
                    <span class="font-semibold">Remarks:</span> {{ $current->remarks }}
                </div>
            @endif
        </div>

        @if ($history->isNotEmpty())
            <div class="rounded-2xl border border-gray-200/70 bg-white/55 p-4 backdrop-blur-md dark:border-white/10 dark:bg-white/[0.04]">
                <div class="mb-2.5 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    Previous / Renewal Contract History ({{ $history->count() }})
                </div>
                <div class="space-y-2">
                    @foreach ($history as $prev)
                        <div class="flex flex-col gap-1.5 rounded-xl border border-gray-200/70 bg-gray-50/60 p-3 text-xs dark:border-white/10 dark:bg-white/[0.02] sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <span class="font-bold text-gray-900 dark:text-white">{{ $prev->contract_label }}</span>
                                <span class="ml-2 rounded-full bg-gray-200/80 px-2 py-0.5 text-[10px] font-semibold text-gray-700 dark:bg-white/10 dark:text-gray-300">
                                    {{ $prev->stage_status }}
                                </span>
                                <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-gray-500 dark:text-gray-400">
                                    <span>Printed: {{ $prev->formatMilestoneDate('printed') ?? '—' }}</span>
                                    <span>Signed: {{ $prev->formatMilestoneDate('signed') ?? '—' }}</span>
                                    <span>Copy: {{ $prev->formatMilestoneDate('copy_provided') ?? '—' }}</span>
                                </div>
                            </div>

                            @if (filled($prev->attachment_path))
                                <a
                                    href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($prev->attachment_path) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="shrink-0 text-xs font-semibold text-sky-600 hover:underline dark:text-sky-400"
                                >
                                    View Scan
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endif
