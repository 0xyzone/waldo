<x-filament-panels::page>
    @php
        $periodDates = $this->getPeriodDates();
        $daysInMonth = count($periodDates);
        $specialDays = $this->getSpecialDays();
        $specialDaysSet = array_flip($specialDays);
        $monthStartDay = ! empty($periodDates)
            ? \Carbon\CarbonImmutable::instance($periodDates[0])->startOfDay()
            : \Carbon\CarbonImmutable::create($this->record->year, $this->record->month, 1)->startOfDay();
        $monthEndDay = ! empty($periodDates)
            ? \Carbon\CarbonImmutable::instance($periodDates[count($periodDates) - 1])->startOfDay()
            : $monthStartDay->endOfMonth()->startOfDay();
        $isSuperAdmin = $this->isSuperAdminUser();
        $daysMeta = [];
        foreach ($periodDates as $idx => $periodDate) {
            $colIndex = $idx + 1;
            $dateObj = \Carbon\CarbonImmutable::instance($periodDate)->startOfDay();
            $dateStr = $dateObj->toDateString();
            $isSpecial = isset($specialDaysSet[$dateStr]);
            $isSaturday = $dateObj->isSaturday();
            $isCarryOver = $dateObj->month !== (int) $this->record->month || $dateObj->year !== (int) $this->record->year;
            $daysMeta[$colIndex] = [
                'dateObj' => $dateObj,
                'dateStr' => $dateStr,
                'padded' => $dateObj->format('d'),
                'monthShort' => $isCarryOver ? $dateObj->format('M') : null,
                'weekday' => $dateObj->format('D'),
                'isSpecial' => $isSpecial,
                'isSaturday' => $isSaturday,
                'isCarryOver' => $isCarryOver,
                'thClass' => $isSpecial
                    ? 'bg-amber-100 text-amber-900 dark:bg-amber-900/50 dark:text-amber-200'
                    : ($isSaturday
                        ? 'bg-purple-100/80 text-purple-900 dark:bg-purple-900/40 dark:text-purple-200'
                        : ($isCarryOver
                            ? 'bg-sky-50 text-sky-900 dark:bg-sky-950/40 dark:text-sky-200'
                            : 'bg-gray-50 dark:bg-gray-800')),
                'tdClass' => $isSpecial
                    ? 'bg-amber-50/50 dark:bg-amber-900/10'
                    : ($isSaturday
                        ? 'bg-purple-50/50 dark:bg-purple-900/10'
                        : ($isCarryOver
                            ? 'bg-sky-50/30 dark:bg-sky-950/10'
                            : '')),
            ];
        }
        $empData = $this->getEmployeesData();
        $employees = $empData['items'];
        $totalEmployees = $empData['total'];
        $totalPages = $empData['totalPages'];
        $empCodes = $employees->pluck('employee_code')->toArray();
        $entriesMap = $this->getEntriesMap($empCodes);
        $adjustmentsMap = $this->getAdjustmentsMap($empCodes);
        $blocks = $this->getBlocks();
        $departments = $this->getDepartments();
        $report = $this->getOvertimeReport();
        $currentUser = $this->currentUser();
        $isLocked = $report->isLockedForUser($currentUser);
        $isLockdownActive = $report->isLockdownActive();
        $isHrValidated = $report->isHrValidated();
        $isFinanceValidated = $report->isFinanceValidated();
        $canEnterOt = $this->canEnterOtValues();
        $accessibleBlockIds = $canEnterOt ? $this->getAccessibleBlockIds() : [];
        $accessibleBlocks = $canEnterOt ? $blocks->whereIn('id', $accessibleBlockIds)->values() : collect();
        $hasAssignedBlocks = $accessibleBlocks->isNotEmpty();
        $blockHotkeys = $canEnterOt ? $this->getBlockHotkeys() : [];
        $otSheetConfig = [
            'canEnterOt' => $canEnterOt,
            'accessibleBlockIds' => $accessibleBlockIds,
            'activeBlockId' => $this->activeBlockId,
            'defaultBlockId' => $this->defaultBlockId,
            'blockHotkeys' => $blockHotkeys,
            'blockNames' => $blocks->pluck('name', 'id'),
        ];
    @endphp

    <div wire:key="ot-sheet-validation-banner"
        x-data="{
            reportId: {{ (int) $report->id }},
            echoRetryTimer: null,
            boundEcho: false,
            init() {
                this.bindEcho();
            },
            bindEcho() {
                if (this.boundEcho) return;
                if (window.Echo) {
                    this.boundEcho = true;
                    window.Echo.channel('overtime.report.' + this.reportId)
                        .listen('.OvertimeReportLockdownUpdated', () => {
                            this.$wire.syncLiveLockdownState();
                        });
                } else {
                    this.echoRetryTimer = setTimeout(() => this.bindEcho(), 500);
                }
            },
            destroy() {
                if (this.echoRetryTimer) clearTimeout(this.echoRetryTimer);
                if (this.boundEcho && window.Echo) {
                    window.Echo.leaveChannel('overtime.report.' + this.reportId);
                }
            },
        }"
        class="rounded-xl border px-4 py-2.5 shadow-xs {{ $isLocked ? 'border-emerald-200 bg-emerald-50/70 dark:border-emerald-500/30 dark:bg-emerald-950/20' : 'border-gray-200/90 bg-white/95 dark:border-white/10 dark:bg-gray-900/95' }}">
        <div class="flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1 rounded-md bg-primary-50 px-2 py-0.5 font-semibold text-primary-800 ring-1 ring-primary-200 dark:bg-primary-950/40 dark:text-primary-200 dark:ring-primary-500/30">
                        {{ $report->period_range_label }}
                    </span>
                    @if ($report->cutoff_date)
                        <span class="inline-flex items-center gap-1 rounded-md bg-amber-50 px-2 py-0.5 font-medium text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/40 dark:text-amber-200 dark:ring-amber-500/30">
                            Cutoff: {{ $report->cutoff_date->format('d M, Y') }}
                        </span>
                    @endif
                </div>

                <span class="hidden h-4 w-px bg-gray-200 dark:bg-white/10 lg:block"></span>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($isHrValidated)
                        <span class="inline-flex items-center gap-1 rounded-md bg-emerald-100 px-2 py-0.5 font-semibold text-emerald-800 ring-1 ring-emerald-300/80 dark:bg-emerald-900/50 dark:text-emerald-200 dark:ring-emerald-500/30">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-3.5 w-3.5">
                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                            </svg>
                            HR Validated
                        </span>
                        <span class="text-gray-700 dark:text-gray-200">
                            by <span class="font-semibold">{{ $report->hrValidator?->name ?? 'System' }}</span>
                            <span class="text-gray-500 dark:text-gray-400">• {{ $report->hr_validated_at?->format('d M, Y h:i A') }}</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 rounded-md bg-gray-100 px-2 py-0.5 font-semibold text-gray-700 ring-1 ring-gray-300/80 dark:bg-white/10 dark:text-gray-300 dark:ring-white/15">
                            HR Validation: Pending
                        </span>
                        <span class="text-gray-500 dark:text-gray-400">
                            @if ($isLockdownActive)
                                Locked by deadline • Pending HR validation
                            @elseif ($report->lockdown_at)
                                Entries remain editable until deadline or HR validation
                            @else
                                Entries remain editable until HR validates
                            @endif
                        </span>
                    @endif
                </div>

                <span class="hidden h-4 w-px bg-gray-200 dark:bg-white/10 lg:block"></span>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($isFinanceValidated)
                        <span class="inline-flex items-center gap-1 rounded-md bg-sky-100 px-2 py-0.5 font-semibold text-sky-800 ring-1 ring-sky-300/80 dark:bg-sky-900/50 dark:text-sky-200 dark:ring-sky-500/30">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-3.5 w-3.5">
                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                            </svg>
                            Finance Validated
                        </span>
                        <span class="text-gray-700 dark:text-gray-200">
                            by <span class="font-semibold">{{ $report->financeValidator?->name ?? 'System' }}</span>
                            <span class="text-gray-500 dark:text-gray-400">• {{ $report->finance_validated_at?->format('d M, Y h:i A') }}</span>
                        </span>
                    @elseif ($isHrValidated)
                        <span class="inline-flex items-center gap-1 rounded-md bg-amber-100 px-2 py-0.5 font-semibold text-amber-800 ring-1 ring-amber-300/80 dark:bg-amber-900/40 dark:text-amber-200 dark:ring-amber-500/30">
                            Finance Validation: Pending
                        </span>
                        <span class="text-gray-600 dark:text-gray-300">Ready for Finance review</span>
                    @else
                        <span class="inline-flex items-center gap-1 rounded-md bg-gray-100 px-2 py-0.5 font-semibold text-gray-600 ring-1 ring-gray-300/70 dark:bg-white/5 dark:text-gray-400 dark:ring-white/10">
                            Finance Validation: Awaiting HR
                        </span>
                        <span class="text-gray-500 dark:text-gray-400">Unlocks after HR validates</span>
                    @endif
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                @if ($report->lockdown_at && ! $isHrValidated)
                    <div
                        wire:key="ot-lockdown-timer-{{ $report->lockdown_at->getTimestampMs() }}-{{ $isLockdownActive ? '1' : '0' }}"
                        x-data="{
                            deadlineMs: {{ $report->lockdown_at->getTimestampMs() }},
                            nowMs: Date.now(),
                            refreshed: false,
                            timer: null,
                            init() {
                                if (this.nowMs < this.deadlineMs) {
                                    this.timer = setInterval(() => {
                                        this.nowMs = Date.now();
                                        if (this.nowMs >= this.deadlineMs && !this.refreshed) {
                                            this.refreshed = true;
                                            clearInterval(this.timer);
                                            this.$wire.syncLiveLockdownState();
                                        }
                                    }, 1000);
                                }
                            },
                            destroy() {
                                if (this.timer) clearInterval(this.timer);
                            },
                            get formattedCountdown() {
                                const diff = Math.max(0, Math.floor((this.deadlineMs - this.nowMs) / 1000));
                                const days = Math.floor(diff / 86400);
                                const hours = Math.floor((diff % 86400) / 3600);
                                const mins = Math.floor((diff % 3600) / 60);
                                const secs = diff % 60;
                                const parts = [];
                                if (days > 0) parts.push(days + (days === 1 ? ' day' : ' days'));
                                if (hours > 0 || days > 0) parts.push(hours + (hours === 1 ? ' hr' : ' hrs'));
                                if (mins > 0 || hours > 0 || days > 0) parts.push(mins + (mins === 1 ? ' min' : ' mins'));
                                parts.push(secs + (secs === 1 ? ' sec' : ' secs'));
                                return parts.join(' ');
                            },
                        }"
                        class="inline-flex items-center"
                    >
                        @if ($isLockdownActive)
                            <span
                                title="Deadline: {{ $report->lockdown_at->format('d M, Y h:i A') }}{{ $report->lockdownSetter ? ' • Set by '.$report->lockdownSetter->name : '' }}"
                                class="inline-flex items-center gap-1.5 rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-800 ring-1 ring-rose-300 dark:bg-rose-950/50 dark:text-rose-200 dark:ring-rose-500/40"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-3.5 w-3.5">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd" />
                                </svg>
                                <span>Lockdown Active ({{ $report->lockdown_at->diffForHumans() }} • {{ $report->lockdown_at->format('d M, h:i A') }})</span>
                            </span>
                        @else
                            <span
                                title="Deadline: {{ $report->lockdown_at->format('d M, Y h:i A') }}{{ $report->lockdownSetter ? ' • Set by '.$report->lockdownSetter->name : '' }}"
                                class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-900 ring-1 ring-amber-300 dark:bg-amber-900/40 dark:text-amber-200 dark:ring-amber-500/40"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-3.5 w-3.5">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd" />
                                </svg>
                                <span>Closes in <span x-text="formattedCountdown" class="font-mono"></span></span>
                                <span class="text-[11px] font-normal opacity-80">• {{ $report->lockdown_at->format('d M, h:i A') }}</span>
                            </span>
                        @endif
                    </div>
                @endif

                @if ($isLocked)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-900 ring-1 ring-amber-300 dark:bg-amber-900/40 dark:text-amber-200 dark:ring-amber-500/40">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-3.5 w-3.5">
                            <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" />
                        </svg>
                        {{ $isHrValidated ? 'Entries Locked (HR)' : 'Entries Locked (Deadline)' }}
                    </span>
                @elseif ($isLockdownActive && ($currentUser?->isSuperAdmin() ?? false))
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 ring-1 ring-emerald-300/80 dark:bg-emerald-950/40 dark:text-emerald-300 dark:ring-emerald-500/30">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        Open (Super Admin)
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 ring-1 ring-gray-300/80 dark:bg-white/5 dark:text-gray-300 dark:ring-white/15">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        Open for Entries
                    </span>
                @endif
            </div>
        </div>
    </div>

    <div wire:key="ot-sheet-mobile-notice" class="flex flex-col items-center justify-center rounded-xl border border-gray-200 bg-white p-8 text-center shadow-sm dark:border-white/10 dark:bg-gray-900 lg:hidden">
        <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-600 dark:bg-amber-900/40 dark:text-amber-400">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-6 w-6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25" />
            </svg>
        </div>
        <h3 class="text-base font-semibold text-gray-900 dark:text-white">Desktop Screen Required</h3>
        <p class="mt-1 max-w-sm text-sm text-gray-500 dark:text-gray-400">
            The OT Monthly Report sheet is optimized for wide screens. Please open this page on a desktop or laptop computer to view and record OT entries.
        </p>
    </div>

    <script type="application/json" id="ot-sheet-init-config" wire:key="ot-sheet-init-config" wire:ignore>{!! json_encode($otSheetConfig, JSON_HEX_TAG) !!}</script>

    <script wire:key="ot-sheet-factory" wire:ignore>
        window.waldoOtReportSheet = window.waldoOtReportSheet || function () {
            return {
                canEnterOt: false,
                accessibleBlockIds: [],
                activeBlockId: null,
                defaultBlockId: null,
                savingDefaultBlock: false,
                blockHotkeys: {},
                comboToBlockId: {},
                blockNames: {},
                editingHotkeys: false,
                recordingBlockId: null,
                hotkeyError: '',
                switchedBanner: '',
                switchedTimer: null,
                _rootEl: null,
                _boundKeydown: null,
                init() {
                    this._rootEl = this.$el;
                    const cfgEl = document.getElementById('ot-sheet-init-config');
                    if (cfgEl) {
                        try {
                            const cfg = JSON.parse(cfgEl.textContent || '{}');
                            this.canEnterOt = Boolean(cfg.canEnterOt);
                            this.accessibleBlockIds = Array.isArray(cfg.accessibleBlockIds)
                                ? cfg.accessibleBlockIds.map(Number)
                                : [];
                            this.activeBlockId = cfg.activeBlockId !== null && cfg.activeBlockId !== undefined
                                ? Number(cfg.activeBlockId)
                                : null;
                            if (this.activeBlockId !== null && !this.isBlockAccessible(this.activeBlockId)) {
                                this.activeBlockId = this.accessibleBlockIds[0] ?? null;
                            }
                            const rawDefault = cfg.defaultBlockId !== null && cfg.defaultBlockId !== undefined
                                ? Number(cfg.defaultBlockId)
                                : null;
                            this.defaultBlockId = (rawDefault !== null && this.isBlockAccessible(rawDefault))
                                ? rawDefault
                                : null;
                            this.blockHotkeys = cfg.blockHotkeys || {};
                            this.blockNames = cfg.blockNames || {};
                        } catch (err) {
                            console.error('Failed to parse OT sheet init config:', err);
                        }
                    }
                    this.rebuildHotkeyMap();

                    if (!this._boundKeydown) {
                        this._boundKeydown = (e) => {
                            const rootEl = this._rootEl;
                            if (!rootEl || !rootEl.isConnected) return;
                            if (rootEl.offsetWidth === 0 && rootEl.offsetHeight === 0) return;
                            this.handleGlobalKeydown(e);
                        };
                        window.addEventListener('keydown', this._boundKeydown, true);
                    }
                },
                syncValidationState(detail) {
                    if (!detail) return;
                    this.canEnterOt = Boolean(detail.canEnterOt);
                    this.accessibleBlockIds = Array.isArray(detail.accessibleBlockIds)
                        ? detail.accessibleBlockIds.map(Number)
                        : [];
                    this.activeBlockId = detail.activeBlockId !== null && detail.activeBlockId !== undefined
                        ? Number(detail.activeBlockId)
                        : null;
                    if (this.activeBlockId !== null && !this.isBlockAccessible(this.activeBlockId)) {
                        this.activeBlockId = this.accessibleBlockIds[0] ?? null;
                    }
                    const rawDefault = detail.defaultBlockId !== null && detail.defaultBlockId !== undefined
                        ? Number(detail.defaultBlockId)
                        : null;
                    this.defaultBlockId = (rawDefault !== null && this.isBlockAccessible(rawDefault))
                        ? rawDefault
                        : null;
                    this.blockHotkeys = detail.blockHotkeys || {};
                    if (!this.canEnterOt) {
                        this.stopEditingHotkeys();
                    }
                    this.rebuildHotkeyMap();
                },
                destroy() {
                    if (this._boundKeydown) {
                        window.removeEventListener('keydown', this._boundKeydown, true);
                        this._boundKeydown = null;
                    }
                    clearTimeout(this.switchedTimer);
                },
                isBlockAccessible(blockId) {
                    return this.accessibleBlockIds.includes(Number(blockId));
                },
                rebuildHotkeyMap() {
                    const map = {};
                    for (const [bId, hk] of Object.entries(this.blockHotkeys || {})) {
                        if (hk && this.isBlockAccessible(bId)) {
                            map[hk] = Number(bId);
                        }
                    }
                    this.comboToBlockId = map;
                },
                selectBlock(blockId, announce = false) {
                    const id = Number(blockId);
                    if (!id || !this.isBlockAccessible(id)) return;
                    if (this.activeBlockId !== id) {
                        this.activeBlockId = id;
                    }
                    if (announce) {
                        const name = this.blockNames[id] || '';
                        this.switchedBanner = name ? `Switched \u2192 Block ${name}` : '';
                        clearTimeout(this.switchedTimer);
                        this.switchedTimer = setTimeout(() => { this.switchedBanner = ''; }, 1400);
                    }
                },
                isDefaultBlock(blockId) {
                    return this.defaultBlockId !== null && Number(this.defaultBlockId) === Number(blockId);
                },
                toggleDefaultBlock(blockId) {
                    const id = Number(blockId);
                    if (!id || !this.isBlockAccessible(id)) return;
                    this.setDefaultBlock(this.isDefaultBlock(id) ? null : id);
                },
                async setDefaultBlock(blockId) {
                    const nextId = (blockId !== null && blockId !== undefined && blockId !== '')
                        ? Number(blockId)
                        : null;
                    if (nextId !== null && !this.isBlockAccessible(nextId)) return;
                    if (this.savingDefaultBlock) return;

                    const prevDefault = this.defaultBlockId;
                    const prevActive = this.activeBlockId;
                    const fallbackId = this.accessibleBlockIds[0] ?? null;

                    this.savingDefaultBlock = true;
                    this.defaultBlockId = nextId;
                    this.activeBlockId = nextId !== null ? nextId : fallbackId;

                    const nextName = nextId !== null ? (this.blockNames[nextId] || '') : '';
                    this.switchedBanner = nextId !== null
                        ? (nextName ? `\u2605 Default \u2192 Block ${nextName}` : '\u2605 Default saved')
                        : 'Default block reset';
                    clearTimeout(this.switchedTimer);
                    this.switchedTimer = setTimeout(() => { this.switchedBanner = ''; }, 1800);

                    try {
                        const res = await this.$wire.saveDefaultBlock(nextId);
                        if (!res || !res.ok) {
                            this.defaultBlockId = prevDefault;
                            this.activeBlockId = prevActive;
                            this.switchedBanner = '';
                            return;
                        }
                        this.defaultBlockId = res.defaultBlockId !== null && res.defaultBlockId !== undefined
                            ? Number(res.defaultBlockId)
                            : null;
                        this.activeBlockId = res.activeBlockId !== null && res.activeBlockId !== undefined
                            ? Number(res.activeBlockId)
                            : null;
                    } catch (_) {
                        this.defaultBlockId = prevDefault;
                        this.activeBlockId = prevActive;
                        this.switchedBanner = '';
                    } finally {
                        this.savingDefaultBlock = false;
                    }
                },
                formatCellHours(val) {
                    const num = Number(val);
                    if (!Number.isFinite(num)) return '0';
                    return num.toFixed(2).replace(/\.?0+$/, '');
                },
                applyOptimisticCellUpdate(inputEl, blockId, hours) {
                    const td = inputEl.closest('td');
                    const displayEl = td?.querySelector('[data-ot-cell-display]');
                    if (displayEl) {
                        let sums = {};
                        try {
                            sums = JSON.parse(displayEl.dataset.blockSums || '{}');
                            if (!sums || typeof sums !== 'object' || Array.isArray(sums)) sums = {};
                        } catch (_) {
                            sums = {};
                        }
                        const blockName = String(this.blockNames[blockId] || '?');
                        sums[blockName] = Number(sums[blockName] || 0) + hours;
                        displayEl.dataset.blockSums = JSON.stringify(sums);

                        const parts = Object.entries(sums).map(([b, sum]) => `${b}${this.formatCellHours(sum)}`);
                        const cellText = parts.join(', ');
                        displayEl.innerHTML = '';
                        const span = document.createElement('span');
                        if (cellText !== '') {
                            span.className = 'font-semibold text-primary-700 dark:text-primary-300';
                            span.textContent = cellText;
                            displayEl.title = `${cellText} (Double-click for details/author)`;
                        } else {
                            span.className = 'text-gray-300 dark:text-gray-700';
                            span.textContent = '—';
                        }
                        displayEl.appendChild(span);
                    }

                    const tr = inputEl.closest('tr[data-emp-code]');
                    if (tr) {
                        const isSpecial = displayEl?.dataset.special === '1';
                        const netEl = tr.querySelector(isSpecial ? 'td[data-ot-special]' : 'td[data-ot-normal]');
                        if (netEl) {
                            const nextNet = Number(netEl.dataset.val || 0) + hours;
                            netEl.dataset.val = String(nextNet);
                            netEl.textContent = nextNet.toFixed(2);
                        }
                        const totalEl = tr.querySelector('td[data-ot-total]');
                        if (totalEl) {
                            const nextTotal = Number(totalEl.dataset.val || 0) + hours;
                            totalEl.dataset.val = String(nextTotal);
                            totalEl.textContent = nextTotal.toFixed(2);
                        }
                    }
                },
                saveCell(el, empCode, dateStr) {
                    const val = (el.value || '').trim();
                    if (val === '') return;
                    const blockId = Number(this.activeBlockId);
                    if (!blockId || !this.isBlockAccessible(blockId)) {
                        el.value = '';
                        return;
                    }
                    const parsed = parseFloat(val);
                    if (!Number.isFinite(parsed) || parsed <= 0) {
                        el.value = '';
                        return;
                    }
                    const hours = Math.min(24.0, parsed);
                    el.value = '';
                    this.applyOptimisticCellUpdate(el, blockId, hours);
                    this.$wire.saveInlineCell(empCode, dateStr, val, blockId)
                        .then((ok) => {
                            if (ok === false) {
                                this.$wire.$refresh();
                            }
                        })
                        .catch(() => {
                            this.$wire.$refresh();
                        });
                },
                handleGridClick(e) {
                    const displayEl = e.target.closest('[data-ot-cell-display]');
                    if (displayEl) {
                        const nextInput = displayEl.nextElementSibling;
                        if (nextInput && !nextInput.disabled) {
                            nextInput.focus();
                        }
                        return;
                    }
                    const adjEl = e.target.closest('[data-ot-adj][data-ot-adj-click="1"]');
                    if (adjEl) {
                        const tr = adjEl.closest('tr[data-emp-code]');
                        if (tr) {
                            this.$wire.openAdjustment(tr.dataset.empCode, tr.dataset.empName || '', adjEl.dataset.otAdj);
                        }
                    }
                },
                handleGridDblClick(e) {
                    const displayEl = e.target.closest('[data-ot-cell-display]');
                    if (displayEl) {
                        const tr = displayEl.closest('tr[data-emp-code]');
                        if (tr) {
                            this.$wire.openCell(tr.dataset.empCode, tr.dataset.empName || '', displayEl.dataset.date);
                        }
                        return;
                    }
                    const adjEl = e.target.closest('[data-ot-adj][data-ot-adj-click="0"]');
                    if (adjEl) {
                        const tr = adjEl.closest('tr[data-emp-code]');
                        if (tr) {
                            this.$wire.openAdjustment(tr.dataset.empCode, tr.dataset.empName || '', adjEl.dataset.otAdj);
                        }
                    }
                },
                handleGridInput(e) {
                    const input = e.target.closest('input[data-ot-cell]');
                    if (!input) return;
                    const sanitized = input.value.replace(/[^0-9.]/g, '').replace(/(\..*)\./g, '$1');
                    if (input.value !== sanitized) {
                        input.value = sanitized;
                    }
                },
                handleGridKeydown(e) {
                    const input = e.target.closest('input[data-ot-cell]');
                    if (!input) return;
                    this.moveCell(e, Number(input.dataset.row), Number(input.dataset.col));
                },
                handleGridChange(e) {
                    const input = e.target.closest('input[data-ot-cell]');
                    if (!input) return;
                    const tr = input.closest('tr[data-emp-code]');
                    if (tr) {
                        this.saveCell(input, tr.dataset.empCode, input.dataset.date);
                    }
                },
                formatHotkey(val) {
                    if (!val) return '';
                    return window.WaldoOtHotkeys ? window.WaldoOtHotkeys.formatLabel(val) : String(val).toUpperCase();
                },
                moveCell(e, row, col) {
                    const dirs = { ArrowRight: [0, 1], ArrowLeft: [0, -1], ArrowDown: [1, 0], ArrowUp: [-1, 0], Enter: [1, 0] };
                    const d = dirs[e.key];
                    if (!d) return;
                    e.preventDefault();
                    const root = this._rootEl || document;
                    const maxRows = root.querySelectorAll('tbody tr[data-emp-code]').length;
                    const maxCols = root.querySelectorAll('thead th[data-ot-day-col]').length || 31;
                    let r = row + d[0];
                    let c = col + d[1];
                    let target = null;
                    while (r >= 0 && r < maxRows && c >= 1 && c <= maxCols) {
                        const candidate = root.querySelector(`input[data-row='${r}'][data-col='${c}']:not(:disabled)`);
                        if (candidate) {
                            target = candidate;
                            break;
                        }
                        r += d[0];
                        c += d[1];
                    }
                    if (target) {
                        target.focus({ preventScroll: true });
                        this.scrollCellIntoView(target);
                        target.select();
                    } else if (e.key === 'Enter' && e.target) {
                        e.target.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                },
                scrollCellIntoView(el) {
                    const scroller = this.$refs.sheetScroller;
                    if (!scroller || !el) return;
                    const cell = el.closest('td') || el;
                    const cellRect = cell.getBoundingClientRect();
                    const scrollerRect = scroller.getBoundingClientRect();
                    const leftSticky = scroller.querySelector('[data-ot-sticky-left]');
                    const rightSticky = scroller.querySelector('[data-ot-sticky-right]');
                    const head = scroller.querySelector('thead');

                    const visibleLeft = leftSticky ? Math.max(scrollerRect.left, leftSticky.getBoundingClientRect().right) : scrollerRect.left;
                    const visibleRight = rightSticky ? Math.min(scrollerRect.right, rightSticky.getBoundingClientRect().left) : scrollerRect.right;
                    const visibleTop = head ? Math.max(scrollerRect.top, head.getBoundingClientRect().bottom) : scrollerRect.top;
                    const visibleBottom = scrollerRect.top + scroller.clientHeight;

                    if (cellRect.left < visibleLeft) {
                        scroller.scrollLeft -= (visibleLeft - cellRect.left + 8);
                    } else if (cellRect.right > visibleRight) {
                        scroller.scrollLeft += (cellRect.right - visibleRight + 8);
                    }

                    if (cellRect.top < visibleTop) {
                        scroller.scrollTop -= (visibleTop - cellRect.top + 6);
                    } else if (cellRect.bottom > visibleBottom) {
                        scroller.scrollTop += (cellRect.bottom - visibleBottom + 6);
                    }
                },
                findBlockForCombo(combo) {
                    if (!combo) return null;
                    const match = this.comboToBlockId[combo];
                    return match !== undefined ? match : null;
                },
                handleGlobalKeydown(e) {
                    if (!this.canEnterOt || e.isComposing) return;

                    if (this.editingHotkeys) {
                        if (this.recordingBlockId === null) {
                            if (e.key === 'Escape') {
                                e.preventDefault();
                                this.stopEditingHotkeys();
                            }
                            return;
                        }

                        e.preventDefault();
                        e.stopPropagation();

                        if (e.key === 'Escape') {
                            this.recordingBlockId = null;
                            return;
                        }

                        if (!window.WaldoOtHotkeys) return;

                        const parsed = window.WaldoOtHotkeys.normalizeEvent(e);
                        if (parsed.isModifierOnly) return;

                        const err = window.WaldoOtHotkeys.validateCombo(parsed);
                        if (err) {
                            this.hotkeyError = err;
                            return;
                        }

                        const conflictId = this.findBlockForCombo(parsed.combo);
                        if (conflictId !== null && conflictId !== Number(this.recordingBlockId)) {
                            const conflictName = this.blockNames[conflictId] || 'another block';
                            this.hotkeyError = `Hotkey [${this.formatHotkey(parsed.combo)}] is already assigned to Block ${conflictName}.`;
                            return;
                        }

                        this.saveRecordedHotkey(this.recordingBlockId, parsed.combo);
                        return;
                    }

                    if (e.repeat) return;

                    const active = document.activeElement;
                    const isGridCell = active && active.hasAttribute && active.hasAttribute('data-ot-cell');
                    const isTextInput = active && !isGridCell && (
                        active.isContentEditable ||
                        active.tagName === 'TEXTAREA' ||
                        active.tagName === 'SELECT' ||
                        (active.tagName === 'INPUT' && !['radio', 'checkbox', 'button', 'submit', 'reset'].includes((active.type || 'text').toLowerCase()))
                    );
                    if (isTextInput) {
                        return;
                    }

                    if (!window.WaldoOtHotkeys) return;

                    const parsed = window.WaldoOtHotkeys.normalizeEvent(e);
                    if (parsed.isModifierOnly || !parsed.combo) return;

                    const targetBlockId = this.findBlockForCombo(parsed.combo);
                    if (targetBlockId === null) return;

                    if (document.querySelector('[data-ot-modal], .fi-modal.fi-modal-open')) {
                        return;
                    }

                    e.preventDefault();
                    e.stopPropagation();
                    this.selectBlock(targetBlockId, true);
                },
                toggleEditingHotkeys() {
                    if (!this.accessibleBlockIds.length) {
                        this.stopEditingHotkeys();
                        return;
                    }
                    this.recordingBlockId = null;
                    this.hotkeyError = '';
                    this.editingHotkeys = !this.editingHotkeys;
                },
                stopEditingHotkeys() {
                    this.recordingBlockId = null;
                    this.hotkeyError = '';
                    this.editingHotkeys = false;
                },
                startRecording(blockId) {
                    if (!this.isBlockAccessible(blockId)) return;
                    this.hotkeyError = '';
                    this.recordingBlockId = blockId;
                },
                async saveRecordedHotkey(blockId, combo) {
                    this.hotkeyError = '';
                    const res = await this.$wire.saveUserHotkey(blockId, combo);
                    if (!res || !res.ok) {
                        this.hotkeyError = res?.error || 'Could not save hotkey.';
                        return;
                    }
                    if (res.hotkey) {
                        this.blockHotkeys[blockId] = res.hotkey;
                    } else {
                        delete this.blockHotkeys[blockId];
                    }
                    this.rebuildHotkeyMap();
                    this.recordingBlockId = null;
                },
            };
        };
    </script>

    <div wire:key="ot-sheet-desktop"
        x-data="waldoOtReportSheet()"
        x-on:ot-validation-updated.window="syncValidationState($event.detail)"
        class="hidden w-full min-w-0 max-w-full lg:flex lg:h-[calc(100vh-17.5rem)] lg:min-h-[26rem] lg:flex-col lg:gap-2.5">
        <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200/90 bg-white/95 p-3 shadow-xs dark:border-white/10 dark:bg-gray-900/95">
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="relative">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                        class="pointer-events-none absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-gray-500">
                        <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                    </svg>
                    <input type="text" wire:model.live.debounce.300ms="search"
                        placeholder="Search code (e.g. 834), name..."
                        class="h-9 w-56 rounded-lg border border-gray-300 bg-white pl-8 pr-3 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-white" />
                </div>

                <select wire:model.live="departmentId"
                    class="h-9 rounded-lg border border-gray-300 bg-white pl-3 pr-9 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-white">
                    <option value="">All Departments</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="blockId"
                    class="h-9 rounded-lg border border-gray-300 bg-white pl-3 pr-9 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-white">
                    <option value="">All Blocks</option>
                    @foreach ($blocks as $block)
                        <option value="{{ $block->id }}">Block {{ $block->name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="otFilter"
                    class="h-9 rounded-lg border border-gray-300 bg-white pl-3 pr-9 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-white">
                    <option value="all">All Employees</option>
                    <option value="with_ot">With OT Only</option>
                    <option value="without_ot">Without OT Only</option>
                </select>

                @php
                    $statusOptions = $this->getEmployeeStatusOptions();
                    $selectedStatusesCount = count($this->employeeStatuses);
                @endphp
                <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
                    <button type="button"
                        x-on:click="open = !open"
                        class="flex h-9 items-center gap-2 rounded-xl border border-gray-300 bg-white px-3 text-[13px] font-medium text-gray-800 shadow-xs transition hover:border-gray-400 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/10 dark:bg-[#0c101c] dark:text-slate-100 dark:hover:border-white/20">
                        <span>
                            @if ($selectedStatusesCount === 0)
                                All Statuses
                            @elseif ($selectedStatusesCount === 1)
                                Status: {{ $this->employeeStatuses[0] }}
                            @else
                                Statuses ({{ $selectedStatusesCount }})
                            @endif
                        </span>
                        @if ($selectedStatusesCount > 0)
                            <span class="inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-primary-500/15 px-1 text-[10px] font-bold text-primary-600 dark:text-primary-400">{{ $selectedStatusesCount }}</span>
                        @endif
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="none" class="h-4 w-4 text-slate-400 transition-transform duration-150" x-bind:class="open ? 'rotate-180' : ''">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.65" d="m6 8 4 4 4-4" />
                        </svg>
                    </button>

                    <div x-show="open"
                        x-cloak
                        x-transition.opacity.duration.120ms
                        class="absolute left-0 z-50 mt-1.5 w-56 rounded-xl border border-gray-200 bg-white p-1.5 shadow-xl dark:border-white/10 dark:bg-[#161e30]">
                        <div class="mb-1 flex items-center justify-between px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                            <span>Employee Status</span>
                            @if ($selectedStatusesCount > 0)
                                <button type="button" wire:click="$set('employeeStatuses', [])"
                                    class="text-primary-600 hover:underline dark:text-primary-400">
                                    Clear
                                </button>
                            @endif
                        </div>
                        <div class="space-y-0.5">
                            @foreach ($statusOptions as $statusOption)
                                <label wire:key="ot-status-opt-{{ Str::slug($statusOption) }}"
                                    class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-orange-50/80 dark:text-gray-200 dark:hover:bg-orange-500/10">
                                    <input type="checkbox"
                                        wire:model.live="employeeStatuses"
                                        value="{{ $statusOption }}"
                                        class="h-3.5 w-3.5 rounded border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-white/20 dark:bg-gray-800" />
                                    <span>{{ $statusOption }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                @if ($this->search !== '' || $this->departmentId !== '' || $this->blockId !== '' || $this->otFilter !== 'all' || ! empty($this->employeeStatuses))
                    <button type="button" wire:click="resetFilters"
                        class="h-9 rounded-lg border border-gray-300 px-3 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-white/15 dark:text-gray-300 dark:hover:bg-white/5">
                        Reset
                    </button>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-4 text-xs text-gray-500 dark:text-gray-400">
                <span class="inline-flex items-center gap-1.5">
                    <span class="inline-block h-3 w-3 rounded bg-amber-100 ring-1 ring-amber-400 dark:bg-amber-900/40"></span>
                    Special OT Day (×2)
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="inline-block h-3 w-3 rounded bg-gray-200 ring-1 ring-gray-300 dark:bg-white/10 dark:ring-white/20"></span>
                    Pre-Joining Date (Disabled)
                </span>
                <span>{{ $isLocked ? ($isHrValidated ? 'OT entries locked by HR validation' : 'OT entries locked by submission deadline').' • Double-click any cell for details' : ($canEnterOt ? ($hasAssignedBlocks ? 'Type hours in bottom box to add • Click top total for details' : 'No OT blocks assigned to you • Double-click any cell for details') : 'Double-click any cell for details') }}</span>
            </div>
        </div>

        @if ($canEnterOt)
            <div wire:ignore style="contain: layout style;" class="shrink-0 rounded-xl border px-3.5 py-2"
                :class="editingHotkeys
                    ? 'border-primary-400 bg-primary-50/40 dark:border-primary-600/70 dark:bg-primary-900/15'
                    : 'border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900'">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400"
                            x-text="editingHotkeys ? 'Assign Hotkeys:' : 'Active Block:'"></span>

                        <div x-show="!editingHotkeys" class="flex flex-wrap items-center gap-2">
                            @foreach ($blocks as $block)
                                @php
                                    $isAllowedBlock = in_array($block->id, $accessibleBlockIds, true);
                                @endphp
                                @if (! $isAllowedBlock)
                                    <div
                                        title="Not assigned to your account"
                                        class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-lg border border-gray-200 bg-gray-100/80 px-2.5 py-1 text-xs font-medium text-gray-400 opacity-50 select-none dark:border-white/5 dark:bg-white/[0.03] dark:text-gray-600">
                                        <input type="radio" name="active_block" value="{{ $block->id }}" disabled
                                            class="h-3.5 w-3.5 border-gray-300 text-primary-600 opacity-50 dark:border-white/20 dark:bg-gray-800" />
                                        <span>{{ $block->name }}</span>
                                    </div>
                                @else
                                    <div
                                        class="inline-flex items-center rounded-lg border text-xs font-medium transition-colors"
                                        :class="Number(activeBlockId) === {{ $block->id }}
                                            ? 'border-primary-500 bg-primary-50 text-primary-700 dark:border-primary-500 dark:bg-primary-900/30 dark:text-primary-300'
                                            : (isDefaultBlock({{ $block->id }})
                                                ? 'border-amber-300 bg-amber-50/70 text-gray-800 hover:bg-amber-50 dark:border-amber-500/40 dark:bg-amber-950/20 dark:text-gray-200'
                                                : 'border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100 dark:border-white/10 dark:bg-white/5 dark:text-gray-300 dark:hover:bg-white/10')">
                                        <label class="inline-flex cursor-pointer items-center gap-1.5 py-1 pl-2.5 pr-1.5">
                                            <input type="radio" name="active_block" value="{{ $block->id }}"
                                                :checked="Number(activeBlockId) === {{ $block->id }}"
                                                x-on:change="selectBlock({{ $block->id }})"
                                                class="h-3.5 w-3.5 border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-white/20 dark:bg-gray-800" />
                                            <span>{{ $block->name }}</span>
                                            <kbd x-show="blockHotkeys[{{ $block->id }}]"
                                                x-text="formatHotkey(blockHotkeys[{{ $block->id }}])"
                                                class="ml-0.5 rounded border border-gray-300 bg-white px-1.5 py-0.5 font-mono text-[10px] font-semibold text-gray-600 shadow-2xs dark:border-white/20 dark:bg-gray-800 dark:text-gray-300"></kbd>
                                        </label>
                                        <button
                                            type="button"
                                            x-on:click.stop="toggleDefaultBlock({{ $block->id }})"
                                            :disabled="savingDefaultBlock"
                                            :title="isDefaultBlock({{ $block->id }}) ? 'Default block (click to clear)' : 'Set {{ $block->name }} as default block'"
                                            :aria-label="isDefaultBlock({{ $block->id }}) ? 'Remove {{ $block->name }} as default block' : 'Set {{ $block->name }} as default block'"
                                            class="inline-flex h-6 w-6 cursor-pointer items-center justify-center rounded-r-md border-l transition-colors disabled:opacity-50"
                                            :class="isDefaultBlock({{ $block->id }})
                                                ? 'border-amber-300/70 text-amber-500 hover:text-amber-600 dark:border-amber-500/30 dark:text-amber-400 dark:hover:text-amber-300'
                                                : 'border-gray-200/80 text-gray-400 hover:text-amber-500 dark:border-white/10 dark:text-gray-500 dark:hover:text-amber-400'">
                                            <svg x-show="isDefaultBlock({{ $block->id }})" x-cloak xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-3.5 w-3.5">
                                                <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd" />
                                            </svg>
                                            <svg x-show="!isDefaultBlock({{ $block->id }})" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="h-3.5 w-3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
                                            </svg>
                                        </button>
                                    </div>
                                @endif
                            @endforeach

                            @if (! $hasAssignedBlocks)
                                <span class="rounded-md bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">
                                    No OT blocks assigned to your account
                                </span>
                            @endif
                        </div>

                        <div x-show="editingHotkeys" x-cloak class="flex flex-wrap items-center gap-2">
                            @foreach ($blocks as $block)
                                @php
                                    $isAllowedBlock = in_array($block->id, $accessibleBlockIds, true);
                                @endphp
                                @if ($isAllowedBlock)
                                    <div class="inline-flex items-center gap-1 rounded-lg border border-gray-300 bg-white p-0.5 pl-2.5 dark:border-white/15 dark:bg-gray-800">
                                        <span class="text-xs font-semibold text-gray-800 dark:text-gray-200">{{ $block->name }}</span>
                                        <button type="button"
                                            x-on:click="startRecording({{ $block->id }})"
                                            class="rounded-md px-2 py-0.5 text-[11px] font-medium transition focus:outline-none"
                                            :class="Number(recordingBlockId) === {{ $block->id }}
                                                ? 'animate-pulse bg-primary-600 text-white'
                                                : (blockHotkeys[{{ $block->id }}]
                                                    ? 'bg-primary-100 font-mono font-bold text-primary-800 hover:bg-primary-200 dark:bg-primary-900/50 dark:text-primary-200'
                                                    : 'bg-gray-100 text-gray-500 hover:bg-gray-200 dark:bg-white/10 dark:text-gray-400')">
                                            <span x-show="Number(recordingBlockId) === {{ $block->id }}">Press key...</span>
                                            <span x-show="Number(recordingBlockId) !== {{ $block->id }} && blockHotkeys[{{ $block->id }}]"
                                                x-text="formatHotkey(blockHotkeys[{{ $block->id }}])"></span>
                                            <span x-show="Number(recordingBlockId) !== {{ $block->id }} && !blockHotkeys[{{ $block->id }}]">Record</span>
                                        </button>
                                        <button type="button"
                                            x-show="blockHotkeys[{{ $block->id }}]"
                                            x-on:click="saveRecordedHotkey({{ $block->id }}, null)"
                                            title="Clear hotkey"
                                            class="rounded px-1.5 py-0.5 text-[11px] text-gray-400 hover:bg-danger-50 hover:text-danger-600 dark:hover:bg-danger-900/30 dark:hover:text-danger-400">
                                            ✕
                                        </button>
                                    </div>
                                @else
                                    <div title="Not assigned to your account"
                                        class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-lg border border-gray-200 bg-gray-100/80 px-2.5 py-1 text-xs font-medium text-gray-400 opacity-50 select-none dark:border-white/5 dark:bg-white/[0.03] dark:text-gray-600">
                                        <span>{{ $block->name }}</span>
                                        <span class="text-[10px]">Locked</span>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div class="relative flex items-center gap-2">
                        <span x-text="switchedBanner"
                            :class="(switchedBanner && !editingHotkeys) ? 'opacity-100 visible' : 'opacity-0 invisible'"
                            class="pointer-events-none absolute right-full mr-2 whitespace-nowrap select-none rounded-full bg-primary-100 px-2.5 py-0.5 text-[11px] font-semibold text-primary-800 dark:bg-primary-900/40 dark:text-primary-300">
                        </span>
                        <span x-show="editingHotkeys" x-cloak class="text-[11px] text-gray-500 dark:text-gray-400">
                            Click any block button to record &bull; Esc cancels
                        </span>
                        @if ($hasAssignedBlocks)
                            <div x-show="!editingHotkeys" class="inline-flex items-center gap-1.5">
                                <select
                                    aria-label="Default OT Block"
                                    x-bind:value="defaultBlockId !== null ? String(defaultBlockId) : ''"
                                    x-on:change="setDefaultBlock($event.target.value ? Number($event.target.value) : null)"
                                    :disabled="savingDefaultBlock"
                                    title="Choose your default block when opening OT sheets"
                                    class="h-7 rounded-lg border border-gray-300 bg-gray-50 px-2 text-xs font-medium text-gray-700 focus:border-primary-500 focus:outline-none disabled:opacity-50 dark:border-white/15 dark:bg-white/5 dark:text-gray-200"
                                >
                                    <option value="" :selected="defaultBlockId === null">Default: Auto (First)</option>
                                    @foreach ($accessibleBlocks as $accBlock)
                                        <option value="{{ $accBlock->id }}" :selected="Number(defaultBlockId) === {{ $accBlock->id }}">
                                            Default: {{ $accBlock->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <button
                                    type="button"
                                    x-show="defaultBlockId !== null"
                                    x-cloak
                                    x-on:click="setDefaultBlock(null)"
                                    :disabled="savingDefaultBlock"
                                    title="Reset default block preference"
                                    class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-lg border border-gray-300 bg-gray-50 px-2 text-xs font-medium text-gray-600 transition hover:border-danger-400 hover:bg-danger-50 hover:text-danger-600 disabled:opacity-50 dark:border-white/15 dark:bg-white/5 dark:text-gray-300 dark:hover:border-danger-500/40 dark:hover:bg-danger-900/30 dark:hover:text-danger-300"
                                >
                                    <span>Reset</span>
                                </button>
                            </div>
                        @endif
                        <button type="button" x-on:click="toggleEditingHotkeys()"
                            @disabled(! $hasAssignedBlocks)
                            class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-medium transition disabled:cursor-not-allowed disabled:opacity-45"
                            :class="editingHotkeys
                                ? 'border-primary-600 bg-primary-600 text-white hover:bg-primary-500'
                                : 'border-gray-300 bg-gray-50 text-gray-700 hover:bg-gray-100 dark:border-white/15 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10'">
                            <svg x-show="!editingHotkeys" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-3.5 w-3.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m3.75 13.5 10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z" />
                            </svg>
                            <span x-text="editingHotkeys ? 'Done' : 'Assign Hotkeys'"></span>
                        </button>
                    </div>
                </div>

                <p x-show="editingHotkeys && hotkeyError" x-text="hotkeyError" x-cloak
                    class="mt-1.5 text-xs font-medium text-danger-600 dark:text-danger-400"></p>
            </div>
        @endif

        @php
            $stickyEdgeRightClass = 'sticky right-[318px] w-[82px] min-w-[82px] max-w-[82px] whitespace-nowrap [box-shadow:inset_2px_0_0_#cbd5e1,-4px_0_8px_-4px_rgba(0,0,0,0.12)] dark:[box-shadow:inset_2px_0_0_rgba(255,255,255,0.16),-6px_0_12px_-4px_rgba(0,0,0,0.45)]';
            $stickyColBorderClass = 'whitespace-nowrap [box-shadow:inset_1px_0_0_#e5e7eb] dark:[box-shadow:inset_1px_0_0_rgba(255,255,255,0.1)]';
            $stickyNormalNetClass = 'sticky right-[236px] w-[82px] min-w-[82px] max-w-[82px] '.$stickyColBorderClass;
            $stickySpecialAdjClass = 'sticky right-[154px] w-[82px] min-w-[82px] max-w-[82px] '.$stickyColBorderClass;
            $stickySpecialNetClass = 'sticky right-[72px] w-[82px] min-w-[82px] max-w-[82px] '.$stickyColBorderClass;
            $stickyTotalClass = 'sticky right-0 w-[72px] min-w-[72px] max-w-[72px] '.$stickyColBorderClass;
        @endphp

        <div x-ref="sheetScroller" style="contain: layout style;" class="min-h-0 w-full min-w-0 max-w-full flex-1 overflow-auto rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
            <table class="w-max min-w-full border-collapse text-xs">
                <thead class="sticky top-0 z-30">
                    <tr class="border-b border-gray-200 bg-gray-50 dark:border-white/10 dark:bg-gray-800">
                        <th class="sticky left-0 z-40 min-w-[90px] border-r border-gray-200 bg-slate-100 px-2.5 py-2 text-left font-semibold text-slate-800 dark:border-white/10 dark:bg-slate-800 dark:text-slate-100">Code</th>
                        <th data-ot-sticky-left class="sticky left-[90px] z-40 min-w-[160px] border-r border-gray-200 bg-slate-100 px-2.5 py-2 text-left font-semibold text-slate-800 dark:border-white/10 dark:bg-slate-800 dark:text-slate-100">Name</th>
                        <th class="min-w-[120px] border-r border-gray-200 bg-slate-100 px-2.5 py-2 text-left font-semibold text-slate-800 dark:border-white/10 dark:bg-slate-800 dark:text-slate-100">Department</th>
                        @for ($d = 1; $d <= $daysInMonth; $d++)
                            @php
                                $dayMeta = $daysMeta[$d];
                            @endphp
                            <th data-ot-day-col="{{ $d }}" class="min-w-[52px] border-r border-gray-200 px-1 py-1.5 text-center font-semibold dark:border-white/10 {{ $dayMeta['thClass'] }}">
                                @if ($dayMeta['monthShort'])
                                    <span class="block text-[8.5px] font-bold uppercase tracking-wider opacity-80">{{ $dayMeta['monthShort'] }}</span>
                                @endif
                                <span class="block leading-tight">{{ $dayMeta['padded'] }}</span>
                                <span class="block text-[9.5px] font-normal opacity-75">{{ $dayMeta['weekday'] }}</span>
                                @if ($dayMeta['isSpecial'])
                                    <span class="block text-[9px] font-bold">×2</span>
                                @endif
                            </th>
                        @endfor
                        <th data-ot-sticky-right class="{{ $stickyEdgeRightClass }} z-40 border-r border-gray-200 bg-blue-50 px-2 py-2 text-right font-semibold text-blue-900 dark:border-white/10 dark:bg-blue-950 dark:text-blue-200">Normal Adj.</th>
                        <th class="{{ $stickyNormalNetClass }} z-40 border-r border-gray-200 bg-blue-100 px-2 py-2 text-right font-semibold text-blue-900 dark:border-white/10 dark:bg-[#15284c] dark:text-blue-100">Normal (×1.5)</th>
                        <th class="{{ $stickySpecialAdjClass }} z-40 border-r border-gray-200 bg-amber-50 px-2 py-2 text-right font-semibold text-amber-900 dark:border-white/10 dark:bg-amber-950 dark:text-amber-200">Special Adj.</th>
                        <th class="{{ $stickySpecialNetClass }} z-40 border-r border-gray-200 bg-amber-100 px-2 py-2 text-right font-semibold text-amber-900 dark:border-white/10 dark:bg-[#49220e] dark:text-amber-100">Special (×2)</th>
                        <th class="{{ $stickyTotalClass }} z-40 bg-gray-100 px-2 py-2 text-right font-bold dark:bg-gray-800">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5"
                    style="contain: layout style;"
                    x-on:click="handleGridClick($event)"
                    x-on:dblclick="handleGridDblClick($event)"
                    x-on:input="handleGridInput($event)"
                    x-on:keydown="handleGridKeydown($event)"
                    x-on:change="handleGridChange($event)">
                    @foreach ($employees as $rowIndex => $emp)
                        @php
                            $empEntries = $entriesMap[$emp->employee_code] ?? ['normal' => 0.0, 'special' => 0.0, 'days' => []];
                            $normalTotal = $empEntries['normal'];
                            $specialTotal = $empEntries['special'];
                            $empDays = $empEntries['days'];
                            $adj = $adjustmentsMap[$emp->employee_code] ?? ['normal' => 0.0, 'special' => 0.0, 'normal_count' => 0, 'special_count' => 0];
                            $netNormal = $normalTotal + $adj['normal'];
                            $netSpecial = $specialTotal + $adj['special'];
                            $grandTotal = $netNormal + $netSpecial;
                            $normalCount = $adj['normal_count'];
                            $specialCount = $adj['special_count'];
                            $empJoinDate = $emp->getJoinDate();
                            $hasNoJoinDate = $empJoinDate === null;
                            $joinedDuringOrAfterMonth = $empJoinDate !== null && $empJoinDate->gt($monthStartDay);
                            $joinedAfterEntireMonth = $empJoinDate !== null && $empJoinDate->gt($monthEndDay);
                            $joinBadgeText = $empJoinDate
                                ? ($empJoinDate->year === (int) $this->record->year
                                    ? $empJoinDate->format('d M')
                                    : $empJoinDate->format('d M Y'))
                                : null;
                        @endphp
                        <tr wire:key="emp-{{ $emp->employee_code }}"
                            data-emp-code="{{ $emp->employee_code }}"
                            data-emp-name="{{ $emp->name }}"
                            class="hover:bg-gray-50/70 dark:hover:bg-white/5">
                            <td class="sticky left-0 z-10 border-r border-gray-200 bg-slate-50 px-2.5 py-1.5 font-mono text-slate-800 dark:border-white/10 dark:bg-slate-800/80 dark:text-slate-200">{{ $emp->employee_code }}</td>
                            <td class="sticky left-[90px] z-10 border-r border-gray-200 bg-slate-50 px-2.5 py-1.5 font-medium text-slate-900 dark:border-white/10 dark:bg-slate-800/80 dark:text-white">
                                <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                                    <span>{{ $emp->name }}</span>
                                    @if ($hasNoJoinDate)
                                        <span title="No Joining Date recorded on this employee"
                                            class="inline-flex items-center rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 ring-1 ring-rose-300/70 dark:bg-rose-900/40 dark:text-rose-300 dark:ring-rose-500/30">
                                            No Join Date
                                        </span>
                                    @elseif ($joinedDuringOrAfterMonth)
                                        <span title="Joined {{ $empJoinDate->format('d M, Y') }}{{ $joinedAfterEntireMonth ? ' (after this report month)' : '' }}"
                                            class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold ring-1 {{ $joinedAfterEntireMonth
                                                ? 'bg-slate-200/80 text-slate-700 ring-slate-300/80 dark:bg-white/10 dark:text-slate-300 dark:ring-white/15'
                                                : 'bg-sky-100 text-sky-800 ring-sky-300/70 dark:bg-sky-900/40 dark:text-sky-200 dark:ring-sky-500/30' }}">
                                            Joined {{ $joinBadgeText }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="border-r border-gray-200 bg-slate-50/70 px-2.5 py-1.5 text-slate-700 dark:border-white/10 dark:bg-slate-800/50 dark:text-slate-300">{{ $emp->department?->name ?? '—' }}</td>
                            @for ($d = 1; $d <= $daysInMonth; $d++)
                                @php
                                    $dateStr = $daysMeta[$d]['dateStr'];
                                    $cellBlocks = $empDays[$dateStr] ?? null;
                                    $cellDisplay = '';
                                    if ($cellBlocks !== null) {
                                        $parts = [];
                                        foreach ($cellBlocks as $bName => $sum) {
                                            $parts[] = $bName.rtrim(rtrim(number_format((float) $sum, 2), '0'), '.');
                                        }
                                        $cellDisplay = implode(', ', $parts);
                                    }
                                    $cellDateObj = $daysMeta[$d]['dateObj'];
                                    $isPreJoinCell = $hasNoJoinDate || $cellDateObj->lt($empJoinDate);
                                    $isDisabledByJoinDate = $isPreJoinCell && ! $isSuperAdmin;
                                    $joinTooltipReason = $hasNoJoinDate
                                        ? 'No Joining Date recorded'
                                        : 'Joined '.$empJoinDate->format('d M, Y');
                                    $tdBg = $isDisabledByJoinDate
                                        ? 'bg-gray-100/95 dark:bg-white/[0.025]'
                                        : (($isPreJoinCell && $isSuperAdmin)
                                            ? 'bg-slate-100/70 dark:bg-white/[0.02]'
                                            : $daysMeta[$d]['tdClass']);
                                    $displayTitle = $cellDisplay !== ''
                                        ? $cellDisplay.($isDisabledByJoinDate
                                            ? " (Disabled before joining date • {$joinTooltipReason} • Double-click for details)"
                                            : ' (Double-click for details/author)')
                                        : ($isDisabledByJoinDate
                                            ? "OT disabled: {$joinTooltipReason}"
                                            : ($canEnterOt && $hasAssignedBlocks
                                                ? ($isPreJoinCell && $isSuperAdmin
                                                    ? "Pre-joining date ({$joinTooltipReason}) • super_admin bypass enabled"
                                                    : 'Click to enter hours • Double-click for details')
                                                : 'Double-click for details'));
                                @endphp
                                <td class="border-r border-gray-200 p-0 text-center {{ $canEnterOt ? 'align-top' : 'align-middle' }} dark:border-white/10 {{ $tdBg }}">
                                    <div data-ot-cell-display
                                        data-date="{{ $dateStr }}"
                                        data-special="{{ $daysMeta[$d]['isSpecial'] ? '1' : '0' }}"
                                        data-block-sums='@json($cellBlocks ?? [])'
                                        title="{{ $displayTitle }}"
                                        class="cursor-pointer {{ $canEnterOt ? 'border-b border-dashed border-gray-200/70 px-1 py-1 text-[11px] dark:border-white/[0.06]' : 'flex h-full min-h-[2.25rem] w-full items-center justify-center px-1.5 py-2 text-xs' }} leading-tight transition-colors {{ $isDisabledByJoinDate ? 'opacity-65 hover:bg-gray-200/50 dark:hover:bg-white/[0.04]' : 'hover:bg-gray-100/80 dark:hover:bg-white/[0.06]' }}">
                                        @if ($cellDisplay !== '')
                                            <span class="font-semibold text-primary-700 dark:text-primary-300">{{ $cellDisplay }}</span>
                                        @else
                                            <span class="text-gray-300 dark:text-gray-700">&mdash;</span>
                                        @endif
                                    </div>
                                    @if ($canEnterOt)
                                        @if (! $hasAssignedBlocks)
                                            <input type="text"
                                                data-ot-cell
                                                disabled
                                                placeholder="—"
                                                title="No OT blocks assigned to your account"
                                                class="h-6 w-full cursor-not-allowed border-0 bg-gray-100/60 px-1 text-center text-[11px] text-gray-400 dark:bg-white/[0.02] dark:text-gray-600" />
                                        @elseif ($isDisabledByJoinDate)
                                            <input type="text"
                                                data-ot-cell
                                                data-ot-prejoin="1"
                                                disabled
                                                placeholder="—"
                                                title="OT disabled: {{ $joinTooltipReason }}"
                                                class="h-6 w-full cursor-not-allowed border-0 bg-transparent px-1 text-center text-[11px] font-medium text-gray-400/80 placeholder-gray-400/70 dark:text-gray-600 dark:placeholder-gray-600/80" />
                                        @else
                                            <input type="text"
                                                inputmode="decimal"
                                                data-ot-cell
                                                data-row="{{ $rowIndex }}"
                                                data-col="{{ $d }}"
                                                data-date="{{ $dateStr }}"
                                                @if ($isPreJoinCell && $isSuperAdmin)
                                                    title="Pre-joining date ({{ $joinTooltipReason }}) • super_admin bypass enabled"
                                                @endif
                                                placeholder="+"
                                                class="h-6 w-full border-0 bg-transparent px-1 text-center text-[11px] font-medium text-gray-900 placeholder-gray-300/80 focus:bg-primary-50/90 focus:outline-none focus:ring-1 focus:ring-inset focus:ring-primary-500 dark:text-white dark:placeholder-gray-600/70 dark:focus:bg-primary-900/25" />
                                        @endif
                                    @endif
                                </td>
                            @endfor
                            <td data-ot-adj="normal"
                                data-ot-adj-click="{{ $canEnterOt ? '1' : '0' }}"
                                title="{{ $normalCount ? "{$normalCount} Normal OT adjustment(s) • ".($canEnterOt ? 'Click to add/manage' : 'Double-click to view') : ($canEnterOt ? 'Click to add Normal OT adjustment' : 'No Normal OT adjustments') }}"
                                class="{{ $stickyEdgeRightClass }} z-10 cursor-pointer border-r border-gray-200 bg-[#f6faff] px-2 py-1.5 text-right font-medium hover:bg-blue-100 dark:border-white/10 dark:bg-[#131b2c] dark:hover:bg-blue-950 {{ $adj['normal'] != 0 ? 'text-blue-700 dark:text-blue-300' : 'text-gray-400' }}">
                                {{ $adj['normal'] != 0 ? ($adj['normal'] > 0 ? '+' : '').number_format($adj['normal'], 2) : '0.00' }}
                                @if ($normalCount > 0)
                                    <span class="ml-0.5 text-[9.5px] opacity-75">({{ $normalCount }})</span>
                                @endif
                            </td>
                            <td data-ot-normal data-val="{{ $netNormal }}" class="{{ $stickyNormalNetClass }} z-10 border-r border-gray-200 bg-[#eff6ff] px-2 py-1.5 text-right font-medium dark:border-white/10 dark:bg-[#152036]">{{ number_format($netNormal, 2) }}</td>
                            <td data-ot-adj="special"
                                data-ot-adj-click="{{ $canEnterOt ? '1' : '0' }}"
                                title="{{ $specialCount ? "{$specialCount} Special OT adjustment(s) • ".($canEnterOt ? 'Click to add/manage' : 'Double-click to view') : ($canEnterOt ? 'Click to add Special OT adjustment' : 'No Special OT adjustments') }}"
                                class="{{ $stickySpecialAdjClass }} z-10 cursor-pointer border-r border-gray-200 bg-[#fffcf5] px-2 py-1.5 text-right font-medium hover:bg-amber-100 dark:border-white/10 dark:bg-[#1a1817] dark:hover:bg-amber-950 {{ $adj['special'] != 0 ? 'text-amber-700 dark:text-amber-300' : 'text-gray-400' }}">
                                {{ $adj['special'] != 0 ? ($adj['special'] > 0 ? '+' : '').number_format($adj['special'], 2) : '0.00' }}
                                @if ($specialCount > 0)
                                    <span class="ml-0.5 text-[9.5px] opacity-75">({{ $specialCount }})</span>
                                @endif
                            </td>
                            <td data-ot-special data-val="{{ $netSpecial }}" class="{{ $stickySpecialNetClass }} z-10 border-r border-gray-200 bg-[#fffbeb] px-2 py-1.5 text-right font-medium text-amber-700 dark:border-white/10 dark:bg-[#221c15] dark:text-amber-300">{{ number_format($netSpecial, 2) }}</td>
                            <td data-ot-total data-val="{{ $grandTotal }}" class="{{ $stickyTotalClass }} z-10 bg-gray-50 px-2 py-1.5 text-right font-bold dark:bg-[#18202f]">{{ number_format($grandTotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs text-gray-600 dark:border-white/10 dark:bg-gray-900 dark:text-gray-300">
            <div class="flex items-center gap-3">
                <span>Showing page <strong>{{ $this->page }}</strong> of <strong>{{ $totalPages }}</strong> ({{ number_format($totalEmployees) }} employees)</span>
                <label class="flex items-center gap-1.5 text-gray-500 dark:text-gray-400">
                    <span>Rows:</span>
                    <select wire:model.live="perPage"
                        class="rounded-md border border-gray-300 bg-white px-2 py-0.5 text-xs font-medium text-gray-700 focus:border-primary-500 focus:outline-none dark:border-white/10 dark:bg-gray-800 dark:text-gray-200">
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </label>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" wire:click="previousPage" @disabled($this->page <= 1)
                    class="rounded-lg border border-gray-300 px-3 py-1 font-medium hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-white/10 dark:hover:bg-white/5">
                    Previous
                </button>
                <button type="button" wire:click="nextPage" @disabled($this->page >= $totalPages)
                    class="rounded-lg border border-gray-300 px-3 py-1 font-medium hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-white/10 dark:hover:bg-white/5">
                    Next
                </button>
            </div>
        </div>
    </div>

    @if ($editingEmployeeCode && $editingDate)
        @php
            $cellEntries = $this->getEditingCellEntries();
            $isSpecialDay = isset($specialDaysSet[$editingDate]);
            $cellDateCarbon = \Carbon\Carbon::parse($editingDate);
            $dateLabel = $cellDateCarbon->format('D, d M Y');
            $cellEmployee = $this->findEmployeeForOt($editingEmployeeCode);
            $cellPreJoinReason = $cellEmployee?->getOtPreJoiningReason($cellDateCarbon);
            $cellBlockedByJoinDate = $cellPreJoinReason !== null && ! $isSuperAdmin;
            $canAddToCell = $canEnterOt && $hasAssignedBlocks && ! $cellBlockedByJoinDate;
        @endphp
        <div wire:key="ot-cell-modal" data-ot-modal class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-white/10 dark:bg-gray-900">
                <div class="flex items-start justify-between border-b border-gray-200 bg-gray-50 px-5 py-4 dark:border-white/10 dark:bg-gray-800/60">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="rounded bg-gray-200 px-2 py-0.5 font-mono text-xs font-semibold text-gray-800 dark:bg-white/10 dark:text-gray-200">{{ $editingEmployeeCode }}</span>
                            <h3 class="text-base font-semibold text-gray-900 dark:text-white">{{ $editingEmployeeName }}</h3>
                        </div>
                        <div class="mt-1.5 flex items-center gap-2 text-xs">
                            <span class="text-gray-500 dark:text-gray-400">{{ $dateLabel }}</span>
                            @if ($isSpecialDay)
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 font-medium text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">Special OT (×2)</span>
                            @else
                                <span class="rounded-full bg-blue-100 px-2 py-0.5 font-medium text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">Normal OT (×1.5)</span>
                            @endif
                        </div>
                    </div>
                    <button type="button" wire:click="closeCell" class="rounded-lg p-1 text-gray-400 hover:bg-gray-200 hover:text-gray-700 dark:hover:bg-white/10 dark:hover:text-white">✕</button>
                </div>

                <div class="space-y-4 p-5">
                    @if (count($cellEntries) > 0)
                        <div class="space-y-2">
                            <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Logged Entries</div>
                            @foreach ($cellEntries as $item)
                                <div wire:key="cell-entry-{{ $item['id'] }}"
                                    class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50/70 px-3.5 py-2.5 text-sm dark:border-white/10 dark:bg-white/5">
                                    <div>
                                        <div class="flex items-center gap-2.5">
                                            <span class="rounded-md bg-primary-100 px-2 py-0.5 text-xs font-semibold text-primary-800 dark:bg-primary-900/40 dark:text-primary-300">Block {{ $item['block'] }}</span>
                                            <span class="font-semibold text-gray-900 dark:text-white">{{ number_format($item['hours'], 2) }} hrs</span>
                                        </div>
                                        <div class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                            by {{ $item['created_by_name'] }} &bull; {{ $item['created_at'] }}
                                        </div>
                                    </div>
                                    @if ($item['can_remove'])
                                        @include('filament.resources.overtime-reports.pages.partials.confirm-remove-button', [
                                            'method' => 'deleteCellEntry',
                                            'recordId' => $item['id'],
                                        ])
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @elseif (! $canEnterOt)
                        <p class="text-sm text-gray-500 dark:text-gray-400">No OT entries logged for this day.</p>
                    @endif

                    @if ($isLocked)
                        <div class="rounded-lg border border-amber-200 bg-amber-50/70 px-3 py-2 text-xs text-amber-900 dark:border-amber-500/30 dark:bg-amber-950/20 dark:text-amber-200">
                            OT entries are locked following HR validation ({{ $report->hrValidator?->name ?? 'System' }}).
                        </div>
                    @elseif ($cellBlockedByJoinDate)
                        <div class="rounded-lg border border-rose-200 bg-rose-50/70 px-3 py-2 text-xs text-rose-900 dark:border-rose-500/30 dark:bg-rose-950/20 dark:text-rose-200">
                            {{ $cellPreJoinReason }}
                        </div>
                    @endif

                    @if ($canAddToCell)
                        @if ($cellPreJoinReason !== null && $isSuperAdmin)
                            <div class="rounded-lg border border-sky-200 bg-sky-50/70 px-3 py-2 text-xs text-sky-900 dark:border-sky-500/30 dark:bg-sky-950/20 dark:text-sky-200">
                                {{ $cellPreJoinReason }} (super_admin bypass enabled)
                            </div>
                        @endif
                        <div class="rounded-xl border border-gray-200 bg-gray-50/40 p-4 dark:border-white/10 dark:bg-white/[0.02]">
                            <div class="mb-3 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Add OT Entry</div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="mb-1.5 block text-xs font-medium text-gray-600 dark:text-gray-300">Block</label>
                                    <select wire:model="newBlockId"
                                        class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-white">
                                        @foreach ($accessibleBlocks as $block)
                                            <option value="{{ $block->id }}">{{ $block->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-medium text-gray-600 dark:text-gray-300">Hours</label>
                                    <input type="number" step="0.5" min="0.5" max="24" wire:model="newHours" wire:keydown.enter="addCellEntry" placeholder="e.g. 4"
                                        class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-white" />
                                </div>
                            </div>
                        </div>
                    @elseif ($canEnterOt && ! $hasAssignedBlocks && ! $cellBlockedByJoinDate)
                        <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3 text-xs font-medium text-amber-800 dark:border-amber-800/60 dark:bg-amber-900/20 dark:text-amber-300">
                            No OT blocks are assigned to your account. Contact an administrator to assign OT blocks before adding entries.
                        </div>
                    @endif
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-gray-200 bg-gray-50 px-5 py-3 dark:border-white/10 dark:bg-gray-800/60">
                    <button type="button" wire:click="closeCell"
                        class="rounded-lg border border-gray-300 bg-white px-4 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-white/10">
                        {{ $canAddToCell ? 'Done' : 'Close' }}
                    </button>
                    @if ($canAddToCell)
                        <button type="button" wire:click="addCellEntry"
                            class="rounded-lg bg-primary-600 px-4 py-1.5 text-sm font-semibold text-white shadow-sm hover:bg-primary-500">
                            Add Entry
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @if ($adjEmployeeCode && $adjType)
        @php
            $adjModalEntries = $this->getAdjustmentModalEntries();
            $isSpecialAdj = $adjType === 'special';
            $adjEmployee = $this->findEmployeeForOt($adjEmployeeCode);
            $adjJoinDate = $adjEmployee?->getJoinDate();
            $adjBlockedNoJoinDate = $adjJoinDate === null && ! $isSuperAdmin;
            $canAddAdjustment = $canEnterOt && ! $adjBlockedNoJoinDate;
        @endphp
        <div wire:key="ot-adj-modal" data-ot-modal class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
            <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-white/10 dark:bg-gray-900">
                <div class="flex items-start justify-between border-b border-gray-200 bg-gray-50 px-5 py-4 dark:border-white/10 dark:bg-gray-800/60">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="rounded bg-gray-200 px-2 py-0.5 font-mono text-xs font-semibold text-gray-800 dark:bg-white/10 dark:text-gray-200">{{ $adjEmployeeCode }}</span>
                            <h3 class="text-base font-semibold text-gray-900 dark:text-white">{{ $adjEmployeeName }}</h3>
                        </div>
                        <div class="mt-1.5 flex items-center gap-2 text-xs">
                            @if ($isSpecialAdj)
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 font-medium text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">Special OT Adjustments (×2)</span>
                            @else
                                <span class="rounded-full bg-blue-100 px-2.5 py-0.5 font-medium text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">Normal OT Adjustments (×1.5)</span>
                            @endif
                        </div>
                    </div>
                    <button type="button" wire:click="closeAdjustment" class="rounded-lg p-1 text-gray-400 hover:bg-gray-200 hover:text-gray-700 dark:hover:bg-white/10 dark:hover:text-white">✕</button>
                </div>

                <div class="max-h-[70vh] space-y-4 overflow-y-auto p-5">
                    @if (count($adjModalEntries) > 0)
                        <div class="space-y-2">
                            <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Logged Adjustments</div>
                            @foreach ($adjModalEntries as $entry)
                                <div wire:key="adj-entry-{{ $entry['id'] }}"
                                    class="flex items-start justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50/70 px-3.5 py-2.5 text-sm dark:border-white/10 dark:bg-white/5">
                                    <div class="space-y-0.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-semibold {{ $entry['hours'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-danger-600 dark:text-danger-400' }}">
                                                {{ $entry['hours'] > 0 ? '+' : '' }}{{ number_format($entry['hours'], 2) }} hrs
                                            </span>
                                            @if ($entry['date'])
                                                <span class="rounded bg-gray-200/80 px-1.5 py-0.5 text-[11px] font-medium text-gray-700 dark:bg-white/10 dark:text-gray-200">
                                                    For: {{ $entry['date'] }}
                                                </span>
                                            @else
                                                <span class="rounded bg-slate-200/70 px-1.5 py-0.5 text-[11px] font-medium text-slate-600 dark:bg-white/10 dark:text-gray-300">
                                                    No Date
                                                </span>
                                            @endif
                                            @if ($entry['block'])
                                                <span class="rounded bg-primary-100 px-1.5 py-0.5 text-[11px] font-semibold text-primary-800 dark:bg-primary-900/40 dark:text-primary-300">
                                                    Block {{ $entry['block'] }}
                                                </span>
                                            @endif
                                        </div>
                                        @if ($entry['remarks'] !== '')
                                            <p class="text-xs text-gray-600 dark:text-gray-300">{{ $entry['remarks'] }}</p>
                                        @endif
                                        <div class="text-[11px] text-gray-500 dark:text-gray-400">
                                            by {{ $entry['created_by_name'] }} &bull; {{ $entry['created_at'] }}
                                        </div>
                                    </div>
                                    @if ($entry['can_remove'])
                                        @include('filament.resources.overtime-reports.pages.partials.confirm-remove-button', [
                                            'method' => 'deleteAdjustmentEntry',
                                            'recordId' => $entry['id'],
                                        ])
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @elseif (! $canEnterOt)
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            No {{ $isSpecialAdj ? 'Special OT' : 'Normal OT' }} adjustments logged for this employee.
                        </p>
                    @endif

                    @if ($isLocked)
                        <div class="rounded-lg border border-amber-200 bg-amber-50/70 px-3 py-2 text-xs text-amber-900 dark:border-amber-500/30 dark:bg-amber-950/20 dark:text-amber-200">
                            OT adjustments are locked following HR validation ({{ $report->hrValidator?->name ?? 'System' }}).
                        </div>
                    @elseif ($adjBlockedNoJoinDate)
                        <div class="rounded-lg border border-rose-200 bg-rose-50/70 px-3 py-2 text-xs text-rose-900 dark:border-rose-500/30 dark:bg-rose-950/20 dark:text-rose-200">
                            No Joining Date is recorded for this employee. Set a Joining Date before recording OT adjustments.
                        </div>
                    @endif

                    @if ($canAddAdjustment)
                        <div
                            wire:key="ot-adj-form-{{ $adjEmployeeCode }}-{{ $adjType }}"
                            x-data="{ includeDate: $wire.entangle('adjIncludeDate') }"
                            class="rounded-xl border border-gray-200 bg-gray-50/40 p-4 dark:border-white/10 dark:bg-white/[0.02]"
                        >
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    Add {{ $isSpecialAdj ? 'Special OT (×2)' : 'Normal OT (×1.5)' }} Adjustment
                                </span>
                                @if ($adjJoinDate)
                                    <span class="text-[11px] font-medium {{ $isSuperAdmin ? 'text-sky-600 dark:text-sky-400' : 'text-gray-500 dark:text-gray-400' }}">
                                        Joined {{ $adjJoinDate->format('d M, Y') }}@if ($isSuperAdmin) (super_admin bypass)@else<span x-show="includeDate" x-cloak> • earlier dates disabled</span>@endif
                                    </span>
                                @elseif ($isSuperAdmin)
                                    <span class="text-[11px] font-medium text-sky-600 dark:text-sky-400">
                                        No Joining Date (super_admin bypass)
                                    </span>
                                @endif
                            </div>
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-3 rounded-lg border border-gray-200/80 bg-white/70 px-3 py-2 dark:border-white/10 dark:bg-gray-800/50">
                                    <div class="min-w-0">
                                        <span class="block text-xs font-medium text-gray-700 dark:text-gray-200">Include OT Date</span>
                                        <span class="block text-[11px] text-gray-500 dark:text-gray-400">Turn on to link this adjustment to a specific date.</span>
                                    </div>
                                    <button
                                        type="button"
                                        role="switch"
                                        :aria-checked="includeDate.toString()"
                                        @click="includeDate = !includeDate; if (includeDate && !$wire.get('adjDate')) { $wire.set('adjDate', @js($adjDate), false); }"
                                        :class="includeDate ? 'bg-primary-600' : 'bg-gray-300 dark:bg-gray-700'"
                                        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-1 dark:focus:ring-offset-gray-900"
                                    >
                                        <span class="sr-only">Include OT Date</span>
                                        <span
                                            :class="includeDate ? 'translate-x-5' : 'translate-x-0'"
                                            class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                                        ></span>
                                    </button>
                                </div>
                                <div class="grid gap-3" :class="includeDate ? 'grid-cols-1 sm:grid-cols-3' : 'grid-cols-1 sm:grid-cols-2'">
                                    <div x-show="includeDate" x-cloak>
                                        <label class="mb-1.5 block text-xs font-medium text-gray-600 dark:text-gray-300">OT Date</label>
                                        <input type="date" wire:model="adjDate"
                                            @if (! $isSuperAdmin && $adjJoinDate)
                                                min="{{ $adjJoinDate->toDateString() }}"
                                            @endif
                                            class="h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 py-2 text-xs shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-white" />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-gray-600 dark:text-gray-300">Block (Optional)</label>
                                        <select wire:model="adjBlockId"
                                            class="h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 py-2 text-xs shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-white">
                                            <option value="">None</option>
                                            @foreach ($accessibleBlocks as $block)
                                                <option value="{{ $block->id }}">{{ $block->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-gray-600 dark:text-gray-300">Hours (+/-)</label>
                                        <input type="number" step="0.5" wire:model="adjHours" wire:keydown.enter="addAdjustmentEntry" placeholder="e.g. 2 or -2"
                                            class="h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-white" />
                                    </div>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-medium text-gray-600 dark:text-gray-300">Remarks</label>
                                    <textarea rows="2" wire:model="adjRemarks" placeholder="Reason for adjustment..."
                                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-white"></textarea>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-gray-200 bg-gray-50 px-5 py-3 dark:border-white/10 dark:bg-gray-800/60">
                    <button type="button" wire:click="closeAdjustment"
                        class="rounded-lg border border-gray-300 bg-white px-4 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-white/10">
                        {{ $canAddAdjustment ? 'Done' : 'Close' }}
                    </button>
                    @if ($canAddAdjustment)
                        <button type="button" wire:click="addAdjustmentEntry"
                            class="rounded-lg bg-primary-600 px-4 py-1.5 text-sm font-semibold text-white shadow-sm hover:bg-primary-500">
                            Add Adjustment
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
