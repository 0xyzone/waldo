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

    $cleanField = static function (mixed $value): ?string {
        $trimmed = trim((string) ($value ?? ''));

        return ($trimmed === '' || $trimmed === '-' || $trimmed === '—' || strcasecmp($trimmed, 'n/a') === 0) ? null : $trimmed;
    };

    $citNumber = $cleanField($record->citizenship_number);
    $citIssueDate = $cleanField($record->citizenship_issue_date);
    $citIssuePlace = $cleanField($record->citizenship_issue_place);
    $ssidVal = $cleanField($record->ssid);
    $phoneVal = $cleanField($record->contact_number);
    $emailVal = $cleanField($record->email);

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
    ])->filter(fn ($label, $field) => $cleanField($record->$field) === null)->values();

    $workHistory = \App\Services\EmployeeWorkHistoryService::build($record);
    $workHistorySummary = \App\Services\EmployeeWorkHistoryService::summarize($record, $workHistory);
    $historyCategories = collect([
        ['key' => 'all', 'label' => 'All', 'count' => count($workHistory)],
        ['key' => 'contract', 'label' => 'Contracts', 'count' => collect($workHistory)->where('category', 'contract')->count()],
        ['key' => 'job', 'label' => 'Job Changes', 'count' => collect($workHistory)->where('category', 'job')->count()],
        ['key' => 'suspension', 'label' => 'Suspensions', 'count' => collect($workHistory)->where('category', 'suspension')->count()],
        ['key' => 'pay', 'label' => 'Nametags & Pay', 'count' => collect($workHistory)->where('category', 'pay')->count()],
        ['key' => 'exit', 'label' => 'Exit', 'count' => collect($workHistory)->where('category', 'exit')->count()],
        ['key' => 'milestone', 'label' => 'Milestones', 'count' => collect($workHistory)->where('category', 'milestone')->count()],
    ])->filter(fn (array $c): bool => $c['key'] === 'all' || $c['count'] > 0)->values();

    $historyClientIndex = collect($workHistory)->map(function (array $event): array {
        $detailsBlob = collect($event['details'] ?? [])
            ->map(fn (array $d): string => ($d['label'] ?? '').' '.($d['value'] ?? ''))
            ->implode(' ');
        $searchText = strtolower(trim(implode(' ', [
            $event['category_label'] ?? '',
            $event['title'] ?? '',
            $event['subtitle'] ?? '',
            $event['date_label'] ?? '',
            implode(' ', $event['badges'] ?? []),
            $event['notes'] ?? '',
            $detailsBlob,
        ])));

        return [
            'id' => $event['id'],
            'category' => $event['category'],
            'hasExtra' => ! empty($event['details']) || filled($event['notes']) || ! empty($event['links']),
            'search' => $searchText,
        ];
    })->values();

    $canEdit = \App\Filament\Resources\Employees\EmployeeResource::canEdit($record);
    $canUpdateContract = $this->contractStatusAction->isVisible();
    $canOnboard = $this->onboardAction->isVisible();
    $canSuspend = $this->suspendAction->isVisible();
    $canTerminate = $this->terminateAction->isVisible();
    $canMarkManager = $this->markManagerAction->isVisible();
    $canRemoveManager = $this->removeManagerAction->isVisible();
    $hasLifecycleActions = $canOnboard || $canSuspend || $canTerminate || $canMarkManager || $canRemoveManager;

    $nameTokens = preg_split('/\s+/', trim((string) $record->name)) ?: [$record->name];
    $initials = collect($nameTokens)
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'W';
    $nameLast = count($nameTokens) > 1 ? array_pop($nameTokens) : '';
    $nameLead = implode(' ', $nameTokens);
    $nameGradient = $isLocal
        ? 'linear-gradient(125deg, #60a5fa 0%, #38bdf8 48%, #93c5fd 100%)'
        : 'linear-gradient(125deg, #fb923c 0%, #f97316 48%, #fcd34d 100%)';

    $contractSteps = (int) ($currentContract?->completed_steps_count ?? 0);
    $contractNextStep = match ($contractSteps) {
        0 => 'Print contract to begin',
        1 => 'Record employee signature',
        2 => 'Provide copy to employee',
        default => null,
    };
    $contractEndCarbon = $currentContract?->end_date ? \Carbon\Carbon::parse($currentContract->end_date) : null;
    $contractDaysLeft = $contractEndCarbon ? (int) \Carbon\Carbon::today()->diffInDays($contractEndCarbon, false) : null;

    $smartAlerts = [];
    if ($record->leaver) {
        $holds = collect([
            $record->leaver->hold_salary ? 'Salary on hold' : null,
            $record->leaver->hold_tips ? 'Tips on hold' : null,
        ])->filter()->implode(' · ');
        $smartAlerts[] = [
            'tone' => 'rose',
            'label' => $record->leaver->offboarded ? 'Offboarded' : 'Offboarding Pending',
            'text' => $holds ?: ($record->leaver->leaving_date ? 'Leaving '.\Carbon\Carbon::parse($record->leaver->leaving_date)->format('d M, Y') : 'Resignation logged'),
            'href' => '#history',
            'action' => null,
        ];
    }
    if ($workHistorySummary['fines_count'] > 0) {
        $pendingAck = $workHistorySummary['pending_fines_ack'];
        $smartAlerts[] = [
            'tone' => $pendingAck > 0 ? 'amber' : 'slate',
            'label' => $workHistorySummary['fines_count'].' '.(\Illuminate\Support\Str::plural('Fine', $workHistorySummary['fines_count'])),
            'text' => 'NPR '.number_format((float) $workHistorySummary['fines_total'], 2).($pendingAck > 0 ? " · {$pendingAck} pending ack" : ' · All acknowledged'),
            'href' => '#history',
            'action' => null,
        ];
    }
    if ($contractNextStep && $canUpdateContract) {
        $smartAlerts[] = [
            'tone' => 'accent',
            'label' => "Contract {$contractSteps}/3",
            'text' => $contractNextStep,
            'href' => null,
            'action' => 'contractStatus',
        ];
    } elseif ($contractDaysLeft !== null && $contractDaysLeft <= 30) {
        $smartAlerts[] = [
            'tone' => $contractDaysLeft < 0 ? 'rose' : 'amber',
            'label' => $contractDaysLeft < 0 ? 'Contract Expired' : 'Contract Ending Soon',
            'text' => $contractDaysLeft < 0 ? abs($contractDaysLeft).' days ago' : "In {$contractDaysLeft} days",
            'href' => null,
            'action' => $canUpdateContract ? 'contractStatus' : '#history',
        ];
    }
