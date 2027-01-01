<?php

namespace App\Livewire;

use App\Filament\Pages\GenerateIdCards;
use App\Models\IdCardPrintReport;
use App\Models\IdCardRequest;
use App\Models\IdCardTemplate;
use App\Services\IdCardGenerationService;
use App\Services\IdCardVariableService;
use App\Support\NavigationBadgeCache;
use App\Support\TabCountCache;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Component;

class IdCardRequestQuickGenerator extends Component
{
    public int $requestId;

    public ?int $templateId = null;

    public int $jpgQuality = 96;

    public ?string $issuedDate = null;

    public string $tenure = IdCardPrintReport::DEFAULT_TENURE;

    public ?string $expiryDate = null;

    /**
     * @var array<string, string>
     */
    public array $overrideVars = [];

    public string $tempPhotoDataUrl = '';

    public bool $markedDesigned = false;

    public function mount(int $requestId): void
    {
        abort_unless(GenerateIdCards::canAccess(), 403);

        $this->requestId = $requestId;

        $defaultTemplate = $this->availableTemplates->firstWhere('is_default', true)
            ?? $this->availableTemplates->first();
        $this->templateId = $defaultTemplate?->id;

        if ($defaultTemplate instanceof IdCardTemplate) {
            $this->jpgQuality = (int) ($defaultTemplate->jpg_quality ?: 96);
        }

        $today = now();
        $this->tenure = IdCardPrintReport::getDefaultTenure();
        $this->issuedDate = $today->toDateString();
        $this->expiryDate = IdCardPrintReport::computeExpiryDate($today, $this->tenure)?->toDateString();

        $this->resetToRequestDefaults(dispatch: false);
    }

    public function getRequestRecordProperty(): ?IdCardRequest
    {
        return IdCardRequest::query()->find($this->requestId);
    }

    /**
     * @return Collection<int, IdCardTemplate>
     */
    public function getAvailableTemplatesProperty(): Collection
    {
        return IdCardTemplate::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
    }

