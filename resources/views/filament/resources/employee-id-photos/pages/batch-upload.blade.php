<x-filament-panels::page>
    @vite(['resources/js/id-card-engine.js'])

    @php
        $bootstrap = $this->getUploaderBootstrap();
    @endphp

    <style>
        .alpha-checkerboard {
            background-color: #f1f5f9;
            background-image:
                linear-gradient(45deg, #e2e8f0 25%, transparent 25%),
                linear-gradient(-45deg, #e2e8f0 25%, transparent 25%),
                linear-gradient(45deg, transparent 75%, #e2e8f0 75%),
                linear-gradient(-45deg, transparent 75%, #e2e8f0 75%);
            background-size: 12px 12px;
            background-position: 0 0, 0 6px, 6px -6px, -6px 0;
        }
        .dark .alpha-checkerboard {
            background-color: #0f172a;
            background-image:
                linear-gradient(45deg, #1e293b 25%, transparent 25%),
                linear-gradient(-45deg, #1e293b 25%, transparent 25%),
                linear-gradient(45deg, transparent 75%, #1e293b 75%),
                linear-gradient(-45deg, transparent 75%, #1e293b 75%);
        }
    </style>

    <div
        x-data="idPhotoBatchUploader(@js($bootstrap))"
        class="space-y-5"
    >
        {{-- Top Setup & Dropzone Grid --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            {{-- Dropzone & File/ZIP/Folder Pickers --}}
            <div class="lg:col-span-7 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-slate-900 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">
                            1. Drop Photos, Folders, or ZIP Archives
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-400">
                            Files are matched automatically by employee code (e.g.
                            <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[11px] text-slate-800 dark:bg-slate-800 dark:text-slate-200">CWD001.png</code>,
                            <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[11px] text-slate-800 dark:bg-slate-800 dark:text-slate-200">cwd001.jpg</code>,
                            <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[11px] text-slate-800 dark:bg-slate-800 dark:text-slate-200">CWD001 - Name.png</code>).
                        </p>
                    </div>
                    <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300"
                        x-text="directoryCountLabel()"></span>
                </div>

                <div
                    @dragover.prevent="isDragging = true"
                    @dragleave.prevent="isDragging = false"
                    @drop.prevent="handleDrop($event)"
                    :class="isDragging
                        ? 'border-orange-500 bg-orange-50/70 dark:border-orange-400 dark:bg-orange-500/10'
                        : 'border-slate-300 bg-slate-50/70 hover:border-orange-400 dark:border-white/15 dark:bg-slate-800/40 dark:hover:border-orange-400/60'"
                    class="relative flex flex-col items-center justify-center rounded-2xl border-2 border-dashed px-6 py-8 text-center transition"
                >
                    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-orange-100 text-orange-600 dark:bg-orange-500/20 dark:text-orange-400">
                        <x-heroicon-o-arrow-up-tray class="h-6 w-6" />
                    </div>

                    <div class="text-sm font-bold text-slate-900 dark:text-white">
                        Drag &amp; drop employee photos, a whole folder, or a .ZIP file here
                    </div>
                    <p class="mt-1 max-w-lg text-xs text-slate-600 dark:text-slate-400">
                        Supports PNG, JPG, JPEG, WebP, and ZIP archives. Pre-cropped circle PNGs keep their transparency cleanly; regular square/rectangular photos are automatically center-cropped into transparent circles.
                    </p>

                    <div class="mt-4 flex flex-wrap items-center justify-center gap-2.5">
                        <button
                            type="button"
                            :disabled="scanning || uploading"
                            @click="$refs.filesInput.click()"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-orange-600 px-4 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-orange-700 disabled:opacity-50 cursor-pointer"
                        >
                            <x-heroicon-m-photo class="h-4 w-4" />
                            <span>Select Images / ZIP</span>
                        </button>

                        <button
                            type="button"
                            :disabled="scanning || uploading"
                            @click="$refs.folderInput.click()"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-800 shadow-xs transition hover:bg-slate-100 dark:border-white/15 dark:bg-slate-800 dark:text-white dark:hover:bg-slate-700 disabled:opacity-50 cursor-pointer"
                        >
                            <x-heroicon-m-folder-open class="h-4 w-4 text-orange-500" />
                            <span>Choose Folder</span>
                        </button>

                        <button
                            type="button"
                            x-show="items.length > 0 && !uploading"
                            x-cloak
                            @click="clearBatch()"
                            class="inline-flex items-center gap-1 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-200 cursor-pointer"
                        >
                            <x-heroicon-m-trash class="h-3.5 w-3.5" />
                            <span>Clear List</span>
                        </button>
                    </div>

                    <input
                        x-ref="filesInput"
                        type="file"
                        multiple
                        accept=".png,.jpg,.jpeg,.webp,.zip,image/png,image/jpeg,image/webp,application/zip,application/x-zip-compressed"
                        class="hidden"
                        @change="handleInputChange($event)"
                    >
                    <input
                        x-ref="folderInput"
                        type="file"
                        webkitdirectory
                        directory
                        multiple
                        class="hidden"
                        @change="handleInputChange($event)"
                    >
                </div>

                {{-- Scanning / Parsing Banner --}}
                <div x-show="scanning" x-cloak class="flex items-center gap-2.5 rounded-xl border border-sky-200 bg-sky-50 px-3.5 py-2.5 text-xs font-medium text-sky-900 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-100">
                    <svg class="h-4 w-4 animate-spin text-sky-600 dark:text-sky-300" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span x-text="scanProgressText"></span>
                </div>

                <div x-show="noticeMessage" x-cloak class="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-100" x-text="noticeMessage"></div>
            </div>

            {{-- Right Options, Counters & Upload Button --}}
            <div class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-slate-900 flex flex-col justify-between gap-4">
                <div class="space-y-3.5">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">
                        2. Options &amp; Match Summary
                    </h2>

                    {{-- Overwrite Toggle --}}
                    <label class="flex items-start justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-white/10 dark:bg-slate-800/60 cursor-pointer">
                        <div>
                            <div class="text-xs font-bold text-slate-900 dark:text-white">
                                Overwrite existing employee photos
                            </div>
                            <div class="mt-0.5 text-[11px] text-slate-600 dark:text-slate-400">
                                Off by default so already-uploaded portraits stay protected unless enabled.
                            </div>
                        </div>
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="overwriteExisting.toString()"
                            :disabled="uploading"
                            @click="toggleOverwrite()"
                            :class="overwriteExisting ? 'bg-orange-600' : 'bg-slate-300 dark:bg-slate-700'"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-150 disabled:opacity-50"
                        >
                            <span
                                :class="overwriteExisting ? 'translate-x-5' : 'translate-x-0'"
                                class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-xs transition duration-150"
                            ></span>
                        </button>
                    </label>

                    {{-- Summary Stat Pills --}}
                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 lg:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 dark:border-white/10 dark:bg-slate-800/50">
                            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Scanned</div>
                            <div class="mt-0.5 text-lg font-extrabold text-slate-900 dark:text-white" x-text="stats().total">0</div>
                        </div>
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 dark:border-emerald-500/25 dark:bg-emerald-500/10">
                            <div class="text-[11px] font-medium text-emerald-700 dark:text-emerald-300">Ready to Link</div>
                            <div class="mt-0.5 text-lg font-extrabold text-emerald-800 dark:text-emerald-200" x-text="stats().ready">0</div>
                        </div>
                        <div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 dark:border-amber-500/25 dark:bg-amber-500/10">
                            <div class="text-[11px] font-medium text-amber-800 dark:text-amber-300">Skipped (Existing)</div>
                            <div class="mt-0.5 text-lg font-extrabold text-amber-900 dark:text-amber-200" x-text="stats().skipped">0</div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 dark:border-white/10 dark:bg-slate-800/50">
                            <div class="text-[11px] font-medium text-slate-600 dark:text-slate-400">Unmatched / Dupes</div>
                            <div class="mt-0.5 text-lg font-extrabold text-slate-800 dark:text-slate-200" x-text="stats().unmatchedOrDuplicate">0</div>
                        </div>
                    </div>
                </div>

                {{-- Upload Progress & Primary Submit --}}
                <div class="space-y-2.5 pt-1">
                    <div x-show="uploading || finishedSummary" x-cloak class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs font-semibold">
                            <span class="text-slate-700 dark:text-slate-200" x-text="uploadStatusLabel()"></span>
                            <span class="font-mono text-orange-600 dark:text-orange-400" x-text="uploadPercent + '%'"></span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                            <div
                                class="h-full rounded-full transition-all duration-200"
                                :class="finishedSummary && uploadStats.errors > 0 ? 'bg-amber-500' : 'bg-emerald-500'"
                                :style="`width: ${uploadPercent}%`"
                            ></div>
                        </div>
                    </div>

                    <button
                        type="button"
                        :disabled="uploading || scanning || stats().ready === 0"
                        @click="startBatchUpload()"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-xs font-extrabold text-white shadow-xs transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-40 cursor-pointer"
                    >
                        <x-heroicon-m-check-circle class="h-4 w-4" />
                        <span x-show="!uploading" x-text="`Upload & Link ${stats().ready} Matched Photo${stats().ready === 1 ? '' : 's'}`"></span>
                        <span x-show="uploading" x-cloak x-text="`Uploading Batch (${uploadStats.processed} / ${uploadStats.total})...`"></span>
                    </button>

                    <div x-show="finishedSummary" x-cloak class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-900 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-100">
                        <span x-text="finishedSummary"></span>
                        <div class="flex items-center gap-3">
                            <button
                                type="button"
                                x-show="!uploading && stats().errors > 0"
                                @click="retryFailed()"
                                class="font-bold text-rose-700 underline hover:no-underline dark:text-rose-300 cursor-pointer"
                            >
                                Retry Failed (<span x-text="stats().errors"></span>)
                            </button>
                            <a
                                href="{{ $bootstrap['backUrl'] }}"
                                class="font-bold underline hover:no-underline"
                            >
                                View Employee ID Photos →
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Dry-Run Preview & Match Table --}}
        <div
            x-show="items.length > 0"
            x-cloak
            class="rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-white/10 dark:bg-slate-900 overflow-hidden"
        >
            {{-- Filter Toolbar --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 dark:border-white/10">
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" @click="filterTab = 'all'"
                        :class="filterTab === 'all' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300'"
                        class="rounded-lg px-2.5 py-1 text-xs font-bold transition cursor-pointer">
                        All (<span x-text="items.length"></span>)
                    </button>
                    <button type="button" @click="filterTab = 'ready'"
                        :class="filterTab === 'ready' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100 dark:bg-emerald-500/15 dark:text-emerald-200'"
                        class="rounded-lg px-2.5 py-1 text-xs font-bold transition cursor-pointer">
                        Ready (<span x-text="stats().ready"></span>)
                    </button>
                    <button type="button" @click="filterTab = 'skipped'"
                        :class="filterTab === 'skipped' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-800 hover:bg-amber-100 dark:bg-amber-500/15 dark:text-amber-200'"
                        class="rounded-lg px-2.5 py-1 text-xs font-bold transition cursor-pointer">
                        Skipped (<span x-text="stats().skipped"></span>)
                    </button>
                    <button type="button" @click="filterTab = 'issues'"
                        :class="filterTab === 'issues' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-800 hover:bg-rose-100 dark:bg-rose-500/15 dark:text-rose-200'"
                        class="rounded-lg px-2.5 py-1 text-xs font-bold transition cursor-pointer">
                        Unmatched / Errors (<span x-text="stats().unmatchedOrDuplicate + stats().errors"></span>)
                    </button>
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <input
                        type="text"
                        x-model="searchQuery"
                        placeholder="Search code, name, or filename..."
                        class="w-full sm:w-64 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-orange-500 focus:outline-hidden dark:border-white/15 dark:bg-slate-800 dark:text-white"
                    >
                </div>
            </div>

            {{-- Table Body --}}
            <div class="overflow-x-auto max-h-[62vh]">
                <table class="min-w-full divide-y divide-slate-200 text-xs dark:divide-white/10">
                    <thead class="sticky top-0 z-10 bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <tr>
                            <th class="px-4 py-2.5">Preview Comparison</th>
                            <th class="px-4 py-2.5">Matched Employee</th>
                            <th class="px-4 py-2.5">Source File &amp; Crop Mode</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5 text-right">Include</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        <template x-for="item in filteredItems()" :key="item.uid">
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                {{-- Preview Comparison --}}
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <div class="text-center">
                                            <template x-if="item.employee && item.employee.photo_url">
                                                <img :src="item.employee.photo_url" alt="" class="alpha-checkerboard h-11 w-11 rounded-full object-cover border border-slate-200 dark:border-white/15">
                                            </template>
                                            <template x-if="!item.employee || !item.employee.photo_url">
                                                <div class="flex h-11 w-11 items-center justify-center rounded-full border border-dashed border-slate-300 text-[9px] font-semibold text-slate-400 dark:border-white/15">
                                                    Missing
                                                </div>
                                            </template>
                                            <div class="mt-0.5 text-[9px] text-slate-400">Current</div>
                                        </div>

                                        <span class="text-slate-400 font-bold">→</span>

                                        <div class="text-center">
                                            <img :src="item.previewDataUrl" alt="" class="alpha-checkerboard h-11 w-11 rounded-full object-cover border-2 border-orange-400/70">
                                            <div class="mt-0.5 text-[9px] text-slate-500 dark:text-slate-400">Result</div>
                                        </div>
                                    </div>
                                </td>

                                {{-- Employee Info / Manual Linker --}}
                                <td class="px-4 py-2.5">
                                    <template x-if="item.employee">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="rounded bg-sky-100 px-1.5 py-0.5 font-mono text-[11px] font-bold text-sky-800 dark:bg-sky-500/20 dark:text-sky-200"
                                                    x-text="item.employee.code"></span>
                                                <span class="font-bold text-slate-900 dark:text-white" x-text="item.employee.name"></span>
                                                <span
                                                    :class="item.employee.status === 'Active'
                                                        ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-200'
                                                        : 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200'"
                                                    class="rounded-full px-1.5 py-0.5 text-[10px] font-semibold"
                                                    x-text="item.employee.status"
                                                ></span>
                                            </div>
                                            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400"
                                                x-text="`${item.employee.department} • ${item.employee.designation}`"></div>
                                        </div>
                                    </template>

                                    <template x-if="!item.employee">
                                        <div class="space-y-1">
                                            <div class="font-semibold text-rose-700 dark:text-rose-300">
                                                No Employee Code Matched
                                            </div>
                                            <div class="flex items-center gap-1.5">
                                                <input
                                                    type="text"
                                                    placeholder="Assign code (e.g. CWD001)"
                                                    x-model="item.manualCodeInput"
                                                    @keydown.enter.prevent="assignManualCode(item)"
                                                    :disabled="uploading"
                                                    class="w-36 rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] uppercase text-slate-900 dark:border-white/15 dark:bg-slate-800 dark:text-white"
                                                >
                                                <button
                                                    type="button"
                                                    :disabled="uploading"
                                                    @click="assignManualCode(item)"
                                                    class="rounded-lg bg-slate-800 px-2 py-1 text-[11px] font-semibold text-white hover:bg-slate-700 dark:bg-slate-700 cursor-pointer"
                                                >
                                                    Link
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </td>

                                {{-- File & Crop Detection --}}
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-slate-800 dark:text-slate-200 break-all" x-text="item.filename"></div>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[10px]">
                                        <span class="text-slate-500 dark:text-slate-400"
                                            x-text="`${item.width}×${item.height}px • ${formatBytes(item.sizeBytes)}`"></span>
                                        <span x-show="item.fromZip" class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                                            x-text="`ZIP: ${item.fromZip}`"></span>
                                        <span
                                            :class="item.isAlreadyCircular
                                                ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-200'
                                                : 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-200'"
                                            class="rounded-full px-2 py-0.5 font-semibold"
                                            x-text="item.isAlreadyCircular ? 'Already Circle PNG' : 'Auto Center-Circle Crop'"
                                        ></span>
                                    </div>
                                </td>

                                {{-- Live Status --}}
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <span
                                        :class="statusBadgeClass(effectiveStatus(item))"
                                        class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-bold"
                                        x-text="statusLabel(item)"
                                    ></span>
                                    <div x-show="item.resultMessage" class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400 max-w-xs whitespace-normal"
                                        x-text="item.resultMessage"></div>
                                </td>

                                {{-- Include / Exclude Toggle --}}
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        x-show="item.employee && item.uploadState !== 'done'"
                                        :disabled="uploading"
                                        @click="toggleInclude(item)"
                                        :class="item.excluded
                                            ? 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100 dark:border-white/15 dark:bg-slate-800 dark:text-slate-200'
                                            : 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-200'"
                                        class="rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition disabled:opacity-40 cursor-pointer"
                                        x-text="item.excluded ? 'Include' : 'Exclude'"
                                    ></button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function idPhotoBatchUploader(bootstrap) {
            return {
                employees: bootstrap.employees || [],
                uploadUrl: bootstrap.uploadUrl,
                csrfToken: bootstrap.csrfToken,
                directoryByCode: {},
                knownCodesMap: {},

                isDragging: false,
                scanning: false,
                scanProgressText: '',
                noticeMessage: '',

                overwriteExisting: false,
                filterTab: 'all',
                searchQuery: '',

                items: [],
                uidCounter: 1,

                uploading: false,
                uploadPercent: 0,
                uploadStats: {
                    total: 0,
                    processed: 0,
                    uploaded: 0,
                    overwritten: 0,
                    skipped: 0,
                    errors: 0,
                },
                finishedSummary: '',

                init() {
                    this.rebuildDirectoryIndex();
                },

                rebuildDirectoryIndex() {
                    this.directoryByCode = {};
                    this.knownCodesMap = {};
                    for (const emp of this.employees) {
                        const canonical = String(emp.code || '').trim().toUpperCase();
                        if (!canonical) continue;
                        this.directoryByCode[canonical] = emp;
                        this.knownCodesMap[canonical] = canonical;
                        const norm = canonical.replace(/[^A-Z0-9]/g, '');
                        if (norm) {
                            this.knownCodesMap[norm] = canonical;
                        }
                    }
                },

                directoryCountLabel() {
                    const total = this.employees.length;
                    const missing = this.employees.filter((e) => !e.has_photo).length;
                    return `${total} employees • ${missing} missing photo`;
                },

                async handleDrop(event) {
                    this.isDragging = false;
                    if (this.scanning || this.uploading) return;

                    const dt = event.dataTransfer;
                    if (!dt) return;

                    let rawInputs = await window.WaldoIdPhotoBatch.traverseDataTransferItems(dt.items);
                    if (!rawInputs || rawInputs.length === 0) {
                        rawInputs = Array.from(dt.files || []);
                    }

                    await this.ingestRawInputs(rawInputs);
                },

                async handleInputChange(event) {
                    const files = Array.from(event.target.files || []);
                    event.target.value = '';
                    if (files.length === 0 || this.scanning || this.uploading) return;
                    await this.ingestRawInputs(files);
                },

                async ingestRawInputs(rawInputs) {
                    this.scanning = true;
                    this.noticeMessage = '';
                    this.finishedSummary = '';
                    this.scanProgressText = 'Reading selected files and extracting ZIP archives...';

                    try {
                        let { entries, ignoredCount } = await window.WaldoIdPhotoBatch.extractBatchImageEntries(rawInputs);

                        if (entries.length === 0) {
                            this.noticeMessage = 'No valid PNG, JPG, JPEG, or WebP images were found in the selection.';
                            return;
                        }

                        const newItems = [];
                        for (let i = 0; i < entries.length; i++) {
                            const entry = entries[i];
                            this.scanProgressText = `Analyzing & previewing image ${i + 1} of ${entries.length}: ${entry.filename}`;

                            const matchedCode = window.WaldoIdPhotoBatch.extractEmployeeCodeFromFilename(
                                entry.filename,
                                this.knownCodesMap
                            );
                            const emp = matchedCode ? (this.directoryByCode[matchedCode] || null) : null;

                            try {
                                const prepared = await window.WaldoIdPhotoBatch.inspectAndPrepareBatchPhoto(entry.file);
                                newItems.push({
                                    uid: this.uidCounter++,
                                    filename: entry.filename,
                                    relativePath: entry.relativePath,
                                    fromZip: entry.fromZip,
                                    sizeBytes: entry.sizeBytes,
                                    width: prepared.width,
                                    height: prepared.height,
                                    isAlreadyCircular: prepared.isAlreadyCircular,
                                    previewDataUrl: prepared.previewDataUrl,
                                    uploadBlob: prepared.uploadBlob,
                                    matchedCode: matchedCode,
                                    employee: emp,
                                    manualCodeInput: '',
                                    excluded: false,
                                    isDuplicate: false,
                                    uploadState: null, // null | 'uploading' | 'done' | 'skipped' | 'error'
                                    resultMessage: '',
                                });
                            } catch {
                                // Skip unreadable/corrupt image cleanly with notice
                                ignoredCount++;
                            }

                            if (i % 6 === 0) {
                                await new Promise((r) => setTimeout(r, 0));
                            }
                        }

                        this.items = [...this.items, ...newItems];
                        this.recalculateDuplicates();

                        if (ignoredCount > 0) {
                            this.noticeMessage = `Ignored ${ignoredCount} non-image or unreadable file(s).`;
                        }
                    } finally {
                        this.scanning = false;
                        this.scanProgressText = '';
                    }
                },

                recalculateDuplicates() {
                    const seen = new Set();
                    for (const item of this.items) {
                        if (!item.matchedCode || !item.employee || item.excluded) {
                            item.isDuplicate = false;
                            continue;
                        }
                        if (seen.has(item.matchedCode)) {
                            item.isDuplicate = true;
                        } else {
                            seen.add(item.matchedCode);
                            item.isDuplicate = false;
                        }
                    }
                },

                assignManualCode(item) {
                    const raw = String(item.manualCodeInput || '').trim().toUpperCase();
                    if (!raw) return;
                    const norm = window.WaldoIdPhotoBatch.normalizeCodeToken(raw);
                    const canonical = this.knownCodesMap[raw] || this.knownCodesMap[norm] || null;
                    if (!canonical || !this.directoryByCode[canonical]) {
                        this.noticeMessage = `Employee code "${raw}" was not found in the directory.`;
                        return;
                    }
                    this.noticeMessage = '';
                    item.matchedCode = canonical;
                    item.employee = this.directoryByCode[canonical];
                    item.excluded = false;
                    item.uploadState = null;
                    item.resultMessage = '';
                    this.recalculateDuplicates();
                },

                toggleInclude(item) {
                    item.excluded = !item.excluded;
                    this.recalculateDuplicates();
                },

                toggleOverwrite() {
                    if (this.uploading) return;
                    this.overwriteExisting = !this.overwriteExisting;
                },

                clearBatch() {
                    if (this.uploading) return;
                    this.items = [];
                    this.noticeMessage = '';
                    this.finishedSummary = '';
                    this.uploadPercent = 0;
                    this.filterTab = 'all';
                    this.searchQuery = '';
                },

                effectiveStatus(item) {
                    if (item.uploadState === 'uploading') return 'uploading';
                    if (item.uploadState === 'done') return item.resultStatus || 'uploaded';
                    if (item.uploadState === 'error') return 'error';
                    if (item.excluded) return 'excluded';
                    if (!item.employee) return 'unmatched';
                    if (item.isDuplicate) return 'duplicate';
                    if (item.employee.has_photo && !this.overwriteExisting) return 'skipped';
                    if (item.employee.has_photo && this.overwriteExisting) return 'overwrite';
                    return 'ready';
                },

                statusLabel(item) {
                    const st = this.effectiveStatus(item);
                    return {
                        ready: 'Ready (New)',
                        overwrite: 'Will Overwrite',
                        skipped: 'Skipped (Has Photo)',
                        duplicate: 'Duplicate Code',
                        unmatched: 'Unmatched',
                        excluded: 'Excluded',
                        uploading: 'Uploading...',
                        uploaded: 'Saved',
                        overwritten: 'Overwritten',
                        error: 'Failed',
                    }[st] || st;
                },

                statusBadgeClass(status) {
                    return {
                        ready: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-200',
                        overwrite: 'bg-orange-100 text-orange-800 dark:bg-orange-500/20 dark:text-orange-200',
                        skipped: 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-200',
                        duplicate: 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200',
                        unmatched: 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-200',
                        excluded: 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
                        uploading: 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-200 animate-pulse',
                        uploaded: 'bg-emerald-600 text-white',
                        overwritten: 'bg-orange-600 text-white',
                        error: 'bg-rose-600 text-white',
                    }[status] || 'bg-slate-100 text-slate-700';
                },

                stats() {
                    let ready = 0;
                    let skipped = 0;
                    let unmatchedOrDuplicate = 0;
                    let errors = 0;

                    for (const item of this.items) {
                        const st = this.effectiveStatus(item);
                        if (st === 'ready' || st === 'overwrite') ready++;
                        else if (st === 'skipped') skipped++;
                        else if (st === 'unmatched' || st === 'duplicate') unmatchedOrDuplicate++;
                        else if (st === 'error') errors++;
                    }

                    return {
                        total: this.items.length,
                        ready,
                        skipped,
                        unmatchedOrDuplicate,
                        errors,
                    };
                },

                filteredItems() {
                    const q = this.searchQuery.trim().toLowerCase();
                    return this.items.filter((item) => {
                        const st = this.effectiveStatus(item);
                        if (this.filterTab === 'ready' && !['ready', 'overwrite', 'uploading', 'uploaded', 'overwritten'].includes(st)) {
                            return false;
                        }
                        if (this.filterTab === 'skipped' && !['skipped', 'excluded'].includes(st)) {
                            return false;
                        }
                        if (this.filterTab === 'issues' && !['unmatched', 'duplicate', 'error'].includes(st)) {
                            return false;
                        }
                        if (!q) return true;
                        return String(item.filename || '').toLowerCase().includes(q)
                            || String(item.matchedCode || '').toLowerCase().includes(q)
                            || String(item.employee?.name || '').toLowerCase().includes(q)
                            || String(item.employee?.department || '').toLowerCase().includes(q);
                    });
                },

                uploadStatusLabel() {
                    if (this.uploading) {
                        return `Uploading & processing ${this.uploadStats.processed} of ${this.uploadStats.total} photo(s)...`;
                    }
                    return `Completed: ${this.uploadStats.uploaded} new, ${this.uploadStats.overwritten} overwritten, ${this.uploadStats.errors} failed`;
                },

                formatBytes(bytes) {
                    const n = Number(bytes || 0);
                    if (n >= 1048576) return `${(n / 1048576).toFixed(1)} MB`;
                    return `${Math.max(1, Math.round(n / 1024))} KB`;
                },

                async startBatchUpload() {
                    const queue = this.items.filter((item) => {
                        const st = this.effectiveStatus(item);
                        return st === 'ready' || st === 'overwrite';
                    });

                    if (queue.length === 0 || this.uploading) return;

                    this.uploading = true;
                    this.finishedSummary = '';
                    this.uploadPercent = 0;
                    this.uploadStats = {
                        total: queue.length,
                        processed: 0,
                        uploaded: 0,
                        overwritten: 0,
                        skipped: 0,
                        errors: 0,
                    };

                    // Split queue into safe small chunks (<= 3 files and <= 1.4MB per request)
                    const chunks = [];
                    let currentChunk = [];
                    let currentBytes = 0;
                    for (const item of queue) {
                        const itemSize = item.uploadBlob?.size || item.sizeBytes || 0;
                        if (currentChunk.length >= 3 || (currentChunk.length > 0 && currentBytes + itemSize > 1400000)) {
                            chunks.push(currentChunk);
                            currentChunk = [];
                            currentBytes = 0;
                        }
                        currentChunk.push(item);
                        currentBytes += itemSize;
                    }
                    if (currentChunk.length > 0) {
                        chunks.push(currentChunk);
                    }

                    try {
                        for (const chunk of chunks) {
                            const formData = new FormData();
                            formData.append('overwrite', this.overwriteExisting ? '1' : '0');

                            chunk.forEach((item, idx) => {
                                item.uploadState = 'uploading';
                                item.resultMessage = '';
                                const safeExt = item.uploadBlob?.type === 'image/jpeg'
                                    ? 'jpg'
                                    : (item.uploadBlob?.type === 'image/webp' ? 'webp' : 'png');
                                formData.append(`files[${idx}]`, item.uploadBlob, `${item.matchedCode}.${safeExt}`);
                                formData.append(`codes[${idx}]`, item.matchedCode);
                                formData.append(`filenames[${idx}]`, item.filename);
                            });

                            let json = null;
                            let httpOk = false;
                            let errorText = '';

                            try {
                                const res = await fetch(this.uploadUrl, {
                                    method: 'POST',
                                    credentials: 'same-origin',
                                    headers: {
                                        'X-CSRF-TOKEN': this.csrfToken,
                                        'Accept': 'application/json',
                                    },
                                    body: formData,
                                });
                                httpOk = res.ok;
                                json = await res.json().catch(() => null);
                                if (!res.ok) {
                                    errorText = json?.message || `HTTP ${res.status} upload error.`;
                                }
                            } catch (err) {
                                errorText = err?.message || 'Network request failed.';
                            }

                            const results = Array.isArray(json?.results) ? json.results : [];
                            chunk.forEach((item, idx) => {
                                const r = results[idx];
                                this.uploadStats.processed++;

                                if (!httpOk || !r) {
                                    item.uploadState = 'error';
                                    item.resultMessage = errorText || 'Chunk upload failed.';
                                    this.uploadStats.errors++;
                                    return;
                                }

                                if (r.status === 'uploaded' || r.status === 'overwritten') {
                                    item.uploadState = 'done';
                                    item.resultStatus = r.status;
                                    item.resultMessage = r.message || '';
                                    if (r.photo_url && item.employee) {
                                        item.employee.has_photo = true;
                                        item.employee.photo_url = r.photo_url;
                                    }
                                    if (r.status === 'overwritten') this.uploadStats.overwritten++;
                                    else this.uploadStats.uploaded++;
                                } else if (r.status === 'skipped') {
                                    item.uploadState = null;
                                    item.resultMessage = r.message || '';
                                    this.uploadStats.skipped++;
                                } else {
                                    item.uploadState = 'error';
                                    item.resultMessage = r.message || 'Could not process image.';
                                    this.uploadStats.errors++;
                                }
                            });

                            this.uploadPercent = Math.round((this.uploadStats.processed / this.uploadStats.total) * 100);
                        }

                        const okCount = this.uploadStats.uploaded + this.uploadStats.overwritten;
                        this.finishedSummary = `${okCount} employee ID photo${okCount === 1 ? '' : 's'} linked successfully`
                            + (this.uploadStats.errors > 0 ? ` (${this.uploadStats.errors} failed).` : '.');
                    } finally {
                        this.uploading = false;
                    }
                },

                async retryFailed() {
                    if (this.uploading) return;
                    for (const item of this.items) {
                        if (item.uploadState === 'error') {
                            item.uploadState = null;
                            item.resultMessage = '';
                        }
                    }
                    await this.startBatchUpload();
                },
            };
        }
    </script>
</x-filament-panels::page>
