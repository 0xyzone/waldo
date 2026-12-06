<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'System Notice') — {{ config('app.name') }}</title>
    <x-favicon />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100;200;300;400;500;600&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --accent: @yield('accent', '#f97316');
            --accent2: @yield('accent2', '#38bdf8');
            --glow: @yield('glow', 'rgba(249, 115, 22, 0.18)');
            --bg-canvas: #06070a;
            --surface: rgba(13, 16, 24, 0.78);
            --hairline: rgba(255, 255, 255, 0.09);
            --ink-strong: #f8fafc;
            --ink-muted: #94a3b8;
        }

        html, body {
            min-height: 100%;
            font-family: 'Outfit', system-ui, sans-serif;
            background-color: var(--bg-canvas);
            color: var(--ink-strong);
            overflow-x: hidden;
        }

        .spatial-backdrop {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
        }

        .spatial-backdrop::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(to right, rgba(255, 255, 255, 0.036) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.036) 1px, transparent 1px);
            background-size: 56px 56px;
            mask-image: radial-gradient(ellipse 75% 65% at 50% 42%, #000 35%, transparent 100%);
            -webkit-mask-image: radial-gradient(ellipse 75% 65% at 50% 42%, #000 35%, transparent 100%);
        }

        .spatial-backdrop::after {
            content: '';
            position: absolute;
            inset: -12% -10% auto -10%;
            height: 62vh;
            background:
                radial-gradient(ellipse 46% 52% at 50% 22%, var(--glow), transparent 72%),
                radial-gradient(ellipse 36% 42% at 78% 18%, rgba(255, 255, 255, 0.035), transparent 76%);
            filter: blur(28px);
        }

        .page {
            position: relative;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100dvh;
            padding: 1.5rem;
        }

        .glass {
            background: var(--surface);
            backdrop-filter: blur(26px) saturate(140%);
            -webkit-backdrop-filter: blur(26px) saturate(140%);
            border: 1px solid var(--hairline);
            border-radius: 1.5rem;
            padding: 2.75rem 2.25rem;
            max-width: 540px;
            width: 100%;
            text-align: center;
            box-shadow:
                0 32px 84px -22px rgba(0, 0, 0, 0.8),
                inset 0 1px 0 rgba(255, 255, 255, 0.07);
            animation: sheet-enter 0.55s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        @keyframes sheet-enter {
            from { opacity: 0; transform: translateY(18px) scale(0.985); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        @media (prefers-reduced-motion: reduce) {
            .glass, .prog-bar, .status-badge-dot {
                animation: none !important;
            }
        }

        .brand-row {
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: center;
        }

        .brand-row a {
            text-decoration: none;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.32rem 0.85rem;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: var(--ink-muted);
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.7rem;
            font-weight: 500;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 1.15rem;
        }

        .status-badge-dot {
            width: 6px;
            height: 6px;
            border-radius: 9999px;
            background: var(--accent);
            box-shadow: 0 0 10px var(--accent);
            animation: dot-breathe 2.4s ease-in-out infinite;
        }

        @keyframes dot-breathe {
            0%, 100% { opacity: 0.75; transform: scale(0.95); }
            50% { opacity: 1; transform: scale(1.18); }
        }

        .code {
            font-family: 'Outfit', system-ui, sans-serif;
            font-size: clamp(4.75rem, 13vw, 7.6rem);
            font-weight: 100;
            line-height: 0.92;
            letter-spacing: -0.06em;
            margin-bottom: 0.85rem;
            background: linear-gradient(135deg, #ffffff 10%, var(--accent) 55%, var(--accent2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-variant-numeric: tabular-nums;
        }

        h1 {
            font-size: clamp(1.5rem, 3.6vw, 2.15rem);
            font-weight: 200;
            letter-spacing: -0.028em;
            line-height: 1.12;
            color: var(--ink-strong);
            margin-bottom: 0.6rem;
        }

        .sub {
            font-size: 0.94rem;
            font-weight: 300;
            color: var(--ink-muted);
            line-height: 1.55;
            max-width: 38ch;
            margin: 0 auto 1.75rem;
        }

        .btns {
            display: flex;
            gap: 0.7rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.72rem 1.45rem;
            border-radius: 0.8rem;
            font-family: 'Outfit', sans-serif;
            font-size: 0.88rem;
            font-weight: 500;
            letter-spacing: -0.01em;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: transform 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease, border-color 0.18s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn:active {
            transform: scale(0.97);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            color: #06070a;
            font-weight: 600;
            box-shadow: 0 8px 24px -6px var(--glow);
        }

        .btn-ghost {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--ink-strong);
        }

        .btn-ghost:hover {
            background: rgba(255, 255, 255, 0.09);
            border-color: rgba(255, 255, 255, 0.18);
        }

        .prog-wrap {
            width: 100%;
            height: 2px;
            background: rgba(255, 255, 255, 0.06);
            border-radius: 99px;
            overflow: hidden;
            margin-top: 1.75rem;
        }

        .prog-bar {
            height: 100%;
            width: 0;
            background: linear-gradient(90deg, var(--accent), var(--accent2));
            border-radius: 99px;
            animation: fill-bar 1.8s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }

        @keyframes fill-bar {
            to { width: 100%; }
        }

        @yield('xstyle')
    </style>
</head>
<body>
    <div class="spatial-backdrop" aria-hidden="true"></div>

    <div class="page">
        <main class="glass">
            <div class="brand-row">
                <a href="{{ url('/') }}" aria-label="Waldo Kamkaj Home">
                    <x-animated-logo size="md" theme="dark" />
                </a>
            </div>

            <div class="status-badge">
                <span class="status-badge-dot" aria-hidden="true"></span>
                <span>@yield('status-label', 'System Notice')</span>
            </div>

            <div class="code">@yield('code', '500')</div>
            <h1>@yield('headline', 'Unexpected Response')</h1>
            <p class="sub">@yield('sub', 'Request could not be completed.')</p>

            <div class="btns">
                @yield('buttons')
            </div>

            @yield('extra')

            <div class="prog-wrap" aria-hidden="true">
                <div class="prog-bar"></div>
            </div>
        </main>
    </div>

    @hasSection('xscript')
        <script>
            @yield('xscript')
        </script>
    @endif
</body>
</html>
