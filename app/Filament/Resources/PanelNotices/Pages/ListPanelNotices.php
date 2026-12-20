<?php

namespace App\Filament\Resources\PanelNotices\Pages;

use App\Filament\Resources\PanelNotices\PanelNoticeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPanelNotices extends ListRecords
{
    protected static string $resource = PanelNoticeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
