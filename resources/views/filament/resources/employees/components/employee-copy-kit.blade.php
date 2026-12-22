@php
    $isOnboarded = strtolower($record->onboarded ?? '') === 'yes';
    $joinCarbon = \App\Models\Employee::parseDateValue($record->join_date_formatted);
    $dobCarbon = $record->dob_ad ? \Carbon\Carbon::parse($record->dob_ad) : null;
    $codeDigits = preg_replace('/[^0-9]/', '', (string) $record->employee_code);

    $dobBsRaw = trim((string) ($record->dob_bs ?? ''));
    $dobBsDot = $dobBsRaw !== '' ? str_replace(['-', '/'], '.', $dobBsRaw) : null;
    $dobBsDash = $dobBsRaw !== '' ? str_replace(['.', '/'], '-', $dobBsRaw) : null;

    $groups = [
        [
            'step' => '01',
            'title' => 'Identity',
            'items' => array_values(array_filter([
                ['key' => 'first_name', 'label' => 'First Name', 'value' => $record->first_name, 'mono' => false],
                filled($record->middle_name) ? ['key' => 'middle_name', 'label' => 'Middle Name', 'value' => $record->middle_name, 'mono' => false] : null,
                ['key' => 'last_name', 'label' => 'Last Name', 'value' => $record->last_name, 'mono' => false],
                ['key' => 'gender', 'label' => 'Gender', 'value' => $record->gender, 'mono' => false],
                ['key' => 'marital_status', 'label' => 'Marital Status', 'value' => $record->marital_status, 'mono' => false],
                ['key' => 'full_name', 'label' => 'Full Name', 'value' => $record->name, 'mono' => false],
            ])),
        ],
        [
            'step' => '02',
            'title' => 'Date of Birth',
            'items' => array_values(array_filter([
                ['key' => 'dob_ad_dot', 'label' => 'DOB AD (YYYY.MM.DD)', 'value' => $dobCarbon?->format('Y.m.d'), 'mono' => true],
                ['key' => 'dob_ad_dash', 'label' => 'DOB AD (YYYY-MM-DD)', 'value' => $dobCarbon?->format('Y-m-d'), 'mono' => true],
                ['key' => 'dob_ad_fmt', 'label' => 'DOB AD (d F, Y)', 'value' => $dobCarbon?->format('d F, Y'), 'mono' => false],
                $dobBsDot ? ['key' => 'dob_bs_dot', 'label' => 'DOB BS (YYYY.MM.DD)', 'value' => $dobBsDot, 'mono' => true] : null,
                $dobBsDash && $dobBsDash !== $dobBsDot ? ['key' => 'dob_bs_dash', 'label' => 'DOB BS (YYYY-MM-DD)', 'value' => $dobBsDash, 'mono' => true] : null,
            ])),
        ],
        [
            'step' => '03',
            'title' => 'Contact Number',
            'items' => [
                ['key' => 'phone', 'label' => 'Contact Number', 'value' => $record->contact_number, 'mono' => true],
            ],
        ],
        [
            'step' => '04',
            'title' => 'Employment',
            'items' => [
                ['key' => 'designation', 'label' => 'Designation', 'value' => $record->designation?->name, 'mono' => false],
                ['key' => 'department', 'label' => 'Department', 'value' => $record->department?->name, 'mono' => false],
                ['key' => 'join_dot', 'label' => 'Join Date (YYYY.MM.DD)', 'value' => $joinCarbon?->format('Y.m.d'), 'mono' => true],
                ['key' => 'join_fmt', 'label' => 'Join Date (Formatted)', 'value' => $record->join_date_formatted, 'mono' => false],
                ['key' => 'shift', 'label' => 'Shift', 'value' => $record->shift ?: 'Morning', 'mono' => false],
            ],
        ],
        [
            'step' => '05',
            'title' => 'HRMS Credentials',
            'items' => [
                ['key' => 'hrms_user', 'label' => 'HRMS Username', 'value' => strtolower((string) $record->employee_code), 'mono' => true],
                ['key' => 'email', 'label' => 'Email', 'value' => filled($record->email) ? strtolower((string) $record->email) : null, 'mono' => false],
                ['key' => 'hrms_pass', 'label' => 'HRMS Password', 'value' => $record->hrms_password, 'mono' => true, 'secret' => true],
                ['key' => 'code_digits', 'label' => 'Code (No Prefix)', 'value' => $codeDigits ?: null, 'mono' => true],
                ['key' => 'code_full', 'label' => 'Full Code', 'value' => $record->employee_code, 'mono' => true],
            ],
        ],
        [
            'step' => '06',
            'title' => 'Citizenship & SSID',
            'items' => [
                ['key' => 'cit_no', 'label' => 'Citizenship No.', 'value' => $record->citizenship_number, 'mono' => true],
                ['key' => 'cit_date', 'label' => 'Issue Date', 'value' => $record->citizenship_issue_date, 'mono' => true],
                ['key' => 'cit_place', 'label' => 'Issue Place', 'value' => $record->citizenship_issue_place, 'mono' => false],
                ['key' => 'ssid', 'label' => 'SSID', 'value' => $record->ssid, 'mono' => true],
            ],
        ],
    ];
@endphp

