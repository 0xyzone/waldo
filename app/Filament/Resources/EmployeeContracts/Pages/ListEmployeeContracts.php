<?php

namespace App\Filament\Resources\EmployeeContracts\Pages;

use App\Filament\Resources\EmployeeContracts\EmployeeContractResource;
use App\Models\EmployeeContract;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListEmployeeContracts extends ListRecords
{
    protected static string $resource = EmployeeContractResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All')
                ->badge(EmployeeContract::count()),
            'not_started' => Tab::make('Not Started')
                ->modifyQueryUsing(fn (Builder $q): Builder => EmployeeContract::applyStageConstraintToContractQuery($q->where('is_current', true), EmployeeContract::STAGE_NOT_STARTED))
                ->badge(EmployeeContract::applyStageConstraintToContractQuery(EmployeeContract::query()->where('is_current', true), EmployeeContract::STAGE_NOT_STARTED)->count()),
            'printed' => Tab::make('Printed')
                ->modifyQueryUsing(fn (Builder $q): Builder => EmployeeContract::applyStageConstraintToContractQuery($q->where('is_current', true), EmployeeContract::STAGE_PRINTED))
                ->badge(EmployeeContract::applyStageConstraintToContractQuery(EmployeeContract::query()->where('is_current', true), EmployeeContract::STAGE_PRINTED)->count()),
            'signed' => Tab::make('Signed')
                ->modifyQueryUsing(fn (Builder $q): Builder => EmployeeContract::applyStageConstraintToContractQuery($q->where('is_current', true), EmployeeContract::STAGE_SIGNED))
                ->badge(EmployeeContract::applyStageConstraintToContractQuery(EmployeeContract::query()->where('is_current', true), EmployeeContract::STAGE_SIGNED)->count()),
            'completed' => Tab::make('Completed')
                ->modifyQueryUsing(fn (Builder $q): Builder => EmployeeContract::applyStageConstraintToContractQuery($q->where('is_current', true), EmployeeContract::STAGE_COMPLETED))
                ->badge(EmployeeContract::applyStageConstraintToContractQuery(EmployeeContract::query()->where('is_current', true), EmployeeContract::STAGE_COMPLETED)->count()),
            'historical' => Tab::make('Renewal History')
                ->modifyQueryUsing(fn (Builder $q): Builder => $q->where('is_current', false))
                ->badge(EmployeeContract::where('is_current', false)->count()),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Record Contract Status')
                ->icon('heroicon-o-plus')
                ->modalWidth('5xl'),
        ];
    }
}
