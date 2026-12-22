<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('employees.partials.profile-meta-tags', ['meta' => $meta])
    <x-favicon />
    <x-brand-theme-head />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@200;300;400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f6f7fa] text-[#090d16] antialiased selection:bg-orange-500/20 dark:bg-[#06070a] dark:text-[#f8fafc]">
    <div class="relative flex min-h-screen flex-col items-center justify-center px-4 py-10 sm:px-6">
        <div
            aria-hidden="true"
            class="pointer-events-none fixed inset-0 opacity-60 dark:opacity-100"
            style="background: radial-gradient(ellipse 60% 50% at 50% 15%, rgba(249, 115, 22, 0.12), transparent 70%);"
        ></div>

        <main class="relative z-10 w-full max-w-md rounded-3xl border border-black/10 bg-white/90 p-7 text-center shadow-2xl backdrop-blur-xl sm:p-9 dark:border-white/10 dark:bg-[#0c0f17]/90">
            <div class="mb-6 flex items-center justify-center gap-2">
                <img src="{{ asset('pwa-icons/icon-192x192.png') }}" alt="Waldo Kamkaj" class="h-6 w-6 rounded-lg">
                <span style="font-family: 'JetBrains Mono', ui-monospace, monospace;" class="text-[11px] uppercase tracking-[0.2em] text-slate-500 dark:text-slate-400">
                    Waldo Kamkaj
                </span>
            </div>

            <div class="mx-auto mb-5 flex items-center justify-center">
                @if ($meta['isCustomPhoto'])
                    <img
                        src="{{ $meta['image'] }}"
                        alt="{{ $meta['imageAlt'] }}"
                        class="h-32 w-32 rounded-full object-cover shadow-xl ring-2 ring-orange-400/35 sm:h-36 sm:w-36"
                    >
                @else
                    <img
                        src="{{ $meta['image'] }}"
                        alt="{{ $meta['imageAlt'] }}"
                        class="h-24 w-24 rounded-2xl object-contain shadow-lg ring-1 ring-black/10 dark:ring-white/10 sm:h-28 sm:w-28"
                    >
                @endif
            </div>

            <p style="font-family: 'JetBrains Mono', ui-monospace, monospace;" class="mb-1.5 text-[11px] uppercase tracking-[0.2em] text-orange-600 dark:text-orange-400">
                View Profile of
            </p>

            <h1 style="font-family: 'Outfit', system-ui, sans-serif; font-weight: 300;" class="text-3xl tracking-tight text-slate-950 sm:text-4xl dark:text-white">
                {{ $meta['name'] }}
            </h1>

            <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                <span class="inline-flex items-center rounded-full border border-slate-300/80 bg-slate-100/80 px-3 py-1 text-xs font-medium text-slate-700 dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200">
                    {{ $meta['department'] }}
                </span>
                @if ($meta['designation'] !== '')
                    <span class="inline-flex items-center rounded-full border border-orange-500/25 bg-orange-500/10 px-3 py-1 text-xs font-medium text-orange-700 dark:border-orange-400/25 dark:bg-orange-400/10 dark:text-orange-300">
                        {{ $meta['designation'] }}
                    </span>
                @endif
            </div>

            <p class="mt-5 text-sm text-slate-600 dark:text-slate-400">
                Sign in with your Waldo Kamkaj account to view full profile details.
            </p>

            <div class="mt-6 flex flex-col gap-2.5 sm:flex-row sm:justify-center">
                <a
                    href="{{ route('filament.kamkaj.auth.login') }}"
                    class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-orange-600 to-orange-500 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-orange-500/25 transition hover:from-orange-500 hover:to-orange-400"
                >
                    Sign in to View Full Profile
                </a>
                <a
                    href="{{ url('/') }}"
                    class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-white/15 dark:bg-white/[0.04] dark:text-slate-200 dark:hover:bg-white/[0.08]"
                >
                    Homepage
                </a>
            </div>
        </main>
    </div>
</body>
</html>