<div
    class="rounded-2xl border border-gray-200/75 bg-white/75 backdrop-blur-xl dark:border-white/10 dark:bg-[#0a0d15]/85"
    x-data="{
        openKit: @js(! $isOnboarded),
        revealSecret: false,
        lastCopied: null,
        copiedMap: {},
        copyItem(key, val) {
            if (!val) return;
            navigator.clipboard.writeText(String(val)).then(() => {
                this.copiedMap[key] = true;
                this.lastCopied = key;
                setTimeout(() => { if (this.lastCopied === key) this.lastCopied = null; }, 1400);
            });
        },
        resetCopied() {
            this.copiedMap = {};
            this.lastCopied = null;
        },
        copiedCount() {
            return Object.keys(this.copiedMap).length;
        }
    }"
>
    <button
        type="button"
        @click="openKit = !openKit"
        class="flex w-full items-center justify-between gap-3 px-4 py-3.5 text-left transition hover:bg-black/[0.02] dark:hover:bg-white/[0.02]"
    >
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="font-mono text-[10px] uppercase tracking-[0.16em] text-gray-500 dark:text-gray-400">HRMS Onboarding</span>
            <span class="text-sm font-medium text-gray-950 dark:text-white">Quick Copy for HRMS</span>
            @if (! $isOnboarded)
                <span class="rounded-full border border-amber-500/25 bg-amber-500/10 px-2 py-0.5 font-mono text-[10px] text-amber-600 dark:text-amber-300">
                    Pending Onboard
                </span>
            @endif
            <span
                x-show="copiedCount() > 0"
                x-cloak
                class="rounded-full border border-emerald-500/25 bg-emerald-500/10 px-2 py-0.5 font-mono text-[10px] text-emerald-600 dark:text-emerald-400"
                x-text="copiedCount() + ' copied'"
            ></span>
        </div>

        <div class="flex items-center gap-2">
            <span class="font-mono text-[11px] text-gray-400" x-text="openKit ? 'Collapse ▲' : 'Expand ▼'"></span>
        </div>
    </button>

    <div x-show="openKit" x-transition.opacity.duration.180ms class="border-t border-gray-200/70 p-4 dark:border-white/10">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-500 dark:text-gray-400">
            <span>Click any field in order to copy directly into HRMS.</span>
            <button
                type="button"
                x-show="copiedCount() > 0"
                @click="resetCopied()"
                class="font-mono text-[10px] uppercase tracking-wider text-gray-500 hover:text-gray-900 dark:hover:text-white"
            >
                Reset checkmarks
            </button>
        </div>

        <div class="space-y-4">
            @foreach ($groups as $group)
                <div>
                    <div class="mb-2 flex items-center gap-2">
                        <span class="font-mono text-[10px] text-gray-400">{{ $group['step'] }}</span>
                        <span class="font-mono text-[10px] uppercase tracking-[0.14em] text-gray-500 dark:text-gray-400">{{ $group['title'] }}</span>
                    </div>

                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($group['items'] as $item)
                            @php
                                $val = $item['value'] ?? null;
                                $isSecret = $item['secret'] ?? false;
                                $hasVal = filled($val);
                            @endphp
                            <div
                                @if ($hasVal)
                                    @click="copyItem('{{ $item['key'] }}', @js($val))"
                                    role="button"
                                    tabindex="0"
                                    @keydown.enter.prevent="copyItem('{{ $item['key'] }}', @js($val))"
                                @endif
                                @class([
                                    'group flex items-center justify-between gap-2 rounded-xl border px-3 py-2 text-left transition',
                                    'cursor-pointer border-gray-200/75 bg-white/75 hover:border-sky-500/50 dark:border-white/10 dark:bg-[#0e131f]/85 dark:hover:border-white/25' => $hasVal,
                                    'cursor-not-allowed border-dashed border-gray-200/50 bg-transparent opacity-50 dark:border-white/[0.06]' => ! $hasVal,
                                ])
                                :class="copiedMap['{{ $item['key'] }}'] ? 'border-emerald-500/40 bg-emerald-500/[0.06] dark:border-emerald-500/30 dark:bg-emerald-500/[0.06]' : ''"
                            >
                                <div class="min-w-0 flex-1">
                                    <div class="font-mono text-[9.5px] uppercase tracking-[0.13em] text-gray-500 dark:text-gray-400">
                                        {{ $item['label'] }}
                                    </div>
                                    @if ($isSecret && $hasVal)
                                        <div class="mt-0.5 truncate font-mono text-xs font-medium text-gray-900 dark:text-white" x-text="revealSecret ? @js($val) : '••••••••••••'"></div>
                                    @else
                                        <div @class([
                                            'mt-0.5 truncate text-xs font-medium text-gray-900 dark:text-white',
                                            'font-mono' => $item['mono'],
                                        ])>
                                            {{ $hasVal ? $val : 'Not set' }}
                                        </div>
                                    @endif
                                </div>

                                <div class="flex shrink-0 items-center gap-1.5">
                                    @if ($isSecret && $hasVal)
                                        <button
                                            type="button"
                                            @click.stop="revealSecret = !revealSecret"
                                            class="rounded border border-gray-200/80 px-1.5 py-0.5 font-mono text-[9px] uppercase text-gray-500 hover:text-gray-900 dark:border-white/10 dark:text-gray-400 dark:hover:text-white"
                                            x-text="revealSecret ? 'Hide' : 'Show'"
                                        ></button>
                                    @endif

                                    @if ($hasVal)
                                        <span
                                            class="font-mono text-[10px] uppercase"
                                            :class="copiedMap['{{ $item['key'] }}'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400 group-hover:text-gray-700 dark:group-hover:text-gray-200'"
                                            x-text="lastCopied === '{{ $item['key'] }}' ? 'Copied ✓' : (copiedMap['{{ $item['key'] }}'] ? '✓' : 'Copy')"
                                        ></span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
