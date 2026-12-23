<?php

namespace App\Filament\Pages;

use Agroezinger\FilamentShieldEnhanced\Traits\HasPageShield;
use App\Filament\Resources\EmployeeIdPhotos\Schemas\EmployeeIdPhotoForm;
use App\Filament\Resources\IdCardTemplates\Pages\CreateIdCardTemplate;
use App\Filament\Resources\IdCardTemplates\Pages\EditIdCardTemplate;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeIdPhoto;
use App\Models\IdCardPrintReport;
use App\Models\IdCardTemplate;
use App\Services\IdCardGenerationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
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

    public string $sourceMode = 'report'; // 'report' | 'employees'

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

    public ?int $customDepartmentId = null;

    public string $employeeSearch = '';

    public ?string $customIssuedDate = null;

    public ?string $customExpiryDate = null;

    public string $missingPhotoPolicy = 'skip'; // 'skip' | 'placeholder'

    public int $jpgQuality = 96;

    public string $zipFilename = '';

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
        $this->customIssuedDate = $today->toDateString();
        $this->customExpiryDate = IdCardPrintReport::computeExpiryDate($today)?->toDateString();

        $requestedReportId = $request->integer('report_id');
        $requestedCodes = trim((string) $request->query('codes', ''));

        if ($requestedReportId > 0) {
            $this->sourceMode = 'report';
            $this->reportId = $requestedReportId;
            $this->reportDepartment = (string) $request->query('department', 'ALL') ?: 'ALL';
            $this->reportStatus = (string) $request->query('status', 'ALL') ?: 'ALL';

            $rawItemIds = trim((string) $request->query('item_ids', ''));
            if ($rawItemIds !== '') {
                $this->selectedItemIds = array_values(array_filter(array_map('intval', explode(',', $rawItemIds))));
            }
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

    public function updatedCustomIssuedDate(?string $state): void
    {
        if (filled($state)) {
            $this->customExpiryDate = IdCardPrintReport::computeExpiryDate($state)?->toDateString();
        }
        if ($this->sourceMode === 'employees') {
            $this->refreshCardsPayload();
        }
    }

    public function updatedCustomExpiryDate(): void
    {
        if ($this->sourceMode === 'employees') {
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

    public function refreshCardsPayload(bool $notifyFrontend = true): void
    {
        $service = app(IdCardGenerationService::class);

        if ($this->sourceMode === 'report' && $this->reportId) {
            $report = IdCardPrintReport::query()->find($this->reportId);
            if ($report instanceof IdCardPrintReport) {
                $this->cards = $service->buildCardsFromReport(
                    report: $report,
                    department: $this->reportDepartment,
                    status: $this->reportStatus,
                    itemIds: $this->selectedItemIds !== [] ? $this->selectedItemIds : null,
                );
                $this->zipFilename = $this->buildDefaultZipFilename($report);
            } else {
                $this->cards = [];
            }
        } else {
            $this->cards = $service->buildCardsFromEmployees(
                employeeCodes: $this->selectedEmployeeCodes,
                issuedDate: $this->customIssuedDate,
                expiryDate: $this->customExpiryDate,
            );
            $this->zipFilename = 'id-cards-'.now()->format('Y-m-d').'.zip';
        }

        if ($notifyFrontend) {
            $this->dispatchGeneratorState();
        }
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
