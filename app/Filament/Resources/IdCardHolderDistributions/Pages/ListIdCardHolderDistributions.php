<?php

namespace App\Filament\Resources\IdCardHolderDistributions\Pages;

use App\Filament\Resources\IdCardHolderDistributions\IdCardHolderDistributionResource;
use App\Models\IdCardHolderDistribution;
use App\Support\TabCountCache;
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
        $counts = TabCountCache::remember('id_card_holder_distributions', function (): array {
            $byStatus = IdCardHolderDistribution::query()
                ->selectRaw('status, COUNT(*) as cnt')
                ->groupBy('status')
                ->pluck('cnt', 'status')
                ->all();

            return [
                'all' => array_sum($byStatus),
                'by_status' => $byStatus,
            ];
        });

        $s = $counts['by_status'];

        return [
            'all' => Tab::make('All')
                ->badge((int) $counts['all']),
            'issued' => Tab::make('Issued')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', IdCardHolderDistribution::STATUS_ISSUED))
                ->badge((int) ($s[IdCardHolderDistribution::STATUS_ISSUED] ?? 0)),
            'pending' => Tab::make('Pending')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', IdCardHolderDistribution::STATUS_PENDING))
                ->badge((int) ($s[IdCardHolderDistribution::STATUS_PENDING] ?? 0)),
            'returned' => Tab::make('Returned')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', IdCardHolderDistribution::STATUS_RETURNED))
                ->badge((int) ($s[IdCardHolderDistribution::STATUS_RETURNED] ?? 0)),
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
