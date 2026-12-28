<?php

namespace App\Filament\Resources\EmployeeContracts\Pages;

use App\Filament\Resources\EmployeeContracts\EmployeeContractResource;
use App\Filament\Resources\EmployeeContracts\Tables\EmployeeContractsTable;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Support\TabCountCache;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ListEmployeeContracts extends ListRecords
{
    protected static string $resource = EmployeeContractResource::class;

    public function getTabs(): array
    {
        $counts = TabCountCache::remember('employee_contracts', function (): array {
            $agg = EmployeeContract::query()->selectRaw('
                COUNT(*) as total_cnt,
                SUM(CASE WHEN is_current = 0 THEN 1 ELSE 0 END) as historical_cnt
            ')->first();

            return [
                'all' => (int) ($agg->total_cnt ?? 0),
                'not_started' => EmployeeContract::applyStageConstraintToContractQuery(EmployeeContract::query()->where('is_current', true), EmployeeContract::STAGE_NOT_STARTED)->count(),
                'printed' => EmployeeContract::applyStageConstraintToContractQuery(EmployeeContract::query()->where('is_current', true), EmployeeContract::STAGE_PRINTED)->count(),
                'signed' => EmployeeContract::applyStageConstraintToContractQuery(EmployeeContract::query()->where('is_current', true), EmployeeContract::STAGE_SIGNED)->count(),
                'completed' => EmployeeContract::applyStageConstraintToContractQuery(EmployeeContract::query()->where('is_current', true), EmployeeContract::STAGE_COMPLETED)->count(),
                'historical' => (int) ($agg->historical_cnt ?? 0),
            ];
        });

        return [
            'all' => Tab::make('All')
                ->badge($counts['all']),
            'not_started' => Tab::make('Not Started')
                ->modifyQueryUsing(fn (Builder $query): Builder => EmployeeContract::applyStageConstraintToContractQuery($query->where('is_current', true), EmployeeContract::STAGE_NOT_STARTED))
                ->badge($counts['not_started']),
            'printed' => Tab::make('Printed')
                ->modifyQueryUsing(fn (Builder $query): Builder => EmployeeContract::applyStageConstraintToContractQuery($query->where('is_current', true), EmployeeContract::STAGE_PRINTED))
                ->badge($counts['printed']),
            'signed' => Tab::make('Signed')
                ->modifyQueryUsing(fn (Builder $query): Builder => EmployeeContract::applyStageConstraintToContractQuery($query->where('is_current', true), EmployeeContract::STAGE_SIGNED))
                ->badge($counts['signed']),
            'completed' => Tab::make('Completed')
                ->modifyQueryUsing(fn (Builder $query): Builder => EmployeeContract::applyStageConstraintToContractQuery($query->where('is_current', true), EmployeeContract::STAGE_COMPLETED))
                ->badge($counts['completed']),
            'historical' => Tab::make('Renewal History')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_current', false))
                ->badge($counts['historical']),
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

    public function getFooter(): ?View
    {
        return view('filament.tables.columns.contract-milestone-cell-script');
    }

    /**
     * Persist an inline milestone date update (or clear back to Pending) directly from a table row.
     *
     * @return array{ok: bool, ymd: ?string, label: ?string, actor: ?string, error: ?string}
     */
    public function updateContractMilestone(int $contractId, string $prefix, ?string $date): array
    {
        if (! EmployeeContractsTable::canQuickEditMilestone()) {
            Notification::make()
                ->title('Permission Denied')
                ->body('You do not have permission to update contract milestones.')
                ->danger()
                ->send();

            return [
                'ok' => false,
                'ymd' => null,
                'label' => null,
                'actor' => null,
                'error' => 'Unauthorized.',
            ];
        }

        $meta = match ($prefix) {
            'printed' => ['label' => 'Printed', 'relation' => 'printedBy'],
            'signed' => ['label' => 'Signed', 'relation' => 'signedBy'],
            'copy_provided' => ['label' => 'Copy Provided', 'relation' => 'copyProvidedBy'],
            default => null,
        };

        if ($meta === null) {
            return [
                'ok' => false,
                'ymd' => null,
                'label' => null,
                'actor' => null,
                'error' => 'Invalid milestone.',
            ];
        }

        $contract = EmployeeContract::query()->find($contractId);
        if (! $contract) {
            return [
                'ok' => false,
                'ymd' => null,
                'label' => null,
                'actor' => null,
                'error' => 'Contract record not found.',
            ];
        }

        $dateColumn = "{$prefix}_date";
        $relation = $meta['relation'];
        $parsedDate = null;
        $normalizedYmd = null;

        if (filled($date)) {
            $dateString = trim((string) $date);
            try {
                $parsed = Carbon::createFromFormat('Y-m-d', $dateString);
                if (! $parsed || $parsed->format('Y-m-d') !== $dateString) {
                    throw new \InvalidArgumentException('Invalid calendar date.');
                }
                $parsedDate = $parsed->startOfDay();
                $normalizedYmd = $parsedDate->format('Y-m-d');
            } catch (\Throwable) {
                $contract->loadMissing("{$relation}:id,name");

                return [
                    'ok' => false,
                    'ymd' => $contract->{$dateColumn}?->format('Y-m-d'),
                    'label' => $contract->formatMilestoneDate($prefix),
                    'actor' => $contract->{$relation}?->name,
                    'error' => 'Invalid date format.',
                ];
            }
        }

        $existingYmd = $contract->{$dateColumn}?->format('Y-m-d');

        if ($existingYmd !== $normalizedYmd) {
            $contract->update([
                $dateColumn => $parsedDate,
            ]);
            $contract->refresh();
        }

        $contract->load("{$relation}:id,name");
        $formatted = $contract->formatMilestoneDate($prefix);
        $actorName = $contract->{$relation}?->name;

        if ($existingYmd !== $normalizedYmd) {
            if ($normalizedYmd !== null) {
                Notification::make()
                    ->title("{$meta['label']} Date Updated")
                    ->body("{$contract->employee_id} — {$meta['label']} set to {$formatted}.")
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title("{$meta['label']} Reverted")
                    ->body("{$contract->employee_id} — {$meta['label']} set back to Pending.")
                    ->info()
                    ->send();
            }
        }

        return [
            'ok' => true,
            'ymd' => $contract->{$dateColumn}?->format('Y-m-d'),
            'label' => $formatted,
            'actor' => $actorName,
            'error' => null,
        ];
    }
}
