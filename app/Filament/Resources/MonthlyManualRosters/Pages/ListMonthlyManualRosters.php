<?php

namespace App\Filament\Resources\MonthlyManualRosters\Pages;

use App\Filament\Resources\MonthlyManualRosters\MonthlyManualRosterResource;
use App\Models\MonthlyManualRoster;
use App\Support\TabCountCache;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListMonthlyManualRosters extends ListRecords
{
    protected static string $resource = MonthlyManualRosterResource::class;

    public function getTabs(): array
    {
        $counts = TabCountCache::remember('monthly_manual_rosters', function (): array {
            $byStatus = MonthlyManualRoster::query()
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
            'all' => Tab::make('All Rosters')
                ->badge((int) $counts['all']),
            'in_progress' => Tab::make('In Progress')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'in_progress'))
                ->badge((int) ($s['in_progress'] ?? 0)),
            'completed' => Tab::make('Completed')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'completed'))
                ->badge((int) ($s['completed'] ?? 0)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('New Monthly Roster')
                ->icon('heroicon-m-plus'),
        ];
    }
}
