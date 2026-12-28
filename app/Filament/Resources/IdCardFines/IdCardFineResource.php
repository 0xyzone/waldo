<?php

namespace App\Filament\Resources\IdCardFines;

use Agroezinger\FilamentShieldEnhanced\Traits\HasResourceShield;
use App\Filament\Resources\IdCardFines\Pages\ListIdCardFines;
use App\Filament\Resources\IdCardFines\Schemas\IdCardFineForm;
use App\Filament\Resources\IdCardFines\Tables\IdCardFinesTable;
use App\Models\IdCardFine;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class IdCardFineResource extends Resource
{
    use HasResourceShield;

    /**
     * @return array<string, string>
     */
    public static function getShieldResourcePermissions(): array
    {
        return [
            'HrAcknowledge' => 'HR Acknowledge',
            'FinanceAcknowledge' => 'Finance Acknowledge',
        ];
    }

    protected static ?string $model = IdCardFine::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::ExclamationTriangle;

    protected static ?int $navigationSort = 6;

    protected static string|UnitEnum|null $navigationGroup = 'IT';

    protected static ?string $navigationLabel = 'ID Card Fines';

    protected static ?string $pluralModelLabel = 'ID Card Fines';

    protected static ?string $modelLabel = 'ID Card Fine';

    protected static ?string $recordTitleAttribute = 'employee_id';

    public static function getNavigationBadge(): ?string
    {
        $count = IdCardFine::query()
            ->where('acknowledged', false)
            ->orWhere('finance_acknowledged', false)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pending HR or Finance Acknowledgements';
    }

    public static function form(Schema $schema): Schema
    {
        return IdCardFineForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return IdCardFinesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIdCardFines::route('/'),
        ];
    }
}
