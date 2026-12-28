<?php

namespace App\Filament\Resources\SalaryIncrementRequests\Pages;

use App\Filament\Resources\SalaryIncrementRequests\SalaryIncrementRequestResource;
use App\Models\SalaryIncrementRequest;
use App\Support\TabCountCache;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ListSalaryIncrementRequests extends ListRecords
{
    protected static string $resource = SalaryIncrementRequestResource::class;

    public function getTabs(): array
    {
        $counts = TabCountCache::remember('salary_increment_requests', function (): array {
            $agg = SalaryIncrementRequest::query()->selectRaw("
                COUNT(*) as total_cnt,
                SUM(CASE WHEN hr_acknowledged = 0 THEN 1 ELSE 0 END) as pending_hr_cnt,
                SUM(CASE WHEN finance_acknowledged = 0 THEN 1 ELSE 0 END) as pending_fin_cnt,
                SUM(CASE WHEN hr_acknowledged = 1 THEN 1 ELSE 0 END) as hr_cnt,
                SUM(CASE WHEN finance_acknowledged = 1 THEN 1 ELSE 0 END) as fin_cnt,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_cnt
            ")->first();

            return [
                'all' => (int) ($agg->total_cnt ?? 0),
                'pending_hr' => (int) ($agg->pending_hr_cnt ?? 0),
                'pending_fin' => (int) ($agg->pending_fin_cnt ?? 0),
                'hr' => (int) ($agg->hr_cnt ?? 0),
                'fin' => (int) ($agg->fin_cnt ?? 0),
                'approved' => (int) ($agg->approved_cnt ?? 0),
            ];
        });

        return [
            'all' => Tab::make('All')
                ->badge($counts['all']),

            'pending_hr' => Tab::make('Pending HR Ack')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('hr_acknowledged', false))
                ->badge($counts['pending_hr']),

            'pending_finance' => Tab::make('Pending Finance Ack')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('finance_acknowledged', false))
                ->badge($counts['pending_fin']),

            'hr_acknowledged' => Tab::make('HR Acknowledged')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('hr_acknowledged', true))
                ->badge($counts['hr']),

            'finance_acknowledged' => Tab::make('Finance Acknowledged')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('finance_acknowledged', true))
                ->badge($counts['fin']),

            'approved' => Tab::make('Approved')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'approved'))
                ->badge($counts['approved']),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printBlankForm')
                ->label('Print Blank Form (4x on A4)')
                ->icon('heroicon-m-printer')
                ->color('success')
                ->url(route('salary-increment-requests.print-blank'))
                ->openUrlInNewTab(),

            CreateAction::make()
                ->label('New Increment Request')
                ->icon('heroicon-m-plus')
                ->modalWidth('3xl')
                ->mutateFormDataUsing(function (array $data): array {
                    $data['created_by'] = Auth::id();

                    return $data;
                }),
        ];
    }
}
