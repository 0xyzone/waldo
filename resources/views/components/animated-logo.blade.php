@props([
    'size' => 'md',
    'showText' => true,
    'iconOnly' => false,
    'subtitle' => null,
    'theme' => 'auto',
    'showVersion' => false,
    'authVersion' => false,
])

@php
    $isLocal = \App\Helpers\FaviconHelper::isLocal();
    $shouldShowText = (bool) $showText && ! (bool) $iconOnly;
    $hasVersionPill = (bool) $showVersion || (bool) $authVersion;
    $currentVersion = $hasVersionPill ? \App\Services\ChangelogService::getCurrentVersion() : null;
    $uid = \Illuminate\Support\Str::random(8);

    $metrics = match ($size) {
        'xs' => ['markW' => '28px', 'markH' => '19px', 'gap' => '0.45rem', 'font' => '0.92rem', 'subFont' => '0.58rem'],
        'sm' => ['markW' => '34px', 'markH' => '23px', 'gap' => '0.55rem', 'font' => '1rem', 'subFont' => '0.6rem'],
        'lg' => ['markW' => '48px', 'markH' => '32px', 'gap' => '0.7rem', 'font' => '1.3rem', 'subFont' => '0.68rem'],
        'xl' => ['markW' => '58px', 'markH' => '39px', 'gap' => '0.85rem', 'font' => '1.52rem', 'subFont' => '0.72rem'],
        default => ['markW' => '40px', 'markH' => '27px', 'gap' => '0.625rem', 'font' => '1.125rem', 'subFont' => '0.62rem'],
    };

    $themeClass = match ($theme) {
        'dark' => 'waldo-brand--dark',
        'light' => 'waldo-brand--light',
        default => 'waldo-brand--auto',
    };
    $envClass = $isLocal ? 'waldo-brand--local' : 'waldo-brand--prod';
@endphp

