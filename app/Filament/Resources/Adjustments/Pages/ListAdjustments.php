<?php

namespace App\Filament\Resources\Adjustments\Pages;

use App\Filament\Resources\Adjustments\AdjustmentResource;
use App\Models\Adjustment;
use App\Support\TabCountCache;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAdjustments extends ListRecords
{
    protected static string $resource = AdjustmentResource::class;

    public function getTabs(): array
    {
        $counts = TabCountCache::remember('adjustments', function (): array {
            $byStatus = Adjustment::query()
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
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'pending'))
                ->badge((int) ($s['pending'] ?? 0))
                ->badgeColor('warning'),
            'approved' => Tab::make('Approved')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'approved'))
                ->badge((int) ($s['approved'] ?? 0))
                ->badgeColor('success'),
            'rejected' => Tab::make('Rejected')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'rejected'))
                ->badge((int) ($s['rejected'] ?? 0))
                ->badgeColor('danger'),
            'cancelled' => Tab::make('Cancelled')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cancelled'))
                ->badge((int) ($s['cancelled'] ?? 0))
                ->badgeColor('gray'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->modalWidth('6xl'),
        ];
    }
}
