@php
    /** @var \App\Models\Employee $record */
    $record = $getRecord();
    $contract = $record->currentContract;
    $stage = \App\Models\EmployeeContract::stageStatusFor($contract);
    $historyCount = max(0, ($record->relationLoaded('contracts') ? $record->contracts->count() : 0) - ($contract ? 1 : 0));

    $badgeClasses = match ($stage) {
        \App\Models\EmployeeContract::STAGE_COMPLETED => 'bg-emerald-500/15 text-emerald-700 ring-1 ring-emerald-500/30 dark:text-emerald-300',
        \App\Models\EmployeeContract::STAGE_COPY_PROVIDED => 'bg-sky-500/15 text-sky-700 ring-1 ring-sky-500/30 dark:text-sky-300',
        \App\Models\EmployeeContract::STAGE_SIGNED => 'bg-orange-500/15 text-orange-700 ring-1 ring-orange-500/30 dark:text-orange-300',
        \App\Models\EmployeeContract::STAGE_PRINTED => 'bg-amber-500/15 text-amber-700 ring-1 ring-amber-500/30 dark:text-amber-300',
        default => 'bg-gray-100 text-gray-600 ring-1 ring-gray-300/80 dark:bg-white/10 dark:text-gray-300 dark:ring-white/15',
    };

    $printed = $contract?->formatMilestoneDateTime('printed');
    $signed = $contract?->formatMilestoneDateTime('signed');
    $copyProvided = $contract?->formatMilestoneDateTime('copy_provided');
@endphp

<div class="w-full rounded-xl border border-gray-200/80 bg-gray-50/70 p-2.5 dark:border-white/[0.08] dark:bg-white/[0.03]">
    <div class="flex items-center justify-between gap-2">
        <div class="flex min-w-0 items-center gap-1.5">
            <x-filament::icon icon="heroicon-o-document-check" class="h-3.5 w-3.5 shrink-0 text-gray-500 dark:text-gray-400" />
            <span class="truncate text-[11px] font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                Contract
            </span>
            @if ($contract && $contract->contract_label !== 'Employment Contract')
                <span class="truncate rounded bg-white/80 px-1.5 py-0.5 text-[10px] font-medium text-gray-500 dark:bg-white/5 dark:text-gray-400">
                    {{ $contract->contract_label }}
                </span>
            @endif
            @if ($historyCount > 0)
                <span class="shrink-0 rounded bg-indigo-500/10 px-1 py-0.5 text-[10px] font-semibold text-indigo-600 dark:text-indigo-300">
                    +{{ $historyCount }}
                </span>
            @endif
        </div>

        <span class="inline-flex shrink-0 items-center rounded-full px-2 py-0.5 text-[10px] font-bold {{ $badgeClasses }}">
            {{ $stage }}
        </span>
    </div>

    <div class="mt-2 space-y-1 text-[11px]">
        <div class="flex items-center justify-between gap-2 rounded-lg px-2 py-1 {{ $printed ? 'bg-amber-500/10 text-amber-800 dark:text-amber-200' : 'bg-white/60 text-gray-400 dark:bg-white/[0.03] dark:text-gray-500' }}">
            <span class="flex shrink-0 items-center gap-1.5 font-semibold">
                <span>{{ $printed ? '✓' : '○' }}</span>
                <span>Printed</span>
            </span>
            <span class="truncate font-mono text-[10.5px]">{{ $printed ?? 'Pending' }}</span>
        </div>

        <div class="flex items-center justify-between gap-2 rounded-lg px-2 py-1 {{ $signed ? 'bg-orange-500/10 text-orange-800 dark:text-orange-200' : 'bg-white/60 text-gray-400 dark:bg-white/[0.03] dark:text-gray-500' }}">
            <span class="flex shrink-0 items-center gap-1.5 font-semibold">
                <span>{{ $signed ? '✓' : '○' }}</span>
                <span>Signed</span>
            </span>
            <span class="truncate font-mono text-[10.5px]">{{ $signed ?? 'Pending' }}</span>
        </div>

        <div class="flex items-center justify-between gap-2 rounded-lg px-2 py-1 {{ $copyProvided ? 'bg-emerald-500/10 text-emerald-800 dark:text-emerald-200' : 'bg-white/60 text-gray-400 dark:bg-white/[0.03] dark:text-gray-500' }}">
            <span class="flex shrink-0 items-center gap-1.5 font-semibold">
                <span>{{ $copyProvided ? '✓' : '○' }}</span>
                <span>Copy Provided</span>
            </span>
            <span class="truncate font-mono text-[10.5px]">{{ $copyProvided ?? 'Pending' }}</span>
        </div>
    </div>
</div>
