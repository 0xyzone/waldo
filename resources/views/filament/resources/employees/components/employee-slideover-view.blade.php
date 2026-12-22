@php
    $record = (isset($getRecord) && is_callable($getRecord)) ? $getRecord() : ($record ?? null);

    if ($record instanceof \App\Models\Employee) {
        $record->loadMissing([
            'department',
            'designation',
            'idPhoto',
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
            'manualAttendance',
            'manualAttendanceStaff',
        ]);
    }
@endphp

@if ($record instanceof \App\Models\Employee)
    @php
        $joinCarbon = \App\Models\Employee::parseDateValue($record->join_date_formatted);
        $tenureText = $joinCarbon ? $joinCarbon->diff(\Carbon\Carbon::now())->format('%y yrs %m mos') : null;
        if ($joinCarbon && $joinCarbon->diffInYears(\Carbon\Carbon::now()) < 1) {
            $months = (int) $joinCarbon->diffInMonths(\Carbon\Carbon::now());
            $tenureText = $months > 0 ? $months . ' ' . \Illuminate\Support\Str::plural('mo', $months) : $joinCarbon->diffForHumans(null, true);
        }

        $dobCarbon = $record->dob_ad ? \Carbon\Carbon::parse($record->dob_ad) : null;
        $isOnboarded = strtolower($record->onboarded ?? '') === 'yes';
        $fullNameParts = collect([$record->first_name, $record->middle_name, $record->last_name])->filter()->implode(' ');
        $tipsDisplay = $record->tips_amount !== null
            ? ($record->tips_amount == (int) $record->tips_amount ? number_format((float) $record->tips_amount, 0) : number_format((float) $record->tips_amount, 2))
            : '—';
        $currentContract = $record->currentContract ?? $record->contracts->first();
        $contractStage = \App\Models\EmployeeContract::stageStatusFor($currentContract);

        $statusClasses = match ($record->employee_status) {
            'Active' => 'border-emerald-500/25 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
            'Suspended', 'Resigning This Month', 'Resigning this month' => 'border-amber-500/25 bg-amber-500/10 text-amber-600 dark:text-amber-400',
            'Resigned', 'Terminated' => 'border-rose-500/25 bg-rose-500/10 text-rose-600 dark:text-rose-400',
            default => 'border-gray-500/25 bg-gray-500/10 text-gray-600 dark:text-gray-300',
        };

        $isLocal = \App\Helpers\FaviconHelper::isLocal();
        $nameTokens = preg_split('/\s+/', trim((string) $record->name)) ?: [$record->name];
        $nameLast = count($nameTokens) > 1 ? array_pop($nameTokens) : '';
        $nameLead = implode(' ', $nameTokens);
        $nameGradient = $isLocal
            ? 'linear-gradient(125deg, #60a5fa 0%, #38bdf8 48%, #93c5fd 100%)'
            : 'linear-gradient(125deg, #fb923c 0%, #f97316 48%, #fcd34d 100%)';
        $heroGlow = $isLocal ? 'rgba(56, 189, 248, 0.28)' : 'rgba(249, 115, 22, 0.28)';
        $heroBorder = $isLocal ? 'border-sky-500/25 dark:border-sky-400/25' : 'border-orange-500/25 dark:border-orange-400/25';
    @endphp

    <div
        class="space-y-4 text-sm text-gray-900 dark:text-gray-100"
        x-data="{
            copiedKey: null,
            showPassword: false,
            copyValue(key, value) {
                if (!value) return;
                navigator.clipboard.writeText(String(value)).then(() => {
                    this.copiedKey = key;
                    setTimeout(() => { if (this.copiedKey === key) this.copiedKey = null; }, 1400);
                });
            }
        }"
    >
        {{-- Prominent Frosted Identity Hero --}}
        <div class="relative overflow-hidden rounded-2xl border {{ $heroBorder }} bg-white/80 p-6 shadow-lg backdrop-blur-xl dark:bg-[#0a0d16]/85">
            <div class="pointer-events-none absolute -right-14 -top-14 h-56 w-56 rounded-full blur-3xl" style="background: radial-gradient(circle, {{ $heroGlow }}, transparent 68%);"></div>
            <div class="pointer-events-none absolute -bottom-16 -left-16 h-44 w-44 rounded-full blur-3xl opacity-60" style="background: radial-gradient(circle, {{ $heroGlow }}, transparent 72%);"></div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="copyValue('code', @js($record->employee_code))"
                        class="inline-flex items-center gap-1.5 rounded-full border border-gray-200 bg-white px-2.5 py-1 font-mono text-xs font-medium text-gray-800 hover:border-primary-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-200"
                    >
                        <span>{{ $record->employee_code }}</span>
                        <span class="text-[10px] uppercase opacity-60" x-text="copiedKey === 'code' ? 'Copied' : 'Copy'"></span>
                    </button>

                    <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium {{ $statusClasses }}">
                        {{ $record->employee_status ?: 'Unknown' }}
                    </span>

                    @if ($record->is_manager)
                        <span class="inline-flex items-center rounded-full border border-primary-500/30 bg-primary-500/10 px-2.5 py-1 text-xs font-medium text-primary-600 dark:text-primary-400">
                            ★ Manager
                        </span>
                    @endif

                    <span @class([
                        'inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium',
                        'border-emerald-500/20 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' => $isOnboarded,
                        'border-amber-500/20 bg-amber-500/10 text-amber-600 dark:text-amber-400' => ! $isOnboarded,
                    ])>
                        {{ $isOnboarded ? 'Onboarded' : 'Pending Onboard' }}
                    </span>
                </div>

                <a
                    href="{{ route('employees.profile', ['employee' => $record->employee_code]) }}" target="_blank"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-100 dark:border-white/10 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10"
                >
                    <span>Open Full Page</span>
                    <span aria-hidden="true">↗</span>
                </a>
            </div>

            @php
                $idPhotoUrl = $record->idPhoto?->photo_url;
            @endphp
            <div class="relative mt-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-5">
                @if ($idPhotoUrl)
                    <div class="relative shrink-0 self-start sm:self-center">
                        <img src="{{ $idPhotoUrl }}"
                            alt="{{ $record->name }}"
                            class="h-20 w-20 rounded-full object-cover shadow-md ring-2 ring-cyan-500/35 bg-white/80 dark:bg-slate-900/80 sm:h-24 sm:w-24" />
                    </div>
                @endif
                <div class="min-w-0 flex-1">
                    <h2 style="font-family: 'Outfit', system-ui, sans-serif; font-weight: 200; font-size: clamp(2.35rem, 4.6vw, 3.65rem); line-height: 0.94; letter-spacing: -0.045em;"
                        class="text-gray-950 transition-transform duration-500 dark:text-white">
                        <span>{{ $nameLead }}</span>@if ($nameLast !== '') <span style="background: {{ $nameGradient }}; -webkit-background-clip: text; background-clip: text; color: transparent;">{{ $nameLast }}</span>@endif
                    </h2>
                    <p class="mt-2.5 font-mono text-[11px] uppercase tracking-[0.18em] text-gray-600 dark:text-gray-300">
                        {{ $record->department?->name ?? 'Unassigned Dept' }}
                        @if ($record->designation?->name)
                            / {{ $record->designation->name }}
                        @endif
                        @if ($record->shift)
                            / {{ $record->shift }} Shift
                        @endif
                    </p>
                </div>
            </div>
        </div>

        {{-- Compact 4-Metric Summary --}}
        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
            <div class="rounded-2xl border border-gray-200/70 bg-white/55 p-3.5 backdrop-blur-md dark:border-white/10 dark:bg-white/[0.04]">
                <div class="font-mono text-[10px] uppercase tracking-[0.15em] text-gray-500 dark:text-gray-400">Tenure</div>
                <div class="mt-1.5 text-2xl font-extralight tracking-tight" style="font-family: 'Outfit', system-ui, sans-serif;">{{ $tenureText ?? '—' }}</div>
                <div class="mt-0.5 text-[11px] text-gray-400">{{ $record->join_date_formatted ?: 'No join date' }}</div>
            </div>
            <div class="rounded-2xl border border-gray-200/70 bg-white/55 p-3.5 backdrop-blur-md dark:border-white/10 dark:bg-white/[0.04]">
                <div class="font-mono text-[10px] uppercase tracking-[0.15em] text-gray-500 dark:text-gray-400">Tips &amp; Points</div>
                <div class="mt-1.5 text-2xl font-extralight tracking-tight" style="font-family: 'Outfit', system-ui, sans-serif;">₹{{ $tipsDisplay }}</div>
                <div class="mt-0.5 text-[11px] text-gray-400">Pt {{ $record->point_value ?? 1 }} · {{ $record->tips_status ?: 'Hold' }}</div>
            </div>
            <div class="rounded-2xl border border-gray-200/70 bg-white/55 p-3.5 backdrop-blur-md dark:border-white/10 dark:bg-white/[0.04]">
                <div class="font-mono text-[10px] uppercase tracking-[0.15em] text-gray-500 dark:text-gray-400">Contract</div>
                <div class="mt-1.5 text-2xl font-extralight tracking-tight" style="font-family: 'Outfit', system-ui, sans-serif;">{{ $contractStage['label'] ?? 'None' }}</div>
                <div class="mt-0.5 text-[11px] text-gray-400">{{ $currentContract?->end_date ? \Carbon\Carbon::parse($currentContract->end_date)->format('d M, Y') : 'No end date' }}</div>
            </div>
            <div class="rounded-2xl border border-gray-200/70 bg-white/55 p-3.5 backdrop-blur-md dark:border-white/10 dark:bg-white/[0.04]">
                <div class="font-mono text-[10px] uppercase tracking-[0.15em] text-gray-500 dark:text-gray-400">Shift</div>
                <div class="mt-1.5 text-2xl font-extralight tracking-tight" style="font-family: 'Outfit', system-ui, sans-serif;">{{ $record->shift ?: 'Morning' }}</div>
                <div class="mt-0.5 text-[11px] text-gray-400">{{ ($record->manualAttendance || $record->manualAttendanceStaff) ? 'Manual Attendance' : 'Standard' }}</div>
            </div>
        </div>

        {{-- HRMS Onboarding Serial Copy Kit --}}
        @include('filament.resources.employees.components.employee-copy-kit', ['record' => $record])

        {{-- Profile & HRMS Grid --}}
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
            <div class="rounded-xl border border-gray-200/80 bg-white p-4 dark:border-white/10 dark:bg-white/[0.03]">
                <div class="mb-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Personal</div>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-2.5 text-xs">
                    <div>
                        <dt class="text-gray-400">Full Name</dt>
                        <dd class="font-medium">{{ $fullNameParts ?: $record->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-400">Gender / Marital</dt>
                        <dd class="font-medium">{{ $record->gender ?: '—' }} · {{ $record->marital_status ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-400">DOB (AD)</dt>
                        <dd class="font-medium">{{ $dobCarbon ? $dobCarbon->format('d M, Y') . ' (' . $dobCarbon->age . ')' : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-400">DOB (BS)</dt>
                        <dd class="font-mono font-medium">{{ $record->dob_bs ?: '—' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-xl border border-gray-200/80 bg-white p-4 dark:border-white/10 dark:bg-white/[0.03]">
                <div class="mb-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Legal &amp; HRMS</div>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-2.5 text-xs">
                    <div>
                        <dt class="text-gray-400">Citizenship Issue</dt>
                        <dd class="font-medium">{{ $record->citizenship_issue_date ?: '—' }} {{ $record->citizenship_issue_place ? '· ' . $record->citizenship_issue_place : '' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-400">Tips Flags</dt>
                        <dd class="font-medium">{{ $record->publish_tips ? 'Published' : 'Hidden' }} · {{ $record->tips_fixed ? 'Fixed' : 'Variable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-400">HRMS Username</dt>
                        <dd>
                            <button type="button" @click="copyValue('hrms_u', @js(strtolower($record->employee_code)))" class="font-mono font-medium hover:underline">
                                {{ strtolower($record->employee_code) }}
                            </button>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-400">HRMS Password</dt>
                        <dd class="flex items-center gap-1.5">
                            @if (filled($record->hrms_password))
                                <span class="font-mono font-medium" x-text="showPassword ? @js($record->hrms_password) : '••••••••'"></span>
                                <button type="button" @click="showPassword = !showPassword" class="rounded border border-gray-200 px-1.5 py-0.5 text-[10px] dark:border-white/10" x-text="showPassword ? 'Hide' : 'Show'"></button>
                                <button type="button" @click="copyValue('hrms_p', @js($record->hrms_password))" class="rounded border border-gray-200 px-1.5 py-0.5 text-[10px] dark:border-white/10" x-text="copiedKey === 'hrms_p' ? 'Copied' : 'Copy'"></button>
                            @else
                                <span class="text-gray-400">Not set</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Contract Timeline --}}
        @include('filament.components.employee-contract-timeline', ['record' => $record])

        {{-- Compact Frosted Chronological Work History --}}
        @php
            $slideoverHistory = \App\Services\EmployeeWorkHistoryService::build($record);
        @endphp
        <div
            class="rounded-2xl border border-gray-200/75 bg-white/75 p-4 backdrop-blur-xl dark:border-white/10 dark:bg-[#0a0d15]/85"
            x-data="{ activeId: null }"
        >
            <div class="mb-3 flex items-center justify-between">
                <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-gray-500 dark:text-gray-400">
                    Work History ({{ count($slideoverHistory) }})
                </div>
            </div>

            <div class="relative space-y-2.5 pl-4">
                <div class="pointer-events-none absolute bottom-1.5 left-1.5 top-1.5 w-px bg-gray-200 dark:bg-white/10"></div>

                @foreach ($slideoverHistory as $ev)
                    @php
                        $dotClass = match ($ev['tone']) {
                            'emerald' => 'bg-emerald-500',
                            'amber' => 'bg-amber-500',
                            'rose' => 'bg-rose-500',
                            'accent' => 'bg-sky-500 dark:bg-orange-400',
                            default => 'bg-gray-400',
                        };
                        $hasExtra = ! empty($ev['details']) || filled($ev['notes']) || ! empty($ev['links']);
                    @endphp
                    <div class="relative rounded-xl border border-gray-200/70 bg-white/60 p-3 text-xs dark:border-white/10 dark:bg-[#0e131f]/80">
                        <span class="absolute -left-[15px] top-4 h-2 w-2 rounded-full {{ $dotClass }}"></span>

                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5 text-[10px] text-gray-500 dark:text-gray-400">
                                    <span class="font-mono uppercase tracking-wider">{{ $ev['category_label'] }}</span>
                                    <span>·</span>
                                    <span class="font-mono">{{ $ev['date_label'] }}</span>
                                </div>
                                <div class="mt-0.5 font-medium text-gray-950 dark:text-white">{{ $ev['title'] }}</div>
                                @if (filled($ev['subtitle']))
                                    <div class="text-[11px] text-gray-500 dark:text-gray-400">{{ $ev['subtitle'] }}</div>
                                @endif
                            </div>

                            @if ($hasExtra)
                                <button
                                    type="button"
                                    @click="activeId = activeId === '{{ $ev['id'] }}' ? null : '{{ $ev['id'] }}'"
                                    class="shrink-0 rounded-full border border-gray-200/80 px-2.5 py-0.5 font-mono text-[10px] text-gray-600 hover:text-gray-950 dark:border-white/10 dark:text-gray-300 dark:hover:text-white"
                                    x-text="activeId === '{{ $ev['id'] }}' ? 'Hide' : 'Details'"
                                ></button>
                            @endif
                        </div>

                        @if ($hasExtra)
                            <div x-show="activeId === '{{ $ev['id'] }}'" x-collapse x-cloak class="mt-2.5 space-y-2 border-t border-gray-200/70 pt-2.5 dark:border-white/10">
                                @if (! empty($ev['details']))
                                    <dl class="grid grid-cols-2 gap-2">
                                        @foreach ($ev['details'] as $d)
                                            <div>
                                                <dt class="font-mono text-[9.5px] uppercase text-gray-400">{{ $d['label'] }}</dt>
                                                <dd class="text-[11px] font-medium text-gray-800 dark:text-gray-200">{{ $d['value'] }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                @endif
                                @if (filled($ev['notes']))
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400">Notes: {{ $ev['notes'] }}</p>
                                @endif
                                @if (! empty($ev['links']))
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($ev['links'] as $link)
                                            <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" class="font-mono text-[11px] text-sky-600 hover:underline dark:text-sky-400">
                                                {{ $link['label'] }} ↗
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif
