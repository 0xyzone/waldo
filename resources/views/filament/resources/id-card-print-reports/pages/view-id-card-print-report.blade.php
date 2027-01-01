<x-filament-panels::page>
    @php
        $batchExpiry = $record->issued_date
            ? ($record->expiry_date ?? \App\Models\IdCardPrintReport::computeExpiryDate($record->issued_date))
            : null;

        $statusCards = [
            [
                'key' => 'ALL',
                'label' => 'Total Cards',
                'count' => $this->totalCount,
                'sub' => 'All batch cards',
                'border' => 'border-l-sky-500',
                'text' => 'text-sky-600 dark:text-sky-400',
                'activeRing' => 'ring-2 ring-sky-500 bg-sky-50/70 dark:bg-sky-950/35',
            ],
            [
                'key' => \App\Models\IdCardPrintReportItem::STATUS_PENDING,
                'label' => 'Pending',
                'count' => $this->pendingCount,
                'sub' => 'Not yet sent',
                'border' => 'border-l-orange-500',
                'text' => 'text-orange-600 dark:text-orange-400',
                'activeRing' => 'ring-2 ring-orange-500 bg-orange-50/70 dark:bg-orange-950/35',
            ],
            [
                'key' => \App\Models\IdCardPrintReportItem::STATUS_SENT_FOR_PRINT,
                'label' => 'Sent for Print',
                'count' => $this->sentForPrintCount,
                'sub' => 'In printing queue',
                'border' => 'border-l-purple-500',
                'text' => 'text-purple-600 dark:text-purple-400',
                'activeRing' => 'ring-2 ring-purple-500 bg-purple-50/70 dark:bg-purple-950/35',
            ],
            [
                'key' => \App\Models\IdCardPrintReportItem::STATUS_PRINTED,
                'label' => 'Printed',
                'count' => $this->printedCount,
                'sub' => 'Received in office',
                'border' => 'border-l-blue-500',
                'text' => 'text-blue-600 dark:text-blue-400',
                'activeRing' => 'ring-2 ring-blue-500 bg-blue-50/70 dark:bg-blue-950/35',
            ],
            [
                'key' => \App\Models\IdCardPrintReportItem::STATUS_IN_OFFICE,
                'label' => 'In Office',
                'count' => $this->inOfficeCount,
                'sub' => 'Awaiting pickup',
                'border' => 'border-l-amber-500',
                'text' => 'text-amber-600 dark:text-amber-400',
                'activeRing' => 'ring-2 ring-amber-500 bg-amber-50/70 dark:bg-amber-950/35',
            ],
            [
                'key' => \App\Models\IdCardPrintReportItem::STATUS_RELEASED,
                'label' => 'Released',
                'count' => $this->releasedCount,
                'sub' => 'Handed over',
                'border' => 'border-l-emerald-500',
                'text' => 'text-emerald-600 dark:text-emerald-400',
                'activeRing' => 'ring-2 ring-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/35',
            ],
            [
                'key' => \App\Models\IdCardPrintReportItem::STATUS_ON_HOLD,
                'label' => 'On Hold',
                'count' => $this->onHoldCount,
                'sub' => 'Held / Issues',
                'border' => 'border-l-rose-500',
                'text' => 'text-rose-600 dark:text-rose-400',
                'activeRing' => 'ring-2 ring-rose-500 bg-rose-50/70 dark:bg-rose-950/35',
            ],
            [
                'key' => \App\Models\IdCardPrintReportItem::STATUS_DAMAGED,
                'label' => 'Damaged',
                'count' => $this->damagedCount,
                'sub' => 'Spoiled / Defect',
                'border' => 'border-l-red-600',
                'text' => 'text-red-600 dark:text-red-400',
                'activeRing' => 'ring-2 ring-red-500 bg-red-50/70 dark:bg-red-950/35',
            ],
            [
                'key' => \App\Models\IdCardPrintReportItem::STATUS_REPRINT_QUEUED,
                'label' => 'Reprint Queued',
                'count' => $this->reprintQueuedCount,
                'sub' => 'Promoted / Updated',
                'border' => 'border-l-indigo-500',
                'text' => 'text-indigo-600 dark:text-indigo-400',
                'activeRing' => 'ring-2 ring-indigo-500 bg-indigo-50/70 dark:bg-indigo-950/35',
            ],
            [
                'key' => \App\Models\IdCardPrintReportItem::STATUS_VOID,
                'label' => 'Void / Left Job',
                'count' => $this->voidCount,
                'sub' => 'Discard / No reprint',
                'border' => 'border-l-slate-500',
                'text' => 'text-slate-600 dark:text-slate-300',
                'activeRing' => 'ring-2 ring-slate-500 bg-slate-100/80 dark:bg-slate-800/70',
            ],
        ];

        $departmentsList = $this->departments;
        $departmentCounts = $this->departmentCounts;
        $activeDeptLabel = $activeDepartment === 'ALL' ? 'All Departments' : $activeDepartment;
        $activeDeptCount = $departmentCounts[$activeDepartment] ?? 0;
        $hasActiveFilter = $activeStatus !== 'ALL' || $activeDepartment !== 'ALL' || $exceptionFilter !== 'ALL';
    @endphp

    <div
        x-data="{
            workspaceHeight: '',
            updateWorkspaceHeight() {
                if (window.innerWidth < 1024) {
                    this.workspaceHeight = '';
                    return;
                }
                const rect = this.$el.getBoundingClientRect();
                const bottomPad = 14;
                const available = Math.max(420, Math.floor(window.innerHeight - rect.top - bottomPad));
                this.workspaceHeight = available + 'px';
            },
            init() {
                this.$nextTick(() => this.updateWorkspaceHeight());
                window.addEventListener('resize', () => this.updateWorkspaceHeight());
                const fiLayout = document.querySelector('.fi-page-header-main-ctn');
                if (fiLayout && typeof ResizeObserver !== 'undefined') {
                    new ResizeObserver(() => this.updateWorkspaceHeight()).observe(fiLayout);
                }
                const notices = document.querySelector('.fi-topbar-ctn');
                if (notices && typeof ResizeObserver !== 'undefined') {
                    new ResizeObserver(() => this.updateWorkspaceHeight()).observe(notices);
                }
            },
        }"
        x-on:livewire:navigated.window="updateWorkspaceHeight()"
        :style="workspaceHeight ? { height: workspaceHeight } : {}"
        class="idcard-print-split-workspace grid grid-cols-1 gap-3.5 items-stretch lg:grid-cols-[minmax(290px,30%)_minmax(0,1fr)]"
    >
        {{-- LEFT PANEL (~30%): Batch Details, Export Actions, Department Filter, Status Filter Cards & Alerts --}}
        <aside class="idcard-print-left-pane min-w-0 space-y-2.5 lg:pr-0.5">
            {{-- Batch Details & Export Card --}}
            <div class="rounded-xl border border-sky-200 bg-gradient-to-br from-sky-50 to-indigo-50 p-3 text-sky-950 shadow-sm dark:border-sky-800 dark:from-sky-950/45 dark:to-indigo-950/40 dark:text-sky-100 space-y-2">
                <div class="flex items-start gap-2.5">
                    <div class="rounded-lg bg-sky-600 p-1.5 text-white shadow-sm shrink-0">
                        <x-heroicon-m-identification class="h-4 w-4" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <h2 class="text-xs font-bold leading-snug break-words">{{ $record->title }}</h2>
                            <span class="rounded-full bg-sky-200 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-sky-900 dark:bg-sky-800 dark:text-sky-100">
                                {{ ucfirst($record->status) }}
                            </span>
                        </div>
                    </div>
                </div>

                <dl class="space-y-0.5 text-[11px] text-sky-900/85 dark:text-sky-200/90">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-sky-700 dark:text-sky-300/80">Printed Date</dt>
                        <dd class="font-semibold">{{ $record->batch_date?->format('d M, Y') ?? '-' }}</dd>
                    </div>
                    @if ($record->issued_date)
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-sky-700 dark:text-sky-300/80">Card Validity</dt>
                            <dd class="font-semibold text-right">{{ $record->issued_date->format('d M Y') }} – {{ $batchExpiry?->format('d M Y') }}</dd>
                        </div>
                    @endif
                    @if ($record->creator)
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-sky-700 dark:text-sky-300/80">Uploaded by</dt>
                            <dd class="font-semibold">{{ $record->creator->name }}</dd>
                        </div>
                    @endif
                    @if ($record->notes)
                        <div class="border-t border-sky-200/70 pt-1 dark:border-sky-800/70">
                            <dt class="text-sky-700 dark:text-sky-300/80">Notes</dt>
                            <dd class="italic break-words">{{ $record->notes }}</dd>
                        </div>
                    @endif
                </dl>

                <div class="flex flex-wrap gap-1.5 pt-0.5">
                    @if (\App\Filament\Pages\GenerateIdCards::canAccess())
                        <a href="{{ \App\Filament\Pages\GenerateIdCards::getUrl([
                            'report_id' => $record->id,
                            'department' => $activeDepartment !== 'ALL' ? $activeDepartment : null,
                            'status' => $activeStatus !== 'ALL' ? $activeStatus : null,
                        ]) }}"
                           class="inline-flex flex-1 items-center justify-center gap-1 rounded-lg bg-orange-600 px-2 py-1 text-[11px] font-semibold text-white shadow-sm transition hover:bg-orange-700 whitespace-nowrap">
                            <x-heroicon-m-archive-box-arrow-down class="h-3.5 w-3.5 shrink-0" />
                            <span>Generate ZIP</span>
                        </a>
                    @endif
                    <button type="button"
                            wire:click="downloadFilteredCsv"
                            class="inline-flex flex-1 items-center justify-center gap-1 rounded-lg bg-primary-600 px-2 py-1 text-[11px] font-semibold text-white shadow-sm transition hover:bg-primary-700 cursor-pointer whitespace-nowrap">
                        <x-heroicon-m-arrow-down-tray class="h-3.5 w-3.5 shrink-0" />
                        <span>CSV</span>
                    </button>
                    <a href="{{ route('id-card-print-reports.print', ['report' => $record->id, 'department' => $activeDepartment !== 'ALL' ? $activeDepartment : null]) }}"
                       target="_blank"
                       class="inline-flex flex-1 items-center justify-center gap-1 rounded-lg bg-emerald-600 px-2 py-1 text-[11px] font-semibold text-white shadow-sm transition hover:bg-emerald-700 whitespace-nowrap">
                        <x-heroicon-m-printer class="h-3.5 w-3.5 shrink-0" />
                        <span>Print Sheet</span>
                    </a>
                </div>
            </div>

            {{-- Department Searchable Dropdown (Compact Left Filter) --}}
            <div
                x-data="{
                    open: false,
                    search: '',
                    toggle() {
                        this.open = !this.open;
                        if (this.open) {
                            this.$nextTick(() => this.$refs.deptSearch?.focus());
                        } else {
                            this.search = '';
                        }
                    },
                    close() {
                        this.open = false;
                        this.search = '';
                    },
                }"
                @keydown.escape.window="if (open) close()"
                @click.outside="close()"
                class="relative rounded-xl border border-gray-200 bg-white p-2.5 shadow-sm dark:border-white/10 dark:bg-gray-900"
            >
                <div class="mb-1 flex items-center justify-between gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        Department Filter
                    </span>
                    @if ($hasActiveFilter)
                        <button type="button"
                                wire:click="clearQuickFilters"
                                class="text-[10px] font-semibold text-primary-600 hover:text-primary-500 dark:text-primary-400 cursor-pointer">
                            Reset All Filters
                        </button>
                    @endif
                </div>

                <button type="button"
                        @click="toggle()"
                        aria-haspopup="listbox"
                        :aria-expanded="open.toString()"
                        class="flex w-full items-center justify-between gap-2 rounded-lg border border-gray-300 bg-gray-50 px-2.5 py-1.5 text-left text-xs font-semibold text-gray-900 transition hover:bg-gray-100 dark:border-white/15 dark:bg-gray-800 dark:text-white dark:hover:bg-gray-800/80 cursor-pointer">
                    <span class="truncate">{{ $activeDeptLabel }}</span>
                    <span class="flex items-center gap-1.5 shrink-0">
                        <span class="rounded-full bg-primary-100 px-1.5 py-0.5 text-[10px] font-bold text-primary-700 dark:bg-primary-950 dark:text-primary-300">
                            {{ $activeDeptCount }}
                        </span>
                        <x-heroicon-m-chevron-up-down class="h-3.5 w-3.5 text-gray-400" />
                    </span>
                </button>

                <div x-show="open"
                     x-cloak
                     x-transition.opacity.duration.120ms
                     class="absolute left-0 right-0 top-full z-30 mt-1 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl dark:border-white/15 dark:bg-gray-900">
                    <div class="border-b border-gray-200 p-2 dark:border-white/10">
                        <input type="search"
                               x-ref="deptSearch"
                               x-model="search"
                               placeholder="Search department..."
                               class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-900 placeholder-gray-400 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-white dark:placeholder-gray-500" />
                    </div>
                    <div role="listbox" class="max-h-52 overflow-y-auto p-1 space-y-0.5">
                        @foreach ($departmentsList as $dept)
                            @php
                                $deptCount = $departmentCounts[$dept] ?? 0;
                                $isDeptActive = $activeDepartment === $dept;
                                $deptDisplay = $dept === 'ALL' ? 'All Departments' : $dept;
                            @endphp
                            <button type="button"
                                    role="option"
                                    aria-selected="{{ $isDeptActive ? 'true' : 'false' }}"
                                    x-show="!search.trim() || @js(strtolower($deptDisplay)).includes(search.trim().toLowerCase())"
                                    wire:click="setActiveDepartment(@js($dept))"
                                    @click="close()"
                                    class="flex w-full items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer {{ $isDeptActive ? 'bg-primary-600 text-white font-semibold' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-white/10' }}">
                                <span class="truncate">{{ $deptDisplay }}</span>
                                <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $isDeptActive ? 'bg-white/20 text-white' : 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-200' }}">
                                    {{ $deptCount }}
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Clickable Status Cards (Replaces Status Bar; Filters Table on Click) --}}
            <div class="space-y-1">
                <div class="flex items-center justify-between px-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        Click Card to Filter Status
                    </span>
                    @if ($activeStatus !== 'ALL')
                        <button type="button"
                                wire:click="setActiveStatus('ALL')"
                                class="text-[10px] font-semibold text-primary-600 hover:text-primary-500 dark:text-primary-400 cursor-pointer">
                            Show All
                        </button>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-1.5">
                    @foreach ($statusCards as $card)
                        @php $isCardActive = $activeStatus === $card['key']; @endphp
                        <button type="button"
                                wire:click="toggleStatusFilter('{{ $card['key'] }}')"
                                aria-pressed="{{ $isCardActive ? 'true' : 'false' }}"
                                class="group text-left rounded-lg bg-white px-2.5 py-1.5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 border-l-4 {{ $card['border'] }} transition hover:bg-gray-50 dark:hover:bg-gray-800/80 cursor-pointer {{ $isCardActive ? $card['activeRing'] : '' }}">
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-[11px] font-medium text-gray-600 dark:text-gray-300 truncate">
                                    {{ $card['label'] }}
                                </span>
                                @if ($isCardActive)
                                    <span class="h-1.5 w-1.5 rounded-full bg-current {{ $card['text'] }} shrink-0"></span>
                                @endif
                            </div>
                            <div class="flex items-baseline justify-between gap-1.5 mt-0.5">
                                <span class="text-lg font-bold leading-none {{ $card['text'] }}">
                                    {{ $card['count'] }}
                                </span>
                                <span class="text-[10px] text-gray-400 dark:text-gray-500 truncate">
                                    {{ $card['sub'] }}
                                </span>
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Smart Batch Alerts: Directory Mismatches (Promotions) & Left/Terminated Staff --}}
            @if ($this->outdatedCount > 0 || $this->separatedCount > 0)
                <div class="space-y-2">
                    @if ($this->outdatedCount > 0)
                        <div class="rounded-xl border border-amber-300 bg-amber-50/90 p-3 text-xs text-amber-950 dark:border-amber-500/35 dark:bg-amber-950/35 dark:text-amber-100 space-y-2">
                            <div class="flex items-start gap-2">
                                <x-heroicon-m-arrow-path-rounded-square class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-300" />
                                <span>
                                    <strong>{{ $this->outdatedCount }} employee(s)</strong> updated Department, Designation, or Name in Directory.
                                </span>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button"
                                        wire:click="setExceptionFilter('{{ $exceptionFilter === 'outdated' ? 'ALL' : 'outdated' }}')"
                                        class="rounded-lg border border-amber-400 bg-white px-2.5 py-1 text-[11px] font-semibold text-amber-900 hover:bg-amber-100 dark:border-amber-400/30 dark:bg-amber-900/50 dark:text-amber-100 cursor-pointer">
                                    {{ $exceptionFilter === 'outdated' ? 'Show All Rows' : 'Filter Updated Staff' }}
                                </button>
                                <button type="button"
                                        wire:click="mountAction('bulkQueueOutdatedReprints')"
                                        class="rounded-lg bg-amber-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-amber-700 cursor-pointer">
                                    Queue All for Next Batch
                                </button>
                            </div>
                        </div>
                    @endif

                    @if ($this->separatedCount > 0)
                        <div class="rounded-xl border border-rose-300 bg-rose-50/90 p-3 text-xs text-rose-950 dark:border-rose-500/35 dark:bg-rose-950/35 dark:text-rose-100 space-y-2">
                            <div class="flex items-start gap-2">
                                <x-heroicon-m-no-symbol class="mt-0.5 h-4 w-4 shrink-0 text-rose-600 dark:text-rose-300" />
                                <span>
                                    <strong>{{ $this->separatedCount }} active card(s)</strong> belong to <strong>Resigned, Terminated, or Inactive</strong> staff.
                                </span>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button"
                                        wire:click="setExceptionFilter('{{ $exceptionFilter === 'separated' ? 'ALL' : 'separated' }}')"
                                        class="rounded-lg border border-rose-400 bg-white px-2.5 py-1 text-[11px] font-semibold text-rose-900 hover:bg-rose-100 dark:border-rose-400/30 dark:bg-rose-900/50 dark:text-rose-100 cursor-pointer">
                                    {{ $exceptionFilter === 'separated' ? 'Show All Rows' : 'Filter Left / Terminated' }}
                                </button>
                                <button type="button"
                                        wire:click="mountAction('voidAllSeparatedCards')"
                                        class="rounded-lg bg-rose-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-rose-700 cursor-pointer">
                                    Void All (Discard Cards)
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </aside>

        {{-- RIGHT PANEL (~70%): Items Table with Sticky Column Headers on Full-Page Scroll --}}
        <section class="min-w-0 idcard-print-right-pane">
            {{ $this->table }}
        </section>
    </div>
</x-filament-panels::page>
