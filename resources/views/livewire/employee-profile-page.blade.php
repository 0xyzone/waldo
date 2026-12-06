@php
    $isLocal = \App\Helpers\FaviconHelper::isLocal();
    $record = $employee;

    $joinCarbon = \App\Models\Employee::parseDateValue($record->join_date_formatted);
    $tenureText = $joinCarbon ? $joinCarbon->diff(\Carbon\Carbon::now())->format('%y yrs %m mos') : null;
    if ($joinCarbon && $joinCarbon->diffInYears(\Carbon\Carbon::now()) < 1) {
        $months = (int) $joinCarbon->diffInMonths(\Carbon\Carbon::now());
        $tenureText = $months > 0 ? $months . ' ' . \Illuminate\Support\Str::plural('mo', $months) : $joinCarbon->diffForHumans(null, true);
    }

    $dobCarbon = $record->dob_ad ? \Carbon\Carbon::parse($record->dob_ad) : null;
    $age = $dobCarbon?->age;
    $isOnboarded = strtolower($record->onboarded ?? '') === 'yes';
    $fullNameParts = collect([$record->first_name, $record->middle_name, $record->last_name])->filter()->implode(' ');

    $tipsDisplay = $record->tips_amount !== null
        ? ($record->tips_amount == (int) $record->tips_amount ? number_format((float) $record->tips_amount, 0) : number_format((float) $record->tips_amount, 2))
        : '—';
    $tipsAdjDisplay = $record->tips_adj !== null
        ? ($record->tips_adj == (int) $record->tips_adj ? number_format((float) $record->tips_adj, 0) : number_format((float) $record->tips_adj, 2))
        : '0';

    $currentContract = $record->currentContract ?? $record->contracts->first();
    $contractStage = \App\Models\EmployeeContract::stageStatusFor($currentContract);

    $statusTone = match ($record->employee_status) {
        'Active' => 'emerald',
        'Suspended', 'Resigning This Month', 'Resigning this month' => 'amber',
        'Resigned', 'Terminated' => 'rose',
        default => 'slate',
    };

    $missingFields = collect([
        'designation_id' => 'Designation',
        'name' => 'Name',
        'gender' => 'Gender',
        'join_date_formatted' => 'Join Date',
        'contact_number' => 'Contact Number',
        'email' => 'Email',
        'citizenship_number' => 'Citizenship No.',
        'citizenship_issue_date' => 'Issue Date',
        'citizenship_issue_place' => 'Issue Place',
        'dob_ad' => 'Date of Birth',
        'marital_status' => 'Marital Status',
        'tips_amount' => 'Tips Amount',
        'point_value' => 'Point Value',
    ])->filter(fn ($label, $field) => empty($record->$field))->values();

    $hasNameTagRecords = $record->nametagDistributions->isNotEmpty()
        || $record->nametagReturns->isNotEmpty()
        || $record->nametagFines->isNotEmpty();
    $hasAdjustments = $record->adjustments->isNotEmpty() || $record->tipsAdjustment->isNotEmpty();
    $hasSeparation = $record->leaver !== null || $record->terminatedEmployee !== null;
    $hasTransfers = $record->transfers->isNotEmpty() || $record->potentialTransfers->isNotEmpty();

    $dossierTabs = [
        [
            'key' => 'contract',
            'index' => '01',
            'title' => 'Contract',
            'caption' => ($contractStage['label'] ?? 'No Contract') . ' · ' . $record->contracts->count() . ' ' . \Illuminate\Support\Str::plural('record', $record->contracts->count()),
            'tag' => 'Contract',
        ],
    ];
    if ($record->promotions->isNotEmpty()) {
        $dossierTabs[] = [
            'key' => 'promotions',
            'index' => str_pad((string) (count($dossierTabs) + 1), 2, '0', STR_PAD_LEFT),
            'title' => 'Promotions',
            'caption' => $record->promotions->count() . ' role ' . \Illuminate\Support\Str::plural('change', $record->promotions->count()),
            'tag' => 'Role',
        ];
    }
    if ($hasTransfers) {
        $totalTransfers = $record->transfers->count() + $record->potentialTransfers->count();
        $dossierTabs[] = [
            'key' => 'transfers',
            'index' => str_pad((string) (count($dossierTabs) + 1), 2, '0', STR_PAD_LEFT),
            'title' => 'Transfers',
            'caption' => $totalTransfers . ' department ' . \Illuminate\Support\Str::plural('move', $totalTransfers),
            'tag' => 'Team',
        ];
    }
    if ($record->suspensions->isNotEmpty()) {
        $dossierTabs[] = [
            'key' => 'suspensions',
            'index' => str_pad((string) (count($dossierTabs) + 1), 2, '0', STR_PAD_LEFT),
            'title' => 'Suspensions',
            'caption' => $record->suspensions->count() . ' suspension ' . \Illuminate\Support\Str::plural('record', $record->suspensions->count()),
            'tag' => 'Status',
        ];
    }
    if ($hasNameTagRecords || $hasAdjustments) {
        $dossierTabs[] = [
            'key' => 'records',
            'index' => str_pad((string) (count($dossierTabs) + 1), 2, '0', STR_PAD_LEFT),
            'title' => 'Nametags & Adjustments',
            'caption' => 'Issued nametags, fines, and pay adjustments.',
            'tag' => 'Other',
        ];
    }
    if ($hasSeparation) {
        $dossierTabs[] = [
            'key' => 'separation',
            'index' => str_pad((string) (count($dossierTabs) + 1), 2, '0', STR_PAD_LEFT),
            'title' => 'Resignation / Exit',
            'caption' => 'Exit dates and letter status.',
            'tag' => 'Exit',
        ];
    }

    $canOnboard = $this->onboardAction->isVisible();
    $canSuspend = $this->suspendAction->isVisible();
    $canTerminate = $this->terminateAction->isVisible();
    $canMarkManager = $this->markManagerAction->isVisible();
    $canRemoveManager = $this->removeManagerAction->isVisible();
    $hasLifecycleActions = $canOnboard || $canSuspend || $canTerminate || $canMarkManager || $canRemoveManager;

    $nameTokens = preg_split('/\s+/', trim((string) $record->name)) ?: [$record->name];
    $nameLast = count($nameTokens) > 1 ? array_pop($nameTokens) : '';
    $nameLead = implode(' ', $nameTokens);
    $nameGradient = $isLocal
        ? 'linear-gradient(125deg, #60a5fa 0%, #38bdf8 48%, #93c5fd 100%)'
        : 'linear-gradient(125deg, #fb923c 0%, #f97316 48%, #fcd34d 100%)';
