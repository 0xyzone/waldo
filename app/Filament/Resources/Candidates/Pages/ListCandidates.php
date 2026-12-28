<?php

namespace App\Filament\Resources\Candidates\Pages;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Models\Candidate;
use App\Support\TabCountCache;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\Database\Eloquent\Builder;

class ListCandidates extends ListRecords
{
    protected static string $resource = CandidateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $counts = TabCountCache::remember('candidates', function (): array {
            $byStatus = Candidate::query()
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
            'all' => Tab::make('All')
                ->badge((int) $counts['all']),
            'pending' => Tab::make('Pending')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'pending'))
                ->badge((int) ($s['pending'] ?? 0)),
            'contacted' => Tab::make('Contacted')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'contacted'))
                ->badge((int) ($s['contacted'] ?? 0)),
            'unreachable' => Tab::make('Unreachable')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'unreachable'))
                ->badge((int) ($s['unreachable'] ?? 0)),
            'not_coming' => Tab::make('Not Coming')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'not_coming'))
                ->badge((int) ($s['not_coming'] ?? 0)),
            'approved' => Tab::make('Approved')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'approved'))
                ->badge((int) ($s['approved'] ?? 0)),
            'no_show' => Tab::make('No Show')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'no_show'))
                ->badge((int) ($s['no_show'] ?? 0)),
            'rejected' => Tab::make('Rejected')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'rejected'))
                ->badge((int) ($s['rejected'] ?? 0)),
        ];
    }
}
