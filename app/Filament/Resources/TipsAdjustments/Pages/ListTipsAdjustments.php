<?php

namespace App\Filament\Resources\TipsAdjustments\Pages;

use App\Filament\Resources\TipsAdjustments\TipsAdjustmentResource;
use App\Models\TipsAdjustment;
use App\Support\TabCountCache;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\Database\Eloquent\Builder;

class ListTipsAdjustments extends ListRecords
{
    protected static string $resource = TipsAdjustmentResource::class;

    public function getTabs(): array
    {
        $counts = TabCountCache::remember('tips_adjustments', function (): array {
            $byStatus = TipsAdjustment::query()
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
            'applied' => Tab::make('Applied')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'applied'))
                ->badge((int) ($s['applied'] ?? 0))
                ->badgeColor('info'),
            'completed' => Tab::make('Completed')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'completed'))
                ->badge((int) ($s['completed'] ?? 0))
                ->badgeColor('success'),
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
