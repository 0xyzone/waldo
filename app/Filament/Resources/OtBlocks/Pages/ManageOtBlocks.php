<?php

namespace App\Filament\Resources\OtBlocks\Pages;

use App\Filament\Resources\OtBlocks\OtBlockResource;
use App\Models\OtBlock;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageOtBlocks extends ManageRecords
{
    protected static string $resource = OtBlockResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->using(function (array $data): OtBlock {
                    $myHotkey = $data['my_hotkey'] ?? null;
                    unset($data['my_hotkey']);
                    $record = OtBlock::create($data);
                    OtBlockResource::savePersonalHotkey($record, $myHotkey);

                    return $record;
                }),
        ];
    }
}
