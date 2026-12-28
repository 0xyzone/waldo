<?php

namespace App\Filament\Resources\IdCardFines\Pages;

use App\Filament\Resources\IdCardFines\IdCardFineResource;
use App\Models\IdCardFine;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditIdCardFine extends EditRecord
{
    protected static string $resource = IdCardFineResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['amount'] = IdCardFine::FIXED_AMOUNT;

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
