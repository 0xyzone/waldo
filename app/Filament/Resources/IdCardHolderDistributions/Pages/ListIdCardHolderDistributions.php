<?php

namespace App\Filament\Resources\IdCardHolderDistributions\Pages;

use App\Filament\Resources\IdCardHolderDistributions\IdCardHolderDistributionResource;
use App\Models\IdCardHolderDistribution;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ListIdCardHolderDistributions extends ListRecords
{
    protected static string $resource = IdCardHolderDistributionResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All')
                ->badge(IdCardHolderDistribution::count()),
            'issued' => Tab::make('Issued')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', IdCardHolderDistribution::STATUS_ISSUED))
                ->badge(IdCardHolderDistribution::where('status', IdCardHolderDistribution::STATUS_ISSUED)->count()),
            'pending' => Tab::make('Pending')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', IdCardHolderDistribution::STATUS_PENDING))
                ->badge(IdCardHolderDistribution::where('status', IdCardHolderDistribution::STATUS_PENDING)->count()),
            'returned' => Tab::make('Returned')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', IdCardHolderDistribution::STATUS_RETURNED))
                ->badge(IdCardHolderDistribution::where('status', IdCardHolderDistribution::STATUS_RETURNED)->count()),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Record Distribution')
                ->icon('heroicon-o-plus')
                ->modalWidth('4xl')
                ->mutateFormDataUsing(function (array $data): array {
                    $data['created_by'] = Auth::id();

                    return $data;
                }),
        ];
    }
}
