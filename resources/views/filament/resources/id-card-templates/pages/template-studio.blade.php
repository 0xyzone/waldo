<x-filament-panels::page>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,300..900;1,300..900&family=JetBrains+Mono:wght@400..800&family=Lato:ital,wght@0,300;0,400;0,700;0,900;1,400;1,700&family=Montserrat:ital,wght@0,300..900;1,300..900&family=Open+Sans:ital,wght@0,300..800;1,300..800&family=Oswald:wght@300..700&family=Outfit:wght@300..900&family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Plus+Jakarta+Sans:ital,wght@0,300..800;1,300..800&family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,400;1,600;1,700&family=Roboto:ital,wght@0,300;0,400;0,500;0,700;0,900;1,400;1,700&display=swap" rel="stylesheet">
    @vite(['resources/js/id-card-engine.js'])

    @php
        $bootstrap = $this->studioBootstrap;
    @endphp

    {{-- Hidden Livewire File Upload Inputs (kept outside wire:ignore for reliable Livewire FileUploads) --}}
    <div class="hidden" aria-hidden="true">
        <input id="id-card-bg-upload-input" type="file" accept="image/png,image/jpeg,image/webp" wire:model="backgroundUpload">
        <input id="id-card-overlay-upload-input" type="file" accept="image/png,image/jpeg,image/webp" wire:model="overlayUpload">
    </div>

    <div
        wire:ignore
        x-data="idCardTemplateStudio(@js($bootstrap))"
        @keydown.window="handleKeydown($event)"
        class="space-y-4 select-none"
    >
        {{-- Top Studio Action & Preview Toolbar --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-xs dark:border-white/10 dark:bg-slate-900">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5 min-w-0 flex-1">
                    <div class="min-w-[220px] max-w-sm flex-1">
                        <label class="sr-only">Template Name</label>
                        <input
                            type="text"
                            x-model="template.name"
                            placeholder="Template name (e.g. Staff ID Card 2027)"
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-900 focus:border-orange-500 focus:bg-white focus:outline-hidden dark:border-white/15 dark:bg-slate-800 dark:text-white"
                        >
                    </div>

                    <span class="inline-flex items-center gap-1.5 rounded-xl border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-800 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-300">
                        <span x-text="`${template.width_mm} × ${template.height_mm} mm`"></span>
                        <span>•</span>
                        <span x-text="template.orientation === 'landscape' ? 'Landscape' : 'Portrait'"></span>
                        <span>•</span>
                        <span x-text="`${template.trim_width_px}×${template.trim_height_px} px`"></span>
                        <template x-if="Number(template.bleed_mm) > 0">
                            <span x-text="`(+${template.bleed_mm}mm bleed)`"></span>
                        </template>
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex items-center rounded-xl border border-slate-200 bg-slate-50 p-0.5 dark:border-white/10 dark:bg-slate-800">
                        <button type="button" @click="undo()" :disabled="historyIndex <= 0" title="Undo (Ctrl+Z)"
                            class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-white disabled:opacity-40 dark:text-slate-200 dark:hover:bg-slate-700 cursor-pointer">
                            <x-heroicon-m-arrow-uturn-left class="h-3.5 w-3.5" />
                            <span>Undo</span>
                        </button>
                        <button type="button" @click="redo()" :disabled="historyIndex >= history.length - 1" title="Redo (Ctrl+Y)"
                            class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-white disabled:opacity-40 dark:text-slate-200 dark:hover:bg-slate-700 cursor-pointer">
                            <x-heroicon-m-arrow-uturn-right class="h-3.5 w-3.5" />
                            <span>Redo</span>
                        </button>
                    </div>

                    <button type="button" @click="loadStarterTemplate()"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700 cursor-pointer">
                        Load Starter Layout
                    </button>

                    <button type="button" @click="downloadSampleJpg()" :disabled="exportingSample"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 disabled:opacity-50 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300 cursor-pointer">
                        <span x-text="exportingSample ? 'Exporting...' : 'Download Sample JPG'"></span>
                    </button>

                    <template x-if="generateUrl">
                        <a :href="generateUrl"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-sky-300 bg-sky-50 px-3 py-2 text-xs font-semibold text-sky-700 hover:bg-sky-100 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300">
                            Generate Cards (ZIP)
                        </a>
                    </template>

                    <button type="button" @click="save(false)" :disabled="saving"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-orange-600 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-orange-700 disabled:opacity-50 cursor-pointer">
                        <span x-text="saving ? 'Saving...' : 'Save Template'"></span>
                    </button>

                    <button type="button" @click="save(true)" :disabled="saving"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-slate-800 disabled:opacity-50 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-100 cursor-pointer">
                        Save & Exit
                    </button>
                </div>
            </div>

            {{-- Preview Employee & Artboard Controls Bar --}}
            <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3 dark:border-white/10">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Preview With Employee:</span>

                    <div class="relative">
                        <input
                            type="text"
                            x-model="employeeSearch"
                            @input.debounce.220ms="searchEmployees()"
                            @keydown.enter.prevent="searchEmployees()"
                            placeholder="Search code or name..."
                            class="w-44 rounded-lg border border-slate-300 bg-slate-50 px-2.5 py-1.5 text-xs text-slate-900 focus:border-orange-500 focus:bg-white focus:outline-hidden dark:border-white/15 dark:bg-slate-800 dark:text-white"
                        >
                    </div>

                    <select
                        x-ref="sampleSelect"
                        x-model="selectedEmployeeCode"
                        @change="if (selectedEmployeeCode) changeSampleEmployee(selectedEmployeeCode)"
                        class="max-w-xs rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-900 dark:border-white/15 dark:bg-slate-800 dark:text-white"
                    >
                        <option value="" disabled x-text="sampleEmployees.length === 0 ? 'No matching employees' : `-- Pick from ${sampleEmployees.length} match(es) --`"></option>
                        <template x-for="emp in sampleEmployees" :key="emp.employee_code">
                            <option :value="emp.employee_code"
                                :selected="emp.employee_code === selectedEmployeeCode"
                                x-text="`${emp.employee_code} — ${emp.name} (${emp.department})${emp.has_photo ? '' : ' [No Photo]'}`">
                            </option>
                        </template>
                    </select>

                    <span class="rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                        x-text="loadingSample ? 'Loading preview...' : `Showing: ${samplePayload.employee_code || 'Sample'}`">
                    </span>

                    <div class="flex items-center gap-1.5">
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Issued:</span>
                        <div class="w-[145px]">
                            <x-ad-date-picker
                                x-model="sampleIssuedDate"
                                on-change="onSampleIssuedDateChanged()"
                                size="sm"
                                trigger-class="h-[34px]"
                                placeholder="Issued date"
                            />
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Tenure:</span>
                        <div class="w-[155px]">
                            <x-theme-select
                                x-model="sampleTenure"
                                on-change="onSampleTenureChanged()"
                                :options="\App\Models\IdCardPrintReport::tenureOptions()"
                                size="sm"
                                icon="heroicon-m-clock"
                                panel-min-width="190px"
                                trigger-class="h-[34px] border border-slate-300 dark:border-white/15 py-1.5 font-medium"
                            />
                        </div>
                        <span
                            x-show="sampleTenure !== 'custom'"
                            x-text="`Expires: ${formatSampleExpiryPreview(sampleExpiryDate)}`"
                            class="whitespace-nowrap text-[11px] font-medium text-slate-500 dark:text-slate-400"
                        ></span>
                    </div>

                    <div x-show="sampleTenure === 'custom'" x-cloak class="flex items-center gap-1.5">
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Expiry:</span>
                        <div class="w-[145px]">
                            <x-ad-date-picker
                                x-model="sampleExpiryDate"
                                on-change="refreshSampleDates()"
                                size="sm"
                                trigger-class="h-[34px]"
                                placeholder="Expiry date"
                            />
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <label class="inline-flex items-center gap-1.5 text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" x-model="showGuides" @change="requestRender()" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                        <span>Safe & Bleed Guides</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" x-model="showCornerMask" @change="requestRender()" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                        <span>Corner Cut Mask</span>
                    </label>
                    <div class="flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 p-0.5 dark:border-white/10 dark:bg-slate-800">
                        <template x-for="z in ['fit', '0.4', '0.6', '0.85', '1']" :key="z">
                            <button type="button" @click="setZoom(z)"
                                :class="zoomMode === z ? 'bg-orange-600 text-white' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-700'"
                                class="rounded-md px-2 py-1 text-[11px] font-semibold cursor-pointer"
                                x-text="z === 'fit' ? 'Fit' : `${Math.round(Number(z) * 100)}%`">
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3-Column Studio Workspace --}}
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-12 items-start">

            {{-- LEFT COLUMN: Add Elements + Layer Stack --}}
            <div class="xl:col-span-3 space-y-4">
                {{-- Add Layers Palette --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-xs dark:border-white/10 dark:bg-slate-900">
                    <div class="mb-2.5 flex items-center justify-between">
                        <h3 class="text-xs font-bold text-slate-800 dark:text-slate-100">Add Card Elements</h3>
                        <span class="text-[11px] text-slate-400" x-text="`${allowedVariables.length} fields allowed`"></span>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <button type="button"
                            @click="addPhotoLayer()"
                            :disabled="!isVariableAllowed('photo')"
                            class="flex items-center justify-center gap-1.5 rounded-xl border border-orange-200 bg-orange-50 px-2.5 py-2 text-xs font-semibold text-orange-800 hover:bg-orange-100 disabled:opacity-40 dark:border-orange-500/30 dark:bg-orange-500/15 dark:text-orange-200 cursor-pointer">
                            <x-heroicon-m-user-circle class="h-4 w-4 shrink-0" />
                            <span>Circle Photo</span>
                        </button>

                        <button type="button"
                            @click="addQrLayer()"
                            :disabled="!isVariableAllowed('qr_code')"
                            class="flex items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-2.5 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 disabled:opacity-40 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-200 cursor-pointer">
                            <x-heroicon-m-qr-code class="h-4 w-4 shrink-0" />
                            <span>Security QR</span>
                        </button>

                        <button type="button" @click="addTextLayer()"
                            class="flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 dark:border-white/10 dark:bg-slate-800 dark:text-slate-100 cursor-pointer">
                            <x-heroicon-m-document-text class="h-4 w-4 shrink-0" />
                            <span>Text Label</span>
                        </button>

                        <button type="button" @click="triggerOverlayUpload()"
                            class="flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 dark:border-white/10 dark:bg-slate-800 dark:text-slate-100 cursor-pointer">
                            <x-heroicon-m-photo class="h-4 w-4 shrink-0" />
                            <span>Logo / Image</span>
                        </button>
                    </div>

                    {{-- Shape Buttons --}}
                    <div class="mt-2.5 grid grid-cols-4 gap-1.5">
                        <button type="button" @click="addShapeLayer('rect')"
                            class="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-white/10 dark:bg-slate-800 dark:text-slate-200 cursor-pointer">
                            Rect
                        </button>
                        <button type="button" @click="addShapeLayer('rounded_rect')"
                            class="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-white/10 dark:bg-slate-800 dark:text-slate-200 cursor-pointer">
                            Pill / Box
                        </button>
                        <button type="button" @click="addShapeLayer('circle')"
                            class="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-white/10 dark:bg-slate-800 dark:text-slate-200 cursor-pointer">
                            Circle
                        </button>
                        <button type="button" @click="addShapeLayer('line')"
                            class="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-white/10 dark:bg-slate-800 dark:text-slate-200 cursor-pointer">
                            Line
                        </button>
                    </div>

                    {{-- Variable Fields Picker --}}
                    <div class="mt-3 border-t border-slate-100 pt-2.5 dark:border-white/10">
                        <div class="mb-1.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                            Insert Employee Database Field
                        </div>
                        <div class="flex flex-wrap gap-1.5 max-h-40 overflow-y-auto pr-1">
                            <template x-for="def in textVariableDefinitions()" :key="def.key">
                                <button type="button" @click="addVariableLayer(def)"
                                    class="rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-[11px] font-medium text-sky-800 hover:bg-sky-100 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-200 cursor-pointer"
                                    x-text="`+ ${def.label}`">
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Layer Stack (Drag & Drop + Clean Icons) --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-xs dark:border-white/10 dark:bg-slate-900">
                    <div class="mb-2.5 flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-xs font-bold text-slate-800 dark:text-slate-100">Layers (Top → Bottom)</h3>
                            <div class="text-[10px] text-slate-400">Drag rows to change stacking order</div>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300" x-text="template.layers.length"></span>
                    </div>

                    <div class="space-y-1.5 max-h-[380px] overflow-y-auto pr-1">
                        <template x-if="template.layers.length === 0">
                            <div class="rounded-xl border border-dashed border-slate-300 p-4 text-center text-xs text-slate-500 dark:border-white/15 dark:text-slate-400">
                                No layers yet. Add shapes, text, circle photo, database fields, or QR code above.
                            </div>
                        </template>

                        <template x-for="layer in reversedLayers()" :key="layer.id">
                            <div
                                draggable="true"
                                @dragstart="onLayerDragStart($event, layer.id)"
                                @dragover.prevent="onLayerDragOver($event, layer.id)"
                                @drop.prevent="onLayerDrop($event, layer.id)"
                                @dragend="onLayerDragEnd()"
                                @click="selectLayer(layer.id)"
                                :class="[
                                    selectedLayerId === layer.id
                                        ? 'border-orange-500 bg-orange-50/70 dark:border-orange-500 dark:bg-orange-500/15'
                                        : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100 dark:border-white/10 dark:bg-slate-800/60 dark:hover:bg-slate-800',
                                    draggedLayerId === layer.id ? 'opacity-45' : '',
                                    dragOverLayerId === layer.id && dragOverPosition === 'before' ? 'ring-2 ring-orange-500 border-t-2 border-t-orange-500' : '',
                                    dragOverLayerId === layer.id && dragOverPosition === 'after' ? 'ring-2 ring-orange-500 border-b-2 border-b-orange-500' : '',
                                ]"
                                class="group flex items-center justify-between gap-2 rounded-xl border px-2 py-2 text-xs cursor-pointer transition"
                            >
                                {{-- Drag Grip & Layer Type Icon --}}
                                <div class="flex items-center gap-1.5 min-w-0 flex-1">
                                    <span title="Drag to reorder layer" class="shrink-0 text-slate-400 hover:text-slate-600 dark:text-slate-500 dark:hover:text-slate-300 cursor-grab active:cursor-grabbing p-0.5">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <circle cx="5" cy="3.5" r="1.25"/><circle cx="11" cy="3.5" r="1.25"/>
                                            <circle cx="5" cy="8" r="1.25"/><circle cx="11" cy="8" r="1.25"/>
                                            <circle cx="5" cy="12.5" r="1.25"/><circle cx="11" cy="12.5" r="1.25"/>
                                        </svg>
                                    </span>

                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-white text-slate-600 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:ring-white/10">
                                        <template x-if="layer.type === 'photo'">
                                            <x-heroicon-m-user-circle class="h-3.5 w-3.5 text-orange-500" />
                                        </template>
                                        <template x-if="layer.type === 'qr_code'">
                                            <x-heroicon-m-qr-code class="h-3.5 w-3.5 text-emerald-500" />
                                        </template>
                                        <template x-if="layer.type === 'variable'">
                                            <x-heroicon-m-tag class="h-3.5 w-3.5 text-sky-500" />
                                        </template>
                                        <template x-if="layer.type === 'text'">
                                            <x-heroicon-m-document-text class="h-3.5 w-3.5 text-slate-500 dark:text-slate-300" />
                                        </template>
                                        <template x-if="layer.type === 'shape'">
                                            <x-heroicon-m-squares-2x2 class="h-3.5 w-3.5 text-indigo-500" />
                                        </template>
                                        <template x-if="layer.type === 'image'">
                                            <x-heroicon-m-photo class="h-3.5 w-3.5 text-amber-500" />
                                        </template>
                                    </span>

                                    <div class="min-w-0 flex-1">
                                        <div class="truncate font-semibold text-slate-800 dark:text-slate-100" x-text="layer.name || layer.type"></div>
                                        <div class="truncate text-[10px] text-slate-500 dark:text-slate-400" x-text="layerSummary(layer)"></div>
                                    </div>
                                </div>

                                {{-- Crisp SVG Action Icons --}}
                                <div class="flex items-center gap-0.5 shrink-0" @click.stop>
                                    <button type="button" @click="toggleLayerVisible(layer.id)"
                                        :title="layer.visible === false ? 'Show layer' : 'Hide layer'"
                                        :class="layer.visible === false ? 'text-slate-400 opacity-60' : 'text-slate-600 dark:text-slate-300'"
                                        class="rounded-md p-1 hover:bg-white dark:hover:bg-slate-700 cursor-pointer">
                                        <template x-if="layer.visible === false">
                                            <x-heroicon-o-eye-slash class="h-3.5 w-3.5" />
                                        </template>
                                        <template x-if="layer.visible !== false">
                                            <x-heroicon-o-eye class="h-3.5 w-3.5" />
                                        </template>
                                    </button>

                                    <button type="button" @click="toggleLayerLocked(layer.id)"
                                        :title="layer.locked ? 'Unlock layer' : 'Lock position'"
                                        :class="layer.locked ? 'text-amber-500' : 'text-slate-500 dark:text-slate-400'"
                                        class="rounded-md p-1 hover:bg-white dark:hover:bg-slate-700 cursor-pointer">
                                        <template x-if="layer.locked">
                                            <x-heroicon-m-lock-closed class="h-3.5 w-3.5" />
                                        </template>
                                        <template x-if="!layer.locked">
                                            <x-heroicon-o-lock-open class="h-3.5 w-3.5" />
                                        </template>
                                    </button>

                                    <button type="button" @click="duplicateLayer(layer.id)" title="Duplicate layer"
                                        class="rounded-md p-1 text-slate-600 hover:bg-white dark:text-slate-300 dark:hover:bg-slate-700 cursor-pointer">
                                        <x-heroicon-o-document-duplicate class="h-3.5 w-3.5" />
                                    </button>

                                    <button type="button" @click="deleteLayer(layer.id)" title="Delete layer"
                                        class="rounded-md p-1 text-rose-500 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/20 cursor-pointer">
                                        <x-heroicon-o-trash class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- CENTER STAGE: Interactive Canvas Artboard --}}
            <div class="xl:col-span-6">
                <div
                    x-ref="stageContainer"
                    class="rounded-2xl border border-slate-300 bg-slate-200/80 p-4 shadow-inner dark:border-white/10 dark:bg-slate-950 flex flex-col items-center justify-center min-h-[580px] overflow-auto"
                    style="background-image: radial-gradient(rgba(148,163,184,0.3) 1px, transparent 1px); background-size: 16px 16px;"
                    @click.self="selectLayer(null)"
                >
                    <div
                        class="relative shadow-2xl ring-1 ring-slate-900/15 dark:ring-white/15 bg-white"
                        :style="`width: ${displayCanvasW()}px; height: ${displayCanvasH()}px;`"
                    >
                        <canvas
                            x-ref="artboardCanvas"
                            class="block w-full h-full"
                        ></canvas>

                        {{-- Interactive Trim-Box Manipulation Overlay --}}
                        <div
                            class="absolute"
                            :style="`left: ${displayBleedPx()}px; top: ${displayBleedPx()}px; width: ${displayTrimW()}px; height: ${displayTrimH()}px;`"
                            @pointerdown.self="handleArtboardPointerDown($event)"
                        >
                            {{-- Snap Crosshairs --}}
                            <div x-show="snapXActive" class="pointer-events-none absolute top-0 bottom-0 left-1/2 w-px -translate-x-1/2 border-l border-dashed border-fuchsia-500"></div>
                            <div x-show="snapYActive" class="pointer-events-none absolute left-0 right-0 top-1/2 h-px -translate-y-1/2 border-t border-dashed border-fuchsia-500"></div>

                            {{-- Active Selected Layer Bounding Box & 8 Handles --}}
                            <template x-if="selectedLayer() && selectedLayer().visible !== false">
                                <div
                                    class="absolute border-2 border-orange-500 bg-orange-500/5"
                                    :class="selectedLayer().locked ? 'border-amber-400 cursor-not-allowed' : 'cursor-move'"
                                    :style="selectionBoxStyle(selectedLayer())"
                                    @pointerdown.stop="startDrag($event)"
                                >
                                    <div class="pointer-events-none -top-6 left-0 absolute whitespace-nowrap rounded bg-slate-900/90 px-1.5 py-0.5 text-[10px] font-semibold text-white">
                                        <span x-text="selectedLayer().name || selectedLayer().type"></span>
                                        <span x-text="` (${Math.round(selectedLayer().x)}, ${Math.round(selectedLayer().y)})`"></span>
                                    </div>

                                    <template x-if="!selectedLayer().locked">
                                        <div>
                                            <div @pointerdown.stop="startResize($event, 'nw')" class="absolute -left-1.5 -top-1.5 h-3 w-3 rounded-full border border-orange-600 bg-white cursor-nwse-resize"></div>
                                            <div @pointerdown.stop="startResize($event, 'n')" class="absolute left-1/2 -top-1.5 h-3 w-3 -translate-x-1/2 rounded-full border border-orange-600 bg-white cursor-ns-resize"></div>
                                            <div @pointerdown.stop="startResize($event, 'ne')" class="absolute -right-1.5 -top-1.5 h-3 w-3 rounded-full border border-orange-600 bg-white cursor-nesw-resize"></div>
                                            <div @pointerdown.stop="startResize($event, 'e')" class="absolute -right-1.5 top-1/2 h-3 w-3 -translate-y-1/2 rounded-full border border-orange-600 bg-white cursor-ew-resize"></div>
                                            <div @pointerdown.stop="startResize($event, 'se')" class="absolute -bottom-1.5 -right-1.5 h-3 w-3 rounded-full border border-orange-600 bg-white cursor-nwse-resize"></div>
                                            <div @pointerdown.stop="startResize($event, 's')" class="absolute -bottom-1.5 left-1/2 h-3 w-3 -translate-x-1/2 rounded-full border border-orange-600 bg-white cursor-ns-resize"></div>
                                            <div @pointerdown.stop="startResize($event, 'sw')" class="absolute -bottom-1.5 -left-1.5 h-3 w-3 rounded-full border border-orange-600 bg-white cursor-nesw-resize"></div>
                                            <div @pointerdown.stop="startResize($event, 'w')" class="absolute -left-1.5 top-1/2 h-3 w-3 -translate-y-1/2 rounded-full border border-orange-600 bg-white cursor-ew-resize"></div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="mt-3 text-[11px] text-slate-600 dark:text-slate-400 text-center">
                        Click any element on the card to select, drag to move, drag corners to resize, or press Arrow keys to nudge.
                    </div>
                </div>
            </div>

            {{-- RIGHT COLUMN: Contextual Properties Inspector --}}
            <div class="xl:col-span-3 space-y-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-xs dark:border-white/10 dark:bg-slate-900">
                    {{-- Inspector Tabs --}}
                    <div class="mb-3 grid grid-cols-3 gap-1 rounded-xl bg-slate-100 p-1 dark:bg-slate-800">
                        <button type="button" @click="inspectorTab = 'layer'"
                            :class="inspectorTab === 'layer' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-300'"
                            class="rounded-lg py-1.5 text-xs font-semibold cursor-pointer">
                            Element
                        </button>
                        <button type="button" @click="inspectorTab = 'background'"
                            :class="inspectorTab === 'background' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-300'"
                            class="rounded-lg py-1.5 text-xs font-semibold cursor-pointer">
                            Background
                        </button>
                        <button type="button" @click="inspectorTab = 'card'"
                            :class="inspectorTab === 'card' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-300'"
                            class="rounded-lg py-1.5 text-xs font-semibold cursor-pointer">
                            Card Specs
                        </button>
                    </div>

                    {{-- TAB 1: Selected Element Inspector (Persistent DOM + Direct activeLayer Binding) --}}
                    <div x-show="inspectorTab === 'layer'" class="space-y-3 text-xs">
                        <div x-show="selectedLayerId === null" class="rounded-xl border border-dashed border-slate-300 p-5 text-center text-xs text-slate-500 dark:border-white/15 dark:text-slate-400">
                            Click any element on the card or in the Layers list to edit its font, colors, alignment, or size.
                        </div>

                        <div x-show="selectedLayerId !== null" class="space-y-3">
                            <div>
                                <label class="mb-1 block font-semibold text-slate-700 dark:text-slate-300">Layer Name</label>
                                <input type="text" x-model="activeLayer.name"
                                    class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="button" @click="moveLayer(activeLayer.id, 1)" title="Bring Forward"
                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-white/10 dark:bg-slate-800 dark:text-slate-200 cursor-pointer">
                                    <x-heroicon-m-chevron-up class="h-3.5 w-3.5" />
                                    <span>Forward</span>
                                </button>
                                <button type="button" @click="moveLayer(activeLayer.id, -1)" title="Send Backward"
                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-white/10 dark:bg-slate-800 dark:text-slate-200 cursor-pointer">
                                    <x-heroicon-m-chevron-down class="h-3.5 w-3.5" />
                                    <span>Backward</span>
                                </button>
                                <button type="button" @click="centerLayerX()"
                                    class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-white/10 dark:bg-slate-800 dark:text-slate-200 cursor-pointer">
                                    Center H
                                </button>
                                <button type="button" @click="centerLayerY()"
                                    class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-white/10 dark:bg-slate-800 dark:text-slate-200 cursor-pointer">
                                    Center V
                                </button>
                                <button type="button" @click="activeLayer.locked = !activeLayer.locked"
                                    :class="activeLayer.locked ? 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-500/20 dark:text-amber-300' : 'bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-200'"
                                    class="rounded-lg border px-2.5 py-1 text-[11px] font-semibold cursor-pointer"
                                    x-text="activeLayer.locked ? 'Locked' : 'Lock'">
                                </button>
                            </div>

                            {{-- Position & Dimensions --}}
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-slate-500">X (px)</label>
                                    <input type="number" x-model.number="activeLayer.x" @input="requestRender()"
                                        class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                </div>
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-slate-500">Y (px)</label>
                                    <input type="number" x-model.number="activeLayer.y" @input="requestRender()"
                                        class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                </div>
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-slate-500">Width (px)</label>
                                    <input type="number" min="4" x-model.number="activeLayer.width" @input="syncSquareAspect('width'); requestRender()"
                                        class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                </div>
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-slate-500">Height (px)</label>
                                    <input type="number" min="2" x-model.number="activeLayer.height" @input="syncSquareAspect('height'); requestRender()"
                                        class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                </div>
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-slate-500">Rotation (°)</label>
                                    <input type="number" min="-180" max="180" x-model.number="activeLayer.rotation" @input="requestRender()"
                                        class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                </div>
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-slate-500">Opacity</label>
                                    <input type="number" step="0.05" min="0.05" max="1" x-model.number="activeLayer.opacity" @input="requestRender()"
                                        class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                </div>
                            </div>

                            {{-- Static Text / Variable Field Controls --}}
                            <div x-show="activeLayer.type === 'text' || activeLayer.type === 'variable'" class="space-y-3 border-t border-slate-100 pt-2.5 dark:border-white/10">
                                <div x-show="activeLayer.type === 'text'" class="space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <label class="font-semibold text-slate-700 dark:text-slate-300">Rich Text Content</label>
                                        <span class="text-[10px] text-slate-400">Select words to style parts</span>
                                    </div>

                                    {{-- Rich Inline Formatting Bar --}}
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-1.5 space-y-1.5 dark:border-white/10 dark:bg-slate-800/80">
                                        <div class="flex flex-wrap items-center gap-1">
                                            <button type="button" @mousedown.prevent @click="toggleInlineFormat('bold')" title="Bold selected text or box"
                                                class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[11px] font-extrabold text-slate-800 hover:bg-orange-50 dark:border-white/10 dark:bg-slate-900 dark:text-white cursor-pointer">B</button>
                                            <button type="button" @mousedown.prevent @click="toggleInlineFormat('italic')" title="Italic selected text or box"
                                                class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[11px] italic font-serif font-bold text-slate-800 hover:bg-orange-50 dark:border-white/10 dark:bg-slate-900 dark:text-white cursor-pointer">I</button>
                                            <button type="button" @mousedown.prevent @click="toggleInlineFormat('underline')" title="Underline selected text or box"
                                                class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[11px] underline font-bold text-slate-800 hover:bg-orange-50 dark:border-white/10 dark:bg-slate-900 dark:text-white cursor-pointer">U</button>
                                            <button type="button" @mousedown.prevent @click="toggleInlineFormat('strikethrough')" title="Strikethrough selected text or box"
                                                class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[11px] line-through font-bold text-slate-800 hover:bg-orange-50 dark:border-white/10 dark:bg-slate-900 dark:text-white cursor-pointer">S</button>

                                            <span class="mx-0.5 h-4 w-px bg-slate-300 dark:bg-white/15"></span>

                                            <button type="button" @mousedown.prevent @click="insertNewlineInEditor()" title="Insert New Line (Enter)"
                                                class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[10px] font-semibold text-slate-700 hover:bg-sky-50 dark:border-white/10 dark:bg-slate-900 dark:text-slate-200 cursor-pointer">
                                                ↵ Line
                                            </button>
                                            <button type="button" @mousedown.prevent @click="insertBulletInEditor()" title="Insert bullet point"
                                                class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[10px] font-semibold text-slate-700 hover:bg-sky-50 dark:border-white/10 dark:bg-slate-900 dark:text-slate-200 cursor-pointer">
                                                • Bullet
                                            </button>

                                            <button type="button" @mousedown.prevent @click="clearInlineFormatting()" title="Reset inline styles to box defaults"
                                                class="ml-auto rounded-md border border-rose-200 bg-white px-1.5 py-1 text-[10px] font-semibold text-rose-600 hover:bg-rose-50 dark:border-rose-500/30 dark:bg-slate-900 dark:text-rose-300 cursor-pointer">
                                                Reset
                                            </button>
                                        </div>

                                        {{-- Selection Color Dots + Custom Picker --}}
                                        <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                            <span class="text-[10px] font-medium text-slate-500 dark:text-slate-400">Selection:</span>
                                            <template x-for="swatch in ['#0f172a', '#475569', '#ea580c', '#dc2626', '#059669', '#0284c7', '#ffffff']" :key="swatch">
                                                <button type="button" @mousedown.prevent @click="applyInlineStyle({ color: swatch })" :title="`Apply ${swatch}`"
                                                    :style="`background-color: ${swatch};`"
                                                    class="h-4 w-4 rounded-full border border-slate-300 dark:border-white/25 hover:scale-110 transition cursor-pointer"></button>
                                            </template>
                                            <input type="color" x-model="inlineColor" @mousedown="saveEditorSelection()" @input="applyInlineStyle({ color: inlineColor })" title="Custom color for selection or box"
                                                class="h-5 w-6 rounded border border-slate-300 bg-transparent p-0 cursor-pointer dark:border-white/15">
                                        </div>

                                        {{-- Selection Font / Weight / Size Overrides --}}
                                        <div class="grid grid-cols-12 gap-1 pt-0.5">
                                            <select x-model="inlineFontFamily" @mousedown="saveEditorSelection()" @change="if (inlineFontFamily) { applyInlineStyle({ fontFamily: inlineFontFamily }); inlineFontFamily = ''; }"
                                                class="col-span-5 rounded-md border border-slate-300 bg-white px-1.5 py-1 text-[10px] dark:border-white/15 dark:bg-slate-900 dark:text-white">
                                                <option value="">Selection Font...</option>
                                                @foreach ($bootstrap['availableFonts'] as $font)
                                                    <option value="{{ $font['family'] }}">{{ $font['label'] }}</option>
                                                @endforeach
                                            </select>
                                            <select x-model="inlineFontWeight" @mousedown="saveEditorSelection()" @change="if (inlineFontWeight) { applyInlineStyle({ fontWeight: inlineFontWeight }); inlineFontWeight = ''; }"
                                                class="col-span-4 rounded-md border border-slate-300 bg-white px-1.5 py-1 text-[10px] dark:border-white/15 dark:bg-slate-900 dark:text-white">
                                                <option value="">Weight...</option>
                                                <option value="300">Light (300)</option>
                                                <option value="400">Regular (400)</option>
                                                <option value="500">Medium (500)</option>
                                                <option value="600">SemiBold (600)</option>
                                                <option value="700">Bold (700)</option>
                                                <option value="800">ExtraBold (800)</option>
                                                <option value="900">Black (900)</option>
                                            </select>
                                            <input type="number" min="8" max="200" x-model="inlineFontSize" @mousedown="saveEditorSelection()" @change="if (inlineFontSize) { applyInlineStyle({ fontSize: `${inlineFontSize}px` }); inlineFontSize = ''; }" placeholder="px" title="Font size for selection (px)"
                                                class="col-span-3 rounded-md border border-slate-300 bg-white px-1.5 py-1 text-[10px] dark:border-white/15 dark:bg-slate-900 dark:text-white">
                                        </div>
                                    </div>

                                    {{-- ContentEditable Multi-line Rich Text Canvas Editor --}}
                                    <div
                                        x-ref="richTextEditor"
                                        contenteditable="true"
                                        @input="syncEditorToLayer()"
                                        @mouseup="saveEditorSelection()"
                                        @keyup="saveEditorSelection()"
                                        @blur="saveEditorSelection()"
                                        class="min-h-[96px] max-h-48 overflow-y-auto rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs leading-relaxed text-slate-900 focus:border-orange-500 focus:outline-hidden dark:border-white/15 dark:bg-slate-950 dark:text-slate-100 select-text"
                                    ></div>
                                </div>

                                <div x-show="activeLayer.type === 'variable'" class="space-y-2">
                                    <div>
                                        <label class="mb-1 block font-semibold text-slate-700 dark:text-slate-300">Database Field</label>
                                        <select x-model="activeLayer.variableKey" @change="onVariableChanged(activeLayer); requestRender()"
                                            class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                            @foreach ($bootstrap['allowedVariables'] as $varDef)
                                                @if (($varDef['kind'] ?? '') === 'variable')
                                                    <option value="{{ $varDef['key'] }}">{{ $varDef['label'] }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="mb-0.5 block text-[11px] text-slate-500">Prefix</label>
                                            <input type="text" x-model="activeLayer.prefix" @input="requestRender()" placeholder="e.g. ID: "
                                                class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                        </div>
                                        <div>
                                            <label class="mb-0.5 block text-[11px] text-slate-500">Suffix</label>
                                            <input type="text" x-model="activeLayer.suffix" @input="requestRender()" placeholder="Optional"
                                                class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                        </div>
                                    </div>
                                </div>

                                {{-- Box Typography Defaults --}}
                                <div class="space-y-2 border-t border-slate-100 pt-2 dark:border-white/10">
                                    <div class="text-[11px] font-bold text-slate-600 dark:text-slate-300">Default Box Typography & Wrapping</div>

                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-slate-500">Default Font Family</label>
                                        <select x-model="activeLayer.fontFamily" @change="requestRender()"
                                            class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                            @foreach ($bootstrap['availableFonts'] as $font)
                                                <option value="{{ $font['family'] }}">{{ $font['label'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="grid grid-cols-3 gap-2">
                                        <div>
                                            <label class="mb-0.5 block text-[11px] text-slate-500">Size (px)</label>
                                            <input type="number" min="8" max="200" x-model.number="activeLayer.fontSize" @input="requestRender()"
                                                class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                        </div>
                                        <div>
                                            <label class="mb-0.5 block text-[11px] text-slate-500">Weight</label>
                                            <select x-model="activeLayer.fontWeight" @change="requestRender()"
                                                class="w-full rounded-lg border border-slate-300 px-1.5 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                                <option value="300">Light (300)</option>
                                                <option value="400">Regular (400)</option>
                                                <option value="500">Medium (500)</option>
                                                <option value="600">SemiBold (600)</option>
                                                <option value="700">Bold (700)</option>
                                                <option value="800">ExtraBold (800)</option>
                                                <option value="900">Black (900)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="mb-0.5 block text-[11px] text-slate-500">Box Color</label>
                                            <input type="color" x-model="activeLayer.color" @input="requestRender()"
                                                class="h-7 w-full rounded border border-slate-300 bg-transparent p-0.5 cursor-pointer dark:border-white/15">
                                        </div>
                                    </div>

                                    {{-- Box Color Swatches + Style Toggles --}}
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-1">
                                            <template x-for="c in ['#0f172a', '#475569', '#ea580c', '#dc2626', '#059669', '#ffffff']" :key="'box-'+c">
                                                <button type="button" @click="activeLayer.color = c; requestRender()"
                                                    :style="`background-color: ${c};`"
                                                    class="h-4 w-4 rounded-full border border-slate-300 dark:border-white/25 hover:scale-110 transition cursor-pointer"></button>
                                            </template>
                                        </div>

                                        <div class="flex items-center gap-1">
                                            <button type="button" @click="activeLayer.fontStyle = activeLayer.fontStyle === 'italic' ? 'normal' : 'italic'; requestRender()"
                                                :class="activeLayer.fontStyle === 'italic' ? 'bg-orange-600 text-white border-orange-600' : 'bg-white text-slate-700 border-slate-300 dark:bg-slate-800 dark:text-slate-200 dark:border-white/15'"
                                                class="rounded border px-2 py-0.5 text-[11px] italic font-serif font-bold cursor-pointer">I</button>
                                            <button type="button" @click="activeLayer.underline = !activeLayer.underline; requestRender()"
                                                :class="activeLayer.underline ? 'bg-orange-600 text-white border-orange-600' : 'bg-white text-slate-700 border-slate-300 dark:bg-slate-800 dark:text-slate-200 dark:border-white/15'"
                                                class="rounded border px-2 py-0.5 text-[11px] underline font-bold cursor-pointer">U</button>
                                            <button type="button" @click="activeLayer.strike = !activeLayer.strike; requestRender()"
                                                :class="activeLayer.strike ? 'bg-orange-600 text-white border-orange-600' : 'bg-white text-slate-700 border-slate-300 dark:bg-slate-800 dark:text-slate-200 dark:border-white/15'"
                                                class="rounded border px-2 py-0.5 text-[11px] line-through font-bold cursor-pointer">S</button>
                                        </div>
                                    </div>

                                    {{-- Alignment Row --}}
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="mb-0.5 block text-[11px] text-slate-500">Horizontal Align</label>
                                            <select x-model="activeLayer.align" @change="requestRender()"
                                                class="w-full rounded-lg border border-slate-300 px-1.5 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                                <option value="left">Left</option>
                                                <option value="center">Center</option>
                                                <option value="right">Right</option>
                                                <option value="justify">Justify</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="mb-0.5 block text-[11px] text-slate-500">Vertical Align</label>
                                            <select x-model="activeLayer.verticalAlign" @change="requestRender()"
                                                class="w-full rounded-lg border border-slate-300 px-1.5 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                                <option value="top">Top</option>
                                                <option value="middle">Middle</option>
                                                <option value="bottom">Bottom</option>
                                            </select>
                                        </div>
                                    </div>

                                    {{-- Spacing & Wrapping --}}
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="mb-0.5 block text-[11px] text-slate-500">Line Height</label>
                                            <input type="number" step="0.05" min="0.85" max="2.5" x-model.number="activeLayer.lineHeight" @input="requestRender()"
                                                class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                        </div>
                                        <div>
                                            <label class="mb-0.5 block text-[11px] text-slate-500">Letter Spacing (px)</label>
                                            <input type="number" step="0.5" min="-4" max="20" x-model.number="activeLayer.letterSpacing" @input="requestRender()"
                                                class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                        </div>
                                        <div>
                                            <label class="mb-0.5 block text-[11px] text-slate-500">Casing</label>
                                            <select x-model="activeLayer.textTransform" @change="requestRender()"
                                                class="w-full rounded-lg border border-slate-300 px-1.5 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                                <option value="none">As Is</option>
                                                <option value="uppercase">UPPER</option>
                                                <option value="titlecase">Title Case</option>
                                                <option value="lowercase">lower</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="mb-0.5 block text-[11px] text-slate-500">Max Lines (0 = Auto)</label>
                                            <input type="number" min="0" max="20" x-model.number="activeLayer.maxLines" @input="requestRender()"
                                                class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                        </div>
                                    </div>

                                    <div class="space-y-1.5 pt-1">
                                        <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                            <input type="checkbox" x-model="activeLayer.wrapText" @change="requestRender()" class="rounded border-slate-300 text-orange-600">
                                            <span>Wrap text automatically onto multiple lines</span>
                                        </label>
                                        <br>
                                        <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                            <input type="checkbox" x-model="activeLayer.autoShrink" @change="requestRender()" class="rounded border-slate-300 text-orange-600">
                                            <span>Auto-shrink text if it overflows box</span>
                                        </label>
                                        <br>
                                        <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                            <input type="checkbox" x-model="activeLayer.shadow" @change="requestRender()" class="rounded border-slate-300 text-orange-600">
                                            <span>Subtle text drop shadow</span>
                                        </label>
                                        <br>
                                        <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                            <input type="checkbox" :checked="Boolean(activeLayer.boxBgColor)" @change="activeLayer.boxBgColor = $event.target.checked ? '#f8fafc' : null; requestRender()" class="rounded border-slate-300 text-orange-600">
                                            <span>Card / Pill backdrop behind text</span>
                                        </label>
                                    </div>

                                    <div x-show="Boolean(activeLayer.boxBgColor)" class="grid grid-cols-3 gap-2 rounded-xl border border-slate-200 bg-slate-50 p-2 dark:border-white/10 dark:bg-slate-800/60">
                                        <div>
                                            <label class="mb-0.5 block text-[10px] text-slate-500">Backdrop</label>
                                            <input type="color" x-model="activeLayer.boxBgColor" @input="requestRender()"
                                                class="h-7 w-full rounded border border-slate-300 p-0.5 cursor-pointer dark:border-white/15">
                                        </div>
                                        <div>
                                            <label class="mb-0.5 block text-[10px] text-slate-500">Pad (px)</label>
                                            <input type="number" min="0" max="40" x-model.number="activeLayer.boxBgPadding" @input="requestRender()"
                                                class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                        </div>
                                        <div>
                                            <label class="mb-0.5 block text-[10px] text-slate-500">Radius</label>
                                            <input type="number" min="0" max="60" x-model.number="activeLayer.boxBgRadius" @input="requestRender()"
                                                class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Circle Photo Layer Controls --}}
                            <div x-show="activeLayer.type === 'photo'" class="space-y-2.5 border-t border-slate-100 pt-2.5 dark:border-white/10">
                                <div class="rounded-lg bg-sky-50 px-2.5 py-1.5 text-[11px] font-medium text-sky-800 dark:bg-sky-500/15 dark:text-sky-200">
                                    Employee ID photos always render cropped in a perfect circle.
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-slate-500">Ring Color</label>
                                        <input type="color" x-model="activeLayer.borderColor" @input="requestRender()"
                                            class="h-8 w-full rounded border border-slate-300 bg-transparent p-0.5 cursor-pointer dark:border-white/15">
                                    </div>
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-slate-500">Ring Width (px)</label>
                                        <input type="number" min="0" max="40" x-model.number="activeLayer.borderWidth" @input="requestRender()"
                                            class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                    </div>
                                </div>
                                <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                    <input type="checkbox" x-model="activeLayer.shadow" @change="requestRender()" class="rounded border-slate-300 text-orange-600">
                                    <span>Drop shadow behind photo ring</span>
                                </label>
                            </div>

                            {{-- QR Code Layer Controls --}}
                            <div x-show="activeLayer.type === 'qr_code'" class="space-y-2.5 border-t border-slate-100 pt-2.5 dark:border-white/10">
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-slate-500">QR Color</label>
                                        <input type="color" x-model="activeLayer.darkColor" @input="requestRender()"
                                            class="h-8 w-full rounded border border-slate-300 bg-transparent p-0.5 cursor-pointer dark:border-white/15">
                                    </div>
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-slate-500">Backdrop</label>
                                        <input type="color" x-model="activeLayer.lightColor" @input="requestRender()" :disabled="activeLayer.transparentBg"
                                            class="h-8 w-full rounded border border-slate-300 bg-transparent p-0.5 cursor-pointer disabled:opacity-40 dark:border-white/15">
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-slate-500">Quiet Margin</label>
                                        <input type="number" min="0" max="4" x-model.number="activeLayer.margin" @input="requestRender()"
                                            class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-slate-500">Corner Radius</label>
                                        <input type="number" min="0" max="40" x-model.number="activeLayer.borderRadius" @input="requestRender()"
                                            class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                    </div>
                                </div>
                                <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                    <input type="checkbox" x-model="activeLayer.transparentBg" @change="requestRender()" class="rounded border-slate-300 text-orange-600">
                                    <span>Transparent QR background</span>
                                </label>
                            </div>

                            {{-- Image / Logo Overlay Controls --}}
                            <div x-show="activeLayer.type === 'image'" class="space-y-2.5 border-t border-slate-100 pt-2.5 dark:border-white/10">
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-slate-500">Image Fit</label>
                                        <select x-model="activeLayer.fit" @change="requestRender()"
                                            class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                            <option value="contain">Fit (Contain)</option>
                                            <option value="cover">Fill (Cover)</option>
                                            <option value="stretch">Stretch</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-slate-500">Corner Radius (px)</label>
                                        <input type="number" min="0" max="200" x-model.number="activeLayer.borderRadius" @input="requestRender()"
                                            class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                    </div>
                                </div>
                            </div>

                            {{-- Shape Layer Controls --}}
                            <div x-show="activeLayer.type === 'shape'" class="space-y-2.5 border-t border-slate-100 pt-2.5 dark:border-white/10">
                                <div>
                                    <label class="mb-1 block font-semibold text-slate-700 dark:text-slate-300">Fill Mode</label>
                                    <select x-model="activeLayer.fillType" @change="ensureLayerGradient(activeLayer); requestRender()"
                                        class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                        <option value="solid">Solid Color</option>
                                        <option value="gradient">Gradient</option>
                                        <option value="none">Outline Only (Transparent)</option>
                                    </select>
                                </div>

                                <div x-show="activeLayer.fillType === 'solid'">
                                    <label class="mb-0.5 block text-[11px] text-slate-500">Fill Color</label>
                                    <input type="color" x-model="activeLayer.fillColor" @input="requestRender()"
                                        class="h-8 w-full rounded border border-slate-300 bg-transparent p-0.5 cursor-pointer dark:border-white/15">
                                </div>

                                <div x-show="activeLayer.fillType === 'gradient' && activeLayer.gradient" class="space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-2.5 dark:border-white/10 dark:bg-slate-800/60">
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="mb-0.5 block text-[11px] text-slate-500">Type</label>
                                            <select x-model="activeLayer.gradient.type" @change="requestRender()"
                                                class="w-full rounded-lg border border-slate-300 px-1.5 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                                <option value="linear">Linear</option>
                                                <option value="radial">Radial</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="mb-0.5 block text-[11px] text-slate-500">Angle (°)</label>
                                            <input type="number" min="0" max="360" x-model.number="activeLayer.gradient.angle" @input="requestRender()"
                                                class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                        </div>
                                    </div>
                                    <div class="space-y-1.5">
                                        <template x-for="(stop, sIdx) in (activeLayer.gradient ? activeLayer.gradient.stops : [])" :key="sIdx">
                                            <div class="flex items-center gap-1.5">
                                                <input type="color" x-model="stop.color" @input="requestRender()" class="h-6 w-8 rounded border border-slate-300 p-0 cursor-pointer">
                                                <input type="range" min="0" max="1" step="0.05" x-model.number="stop.offset" @input="requestRender()" class="flex-1 accent-orange-600">
                                                <button type="button" @click="removeStop(activeLayer.gradient, sIdx)" x-show="activeLayer.gradient && activeLayer.gradient.stops.length > 2"
                                                    class="text-rose-600 font-bold px-1 cursor-pointer">×</button>
                                            </div>
                                        </template>
                                        <button type="button" @click="addStop(activeLayer.gradient)"
                                            class="text-[11px] font-semibold text-orange-600 hover:underline cursor-pointer">+ Add Color Stop</button>
                                    </div>
                                </div>

                                <div class="grid grid-cols-3 gap-2">
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-slate-500">Border</label>
                                        <input type="color" x-model="activeLayer.strokeColor" @input="requestRender()"
                                            class="h-7 w-full rounded border border-slate-300 p-0.5 cursor-pointer dark:border-white/15">
                                    </div>
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-slate-500">Stroke px</label>
                                        <input type="number" min="0" max="40" x-model.number="activeLayer.strokeWidth" @input="requestRender()"
                                            class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-slate-500">Radius</label>
                                        <input type="number" min="0" max="200" x-model.number="activeLayer.borderRadius" @input="requestRender()"
                                            class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- TAB 2: Background Inspector --}}
                    <div x-show="inspectorTab === 'background'" class="space-y-3 text-xs">
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700 dark:text-slate-300">Background Style</label>
                            <div class="grid grid-cols-3 gap-1.5">
                                <button type="button" @click="template.background_type = 'gradient'; requestRender()"
                                    :class="template.background_type === 'gradient' ? 'border-orange-500 bg-orange-50 text-orange-800 dark:bg-orange-500/20 dark:text-orange-200' : 'border-slate-200 bg-slate-50 text-slate-700 dark:border-white/10 dark:bg-slate-800 dark:text-slate-200'"
                                    class="rounded-lg border py-1.5 font-semibold cursor-pointer">
                                    Gradient
                                </button>
                                <button type="button" @click="template.background_type = 'image'; requestRender()"
                                    :class="template.background_type === 'image' ? 'border-orange-500 bg-orange-50 text-orange-800 dark:bg-orange-500/20 dark:text-orange-200' : 'border-slate-200 bg-slate-50 text-slate-700 dark:border-white/10 dark:bg-slate-800 dark:text-slate-200'"
                                    class="rounded-lg border py-1.5 font-semibold cursor-pointer">
                                    Image Artwork
                                </button>
                                <button type="button" @click="template.background_type = 'solid'; requestRender()"
                                    :class="template.background_type === 'solid' ? 'border-orange-500 bg-orange-50 text-orange-800 dark:bg-orange-500/20 dark:text-orange-200' : 'border-slate-200 bg-slate-50 text-slate-700 dark:border-white/10 dark:bg-slate-800 dark:text-slate-200'"
                                    class="rounded-lg border py-1.5 font-semibold cursor-pointer">
                                    Solid
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Base Background Color</label>
                            <input type="color" x-model="template.background_color" @input="requestRender()"
                                class="h-9 w-full rounded-lg border border-slate-300 bg-transparent p-1 cursor-pointer dark:border-white/15">
                        </div>

                        <template x-if="template.background_type === 'gradient'">
                            <div class="space-y-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-white/10 dark:bg-slate-800/60">
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-slate-500">Gradient Type</label>
                                        <select x-model="template.background_gradient.type" @change="requestRender()"
                                            class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                            <option value="linear">Linear</option>
                                            <option value="radial">Radial</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-slate-500">Angle (°)</label>
                                        <input type="number" min="0" max="360" x-model.number="template.background_gradient.angle" @input="requestRender()"
                                            class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                    </div>
                                </div>
                                <div class="space-y-2">
                                    <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300">Color Stops</div>
                                    <template x-for="(stop, idx) in template.background_gradient.stops" :key="idx">
                                        <div class="flex items-center gap-2">
                                            <input type="color" x-model="stop.color" @input="requestRender()" class="h-7 w-9 rounded border border-slate-300 p-0 cursor-pointer">
                                            <input type="range" min="0" max="1" step="0.02" x-model.number="stop.offset" @input="requestRender()" class="flex-1 accent-orange-600">
                                            <button type="button" @click="removeStop(template.background_gradient, idx)" x-show="template.background_gradient.stops.length > 2"
                                                class="text-rose-600 font-bold px-1 cursor-pointer">×</button>
                                        </div>
                                    </template>
                                    <button type="button" @click="addStop(template.background_gradient)"
                                        class="text-[11px] font-semibold text-orange-600 hover:underline cursor-pointer">+ Add Color Stop</button>
                                </div>
                            </div>
                        </template>

                        <template x-if="template.background_type === 'image'">
                            <div class="space-y-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-white/10 dark:bg-slate-800/60">
                                <button type="button" @click="triggerBackgroundUpload()"
                                    class="w-full rounded-xl bg-orange-600 px-3 py-2 text-xs font-semibold text-white hover:bg-orange-700 cursor-pointer">
                                    Upload Background Artwork (PNG / JPG)
                                </button>
                                <template x-if="template.background_image_url">
                                    <div class="space-y-2">
                                        <img :src="template.background_image_url" alt="Background Preview" class="h-24 w-full rounded-lg object-cover border border-slate-200 dark:border-white/10">
                                        <div class="flex items-center justify-between gap-2">
                                            <select x-model="template.background_image_fit" @change="requestRender()"
                                                class="flex-1 rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                                <option value="cover">Cover Card (Fill)</option>
                                                <option value="contain">Fit Inside</option>
                                                <option value="stretch">Stretch Exact</option>
                                            </select>
                                            <button type="button" @click="clearBackgroundImage()"
                                                class="rounded-lg border border-rose-300 px-2.5 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">
                                                Remove
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    {{-- TAB 3: Print Shop Card Specs --}}
                    <div x-show="inspectorTab === 'card'" class="space-y-3 text-xs">
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700 dark:text-slate-300">Quick Size Presets</label>
                            <div class="grid grid-cols-2 gap-1.5">
                                <button type="button" @click="applySizePreset('portrait', 55, 85)"
                                    class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-white/10 dark:bg-slate-800 dark:text-slate-200 cursor-pointer">
                                    85×55mm Portrait
                                </button>
                                <button type="button" @click="applySizePreset('landscape', 85, 55)"
                                    class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-white/10 dark:bg-slate-800 dark:text-slate-200 cursor-pointer">
                                    85×55mm Landscape
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block font-semibold text-slate-700 dark:text-slate-300">Orientation</label>
                            <select x-model="template.orientation" @change="onOrientationChange()"
                                class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                <option value="portrait">Portrait (Vertical)</option>
                                <option value="landscape">Landscape (Horizontal)</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-0.5 block text-[11px] text-slate-500">Width (mm)</label>
                                <input type="number" step="0.5" min="20" max="300" x-model.number="template.width_mm" @input="recomputePixelDims()"
                                    class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                            </div>
                            <div>
                                <label class="mb-0.5 block text-[11px] text-slate-500">Height (mm)</label>
                                <input type="number" step="0.5" min="20" max="300" x-model.number="template.height_mm" @input="recomputePixelDims()"
                                    class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                            </div>
                            <div>
                                <label class="mb-0.5 block text-[11px] text-slate-500">Print DPI</label>
                                <select x-model.number="template.dpi" @change="recomputePixelDims()"
                                    class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                                    <option :value="150">150 DPI</option>
                                    <option :value="300">300 DPI</option>
                                    <option :value="600">600 DPI</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-0.5 block text-[11px] text-slate-500">Bleed (mm)</label>
                                <input type="number" step="0.5" min="0" max="10" x-model.number="template.bleed_mm" @input="recomputePixelDims()"
                                    class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                            </div>
                            <div>
                                <label class="mb-0.5 block text-[11px] text-slate-500">Corner Cut (mm)</label>
                                <input type="number" step="0.5" min="0" max="20" x-model.number="template.corner_radius_mm" @input="recomputePixelDims()"
                                    class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                            </div>
                            <div>
                                <label class="mb-0.5 block text-[11px] text-slate-500">JPG Quality (%)</label>
                                <input type="number" min="60" max="100" x-model.number="template.jpg_quality"
                                    class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                            </div>
                        </div>

                        <div>
                            <label class="mb-0.5 block text-[11px] text-slate-500">Notes / Print Shop Description</label>
                            <textarea rows="2" x-model="template.description" placeholder="Optional notes for this print size or vendor..."
                                class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white"></textarea>
                        </div>

                        <div class="space-y-1.5 pt-1">
                            <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                <input type="checkbox" x-model="template.is_default" class="rounded border-slate-300 text-orange-600">
                                <span>Set as Default ID Card Template</span>
                            </label>
                            <br>
                            <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                <input type="checkbox" x-model="template.is_active" class="rounded border-slate-300 text-orange-600">
                                <span>Active (Available for Generation)</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        function idCardTemplateStudio(bootstrap) {
            return {
                template: JSON.parse(JSON.stringify(bootstrap.template)),
                allowedVariables: bootstrap.allowedVariables || [],
                availableFonts: bootstrap.availableFonts || [],
                samplePayload: bootstrap.samplePayload || { variables: {} },
                sampleEmployees: bootstrap.sampleEmployees || [],
                selectedEmployeeCode: bootstrap.samplePayload?.employee_code || '',
                employeeSearch: '',
                sampleIssuedDate: bootstrap.sampleIssuedDate || @js($this->sampleIssuedDate),
                sampleExpiryDate: bootstrap.sampleExpiryDate || @js($this->sampleExpiryDate),
                sampleTenure: bootstrap.sampleTenure || '1_year',
                tenureMonthsMap: bootstrap.tenureMonthsMap || {},
                generateUrl: bootstrap.generateUrl || null,

                selectedLayerId: null,
                activeLayer: {
                    id: null,
                    type: '',
                    name: '',
                    x: 0,
                    y: 0,
                    width: 100,
                    height: 100,
                    rotation: 0,
                    opacity: 1,
                    locked: false,
                    fontFamily: 'Plus Jakarta Sans',
                    fontSize: 20,
                    fontWeight: '600',
                    fontStyle: 'normal',
                    underline: false,
                    strike: false,
                    color: '#0f172a',
                    align: 'left',
                    verticalAlign: 'top',
                    textTransform: 'none',
                    letterSpacing: 0,
                    lineHeight: 1.25,
                    wrapText: true,
                    maxLines: 0,
                    autoShrink: true,
                    shadow: false,
                    boxBgColor: null,
                    boxBgPadding: 8,
                    boxBgRadius: 8,
                    variableKey: '',
                    prefix: '',
                    suffix: '',
                    borderColor: '#ffffff',
                    borderWidth: 8,
                    darkColor: '#0f172a',
                    lightColor: '#ffffff',
                    transparentBg: false,
                    margin: 1,
                    borderRadius: 0,
                    fit: 'contain',
                    fillType: 'solid',
                    fillColor: '#0f172a',
                    strokeColor: '#0f172a',
                    strokeWidth: 0,
                    gradient: null,
                },
                inspectorTab: 'layer',
                showGuides: true,
                showCornerMask: true,
                zoomMode: 'fit',
                zoomScale: 0.45,
                snapXActive: false,
                snapYActive: false,
                draggedLayerId: null,
                dragOverLayerId: null,
                dragOverPosition: 'before',

                history: [],
                historyIndex: -1,
                renderQueued: false,
                loadingSample: false,
                saving: false,
                exportingSample: false,
                savedRange: null,
                inlineColor: '#ea580c',
                inlineFontFamily: '',
                inlineFontWeight: '',
                inlineFontSize: '',
                _initialized: false,
                seenUploadIds: new Set(),

                init() {
                    if (this._initialized) {
                        return;
                    }
                    this._initialized = true;

                    if (!this.template.background_gradient || !Array.isArray(this.template.background_gradient.stops)) {
                        this.template.background_gradient = {
                            type: 'linear',
                            angle: 155,
                            stops: [
                                { offset: 0, color: '#ffffff' },
                                { offset: 1, color: '#f1f5f9' },
                            ],
                        };
                    }
                    if (!Array.isArray(this.template.layers)) {
                        this.template.layers = [];
                    }

                    this.pushHistory();
                    this.recomputeFitScale();

                    window.addEventListener('resize', () => {
                        if (this.zoomMode === 'fit') {
                            this.recomputeFitScale();
                        }
                    });

                    this.$wire.on('id-card-bg-uploaded', (event) => {
                        if (event?.uploadId && this.seenUploadIds.has(event.uploadId)) {
                            return;
                        }
                        if (event?.uploadId) {
                            this.seenUploadIds.add(event.uploadId);
                        }
                        const bgInput = document.getElementById('id-card-bg-upload-input');
                        if (bgInput) bgInput.value = '';

                        this.pushHistory();
                        this.template.background_type = 'image';
                        this.template.background_image_path = event.path;
                        this.template.background_image_url = event.url;
                        this.inspectorTab = 'background';
                        this.requestRender();
                    });

                    this.$wire.on('id-card-overlay-uploaded', (event) => {
                        if (event?.uploadId && this.seenUploadIds.has(event.uploadId)) {
                            return;
                        }
                        if (event?.uploadId) {
                            this.seenUploadIds.add(event.uploadId);
                        }
                        const ovInput = document.getElementById('id-card-overlay-upload-input');
                        if (ovInput) ovInput.value = '';

                        this.pushHistory();
                        const maxDim = Math.round(Math.min(this.template.trim_width_px, this.template.trim_height_px) * 0.28);
                        const ratio = (event.naturalWidth || 1) / (event.naturalHeight || 1);
                        let w = maxDim;
                        let h = Math.round(w / ratio);
                        if (h > maxDim) {
                            h = maxDim;
                            w = Math.round(h * ratio);
                        }
                        const id = this.nextId('img');
                        this.template.layers.push({
                            id,
                            name: 'Image Overlay',
                            type: 'image',
                            url: event.url,
                            path: event.path,
                            fit: 'contain',
                            x: Math.round((this.template.trim_width_px - w) / 2),
                            y: Math.round(this.template.trim_height_px * 0.08),
                            width: w,
                            height: h,
                            rotation: 0,
                            opacity: 1,
                            visible: true,
                            locked: false,
                            borderRadius: 0,
                        });
                        this.selectLayer(id);
                        this.requestRender();
                    });

                    this.$nextTick(() => this.requestRender());
                },

                recomputeFitScale() {
                    const container = this.$refs.stageContainer;
                    const maxW = container ? Math.max(260, container.clientWidth - 48) : 500;
                    const maxH = 540;
                    const scaleW = maxW / Math.max(100, this.template.canvas_width_px);
                    const scaleH = maxH / Math.max(100, this.template.canvas_height_px);
                    this.zoomScale = Math.max(0.18, Math.min(1.0, scaleW, scaleH));
                },

                setZoom(mode) {
                    this.zoomMode = mode;
                    if (mode === 'fit') {
                        this.recomputeFitScale();
                    } else {
                        this.zoomScale = Number(mode) || 0.5;
                    }
                },

                displayCanvasW() {
                    return Math.round(this.template.canvas_width_px * this.zoomScale);
                },
                displayCanvasH() {
                    return Math.round(this.template.canvas_height_px * this.zoomScale);
                },
                displayTrimW() {
                    return Math.round(this.template.trim_width_px * this.zoomScale);
                },
                displayTrimH() {
                    return Math.round(this.template.trim_height_px * this.zoomScale);
                },
                displayBleedPx() {
                    return Math.round((this.template.bleed_px || 0) * this.zoomScale);
                },

                recomputePixelDims() {
                    const dpi = Math.max(72, Number(this.template.dpi || 300));
                    const mmToPx = (mm) => Math.max(1, Math.round((Number(mm) / 25.4) * dpi));
                    this.template.trim_width_px = mmToPx(this.template.width_mm || 55);
                    this.template.trim_height_px = mmToPx(this.template.height_mm || 85);
                    this.template.bleed_px = Number(this.template.bleed_mm || 0) > 0 ? mmToPx(this.template.bleed_mm) : 0;
                    this.template.canvas_width_px = this.template.trim_width_px + this.template.bleed_px * 2;
                    this.template.canvas_height_px = this.template.trim_height_px + this.template.bleed_px * 2;
                    this.template.corner_radius_px = Number(this.template.corner_radius_mm || 0) > 0 ? mmToPx(this.template.corner_radius_mm) : 0;
                    if (this.zoomMode === 'fit') {
                        this.recomputeFitScale();
                    }
                    this.requestRender();
                },

                onOrientationChange() {
                    const w = Number(this.template.width_mm || 55);
                    const h = Number(this.template.height_mm || 85);
                    if (this.template.orientation === 'landscape' && w < h) {
                        this.template.width_mm = h;
                        this.template.height_mm = w;
                    } else if (this.template.orientation === 'portrait' && w > h) {
                        this.template.width_mm = h;
                        this.template.height_mm = w;
                    }
                    this.recomputePixelDims();
                },

                applySizePreset(orientation, widthMm, heightMm) {
                    this.pushHistory();
                    this.template.orientation = orientation;
                    this.template.width_mm = widthMm;
                    this.template.height_mm = heightMm;
                    this.recomputePixelDims();
                },

                loadStarterTemplate: async function () {
                    this.pushHistory();
                    const layers = await this.$wire.getStarterLayersForSize(
                        Number(this.template.width_mm || 55),
                        Number(this.template.height_mm || 85),
                        Number(this.template.dpi || 300)
                    );
                    const allowedSet = new Set(this.allowedVariables.map((v) => v.key));
                    this.template.layers = (layers || []).filter((l) => {
                        if (l.type === 'photo') return allowedSet.has('photo');
                        if (l.type === 'qr_code') return allowedSet.has('qr_code');
                        if (l.type === 'variable') return allowedSet.has(l.variableKey);
                        return true;
                    });
                    this.selectLayer(this.template.layers[0]?.id || null);
                    this.requestRender();
                },

                isVariableAllowed(key) {
                    return this.allowedVariables.some((v) => v.key === key);
                },

                textVariableDefinitions() {
                    return this.allowedVariables.filter((v) => v.kind === 'variable');
                },

                reversedLayers() {
                    return [...this.template.layers].reverse();
                },

                selectedLayer() {
                    if (!this.selectedLayerId) return null;
                    return this.template.layers.find((l) => l.id === this.selectedLayerId) || null;
                },

                createEmptyLayerStub() {
                    return {
                        id: null,
                        type: '',
                        name: '',
                        x: 0,
                        y: 0,
                        width: 100,
                        height: 100,
                        rotation: 0,
                        opacity: 1,
                        locked: false,
                        fontFamily: 'Plus Jakarta Sans',
                        fontSize: 20,
                        fontWeight: '600',
                        fontStyle: 'normal',
                        underline: false,
                        strike: false,
                        color: '#0f172a',
                        align: 'left',
                        verticalAlign: 'top',
                        textTransform: 'none',
                        letterSpacing: 0,
                        lineHeight: 1.25,
                        wrapText: true,
                        maxLines: 0,
                        autoShrink: true,
                        shadow: false,
                        boxBgColor: null,
                        boxBgPadding: 8,
                        boxBgRadius: 8,
                        variableKey: '',
                        prefix: '',
                        suffix: '',
                        borderColor: '#ffffff',
                        borderWidth: 8,
                        darkColor: '#0f172a',
                        lightColor: '#ffffff',
                        transparentBg: false,
                        margin: 1,
                        borderRadius: 0,
                        fit: 'contain',
                        fillType: 'solid',
                        fillColor: '#0f172a',
                        strokeColor: '#0f172a',
                        strokeWidth: 0,
                        gradient: null,
                    };
                },

                toHexColor(val, fallback = '#0f172a') {
                    const raw = String(val || '').trim();
                    if (/^#[0-9a-fA-F]{6}$/.test(raw)) return raw.toLowerCase();
                    if (/^#[0-9a-fA-F]{3}$/.test(raw)) {
                        return `#${raw[1]}${raw[1]}${raw[2]}${raw[2]}${raw[3]}${raw[3]}`.toLowerCase();
                    }
                    const rgb = raw.match(/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i);
                    if (rgb) {
                        const hex = (n) => Math.max(0, Math.min(255, Number(n))).toString(16).padStart(2, '0');
                        return `#${hex(rgb[1])}${hex(rgb[2])}${hex(rgb[3])}`;
                    }
                    return fallback;
                },

                normalizeLayerDefaults(layer) {
                    if (!layer || typeof layer !== 'object') return;
                    layer.opacity = layer.opacity === undefined ? 1 : Number(layer.opacity);
                    layer.rotation = layer.rotation === undefined ? 0 : Number(layer.rotation);
                    layer.locked = Boolean(layer.locked);
                    layer.visible = layer.visible !== false;

                    if (layer.type === 'text' || layer.type === 'variable') {
                        layer.fontFamily = layer.fontFamily || 'Plus Jakarta Sans';
                        layer.fontSize = Math.max(8, Number(layer.fontSize || 20));
                        layer.fontWeight = String(layer.fontWeight || '600');
                        layer.fontStyle = layer.fontStyle || 'normal';
                        layer.underline = Boolean(layer.underline);
                        layer.strike = Boolean(layer.strike);
                        layer.color = this.toHexColor(layer.color, '#0f172a');
                        layer.align = layer.align || (layer.type === 'text' ? 'center' : 'left');
                        layer.verticalAlign = layer.verticalAlign || (layer.type === 'text' ? 'top' : 'middle');
                        layer.textTransform = layer.textTransform || 'none';
                        layer.letterSpacing = Number(layer.letterSpacing ?? 0);
                        layer.lineHeight = Number(layer.lineHeight ?? 1.25);
                        if (layer.wrapText === undefined) {
                            layer.wrapText = layer.type === 'text' || Number(layer.maxLines ?? 1) !== 1;
                        } else {
                            layer.wrapText = Boolean(layer.wrapText);
                        }
                        if (layer.maxLines === undefined || layer.maxLines === null) {
                            layer.maxLines = layer.type === 'text' ? 0 : 1;
                        } else {
                            layer.maxLines = Number(layer.maxLines);
                        }
                        layer.autoShrink = layer.autoShrink !== false;
                        layer.shadow = Boolean(layer.shadow);
                        if (layer.boxBgColor) {
                            layer.boxBgColor = this.toHexColor(layer.boxBgColor, '#f8fafc');
                        } else {
                            layer.boxBgColor = null;
                        }
                        layer.boxBgPadding = Number(layer.boxBgPadding ?? 8);
                        layer.boxBgRadius = Number(layer.boxBgRadius ?? 8);
                        if (layer.type === 'variable') {
                            layer.prefix = layer.prefix ?? '';
                            layer.suffix = layer.suffix ?? '';
                        }
                    } else if (layer.type === 'photo') {
                        layer.borderColor = this.toHexColor(layer.borderColor, '#ffffff');
                        layer.borderWidth = Number(layer.borderWidth ?? 8);
                        layer.shadow = Boolean(layer.shadow);
                    } else if (layer.type === 'qr_code') {
                        layer.darkColor = this.toHexColor(layer.darkColor, '#0f172a');
                        layer.lightColor = this.toHexColor(layer.lightColor, '#ffffff');
                        layer.transparentBg = Boolean(layer.transparentBg);
                        layer.margin = Number(layer.margin ?? 1);
                        layer.borderRadius = Number(layer.borderRadius ?? 6);
                    } else if (layer.type === 'image') {
                        layer.fit = layer.fit || 'contain';
                        layer.borderRadius = Number(layer.borderRadius ?? 0);
                    } else if (layer.type === 'shape') {
                        layer.fillType = layer.fillType || 'solid';
                        layer.fillColor = this.toHexColor(layer.fillColor, '#0f172a');
                        layer.strokeColor = this.toHexColor(layer.strokeColor, '#0f172a');
                        layer.strokeWidth = Number(layer.strokeWidth ?? 0);
                        layer.borderRadius = Number(layer.borderRadius ?? 0);
                    }
                },

                selectLayer(id) {
                    if (id !== this.selectedLayerId && document.activeElement) {
                        const activeEl = document.activeElement;
                        if (activeEl.tagName === 'INPUT' || activeEl.tagName === 'SELECT' || activeEl.tagName === 'TEXTAREA') {
                            activeEl.blur();
                        }
                    }

                    if (!id) {
                        this.selectedLayerId = null;
                        this.activeLayer = this.createEmptyLayerStub();
                        this.savedRange = null;
                        return;
                    }

                    const found = this.template.layers.find((l) => l.id === id) || null;
                    if (!found) {
                        this.selectedLayerId = null;
                        this.activeLayer = this.createEmptyLayerStub();
                        this.savedRange = null;
                        return;
                    }

                    this.normalizeLayerDefaults(found);
                    this.selectedLayerId = id;
                    this.activeLayer = found;
                    this.savedRange = null;
                    this.inspectorTab = 'layer';
                    this.$nextTick(() => this.syncEditorDomFromSelectedLayer());
                },

                escapeHtmlText(str) {
                    return String(str ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;');
                },

                syncEditorDomFromSelectedLayer() {
                    const editor = this.$refs.richTextEditor;
                    const layer = this.selectedLayer();
                    if (!editor || !layer || layer.type !== 'text') return;

                    if (Array.isArray(layer.richTokens) && layer.richTokens.length > 0) {
                        const html = layer.richTokens.map((tok) => {
                            const safe = this.escapeHtmlText(tok.text || '').replace(/\r?\n/g, '<br>');
                            const styles = [];
                            if (tok.color) styles.push(`color: ${tok.color}`);
                            if (tok.fontFamily) styles.push(`font-family: ${tok.fontFamily}`);
                            if (tok.weight) styles.push(`font-weight: ${tok.weight}`);
                            else if (tok.bold) styles.push('font-weight: 700');
                            if (tok.italic) styles.push('font-style: italic');
                            if (tok.fontSize) styles.push(`font-size: ${tok.fontSize}px`);
                            const deco = [];
                            if (tok.underline) deco.push('underline');
                            if (tok.strike) deco.push('line-through');
                            if (deco.length > 0) styles.push(`text-decoration: ${deco.join(' ')}`);
                            return styles.length > 0
                                ? `<span style="${styles.join('; ')}">${safe}</span>`
                                : safe;
                        }).join('');
                        editor.innerHTML = html;
                    } else {
                        editor.innerHTML = this.escapeHtmlText(layer.text || '').replace(/\r?\n/g, '<br>');
                    }
                },

                saveEditorSelection() {
                    const editor = this.$refs.richTextEditor;
                    if (!editor) return;
                    const sel = window.getSelection();
                    if (sel && sel.rangeCount > 0) {
                        const range = sel.getRangeAt(0);
                        if (editor.contains(range.commonAncestorContainer)) {
                            this.savedRange = range.cloneRange();
                        }
                    }
                },

                restoreEditorSelection() {
                    const editor = this.$refs.richTextEditor;
                    if (!editor) return null;
                    editor.focus();
                    const sel = window.getSelection();
                    if (this.savedRange && editor.contains(this.savedRange.commonAncestorContainer)) {
                        sel.removeAllRanges();
                        sel.addRange(this.savedRange);
                        return this.savedRange;
                    }
                    if (sel && sel.rangeCount > 0 && editor.contains(sel.getRangeAt(0).commonAncestorContainer)) {
                        return sel.getRangeAt(0);
                    }
                    return null;
                },

                toggleInlineFormat(cmd) {
                    const layer = this.selectedLayer();
                    if (!layer || layer.type !== 'text') return;
                    const range = this.restoreEditorSelection();
                    if (!range || range.collapsed) {
                        if (cmd === 'bold') {
                            layer.fontWeight = Number(layer.fontWeight || 400) >= 600 ? '400' : '700';
                        } else if (cmd === 'italic') {
                            layer.fontStyle = layer.fontStyle === 'italic' ? 'normal' : 'italic';
                        } else if (cmd === 'underline') {
                            layer.underline = !layer.underline;
                        } else if (cmd === 'strikethrough') {
                            layer.strike = !layer.strike;
                        }
                        this.requestRender();
                        return;
                    }
                    document.execCommand(cmd, false, null);
                    this.saveEditorSelection();
                    this.syncEditorToLayer();
                },

                applyInlineStyle(styleProps) {
                    const layer = this.selectedLayer();
                    const editor = this.$refs.richTextEditor;
                    if (!layer || !editor) return;
                    const range = this.restoreEditorSelection();
                    if (!range || range.collapsed) {
                        if (styleProps.color) layer.color = this.toHexColor(styleProps.color, layer.color || '#0f172a');
                        if (styleProps.fontFamily) layer.fontFamily = styleProps.fontFamily;
                        if (styleProps.fontWeight) layer.fontWeight = String(styleProps.fontWeight);
                        if (styleProps.fontSize) layer.fontSize = Math.max(8, parseInt(styleProps.fontSize, 10) || layer.fontSize);
                        this.requestRender();
                        return;
                    }

                    const span = document.createElement('span');
                    if (styleProps.color) span.style.color = styleProps.color;
                    if (styleProps.fontFamily) span.style.fontFamily = styleProps.fontFamily;
                    if (styleProps.fontWeight) span.style.fontWeight = styleProps.fontWeight;
                    if (styleProps.fontSize) span.style.fontSize = styleProps.fontSize;

                    const extracted = range.extractContents();
                    // Strip overriding same style properties on nested spans so innermost wraps cleanly
                    extracted.querySelectorAll('span').forEach((child) => {
                        if (styleProps.color) child.style.color = '';
                        if (styleProps.fontFamily) child.style.fontFamily = '';
                        if (styleProps.fontWeight) child.style.fontWeight = '';
                        if (styleProps.fontSize) child.style.fontSize = '';
                    });
                    span.appendChild(extracted);
                    range.insertNode(span);

                    const sel = window.getSelection();
                    const newRange = document.createRange();
                    newRange.selectNodeContents(span);
                    sel.removeAllRanges();
                    sel.addRange(newRange);
                    this.savedRange = newRange.cloneRange();
                    this.syncEditorToLayer();
                },

                insertNewlineInEditor() {
                    const editor = this.$refs.richTextEditor;
                    if (!editor) return;
                    const range = this.restoreEditorSelection();
                    const br = document.createElement('br');
                    if (range) {
                        range.deleteContents();
                        range.insertNode(br);
                        range.setStartAfter(br);
                        range.collapse(true);
                        const sel = window.getSelection();
                        sel.removeAllRanges();
                        sel.addRange(range);
                        this.savedRange = range.cloneRange();
                    } else {
                        editor.appendChild(br);
                    }
                    this.syncEditorToLayer();
                },

                insertBulletInEditor() {
                    const editor = this.$refs.richTextEditor;
                    if (!editor) return;
                    const range = this.restoreEditorSelection();
                    const txt = document.createTextNode('• ');
                    if (range) {
                        range.deleteContents();
                        range.insertNode(txt);
                        range.setStartAfter(txt);
                        range.collapse(true);
                        const sel = window.getSelection();
                        sel.removeAllRanges();
                        sel.addRange(range);
                        this.savedRange = range.cloneRange();
                    } else {
                        editor.appendChild(txt);
                    }
                    this.syncEditorToLayer();
                },

                clearInlineFormatting() {
                    const layer = this.selectedLayer();
                    if (!layer || layer.type !== 'text') return;
                    this.pushHistory();
                    this.syncEditorToLayer();
                    layer.richTokens = null;
                    this.$nextTick(() => this.syncEditorDomFromSelectedLayer());
                    this.requestRender();
                },

                syncEditorToLayer() {
                    const editor = this.$refs.richTextEditor;
                    const layer = this.selectedLayer();
                    if (!editor || !layer || layer.type !== 'text') return;

                    const tokens = [];
                    const walk = (node, inherited, isFirstChildOfBlock = false) => {
                        if (node.nodeType === Node.TEXT_NODE) {
                            const val = node.nodeValue || '';
                            if (val !== '') {
                                tokens.push({ text: val, ...inherited });
                            }
                            return;
                        }
                        if (node.nodeType !== Node.ELEMENT_NODE) return;

                        const tag = node.tagName.toLowerCase();
                        if (tag === 'br') {
                            tokens.push({ text: '\n', ...inherited });
                            return;
                        }

                        const isBlock = tag === 'div' || tag === 'p' || tag === 'li';
                        if (isBlock && tokens.length > 0 && !isFirstChildOfBlock) {
                            const prev = tokens[tokens.length - 1];
                            if (!prev.text.endsWith('\n')) {
                                tokens.push({ text: '\n', ...inherited });
                            }
                        }

                        const nextStyle = { ...inherited };
                        if (tag === 'b' || tag === 'strong') nextStyle.bold = true;
                        if (tag === 'i' || tag === 'em') nextStyle.italic = true;
                        if (tag === 'u') nextStyle.underline = true;
                        if (tag === 's' || tag === 'strike' || tag === 'del') nextStyle.strike = true;

                        if (node.style) {
                            if (node.style.color) nextStyle.color = node.style.color;
                            if (node.style.fontFamily) nextStyle.fontFamily = node.style.fontFamily.replace(/["']/g, '').trim();
                            if (node.style.fontWeight) nextStyle.weight = node.style.fontWeight;
                            if (node.style.fontStyle === 'italic') nextStyle.italic = true;
                            if (node.style.fontSize) {
                                const parsedSz = parseInt(node.style.fontSize, 10);
                                if (!Number.isNaN(parsedSz) && parsedSz >= 6) nextStyle.fontSize = parsedSz;
                            }
                            const td = node.style.textDecoration || node.style.textDecorationLine || '';
                            if (td.includes('underline')) nextStyle.underline = true;
                            if (td.includes('line-through')) nextStyle.strike = true;
                        }

                        if (tag === 'font' && node.getAttribute('color')) {
                            nextStyle.color = node.getAttribute('color');
                        }

                        const children = Array.from(node.childNodes);
                        children.forEach((child, idx) => walk(child, nextStyle, idx === 0 && isBlock));
                    };

                    Array.from(editor.childNodes).forEach((child, idx) => walk(child, {}, idx === 0));

                    // Collapse trailing auto-inserted BR at end of contentEditable if empty line
                    if (tokens.length > 0 && tokens[tokens.length - 1].text === '\n' && editor.innerHTML.endsWith('<br>') && !editor.innerHTML.endsWith('<br><br>')) {
                        tokens.pop();
                    }

                    // Merge adjacent identical tokens cleanly
                    const merged = [];
                    for (const t of tokens) {
                        const prev = merged[merged.length - 1];
                        const sig = (o) => JSON.stringify([o.color || '', o.fontFamily || '', o.weight || '', o.bold || false, o.italic || false, o.underline || false, o.strike || false, o.fontSize || '']);
                        if (prev && sig(prev) === sig(t)) {
                            prev.text += t.text;
                        } else {
                            merged.push(t);
                        }
                    }

                    layer.richTokens = merged;
                    layer.text = merged.map((m) => m.text).join('');
                    this.requestRender();
                },

                nextId(prefix) {
                    return `${prefix}_${Date.now()}_${Math.floor(Math.random() * 10000)}`;
                },

                addPhotoLayer() {
                    if (!this.isVariableAllowed('photo')) return;
                    this.pushHistory();
                    const size = Math.round(Math.min(this.template.trim_width_px, this.template.trim_height_px) * 0.42);
                    const id = this.nextId('photo');
                    this.template.layers.push({
                        id,
                        name: 'Employee Photo (Circle)',
                        type: 'photo',
                        shape: 'circle',
                        x: Math.round((this.template.trim_width_px - size) / 2),
                        y: Math.round(this.template.trim_height_px * 0.16),
                        width: size,
                        height: size,
                        rotation: 0,
                        opacity: 1,
                        visible: true,
                        locked: false,
                        borderColor: '#ffffff',
                        borderWidth: 10,
                        placeholderBg: '#e2e8f0',
                        placeholderTextColor: '#64748b',
                        shadow: true,
                    });
                    this.selectLayer(id);
                    this.requestRender();
                },

                addQrLayer() {
                    if (!this.isVariableAllowed('qr_code')) return;
                    this.pushHistory();
                    const size = Math.round(Math.min(this.template.trim_width_px, this.template.trim_height_px) * 0.26);
                    const id = this.nextId('qr');
                    this.template.layers.push({
                        id,
                        name: 'Security QR Code',
                        type: 'qr_code',
                        x: Math.round(this.template.trim_width_px - size - 36),
                        y: Math.round(this.template.trim_height_px - size - 36),
                        width: size,
                        height: size,
                        rotation: 0,
                        opacity: 1,
                        visible: true,
                        locked: false,
                        darkColor: '#0f172a',
                        lightColor: '#ffffff',
                        transparentBg: false,
                        margin: 1,
                        errorCorrection: 'M',
                        borderRadius: 10,
                    });
                    this.selectLayer(id);
                    this.requestRender();
                },

                addTextLayer() {
                    this.pushHistory();
                    const w = Math.round(this.template.trim_width_px * 0.78);
                    const h = Math.round(this.template.trim_height_px * 0.22);
                    const id = this.nextId('txt');
                    this.template.layers.push({
                        id,
                        name: 'Text Block',
                        type: 'text',
                        text: 'This card is the property of\nWaldo Dynasty.',
                        richTokens: null,
                        x: Math.round((this.template.trim_width_px - w) / 2),
                        y: Math.round(this.template.trim_height_px * 0.14),
                        width: w,
                        height: h,
                        rotation: 0,
                        opacity: 1,
                        visible: true,
                        locked: false,
                        fontFamily: 'Plus Jakarta Sans',
                        fontSize: Math.max(18, Math.round(Math.min(this.template.trim_width_px, this.template.trim_height_px) * 0.044)),
                        fontWeight: '600',
                        fontStyle: 'normal',
                        underline: false,
                        strike: false,
                        color: '#0f172a',
                        align: 'center',
                        verticalAlign: 'top',
                        textTransform: 'none',
                        letterSpacing: 0,
                        lineHeight: 1.35,
                        wrapText: true,
                        maxLines: 0,
                        autoShrink: true,
                        shadow: false,
                        boxBgColor: null,
                        boxBgPadding: 10,
                        boxBgRadius: 12,
                    });
                    this.selectLayer(id);
                    this.requestRender();
                },

                addVariableLayer(def) {
                    this.pushHistory();
                    const w = Math.round(this.template.trim_width_px * 0.78);
                    const h = Math.round(Math.min(this.template.trim_width_px, this.template.trim_height_px) * 0.085);
                    const id = this.nextId('var');
                    this.template.layers.push({
                        id,
                        name: def.label,
                        type: 'variable',
                        variableKey: def.key,
                        prefix: '',
                        suffix: '',
                        fallbackText: def.sample || def.label,
                        x: Math.round((this.template.trim_width_px - w) / 2),
                        y: Math.round(this.template.trim_height_px * 0.55),
                        width: w,
                        height: h,
                        rotation: 0,
                        opacity: 1,
                        visible: true,
                        locked: false,
                        fontFamily: 'Plus Jakarta Sans',
                        fontSize: Math.max(16, Math.round(h * 0.55)),
                        fontWeight: '700',
                        fontStyle: 'normal',
                        color: '#0f172a',
                        align: 'center',
                        verticalAlign: 'middle',
                        textTransform: 'none',
                        letterSpacing: 0,
                        lineHeight: 1.2,
                        maxLines: def.key === 'name' ? 2 : 1,
                        autoShrink: true,
                    });
                    this.selectLayer(id);
                    this.requestRender();
                },

                addShapeLayer(shapeType) {
                    this.pushHistory();
                    const u = Math.min(this.template.trim_width_px, this.template.trim_height_px);
                    const w = shapeType === 'circle' ? Math.round(u * 0.32) : Math.round(this.template.trim_width_px * 0.6);
                    const h = shapeType === 'line' ? 6 : (shapeType === 'circle' ? Math.round(u * 0.32) : Math.round(u * 0.22));
                    const id = this.nextId('shape');
                    this.template.layers.push({
                        id,
                        name: shapeType === 'rounded_rect' ? 'Rounded Box' : (shapeType.charAt(0).toUpperCase() + shapeType.slice(1)),
                        type: 'shape',
                        shapeType,
                        x: Math.round((this.template.trim_width_px - w) / 2),
                        y: Math.round((this.template.trim_height_px - h) / 2),
                        width: w,
                        height: h,
                        rotation: 0,
                        opacity: 1,
                        visible: true,
                        locked: false,
                        fillType: 'solid',
                        fillColor: shapeType === 'line' ? '#ea580c' : '#0f172a',
                        gradient: {
                            type: 'linear',
                            angle: 135,
                            stops: [
                                { offset: 0, color: '#0f172a' },
                                { offset: 1, color: '#ea580c' },
                            ],
                        },
                        strokeColor: '#0f172a',
                        strokeWidth: shapeType === 'line' ? 6 : 0,
                        borderRadius: shapeType === 'rounded_rect' ? 24 : 0,
                    });
                    this.selectLayer(id);
                    this.requestRender();
                },

                onVariableChanged(layer) {
                    const def = this.allowedVariables.find((v) => v.key === layer.variableKey);
                    if (def) {
                        layer.name = def.label;
                        layer.fallbackText = def.sample;
                    }
                },

                ensureLayerGradient(layer) {
                    if (!layer.gradient || !Array.isArray(layer.gradient.stops)) {
                        layer.gradient = {
                            type: 'linear',
                            angle: 135,
                            stops: [
                                { offset: 0, color: layer.fillColor || '#0f172a' },
                                { offset: 1, color: '#ea580c' },
                            ],
                        };
                    }
                },

                addStop(gradientObj) {
                    this.pushHistory();
                    gradientObj.stops.push({ offset: 0.5, color: '#f97316' });
                    this.requestRender();
                },

                removeStop(gradientObj, idx) {
                    if (gradientObj.stops.length <= 2) return;
                    this.pushHistory();
                    gradientObj.stops.splice(idx, 1);
                    this.requestRender();
                },

                moveLayer(id, delta) {
                    const idx = this.template.layers.findIndex((l) => l.id === id);
                    if (idx < 0) return;
                    const targetIdx = idx + delta;
                    if (targetIdx < 0 || targetIdx >= this.template.layers.length) return;
                    this.pushHistory();
                    const [item] = this.template.layers.splice(idx, 1);
                    this.template.layers.splice(targetIdx, 0, item);
                    this.requestRender();
                },

                toggleLayerVisible(id) {
                    const layer = this.template.layers.find((l) => l.id === id);
                    if (!layer) return;
                    this.pushHistory();
                    layer.visible = layer.visible === false;
                    this.requestRender();
                },

                toggleLayerLocked(id) {
                    const layer = this.template.layers.find((l) => l.id === id);
                    if (!layer) return;
                    this.pushHistory();
                    layer.locked = !layer.locked;
                },

                onLayerDragStart(e, id) {
                    this.draggedLayerId = id;
                    if (e.dataTransfer) {
                        e.dataTransfer.effectAllowed = 'move';
                        e.dataTransfer.setData('text/plain', String(id));
                    }
                },

                onLayerDragOver(e, targetId) {
                    if (!this.draggedLayerId || this.draggedLayerId === targetId) {
                        this.dragOverLayerId = null;
                        return;
                    }
                    const rect = e.currentTarget.getBoundingClientRect();
                    const midpoint = rect.top + rect.height / 2;
                    this.dragOverLayerId = targetId;
                    this.dragOverPosition = e.clientY < midpoint ? 'before' : 'after';
                },

                onLayerDrop(e, targetId) {
                    const sourceId = this.draggedLayerId || (e.dataTransfer ? e.dataTransfer.getData('text/plain') : null);
                    const dropPos = this.dragOverPosition || 'before';
                    this.onLayerDragEnd();

                    if (!sourceId || sourceId === targetId) return;

                    const visualOrder = [...this.template.layers].reverse();
                    const fromIdx = visualOrder.findIndex((l) => l.id === sourceId);
                    if (fromIdx < 0) return;

                    this.pushHistory();
                    const [moved] = visualOrder.splice(fromIdx, 1);
                    const toIdx = visualOrder.findIndex((l) => l.id === targetId);
                    if (toIdx < 0) return;

                    const insertAt = dropPos === 'after' ? toIdx + 1 : toIdx;
                    visualOrder.splice(insertAt, 0, moved);
                    this.template.layers = visualOrder.reverse();
                    this.selectLayer(sourceId);
                    this.requestRender();
                },

                onLayerDragEnd() {
                    this.draggedLayerId = null;
                    this.dragOverLayerId = null;
                },

                duplicateLayer(id) {
                    const layer = this.template.layers.find((l) => l.id === id);
                    if (!layer) return;
                    this.pushHistory();
                    const copy = JSON.parse(JSON.stringify(layer));
                    copy.id = this.nextId(copy.type);
                    copy.name = `${copy.name || copy.type} Copy`;
                    copy.x = Number(copy.x || 0) + 20;
                    copy.y = Number(copy.y || 0) + 20;
                    this.template.layers.push(copy);
                    this.selectLayer(copy.id);
                    this.requestRender();
                },

                deleteLayer(id) {
                    const idx = this.template.layers.findIndex((l) => l.id === id);
                    if (idx < 0) return;
                    this.pushHistory();
                    this.template.layers.splice(idx, 1);
                    if (this.selectedLayerId === id) {
                        this.selectLayer(null);
                    }
                    this.requestRender();
                },

                syncSquareAspect(changedProp) {
                    const layer = this.selectedLayer();
                    if (!layer) return;
                    if (layer.type === 'photo' || layer.type === 'qr_code') {
                        const val = changedProp === 'width' ? layer.width : layer.height;
                        layer.width = val;
                        layer.height = val;
                    }
                },

                centerLayerX() {
                    const layer = this.selectedLayer();
                    if (!layer) return;
                    this.pushHistory();
                    layer.x = Math.round((this.template.trim_width_px - Number(layer.width || 0)) / 2);
                    this.requestRender();
                },

                centerLayerY() {
                    const layer = this.selectedLayer();
                    if (!layer) return;
                    this.pushHistory();
                    layer.y = Math.round((this.template.trim_height_px - Number(layer.height || 0)) / 2);
                    this.requestRender();
                },

                layerSummary(layer) {
                    if (layer.type === 'photo') return 'Circle Photo • Mandatory 1:1';
                    if (layer.type === 'qr_code') return 'Employee Verification QR';
                    if (layer.type === 'variable') return `{${layer.variableKey}}`;
                    if (layer.type === 'text') return layer.text || 'Static text';
                    if (layer.type === 'shape') return `Shape • ${layer.shapeType || 'rect'}`;
                    if (layer.type === 'image') return 'Image / Logo overlay';
                    return layer.type;
                },

                selectionBoxStyle(layer) {
                    const left = Math.round(Number(layer.x || 0) * this.zoomScale);
                    const top = Math.round(Number(layer.y || 0) * this.zoomScale);
                    const width = Math.max(8, Math.round(Number(layer.width || 20) * this.zoomScale));
                    const height = Math.max(6, Math.round(Number(layer.height || 20) * this.zoomScale));
                    return `left: ${left}px; top: ${top}px; width: ${width}px; height: ${height}px;`;
                },

                handleArtboardPointerDown(e) {
                    const rect = e.currentTarget.getBoundingClientRect();
                    const clickX = (e.clientX - rect.left) / this.zoomScale;
                    const clickY = (e.clientY - rect.top) / this.zoomScale;

                    // Hit-test topmost visible layer first
                    for (let i = this.template.layers.length - 1; i >= 0; i--) {
                        const l = this.template.layers[i];
                        if (!l || l.visible === false) continue;
                        const lx = Number(l.x || 0);
                        const ly = Number(l.y || 0);
                        const lw = Number(l.width || 0);
                        const lh = Number(l.height || 0);
                        const pad = l.shapeType === 'line' ? 10 : 0;
                        if (clickX >= lx - pad && clickX <= lx + lw + pad && clickY >= ly - pad && clickY <= ly + lh + pad) {
                            this.selectLayer(l.id);
                            if (!l.locked) {
                                this.startDrag(e);
                            }
                            return;
                        }
                    }

                    this.selectLayer(null);
                },

                startDrag(e) {
                    const layer = this.selectedLayer();
                    if (!layer || layer.locked) return;
                    this.pushHistory();

                    const startMouseX = e.clientX;
                    const startMouseY = e.clientY;
                    const origX = Number(layer.x || 0);
                    const origY = Number(layer.y || 0);
                    const trimW = this.template.trim_width_px;
                    const trimH = this.template.trim_height_px;
                    const layerW = Number(layer.width || 0);
                    const layerH = Number(layer.height || 0);

                    const onMove = (ev) => {
                        const dx = (ev.clientX - startMouseX) / this.zoomScale;
                        const dy = (ev.clientY - startMouseY) / this.zoomScale;
                        let newX = Math.round(origX + dx);
                        let newY = Math.round(origY + dy);

                        // Magnetic center snap within 8 canvas px
                        const centerSnapX = Math.round((trimW - layerW) / 2);
                        const centerSnapY = Math.round((trimH - layerH) / 2);
                        if (Math.abs(newX - centerSnapX) <= 8) {
                            newX = centerSnapX;
                            this.snapXActive = true;
                        } else {
                            this.snapXActive = false;
                        }

                        if (Math.abs(newY - centerSnapY) <= 8) {
                            newY = centerSnapY;
                            this.snapYActive = true;
                        } else {
                            this.snapYActive = false;
                        }

                        layer.x = newX;
                        layer.y = newY;
                        this.requestRender();
                    };

                    const onUp = () => {
                        this.snapXActive = false;
                        this.snapYActive = false;
                        window.removeEventListener('pointermove', onMove);
                        window.removeEventListener('pointerup', onUp);
                    };

                    window.addEventListener('pointermove', onMove);
                    window.addEventListener('pointerup', onUp);
                },

                startResize(e, handle) {
                    const layer = this.selectedLayer();
                    if (!layer || layer.locked) return;
                    this.pushHistory();

                    const startMouseX = e.clientX;
                    const startMouseY = e.clientY;
                    const origX = Number(layer.x || 0);
                    const origY = Number(layer.y || 0);
                    const origW = Number(layer.width || 20);
                    const origH = Number(layer.height || 20);
                    const keepSquare = layer.type === 'photo' || layer.type === 'qr_code';

                    const onMove = (ev) => {
                        const dx = (ev.clientX - startMouseX) / this.zoomScale;
                        const dy = (ev.clientY - startMouseY) / this.zoomScale;

                        let nextX = origX;
                        let nextY = origY;
                        let nextW = origW;
                        let nextH = origH;

                        if (handle.includes('e')) {
                            nextW = Math.max(12, Math.round(origW + dx));
                        }
                        if (handle.includes('s')) {
                            nextH = Math.max(4, Math.round(origH + dy));
                        }
                        if (handle.includes('w')) {
                            const delta = Math.min(dx, origW - 12);
                            nextX = Math.round(origX + delta);
                            nextW = Math.max(12, Math.round(origW - delta));
                        }
                        if (handle.includes('n')) {
                            const delta = Math.min(dy, origH - 4);
                            nextY = Math.round(origY + delta);
                            nextH = Math.max(4, Math.round(origH - delta));
                        }

                        if (keepSquare) {
                            const sq = Math.max(20, Math.round(Math.max(nextW, nextH)));
                            if (handle.includes('w')) {
                                nextX = origX + (origW - sq);
                            }
                            if (handle.includes('n')) {
                                nextY = origY + (origH - sq);
                            }
                            nextW = sq;
                            nextH = sq;
                        }

                        layer.x = nextX;
                        layer.y = nextY;
                        layer.width = nextW;
                        layer.height = nextH;
                        this.requestRender();
                    };

                    const onUp = () => {
                        window.removeEventListener('pointermove', onMove);
                        window.removeEventListener('pointerup', onUp);
                    };

                    window.addEventListener('pointermove', onMove);
                    window.addEventListener('pointerup', onUp);
                },

                handleKeydown(e) {
                    const tag = (document.activeElement?.tagName || '').toLowerCase();
                    const inInput = tag === 'input' || tag === 'textarea' || tag === 'select' || Boolean(document.activeElement?.isContentEditable);

                    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !e.shiftKey) {
                        if (!inInput) {
                            e.preventDefault();
                            this.undo();
                        }
                        return;
                    }
                    if ((e.ctrlKey || e.metaKey) && (e.key.toLowerCase() === 'y' || (e.shiftKey && e.key.toLowerCase() === 'z'))) {
                        if (!inInput) {
                            e.preventDefault();
                            this.redo();
                        }
                        return;
                    }

                    if (inInput) return;

                    const layer = this.selectedLayer();
                    if (!layer || layer.locked) return;

                    const step = e.shiftKey ? 15 : 2;
                    if (e.key === 'ArrowLeft') { e.preventDefault(); layer.x -= step; this.requestRender(); }
                    else if (e.key === 'ArrowRight') { e.preventDefault(); layer.x += step; this.requestRender(); }
                    else if (e.key === 'ArrowUp') { e.preventDefault(); layer.y -= step; this.requestRender(); }
                    else if (e.key === 'ArrowDown') { e.preventDefault(); layer.y += step; this.requestRender(); }
                    else if (e.key === 'Delete' || e.key === 'Backspace') {
                        e.preventDefault();
                        this.deleteLayer(layer.id);
                    }
                },

                pushHistory() {
                    const snap = JSON.stringify({
                        template: this.template,
                        selectedLayerId: this.selectedLayerId,
                    });
                    if (this.history[this.historyIndex] === snap) {
                        return;
                    }
                    this.history = this.history.slice(0, this.historyIndex + 1);
                    this.history.push(snap);
                    if (this.history.length > 40) {
                        this.history.shift();
                    }
                    this.historyIndex = this.history.length - 1;
                },

                undo() {
                    if (this.historyIndex <= 0) return;
                    this.historyIndex -= 1;
                    const parsed = JSON.parse(this.history[this.historyIndex]);
                    this.template = parsed.template;
                    this.selectLayer(parsed.selectedLayerId || null);
                    this.requestRender();
                },

                redo() {
                    if (this.historyIndex >= this.history.length - 1) return;
                    this.historyIndex += 1;
                    const parsed = JSON.parse(this.history[this.historyIndex]);
                    this.template = parsed.template;
                    this.selectLayer(parsed.selectedLayerId || null);
                    this.requestRender();
                },

                triggerBackgroundUpload() {
                    const el = document.getElementById('id-card-bg-upload-input');
                    if (el) {
                        el.value = '';
                        el.click();
                    }
                },

                triggerOverlayUpload() {
                    const el = document.getElementById('id-card-overlay-upload-input');
                    if (el) {
                        el.value = '';
                        el.click();
                    }
                },

                clearBackgroundImage() {
                    this.pushHistory();
                    this.template.background_image_path = null;
                    this.template.background_image_url = null;
                    this.template.background_type = 'gradient';
                    this.requestRender();
                },

                async searchEmployees() {
                    const query = (this.employeeSearch || '').trim();
                    const res = await this.$wire.searchEmployeesForPreview(query);
                    if (!Array.isArray(res)) {
                        return;
                    }

                    let list = res;
                    const activeCode = String(this.samplePayload?.employee_code || '').toUpperCase();

                    if (query === '' && activeCode && !list.some((e) => e.employee_code.toUpperCase() === activeCode)) {
                        list = [
                            {
                                employee_code: activeCode,
                                name: this.samplePayload.employee_name || activeCode,
                                department: this.samplePayload.variables?.department || 'Employee',
                                has_photo: Boolean(this.samplePayload.has_photo),
                            },
                            ...list,
                        ];
                    }

                    this.sampleEmployees = list;

                    if (list.length === 0) {
                        this.selectedEmployeeCode = '';
                        this.$nextTick(() => {
                            if (this.$refs.sampleSelect) this.$refs.sampleSelect.value = '';
                        });
                        return;
                    }

                    const exact = query !== ''
                        ? list.find((e) => String(e.employee_code).toUpperCase() === query.toUpperCase())
                        : null;
                    const autoTarget = exact || (query !== '' && list.length === 1 ? list[0] : null);

                    if (autoTarget) {
                        this.selectedEmployeeCode = autoTarget.employee_code;
                        this.$nextTick(() => {
                            if (this.$refs.sampleSelect) this.$refs.sampleSelect.value = autoTarget.employee_code;
                        });
                        await this.changeSampleEmployee(autoTarget.employee_code);
                        return;
                    }

                    const stillPresent = list.some((e) => e.employee_code === this.selectedEmployeeCode);
                    const nextVal = stillPresent ? this.selectedEmployeeCode : '';
                    this.selectedEmployeeCode = nextVal;
                    this.$nextTick(() => {
                        if (this.$refs.sampleSelect) this.$refs.sampleSelect.value = nextVal;
                    });
                },

                async changeSampleEmployee(code) {
                    if (!code) return;
                    this.loadingSample = true;
                    try {
                        const payload = await this.$wire.fetchSamplePayload(code, this.sampleIssuedDate, this.sampleExpiryDate);
                        if (payload) {
                            this.samplePayload = payload;
                            this.selectedEmployeeCode = payload.employee_code || code;
                            this.$nextTick(() => {
                                if (this.$refs.sampleSelect) this.$refs.sampleSelect.value = this.selectedEmployeeCode;
                            });
                            this.requestRender();
                        }
                    } finally {
                        this.loadingSample = false;
                    }
                },

                computeExpiryYmd(issuedYmd, tenureKey) {
                    const months = Number(this.tenureMonthsMap?.[tenureKey] || 0);
                    if (!issuedYmd || !months) return issuedYmd;
                    const m = String(issuedYmd).trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
                    if (!m) return issuedYmd;
                    const y = Number(m[1]), mo = Number(m[2]) - 1, d = Number(m[3]);
                    const totalMonths = y * 12 + mo + months;
                    const targetYear = Math.floor(totalMonths / 12);
                    const targetMonth = totalMonths % 12;
                    const daysInTargetMonth = new Date(targetYear, targetMonth + 1, 0).getDate();
                    const clampedDay = Math.min(d, daysInTargetMonth);
                    const dt = new Date(targetYear, targetMonth, clampedDay - 1);
                    return `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`;
                },

                formatSampleExpiryPreview(ymd) {
                    const m = String(ymd || '').trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
                    if (!m) return '—';
                    const monthsShort = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                    const monthIdx = Number(m[2]) - 1;
                    if (monthIdx < 0 || monthIdx > 11) return '—';
                    return `${m[3]} ${monthsShort[monthIdx]} ${m[1]}`;
                },

                async onSampleIssuedDateChanged() {
                    if (this.sampleTenure !== 'custom' && this.tenureMonthsMap?.[this.sampleTenure]) {
                        this.sampleExpiryDate = this.computeExpiryYmd(this.sampleIssuedDate, this.sampleTenure);
                    }
                    await this.refreshSampleDates();
                },

                async onSampleTenureChanged() {
                    if (this.sampleTenure !== 'custom' && this.tenureMonthsMap?.[this.sampleTenure]) {
                        this.sampleExpiryDate = this.computeExpiryYmd(this.sampleIssuedDate, this.sampleTenure);
                        await this.refreshSampleDates();
                    }
                },

                async refreshSampleDates() {
                    const targetCode = this.selectedEmployeeCode || this.samplePayload?.employee_code;
                    if (!targetCode) return;
                    await this.changeSampleEmployee(targetCode);
                },

                requestRender() {
                    if (this.renderQueued) return;
                    this.renderQueued = true;
                    requestAnimationFrame(async () => {
                        this.renderQueued = false;
                        const canvas = this.$refs.artboardCanvas;
                        if (!canvas || !window.WaldoIdCardEngine) return;
                        await window.WaldoIdCardEngine.renderCardToCanvas(canvas, this.template, this.samplePayload, {
                            showGuides: this.showGuides,
                            showCornerMask: this.showCornerMask,
                            availableFonts: this.availableFonts,
                        });
                    });
                },

                async downloadSampleJpg() {
                    if (!window.WaldoIdCardEngine) return;
                    this.exportingSample = true;
                    try {
                        const blob = await window.WaldoIdCardEngine.exportCardJpgBlob(this.template, this.samplePayload, {
                            availableFonts: this.availableFonts,
                            jpgQuality: this.template.jpg_quality || 96,
                        });
                        const code = (this.samplePayload.employee_code || 'CWD001').toUpperCase();
                        const name = this.samplePayload.employee_name || 'Sample';
                        window.WaldoIdCardEngine.triggerBlobDownload(blob, `${code} - ${name}.jpg`);
                    } finally {
                        this.exportingSample = false;
                    }
                },

                async save(redirectToList = false) {
                    this.saving = true;
                    try {
                        await this.$wire.saveTemplate(JSON.stringify(this.template), redirectToList);
                    } finally {
                        this.saving = false;
                    }
                },
            };
        }
    </script>
</x-filament-panels::page>
