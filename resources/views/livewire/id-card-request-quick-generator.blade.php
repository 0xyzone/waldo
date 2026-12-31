<div class="space-y-4">
    <x-id-card-assets />

    @php
        $record = $this->requestRecord;
        $payload = $this->quickPayload;
        $card = $payload['card'] ?? null;
        $templates = $this->availableTemplates;
        $groupedFields = collect($this->fieldDefinitions)->groupBy('category');
        $canGenerate = (bool) ($payload['canGenerate'] ?? false);
        $photoAllowed = in_array('photo', \App\Services\IdCardVariableService::allowedKeys(), true);
    @endphp

    @if (! $record || ! $card)
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 dark:border-rose-500/30 dark:bg-rose-950/30 dark:text-rose-200">
            This ID card request record could not be loaded.
        </div>
    @else
        {{-- Top Request Meta & Link --}}
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs dark:border-white/10 dark:bg-slate-800/60">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-bold text-slate-900 dark:text-white">Request #{{ $record->id }}</span>
                <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-semibold text-slate-700 dark:bg-slate-700 dark:text-slate-200">
                    {{ $record->source === 'employee' ? 'Existing Employee' : 'Custom Entry' }}
                </span>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $record->status === 'pending' ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300' : 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-300' }}">
                    Status: {{ ucwords((string) $record->status) }}
                </span>
                @if ($record->status === 'pending')
                    <span class="text-[11px] text-slate-500 dark:text-slate-400">
                        • Downloading automatically marks as <strong>Designed</strong>
                    </span>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <button type="button"
                    wire:click="resetToRequestDefaults"
                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-slate-800 dark:text-slate-200 cursor-pointer">
                    Reset Fields
                </button>
                @if (! empty($payload['openInGeneratorUrl']))
                    <a href="{{ $payload['openInGeneratorUrl'] }}"
                        class="inline-flex items-center gap-1 rounded-lg border border-sky-300 bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-800 hover:bg-sky-100 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-200">
                        <x-heroicon-m-arrow-top-right-on-square class="h-3.5 w-3.5" />
                        Open Full Generator
                    </a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 items-start">
            {{-- Left Column: Template, Temp Photo & Field Overrides --}}
            <div wire:key="quick-generator-left-scroll-{{ $record->id }}" class="lg:col-span-7 space-y-3.5 max-h-[68vh] overflow-y-auto pr-1">
                <div class="rounded-xl border border-slate-200 bg-white p-3.5 space-y-3 dark:border-white/10 dark:bg-slate-900">
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-12">
                        <div class="sm:col-span-8">
                            <label class="mb-1 block text-[11px] font-bold text-slate-700 dark:text-slate-200">ID Card Template</label>
                            @if ($templates->isEmpty())
                                <div class="rounded-lg border border-amber-300 bg-amber-50 p-2 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-950/30 dark:text-amber-200">
                                    No active ID Card Templates found. Create one in ID Card Templates first.
                                </div>
                            @else
                                <select wire:model.live="templateId"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-900 dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                    @foreach ($templates as $tpl)
                                        <option value="{{ $tpl->id }}">
                                            {{ $tpl->name }} ({{ (float) $tpl->width_mm }}×{{ (float) $tpl->height_mm }} mm • {{ ucfirst($tpl->orientation) }}){{ $tpl->is_default ? ' [Default]' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                        <div class="sm:col-span-4">
                            <label class="mb-1 block text-[11px] font-bold text-slate-700 dark:text-slate-200">JPG Quality (%)</label>
                            <input type="number" min="60" max="100" wire:model.live="jpgQuality"
                                class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 dark:border-white/15 dark:bg-slate-800 dark:text-white" />
                        </div>
                    </div>

                    <x-id-card-date-tenure-controls
                        issued-model="issuedDate"
                        tenure-model="tenure"
                        expiry-model="expiryDate"
                        :tenure-value="$tenure"
                        :expiry-preview="\App\Models\IdCardPrintReport::formatExpiryPreview($expiryDate)"
                        size="sm"
                        key-prefix="quick-top"
                    />
                </div>

                @if ($photoAllowed)
                    <div class="space-y-1.5">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Circular Portrait Photo (Card Only)
                        </div>
                        <x-id-card-circle-cropper
                            state-path="tempPhotoDataUrl"
                            :base-photo-url="$card['base_photo_url'] ?? ($card['photo_url'] ?? null)"
                            helper-text="Upload and circle-crop a one-off photo for this card without modifying Employee ID Photos."
                        />
                    </div>
                @endif

                <div class="space-y-2.5">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Override Card Fields (Export Only — Master DB Untouched)
                    </div>

                    @foreach ($groupedFields as $category => $defs)
                        <div class="rounded-xl border border-slate-200 bg-white p-3 dark:border-white/10 dark:bg-slate-900 space-y-2">
                            <div class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $category }}</div>
                            @if ($category === 'Card Dates')
                                @php
                                    $cardDateKeys = $defs->pluck('key')->all();
                                @endphp
                                <x-id-card-date-tenure-controls
                                    issued-model="issuedDate"
                                    tenure-model="tenure"
                                    expiry-model="expiryDate"
                                    :tenure-value="$tenure"
                                    :expiry-preview="\App\Models\IdCardPrintReport::formatExpiryPreview($expiryDate)"
                                    :show-issued="in_array('issued_date', $cardDateKeys, true)"
                                    :show-expiry="in_array('expiry_date', $cardDateKeys, true)"
                                    size="sm"
                                    key-prefix="quick-override"
                                />
                            @else
                                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                    @foreach ($defs as $def)
                                        @php $varKey = (string) $def['key']; @endphp
                                        <div>
                                            <label class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                                                {{ $def['label'] }}
                                            </label>
                                            <input type="text"
                                                wire:model.live.debounce.150ms="overrideVars.{{ $varKey }}"
                                                placeholder="{{ $def['sample'] ?: 'Enter value...' }}"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 dark:border-white/15 dark:bg-slate-800 dark:text-white" />
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Right Column: Live Canvas Preview & Download --}}
            <div
                wire:ignore
                x-data="{
                    initialPayload: @js($payload),
                    template: null,
                    card: null,
                    availableFonts: [],
                    jpgQuality: 96,
                    exporting: false,
                    _initialized: false,
                    init() {
                        if (this._initialized) return;
                        this._initialized = true;

                        const payload = this.initialPayload || {};
                        this.template = payload.template || null;
                        this.card = payload.card || null;
                        this.availableFonts = payload.availableFonts || [];
                        this.jpgQuality = payload.jpgQuality || 96;

                        this.$wire.on('quick-id-card-updated', (event) => {
                            const data = event.payload || event;
                            const previousTempPhoto = this.card?.has_temp_photo ? this.card.photo_url : '';
                            this.template = data.template || null;
                            this.card = data.card || null;
                            this.availableFonts = data.availableFonts || [];
                            this.jpgQuality = data.jpgQuality || 96;

                            if (this.card && previousTempPhoto && !this.card.has_temp_photo && this.card.photo_required !== false) {
                                this.card.photo_url = previousTempPhoto;
                                this.card.has_photo = true;
                                this.card.has_temp_photo = true;
                            }

                            this.waitAndRender();
                        });

                        this.$nextTick(() => this.waitAndRender());
                    },
                    applyTempPhoto(dataUrl) {
                        if (!this.card) return;
                        if (dataUrl) {
                            this.card.photo_url = this.card.photo_required === false ? null : dataUrl;
                            this.card.has_photo = true;
                            this.card.has_temp_photo = true;
                            this.card.has_overrides = true;
                        } else {
                            this.card.photo_url = this.card.photo_required === false ? null : (this.card.base_photo_url || null);
                            this.card.has_photo = Boolean(this.card.base_photo_url);
                            this.card.has_temp_photo = false;
                        }
                        this.waitAndRender();
                    },
                    waitAndRender(attempts = 0) {
                        const canvas = this.$refs.previewCanvas;
                        if (!canvas || !this.template || !this.card) return;

                        if (!window.WaldoIdCardEngine) {
                            if (attempts < 40) {
                                setTimeout(() => this.waitAndRender(attempts + 1), 75);
                            }
                            return;
                        }

                        window.WaldoIdCardEngine.renderCardToCanvas(canvas, this.template, this.card, {
                            showGuides: false,
                            showCornerMask: true,
                            availableFonts: this.availableFonts,
                        });
                    },
                    async downloadCardJpg() {
                        if (!this.template || !this.card || !window.WaldoIdCardEngine) return;
                        this.exporting = true;
                        try {
                            const blob = await window.WaldoIdCardEngine.exportCardJpgBlob(this.template, this.card, {
                                availableFonts: this.availableFonts,
                                jpgQuality: this.jpgQuality,
                            });
                            window.WaldoIdCardEngine.triggerBlobDownload(blob, `${this.card.filename_base}.jpg`);
                            await this.$wire.markAsDesignedIfPending();
                        } finally {
                            this.exporting = false;
                        }
                    },
                }"
                @id-card-temp-photo-updated.window="if ($event.detail?.statePath === 'tempPhotoDataUrl') { applyTempPhoto($event.detail.dataUrl || ''); }"
                class="lg:col-span-5 rounded-2xl border border-slate-200 bg-slate-100/80 p-4 dark:border-white/10 dark:bg-slate-950 flex flex-col items-center space-y-3"
            >
                <div class="flex w-full items-center justify-between text-xs">
                    <span class="font-bold text-slate-700 dark:text-slate-200">Live Preview</span>
                    <span class="truncate max-w-[220px] font-mono text-[11px] text-slate-500 dark:text-slate-400"
                        x-text="card ? `${card.filename_base}.jpg` : ''"></span>
                </div>

                <canvas x-ref="previewCanvas" class="max-w-full rounded-lg shadow-lg ring-1 ring-slate-900/10" style="max-height: 410px;"></canvas>

                <template x-if="card">
                    <div class="w-full rounded-xl border border-slate-200 bg-white p-2.5 text-[11px] text-slate-600 dark:border-white/10 dark:bg-slate-900 dark:text-slate-300 space-y-1">
                        <div><strong>Filename:</strong> <span class="font-mono" x-text="`${card.filename_base}.jpg`"></span></div>
                        <div class="flex items-center justify-between">
                            <span><strong>Photo:</strong> <span x-text="card.has_temp_photo ? 'Temp Override' : (card.has_photo ? 'Directory Ready' : 'Missing (Initials Fallback)')"></span></span>
                            <span x-show="card.has_overrides" x-cloak class="rounded-full bg-orange-100 px-2 py-0.5 text-[10px] font-bold text-orange-800 dark:bg-orange-500/20 dark:text-orange-300">
                                Overridden
                            </span>
                        </div>
                    </div>
                </template>

                @if ($canGenerate)
                    <button type="button"
                        @click="downloadCardJpg()"
                        wire:loading.attr="disabled"
                        :disabled="!template || !card || exporting"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-xs hover:bg-emerald-700 disabled:opacity-40 cursor-pointer transition">
                        <x-heroicon-m-arrow-down-tray class="h-4 w-4" />
                        <span x-text="exporting ? 'Generating JPG...' : 'Download Designed Card (.jpg)'"></span>
                    </button>
                @else
                    <div class="w-full rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-center text-[11px] font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                        Preview Only — Generate permission required to download JPG.
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
