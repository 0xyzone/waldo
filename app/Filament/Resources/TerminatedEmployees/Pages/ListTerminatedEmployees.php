<?php

namespace App\Filament\Resources\TerminatedEmployees\Pages;

use App\Filament\Resources\TerminatedEmployeeResource;
use App\Models\TerminatedEmployee;
use App\Support\TabCountCache;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTerminatedEmployees extends ListRecords
{
    protected static string $resource = TerminatedEmployeeResource::class;

    public function getTabs(): array
    {
        $counts = TabCountCache::remember('terminated_employees', function (): array {
            $agg = TerminatedEmployee::query()->selectRaw('
                COUNT(*) as total_cnt,
                SUM(CASE WHEN is_letter_printed = 0 THEN 1 ELSE 0 END) as pending_cnt,
                SUM(CASE WHEN is_letter_printed = 1 AND is_letter_released = 0 THEN 1 ELSE 0 END) as printed_cnt,
                SUM(CASE WHEN is_letter_released = 1 THEN 1 ELSE 0 END) as released_cnt
            ')->first();

            return [
                'all' => (int) ($agg->total_cnt ?? 0),
                'pending' => (int) ($agg->pending_cnt ?? 0),
                'printed' => (int) ($agg->printed_cnt ?? 0),
                'released' => (int) ($agg->released_cnt ?? 0),
            ];
        });

        return [
            'all' => Tab::make('All Terminated')
                ->badge($counts['all']),
            'letter_pending' => Tab::make('Pending Print')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_letter_printed', false))
                ->badge($counts['pending'])
                ->badgeColor('warning'),
            'letter_printed' => Tab::make('Letter Printed')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_letter_printed', true)->where('is_letter_released', false))
                ->badge($counts['printed'])
                ->badgeColor('info'),
            'letter_released' => Tab::make('Letter Released')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_letter_released', true))
                ->badge($counts['released'])
                ->badgeColor('success'),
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
