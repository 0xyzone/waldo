<?php

namespace App\Filament\Resources\IdCardFines\Pages;

use App\Filament\Resources\IdCardFines\IdCardFineResource;
use App\Models\IdCardFine;
use App\Support\TabCountCache;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ListIdCardFines extends ListRecords
{
    protected static string $resource = IdCardFineResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $counts = TabCountCache::remember('id_card_fines', function (): array {
            $agg = IdCardFine::query()->selectRaw('
                COUNT(*) as total_cnt,
                SUM(CASE WHEN acknowledged = 0 THEN 1 ELSE 0 END) as pending_ack_cnt,
                SUM(CASE WHEN finance_acknowledged = 0 THEN 1 ELSE 0 END) as pending_fin_cnt,
                SUM(CASE WHEN acknowledged = 1 THEN 1 ELSE 0 END) as ack_cnt,
                SUM(CASE WHEN finance_acknowledged = 1 THEN 1 ELSE 0 END) as fin_cnt
            ')->first();

            return [
                'all' => (int) ($agg->total_cnt ?? 0),
                'pending_ack' => (int) ($agg->pending_ack_cnt ?? 0),
                'pending_fin' => (int) ($agg->pending_fin_cnt ?? 0),
                'ack' => (int) ($agg->ack_cnt ?? 0),
                'fin' => (int) ($agg->fin_cnt ?? 0),
            ];
        });

        return [
            'all' => Tab::make('All')
                ->badge($counts['all']),
            'pending_acknowledgement' => Tab::make('Pending HR Ack.')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('acknowledged', false))
                ->badge($counts['pending_ack']),
            'pending_finance' => Tab::make('Pending Finance')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('finance_acknowledged', false))
                ->badge($counts['pending_fin']),
            'acknowledged' => Tab::make('HR Acknowledged')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('acknowledged', true))
                ->badge($counts['ack']),
            'finance_acknowledged' => Tab::make('Finance Acknowledged')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('finance_acknowledged', true))
                ->badge($counts['fin']),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('New ID Card Fine')
                ->icon('heroicon-o-plus')
                ->mutateDataUsing(function (array $data): array {
                    $data['created_by'] = Auth::id();
                    $data['amount'] = IdCardFine::FIXED_AMOUNT;

                    return $data;
                }),
        ];
    }
}
