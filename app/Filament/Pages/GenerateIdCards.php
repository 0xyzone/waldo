<?php

namespace App\Filament\Pages;

use Agroezinger\FilamentShieldEnhanced\Traits\HasPageShield;
use App\Filament\Components\IdCardValidityFields;
use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Filament\Resources\EmployeeIdPhotos\Schemas\EmployeeIdPhotoForm;
use App\Filament\Resources\IdCardTemplates\Pages\CreateIdCardTemplate;
use App\Filament\Resources\IdCardTemplates\Pages\EditIdCardTemplate;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeIdPhoto;
use App\Models\IdCardPrintReport;
use App\Models\IdCardRequest;
use App\Models\IdCardTemplate;
use App\Services\IdCardGenerationService;
use App\Services\IdCardVariableService;
use App\Support\NavigationBadgeCache;
use App\Support\TabCountCache;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use UnitEnum;

class GenerateIdCards extends Page
{
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBoxArrowDown;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::ArchiveBoxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'IT';

    protected static ?string $navigationLabel = 'Generate ID Cards';

    protected static ?string $title = 'Generate Print-Ready ID Cards (ZIP)';

    protected static ?string $slug = 'id-card-generator';

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.pages.generate-id-cards';

    public ?int $templateId = null;

    public string $sourceMode = 'report'; // 'report' | 'employees' | 'requests'

    public ?int $reportId = null;

    public string $reportDepartment = 'ALL';

    public string $reportStatus = 'ALL';

    /**
     * @var list<int>
     */
    public array $selectedItemIds = [];

    /**
     * @var list<string>
     */
    public array $selectedEmployeeCodes = [];

    /**
     * @var list<int>
     */
    public array $selectedRequestIds = [];

    public string $requestSearch = '';

    public ?int $customDepartmentId = null;

    public string $employeeSearch = '';

    public ?string $customIssuedDate = null;

    public string $customTenure = IdCardPrintReport::DEFAULT_TENURE;

    public ?string $customExpiryDate = null;

    public string $missingPhotoPolicy = 'skip'; // 'skip' | 'placeholder'

    public int $jpgQuality = 96;

    public string $zipFilename = '';

    /**
     * Session-only temporary card overrides keyed by card key (never modifies DB records).
     *
     * @var array<string, array<string, mixed>>
     */
    public array $cardOverrides = [];

    /**
     * @var list<array<string, mixed>>
     */
    public array $cards = [];

