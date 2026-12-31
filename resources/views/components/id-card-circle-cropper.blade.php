@props([
    'statePath',
    'basePhotoUrl' => null,
    'helperText' => 'Optional one-off photo override for this card only — leaves Employee ID Photos untouched.',
])

<div
    wire:ignore.self
    x-data="{
        value: $wire.$entangle(@js($statePath)),
        baseUrl: @js($basePhotoUrl),
        sourceImg: null,
        dragging: false,
        dragStartX: 0,
        dragStartY: 0,
        panX: 0,
        panY: 0,
        zoom: 1,
        statusMsg: '',
        async handleFileChange(event) {
            const file = event?.target?.files?.[0];
            if (!file || !window.WaldoIdCardEngine) {
                return;
            }
            try {
                const img = await window.WaldoIdCardEngine.readFileAsImage(file);
                this.sourceImg = img;
                this.zoom = 1;
                this.panX = 0;
                this.panY = 0;
                this.statusMsg = file.name;
                this.commitCrop();
            } catch (err) {
                alert(err?.message || 'Could not load image file.');
            }
        },
        startDrag(e) {
            if (!this.sourceImg) return;
            this.dragging = true;
            this.dragStartX = e.clientX - this.panX;
            this.dragStartY = e.clientY - this.panY;
            e.target?.setPointerCapture?.(e.pointerId);
        },
        onDrag(e) {
            if (!this.dragging || !this.sourceImg) return;
            this.panX = e.clientX - this.dragStartX;
            this.panY = e.clientY - this.dragStartY;
            this.commitCrop();
        },
        stopDrag(e) {
            if (!this.dragging) return;
            this.dragging = false;
            e.target?.releasePointerCapture?.(e.pointerId);
        },
        resetCropPosition() {
            this.zoom = 1;
            this.panX = 0;
            this.panY = 0;
            this.commitCrop();
        },
        commitCrop() {
            if (!this.sourceImg || !window.WaldoIdCardEngine) return;
            // Convert preview pixel pan offsets (136px stage) into 420px output canvas coordinates
            const scaleToOutput = 420 / 136;
            const dataUrl = window.WaldoIdCardEngine.renderCircularPortraitDataUrl(this.sourceImg, {
                outputSize: 420,
                zoom: this.zoom,
                offsetX: this.panX * scaleToOutput,
                offsetY: this.panY * scaleToOutput,
            });
            if (dataUrl) {
                this.value = dataUrl;
                this.$dispatch('id-card-temp-photo-updated', {
                    statePath: @js($statePath),
                    dataUrl: dataUrl,
                });
            }
        },
        clearTempPhoto() {
            this.value = '';
            this.sourceImg = null;
            this.zoom = 1;
            this.panX = 0;
            this.panY = 0;
            this.statusMsg = '';
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
            this.$dispatch('id-card-temp-photo-updated', {
                statePath: @js($statePath),
                dataUrl: '',
            });
        },
    }"
    class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-white/10 dark:bg-slate-800/40 space-y-3"
>
    <div class="flex flex-wrap items-center gap-4">
        <div
            @pointerdown="startDrag($event)"
            @pointermove="onDrag($event)"
            @pointerup="stopDrag($event)"
            @pointercancel="stopDrag($event)"
            :class="sourceImg ? 'cursor-grab active:cursor-grabbing ring-2 ring-orange-500/80' : 'ring-1 ring-slate-300 dark:ring-white/15'"
            class="relative h-[136px] w-[136px] shrink-0 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-900 select-none flex items-center justify-center touch-none"
        >
            <template x-if="value">
                <img :src="value" alt="Temporary Card Photo" class="h-full w-full object-cover pointer-events-none" />
            </template>
            <template x-if="!value && baseUrl">
                <img :src="baseUrl" alt="Directory Card Photo" class="h-full w-full object-cover pointer-events-none" />
            </template>
            <template x-if="!value && !baseUrl">
                <span class="px-3 text-center text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                    No Photo
                </span>
            </template>
        </div>

        <div class="min-w-0 flex-1 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <label class="inline-flex items-center gap-1.5 rounded-lg bg-orange-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-orange-700 cursor-pointer transition">
                    <x-heroicon-m-camera class="h-4 w-4" />
                    <span x-text="value ? 'Change Temp Photo' : 'Choose Temp Photo'"></span>
                    <input
                        x-ref="fileInput"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        @change="handleFileChange($event)"
                        class="hidden"
                    />
                </label>

                <button
                    type="button"
                    x-show="Boolean(value)"
                    @click="clearTempPhoto()"
                    class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-slate-800 dark:text-slate-200 cursor-pointer"
                >
                    <x-heroicon-m-arrow-uturn-left class="h-3.5 w-3.5" />
                    <span x-text="baseUrl ? 'Revert to Directory Photo' : 'Clear Photo'"></span>
                </button>
            </div>

            <div x-show="sourceImg" x-cloak class="space-y-1.5">
                <div class="flex items-center justify-between text-[11px] text-slate-600 dark:text-slate-300">
                    <span>Drag inside circle to reposition • Zoom: <strong x-text="`${Number(zoom).toFixed(2)}x`"></strong></span>
                    <button type="button" @click="resetCropPosition()" class="font-semibold text-sky-600 hover:underline cursor-pointer">
                        Center
                    </button>
                </div>
                <input
                    type="range"
                    min="1"
                    max="3"
                    step="0.05"
                    x-model.number="zoom"
                    @input="commitCrop()"
                    class="w-full accent-orange-500 cursor-pointer"
                />
            </div>

            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                <span x-show="Boolean(value)" class="font-semibold text-emerald-600 dark:text-emerald-400">Temporary circular PNG override active.</span>
                <span x-show="!value && baseUrl">Currently using Directory Photo.</span>
                {{ $helperText }}
            </p>
        </div>
    </div>
</div>