@once
    <style>
        .waldo-brand {
            display: inline-flex;
            align-items: center;
            align-self: center;
            gap: var(--wb-gap, 0.625rem);
            line-height: 1;
            text-decoration: none;
            user-select: none;
            vertical-align: middle;
        }

        .fi-logo {
            align-items: center;
        }

        .waldo-brand__mark {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: var(--wb-mark-w, 40px);
            height: var(--wb-mark-h, 27px);
            flex-shrink: 0;
            transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1), filter 0.28s ease;
        }

        .waldo-brand--prod .waldo-brand__mark {
            filter: drop-shadow(0 2px 6px rgba(247, 154, 59, 0.26));
        }

        .waldo-brand--local .waldo-brand__mark {
            filter: drop-shadow(0 2px 6px rgba(56, 189, 248, 0.28));
        }

        .waldo-brand:hover .waldo-brand__mark,
        .group:hover .waldo-brand__mark {
            transform: scale(1.07) translateY(-0.5px);
        }

        .waldo-brand--prod:hover .waldo-brand__mark,
        .group:hover .waldo-brand--prod .waldo-brand__mark {
            filter: drop-shadow(0 4px 12px rgba(247, 120, 40, 0.48));
        }

        .waldo-brand--local:hover .waldo-brand__mark,
        .group:hover .waldo-brand--local .waldo-brand__mark {
            filter: drop-shadow(0 4px 12px rgba(38, 165, 250, 0.5));
        }

        .waldo-brand__svg {
            width: 100%;
            height: 100%;
            overflow: visible;
            display: block;
        }

        .waldo-w-ghost {
            fill: none;
            stroke-width: 160;
            stroke-linecap: round;
            stroke-linejoin: round;
            opacity: 0.16;
        }

        .waldo-w-stroke {
            fill: none;
            stroke-width: 160;
            stroke-linecap: round;
            stroke-linejoin: round;
            stroke-dasharray: 1;
            stroke-dashoffset: 1;
            opacity: 0;
            animation-name: waldo-w-trace;
            animation-duration: 6.8s;
            animation-timing-function: cubic-bezier(0.45, 0, 0.55, 1);
            animation-iteration-count: infinite;
        }

        .waldo-w-s1 { animation-delay: 0s; }
        .waldo-w-s2 { animation-delay: 0.13s; }
        .waldo-w-s3 { animation-delay: 0.26s; }
        .waldo-w-s4 { animation-delay: 0.39s; }

        .waldo-w-fold {
            animation-name: waldo-w-pulse;
            animation-duration: 3.4s;
            animation-timing-function: ease-in-out;
            animation-iteration-count: infinite;
        }

        .waldo-w-f1 { animation-delay: 0.85s; }
        .waldo-w-f2 { animation-delay: 1.12s; }
        .waldo-w-f3 { animation-delay: 1.39s; }
        .waldo-w-f4 { animation-delay: 1.66s; }

        @keyframes waldo-w-trace {
            0% {
                stroke-dashoffset: 1;
                opacity: 0;
            }
            0.5% {
                stroke-dashoffset: 0.98;
                opacity: 1;
            }
            7.5% {
                stroke-dashoffset: 0;
                opacity: 1;
            }
            84% {
                stroke-dashoffset: 0;
                opacity: 1;
            }
            91.5% {
                stroke-dashoffset: -1;
                opacity: 1;
            }
            92.5%, 100% {
                stroke-dashoffset: -1;
                opacity: 0;
            }
        }

        @keyframes waldo-w-pulse {
            0%, 100% {
                opacity: 0.88;
                filter: brightness(1) saturate(1);
            }
            45% {
                opacity: 1;
                filter: brightness(1.13) saturate(1.1);
            }
        }

        .waldo-brand__text {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .waldo-brand__wordmark {
            display: inline-flex;
            align-items: baseline;
            gap: 0.32em;
            font-size: var(--wb-font, 1.125rem);
            font-weight: 800;
            letter-spacing: -0.025em;
            line-height: 1.1;
            white-space: nowrap;
        }

        .waldo-brand--auto .waldo-brand__waldo,
        .waldo-brand--light .waldo-brand__waldo {
            color: #0f172a;
        }

        .dark .waldo-brand--auto .waldo-brand__waldo,
        .waldo-brand--dark .waldo-brand__waldo {
            color: #f8fafc;
        }

        .waldo-brand--prod .waldo-brand__kamkaj {
            background: linear-gradient(135deg, #e11d48 0%, #ea580c 52%, #f59e0b 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .dark .waldo-brand--auto.waldo-brand--prod .waldo-brand__kamkaj,
        .waldo-brand--dark.waldo-brand--prod .waldo-brand__kamkaj {
            background: linear-gradient(135deg, #fb7185 0%, #fb923c 50%, #facc15 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .waldo-brand--local .waldo-brand__kamkaj {
            background: linear-gradient(135deg, #06b6d4 0%, #2563eb 58%, #4f46e5 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .dark .waldo-brand--auto.waldo-brand--local .waldo-brand__kamkaj,
        .waldo-brand--dark.waldo-brand--local .waldo-brand__kamkaj {
            background: linear-gradient(135deg, #22d3ee 0%, #38bdf8 52%, #60a5fa 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .waldo-brand__sub {
            margin-top: 0.14rem;
            font-size: var(--wb-sub-font, 0.62rem);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            line-height: 1.1;
            white-space: nowrap;
        }

        .waldo-brand--auto .waldo-brand__sub,
        .waldo-brand--light .waldo-brand__sub {
            color: #64748b;
        }

        .dark .waldo-brand--auto .waldo-brand__sub,
        .waldo-brand--dark .waldo-brand__sub {
            color: #94a3b8;
        }

        @media (prefers-reduced-motion: reduce) {
            .waldo-w-stroke {
                stroke-dashoffset: 0 !important;
                opacity: 1 !important;
                animation: none !important;
            }
            .waldo-w-fold {
                opacity: 0.94 !important;
                animation: none !important;
            }
        }

        @media print {
            .waldo-w-stroke {
                stroke-dashoffset: 0 !important;
                opacity: 1 !important;
                animation: none !important;
            }
            .waldo-w-fold {
                opacity: 0.96 !important;
                animation: none !important;
            }
        }

        .waldo-brand__version {
            display: inline-flex;
            align-items: center;
            gap: 0.34rem;
            margin-left: 0.42rem;
            padding: 0.22rem 0.56rem;
            border-radius: 9999px;
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            line-height: 1;
            white-space: nowrap;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .waldo-brand__version--auth-only {
            display: none;
        }

        .fi-simple-header .waldo-brand__version--auth-only {
            display: inline-flex;
        }

        .waldo-brand--prod .waldo-brand__version {
            background: rgba(249, 115, 22, 0.12);
            color: #c2410c;
            border: 1px solid rgba(249, 115, 22, 0.28);
            box-shadow: 0 2px 10px rgba(249, 115, 22, 0.14);
        }

        .dark .waldo-brand--auto.waldo-brand--prod .waldo-brand__version,
        .waldo-brand--dark.waldo-brand--prod .waldo-brand__version {
            background: rgba(249, 115, 22, 0.16);
            color: #fdba74;
            border-color: rgba(249, 115, 22, 0.34);
            box-shadow: 0 2px 14px rgba(249, 115, 22, 0.22);
        }

        .waldo-brand--local .waldo-brand__version {
            background: rgba(56, 189, 248, 0.12);
            color: #0369a1;
            border: 1px solid rgba(56, 189, 248, 0.3);
            box-shadow: 0 2px 10px rgba(56, 189, 248, 0.15);
        }

        .dark .waldo-brand--auto.waldo-brand--local .waldo-brand__version,
        .waldo-brand--dark.waldo-brand--local .waldo-brand__version {
            background: rgba(56, 189, 248, 0.16);
            color: #7dd3fc;
            border-color: rgba(56, 189, 248, 0.34);
            box-shadow: 0 2px 14px rgba(56, 189, 248, 0.22);
        }

        .waldo-brand__vdot {
            width: 0.36rem;
            height: 0.36rem;
            border-radius: 9999px;
            flex-shrink: 0;
            animation: waldo-vdot-pulse 2.4s ease-in-out infinite;
        }

        .waldo-brand--prod .waldo-brand__vdot {
            background: #f97316;
            box-shadow: 0 0 6px rgba(249, 115, 22, 0.8);
        }

        .waldo-brand--local .waldo-brand__vdot {
            background: #38bdf8;
            box-shadow: 0 0 6px rgba(56, 189, 248, 0.8);
        }

        @keyframes waldo-vdot-pulse {
            0%, 100% { opacity: 0.7; transform: scale(0.95); }
            50% { opacity: 1; transform: scale(1.18); }
        }
    </style>
@endonce

<span
    {{ $attributes->class(['waldo-brand', $themeClass, $envClass]) }}
    style="--wb-mark-w: {{ $metrics['markW'] }}; --wb-mark-h: {{ $metrics['markH'] }}; --wb-gap: {{ $metrics['gap'] }}; --wb-font: {{ $metrics['font'] }}; --wb-sub-font: {{ $metrics['subFont'] }};"
>
    <span class="waldo-brand__mark" aria-hidden="true">
        <svg
            class="waldo-brand__svg"
            viewBox="0 0 960 640"
            xmlns="http://www.w3.org/2000/svg"
            focusable="false"
        >
            <defs>
                @if ($isLocal)
                    <linearGradient id="waldo-w-grad-a-{{ $uid }}" x1="0" y1="60" x2="0" y2="590" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#3bd8ed" />
                        <stop offset="48%" stop-color="#3a98f7" />
                        <stop offset="100%" stop-color="#0933fd" />
                    </linearGradient>
                    <linearGradient id="waldo-w-grad-b-{{ $uid }}" x1="0" y1="60" x2="0" y2="590" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#29e4e8" />
                        <stop offset="45%" stop-color="#2589f5" />
                        <stop offset="100%" stop-color="#1751fb" />
                    </linearGradient>
                @else
                    <linearGradient id="waldo-w-grad-a-{{ $uid }}" x1="0" y1="60" x2="0" y2="590" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#ed4f3b" />
                        <stop offset="50%" stop-color="#f79a3b" />
                        <stop offset="100%" stop-color="#fdd40a" />
                    </linearGradient>
                    <linearGradient id="waldo-w-grad-b-{{ $uid }}" x1="0" y1="60" x2="0" y2="590" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#e82d2a" />
                        <stop offset="46%" stop-color="#f26b2a" />
                        <stop offset="100%" stop-color="#f7a41a" />
                    </linearGradient>
                @endif
            </defs>

            {{-- Subtle ghost track so the emblem stays anchored between periodic redraw sweeps --}}
            <g aria-hidden="true">
                <path class="waldo-w-ghost" d="M 110 114 Q 235 290 295 523" stroke="url(#waldo-w-grad-a-{{ $uid }})" />
                <path class="waldo-w-ghost" d="M 295 523 Q 355 290 480 114" stroke="url(#waldo-w-grad-b-{{ $uid }})" />
                <path class="waldo-w-ghost" d="M 480 114 Q 605 290 665 523" stroke="url(#waldo-w-grad-a-{{ $uid }})" />
                <path class="waldo-w-ghost" d="M 665 523 Q 725 290 850 114" stroke="url(#waldo-w-grad-b-{{ $uid }})" />
            </g>

            {{-- Exact 4-ribbon folded W traced from public/img/logo.png & logo-http.png --}}
            <g class="waldo-w-fold waldo-w-f1">
                <path
                    class="waldo-w-stroke waldo-w-s1"
                    d="M 110 114 Q 235 290 295 523"
                    pathLength="1"
                    stroke="url(#waldo-w-grad-a-{{ $uid }})"
                />
            </g>
            <g class="waldo-w-fold waldo-w-f2">
                <path
                    class="waldo-w-stroke waldo-w-s2"
                    d="M 295 523 Q 355 290 480 114"
                    pathLength="1"
                    stroke="url(#waldo-w-grad-b-{{ $uid }})"
                />
            </g>
            <g class="waldo-w-fold waldo-w-f3">
                <path
                    class="waldo-w-stroke waldo-w-s3"
                    d="M 480 114 Q 605 290 665 523"
                    pathLength="1"
                    stroke="url(#waldo-w-grad-a-{{ $uid }})"
                />
            </g>
            <g class="waldo-w-fold waldo-w-f4">
                <path
                    class="waldo-w-stroke waldo-w-s4"
                    d="M 665 523 Q 725 290 850 114"
                    pathLength="1"
                    stroke="url(#waldo-w-grad-b-{{ $uid }})"
                />
            </g>
        </svg>
    </span>

    @if ($shouldShowText)
        <span class="waldo-brand__text">
            <span class="waldo-brand__wordmark">
                <span class="waldo-brand__waldo">Waldo</span>
                <span class="waldo-brand__kamkaj">Kamkaj</span>
            </span>
            @if (filled($subtitle))
                <span class="waldo-brand__sub">{{ $subtitle }}</span>
            @endif
        </span>
    @endif

    @if ($hasVersionPill && filled($currentVersion))
        <span @class([
            'waldo-brand__version',
            'waldo-brand__version--auth-only' => (bool) $authVersion && ! (bool) $showVersion,
        ])>
            <span class="waldo-brand__vdot" aria-hidden="true"></span>
            <span>v{{ $currentVersion }}</span>
        </span>
    @endif
</span>
