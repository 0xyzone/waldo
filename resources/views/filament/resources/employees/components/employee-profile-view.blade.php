@php
    $record = (isset($getRecord) && is_callable($getRecord)) ? $getRecord() : ($record ?? null);
    $isLocal = \App\Helpers\FaviconHelper::isLocal();

    if ($record instanceof \App\Models\Employee) {
        $record->loadMissing([
            'department',
            'designation',
            'currentContract.printedBy:id,name',
            'currentContract.signedBy:id,name',
            'currentContract.copyProvidedBy:id,name',
            'contracts.printedBy:id,name',
            'contracts.signedBy:id,name',
            'contracts.copyProvidedBy:id,name',
            'promotions.fromDepartment:id,name',
            'promotions.toDepartment:id,name',
            'promotions.fromDesignation:id,name',
            'promotions.toDesignation:id,name',
            'transfers.fromDepartment:id,name',
            'transfers.toDepartment:id,name',
            'transfers.fromDesignation:id,name',
            'transfers.toDesignation:id,name',
            'potentialTransfers.fromDepartment:id,name',
            'potentialTransfers.toDepartment:id,name',
            'potentialTransfers.fromDesignation:id,name',
            'potentialTransfers.toDesignation:id,name',
            'suspensions',
            'leaver',
            'terminatedEmployee',
            'adjustments',
            'tipsAdjustment',
            'nametagDistributions',
            'nametagReturns',
            'nametagFines',
            'idCardFines',
            'manualAttendance',
            'manualAttendanceStaff',
        ]);
    }
@endphp

