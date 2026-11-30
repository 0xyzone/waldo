<?php

namespace App\Filament\Resources\OtBlocks\Pages;

use App\Filament\Resources\OtBlocks\OtBlockResource;
use App\Models\OtBlock;
use App\Models\OtBlockHotkey;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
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

    /**
     * @return array{ok: bool, hotkey: ?string, error: ?string}
     */
    public function saveInlineHotkey(int $blockId, ?string $rawHotkey): array
    {
        $userId = auth()->id();
        if (! $userId) {
            return ['ok' => false, 'hotkey' => null, 'error' => 'Not authenticated.'];
        }

        $block = OtBlock::find($blockId);
        if (! $block) {
            return ['ok' => false, 'hotkey' => null, 'error' => 'OT Block not found.'];
        }

        $result = OtBlockHotkey::setForUser($userId, $blockId, $rawHotkey);

        if ($result['ok']) {
            Notification::make()
                ->title('Hotkey Updated')
                ->body($result['hotkey']
                    ? 'Block '.$block->name.' hotkey set to ['.OtBlockHotkey::formatLabel($result['hotkey']).'].'
                    : 'Cleared hotkey for Block '.$block->name.'.')
                ->success()
                ->send();
        }

        return $result;
    }
}
