<?php

namespace App\Filament\Resources\NametagDistributions\Pages;

use App\Filament\Resources\NametagDistributions\NametagDistributionResource;
use App\Models\NametagDistribution;
use App\Support\TabCountCache;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListNametagDistributions extends ListRecords
{
    protected static string $resource = NametagDistributionResource::class;

    public function getTabs(): array
    {
        $counts = TabCountCache::remember('nametag_distributions', function (): array {
            $byStatus = NametagDistribution::query()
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
            'pending' => Tab::make('Pending')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Pending'))
                ->badge((int) ($s['Pending'] ?? 0)),
            'printed' => Tab::make('Printed')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Printed'))
                ->badge((int) ($s['Printed'] ?? 0)),
            'released' => Tab::make('Released')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Released'))
                ->badge((int) ($s['Released'] ?? 0)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('New NameTag Record')
                ->icon('heroicon-o-plus')
                ->mutateFormDataUsing(function (array $data) {
                    $data['created_by'] = auth()->id();

                    return $data;
                }),
        ];
    }
}
