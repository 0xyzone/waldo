<?php

namespace App\Filament\Resources\PanelNotices\Pages;

use App\Filament\Resources\PanelNotices\PanelNoticeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPanelNotice extends EditRecord
{
    protected static string $resource = PanelNoticeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
