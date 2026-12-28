<?php

namespace App\Filament\Resources\NametagReturns\Pages;

use App\Filament\Resources\NametagReturns\NametagReturnResource;
use App\Models\NametagReturn;
use App\Support\TabCountCache;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListNametagReturns extends ListRecords
{
    protected static string $resource = NametagReturnResource::class;

    public function getTabs(): array
    {
        $counts = TabCountCache::remember('nametag_returns', function (): array {
            $byCond = NametagReturn::query()
                ->selectRaw('`condition`, COUNT(*) as cnt')
                ->groupBy('condition')
                ->pluck('cnt', 'condition')
                ->all();

            return [
                'all' => array_sum($byCond),
                'by_cond' => $byCond,
            ];
        });

        $c = $counts['by_cond'];

        return [
            'all' => Tab::make('All Returns')
                ->badge((int) $counts['all']),
            'good' => Tab::make('Good Condition')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('condition', 'Good'))
                ->badge((int) ($c['Good'] ?? 0)),
            'damaged' => Tab::make('Damaged')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('condition', 'Damaged'))
                ->badge((int) ($c['Damaged'] ?? 0)),
            'lost' => Tab::make('Lost / Missing')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('condition', 'Lost'))
                ->badge((int) ($c['Lost'] ?? 0)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Record NameTag Return')
                ->icon('heroicon-o-plus')
                ->mutateFormDataUsing(function (array $data) {
                    $data['received_by'] = auth()->id();

                    return $data;
                }),
        ];
    }
}