@endphp

<div
    class="wk-ep-root relative min-h-screen overflow-x-hidden antialiased selection:bg-orange-500 selection:text-white"
    x-data="{
        historyFilter: 'all',
        historyQuery: '',
        expandedIds: [],
        showMissingFields: false,
        historyMeta: @js($historyClientIndex),
        copiedKey: null,
        showPassword: false,
        activeSection: 'top',
        showBackToTop: false,
        isExpanded(id) {
            return this.expandedIds.includes(id);
        },
        syncTimeline() {
            this.$nextTick(() => {
                window.__epSyncTimeline?.();
                setTimeout(() => window.__epSyncTimeline?.(), 140);
                setTimeout(() => window.__epSyncTimeline?.(), 320);
            });
        },
        toggleEvent(id) {
            if (this.expandedIds.includes(id)) {
                this.expandedIds = this.expandedIds.filter((item) => item !== id);
            } else {
                this.expandedIds = [...this.expandedIds, id];
            }
            this.syncTimeline();
        },
        visibleExpandableIds() {
            const q = this.historyQuery.trim().toLowerCase();
            return this.historyMeta
                .filter((item) => item.hasExtra && (this.historyFilter === 'all' || this.historyFilter === item.category) && (!q || item.search.includes(q)))
                .map((item) => item.id);
        },
        allVisibleExpanded() {
            const ids = this.visibleExpandableIds();
            return ids.length > 0 && ids.every((id) => this.expandedIds.includes(id));
        },
        toggleExpandAll() {
            const ids = this.visibleExpandableIds();
            if (ids.length === 0) return;
            if (this.allVisibleExpanded()) {
                this.expandedIds = this.expandedIds.filter((id) => !ids.includes(id));
            } else {
                const next = new Set([...this.expandedIds, ...ids]);
                this.expandedIds = Array.from(next);
            }
            this.syncTimeline();
        },
        isEventVisible(category, searchText) {
            const matchesCat = this.historyFilter === 'all' || this.historyFilter === category;
            if (!matchesCat) return false;
            const q = this.historyQuery.trim().toLowerCase();
            return !q || searchText.includes(q);
        },
        visibleHistoryCount() {
            const q = this.historyQuery.trim().toLowerCase();
            return this.historyMeta.filter((item) => (this.historyFilter === 'all' || this.historyFilter === item.category) && (!q || item.search.includes(q))).length;
        },
        setHistoryFilter(key) {
            this.historyFilter = key;
            this.syncTimeline();
        },
        resetHistoryFilters() {
            this.historyFilter = 'all';
            this.historyQuery = '';
            this.syncTimeline();
        },
        copyValue(key, value) {
            if (!value) return;
            navigator.clipboard.writeText(String(value)).then(() => {
                this.copiedKey = key;
                setTimeout(() => { if (this.copiedKey === key) this.copiedKey = null; }, 1600);
            });
        },
        copyProfileLink() {
            this.copyValue('profile_url', window.location.href);
        }
    }"
