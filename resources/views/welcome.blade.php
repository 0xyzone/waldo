@php
    $isLocal = \App\Helpers\FaviconHelper::isLocal();

    $pillars = [
        [
            'key' => 'workforce',
            'index' => '01',
            'title' => 'Staff & Contracts',
            'caption' => 'Employee profiles, onboarding, and contract tracking.',
            'tag' => 'People',
        ],
        [
            'key' => 'biometric',
            'index' => '02',
            'title' => 'Biometrics',
            'caption' => 'Fingerprint device assignments and staff IDs.',
            'tag' => 'Devices',
        ],
        [
            'key' => 'overtime',
            'index' => '03',
            'title' => 'Attendance & Overtime',
            'caption' => 'Daily rosters, special dates, and monthly OT sheets.',
            'tag' => 'Time',
        ],
        [
            'key' => 'documents',
            'index' => '04',
            'title' => 'Letters & Print',
            'caption' => 'A4 letter templates, ID cards, and nametags.',
            'tag' => 'Documents',
        ],
        [
            'key' => 'finance',
            'index' => '05',
            'title' => 'Payroll & Tips',
            'caption' => 'Tips distribution, salary increments, and SSF.',
            'tag' => 'Finance',
        ],
        [
            'key' => 'security',
            'index' => '06',
            'title' => 'Roles & Sync',
            'caption' => 'Role permissions, activity logs, and live updates.',
            'tag' => 'Security',
        ],
    ];

    $pipelineStages = [
        [
            'step' => '01',
            'label' => 'Onboard',
            'title' => 'Add Staff',
            'copy' => 'Create employee profiles and track contracts.',
        ],
        [
            'step' => '02',
            'label' => 'Assign',
            'title' => 'Link Biometrics',
            'copy' => 'Assign fingerprint IDs and shift rosters.',
        ],
        [
            'step' => '03',
            'label' => 'Track',
            'title' => 'Log Overtime',
            'copy' => 'Record daily hours and validate monthly sheets.',
        ],
        [
            'step' => '04',
            'label' => 'Issue',
            'title' => 'Run Payroll & Letters',
            'copy' => 'Finalize tips, increments, and official letters.',
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waldo Kamkaj — Enterprise Operations &amp; Workforce Platform</title>
    <meta name="description" content="Waldo Kamkaj enterprise operations platform for workforce profiles, biometrics, overtime sheets, document templates, ID cards, and payroll utilities.">
    <meta name="robots" content="index, follow">
    @if (filled(config('services.google.site_verification')))
        <meta name="google-site-verification" content="{{ config('services.google.site_verification') }}">
    @endif
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Waldo Kamkaj">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:title" content="Waldo Kamkaj — Enterprise Operations &amp; Workforce Platform">
    <meta property="og:description" content="Enterprise operations command center for workforce profiles, biometric attendance, overtime management, document workflows, and payroll tools.">
    <meta property="og:image" content="{{ asset('pwa-icons/icon-512x512.png') }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="Waldo Kamkaj — Enterprise Operations">
    <meta name="twitter:description" content="Enterprise operations platform and public salary &amp; API developer utilities.">
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'WebApplication',
        'name' => 'Waldo Kamkaj',
        'url' => url('/'),
        'description' => 'Enterprise operations platform and workforce tools.',
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Web',
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <x-favicon />

    <script>
        (function () {
            try {
                localStorage.removeItem('waldo_welcome_theme');
                const stored = localStorage.getItem('theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                const isDark = stored === 'dark' || ((stored === 'system' || !stored) && prefersDark);
                document.documentElement.classList.toggle('dark', isDark);
            } catch (_) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100;200;300;400;500;600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/welcome-3d.js'])

    <style>
        :root {
            --wk-bg: #f6f7fa;
            --wk-surface: rgba(255, 255, 255, 0.88);
            --wk-surface-solid: #ffffff;
            --wk-surface-2: #eef1f6;
            --wk-ink: #090d16;
            --wk-ink-soft: #526077;
            --wk-hairline: rgba(9, 13, 22, 0.1);
            --wk-accent: {{ $isLocal ? '#2563eb' : '#ea580c' }};
            --wk-accent-lt: {{ $isLocal ? '#38bdf8' : '#fb923c' }};
            --wk-accent-glow: {{ $isLocal ? 'rgba(56, 189, 248, 0.22)' : 'rgba(249, 115, 22, 0.22)' }};
        }

        html.dark {
            --wk-bg: #06070a;
            --wk-surface: rgba(12, 15, 23, 0.8);
            --wk-surface-solid: #0c0f17;
            --wk-surface-2: #121724;
            --wk-ink: #f8fafc;
            --wk-ink-soft: #94a3b8;
            --wk-hairline: rgba(248, 250, 252, 0.09);
            --wk-accent: {{ $isLocal ? '#38bdf8' : '#f97316' }};
            --wk-accent-lt: {{ $isLocal ? '#7dd3fc' : '#fdba74' }};
            --wk-accent-glow: {{ $isLocal ? 'rgba(56, 189, 248, 0.28)' : 'rgba(249, 115, 22, 0.28)' }};
        }

        html, body {
            background-color: var(--wk-bg);
            color: var(--wk-ink);
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            transition: background-color 0.35s ease, color 0.35s ease;
        }

        .font-thin-display {
            font-family: 'Outfit', system-ui, sans-serif;
        }

        .font-mono-tech {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
        }

        .wk-grid-bg {
            background-image:
                linear-gradient(to right, var(--wk-hairline) 1px, transparent 1px),
                linear-gradient(to bottom, var(--wk-hairline) 1px, transparent 1px);
            background-size: 72px 72px;
            mask-image: radial-gradient(ellipse 82% 72% at 50% 42%, #000 30%, transparent 100%);
        }

        .wk-hero-title {
            font-family: 'Outfit', system-ui, sans-serif;
            font-weight: 200;
            font-size: clamp(3.1rem, 10.6vw, 9.6rem);
            line-height: 0.92;
            letter-spacing: -0.045em;
        }

        @media (min-width: 640px) {
            .wk-hero-title {
                font-weight: 100;
            }
        }

        .wk-hero-scrim {
            background: radial-gradient(ellipse 95% 75% at 22% 52%, color-mix(in srgb, var(--wk-bg) 82%, transparent) 0%, transparent 72%);
        }

        @media (min-width: 1024px) {
            .wk-hero-scrim {
                background: radial-gradient(ellipse 65% 65% at 20% 52%, color-mix(in srgb, var(--wk-bg) 55%, transparent) 0%, transparent 70%);
            }
        }

        .wk-section-title {
            font-family: 'Outfit', system-ui, sans-serif;
            font-weight: 200;
            font-size: clamp(2.15rem, 6vw, 5.5rem);
            line-height: 0.96;
            letter-spacing: -0.04em;
        }

        .wk-statement-title {
            font-family: 'Outfit', system-ui, sans-serif;
            font-weight: 200;
            font-size: clamp(2.2rem, 7vw, 6.8rem);
            line-height: 0.98;
            letter-spacing: -0.042em;
        }

        .wk-ticker-word {
            font-family: 'Outfit', system-ui, sans-serif;
            font-weight: 100;
            font-size: clamp(2.4rem, 7.6vw, 6.6rem);
            line-height: 1;
            letter-spacing: -0.04em;
            white-space: nowrap;
        }

        .wk-bento-card {
            background: color-mix(in srgb, var(--wk-surface-solid) 94%, var(--wk-surface-2));
            border: 1px solid var(--wk-hairline);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.06);
            transition: border-color 0.25s ease, box-shadow 0.25s ease;
            will-change: transform, opacity;
            contain: layout style;
        }

        .wk-bento-card:hover {
            border-color: color-mix(in srgb, var(--wk-accent) 45%, var(--wk-hairline));
            box-shadow: 0 24px 60px -22px var(--wk-accent-glow), inset 0 1px 0 rgba(255, 255, 255, 0.08);
        }

        .wk-pillar-row {
            border-bottom: 1px solid var(--wk-hairline);
            transition: border-color 0.25s ease;
        }

        .wk-pillar-row[data-active="true"] {
            border-color: var(--wk-accent);
        }

        .wk-stage-panel {
            background: color-mix(in srgb, var(--wk-surface-solid) 94%, var(--wk-surface-2));
            border: 1px solid var(--wk-hairline);
            box-shadow: 0 28px 72px -22px rgba(0, 0, 0, 0.35), 0 0 64px -30px var(--wk-accent-glow), inset 0 1px 0 rgba(255, 255, 255, 0.06);
            will-change: transform, opacity;
            contain: layout style;
        }

        .wk-pipe-step {
            border-left: 2px solid var(--wk-hairline);
            transition: border-color 0.28s ease;
        }

        .wk-pipe-step[data-active="true"] {
            border-color: var(--wk-accent);
        }

        [data-scroll-item],
        [data-slide-wing],
        [data-parallax-y],
        [data-parallax-x],
        [data-marquee-row] {
            will-change: transform, opacity;
        }

        @keyframes wk-scan {
            0%, 100% { transform: translateY(-48px); opacity: 0.25; }
            50% { transform: translateY(48px); opacity: 0.85; }
        }

        @keyframes wk-orbit-slow {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes wk-dash-flow {
            to { stroke-dashoffset: -48; }
        }

        @keyframes wk-pulse-ring {
            0%, 100% { transform: scale(0.92); opacity: 0.75; }
            50% { transform: scale(1.12); opacity: 0.22; }
        }

        .wk-anim-scan { animation: wk-scan 4.2s ease-in-out infinite; }
        .wk-anim-orbit { animation: wk-orbit-slow 26s linear infinite; transform-origin: center; }
        .wk-anim-flow { animation: wk-dash-flow 3s linear infinite; }
        .wk-anim-pulse-ring { animation: wk-pulse-ring 3.2s ease-in-out infinite; transform-origin: center; }

        @media (prefers-reduced-motion: reduce) {
            .wk-anim-scan,
            .wk-anim-orbit,
            .wk-anim-flow,
            .wk-anim-pulse-ring {
                animation: none !important;
            }
        }
    </style>
</head>

<body class="min-h-screen overflow-x-hidden antialiased selection:bg-orange-500 selection:text-white">
    {{-- Fixed Spatial Architectural Backdrop + Live Scroll-Reactive 3D WebGL Sculpture --}}
    <div id="waldo-3d-shell" class="pointer-events-none fixed inset-0 z-0 transition-opacity duration-300" aria-hidden="true">
        <div class="wk-grid-bg absolute inset-0 opacity-60"></div>
        <canvas id="waldo-3d-canvas" data-env="{{ $isLocal ? 'local' : 'prod' }}" class="block h-full w-full"></canvas>
    </div>

    {{-- Minimal Fixed Navigation Bar + Scroll Telemetry Hairline --}}
    <header class="fixed inset-x-0 top-0 z-50 border-b backdrop-blur-xl transition-colors"
            style="border-color: var(--wk-hairline); background-color: color-mix(in srgb, var(--wk-bg) 82%, transparent);">
        <div class="mx-auto flex max-w-[1440px] items-center justify-between px-4 py-3 sm:px-6 sm:py-4 lg:px-12">
            <a href="#top" class="group flex items-center focus:outline-none" aria-label="Waldo Kamkaj Home">
                <x-animated-logo size="md" />
            </a>

            <nav class="hidden items-center gap-9 md:flex" aria-label="Primary sections">
                <a href="#suite" class="text-sm font-light tracking-wide opacity-75 transition-opacity hover:opacity-100" style="color: var(--wk-ink);">
                    Tools
                </a>
                <a href="#architecture" class="text-sm font-light tracking-wide opacity-75 transition-opacity hover:opacity-100" style="color: var(--wk-ink);">
                    Features
                </a>
                <a href="#pipeline" class="text-sm font-light tracking-wide opacity-75 transition-opacity hover:opacity-100" style="color: var(--wk-ink);">
                    Workflow
                </a>
                <a href="#realtime" class="text-sm font-light tracking-wide opacity-75 transition-opacity hover:opacity-100" style="color: var(--wk-ink);">
                    Updates
                </a>
            </nav>

            <div class="flex items-center gap-2.5 sm:gap-3">
                <button
                    id="wk-theme-btn"
                    type="button"
                    aria-label="Toggle color theme"
                    class="flex h-9 w-9 items-center justify-center rounded-full border transition hover:scale-105 focus:outline-none focus-visible:ring-2 sm:h-10 sm:w-10"
                    style="border-color: var(--wk-hairline); background-color: var(--wk-surface-solid); color: var(--wk-ink);"
                >
                    <svg id="wk-icon-sun" class="hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                    </svg>
                    <svg id="wk-icon-moon" class="hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                    </svg>
                </button>

                <a
                    href="{{ url('/kamkaj/login') }}"
                    class="inline-flex h-9 items-center justify-center rounded-full px-4 text-xs font-medium transition hover:scale-[1.03] focus:outline-none focus-visible:ring-2 sm:h-10 sm:px-5 sm:text-sm"
                    style="background-color: var(--wk-ink); color: var(--wk-bg);"
                >
                    Sign In
                </a>
            </div>
        </div>

        {{-- Live bidirectional scroll progress hairline --}}
        <div class="h-[2px] w-full overflow-hidden" style="background: var(--wk-hairline);">
            <div id="wk-scroll-bar" class="h-full w-full origin-left scale-x-0" style="background: linear-gradient(90deg, var(--wk-accent), var(--wk-accent-lt));"></div>
        </div>
    </header>

    {{-- Section 1: Spatial 3D Brand Stage --}}
    <section id="top" class="relative z-10 flex min-h-[100dvh] items-center overflow-hidden pt-16 sm:pt-20">
        <div class="wk-hero-scrim pointer-events-none absolute inset-0 z-[1]" aria-hidden="true"></div>
        {{-- Architectural Brand Watermark reacting softly to horizontal scroll --}}
        <div
            class="font-thin-display pointer-events-none absolute inset-x-0 top-1/2 -translate-y-1/2 select-none text-center font-thin tracking-[-0.06em]"
            style="font-size: clamp(7rem, 24vw, 25rem); line-height: 0.85; color: var(--wk-ink); opacity: 0.032;"
            data-parallax-x="-70"
            aria-hidden="true"
        >
            WALDO
        </div>

        <div class="relative z-10 mx-auto w-full max-w-[1440px] px-5 py-12 sm:px-6 sm:py-16 lg:px-12" data-hero-stage>
            <div class="max-w-4xl">
                <h1 class="wk-hero-title select-none" style="color: var(--wk-ink);">
                    <span class="block" data-hero-line="1">Waldo</span>
                    <span class="block" data-hero-line="2" style="color: var(--wk-accent-lt);">Kamkaj.</span>
                </h1>

                <p class="mt-6 max-w-md text-base font-light tracking-tight sm:mt-8 sm:text-xl" style="color: var(--wk-ink-soft);" data-hero-sub>
                    HR, attendance, payroll, and documents in one place.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3 sm:mt-10 sm:gap-4" data-hero-actions>
                    <a
                        href="{{ url('/kamkaj/login') }}"
                        class="inline-flex h-11 items-center justify-center rounded-full px-7 text-sm font-medium text-white shadow-xl transition hover:-translate-y-0.5 focus:outline-none focus-visible:ring-2 sm:h-12 sm:px-8"
                        style="background: linear-gradient(135deg, {{ $isLocal ? '#0284c7, #2563eb' : '#ea580c, #f97316' }}); box-shadow: 0 16px 40px -12px var(--wk-accent-glow);"
                    >
                        Sign In
                    </a>

                    <a
                        href="#suite"
                        class="inline-flex h-11 items-center justify-center rounded-full border px-7 text-sm font-light backdrop-blur-md transition hover:-translate-y-0.5 focus:outline-none focus-visible:ring-2 sm:h-12 sm:px-8"
                        style="border-color: var(--wk-hairline); background-color: var(--wk-surface); color: var(--wk-ink);"
                    >
                        See What’s Inside
                    </a>
                </div>
            </div>
        </div>

        <div class="pointer-events-none absolute bottom-6 left-5 right-5 z-10 mx-auto flex max-w-[1440px] items-center justify-between sm:bottom-8 sm:left-6 sm:right-6 lg:px-6">
            <span class="font-mono-tech text-[10px] uppercase tracking-[0.2em] sm:text-[11px]" style="color: var(--wk-ink-soft);">
                Waldo Dynasty
            </span>
            <span class="font-mono-tech text-[10px] uppercase tracking-[0.2em] sm:text-[11px]" style="color: var(--wk-ink-soft);">
                Scroll Down
            </span>
        </div>
    </section>

    {{-- Section 2: Monumental Dual-Direction Scroll-Driven Brand Type Band --}}
    <section id="manifesto" class="relative z-10 overflow-hidden border-t py-14 sm:py-20 lg:py-28" style="border-color: var(--wk-hairline); background-color: color-mix(in srgb, var(--wk-bg) 82%, transparent);">
        <div class="flex flex-col gap-3 select-none sm:gap-4">
            <div class="flex w-max items-center gap-8 sm:gap-10" data-marquee-row data-speed="-0.38">
                @for ($i = 0; $i < 3; $i++)
                    <div class="flex shrink-0 items-center gap-8 sm:gap-10">
                        <span class="wk-ticker-word" style="color: var(--wk-ink);">Staff</span>
                        <span class="h-2.5 w-2.5 shrink-0 rotate-45 sm:h-3 sm:w-3" style="background: var(--wk-accent);"></span>
                        <span class="wk-ticker-word opacity-35" style="color: var(--wk-ink);">Attendance</span>
                        <span class="h-2.5 w-2.5 shrink-0 rotate-45 border sm:h-3 sm:w-3" style="border-color: var(--wk-ink-soft);"></span>
                        <span class="wk-ticker-word" style="color: var(--wk-ink);">Contracts</span>
                        <span class="h-2.5 w-2.5 shrink-0 rotate-45 sm:h-3 sm:w-3" style="background: var(--wk-accent-lt);"></span>
                        <span class="wk-ticker-word opacity-35" style="color: var(--wk-ink);">Biometrics</span>
                        <span class="h-2.5 w-2.5 shrink-0 rotate-45 border sm:h-3 sm:w-3" style="border-color: var(--wk-ink-soft);"></span>
                    </div>
                @endfor
            </div>

            <div class="flex w-max items-center gap-8 sm:gap-10" data-marquee-row data-speed="0.38">
                @for ($i = 0; $i < 3; $i++)
                    <div class="flex shrink-0 items-center gap-8 sm:gap-10">
                        <span class="wk-ticker-word opacity-35" style="color: var(--wk-ink);">Overtime</span>
                        <span class="h-2.5 w-2.5 shrink-0 rotate-45 border sm:h-3 sm:w-3" style="border-color: var(--wk-ink-soft);"></span>
                        <span class="wk-ticker-word" style="color: var(--wk-ink);">Rosters</span>
                        <span class="h-2.5 w-2.5 shrink-0 rotate-45 sm:h-3 sm:w-3" style="background: var(--wk-accent);"></span>
                        <span class="wk-ticker-word opacity-35" style="color: var(--wk-ink);">Documents</span>
                        <span class="h-2.5 w-2.5 shrink-0 rotate-45 border sm:h-3 sm:w-3" style="border-color: var(--wk-ink-soft);"></span>
                        <span class="wk-ticker-word" style="color: var(--wk-ink);">Payroll</span>
                        <span class="h-2.5 w-2.5 shrink-0 rotate-45 sm:h-3 sm:w-3" style="background: var(--wk-accent-lt);"></span>
                    </div>
                @endfor
            </div>
        </div>

        <div class="mx-auto mt-12 max-w-[1440px] px-5 sm:mt-16 sm:px-6 lg:px-12" data-scroll-item>
            <p class="wk-statement-title" style="color: var(--wk-ink);" data-parallax-x="-24">
                <span class="block opacity-45">Everything your team needs.</span>
                <span class="block">Nothing extra.</span>
            </p>
        </div>
    </section>

    {{-- Section 3: Asymmetric Visual Bento Suite --}}
    <section id="suite" class="relative z-10 overflow-x-clip border-t py-16 sm:py-24 lg:py-32" style="border-color: var(--wk-hairline); background-color: color-mix(in srgb, var(--wk-bg) 88%, transparent);">
        <div class="mx-auto max-w-[1440px] px-5 sm:px-6 lg:px-12">
            <div class="mb-10 flex flex-col justify-between gap-4 sm:mb-14 sm:gap-6 lg:flex-row lg:items-end">
                <h2 class="wk-section-title" style="color: var(--wk-ink);" data-slide-wing="left" data-slide-dist="56">
                    Core tools.
                </h2>
                <p class="max-w-xs text-sm font-light sm:text-base" style="color: var(--wk-ink-soft);" data-slide-wing="right" data-slide-dist="56">
                    Built for daily HR, finance, and operations.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:gap-6 lg:grid-cols-12">
                {{-- Bento 1: Print Studio (IDs & Nametags) --}}
                <article class="wk-bento-card relative flex min-h-[270px] flex-col justify-between overflow-hidden rounded-3xl p-6 sm:min-h-[340px] sm:rounded-[2rem] sm:p-10 lg:col-span-7" data-slide-wing="left" data-slide-dist="72">
                    <div class="flex items-center justify-between">
                        <span class="font-mono-tech text-[11px] uppercase tracking-[0.2em]" style="color: var(--wk-accent-lt);">ID Cards</span>
                        <span class="font-mono-tech text-[11px] opacity-50" style="color: var(--wk-ink-soft);">01</span>
                    </div>

                    <div class="my-4 flex items-center justify-center sm:my-6">
                        <svg class="h-36 w-full max-w-lg sm:h-44" viewBox="0 0 520 200" fill="none" aria-hidden="true">
                            <rect x="44" y="28" width="196" height="144" rx="16" fill="var(--wk-surface-2)" stroke="var(--wk-hairline)" stroke-width="1.5" transform="rotate(-4 142 100)" />
                            <rect x="188" y="22" width="238" height="152" rx="18" fill="var(--wk-surface-solid)" stroke="var(--wk-accent)" stroke-width="2" />
                            <circle cx="240" cy="84" r="24" fill="var(--wk-accent-glow)" stroke="var(--wk-accent)" stroke-width="1.8" />
                            <rect x="282" y="66" width="112" height="12" rx="6" fill="var(--wk-accent)" />
                            <rect x="282" y="90" width="84" height="9" rx="4.5" fill="var(--wk-hairline)" />
                            @for ($b = 0; $b < 14; $b++)
                                <rect x="{{ 218 + $b * 12 }}" y="136" width="{{ $b % 3 === 0 ? 7 : 4 }}" height="18" rx="1.5" fill="var(--wk-ink)" opacity="{{ $b % 2 === 0 ? '0.65' : '0.3' }}" />
                            @endfor
                        </svg>
                    </div>

                    <div class="flex flex-col items-start gap-1 border-t pt-4 sm:flex-row sm:items-end sm:justify-between sm:pt-5" style="border-color: var(--wk-hairline);">
                        <h3 class="font-thin-display text-2xl font-extralight tracking-tight sm:text-3xl" style="color: var(--wk-ink);">Print Studio</h3>
                        <p class="text-xs font-light sm:text-sm" style="color: var(--wk-ink-soft);">Staff ID cards, nametags, and print queues.</p>
                    </div>
                </article>

                {{-- Bento 2: Payroll & SSF Ledger --}}
                <article class="wk-bento-card relative flex min-h-[270px] flex-col justify-between overflow-hidden rounded-3xl p-6 sm:min-h-[340px] sm:rounded-[2rem] sm:p-10 lg:col-span-5" data-slide-wing="right" data-slide-dist="72">
                    <div class="flex items-center justify-between">
                        <span class="font-mono-tech text-[11px] uppercase tracking-[0.2em]" style="color: var(--wk-accent-lt);">Pay &amp; Tips</span>
                        <span class="font-mono-tech text-[11px] opacity-50" style="color: var(--wk-ink-soft);">02</span>
                    </div>

                    <div class="my-4 flex items-center justify-center sm:my-6">
                        <svg class="h-36 w-full sm:h-44" viewBox="0 0 380 200" fill="none" aria-hidden="true">
                            @foreach ([[58, 128, 36], [108, 96, 68], [158, 112, 52], [208, 66, 98], [258, 42, 122], [308, 74, 90]] as $idx => [$bx, $by, $bh])
                                <rect
                                    x="{{ $bx }}" y="{{ $by }}" width="28" height="{{ $bh }}" rx="8"
                                    fill="{{ $idx >= 3 ? 'var(--wk-accent-glow)' : 'var(--wk-surface-2)' }}"
                                    stroke="{{ $idx === 4 ? 'var(--wk-accent)' : 'var(--wk-hairline)' }}"
                                    stroke-width="{{ $idx === 4 ? '2' : '1.4' }}"
                                />
                            @endforeach
                            <path class="wk-anim-flow" d="M 44 134 C 122 128, 178 72, 272 44 L 340 58" stroke="var(--wk-accent)" stroke-width="2.5" stroke-dasharray="10 10" stroke-linecap="round" />
                        </svg>
                    </div>

                    <div class="flex flex-col items-start gap-1 border-t pt-4 sm:flex-row sm:items-end sm:justify-between sm:pt-5" style="border-color: var(--wk-hairline);">
                        <h3 class="font-thin-display text-2xl font-extralight tracking-tight sm:text-3xl" style="color: var(--wk-ink);">Payroll &amp; SSF</h3>
                        <p class="text-xs font-light sm:text-sm" style="color: var(--wk-ink-soft);">Monthly tips, increments, and SSF records.</p>
                    </div>
                </article>

                {{-- Bento 3: Roster Grid --}}
                <article class="wk-bento-card relative flex min-h-[270px] flex-col justify-between overflow-hidden rounded-3xl p-6 sm:min-h-[340px] sm:rounded-[2rem] sm:p-10 lg:col-span-5" data-slide-wing="left" data-slide-dist="72">
                    <div class="flex items-center justify-between">
                        <span class="font-mono-tech text-[11px] uppercase tracking-[0.2em]" style="color: var(--wk-accent-lt);">Scheduling</span>
                        <span class="font-mono-tech text-[11px] opacity-50" style="color: var(--wk-ink-soft);">03</span>
                    </div>

                    <div class="my-4 flex items-center justify-center sm:my-6">
                        <svg class="h-36 w-full sm:h-44" viewBox="0 0 380 200" fill="none" aria-hidden="true">
                            @for ($row = 0; $row < 4; $row++)
                                @php $ry = 36 + $row * 38; @endphp
                                <line x1="36" y1="{{ $ry + 10 }}" x2="344" y2="{{ $ry + 10 }}" stroke="var(--wk-hairline)" stroke-width="1" />
                                <rect x="{{ 46 + $row * 24 }}" y="{{ $ry }}" width="{{ 126 + ($row % 2) * 34 }}" height="20" rx="10" fill="var(--wk-accent-glow)" stroke="var(--wk-accent)" stroke-width="1.6" />
                                <rect x="{{ 214 + ($row % 2) * 28 }}" y="{{ $ry }}" width="86" height="20" rx="10" fill="var(--wk-surface-2)" stroke="var(--wk-hairline)" stroke-width="1.4" />
                            @endfor
                        </svg>
                    </div>

                    <div class="flex flex-col items-start gap-1 border-t pt-4 sm:flex-row sm:items-end sm:justify-between sm:pt-5" style="border-color: var(--wk-hairline);">
                        <h3 class="font-thin-display text-2xl font-extralight tracking-tight sm:text-3xl" style="color: var(--wk-ink);">Rosters</h3>
                        <p class="text-xs font-light sm:text-sm" style="color: var(--wk-ink-soft);">Daily shift plans for every department.</p>
                    </div>
                </article>

                {{-- Bento 4: Letter Studio --}}
                <article class="wk-bento-card relative flex min-h-[270px] flex-col justify-between overflow-hidden rounded-3xl p-6 sm:min-h-[340px] sm:rounded-[2rem] sm:p-10 lg:col-span-7" data-slide-wing="right" data-slide-dist="72">
                    <div class="flex items-center justify-between">
                        <span class="font-mono-tech text-[11px] uppercase tracking-[0.2em]" style="color: var(--wk-accent-lt);">Documents</span>
                        <span class="font-mono-tech text-[11px] opacity-50" style="color: var(--wk-ink-soft);">04</span>
                    </div>

                    <div class="my-4 flex items-center justify-center sm:my-6">
                        <svg class="h-36 w-full max-w-lg sm:h-44" viewBox="0 0 520 200" fill="none" aria-hidden="true">
                            <rect x="118" y="24" width="136" height="158" rx="14" fill="var(--wk-surface-2)" stroke="var(--wk-hairline)" stroke-width="1.5" transform="rotate(-6 186 103)" />
                            <rect x="242" y="18" width="154" height="168" rx="14" fill="var(--wk-surface-solid)" stroke="var(--wk-accent)" stroke-width="2" />
                            <rect x="266" y="44" width="70" height="9" rx="4.5" fill="var(--wk-accent)" />
                            <rect x="266" y="66" width="104" height="7" rx="3.5" fill="var(--wk-hairline)" />
                            <rect x="266" y="82" width="90" height="7" rx="3.5" fill="var(--wk-hairline)" />
                            <rect x="266" y="104" width="106" height="38" rx="8" stroke="var(--wk-accent-lt)" stroke-width="1.4" stroke-dasharray="5 5" />
                            <path d="M 270 162 C 294 146, 316 172, 344 154" stroke="var(--wk-accent)" stroke-width="2.5" stroke-linecap="round" />
                        </svg>
                    </div>

                    <div class="flex flex-col items-start gap-1 border-t pt-4 sm:flex-row sm:items-end sm:justify-between sm:pt-5" style="border-color: var(--wk-hairline);">
                        <h3 class="font-thin-display text-2xl font-extralight tracking-tight sm:text-3xl" style="color: var(--wk-ink);">Letter Studio</h3>
                        <p class="text-xs font-light sm:text-sm" style="color: var(--wk-ink-soft);">Offer letters, promotions, and custom templates.</p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- Section 4: Six-Area Interactive Explorer --}}
    <section id="architecture" class="relative z-10 overflow-x-clip border-t py-16 sm:py-24 lg:py-32" style="border-color: var(--wk-hairline); background-color: color-mix(in srgb, var(--wk-bg) 82%, transparent);">
        <div class="mx-auto max-w-[1440px] px-5 sm:px-6 lg:px-12">
            <div class="mb-10 flex flex-col justify-between gap-4 sm:mb-14 sm:gap-6 lg:flex-row lg:items-end">
                <h2 class="wk-section-title" style="color: var(--wk-ink);" data-slide-wing="left" data-slide-dist="56">
                    What’s inside.
                </h2>
                <p class="max-w-xs text-sm font-light sm:text-base" style="color: var(--wk-ink-soft);" data-slide-wing="right" data-slide-dist="56">
                    Six core areas covering your daily workflow.
                </p>
            </div>

            <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12 lg:gap-16">
                <div class="order-2 lg:order-1 lg:col-span-5" id="wk-pillar-list" role="tablist" aria-label="Platform capabilities">
                    @foreach ($pillars as $idx => $pillar)
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                            data-pillar-btn="{{ $pillar['key'] }}"
                            data-active="{{ $idx === 0 ? 'true' : 'false' }}"
                            data-slide-wing="left"
                            data-slide-dist="48"
                            class="wk-pillar-row group flex w-full items-baseline justify-between gap-4 py-4 text-left focus:outline-none focus-visible:ring-2 sm:gap-6 sm:py-5"
                        >
                            <div class="flex items-center gap-4 sm:gap-5">
                                <span
                                    class="inline-block h-2 w-2 shrink-0 rounded-full transition-colors"
                                    style="background-color: {{ $idx === 0 ? 'var(--wk-accent)' : 'var(--wk-hairline)' }};"
                                    data-pillar-num
                                ></span>
                                <div>
                                    <div class="font-thin-display text-xl font-light tracking-tight transition-opacity sm:text-2xl" style="color: var(--wk-ink);">
                                        {{ $pillar['title'] }}
                                    </div>
                                    <p class="mt-1 text-xs font-light sm:text-sm" style="color: var(--wk-ink-soft);">
                                        {{ $pillar['caption'] }}
                                    </p>
                                </div>
                            </div>
                            <span class="font-mono-tech shrink-0 text-[10px] uppercase tracking-[0.18em] opacity-0 transition-opacity group-hover:opacity-80"
                                  style="color: var(--wk-accent-lt);"
                                  data-pillar-indicator>
                                View
                            </span>
                        </button>
                    @endforeach
                </div>

                <div class="order-1 lg:order-2 lg:sticky lg:top-24 lg:col-span-7">
                    <div class="wk-stage-panel relative flex min-h-[280px] flex-col justify-between overflow-hidden rounded-3xl p-6 sm:min-h-[440px] sm:rounded-[2rem] sm:p-10" data-slide-wing="right" data-slide-dist="64">
                        <div class="flex items-center justify-between">
                            <span id="wk-stage-tag" class="font-mono-tech text-xs uppercase tracking-[0.2em]" style="color: var(--wk-accent-lt);">
                                {{ $pillars[0]['tag'] }}
                            </span>
                            <button
                                id="wk-cycle-toggle"
                                type="button"
                                class="font-mono-tech rounded-full border px-3 py-1 text-[11px] opacity-75 transition hover:opacity-100"
                                style="border-color: var(--wk-hairline); color: var(--wk-ink-soft);"
                            >
                                Pause motion
                            </button>
                        </div>

                        <div class="relative my-6 flex flex-1 items-center justify-center">
                            {{-- 01: Workforce & Contracts --}}
                            <svg data-pillar-graphic="workforce" class="h-full max-h-[330px] w-full transition-all duration-500" viewBox="0 0 640 360" fill="none" aria-hidden="true">
                                <rect x="48" y="42" width="544" height="276" rx="28" stroke="var(--wk-hairline)" stroke-width="1.5" />
                                <path d="M 96 180 H 544" stroke="var(--wk-hairline)" stroke-width="2" />
                                <path class="wk-anim-flow" d="M 96 180 H 544" stroke="var(--wk-accent)" stroke-width="2.5" stroke-dasharray="10 14" />
                                @foreach ([140, 260, 380, 500] as $nx)
                                    <circle cx="{{ $nx }}" cy="180" r="24" fill="var(--wk-surface-2)" stroke="var(--wk-accent)" stroke-width="2" />
                                    <circle cx="{{ $nx }}" cy="180" r="8" fill="var(--wk-accent-lt)" />
                                    <rect x="{{ $nx - 34 }}" y="114" width="68" height="12" rx="6" fill="var(--wk-hairline)" />
                                    <rect x="{{ $nx - 24 }}" y="232" width="48" height="10" rx="5" fill="var(--wk-hairline)" />
                                @endforeach
                            </svg>

                            {{-- 02: Biometric Identity --}}
                            <svg data-pillar-graphic="biometric" class="hidden h-full max-h-[330px] w-full transition-all duration-500" viewBox="0 0 640 360" fill="none" aria-hidden="true">
                                <g transform="translate(320,180)">
                                    @foreach ([34, 62, 90, 118, 146] as $idx => $rad)
                                        <circle
                                            cx="0" cy="0" r="{{ $rad }}"
                                            stroke="{{ $idx % 2 === 0 ? 'var(--wk-accent)' : 'var(--wk-hairline)' }}"
                                            stroke-width="2"
                                            stroke-dasharray="{{ $idx === 2 ? '18 12' : 'none' }}"
                                            class="{{ $idx === 2 ? 'wk-anim-orbit' : '' }}"
                                        />
                                    @endforeach
                                    <line x1="-130" y1="0" x2="130" y2="0" stroke="var(--wk-accent-lt)" stroke-width="2.5" class="wk-anim-scan" />
                                    <circle cx="0" cy="0" r="10" fill="var(--wk-accent)" />
                                </g>
                            </svg>

                            {{-- 03: Attendance & OT Matrix --}}
                            <svg data-pillar-graphic="overtime" class="hidden h-full max-h-[330px] w-full transition-all duration-500" viewBox="0 0 640 360" fill="none" aria-hidden="true">
                                @for ($r = 0; $r < 4; $r++)
                                    @for ($c = 0; $c < 7; $c++)
                                        @php
                                            $gx = 78 + $c * 72;
                                            $gy = 56 + $r * 66;
                                            $active = ($r + $c) % 5 === 0 || ($r === 2 && $c === 4);
                                            $locked = $c < 2 && $r === 1;
                                        @endphp
                                        <rect
                                            x="{{ $gx }}" y="{{ $gy }}" width="56" height="48" rx="12"
                                            fill="{{ $active ? 'var(--wk-accent-glow)' : 'var(--wk-surface-2)' }}"
                                            stroke="{{ $active ? 'var(--wk-accent)' : ($locked ? 'var(--wk-accent-lt)' : 'var(--wk-hairline)') }}"
                                            stroke-width="{{ $active ? '2' : '1.2' }}"
                                            stroke-dasharray="{{ $locked ? '4 4' : 'none' }}"
                                        />
                                    @endfor
                                @endfor
                            </svg>

                            {{-- 04: Document Studio --}}
                            <svg data-pillar-graphic="documents" class="hidden h-full max-h-[330px] w-full transition-all duration-500" viewBox="0 0 640 360" fill="none" aria-hidden="true">
                                <rect x="190" y="34" width="210" height="278" rx="18" fill="var(--wk-surface-2)" stroke="var(--wk-hairline)" stroke-width="1.5" transform="rotate(-5 295 173)" />
                                <rect x="242" y="42" width="216" height="284" rx="18" fill="var(--wk-surface-solid)" stroke="var(--wk-accent)" stroke-width="2" />
                                <rect x="274" y="82" width="96" height="12" rx="6" fill="var(--wk-accent)" />
                                <rect x="274" y="114" width="152" height="10" rx="5" fill="var(--wk-hairline)" />
                                <rect x="274" y="138" width="136" height="10" rx="5" fill="var(--wk-hairline)" />
                                <rect x="274" y="176" width="152" height="62" rx="10" stroke="var(--wk-accent-lt)" stroke-width="1.5" stroke-dasharray="6 6" />
                                <path d="M 278 278 C 304 256, 326 292, 356 266" stroke="var(--wk-accent)" stroke-width="3" stroke-linecap="round" />
                            </svg>

                            {{-- 05: Finance & Tips Engine --}}
                            <svg data-pillar-graphic="finance" class="hidden h-full max-h-[330px] w-full transition-all duration-500" viewBox="0 0 640 360" fill="none" aria-hidden="true">
                                <path d="M 64 268 C 148 268, 176 190, 260 198 C 344 206, 384 106, 464 114 C 520 118, 548 76, 576 68" stroke="var(--wk-accent)" stroke-width="3.5" stroke-linecap="round" />
                                <path class="wk-anim-flow" d="M 64 268 C 148 268, 176 190, 260 198 C 344 206, 384 106, 464 114 C 520 118, 548 76, 576 68" stroke="var(--wk-accent-lt)" stroke-width="5" stroke-dasharray="14 26" stroke-linecap="round" />
                                @foreach ([[160,235],[288,186],[424,120],[550,76]] as [$px, $py])
                                    <circle cx="{{ $px }}" cy="{{ $py }}" r="12" fill="var(--wk-surface-solid)" stroke="var(--wk-accent)" stroke-width="2.5" />
                                    <line x1="{{ $px }}" y1="{{ $py + 14 }}" x2="{{ $px }}" y2="300" stroke="var(--wk-hairline)" stroke-width="1.5" />
                                @endforeach
                            </svg>

                            {{-- 06: Sync & Shield Security --}}
                            <svg data-pillar-graphic="security" class="hidden h-full max-h-[330px] w-full transition-all duration-500" viewBox="0 0 640 360" fill="none" aria-hidden="true">
                                <g transform="translate(320,180)">
                                    <polygon points="0,-122 106,-61 106,61 0,122 -106,61 -106,-61" stroke="var(--wk-hairline)" stroke-width="1.8" class="wk-anim-orbit" />
                                    <polygon points="0,-82 71,-41 71,41 0,82 -71,41 -71,-41" stroke="var(--wk-accent)" stroke-width="2.2" />
                                    <path d="M 0 -46 L 38 -28 V 6 C 38 30 18 48 0 56 C -18 48 -38 30 -38 6 V -28 Z" fill="var(--wk-accent-glow)" stroke="var(--wk-accent-lt)" stroke-width="2.2" />
                                    <path d="M -12 5 L -3 15 L 15 -7" stroke="var(--wk-ink)" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                                </g>
                            </svg>
                        </div>

                        <div class="flex items-end justify-between border-t pt-6" style="border-color: var(--wk-hairline);">
                            <h3 id="wk-stage-title" class="font-thin-display text-3xl font-extralight tracking-tight sm:text-4xl" style="color: var(--wk-ink);">
                                {{ $pillars[0]['title'] }}
                            </h3>
                            <span id="wk-stage-caption" class="hidden max-w-xs text-right text-sm font-light sm:block" style="color: var(--wk-ink-soft);">
                                {{ $pillars[0]['caption'] }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 5: Interactive Bidirectional Scroll Pipeline --}}
    <section id="pipeline" class="relative z-10 overflow-x-clip border-t py-16 sm:py-24 lg:py-32" style="border-color: var(--wk-hairline); background-color: color-mix(in srgb, var(--wk-bg) 88%, transparent);">
        <div class="mx-auto max-w-[1440px] px-5 sm:px-6 lg:px-12">
            <div class="mb-10 flex flex-col justify-between gap-4 sm:mb-14 sm:gap-6 lg:flex-row lg:items-end">
                <div>
                    <h2 class="wk-section-title" style="color: var(--wk-ink);" data-slide-wing="left" data-slide-dist="56">
                        How it works.
                    </h2>
                    <p class="mt-3 max-w-md text-sm font-light sm:text-base" style="color: var(--wk-ink-soft);" data-slide-wing="left" data-slide-dist="44">
                        From onboarding to monthly payroll in four clear steps.
                    </p>
                </div>
                <p class="font-mono-tech text-xs uppercase tracking-[0.2em]" style="color: var(--wk-accent-lt);" data-slide-wing="right" data-slide-dist="48">
                    <span id="wk-pipe-readout">Step 01 / 04</span>
                </p>
            </div>

            <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12 lg:gap-16">
                <div class="space-y-4 sm:space-y-6 lg:col-span-5">
                    @foreach ($pipelineStages as $sIdx => $stage)
                        <div
                            class="wk-pipe-step py-3 pl-5 opacity-55 sm:py-4 sm:pl-6"
                            data-pipe-step="{{ $sIdx }}"
                            data-active="{{ $sIdx === 0 ? 'true' : 'false' }}"
                            data-slide-wing="left"
                            data-slide-dist="52"
                        >
                            <span class="font-mono-tech text-xs tracking-[0.2em]" style="color: var(--wk-accent-lt);">
                                {{ $stage['step'] }} &mdash; {{ $stage['label'] }}
                            </span>
                            <h3 class="mt-1.5 font-thin-display text-2xl font-extralight tracking-tight sm:mt-2 sm:text-3xl" style="color: var(--wk-ink);">
                                {{ $stage['title'] }}
                            </h3>
                            <p class="mt-1.5 text-xs font-light sm:mt-2 sm:text-sm" style="color: var(--wk-ink-soft);">
                                {{ $stage['copy'] }}
                            </p>
                        </div>
                    @endforeach
                </div>

                <div class="lg:sticky lg:top-24 lg:col-span-7">
                    <div class="wk-stage-panel relative flex min-h-[260px] flex-col justify-between overflow-hidden rounded-3xl p-6 sm:min-h-[420px] sm:rounded-[2rem] sm:p-10" data-slide-wing="right" data-slide-dist="64">
                        <div class="flex items-center justify-between">
                            <span class="font-mono-tech text-[11px] uppercase tracking-[0.2em]" style="color: var(--wk-ink-soft);">
                                Workflow Progress
                            </span>
                            <span id="wk-pipe-pct" class="font-mono-tech text-xs" style="color: var(--wk-accent-lt);">00%</span>
                        </div>

                        <div class="my-4 flex flex-1 items-center justify-center sm:my-6">
                            <svg id="wk-pipe-svg" class="h-full max-h-[220px] w-full sm:max-h-[260px]" viewBox="0 0 600 260" fill="none" aria-hidden="true">
                                {{-- Base structural circuit --}}
                                <path d="M 60 190 C 160 190, 175 68, 280 68 C 385 68, 400 190, 540 96" stroke="var(--wk-hairline)" stroke-width="2" />
                                {{-- Scroll-scrubbed live illuminated stroke --}}
                                <path id="wk-pipe-path" d="M 60 190 C 160 190, 175 68, 280 68 C 385 68, 400 190, 540 96" stroke="var(--wk-accent)" stroke-width="3.5" stroke-linecap="round" />

                                @foreach ([[60, 190, '01'], [206, 102, '02'], [366, 126, '03'], [540, 96, '04']] as $nIdx => [$px, $py, $code])
                                    <g data-pipe-node="{{ $nIdx }}">
                                        <circle cx="{{ $px }}" cy="{{ $py }}" r="24" fill="var(--wk-surface-solid)" stroke="var(--wk-hairline)" stroke-width="1.8" />
                                        <circle cx="{{ $px }}" cy="{{ $py }}" r="7" fill="var(--wk-accent)" opacity="0.35" data-pipe-dot />
                                        <text x="{{ $px }}" y="{{ $py + 44 }}" text-anchor="middle" fill="var(--wk-ink-soft)" font-family="JetBrains Mono, monospace" font-size="11">{{ $code }}</text>
                                    </g>
                                @endforeach
                            </svg>
                        </div>

                        <div class="h-1 w-full overflow-hidden rounded-full" style="background: var(--wk-hairline);">
                            <div id="wk-pipe-bar" class="h-full w-0 rounded-full" style="background: linear-gradient(90deg, var(--wk-accent), var(--wk-accent-lt));"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 6: Realtime Infrastructure Strip --}}
    <section id="realtime" class="relative z-10 overflow-x-clip border-t py-16 sm:py-24 lg:py-32" style="border-color: var(--wk-hairline); background-color: color-mix(in srgb, var(--wk-bg) 82%, transparent);">
        <div class="mx-auto max-w-[1440px] px-5 sm:px-6 lg:px-12">
            <div class="mb-10 flex flex-col justify-between gap-4 sm:mb-14 sm:gap-6 lg:flex-row lg:items-end">
                <h2 class="wk-section-title" style="color: var(--wk-ink);" data-slide-wing="left" data-slide-dist="56">
                    Live updates.
                </h2>
                <p class="max-w-xs text-sm font-light sm:text-base" style="color: var(--wk-ink-soft);" data-slide-wing="right" data-slide-dist="56">
                    Real-time tools across your workspace.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-6 lg:grid-cols-4">
                {{-- Card 1: Team Chat --}}
                <div class="wk-bento-card flex flex-col justify-between rounded-3xl p-6 sm:p-7" data-slide-wing="left" data-slide-dist="64">
                    <div class="mb-5 flex h-20 items-center justify-center rounded-2xl sm:mb-6 sm:h-24" style="background: var(--wk-surface-2);">
                        <svg class="h-12 w-36 sm:h-14 sm:w-40" viewBox="0 0 180 56" fill="none" aria-hidden="true">
                            <path class="wk-anim-flow" d="M 10 28 L 42 28 L 56 10 L 72 46 L 88 18 L 106 38 L 122 28 L 170 28" stroke="var(--wk-accent)" stroke-width="2.4" stroke-dasharray="8 8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-thin-display text-xl font-light sm:text-2xl" style="color: var(--wk-ink);">Team Chat</h3>
                        <p class="mt-1.5 text-xs font-light sm:mt-2 sm:text-sm" style="color: var(--wk-ink-soft);">Direct and group messaging across staff.</p>
                    </div>
                </div>

                {{-- Card 2: Auto Sync --}}
                <div class="wk-bento-card flex flex-col justify-between rounded-3xl p-6 sm:p-7" data-slide-wing="left" data-slide-dist="48">
                    <div class="mb-5 flex h-20 items-center justify-center rounded-2xl sm:mb-6 sm:h-24" style="background: var(--wk-surface-2);">
                        <svg class="h-14 w-14 sm:h-16 sm:w-16" viewBox="0 0 80 80" fill="none" aria-hidden="true">
                            <circle cx="40" cy="40" r="28" stroke="var(--wk-hairline)" stroke-width="2" />
                            <circle cx="40" cy="40" r="18" stroke="var(--wk-accent)" stroke-width="2" stroke-dasharray="14 10" class="wk-anim-orbit" />
                            <circle cx="40" cy="40" r="5" fill="var(--wk-accent-lt)" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-thin-display text-xl font-light sm:text-2xl" style="color: var(--wk-ink);">Auto Sync</h3>
                        <p class="mt-1.5 text-xs font-light sm:mt-2 sm:text-sm" style="color: var(--wk-ink-soft);">Scheduled backups and sheet updates.</p>
                    </div>
                </div>

                {{-- Card 3: Instant Alerts --}}
                <div class="wk-bento-card flex flex-col justify-between rounded-3xl p-6 sm:p-7" data-slide-wing="right" data-slide-dist="48">
                    <div class="mb-5 flex h-20 items-center justify-center rounded-2xl sm:mb-6 sm:h-24" style="background: var(--wk-surface-2);">
                        <svg class="h-14 w-14 sm:h-16 sm:w-16" viewBox="0 0 80 80" fill="none" aria-hidden="true">
                            <circle cx="40" cy="40" r="28" stroke="var(--wk-accent-lt)" stroke-width="1.5" class="wk-anim-pulse-ring" />
                            <circle cx="40" cy="40" r="16" stroke="var(--wk-accent)" stroke-width="2" />
                            <circle cx="40" cy="40" r="5" fill="var(--wk-accent)" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-thin-display text-xl font-light sm:text-2xl" style="color: var(--wk-ink);">Instant Alerts</h3>
                        <p class="mt-1.5 text-xs font-light sm:mt-2 sm:text-sm" style="color: var(--wk-ink-soft);">Browser push and Discord notifications.</p>
                    </div>
                </div>

                {{-- Card 4: API Access --}}
                <div class="wk-bento-card flex flex-col justify-between rounded-3xl p-6 sm:p-7" data-slide-wing="right" data-slide-dist="64">
                    <div class="mb-5 flex h-20 items-center justify-center rounded-2xl sm:mb-6 sm:h-24" style="background: var(--wk-surface-2);">
                        <svg class="h-12 w-28 sm:h-14 sm:w-32" viewBox="0 0 140 56" fill="none" aria-hidden="true">
                            <path d="M 38 14 L 18 28 L 38 42" stroke="var(--wk-accent)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M 102 14 L 122 28 L 102 42" stroke="var(--wk-accent)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                            <line x1="80" y1="12" x2="60" y2="44" stroke="var(--wk-accent-lt)" stroke-width="2.2" stroke-linecap="round" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-thin-display text-xl font-light sm:text-2xl" style="color: var(--wk-ink);">API Access</h3>
                        <p class="mt-1.5 text-xs font-light sm:mt-2 sm:text-sm" style="color: var(--wk-ink-soft);">Secure endpoints for internal tools.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 7: Clean Closing Portal Entry --}}
    <section id="access" class="relative z-10 overflow-x-clip border-t py-16 sm:py-24 lg:py-32" style="border-color: var(--wk-hairline); background-color: color-mix(in srgb, var(--wk-bg) 78%, transparent);">
        <svg class="pointer-events-none absolute -right-24 top-1/2 h-[280px] w-[420px] -translate-y-1/2 opacity-[0.06] sm:h-[340px] sm:w-[520px]" viewBox="0 0 960 640" fill="none" aria-hidden="true">
            <path d="M 110 114 Q 235 290 295 523 Q 355 290 480 114 Q 605 290 665 523 Q 725 290 850 114" stroke="var(--wk-accent)" stroke-width="110" stroke-linecap="round" stroke-linejoin="round" />
        </svg>

        <div class="relative z-10 mx-auto flex max-w-[1440px] flex-col items-start justify-between gap-8 px-5 sm:gap-10 sm:px-6 lg:flex-row lg:items-end lg:px-12">
            <div data-slide-wing="left" data-slide-dist="56">
                <h2 class="wk-statement-title" style="color: var(--wk-ink);">
                    Ready to sign in?
                </h2>
                <p class="mt-4 text-base font-light sm:mt-6 sm:text-lg" style="color: var(--wk-ink-soft);">
                    Access is limited to authorized Waldo Dynasty staff.
                </p>
            </div>

            <a
                href="{{ url('/kamkaj/login') }}"
                data-slide-wing="right"
                data-slide-dist="56"
                class="inline-flex h-12 shrink-0 items-center justify-center rounded-full px-8 text-sm font-medium text-white shadow-2xl transition hover:-translate-y-0.5 focus:outline-none focus-visible:ring-2 sm:h-14 sm:px-10 sm:text-base"
                style="background: linear-gradient(135deg, {{ $isLocal ? '#0284c7, #2563eb' : '#ea580c, #f97316' }}); box-shadow: 0 20px 50px -15px var(--wk-accent-glow);"
            >
                Sign In to Kamkaj
            </a>
        </div>
    </section>

    {{-- Minimal Clean Footer --}}
    <footer class="relative z-10 border-t py-8 sm:py-10" style="border-color: var(--wk-hairline); background-color: var(--wk-bg);">
        <div class="mx-auto flex max-w-[1440px] flex-col items-start justify-between gap-4 px-5 sm:flex-row sm:items-center sm:gap-6 sm:px-6 lg:px-12">
            <x-animated-logo size="sm" />
            <nav class="flex flex-wrap items-center gap-5 text-xs font-light" aria-label="Public tools">
                <a href="{{ route('salary-calculator.index') }}" class="transition hover:underline" style="color: var(--wk-ink-soft);">Salary &amp; OT Calculator</a>
                <a href="{{ route('api.docs') }}" class="transition hover:underline" style="color: var(--wk-ink-soft);">REST API Docs</a>
            </nav>
            <p class="text-xs font-light tracking-wide" style="color: var(--wk-ink-soft);">
                &copy; {{ date('Y') }} Waldo Dynasty. Internal operations portal.
            </p>
        </div>
    </footer>

    <script>
        (function () {
            const html = document.documentElement;
            const themeBtn = document.getElementById('wk-theme-btn');
            const sun = document.getElementById('wk-icon-sun');
            const moon = document.getElementById('wk-icon-moon');
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            function syncThemeIcons() {
                const dark = html.classList.contains('dark');
                if (sun) sun.classList.toggle('hidden', !dark);
                if (moon) moon.classList.toggle('hidden', dark);
            }
            syncThemeIcons();

            const themeChannel = typeof BroadcastChannel !== 'undefined'
                ? new BroadcastChannel('waldo-theme')
                : null;

            const applySyncedTheme = (rawTheme) => {
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                const isDark = rawTheme === 'dark' || ((rawTheme === 'system' || !rawTheme) && prefersDark);
                html.classList.toggle('dark', isDark);
                try {
                    if (rawTheme && localStorage.getItem('theme') !== rawTheme) {
                        localStorage.setItem('theme', rawTheme);
                    }
                } catch (_) {}
                syncThemeIcons();
            };

            themeBtn?.addEventListener('click', () => {
                const nextDark = !html.classList.contains('dark');
                const nextTheme = nextDark ? 'dark' : 'light';
                html.classList.toggle('dark', nextDark);
                try {
                    localStorage.setItem('theme', nextTheme);
                    localStorage.removeItem('waldo_welcome_theme');
                } catch (_) {}
                window.dispatchEvent(new CustomEvent('theme-changed', { detail: nextTheme }));
                if (themeChannel) {
                    try {
                        themeChannel.postMessage({ theme: nextTheme });
                    } catch (_) {}
                }
                syncThemeIcons();
            });

            window.addEventListener('storage', (e) => {
                if (e.key === 'theme') {
                    applySyncedTheme(e.newValue);
                }
            });

            if (themeChannel) {
                themeChannel.onmessage = (e) => {
                    if (e.data && typeof e.data.theme === 'string') {
                        applySyncedTheme(e.data.theme);
                    }
                };
            }

            // Interactive 6-Pillar Spatial Architecture Explorer
            const pillars = @json($pillars);
            const buttons = Array.from(document.querySelectorAll('[data-pillar-btn]'));
            const graphics = Array.from(document.querySelectorAll('[data-pillar-graphic]'));
            const stageTag = document.getElementById('wk-stage-tag');
            const stageTitle = document.getElementById('wk-stage-title');
            const stageCaption = document.getElementById('wk-stage-caption');
            const cycleBtn = document.getElementById('wk-cycle-toggle');

            let activeIndex = 0;
            let autoRotate = !reducedMotion;
            let cycleTimer = null;

            function activatePillar(index) {
                activeIndex = index;
                const item = pillars[index];
                if (!item) return;

                buttons.forEach((btn, idx) => {
                    const active = idx === index;
                    btn.setAttribute('aria-selected', active ? 'true' : 'false');
                    btn.dataset.active = active ? 'true' : 'false';

                    const numEl = btn.querySelector('[data-pillar-num]');
                    if (numEl) {
                        numEl.style.backgroundColor = active ? 'var(--wk-accent)' : 'var(--wk-hairline)';
                    }
                    const indEl = btn.querySelector('[data-pillar-indicator]');
                    if (indEl) {
                        indEl.style.opacity = active ? '1' : '';
                    }
                });

                graphics.forEach((svg) => {
                    const show = svg.dataset.pillarGraphic === item.key;
                    svg.classList.toggle('hidden', !show);
                });

                if (stageTag) stageTag.textContent = item.tag;
                if (stageTitle) stageTitle.textContent = item.title;
                if (stageCaption) stageCaption.textContent = item.caption;
            }

            buttons.forEach((btn, idx) => {
                btn.addEventListener('click', () => activatePillar(idx));
                btn.addEventListener('keydown', (e) => {
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        const next = (idx + 1) % pillars.length;
                        activatePillar(next);
                        buttons[next].focus();
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        const prev = (idx - 1 + pillars.length) % pillars.length;
                        activatePillar(prev);
                        buttons[prev].focus();
                    }
                });
            });

            function syncCycleLabel() {
                if (cycleBtn) {
                    cycleBtn.textContent = autoRotate ? 'Pause motion' : 'Resume motion';
                }
            }
            syncCycleLabel();

            function startCycle() {
                clearInterval(cycleTimer);
                if (!autoRotate) return;
                cycleTimer = setInterval(() => {
                    activatePillar((activeIndex + 1) % pillars.length);
                }, 4600);
            }

            cycleBtn?.addEventListener('click', () => {
                autoRotate = !autoRotate;
                syncCycleLabel();
                startCycle();
            });

            activatePillar(0);
            startCycle();

            // Bidirectional Scroll-Scrubbed Choreography Engine (Zero-Reflow Cached Geometry + Sleep-on-Idle)
            if (!reducedMotion) {
                const scrollBar = document.getElementById('wk-scroll-bar');
                const canvasShell = document.getElementById('waldo-3d-shell');
                const heroLine1 = document.querySelector('[data-hero-line="1"]');
                const heroLine2 = document.querySelector('[data-hero-line="2"]');
                const heroSub = document.querySelector('[data-hero-sub]');
                const heroActions = document.querySelector('[data-hero-actions]');

                const getStaticDocTop = (el) => {
                    let top = 0;
                    let node = el;
                    while (node) {
                        top += node.offsetTop || 0;
                        node = node.offsetParent;
                    }
                    return top;
                };

                const parallaxYItems = Array.from(document.querySelectorAll('[data-parallax-y]'))
                    .filter((el) => !el.hasAttribute('data-scroll-item'))
                    .map((el) => ({ el, factor: parseFloat(el.dataset.parallaxY || '0'), docTop: 0, height: 100 }));

                const parallaxXItems = Array.from(document.querySelectorAll('[data-parallax-x]'))
                    .filter((el) => !el.hasAttribute('data-scroll-item'))
                    .map((el) => ({ el, factor: parseFloat(el.dataset.parallaxX || '0'), docTop: 0, height: 100 }));

                const scrollItems = Array.from(document.querySelectorAll('[data-scroll-item]')).map((el) => ({
                    el,
                    py: parseFloat(el.dataset.parallaxY || '0'),
                    px: parseFloat(el.dataset.parallaxX || '0'),
                    docTop: 0,
                    height: 100,
                }));

                const marqueeRows = Array.from(document.querySelectorAll('[data-marquee-row]')).map((el) => ({
                    el,
                    speed: parseFloat(el.dataset.speed || '0'),
                    unitW: 1000,
                }));

                const wingSlides = Array.from(document.querySelectorAll('[data-slide-wing]')).map((el) => {
                    const stickyParent = el.parentElement && getComputedStyle(el.parentElement).position === 'sticky'
                        ? el.parentElement
                        : null;
                    const trackEl = stickyParent ? stickyParent.parentElement : null;
                    return {
                        el,
                        trackEl,
                        dir: el.dataset.slideWing === 'left' ? -1 : 1,
                        dist: parseFloat(el.dataset.slideDist || '92'),
                        docTop: 0,
                        height: 100,
                        trackTop: 0,
                        trackHeight: 600,
                        stickyTopOffset: 112,
                        curX: 0,
                        curY: 0,
                        curOp: 1,
                        curScale: 1,
                    };
                });

                const pipeSection = document.getElementById('pipeline');
                const pipeState = { docTop: 0, height: 600, lastStage: -1 };
                const pipeSteps = Array.from(document.querySelectorAll('[data-pipe-step]'));
                const pipeNodes = Array.from(document.querySelectorAll('[data-pipe-node]')).map((nodeEl) => ({
                    dot: nodeEl.querySelector('[data-pipe-dot]'),
                    lit: false,
                }));
                const pipePath = document.getElementById('wk-pipe-path');
                const pipeBar = document.getElementById('wk-pipe-bar');
                const pipeReadout = document.getElementById('wk-pipe-readout');
                const pipePct = document.getElementById('wk-pipe-pct');
                const pipeLen = pipePath ? pipePath.getTotalLength() : 0;
                if (pipePath && pipeLen > 0) {
                    pipePath.style.strokeDasharray = String(pipeLen);
                    pipePath.style.strokeDashoffset = String(pipeLen);
                }

                let vh = Math.max(window.innerHeight, 1);
                let vw = window.innerWidth;
                let maxDocScroll = 1;

                function measureLayout() {
                    vh = Math.max(window.innerHeight, 1);
                    vw = window.innerWidth;
                    maxDocScroll = Math.max(document.documentElement.scrollHeight - vh, 1);

                    wingSlides.forEach((item) => {
                        item.docTop = getStaticDocTop(item.el);
                        item.height = item.el.offsetHeight || 120;
                        if (item.trackEl) {
                            item.trackTop = getStaticDocTop(item.trackEl);
                            item.trackHeight = item.trackEl.offsetHeight || item.height;
                        }
                    });
                    scrollItems.forEach((item) => {
                        item.docTop = getStaticDocTop(item.el);
                        item.height = item.el.offsetHeight || 120;
                    });
                    parallaxYItems.forEach((item) => {
                        item.docTop = getStaticDocTop(item.el);
                        item.height = item.el.offsetHeight || 120;
                    });
                    parallaxXItems.forEach((item) => {
                        item.docTop = getStaticDocTop(item.el);
                        item.height = item.el.offsetHeight || 120;
                    });
                    marqueeRows.forEach((row) => {
                        row.unitW = Math.max(row.el.scrollWidth / 3, 600);
                    });
                    if (pipeSection) {
                        pipeState.docTop = getStaticDocTop(pipeSection);
                        pipeState.height = pipeSection.offsetHeight || 600;
                    }
                }

                measureLayout();

                let resizeTimer = null;
                const ro = new ResizeObserver(() => {
                    clearTimeout(resizeTimer);
                    resizeTimer = setTimeout(() => {
                        measureLayout();
                        wakeLoop();
                    }, 80);
                });
                ro.observe(document.body);
                if (document.fonts && document.fonts.ready) {
                    document.fonts.ready.then(() => {
                        measureLayout();
                        wakeLoop();
                    });
                }

                let targetY = window.scrollY;
                let smoothY = targetY;
                let rafId = null;

                const clamp = (v, min, max) => (v < min ? min : v > max ? max : v);

                function wakeLoop() {
                    if (rafId === null) {
                        rafId = requestAnimationFrame(tickMotion);
                    }
                }

                window.addEventListener('scroll', () => {
                    targetY = window.scrollY;
                    wakeLoop();
                }, { passive: true });

                function tickMotion() {
                    rafId = null;
                    const dyScroll = targetY - smoothY;
                    smoothY += Math.abs(dyScroll) < 0.2 ? dyScroll : dyScroll * 0.34;
                    let needsMore = Math.abs(targetY - smoothY) > 0.08;

                    const docRatio = clamp(smoothY / maxDocScroll, 0, 1);

                    if (scrollBar) {
                        scrollBar.style.transform = `scaleX(${docRatio.toFixed(4)})`;
                    }

                    if (canvasShell) {
                        const heroExit = clamp(smoothY / (vh * 0.85), 0, 1);
                        const exitBoost = clamp((docRatio - 0.8) / 0.2, 0, 1) * 0.25;
                        const shellOpacity = Math.max(0.24, 1 - heroExit * 0.72 + exitBoost);
                        canvasShell.style.opacity = shellOpacity.toFixed(3);
                    }

                    const heroDrift = clamp(smoothY / vh, 0, 1.4);
                    if (heroLine1) heroLine1.style.transform = `translate3d(${(-heroDrift * 36).toFixed(2)}px, ${(-heroDrift * 26).toFixed(2)}px, 0)`;
                    if (heroLine2) heroLine2.style.transform = `translate3d(${(heroDrift * 30).toFixed(2)}px, ${(-heroDrift * 14).toFixed(2)}px, 0)`;
                    if (heroSub) heroSub.style.transform = `translate3d(0, ${(-heroDrift * 18).toFixed(2)}px, 0)`;
                    if (heroActions) heroActions.style.transform = `translate3d(0, ${(-heroDrift * 10).toFixed(2)}px, 0)`;

                    for (let i = 0; i < marqueeRows.length; i++) {
                        const row = marqueeRows[i];
                        let shift = (smoothY * row.speed) % row.unitW;
                        if (shift > 0) shift -= row.unitW;
                        row.el.style.transform = `translate3d(${shift.toFixed(2)}px, 0, 0)`;
                    }

                    // Pure arithmetic wing slides (ZERO DOM layout reads -> ZERO forced reflow)
                    const slideWidthFactor = vw < 640 ? 0.28 : (vw < 1024 ? 0.65 : 1);
                    for (let i = 0; i < wingSlides.length; i++) {
                        const item = wingSlides[i];
                        let top = item.docTop - smoothY;
                        if (item.trackEl && vw >= 1024) {
                            const maxStickyTop = (item.trackTop + item.trackHeight - item.height) - smoothY;
                            const minStickyTop = item.trackTop - smoothY;
                            top = clamp(item.stickyTopOffset, minStickyTop, maxStickyTop);
                        }
                        const bottom = top + item.height;

                        const enterRaw = clamp((vh * 1.02 - top) / (vh * 0.24), 0, 1);
                        const tInv = 1 - enterRaw;
                        const enterEase = 1 - tInv * tInv * tInv;

                        const exitRaw = clamp((vh * 0.08 - bottom) / (vh * 0.24), 0, 1);
                        const exitEase = exitRaw * exitRaw;

                        const wingWeight = clamp((1 - enterEase) + exitEase, 0, 1);
                        const tX = item.dir * item.dist * slideWidthFactor * wingWeight;
                        const tY = (1 - enterEase) * 14 - exitEase * 14;
                        const tScale = 1 - wingWeight * 0.03;
                        const tOp = clamp(1 - wingWeight * 0.65, 0.35, 1);

                        if (
                            Math.abs(tX - item.curX) > 0.06 ||
                            Math.abs(tY - item.curY) > 0.06 ||
                            Math.abs(tOp - item.curOp) > 0.002
                        ) {
                            item.curX += (tX - item.curX) * 0.32;
                            item.curY += (tY - item.curY) * 0.32;
                            item.curScale += (tScale - item.curScale) * 0.32;
                            item.curOp += (tOp - item.curOp) * 0.32;

                            item.el.style.opacity = item.curOp.toFixed(3);
                            item.el.style.transform = `translate3d(${item.curX.toFixed(2)}px, ${item.curY.toFixed(2)}px, 0) scale(${item.curScale.toFixed(4)})`;

                            if (Math.abs(tX - item.curX) > 0.1 || Math.abs(tOp - item.curOp) > 0.003) {
                                needsMore = true;
                            }
                        }
                    }

                    const halfVh = vh * 0.5;
                    for (let i = 0; i < scrollItems.length; i++) {
                        const item = scrollItems[i];
                        const top = item.docTop - smoothY;
                        const enter = clamp((vh * 1.02 - top) / (vh * 0.28), 0, 1);
                        const centerRatio = clamp(((top + item.height * 0.5) - halfVh) / vh, -1.2, 1.2);
                        const pxFactor = vw < 640 ? 0.35 : 1;
                        item.el.style.opacity = (0.4 + enter * 0.6).toFixed(3);
                        item.el.style.transform = `translate3d(${(centerRatio * item.px * pxFactor).toFixed(2)}px, ${(centerRatio * item.py * pxFactor).toFixed(2)}px, 0) scale(${(0.97 + enter * 0.03).toFixed(4)})`;
                    }

                    for (let i = 0; i < parallaxYItems.length; i++) {
                        const item = parallaxYItems[i];
                        const top = item.docTop - smoothY;
                        const centerRatio = clamp(((top + item.height * 0.5) - halfVh) / vh, -1.2, 1.2);
                        item.el.style.transform = `translate3d(0, ${(centerRatio * item.factor).toFixed(2)}px, 0)`;
                    }

                    for (let i = 0; i < parallaxXItems.length; i++) {
                        const item = parallaxXItems[i];
                        const top = item.docTop - smoothY;
                        const centerRatio = clamp(((top + item.height * 0.5) - halfVh) / vh, -1.2, 1.2);
                        item.el.style.transform = `translate3d(${(centerRatio * item.factor).toFixed(2)}px, 0, 0)`;
                    }

                    if (pipeSection) {
                        const top = pipeState.docTop - smoothY;
                        const start = vh * 0.68;
                        const span = Math.max(pipeState.height - vh * 0.25, vh * 0.65);
                        const progress = clamp((start - top) / span, 0, 1);

                        if (pipePath && pipeLen > 0) {
                            pipePath.style.strokeDashoffset = (pipeLen * (1 - progress)).toFixed(2);
                        }
                        if (pipeBar) {
                            pipeBar.style.width = `${(progress * 100).toFixed(1)}%`;
                        }
                        if (pipePct) {
                            pipePct.textContent = `${String(Math.round(progress * 100)).padStart(2, '0')}%`;
                        }

                        const activeStage = Math.min(pipeSteps.length - 1, Math.floor(progress * pipeSteps.length * 0.999));
                        if (activeStage !== pipeState.lastStage) {
                            pipeState.lastStage = activeStage;
                            if (pipeReadout) {
                                pipeReadout.textContent = `Step 0${activeStage + 1} / 0${pipeSteps.length}`;
                            }
                            for (let s = 0; s < pipeSteps.length; s++) {
                                pipeSteps[s].dataset.active = (s === activeStage || progress > s / pipeSteps.length) ? 'true' : 'false';
                            }
                        }

                        const nodeLen = pipeNodes.length;
                        for (let n = 0; n < nodeLen; n++) {
                            const lit = progress >= n / Math.max(nodeLen - 1, 1) - 0.04;
                            const node = pipeNodes[n];
                            if (node.dot && node.lit !== lit) {
                                node.lit = lit;
                                node.dot.setAttribute('opacity', lit ? '1' : '0.3');
                            }
                        }
                    }

                    if (needsMore) {
                        wakeLoop();
                    }
                }

                // Initialize starting card states immediately without flicker
                measureLayout();
                wakeLoop();
            }
        })();
    </script>
</body>

</html>
