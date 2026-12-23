<?php

namespace App\Filament\Resources\IdCardTemplates;

use Agroezinger\FilamentShieldEnhanced\Traits\HasResourceShield;
use App\Filament\Resources\IdCardTemplates\Pages\CreateIdCardTemplate;
use App\Filament\Resources\IdCardTemplates\Pages\EditIdCardTemplate;
use App\Filament\Resources\IdCardTemplates\Pages\ListIdCardTemplates;
use App\Filament\Resources\IdCardTemplates\Tables\IdCardTemplatesTable;
use App\Models\IdCardTemplate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class IdCardTemplateResource extends Resource
{
    use HasResourceShield;

    protected static ?string $model = IdCardTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Swatch;

    protected static string|UnitEnum|null $navigationGroup = 'IT';

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationLabel = 'ID Card Templates';

    protected static ?string $pluralModelLabel = 'ID Card Templates';

    protected static ?string $modelLabel = 'ID Card Template';

    protected static ?string $recordTitleAttribute = 'name';

    public static function table(Table $table): Table
    {
        return IdCardTemplatesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIdCardTemplates::route('/'),
            'create' => CreateIdCardTemplate::route('/create'),
            'edit' => EditIdCardTemplate::route('/{record}/edit'),
        ];
    }
}
