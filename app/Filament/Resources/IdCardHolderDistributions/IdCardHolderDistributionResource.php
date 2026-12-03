<?php

namespace App\Filament\Resources\IdCardHolderDistributions;

use App\Filament\Resources\IdCardHolderDistributions\Pages\ListIdCardHolderDistributions;
use App\Filament\Resources\IdCardHolderDistributions\Schemas\IdCardHolderDistributionForm;
use App\Filament\Resources\IdCardHolderDistributions\Tables\IdCardHolderDistributionsTable;
use App\Models\IdCardHolderDistribution;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class IdCardHolderDistributionResource extends Resource
{
    protected static ?string $model = IdCardHolderDistribution::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Identification;

    protected static ?int $navigationSort = 5;

    protected static string|UnitEnum|null $navigationGroup = 'Purchase & Store';

    protected static ?string $navigationLabel = 'ID Card Holder Distributions';

    protected static ?string $pluralModelLabel = 'ID Card Holder Distributions';

    protected static ?string $modelLabel = 'ID Card Holder Distribution';

    protected static ?string $recordTitleAttribute = 'employee_id';

    public static function getNavigationBadge(): ?string
    {
        $count = IdCardHolderDistribution::query()
            ->where('status', IdCardHolderDistribution::STATUS_PENDING)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pending ID Card Holder Distributions';
    }

    public static function form(Schema $schema): Schema
    {
        return IdCardHolderDistributionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return IdCardHolderDistributionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIdCardHolderDistributions::route('/'),
        ];
    }
}
