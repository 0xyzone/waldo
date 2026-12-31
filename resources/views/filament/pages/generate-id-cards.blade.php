<x-filament-panels::page>
    <x-id-card-assets />

    @php
        $templates = $this->availableTemplates;
        $selectedTemplate = $this->selectedTemplate;
        $canGenerateZip = $this->canShield('generate');
        $totalCards = count($cards);
        $missingCards = array_values(array_filter($cards, fn (array $c): bool => ! ($c['has_photo'] ?? false)));
        $missingCount = count($missingCards);
        $readyCount = $totalCards - $missingCount;
    @endphp

    <div class="space-y-5">
        {{-- Top Source & Template Configuration Card --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-slate-900">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                {{-- Source Selector --}}
                <div class="lg:col-span-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-slate-700 dark:text-slate-200">1. Choose Employees to Generate</label>
                        <div class="inline-flex rounded-xl bg-slate-100 p-0.5 text-xs dark:bg-slate-800">
                            <button type="button" wire:click="$set('sourceMode', 'report')"
                                class="rounded-lg px-2.5 py-1 font-semibold transition cursor-pointer {{ $sourceMode === 'report' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-300' }}">
                                Print Batch
                            </button>
                            <button type="button" wire:click="$set('sourceMode', 'employees')"
                                class="rounded-lg px-2.5 py-1 font-semibold transition cursor-pointer {{ $sourceMode === 'employees' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-300' }}">
                                Pick Employees
                            </button>
                            <button type="button" wire:click="$set('sourceMode', 'requests')"
                                class="rounded-lg px-2.5 py-1 font-semibold transition cursor-pointer {{ $sourceMode === 'requests' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-300' }}">
                                Requests
                            </button>
                        </div>
                    </div>

                    @if ($sourceMode === 'report')
                        <div class="space-y-2.5">
                            <div>
                                <select wire:model.live="reportId"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-900 dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                    <option value="">Select an ID Card Print Batch...</option>
                                    @foreach ($this->reports as $rpt)
                                        <option value="{{ $rpt->id }}">
                                            {{ $rpt->title }} ({{ $rpt->total_records }} cards • {{ $rpt->batch_date?->format('d M Y') }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <select wire:model.live="reportDepartment"
                                    class="rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                    @foreach ($this->reportDepartments as $dept)
                                        <option value="{{ $dept }}">{{ $dept === 'ALL' ? 'All Departments' : $dept }}</option>
                                    @endforeach
                                </select>

                                <select wire:model.live="reportStatus"
                                    class="rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                    <option value="ALL">All Card Statuses</option>
                                    <option value="pending">Pending</option>
                                    <option value="sent for print">Sent for Print</option>
                                    <option value="printed">Printed</option>
                                    <option value="in office">In Office</option>
                                    <option value="released">Released</option>
                                    <option value="on hold">On Hold</option>
                                </select>
                            </div>

                            @if (! empty($selectedItemIds))
                                <div class="flex items-center justify-between rounded-xl border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs text-sky-800 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-200">
                                    <span>Filtered to <strong>{{ count($selectedItemIds) }}</strong> selected table rows.</span>
                                    <button type="button" wire:click="$set('selectedItemIds', []); $wire.refreshCardsPayload()"
                                        class="font-semibold underline cursor-pointer">
                                        Show All Batch
                                    </button>
                                </div>
                            @endif
                        </div>
                    @elseif ($sourceMode === 'requests')
                        <div class="space-y-2.5">
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-slate-500">Issued Date</label>
                                    <input type="date" wire:model.live="customIssuedDate"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                </div>
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-slate-500">Expiry Date</label>
                                    <input type="date" wire:model.live="customExpiryDate"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <input type="text" wire:model.live.debounce.250ms="requestSearch" placeholder="Search ID card requests..."
                                    class="flex-1 rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                @if (! empty($selectedRequestIds))
                                    <button type="button" wire:click="clearSelectedRequests"
                                        class="shrink-0 text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer">
                                        Clear ({{ count($selectedRequestIds) }})
                                    </button>
                                @endif
                            </div>

                            <div class="max-h-36 overflow-y-auto rounded-xl border border-slate-200 p-1.5 space-y-1 dark:border-white/10">
                                @foreach ($this->requestDirectoryOptions as $reqOpt)
                                    @php $isChecked = in_array($reqOpt['id'], $selectedRequestIds, true); @endphp
                                    <button type="button" wire:click="toggleRequestSelection({{ $reqOpt['id'] }})"
                                        class="flex w-full items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs transition cursor-pointer {{ $isChecked ? 'bg-orange-50 text-orange-900 dark:bg-orange-500/20 dark:text-orange-100 font-semibold' : 'hover:bg-slate-50 text-slate-700 dark:hover:bg-slate-800 dark:text-slate-300' }}">
                                        <span class="truncate">
                                            #{{ $reqOpt['id'] }} • {{ $reqOpt['employee_code'] ?: 'Custom' }} — {{ $reqOpt['employee_name'] }}
                                            @if ($reqOpt['department'])
                                                ({{ $reqOpt['department'] }})
                                            @endif
                                        </span>
                                        <span class="shrink-0 text-[10px] font-semibold {{ $isChecked ? 'text-orange-600 dark:text-orange-300' : 'text-slate-400' }}">
                                            {{ $isChecked ? 'Selected' : ucwords($reqOpt['status']) }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="space-y-2.5">
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-slate-500">Issued Date</label>
                                    <input type="date" wire:model.live="customIssuedDate"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                </div>
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-slate-500">Expiry Date</label>
                                    <input type="date" wire:model.live="customExpiryDate"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <input type="text" wire:model.live.debounce.250ms="employeeSearch" placeholder="Search code or name..."
                                    class="rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 dark:border-white/15 dark:bg-slate-800 dark:text-white">

                                <select wire:model.live="customDepartmentId"
                                    class="rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                    <option value="">All Departments</option>
                                    @foreach ($this->departmentsList as $dId => $dName)
                                        <option value="{{ $dId }}">{{ $dName }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="flex items-center justify-between gap-2">
                                <button type="button" wire:click="addAllVisibleDepartmentEmployees"
                                    class="rounded-lg border border-sky-300 bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-800 hover:bg-sky-100 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-200 cursor-pointer">
                                    + Select Visible Listed ({{ count($this->employeeDirectoryOptions) }})
                                </button>
                                @if (! empty($selectedEmployeeCodes))
                                    <button type="button" wire:click="clearSelectedEmployees"
                                        class="text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer">
                                        Clear Selected ({{ count($selectedEmployeeCodes) }})
                                    </button>
                                @endif
                            </div>

                            <div class="max-h-36 overflow-y-auto rounded-xl border border-slate-200 p-1.5 space-y-1 dark:border-white/10">
                                @foreach ($this->employeeDirectoryOptions as $emp)
                                    @php $isChecked = in_array($emp['employee_code'], $selectedEmployeeCodes, true); @endphp
                                    <button type="button" wire:click="toggleEmployeeSelection('{{ $emp['employee_code'] }}')"
                                        class="flex w-full items-center justify-between rounded-lg px-2.5 py-1.5 text-left text-xs transition cursor-pointer {{ $isChecked ? 'bg-orange-50 text-orange-900 dark:bg-orange-500/20 dark:text-orange-100 font-semibold' : 'hover:bg-slate-50 text-slate-700 dark:hover:bg-slate-800 dark:text-slate-300' }}">
                                        <span>{{ $emp['employee_code'] }} — {{ $emp['name'] }} ({{ $emp['department'] }})</span>
                                        <span class="text-[10px] {{ $emp['has_photo'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                            {{ $isChecked ? 'Selected' : ($emp['has_photo'] ? 'Photo Ready' : 'No Photo') }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Template Selector --}}
                <div class="lg:col-span-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-slate-700 dark:text-slate-200">2. Select ID Card Template</label>
                        <div class="flex items-center gap-2 text-xs">
                            @if ($this->editTemplateUrl)
                                <a href="{{ $this->editTemplateUrl }}" class="font-semibold text-orange-600 hover:underline">
                                    Edit Template
                                </a>
                            @endif
                            <a href="{{ $this->createTemplateUrl }}" class="font-semibold text-sky-600 hover:underline">
                                + New Template
                            </a>
                        </div>
                    </div>

                    @if ($templates->isEmpty())
                        <div class="rounded-xl border border-dashed border-amber-300 bg-amber-50 p-4 text-xs text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                            No active ID card templates exist yet.
                            <a href="{{ $this->createTemplateUrl }}" class="mt-2 inline-block font-bold underline">Create your first template in Studio</a>
                        </div>
                    @else
                        <select wire:model.live="templateId"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-900 dark:border-white/15 dark:bg-slate-800 dark:text-white">
                            @foreach ($templates as $tpl)
                                <option value="{{ $tpl->id }}">
                                    {{ $tpl->name }} ({{ (float) $tpl->width_mm }}×{{ (float) $tpl->height_mm }} mm • {{ ucfirst($tpl->orientation) }} • {{ $tpl->dpi }} DPI){{ $tpl->is_default ? ' [Default]' : '' }}
                                </option>
                            @endforeach
                        </select>

                        @if ($selectedTemplate)
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-slate-500">JPG Quality (%)</label>
                                    <input type="number" min="60" max="100" wire:model.live="jpgQuality"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                </div>
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-slate-500">ZIP File Name</label>
                                    <input type="text" wire:model.blur="zipFilename"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                </div>
                            </div>

                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-[11px] text-slate-600 dark:border-white/10 dark:bg-slate-800/60 dark:text-slate-300">
                                Output format: <strong class="text-slate-900 dark:text-white">CWD001 - Prabal Pradhan.jpg</strong>
                                • {{ $selectedTemplate->getCanvasWidthPx() }} × {{ $selectedTemplate->getCanvasHeightPx() }} px
                            </div>
                        @endif
                    @endif
                </div>

                {{-- Readiness Summary --}}
                <div class="lg:col-span-3 space-y-2.5">
                    <div class="text-xs font-bold text-slate-700 dark:text-slate-200">3. Photo Readiness Check</div>
                    <div class="grid grid-cols-3 gap-2">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-2.5 dark:border-white/10 dark:bg-slate-800">
                            <div class="text-[11px] text-slate-500 dark:text-slate-400">Queued</div>
                            <div class="text-xl font-bold text-slate-900 dark:text-white">{{ $totalCards }}</div>
                        </div>
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-2.5 dark:border-emerald-500/30 dark:bg-emerald-500/15">
                            <div class="text-[11px] text-emerald-700 dark:text-emerald-300">Ready</div>
                            <div class="text-xl font-bold text-emerald-700 dark:text-emerald-300">{{ $readyCount }}</div>
                        </div>
                        <div class="rounded-xl border {{ $missingCount > 0 ? 'border-amber-300 bg-amber-50 dark:border-amber-500/40 dark:bg-amber-500/15' : 'border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-slate-800' }} p-2.5">
                            <div class="text-[11px] {{ $missingCount > 0 ? 'text-amber-800 dark:text-amber-300' : 'text-slate-500' }}">Missing</div>
                            <div class="text-xl font-bold {{ $missingCount > 0 ? 'text-amber-700 dark:text-amber-300' : 'text-slate-500' }}">{{ $missingCount }}</div>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">If Employee Has No Photo:</label>
                        <select wire:model.live="missingPhotoPolicy"
                            class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                            <option value="skip">Skip employees missing a photo (Export Ready only)</option>
                            <option value="placeholder">Generate anyway (circle initials fallback)</option>
                        </select>
                    </div>

                    <button type="button" wire:click="refreshCardsPayload"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-slate-800 dark:text-slate-200 cursor-pointer">
                        Refresh Photo Status
                    </button>
                </div>
            </div>
        </div>

        {{-- Missing Photo Warning & Direct Inline Upload Panel --}}
        @if ($missingCount > 0)
            <div class="rounded-2xl border border-amber-300 bg-amber-50/90 p-4 shadow-xs dark:border-amber-500/40 dark:bg-amber-950/30">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-amber-950 dark:text-amber-200">
                            {{ $missingCount }} {{ $missingCount === 1 ? 'employee is' : 'employees are' }} missing a Circle ID Photo
                        </h3>
                        <p class="mt-0.5 text-xs text-amber-800 dark:text-amber-300">
                            Upload missing portrait photos directly below using the circular cropper, or keep "Skip missing" selected above to export only ready ID cards.
                        </p>
                    </div>
                </div>

                <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($missingCards as $mCard)
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-amber-200 bg-white px-3 py-2 text-xs dark:border-amber-500/30 dark:bg-slate-900">
                            <div class="min-w-0">
                                <div class="truncate font-bold text-slate-900 dark:text-white">
                                    {{ $mCard['employee_code'] }} — {{ $mCard['employee_name'] }}
                                </div>
                                <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ $mCard['department'] ?: 'Unassigned' }}{{ $mCard['designation'] ? ' • '.$mCard['designation'] : '' }}
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-1.5">
                                @if (! empty($mCard['id_photo_id']))
                                    <button type="button"
                                        wire:click="openUploadPhotoModal({{ (int) $mCard['id_photo_id'] }})"
                                        class="rounded-lg bg-orange-600 px-2.5 py-1.5 text-[11px] font-semibold text-white hover:bg-orange-700 cursor-pointer">
                                        Save DB Photo
                                    </button>
                                @endif
                                <button type="button"
                                    wire:click="openOverrideCardModal('{{ $mCard['key'] }}')"
                                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-slate-800 dark:text-slate-200 cursor-pointer">
                                    Temp Photo / Override
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Client-Side Canvas Batch Renderer, Live Preview & ZIP Export Bar --}}
        <div
            wire:ignore
            x-data="idCardBatchGenerator(@js($this->generatorBootstrap))"
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-slate-900 space-y-4"
        >
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4 dark:border-white/10">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Print Output Preview & Batch ZIP Export</h3>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        <span x-text="exportCountLabel()"></span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($canGenerateZip)
                        <template x-if="selectedPreviewCard">
                            <button type="button" @click="downloadSingleSelected()" :disabled="!template || exporting"
                                class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40 dark:border-white/15 dark:bg-slate-800 dark:text-slate-200 cursor-pointer">
                                Download Highlighted Card (.jpg)
                            </button>
                        </template>

                        <button type="button" @click="startZipGeneration()" :disabled="!template || exportableCards().length === 0 || exporting"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-bold text-white shadow-xs hover:bg-emerald-700 disabled:opacity-40 cursor-pointer">
                            <span x-text="exporting ? progressText : `Generate & Download ZIP (${exportableCards().length} JPGs)`"></span>
                        </button>
                    @else
                        <span class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                            Preview Only — Export permission required to download JPG/ZIP files
                        </span>
                    @endif
                </div>
            </div>

            {{-- Progress Bar during ZIP Build --}}
            <div x-show="exporting || lastCompletedMsg" x-cloak class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 dark:border-emerald-500/30 dark:bg-emerald-950/30">
                <div class="flex items-center justify-between text-xs font-semibold text-emerald-900 dark:text-emerald-200">
                    <span x-text="progressText || lastCompletedMsg"></span>
                    <span x-show="exporting" x-text="`${progressPercent}%`"></span>
                </div>
                <div x-show="exporting" class="mt-2 h-2 w-full overflow-hidden rounded-full bg-emerald-200 dark:bg-emerald-900">
                    <div class="h-full bg-emerald-600 transition-all duration-150" :style="`width: ${progressPercent}%`"></div>
                </div>
            </div>

            {{-- Preview Area: Highlighted Inspector + Visual Card Grid --}}
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 items-start">
                {{-- Selected Large Preview Card --}}
                <div class="lg:col-span-4 rounded-2xl border border-slate-200 bg-slate-100/80 p-4 dark:border-white/10 dark:bg-slate-950 flex flex-col items-center">
                    <div class="mb-2.5 flex w-full items-center justify-between text-xs">
                        <span class="font-bold text-slate-700 dark:text-slate-200">Full Preview</span>
                        <span class="truncate max-w-[200px] font-mono text-[11px] text-slate-500"
                            x-text="selectedPreviewCard ? `${selectedPreviewCard.filename_base}.jpg` : ''"></span>
                    </div>

                    <canvas x-ref="mainPreviewCanvas" class="max-w-full rounded-lg shadow-lg ring-1 ring-slate-900/10" style="max-height: 440px;"></canvas>

                    <template x-if="selectedPreviewCard">
                        <div class="mt-3 w-full rounded-xl border border-slate-200 bg-white p-2.5 text-[11px] text-slate-600 dark:border-white/10 dark:bg-slate-900 dark:text-slate-300 space-y-2">
                            <div class="space-y-1">
                                <div><strong>Issued:</strong> <span x-text="selectedPreviewCard.issued_date || 'Not set'"></span> • <strong>Expiry:</strong> <span x-text="selectedPreviewCard.expiry_date || 'Not set'"></span></div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span><strong>Output JPG:</strong> <span class="font-mono" x-text="`${selectedPreviewCard.filename_base}.jpg`"></span></span>
                                    <span x-show="selectedPreviewCard.has_overrides" x-cloak
                                        class="inline-flex rounded-full bg-orange-100 px-2 py-0.5 text-[10px] font-bold text-orange-800 dark:bg-orange-500/20 dark:text-orange-300">
                                        Overridden (Export Only)
                                    </span>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pt-1 border-t border-slate-100 dark:border-white/10">
                                <button type="button"
                                    @click="$wire.openOverrideCardModal(selectedPreviewCard.key)"
                                    class="inline-flex items-center gap-1 rounded-lg bg-sky-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-sky-700 cursor-pointer">
                                    Override Card Data
                                </button>
                                <button type="button"
                                    x-show="selectedPreviewCard.has_overrides"
                                    x-cloak
                                    @click="$wire.resetCardOverride(selectedPreviewCard.key)"
                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-slate-800 dark:text-slate-200 cursor-pointer">
                                    Reset
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Queued Employees List --}}
                <div class="lg:col-span-8 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Queued Employees (Click any row to inspect preview)</span>
                        <input type="text" x-model="tableFilter" placeholder="Filter queued list..."
                            class="w-56 rounded-lg border border-slate-300 bg-slate-50 px-2.5 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                    </div>

                    <div class="max-h-[460px] overflow-y-auto rounded-xl border border-slate-200 dark:border-white/10">
                        <table class="w-full text-left text-xs">
                            <thead class="sticky top-0 bg-slate-50 text-[11px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                <tr>
                                    <th class="px-3 py-2">#</th>
                                    <th class="px-3 py-2">JPG Filename Inside ZIP</th>
                                    <th class="px-3 py-2">Department</th>
                                    <th class="px-3 py-2">Dates</th>
                                    <th class="px-3 py-2">Photo</th>
                                    <th class="px-3 py-2 text-right">Data Override</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                                <template x-if="filteredCards().length === 0">
                                    <tr>
                                        <td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500">
                                            No employees loaded yet. Choose a Print Batch, Employees, or Requests above.
                                        </td>
                                    </tr>
                                </template>
                                <template x-for="(card, idx) in filteredCards()" :key="card.key">
                                    <tr @click="selectCardForPreview(card)"
                                        :class="selectedPreviewCard?.key === card.key ? 'bg-orange-50/70 dark:bg-orange-500/15' : 'hover:bg-slate-50 dark:hover:bg-slate-800/50'"
                                        class="cursor-pointer transition">
                                        <td class="px-3 py-2 text-slate-400" x-text="idx + 1"></td>
                                        <td class="px-3 py-2 font-semibold text-slate-900 dark:text-white">
                                            <span x-text="`${card.filename_base}.jpg`"></span>
                                        </td>
                                        <td class="px-3 py-2 text-slate-600 dark:text-slate-300" x-text="card.department || '—'"></td>
                                        <td class="px-3 py-2 text-[11px] text-slate-500 dark:text-slate-400"
                                            x-text="[card.issued_date, card.expiry_date].filter(Boolean).join(' → ') || '—'"></td>
                                        <td class="px-3 py-2">
                                            <span :class="card.has_photo ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300'"
                                                class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold"
                                                x-text="card.has_temp_photo ? 'Temp Photo' : (card.has_photo ? 'Ready' : (missingPhotoPolicy === 'skip' ? 'Missing (Skipped)' : 'Missing (Initials)'))"></span>
                                        </td>
                                        <td class="px-3 py-2 text-right">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button"
                                                    @click.stop="$wire.openOverrideCardModal(card.key)"
                                                    :class="card.has_overrides ? 'bg-orange-100 text-orange-800 border-orange-300 dark:bg-orange-500/20 dark:text-orange-200 dark:border-orange-500/40' : 'bg-white text-slate-700 border-slate-300 dark:bg-slate-800 dark:text-slate-200 dark:border-white/15'"
                                                    class="rounded-lg border px-2 py-0.5 text-[11px] font-semibold hover:brightness-95 cursor-pointer"
                                                    x-text="card.has_overrides ? 'Edited' : 'Override'">
                                                </button>
                                                <button type="button"
                                                    x-show="card.has_overrides"
                                                    x-cloak
                                                    @click.stop="$wire.resetCardOverride(card.key)"
                                                    class="text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer">
                                                    Reset
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function idCardBatchGenerator(initialPayload) {
            return {
                template: initialPayload.template || null,
                cards: initialPayload.cards || [],
                availableFonts: initialPayload.availableFonts || [],
                jpgQuality: initialPayload.jpgQuality || 96,
                zipFilename: initialPayload.zipFilename || 'id-cards.zip',
                missingPhotoPolicy: initialPayload.missingPhotoPolicy || 'skip',
                selectedPreviewCard: (initialPayload.cards && initialPayload.cards[0]) || null,
                tableFilter: '',
                exporting: false,
                progressPercent: 0,
                progressText: '',
                lastCompletedMsg: '',
                _initialized: false,

                init() {
                    if (this._initialized) {
                        return;
                    }
                    this._initialized = true;

                    this.$wire.on('id-card-generator-updated', (event) => {
                        const data = event.payload || event;
                        this.template = data.template || null;
                        this.cards = data.cards || [];
                        this.availableFonts = data.availableFonts || [];
                        this.jpgQuality = data.jpgQuality || 96;
                        this.zipFilename = data.zipFilename || 'id-cards.zip';
                        this.missingPhotoPolicy = data.missingPhotoPolicy || 'skip';

                        if (this.selectedPreviewCard) {
                            const updated = this.cards.find((c) => c.key === this.selectedPreviewCard.key);
                            this.selectedPreviewCard = updated || this.cards[0] || null;
                        } else {
                            this.selectedPreviewCard = this.cards[0] || null;
                        }
                        this.renderMainPreview();
                    });

                    this.$nextTick(() => this.renderMainPreview());
                },

                filteredCards() {
                    const q = (this.tableFilter || '').trim().toLowerCase();
                    if (!q) return this.cards;
                    return this.cards.filter((c) =>
                        String(c.filename_base || '').toLowerCase().includes(q)
                        || String(c.department || '').toLowerCase().includes(q)
                        || String(c.designation || '').toLowerCase().includes(q)
                    );
                },

                exportableCards() {
                    if (this.missingPhotoPolicy === 'placeholder') {
                        return this.cards;
                    }
                    return this.cards.filter((c) => c.has_photo);
                },

                exportCountLabel() {
                    const ready = this.exportableCards().length;
                    const total = this.cards.length;
                    if (!this.template) return 'Select or create an active ID Card template first.';
                    return `${ready} of ${total} card(s) will be generated into ${this.zipFilename}`;
                },

                selectCardForPreview(card) {
                    this.selectedPreviewCard = card;
                    this.renderMainPreview();
                },

                async renderMainPreview() {
                    const canvas = this.$refs.mainPreviewCanvas;
                    if (!canvas || !window.WaldoIdCardEngine || !this.template) {
                        return;
                    }
                    const card = this.selectedPreviewCard || { employee_code: 'CWD001', employee_name: 'Sample Employee', variables: {} };
                    await window.WaldoIdCardEngine.renderCardToCanvas(canvas, this.template, card, {
                        showGuides: false,
                        showCornerMask: true,
                        availableFonts: this.availableFonts,
                    });
                },

                async downloadSingleSelected() {
                    if (!this.template || !this.selectedPreviewCard || !window.WaldoIdCardEngine) return;
                    this.exporting = true;
                    this.progressText = `Rendering ${this.selectedPreviewCard.filename_base}.jpg...`;
                    try {
                        const blob = await window.WaldoIdCardEngine.exportCardJpgBlob(this.template, this.selectedPreviewCard, {
                            availableFonts: this.availableFonts,
                            jpgQuality: this.jpgQuality,
                        });
                        window.WaldoIdCardEngine.triggerBlobDownload(blob, `${this.selectedPreviewCard.filename_base}.jpg`);
                        if (this.selectedPreviewCard.request_id) {
                            await this.$wire.markExportedRequestsAsDesigned([this.selectedPreviewCard.request_id]);
                        }
                    } finally {
                        this.exporting = false;
                        this.progressText = '';
                    }
                },

                async startZipGeneration() {
                    const targetCards = this.exportableCards();
                    if (!this.template || targetCards.length === 0 || !window.WaldoIdCardEngine) {
                        return;
                    }

                    this.exporting = true;
                    this.lastCompletedMsg = '';
                    this.progressPercent = 0;
                    this.progressText = `Preparing ${targetCards.length} ID cards...`;

                    try {
                        const zipBlob = await window.WaldoIdCardEngine.generateBatchZip(this.template, targetCards, {
                            availableFonts: this.availableFonts,
                            jpgQuality: this.jpgQuality,
                            onProgress: ({ current, total, filename }) => {
                                this.progressPercent = Math.round((current / total) * 85);
                                this.progressText = `Rendered ${current} / ${total}: ${filename}`;
                            },
                            onZipProgress: (pct) => {
                                this.progressPercent = 85 + Math.round((pct / 100) * 15);
                                this.progressText = `Packaging ZIP (${pct}%)...`;
                            },
                        });

                        const rawName = (this.zipFilename || 'id-cards').trim();
                        const finalZipName = rawName.toLowerCase().endsWith('.zip') ? rawName : `${rawName}.zip`;
                        window.WaldoIdCardEngine.triggerBlobDownload(zipBlob, finalZipName);
                        this.lastCompletedMsg = `Downloaded ${finalZipName} with ${targetCards.length} print-ready JPG files.`;

                        const exportedReqIds = targetCards.map((c) => c.request_id).filter(Boolean);
                        if (exportedReqIds.length > 0) {
                            await this.$wire.markExportedRequestsAsDesigned(exportedReqIds);
                        }
                    } catch (err) {
                        alert(err?.message || 'Could not generate ID cards ZIP.');
                    } finally {
                        this.exporting = false;
                        this.progressText = '';
                    }
                },
            };
        }
    </script>
</x-filament-panels::page>
