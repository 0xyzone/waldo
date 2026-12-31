<?php

namespace App\Filament\Components;

use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Models\Employee;
use App\Models\IdCardPrintReport;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Model;

class IdCardValidityFields
{
    /**
     * Build Issued Date (calendar) + Card Tenure dropdown + conditional Custom Expiry Date (calendar)
     * schema components shared across batch forms, batch item modals, and card override dialogs.
     *
     * @return list<Component>
     */
    public static function schema(
        string $issuedKey = 'issued_date',
        string $tenureKey = 'tenure',
        string $expiryKey = 'expiry_date',
        string $issuedLabel = 'Issued Date',
        string $tenureLabel = 'Card Tenure',
        string $expiryLabel = 'Custom Expiry Date',
        bool $required = true,
        ?string $defaultIssued = null,
        ?string $defaultExpiry = null,
        ?string $issuedHelper = null,
        ?string $customExpiryHelper = 'Pick a custom card expiry date.',
    ): array {
        $resolvedDefaultIssued = Employee::parseDateValue($defaultIssued)?->toDateString();
        $resolvedDefaultExpiry = Employee::parseDateValue($defaultExpiry)?->toDateString();

        $defaultTenure = match (true) {
            $resolvedDefaultIssued !== null && $resolvedDefaultExpiry !== null => IdCardPrintReport::inferTenureFromDates($resolvedDefaultIssued, $resolvedDefaultExpiry),
            $resolvedDefaultIssued === null && $resolvedDefaultExpiry !== null => IdCardPrintReport::TENURE_CUSTOM,
            default => IdCardPrintReport::getDefaultTenure(),
        };

        $issuedField = DatePicker::make($issuedKey)
            ->label($issuedLabel)
            ->live()
            ->afterStateUpdated(function (Get $get, Set $set, mixed $state) use ($tenureKey, $expiryKey): void {
                $tenure = (string) ($get($tenureKey) ?? '');
                if (IdCardPrintReport::isPresetTenure($tenure)) {
                    $set($expiryKey, IdCardPrintReport::computeExpiryDate($state, $tenure)?->toDateString());
                }
            });

        if ($resolvedDefaultIssued !== null) {
            $issuedField->default($resolvedDefaultIssued);
        }
        if ($required) {
            $issuedField->required();
        }
        if ($issuedHelper !== null) {
            $issuedField->helperText($issuedHelper);
        }

        $tenureField = Select::make($tenureKey)
            ->label($tenureLabel)
            ->options(IdCardPrintReport::tenureOptions())
            ->selectablePlaceholder(false)
            ->dehydrated(false)
            ->native(false)
            ->default($defaultTenure)
            ->afterStateHydrated(function (Select $component, ?Model $record, Get $get) use ($issuedKey, $expiryKey, $defaultTenure): void {
                $issued = $get($issuedKey) ?? $record?->getAttribute($issuedKey);
                $expiry = $get($expiryKey) ?? $record?->getAttribute($expiryKey);

                if (blank($issued) && filled($expiry)) {
                    $component->state(IdCardPrintReport::TENURE_CUSTOM);

                    return;
                }

                if (filled($issued) && filled($expiry)) {
                    $component->state(IdCardPrintReport::inferTenureFromDates($issued, $expiry));

                    return;
                }

                $component->state($defaultTenure);
            })
            ->live()
            ->afterStateUpdated(function (Get $get, Set $set, ?string $state) use ($issuedKey, $expiryKey): void {
                if (IdCardPrintReport::isPresetTenure($state)) {
                    $set($expiryKey, IdCardPrintReport::computeExpiryDate($get($issuedKey), $state)?->toDateString());
                }
            })
            ->helperText(function (Get $get) use ($issuedKey, $tenureKey, $expiryKey): string {
                $tenure = (string) ($get($tenureKey) ?? '');
                if ($tenure === IdCardPrintReport::TENURE_CUSTOM) {
                    return 'Pick a custom expiry date below.';
                }

                $issued = $get($issuedKey);
                $computed = IdCardPrintReport::isPresetTenure($tenure)
                    ? IdCardPrintReport::computeExpiryDate($issued, $tenure)
                    : Employee::parseDateValue($get($expiryKey));

                if ($computed === null) {
                    return 'Select an issued date to calculate expiry.';
                }

                return 'Expires: '.$computed->format('d M Y');
            });

        if ($required) {
            $tenureField->required();
        }

        $expiryField = DatePicker::make($expiryKey)
            ->label($expiryLabel)
            ->live()
            ->visible(fn (Get $get): bool => $get($tenureKey) === IdCardPrintReport::TENURE_CUSTOM)
            ->dehydratedWhenHidden()
            ->columnSpanFull();

        if ($resolvedDefaultExpiry !== null) {
            $expiryField->default($resolvedDefaultExpiry);
        }
        if ($required) {
            $expiryField->required();
        }
        if ($customExpiryHelper !== null) {
            $expiryField->helperText($customExpiryHelper);
        }

        return [
            $issuedField,
            $tenureField,
            $expiryField,
        ];
    }

    public static function makeGrid(
        string $issuedKey = 'issued_date',
        string $tenureKey = 'tenure',
        string $expiryKey = 'expiry_date',
        string $issuedLabel = 'Issued Date',
        string $tenureLabel = 'Card Tenure',
        string $expiryLabel = 'Custom Expiry Date',
        bool $required = true,
        ?string $defaultIssued = null,
        ?string $defaultExpiry = null,
        ?string $issuedHelper = null,
        ?string $customExpiryHelper = 'Pick a custom card expiry date.',
    ): Grid {
        return Grid::make(['default' => 1, 'sm' => 2])->schema(
            static::schema(
                issuedKey: $issuedKey,
                tenureKey: $tenureKey,
                expiryKey: $expiryKey,
                issuedLabel: $issuedLabel,
                tenureLabel: $tenureLabel,
                expiryLabel: $expiryLabel,
                required: $required,
                defaultIssued: $defaultIssued,
                defaultExpiry: $defaultExpiry,
                issuedHelper: $issuedHelper,
                customExpiryHelper: $customExpiryHelper,
            )
        );
    }
}
