<?php

namespace App\Filament\Resources\IdCardVerificationLogs\Pages;

use App\Filament\Pages\VerifyIdCard;
use App\Filament\Resources\IdCardVerificationLogs\IdCardVerificationLogResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListIdCardVerificationLogs extends ListRecords
{
    protected static string $resource = IdCardVerificationLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openScanner')
                ->label('Open QR Verifier & Scanner')
                ->icon(Heroicon::OutlinedQrCode)
                ->color('primary')
                ->visible(fn (): bool => VerifyIdCard::canAccess())
                ->url(fn (): string => VerifyIdCard::getUrl()),
        ];
    }
}
