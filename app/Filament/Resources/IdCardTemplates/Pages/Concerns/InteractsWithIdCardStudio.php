<?php

namespace App\Filament\Resources\IdCardTemplates\Pages\Concerns;

use App\Filament\Pages\GenerateIdCards;
use App\Filament\Resources\IdCardTemplates\Pages\EditIdCardTemplate;
use App\Filament\Resources\IdCardTemplates\Pages\ListIdCardTemplates;
use App\Models\Employee;
use App\Models\IdCardPrintReport;
use App\Models\IdCardTemplate;
use App\Services\IdCardGenerationService;
use App\Services\IdCardVariableService;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\WithFileUploads;

trait InteractsWithIdCardStudio
{
    use WithFileUploads;

    public mixed $backgroundUpload = null;

    public mixed $overlayUpload = null;

    public string $sampleEmployeeCode = '';

    public ?string $sampleIssuedDate = null;

    public string $sampleTenure = IdCardPrintReport::DEFAULT_TENURE;

    public ?string $sampleExpiryDate = null;

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    protected function initSampleDates(): void
    {
        if ($this->sampleIssuedDate === null) {
            $today = now();
            $this->sampleTenure = IdCardPrintReport::getDefaultTenure();
            $this->sampleIssuedDate = $today->toDateString();
            $this->sampleExpiryDate = IdCardPrintReport::computeExpiryDate($today, $this->sampleTenure)?->toDateString();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getStudioBootstrapProperty(): array
    {
        $this->initSampleDates();

        $generationService = app(IdCardGenerationService::class);
        $samplePayload = $generationService->buildSamplePreviewPayload(
            $this->sampleEmployeeCode !== '' ? $this->sampleEmployeeCode : null,
            $this->sampleIssuedDate,
            $this->sampleExpiryDate,
        );

        if ($this->sampleEmployeeCode === '' && ! empty($samplePayload['employee_code'])) {
            $this->sampleEmployeeCode = (string) $samplePayload['employee_code'];
        }

        $record = method_exists($this, 'getTemplateRecord') ? $this->getTemplateRecord() : null;

        if ($record instanceof IdCardTemplate) {
            $templateSchema = $record->toStudioSchema();
            $templateSchema['is_default'] = (bool) $record->is_default;
            $templateSchema['is_active'] = (bool) $record->is_active;
            $templateSchema['description'] = (string) ($record->description ?? '');
        } else {
            $defaults = IdCardTemplate::getPrintDefaults();
            $trimW = IdCardTemplate::mmToPx($defaults['width_mm'], $defaults['dpi']);
            $trimH = IdCardTemplate::mmToPx($defaults['height_mm'], $defaults['dpi']);
            $bleedPx = $defaults['bleed_mm'] > 0
                ? IdCardTemplate::mmToPx($defaults['bleed_mm'], $defaults['dpi'])
                : 0;

            $templateSchema = [
                'id' => null,
                'name' => 'New ID Card Template',
                'description' => '',
                'orientation' => $defaults['orientation'],
                'width_mm' => $defaults['width_mm'],
                'height_mm' => $defaults['height_mm'],
                'dpi' => $defaults['dpi'],
                'bleed_mm' => $defaults['bleed_mm'],
                'corner_radius_mm' => 3.0,
                'jpg_quality' => $defaults['jpg_quality'],
                'trim_width_px' => $trimW,
                'trim_height_px' => $trimH,
                'bleed_px' => $bleedPx,
                'canvas_width_px' => $trimW + ($bleedPx * 2),
                'canvas_height_px' => $trimH + ($bleedPx * 2),
                'corner_radius_px' => IdCardTemplate::mmToPx(3.0, $defaults['dpi']),
                'background_type' => 'gradient',
                'background_color' => '#ffffff',
                'background_image_path' => null,
                'background_image_url' => null,
                'background_image_fit' => 'cover',
                'background_gradient' => [
                    'type' => 'linear',
                    'angle' => 155,
                    'stops' => [
                        ['offset' => 0, 'color' => '#ffffff'],
                        ['offset' => 0.72, 'color' => '#f8fafc'],
                        ['offset' => 1, 'color' => '#ffedd5'],
                    ],
                ],
                'layers' => IdCardTemplate::buildStarterLayers($trimW, $trimH),
                'is_default' => false,
                'is_active' => true,
            ];
        }

        return [
            'template' => $templateSchema,
            'allowedVariables' => IdCardVariableService::allowedDefinitions(),
            'availableFonts' => $generationService->availableFonts(),
            'samplePayload' => $samplePayload,
            'sampleEmployees' => $this->querySampleEmployees(''),
            'sampleIssuedDate' => $this->sampleIssuedDate,
            'sampleExpiryDate' => $this->sampleExpiryDate,
            'sampleTenure' => IdCardPrintReport::inferTenureFromDates($this->sampleIssuedDate, $this->sampleExpiryDate),
            'tenureMonthsMap' => IdCardPrintReport::tenureMonthsMap(),
            'starterUrl' => null,
            'generateUrl' => $record instanceof IdCardTemplate && GenerateIdCards::canAccess()
                ? GenerateIdCards::getUrl(['template_id' => $record->id])
                : null,
        ];
    }

    /**
     * @return list<array{employee_code: string, name: string, department: string, has_photo: bool}>
     */
    public function querySampleEmployees(string $search = ''): array
    {
        $query = Employee::query()
            ->with(['department:id,name', 'idPhoto'])
            ->whereIn('employee_status', ['Active', 'Resigning This Month', 'Suspended']);

        $trimmed = trim($search);
        if ($trimmed !== '') {
            $query->where(function ($q) use ($trimmed): void {
                $q->where('employee_code', 'like', "%{$trimmed}%")
                    ->orWhere('name', 'like', "%{$trimmed}%");
            });
        }

        return $query
            ->orderByDesc('is_manager')
            ->orderByRaw('CAST(SUBSTR(employee_code, 4) AS UNSIGNED) ASC')
            ->limit(30)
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
     * @return list<array{employee_code: string, name: string, department: string, has_photo: bool}>
     */
    public function searchEmployeesForPreview(string $search = ''): array
    {
        return $this->querySampleEmployees($search);
    }

    /**
     * @return array<string, mixed>
     */
    public function fetchSamplePayload(string $employeeCode, ?string $issuedDate = null, ?string $expiryDate = null): array
    {
        $this->sampleEmployeeCode = strtoupper(trim($employeeCode));
        $this->sampleIssuedDate = $issuedDate ?: $this->sampleIssuedDate;
        $this->sampleExpiryDate = $expiryDate ?: $this->sampleExpiryDate;

        return app(IdCardGenerationService::class)->buildSamplePreviewPayload(
            $this->sampleEmployeeCode,
            $this->sampleIssuedDate,
            $this->sampleExpiryDate,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getStarterLayersForSize(float $widthMm, float $heightMm, int $dpi): array
    {
        $trimW = IdCardTemplate::mmToPx(max(20.0, $widthMm), max(72, $dpi));
        $trimH = IdCardTemplate::mmToPx(max(20.0, $heightMm), max(72, $dpi));

        return IdCardTemplate::buildStarterLayers($trimW, $trimH);
    }

    public function updatedBackgroundUpload(): void
    {
        if (! $this->backgroundUpload instanceof UploadedFile) {
            return;
        }

        $this->validate([
            'backgroundUpload' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:10240'],
        ]);

        $ext = strtolower($this->backgroundUpload->getClientOriginalExtension() ?: 'png');
        $fileName = Str::uuid().'.'.$ext;
        $path = $this->backgroundUpload->storeAs(
            IdCardTemplate::ARTWORK_DIRECTORY.'/backgrounds',
            $fileName,
            IdCardTemplate::ARTWORK_DISK
        );

        $this->backgroundUpload = null;

        if (! is_string($path) || $path === '') {
            return;
        }

        $this->dispatch('id-card-bg-uploaded', uploadId: (string) Str::uuid(), path: $path, url: asset('storage/'.$path));
    }

    public function updatedOverlayUpload(): void
    {
        if (! $this->overlayUpload instanceof UploadedFile) {
            return;
        }

        $this->validate([
            'overlayUpload' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:10240'],
        ]);

        $realPath = $this->overlayUpload->getRealPath();
        $dimensions = $realPath ? @getimagesize($realPath) : false;
        $naturalW = is_array($dimensions) && isset($dimensions[0]) ? max(1, (int) $dimensions[0]) : 200;
        $naturalH = is_array($dimensions) && isset($dimensions[1]) ? max(1, (int) $dimensions[1]) : 200;

        $ext = strtolower($this->overlayUpload->getClientOriginalExtension() ?: 'png');
        $fileName = Str::uuid().'.'.$ext;
        $path = $this->overlayUpload->storeAs(
            IdCardTemplate::ARTWORK_DIRECTORY.'/overlays',
            $fileName,
            IdCardTemplate::ARTWORK_DISK
        );

        $this->overlayUpload = null;

        if (! is_string($path) || $path === '') {
            return;
        }

        $this->dispatch(
            'id-card-overlay-uploaded',
            uploadId: (string) Str::uuid(),
            path: $path,
            url: asset('storage/'.$path),
            naturalWidth: $naturalW,
            naturalHeight: $naturalH
        );
    }

    public function saveTemplate(string $jsonPayload, bool $redirectToList = false): void
    {
        $data = json_decode($jsonPayload, true);
        if (! is_array($data)) {
            Notification::make()
                ->title('Invalid Template Data')
                ->body('Could not read the template layout payload. Please try again.')
                ->danger()
                ->send();

            return;
        }

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 150) {
            throw ValidationException::withMessages([
                'name' => 'Template name is required and must be under 150 characters.',
            ]);
        }

        $orientation = in_array($data['orientation'] ?? '', ['portrait', 'landscape'], true)
            ? (string) $data['orientation']
            : 'portrait';

        $widthMm = max(20.0, min(300.0, (float) ($data['width_mm'] ?? IdCardTemplate::DEFAULT_WIDTH_MM)));
        $heightMm = max(20.0, min(300.0, (float) ($data['height_mm'] ?? IdCardTemplate::DEFAULT_HEIGHT_MM)));
        $dpi = max(72, min(1200, (int) ($data['dpi'] ?? IdCardTemplate::DEFAULT_DPI)));
        $bleedMm = max(0.0, min(10.0, (float) ($data['bleed_mm'] ?? 0)));
        $cornerRadiusMm = max(0.0, min(30.0, (float) ($data['corner_radius_mm'] ?? 3)));
        $jpgQuality = max(60, min(100, (int) ($data['jpg_quality'] ?? IdCardTemplate::DEFAULT_JPG_QUALITY)));

        $bgType = in_array($data['background_type'] ?? '', ['image', 'solid', 'gradient'], true)
            ? (string) $data['background_type']
            : 'gradient';
        $bgFit = in_array($data['background_image_fit'] ?? '', ['cover', 'contain', 'stretch'], true)
            ? (string) $data['background_image_fit']
            : 'cover';
        $bgPath = is_string($data['background_image_path'] ?? null) && trim((string) $data['background_image_path']) !== ''
            ? ltrim(trim((string) $data['background_image_path']), '/')
            : null;
        $bgColor = trim((string) ($data['background_color'] ?? '#ffffff')) ?: '#ffffff';
        $bgGradient = is_array($data['background_gradient'] ?? null) ? $data['background_gradient'] : null;

        $allowedKeys = array_flip(IdCardVariableService::allowedKeys());
        $rawLayers = is_array($data['layers'] ?? null) ? $data['layers'] : [];
        $sanitizedLayers = [];

        foreach ($rawLayers as $layer) {
            if (! is_array($layer) || empty($layer['type'])) {
                continue;
            }

            $type = (string) $layer['type'];
            if (! in_array($type, ['shape', 'text', 'variable', 'photo', 'qr_code', 'image'], true)) {
                continue;
            }

            // Enforce Employee ID Photos ALWAYS circular
            if ($type === 'photo') {
                $layer['shape'] = 'circle';
            }

            // Enforce super_admin allowed variable controls
            if ($type === 'variable') {
                $varKey = (string) ($layer['variableKey'] ?? '');
                if ($varKey === '' || ! isset($allowedKeys[$varKey])) {
                    continue;
                }
            }

            $sanitizedLayers[] = $layer;
        }

        $attributes = [
            'name' => $name,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'orientation' => $orientation,
            'width_mm' => round($widthMm, 2),
            'height_mm' => round($heightMm, 2),
            'dpi' => $dpi,
            'bleed_mm' => round($bleedMm, 2),
            'corner_radius_mm' => round($cornerRadiusMm, 2),
            'jpg_quality' => $jpgQuality,
            'background_type' => $bgType,
            'background_color' => $bgColor,
            'background_image_path' => $bgPath,
            'background_image_fit' => $bgFit,
            'background_gradient' => $bgGradient,
            'layers' => array_values($sanitizedLayers),
            'is_default' => (bool) ($data['is_default'] ?? false),
            'is_active' => $data['is_active'] ?? true,
        ];

        $existing = method_exists($this, 'getTemplateRecord') ? $this->getTemplateRecord() : null;

        if ($existing instanceof IdCardTemplate) {
            $existing->update($attributes);

            Notification::make()
                ->title('Template Saved')
                ->body("Updated '{$existing->name}'.")
                ->success()
                ->send();

            if ($redirectToList) {
                $this->redirect(ListIdCardTemplates::getUrl(), navigate: false);
            }

            return;
        }

        $created = IdCardTemplate::create($attributes);

        Notification::make()
            ->title('Template Created')
            ->body("Created '{$created->name}'.")
            ->success()
            ->send();

        if ($redirectToList) {
            $this->redirect(ListIdCardTemplates::getUrl(), navigate: false);
        } else {
            $this->redirect(EditIdCardTemplate::getUrl(['record' => $created->id]), navigate: false);
        }
    }
}
