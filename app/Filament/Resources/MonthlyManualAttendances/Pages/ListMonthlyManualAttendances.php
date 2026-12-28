<?php

namespace App\Filament\Resources\MonthlyManualAttendances\Pages;

use App\Filament\Resources\MonthlyManualAttendances\MonthlyManualAttendanceResource;
use App\Models\MonthlyManualAttendance;
use App\Support\TabCountCache;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListMonthlyManualAttendances extends ListRecords
{
    protected static string $resource = MonthlyManualAttendanceResource::class;

    public function getTabs(): array
    {
        $counts = TabCountCache::remember('monthly_manual_attendances', function (): array {
            $byStatus = MonthlyManualAttendance::query()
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
            'all' => Tab::make('All Attendances')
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
                ->label('New Monthly Attendance')
                ->icon('heroicon-m-plus'),
        ];
    }
}
