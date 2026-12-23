<?php

namespace App\Filament\Resources\IdCardTemplates\Pages;

use App\Filament\Pages\GenerateIdCards;
use App\Filament\Resources\IdCardTemplates\IdCardTemplateResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListIdCardTemplates extends ListRecords
{
    protected static string $resource = IdCardTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openGenerator')
                ->label('Generate ID Cards (ZIP)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('success')
                ->visible(fn (): bool => GenerateIdCards::canAccess())
                ->url(fn (): string => GenerateIdCards::getUrl()),

            CreateAction::make()
                ->label('New ID Card Template')
                ->icon(Heroicon::OutlinedPlus)
                ->url(fn (): string => CreateIdCardTemplate::getUrl()),
        ];
    }
}
