@php
    $record = (isset($getRecord) && is_callable($getRecord)) ? $getRecord() : ($record ?? null);
@endphp

@if ($record instanceof \App\Models\Employee)
    @php
        $isLocal = \App\Helpers\FaviconHelper::isLocal();
        $nameTokens = preg_split('/\s+/', trim((string) $record->name)) ?: [$record->name];
        $nameLast = count($nameTokens) > 1 ? array_pop($nameTokens) : '';
        $nameLead = implode(' ', $nameTokens);
        $nameGradient = $isLocal
            ? 'linear-gradient(125deg, #60a5fa 0%, #38bdf8 48%, #93c5fd 100%)'
            : 'linear-gradient(125deg, #fb923c 0%, #f97316 48%, #fcd34d 100%)';
        $heroGlow = $isLocal ? 'rgba(56, 189, 248, 0.16)' : 'rgba(249, 115, 22, 0.16)';
    @endphp

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/70 bg-white/55 p-5 backdrop-blur-md dark:border-white/10 dark:bg-white/[0.04]">
        <div class="pointer-events-none absolute -right-16 -top-16 h-44 w-44 rounded-full blur-3xl" style="background: radial-gradient(circle, {{ $heroGlow }}, transparent 70%);"></div>

        <div class="relative flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full border border-gray-200/80 bg-white/70 px-2.5 py-0.5 font-mono text-[11px] font-medium text-gray-800 dark:border-white/10 dark:bg-white/5 dark:text-gray-200">
                    {{ $record->employee_code }}
                </span>
                <span class="rounded-full border border-gray-200/80 bg-white/70 px-2.5 py-0.5 text-[11px] font-medium text-gray-600 dark:border-white/10 dark:bg-white/5 dark:text-gray-300">
                    {{ $record->employee_status ?: 'Unknown' }}
                </span>
            </div>
            <span class="font-mono text-[10px] uppercase tracking-[0.16em] text-gray-500 dark:text-gray-400">
                Editing Profile
            </span>
        </div>

        <div class="relative mt-3">
            <h2 style="font-family: 'Outfit', system-ui, sans-serif; font-weight: 200; font-size: clamp(1.95rem, 3.8vw, 3rem); line-height: 0.96; letter-spacing: -0.04em;"
                class="text-gray-950 dark:text-white">
                <span>{{ $nameLead }}</span>@if ($nameLast !== '') <span style="background: {{ $nameGradient }}; -webkit-background-clip: text; background-clip: text; color: transparent;">{{ $nameLast }}</span>@endif
            </h2>
            <p class="mt-1.5 font-mono text-[11px] uppercase tracking-[0.16em] text-gray-500 dark:text-gray-400">
                {{ $record->department?->name ?? 'Unassigned Dept' }}
                @if ($record->designation?->name)
                    / {{ $record->designation->name }}
                @endif
                @if ($record->shift)
                    / {{ $record->shift }} Shift
                @endif
            </p>
        </div>
    </div>
@endif
