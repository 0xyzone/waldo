@php
    use App\Models\EmployeeIdPhoto;
    use App\Models\IdCardPrintReport;
    use App\Models\IdCardPrintReportItem;
    use App\Models\IdCardReprintQueueItem;
    use Illuminate\Support\Facades\Storage;

    $normalizedStatus = IdCardPrintReportItem::normalizeStatus($record->status);
    $statusLabel = IdCardPrintReportItem::statusLabel($record->status);
    $statusColor = IdCardPrintReportItem::statusColor($record->status);

    $employee = $record->employee;
    $empStatus = $employee?->employee_status;
    $isVoid = $normalizedStatus === IdCardPrintReportItem::STATUS_VOID;

    $idPhoto = $employee?->idPhoto;
    $rawPhotoPath = is_string($idPhoto?->photo_path) ? ltrim(trim($idPhoto->photo_path), '/') : '';
    $hasPhoto = $rawPhotoPath !== '' && Storage::disk(EmployeeIdPhoto::PHOTO_DISK)->exists($rawPhotoPath);
    $photoUrl = $hasPhoto ? $idPhoto->photo_url : null;

    $nameParts = preg_split('/\s+/', trim((string) $record->employee_name)) ?: [];
    $initials = collect($nameParts)->filter()->take(2)->map(fn (string $p): string => strtoupper(mb_substr($p, 0, 1)))->implode('');
    $initials = $initials !== '' ? $initials : 'ID';

    $effectiveIssued = $record->getEffectiveIssuedDate($report);
    $effectiveExpiry = $record->getEffectiveExpiryDate($report);
    $inferredTenure = IdCardPrintReport::inferTenureFromDates($effectiveIssued?->toDateString(), $effectiveExpiry?->toDateString());
    $tenureLabels = [
        '1_month' => '1 Month',
        '2_months' => '2 Months',
        '3_months' => '3 Months',
        '6_months' => '6 Months',
        '1_year' => '1 Year',
        '2_years' => '2 Years',
        '3_years' => '3 Years',
        'custom' => 'Custom',
    ];
    $tenureDisplay = $tenureLabels[$inferredTenure] ?? 'Custom';

    $verification = $employee?->idVerification;
    $hasVerification = $verification !== null && filled($verification->verify_token);

    $statusBadgeClass = match ($statusColor) {
        'success' => 'bg-emerald-500/15 text-emerald-700 ring-1 ring-emerald-500/30 dark:text-emerald-300',
        'info' => 'bg-sky-500/15 text-sky-700 ring-1 ring-sky-500/30 dark:text-sky-300',
        'warning' => 'bg-amber-500/15 text-amber-800 ring-1 ring-amber-500/30 dark:text-amber-300',
        'danger' => 'bg-rose-500/15 text-rose-700 ring-1 ring-rose-500/30 dark:text-rose-300',
        'primary' => 'bg-indigo-500/15 text-indigo-700 ring-1 ring-indigo-500/30 dark:text-indigo-300',
        default => 'bg-slate-500/15 text-slate-700 ring-1 ring-slate-500/30 dark:text-slate-300',
    };

    $empStatusBadgeClass = match ($empStatus) {
        'Active' => 'bg-emerald-500/15 text-emerald-700 ring-1 ring-emerald-500/30 dark:text-emerald-300',
        'Resigning This Month', 'Resigning this month', 'Suspended' => 'bg-amber-500/15 text-amber-800 ring-1 ring-amber-500/30 dark:text-amber-300',
        'Resigned', 'Terminated', 'Inactive' => 'bg-rose-500/15 text-rose-700 ring-1 ring-rose-500/30 dark:text-rose-300',
        default => 'bg-slate-500/15 text-slate-600 ring-1 ring-slate-500/25 dark:text-slate-300',
    };

    $nextStep = collect(IdCardPrintReportItem::workflowSteps())
        ->first(fn (array $step): bool => $step['from'] === $normalizedStatus);

    $dirDept = $employee?->department?->name;
    $dirDesig = $employee?->designation?->name;
    $dirName = $employee?->name;

    $normStr = static fn (?string $val): string => strtolower(trim((string) ($val ?? '')));
    $nameDiff = $employee && filled($dirName) && $normStr($dirName) !== $normStr($record->employee_name);
    $deptDiff = $employee && filled($dirDept) && $normStr($dirDept) !== $normStr($record->department);
    $desigDiff = $employee && filled($dirDesig) && $normStr($dirDesig) !== $normStr($record->designation);
@endphp

