@php
    /** @var \App\Models\Employee $record */
    $record = $getRecord();
    $contract = $record->currentContract;
    $stage = \App\Models\EmployeeContract::stageStatusFor($contract);
    $contractsTotal = $record->contracts_count
        ?? ($record->relationLoaded('contracts') ? $record->contracts->count() : 0);
    $historyCount = max(0, ((int) $contractsTotal) - ($contract ? 1 : 0));

    $badgeClasses = match ($stage) {
        \App\Models\EmployeeContract::STAGE_COMPLETED => 'bg-emerald-500/15 text-emerald-700 ring-1 ring-emerald-500/30 dark:text-emerald-300',
        \App\Models\EmployeeContract::STAGE_COPY_PROVIDED => 'bg-sky-500/15 text-sky-700 ring-1 ring-sky-500/30 dark:text-sky-300',
        \App\Models\EmployeeContract::STAGE_SIGNED => 'bg-orange-500/15 text-orange-700 ring-1 ring-orange-500/30 dark:text-orange-300',
        \App\Models\EmployeeContract::STAGE_PRINTED => 'bg-amber-500/15 text-amber-700 ring-1 ring-amber-500/30 dark:text-amber-300',
        default => 'bg-gray-100 text-gray-500 ring-1 ring-gray-300/70 dark:bg-white/[0.06] dark:text-gray-400 dark:ring-white/10',
    };

    $steps = [
        [
            'label' => 'Printed',
            'fullLabel' => 'Contract Printed',
            'date' => $contract?->formatMilestoneDate('printed', 'd M y'),
            'fullDate' => $contract?->formatMilestoneDate('printed'),
            'doneClass' => 'border-amber-500/30 bg-amber-500/[0.08] dark:border-amber-400/25 dark:bg-amber-500/10',
            'iconClass' => 'text-amber-600 dark:text-amber-400',
            'titleClass' => 'text-amber-800 dark:text-amber-200',
        ],
        [
            'label' => 'Signed',
            'fullLabel' => 'Contract Signed',
            'date' => $contract?->formatMilestoneDate('signed', 'd M y'),
            'fullDate' => $contract?->formatMilestoneDate('signed'),
            'doneClass' => 'border-orange-500/30 bg-orange-500/[0.08] dark:border-orange-400/25 dark:bg-orange-500/10',
            'iconClass' => 'text-orange-600 dark:text-orange-400',
            'titleClass' => 'text-orange-800 dark:text-orange-200',
        ],
        [
            'label' => 'Copy',
            'fullLabel' => 'Copy Provided',
            'date' => $contract?->formatMilestoneDate('copy_provided', 'd M y'),
            'fullDate' => $contract?->formatMilestoneDate('copy_provided'),
            'doneClass' => 'border-emerald-500/30 bg-emerald-500/[0.08] dark:border-emerald-400/25 dark:bg-emerald-500/10',
            'iconClass' => 'text-emerald-600 dark:text-emerald-400',
            'titleClass' => 'text-emerald-800 dark:text-emerald-200',
        ],
    ];
@endphp

<div class="w-full border-t border-gray-200/70 pt-2.5 dark:border-white/8 mt-2.5">
    <div class="flex items-center justify-between gap-2">
        <div class="flex min-w-0 items-center gap-1.5">
            <x-filament::icon icon="heroicon-m-document-check" class="h-3.5 w-3.5 shrink-0 text-primary-500" />
            <span class="truncate text-xs font-medium text-gray-600 dark:text-gray-300">
                Contract
            </span>
            @if ($contract && $contract->contract_label !== 'Employment Contract')
                <span class="truncate rounded bg-gray-100 px-1.5 py-0.5 text-[10px] font-medium text-gray-500 dark:bg-white/5 dark:text-gray-400">
                    {{ $contract->contract_label }}
                </span>
            @endif
            @if ($historyCount > 0)
                <span title="{{ $historyCount }} previous contract(s)" class="shrink-0 rounded bg-indigo-500/15 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-600 dark:text-indigo-300">
                    +{{ $historyCount }}
                </span>
            @endif
        </div>

        <span class="inline-flex shrink-0 items-center rounded-full px-2 py-0.5 text-[10px] font-semibold leading-none {{ $badgeClasses }}">
            {{ $stage }}
        </span>
    </div>

    <div class="mt-2 grid grid-cols-3 gap-1.5">
        @foreach ($steps as $step)
            @php
                $isDone = filled($step['date']);
            @endphp
            <div
                title="{{ $step['fullLabel'] }}: {{ $isDone ? ($step['fullDate'] ?? $step['date']) : 'Pending' }}"
                class="flex flex-col justify-between rounded-lg border px-2 py-1.5 transition {{ $isDone ? $step['doneClass'] : 'border-gray-200/70 bg-gray-100/60 dark:border-white/[0.06] dark:bg-white/[0.025]' }}"
            >
                <div class="flex items-center gap-1">
                    @if ($isDone)
                        <svg viewBox="0 0 16 16" fill="currentColor" class="h-3 w-3 shrink-0 {{ $step['iconClass'] }}" aria-hidden="true">
                            <path fill-rule="evenodd" d="M8 15A7 7 0 1 0 8 1a7 7 0 0 0 0 14Zm3.844-8.791a.75.75 0 0 0-1.188-.918l-3.7 4.79-1.649-1.833a.75.75 0 1 0-1.114 1.004l2.25 2.5a.75.75 0 0 0 1.15-.043l4.25-5.5Z" clip-rule="evenodd" />
                        </svg>
                    @else
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full border border-gray-300 dark:border-gray-600"></span>
                    @endif
                    <span class="truncate text-[10px] font-semibold tracking-tight {{ $isDone ? $step['titleClass'] : 'text-gray-500 dark:text-gray-400' }}">
                        {{ $step['label'] }}
                    </span>
                </div>

                <div class="mt-1 truncate text-[10.5px] font-medium tabular-nums {{ $isDone ? 'text-gray-900 dark:text-white' : 'text-gray-400 dark:text-gray-500' }}">
                    {{ $step['date'] ?? '—' }}
                </div>
            </div>
        @endforeach
    </div>
</div>
