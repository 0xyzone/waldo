@php
    $record = (isset($getRecord) && is_callable($getRecord)) ? $getRecord() : ($record ?? null);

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
        $heroGlow = $isLocal ? 'rgba(56, 189, 248, 0.16)' : 'rgba(249, 115, 22, 0.16)';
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
        {{-- Minimalistic Frosted Identity Header --}}
        <div class="relative overflow-hidden rounded-2xl border border-gray-200/70 bg-white/55 p-5 backdrop-blur-md dark:border-white/10 dark:bg-white/[0.04]">
            <div class="pointer-events-none absolute -right-16 -top-16 h-48 w-48 rounded-full blur-3xl" style="background: radial-gradient(circle, {{ $heroGlow }}, transparent 70%);"></div>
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
                    href="{{ route('employees.profile', ['employee' => $record->employee_code]) }}"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-100 dark:border-white/10 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10"
                >
                    <span>Open Full Page</span>
                    <span aria-hidden="true">↗</span>
                </a>
            </div>

            <div class="relative mt-3">
                <h2 style="font-family: 'Outfit', system-ui, sans-serif; font-weight: 200; font-size: clamp(2rem, 4vw, 3.1rem); line-height: 0.96; letter-spacing: -0.04em;"
                    class="text-gray-950 transition-transform duration-500 dark:text-white">
                    <span>{{ $nameLead }}</span>@if ($nameLast !== '') <span style="background: {{ $nameGradient }}; -webkit-background-clip: text; background-clip: text; color: transparent;">{{ $nameLast }}</span>@endif
                </h2>
                <p class="mt-2 font-mono text-[11px] uppercase tracking-[0.16em] text-gray-500 dark:text-gray-400">
                    {{ $record->department?->name ?? 'Unassigned Dept' }}
                    @if ($record->designation?->name)
                        / {{ $record->designation->name }}
                    @endif
                    @if ($record->shift)
                        / {{ $record->shift }} Shift
                    @endif
                </p>
            </div>

            {{-- Compact Quick-Copy Row --}}
            <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
                <button type="button" @click="copyValue('phone', @js($record->contact_number))" class="flex items-center justify-between rounded-xl border border-gray-200/80 bg-white px-3 py-2 text-left text-xs hover:border-primary-500 dark:border-white/10 dark:bg-white/[0.03]">
                    <span class="truncate font-mono">{{ $record->contact_number ?: 'No phone' }}</span>
                    <span class="ml-2 shrink-0 text-[10px] uppercase text-gray-400" x-text="copiedKey === 'phone' ? 'Copied' : 'Phone'"></span>
                </button>
                <button type="button" @click="copyValue('email', @js($record->email))" class="flex items-center justify-between rounded-xl border border-gray-200/80 bg-white px-3 py-2 text-left text-xs hover:border-primary-500 dark:border-white/10 dark:bg-white/[0.03]">
                    <span class="truncate">{{ $record->email ?: 'No email' }}</span>
                    <span class="ml-2 shrink-0 text-[10px] uppercase text-gray-400" x-text="copiedKey === 'email' ? 'Copied' : 'Email'"></span>
                </button>
                <button type="button" @click="copyValue('ssid', @js($record->ssid))" class="flex items-center justify-between rounded-xl border border-gray-200/80 bg-white px-3 py-2 text-left text-xs hover:border-primary-500 dark:border-white/10 dark:bg-white/[0.03]">
                    <span @class(['truncate font-mono', 'text-rose-500' => blank($record->ssid)])>{{ $record->ssid ?: 'No SSID' }}</span>
                    <span class="ml-2 shrink-0 text-[10px] uppercase text-gray-400" x-text="copiedKey === 'ssid' ? 'Copied' : 'SSID'"></span>
                </button>
                <button type="button" @click="copyValue('cit', @js($record->citizenship_number))" class="flex items-center justify-between rounded-xl border border-gray-200/80 bg-white px-3 py-2 text-left text-xs hover:border-primary-500 dark:border-white/10 dark:bg-white/[0.03]">
                    <span class="truncate font-mono">{{ $record->citizenship_number ?: 'No citizenship' }}</span>
                    <span class="ml-2 shrink-0 text-[10px] uppercase text-gray-400" x-text="copiedKey === 'cit' ? 'Copied' : 'ID'"></span>
                </button>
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

        {{-- Compact Dynamic Relational Summaries --}}
        @if ($record->promotions->isNotEmpty() || $record->transfers->isNotEmpty() || $record->suspensions->isNotEmpty() || $record->leaver || $record->terminatedEmployee || $record->nametagDistributions->isNotEmpty() || $record->adjustments->isNotEmpty())
            <div class="rounded-xl border border-gray-200/80 bg-white p-4 text-xs dark:border-white/10 dark:bg-white/[0.03]">
                <div class="mb-2 font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">History &amp; Records</div>
                <div class="flex flex-wrap gap-2">
                    @if ($record->promotions->isNotEmpty())
                        <span class="rounded-lg border border-gray-200 px-2.5 py-1 dark:border-white/10">{{ $record->promotions->count() }} Promotion(s)</span>
                    @endif
                    @if ($record->transfers->isNotEmpty() || $record->potentialTransfers->isNotEmpty())
                        <span class="rounded-lg border border-gray-200 px-2.5 py-1 dark:border-white/10">{{ $record->transfers->count() + $record->potentialTransfers->count() }} Transfer(s)</span>
                    @endif
                    @if ($record->suspensions->isNotEmpty())
                        <span class="rounded-lg border border-amber-500/25 bg-amber-500/10 px-2.5 py-1 text-amber-600 dark:text-amber-300">{{ $record->suspensions->count() }} Suspension(s)</span>
                    @endif
                    @if ($record->leaver || $record->terminatedEmployee)
                        <span class="rounded-lg border border-rose-500/25 bg-rose-500/10 px-2.5 py-1 text-rose-600 dark:text-rose-300">Separation Recorded</span>
                    @endif
                    @if ($record->nametagDistributions->isNotEmpty() || $record->nametagReturns->isNotEmpty() || $record->nametagFines->isNotEmpty())
                        <span class="rounded-lg border border-gray-200 px-2.5 py-1 dark:border-white/10">Nametag Records</span>
                    @endif
                    @if ($record->adjustments->isNotEmpty() || $record->tipsAdjustment->isNotEmpty())
                        <span class="rounded-lg border border-gray-200 px-2.5 py-1 dark:border-white/10">{{ $record->adjustments->count() + $record->tipsAdjustment->count() }} Adjustment(s)</span>
                    @endif
                </div>
            </div>
        @endif
    </div>
@endif
