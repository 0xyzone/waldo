<x-filament-widgets::widget class="fi-wi-clean h-full">
    <!-- Load Google Fonts for luxury birthday wishing card typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;700;900&family=Cormorant+Garamond:ital,wght@0,600;0,700;1,400&family=Playfair+Display:ital,wght@0,600;0,800;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <div 
        x-data="{ 
            isModalOpen: false, 
            isCardModalOpen: false,
            isGenerating: false,
            previewScale: 0.3,
            updateScale() {
                this.$nextTick(() => {
                    const wrapper = this.$refs.previewWrapper;
                    if (wrapper) {
                        this.previewScale = wrapper.clientWidth / 2708;
                    }
                });
            },
            async ensureExporter() {
                if (typeof window.html2canvas !== 'undefined' || typeof window.htmlToImage !== 'undefined') {
                    return true;
                }

                return new Promise((resolve) => {
                    const scriptsToLoad = [
                        'https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js',
                        'https://cdnjs.cloudflare.com/ajax/libs/html-to-image/1.11.11/html-to-image.min.js'
                    ];

                    let loadedCount = 0;
                    scriptsToLoad.forEach(src => {
                        const script = document.createElement('script');
                        script.src = src;
                        script.onload = () => {
                            loadedCount++;
                            if (loadedCount >= 1) resolve(true);
                        };
                        script.onerror = () => {
                            loadedCount++;
                            if (loadedCount >= scriptsToLoad.length) resolve(false);
                        };
                        document.head.appendChild(script);
                    });
                });
            },
            async downloadCardJpg() {
                this.isGenerating = true;
                
                await this.ensureExporter();

                const cardEl = document.getElementById('birthday-wishing-card-canvas');
                if (!cardEl) {
                    alert('Target card element missing.');
                    this.isGenerating = false;
                    return;
                }

                const monthName = '{{ $this->month_name }}' || 'Month';
                const year = '{{ $this->year }}' || 'Year';
                const fileName = `Birthday_Wishing_Card_${monthName}_${year}.jpg`;

                // Temporarily bring target card element to 100% opacity with fixed 2708x1492 dimensions
                cardEl.style.position = 'fixed';
                cardEl.style.left = '0';
                cardEl.style.top = '0';
                cardEl.style.width = '2708px';
                cardEl.style.height = '1492px';
                cardEl.style.minWidth = '2708px';
                cardEl.style.minHeight = '1492px';
                cardEl.style.maxWidth = '2708px';
                cardEl.style.maxHeight = '1492px';
                cardEl.style.boxSizing = 'border-box';
                cardEl.style.opacity = '1';
                cardEl.style.zIndex = '999999';
                cardEl.style.pointerEvents = 'none';

                if (document.fonts && document.fonts.ready) {
                    try { await document.fonts.ready; } catch(e) {}
                }
                await new Promise(r => setTimeout(r, 200));

                try {
                    let dataUrl = null;

                    if (typeof window.html2canvas !== 'undefined') {
                        try {
                            const canvas = await window.html2canvas(cardEl, {
                                width: 2708,
                                height: 1492,
                                scale: 1,
                                useCORS: true,
                                allowTaint: true,
                                backgroundColor: '#0284c7',
                                logging: false
                            });
                            dataUrl = canvas.toDataURL('image/jpeg', 0.95);
                        } catch (e) {
                            console.warn('html2canvas failed, attempting htmlToImage fallback', e);
                        }
                    }

                    if (!dataUrl && typeof window.htmlToImage !== 'undefined') {
                        dataUrl = await window.htmlToImage.toJpeg(cardEl, {
                            width: 2708,
                            height: 1492,
                            pixelRatio: 1,
                            quality: 0.95
                        });
                    }

                    if (dataUrl) {
                        const link = document.createElement('a');
                        link.download = fileName;
                        link.href = dataUrl;
                        link.target = '_self';
                        document.body.appendChild(link);
                        link.click();
                        document.body.removeChild(link);
                    } else {
                        alert('Could not render image. Please try again.');
                    }
                } catch (err) {
                    console.error('Export error:', err);
                    alert('Failed to generate JPG image: ' + (err.message || err));
                } finally {
                    cardEl.style.position = 'absolute';
                    cardEl.style.left = '-9999px';
                    cardEl.style.top = '0';
                    cardEl.style.width = '2708px';
                    cardEl.style.height = '1492px';
                    cardEl.style.minWidth = '';
                    cardEl.style.maxWidth = '';
                    cardEl.style.opacity = '0';
                    cardEl.style.zIndex = '-9999';
                    this.isGenerating = false;
                }
            }
        }" 
        x-init="
            $watch('isCardModalOpen', value => { 
                if (value) {
                    updateScale();
                    ensureExporter();
                } 
            }); 
            window.addEventListener('resize', () => { updateScale(); syncListHeight(); });
            ensureExporter();
            const syncListHeight = () => {
                this.$nextTick(() => {
                    const card = this.$refs.birthdayCard;
                    const list = this.$refs.birthdayList;
                    if (!card || !list) return;
                    if (window.innerWidth < 1024) {
                        list.style.maxHeight = '16rem';
                        list.style.height = 'auto';
                        return;
                    }
                    const myItem = card.closest('.fi-wi-widget');
                    const myCol = myItem?.closest('.fi-grid-col') || myItem;
                    const grid = myCol?.parentElement;
                    if (!myCol || !grid) return;
                    const siblings = Array.from(grid.children).filter(el => el !== myCol && Math.abs(el.offsetTop - myCol.offsetTop) < 8);
                    if (!siblings.length) {
                        list.style.maxHeight = '18rem';
                        list.style.height = 'auto';
                        return;
                    }
                    // Temporarily cap list so our own height never inflates the sibling's grid track
                    list.style.maxHeight = '14rem';
                    list.style.height = 'auto';
                    const targetHeight = Math.max(...siblings.map(el => el.offsetHeight));
                    const usedAboveList = list.getBoundingClientRect().top - card.getBoundingClientRect().top;
                    const padBottom = 2;
                    const available = Math.max(200, Math.floor(targetHeight - usedAboveList - padBottom));
                    list.style.maxHeight = available + 'px';
                    list.style.height = available + 'px';
                });
            };
            syncListHeight();
            if (typeof ResizeObserver !== 'undefined') {
                const myItem = this.$refs.birthdayCard?.closest('.fi-wi-widget');
                const myCol = myItem?.closest('.fi-grid-col') || myItem;
                const grid = myCol?.parentElement;
                if (grid) {
                    const ro = new ResizeObserver(() => syncListHeight());
                    Array.from(grid.children).forEach(el => { if (el !== myCol) ro.observe(el); });
                }
            }
        "
        x-ref="birthdayCard"
        class="relative w-full h-full rounded-3xl bg-white dark:bg-[#121826] border border-slate-200/80 dark:border-white/[0.08] px-5 pt-5 pb-0 sm:px-7 sm:pt-7 sm:pb-0 shadow-[0_4px_24px_rgba(15,23,42,0.04)] dark:shadow-[0_12px_36px_rgba(0,0,0,0.38)] transition-all duration-300 flex flex-col justify-between overflow-hidden"
    >
        <!-- Ambient Background Glow (matching Date Converter) -->
        <div class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 rounded-full bg-gradient-to-br from-orange-500/10 via-amber-500/5 to-transparent blur-3xl"></div>

        <form target="_blank" action="{{ url('/reports/birthdays') }}" method="GET" class="relative space-y-4 flex-1 flex flex-col min-h-0">
            <!-- Header Section -->
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100 dark:border-white/[0.06]">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-tr from-orange-500/20 via-amber-500/15 to-orange-500/10 dark:from-orange-500/25 dark:via-amber-500/20 dark:to-orange-500/15 border border-orange-500/25 text-orange-600 dark:text-orange-400 shadow-sm shadow-orange-500/10">
                        <x-filament::icon icon="heroicon-s-cake" class="h-5 w-5 text-orange-600 dark:text-orange-400" />
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h2 class="text-base sm:text-lg font-extrabold tracking-tight text-slate-900 dark:text-white truncate">
                                Birthdays & Cards
                            </h2>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold tracking-wide uppercase bg-orange-500/10 text-orange-600 dark:text-orange-400 border border-orange-500/20 shrink-0">
                                {{ $this->birthdays->count() }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-0.5 truncate">
                            Monthly celebrations & high-res wishing cards
                        </p>
                    </div>
                </div>

                <!-- Header Action Pills -->
                <div class="flex items-center gap-1.5 shrink-0">
                    <button
                        type="submit"
                        title="Print Monthly Birthday PDF"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 shadow-sm shadow-orange-500/25 transition-all cursor-pointer active:scale-95"
                    >
                        <x-filament::icon icon="heroicon-m-printer" class="h-3.5 w-3.5" />
                        <span>PDF</span>
                    </button>

                    <button
                        type="button"
                        @click="isCardModalOpen = true"
                        title="Generate Wishing Card"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 bg-slate-100/90 dark:bg-slate-800/80 hover:bg-orange-50 dark:hover:bg-orange-950/30 hover:text-orange-600 dark:hover:text-orange-400 border border-slate-200/80 dark:border-white/[0.08] transition-all cursor-pointer shadow-sm active:scale-95"
                    >
                        <x-filament::icon icon="heroicon-m-sparkles" class="h-3.5 w-3.5 text-orange-500" />
                        <span>Card</span>
                    </button>

                    <button
                        type="button"
                        @click="isModalOpen = true"
                        title="Expand Full List"
                        class="p-1.5 rounded-xl text-slate-500 dark:text-slate-400 bg-slate-100/90 dark:bg-slate-800/80 hover:bg-orange-50 dark:hover:bg-orange-950/30 hover:text-orange-600 dark:hover:text-orange-400 border border-slate-200/80 dark:border-white/[0.08] transition-all cursor-pointer active:scale-95"
                    >
                        <x-filament::icon icon="heroicon-m-arrows-pointing-out" class="h-4 w-4" />
                    </button>
                </div>
            </div>

            <!-- Compact Unified Filter Bar -->
            <div class="flex items-center gap-2 p-1.5 rounded-2xl bg-slate-100/90 dark:bg-slate-900/80 border border-slate-200/70 dark:border-white/[0.06] shadow-inner">
                <div class="relative flex-1 min-w-0">
                    <x-filament::icon icon="heroicon-m-calendar" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-orange-500" />
                    <select name="month" id="month" wire:model.live="month" class="w-full appearance-none rounded-xl bg-white dark:bg-slate-800 pl-9 pr-8 py-2 text-xs font-bold text-slate-900 dark:text-white shadow-xs ring-1 ring-slate-900/5 dark:ring-white/10 focus:outline-none focus:ring-2 focus:ring-orange-500/40 transition-all cursor-pointer">
                        <option value="1">January</option>
                        <option value="2">February</option>
                        <option value="3">March</option>
                        <option value="4">April</option>
                        <option value="5">May</option>
                        <option value="6">June</option>
                        <option value="7">July</option>
                        <option value="8">August</option>
                        <option value="9">September</option>
                        <option value="10">October</option>
                        <option value="11">November</option>
                        <option value="12">December</option>
                    </select>
                    <x-filament::icon icon="heroicon-m-chevron-down" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-slate-400" />
                </div>

                <input type="number" name="year" id="year" wire:model.live="year" min="1900" max="2100" placeholder="{{ date('Y') }}" class="w-24 shrink-0 rounded-xl bg-white dark:bg-slate-800 px-3 py-2 text-xs font-bold text-slate-900 dark:text-white shadow-xs ring-1 ring-slate-900/5 dark:ring-white/10 focus:outline-none focus:ring-2 focus:ring-orange-500/40 transition-all text-center tabular-nums" />
            </div>

            <!-- Upcoming Birthdays List -->
            <div class="flex-1 flex flex-col min-h-0">
                @if ($this->birthdays->isEmpty())
                    <div class="flex-1 flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200/80 dark:border-white/[0.08] py-8 px-4 text-center mb-6">
                        <x-filament::icon icon="heroicon-o-cake" class="h-7 w-7 text-slate-300 dark:text-slate-600 mb-2" />
                        <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                            No birthdays found for {{ $this->month_name }} {{ $year }}.
                        </div>
                    </div>
                @else
                    @php
                        $todayRef = now();
                        $isCurrentMonthYear = ((int) $month === $todayRef->month && (int) $year === $todayRef->year);
                    @endphp
                    <div class="relative flex-1 min-h-0">
                        <div x-ref="birthdayList" class="grid gap-2 max-h-56 content-start overflow-y-auto pr-1 pb-10 transition-[max-height,height] duration-200">
                            @foreach ($this->birthdays as $employee)
                                @php
                                    $dob = $employee->dob_ad;
                                    $isToday = $dob && $dob->month === $todayRef->month && $dob->day === $todayRef->day;
                                    $isUpcoming = $isCurrentMonthYear && $dob && $dob->day > $todayRef->day;
                                    $daysAway = ($isUpcoming && $dob) ? ($dob->day - $todayRef->day) : null;
                                @endphp
                                <div @class([
                                    'flex items-center justify-between gap-3 p-2.5 rounded-2xl border transition-all duration-150 min-w-0',
                                    'bg-gradient-to-r from-orange-500/15 via-amber-500/10 to-transparent border-orange-500/40 shadow-sm shadow-orange-500/10' => $isToday,
                                    'bg-slate-50/80 dark:bg-slate-900/55 border-slate-200/70 dark:border-white/[0.06] hover:border-orange-500/35' => ! $isToday && $isUpcoming,
                                    'bg-slate-50/50 dark:bg-slate-900/35 border-slate-200/50 dark:border-white/[0.04] hover:border-slate-300/80 dark:hover:border-white/10' => ! $isToday && ! $isUpcoming,
                                ])>
                                    <div class="flex items-center gap-3 min-w-0 flex-1">
                                        <div @class([
                                            'flex flex-col items-center justify-center h-9 w-9 shrink-0 rounded-xl border text-center leading-none',
                                            'bg-gradient-to-br from-orange-500 to-amber-500 border-orange-400/50 text-white shadow-sm shadow-orange-500/25' => $isToday,
                                            'bg-orange-500/10 border-orange-500/20 text-orange-600 dark:text-orange-400' => ! $isToday && $isUpcoming,
                                            'bg-slate-100/90 dark:bg-white/[0.05] border-slate-200/70 dark:border-white/[0.06] text-slate-600 dark:text-slate-300' => ! $isToday && ! $isUpcoming,
                                        ])>
                                            <span class="text-[8px] font-bold uppercase tracking-wider opacity-80">
                                                {{ $dob ? $dob->format('M') : '—' }}
                                            </span>
                                            <span class="text-xs font-extrabold tabular-nums mt-0.5">
                                                {{ $dob ? $dob->format('d') : $loop->iteration }}
                                            </span>
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                <span class="text-xs sm:text-[13px] font-bold text-slate-900 dark:text-slate-100 truncate">
                                                    {{ $employee->name }}
                                                </span>
                                                @if ($isToday)
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-orange-500 px-1.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-white shrink-0">
                                                        Today!
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                                                {{ $employee->designation?->name ?? 'Staff' }}@if ($employee->department?->name) · {{ $employee->department->name }}@endif
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if ($daysAway !== null)
                                            <span class="rounded-lg bg-emerald-500/10 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300 border border-emerald-500/20">
                                                In {{ $daysAway }}d
                                            </span>
                                        @else
                                            <span class="text-[11px] font-mono font-semibold text-slate-400 dark:text-slate-500 tabular-nums">
                                                #{{ $loop->iteration }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-white via-white/85 to-transparent dark:from-[#121826] dark:via-[#121826]/85 dark:to-transparent"></div>
                    </div>
                @endif
            </div>
        </form>

        <!-- 1. Full List Modal -->
        <template x-teleport="body">
            <div 
                x-show="isModalOpen" 
                class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6"
                style="display: none;"
                x-cloak
            >
                <!-- Backdrop -->
                <div 
                    x-show="isModalOpen"
                    x-transition:enter="ease-out duration-250"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    @click="isModalOpen = false"
                    class="fixed inset-0 bg-slate-950/70 backdrop-blur-md transition-opacity"
                ></div>

                <!-- Modal Content -->
                <div 
                    x-show="isModalOpen"
                    x-transition:enter="transition ease-out duration-300 transform"
                    x-transition:enter-start="opacity-0 scale-95 translate-y-3"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-200 transform"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-95 translate-y-3"
                    class="relative w-full max-w-2xl rounded-3xl bg-white dark:bg-[#121826] border border-slate-200/80 dark:border-white/[0.08] text-slate-900 dark:text-slate-100 shadow-2xl z-10 flex flex-col max-h-[85vh] overflow-hidden"
                >
                    <!-- Modal Header -->
                    <div class="px-6 py-5 border-b border-slate-100 dark:border-white/[0.06] flex items-center justify-between bg-slate-50/50 dark:bg-slate-900/30">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-tr from-orange-500 to-red-600 text-white shadow-sm">
                                <x-filament::icon icon="heroicon-s-cake" class="h-5 w-5 text-white" />
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900 dark:text-slate-50">
                                    Birthdays in {{ $this->month_name }} {{ $year }}
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ $this->birthdays->count() }} active staff members celebrating.
                                </p>
                            </div>
                        </div>
                        
                        <button 
                            type="button" 
                            @click="isModalOpen = false"
                            class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all cursor-pointer"
                        >
                            <x-filament::icon icon="heroicon-m-x-mark" class="h-5 w-5" />
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6 overflow-y-auto flex-1 space-y-2.5">
                        @foreach ($this->birthdays as $employee)
                            <div class="flex items-center justify-between p-3.5 bg-slate-50/60 dark:bg-slate-900/40 border border-slate-200/60 dark:border-white/[0.04] rounded-xl hover:border-orange-500/30 transition-all">
                                <div class="flex items-center gap-3.5">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-orange-500/10 text-orange-600 dark:text-orange-400 font-bold text-xs">
                                        {{ $loop->iteration }}
                                    </div>
                                    <div>
                                        <div class="text-xs font-bold text-slate-900 dark:text-slate-100">
                                            {{ $employee->name }}
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                            {{ $employee->designation?->name }} • {{ $employee->department?->name }}
                                        </div>
                                    </div>
                                </div>
                                <div class="text-xs font-mono font-bold text-orange-600 dark:text-orange-400 bg-orange-500/10 px-2.5 py-1 rounded-lg">
                                    {{ $employee->dob_ad ? $employee->dob_ad->format('M d') : '' }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </template>

        <!-- 2. Wishing Card Preview Modal (2708px x 1492px) -->
        <template x-teleport="body">
            <div 
                x-show="isCardModalOpen" 
                class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6"
                style="display: none;"
                x-cloak
            >
                <!-- Backdrop -->
                <div 
                    x-show="isCardModalOpen"
                    x-transition:enter="ease-out duration-250"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    @click="isCardModalOpen = false"
                    class="fixed inset-0 bg-slate-950/80 backdrop-blur-md transition-opacity"
                ></div>

                <!-- Modal Dialog -->
                <div 
                    x-show="isCardModalOpen"
                    x-transition:enter="transition ease-out duration-300 transform"
                    x-transition:enter-start="opacity-0 scale-95 translate-y-3"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-200 transform"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-95 translate-y-3"
                    class="relative w-full max-w-6xl rounded-3xl bg-[#090d16] border border-white/[0.08] shadow-2xl z-10 flex flex-col max-h-[92vh] overflow-hidden"
                >
                    <!-- Top Bar -->
                    <div class="px-6 py-4 border-b border-white/[0.06] flex items-center justify-between bg-[#121826]">
                        <div class="flex items-center gap-3">
                            <span class="w-1.5 h-6 rounded-full bg-gradient-to-b from-orange-500 to-red-600"></span>
                            <h3 class="text-sm font-bold text-white">
                                Wishing Card Canvas (2708 × 1492 Ultra-HD)
                            </h3>
                        </div>

                        <div class="flex items-center gap-3">
                            <button 
                                type="button" 
                                @click="downloadCardJpg()"
                                :disabled="isGenerating"
                                class="font-bold text-white bg-gradient-to-r from-orange-500 to-red-600 hover:from-orange-600 hover:to-red-700 shadow-md shadow-orange-500/20 active:scale-95 disabled:opacity-50 rounded-xl px-4 py-2 text-xs flex items-center gap-1.5 cursor-pointer"
                            >
                                <template x-if="!isGenerating">
                                    <span class="flex items-center gap-1.5">
                                        <x-filament::icon icon="heroicon-m-arrow-down-tray" class="h-4 w-4" />
                                        Download JPG
                                    </span>
                                </template>
                                <template x-if="isGenerating">
                                    <span class="flex items-center gap-1.5">
                                        <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        Generating...
                                    </span>
                                </template>
                            </button>

                            <button 
                                type="button" 
                                @click="isCardModalOpen = false"
                                class="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-all cursor-pointer"
                            >
                                <x-filament::icon icon="heroicon-m-x-mark" class="h-5 w-5" />
                            </button>
                        </div>
                    </div>

                    <!-- Modal Body / Scaled Preview Wrapper -->
                    <div class="p-4 sm:p-6 overflow-hidden flex-1 bg-black flex items-center justify-center">
                        <div 
                            x-ref="previewWrapper" 
                            class="relative w-full overflow-hidden rounded-xl border border-white/[0.08] bg-black shadow-2xl flex items-center justify-center"
                            style="aspect-ratio: 2708 / 1492;"
                        >
                            <div 
                                style="width: 2708px; height: 1492px; transform-origin: top left; position: absolute; top: 0; left: 0;"
                                :style="'transform: scale(' + previewScale + ');'"
                            >
                                @include('filament.widgets.birthday-card-template', ['monthName' => $this->month_name, 'year' => $this->year, 'birthdays' => $this->birthdays])
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- Hidden Target Container for Native 2708px x 1492px JPG Rendering -->
        <div style="position: absolute; left: -9999px; top: 0; width: 2708px; height: 1492px; overflow: hidden; opacity: 0; pointer-events: none; z-index: -9999;" id="birthday-wishing-card-canvas">
            @include('filament.widgets.birthday-card-template', ['monthName' => $this->month_name, 'year' => $this->year, 'birthdays' => $this->birthdays])
        </div>
    </div>
</x-filament-widgets::widget>
