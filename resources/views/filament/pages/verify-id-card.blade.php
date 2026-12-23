<x-filament-panels::page>
    @vite(['resources/js/id-card-engine.js'])

    @php
        $canScan = $this->canShield('scan');
        $canViewLogs = $this->canShield('view_logs');
        $canRotate = $this->canShield('regenerate_token');
        $tz = config('app.timezone', 'Asia/Kathmandu');
    @endphp

    <style>
        #security-qr-reader {
            width: 100% !important;
            height: 100% !important;
            border: 0 !important;
            position: relative !important;
        }
        #security-qr-reader video {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            display: block !important;
            border-radius: 0.75rem;
        }
        #security-qr-reader > div:last-child,
        #security-qr-reader__dashboard_section,
        #security-qr-reader img[alt="Info icon"] {
            display: none !important;
        }
        #qr-shaded-region {
            border-color: rgba(2, 6, 23, 0.55) !important;
        }
    </style>

    <div class="space-y-4">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 items-start">
            {{-- SCANNER COLUMN (Moves below Verdict on mobile once a card is verified) --}}
            <div class="lg:col-span-5 space-y-4 {{ $lastVerdict !== null ? 'order-2 lg:order-1' : 'order-1' }}">
                <div
                    wire:ignore
                    x-data="securityQrScanner(@js(['canScan' => $canScan]))"
                    @start-id-card-camera.window="resumeCameraFromVerdict()"
                    class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-slate-900 space-y-3"
                >
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Camera QR Scanner</h3>
                            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                Aim at the employee QR badge. Camera auto-pauses cleanly on scan.
                            </p>
                        </div>
                        <span x-show="scanning" class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-bold text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300">
                            <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            Live
                        </span>
                    </div>

                    {{-- Bounded Full-Bleed Camera Viewport --}}
                    <div class="relative w-full h-[210px] sm:h-[250px] overflow-hidden rounded-xl border border-slate-200 bg-slate-950 dark:border-white/10">
                        <div id="security-qr-reader" class="w-full h-full"></div>

                        <div x-show="!scanning" class="absolute inset-0 flex flex-col items-center justify-center p-5 text-center bg-slate-950/90">
                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-800 text-orange-400 mb-2">
                                <x-heroicon-o-qr-code class="h-6 w-6" />
                            </div>
                            <div class="text-xs font-semibold text-slate-100">Camera Standby</div>
                            <div class="mt-0.5 text-[11px] text-slate-400 max-w-xs">
                                Tap "Start Camera" below to scan a printed ID card badge.
                            </div>
                        </div>
                    </div>

                    <div x-show="cameraError" x-cloak class="rounded-xl border border-rose-300 bg-rose-50 px-3 py-2 text-xs text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-200" x-text="cameraError"></div>

                    <div class="flex flex-wrap items-center gap-2">
                        <select x-model="selectedCameraId" x-show="cameras.length > 1" @change="restartIfScanning()"
                            class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-white/15 dark:bg-slate-800 dark:text-white">
                            <template x-for="cam in cameras" :key="cam.id">
                                <option :value="cam.id" x-text="cam.label || 'Camera'"></option>
                            </template>
                        </select>

                        <button type="button" x-show="!scanning" @click="startScanner()" :disabled="!canScan"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-xl bg-orange-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-orange-700 disabled:opacity-40 cursor-pointer">
                            <x-heroicon-m-camera class="h-4 w-4" />
                            <span>Start Camera</span>
                        </button>

                        <button type="button" x-show="scanning" @click="stopScanner()"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-800 px-4 py-2.5 text-xs font-bold text-white hover:bg-slate-700 cursor-pointer">
                            <x-heroicon-m-stop class="h-4 w-4" />
                            <span>Pause Camera</span>
                        </button>
                    </div>

                    <label class="inline-flex items-center gap-2 text-[11px] text-slate-600 dark:text-slate-400 cursor-pointer">
                        <input type="checkbox" x-model="autoPauseOnScan" class="rounded border-slate-300 text-orange-600">
                        <span>Auto-pause camera after each scan (keeps result unobstructed on mobile)</span>
                    </label>
                </div>

                {{-- Manual Code / USB Scanner Input --}}
                <form wire:submit="verifyManualSubmit"
                    class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-slate-900 space-y-2.5">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Manual Check or USB Scanner</h3>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                            Enter an Employee Code (e.g. CWD001) or paste a scanned QR URL / token.
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <input
                            type="text"
                            wire:model="manualInput"
                            placeholder="e.g. CWD001 or QR token..."
                            {{ $canScan ? '' : 'disabled' }}
                            class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-900 focus:border-orange-500 focus:outline-hidden dark:border-white/15 dark:bg-slate-800 dark:text-white"
                        >
                        <button type="submit" {{ $canScan ? '' : 'disabled' }}
                            class="shrink-0 rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800 disabled:opacity-40 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-100 cursor-pointer">
                            Verify
                        </button>
                    </div>
                </form>
            </div>

            {{-- VERDICT COLUMN (Highlighted First on Mobile After Any Scan) --}}
            <div id="verification-verdict-anchor" class="lg:col-span-7 {{ $lastVerdict !== null ? 'order-1 lg:order-2' : 'order-2' }}">
                @if ($lastVerdict === null)
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 sm:p-10 text-center dark:border-white/15 dark:bg-slate-900">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                            <x-heroicon-o-shield-check class="h-7 w-7" />
                        </div>
                        <h3 class="mt-3 text-base font-bold text-slate-900 dark:text-white">Ready to Verify Employee ID Card</h3>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                            Tap "Start Camera" to scan a badge QR code, or type an employee code in Manual Check. Every verification check is automatically logged below.
                        </p>
                    </div>
                @else
                    @php
                        $res = $lastVerdict['result'];
                        $styles = match ($res) {
                            'verified' => [
                                'header' => 'bg-emerald-600 text-white',
                                'ring' => 'border-emerald-500 ring-emerald-500/20',
                                'pill' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300',
                            ],
                            'caution' => [
                                'header' => 'bg-amber-500 text-slate-950',
                                'ring' => 'border-amber-400 ring-amber-400/25',
                                'pill' => 'bg-amber-100 text-amber-900 dark:bg-amber-500/20 dark:text-amber-300',
                            ],
                            default => [
                                'header' => 'bg-rose-600 text-white',
                                'ring' => 'border-rose-500 ring-rose-500/25',
                                'pill' => 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300',
                            ],
                        };
                    @endphp

                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-slate-900">
                        <div class="px-5 py-4 {{ $styles['header'] }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-[11px] font-bold uppercase tracking-wider opacity-90">Verification Verdict</div>
                                    <div class="text-base sm:text-lg font-extrabold leading-tight">{{ $lastVerdict['headline'] }}</div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded-full bg-black/20 px-2.5 py-1 text-[11px] font-bold">
                                        Log #{{ $lastVerdict['log_id'] }}
                                    </span>
                                    @if ($canScan)
                                        <button type="button"
                                            x-data
                                            @click="window.dispatchEvent(new CustomEvent('start-id-card-camera'))"
                                            class="inline-flex items-center gap-1 rounded-xl bg-white/95 px-3 py-1.5 text-xs font-bold text-slate-900 shadow-xs hover:bg-white cursor-pointer">
                                            <x-heroicon-m-camera class="h-3.5 w-3.5" />
                                            <span>Scan Next</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                            <p class="mt-1 text-xs opacity-95">{{ $lastVerdict['message'] }}</p>
                        </div>

                        <div class="p-5 sm:p-6">
                            <div class="flex flex-col sm:flex-row items-center gap-5">
                                @if (! empty($lastVerdict['photo_url']))
                                    <img
                                        src="{{ $lastVerdict['photo_url'] }}"
                                        alt="{{ $lastVerdict['employee_name'] }}"
                                        class="h-32 w-32 sm:h-36 sm:w-36 shrink-0 rounded-full object-cover border-4 ring-4 shadow-md {{ $styles['ring'] }}"
                                    >
                                @else
                                    <div class="flex h-28 w-28 sm:h-32 sm:w-32 shrink-0 items-center justify-center rounded-full border-4 bg-slate-100 text-lg font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-300 {{ $styles['ring'] }}">
                                        {{ $lastVerdict['employee_code'] ?: 'N/A' }}
                                    </div>
                                @endif

                                <div class="flex-1 text-center sm:text-left space-y-2 min-w-0">
                                    <div class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white truncate">
                                        {{ $lastVerdict['employee_name'] ?? 'Unknown Employee' }}
                                    </div>
                                    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                                        @if (! empty($lastVerdict['employee_code']))
                                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-slate-800 dark:bg-slate-800 dark:text-sky-300">
                                                {{ $lastVerdict['employee_code'] }}
                                            </span>
                                        @endif
                                        <span class="rounded-full px-3 py-0.5 text-xs font-bold {{ $styles['pill'] }}">
                                            {{ $lastVerdict['status_label'] }}
                                        </span>
                                        @if (! empty($lastVerdict['token_version']))
                                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                                Token v{{ $lastVerdict['token_version'] }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">
                                        Verified by <strong>{{ $lastVerdict['scanner_name'] }}</strong> at <strong>{{ $lastVerdict['scanned_at'] }}</strong>
                                    </div>
                                </div>
                            </div>

                            @if (! empty($lastVerdict['employee_code']))
                                <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-white/10 dark:bg-slate-800/60">
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Department</div>
                                        <div class="mt-0.5 font-bold text-slate-900 dark:text-white">{{ $lastVerdict['department'] ?: '—' }}</div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-white/10 dark:bg-slate-800/60">
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Designation</div>
                                        <div class="mt-0.5 font-bold text-slate-900 dark:text-white">{{ $lastVerdict['designation'] ?: '—' }}</div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-white/10 dark:bg-slate-800/60">
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Card Issued</div>
                                        <div class="mt-0.5 font-bold text-slate-900 dark:text-white">{{ $lastVerdict['issued_date'] ?: 'No Batch' }}</div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-white/10 dark:bg-slate-800/60">
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Card Expiry</div>
                                        <div class="mt-0.5 font-bold text-slate-900 dark:text-white">{{ $lastVerdict['expiry_date'] ?: 'No Batch' }}</div>
                                    </div>
                                </div>

                                @if ($canRotate)
                                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4 dark:border-white/10">
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                            Lost or stolen card? Regenerate the employee's QR token to immediately invalidate older printed cards.
                                        </span>
                                        <button type="button"
                                            wire:click="regenerateCurrentEmployeeToken"
                                            wire:confirm="Regenerate QR verification token for {{ $lastVerdict['employee_code'] }}? Any previously printed ID card QR for this employee will stop working."
                                            class="rounded-xl border border-rose-300 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300 cursor-pointer">
                                            Revoke & Regenerate QR Token
                                        </button>
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Recent Scan History --}}
        @if ($canViewLogs)
            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 shadow-xs dark:border-white/10 dark:bg-slate-900 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Recent Security Scan History</h3>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Last 15 ID card verification checks across camera, mobile QR links, and manual lookups.</p>
                    </div>
                    @if ($this->allLogsUrl)
                        <a href="{{ $this->allLogsUrl }}"
                            class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-slate-800 dark:text-slate-200">
                            View Full Audit Log
                        </a>
                    @endif
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-white/10">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[11px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            <tr>
                                <th class="px-3 py-2.5">Scanned At</th>
                                <th class="px-3 py-2.5">Employee</th>
                                <th class="px-3 py-2.5">Department / Role</th>
                                <th class="px-3 py-2.5">Verdict</th>
                                <th class="px-3 py-2.5">Method</th>
                                <th class="px-3 py-2.5">Scanned By</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            @forelse ($this->recentLogs as $log)
                                @php
                                    $pillClass = match ($log->verification_result) {
                                        'verified' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300',
                                        'caution' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
                                        default => 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="px-3 py-2 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ $log->created_at?->timezone($tz)->format('d M Y, h:i:s A') }}
                                    </td>
                                    <td class="px-3 py-2 font-semibold text-slate-900 dark:text-white">
                                        {{ $log->employee_code ? "{$log->employee_code} — {$log->employee_name_snapshot}" : 'Unknown / Unmatched' }}
                                    </td>
                                    <td class="px-3 py-2 text-slate-600 dark:text-slate-300">
                                        {{ $log->department_snapshot ? "{$log->department_snapshot} • {$log->designation_snapshot}" : '—' }}
                                    </td>
                                    <td class="px-3 py-2">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $pillClass }}">
                                            {{ $log->status_label }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2 text-slate-500 dark:text-slate-400">
                                        {{ match ($log->scan_method) {
                                            'camera_scanner' => 'Camera QR',
                                            'manual_code' => 'Manual Lookup',
                                            default => 'QR Link',
                                        } }}
                                    </td>
                                    <td class="px-3 py-2 font-medium text-slate-700 dark:text-slate-200">
                                        {{ $log->scanner_name ?: '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-xs text-slate-500">
                                        No ID card scans logged yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <script>
        function securityQrScanner(config) {
            return {
                canScan: Boolean(config.canScan),
                cameras: [],
                selectedCameraId: '',
                scanning: false,
                autoPauseOnScan: true,
                scannerInstance: null,
                cameraError: '',
                lastScannedText: '',
                lastScannedAt: 0,
                _initialized: false,

                async init() {
                    if (this._initialized) return;
                    this._initialized = true;
                    if (!this.canScan) return;
                    try {
                        if (window.WaldoQrScanner) {
                            const cams = await window.WaldoQrScanner.getCameras();
                            this.cameras = cams || [];
                            const backCam = this.cameras.find((c) => /back|rear|environment/i.test(c.label || ''));
                            this.selectedCameraId = backCam ? backCam.id : (this.cameras[0]?.id || '');
                        }
                    } catch {
                        // Permission not granted yet; user clicks Start Camera
                    }
                },

                async startScanner() {
                    if (!this.canScan || !window.WaldoQrScanner) return;
                    this.cameraError = '';

                    try {
                        if (this.scannerInstance) {
                            await this.stopScanner();
                        }

                        const html5Qr = new window.WaldoQrScanner.Html5Qrcode('security-qr-reader');
                        this.scannerInstance = html5Qr;

                        const cameraTarget = this.selectedCameraId || { facingMode: 'environment' };
                        await html5Qr.start(
                            cameraTarget,
                            {
                                fps: 10,
                                qrbox: (viewfinderW, viewfinderH) => {
                                    const size = Math.max(130, Math.round(Math.min(viewfinderW, viewfinderH) * 0.68));
                                    return { width: size, height: size };
                                },
                            },
                            async (decodedText) => {
                                const now = Date.now();
                                if (decodedText === this.lastScannedText && (now - this.lastScannedAt) < 3500) {
                                    return;
                                }
                                this.lastScannedText = decodedText;
                                this.lastScannedAt = now;
                                this.playBeep();

                                if (this.autoPauseOnScan) {
                                    await this.stopScanner();
                                }

                                await this.$wire.verifyScannedValue(decodedText, 'camera_scanner');

                                const anchor = document.getElementById('verification-verdict-anchor');
                                if (anchor && window.innerWidth < 1024) {
                                    anchor.scrollIntoView({ behavior: 'smooth', block: 'start' });
                                }
                            },
                            () => {}
                        );
                        this.scanning = true;
                    } catch (err) {
                        this.cameraError = err?.message || 'Unable to access camera. Check HTTPS/camera permissions or use Manual Check below.';
                        this.scanning = false;
                    }
                },

                async stopScanner() {
                    if (this.scannerInstance) {
                        try {
                            await this.scannerInstance.stop();
                            await this.scannerInstance.clear();
                        } catch {}
                        this.scannerInstance = null;
                    }
                    this.scanning = false;
                },

                async restartIfScanning() {
                    if (this.scanning) {
                        await this.startScanner();
                    }
                },

                async resumeCameraFromVerdict() {
                    await this.startScanner();
                    const el = document.getElementById('security-qr-reader');
                    if (el && window.innerWidth < 1024) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                },

                playBeep() {
                    try {
                        const ctx = new (window.AudioContext || window.webkitAudioContext)();
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.type = 'sine';
                        osc.frequency.value = 880;
                        gain.gain.value = 0.08;
                        osc.start();
                        setTimeout(() => {
                            osc.stop();
                            ctx.close();
                        }, 110);
                    } catch {}
                },
            };
        }
    </script>
</x-filament-panels::page>
