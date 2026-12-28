<?php

namespace App\Filament\Resources\ManualAttendanceStaffs\Pages;

use App\Filament\Resources\ManualAttendanceStaffs\ManualAttendanceStaffResource;
use App\Models\ManualAttendanceStaff;
use App\Support\TabCountCache;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListManualAttendanceStaffs extends ListRecords
{
    protected static string $resource = ManualAttendanceStaffResource::class;

    public function getTabs(): array
    {
        $counts = TabCountCache::remember('manual_attendance_staffs', function (): array {
            $agg = ManualAttendanceStaff::query()->selectRaw('
                COUNT(*) as total_cnt,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_cnt
            ')->first();

            $total = (int) ($agg->total_cnt ?? 0);
            $active = (int) ($agg->active_cnt ?? 0);

            return [
                'all' => $total,
                'active' => $active,
                'inactive' => $total - $active,
            ];
        });

        return [
            'all' => Tab::make('All Employees')
                ->badge($counts['all']),
            'active' => Tab::make('Active')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', true))
                ->badge($counts['active']),
            'inactive' => Tab::make('Inactive')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', false))
                ->badge($counts['inactive']),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add Employee')
                ->icon('heroicon-m-user-plus'),
        ];
    }
}
