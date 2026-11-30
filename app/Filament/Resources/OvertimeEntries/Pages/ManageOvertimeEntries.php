<?php

namespace App\Filament\Resources\OvertimeEntries\Pages;

use App\Filament\Resources\OvertimeEntries\OvertimeEntryResource;
use App\Models\OtBlock;
use App\Models\OvertimeEntry;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageOvertimeEntries extends ManageRecords
{
    protected static string $resource = OvertimeEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->visible(fn (): bool => (auth()->user()?->can('create', OvertimeEntry::class) ?? false)
                    && count(OtBlock::accessibleIdsFor(auth()->user())) > 0),
        ];
    }
}