<div class="space-y-4">
    {{-- Profile Summary Card --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-xl border border-gray-200 bg-gray-50/80 p-4 dark:border-white/10 dark:bg-white/[0.03]">
        <div class="flex items-center gap-4 min-w-0">
            @if ($photoUrl)
                <img src="{{ $photoUrl }}"
                     alt="{{ $record->employee_name }}"
                     class="h-20 w-20 shrink-0 rounded-full object-cover ring-2 ring-sky-500/40 bg-white dark:bg-gray-800 shadow-sm" />
            @else
                <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-slate-200 text-lg font-bold text-slate-700 ring-2 ring-slate-300 dark:bg-slate-800 dark:text-slate-200 dark:ring-white/15">
                    {{ $initials }}
                </div>
            @endif

            <div class="min-w-0 space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-md bg-gray-900 px-2 py-0.5 font-mono text-xs font-bold text-white dark:bg-white/15 dark:text-white">
                        {{ $record->employee_code }}
                    </span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusBadgeClass }}">
                        ID Card: {{ $statusLabel }}
                    </span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $empStatusBadgeClass }}">
                        Staff: {{ $empStatus ?: 'Not in Directory' }}
                    </span>
                </div>

                <h3 class="text-base sm:text-lg font-bold text-gray-950 dark:text-white break-words">
                    {{ $record->employee_name }}
                </h3>

                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-600 dark:text-gray-300">
                    <span>{{ $record->department ?: 'No Department' }} &bull; {{ $record->designation ?: 'No Designation' }}</span>
                    @if (! $hasPhoto)
                        <span class="inline-flex items-center gap-1 text-amber-700 dark:text-amber-300 font-medium">
                            <x-heroicon-m-photo class="h-3.5 w-3.5" />
                            <span>No ID Photo uploaded</span>
                        </span>
                    @endif
                </div>
            </div>
        </div>

        @if ($hasVerification)
            <div class="flex sm:flex-col items-start sm:items-end justify-between gap-1.5 shrink-0">
                <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $verification->is_revoked ? 'bg-rose-500/15 text-rose-700 dark:text-rose-300' : 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' }}">
                    <x-heroicon-m-qr-code class="h-3.5 w-3.5" />
                    <span>{{ $verification->is_revoked ? 'QR Revoked' : 'QR Active' }}</span>
                </span>
                <a href="{{ $verification->verificationUrl() }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center gap-1 text-xs font-semibold text-primary-600 hover:text-primary-500 dark:text-primary-400">
                    <span>Public QR Verify</span>
                    <x-heroicon-m-arrow-top-right-on-square class="h-3.5 w-3.5" />
                </a>
            </div>
        @endif
    </div>

    {{-- Alerts --}}
    @if ($directoryDiff && ! IdCardPrintReportItem::isExceptionStatus($record->status) && ! $isLeftOrTerminated)
        <div class="flex items-start gap-2.5 rounded-xl border border-amber-300 bg-amber-50/90 px-3.5 py-2.5 text-xs text-amber-950 dark:border-amber-500/35 dark:bg-amber-950/35 dark:text-amber-100">
            <x-heroicon-m-arrow-path-rounded-square class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-300" />
            <div>
                <span class="font-semibold">Employee Directory Diff Detected:</span>
                <span>{{ $directoryDiff }}</span>
            </div>
        </div>
    @endif

    @if ($isLeftOrTerminated && ! in_array($normalizedStatus, [IdCardPrintReportItem::STATUS_VOID, IdCardPrintReportItem::STATUS_DAMAGED, IdCardPrintReportItem::STATUS_RELEASED], true))
        <div class="flex items-start gap-2.5 rounded-xl border border-rose-300 bg-rose-50/90 px-3.5 py-2.5 text-xs text-rose-950 dark:border-rose-500/35 dark:bg-rose-950/35 dark:text-rose-100">
            <x-heroicon-m-no-symbol class="mt-0.5 h-4 w-4 shrink-0 text-rose-600 dark:text-rose-300" />
            <div>
                <span class="font-semibold">Staff Left / Terminated ({{ $empStatus }}):</span>
                <span>This card should typically be marked <strong>Void / Left Job (No Reprint)</strong> so it is discarded without reprinting.</span>
            </div>
        </div>
    @endif

    {{-- Quick Status & Exception Actions --}}
    <div class="flex flex-wrap items-center gap-2 rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 dark:border-white/10 dark:bg-gray-900/60">
        <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mr-1">Quick Actions:</span>

        @if ($nextStep)
            @if ($nextStep['action'] === 'markReleased' && $isLeftOrTerminated)
                <button type="button"
                        wire:click="openItemTableAction('markReleased', {{ $record->id }})"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 transition cursor-pointer">
                    <x-heroicon-m-check-circle class="h-3.5 w-3.5" />
                    <span>{{ $nextStep['label'] }}</span>
                </button>
            @else
                <button type="button"
                        wire:click="quickAdvanceItemStatus({{ $record->id }})"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 transition cursor-pointer">
                    <x-heroicon-m-check-circle class="h-3.5 w-3.5" />
                    <span>{{ $nextStep['label'] }}</span>
                </button>
            @endif
        @endif

        <button type="button"
                wire:click="openItemTableAction('updateStatus', {{ $record->id }})"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-800 hover:bg-gray-50 dark:border-white/15 dark:bg-white/5 dark:text-gray-100 dark:hover:bg-white/10 transition cursor-pointer">
            <x-heroicon-m-arrow-path class="h-3.5 w-3.5" />
            <span>Change Status</span>
        </button>

        <button type="button"
                wire:click="openItemTableAction('editItem', {{ $record->id }})"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-800 hover:bg-gray-50 dark:border-white/15 dark:bg-white/5 dark:text-gray-100 dark:hover:bg-white/10 transition cursor-pointer">
            <x-heroicon-m-pencil-square class="h-3.5 w-3.5" />
            <span>Edit</span>
        </button>

        @if (! $isVoid)
            <button type="button"
                    wire:click="openItemTableAction('markDamaged', {{ $record->id }})"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-rose-300 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-950/30 dark:text-rose-300 dark:hover:bg-rose-950/50 transition cursor-pointer">
                <x-heroicon-m-exclamation-triangle class="h-3.5 w-3.5" />
                <span>Damaged</span>
            </button>

            <button type="button"
                    wire:click="openItemTableAction('queueReprint', {{ $record->id }})"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-sky-300 bg-sky-50 px-2.5 py-1.5 text-xs font-semibold text-sky-700 hover:bg-sky-100 dark:border-sky-500/30 dark:bg-sky-950/30 dark:text-sky-300 dark:hover:bg-sky-950/50 transition cursor-pointer">
                <x-heroicon-m-arrow-path-rounded-square class="h-3.5 w-3.5" />
                <span>Reprint Queued</span>
            </button>

            <button type="button"
                    wire:click="openItemTableAction('markVoid', {{ $record->id }})"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-gray-100 px-2.5 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-200 dark:border-white/15 dark:bg-white/5 dark:text-gray-300 dark:hover:bg-white/10 transition cursor-pointer">
                <x-heroicon-m-no-symbol class="h-3.5 w-3.5" />
                <span>Void / Left Job</span>
            </button>
        @endif
    </div>

    {{-- Full Non-Truncated Details Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        {{-- Card / Batch Details --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900/70 space-y-3">
            <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                Printed ID Card Details
            </div>

            <dl class="space-y-2 text-xs">
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-gray-500 dark:text-gray-400 shrink-0">Name on Card</dt>
                    <dd class="font-semibold text-gray-900 dark:text-white text-right break-words">{{ $record->employee_name }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-gray-500 dark:text-gray-400 shrink-0">Department</dt>
                    <dd class="font-medium text-gray-900 dark:text-white text-right break-words">{{ $record->department ?: '-' }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-gray-500 dark:text-gray-400 shrink-0">Designation</dt>
                    <dd class="font-medium text-gray-900 dark:text-white text-right break-words">{{ $record->designation ?: '-' }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-gray-500 dark:text-gray-400 shrink-0">Issued Date</dt>
                    <dd class="font-medium text-gray-900 dark:text-white text-right">{{ $effectiveIssued?->format('d M, Y') ?? '-' }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-gray-500 dark:text-gray-400 shrink-0">Expiry Date</dt>
                    <dd class="font-medium text-gray-900 dark:text-white text-right">
                        {{ $effectiveExpiry?->format('d M, Y') ?? '-' }}
                        @if ($effectiveIssued && $effectiveExpiry)
                            <span class="text-[11px] text-gray-500 dark:text-gray-400">({{ $tenureDisplay }})</span>
                        @endif
                    </dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-gray-500 dark:text-gray-400 shrink-0">Last Status Change</dt>
                    <dd class="font-medium text-gray-900 dark:text-white text-right">{{ $record->status_updated_at?->format('d M, Y h:i A') ?? '-' }}</dd>
                </div>
                <div class="border-t border-gray-100 pt-2 dark:border-white/10">
                    <dt class="text-gray-500 dark:text-gray-400 mb-1">Notes / Receiver</dt>
                    <dd class="rounded-lg bg-gray-50 p-2.5 text-gray-800 dark:bg-white/[0.04] dark:text-gray-200 whitespace-pre-wrap break-words">
                        {{ filled($record->notes) ? $record->notes : 'No notes recorded.' }}
                    </dd>
                </div>
            </dl>
        </div>

        {{-- Live Employee Directory Details --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900/70 space-y-3">
            <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                Live Employee Directory
            </div>

            @if ($employee)
                <dl class="space-y-2 text-xs">
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400 shrink-0">Directory Name</dt>
                        <dd class="font-semibold text-right break-words {{ $nameDiff ? 'text-amber-600 dark:text-amber-300' : 'text-gray-900 dark:text-white' }}">
                            {{ $dirName ?: '-' }}
                            @if ($nameDiff)
                                <span class="block text-[10px] font-medium">Differs from card</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400 shrink-0">Directory Department</dt>
                        <dd class="font-medium text-right break-words {{ $deptDiff ? 'text-amber-600 dark:text-amber-300' : 'text-gray-900 dark:text-white' }}">
                            {{ $dirDept ?: '-' }}
                            @if ($deptDiff)
                                <span class="block text-[10px] font-medium">Differs from card</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400 shrink-0">Directory Designation</dt>
                        <dd class="font-medium text-right break-words {{ $desigDiff ? 'text-amber-600 dark:text-amber-300' : 'text-gray-900 dark:text-white' }}">
                            {{ $dirDesig ?: '-' }}
                            @if ($desigDiff)
                                <span class="block text-[10px] font-medium">Differs from card</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400 shrink-0">Employment Status</dt>
                        <dd class="font-semibold text-gray-900 dark:text-white text-right">{{ $empStatus ?: '-' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400 shrink-0">Batch</dt>
                        <dd class="font-medium text-gray-900 dark:text-white text-right break-words">{{ $report->title }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400 shrink-0">Batch Printed Date</dt>
                        <dd class="font-medium text-gray-900 dark:text-white text-right">{{ $report->batch_date?->format('d M, Y') ?? '-' }}</dd>
                    </div>
                </dl>
            @else
                <div class="rounded-lg border border-dashed border-gray-300 p-4 text-xs text-gray-500 dark:border-white/15 dark:text-gray-400">
                    Employee code <strong>{{ $record->employee_code }}</strong> was not found in the master Employee Directory.
                </div>
            @endif
        </div>
    </div>

    {{-- Recent Action Logs --}}
    <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900/70 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                Recent Action Logs ({{ $totalLogsCount }})
            </div>
            @if ($totalLogsCount > 0)
                <button type="button"
                        wire:click="openItemTableAction('logs', {{ $record->id }})"
                        class="text-xs font-semibold text-primary-600 hover:text-primary-500 dark:text-primary-400 cursor-pointer">
                    Open Full Logs
                </button>
            @endif
        </div>

        @if (empty($recentLogs))
            <div class="text-xs text-gray-500 dark:text-gray-400">
                No action logs recorded yet for this card.
            </div>
        @else
            <div class="space-y-2">
                @foreach ($recentLogs as $entry)
                    @php
                        $logStatus = trim((string) ($entry['status'] ?? $entry['action'] ?? 'updated'));
                        if ($logStatus === '') {
                            $logStatus = trim((string) ($entry['action'] ?? 'updated'));
                        }
                        $logLower = strtolower($logStatus);
                        $logBadge = match (true) {
                            in_array($logLower, ['created', 'approved', 'completed', 'active', 'released', 'release', 'validated']) => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30',
                            in_array($logLower, ['deleted', 'rejected', 'terminated', 'suspended', 'cancelled', 'hold', 'on hold', 'damaged', 'void']) => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30',
                            in_array($logLower, ['pending', 'draft', 'resigning this month', 'in office']) => 'bg-amber-500/15 text-amber-800 dark:text-amber-300 border-amber-500/30',
                            default => 'bg-blue-500/15 text-blue-700 dark:text-blue-300 border-blue-500/30',
                        };
                        $doneBy = trim((string) ($entry['done_by'] ?? ''));
                        $formattedTime = ! empty($entry['timestamp']) ? $entry['timestamp']->format('M d, Y h:i A') : '';
                    @endphp
                    <div class="rounded-lg border border-gray-200/80 bg-gray-50/70 px-3 py-2 text-xs dark:border-white/10 dark:bg-white/[0.03]">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                <span class="rounded border px-1.5 py-0.5 text-[10px] font-bold uppercase {{ $logBadge }}">
                                    {{ strtoupper($logStatus) }}
                                </span>
                                <span class="font-semibold text-gray-900 dark:text-white break-words">
                                    {{ $entry['description'] }}
                                </span>
                            </div>
                            <span class="text-[11px] text-gray-500 dark:text-gray-400 shrink-0">
                                @if ($doneBy !== '') by {{ $doneBy }} &bull; @endif{{ $formattedTime }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