@if ($record instanceof \App\Models\Employee)
    @php
        $joinCarbon = \App\Models\Employee::parseDateValue($record->join_date_formatted);
        $tenureText = $joinCarbon
            ? $joinCarbon->diff(\Carbon\Carbon::now())->format('%y yrs %m mos')
            : null;
        if ($joinCarbon && $joinCarbon->diffInYears(\Carbon\Carbon::now()) < 1) {
            $months = (int) $joinCarbon->diffInMonths(\Carbon\Carbon::now());
            $tenureText = $months > 0 ? $months . ' ' . \Illuminate\Support\Str::plural('mo', $months) : $joinCarbon->diffForHumans(null, true);
        }

        $dobCarbon = $record->dob_ad ? \Carbon\Carbon::parse($record->dob_ad) : null;
        $age = $dobCarbon?->age;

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

        $hasNameTagRecords = $record->nametagDistributions->isNotEmpty()
            || $record->nametagReturns->isNotEmpty()
            || $record->nametagFines->isNotEmpty()
            || $record->idCardFines->isNotEmpty();

        $hasAdjustments = $record->adjustments->isNotEmpty() || $record->tipsAdjustment->isNotEmpty();
        $hasSeparation = $record->leaver !== null || $record->terminatedEmployee !== null;
        $hasTransfers = $record->transfers->isNotEmpty() || $record->potentialTransfers->isNotEmpty();
    @endphp

    <style>
        .ev-shell {
            --ev-bg: #f6f7fa;
            --ev-surface: rgba(255, 255, 255, 0.88);
            --ev-surface-2: #eef1f6;
            --ev-ink: #090d16;
            --ev-ink-soft: #526077;
            --ev-hairline: rgba(9, 13, 22, 0.1);
            --ev-accent: {{ $isLocal ? '#2563eb' : '#ea580c' }};
            --ev-accent-lt: {{ $isLocal ? '#38bdf8' : '#fb923c' }};
            --ev-accent-glow: {{ $isLocal ? 'rgba(56, 189, 248, 0.16)' : 'rgba(249, 115, 22, 0.16)' }};
            color: var(--ev-ink);
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        }

        html.dark .ev-shell {
            --ev-bg: #06070a;
            --ev-surface: rgba(12, 15, 23, 0.82);
            --ev-surface-2: #121724;
            --ev-ink: #f8fafc;
            --ev-ink-soft: #94a3b8;
            --ev-hairline: rgba(248, 250, 252, 0.09);
            --ev-accent: {{ $isLocal ? '#38bdf8' : '#f97316' }};
            --ev-accent-lt: {{ $isLocal ? '#7dd3fc' : '#fdba74' }};
            --ev-accent-glow: {{ $isLocal ? 'rgba(56, 189, 248, 0.22)' : 'rgba(249, 115, 22, 0.22)' }};
        }

        .ev-grid-bg {
            background-image:
                linear-gradient(to right, var(--ev-hairline) 1px, transparent 1px),
                linear-gradient(to bottom, var(--ev-hairline) 1px, transparent 1px);
            background-size: 64px 64px;
            mask-image: radial-gradient(ellipse 90% 75% at 50% 25%, #000 35%, transparent 100%);
        }

        .ev-display-hero {
            font-family: 'Outfit', system-ui, sans-serif;
            font-weight: 200;
            font-size: clamp(2.25rem, 5.2vw, 4.75rem);
            line-height: 0.94;
            letter-spacing: -0.045em;
            color: var(--ev-ink);
        }

        @media (min-width: 640px) {
            .ev-display-hero {
                font-weight: 100;
            }
        }

        .ev-display-metric {
            font-family: 'Outfit', system-ui, sans-serif;
            font-weight: 200;
            font-size: clamp(1.65rem, 3vw, 2.5rem);
            line-height: 1.02;
            letter-spacing: -0.035em;
            color: var(--ev-ink);
        }

        .ev-display-section {
            font-family: 'Outfit', system-ui, sans-serif;
            font-weight: 200;
            font-size: clamp(1.35rem, 2.2vw, 1.85rem);
            line-height: 1.1;
            letter-spacing: -0.03em;
            color: var(--ev-ink);
        }

        .ev-mono {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
        }

        .ev-bento {
            background: var(--ev-surface);
            border: 1px solid var(--ev-hairline);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }

        .ev-bento-subtle {
            background: var(--ev-surface-2);
            border: 1px solid var(--ev-hairline);
        }

        .ev-eyebrow {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-size: 10.5px;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: var(--ev-ink-soft);
        }

        .ev-copy-btn {
            transition: border-color 0.2s ease, background-color 0.2s ease, transform 0.15s ease;
        }

        .ev-copy-btn:hover {
            border-color: var(--ev-accent);
        }

        .ev-copy-btn:active {
            transform: scale(0.985);
        }
    </style>

    <div
        class="ev-shell relative space-y-6 pb-2"
        x-data="{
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
        {{-- HERO IDENTITY SURFACE --}}
        <section class="ev-bento relative overflow-hidden rounded-[26px] p-6 sm:p-9 lg:p-11">
            <div class="ev-grid-bg pointer-events-none absolute inset-0 opacity-70"></div>
            <div
                class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full blur-3xl"
                style="background: radial-gradient(circle, var(--ev-accent-glow), transparent 70%);"
            ></div>

            <div class="relative z-10 flex flex-col gap-6">
                {{-- Top Status & Code Bar --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="copyValue('code', @js($record->employee_code))"
                            class="ev-copy-btn ev-mono inline-flex items-center gap-2 rounded-full border border-[var(--ev-hairline)] bg-[var(--ev-surface-2)] px-3.5 py-1.5 text-xs font-medium"
                            title="Click to copy Employee Code"
                        >
                            <span class="h-1.5 w-1.5 rounded-full" style="background: var(--ev-accent);"></span>
                            <span>{{ $record->employee_code }}</span>
                            <span class="text-[10px] uppercase tracking-wider opacity-60" x-text="copiedKey === 'code' ? 'Copied' : 'Copy'"></span>
                        </button>

                        <span @class([
                            'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium',
                            'border-emerald-500/25 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' => $statusTone === 'emerald',
                            'border-amber-500/25 bg-amber-500/10 text-amber-600 dark:text-amber-400' => $statusTone === 'amber',
                            'border-rose-500/25 bg-rose-500/10 text-rose-600 dark:text-rose-400' => $statusTone === 'rose',
                            'border-slate-500/25 bg-slate-500/10 text-slate-600 dark:text-slate-300' => $statusTone === 'slate',
                        ])>
                            <span @class([
                                'h-1.5 w-1.5 rounded-full',
                                'bg-emerald-500' => $statusTone === 'emerald',
                                'bg-amber-500' => $statusTone === 'amber',
                                'bg-rose-500' => $statusTone === 'rose',
                                'bg-slate-400' => $statusTone === 'slate',
                            ])></span>
                            {{ $record->employee_status ?: 'Unknown Status' }}
                        </span>

                        @if ($record->is_manager)
                            <span class="ev-mono inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-[11px] font-medium"
                                  style="border-color: color-mix(in srgb, var(--ev-accent) 40%, transparent); background: color-mix(in srgb, var(--ev-accent) 12%, transparent); color: var(--ev-accent);">
                                ★ Manager
                            </span>
                        @endif

                        <span @class([
                            'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium',
                            'border-emerald-500/20 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' => $isOnboarded,
                            'border-amber-500/25 bg-amber-500/10 text-amber-600 dark:text-amber-400' => ! $isOnboarded,
                        ])>
                            {{ $isOnboarded ? 'Onboarded' : 'Pending Onboard' }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($missingFields->isNotEmpty())
                            <span
                                class="ev-mono inline-flex items-center gap-1.5 rounded-full border border-amber-500/25 bg-amber-500/10 px-3 py-1.5 text-[11px] text-amber-600 dark:text-amber-300"
                                title="Missing: {{ $missingFields->implode(', ') }}"
                            >
                                {{ $missingFields->count() }} {{ \Illuminate\Support\Str::plural('field', $missingFields->count()) }} missing
                            </span>
                        @else
                            <span class="ev-mono inline-flex items-center gap-1.5 rounded-full border border-emerald-500/20 bg-emerald-500/10 px-3 py-1.5 text-[11px] text-emerald-600 dark:text-emerald-400">
                                Profile Complete
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Gigantic Thin Display Name & Role --}}
                <div class="space-y-3 pt-2">
                    <div class="ev-eyebrow">
                        {{ $record->department?->name ?? 'Unassigned Department' }}
                        @if ($record->designation?->name)
                            <span class="mx-1.5 opacity-40">/</span>{{ $record->designation->name }}
                        @endif
                        @if ($record->shift)
                            <span class="mx-1.5 opacity-40">/</span>{{ $record->shift }} Shift
                        @endif
                    </div>

                    <h1 class="ev-display-hero break-words">
                        {{ $record->name }}
                    </h1>

                    @if ($fullNameParts && strcasecmp(trim($fullNameParts), trim((string) $record->name)) !== 0)
                        <p class="text-sm text-[var(--ev-ink-soft)]">
                            Full legal name: <span class="font-medium text-[var(--ev-ink)]">{{ $fullNameParts }}</span>
                        </p>
                    @endif
                </div>

                {{-- Quick Click-to-Copy Contact & ID Strip --}}
                <div class="grid grid-cols-1 gap-2.5 pt-2 sm:grid-cols-2 lg:grid-cols-4">
                    <button
                        type="button"
                        @click="copyValue('phone', @js($record->contact_number))"
                        class="ev-copy-btn ev-bento-subtle flex items-center justify-between gap-3 rounded-2xl px-4 py-3 text-left"
                    >
                        <div class="min-w-0">
                            <div class="ev-eyebrow">Contact</div>
                            <div class="ev-mono mt-0.5 truncate text-xs font-medium text-[var(--ev-ink)]">
                                {{ $record->contact_number ?: 'Not provided' }}
                            </div>
                        </div>
                        <span class="ev-mono shrink-0 text-[10px] uppercase tracking-wider text-[var(--ev-ink-soft)]" x-text="copiedKey === 'phone' ? 'Copied' : 'Copy'"></span>
                    </button>

                    <button
                        type="button"
                        @click="copyValue('email', @js($record->email))"
                        class="ev-copy-btn ev-bento-subtle flex items-center justify-between gap-3 rounded-2xl px-4 py-3 text-left"
                    >
                        <div class="min-w-0">
                            <div class="ev-eyebrow">Email</div>
                            <div class="mt-0.5 truncate text-xs font-medium text-[var(--ev-ink)]">
                                {{ $record->email ?: 'Not provided' }}
                            </div>
                        </div>
                        <span class="ev-mono shrink-0 text-[10px] uppercase tracking-wider text-[var(--ev-ink-soft)]" x-text="copiedKey === 'email' ? 'Copied' : 'Copy'"></span>
                    </button>

                    <button
                        type="button"
                        @click="copyValue('ssid', @js($record->ssid))"
                        class="ev-copy-btn ev-bento-subtle flex items-center justify-between gap-3 rounded-2xl px-4 py-3 text-left"
                    >
                        <div class="min-w-0">
                            <div class="ev-eyebrow">SSID</div>
                            <div @class([
                                'ev-mono mt-0.5 truncate text-xs font-medium',
                                'text-[var(--ev-ink)]' => filled($record->ssid),
                                'text-rose-500' => blank($record->ssid),
                            ])>
                                {{ $record->ssid ?: 'Not assigned' }}
                            </div>
                        </div>
                        @if (filled($record->ssid))
                            <span class="ev-mono shrink-0 text-[10px] uppercase tracking-wider text-[var(--ev-ink-soft)]" x-text="copiedKey === 'ssid' ? 'Copied' : 'Copy'"></span>
                        @endif
                    </button>

                    <button
                        type="button"
                        @click="copyValue('citizenship', @js($record->citizenship_number))"
                        class="ev-copy-btn ev-bento-subtle flex items-center justify-between gap-3 rounded-2xl px-4 py-3 text-left"
                    >
                        <div class="min-w-0">
                            <div class="ev-eyebrow">Citizenship</div>
                            <div class="ev-mono mt-0.5 truncate text-xs font-medium text-[var(--ev-ink)]">
                                {{ $record->citizenship_number ?: 'Not provided' }}
                            </div>
                        </div>
                        @if (filled($record->citizenship_number))
                            <span class="ev-mono shrink-0 text-[10px] uppercase tracking-wider text-[var(--ev-ink-soft)]" x-text="copiedKey === 'citizenship' ? 'Copied' : 'Copy'"></span>
                        @endif
                    </button>
                </div>

                @if ($missingFields->isNotEmpty())
                    <div class="flex flex-wrap items-center gap-1.5 border-t border-[var(--ev-hairline)] pt-4 text-xs text-[var(--ev-ink-soft)]">
                        <span class="ev-eyebrow mr-1">Incomplete:</span>
                        @foreach ($missingFields as $fieldLabel)
                            <span class="rounded-md border border-amber-500/20 bg-amber-500/10 px-2 py-0.5 text-[11px] text-amber-700 dark:text-amber-300">
                                {{ $fieldLabel }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- 4-COLUMN GIGANTIC THIN METRIC STRIP --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="ev-bento rounded-[22px] p-5 sm:p-6">
                <div class="ev-eyebrow">01 / Tenure</div>
                <div class="ev-display-metric mt-3">
                    {{ $tenureText ?? '—' }}
                </div>
                <div class="mt-2 text-xs text-[var(--ev-ink-soft)]">
                    Joined {{ $record->join_date_formatted ?: 'Not recorded' }}
                </div>
            </div>

            <div class="ev-bento rounded-[22px] p-5 sm:p-6">
                <div class="ev-eyebrow">02 / Tips & Points</div>
                <div class="ev-display-metric mt-3">
                    ₹{{ $tipsDisplay }}
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-[var(--ev-ink-soft)]">
                    <span class="ev-mono">Pt {{ $record->point_value !== null ? rtrim(rtrim((string) $record->point_value, '0'), '.') : '1' }}</span>
                    <span>·</span>
                    <span @class([
                        'font-medium',
                        'text-emerald-600 dark:text-emerald-400' => $record->tips_status === 'Release',
                        'text-rose-600 dark:text-rose-400' => $record->tips_status !== 'Release',
                    ])>{{ $record->tips_status ?: 'Hold' }}</span>
                    <span>·</span>
                    <span>{{ $record->publish_tips ? 'Published' : 'Unpublished' }}</span>
                </div>
            </div>

            <div class="ev-bento rounded-[22px] p-5 sm:p-6">
                <div class="ev-eyebrow">03 / Contract</div>
                <div class="ev-display-metric mt-3">
                    {{ $contractStage['label'] ?? 'None' }}
                </div>
                <div class="mt-2 text-xs text-[var(--ev-ink-soft)]">
                    @if ($currentContract?->end_date)
                        Ends {{ \Carbon\Carbon::parse($currentContract->end_date)->format('d M, Y') }}
                    @elseif ($currentContract)
                        {{ $currentContract->contract_type ?? 'Active agreement' }}
                    @else
                        No contract record yet
                    @endif
                </div>
            </div>

            <div class="ev-bento rounded-[22px] p-5 sm:p-6">
                <div class="ev-eyebrow">04 / Roster & Rank</div>
                <div class="ev-display-metric mt-3">
                    {{ $record->shift ?: 'Morning' }}
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-[var(--ev-ink-soft)]">
                    @if ($record->dp_rank || $record->rank)
                        <span class="ev-mono">Rank {{ $record->dp_rank ?? $record->rank }}</span>
                    @endif
                    @if ($record->manualAttendance || $record->manualAttendanceStaff)
                        <span class="rounded-full border border-emerald-500/20 bg-emerald-500/10 px-2 py-0.5 text-[11px] text-emerald-600 dark:text-emerald-400">
                            Manual Attendance
                        </span>
                    @else
                        <span>Standard Attendance</span>
                    @endif
                </div>
            </div>
        </section>

        {{-- CORE BENTO DETAILS: PERSONAL + LEGAL & HRMS + TIPS BREAKDOWN --}}
        <section class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            {{-- Personal & Identity --}}
            <div class="ev-bento rounded-[24px] p-6 sm:p-7 lg:col-span-6">
                <div class="flex items-center justify-between border-b border-[var(--ev-hairline)] pb-4">
                    <div>
                        <div class="ev-eyebrow">01 / Profile</div>
                        <h2 class="ev-display-section mt-1">Personal &amp; Contact</h2>
                    </div>
                    <span class="ev-mono text-xs text-[var(--ev-ink-soft)]">{{ $record->gender ?: '—' }}</span>
                </div>

                <dl class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="ev-eyebrow">Full Name</dt>
                        <dd class="mt-1 text-sm font-medium text-[var(--ev-ink)]">{{ $fullNameParts ?: $record->name }}</dd>
                    </div>
                    <div>
                        <dt class="ev-eyebrow">Marital Status</dt>
                        <dd class="mt-1 text-sm font-medium text-[var(--ev-ink)]">{{ $record->marital_status ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="ev-eyebrow">Date of Birth (AD)</dt>
                        <dd class="mt-1 text-sm font-medium text-[var(--ev-ink)]">
                            @if ($dobCarbon)
                                {{ $dobCarbon->format('d F, Y') }}
                                <span class="ev-mono ml-1 text-xs text-[var(--ev-ink-soft)]">({{ $age }} yrs)</span>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="ev-eyebrow">Date of Birth (BS)</dt>
                        <dd class="ev-mono mt-1 text-sm font-medium text-[var(--ev-ink)]">{{ $record->dob_bs ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="ev-eyebrow">Department</dt>
                        <dd class="mt-1 text-sm font-medium text-[var(--ev-ink)]">{{ $record->department?->name ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="ev-eyebrow">Designation</dt>
                        <dd class="mt-1 text-sm font-medium text-[var(--ev-ink)]">{{ $record->designation?->name ?: '—' }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Legal ID & HRMS Access --}}
            <div class="ev-bento rounded-[24px] p-6 sm:p-7 lg:col-span-6">
                <div class="flex items-center justify-between border-b border-[var(--ev-hairline)] pb-4">
                    <div>
                        <div class="ev-eyebrow">02 / Compliance &amp; Access</div>
                        <h2 class="ev-display-section mt-1">Legal ID &amp; HRMS</h2>
                    </div>
                    <span class="ev-mono text-xs text-[var(--ev-ink-soft)]">{{ $record->citizenship_issue_place ?: 'Nepal' }}</span>
                </div>

                <dl class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="ev-eyebrow">Citizenship Number</dt>
                        <dd class="ev-mono mt-1 text-sm font-medium text-[var(--ev-ink)]">{{ $record->citizenship_number ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="ev-eyebrow">Issue Date / Place</dt>
                        <dd class="mt-1 text-sm font-medium text-[var(--ev-ink)]">
                            {{ $record->citizenship_issue_date ?: '—' }}
                            @if ($record->citizenship_issue_place)
                                <span class="text-[var(--ev-ink-soft)]"> · {{ $record->citizenship_issue_place }}</span>
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="ev-eyebrow">HRMS Username</dt>
                        <dd class="mt-1">
                            <button
                                type="button"
                                @click="copyValue('hrms_user', @js(strtolower($record->employee_code)))"
                                class="ev-mono inline-flex items-center gap-2 text-sm font-medium text-[var(--ev-ink)] hover:underline"
                            >
                                <span>{{ strtolower($record->employee_code) }}</span>
                                <span class="text-[10px] uppercase text-[var(--ev-ink-soft)]" x-text="copiedKey === 'hrms_user' ? 'Copied' : 'Copy'"></span>
                            </button>
                        </dd>
                    </div>

                    <div>
                        <dt class="ev-eyebrow">HRMS Password</dt>
                        <dd class="mt-1 flex flex-wrap items-center gap-2">
                            @if (filled($record->hrms_password))
                                <span
                                    class="ev-mono text-sm font-medium text-[var(--ev-ink)]"
                                    x-text="showPassword ? @js($record->hrms_password) : '••••••••••••'"
                                ></span>
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="ev-mono rounded-md border border-[var(--ev-hairline)] px-2 py-0.5 text-[10px] uppercase tracking-wider text-[var(--ev-ink-soft)] hover:text-[var(--ev-ink)]"
                                    x-text="showPassword ? 'Hide' : 'Reveal'"
                                ></button>
                                <button
                                    type="button"
                                    @click="copyValue('hrms_pass', @js($record->hrms_password))"
                                    class="ev-mono rounded-md border border-[var(--ev-hairline)] px-2 py-0.5 text-[10px] uppercase tracking-wider text-[var(--ev-ink-soft)] hover:text-[var(--ev-ink)]"
                                    x-text="copiedKey === 'hrms_pass' ? 'Copied' : 'Copy'"
                                ></button>
                            @else
                                <span class="text-sm text-[var(--ev-ink-soft)]">Not set</span>
                            @endif
                        </dd>
                    </div>
                </dl>

                {{-- Tips Breakdown Sub-strip --}}
                <div class="ev-bento-subtle mt-6 grid grid-cols-2 gap-3 rounded-2xl p-4 sm:grid-cols-4">
                    <div>
                        <div class="ev-eyebrow">Tips Adj.</div>
                        <div class="ev-mono mt-1 text-xs font-medium text-[var(--ev-ink)]">₹{{ $tipsAdjDisplay }}</div>
                    </div>
                    <div>
                        <div class="ev-eyebrow">Tips Fixed</div>
                        <div class="mt-1 text-xs font-medium text-[var(--ev-ink)]">{{ $record->tips_fixed ? 'Yes' : 'No' }}</div>
                    </div>
                    <div>
                        <div class="ev-eyebrow">Tips Blank</div>
                        <div class="mt-1 text-xs font-medium text-[var(--ev-ink)]">{{ $record->tips_blank ? 'Yes' : 'No' }}</div>
                    </div>
                    <div>
                        <div class="ev-eyebrow">Publish Tips</div>
                        <div class="mt-1 text-xs font-medium text-[var(--ev-ink)]">{{ $record->publish_tips ? 'Published' : 'Hidden' }}</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- CONTRACT & LIFECYCLE TIMELINE --}}
        <section class="ev-bento rounded-[24px] p-6 sm:p-7">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="ev-eyebrow">03 / Agreements</div>
                    <h2 class="ev-display-section mt-1">Employment Contract &amp; Lifecycle</h2>
                </div>
                <span class="ev-mono text-xs text-[var(--ev-ink-soft)]">
                    {{ $record->contracts->count() }} {{ \Illuminate\Support\Str::plural('record', $record->contracts->count()) }}
                </span>
            </div>
            @include('filament.components.employee-contract-timeline', ['record' => $record])
        </section>

        {{-- DYNAMIC RELATIONAL SECTIONS (SHOWN ONLY WHEN DATA EXISTS) --}}
        @if ($hasSeparation)
            <section class="ev-bento rounded-[24px] border-rose-500/25 p-6 sm:p-7">
                <div class="mb-4">
                    <div class="ev-eyebrow text-rose-500">Separation Record</div>
                    <h2 class="ev-display-section mt-1">Resignation &amp; Termination Details</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @if ($record->leaver)
                        <div class="ev-bento-subtle rounded-2xl p-4">
                            <div class="ev-eyebrow">Leaver Entry</div>
                            <dl class="mt-3 grid grid-cols-2 gap-3 text-xs">
                                @if (! empty($record->leaver->resignation_date))
                                    <div>
                                        <dt class="text-[var(--ev-ink-soft)]">Resignation Date</dt>
                                        <dd class="ev-mono mt-0.5 font-medium">{{ $record->leaver->resignation_date }}</dd>
                                    </div>
                                @endif
                                @if (! empty($record->leaver->last_working_date))
                                    <div>
                                        <dt class="text-[var(--ev-ink-soft)]">Last Working Date</dt>
                                        <dd class="ev-mono mt-0.5 font-medium">{{ $record->leaver->last_working_date }}</dd>
                                    </div>
                                @endif
                                @if (! empty($record->leaver->reason))
                                    <div class="col-span-2">
                                        <dt class="text-[var(--ev-ink-soft)]">Reason</dt>
                                        <dd class="mt-0.5">{{ $record->leaver->reason }}</dd>
                                    </div>
                                @endif
                            </dl>
                        </div>
                    @endif

                    @if ($record->terminatedEmployee)
                        <div class="ev-bento-subtle rounded-2xl p-4">
                            <div class="ev-eyebrow text-rose-500">Termination Record</div>
                            <dl class="mt-3 grid grid-cols-2 gap-3 text-xs">
                                <div>
                                    <dt class="text-[var(--ev-ink-soft)]">Last Working Date</dt>
                                    <dd class="ev-mono mt-0.5 font-medium">
                                        {{ $record->terminatedEmployee->last_working_date?->format('d M, Y') ?? '—' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-[var(--ev-ink-soft)]">Termination Date</dt>
                                    <dd class="ev-mono mt-0.5 font-medium">
                                        {{ $record->terminatedEmployee->termination_date?->format('d M, Y') ?? '—' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-[var(--ev-ink-soft)]">Letter Printed</dt>
                                    <dd class="mt-0.5 font-medium">{{ $record->terminatedEmployee->is_letter_printed ? 'Yes' : 'No' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[var(--ev-ink-soft)]">Letter Released</dt>
                                    <dd class="mt-0.5 font-medium">{{ $record->terminatedEmployee->is_letter_released ? 'Yes' : 'No' }}</dd>
                                </div>
                                @if (filled($record->terminatedEmployee->reason))
                                    <div class="col-span-2">
                                        <dt class="text-[var(--ev-ink-soft)]">Reason</dt>
                                        <dd class="mt-0.5">{{ $record->terminatedEmployee->reason }}</dd>
                                    </div>
                                @endif
                            </dl>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        @if ($record->promotions->isNotEmpty() || $hasTransfers)
            <section class="grid grid-cols-1 gap-4 {{ $record->promotions->isNotEmpty() && $hasTransfers ? 'lg:grid-cols-2' : '' }}">
                @if ($record->promotions->isNotEmpty())
                    <div class="ev-bento rounded-[24px] p-6 sm:p-7">
                        <div class="mb-4 flex items-center justify-between border-b border-[var(--ev-hairline)] pb-3">
                            <div>
                                <div class="ev-eyebrow">Career Progression</div>
                                <h2 class="ev-display-section mt-1">Promotions</h2>
                            </div>
                            <span class="ev-mono text-xs text-[var(--ev-ink-soft)]">{{ $record->promotions->count() }}</span>
                        </div>
                        <div class="space-y-3">
                            @foreach ($record->promotions as $promotion)
                                <div class="ev-bento-subtle rounded-2xl p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-sm font-medium text-[var(--ev-ink)]">
                                            {{ $promotion->fromDesignation?->name ?? '—' }} → {{ $promotion->toDesignation?->name ?? '—' }}
                                        </span>
                                        <span class="ev-mono text-xs text-[var(--ev-ink-soft)]">
                                            {{ $promotion->promotion_date ? \Carbon\Carbon::parse($promotion->promotion_date)->format('d M, Y') : '—' }}
                                        </span>
                                    </div>
                                    <div class="mt-1 text-xs text-[var(--ev-ink-soft)]">
                                        {{ $promotion->fromDepartment?->name ?? '—' }} → {{ $promotion->toDepartment?->name ?? '—' }}
                                    </div>
                                    @if (filled($promotion->remarks))
                                        <p class="mt-2 text-xs text-[var(--ev-ink-soft)]">{{ $promotion->remarks }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($hasTransfers)
                    <div class="ev-bento rounded-[24px] p-6 sm:p-7">
                        <div class="mb-4 flex items-center justify-between border-b border-[var(--ev-hairline)] pb-3">
                            <div>
                                <div class="ev-eyebrow">Department Movement</div>
                                <h2 class="ev-display-section mt-1">Transfers</h2>
                            </div>
                            <span class="ev-mono text-xs text-[var(--ev-ink-soft)]">
                                {{ $record->transfers->count() + $record->potentialTransfers->count() }}
                            </span>
                        </div>
                        <div class="space-y-3">
                            @foreach ($record->transfers as $transfer)
                                <div class="ev-bento-subtle rounded-2xl p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-sm font-medium text-[var(--ev-ink)]">
                                            {{ $transfer->fromDepartment?->name ?? '—' }} → {{ $transfer->toDepartment?->name ?? '—' }}
                                        </span>
                                        <span class="ev-mono text-xs text-[var(--ev-ink-soft)]">
                                            {{ $transfer->transfer_date ? \Carbon\Carbon::parse($transfer->transfer_date)->format('d M, Y') : '—' }}
                                        </span>
                                    </div>
                                    @if ($transfer->fromDesignation || $transfer->toDesignation)
                                        <div class="mt-1 text-xs text-[var(--ev-ink-soft)]">
                                            {{ $transfer->fromDesignation?->name ?? '—' }} → {{ $transfer->toDesignation?->name ?? '—' }}
                                        </div>
                                    @endif
                                    @if (filled($transfer->remarks))
                                        <p class="mt-2 text-xs text-[var(--ev-ink-soft)]">{{ $transfer->remarks }}</p>
                                    @endif
                                </div>
                            @endforeach

                            @foreach ($record->potentialTransfers as $pt)
                                <div class="ev-bento-subtle rounded-2xl border-dashed p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-sm font-medium text-[var(--ev-ink)]">
                                            Planned: {{ $pt->fromDepartment?->name ?? '—' }} → {{ $pt->toDepartment?->name ?? '—' }}
                                        </span>
                                        <span class="ev-mono rounded-full border border-[var(--ev-hairline)] px-2.5 py-0.5 text-[10px] uppercase">
                                            {{ $pt->status ?? 'Pending' }}
                                        </span>
                                    </div>
                                    @if ($pt->expected_transfer_date)
                                        <div class="ev-mono mt-1 text-xs text-[var(--ev-ink-soft)]">
                                            Expected {{ \Carbon\Carbon::parse($pt->expected_transfer_date)->format('d M, Y') }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>
        @endif

        @if ($record->suspensions->isNotEmpty())
            <section class="ev-bento rounded-[24px] p-6 sm:p-7">
                <div class="mb-4 flex items-center justify-between border-b border-[var(--ev-hairline)] pb-3">
                    <div>
                        <div class="ev-eyebrow text-amber-500">Disciplinary</div>
                        <h2 class="ev-display-section mt-1">Suspension History</h2>
                    </div>
                    <span class="ev-mono text-xs text-[var(--ev-ink-soft)]">{{ $record->suspensions->count() }}</span>
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach ($record->suspensions as $suspension)
                        <div class="ev-bento-subtle rounded-2xl p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="ev-mono text-xs font-medium text-[var(--ev-ink)]">
                                    {{ $suspension->start_date ? \Carbon\Carbon::parse($suspension->start_date)->format('d M, Y') : '—' }}
                                    →
                                    {{ $suspension->end_date ? \Carbon\Carbon::parse($suspension->end_date)->format('d M, Y') : '—' }}
                                </span>
                                <span class="ev-mono rounded-full border border-amber-500/25 bg-amber-500/10 px-2.5 py-0.5 text-[10px] uppercase text-amber-600 dark:text-amber-300">
                                    {{ $suspension->status ?? 'recorded' }}
                                </span>
                            </div>
                            @if (filled($suspension->reason))
                                <p class="mt-2 text-xs text-[var(--ev-ink-soft)]">{{ $suspension->reason }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($hasNameTagRecords || $hasAdjustments)
            <section class="grid grid-cols-1 gap-4 {{ $hasNameTagRecords && $hasAdjustments ? 'lg:grid-cols-2' : '' }}">
                @if ($hasNameTagRecords)
                    <div class="ev-bento rounded-[24px] p-6 sm:p-7">
                        <div class="mb-4 border-b border-[var(--ev-hairline)] pb-3">
                            <div class="ev-eyebrow">Equipment &amp; Badges</div>
                            <h2 class="ev-display-section mt-1">Nametag &amp; ID Card Activity</h2>
                        </div>
                        <div class="space-y-2.5 text-xs">
                            @foreach ($record->nametagDistributions as $dist)
                                <div class="ev-bento-subtle flex items-center justify-between rounded-xl px-4 py-3">
                                    <span>Issued ({{ $dist->status ?? 'Distributed' }})</span>
                                    <span class="ev-mono text-[var(--ev-ink-soft)]">{{ $dist->date ? \Carbon\Carbon::parse($dist->date)->format('d M, Y') : '—' }}</span>
                                </div>
                            @endforeach
                            @foreach ($record->nametagReturns as $ret)
                                <div class="ev-bento-subtle flex items-center justify-between rounded-xl px-4 py-3">
                                    <span>Returned ({{ $ret->condition ?? 'Normal' }})</span>
                                    <span class="ev-mono text-[var(--ev-ink-soft)]">{{ $ret->return_date ? \Carbon\Carbon::parse($ret->return_date)->format('d M, Y') : '—' }}</span>
                                </div>
                            @endforeach
                            @foreach ($record->nametagFines as $fine)
                                <div class="ev-bento-subtle flex items-center justify-between rounded-xl px-4 py-3">
                                    <span class="text-rose-600 dark:text-rose-400">
                                        Nametag Fine: ₹{{ number_format((float) $fine->amount, 2) }} — {{ $fine->reason ?: 'Nametag fine' }}
                                    </span>
                                    <span class="ev-mono text-[var(--ev-ink-soft)]">{{ $fine->for_month }}/{{ $fine->for_year }}</span>
                                </div>
                            @endforeach
                            @foreach ($record->idCardFines as $idFine)
                                <div class="ev-bento-subtle flex items-center justify-between rounded-xl px-4 py-3">
                                    <span class="text-rose-600 dark:text-rose-400">
                                        ID Card Fine: NPR {{ number_format((float) $idFine->amount, 2) }} — {{ $idFine->reason ?: 'ID card fine' }}
                                        @if ($idFine->id_card_request_id)
                                            <span class="ml-1 text-[10px] text-[var(--ev-ink-soft)]">(Req #{{ $idFine->id_card_request_id }})</span>
                                        @endif
                                    </span>
                                    <span class="ev-mono text-[var(--ev-ink-soft)]">{{ ucfirst((string) $idFine->for_month) }}/{{ $idFine->for_year }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($hasAdjustments)
                    <div class="ev-bento rounded-[24px] p-6 sm:p-7">
                        <div class="mb-4 border-b border-[var(--ev-hairline)] pb-3">
                            <div class="ev-eyebrow">Payroll &amp; Tips</div>
                            <h2 class="ev-display-section mt-1">Adjustment Records</h2>
                        </div>
                        <div class="space-y-2.5 text-xs">
                            @foreach ($record->adjustments as $adj)
                                <div class="ev-bento-subtle flex items-center justify-between rounded-xl px-4 py-3">
                                    <span>{{ $adj->type ?? 'Adjustment' }} @if ($adj->for_month) ({{ $adj->for_month }}) @endif</span>
                                    <span class="ev-mono text-[var(--ev-ink-soft)]">{{ $adj->status ?? ($adj->created_at?->format('d M, Y') ?? '—') }}</span>
                                </div>
                            @endforeach
                            @foreach ($record->tipsAdjustment as $tAdj)
                                <div class="ev-bento-subtle flex items-center justify-between rounded-xl px-4 py-3">
                                    <span>Tips Adjustment #{{ $tAdj->id }}</span>
                                    <span class="ev-mono text-[var(--ev-ink-soft)]">{{ $tAdj->created_at?->format('d M, Y') ?? '—' }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>
        @endif
    </div>
@endif
