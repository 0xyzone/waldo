<?php

namespace App\Filament\Resources\EmployeeIdPhotos\Pages;

use App\Filament\Resources\EmployeeIdPhotos\EmployeeIdPhotoResource;
use App\Services\EmployeeIdPhotoBatchService;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

class BatchUploadEmployeeIdPhotos extends Page
{
    protected static string $resource = EmployeeIdPhotoResource::class;

    protected string $view = 'filament.resources.employee-id-photos.pages.batch-upload';

    protected static ?string $title = 'Batch Upload Employee ID Photos';

    protected static ?string $breadcrumb = 'Batch Upload';

    public static function canAccess(array $parameters = []): bool
    {
        return parent::canAccess($parameters) && EmployeeIdPhotoResource::canBatchUpload();
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    /**
     * Build the lightweight JSON bootstrap for the Alpine batch uploader.
     *
     * @return array<string, mixed>
     */
    public function getUploaderBootstrap(): array
    {
        return [
            'employees' => app(EmployeeIdPhotoBatchService::class)->buildDirectoryLookup(),
            'uploadUrl' => route('employee-id-photos.batch-upload.process'),
            'backUrl' => EmployeeIdPhotoResource::getUrl('index'),
            'csrfToken' => csrf_token(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label('Back to Employee ID Photos')
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(fn (): string => EmployeeIdPhotoResource::getUrl('index')),
        ];
    }
}
