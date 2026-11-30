<?php

namespace App\Filament\Resources\PotentialTransfers;

use Agroezinger\FilamentShieldEnhanced\Traits\HasResourceShield;
use App\Filament\Resources\PotentialTransfers\Pages\ManagePotentialTransfers;
use App\Filament\Resources\PotentialTransfers\Schemas\PotentialTransferForm;
use App\Filament\Resources\PotentialTransfers\Tables\PotentialTransfersTable;
use App\Models\PotentialTransfer;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PotentialTransferResource extends Resource
{
    use HasResourceShield;

    /**
     * @return array<string, string>
     */
    public static function getShieldResourcePermissions(): array
    {
        return [
            'MarkEligibility' => 'Mark Eligibility Status (Eligible / Not Eligible)',
            'ConvertToTransfer' => 'Convert to Transfer',
        ];
    }

    protected static ?string $model = PotentialTransfer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::AcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?string $navigationLabel = 'Potential Transfers';

    protected static ?string $modelLabel = 'Potential Transfer';

    protected static ?string $pluralModelLabel = 'Potential Transfers';

    protected static ?string $recordTitleAttribute = 'employee_id';

    public static function getNavigationBadge(): ?string
    {
        $count = PotentialTransfer::query()
            ->whereIn('status', [
                PotentialTransfer::STATUS_IN_TRAINING,
                PotentialTransfer::STATUS_ELIGIBLE,
            ])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pending Training or Ready for Transfer';
    }

    public static function form(Schema $schema): Schema
    {
        return PotentialTransferForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PotentialTransfersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePotentialTransfers::route('/'),
        ];
    }
}
