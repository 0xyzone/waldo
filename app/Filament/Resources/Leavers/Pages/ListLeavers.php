<?php

namespace App\Filament\Resources\Leavers\Pages;

use App\Filament\Resources\Leavers\LeaverResource;
use App\Models\Employee;
use App\Models\Leaver;
use App\Support\TabCountCache;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListLeavers extends ListRecords
{
    protected static string $resource = LeaverResource::class;

    public function getTabs(): array
    {
        $counts = TabCountCache::remember('leavers', function (): array {
            $agg = Leaver::query()->selectRaw("
                COUNT(*) as total_cnt,
                SUM(CASE WHEN offboarded = 1 THEN 1 ELSE 0 END) as offboarded_cnt,
                SUM(CASE WHEN offboarded = 0 THEN 1 ELSE 0 END) as not_offboarded_cnt,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_cnt,
                SUM(CASE WHEN status = 'cleared' THEN 1 ELSE 0 END) as cleared_cnt,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_cnt
            ")->first();

            return [
                'all' => (int) ($agg->total_cnt ?? 0),
                'offboarded' => (int) ($agg->offboarded_cnt ?? 0),
                'not_offboarded' => (int) ($agg->not_offboarded_cnt ?? 0),
                'pending' => (int) ($agg->pending_cnt ?? 0),
                'cleared' => (int) ($agg->cleared_cnt ?? 0),
                'cancelled' => (int) ($agg->cancelled_cnt ?? 0),
            ];
        });

        return [
            'all' => Tab::make('All Leavers')
                ->badge($counts['all']),
            'offboarded' => Tab::make('Offboarded')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('offboarded', true))
                ->badge($counts['offboarded']),
            'not_offboarded' => Tab::make('Not Offboarded')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('offboarded', false))
                ->badge($counts['not_offboarded']),
            'pending' => Tab::make('Pending')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'pending'))
                ->badge($counts['pending']),
            'cleared' => Tab::make('Cleared')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cleared'))
                ->badge($counts['cleared']),
            'cancelled' => Tab::make('Cancelled')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cancelled'))
                ->badge($counts['cancelled']),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->modalWidth('6xl')
                ->after(function (Leaver $record): void {
                    if ($record->hold_tips) {
                        $employee = Employee::where('employee_code', $record->employee_id)->first();
                        $employee?->update(['tips_status' => 'Hold']);
                    }
                }),
        ];
    }
}
