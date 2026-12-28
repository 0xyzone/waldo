<?php

namespace App\Filament\Resources\IdCardFines\Pages;

use App\Filament\Resources\IdCardFines\IdCardFineResource;
use App\Models\IdCardFine;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateIdCardFine extends CreateRecord
{
    protected static string $resource = IdCardFineResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = Auth::id();
        $data['amount'] = IdCardFine::FIXED_AMOUNT;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
