@props([
    'issuedModel' => null,
    'tenureModel' => null,
    'expiryModel' => null,
    'tenureValue' => \App\Models\IdCardPrintReport::DEFAULT_TENURE,
    'expiryPreview' => '—',
    'showIssued' => true,
    'showExpiry' => true,
    'size' => 'sm',
    'keyPrefix' => 'id-card-dates',
])

@php
    $isCustomTenure = $tenureValue === \App\Models\IdCardPrintReport::TENURE_CUSTOM;
    $tenureOptions = \App\Models\IdCardPrintReport::tenureOptions();
@endphp

<div class="space-y-2">
    @if ($showIssued && $showExpiry)
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
            <div>
                <label class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Issued Date</label>
                <x-ad-date-picker
                    wire:key="{{ $keyPrefix }}-issued"
                    :wire-model="$issuedModel"
                    :size="$size"
                    trigger-class="h-[34px]"
                    placeholder="Select issued date..."
                />
            </div>

            <div>
                <label class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Card Tenure</label>
                <x-theme-select
                    wire:key="{{ $keyPrefix }}-tenure"
                    :wire-model="$tenureModel"
                    :options="$tenureOptions"
                    :size="$size"
                    icon="heroicon-m-clock"
                    panel-min-width="195px"
                    trigger-class="h-[34px] border border-slate-300 dark:border-white/15 py-1.5 font-medium"
                />
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                    @if (! $isCustomTenure)
                        Expires: <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $expiryPreview }}</span>
                    @else
                        Pick exact expiry date below
                    @endif
                </div>
            </div>
        </div>

        @if ($isCustomTenure)
            <div wire:key="{{ $keyPrefix }}-custom-expiry-wrap">
                <label class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Custom Expiry Date</label>
                <x-ad-date-picker
                    wire:key="{{ $keyPrefix }}-expiry"
                    :wire-model="$expiryModel"
                    :size="$size"
                    trigger-class="h-[34px]"
                    placeholder="Select custom expiry date..."
                />
            </div>
        @endif
    @elseif ($showIssued)
        <div>
            <label class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Issued Date</label>
            <x-ad-date-picker
                wire:key="{{ $keyPrefix }}-issued-only"
                :wire-model="$issuedModel"
                :size="$size"
                trigger-class="h-[34px]"
                placeholder="Select issued date..."
            />
        </div>
    @elseif ($showExpiry)
        <div>
            <label class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Expiry Date</label>
            <x-ad-date-picker
                wire:key="{{ $keyPrefix }}-expiry-only"
                :wire-model="$expiryModel"
                :size="$size"
                trigger-class="h-[34px]"
                placeholder="Select expiry date..."
            />
        </div>
    @endif
</div>