@endphp

<div
    class="wk-ep-root relative min-h-screen overflow-x-hidden antialiased selection:bg-orange-500 selection:text-white"
    x-data="{
        activeTab: 'contract',
        copiedKey: null,
        showPassword: false,
        copyValue(key, value) {
            if (!value) return;
            navigator.clipboard.writeText(String(value)).then(() => {
                this.copiedKey = key;
                setTimeout(() => { if (this.copiedKey === key) this.copiedKey = null; }, 1600);
            });
        }
    }"
>
    <style>
        .wk-ep-root {
            --wk-bg: #f6f7fa;
            --wk-surface: rgba(255, 255, 255, 0.88);
            --wk-surface-solid: #ffffff;
            --wk-surface-2: #eef1f6;
            --wk-ink: #090d16;
            --wk-ink-soft: #526077;
            --wk-hairline: rgba(9, 13, 22, 0.1);
            --wk-accent: {{ $isLocal ? '#2563eb' : '#ea580c' }};
            --wk-accent-lt: {{ $isLocal ? '#38bdf8' : '#fb923c' }};
            --wk-accent-glow: {{ $isLocal ? 'rgba(56, 189, 248, 0.24)' : 'rgba(249, 115, 22, 0.24)' }};
            background-color: var(--wk-bg);
            color: var(--wk-ink);
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            transition: background-color 0.35s ease, color 0.35s ease;
        }

        html.dark .wk-ep-root {
            --wk-bg: #06070a;
            --wk-surface: rgba(12, 15, 23, 0.8);
            --wk-surface-solid: #0c0f17;
            --wk-surface-2: #121724;
            --wk-ink: #f8fafc;
            --wk-ink-soft: #94a3b8;
            --wk-hairline: rgba(248, 250, 252, 0.09);
            --wk-accent: {{ $isLocal ? '#38bdf8' : '#f97316' }};
            --wk-accent-lt: {{ $isLocal ? '#7dd3fc' : '#fdba74' }};
            --wk-accent-glow: {{ $isLocal ? 'rgba(56, 189, 248, 0.30)' : 'rgba(249, 115, 22, 0.30)' }};
        }

        .font-thin-display { font-family: 'Outfit', system-ui, sans-serif; }
        .font-mono-tech { font-family: 'JetBrains Mono', ui-monospace, monospace; }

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
            font-size: clamp(2.85rem, 8.8vw, 8.2rem);
            line-height: 0.92;
            letter-spacing: -0.045em;
        }

        @media (min-width: 640px) {
            .wk-hero-title { font-weight: 100; }
        }

        .wk-section-title {
            font-family: 'Outfit', system-ui, sans-serif;
            font-weight: 200;
            font-size: clamp(2.15rem, 5.5vw, 4.8rem);
            line-height: 0.96;
            letter-spacing: -0.04em;
        }

        .wk-metric-title {
            font-family: 'Outfit', system-ui, sans-serif;
            font-weight: 100;
            font-size: clamp(2rem, 4vw, 3.35rem);
            line-height: 1;
            letter-spacing: -0.04em;
        }

        .wk-hero-scrim {
            background: radial-gradient(ellipse 95% 75% at 22% 52%, color-mix(in srgb, var(--wk-bg) 82%, transparent) 0%, transparent 72%);
        }

        @media (min-width: 1024px) {
            .wk-hero-scrim {
                background: radial-gradient(ellipse 68% 68% at 20% 52%, color-mix(in srgb, var(--wk-bg) 60%, transparent) 0%, transparent 72%);
            }
        }

        .wk-bento-card {
            background: color-mix(in srgb, var(--wk-surface-solid) 92%, var(--wk-surface-2));
            border: 1px solid var(--wk-hairline);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.06);
            transition: border-color 0.25s ease, box-shadow 0.25s ease, transform 0.25s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform, opacity;
        }

        .wk-bento-card:hover {
            border-color: color-mix(in srgb, var(--wk-accent) 48%, var(--wk-hairline));
            box-shadow: 0 24px 60px -22px var(--wk-accent-glow), inset 0 1px 0 rgba(255, 255, 255, 0.08);
            transform: translateY(-2px);
        }

        .wk-stage-panel {
            background: color-mix(in srgb, var(--wk-surface-solid) 94%, var(--wk-surface-2));
            border: 1px solid var(--wk-hairline);
            box-shadow: 0 28px 72px -22px rgba(0, 0, 0, 0.35), 0 0 64px -30px var(--wk-accent-glow), inset 0 1px 0 rgba(255, 255, 255, 0.06);
        }

        .wk-pillar-row {
            border-bottom: 1px solid var(--wk-hairline);
            transition: border-color 0.25s ease, background-color 0.2s ease;
        }

        .wk-pillar-row[data-active="true"] {
            border-color: var(--wk-accent);
        }

        .wk-menu-item {
            display: flex;
            width: 100%;
            align-items: center;
            gap: 0.65rem;
            border-radius: 0.75rem;
            padding: 0.55rem 0.75rem;
            font-size: 0.8125rem;
            font-weight: 400;
            color: var(--wk-ink);
            text-align: left;
            transition: background-color 0.16s ease, color 0.16s ease;
        }

        .wk-menu-item:hover {
            background-color: color-mix(in srgb, var(--wk-accent) 12%, transparent);
            color: var(--wk-accent);
        }

        .wk-menu-item--warn {
            color: #d97706;
        }
        html.dark .wk-menu-item--warn {
            color: #fbbf24;
        }
        .wk-menu-item--warn:hover {
            background-color: rgba(245, 158, 11, 0.12);
            color: #f59e0b;
        }

        .wk-menu-item--danger {
            color: #e11d48;
        }
        html.dark .wk-menu-item--danger {
            color: #fb7185;
        }
        .wk-menu-item--danger:hover {
            background-color: rgba(244, 63, 94, 0.12);
            color: #f43f5e;
        }
    </style>

    {{-- Fixed Spatial Architectural Backdrop + Live Scroll-Reactive 3D Waldo "W" Sculpture --}}
    <div id="waldo-3d-shell" class="pointer-events-none fixed inset-0 z-0 transition-opacity duration-300" aria-hidden="true" wire:ignore>
        <div class="wk-grid-bg absolute inset-0 opacity-65"></div>
        <canvas id="waldo-3d-canvas" data-env="{{ $isLocal ? 'local' : 'prod' }}" class="block h-full w-full"></canvas>
    </div>

    {{-- Homepage-Style Fixed Full-Width Hairline Navigation Bar --}}
    <header class="fixed inset-x-0 top-0 z-30 border-b backdrop-blur-xl transition-colors"
            style="border-color: var(--wk-hairline); background-color: color-mix(in srgb, var(--wk-bg) 82%, transparent);">
        <div class="mx-auto flex max-w-[1440px] items-center justify-between gap-3 px-4 py-3 sm:px-6 sm:py-4 lg:px-12">
            <div class="flex items-center gap-3 sm:gap-5">
                <a href="{{ \App\Filament\Resources\Employees\EmployeeResource::getUrl('index') }}"
                   class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-normal tracking-wide transition hover:opacity-80"
                   style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2); color: var(--wk-ink);">
                    <span aria-hidden="true">←</span>
                    <span>Employees</span>
                </a>
                <a href="#top" class="hidden items-center focus:outline-none sm:flex" aria-label="Waldo Kamkaj">
                    <x-animated-logo size="md" />
                </a>
            </div>

            <nav class="hidden items-center gap-8 lg:flex" aria-label="Employee profile sections">
                <a href="#top" class="text-sm font-light tracking-wide opacity-75 transition-opacity hover:opacity-100" style="color: var(--wk-ink);">Overview</a>
                <a href="#details" class="text-sm font-light tracking-wide opacity-75 transition-opacity hover:opacity-100" style="color: var(--wk-ink);">Details</a>
                <a href="#history" class="text-sm font-light tracking-wide opacity-75 transition-opacity hover:opacity-100" style="color: var(--wk-ink);">History</a>
            </nav>

            <div class="flex items-center gap-2 sm:gap-2.5">
                @if ($hasLifecycleActions)
                    <div class="relative" x-data="{ openMenu: false }">
                        <button
                            type="button"
                            @click="openMenu = !openMenu"
                            @click.outside="openMenu = false"
                            class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-medium tracking-wide transition hover:opacity-85"
                            style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2); color: var(--wk-ink);"
                        >
                            <span>Actions</span>
                            <span class="text-[10px]" aria-hidden="true">▾</span>
                        </button>

                        <div
                            x-show="openMenu"
                            x-transition.opacity.duration.150ms
                            x-cloak
                            class="absolute right-0 mt-2 flex w-52 flex-col gap-0.5 rounded-2xl border p-1.5 shadow-2xl backdrop-blur-xl"
                            style="border-color: var(--wk-hairline); background-color: color-mix(in srgb, var(--wk-surface-solid) 95%, transparent);"
                        >
                            @if ($canOnboard)
                                <button type="button" wire:click="mountAction('onboard')" @click="openMenu = false" class="wk-menu-item">
                                    <svg class="h-4 w-4 shrink-0 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Onboard Employee</span>
                                </button>
                            @endif

                            @if ($canMarkManager)
                                <button type="button" wire:click="mountAction('markManager')" @click="openMenu = false" class="wk-menu-item">
                                    <svg class="h-4 w-4 shrink-0 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                                    </svg>
                                    <span>Mark as Manager</span>
                                </button>
                            @endif

                            @if ($canRemoveManager)
                                <button type="button" wire:click="mountAction('removeManager')" @click="openMenu = false" class="wk-menu-item">
                                    <svg class="h-4 w-4 shrink-0 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                    </svg>
                                    <span>Remove Manager</span>
                                </button>
                            @endif

                            @if ($canSuspend)
                                <button type="button" wire:click="mountAction('suspend')" @click="openMenu = false" class="wk-menu-item wk-menu-item--warn">
                                    <svg class="h-4 w-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                                    </svg>
                                    <span>Suspend Employee</span>
                                </button>
                            @endif

                            @if ($canTerminate)
                                <button type="button" wire:click="mountAction('terminate')" @click="openMenu = false" class="wk-menu-item wk-menu-item--danger">
                                    <svg class="h-4 w-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M22 10.5h-6m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 0110.374 21c-2.331 0-4.512-.645-6.374-1.766z" />
                                    </svg>
                                    <span>Terminate Employee</span>
                                </button>
                            @endif
                        </div>
                    </div>
                @endif

                <button
                    id="ep-theme-toggle"
                    type="button"
                    aria-label="Toggle light or dark mode"
                    class="flex h-9 w-9 items-center justify-center rounded-full border transition hover:opacity-80"
                    style="border-color: var(--wk-hairline); color: var(--wk-ink);"
                >
                    <svg id="ep-sun" class="hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                    </svg>
                    <svg id="ep-moon" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                    </svg>
                </button>
            </div>
        </div>
        <div id="ep-scroll-line" class="h-[2px] w-full origin-left scale-x-0" style="background: linear-gradient(90deg, var(--wk-accent), var(--wk-accent-lt));"></div>
    </header>

    <main id="top" class="relative z-10 scroll-mt-24">
        {{-- HERO: 3D W + GIGANTIC THIN EMPLOYEE IDENTITY --}}
        <section class="relative pb-10 pt-28 sm:pb-14 sm:pt-32">
            <div class="wk-hero-scrim pointer-events-none absolute inset-0 z-0"></div>

            <div class="relative z-10 mx-auto w-full max-w-[1440px] px-4 sm:px-6 lg:px-12">
                <div class="max-w-4xl">
                    {{-- Live Status & Code Badges --}}
                    <div class="mb-6 flex flex-wrap items-center gap-2.5">
                        <button
                            type="button"
                            @click="copyValue('code', @js($record->employee_code))"
                            class="font-mono-tech inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-medium transition hover:scale-[1.02]"
                            style="border-color: var(--wk-hairline); background-color: var(--wk-surface); color: var(--wk-ink);"
                        >
                            <span class="h-2 w-2 rounded-full" style="background-color: var(--wk-accent); box-shadow: 0 0 12px var(--wk-accent);"></span>
                            <span>{{ $record->employee_code }}</span>
                            <span class="text-[10px] uppercase opacity-60" x-text="copiedKey === 'code' ? 'Copied ✓' : 'Copy'"></span>
                        </button>

                        <span @class([
                            'inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-medium backdrop-blur-md',
                            'border-emerald-500/30 bg-emerald-500/15 text-emerald-600 dark:text-emerald-300' => $statusTone === 'emerald',
                            'border-amber-500/30 bg-amber-500/15 text-amber-600 dark:text-amber-300' => $statusTone === 'amber',
                            'border-rose-500/30 bg-rose-500/15 text-rose-600 dark:text-rose-300' => $statusTone === 'rose',
                            'border-slate-500/30 bg-slate-500/15 text-slate-600 dark:text-slate-300' => $statusTone === 'slate',
                        ])>
                            {{ $record->employee_status ?: 'Unknown' }}
                        </span>

                        @if ($record->is_manager)
                            <span class="font-mono-tech inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-medium"
                                  style="border-color: color-mix(in srgb, var(--wk-accent) 45%, transparent); background: color-mix(in srgb, var(--wk-accent) 16%, transparent); color: var(--wk-accent);">
                                ★ Manager
                            </span>
                        @endif

                        <span @class([
                            'inline-flex items-center rounded-full border px-3.5 py-1.5 text-xs font-medium',
                            'border-emerald-500/25 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' => $isOnboarded,
                            'border-amber-500/25 bg-amber-500/10 text-amber-600 dark:text-amber-300' => ! $isOnboarded,
                        ])>
                            {{ $isOnboarded ? 'Onboarded' : 'Pending Onboard' }}
                        </span>
                    </div>

                    <p class="font-mono-tech mb-3 text-xs uppercase tracking-[0.22em]" style="color: var(--wk-ink-soft);">
                        {{ $record->department?->name ?? 'Unassigned Department' }}
                        @if ($record->designation?->name)
                            <span class="mx-2 opacity-40">/</span>{{ $record->designation->name }}
                        @endif
                        @if ($record->shift)
                            <span class="mx-2 opacity-40">/</span>{{ $record->shift }} Shift
                        @endif
                    </p>

                    <h1 class="wk-hero-title break-words" style="color: var(--wk-ink);">
                        <span>{{ $nameLead }}</span>@if ($nameLast !== '') <span style="background: {{ $nameGradient }}; -webkit-background-clip: text; background-clip: text; color: transparent;">{{ $nameLast }}</span>@endif
                    </h1>

                    @if ($fullNameParts && strcasecmp(trim($fullNameParts), trim((string) $record->name)) !== 0)
                        <p class="mt-4 text-sm font-light sm:text-base" style="color: var(--wk-ink-soft);">
                            Legal Name: <span class="font-normal" style="color: var(--wk-ink);">{{ $fullNameParts }}</span>
                        </p>
                    @endif

                    {{-- Homepage-Style Primary CTAs --}}
                    <div class="mt-8 flex flex-wrap items-center gap-3.5">
                        <button
                            type="button"
                            wire:click="mountAction('edit')"
                            class="inline-flex items-center gap-2 rounded-full px-7 py-3.5 text-sm font-medium text-white shadow-lg transition hover:scale-[1.02] active:scale-[0.98]"
                            style="background-color: var(--wk-accent); box-shadow: 0 18px 40px -12px var(--wk-accent-glow);"
                        >
                            <span>Edit Profile</span>
                        </button>

                        <button
                            type="button"
                            wire:click="mountAction('contractStatus')"
                            class="inline-flex items-center gap-2 rounded-full border px-6 py-3.5 text-sm font-light backdrop-blur-md transition hover:scale-[1.02]"
                            style="border-color: var(--wk-hairline); background-color: var(--wk-surface); color: var(--wk-ink);"
                        >
                            <span>Contract Status</span>
                        </button>

                        <a
                            href="#history"
                            class="inline-flex items-center gap-2 rounded-full border px-6 py-3.5 text-sm font-light transition hover:opacity-80"
                            style="border-color: var(--wk-hairline); color: var(--wk-ink-soft);"
                        >
                            <span>Work History</span>
                            <span aria-hidden="true">↓</span>
                        </a>
                    </div>

                    {{-- Interactive Quick-Copy Strip --}}
                    <div class="mt-10 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <button type="button" @click="copyValue('phone', @js($record->contact_number))" class="wk-bento-card flex items-center justify-between gap-3 rounded-2xl px-4 py-3.5 text-left">
                            <div class="min-w-0">
                                <div class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">Contact</div>
                                <div class="font-mono-tech mt-1 truncate text-xs font-medium">{{ $record->contact_number ?: 'Not provided' }}</div>
                            </div>
                            <span class="font-mono-tech shrink-0 text-[10px] uppercase" style="color: var(--wk-accent);" x-text="copiedKey === 'phone' ? 'Copied ✓' : 'Copy'"></span>
                        </button>

                        <button type="button" @click="copyValue('email', @js($record->email))" class="wk-bento-card flex items-center justify-between gap-3 rounded-2xl px-4 py-3.5 text-left">
                            <div class="min-w-0">
                                <div class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">Email</div>
                                <div class="mt-1 truncate text-xs font-medium">{{ $record->email ?: 'Not provided' }}</div>
                            </div>
                            <span class="font-mono-tech shrink-0 text-[10px] uppercase" style="color: var(--wk-accent);" x-text="copiedKey === 'email' ? 'Copied ✓' : 'Copy'"></span>
                        </button>

                        <button type="button" @click="copyValue('ssid', @js($record->ssid))" class="wk-bento-card flex items-center justify-between gap-3 rounded-2xl px-4 py-3.5 text-left">
                            <div class="min-w-0">
                                <div class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">SSID</div>
                                <div @class(['font-mono-tech mt-1 truncate text-xs font-medium', 'text-rose-500' => blank($record->ssid)])>{{ $record->ssid ?: 'Not assigned' }}</div>
                            </div>
                            @if (filled($record->ssid))
                                <span class="font-mono-tech shrink-0 text-[10px] uppercase" style="color: var(--wk-accent);" x-text="copiedKey === 'ssid' ? 'Copied ✓' : 'Copy'"></span>
                            @endif
                        </button>

                        <button type="button" @click="copyValue('cit', @js($record->citizenship_number))" class="wk-bento-card flex items-center justify-between gap-3 rounded-2xl px-4 py-3.5 text-left">
                            <div class="min-w-0">
                                <div class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">Citizenship</div>
                                <div class="font-mono-tech mt-1 truncate text-xs font-medium">{{ $record->citizenship_number ?: 'Not provided' }}</div>
                            </div>
                            @if (filled($record->citizenship_number))
                                <span class="font-mono-tech shrink-0 text-[10px] uppercase" style="color: var(--wk-accent);" x-text="copiedKey === 'cit' ? 'Copied ✓' : 'Copy'"></span>
                            @endif
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- DETAILS & CORE BENTO GRID --}}
        <section id="details" class="relative scroll-mt-24 py-10 sm:scroll-mt-28 sm:py-14">
            <div class="mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-12">
                <div class="mb-6" data-scroll-item>
                    @include('filament.resources.employees.components.employee-copy-kit', ['record' => $record])
                </div>

                <div class="mb-10 flex flex-wrap items-end justify-between gap-4" data-scroll-item>
                    <div>
                        <p class="font-mono-tech text-xs uppercase tracking-[0.2em]" style="color: var(--wk-accent);">01 / Overview</p>
                        <h2 class="wk-section-title mt-2">Key Details.</h2>
                    </div>
                    @if ($missingFields->isNotEmpty())
                        <span class="font-mono-tech rounded-full border border-amber-500/30 bg-amber-500/10 px-4 py-1.5 text-xs text-amber-600 dark:text-amber-300" title="Missing: {{ $missingFields->implode(', ') }}">
                            {{ $missingFields->count() }} {{ \Illuminate\Support\Str::plural('field', $missingFields->count()) }} incomplete
                        </span>
                    @else
                        <span class="font-mono-tech rounded-full border border-emerald-500/25 bg-emerald-500/10 px-4 py-1.5 text-xs text-emerald-600 dark:text-emerald-400">
                            100% Profile Complete
                        </span>
                    @endif
                </div>

                {{-- 4 Gigantic Thin Metric Cards --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="wk-bento-card rounded-[24px] p-6 sm:p-7" data-scroll-item>
                        <div class="font-mono-tech text-[11px] uppercase tracking-[0.18em]" style="color: var(--wk-ink-soft);">Tenure</div>
                        <div class="wk-metric-title mt-4">{{ $tenureText ?? '—' }}</div>
                        <div class="mt-3 text-xs font-light" style="color: var(--wk-ink-soft);">Joined {{ $record->join_date_formatted ?: 'Not recorded' }}</div>
                    </div>

                    <div class="wk-bento-card rounded-[24px] p-6 sm:p-7" data-scroll-item>
                        <div class="font-mono-tech text-[11px] uppercase tracking-[0.18em]" style="color: var(--wk-ink-soft);">Tips &amp; Points</div>
                        <div class="wk-metric-title mt-4">₹{{ $tipsDisplay }}</div>
                        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs" style="color: var(--wk-ink-soft);">
                            <span class="font-mono-tech">Pt {{ $record->point_value !== null ? rtrim(rtrim((string) $record->point_value, '0'), '.') : '1' }}</span>
                            <span>·</span>
                            <span @class(['font-medium', 'text-emerald-500' => $record->tips_status === 'Release', 'text-rose-500' => $record->tips_status !== 'Release'])>{{ $record->tips_status ?: 'Hold' }}</span>
                            <span>·</span>
                            <span>{{ $record->publish_tips ? 'Published' : 'Hidden' }}</span>
                        </div>
                    </div>

                    <div class="wk-bento-card rounded-[24px] p-6 sm:p-7" data-scroll-item>
                        <div class="font-mono-tech text-[11px] uppercase tracking-[0.18em]" style="color: var(--wk-ink-soft);">Contract</div>
                        <div class="wk-metric-title mt-4">{{ $contractStage['label'] ?? 'None' }}</div>
                        <div class="mt-3 text-xs font-light" style="color: var(--wk-ink-soft);">
                            {{ $currentContract?->end_date ? 'Ends ' . \Carbon\Carbon::parse($currentContract->end_date)->format('d M, Y') : ($currentContract?->contract_type ?? 'No active contract') }}
                        </div>
                    </div>

                    <div class="wk-bento-card rounded-[24px] p-6 sm:p-7" data-scroll-item>
                        <div class="font-mono-tech text-[11px] uppercase tracking-[0.18em]" style="color: var(--wk-ink-soft);">Roster &amp; Rank</div>
                        <div class="wk-metric-title mt-4">{{ $record->shift ?: 'Morning' }}</div>
                        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs" style="color: var(--wk-ink-soft);">
                            @if ($record->dp_rank || $record->rank)
                                <span class="font-mono-tech">Rank {{ $record->dp_rank ?? $record->rank }}</span>
                                <span>·</span>
                            @endif
                            <span>{{ ($record->manualAttendance || $record->manualAttendanceStaff) ? 'Manual Attendance' : 'Standard Attendance' }}</span>
                        </div>
                    </div>
                </div>

                {{-- Asymmetric Personal + Legal & HRMS Bento Cards --}}
                <div class="mt-5 grid grid-cols-1 gap-4 lg:grid-cols-12">
                    <div class="wk-bento-card rounded-[26px] p-6 sm:p-8 lg:col-span-6" data-scroll-item>
                        <div class="flex items-center justify-between border-b pb-4" style="border-color: var(--wk-hairline);">
                            <div>
                                <div class="font-mono-tech text-[11px] uppercase tracking-[0.16em]" style="color: var(--wk-accent);">Identity</div>
                                <h3 class="font-thin-display mt-1 text-2xl font-extralight tracking-tight">Personal Details</h3>
                            </div>
                            <span class="font-mono-tech text-xs" style="color: var(--wk-ink-soft);">{{ $record->gender ?: '—' }}</span>
                        </div>

                        <dl class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <dt class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">Full Name</dt>
                                <dd class="mt-1 text-sm font-medium">{{ $fullNameParts ?: $record->name }}</dd>
                            </div>
                            <div>
                                <dt class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">Marital Status</dt>
                                <dd class="mt-1 text-sm font-medium">{{ $record->marital_status ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">Date of Birth (AD)</dt>
                                <dd class="mt-1 text-sm font-medium">
                                    {{ $dobCarbon ? $dobCarbon->format('d F, Y') : '—' }}
                                    @if ($age)
                                        <span class="font-mono-tech ml-1 text-xs" style="color: var(--wk-ink-soft);">({{ $age }} yrs)</span>
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">Date of Birth (BS)</dt>
                                <dd class="font-mono-tech mt-1 text-sm font-medium">{{ $record->dob_bs ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">Department</dt>
                                <dd class="mt-1 text-sm font-medium">{{ $record->department?->name ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">Designation</dt>
                                <dd class="mt-1 text-sm font-medium">{{ $record->designation?->name ?: '—' }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="wk-bento-card rounded-[26px] p-6 sm:p-8 lg:col-span-6" data-scroll-item>
                        <div class="flex items-center justify-between border-b pb-4" style="border-color: var(--wk-hairline);">
                            <div>
                                <div class="font-mono-tech text-[11px] uppercase tracking-[0.16em]" style="color: var(--wk-accent);">ID &amp; Login</div>
                                <h3 class="font-thin-display mt-1 text-2xl font-extralight tracking-tight">Citizenship &amp; HRMS</h3>
                            </div>
                            <span class="font-mono-tech text-xs" style="color: var(--wk-ink-soft);">{{ $record->citizenship_issue_place ?: 'Nepal' }}</span>
                        </div>

                        <dl class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <dt class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">Citizenship Number</dt>
                                <dd class="font-mono-tech mt-1 text-sm font-medium">{{ $record->citizenship_number ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">Issue Date / Place</dt>
                                <dd class="mt-1 text-sm font-medium">
                                    {{ $record->citizenship_issue_date ?: '—' }}
                                    @if ($record->citizenship_issue_place)
                                        <span style="color: var(--wk-ink-soft);"> · {{ $record->citizenship_issue_place }}</span>
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">HRMS Username</dt>
                                <dd class="mt-1">
                                    <button type="button" @click="copyValue('hrms_u', @js(strtolower($record->employee_code)))" class="font-mono-tech inline-flex items-center gap-2 text-sm font-medium hover:underline">
                                        <span>{{ strtolower($record->employee_code) }}</span>
                                        <span class="text-[10px] uppercase" style="color: var(--wk-accent);" x-text="copiedKey === 'hrms_u' ? 'Copied ✓' : 'Copy'"></span>
                                    </button>
                                </dd>
                            </div>
                            <div>
                                <dt class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">HRMS Password</dt>
                                <dd class="mt-1 flex flex-wrap items-center gap-2">
                                    @if (filled($record->hrms_password))
                                        <span class="font-mono-tech text-sm font-medium" x-text="showPassword ? @js($record->hrms_password) : '••••••••••••'"></span>
                                        <button type="button" @click="showPassword = !showPassword" class="font-mono-tech rounded-full border px-2.5 py-0.5 text-[10px] uppercase" style="border-color: var(--wk-hairline);" x-text="showPassword ? 'Hide' : 'Reveal'"></button>
                                        <button type="button" @click="copyValue('hrms_p', @js($record->hrms_password))" class="font-mono-tech rounded-full border px-2.5 py-0.5 text-[10px] uppercase" style="border-color: var(--wk-accent); color: var(--wk-accent);" x-text="copiedKey === 'hrms_p' ? 'Copied ✓' : 'Copy'"></button>
                                    @else
                                        <span class="text-sm" style="color: var(--wk-ink-soft);">Not set</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-6 grid grid-cols-2 gap-3 rounded-2xl border p-4 sm:grid-cols-4" style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2);">
                            <div>
                                <div class="font-mono-tech text-[10px] uppercase" style="color: var(--wk-ink-soft);">Tips Adj.</div>
                                <div class="font-mono-tech mt-1 text-xs font-medium">₹{{ $tipsAdjDisplay }}</div>
                            </div>
                            <div>
                                <div class="font-mono-tech text-[10px] uppercase" style="color: var(--wk-ink-soft);">Tips Fixed</div>
                                <div class="mt-1 text-xs font-medium">{{ $record->tips_fixed ? 'Yes' : 'No' }}</div>
                            </div>
                            <div>
                                <div class="font-mono-tech text-[10px] uppercase" style="color: var(--wk-ink-soft);">Tips Blank</div>
                                <div class="mt-1 text-xs font-medium">{{ $record->tips_blank ? 'Yes' : 'No' }}</div>
                            </div>
                            <div>
                                <div class="font-mono-tech text-[10px] uppercase" style="color: var(--wk-ink-soft);">Publish Tips</div>
                                <div class="mt-1 text-xs font-medium">{{ $record->publish_tips ? 'Published' : 'Hidden' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- INTERACTIVE WORK HISTORY EXPLORER --}}
        <section id="history" class="relative scroll-mt-24 py-10 pb-20 sm:scroll-mt-28 sm:py-14 sm:pb-24">
            <div class="mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-12">
                <div class="mb-10" data-scroll-item>
                    <p class="font-mono-tech text-xs uppercase tracking-[0.2em]" style="color: var(--wk-accent);">02 / History</p>
                    <h2 class="wk-section-title mt-2">Work History.</h2>
                </div>

                <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start">
                    {{-- Left Selector List --}}
                    <div class="lg:col-span-5" data-scroll-item>
                        @foreach ($dossierTabs as $tab)
                            <button
                                type="button"
                                @click="activeTab = '{{ $tab['key'] }}'"
                                :data-active="activeTab === '{{ $tab['key'] }}' ? 'true' : 'false'"
                                class="wk-pillar-row group flex w-full items-start justify-between gap-4 py-5 text-left"
                            >
                                <div class="flex items-start gap-4">
                                    <span class="font-mono-tech mt-1 text-xs transition-colors"
                                          :style="activeTab === '{{ $tab['key'] }}' ? 'color: var(--wk-accent);' : 'color: var(--wk-ink-soft);'">
                                        {{ $tab['index'] }}
                                    </span>
                                    <div>
                                        <div class="font-thin-display text-2xl font-extralight tracking-tight transition-transform duration-200 group-hover:translate-x-1 sm:text-3xl">
                                            {{ $tab['title'] }}
                                        </div>
                                        <p class="mt-1 text-xs font-light" style="color: var(--wk-ink-soft);">{{ $tab['caption'] }}</p>
                                    </div>
                                </div>
                                <span class="font-mono-tech mt-1.5 rounded-full border px-2.5 py-0.5 text-[10px] uppercase"
                                      style="border-color: var(--wk-hairline); color: var(--wk-ink-soft);">
                                    {{ $tab['tag'] }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    {{-- Right Interactive Stage Panel --}}
                    <div class="wk-stage-panel relative overflow-hidden rounded-[28px] p-6 sm:p-8 lg:col-span-7" data-scroll-item>
                        <div class="pointer-events-none absolute -right-24 -top-24 h-64 w-64 rounded-full blur-3xl"
                             style="background: radial-gradient(circle, var(--wk-accent-glow), transparent 70%);"></div>

                        <div x-show="activeTab === 'contract'" x-transition.opacity.duration.200ms>
                            <div class="mb-5 flex items-center justify-between">
                                <span class="font-mono-tech text-xs uppercase tracking-[0.18em]" style="color: var(--wk-accent);">Contract &amp; Lifecycle</span>
                                <button type="button" wire:click="mountAction('contractStatus')" class="font-mono-tech rounded-full border px-3 py-1 text-[11px] transition hover:opacity-80" style="border-color: var(--wk-accent); color: var(--wk-accent);">
                                    Update Contract
                                </button>
                            </div>
                            @include('filament.components.employee-contract-timeline', ['record' => $record])
                        </div>

                        @if ($record->promotions->isNotEmpty())
                            <div x-show="activeTab === 'promotions'" x-transition.opacity.duration.200ms x-cloak class="space-y-3">
                                <div class="font-mono-tech mb-4 text-xs uppercase tracking-[0.18em]" style="color: var(--wk-accent);">Career Promotions</div>
                                @foreach ($record->promotions as $promotion)
                                    <div class="rounded-2xl border p-4" style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2);">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-sm font-medium">{{ $promotion->fromDesignation?->name ?? '—' }} → {{ $promotion->toDesignation?->name ?? '—' }}</span>
                                            <span class="font-mono-tech text-xs" style="color: var(--wk-ink-soft);">{{ $promotion->promotion_date ? \Carbon\Carbon::parse($promotion->promotion_date)->format('d M, Y') : '—' }}</span>
                                        </div>
                                        <div class="mt-1 text-xs" style="color: var(--wk-ink-soft);">{{ $promotion->fromDepartment?->name ?? '—' }} → {{ $promotion->toDepartment?->name ?? '—' }}</div>
                                        @if (filled($promotion->remarks))
                                            <p class="mt-2 text-xs" style="color: var(--wk-ink-soft);">{{ $promotion->remarks }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if ($hasTransfers)
                            <div x-show="activeTab === 'transfers'" x-transition.opacity.duration.200ms x-cloak class="space-y-3">
                                <div class="font-mono-tech mb-4 text-xs uppercase tracking-[0.18em]" style="color: var(--wk-accent);">Department Transfers</div>
                                @foreach ($record->transfers as $transfer)
                                    <div class="rounded-2xl border p-4" style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2);">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-sm font-medium">{{ $transfer->fromDepartment?->name ?? '—' }} → {{ $transfer->toDepartment?->name ?? '—' }}</span>
                                            <span class="font-mono-tech text-xs" style="color: var(--wk-ink-soft);">{{ $transfer->transfer_date ? \Carbon\Carbon::parse($transfer->transfer_date)->format('d M, Y') : '—' }}</span>
                                        </div>
                                        @if (filled($transfer->remarks))
                                            <p class="mt-2 text-xs" style="color: var(--wk-ink-soft);">{{ $transfer->remarks }}</p>
                                        @endif
                                    </div>
                                @endforeach
                                @foreach ($record->potentialTransfers as $pt)
                                    <div class="rounded-2xl border border-dashed p-4" style="border-color: var(--wk-hairline);">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-sm font-medium">Planned: {{ $pt->fromDepartment?->name ?? '—' }} → {{ $pt->toDepartment?->name ?? '—' }}</span>
                                            <span class="font-mono-tech text-[11px] uppercase" style="color: var(--wk-accent);">{{ $pt->status ?? 'Pending' }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if ($record->suspensions->isNotEmpty())
                            <div x-show="activeTab === 'suspensions'" x-transition.opacity.duration.200ms x-cloak class="space-y-3">
                                <div class="font-mono-tech mb-4 text-xs uppercase tracking-[0.18em] text-amber-500">Suspension History</div>
                                @foreach ($record->suspensions as $suspension)
                                    <div class="rounded-2xl border p-4" style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2);">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="font-mono-tech font-medium">{{ $suspension->start_date }} → {{ $suspension->end_date }}</span>
                                            <span class="font-mono-tech uppercase text-amber-500">{{ $suspension->status ?? 'recorded' }}</span>
                                        </div>
                                        @if (filled($suspension->reason))
                                            <p class="mt-2 text-xs" style="color: var(--wk-ink-soft);">{{ $suspension->reason }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if ($hasNameTagRecords || $hasAdjustments)
                            <div x-show="activeTab === 'records'" x-transition.opacity.duration.200ms x-cloak class="space-y-2.5 text-xs">
                                <div class="font-mono-tech mb-4 text-xs uppercase tracking-[0.18em]" style="color: var(--wk-accent);">Nametags &amp; Adjustments</div>
                                @foreach ($record->nametagDistributions as $dist)
                                    <div class="flex items-center justify-between rounded-xl border px-4 py-3" style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2);">
                                        <span>Nametag Issued ({{ $dist->status ?? 'Distributed' }})</span>
                                        <span class="font-mono-tech" style="color: var(--wk-ink-soft);">{{ $dist->date }}</span>
                                    </div>
                                @endforeach
                                @foreach ($record->nametagFines as $fine)
                                    <div class="flex items-center justify-between rounded-xl border px-4 py-3" style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2);">
                                        <span class="text-rose-500">Nametag Fine: ₹{{ number_format((float) $fine->amount, 2) }} — {{ $fine->reason ?: 'Fine' }}</span>
                                        <span class="font-mono-tech" style="color: var(--wk-ink-soft);">{{ $fine->for_month }}/{{ $fine->for_year }}</span>
                                    </div>
                                @endforeach
                                @foreach ($record->adjustments as $adj)
                                    <div class="flex items-center justify-between rounded-xl border px-4 py-3" style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2);">
                                        <span>{{ $adj->type ?? 'Adjustment' }} @if ($adj->for_month) ({{ $adj->for_month }}) @endif</span>
                                        <span class="font-mono-tech" style="color: var(--wk-ink-soft);">{{ $adj->status ?? '—' }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if ($hasSeparation)
                            <div x-show="activeTab === 'separation'" x-transition.opacity.duration.200ms x-cloak class="space-y-3 text-xs">
                                <div class="font-mono-tech mb-4 text-xs uppercase tracking-[0.18em] text-rose-500">Separation / Termination</div>
                                @if ($record->terminatedEmployee)
                                    <div class="rounded-2xl border p-4" style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2);">
                                        <div class="grid grid-cols-2 gap-3">
                                            <div>
                                                <div style="color: var(--wk-ink-soft);">Last Working Date</div>
                                                <div class="font-mono-tech mt-0.5 font-medium">{{ $record->terminatedEmployee->last_working_date?->format('d M, Y') ?? '—' }}</div>
                                            </div>
                                            <div>
                                                <div style="color: var(--wk-ink-soft);">Termination Date</div>
                                                <div class="font-mono-tech mt-0.5 font-medium">{{ $record->terminatedEmployee->termination_date?->format('d M, Y') ?? '—' }}</div>
                                            </div>
                                        </div>
                                        @if (filled($record->terminatedEmployee->reason))
                                            <p class="mt-3" style="color: var(--wk-ink-soft);">{{ $record->terminatedEmployee->reason }}</p>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </main>

    <x-filament-actions::modals />

    <script>
        (function () {
            const html = document.documentElement;
            const btn = document.getElementById('ep-theme-toggle');
            const sun = document.getElementById('ep-sun');
            const moon = document.getElementById('ep-moon');
            const scrollLine = document.getElementById('ep-scroll-line');
            const channel = typeof BroadcastChannel !== 'undefined' ? new BroadcastChannel('waldo-theme') : null;

            function syncIcons() {
                const dark = html.classList.contains('dark');
                if (sun) sun.classList.toggle('hidden', !dark);
                if (moon) moon.classList.toggle('hidden', dark);
            }
            syncIcons();

            btn?.addEventListener('click', () => {
                const nextDark = !html.classList.contains('dark');
                const nextTheme = nextDark ? 'dark' : 'light';
                html.classList.toggle('dark', nextDark);
                try { localStorage.setItem('theme', nextTheme); } catch (_) {}
                window.dispatchEvent(new CustomEvent('theme-changed', { detail: nextTheme }));
                if (channel) {
                    try { channel.postMessage({ theme: nextTheme }); } catch (_) {}
                }
                syncIcons();
            });

            window.addEventListener('storage', (e) => {
                if (e.key === 'theme') setTimeout(syncIcons, 10);
            });
            if (channel) {
                channel.addEventListener('message', () => setTimeout(syncIcons, 10));
            }

            // Homepage-matched smooth scroll progress, 3D W dimming & card reveal motion
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const shell3d = document.getElementById('waldo-3d-shell');
            const scrollItems = Array.from(document.querySelectorAll('[data-scroll-item]')).map((el) => ({ el, current: 0 }));

            function tickMotion() {
                const docH = Math.max(document.documentElement.scrollHeight - window.innerHeight, 1);
                const progress = Math.min(Math.max(window.scrollY / docH, 0), 1);
                if (scrollLine) {
                    scrollLine.style.transform = `scaleX(${progress})`;
                }

                if (shell3d) {
                    const heroFade = Math.min(Math.max(window.scrollY / 380, 0), 1);
                    shell3d.style.opacity = (1 - heroFade * 0.82).toFixed(3);
                }

                if (!reduced) {
                    const vh = window.innerHeight;
                    const enterStart = vh * 1.02;
                    const enterEnd = vh * 0.78;
                    scrollItems.forEach((item) => {
                        const rect = item.el.getBoundingClientRect();
                        const target = Math.min(Math.max((enterStart - rect.top) / (enterStart - enterEnd), 0), 1);
                        item.current += (target - item.current) * 0.34;
                        if (Math.abs(target - item.current) < 0.002) item.current = target;
                        item.el.style.opacity = item.current.toFixed(3);
                        item.el.style.transform = `translate3d(0, ${((1 - item.current) * 26).toFixed(2)}px, 0)`;
                    });
                }
                requestAnimationFrame(tickMotion);
            }

            requestAnimationFrame(tickMotion);
        })();
    </script>
</div>
