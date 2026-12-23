<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ID Card Verification — {{ $verdict['employee_code'] ?? 'Security Check' }}</title>
    <x-favicon />
    @vite(['resources/css/app.css'])
</head>

@php
    $result = $verdict['result'];
    $palette = match ($result) {
        'verified' => [
            'banner' => 'bg-emerald-600 text-white',
            'ring' => 'border-emerald-500 ring-emerald-500/20',
            'badge' => 'bg-emerald-100 text-emerald-800',
            'page_bg' => 'bg-emerald-950/30',
        ],
        'caution' => [
            'banner' => 'bg-amber-500 text-slate-950',
            'ring' => 'border-amber-400 ring-amber-400/25',
            'badge' => 'bg-amber-100 text-amber-900',
            'page_bg' => 'bg-amber-950/25',
        ],
        default => [
            'banner' => 'bg-rose-600 text-white',
            'ring' => 'border-rose-500 ring-rose-500/25',
            'badge' => 'bg-rose-100 text-rose-900',
            'page_bg' => 'bg-rose-950/30',
        ],
    };
@endphp

<body class="min-h-screen bg-slate-950 text-slate-100 antialiased flex items-center justify-center p-4 {{ $palette['page_bg'] }}">
    <div class="w-full max-w-md overflow-hidden rounded-3xl border border-white/10 bg-slate-900 shadow-2xl">
        {{-- Verdict Banner --}}
        <div class="px-6 py-5 text-center {{ $palette['banner'] }}">
            <div class="text-xs font-bold tracking-wider uppercase opacity-90">Security Verification Result</div>
            <h1 class="mt-1 text-lg font-extrabold tracking-tight">{{ $verdict['headline'] }}</h1>
            <p class="mt-1 text-xs opacity-95">{{ $verdict['message'] }}</p>
        </div>

        <div class="p-6 space-y-5">
            {{-- Official Employee Identity Portrait --}}
            <div class="flex flex-col items-center text-center">
                @if (! empty($verdict['photo_url']))
                    <img
                        src="{{ $verdict['photo_url'] }}"
                        alt="{{ $verdict['employee_name'] }}"
                        class="h-40 w-40 rounded-full object-cover border-4 ring-4 shadow-xl {{ $palette['ring'] }}"
                    >
                @else
                    <div class="flex h-36 w-36 items-center justify-center rounded-full border-4 bg-slate-800 text-2xl font-bold text-slate-300 {{ $palette['ring'] }}">
                        {{ $verdict['employee_code'] ?: 'N/A' }}
                    </div>
                @endif

                <div class="mt-4">
                    <div class="text-xl font-extrabold text-white">
                        {{ $verdict['employee_name'] ?? 'Unknown Employee' }}
                    </div>
                    <div class="mt-1 flex flex-wrap items-center justify-center gap-2">
                        @if (! empty($verdict['employee_code']))
                            <span class="rounded-lg bg-slate-800 px-2.5 py-1 font-mono text-xs font-bold text-sky-300 ring-1 ring-white/10">
                                {{ $verdict['employee_code'] }}
                            </span>
                        @endif
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $palette['badge'] }}">
                            {{ $verdict['status_label'] }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Live Directory Metadata --}}
            @if (! empty($verdict['employee_code']))
                <div class="grid grid-cols-2 gap-2.5 text-xs">
                    <div class="rounded-xl border border-white/10 bg-slate-800/70 p-3">
                        <div class="text-[11px] text-slate-400">Department</div>
                        <div class="mt-0.5 font-semibold text-white">{{ $verdict['department'] ?: '—' }}</div>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-slate-800/70 p-3">
                        <div class="text-[11px] text-slate-400">Designation</div>
                        <div class="mt-0.5 font-semibold text-white">{{ $verdict['designation'] ?: '—' }}</div>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-slate-800/70 p-3">
                        <div class="text-[11px] text-slate-400">Issued Date</div>
                        <div class="mt-0.5 font-semibold text-white">{{ $verdict['issued_date'] ?: 'No Batch Date' }}</div>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-slate-800/70 p-3">
                        <div class="text-[11px] text-slate-400">Expiry Date</div>
                        <div class="mt-0.5 font-semibold text-white">{{ $verdict['expiry_date'] ?: 'No Batch Date' }}</div>
                    </div>
                </div>

                @if (! empty($verdict['batch_title']))
                    <div class="rounded-xl border border-white/10 bg-slate-800/40 px-3.5 py-2.5 text-xs text-slate-300">
                        <strong>Latest Print Batch:</strong> {{ $verdict['batch_title'] }}
                        @if (! empty($verdict['card_status']))
                            • Card Status: <strong>{{ $verdict['card_status'] }}</strong>
                        @endif
                    </div>
                @endif
            @endif

            {{-- Scan Audit Footer --}}
            <div class="rounded-xl border border-white/10 bg-slate-950/60 px-3.5 py-2.5 text-[11px] text-slate-400 space-y-0.5">
                <div>Checked by <strong class="text-slate-200">{{ $verdict['scanner_name'] }}</strong></div>
                <div>Logged at <strong class="text-slate-200">{{ $verdict['scanned_at'] }}</strong> (Log #{{ $verdict['log_id'] }})</div>
            </div>

            <div class="flex items-center gap-2.5">
                <a href="{{ $scannerUrl }}"
                    class="flex-1 rounded-xl bg-orange-600 px-4 py-2.5 text-center text-xs font-bold text-white hover:bg-orange-700 transition">
                    Open In-App Camera Scanner
                </a>
            </div>
        </div>
    </div>
</body>

</html>
