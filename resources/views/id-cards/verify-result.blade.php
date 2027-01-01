<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Staff ID Verification{{ ! empty($verdict['employee_name']) ? ' — '.$verdict['employee_name'] : '' }}</title>
    <x-brand-theme-head />
    @vite(['resources/css/app.css'])
</head>

@php
    $result = $verdict['result'] ?? 'not_found';
    $palette = match ($result) {
        'verified' => [
            'banner' => 'bg-emerald-600 text-white',
            'ring' => 'border-emerald-500 ring-emerald-500/20',
            'badge' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300',
            'accent_bg' => 'from-emerald-500/10',
        ],
        'caution' => [
            'banner' => 'bg-amber-500 text-slate-950',
            'ring' => 'border-amber-400 ring-amber-400/25',
            'badge' => 'bg-amber-100 text-amber-900 dark:bg-amber-500/20 dark:text-amber-300',
            'accent_bg' => 'from-amber-500/10',
        ],
        default => [
            'banner' => 'bg-rose-600 text-white',
            'ring' => 'border-rose-500 ring-rose-500/25',
            'badge' => 'bg-rose-100 text-rose-900 dark:bg-rose-500/20 dark:text-rose-300',
            'accent_bg' => 'from-rose-500/10',
        ],
    };

    $statusBadgeClass = match ($verdict['employee_status'] ?? '') {
        'Active' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300',
        'Suspended', 'Resigning This Month', 'Resigning this month' => 'bg-amber-100 text-amber-900 dark:bg-amber-500/20 dark:text-amber-300',
        'Resigned', 'Terminated', 'Inactive' => 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300',
        default => $palette['badge'],
    };
@endphp

<body class="min-h-screen bg-[#f6f7fa] text-slate-900 antialiased flex items-center justify-center p-4 dark:bg-[#06070a] dark:text-slate-100 bg-gradient-to-b {{ $palette['accent_bg'] }} via-transparent to-transparent">
    <main class="w-full max-w-md overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-2xl dark:border-white/10 dark:bg-slate-900">
        {{-- Brand Strip --}}
        <div class="flex items-center justify-between px-5 py-3 border-b border-slate-100 bg-slate-50/80 dark:border-white/10 dark:bg-slate-950/60">
            <div class="flex items-center gap-2 min-w-0">
                <img src="{{ asset('pwa-icons/icon-192x192.png') }}" alt="Waldo Dynasty" class="h-5 w-5 shrink-0 rounded-md">
                <span class="truncate text-xs font-bold tracking-wide uppercase text-slate-700 dark:text-slate-200">
                    Waldo Staff Verification
                </span>
            </div>
            <span class="rounded-full bg-slate-200/80 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-slate-600 dark:bg-white/10 dark:text-slate-300">
                Official ID
            </span>
        </div>

        {{-- Status Verdict Header --}}
        <div class="px-6 py-4 text-center {{ $palette['banner'] }}">
            <h1 class="text-base sm:text-lg font-extrabold tracking-tight">{{ $verdict['headline'] }}</h1>
            <p class="mt-0.5 text-xs opacity-95">{{ $verdict['message'] }}</p>
        </div>

        <div class="p-6 space-y-5">
            {{-- Official Staff Portrait & Identity --}}
            <div class="flex flex-col items-center text-center">
                @if (! empty($verdict['photo_url']))
                    <img
                        src="{{ $verdict['photo_url'] }}"
                        alt="{{ $verdict['employee_name'] }}"
                        class="h-36 w-36 rounded-full object-cover border-4 ring-4 shadow-xl {{ $palette['ring'] }}"
                    >
                @else
                    <div class="flex h-32 w-32 items-center justify-center rounded-full border-4 bg-slate-100 text-xl font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300 {{ $palette['ring'] }}">
                        {{ $verdict['employee_code'] ?: 'N/A' }}
                    </div>
                @endif

                <div class="mt-4 space-y-1.5">
                    <div class="text-xl font-extrabold text-slate-900 dark:text-white">
                        {{ $verdict['employee_name'] ?? 'Unknown ID Card' }}
                    </div>
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        @if (! empty($verdict['employee_code']))
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-slate-800 ring-1 ring-slate-200 dark:bg-slate-800 dark:text-sky-300 dark:ring-white/10">
                                {{ $verdict['employee_code'] }}
                            </span>
                        @endif
                        <span class="rounded-full px-3 py-0.5 text-xs font-bold {{ $statusBadgeClass }}">
                            {{ $verdict['status_label'] }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Public Card Details (reflecting ID card overrides & live employment validity) --}}
            @if (! empty($verdict['employee_code']))
                <div class="grid grid-cols-2 gap-2.5 text-xs">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-white/10 dark:bg-slate-800/70">
                        <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Department</div>
                        <div class="mt-0.5 font-semibold text-slate-900 dark:text-white">{{ $verdict['department'] ?: '—' }}</div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-white/10 dark:bg-slate-800/70">
                        <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Designation</div>
                        <div class="mt-0.5 font-semibold text-slate-900 dark:text-white">{{ $verdict['designation'] ?: '—' }}</div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-white/10 dark:bg-slate-800/70">
                        <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Issued Date</div>
                        <div class="mt-0.5 font-semibold text-slate-900 dark:text-white">{{ $verdict['issued_date'] ?: '—' }}</div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-white/10 dark:bg-slate-800/70">
                        <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Expiry Date</div>
                        <div class="mt-0.5 font-semibold text-slate-900 dark:text-white">{{ $verdict['expiry_date'] ?: '—' }}</div>
                    </div>
                </div>
            @endif

            {{-- Public Disclaimer --}}
            <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 px-3.5 py-2.5 text-center text-[11px] text-slate-500 dark:border-white/10 dark:bg-slate-950/60 dark:text-slate-400">
                Verified official employee badge for Waldo Company. If this ID card is found lost or damaged, please return it to HR or Security.
            </div>
        </div>
    </main>
</body>

</html>
