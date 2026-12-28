<?php

namespace App\Filament\Resources\IdCardFines\Pages;

use App\Filament\Resources\IdCardFines\IdCardFineResource;
use App\Models\IdCardFine;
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
        return [
            'all' => Tab::make('All')
                ->badge(IdCardFine::count()),
            'pending_acknowledgement' => Tab::make('Pending HR Ack.')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('acknowledged', false))
                ->badge(IdCardFine::where('acknowledged', false)->count()),
            'pending_finance' => Tab::make('Pending Finance')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('finance_acknowledged', false))
                ->badge(IdCardFine::where('finance_acknowledged', false)->count()),
            'acknowledged' => Tab::make('HR Acknowledged')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('acknowledged', true))
                ->badge(IdCardFine::where('acknowledged', true)->count()),
            'finance_acknowledged' => Tab::make('Finance Acknowledged')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('finance_acknowledged', true))
                ->badge(IdCardFine::where('finance_acknowledged', true)->count()),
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
