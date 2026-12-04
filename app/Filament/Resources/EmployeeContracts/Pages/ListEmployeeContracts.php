<?php

namespace App\Filament\Resources\EmployeeContracts\Pages;

use App\Filament\Resources\EmployeeContracts\EmployeeContractResource;
use App\Models\Employee;
use App\Models\EmployeeContract;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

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
            Action::make('syncMissingContracts')
                ->label('Initialize Missing Contracts')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->visible(fn (): bool => Auth::check() && Gate::forUser(Auth::user())->allows('create', EmployeeContract::class))
                ->badge(fn (): ?string => ($missing = Employee::query()
                    ->tap(fn (Builder $q): Builder => EmployeeContract::scopeActiveEmployeesForContract($q))
                    ->whereDoesntHave('contracts')
                    ->count()) > 0 ? (string) $missing : null)
                ->badgeColor('warning')
                ->requiresConfirmation()
                ->modalHeading('Initialize Missing Active Employee Contracts')
                ->modalDescription('Creates baseline "Not Started" contract records for Active and Resigning This Month employees who do not have a contract entry yet. Resigned, Terminated, and other inactive employees are skipped, and existing contracts remain untouched.')
                ->modalSubmitActionLabel('Create Missing Entries')
                ->action(function (): void {
                    $created = EmployeeContract::syncMissingForEmployees(activeOnly: true);

                    Notification::make()
                        ->title('Contract Records Initialized')
                        ->body("Created baseline contract entries for {$created} active employee(s).")
                        ->success()
                        ->send();
                }),
            CreateAction::make()
                ->label('Record Contract Status')
                ->icon('heroicon-o-plus')
                ->modalWidth('6xl'),
        ];
    }
}
