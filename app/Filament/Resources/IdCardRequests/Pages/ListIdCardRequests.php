<?php

namespace App\Filament\Resources\IdCardRequests\Pages;

use App\Filament\Resources\IdCardRequests\IdCardRequestResource;
use App\Filament\Resources\IdCardRequests\Tables\IdCardRequestsTable;
use App\Models\IdCardRequest;
use App\Support\TabCountCache;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;

class ListIdCardRequests extends ListRecords
{
    protected static string $resource = IdCardRequestResource::class;

    public function getTabs(): array
    {
        $counts = TabCountCache::remember('id_card_requests', function (): array {
            $byStatus = IdCardRequest::query()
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
            'designed' => Tab::make('Designed')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'designed'))
                ->badge((int) ($s['designed'] ?? 0)),
            'sent_for_print' => Tab::make('Sent for Print')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'sent for print'))
                ->badge((int) ($s['sent for print'] ?? 0)),
            'done' => Tab::make('Done')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'done'))
                ->badge((int) ($s['done'] ?? 0)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            IdCardRequestsTable::makeSendToDiscordAction(),
            CreateAction::make()
                ->label('New ID Card Request'),
        ];
    }

    protected function afterActionCalled(Action $action): void
    {
        parent::afterActionCalled($action);

        TabCountCache::flush();
        unset($this->cachedTabs, $this->cachedSchemas['content']);
    }

    #[On('id-card-request-status-updated')]
    public function refreshAfterCardGeneration(): void
    {
        TabCountCache::flush();
        unset($this->cachedTabs, $this->cachedSchemas['content']);
        $this->resetTable();
    }

    public function getFooter(): ?View
    {
        return view('components.id-card-assets');
    }
}
