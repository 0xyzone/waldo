<?php

namespace App\Filament\Resources\EmployeeContracts\Pages;

use App\Filament\Resources\EmployeeContracts\EmployeeContractResource;
use App\Models\Employee;
use App\Models\EmployeeContract;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Radio;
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
                ->badge(fn (): ?string => ($missing = Employee::whereDoesntHave('contracts')->count()) > 0 ? (string) $missing : null)
                ->badgeColor('warning')
                ->modalHeading('Initialize Missing Employee Contracts')
                ->modalDescription('Creates baseline "Not Started" contract records for existing employees who do not have a contract entry yet. Existing contract records remain untouched.')
                ->modalSubmitActionLabel('Create Missing Entries')
                ->schema([
                    Radio::make('scope')
                        ->label('Employees to Initialize')
                        ->options([
                            'all' => 'All Existing Employees Without Contract Records',
                            'active' => 'Active Employees Only',
                        ])
                        ->default('all')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $activeOnly = ($data['scope'] ?? 'all') === 'active';
                    $created = EmployeeContract::syncMissingForEmployees($activeOnly);

                    Notification::make()
                        ->title('Contract Records Initialized')
                        ->body("Created baseline contract entries for {$created} employee(s).")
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