    /**
     * @return array<string, string>
     */
    public static function getShieldPagePermissions(): array
    {
        return [
            'view' => 'View ID Card Generator',
            'generate' => 'Generate ID Card ZIP Exports',
        ];
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function mount(): void
    {
        $request = request();

        $templates = $this->availableTemplates;
        $requestedTemplateId = $request->integer('template_id');
        if ($requestedTemplateId > 0 && $templates->contains('id', $requestedTemplateId)) {
            $this->templateId = $requestedTemplateId;
        } else {
            $defaultTemplate = $templates->firstWhere('is_default', true) ?? $templates->first();
            $this->templateId = $defaultTemplate?->id;
        }

        if ($this->selectedTemplate) {
            $this->jpgQuality = (int) ($this->selectedTemplate->jpg_quality ?: 96);
        }

        $today = now();
        $this->customTenure = IdCardPrintReport::getDefaultTenure();
        $this->customIssuedDate = $today->toDateString();
        $this->customExpiryDate = IdCardPrintReport::computeExpiryDate($today, $this->customTenure)?->toDateString();

        $requestedReportId = $request->integer('report_id');
        $requestedCodes = trim((string) $request->query('codes', ''));
        $requestedRequestIds = trim((string) $request->query('request_ids', ''));

        if ($requestedReportId > 0) {
            $this->sourceMode = 'report';
            $this->reportId = $requestedReportId;
            $this->reportDepartment = (string) $request->query('department', 'ALL') ?: 'ALL';
            $this->reportStatus = (string) $request->query('status', 'ALL') ?: 'ALL';

            $rawItemIds = trim((string) $request->query('item_ids', ''));
            if ($rawItemIds !== '') {
                $this->selectedItemIds = array_values(array_filter(array_map('intval', explode(',', $rawItemIds))));
            }
        } elseif ($requestedRequestIds !== '') {
            $this->sourceMode = 'requests';
            $this->selectedRequestIds = array_values(array_unique(array_filter(
                array_map('intval', explode(',', $requestedRequestIds)),
                fn (int $id): bool => $id > 0
            )));
        } elseif ($requestedCodes !== '') {
            $this->sourceMode = 'employees';
            $this->selectedEmployeeCodes = array_values(array_filter(array_map(
                fn (string $c): string => strtoupper(trim($c)),
                explode(',', $requestedCodes)
            )));
        } else {
            $latestReport = IdCardPrintReport::query()->orderByDesc('id')->first();
            if ($latestReport instanceof IdCardPrintReport) {
                $this->sourceMode = 'report';
                $this->reportId = $latestReport->id;
            } else {
                $this->sourceMode = 'employees';
            }
        }

        $this->refreshCardsPayload(notifyFrontend: false);
    }

    public function getAvailableTemplatesProperty()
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

    public function getReportsProperty()
    {
        return IdCardPrintReport::query()
            ->orderByDesc('id')
            ->limit(40)
            ->get(['id', 'title', 'batch_date', 'total_records']);
    }

    public function getReportDepartmentsProperty(): array
    {
        if (! $this->reportId) {
            return ['ALL'];
        }

        $report = IdCardPrintReport::query()->find($this->reportId);
        if (! $report) {
            return ['ALL'];
        }

        $depts = $report->items()
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->orderBy('department')
            ->pluck('department')
            ->all();

        return array_merge(['ALL'], $depts);
    }

    public function getDepartmentsListProperty()
    {
        return Department::query()->orderBy('name')->pluck('name', 'id')->toArray();
    }

    /**
     * @return list<array{employee_code: string, name: string, department: string, has_photo: bool}>
     */
    public function getEmployeeDirectoryOptionsProperty(): array
    {
        $query = Employee::query()
            ->with(['department:id,name', 'idPhoto'])
            ->whereIn('employee_status', ['Active', 'Resigning This Month', 'Suspended']);

        if ($this->customDepartmentId) {
            $query->where('department_id', $this->customDepartmentId);
        }

        $search = trim($this->employeeSearch);
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('employee_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        return $query
            ->orderByRaw('CAST(SUBSTR(employee_code, 4) AS UNSIGNED) ASC')
            ->limit(80)
            ->get()
            ->map(fn (Employee $emp): array => [
                'employee_code' => strtoupper(trim((string) $emp->employee_code)),
                'name' => trim((string) ($emp->name ?: $emp->employee_code)),
                'department' => trim((string) ($emp->department?->name ?? 'Unassigned')),
                'has_photo' => (bool) ($emp->idPhoto?->hasPhoto()),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getRequestDirectoryOptionsProperty(): array
    {
        $query = IdCardRequest::query();

        $search = trim($this->requestSearch);
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('employee_name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%")
                    ->orWhere('employee_department', 'like', "%{$search}%")
                    ->orWhere('employee_designation', 'like', "%{$search}%");
            });
        }

        return $query
            ->orderByDesc('id')
            ->limit(80)
            ->get()
            ->map(fn (IdCardRequest $req): array => [
                'id' => (int) $req->id,
                'employee_code' => strtoupper(trim((string) ($req->employee_code ?? ''))),
                'employee_name' => trim((string) $req->employee_name),
                'department' => trim((string) ($req->employee_department ?? '')),
                'designation' => trim((string) ($req->employee_designation ?? '')),
                'status' => (string) $req->status,
                'source' => (string) $req->source,
            ])
            ->values()
            ->all();
    }

    public function updatedTemplateId(): void
    {
        if ($this->selectedTemplate) {
            $this->jpgQuality = (int) ($this->selectedTemplate->jpg_quality ?: 96);
        }
        $this->dispatchGeneratorState();
    }

    public function updatedSourceMode(): void
    {
        $this->selectedItemIds = [];
        $this->refreshCardsPayload();
    }

    public function updatedReportId(): void
    {
        $this->reportDepartment = 'ALL';
        $this->reportStatus = 'ALL';
        $this->selectedItemIds = [];
        $this->refreshCardsPayload();
    }

    public function updatedReportDepartment(): void
    {
        $this->selectedItemIds = [];
        $this->refreshCardsPayload();
    }

    public function updatedReportStatus(): void
    {
        $this->selectedItemIds = [];
        $this->refreshCardsPayload();
    }

    public function updatedCustomTenure(?string $state): void
    {
        if (IdCardPrintReport::isPresetTenure($state) && filled($this->customIssuedDate)) {
            $this->customExpiryDate = IdCardPrintReport::computeExpiryDate($this->customIssuedDate, $state)?->toDateString();
        }
        if (in_array($this->sourceMode, ['employees', 'requests'], true)) {
            $this->refreshCardsPayload();
        }
    }

    public function updatedCustomIssuedDate(?string $state): void
    {
        if (filled($state) && IdCardPrintReport::isPresetTenure($this->customTenure)) {
            $this->customExpiryDate = IdCardPrintReport::computeExpiryDate($state, $this->customTenure)?->toDateString();
        }
        if (in_array($this->sourceMode, ['employees', 'requests'], true)) {
            $this->refreshCardsPayload();
        }
    }

    public function updatedCustomExpiryDate(): void
    {
        if (in_array($this->sourceMode, ['employees', 'requests'], true)) {
            $this->refreshCardsPayload();
        }
    }

    public function updatedMissingPhotoPolicy(): void
    {
        $this->dispatchGeneratorState();
    }

    public function updatedJpgQuality(): void
    {
        $this->jpgQuality = max(60, min(100, (int) $this->jpgQuality));
        $this->dispatchGeneratorState();
    }

    public function updatedZipFilename(): void
    {
        $this->dispatchGeneratorState();
    }

    public function toggleEmployeeSelection(string $code): void
    {
        $upper = strtoupper(trim($code));
        if (in_array($upper, $this->selectedEmployeeCodes, true)) {
            $this->selectedEmployeeCodes = array_values(array_diff($this->selectedEmployeeCodes, [$upper]));
        } else {
            $this->selectedEmployeeCodes[] = $upper;
        }
        $this->refreshCardsPayload();
    }

    public function addAllVisibleDepartmentEmployees(): void
    {
        $codes = array_column($this->employeeDirectoryOptions, 'employee_code');
        $this->selectedEmployeeCodes = array_values(array_unique(array_merge($this->selectedEmployeeCodes, $codes)));
        $this->refreshCardsPayload();
    }

    public function clearSelectedEmployees(): void
    {
        $this->selectedEmployeeCodes = [];
        $this->refreshCardsPayload();
    }

    public function toggleRequestSelection(int $requestId): void
    {
        if ($requestId <= 0) {
            return;
        }
        if (in_array($requestId, $this->selectedRequestIds, true)) {
            $this->selectedRequestIds = array_values(array_diff($this->selectedRequestIds, [$requestId]));
        } else {
            $this->selectedRequestIds[] = $requestId;
        }
        $this->refreshCardsPayload();
    }

    public function clearSelectedRequests(): void
    {
        $this->selectedRequestIds = [];
        $this->refreshCardsPayload();
    }

    public function refreshCardsPayload(bool $notifyFrontend = true): void
    {
        $service = app(IdCardGenerationService::class);

        if ($this->sourceMode === 'report' && $this->reportId) {
            $report = IdCardPrintReport::query()->find($this->reportId);
            if ($report instanceof IdCardPrintReport) {
                $rawCards = $service->buildCardsFromReport(
                    report: $report,
                    department: $this->reportDepartment,
                    status: $this->reportStatus,
                    itemIds: $this->selectedItemIds !== [] ? $this->selectedItemIds : null,
                );
                $this->zipFilename = $this->buildDefaultZipFilename($report);
            } else {
                $rawCards = [];
            }
        } elseif ($this->sourceMode === 'requests') {
            $rawCards = $service->buildCardsFromRequests(
                requestIds: $this->selectedRequestIds,
                issuedDate: $this->customIssuedDate,
                expiryDate: $this->customExpiryDate,
            );
            $this->zipFilename = 'id-card-requests-'.now()->format('Y-m-d').'.zip';
        } else {
            $rawCards = $service->buildCardsFromEmployees(
                employeeCodes: $this->selectedEmployeeCodes,
                issuedDate: $this->customIssuedDate,
                expiryDate: $this->customExpiryDate,
            );
            $this->zipFilename = 'id-cards-'.now()->format('Y-m-d').'.zip';
        }

        $this->cards = array_map(
            fn (array $card): array => $service->applyCardOverrides(
                $card,
                $this->cardOverrides[(string) ($card['key'] ?? '')] ?? []
            ),
            $rawCards
        );

        if ($notifyFrontend) {
            $this->dispatchGeneratorState();
        }
    }

    public function overrideCardAction(): Action
    {
        return Action::make('overrideCard')
            ->label('Override Card Data')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->modalWidth('4xl')
            ->slideOver(false)
            ->modalHeading(function (array $arguments): string {
                $card = $this->findCardByKey((string) ($arguments['cardKey'] ?? ''));

                return $card
                    ? 'Override ID Card Data — '.($card['employee_name'] ?: $card['employee_code']).' (Export Only)'
                    : 'Override ID Card Data (Export Only)';
            })
            ->modalDescription('Temporarily customize any field or upload a one-off circular photo for this card export. Master Employee Directory and Employee ID Photos records are not modified; exported details sync to the QR verification view.')
            ->modalSubmitActionLabel('Apply Override')
            ->schema(function (array $arguments): array {
                $cardKey = (string) ($arguments['cardKey'] ?? '');
                $card = $this->findCardByKey($cardKey) ?? [];
                $service = app(IdCardGenerationService::class);
                $schema = [];

                if (in_array('photo', IdCardVariableService::allowedKeys(), true)) {
                    $schema[] = Section::make('Temporary Photo Override (This Card Only)')
                        ->schema([
                            ViewField::make('temp_photo_data_url')
                                ->hiddenLabel()
                                ->view('filament.components.temp-circle-photo-field')
                                ->viewData([
                                    'basePhotoUrl' => $card['base_photo_url'] ?? ($card['photo_url'] ?? null),
                                ])
                                ->default((string) ($this->cardOverrides[$cardKey]['temp_photo_data_url'] ?? ''))
                                ->columnSpanFull(),
                        ]);
                }

                $grouped = collect($service->overridableFieldDefinitions())->groupBy('category');
                foreach ($grouped as $category => $defs) {
                    if ($category === 'Card Dates') {
                        $defKeys = $defs->pluck('key')->all();
                        $hasIssued = in_array('issued_date', $defKeys, true);
                        $hasExpiry = in_array('expiry_date', $defKeys, true);
                        $issuedYmd = Employee::parseDateValue($card['variables']['issued_date'] ?? null)?->toDateString();
                        $expiryYmd = Employee::parseDateValue($card['variables']['expiry_date'] ?? null)?->toDateString();

                        if ($hasIssued && $hasExpiry) {
                            $schema[] = Section::make((string) $category)
                                ->schema([
                                    IdCardValidityFields::makeGrid(
                                        issuedKey: 'vars.issued_date',
                                        tenureKey: 'vars_tenure',
                                        expiryKey: 'vars.expiry_date',
                                        issuedLabel: 'Issued Date',
                                        tenureLabel: 'Card Tenure',
                                        expiryLabel: 'Custom Expiry Date',
                                        required: false,
                                        defaultIssued: $issuedYmd,
                                        defaultExpiry: $expiryYmd,
                                    ),
                                ]);

                            continue;
                        }

                        $dateFields = [];
                        foreach ($defs as $def) {
                            $varKey = (string) $def['key'];
                            $dateYmd = $varKey === 'issued_date' ? $issuedYmd : $expiryYmd;

                            $dateFields[] = DatePicker::make("vars.{$varKey}")
                                ->label($varKey === 'issued_date' ? 'Issued Date' : 'Expiry Date')
                                ->helperText((string) ($def['description'] ?? ''))
                                ->default($dateYmd);
                        }

                        $schema[] = Section::make((string) $category)
                            ->schema([
                                Grid::make(['default' => 1, 'sm' => 2])->schema($dateFields),
                            ]);

                        continue;
                    }

                    $fields = [];
                    foreach ($defs as $def) {
                        $varKey = (string) $def['key'];
                        $currentVal = (string) ($card['variables'][$varKey] ?? '');

                        $fields[] = TextInput::make("vars.{$varKey}")
                            ->label((string) $def['label'])
                            ->placeholder((string) ($def['sample'] ?: 'Leave blank or enter custom value...'))
                            ->helperText((string) ($def['description'] ?? ''))
                            ->default($currentVal);
                    }

                    $schema[] = Section::make((string) $category)
                        ->schema([
                            Grid::make(['default' => 1, 'sm' => 2])->schema($fields),
                        ]);
                }

                return $schema;
            })
            ->action(function (array $data, array $arguments): void {
                $cardKey = (string) ($arguments['cardKey'] ?? '');
                if ($cardKey === '' || $this->findCardByKey($cardKey) === null) {
                    return;
                }

                $tempPhoto = trim((string) ($data['temp_photo_data_url'] ?? ''));
                $vars = is_array($data['vars'] ?? null) ? $data['vars'] : [];
                $formattedVars = [];
                foreach ($vars as $varKey => $varVal) {
                    $keyStr = (string) $varKey;
                    $strVal = trim((string) ($varVal ?? ''));
                    if (in_array($keyStr, ['issued_date', 'expiry_date'], true)) {
                        $formattedVars[$keyStr] = $strVal !== ''
                            ? IdCardVariableService::formatDate($strVal)
                            : '';
                    } else {
                        $formattedVars[$keyStr] = $strVal;
                    }
                }

                $this->cardOverrides[$cardKey] = [
                    'vars_set' => true,
                    'variables' => $formattedVars,
                    'temp_photo_data_url' => str_starts_with($tempPhoto, 'data:image/') ? $tempPhoto : '',
                ];

                $this->refreshCardsPayload();

                Notification::make()
                    ->title('Temporary Override Applied')
                    ->body('Preview and export updated using custom values (directory records unchanged).')
                    ->success()
                    ->send();
            });
    }

    public function openOverrideCardModal(string $cardKey): void
    {
        $this->mountAction('overrideCard', ['cardKey' => $cardKey]);
    }

    public function resetCardOverride(string $cardKey): void
    {
        if (! isset($this->cardOverrides[$cardKey])) {
            return;
        }

        unset($this->cardOverrides[$cardKey]);
        $this->refreshCardsPayload();

        Notification::make()
            ->title('Override Cleared')
            ->body('Restored original employee/request data and directory photo.')
            ->info()
            ->send();
    }

    public static function canGenerate(): bool
    {
        return (new static)->canShield('generate');
    }

    /**
     * Persist exported/overridden card details onto EmployeeIdVerification records after export.
     *
     * @param  list<string>  $cardKeys
     */
    public function persistGeneratedCardSnapshots(array $cardKeys): void
    {
        abort_unless(static::canGenerate(), 403);

        $keys = array_flip(array_values(array_filter(array_map('strval', $cardKeys))));
        if ($keys === []) {
            return;
        }

        $exported = array_values(array_filter(
            $this->cards,
            static fn (array $card): bool => isset($keys[(string) ($card['key'] ?? '')])
        ));

        app(IdCardGenerationService::class)->persistVerificationSnapshots($exported);
    }

    /**
     * Transition Pending ID Card Request records to Designed after card export completes.
     *
     * @param  list<int|string>  $requestIds
     */
    public function markExportedRequestsAsDesigned(array $requestIds): void
    {
        abort_unless(static::canGenerate(), 403);

        $ids = array_values(array_unique(array_filter(array_map('intval', $requestIds), fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return;
        }

        $pending = IdCardRequest::query()
            ->whereIn('id', $ids)
            ->where('status', 'pending')
            ->get();

        if ($pending->isEmpty()) {
            return;
        }

        foreach ($pending as $req) {
            $req->update(['status' => 'designed']);
        }

        TabCountCache::flush();
        NavigationBadgeCache::flush();

        $this->refreshCardsPayload();

        Notification::make()
            ->title('Request Status Updated')
            ->body($pending->count().' pending ID card request(s) automatically marked as Designed.')
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findCardByKey(string $cardKey): ?array
    {
        foreach ($this->cards as $card) {
            if (($card['key'] ?? '') === $cardKey) {
                return $card;
            }
        }

        return null;
    }

    public function uploadPhotoAction(): Action
    {
        return Action::make('uploadPhoto')
            ->label('Upload ID Photo')
            ->icon(Heroicon::OutlinedCamera)
            ->modalWidth('3xl')
            ->slideOver(false)
            ->modalHeading(function (array $arguments): string {
                $idPhoto = EmployeeIdPhoto::with('employee')->find($arguments['idPhotoId'] ?? 0);

                return $idPhoto instanceof EmployeeIdPhoto
                    ? 'Upload Circle Photo — '.($idPhoto->employee?->name ?? $idPhoto->employee_code).' ('.$idPhoto->employee_code.')'
                    : 'Upload Employee ID Photo';
            })
            ->modalDescription('Upload and circle-crop the portrait photo. Automatically normalized as a circular PNG and applied immediately to your ID card batch.')
            ->modalSubmitActionLabel('Save ID Photo')
            ->schema([
                EmployeeIdPhotoForm::makePhotoUploadField(required: true)
                    ->columnSpanFull(),
            ])
            ->action(function (array $data, array $arguments): void {
                $idPhoto = EmployeeIdPhoto::query()->find($arguments['idPhotoId'] ?? 0);
                if (! $idPhoto instanceof EmployeeIdPhoto) {
                    Notification::make()
                        ->title('Employee Photo Record Not Found')
                        ->danger()
                        ->send();

                    return;
                }

                $idPhoto->update([
                    'photo_path' => $data['photo_path'] ?? null,
                ]);

                Notification::make()
                    ->title('ID Photo Uploaded')
                    ->body('Circular photo saved for '.strtoupper((string) $idPhoto->employee_code).'. Ready for ID card generation.')
                    ->success()
                    ->send();

                $this->refreshCardsPayload();
            });
    }

    public function openUploadPhotoModal(int $idPhotoId): void
    {
        $this->mountAction('uploadPhoto', ['idPhotoId' => $idPhotoId]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getGeneratorBootstrapProperty(): array
    {
        return [
            'template' => $this->selectedTemplate?->toStudioSchema(),
            'cards' => $this->cards,
            'availableFonts' => app(IdCardGenerationService::class)->availableFonts(),
            'jpgQuality' => $this->jpgQuality,
            'zipFilename' => $this->zipFilename ?: ('id-cards-'.now()->format('Y-m-d').'.zip'),
            'missingPhotoPolicy' => $this->missingPhotoPolicy,
        ];
    }

    public function getCreateTemplateUrlProperty(): string
    {
        return CreateIdCardTemplate::getUrl();
    }

    public function getEditTemplateUrlProperty(): ?string
    {
        if (! $this->selectedTemplate) {
            return null;
        }

        return EditIdCardTemplate::getUrl(['record' => $this->selectedTemplate->id]);
    }

    private function dispatchGeneratorState(): void
    {
        $this->dispatch('id-card-generator-updated', payload: $this->generatorBootstrap);
    }

    private function buildDefaultZipFilename(IdCardPrintReport $report): string
    {
        $parts = [Str::slug($report->title ?: 'id-cards-batch-'.$report->id)];
        if ($this->reportDepartment !== 'ALL') {
            $parts[] = Str::slug($this->reportDepartment);
        }
        if ($this->reportStatus !== 'ALL') {
            $parts[] = Str::slug($this->reportStatus);
        }

        return implode('-', array_filter($parts)).'.zip';
    }
}