    public function getSelectedTemplateProperty(): ?IdCardTemplate
    {
        if (! $this->templateId) {
            return null;
        }

        return IdCardTemplate::query()->find($this->templateId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getFieldDefinitionsProperty(): array
    {
        return app(IdCardGenerationService::class)->overridableFieldDefinitions();
    }

    /**
     * @return array<string, mixed>
     */
    public function getQuickPayloadProperty(): array
    {
        $service = app(IdCardGenerationService::class);
        $requestRecord = $this->requestRecord;

        $card = null;
        if ($requestRecord instanceof IdCardRequest) {
            $baseCard = $service->buildCardFromRequest(
                request: $requestRecord,
                issuedDate: $this->issuedDate,
                expiryDate: $this->expiryDate,
            );

            $card = $service->applyCardOverrides($baseCard, [
                'variables' => $this->overrideVars,
                'temp_photo_data_url' => $this->tempPhotoDataUrl,
            ]);
        }

        return [
            'template' => $this->selectedTemplate?->toStudioSchema(),
            'card' => $card,
            'availableFonts' => $service->availableFonts(),
            'jpgQuality' => $this->jpgQuality,
            'canGenerate' => GenerateIdCards::canGenerate(),
            'openInGeneratorUrl' => $requestRecord instanceof IdCardRequest
                ? GenerateIdCards::getUrl(array_filter([
                    'request_ids' => (string) $requestRecord->id,
                    'template_id' => $this->templateId,
                ]))
                : null,
        ];
    }

    public function updatedTemplateId(): void
    {
        if ($this->selectedTemplate) {
            $this->jpgQuality = (int) ($this->selectedTemplate->jpg_quality ?: 96);
        }
        $this->dispatchQuickState();
    }

    public function updatedJpgQuality(): void
    {
        $this->jpgQuality = max(60, min(100, (int) $this->jpgQuality));
        $this->dispatchQuickState();
    }

    public function updatedTenure(?string $state): void
    {
        if (IdCardPrintReport::isPresetTenure($state) && filled($this->issuedDate)) {
            $this->expiryDate = IdCardPrintReport::computeExpiryDate($this->issuedDate, $state)?->toDateString();
        }

        $this->syncOverrideCardDates();
        $this->dispatchQuickState();
    }

    public function updatedIssuedDate(?string $state): void
    {
        if (filled($state) && IdCardPrintReport::isPresetTenure($this->tenure)) {
            $this->expiryDate = IdCardPrintReport::computeExpiryDate($state, $this->tenure)?->toDateString();
        }

        $this->syncOverrideCardDates();
        $this->dispatchQuickState();
    }

    public function updatedExpiryDate(): void
    {
        $this->syncOverrideCardDates();
        $this->dispatchQuickState();
    }

    public function updatedOverrideVars(): void
    {
        $this->dispatchQuickState();
    }

    public function updatedTempPhotoDataUrl(): void
    {
        $this->dispatchQuickState();
    }

    public function resetToRequestDefaults(bool $dispatch = true): void
    {
        $requestRecord = $this->requestRecord;
        if (! $requestRecord instanceof IdCardRequest) {
            $this->overrideVars = [];
            $this->tempPhotoDataUrl = '';

            return;
        }

        $today = now();
        $this->tenure = IdCardPrintReport::getDefaultTenure();
        $this->issuedDate = $today->toDateString();
        $this->expiryDate = IdCardPrintReport::computeExpiryDate($today, $this->tenure)?->toDateString();

        $service = app(IdCardGenerationService::class);
        $base = $service->buildCardFromRequest(
            request: $requestRecord,
            issuedDate: $this->issuedDate,
            expiryDate: $this->expiryDate,
        );

        $vars = [];
        foreach ($service->overridableFieldDefinitions() as $def) {
            $key = (string) $def['key'];
            $vars[$key] = (string) ($base['variables'][$key] ?? '');
        }

        $this->overrideVars = $vars;
        $this->tempPhotoDataUrl = '';

        if ($dispatch) {
            $this->dispatchQuickState();
        }
    }

    public function markAsDesignedIfPending(): void
    {
        abort_unless(GenerateIdCards::canGenerate(), 403);

        $record = $this->requestRecord;
        if (! $record instanceof IdCardRequest) {
            return;
        }

        $service = app(IdCardGenerationService::class);
        $baseCard = $service->buildCardFromRequest(
            request: $record,
            issuedDate: $this->issuedDate,
            expiryDate: $this->expiryDate,
        );
        $hydratedCard = $service->applyCardOverrides($baseCard, [
            'variables' => $this->overrideVars,
            'temp_photo_data_url' => $this->tempPhotoDataUrl,
        ]);
        $service->persistVerificationSnapshots([$hydratedCard]);

        if ($record->status === 'pending') {
            $record->update(['status' => 'designed']);
            TabCountCache::flush();
            NavigationBadgeCache::flush();

            $this->markedDesigned = true;
            $this->dispatch('id-card-request-status-updated');
            $this->dispatchQuickState();

            Notification::make()
                ->title('Request Marked as Designed')
                ->body("{$record->employee_name} status automatically moved from Pending to Designed.")
                ->success()
                ->send();
        }
    }

    public function render(): View
    {
        return view('livewire.id-card-request-quick-generator');
    }

    private function syncOverrideCardDates(): void
    {
        $allowed = IdCardVariableService::allowedKeys();
        if (in_array('issued_date', $allowed, true)) {
            $this->overrideVars['issued_date'] = IdCardVariableService::formatDate($this->issuedDate);
        }
        if (in_array('expiry_date', $allowed, true)) {
            $this->overrideVars['expiry_date'] = IdCardVariableService::formatDate($this->expiryDate);
        }
    }

    private function dispatchQuickState(): void
    {
        $this->dispatch('quick-id-card-updated', payload: $this->quickPayload);
    }
}
