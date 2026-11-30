<?php

namespace App\Filament\Resources\PotentialTransfers\Pages;

use App\Filament\Resources\PotentialTransfers\PotentialTransferResource;
use App\Models\Employee;
use App\Models\PotentialTransfer;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ManagePotentialTransfers extends ManageRecords
{
    protected static string $resource = PotentialTransferResource::class;

    public function getTabs(): array
    {
        $counts = PotentialTransfer::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $allCount = (int) $counts->sum();
        $inTrainingCount = (int) ($counts[PotentialTransfer::STATUS_IN_TRAINING] ?? 0);
        $eligibleCount = (int) ($counts[PotentialTransfer::STATUS_ELIGIBLE] ?? 0);
        $transferredCount = (int) ($counts[PotentialTransfer::STATUS_TRANSFERRED] ?? 0);
        $notEligibleCount = (int) ($counts[PotentialTransfer::STATUS_NOT_ELIGIBLE] ?? 0);

        return [
            'all' => Tab::make('All')
                ->badge($allCount),
            'in_training' => Tab::make('In Training')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PotentialTransfer::STATUS_IN_TRAINING))
                ->badge($inTrainingCount)
                ->badgeColor('warning'),
            'eligible' => Tab::make('Eligible')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PotentialTransfer::STATUS_ELIGIBLE))
                ->badge($eligibleCount)
                ->badgeColor('info'),
            'transferred' => Tab::make('Transferred')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PotentialTransfer::STATUS_TRANSFERRED))
                ->badge($transferredCount)
                ->badgeColor('success'),
            'not_eligible' => Tab::make('Not Eligible')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PotentialTransfer::STATUS_NOT_ELIGIBLE))
                ->badge($notEligibleCount)
                ->badgeColor('danger'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add Potential Transfer')
                ->modalWidth('4xl')
                ->mutateDataUsing(function (array $data): array {
                    $employee = Employee::query()
                        ->where('employee_code', $data['employee_id'])
                        ->first();

                    if ($employee) {
                        $data['from_department_id'] = $employee->department_id;
                        $data['from_designation_id'] = $employee->designation_id;
                    }

                    $data['created_by'] = Auth::id();

                    if (empty($data['status'])) {
                        $data['status'] = PotentialTransfer::STATUS_IN_TRAINING;
                    }

                    return $data;
                }),
        ];
    }
}
