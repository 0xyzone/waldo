<?php

namespace App\Filament\Resources\IdCardTemplates\Pages;

use App\Filament\Resources\IdCardTemplates\IdCardTemplateResource;
use App\Filament\Resources\IdCardTemplates\Pages\Concerns\InteractsWithIdCardStudio;
use App\Models\IdCardTemplate;
use Filament\Resources\Pages\Page;

class CreateIdCardTemplate extends Page
{
    use InteractsWithIdCardStudio;

    protected static string $resource = IdCardTemplateResource::class;

    protected string $view = 'filament.resources.id-card-templates.pages.template-studio';

    protected static ?string $title = 'Design New ID Card Template';

    protected static ?string $breadcrumb = 'Create Template';

    public static function canAccess(array $parameters = []): bool
    {
        return parent::canAccess($parameters) && IdCardTemplateResource::canCreate();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->initSampleDates();
    }

    public function getTemplateRecord(): ?IdCardTemplate
    {
        return null;
    }
}