>
    <style>
        .wk-ep-root {
            --wk-bg: #f6f7fa;
            --wk-surface: rgba(255, 255, 255, 0.90);
            --wk-surface-solid: #ffffff;
            --wk-surface-2: #eef1f6;
            --wk-ink: #090d16;
            --wk-ink-soft: #475569;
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
            --wk-surface: rgba(10, 13, 20, 0.90);
            --wk-surface-solid: #0c0f17;
            --wk-surface-2: #121724;
            --wk-ink: #f8fafc;
            --wk-ink-soft: #94a3b8;
            --wk-hairline: rgba(248, 250, 252, 0.11);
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
            font-weight: 200;
            font-size: clamp(1.65rem, 2.55vw, 2.45rem);
            line-height: 1.08;
            letter-spacing: -0.035em;
        }

        html:not(.dark) .wk-hero-title,
        html:not(.dark) .wk-section-title,
        html:not(.dark) .wk-metric-title {
            font-weight: 300;
        }

        .wk-hero-scrim {
            display: none;
        }

        .wk-mobile-hero-card {
            background: color-mix(in srgb, var(--wk-surface) 95%, transparent);
            backdrop-filter: blur(22px);
            -webkit-backdrop-filter: blur(22px);
            border: 1px solid var(--wk-hairline);
            border-radius: 1.5rem;
            padding: 1.35rem;
        }

        @media (min-width: 1024px) {
            .wk-hero-scrim {
                display: block;
                background: radial-gradient(ellipse 68% 68% at 20% 52%, color-mix(in srgb, var(--wk-bg) 68%, transparent) 0%, transparent 74%);
            }

            .wk-mobile-hero-card {
                background: transparent;
                backdrop-filter: none;
                -webkit-backdrop-filter: none;
                border: 0;
                border-radius: 0;
                padding: 0;
            }
        }

        .wk-bento-card {
            background: color-mix(in srgb, var(--wk-surface) 96%, transparent);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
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
        <canvas id="waldo-3d-canvas" data-env="{{ $isLocal ? 'local' : 'prod' }}" data-mode="profile" class="block h-full w-full"></canvas>
    </div>

    {{-- Homepage-Style Fixed Full-Width Hairline Navigation Bar --}}
    <header class="fixed inset-x-0 top-0 z-30 border-b shadow-sm backdrop-blur-2xl transition-colors"
            style="border-color: var(--wk-hairline); background-color: color-mix(in srgb, var(--wk-bg) 93%, transparent);">
        <div class="mx-auto flex max-w-[1440px] items-center justify-between gap-3 px-4 py-3 sm:px-6 sm:py-3.5 lg:px-12">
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

            <nav class="hidden items-center gap-1.5 rounded-full border p-1 lg:flex" style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2);" aria-label="Employee profile sections">
                <a href="#top"
                   class="rounded-full px-3.5 py-1 text-xs font-medium tracking-wide transition"
                   :style="activeSection === 'top' ? 'background-color: var(--wk-surface-solid); color: var(--wk-accent); box-shadow: 0 2px 8px rgba(0,0,0,0.08);' : 'color: var(--wk-ink-soft);'">
                    Overview
                </a>
                <a href="#details"
                   class="rounded-full px-3.5 py-1 text-xs font-medium tracking-wide transition"
                   :style="activeSection === 'details' ? 'background-color: var(--wk-surface-solid); color: var(--wk-accent); box-shadow: 0 2px 8px rgba(0,0,0,0.08);' : 'color: var(--wk-ink-soft);'">
                    Details
                </a>
                <a href="#history"
                   class="rounded-full px-3.5 py-1 text-xs font-medium tracking-wide transition"
                   :style="activeSection === 'history' ? 'background-color: var(--wk-surface-solid); color: var(--wk-accent); box-shadow: 0 2px 8px rgba(0,0,0,0.08);' : 'color: var(--wk-ink-soft);'">
                    Work History
                </a>
            </nav>

            <div class="flex items-center gap-2 sm:gap-2.5">
                <button
                    type="button"
                    @click="copyProfileLink()"
                    title="Copy shareable profile link"
                    class="inline-flex h-9 items-center gap-1.5 rounded-full border px-3 text-xs font-medium transition hover:opacity-85"
                    style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2); color: var(--wk-ink);"
                >
                    <svg class="h-3.5 w-3.5 shrink-0 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 100 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186l9.566-5.314m-9.566 7.5l9.566 5.314m0 0a2.25 2.25 0 103.935 2.186 2.25 2.25 0 00-3.935-2.186zm0-12.814a2.25 2.25 0 103.933-2.185 2.25 2.25 0 00-3.933 2.185z" />
                    </svg>
                    <span class="hidden sm:inline" x-text="copiedKey === 'profile_url' ? 'Link Copied ✓' : 'Share'">Share</span>
                    <span class="sm:hidden" x-text="copiedKey === 'profile_url' ? '✓' : 'Share'">Share</span>
                </button>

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
        <section class="relative pb-8 pt-24 sm:pb-14 sm:pt-32">
            <div class="wk-hero-scrim pointer-events-none absolute inset-0 z-0"></div>

            <div class="relative z-10 mx-auto w-full max-w-[1440px] px-4 sm:px-6 lg:px-12">
                <div class="wk-mobile-hero-card max-w-4xl">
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

                    @php
                        $idPhotoUrl = $record->idPhoto?->photo_url;
                    @endphp
                    <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:gap-8 lg:gap-10">
                        @if ($idPhotoUrl)
                            <div class="relative shrink-0 self-start sm:self-center">
                                <img src="{{ $idPhotoUrl }}"
                                    alt="{{ $record->name }}"
                                    class="h-32 w-32 rounded-full object-cover shadow-2xl ring-2 ring-orange-400/35 sm:h-40 sm:w-40 lg:h-48 lg:w-48" />
                            </div>
                        @else
                            <div class="relative flex shrink-0 flex-col items-center self-start sm:self-center">
                                <div
                                    class="font-thin-display flex h-28 w-28 items-center justify-center rounded-full border text-4xl font-light tracking-tight shadow-xl sm:h-36 sm:w-36 sm:text-5xl"
                                    style="border-color: color-mix(in srgb, var(--wk-accent) 40%, var(--wk-hairline)); background: radial-gradient(circle at 30% 25%, color-mix(in srgb, var(--wk-accent) 22%, var(--wk-surface)), var(--wk-surface-2)); color: var(--wk-accent);"
                                >
                                    {{ $initials }}
                                </div>
                                <span class="font-mono-tech mt-2 rounded-full border px-2.5 py-0.5 text-[10px] uppercase tracking-wider"
                                      style="border-color: var(--wk-hairline); background-color: var(--wk-surface); color: var(--wk-ink-soft);">
                                    No ID Photo
                                </span>
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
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
                        </div>
                    </div>

                    @if ($fullNameParts && strcasecmp(trim($fullNameParts), trim((string) $record->name)) !== 0)
                        <p class="mt-4 text-sm font-light sm:text-base" style="color: var(--wk-ink-soft);">
                            Legal Name: <span class="font-normal" style="color: var(--wk-ink);">{{ $fullNameParts }}</span>
                        </p>
                    @endif

                    {{-- Homepage-Style Primary CTAs --}}
                    <div class="mt-7 grid grid-cols-2 gap-2.5 sm:mt-8 sm:flex sm:flex-wrap sm:items-center sm:gap-3.5">
                        @if ($canEdit)
                            <button
                                type="button"
                                wire:click="mountAction('edit')"
                                class="inline-flex items-center justify-center gap-2 rounded-full px-5 py-3 text-xs font-medium text-white shadow-lg transition hover:scale-[1.02] active:scale-[0.98] sm:px-7 sm:py-3.5 sm:text-sm"
                                style="background-color: var(--wk-accent); box-shadow: 0 18px 40px -12px var(--wk-accent-glow);"
                            >
                                <span>Edit Profile</span>
                            </button>
                        @endif

                        @if ($canUpdateContract)
                            <button
                                type="button"
                                wire:click="mountAction('contractStatus')"
                                class="inline-flex items-center justify-center gap-2 rounded-full border px-4 py-3 text-xs font-normal backdrop-blur-md transition hover:scale-[1.02] sm:px-6 sm:py-3.5 sm:text-sm"
                                style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2); color: var(--wk-ink);"
                            >
                                <span>Contract</span>
                            </button>
                        @endif

                        <a
                            href="#history"
                            @class([
                                'inline-flex items-center justify-center gap-2 rounded-full border px-6 py-3 text-xs font-normal backdrop-blur-md transition hover:opacity-85 sm:py-3.5 sm:text-sm',
                                'col-span-2 sm:col-span-1' => $canEdit && $canUpdateContract,
                            ])
                            style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2); color: var(--wk-ink);"
                        >
                            <span>Work History</span>
                            <span aria-hidden="true">↓</span>
                        </a>
                    </div>

                    @if (! empty($smartAlerts))
                        <div class="mt-5 flex flex-wrap items-center gap-2">
                            @foreach ($smartAlerts as $alert)
                                @php
                                    $alertClasses = match ($alert['tone']) {
                                        'rose' => 'border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300',
                                        'amber' => 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300',
                                        'accent' => 'border-orange-500/30 bg-orange-500/10 text-orange-700 dark:text-orange-300',
                                        default => 'border-slate-500/25 bg-slate-500/10 text-slate-700 dark:text-slate-300',
                                    };
                                @endphp
                                @if ($alert['action'] === 'contractStatus')
                                    <button
                                        type="button"
                                        wire:click="mountAction('contractStatus')"
                                        class="inline-flex items-center gap-2 rounded-xl border px-3 py-1.5 text-xs transition hover:opacity-85 {{ $alertClasses }}"
                                    >
                                        <span class="font-mono-tech text-[10px] font-semibold uppercase tracking-wider">{{ $alert['label'] }}</span>
                                        <span class="opacity-45">·</span>
                                        <span class="font-medium">{{ $alert['text'] }}</span>
                                    </button>
                                @else
                                    <a
                                        href="{{ $alert['href'] ?? '#history' }}"
                                        class="inline-flex items-center gap-2 rounded-xl border px-3 py-1.5 text-xs transition hover:opacity-85 {{ $alertClasses }}"
                                    >
                                        <span class="font-mono-tech text-[10px] font-semibold uppercase tracking-wider">{{ $alert['label'] }}</span>
                                        <span class="opacity-45">·</span>
                                        <span class="font-medium">{{ $alert['text'] }}</span>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    {{-- Mobile Section Jump Strip --}}
                    <div class="mt-5 flex flex-wrap items-center gap-2 lg:hidden">
                        <a href="#details" class="font-mono-tech rounded-full border px-3 py-1 text-[11px]" style="border-color: var(--wk-hairline); background-color: var(--wk-surface); color: var(--wk-ink-soft);">01 · Details</a>
                        <a href="#contracts" class="font-mono-tech rounded-full border px-3 py-1 text-[11px]" style="border-color: var(--wk-hairline); background-color: var(--wk-surface); color: var(--wk-ink-soft);">Contracts</a>
                        <a href="#history" class="font-mono-tech rounded-full border px-3 py-1 text-[11px]" style="border-color: var(--wk-hairline); background-color: var(--wk-surface); color: var(--wk-ink-soft);">02 · History ({{ count($workHistory) }})</a>
                    </div>
                </div>
            </div>
        </section>

        {{-- DETAILS & CORE BENTO GRID --}}
        <section id="details" class="relative scroll-mt-28 py-10 sm:scroll-mt-32 sm:py-14">
            <div class="mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-12">
                <div class="mb-6" data-scroll-item>
                    @include('filament.resources.employees.components.employee-copy-kit', ['record' => $record])
                </div>

                <div class="mb-10" data-scroll-item>
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="font-mono-tech text-xs uppercase tracking-[0.2em]" style="color: var(--wk-accent);">01 / Overview</p>
                            <h2 class="wk-section-title mt-2">Key Details.</h2>
                        </div>
                        @if ($missingFields->isNotEmpty())
                            <button
                                type="button"
                                @click="showMissingFields = !showMissingFields"
                                class="font-mono-tech inline-flex items-center gap-2 rounded-full border border-amber-500/35 bg-amber-500/10 px-4 py-1.5 text-xs text-amber-700 transition hover:bg-amber-500/15 dark:text-amber-300"
                            >
                                <span>{{ $missingFields->count() }} {{ \Illuminate\Support\Str::plural('field', $missingFields->count()) }} incomplete</span>
                                <span x-text="showMissingFields ? '▴' : '▾'">▾</span>
                            </button>
                        @else
                            <span class="font-mono-tech rounded-full border border-emerald-500/25 bg-emerald-500/10 px-4 py-1.5 text-xs text-emerald-700 dark:text-emerald-400">
                                100% Profile Complete
                            </span>
                        @endif
                    </div>

                    @if ($missingFields->isNotEmpty())
                        <div
                            x-show="showMissingFields"
                            x-collapse
                            x-cloak
                            class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-500/25 bg-amber-500/[0.07] px-4 py-3 text-xs"
                        >
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-mono-tech mr-1 text-[10px] uppercase tracking-wider text-amber-700 dark:text-amber-300">Missing:</span>
                                @foreach ($missingFields as $missingLabel)
                                    <span class="rounded-full border border-amber-500/25 bg-white/60 px-2.5 py-0.5 text-[11px] font-medium text-amber-800 dark:bg-black/25 dark:text-amber-200">
                                        {{ $missingLabel }}
                                    </span>
                                @endforeach
                            </div>
                            @if ($canEdit)
                                <button
                                    type="button"
                                    wire:click="mountAction('edit')"
                                    class="shrink-0 rounded-full bg-amber-600 px-3.5 py-1.5 text-xs font-medium text-white transition hover:bg-amber-500"
                                >
                                    Fill Missing Info
                                </button>
                            @endif
                        </div>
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
                        <div class="wk-metric-title mt-4 flex items-baseline gap-1.5">
                            @if ($tipsDisplay !== '—')
                                <span class="font-mono-tech text-xs font-medium uppercase tracking-wider" style="color: var(--wk-ink-soft);">NPR</span>
                            @endif
                            <span>{{ $tipsDisplay }}</span>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs" style="color: var(--wk-ink-soft);">
                            <span class="font-mono-tech">Pt {{ $record->point_value !== null ? rtrim(rtrim((string) $record->point_value, '0'), '.') : '1' }}</span>
                            <span>·</span>
                            <span @class(['font-medium', 'text-emerald-600 dark:text-emerald-400' => $record->tips_status === 'Release', 'text-rose-600 dark:text-rose-400' => $record->tips_status !== 'Release'])>{{ $record->tips_status ?: 'Hold' }}</span>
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
                        <div class="font-mono-tech text-[11px] uppercase tracking-[0.18em]" style="color: var(--wk-ink-soft);">Shift &amp; Rank</div>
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
                                <h3 class="font-thin-display mt-1 text-2xl font-light tracking-tight dark:font-extralight">Personal Details</h3>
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
                                <dt class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">Contact Number</dt>
                                <dd class="mt-1 flex items-center gap-2 text-sm font-medium">
                                    @if ($phoneVal)
                                        <span class="font-mono-tech">{{ $phoneVal }}</span>
                                        <button type="button" @click="copyValue('phone', @js($phoneVal))" class="font-mono-tech text-[10px] uppercase hover:underline" style="color: var(--wk-accent);" x-text="copiedKey === 'phone' ? 'Copied ✓' : 'Copy'">Copy</button>
                                    @else
                                        <span style="color: var(--wk-ink-soft);">—</span>
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">Email</dt>
                                <dd class="mt-1 flex min-w-0 items-center gap-2 text-sm font-medium">
                                    @if ($emailVal)
                                        <span class="truncate">{{ strtolower($emailVal) }}</span>
                                        <button type="button" @click="copyValue('email', @js(strtolower($emailVal)))" class="font-mono-tech shrink-0 text-[10px] uppercase hover:underline" style="color: var(--wk-accent);" x-text="copiedKey === 'email' ? 'Copied ✓' : 'Copy'">Copy</button>
                                    @else
                                        <span style="color: var(--wk-ink-soft);">—</span>
                                    @endif
                                </dd>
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
                                <h3 class="font-thin-display mt-1 text-2xl font-light tracking-tight dark:font-extralight">Citizenship &amp; HRMS</h3>
                            </div>
                            <span class="font-mono-tech text-xs" style="color: var(--wk-ink-soft);">{{ $citIssuePlace ?: 'Nepal' }}</span>
                        </div>

                        <dl class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <dt class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">Citizenship Number</dt>
                                <dd class="mt-1 flex items-center gap-2 text-sm font-medium">
                                    @if ($citNumber)
                                        <span class="font-mono-tech">{{ $citNumber }}</span>
                                        <button type="button" @click="copyValue('cit_no', @js($citNumber))" class="font-mono-tech text-[10px] uppercase hover:underline" style="color: var(--wk-accent);" x-text="copiedKey === 'cit_no' ? 'Copied ✓' : 'Copy'">Copy</button>
                                    @else
                                        <span style="color: var(--wk-ink-soft);">—</span>
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">Issue Date / Place</dt>
                                <dd class="mt-1 text-sm font-medium">
                                    @if ($citIssueDate || $citIssuePlace)
                                        <span>{{ $citIssueDate ?: '—' }}</span>
                                        @if ($citIssuePlace)
                                            <span style="color: var(--wk-ink-soft);"> · {{ $citIssuePlace }}</span>
                                        @endif
                                    @else
                                        <span style="color: var(--wk-ink-soft);">—</span>
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">SSID</dt>
                                <dd class="mt-1 flex items-center gap-2 text-sm font-medium">
                                    @if ($ssidVal)
                                        <span class="font-mono-tech">{{ $ssidVal }}</span>
                                        <button type="button" @click="copyValue('ssid', @js($ssidVal))" class="font-mono-tech text-[10px] uppercase hover:underline" style="color: var(--wk-accent);" x-text="copiedKey === 'ssid' ? 'Copied ✓' : 'Copy'">Copy</button>
                                    @else
                                        <span style="color: var(--wk-ink-soft);">—</span>
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="font-mono-tech text-[10px] uppercase tracking-[0.16em]" style="color: var(--wk-ink-soft);">Join Date</dt>
                                <dd class="mt-1 text-sm font-medium">{{ $record->join_date_formatted ?: '—' }}</dd>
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
                                <div class="font-mono-tech mt-1 text-xs font-medium">NPR {{ $tipsAdjDisplay }}</div>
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

        {{-- SCROLL-ANIMATED WORK HISTORY TIMELINE --}}
        <section id="history" class="relative scroll-mt-28 py-10 pb-20 sm:scroll-mt-32 sm:py-14 sm:pb-24">
            <div class="mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-12">
                <div class="mb-8 flex flex-wrap items-end justify-between gap-4" data-scroll-item>
                    <div>
                        <p class="font-mono-tech text-xs uppercase tracking-[0.2em]" style="color: var(--wk-accent);">02 / Timeline</p>
                        <h2 class="wk-section-title mt-2">Work History.</h2>
                    </div>

                    @if ($canUpdateContract)
                        <button
                            type="button"
                            wire:click="mountAction('contractStatus')"
                            class="font-mono-tech rounded-full border px-4 py-2 text-xs transition hover:opacity-85"
                            style="border-color: var(--wk-accent); background-color: var(--wk-surface); color: var(--wk-accent);"
                        >
                            Update Contract
                        </button>
                    @endif
                </div>

                {{-- Current Contract Milestones Summary --}}
                <div id="contracts" class="mb-8 scroll-mt-28" data-scroll-item>
                    @include('filament.components.employee-contract-timeline', ['record' => $record])
                </div>

                {{-- Quick Career & Financial Summary Strip --}}
                @if ($workHistorySummary['career_moves_count'] > 0 || $workHistorySummary['suspensions_count'] > 0 || $workHistorySummary['fines_count'] > 0)
                    <div class="mb-6 flex flex-wrap items-center gap-2.5" data-scroll-item>
                        <span class="font-mono-tech rounded-xl border px-3 py-1.5 text-xs" style="border-color: var(--wk-hairline); background-color: var(--wk-surface); color: var(--wk-ink-soft);">
                            {{ $workHistorySummary['total_events'] }} {{ \Illuminate\Support\Str::plural('Record', $workHistorySummary['total_events']) }}
                        </span>
                        @if ($workHistorySummary['career_moves_count'] > 0)
                            <span class="font-mono-tech rounded-xl border border-emerald-500/25 bg-emerald-500/10 px-3 py-1.5 text-xs text-emerald-700 dark:text-emerald-300">
                                {{ $workHistorySummary['promotions_count'] }} {{ \Illuminate\Support\Str::plural('Promotion', $workHistorySummary['promotions_count']) }} · {{ $workHistorySummary['transfers_count'] }} {{ \Illuminate\Support\Str::plural('Transfer', $workHistorySummary['transfers_count']) }}
                            </span>
                        @endif
                        @if ($workHistorySummary['suspensions_count'] > 0)
                            <span class="font-mono-tech rounded-xl border border-amber-500/25 bg-amber-500/10 px-3 py-1.5 text-xs text-amber-700 dark:text-amber-300">
                                {{ $workHistorySummary['suspensions_count'] }} {{ \Illuminate\Support\Str::plural('Suspension', $workHistorySummary['suspensions_count']) }} ({{ $workHistorySummary['suspension_days'] }} days)
                            </span>
                        @endif
                        @if ($workHistorySummary['fines_count'] > 0)
                            <span class="font-mono-tech rounded-xl border border-rose-500/25 bg-rose-500/10 px-3 py-1.5 text-xs text-rose-700 dark:text-rose-300">
                                Total Fines: NPR {{ number_format((float) $workHistorySummary['fines_total'], 2) }}
                            </span>
                        @endif
                    </div>
                @endif

                {{-- Interactive Category Filter Pills + Live Search + Expand All --}}
                <div class="mb-8 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between" data-scroll-item>
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($historyCategories as $cat)
                            <button
                                type="button"
                                @click="setHistoryFilter('{{ $cat['key'] }}')"
                                :style="historyFilter === '{{ $cat['key'] }}'
                                    ? 'border-color: var(--wk-accent); background-color: color-mix(in srgb, var(--wk-accent) 16%, var(--wk-surface)); color: var(--wk-accent);'
                                    : 'border-color: var(--wk-hairline); background-color: var(--wk-surface); color: var(--wk-ink-soft);'"
                                class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-medium backdrop-blur-md transition hover:opacity-90"
                            >
                                <span>{{ $cat['label'] }}</span>
                                <span class="font-mono-tech text-[10px] opacity-75">{{ $cat['count'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="relative flex-1 sm:w-56 sm:flex-initial">
                            <input
                                type="text"
                                x-model.debounce.80ms="historyQuery"
                                @input="syncTimeline()"
                                placeholder="Search history..."
                                class="w-full rounded-full border py-1.5 pl-8 pr-7 text-xs focus:outline-none"
                                style="border-color: var(--wk-hairline); background-color: var(--wk-surface); color: var(--wk-ink);"
                            />
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                            <button
                                type="button"
                                x-show="historyQuery.length > 0"
                                x-cloak
                                @click="historyQuery = ''; syncTimeline();"
                                aria-label="Clear timeline search"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs opacity-60 hover:opacity-100"
                            >×</button>
                        </div>

                        <button
                            type="button"
                            x-show="visibleExpandableIds().length > 0"
                            @click="toggleExpandAll()"
                            class="font-mono-tech inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-[11px] uppercase tracking-wider transition hover:opacity-85"
                            style="border-color: var(--wk-hairline); background-color: var(--wk-surface); color: var(--wk-ink);"
                        >
                            <span x-text="allVisibleExpanded() ? 'Collapse All' : 'Expand All'">Expand All</span>
                        </button>
                    </div>
                </div>

                {{-- Chronological Vertical Spine Timeline --}}
                <div id="ep-timeline-spine" class="relative pl-10 sm:pl-12">
                    {{-- Continuous Track (always connects first visible node center to last visible node center) --}}
                    <div
                        id="ep-timeline-track"
                        class="pointer-events-none absolute left-[15px] w-[2px] rounded-full"
                        style="top: 30px; height: 0px; background: color-mix(in srgb, var(--wk-ink) 20%, transparent);"
                    ></div>
                    {{-- Scroll-Driven Glowing Accent Progress Fill --}}
                    <div
                        id="ep-timeline-progress"
                        class="pointer-events-none absolute left-[15px] w-[2px] origin-top rounded-full"
                        style="top: 30px; height: 0px; transform: scaleY(0); background: linear-gradient(180deg, var(--wk-accent), var(--wk-accent-lt), #10b981); box-shadow: 0 0 14px var(--wk-accent-glow);"
                    ></div>

                    <div class="space-y-4">
                        @foreach ($workHistory as $idx => $event)
                            @php
                                $nodeColor = match ($event['tone']) {
                                    'emerald' => '#10b981',
                                    'amber' => '#f59e0b',
                                    'rose' => '#f43f5e',
                                    'accent' => 'var(--wk-accent)',
                                    default => 'var(--wk-ink-soft)',
                                };
                                $hasExtra = ! empty($event['details']) || filled($event['notes']) || ! empty($event['links']);
                                $eventSearch = $historyClientIndex[$idx]['search'] ?? '';
                            @endphp
                            <div
                                data-timeline-item
                                x-show="isEventVisible('{{ $event['category'] }}', @js($eventSearch))"
                                data-scroll-item
                                class="relative"
                            >
                                {{-- Spine Node Dot (aligned strictly to left: 16px center axis) --}}
                                <span
                                    class="ep-timeline-node absolute -left-[31px] top-6 flex h-3.5 w-3.5 items-center justify-center rounded-full border-2 sm:-left-[39px]"
                                    style="background-color: var(--wk-bg); border-color: {{ $nodeColor }}; box-shadow: 0 0 12px {{ $nodeColor }};"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full" style="background-color: {{ $nodeColor }};"></span>
                                </span>

                                {{-- Frosted Event Card --}}
                                <div class="wk-bento-card rounded-[22px] p-4 sm:p-5">
                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                                <span class="font-mono-tech whitespace-nowrap text-[10px] font-medium uppercase tracking-[0.16em]" style="color: {{ $nodeColor }};">
                                                    {{ $event['category_label'] }}
                                                </span>
                                                <span class="opacity-30" aria-hidden="true">·</span>
                                                <span class="font-mono-tech whitespace-nowrap text-[11px]" style="color: var(--wk-ink-soft);">
                                                    {{ $event['date_label'] }}
                                                </span>
                                            </div>

                                            <h3 class="font-thin-display mt-1.5 text-xl font-normal tracking-tight sm:text-2xl dark:font-light">
                                                {{ $event['title'] }}
                                            </h3>

                                            @if (filled($event['subtitle']))
                                                <p class="mt-0.5 text-xs" style="color: var(--wk-ink-soft);">
                                                    {{ $event['subtitle'] }}
                                                </p>
                                            @endif
                                        </div>

                                        <div class="flex flex-wrap items-center gap-1.5 sm:justify-end">
                                            @foreach ($event['badges'] as $badge)
                                                <span class="font-mono-tech rounded-full border px-2.5 py-0.5 text-[10px]"
                                                      style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2); color: var(--wk-ink-soft);">
                                                    {{ $badge }}
                                                </span>
                                            @endforeach

                                            @if ($hasExtra)
                                                <button
                                                    type="button"
                                                    @click="toggleEvent('{{ $event['id'] }}')"
                                                    class="font-mono-tech inline-flex items-center gap-1 rounded-full border px-3 py-1 text-[10px] uppercase tracking-wider transition hover:opacity-85"
                                                    style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2); color: var(--wk-ink);"
                                                >
                                                    <span x-text="isExpanded('{{ $event['id'] }}') ? 'Hide' : 'Details'"></span>
                                                    <span x-text="isExpanded('{{ $event['id'] }}') ? '▴' : '▾'"></span>
                                                </button>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($hasExtra)
                                        <div
                                            x-show="isExpanded('{{ $event['id'] }}')"
                                            x-collapse
                                            x-cloak
                                            class="mt-4 border-t pt-4"
                                            style="border-color: var(--wk-hairline);"
                                        >
                                            @if (! empty($event['details']))
                                                <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                                    @foreach ($event['details'] as $detail)
                                                        <div class="rounded-xl border px-3 py-2" style="border-color: var(--wk-hairline); background-color: var(--wk-surface-2);">
                                                            <dt class="font-mono-tech text-[9.5px] uppercase tracking-[0.14em]" style="color: var(--wk-ink-soft);">
                                                                {{ $detail['label'] }}
                                                            </dt>
                                                            <dd class="mt-0.5 text-xs font-medium">{{ $detail['value'] }}</dd>
                                                        </div>
                                                    @endforeach
                                                </dl>
                                            @endif

                                            @if (filled($event['notes']))
                                                <div class="mt-3 rounded-xl border border-l-4 px-3.5 py-2.5 text-xs leading-relaxed"
                                                     style="border-color: var(--wk-hairline); border-left-color: {{ $nodeColor }}; background-color: var(--wk-surface-2); color: var(--wk-ink-soft);">
                                                    <span class="font-mono-tech mr-1.5 text-[10px] font-semibold uppercase" style="color: var(--wk-ink);">Notes:</span>
                                                    <span>{{ $event['notes'] }}</span>
                                                </div>
                                            @endif

                                            @if (! empty($event['links']))
                                                <div class="mt-3 flex flex-wrap gap-2">
                                                    @foreach ($event['links'] as $link)
                                                        <a
                                                            href="{{ $link['url'] }}"
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            class="font-mono-tech inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] transition hover:opacity-85"
                                                            style="border-color: var(--wk-accent); color: var(--wk-accent);"
                                                        >
                                                            <span>{{ $link['label'] }}</span>
                                                            <span aria-hidden="true">↗</span>
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Empty Filtered State --}}
                    <div
                        x-show="visibleHistoryCount() === 0"
                        x-cloak
                        class="rounded-2xl border p-8 text-center"
                        style="border-color: var(--wk-hairline); background-color: var(--wk-surface);"
                    >
                        <p class="text-sm font-medium">No timeline records match your current filter.</p>
                        <button
                            type="button"
                            @click="resetHistoryFilters()"
                            class="mt-3 inline-flex items-center gap-1.5 rounded-full border px-4 py-1.5 text-xs font-medium transition hover:opacity-85"
                            style="border-color: var(--wk-accent); color: var(--wk-accent);"
                        >
                            Show All History
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- Floating Back-To-Top Button --}}
    <a
        href="#top"
        x-show="showBackToTop"
        x-transition.opacity.duration.200ms
        x-cloak
        aria-label="Scroll to top"
        class="font-mono-tech fixed bottom-5 right-5 z-20 inline-flex items-center gap-1.5 rounded-full border px-3.5 py-2 text-xs shadow-lg backdrop-blur-xl transition hover:scale-105"
        style="border-color: var(--wk-hairline); background-color: var(--wk-surface); color: var(--wk-ink);"
    >
        <span aria-hidden="true">↑</span>
        <span>Top</span>
    </a>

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

            // Homepage-matched smooth scroll progress, exact dot-to-dot timeline spine & scroll-spy
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const rootEl = document.querySelector('.wk-ep-root');
            const shell3d = document.getElementById('waldo-3d-shell');
            const timelineSpine = document.getElementById('ep-timeline-spine');
            const timelineTrack = document.getElementById('ep-timeline-track');
            const timelineProgress = document.getElementById('ep-timeline-progress');
            const sectionDetails = document.getElementById('details');
            const sectionHistory = document.getElementById('history');
            const scrollItems = Array.from(document.querySelectorAll('[data-scroll-item]')).map((el) => ({ el, current: 0 }));

            let currentSpineFill = 0;

            function syncTimelineSpine(immediate = false) {
                if (!timelineSpine || !timelineTrack || !timelineProgress) return;

                const spineRect = timelineSpine.getBoundingClientRect();
                const visibleNodes = Array.from(timelineSpine.querySelectorAll('.ep-timeline-node')).filter((node) => {
                    const item = node.closest('[data-timeline-item]');
                    return item && item.offsetParent !== null && getComputedStyle(item).display !== 'none';
                });

                if (visibleNodes.length < 2) {
                    timelineTrack.style.height = '0px';
                    timelineProgress.style.height = '0px';
                    currentSpineFill = 0;
                    return;
                }

                const firstRect = visibleNodes[0].getBoundingClientRect();
                const lastRect = visibleNodes[visibleNodes.length - 1].getBoundingClientRect();
                const startY = (firstRect.top + firstRect.height / 2) - spineRect.top;
                const endY = (lastRect.top + lastRect.height / 2) - spineRect.top;
                const spanHeight = Math.max(0, endY - startY);

                timelineTrack.style.top = `${startY.toFixed(1)}px`;
                timelineTrack.style.height = `${spanHeight.toFixed(1)}px`;
                timelineProgress.style.top = `${startY.toFixed(1)}px`;
                timelineProgress.style.height = `${spanHeight.toFixed(1)}px`;

                const vh = window.innerHeight;
                const firstCenterVp = spineRect.top + startY;
                const lastCenterVp = spineRect.top + endY;
                const remainingScroll = Math.max(document.documentElement.scrollHeight - vh - window.scrollY, 0);

                const triggerY = vh * 0.78;
                const scrollRatio = spanHeight > 1
                    ? Math.min(Math.max((triggerY - firstCenterVp) / spanHeight, 0), 1)
                    : 1;
                const bottomBoost = remainingScroll < 140
                    ? Math.min(Math.max(1 - remainingScroll / 140, 0), 1)
                    : 0;
                const lastNodeInView = lastCenterVp <= vh - 32 ? 1 : 0;
                const targetFill = Math.max(scrollRatio, bottomBoost, lastNodeInView);

                if (immediate || reduced || remainingScroll <= 12) {
                    currentSpineFill = targetFill;
                } else {
                    currentSpineFill += (targetFill - currentSpineFill) * 0.58;
                    if (Math.abs(targetFill - currentSpineFill) < 0.004) {
                        currentSpineFill = targetFill;
                    }
                }

                timelineProgress.style.transform = `scaleY(${currentSpineFill.toFixed(4)})`;
            }

            window.__epSyncTimeline = () => syncTimelineSpine(true);

            if (timelineSpine && typeof ResizeObserver !== 'undefined') {
                const ro = new ResizeObserver(() => syncTimelineSpine(true));
                ro.observe(timelineSpine);
            }
            window.addEventListener('resize', () => syncTimelineSpine(true), { passive: true });

            function syncAlpineUiState() {
                if (!rootEl || typeof Alpine === 'undefined' || !rootEl._x_dataStack) return;
                const data = Alpine.$data(rootEl);
                if (!data) return;

                data.showBackToTop = window.scrollY > 480;

                const probeY = 180;
                const hTop = sectionHistory ? sectionHistory.getBoundingClientRect().top : Infinity;
                const dTop = sectionDetails ? sectionDetails.getBoundingClientRect().top : Infinity;

                if (hTop <= probeY) {
                    data.activeSection = 'history';
                } else if (dTop <= probeY) {
                    data.activeSection = 'details';
                } else {
                    data.activeSection = 'top';
                }
            }

            function tickMotion() {
                const docH = Math.max(document.documentElement.scrollHeight - window.innerHeight, 1);
                const progress = Math.min(Math.max(window.scrollY / docH, 0), 1);
                if (scrollLine) {
                    scrollLine.style.transform = `scaleX(${progress})`;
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

                // Measure AFTER scroll-item reveal transforms settle so timeline line is pixel-locked to node centers
                syncTimelineSpine(false);
                syncAlpineUiState();

                if (shell3d) {
                    const heroFade = Math.min(Math.max(window.scrollY / 380, 0), 1);
                    const isDesktop = window.innerWidth >= 1024;
                    const maxOp = isDesktop ? 1 : 0.42;
                    const minOp = isDesktop ? 0.18 : 0.14;
                    shell3d.style.opacity = (maxOp - heroFade * (maxOp - minOp)).toFixed(3);
                }

                requestAnimationFrame(tickMotion);
            }

            requestAnimationFrame(tickMotion);
        })();
    </script>
</div>
