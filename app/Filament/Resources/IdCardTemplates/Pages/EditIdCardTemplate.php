<?php

namespace App\Filament\Resources\IdCardTemplates\Pages;

use App\Filament\Resources\IdCardTemplates\IdCardTemplateResource;
use App\Filament\Resources\IdCardTemplates\Pages\Concerns\InteractsWithIdCardStudio;
use App\Models\IdCardTemplate;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;

class EditIdCardTemplate extends Page
{
    use InteractsWithIdCardStudio;
    use InteractsWithRecord;

    protected static string $resource = IdCardTemplateResource::class;

    protected string $view = 'filament.resources.id-card-templates.pages.template-studio';

    protected static ?string $breadcrumb = 'Design Studio';

    public function getTitle(): string
    {
        return 'ID Card Studio — '.$this->getTemplateRecord()?->name;
    }

    public static function canAccess(array $parameters = []): bool
    {
        if (! parent::canAccess($parameters)) {
            return false;
        }

        $record = $parameters['record'] ?? null;
        if ($record instanceof IdCardTemplate) {
            return IdCardTemplateResource::canEdit($record);
        }

        return true;
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(IdCardTemplateResource::canEdit($this->getRecord()), 403);
        $this->initSampleDates();
    }

    public function getTemplateRecord(): ?IdCardTemplate
    {
        return $this->record instanceof IdCardTemplate ? $this->record : null;
    }
}
