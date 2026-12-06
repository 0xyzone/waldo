@php
    $isLocal = \App\Helpers\FaviconHelper::isLocal();

    $pillars = [
        [
            'key' => 'workforce',
            'index' => '01',
            'title' => 'Workforce & Contracts',
            'caption' => 'Employee records and live contract tracking.',
            'tag' => 'Lifecycle Core',
        ],
        [
            'key' => 'biometric',
            'index' => '02',
            'title' => 'Biometric Identity',
            'caption' => 'Fingerprint allotments with structured staff indexing.',
            'tag' => 'Identity Engine',
        ],
        [
            'key' => 'overtime',
            'index' => '03',
            'title' => 'Attendance & OT Matrix',
            'caption' => 'Roster schedules and validated overtime sheets.',
            'tag' => 'Time Grid',
        ],
        [
            'key' => 'documents',
            'index' => '04',
            'title' => 'Document Studio',
            'caption' => 'Paginated templates with dynamic custom variables.',
            'tag' => 'A4 Composer',
        ],
        [
            'key' => 'finance',
            'index' => '05',
            'title' => 'Finance & Tips Engine',
            'caption' => 'Incentives, adjustments, and live payroll modeling.',
            'tag' => 'Ledger Logic',
        ],
        [
            'key' => 'security',
            'index' => '06',
            'title' => 'Sync & Shield Security',
            'caption' => 'Role-gated controls, audit logs, real-time sync.',
            'tag' => 'Cloud & RBAC',
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waldo Kamkaj — Enterprise Operations</title>
    <meta name="description" content="Private internal command center for workforce, documents, attendance, and operations.">
    <x-favicon />

    <script>
        (function () {
            try {
                const stored = localStorage.getItem('waldo_welcome_theme') || localStorage.getItem('theme');
                const isDark = stored ? stored === 'dark' : true;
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
            --wk-surface: #ffffff;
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
            --wk-surface: #0c0f17;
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
            mask-image: radial-gradient(ellipse 80% 65% at 50% 35%, #000 30%, transparent 100%);
        }

        .wk-hero-title {
            font-family: 'Outfit', system-ui, sans-serif;
            font-weight: 200;
            font-size: clamp(3.5rem, 10.6vw, 9.75rem);
            line-height: 0.9;
            letter-spacing: -0.045em;
        }

        .wk-section-title {
            font-family: 'Outfit', system-ui, sans-serif;
            font-weight: 200;
            font-size: clamp(2.6rem, 6.4vw, 6.2rem);
            line-height: 0.94;
            letter-spacing: -0.04em;
        }

        .wk-statement-title {
            font-family: 'Outfit', system-ui, sans-serif;
            font-weight: 100;
            font-size: clamp(2.8rem, 7.6vw, 7.4rem);
            line-height: 0.96;
            letter-spacing: -0.04em;
        }

        .wk-pillar-row {
            border-bottom: 1px solid var(--wk-hairline);
            transition: border-color 0.25s ease, transform 0.25s ease;
        }

        .wk-pillar-row[data-active="true"] {
            border-color: var(--wk-accent);
        }

        .wk-stage-panel {
            background: var(--wk-surface);
            border: 1px solid var(--wk-hairline);
            box-shadow: 0 32px 90px -24px rgba(0, 0, 0, 0.35), 0 0 80px -30px var(--wk-accent-glow);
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

        .wk-anim-scan { animation: wk-scan 4.2s ease-in-out infinite; }
        .wk-anim-orbit { animation: wk-orbit-slow 26s linear infinite; transform-origin: center; }
        .wk-anim-flow { animation: wk-dash-flow 3s linear infinite; }

        @media (prefers-reduced-motion: reduce) {
            .wk-anim-scan,
            .wk-anim-orbit,
            .wk-anim-flow {
                animation: none !important;
            }
        }
    </style>
</head>

<body class="min-h-screen overflow-x-hidden antialiased selection:bg-orange-500 selection:text-white">
    {{-- Minimal Fixed Navigation Bar --}}
    <header class="fixed inset-x-0 top-0 z-50 border-b backdrop-blur-xl transition-colors"
            style="border-color: var(--wk-hairline); background-color: color-mix(in srgb, var(--wk-bg) 76%, transparent);">
        <div class="mx-auto flex max-w-[1440px] items-center justify-between px-6 py-4 lg:px-12">
            <a href="#top" class="group flex items-center focus:outline-none" aria-label="Waldo Kamkaj Home">
                <x-animated-logo size="md" />
            </a>

            <nav class="hidden items-center gap-10 md:flex" aria-label="Primary sections">
                <a href="#architecture" class="text-sm font-light tracking-wide transition-opacity hover:opacity-100 opacity-75" style="color: var(--wk-ink);">
                    Capabilities
                </a>
                <a href="#flow" class="text-sm font-light tracking-wide transition-opacity hover:opacity-100 opacity-75" style="color: var(--wk-ink);">
                    Flow
                </a>
                <a href="#access" class="text-sm font-light tracking-wide transition-opacity hover:opacity-100 opacity-75" style="color: var(--wk-ink);">
                    Access
                </a>
            </nav>

            <div class="flex items-center gap-3">
                <button
                    id="wk-theme-btn"
                    type="button"
                    aria-label="Toggle color theme"
                    class="flex h-10 w-10 items-center justify-center rounded-full border transition hover:scale-105 focus:outline-none focus-visible:ring-2"
                    style="border-color: var(--wk-hairline); background-color: var(--wk-surface); color: var(--wk-ink);"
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
                    class="inline-flex h-10 items-center justify-center rounded-full px-5 text-sm font-medium transition hover:scale-[1.03] focus:outline-none focus-visible:ring-2"
                    style="background-color: var(--wk-ink); color: var(--wk-bg);"
                >
                    Sign In
                </a>
            </div>
        </div>
    </header>

    {{-- Section 1: Spatial 3D Hero Stage --}}
    <section id="top" class="relative flex min-h-screen items-center overflow-hidden pt-20">
        <div class="wk-grid-bg pointer-events-none absolute inset-0 opacity-60" aria-hidden="true"></div>

        {{-- Interactive Three.js WebGL Folded W Sculpture --}}
        <div class="pointer-events-none absolute inset-0 z-0" aria-hidden="true">
            <canvas id="waldo-3d-canvas" data-env="{{ $isLocal ? 'local' : 'prod' }}" class="block h-full w-full"></canvas>
        </div>

        <div class="relative z-10 mx-auto w-full max-w-[1440px] px-6 py-16 lg:px-12">
            <div class="max-w-4xl">
                <h1 class="wk-hero-title select-none" style="color: var(--wk-ink);">
                    <span class="block">Workforce</span>
                    <span class="block" style="opacity: 0.52;">Orchestrated.</span>
                </h1>

                <p class="mt-8 max-w-md text-lg font-light tracking-tight sm:text-xl" style="color: var(--wk-ink-soft);">
                    Unified command center for modern operations.
                </p>

                <div class="mt-10 flex flex-wrap items-center gap-4">
                    <a
                        href="{{ url('/kamkaj/login') }}"
                        class="inline-flex h-12 items-center justify-center rounded-full px-8 text-sm font-medium text-white shadow-xl transition hover:-translate-y-0.5 focus:outline-none focus-visible:ring-2"
                        style="background: linear-gradient(135deg, var(--wk-accent), var(--wk-accent-lt)); box-shadow: 0 16px 40px -12px var(--wk-accent-glow);"
                    >
                        Enter Portal
                    </a>

                    <a
                        href="#architecture"
                        class="inline-flex h-12 items-center justify-center rounded-full border px-8 text-sm font-light transition hover:-translate-y-0.5 focus:outline-none focus-visible:ring-2"
                        style="border-color: var(--wk-hairline); background-color: color-mix(in srgb, var(--wk-surface) 65%, transparent); color: var(--wk-ink);"
                    >
                        Explore System
                    </a>
                </div>
            </div>
        </div>

        <div class="pointer-events-none absolute bottom-8 left-6 right-6 z-10 mx-auto flex max-w-[1440px] items-center justify-between lg:px-6">
            <span class="font-mono-tech text-[11px] uppercase tracking-[0.22em]" style="color: var(--wk-ink-soft);">
                Private Enterprise Workspace
            </span>
            <span class="hidden font-mono-tech text-[11px] uppercase tracking-[0.22em] sm:inline" style="color: var(--wk-ink-soft);">
                Scroll
            </span>
        </div>
    </section>

    {{-- Section 2: Monumental Capabilities + Graphical Architecture Stage --}}
    <section id="architecture" class="relative z-10 border-t py-28 lg:py-36" style="border-color: var(--wk-hairline);">
        <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
            <div class="mb-16 flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                <h2 class="wk-section-title" style="color: var(--wk-ink);">
                    Six engines.<br>
                    One architecture.
                </h2>
                <p class="max-w-xs text-base font-light" style="color: var(--wk-ink-soft);">
                    Precision modules engineered for private control.
                </p>
            </div>

            <div class="grid grid-cols-1 items-start gap-12 lg:grid-cols-12 lg:gap-16">
                {{-- Left Navigation Rail --}}
                <div class="lg:col-span-5" id="wk-pillar-list" role="tablist" aria-label="Platform capabilities">
                    @foreach ($pillars as $idx => $pillar)
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                            data-pillar-btn="{{ $pillar['key'] }}"
                            data-active="{{ $idx === 0 ? 'true' : 'false' }}"
                            class="wk-pillar-row group flex w-full items-baseline justify-between gap-6 py-6 text-left focus:outline-none focus-visible:ring-2"
                        >
                            <div class="flex items-center gap-5">
                                <span
                                    class="inline-block h-2 w-2 shrink-0 rounded-full transition-colors"
                                    style="background-color: {{ $idx === 0 ? 'var(--wk-accent)' : 'var(--wk-hairline)' }};"
                                    data-pillar-num
                                ></span>
                                <div>
                                    <div class="font-thin-display text-2xl font-light tracking-tight transition-opacity sm:text-3xl" style="color: var(--wk-ink);">
                                        {{ $pillar['title'] }}
                                    </div>
                                    <p class="mt-1.5 text-sm font-light" style="color: var(--wk-ink-soft);">
                                        {{ $pillar['caption'] }}
                                    </p>
                                </div>
                            </div>
                            <span class="font-mono-tech text-[10px] uppercase tracking-[0.18em] opacity-0 transition-opacity group-hover:opacity-80"
                                  style="color: var(--wk-accent-lt);"
                                  data-pillar-indicator>
                                Active
                            </span>
                        </button>
                    @endforeach
                </div>

                {{-- Right Monumental Graphical Stage --}}
                <div class="lg:sticky lg:top-28 lg:col-span-7">
                    <div class="wk-stage-panel relative flex min-h-[420px] flex-col justify-between overflow-hidden rounded-[2rem] p-8 sm:min-h-[520px] sm:p-12">
                        <div class="flex items-center justify-between">
                            <span id="wk-stage-tag" class="font-mono-tech text-xs uppercase tracking-[0.2em]" style="color: var(--wk-accent-lt);">
                                {{ $pillars[0]['tag'] }}
                            </span>
                            <button
                                id="wk-cycle-toggle"
                                type="button"
                                class="font-mono-tech rounded-full border px-3 py-1 text-[11px] transition hover:opacity-100 opacity-70"
                                style="border-color: var(--wk-hairline); color: var(--wk-ink-soft);"
                            >
                                Pause motion
                            </button>
                        </div>

                        {{-- Big Graphical Schematics (100% Privacy-Safe Geometric Architecture Diagrams) --}}
                        <div class="relative my-6 flex flex-1 items-center justify-center">
                            {{-- 01: Workforce & Contracts Graphic --}}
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

                            {{-- 02: Biometric Identity Graphic --}}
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

                            {{-- 03: Attendance & OT Matrix Graphic --}}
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

                            {{-- 04: Document Studio Graphic --}}
                            <svg data-pillar-graphic="documents" class="hidden h-full max-h-[330px] w-full transition-all duration-500" viewBox="0 0 640 360" fill="none" aria-hidden="true">
                                <rect x="190" y="34" width="210" height="278" rx="18" fill="var(--wk-surface-2)" stroke="var(--wk-hairline)" stroke-width="1.5" transform="rotate(-5 295 173)" />
                                <rect x="242" y="42" width="216" height="284" rx="18" fill="var(--wk-surface)" stroke="var(--wk-accent)" stroke-width="2" />
                                <rect x="274" y="82" width="96" height="12" rx="6" fill="var(--wk-accent)" />
                                <rect x="274" y="114" width="152" height="10" rx="5" fill="var(--wk-hairline)" />
                                <rect x="274" y="138" width="136" height="10" rx="5" fill="var(--wk-hairline)" />
                                <rect x="274" y="176" width="152" height="62" rx="10" stroke="var(--wk-accent-lt)" stroke-width="1.5" stroke-dasharray="6 6" />
                                <path d="M 278 278 C 304 256, 326 292, 356 266" stroke="var(--wk-accent)" stroke-width="3" stroke-linecap="round" />
                            </svg>

                            {{-- 05: Finance & Tips Engine Graphic --}}
                            <svg data-pillar-graphic="finance" class="hidden h-full max-h-[330px] w-full transition-all duration-500" viewBox="0 0 640 360" fill="none" aria-hidden="true">
                                <path d="M 64 268 C 148 268, 176 190, 260 198 C 344 206, 384 106, 464 114 C 520 118, 548 76, 576 68" stroke="var(--wk-accent)" stroke-width="3.5" stroke-linecap="round" />
                                <path class="wk-anim-flow" d="M 64 268 C 148 268, 176 190, 260 198 C 344 206, 384 106, 464 114 C 520 118, 548 76, 576 68" stroke="var(--wk-accent-lt)" stroke-width="5" stroke-dasharray="14 26" stroke-linecap="round" />
                                @foreach ([[160,235],[288,186],[424,120],[550,76]] as [$px, $py])
                                    <circle cx="{{ $px }}" cy="{{ $py }}" r="12" fill="var(--wk-surface)" stroke="var(--wk-accent)" stroke-width="2.5" />
                                    <line x1="{{ $px }}" y1="{{ $py + 14 }}" x2="{{ $px }}" y2="300" stroke="var(--wk-hairline)" stroke-width="1.5" />
                                @endforeach
                            </svg>

                            {{-- 06: Sync & Shield Security Graphic --}}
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

    {{-- Section 3: Architectural Typographic Statement --}}
    <section class="relative z-10 overflow-hidden border-t py-28 lg:py-40" style="border-color: var(--wk-hairline);">
        <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
            <p class="wk-statement-title" style="color: var(--wk-ink);">
                <span class="block opacity-45">Precision speed.</span>
                <span class="block">Zero fragmentation.</span>
            </p>
        </div>
    </section>

    {{-- Section 4: Three-Stage Workflow Architecture --}}
    <section id="flow" class="relative z-10 border-t py-28 lg:py-36" style="border-color: var(--wk-hairline);">
        <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
            <div class="grid grid-cols-1 gap-14 md:grid-cols-3 md:gap-10">
                @foreach ([['I', 'Capture', 'Validated internal operational entry.'], ['II', 'Synchronize', 'Instant bidirectional cloud mirroring.'], ['III', 'Govern', 'Role-verified audit trail integrity.']] as [$roman, $stepTitle, $stepCopy])
                    <div class="border-t pt-8" style="border-color: var(--wk-hairline);">
                        <span class="font-mono-tech text-xs tracking-[0.2em]" style="color: var(--wk-accent-lt);">{{ $roman }}</span>
                        <h3 class="mt-6 font-thin-display text-4xl font-extralight tracking-tight sm:text-5xl" style="color: var(--wk-ink);">
                            {{ $stepTitle }}
                        </h3>
                        <p class="mt-4 text-base font-light" style="color: var(--wk-ink-soft);">
                            {{ $stepCopy }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Section 5: Clean Closing Portal Entry --}}
    <section id="access" class="relative z-10 border-t py-28 lg:py-40" style="border-color: var(--wk-hairline);">
        <div class="mx-auto flex max-w-[1440px] flex-col items-start justify-between gap-12 px-6 lg:flex-row lg:items-end lg:px-12">
            <div>
                <h2 class="wk-statement-title" style="color: var(--wk-ink);">
                    Ready to enter.
                </h2>
                <p class="mt-6 text-lg font-light" style="color: var(--wk-ink-soft);">
                    Restricted workspace for authorized staff.
                </p>
            </div>

            <a
                href="{{ url('/kamkaj/login') }}"
                class="inline-flex h-14 shrink-0 items-center justify-center rounded-full px-10 text-base font-medium text-white shadow-2xl transition hover:-translate-y-0.5 focus:outline-none focus-visible:ring-2"
                style="background: linear-gradient(135deg, var(--wk-accent), var(--wk-accent-lt)); box-shadow: 0 20px 50px -15px var(--wk-accent-glow);"
            >
                Launch Kamkaj
            </a>
        </div>
    </section>

    {{-- Minimal Clean Footer --}}
    <footer class="relative z-10 border-t py-10" style="border-color: var(--wk-hairline);">
        <div class="mx-auto flex max-w-[1440px] flex-col items-start justify-between gap-6 px-6 sm:flex-row sm:items-center lg:px-12">
            <x-animated-logo size="sm" />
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

            function syncThemeIcons() {
                const dark = html.classList.contains('dark');
                if (sun) sun.classList.toggle('hidden', !dark);
                if (moon) moon.classList.toggle('hidden', dark);
            }
            syncThemeIcons();

            themeBtn?.addEventListener('click', () => {
                const nextDark = !html.classList.contains('dark');
                html.classList.toggle('dark', nextDark);
                try {
                    localStorage.setItem('waldo_welcome_theme', nextDark ? 'dark' : 'light');
                    localStorage.setItem('theme', nextDark ? 'dark' : 'light');
                } catch (_) {}
                syncThemeIcons();
            });

            // Interactive 6-Pillar Spatial Architecture Explorer
            const pillars = @json($pillars);
            const buttons = Array.from(document.querySelectorAll('[data-pillar-btn]'));
            const graphics = Array.from(document.querySelectorAll('[data-pillar-graphic]'));
            const stageTag = document.getElementById('wk-stage-tag');
            const stageTitle = document.getElementById('wk-stage-title');
            const stageCaption = document.getElementById('wk-stage-caption');
            const cycleBtn = document.getElementById('wk-cycle-toggle');

            let activeIndex = 0;
            let autoRotate = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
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
        })();
    </script>
</body>

</html>
